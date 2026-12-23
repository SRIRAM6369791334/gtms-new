<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PptApplication;
use App\Models\PptLandParcel;
use App\Models\PptDocument;
use App\Models\Customer;
use App\Models\District;
use App\Models\Mineral;
use App\Models\EnvironmentProject;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use App\Models\ChunkedUpload;
use App\Services\ChunkedUploadService;

class PptDepartmentController extends Controller
{
    use \App\Http\Controllers\Concerns\WizardStoreHelpers;

    /**
     * Master Index Listing (Dynamic Database Records & KPI Cards)
     */
    public function index(Request $request)
    {
        $query = \App\Support\BranchRead::query(PptApplication::class, 'ppt.view')->with(['customer', 'district', 'mineral', 'documents', 'environmentProject']);

        // Search filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('application_no', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($status = $request->input('status')) {
            if ($status === 'validation') {
                $query->whereIn('status', ['draft', 'agenda_scheduled']);
            } elseif ($status === 'approved') {
                $query->whereIn('status', ['presented', 'approved']);
            } elseif ($status === 'archived') {
                $query->where('status', 'archived');
            }
        }

        $applications = $query->latest()->get();

        $districts = District::where('status', 1)->orderBy('name')->get();
        $minerals  = Mineral::where('status', 1)->orderBy('name')->get();

        // Real KPI Counts
        $totalCount      = \App\Support\BranchRead::query(PptApplication::class, 'ppt.view')->count();
        $validationCount = \App\Support\BranchRead::query(PptApplication::class, 'ppt.view')->whereIn('status', ['draft', 'agenda_scheduled'])->count();
        $approvedCount   = \App\Support\BranchRead::query(PptApplication::class, 'ppt.view')->whereIn('status', ['presented', 'approved'])->count();
        $archivedCount   = \App\Support\BranchRead::query(PptApplication::class, 'ppt.view')->where('status', 'archived')->count();

