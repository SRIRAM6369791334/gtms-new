<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DgpsSurvey;
use App\Models\DgpsDocument;
use App\Models\ChunkedUpload;
use App\Services\ChunkedUploadService;
use App\Models\Folder;
use App\Models\DocumentField;
use App\Models\Customer;
use App\Models\LeaseApplication;
use App\Models\EnvironmentProject;
use App\Models\EcCertificate;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class DgpsSurveyController extends Controller
{
    use \App\Http\Controllers\Concerns\WizardStoreHelpers;

    /**
     * Master Index Listing (Dynamic Database Records & KPI Cards)
     */
    public function index(Request $request)
    {
        $query = \App\Support\BranchRead::query(DgpsSurvey::class, 'dgps.view')->with(['customer', 'leaseApplication', 'miningApplication', 'environmentProject', 'ecCertificate', 'documents']);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('survey_no', 'like', "%{$search}%")
                  ->orWhere('location', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($status = $request->input('status')) {
            if ($status === 'field') {
                $query->where('survey_status', 'in_progress');
            } elseif ($status === 'completed') {
                $query->where('survey_status', 'completed');
            } elseif ($status === 'uploaded') {
                $query->where('report_status', 'verified');
            } elseif ($status === 'draft') {
                $query->where('survey_status', 'draft');
            }
        }

        $surveys = $query->latest()->get();

        // Real KPI Counts (a wizard draft is not a survey request yet)
        $totalRequests     = \App\Support\BranchRead::query(DgpsSurvey::class, 'dgps.view')->where('survey_status', '!=', 'draft')->count();
        $fieldSurveyCount  = \App\Support\BranchRead::query(DgpsSurvey::class, 'dgps.view')->where('survey_status', 'in_progress')->count();
        $reportsReadyCount = \App\Support\BranchRead::query(DgpsSurvey::class, 'dgps.view')->where('survey_status', 'completed')->count();
        $gtmUploadedCount  = \App\Support\BranchRead::query(DgpsSurvey::class, 'dgps.view')->where('report_status', 'verified')->count();

        return view('pages.dgps_survey.index', compact(
            'surveys',
            'totalRequests',
            'fieldSurveyCount',
            'reportsReadyCount',
            'gtmUploadedCount'
        ));
    }

    /* ------------------------------------------------------------------
     |  WIZARD (DB draft — Lease / Mining / EC / Compliance parity)
     |  1 Request · 2 Field Survey · 3 Process & Upload · 4 Handling Team
     |  5 Payment · 6 Review & Submit
     |  The survey is saved as a draft (survey_status "draft") from Step 1.
     |  The Step 3 checklist comes from the document master (module "dgps").
     * ------------------------------------------------------------------ */

    public const WIZARD_STEPS = 6;
    private const MODULE_CODE = 'dgps';

    /** Survey being edited (session / ?resume=), or null. */
    private function wizardSurvey(Request $request): ?DgpsSurvey
    {
        if ($request->boolean('new')) {
            session()->forget(['dgps_wizard', 'dgps_wizard_id']);
        }
        if ($request->filled('resume')) {
            $s = DgpsSurvey::find((int) $request->input('resume'));
            if ($s) {
                \App\Services\ApplicationEditAccess::guardIntake('dgps', $s, $s ? route('dgps-survey.show', $s->id) : url()->previous());
                session(['dgps_wizard_id' => $s->id]);
                return $s;
            }
        }
        $id = session('dgps_wizard_id');
        $s = $id ? DgpsSurvey::find($id) : null;
        if ($s) {
            \App\Services\ApplicationEditAccess::guardIntake('dgps', $s, $s ? route('dgps-survey.show', $s->id) : url()->previous());
        }
        return $s;
    }

    /** A completed survey is locked: staff are sent back to the dossier, only a Super Admin may edit. */
    private function guardCompleted(?DgpsSurvey $s): void
    {
        if ($s) {
            \App\Support\CompletedEdit::guard($s->isCompleted(), route('dgps-survey.show', $s->id));
        }
    }

    /** DGPS master folders, in order. */
    private function masterFolders()
    {
        $moduleId = DB::table('modules')->where('code', self::MODULE_CODE)->value('id');
        return Folder::where('module_id', $moduleId)->where('status', 1)->orderBy('sort_order')->orderBy('id')->get();
    }

    /** DGPS folder id by name (for documents carried over from EC). */
    public static function folderIdByName(string $name): ?int
    {
        return Folder::activeFor(self::MODULE_CODE)->where('name', $name)->value('id')
            ?: Folder::activeFor(self::MODULE_CODE)->orderBy('sort_order')->orderBy('id')->value('id');
    }

    /** One checklist row for every active master document field (existing rows are kept). */
    private function ensureDocumentSlots(DgpsSurvey $s): void
    {
        foreach ($this->masterFolders() as $folder) {
            $fields = DocumentField::where('folder_id', $folder->id)->where('status', 1)->orderBy('sort_order')->get();
            foreach ($fields as $field) {
                $exists = DgpsDocument::where('dgps_survey_id', $s->id)
                    ->where(function ($q) use ($field, $folder) {
                        $q->where('document_field_id', $field->id)
                          ->orWhere(fn ($q2) => $q2->whereNull('document_field_id')->where('folder_id', $folder->id)->where('document_name', $field->name));
                    })->exists();
                if (!$exists) {
                    DgpsDocument::create([
                        'dgps_survey_id'    => $s->id,
                        'folder_id'         => $folder->id,
                        'document_field_id' => $field->id,
                        'document_name'     => $field->name,
                        'is_mandatory'      => (bool) $field->required,
                        'is_custom'         => false,
                        'status'            => 'pending',
                    ]);
                }
            }
        }
    }

    private function docPayload(DgpsDocument $d): array
    {
        $has = $d->hasFile();
        $size = $has ? (int) ($d->file_size ?: @filesize(DgpsDocument::absolutePathFor($d->file_path))) : 0;
        $name = $d->file_name ?: ($d->file_path ? basename($d->file_path) : null);
        return [
            'id'        => $d->id,
            'name'      => $d->document_name,
            'mandatory' => (bool) $d->is_mandatory,
            'custom'    => (bool) $d->is_custom,
            'uploaded'  => $has,
            'file_name' => $has ? $name : null,
            'file_url'  => $has ? $d->publicUrl() : null,
            'file_size' => $has ? ($size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB') : null,
            'ext'       => $has ? strtolower(pathinfo((string) $name, PATHINFO_EXTENSION)) : null,
        ];
    }

    /** [ [folder, docs payload], ... ] for the checklist sections. */
    private function documentGroups(DgpsSurvey $s): array
    {
        $order = DocumentField::whereIn('id', DgpsDocument::where('dgps_survey_id', $s->id)->whereNotNull('document_field_id')->pluck('document_field_id'))
            ->pluck('sort_order', 'id');
        $all = DgpsDocument::where('dgps_survey_id', $s->id)->get();
        $groups = [];
        foreach ($this->masterFolders() as $folder) {
            $rows = $all->where('folder_id', $folder->id)
                ->sortBy(fn ($d) => [$d->is_custom ? 1 : 0, $order[$d->document_field_id] ?? 999, $d->id])->values();
            $groups[] = ['folder' => $folder, 'docs' => $rows->map(fn ($d) => $this->docPayload($d))->all()];
        }
        // rows saved under a folder of another module (older data) are shown at the end
        $known = collect($groups)->pluck('folder.id')->all();
        $orphans = $all->reject(fn ($d) => in_array($d->folder_id, $known));
        if ($orphans->isNotEmpty()) {
            $groups[] = ['folder' => (object) ['id' => 0, 'name' => 'Other Documents'], 'docs' => $orphans->values()->map(fn ($d) => $this->docPayload($d))->all()];
        }
        return $groups;
    }

    /** Names of mandatory documents still missing. */
    private function missingMandatory(DgpsSurvey $s): array
    {
        return DgpsDocument::where('dgps_survey_id', $s->id)->where('is_mandatory', true)->get()
            ->reject(fn ($d) => $d->hasFile())->pluck('document_name')->values()->all();
    }

    /**
     * 6-Step DGPS Wizard
     */
    public function wizard(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS, 404);
        $survey = $request->attributes->get('correctionRecord') ?? $this->wizardSurvey($request);
        if (!$survey && $step > 1) {
            return redirect()->route('dgps-survey.step', 1);
        }
        $survey?->load(['customer', 'leaseApplication', 'miningApplication', 'environmentProject', 'ecCertificate']);

        $data = compact('step', 'survey');
        if ($step === 1) {
            $data['customers'] = Customer::orderBy('customer_name')
                ->get(['id', 'customer_name', 'company_name', 'mimas_no', 'mobile_num', 'email', 'address']);
            $data['leaseApps'] = LeaseApplication::with(['district:id,name', 'landParcels.district:id,name'])
                ->whereNotNull('customer_id')->orderBy('application_no')
                ->get(['id', 'application_no', 'customer_id', 'area_extent_ha', 'village', 'taluk', 'district_id']);
            $data['miningApps'] = \App\Models\MiningApplication::with('district:id,name')->whereNotNull('customer_id')->orderBy('application_no')
                ->get(['id', 'application_no', 'customer_id', 'lease_application_id', 'area_extent_ha', 'village', 'taluk', 'district_id']);
            $data['envProjects'] = EnvironmentProject::with('miningApplication:id,area_extent_ha,village,taluk', 'leaseApplication:id,area_extent_ha,village,taluk', 'district:id,name')
                ->where('project_code', 'not like', 'ENV-DRAFT-%')->whereNotNull('customer_id')
                ->orderBy('project_code')
                ->get(['id', 'project_code', 'project_name', 'customer_id', 'district_id', 'location', 'lease_application_id', 'mining_application_id']);
            $data['ecCertificates'] = EcCertificate::where('status', '!=', 'draft')->orderBy('ec_ref_no')
                ->get(['id', 'ec_ref_no', 'environment_project_id', 'customer_id']);

            // "Start DGPS" from an EC project / certificate pre-selects the links only
            $pre = ['customer' => null, 'project' => null, 'ec' => null];
            if (!$survey) {
                if ($request->filled('ec_id') && ($ec = EcCertificate::find((int) $request->input('ec_id')))) {
                    $pre = ['customer' => $ec->customer_id ?: $ec->environmentProject?->customer_id, 'project' => $ec->environment_project_id, 'ec' => $ec->id];
                } elseif ($request->filled('project_id') && ($p = EnvironmentProject::find((int) $request->input('project_id')))) {
                    $pre = ['customer' => $p->customer_id, 'project' => $p->id, 'ec' => $p->ecCertificates()->value('id')];
                } elseif ($request->filled('customer_id')) {
                    $pre['customer'] = (int) $request->input('customer_id');
                }
            }
            $data['pre'] = $pre;
        }
        if ($step === 3 || $step === 6) {
            if (!$request->attributes->has('correctionRecord')) $this->ensureDocumentSlots($survey);
            $data['docGroups'] = $this->documentGroups($survey);
            $data['missing'] = $this->missingMandatory($survey);
        }
        if ($step === 4 || $step === 6) {
            $data['handlers'] = ApplicationHandler::where('application_type', 'dgps')->where('application_id', $survey->id)->orderBy('sort_order')->get();
        }

        return view('pages.dgps_survey.wizard', $data);
    }

    /**
     * Save one step into the draft, then continue (or exit with "Save Draft & Exit").
     */
    public function saveStep(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS - 1, 404);
        $survey = $this->wizardSurvey($request);
        if (!$survey && $step > 1) {
            return redirect()->route('dgps-survey.step', 1)->with('error', 'Start with the survey request.');
        }
        $exit = $request->boolean('exit');
        $areaRule = ['nullable', 'string', 'max:50', 'regex:/^\d+(\.\d+){0,2}$/'];

        // Step 1 "New customer": create the customer from the typed details (customer_id is then set)
        if ($step === 1) {
            \App\Support\NewCustomerFromRequest::apply($request);
        }

        $rules = match ($step) {
            1 => [
                'customer_id'            => 'required|integer|exists:customers,id',
                'lease_application_id'   => 'nullable|integer|exists:lease_applications,id',
                'mining_application_id'  => 'nullable|integer|exists:mining_applications,id',
                'environment_project_id' => 'nullable|integer|exists:environment_projects,id',
                'ec_certificate_id'      => 'nullable|integer|exists:ec_certificates,id',
                'lease_area_ha'          => $areaRule,
                'location'               => 'required|string|max:255',
            ],
            2 => [
                'survey_date'          => ($exit ? 'nullable' : 'required') . '|date',
                'field_book_no'        => 'nullable|string|max:100',
                'instrument_model'     => 'nullable|string|max:100',
                'instrument_serial_no' => 'nullable|string|max:100',
                'surveyed_area_ha'     => $areaRule,
                'area_discrepancy_ha'  => ['nullable', 'string', 'max:50'],
                'survey_team_notes'    => 'nullable|string|max:2000',
            ],
            4 => [
                'handlers'               => 'nullable|array',
                'handlers.*.person_name' => 'nullable|string|max:255',
                'handlers.*.role'        => 'nullable|required_with:handlers.*.person_name|string|max:255',
                'handlers.*.notes'       => 'nullable|string|max:500',
            ],
            5 => [
                'product_value'  => 'nullable|numeric|min:0',
                'paid_amount'    => 'nullable|numeric|min:0',
                'payment_status' => 'nullable|in:pending,partial,paid,free',
                'waiver_reason'  => 'required_if:payment_status,free|nullable|string|min:5|max:1000',
                'payment_notes'  => 'nullable|string|max:1000',
                'payment_remark' => 'nullable|string|max:1000',
            ],
            default => [],
        };
        $data = $request->validate($rules, [
            'customer_id.required'          => 'Select the customer (type the Customer Unique ID).',
            'location.required'             => 'Enter the survey location (village / taluk).',
            'lease_area_ha.regex'           => 'Enter the area as a number (e.g. 3.85) or Ha.Are.Sq.m (e.g. 2.45.50).',
            'surveyed_area_ha.regex'        => 'Enter the area as a number (e.g. 3.85) or Ha.Are.Sq.m (e.g. 2.45.50).',
            'survey_date.required'          => 'Enter the field survey date.',
            'handlers.*.role.required_with' => 'Enter the role for this person.',
            'waiver_reason.required_if'     => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'             => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'           => 'Remark may not be longer than 1000 characters.',
        ]);

        // Links must belong to the chosen customer / project
        if ($step === 1) {
            $errs = [];
            $cid = (int) $data['customer_id'];
            if (!empty($data['lease_application_id']) && (int) LeaseApplication::whereKey($data['lease_application_id'])->value('customer_id') !== $cid) {
                $errs['lease_application_id'] = 'This lease belongs to another customer.';
            }
            $proj = !empty($data['environment_project_id']) ? EnvironmentProject::find($data['environment_project_id']) : null;
            if ($proj && (int) $proj->customer_id !== $cid) {
                $errs['environment_project_id'] = 'This EC project belongs to another customer.';
            }
            $mine = !empty($data['mining_application_id']) ? \App\Models\MiningApplication::find($data['mining_application_id']) : null;
            if ($mine && (int) $mine->customer_id !== $cid) {
                $errs['mining_application_id'] = 'This mining plan belongs to another customer.';
            } elseif ($mine && $proj && $proj->mining_application_id && (int) $proj->mining_application_id !== (int) $mine->id) {
                $errs['mining_application_id'] = 'This mining plan is not the one behind the selected EC project.';
            }
            if (!empty($data['ec_certificate_id'])) {
                $ec = EcCertificate::find($data['ec_certificate_id']);
                if ($ec->isDraft()) {
                    $errs['ec_certificate_id'] = 'This EC certificate is not issued yet.';
                } elseif ($proj && (int) $ec->environment_project_id !== (int) $proj->id) {
                    $errs['ec_certificate_id'] = 'This EC certificate belongs to another project.';
                }
            }
            if ($errs) {
                return back()->withErrors($errs)->withInput();
            }
        }

        // Step 3: every mandatory document before continuing
        if ($step === 3 && !$exit) {
            $this->ensureDocumentSlots($survey);
            if ($missing = $this->missingMandatory($survey)) {
                return back()->withErrors(['documents' => 'Upload the mandatory documents first: ' . implode(', ', $missing) . '.']);
            }
        }

        DB::transaction(function () use ($step, $data, $request, &$survey) {
            if ($step === 1) {
                $proj = !empty($data['environment_project_id']) ? EnvironmentProject::find($data['environment_project_id']) : null;
                // Mining plan: chosen directly (e.g. a work type that ends at Mining), else the one behind the EC project
                $mine = !empty($data['mining_application_id']) ? \App\Models\MiningApplication::find($data['mining_application_id']) : null;
                $attrs = [
                    'customer_id'            => (int) $data['customer_id'],
                    'lease_application_id'   => $data['lease_application_id'] ?? ($proj?->lease_application_id) ?? ($mine?->lease_application_id),
                    'mining_application_id'  => $mine?->id ?? $proj?->mining_application_id,
                    'environment_project_id' => $proj?->id,
                    'ec_certificate_id'      => $data['ec_certificate_id'] ?? null,
                    'lease_area_ha'          => ($data['lease_area_ha'] ?? '') !== '' ? trim($data['lease_area_ha']) : null,
                    'location'               => trim($data['location']),
                ];
                // Linked EC project: join the same master pipeline / Common ID
                if ($proj && $proj->master_project_id) {
                    $attrs['master_project_id'] = $proj->master_project_id;
                    $attrs['common_id'] = $proj->common_id;
                } elseif ($mine && $mine->master_project_id) {
                    $attrs['master_project_id'] = $mine->master_project_id;
                    $attrs['common_id'] = $mine->common_id;
                }
                if ($survey) {
                    $survey->update($attrs);
                } else {
                    $survey = DgpsSurvey::create($attrs + [
                        'survey_no'      => $this->nextNumber(DgpsSurvey::class, 'survey_no', 'DGPS-' . date('Y') . '-'),
                        'survey_status'  => 'draft',
                        'report_status'  => 'pending',
                        'product_value'  => 0,
                        'paid_amount'    => 0,
                        'pending_amount' => 0,
                        'payment_status' => 'pending',
                        'created_by'     => Auth::id(),
                    ]);
                    $this->logSurvey($survey, 'draft_saved', "DGPS survey draft {$survey->survey_no} started.");
                }
                session(['dgps_wizard_id' => $survey->id]);
                $this->ensureDocumentSlots($survey);
            } elseif ($step === 2) {
                $survey->update([
                    'survey_date'          => $data['survey_date'] ?? null,
                    'field_book_no'        => ($data['field_book_no'] ?? '') !== '' ? trim($data['field_book_no']) : null,
                    'instrument_model'     => ($data['instrument_model'] ?? '') !== '' ? trim($data['instrument_model']) : null,
                    'instrument_serial_no' => ($data['instrument_serial_no'] ?? '') !== '' ? trim($data['instrument_serial_no']) : null,
                    'surveyed_area_ha'     => ($data['surveyed_area_ha'] ?? '') !== '' ? trim($data['surveyed_area_ha']) : null,
                    'area_discrepancy_ha'  => ($data['area_discrepancy_ha'] ?? '') !== '' ? trim($data['area_discrepancy_ha']) : null,
                    'survey_team_notes'    => ($data['survey_team_notes'] ?? '') !== '' ? trim($data['survey_team_notes']) : null,
                ]);
            } elseif ($step === 4) {
                ApplicationHandler::where('application_type', 'dgps')->where('application_id', $survey->id)->delete();
                $order = 1;
                foreach ((array) ($data['handlers'] ?? []) as $h) {
                    $name = trim((string) ($h['person_name'] ?? ''));
                    if ($name === '') continue;
                    ApplicationHandler::create([
                        'application_type' => 'dgps',
                        'application_id'   => $survey->id,
                        'handlerable_type' => DgpsSurvey::class,
                        'handlerable_id'   => $survey->id,
                        'name'             => $name,
                        'role'             => trim((string) ($h['role'] ?? '')),
                        'notes'            => trim((string) ($h['notes'] ?? '')) ?: null,
                        'sort_order'       => $order++,
                    ]);
                }
            } elseif ($step === 5) {
                [$pv, $pa, $pe, $status, $waiverCols] = $this->surveyPaymentFields($request, $survey);
                if ($status !== 'free') {
                    \App\Support\PaymentConsistency::assert($request->input('payment_status') ?: null, $pv, $pa);
                }
                $wasFree = $survey->isFree();
                $note = $status === 'free' ? null : (($data['payment_notes'] ?? '') !== '' ? trim($data['payment_notes']) : null);
                $survey->update(['product_value' => $pv, 'paid_amount' => $pa, 'pending_amount' => $pe, 'payment_status' => $status, 'payment_remark' => (trim((string) ($data['payment_remark'] ?? '')) ?: null), 'payment_notes' => $note] + $waiverCols);
                ApplicationPayment::updateOrCreate(
                    ['application_type' => 'dgps', 'application_id' => $survey->id],
                    [
                        'payable_type'   => DgpsSurvey::class,
                        'payable_id'     => $survey->id,
                        'product_value'  => $pv,
                        'paid_amount'    => $pa,
                        'pending_amount' => $pe,
                        'payment_status' => $status,
                        'notes'          => $status === 'free' ? 'Fee waived (Free): ' . ($waiverCols['waiver_reason'] ?? '') : $note,
                    ]
                );
                if ($status === 'free' && !$wasFree) {
                    $this->logSurvey($survey, 'fee_waived', 'Fee waived (Free). Quoted value ₹' . inr((float) $waiverCols['waived_amount']) . '. Reason: ' . $waiverCols['waiver_reason']);
                } elseif ($wasFree && $status !== 'free') {
                    $this->logSurvey($survey, 'fee_waiver_removed', "Fee waiver removed; payment status is now {$status}.");
                }
            }
        });

        if ($exit) {
            session()->forget('dgps_wizard_id');
            return redirect()->route('dgps-survey.index')
                ->with('success', "DGPS survey {$survey->survey_no} saved as a draft. Use Resume to continue it later.");
        }
        $targetStep = (int) $request->input('target_step', $step + 1);
        $nextStep = ($targetStep > $step && $targetStep <= self::WIZARD_STEPS) ? $targetStep : ($step + 1);
        return redirect()->route('dgps-survey.step', ['step' => $nextStep, 'resume' => $survey->id]);
    }

    /** [value, paid, pending, status, waiverColumns] — Lease / Mining / EC "Free" parity. */
    private function surveyPaymentFields(Request $request, ?DgpsSurvey $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        // Receipts issued in Accounts: the paid amount is fixed and the fee cannot be made Free
        if ($existing && ($request->has('paid_amount') || $status === 'free')) {
            \App\Support\ReceiptLock::assert('dgps', $existing->id, $status, (float) $request->input('paid_amount', 0), (float) ($existing->paid_amount ?? 0));
        }
        if ($status === 'free') {
            $wasFree = $existing && $existing->isFree();
            return [0.0, 0.0, 0.0, 'free', [
                'waived_amount' => (float) $request->input('product_value', 0),
                'waiver_reason' => trim((string) $request->input('waiver_reason')),
                'waived_by'     => ($wasFree && $existing->waived_by) ? $existing->waived_by : Auth::id(),
                'waived_at'     => ($wasFree && $existing->waived_at) ? $existing->waived_at : now(),
            ]];
        }
        $value = (float) $request->input('product_value', 0);
        $paid = (float) $request->input('paid_amount', 0);
        $pending = max(0, $value - $paid);
        $status = $status ?: ($paid <= 0 ? 'pending' : ($pending <= 0 ? 'paid' : 'partial'));
        return [$value, $paid, $pending, $status, ['waived_amount' => null, 'waiver_reason' => null, 'waived_by' => null, 'waived_at' => null]];
    }

    private function logSurvey(DgpsSurvey $s, string $action, string $description): void
    {
        ActivityLog::create([
            'loggable_type' => DgpsSurvey::class,
            'loggable_id'   => $s->id,
            'user_id'       => Auth::id(),
            'action'        => $action,
            'description'   => $description,
            'created_at'    => now(),
        ]);
    }

    /**
     * Step 6: submit (draft -> scheduled). A submitted survey just saves.
     */
    public function store(Request $request)
    {
        $survey = $this->wizardSurvey($request);
        if (!$survey) {
            return redirect()->route('dgps-survey.step', 1)->with('error', 'Start with the survey request.');
        }
        if (!$survey->customer_id || !$survey->location) {
            return redirect()->route('dgps-survey.step', ['step' => 1, 'resume' => $survey->id])->with('error', 'Complete the survey request before submitting.');
        }
        if (!$survey->survey_date) {
            return redirect()->route('dgps-survey.step', ['step' => 2, 'resume' => $survey->id])->with('error', 'Enter the field survey date before submitting.');
        }
        $this->ensureDocumentSlots($survey);
        if ($missing = $this->missingMandatory($survey)) {
            return redirect()->route('dgps-survey.step', ['step' => 3, 'resume' => $survey->id])
                ->withErrors(['documents' => 'Upload the mandatory documents first: ' . implode(', ', $missing) . '.']);
        }

        $wasDraft = $survey->isDraft();
        if (\App\Support\CompletedEdit::isOverride($survey->isCompleted())) {
            \App\Support\CompletedEdit::audit($survey, "DGPS survey {$survey->survey_no}");
        }
        if ($wasDraft) {
            $survey->update(['survey_status' => 'scheduled']);
            // Master pipeline: link this survey and move the active stage to DGPS
            if ($survey->master_project_id) {
                try {
                    app(\App\Services\MasterPipelineService::class)->syncModuleMove($survey->master_project_id, 'survey_dgps', $survey, Auth::user());
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('Master pipeline sync failed (dgps): ' . $e->getMessage());
                }
            }
        }
        $this->logSurvey($survey, $wasDraft ? 'submitted' : 'updated', $wasDraft
            ? "DGPS survey {$survey->survey_no} submitted."
            : "DGPS survey {$survey->survey_no} updated from the wizard.");
        session()->forget(['dgps_wizard', 'dgps_wizard_id']);

        return redirect()->route('dgps-survey.show', $survey->id)
            ->with('success', "DGPS Survey {$survey->survey_no} " . ($wasDraft ? 'saved.' : 'updated.'));
    }

    /**
     * Show Survey Dossier
     */
    public function show($id)
    {
        $survey = \App\Support\BranchRead::query(DgpsSurvey::class, 'dgps.view')->with(['customer', 'leaseApplication', 'miningApplication', 'environmentProject', 'ecCertificate', 'handlers', 'payments', 'documents', 'points', 'surveyor'])->findOrFail($id);
        if ($survey->isDraft() && \App\Http\Middleware\DraftAccess::canResume('dgps')) {
            return redirect()->route('dgps-survey.step', ['step' => 1, 'resume' => $survey->id]);
        }
        if (!$survey->isDraft() && DgpsSurvey::whereKey($survey->id)->exists()) {
            $this->ensureDocumentSlots($survey);
        }
        $survey->load('documents');
        $docGroups = $this->documentGroups($survey);
        $canEditDocs = !$survey->isDraft() && \App\Models\Scopes\BranchScope::matchesBranch($survey, Auth::user())
            && Auth::user()->canAny(['dgps.edit', 'dgps.create']);
        return view('pages.dgps_survey.show', compact('survey', 'docGroups', 'canEditDocs'));
    }

    /**
     * Upload a checklist document (direct file or chunked upload token).
     * Saved under public/uploads/dgps/{survey no}.
     */
    public function uploadDocument(Request $request)
    {
        $allowed = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z',
            'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'dwg', 'dxf', 'shp', 'dat', 'rnx', 'obs', 'las', 'laz', 'ply', 'xyz',
        ];
        $request->validate([
            'doc_id'       => 'required|integer|exists:dgps_documents,id',
            'upload_token' => 'nullable|string|max:100',
            'file'         => 'required_without:upload_token|nullable|file|max:52428800',
        ]);
        $doc = DgpsDocument::with('dgpsSurvey')->findOrFail($request->input('doc_id'));
        $survey = $doc->dgpsSurvey;
        abort_unless($survey, 404);
        $this->guardCompleted($survey);

        $dir = $survey->uploadDir();
        File::ensureDirectoryExists(public_path($dir), 0755, true);

        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', Auth::id())->firstOrFail();
            $srcRel = $upload->isAssembled()
                ? $upload->file_path
                : app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'dgps', $survey->id)['file_path'];
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            // RINEX observation files use the year as extension (e.g. .26o)
            if (!in_array($ext, $allowed, true) && !preg_match('/^\d{2}[ondgl]$/', $ext)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $relPath = $dir . '/' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            if (!@rename(public_path($srcRel), public_path($relPath))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $upload->update(['target_module' => 'dgps', 'reference_id' => $survey->id, 'status' => 'completed']);
        } else {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true) && !preg_match('/^\d{2}[ondgl]$/', $ext)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $file->move(public_path($dir), $name);
            $relPath = $dir . '/' . $name;
        }

        if ($doc->file_path && $doc->file_path !== $relPath) {
            DgpsDocument::deleteStoredFile($doc->file_path);
        }
        $doc->update([
            'file_name'   => substr($origName, 0, 255),
            'file_path'   => $relPath,
            'file_size'   => @filesize(public_path($relPath)) ?: null,
            'status'      => 'uploaded',
            'uploaded_by' => Auth::id(),
        ]);

        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' uploaded.", 'doc' => $this->docPayload($doc->fresh())]);
    }

    /**
     * Remove a document's file (an "Add Document" row is removed entirely).
     */
    public function removeDocument(Request $request)
    {
        $request->validate(['doc_id' => 'required|integer|exists:dgps_documents,id']);
        $doc = DgpsDocument::with('dgpsSurvey')->findOrFail($request->input('doc_id'));
        $this->guardCompleted($doc->dgpsSurvey);
        DgpsDocument::deleteStoredFile($doc->file_path);
        if ($doc->is_custom || !$doc->document_field_id) {
            $doc->delete();
            return response()->json(['status' => 1, 'success' => true, 'message' => 'Document removed.', 'removed' => true]);
        }
        $doc->update(['file_name' => null, 'file_path' => null, 'file_size' => null, 'status' => 'pending', 'uploaded_by' => null]);
        return response()->json(['status' => 1, 'success' => true, 'message' => 'File removed.', 'doc' => $this->docPayload($doc->fresh())]);
    }

    /** Mandatory / Optional for this survey only. */
    public function setDocumentRequirement(Request $request)
    {
        $data = $request->validate([
            'doc_id'       => 'required|integer|exists:dgps_documents,id',
            'is_mandatory' => 'required|boolean',
        ]);
        $doc = DgpsDocument::with('dgpsSurvey')->findOrFail($data['doc_id']);
        $this->guardCompleted($doc->dgpsSurvey);
        $doc->update(['is_mandatory' => (bool) $data['is_mandatory']]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' is now " . ($doc->is_mandatory ? 'mandatory.' : 'optional.'), 'doc' => $this->docPayload($doc)]);
    }

    /** "Add Document": an extra checklist row in one DGPS folder. */
    public function addCustomDocument(Request $request)
    {
        $folderIds = $this->masterFolders()->pluck('id')->all();
        $data = $request->validate([
            'survey_id'     => 'required|integer|exists:dgps_surveys,id',
            'folder_id'     => ['required', 'integer', \Illuminate\Validation\Rule::in($folderIds)],
            'document_name' => 'required|string|min:2|max:255',
            'is_mandatory'  => 'nullable|boolean',
        ], ['document_name.required' => 'Enter the document name.', 'folder_id.in' => 'Choose a DGPS folder.']);
        $this->guardCompleted(DgpsSurvey::find($data['survey_id']));
        $name = trim($data['document_name']);
        if (DgpsDocument::where('dgps_survey_id', $data['survey_id'])->where('folder_id', $data['folder_id'])->where('document_name', $name)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['document_name' => 'A document with this name is already in the list.']);
        }
        $doc = DgpsDocument::create([
            'dgps_survey_id' => $data['survey_id'],
            'folder_id'      => $data['folder_id'],
            'document_name'  => $name,
            'is_mandatory'   => (bool) ($data['is_mandatory'] ?? false),
            'is_custom'      => true,
            'status'         => 'pending',
        ]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$name}' added.", 'doc' => $this->docPayload($doc)]);
    }

    /** Stream a stored document (also older files on the storage disk). */
    public function downloadDocument(Request $request, int $id)
    {
        $doc = DgpsDocument::findOrFail($id);
        $path = DgpsDocument::absolutePathFor($doc->file_path);
        abort_unless($path, 404);
        return $request->boolean('inline')
            ? response()->file($path)
            : response()->download($path, $doc->file_name ?: basename($path));
    }
}