        return view('pages.ppt_department.index', compact(
            'applications',
            'totalCount',
            'validationCount',
            'approvedCount',
            'archivedCount',
            'districts',
            'minerals'
        ));
    }

    /* ------------------------------------------------------------------
     |  WIZARD (DB draft — Lease / Mining / EC parity)
     |  1 Client · 2 District · 3 Mineral · 4 Documents · 5 Handling Team
     |  6 Payment · 7 Review. The application is saved as a draft from Step 1
     |  (status "draft"); every "Save & Continue" / "Save Draft & Exit" writes
     |  to it, documents upload straight into it, and Step 7 submits it.
     * ------------------------------------------------------------------ */

    public const WIZARD_STEPS = 7;
    private const PPT_MODULE_CODE = 'ppt';

    /** Draft being edited in this session (or ?resume=), or null for a new one. */
    private function wizardApplication(Request $request): ?PptApplication
    {
        if ($request->boolean('new')) {
            session()->forget(['ppt_wizard', 'ppt_wizard_id']);
            return null;
        }
        if ($request->filled('resume')) {
            $app = PptApplication::find((int) $request->input('resume'));
            if ($app) {
                \App\Services\ApplicationEditAccess::guardIntake('ppt', $app, $app ? route('ppt-department.show', $app->id) : url()->previous());
                session(['ppt_wizard_id' => $app->id]);
                return $app;
            }
        }
        $id = session('ppt_wizard_id');
        $app = $id ? PptApplication::find($id) : null;
        \App\Services\ApplicationEditAccess::guardIntake('ppt', $app, $app ? route('ppt-department.show', $app->id) : url()->previous());
        return $app;
    }

    /** A completed (approved) application is locked: staff go back to the dossier, only a Super Admin may edit. */
    private function guardCompleted(?PptApplication $app): void
    {
        if ($app) {
            \App\Support\CompletedEdit::guard($app->isCompleted(), route('ppt-department.show', $app->id));
        }
    }

    private function pptFolders()
    {
        $moduleId = DB::table('modules')->where('code', self::PPT_MODULE_CODE)->value('id');
        // status 0 = entry no longer used (e.g. CER Affidavit)
        return \App\Models\Folder::where('module_id', $moduleId)->where('status', 1)->orderBy('sort_order')->get();
    }

    /**
     * Checklist rows for the application: the master document fields of each
     * PPT folder, or (when a folder has no fields configured) one row named
     * after the folder. Existing rows are kept.
     */
    private function ensureDocumentSlots(PptApplication $app): void
    {
        $useEcSlot = $app->usesEnvironmentalClearanceSlot();
        foreach ($this->pptFolders() as $folder) {
            $fields = \App\Models\DocumentField::where('folder_id', $folder->id)->where('status', 1)->orderBy('sort_order')->get();
            if ($fields->isNotEmpty()) {
                foreach ($fields as $field) {
                    PptDocument::firstOrCreate(
                        ['ppt_application_id' => $app->id, 'folder_id' => $folder->id, 'document_field_id' => $field->id],
                        ['document_name' => $field->name, 'is_mandatory' => (bool) $field->required, 'status' => 'pending']
                    );
                }
            } else {
                $isTorFolder = strcasecmp(trim((string) $folder->name), 'Terms of Reference') === 0;
                $slotName = ($isTorFolder && $useEcSlot) ? PptDocument::B2_FINAL_DOC_NAME : $folder->name;

                $existing = PptDocument::where('ppt_application_id', $app->id)
                    ->where('folder_id', $folder->id)
                    ->whereNull('document_field_id')
                    ->get()
                    ->first(fn ($d) => in_array($d->document_name, [$folder->name, PptDocument::B2_FINAL_DOC_NAME], true));

                if ($existing) {
                    if ($isTorFolder && $existing->document_name !== $slotName) {
                        $existing->update(['document_name' => $slotName]);
                    }
                } else {
                    PptDocument::create([
                        'ppt_application_id' => $app->id,
                        'folder_id'          => $folder->id,
                        'document_name'      => $slotName,
                        'is_mandatory'       => false,
                        'status'             => 'pending',
                    ]);
                }
            }
        }
    }

    /** Folder tabs + rows for the wizard's Documents step. */
    /**
     * The PPT master entries are the statutory documents themselves (Documents,
     * EDS & EDS Reply, Demand Note & Challan, SEAC Agenda ...), so the wizard
     * shows ONE list of documents in master order — not one tab per entry.
     * Documents added with "Add Document" follow at the end.
     */
    private function documentsPayload(PptApplication $app): array
    {
        $folders = $this->pptFolders();
        $docs = \App\Support\PptDocumentOrder::sort(PptDocument::with('folder')->where('ppt_application_id', $app->id)->get(), $folders);

        return [[
            'id'   => $folders->first()?->id,   // custom documents are filed under the first entry
            'name' => 'PPT Documents',
            'docs' => $docs->map(function ($d) use ($app) {
                    $size = (int) $d->file_size;
                    return [
                        'id'         => $d->id,
                        'name'       => $d->document_name,
                        'mandatory'  => $d->isMandatory(),
                        'is_custom'  => $d->isCustomSlot(),
                        'status'     => $d->status,
                        'file_name'  => $d->file_name,
                        'file_url'   => $d->publicUrl(),
                        'file_size'  => $d->file_path ? ($size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB') : null,
                        'upload_url' => route('ppt-department.documents.upload', [$app->id, $d->id]),
                        'remove_url' => route('ppt-department.documents.remove', [$app->id, $d->id]),
                        'req_url'    => route('ppt-department.documents.requirement', [$app->id, $d->id]),
                    ];
                })->all(),
        ]];
    }

    /**
     * Step-by-Step Interactive Wizard
     */
    public function wizard(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS, 404);

        $app = $request->attributes->get('correctionRecord') ?? $this->wizardApplication($request);
        // Steps after 1 need the draft that Step 1 creates
        if (!$app && $step > 1) {
            return redirect()->route('ppt-department.step', 1);
        }
        if ($app) {
            $app->load(['customer', 'district', 'mineral', 'handlers', 'payments', 'documents']);
            if ($step >= 4) {
                if (!$request->attributes->has('correctionRecord')) $this->ensureDocumentSlots($app);
            }
        }

        // Datalist for the Customer Unique ID lookup / client picker (no contact data in the page)
        $customers = Customer::orderBy('customer_name')->get(['id', 'customer_name', 'company_name', 'mimas_no']);
        $districts = District::where('status', 1)->orderBy('name')->get(['id', 'name']);
        $minerals  = Mineral::where('status', 1)->orderBy('name')->get(['id', 'name']);
        $docs      = ($app && $step >= 4) ? $this->documentsPayload($app) : [];
        // Revision loop: where this application can be sent back after the SEAC / SEIAA Agenda
        $revisionTargets = $app
            ? app(\App\Services\PptRevisionService::class)->availableTargets($app->loadMissing('environmentProject.miningApplication'))
            : [];

        // A PPT created on its own can be linked to the client's EC project (then Mining / EC revision works)
        $linkableProjects = ($app && !$app->environment_project_id && $step === 4)
            ? EnvironmentProject::where('customer_id', $app->customer_id)
                ->where('project_code', 'not like', 'ENV-DRAFT-%')
                ->orderByDesc('id')
                ->get(['id', 'project_code', 'project_name', 'category', 'sub_category', 'mining_application_id'])
            : collect();

        $parcelRows = [];
        if ($app && in_array($step, [2, 7], true)) {
            $parcelRows = $app->landParcels->map(fn ($p) => [
                'district_id' => $p->district_id, 'taluk' => $p->taluk, 'village' => $p->village, 'survey_number' => $p->survey_number,
                'patta' => $p->patta, 'land_type' => $p->land_type, 'lease_year' => $p->lease_year, 'hectares' => $p->hectares,
            ])->all();
            if (!$parcelRows && $app->district_id) {
                $parcelRows = [['district_id' => $app->district_id, 'village' => $app->taluk_village, 'survey_number' => null, 'patta' => null, 'lease_year' => null, 'hectares' => null]];
            }
        }

        return view('pages.ppt_department.wizard', compact('step', 'app', 'customers', 'districts', 'minerals', 'docs', 'revisionTargets', 'linkableProjects', 'parcelRows'));
    }

    /**
     * Link a PPT application that was created on its own to the client's EC
     * project, so it joins that project's pipeline (and can be sent back to
     * Mining / EC for revision).
     */
    public function linkProject(Request $request, int $id)
    {
        $ppt = PptApplication::findOrFail($id);
        $data = $request->validate([
            'environment_project_id' => 'required|integer|exists:environment_projects,id',
        ], ['environment_project_id.required' => 'Select the EC project to link.']);
        $project = EnvironmentProject::findOrFail($data['environment_project_id']);
        if ($ppt->environment_project_id) {
            return back()->withErrors(['environment_project_id' => "{$ppt->application_no} is already linked to an EC project."]);
        }
        if ((int) $project->customer_id !== (int) $ppt->customer_id) {
            return back()->withErrors(['environment_project_id' => 'Choose an EC project of the same client.']);
        }
        $linkedStage = $ppt->presentation_stage;
        if ($project->category === 'B2') {
            $linkedStage = 'b2_presentation';
        } elseif ($project->category === 'B1' && in_array($project->sub_category, ['EIA', 'ETA', 'SC2'], true)) {
            $linkedStage = 'final_ec_presentation';
        }
        $ppt->update([
            'environment_project_id' => $project->id,
            'master_project_id'      => $ppt->master_project_id ?: $project->master_project_id,
            'common_id'              => $ppt->common_id ?: $project->common_id,
            'presentation_stage'     => $linkedStage,
        ]);
        $this->ensureDocumentSlots($ppt);
        $this->logPpt($ppt, 'linked_to_project', "Linked to EC project {$project->project_code}.");
        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class, 'loggable_id' => $project->id, 'user_id' => Auth::id(),
            'action' => 'ppt_linked', 'description' => "PPT {$ppt->application_no} linked to this project.", 'created_at' => now(),
        ]);
        return redirect()->route('ppt-department.step', ['step' => 4, 'resume' => $ppt->id])
            ->with('success', "{$ppt->application_no} is now linked to EC {$project->project_code}.");
    }

    /**
     * Save one step into the DB draft, then continue (or exit with "Save Draft & Exit").
     */
    public function saveStep(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS - 1, 404);
        $app = $this->wizardApplication($request);
        if (!$app && $step > 1) {
            return redirect()->route('ppt-department.step', 1)->with('error', 'Start with the client details.');
        }

        if ($step === 4 && !$request->boolean('exit')) {
            $this->ensureDocumentSlots($app);
            $missingDocs = $app->fresh('documents')->missingMandatoryDocuments();
            if ($missingDocs->isNotEmpty()) {
                return back()->withErrors([
                    'documents' => 'Upload the mandatory document(s) first: ' . $missingDocs->pluck('document_name')->implode(', ') . ', or change them to Optional.',
                ])->withInput();
            }
        }

        // "Others" mineral needs its name typed (Lease / Mining parity)
        $isOtherMineral = $step === 3 && $request->filled('mineral_id')
            && strcasecmp(trim((string) Mineral::whereKey($request->input('mineral_id'))->value('name')), 'Others') === 0;

        $rules = match ($step) {
            1 => [
                'customer_id'       => 'required|integer|exists:customers,id',
                'application_no'    => 'nullable|string|max:50|unique:ppt_applications,application_no' . ($app ? ',' . $app->id : ''),
                'project_name'      => 'required|string|max:255',
                'primary_phone'     => ['required', $this->mobileRule],
                'secondary_phone'   => ['nullable', $this->mobileRule, 'different:primary_phone'],
                'parivesh_email'    => 'nullable|email|max:255',
                'parivesh_password' => 'nullable|string|max:255',
                'email_password'    => 'nullable|string|max:255',
            ],
            2 => [
                'parcels'                 => 'required|array|min:1|max:50',
                'parcels.*.district_id'   => 'required|integer|exists:districts,id',
                'parcels.*.taluk'         => 'nullable|string|max:255',
                'parcels.*.village'       => 'required|string|max:255',
                'parcels.*.survey_number' => 'required|string|max:255',
                'parcels.*.patta'         => 'nullable|string|max:255',
                'parcels.*.land_type'     => 'nullable|string|max:100',
                'parcels.*.lease_year'    => 'nullable|integer|digits:4',
                'parcels.*.hectares'      => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+(\.[0-9]+){0,2}$/'],
            ],
            3 => [
                'mineral_id'         => 'required|integer|exists:minerals,id',
                'other_mineral_name' => ($isOtherMineral ? 'required' : 'nullable') . '|string|min:2|max:255',
            ],
            5 => [
                'handlers'               => 'nullable|array',
                'handlers.*.person_name' => 'nullable|string|max:255',
                'handlers.*.role'        => 'nullable|required_with:handlers.*.person_name|string|max:255',
                'handlers.*.notes'       => 'nullable|string|max:500',
            ],
            6 => [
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
            'application_no.unique'         => 'This Application Number is already taken. Please enter a different number or leave blank to auto-generate.',
            'application_no.max'            => 'Application Number may not be greater than 50 characters.',
            'customer_id.required'          => 'Select the client.',
            'project_name.required'         => 'Enter the project / quarry name.',
            'primary_phone.required'        => 'Enter the primary phone number.',
            'primary_phone.regex'           => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.regex'         => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.different'     => 'Secondary phone must be different from the primary phone.',
            'district_id.required'          => 'Select the district.',
            'parcels.required'              => 'Add at least one district row.',
            'parcels.max'                   => 'You can add up to 50 district rows.',
            'parcels.*.district_id.required' => 'District is required.',
            'parcels.*.district_id.exists'  => 'Select a valid district.',
            'parcels.*.district_id.integer' => 'Select a valid district.',
            'parcels.*.village.required'    => 'Village is required.',
            'parcels.*.survey_number.required' => 'Survey number is required.',
            'parcels.*.lease_year.integer'  => 'Lease year must be a 4-digit year.',
            'parcels.*.lease_year.digits'   => 'Lease year must be a 4-digit year.',
            'parcels.*.hectares.regex'      => 'Enter hectares as a number (1.25) or Ha.Are.Sq.m (1.25.20).',
            'mineral_id.required'           => 'Select the mineral.',
            'other_mineral_name.required'   => 'Enter the mineral name for "Others".',
            'handlers.*.role.required_with' => 'Enter the role for this person.',
            'waiver_reason.required_if'     => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'             => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'           => 'Remark may not be longer than 1000 characters.',
        ]);

        DB::transaction(function () use ($step, $data, $request, $isOtherMineral, &$app) {
            if ($step === 1) {
                $attrs = [
                    'customer_id'          => (int) $data['customer_id'],
                    'project_name'         => trim($data['project_name']),
                    'rep_mobile'           => $data['primary_phone'],
                    'rep_secondary_mobile' => $data['secondary_phone'] ?? null,
                    'parivesh_email'       => ($data['parivesh_email'] ?? '') !== '' ? trim($data['parivesh_email']) : null,
                    'parivesh_password'    => $data['parivesh_password'] ?? null,
                    'email_password'       => $data['email_password'] ?? null,
                ];
                $customAppNo = !empty($data['application_no']) ? trim($data['application_no']) : null;

                if ($app) {
                    if ($customAppNo) {
                        $attrs['application_no'] = $customAppNo;
                    }
                    $app->update($attrs);
                } else {
                    $appNo = $customAppNo ?: $this->nextNumber(PptApplication::class, 'application_no', 'PPT-' . date('Y') . '-');
                    $app = PptApplication::create($attrs + [
                        'application_no' => $appNo,
                        'status'         => 'draft',
                        'branch_id'      => Auth::user()->branch_id ?? null,
                        'created_by'     => Auth::id(),
                    ]);
                    $this->logPpt($app, 'draft_saved', "PPT application {$app->application_no} started as a draft.");
                }
                session(['ppt_wizard_id' => $app->id]);
            } elseif ($step === 2) {
                $rows = array_values($data['parcels']);
                $first = $rows[0];
                // The first row is the main district: the application keeps it for lists, ledger and reports
                $app->update(['district_id' => (int) $first['district_id'], 'taluk_village' => trim((string) $first['village']) ?: null]);
                PptLandParcel::where('ppt_application_id', $app->id)->delete();
                foreach ($rows as $i => $row) {
                    PptLandParcel::create([
                        'ppt_application_id' => $app->id,
                        'district_id'        => (int) $row['district_id'],
                        'taluk'              => ($row['taluk'] ?? '') !== '' ? trim($row['taluk']) : null,
                        'village'            => trim((string) $row['village']),
                        'survey_number'      => trim((string) $row['survey_number']),
                        'patta'              => ($row['patta'] ?? '') !== '' ? trim($row['patta']) : null,
                        'land_type'          => ($row['land_type'] ?? '') !== '' ? trim($row['land_type']) : null,
                        'lease_year'         => ($row['lease_year'] ?? '') !== '' ? (int) $row['lease_year'] : null,
                        'hectares'           => ($row['hectares'] ?? '') !== '' ? trim($row['hectares']) : null,
                        'sort_order'         => $i,
                    ]);
                }
            } elseif ($step === 3) {
                $app->update([
                    'mineral_id'         => (int) $data['mineral_id'],
                    'other_mineral_name' => $isOtherMineral ? trim($data['other_mineral_name']) : null,
                ]);
            } elseif ($step === 5) {
                ApplicationHandler::where('application_type', 'ppt')->where('application_id', $app->id)->delete();
                $order = 1;
                foreach ((array) ($data['handlers'] ?? []) as $h) {
                    $name = trim((string) ($h['person_name'] ?? ''));
                    if ($name === '') continue;
                    ApplicationHandler::create([
                        'application_type' => 'ppt',
                        'application_id'   => $app->id,
                        'handlerable_type' => PptApplication::class,
                        'handlerable_id'   => $app->id,
                        'name'             => $name,
                        'role'             => trim((string) ($h['role'] ?? '')),
                        'notes'            => trim((string) ($h['notes'] ?? '')) ?: null,
                        'sort_order'       => $order++,
                    ]);
                }
            } elseif ($step === 6) {
                [$pv, $pa, $pe, $status, $waiverCols] = $this->pptPaymentFields($request, $app);
                if ($status !== 'free') {
                    \App\Support\PaymentConsistency::assert($request->input('payment_status') ?: null, $pv, $pa);
                }
                $wasFree = $app->isFree();
                $app->update(['product_value' => $pv, 'paid_amount' => $pa, 'pending_amount' => $pe, 'payment_status' => $status, 'payment_remark' => (trim((string) ($data['payment_remark'] ?? '')) ?: null)] + $waiverCols);
                ApplicationPayment::updateOrCreate(
                    ['application_type' => 'ppt', 'application_id' => $app->id],
                    [
                        'payable_type'   => PptApplication::class,
                        'payable_id'     => $app->id,
                        'product_value'  => $pv,
                        'paid_amount'    => $pa,
                        'pending_amount' => $pe,
                        'payment_status' => $status,
                        'notes'          => $status === 'free' ? 'Fee waived (Free): ' . ($waiverCols['waiver_reason'] ?? '') : ($data['payment_notes'] ?? null),
                    ]
                );
                if ($status === 'free' && !$wasFree) {
                    $this->logPpt($app, 'fee_waived', 'Fee waived (Free). Quoted value ₹' . inr((float) $waiverCols['waived_amount']) . '. Reason: ' . $waiverCols['waiver_reason']);
                } elseif ($wasFree && $status !== 'free') {
                    $this->logPpt($app, 'fee_waiver_removed', "Fee waiver removed; payment status is now {$status}.");
                }
            }
        });

        if ($request->boolean('exit')) {
            session()->forget('ppt_wizard_id');
            return redirect()->route('ppt-department.index')
                ->with('success', "PPT application {$app->application_no} saved as a draft. Use Resume to continue it later.");
        }
        $targetStep = (int) $request->input('target_step', $step + 1);
        $nextStep = ($targetStep > $step && $targetStep <= self::WIZARD_STEPS) ? $targetStep : ($step + 1);
        return redirect()->route('ppt-department.step', ['step' => $nextStep, 'resume' => $app->id]);
    }

    /**
     * Payment columns, Lease / Mining / EC "Free" parity: a free application
     * stores value = paid = pending = 0 and keeps the quote and the reason.
     * Returns [value, paid, pending, status, waiverColumns].
     */
    private function pptPaymentFields(Request $request, ?PptApplication $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        // Receipts issued in Accounts: the paid amount is fixed and the fee cannot be made Free
        if ($existing && ($request->has('paid_amount') || $status === 'free')) {
            \App\Support\ReceiptLock::assert('ppt', $existing->id, $status, (float) $request->input('paid_amount', 0), (float) ($existing->paid_amount ?? 0));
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

    /**
     * Final submission (Step 7): the draft becomes a scheduled application.
     */
    public function store(Request $request)
    {
        $app = $this->wizardApplication($request) ?? (session('ppt_wizard_id') ? PptApplication::find(session('ppt_wizard_id')) : null);
        if (!$app) {
            return redirect()->route('ppt-department.step', 1)->with('error', 'Start with the client details.');
        }

        $missing = [];
        if (!$app->customer_id || !$app->project_name || !$app->rep_mobile) $missing[1] = 'client, project and phone';
        if (!$app->district_id) $missing[2] = 'district';
        if (!$app->mineral_id) $missing[3] = 'mineral';
        if ($missing) {
            $firstStep = array_key_first($missing);
            return redirect()->route('ppt-department.step', ['step' => $firstStep, 'resume' => $app->id])
                ->with('error', 'Complete the ' . implode(', ', $missing) . ' before submitting.');
        }

        $this->ensureDocumentSlots($app);
        $missingDocs = $app->fresh('documents')->missingMandatoryDocuments();
        if ($missingDocs->isNotEmpty()) {
            return redirect()->route('ppt-department.step', ['step' => 4, 'resume' => $app->id])
                ->withErrors([
                    'documents' => 'Upload the mandatory document(s) first: ' . $missingDocs->pluck('document_name')->implode(', ') . ', or change them to Optional.',
                ]);
        }

        $wasDraft = $app->isDraft();
        if (\App\Support\CompletedEdit::isOverride($app->isCompleted())) {
            \App\Support\CompletedEdit::audit($app, "PPT application {$app->application_no}");
        }
        if ($wasDraft) {
            $app->update(['status' => 'agenda_scheduled']);
        }
        $this->logPpt($app, $wasDraft ? 'application_submitted' : 'application_updated',
            "PPT application {$app->application_no} " . ($wasDraft ? 'submitted (agenda scheduled).' : 'updated from the wizard.'));
        session()->forget(['ppt_wizard', 'ppt_wizard_id']);

        return redirect()->route('ppt-department.show', $app->id)
            ->with('success', "PPT Application {$app->application_no} " . ($wasDraft ? 'submitted.' : 'updated.'));
    }

    /**
     * Show Application Dossier
     */
    public function show($id)
    {
        $ppt = \App\Support\BranchRead::query(PptApplication::class, 'ppt.view')->with(['customer', 'district', 'mineral', 'handlers', 'payments', 'documents.folder', 'agendas', 'environmentProject'])->findOrFail($id);
        if (!in_array(strtolower((string) $ppt->status), ['approved', 'completed'], true)) {
            if (PptApplication::whereKey($ppt->id)->exists()) {
                $this->ensureDocumentSlots($ppt);
            }
            $ppt->load('documents.folder');
        }
        $pptFolders = $this->pptFolders();
        $activityLogs = ActivityLog::where(function($q) use ($ppt) {
                $q->where('loggable_type', PptApplication::class)
                  ->orWhere('loggable_type', 'ppt_application')
                  ->orWhere('loggable_type', 'PptApplication');
            })
            ->where('loggable_id', $ppt->id)
            ->with('user')
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        return view('pages.ppt_department.show', compact('ppt', 'pptFolders', 'activityLogs'));
    }

    /**
     * Generate Official PPT Scrutiny & Dossier Report
     */
    public function generateReport($id)
    {
        $ppt = PptApplication::with([
            'customer',
            'district',
            'mineral',
            'handlers',
            'payments',
            'documents',
            'agendas',
            'environmentProject'
        ])->findOrFail($id);

        $this->logPpt($ppt, 'report_generated', "Official Presentation Dossier report generated for {$ppt->application_no}.");

        $pptFolders = $this->pptFolders();

        return view('pages.ppt_department.report_pdf', compact('ppt', 'pptFolders'));
    }

    /* ------------------------------------------------------------------
     |  WIZARD DOCUMENTS — files upload straight into the draft
     * ------------------------------------------------------------------ */

    private const ALLOWED_EXT = [
        'pdf', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'bmp', 'tif', 'tiff',
        'zip', 'rar', '7z', 'tar', 'gz',
        'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'rtf',
        'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'xml', 'dwg', 'dxf', 'shp', 'las', 'laz', 'ply', 'obs', 'rnx', 'dat', 'xyz',
        'mp4', 'webm', 'mkv', 'avi', 'mov',
    ];

    /** Upload / replace the file of one checklist row (direct file or chunk token). */
    public function uploadDraftDocument(Request $request, int $id, int $document)
    {
        $app = PptApplication::findOrFail($id);
        $this->guardCompleted($app);
        $doc = PptDocument::where('ppt_application_id', $app->id)->findOrFail($document);
        $request->validate([
            'upload_token' => 'nullable|string|max:100',
            'file'         => 'required_without:upload_token|nullable|file|max:52428800',
        ]);

        $dir = PptDocument::uploadDir($app->application_no);
        if (!is_dir(public_path($dir))) {
            @mkdir(public_path($dir), 0775, true);
        }

        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', Auth::id())->firstOrFail();
            $srcRel = $upload->isAssembled()
                ? $upload->file_path
                : app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'ppt', $app->id)['file_path'];
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXT, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $path = $dir . '/' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            if (!@rename(public_path($srcRel), public_path($path))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $size = filesize(public_path($path));
            $upload->update(['target_module' => 'ppt', 'reference_id' => $app->id, 'status' => 'completed']);
        } else {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, self::ALLOWED_EXT, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $size = $file->getSize();
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $file->move(public_path($dir), $name);
            $path = $dir . '/' . $name;
        }

        if ($doc->file_path && $doc->file_path !== $path) {
            PptDocument::deleteStoredFile($doc->file_path);
        }
        $doc->update([
            'file_name'   => substr($origName, 0, 255),
            'file_path'   => $path,
            'file_type'   => $ext,
            'file_size'   => $size,
            'status'      => 'uploaded',
            'uploaded_by' => Auth::id(),
        ]);

        return response()->json([
            'status'    => 1,
            'message'   => "'{$doc->document_name}' uploaded.",
            'file_name' => $doc->file_name,
            'file_url'  => $doc->publicUrl(),
            'file_size' => $size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB',
        ]);
    }

    /** Remove a row's file (a custom row is removed completely). */
    public function removeDraftDocument(Request $request, int $id, int $document)
    {
        $this->guardCompleted(PptApplication::find($id));
        $doc = PptDocument::where('ppt_application_id', $id)->findOrFail($document);
        PptDocument::deleteStoredFile($doc->file_path);
        $isCustom = $doc->isCustomSlot();
        if ($isCustom) {
            $doc->forceDelete();
        } else {
            $doc->update(['file_name' => null, 'file_path' => null, 'file_type' => null, 'file_size' => null, 'status' => 'pending', 'uploaded_by' => null]);
        }
        return response()->json(['status' => 1, 'removed_row' => $isCustom, 'message' => 'Document removed.']);
    }

    /** Mandatory / Optional for one row. */
    public function setDocumentRequirement(Request $request, int $id, int $document)
    {
        $this->guardCompleted(PptApplication::find($id));
        $doc = PptDocument::where('ppt_application_id', $id)->findOrFail($document);
        $data = $request->validate(['requirement' => 'required|in:mandatory,optional']);
        $doc->update(['is_mandatory' => $data['requirement'] === 'mandatory']);
        return response()->json([
            'status'  => 1,
            'message' => "'{$doc->document_name}' is now " . ($doc->is_mandatory ? 'Mandatory' : 'Optional') . '.',
        ]);
    }

    /** "Add Document": a custom row in one PPT folder. */
    public function addCustomDocument(Request $request, int $id)
    {
        $app = PptApplication::findOrFail($id);
        $this->guardCompleted($app);
        $data = $request->validate([
            'folder_id'     => 'required|integer',
            'document_name' => 'required|string|min:2|max:255',
        ], ['document_name.required' => 'Enter the document name.']);

        $folders = $this->pptFolders();
        $folder = $folders->firstWhere('id', (int) $data['folder_id']);
        if (!$folder) {
            throw \Illuminate\Validation\ValidationException::withMessages(['folder_id' => 'Unknown PPT folder.']);
        }
        $name = trim((string) preg_replace('/\s+/u', ' ', (string) $data['document_name']));
        if (mb_strlen($name) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['document_name' => 'Enter the document name.']);
        }
        // If the document name starts with a statutory document's name (e.g. "SEIAA Agenda 1"), file it under that folder
        if ($matchedFolder = \App\Support\PptDocumentOrder::matchFolder($name, $folders)) {
            $folder = $matchedFolder;
        }
        $existingNames = PptDocument::where('ppt_application_id', $app->id)
            ->where('folder_id', $folder->id)
            ->pluck('document_name')
            ->map(fn ($n) => mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', (string) $n))))
            ->all();
        $existingSet = array_flip($existingNames);

        if (isset($existingSet[mb_strtolower($name)])) {
            $counter = 1;
            do {
                $suffix = (string) $counter;
                $base = mb_substr($name, 0, 255 - mb_strlen($suffix));
                $candidate = $base . $suffix;
                $counter++;
            } while (isset($existingSet[mb_strtolower($candidate)]));
            $name = $candidate;
        }
        $doc = PptDocument::create([
            'ppt_application_id' => $app->id,
            'folder_id'          => $folder->id,
            'document_name'      => $name,
            'is_mandatory'       => false,
            'status'             => 'pending',
        ]);

        $folderDisplay = ($app->usesEnvironmentalClearanceSlot() && strcasecmp(trim((string) $folder->name), 'Terms of Reference') === 0)
            ? PptDocument::B2_FINAL_DOC_NAME
            : $folder->name;

        return response()->json([
            'status'    => 1,
            'doc_id'    => $doc->id,
            'documents' => $this->documentsPayload($app),
            'message'   => "'{$name}' added to {$folderDisplay}.",
        ]);
    }

    /** View (?inline=1) or download a PPT document — works for new and older storage paths. */
    public function downloadDocument(Request $request, int $document)
    {
        $doc = PptDocument::findOrFail($document);
        $full = PptDocument::absolutePathFor($doc->file_path);
        abort_unless($full, 404, 'File not found.');
        $name = $doc->file_name ?: basename($full);
        if ($request->boolean('inline')) {
            return response()->file($full, ['Content-Disposition' => 'inline; filename="' . str_replace('"', '', $name) . '"']);
        }
        return response()->download($full, $name);
    }

    /**
     * Upload Document via AJAX (Direct File or Chunked Upload Token) with safe unlinking and session draft.
     */
    public function uploadDocument(Request $request)
    {
        $allowedExtensions = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z', 'tar', 'gz',
            'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'rtf',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'xml', 'dwg', 'dxf', 'shp', 'las', 'laz', 'ply', 'obs', 'rnx', 'dat', 'xyz',
            'mp4', 'webm', 'mkv', 'avi', 'mov'
        ];

        $request->validate([
            'file' => [
                'required_without:upload_token',
                'nullable',
                'file',
                'max:52428800',
                function ($attribute, $value, $fail) use ($allowedExtensions) {
                    if ($value instanceof \Illuminate\Http\UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (!in_array($ext, $allowedExtensions, true)) {
                            $fail("The {$attribute} must be a file of type: " . implode(', ', $allowedExtensions));
                        }
                    }
                }
            ],
            'upload_token'   => 'required_without:file|nullable|string',
            'application_id' => 'nullable|integer',
            'doc_id'         => 'nullable|integer',
            'doc_item'       => 'nullable',
            'field_id'       => 'nullable',
            'folder_id'      => 'nullable|integer',
            'document_name'  => 'nullable|string|max:255',
            'doc_name'       => 'nullable|string|max:255',
        ]);

        $appId = $request->input('application_id') ?: $request->input('ppt_id');
        $docId = $request->input('doc_id');
        $fieldId = $request->input('field_id');
        $rawDocItem = $request->input('doc_item') ?? ($fieldId !== null ? $fieldId : $docId);
        $folderId = $request->input('folder_id');
        $docNameInput = $request->input('document_name') ?: $request->input('doc_name');

        $existingDoc = null;
        $oldFilePath = null;
        if ($docId) {
            $existingDoc = PptDocument::find($docId);
            $oldFilePath = $existingDoc?->file_path;
        } elseif ($appId && $docNameInput) {
            $existingDoc = PptDocument::where('ppt_application_id', $appId)
                ->when($folderId, fn ($q) => $q->where('folder_id', $folderId))
                ->where('document_name', $docNameInput)->first();
            $oldFilePath = $existingDoc?->file_path;
        }
        if ($existingDoc) {
            abort_if($appId && (int) $appId !== (int) $existingDoc->ppt_application_id, 404);
            $folderId = $existingDoc->folder_id;
        } else {
            $folderId = \App\Models\Folder::uploadId(self::PPT_MODULE_CODE, $folderId);
        }

        $sessionDocs = session('ppt_wizard.uploaded_docs', []);
        $docItemKey = $rawDocItem !== null && $rawDocItem !== '' ? (string)$rawDocItem : ($docNameInput ?? ('folder_' . $folderId));
        if (!$oldFilePath && isset($sessionDocs[$docItemKey]['file_path'])) {
            $oldFilePath = $sessionDocs[$docItemKey]['file_path'];
        }

        // Handle Chunked Upload Token
        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', auth()->id())->firstOrFail();
            $appId = $appId ?? $upload->reference_id;

            if (!$upload->isAssembled()) {
                $assembly = app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'ppt', $appId);
                $filePath = $assembly['file_path'];
            } else {
                $filePath = $upload->file_path;
            }

            // Unlink old file if different
            if ($oldFilePath && $oldFilePath !== $filePath) {
                if (file_exists(public_path($oldFilePath))) @unlink(public_path($oldFilePath));
                if (file_exists(public_path('storage/' . $oldFilePath))) @unlink(public_path('storage/' . $oldFilePath));
                if (file_exists(storage_path('app/public/' . $oldFilePath))) @unlink(storage_path('app/public/' . $oldFilePath));
            }

            $fileName = substr((string)($upload->original_name ?? $upload->file_name), 0, 255);
            $fileSize = $upload->total_size;
            $docName = $docNameInput ?: ($upload->metadata['document_name'] ?? $fileName);
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $isZip = in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true);
            $formattedSize = $fileSize >= 1048576 ? round($fileSize / 1048576, 2) . ' MB' : round($fileSize / 1024, 1) . ' KB';

            if ($appId) {
                if ($existingDoc) {
                    $existingDoc->update([
                        'folder_id'     => $folderId,
                        'document_name' => $docName,
                        'file_name'     => $fileName,
                        'file_path'     => $filePath,
                        'file_type'     => $ext,
                        'file_size'     => $fileSize,
                        'status'        => 'uploaded',
                        'uploaded_by'   => Auth::id(),
                    ]);
                    $docId = $existingDoc->id;
                } else {
                    $doc = PptDocument::create([
                        'ppt_application_id' => $appId,
                        'folder_id'          => $folderId,
                        'document_name'      => $docName,
                        'file_name'          => $fileName,
                        'file_path'          => $filePath,
                        'file_type'          => $ext,
                        'file_size'          => $fileSize,
                        'status'             => 'uploaded',
                        'uploaded_by'        => Auth::id(),
                    ]);
                    $docId = $doc->id;
                }

                $upload->update([
                    'target_module' => 'ppt',
                    'reference_id'  => $appId,
                    'status'        => 'completed',
                ]);
            }

            $itemData = [
                'doc_item'        => $docItemKey,
                'field_id'        => $fieldId !== null ? (string)$fieldId : (string)$docItemKey,
                'doc_id'          => $docId,
                'folder_id'       => $folderId,
                'document_name'   => $docName,
                'file_name'       => $fileName,
                'file_path'       => $filePath,
                'file_url'        => '/' . ltrim($filePath, '/'),
                'file_size'       => $formattedSize,
                'file_size_bytes' => $fileSize,
                'is_zip'          => $isZip,
                'uploaded_at'     => now()->toDateTimeString(),
            ];
            $sessionDocs[$docItemKey] = $itemData;
            if ($fieldId !== null) {
                $sessionDocs[(string)$fieldId] = $itemData;
            }
            session(['ppt_wizard.uploaded_docs' => $sessionDocs]);

            return response()->json([
                'status'        => 1,
                'success'       => true,
                'message'       => $fileName . ' uploaded & saved successfully',
                'doc_id'        => $docId,
                'doc_item'      => $docItemKey,
                'field_id'      => $fieldId !== null ? (string)$fieldId : (string)$docItemKey,
                'folder_id'     => $folderId,
                'document_name' => $docName,
                'file_name'     => $fileName,
                'file_path'     => $filePath,
                'file_url'      => '/' . ltrim($filePath, '/'),
                'file_size'     => $formattedSize,
                'is_zip'        => $isZip,
            ]);
        }

        // Direct File Upload
        $file = $request->file('file');
        $origName = substr($file->getClientOriginalName(), 0, 255);
        $fileSize = $file->getSize();
        $ext = strtolower($file->getClientOriginalExtension());
        $isZip = in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true);
        $docName = $docNameInput ?: $origName;
        $formattedSize = $fileSize >= 1048576 ? round($fileSize / 1048576, 2) . ' MB' : round($fileSize / 1024, 1) . ' KB';

        $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
        $legacyApp = $appId ? PptApplication::find($appId) : null;
        $legacyDir = PptDocument::uploadDir($legacyApp?->application_no);
        if (!is_dir(public_path($legacyDir))) {
            @mkdir(public_path($legacyDir), 0775, true);
        }
        $file->move(public_path($legacyDir), $safeName);
        $filePath = $legacyDir . '/' . $safeName;

        // Unlink old file if replacing
        if ($oldFilePath && $oldFilePath !== $filePath) {
            if (file_exists(public_path($oldFilePath))) @unlink(public_path($oldFilePath));
            if (file_exists(public_path('storage/' . $oldFilePath))) @unlink(public_path('storage/' . $oldFilePath));
            if (file_exists(storage_path('app/public/' . $oldFilePath))) @unlink(storage_path('app/public/' . $oldFilePath));
        }

        if ($appId) {
            if ($existingDoc) {
                $existingDoc->update([
                    'folder_id'     => $folderId,
                    'document_name' => $docName,
                    'file_name'     => $origName,
                    'file_path'     => $filePath,
                    'file_type'     => $ext,
                    'file_size'     => $fileSize,
                    'status'        => 'uploaded',
                    'uploaded_by'   => Auth::id(),
                ]);
                $docId = $existingDoc->id;
            } else {
                $doc = PptDocument::create([
                    'ppt_application_id' => $appId,
                    'folder_id'          => $folderId,
                    'document_name'      => $docName,
                    'file_name'          => $origName,
                    'file_path'          => $filePath,
                    'file_type'          => $ext,
                    'file_size'          => $fileSize,
                    'status'             => 'uploaded',
                    'uploaded_by'        => Auth::id(),
                ]);
                $docId = $doc->id;
            }
        }

        $itemData = [
            'doc_item'        => $docItemKey,
            'field_id'        => $fieldId !== null ? (string)$fieldId : (string)$docItemKey,
            'doc_id'          => $docId,
            'folder_id'       => $folderId,
            'document_name'   => $docName,
            'file_name'       => $origName,
            'file_path'       => $filePath,
            'file_url'        => '/' . ltrim($filePath, '/'),
            'file_size'       => $formattedSize,
            'file_size_bytes' => $fileSize,
            'is_zip'          => $isZip,
            'uploaded_at'     => now()->toDateTimeString(),
        ];
        $sessionDocs[$docItemKey] = $itemData;
        if ($fieldId !== null) {
            $sessionDocs[(string)$fieldId] = $itemData;
        }
        session(['ppt_wizard.uploaded_docs' => $sessionDocs]);

        return response()->json([
            'status'        => 1,
            'success'       => true,
            'message'       => $origName . ' uploaded & saved successfully',
            'doc_id'        => $docId,
            'doc_item'      => $docItemKey,
            'field_id'      => $fieldId !== null ? (string)$fieldId : (string)$docItemKey,
            'folder_id'     => $folderId,
            'document_name' => $docName,
            'file_name'     => $origName,
            'file_path'     => $filePath,
            'file_url'      => '/' . ltrim($filePath, '/'),
            'file_size'     => $formattedSize,
            'is_zip'        => $isZip,
        ]);
    }

    /**
     * Remove Document via AJAX with safe disk unlinking and session draft update.
     */
    public function removeDocument(Request $request)
    {
        $docId = $request->input('doc_id');
        $fieldId = $request->input('field_id');
        $rawDocItem = $request->input('doc_item') ?? ($fieldId !== null ? $fieldId : $docId);
        $appId = $request->input('application_id') ?: $request->input('ppt_id');
        $folderId = $request->input('folder_id');
        $docNameInput = $request->input('document_name') ?: $request->input('doc_name');

        $doc = null;
        if ($docId) {
            $doc = PptDocument::find($docId);
        } elseif ($appId) {
            $q = PptDocument::where('ppt_application_id', $appId);
            if ($docNameInput) {
                $q->where('document_name', $docNameInput);
            } elseif ($folderId) {
                $q->where('folder_id', $folderId);
            }
            $doc = $q->first();
        }

        if ($doc) {
            $path = $doc->file_path;
            if ($path) {
                if (file_exists(public_path($path))) @unlink(public_path($path));
                if (file_exists(public_path('storage/' . $path))) @unlink(public_path('storage/' . $path));
                if (file_exists(storage_path('app/public/' . $path))) @unlink(storage_path('app/public/' . $path));
            }
            $doc->delete();
        }

        // Clean session draft
        $sessionDocs = session('ppt_wizard.uploaded_docs', []);
        $docItemKey = $rawDocItem !== null && $rawDocItem !== '' ? (string)$rawDocItem : ($docNameInput ?? ('folder_' . $folderId));
        $draftPath = null;
        if (isset($sessionDocs[$docItemKey])) {
            $draftPath = $sessionDocs[$docItemKey]['file_path'] ?? null;
            unset($sessionDocs[$docItemKey]);
        }
        if ($fieldId !== null && isset($sessionDocs[(string)$fieldId])) {
            if (!$draftPath) $draftPath = $sessionDocs[(string)$fieldId]['file_path'] ?? null;
            unset($sessionDocs[(string)$fieldId]);
        }
        if ($draftPath) {
            if (file_exists(public_path($draftPath))) @unlink(public_path($draftPath));
            if (file_exists(public_path('storage/' . $draftPath))) @unlink(public_path('storage/' . $draftPath));
            if (file_exists(storage_path('app/public/' . $draftPath))) @unlink(storage_path('app/public/' . $draftPath));
        }
        session(['ppt_wizard.uploaded_docs' => $sessionDocs]);

        return response()->json([
            'status'   => 1,
            'success'  => true,
            'message'  => 'Document removed successfully.',
            'doc_id'   => $docId,
            'doc_item' => $docItemKey,
            'field_id' => $fieldId !== null ? (string)$fieldId : (string)$docItemKey,
        ]);
    }

    /**
     * Validate PPT Scrutiny & Data (Stage 6.2 Pass/Fail)
     */
    public function validateApplication(Request $request, int $id)
    {
        $ppt = PptApplication::findOrFail($id);

        $request->validate([
            'action'  => 'nullable|in:pass,fail',
            'remarks' => 'nullable|string|max:1000',
        ]);

        $action = $request->input('action', 'pass');

        if ($action === 'pass' && ($gate = $this->stageGateMessage($ppt, '6.2'))) {
            return $request->ajax()
                ? response()->json(['status' => 0, 'message' => $gate], 422)
                : redirect()->back()->with('error', $gate);
        }

        if ($action === 'pass') {
            if (in_array($ppt->status, ['draft', 'rejected', null], true)) {
                $ppt->update(['status' => 'agenda_scheduled']);
            }

            // Mark uploaded documents as validated
            $ppt->documents()
                ->whereNotNull('file_path')
                ->where(function($q) {
                    $q->whereNull('status')->orWhere('status', '!=', 'validated');
                })
                ->update([
                    'status'      => 'validated',
                    'reviewed_by' => Auth::id(),
                ]);

            $this->logPpt($ppt, 'data_validated', 'Statutory presentation documents and scrutiny validated. ' . ($request->remarks ?? ''));
            $message = "Presentation dossier for {$ppt->application_no} validated successfully (Stage 6.2 Completed).";
        } else {
            $ppt->update([
                'status'       => 'rejected',
                'status_notes' => $request->remarks ?? 'Revision required for presentation documents.',
            ]);
            $this->logPpt($ppt, 'validation_failed', 'Presentation dossier flagged for revision. Reason: ' . ($request->remarks ?? 'No remarks provided'));
            $message = "Presentation dossier flagged for revision.";
        }

        if ($request->ajax()) {
            return response()->json(['status' => 1, 'message' => $message]);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Update individual PPT Document verification status
     */
    public function updateDocumentStatus(Request $request, int $id)
    {
        $doc = PptDocument::findOrFail($id);

        $request->validate([
            'status'      => 'required|in:pending,uploaded,validated,approved,revision_required',
            'note'        => 'nullable|string|max:500',
            'review_note' => 'nullable|string|max:500',
        ]);

        $newStatus = $request->status;
        $note = $request->filled('note')
            ? $request->note
            : ($request->filled('review_note')
                ? $request->review_note
                : ($newStatus === 'validated' ? null : $doc->review_note));

        $doc->update([
            'status'      => $newStatus,
            'review_note' => $note,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        $ppt = $doc->pptApplication;
        if ($ppt) {
            $this->logPpt($ppt, 'document_' . $newStatus, "Document '{$doc->document_name}' marked as " . ucfirst(str_replace('_', ' ', $newStatus)) . ($note ? " (Note: {$note})" : ""));
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'     => 1,
                'message'    => "Document status updated to " . ucfirst(str_replace('_', ' ', $newStatus)),
                'doc_id'     => $doc->id,
                'new_status' => $newStatus,
            ]);
        }

        return redirect()->back()->with('success', "Document status updated to " . ucfirst(str_replace('_', ' ', $newStatus)));
    }

    /**
     * Approve presentation and advance linked Environment Clearance Project stage.
     */
    public function approvePresentation(Request $request, int $id)
    {
        $ppt = PptApplication::findOrFail($id);

        if ($ppt->status === 'approved') {
            return redirect()->back()->with('info', "PPT Application {$ppt->application_no} is already approved.");
        }
        if (!in_array($ppt->status, self::APPROVABLE_STATUSES, true)) {
            return redirect()->back()->with('error', "Only a scheduled or presented application can be approved (current status: {$ppt->status}).");
        }
        if ($gate = $this->stageGateMessage($ppt, '6.3')) {
            return redirect()->back()->with('error', $gate);
        }

        $ppt->update(['status' => 'approved']);
        $this->logPpt($ppt, 'status_updated', "PPT Application {$ppt->application_no} approved (Stage 6.3 Completed).");
        $message = $this->applyApprovalToProject($ppt);

        return redirect()->back()->with('success', $message ?? "PPT Application {$ppt->application_no} status updated to Approved (Stage 6.3 Completed).");
    }

    /** Statuses the PPT status form may set */
    private const STATUSES = ['draft', 'agenda_scheduled', 'rescheduled', 'presented', 'approved', 'rejected', 'archived'];

    /** Statuses from which a presentation can be approved */
    private const APPROVABLE_STATUSES = ['draft', 'agenda_scheduled', 'rescheduled', 'presented', 'presentation review pending'];

    /**
     * Move the linked environment project forward after SEAC approval.
     * Runs once per approval (callers check the PPT was not already approved).
     */
    private function applyApprovalToProject(PptApplication $ppt): ?string
    {
        if (!$ppt->environment_project_id) {
            return null;
        }
        $project = EnvironmentProject::find($ppt->environment_project_id);
        if (!$project) {
            return null;
        }

        if ($project->category === 'B1' && $ppt->presentation_stage === 'tor_presentation') {
            $project->update([
                'sub_category' => 'EIA',
                'b1_stage'     => 'sc2_prep',
                'status'       => 'draft',
            ]);
            EnverionsoneController::generateSlots($project);
            $this->logProject($project, 'tor_approved_by_ppt', "Stage 1 ToR Presentation ({$ppt->application_no}) approved by SEAC. Advanced to EIA.");
            return "Stage 1 ToR Presentation ({$ppt->application_no}) Approved! Environment Project {$project->project_code} has advanced to EIA (EIA Study & TNPCB Submission).";
        }

        if ($project->category === 'B1' && $ppt->presentation_stage === 'final_ec_presentation') {
            $project->update(['b1_stage' => 'completed', 'status' => 'approved']);
            $this->logProject($project, 'final_ec_approved_by_ppt', "Stage 2 Final EC Presentation ({$ppt->application_no}) approved by SEAC/SEIAA. Project completed and approved for EC Certificate.");
            return "Stage 2 Final EC Presentation ({$ppt->application_no}) Approved! Environment Project {$project->project_code} is now fully Approved and ready for EC Certificate Issuance.";
        }

        if ($project->category === 'B2' || $ppt->presentation_stage === 'b2_presentation') {
            $project->update(['b1_stage' => 'completed', 'status' => 'approved']);
            $this->logProject($project, 'b2_approved_by_ppt', "Category B2 SEAC EC Presentation ({$ppt->application_no}) approved. Project completed and approved for EC Certificate.");
            return "Category B2 SEAC EC Presentation ({$ppt->application_no}) Approved! Environment Project {$project->project_code} is now fully Approved and ready for EC Certificate Issuance.";
        }

        return null;
    }

    /**
     * Why the PPT application cannot enter a stage yet (null = allowed).
     * 6.2 Validate: every mandatory document uploaded.
     * 6.3 Approve:  6.2 complete (mandatory uploaded, every uploaded file validated).
     */
    private function stageGateMessage(PptApplication $ppt, string $stage): ?string
    {
        $ppt->loadMissing('documents');
        $missing = $ppt->missingMandatoryDocuments();
        if ($missing->isNotEmpty()) {
            return 'Upload the mandatory document(s) first: ' . $missing->pluck('document_name')->take(5)->implode(', ')
                . ($missing->count() > 5 ? ' and ' . ($missing->count() - 5) . ' more' : '')
                . '. Or mark them Optional in the Documents step.';
        }
        if ($stage === '6.3' && !$ppt->isValidationComplete()) {
            return $ppt->documents->filter(fn ($d) => filled($d->file_path))->isEmpty()
                ? 'Upload the presentation documents before approval.'
                : 'Complete Validate Data (6.2) first: every uploaded document must be validated (none flagged).';
        }
        return null;
    }

    private function logPpt(PptApplication $ppt, string $action, string $description): void
    {
        ActivityLog::create([
            'loggable_type' => PptApplication::class,
            'loggable_id'   => $ppt->id,
            'action'        => $action,
            'description'   => $description,
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);
    }

    private function logProject(EnvironmentProject $project, string $action, string $description): void
    {
        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class,
            'loggable_id'   => $project->id,
            'action'        => $action,
            'description'   => $description,
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);
    }

    /**
     * Update PPT Application Status from the dossier status form.
     */
    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status'       => 'required|in:' . implode(',', self::STATUSES),
            'status_notes' => 'nullable|string|max:1000',
        ]);

        $ppt = PptApplication::findOrFail($id);
        $this->guardCompleted($ppt);
        $newStatus = $request->status;
        $wasApproved = $ppt->status === 'approved';

        if ($newStatus === 'approved' && !$wasApproved && !in_array($ppt->status, self::APPROVABLE_STATUSES, true)) {
            return redirect()->back()->with('error', "Only a scheduled or presented application can be approved (current status: {$ppt->status}).");
        }
        if ($newStatus === 'approved' && !$wasApproved && ($gate = $this->stageGateMessage($ppt, '6.3'))) {
            return redirect()->back()->with('error', $gate);
        }

        $updateData = ['status' => $newStatus];
        if ($request->has('status_notes')) {
            $updateData['status_notes'] = $request->status_notes;
        }
        $ppt->update($updateData);

        $noteLog = !empty($request->status_notes) ? " Notes: {$request->status_notes}" : '';
        $this->logPpt($ppt, 'status_updated', "PPT Application status updated to '{$newStatus}'.{$noteLog}");

        // Approval moves the linked environment project forward - once only
        $message = null;
        if ($newStatus === 'approved' && !$wasApproved) {
            $message = $this->applyApprovalToProject($ppt);
        }

        return redirect()->back()->with('success', $message ?? "Status updated to '{$newStatus}' successfully.");
    }
}
