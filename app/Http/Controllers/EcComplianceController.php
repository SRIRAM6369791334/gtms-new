<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\EcCompliance;
use App\Models\EcComplianceDocument;
use App\Models\Customer;
use App\Models\EnvironmentProject;
use App\Models\EcCertificate;
use App\Models\District;
use App\Models\Mineral;
use App\Models\DocumentField;
use App\Models\Folder;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use App\Models\ActivityLog;
use App\Models\ChunkedUpload;
use App\Services\ChunkedUploadService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class EcComplianceController extends Controller
{
    use \App\Http\Controllers\Concerns\WizardStoreHelpers;

    /**
     * Master Listing & Live KPI Statistics
     */
    public function index(Request $request)
    {
        $query = \App\Support\BranchRead::query(EcCompliance::class, 'ec_compliance.view')->with(['customer', 'environmentProject', 'ecCertificate', 'district', 'mineral', 'documents']);

        // Search
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('compliance_no', 'like', "%{$search}%")
                  ->orWhere('project_name', 'like', "%{$search}%")
                  ->orWhere('parivesh_acknowledgement_no', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($cq) use ($search) {
                      $cq->where('customer_name', 'like', "%{$search}%")
                         ->orWhere('company_name', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($status = $request->input('status')) {
            if ($status === 'lab') {
                $query->whereIn('status', ['documents_collected', 'lab_analysed', 'report_prepared']);
            } elseif ($status === 'uploaded') {
                $query->where('status', 'uploaded_to_parivesh');
            } elseif ($status === 'completed') {
                $query->where('status', 'completed');
            } elseif ($status === 'draft') {
                $query->where('status', 'draft');
            }
        }

        $compliances = $query->latest()->get();

        $districts = District::where('status', 1)->orderBy('name')->get();

        // Real KPI Counts (a wizard draft is not a filing yet)
        $totalCount    = \App\Support\BranchRead::query(EcCompliance::class, 'ec_compliance.view')->where('status', '!=', 'draft')->count();
        $labStageCount = \App\Support\BranchRead::query(EcCompliance::class, 'ec_compliance.view')->whereIn('status', ['documents_collected', 'lab_analysed', 'report_prepared'])->count();
        $uploadedCount = \App\Support\BranchRead::query(EcCompliance::class, 'ec_compliance.view')->where('status', 'uploaded_to_parivesh')->count();
        $completeCount = \App\Support\BranchRead::query(EcCompliance::class, 'ec_compliance.view')->where('status', 'completed')->count();

        return view('pages.ec_compliance.index', compact(
            'compliances',
            'totalCount',
            'labStageCount',
            'uploadedCount',
            'completeCount',
            'districts'
        ));
    }

    /* ------------------------------------------------------------------
     |  WIZARD (DB draft — Lease / Mining / EC / PPT parity)
     |  1 Project & Period · 2 Documents · 3 Site Analysis (NABL)
     |  4 Report Preparation · 5 Parivesh Upload · 6 Handling Team
     |  7 Payment · 8 Review & Submit
     |  The filing is saved as a draft (status "draft") from Step 1. Every
     |  "Save & Continue" / "Save Draft & Exit" writes to it; Step 8 submits.
     |  The document checklist comes from the document master
     |  (module "ec_compliance": one folder per document step).
     * ------------------------------------------------------------------ */

    public const WIZARD_STEPS = 8;
    private const MODULE_CODE = 'ec_compliance';

    /** Document step => master folder name. */
    public const DOC_STEPS = [
        2 => 'Documents',
        3 => 'Site Analysis (NABL)',
        4 => 'Report Preparation',
        5 => 'Parivesh Upload',
    ];

    /** Filing being edited (session / ?resume=), or null. */
    private function wizardCompliance(Request $request): ?EcCompliance
    {
        if ($request->boolean('new')) {
            session()->forget(['ec_compliance_wizard', 'ec_compliance_id']);
        }
        if ($request->filled('resume')) {
            $c = EcCompliance::find((int) $request->input('resume'));
            if ($c) {
                \App\Services\ApplicationEditAccess::guardIntake('ec_compliance', $c, $c ? route('ec-compliance.show', $c->id) : url()->previous());
                session(['ec_compliance_id' => $c->id]);
                return $c;
            }
        }
        $id = session('ec_compliance_id');
        $c = $id ? EcCompliance::find($id) : null;
        \App\Services\ApplicationEditAccess::guardIntake('ec_compliance', $c, $c ? route('ec-compliance.show', $c->id) : url()->previous());
        return $c;
    }

    /** A completed filing is locked: staff go back to the dossier, only a Super Admin may edit. */
    private function guardCompleted(?EcCompliance $c): void
    {
        if ($c) {
            \App\Support\CompletedEdit::guard($c->isCompleted(), route('ec-compliance.show', $c->id));
        }
    }

    /** Master folders of the module, keyed by folder name. */
    private function masterFolders()
    {
        $moduleId = DB::table('modules')->where('code', self::MODULE_CODE)->value('id');
        return Folder::where('module_id', $moduleId)->where('status', 1)->orderBy('sort_order')->get()->keyBy('name');
    }

    /** Create a checklist row for every active master document field (existing rows are kept). */
    private function ensureDocumentSlots(EcCompliance $c): void
    {
        foreach ($this->masterFolders() as $folderName => $folder) {
            $category = EcComplianceDocument::CATEGORY_BY_FOLDER[$folderName] ?? null;
            if (!$category) continue;
            $fields = DocumentField::where('folder_id', $folder->id)->where('status', 1)->orderBy('sort_order')->get();
            foreach ($fields as $field) {
                $exists = EcComplianceDocument::where('ec_compliance_id', $c->id)
                    ->where(function ($q) use ($field, $category) {
                        $q->where('document_field_id', $field->id)
                          ->orWhere(fn ($q2) => $q2->whereNull('document_field_id')->where('folder_category', $category)->where('document_name', $field->name));
                    })->exists();
                if (!$exists) {
                    EcComplianceDocument::create([
                        'ec_compliance_id'  => $c->id,
                        'folder_category'   => $category,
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

    /** Checklist rows of one folder category, in master order (custom rows last). */
    private function categoryDocuments(EcCompliance $c, string $category)
    {
        $order = DocumentField::whereIn('id', EcComplianceDocument::where('ec_compliance_id', $c->id)->whereNotNull('document_field_id')->pluck('document_field_id'))
            ->pluck('sort_order', 'id');
        return EcComplianceDocument::where('ec_compliance_id', $c->id)->where('folder_category', $category)->get()
            ->sortBy(fn ($d) => [$d->is_custom ? 1 : 0, $order[$d->document_field_id] ?? 999, $d->id])
            ->values();
    }

    private function docPayload(EcComplianceDocument $d): array
    {
        $has = $d->hasFile();
        $size = $has ? (int) ($d->file_size ?: @filesize(EcComplianceDocument::absolutePathFor($d->file_path))) : 0;
        return [
            'id'        => $d->id,
            'name'      => $d->document_name,
            'mandatory' => (bool) $d->is_mandatory,
            'custom'    => (bool) $d->is_custom,
            'uploaded'  => $has,
            'file_name' => $has ? $d->file_name : null,
            'file_url'  => $has ? $d->publicUrl() : null,
            'file_size' => $has ? ($size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB') : null,
            'ext'       => $has ? strtolower(pathinfo((string) $d->file_name, PATHINFO_EXTENSION)) : null,
        ];
    }

    /** Names of mandatory documents still missing (one category, or all). */
    private function missingMandatory(EcCompliance $c, ?string $category = null): array
    {
        $q = EcComplianceDocument::where('ec_compliance_id', $c->id)->where('is_mandatory', true);
        if ($category) $q->where('folder_category', $category);
        return $q->get()->reject(fn ($d) => $d->hasFile())->pluck('document_name')->values()->all();
    }

    /**
     * 8-Step Compliance Wizard
     */
    public function wizard(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS, 404);
        $comp = $request->attributes->get('correctionRecord') ?? $this->wizardCompliance($request);
        if (!$comp && $step > 1) {
            return redirect()->route('ec-compliance.step', 1);
        }
        $comp?->load(['customer', 'environmentProject', 'ecCertificate', 'district', 'mineral']);

        $data = compact('step', 'comp');
        if ($step === 1) {
            $data['customers'] = Customer::orderBy('customer_name')
                ->get(['id', 'customer_name', 'company_name', 'mimas_no', 'mobile_num', 'secondary_contact_person', 'secondary_mobile_num']);
            $data['districts'] = District::where('status', 1)->orderBy('name')->get(['id', 'name']);
            $data['minerals'] = Mineral::orderBy('name')->get(['id', 'name']);
            $data['envProjects'] = EnvironmentProject::with('miningApplication:id,mineral_id', 'leaseApplication:id,mineral_id,village,taluk')
                ->where('project_code', 'not like', 'ENV-DRAFT-%')
                ->whereNotNull('customer_id')
                ->orderBy('project_code')
                ->get(['id', 'project_code', 'project_name', 'customer_id', 'district_id', 'location', 'mining_application_id', 'lease_application_id', 'status']);
            $data['ecCertificates'] = EcCertificate::where('status', '!=', 'draft')
                ->orderBy('ec_ref_no')
                ->get(['id', 'ec_ref_no', 'environment_project_id', 'parivesh_app_no', 'certificate_file', 'issue_date']);
            $data['preselectCustomer'] = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;
            $data['preProject'] = null;
            $data['preEc'] = null;
            // "Start Compliance Filing" from an EC certificate: link its customer, project and certificate
            if (!$comp && $request->filled('ec_id') && ($ec = EcCertificate::where('status', '!=', 'draft')->find((int) $request->input('ec_id')))) {
                $data['preselectCustomer'] = $ec->customer_id ?: $ec->environmentProject?->customer_id;
                $data['preProject'] = $ec->environment_project_id;
                $data['preEc'] = $ec->id;
            }
        }
        if (isset(self::DOC_STEPS[$step])) {
            if (!$request->attributes->has('correctionRecord')) $this->ensureDocumentSlots($comp);
            $category = EcComplianceDocument::CATEGORY_BY_FOLDER[self::DOC_STEPS[$step]];
            $data['category'] = $category;
            $data['docs'] = $this->categoryDocuments($comp, $category)->map(fn ($d) => $this->docPayload($d))->all();
        }
        if ($step === 6 || $step === 8) {
            $data['handlers'] = ApplicationHandler::where('application_type', 'ec_compliance')->where('application_id', $comp->id)->orderBy('sort_order')->get();
        }
        if ($step === 7) {
            $data['paymentNote'] = $comp->payment_notes;
        }
        if ($step === 8) {
            if (!$request->attributes->has('correctionRecord')) $this->ensureDocumentSlots($comp);
            $data['docSummary'] = collect(self::DOC_STEPS)->mapWithKeys(function ($folder, $s) use ($comp) {
                $rows = $this->categoryDocuments($comp, EcComplianceDocument::CATEGORY_BY_FOLDER[$folder]);
                return [$s => ['folder' => $folder, 'total' => $rows->count(), 'uploaded' => $rows->filter->hasFile()->count()]];
            })->all();
            $data['missing'] = $this->missingMandatory($comp);
        }

        return view('pages.ec_compliance.wizard', $data);
    }

    /**
     * Save one step into the draft, then continue (or exit with "Save Draft & Exit").
     */
    public function saveStep(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS - 1, 404);
        $comp = $this->wizardCompliance($request);
        if (!$comp && $step > 1) {
            return redirect()->route('ec-compliance.step', 1)->with('error', 'Start with the project details.');
        }
        $exit = $request->boolean('exit');

        // "Others" mineral needs its name typed (Lease / Mining parity)
        $isOtherMineral = $step === 1 && $request->filled('mineral_id')
            && strcasecmp(trim((string) \App\Models\Mineral::whereKey($request->input('mineral_id'))->value('name')), 'Others') === 0;

        $rules = match ($step) {
            1 => [
                'other_mineral_name'       => ($isOtherMineral ? 'required' : 'nullable') . '|string|min:2|max:255',
                'customer_id'              => 'required|integer|exists:customers,id',
                'environment_project_id'   => 'nullable|integer|exists:environment_projects,id',
                'environment_project_name' => 'nullable|string|max:255',
                'ec_certificate_id'        => 'nullable|integer|exists:ec_certificates,id',
                'project_name'             => 'required|string|max:255',
                'district_id'              => 'required|integer|exists:districts,id',
                'taluk_village'            => 'nullable|string|max:255',
                'mineral_id'               => 'nullable|integer|exists:minerals,id',
                'compliance_period'        => 'required|in:April - September,October - March',
                'compliance_year'          => ['required', 'regex:/^20\d{2}$/'],
                'submission_due_date'      => 'nullable|date',
                'primary_contact_person'   => 'required|string|max:255',
                'primary_phone'            => ['required', $this->mobileRule],
                'secondary_contact_person' => 'nullable|string|max:255',
                'secondary_phone'          => ['nullable', $this->mobileRule, 'different:primary_phone'],
                'ec_certificate_file'      => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp,doc,docx,zip,rar,7z,kml,kmz,gpx,geojson|max:52428800',
            ],
            3 => [
                'nabl_lab_name'       => ($exit ? 'nullable' : 'required') . '|string|max:255',
                'nabl_certificate_no' => 'nullable|string|max:100',
                'monitoring_date'     => ($exit ? 'nullable' : 'required') . '|date',
            ],
            5 => [
                'parivesh_app_no'             => 'nullable|string|max:100',
                'parivesh_acknowledgement_no' => ($exit ? 'nullable' : 'required') . '|string|max:100',
                'parivesh_uploaded_date'      => ($exit ? 'nullable' : 'required') . '|date',
            ],
            6 => [
                'handlers'               => 'nullable|array',
                'handlers.*.person_name' => 'nullable|string|max:255',
                'handlers.*.role'        => 'nullable|required_with:handlers.*.person_name|string|max:255',
                'handlers.*.notes'       => 'nullable|string|max:500',
            ],
            7 => [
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
            'other_mineral_name.required'     => 'Enter the mineral name for "Others".',
            'customer_id.required'            => 'Select the customer (type the Customer Unique ID).',
            'project_name.required'           => 'Enter the quarry / project name.',
            'district_id.required'            => 'Select the district.',
            'compliance_period.required'      => 'Select the compliance period.',
            'compliance_year.required'        => 'Enter the compliance year.',
            'compliance_year.regex'           => 'Enter the year as 4 digits, e.g. 2026.',
            'primary_contact_person.required' => 'Enter the primary contact person.',
            'primary_phone.required'          => 'Enter the primary phone number.',
            'primary_phone.regex'             => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.regex'           => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.different'       => 'Secondary phone must differ from the primary phone.',
            'nabl_lab_name.required'          => 'Enter the NABL laboratory name.',
            'monitoring_date.required'        => 'Enter the monitoring / sampling date.',
            'parivesh_acknowledgement_no.required' => 'Enter the Parivesh acknowledgement number.',
            'parivesh_uploaded_date.required' => 'Enter the date the report was uploaded.',
            'handlers.*.role.required_with'   => 'Enter the role for this person.',
            'waiver_reason.required_if'       => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'               => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'           => 'Remark may not be longer than 1000 characters.',
        ]);

        // Linked project / certificate must belong to the chosen customer
        if ($step === 1) {
            $errs = [];
            if (!empty($data['environment_project_id'])) {
                $proj = EnvironmentProject::find($data['environment_project_id']);
                if (! $proj || (int) $proj->customer_id !== (int) $data['customer_id']) {
                    $errs['environment_project_id'] = 'This EC project belongs to another customer.';
                }
            }
            if (!empty($data['ec_certificate_id'])) {
                $ec = EcCertificate::find($data['ec_certificate_id']);
                if ($ec->isDraft()) {
                    $errs['ec_certificate_id'] = 'This EC certificate is not issued yet.';
                } elseif (!empty($data['environment_project_id']) && (int) $ec->environment_project_id !== (int) $data['environment_project_id']) {
                    $errs['ec_certificate_id'] = 'This EC certificate belongs to another project.';
                }
            }
            if ($errs) {
                return back()->withErrors($errs)->withInput();
            }
        }

        // Document steps: every mandatory document of the step before continuing
        if (isset(self::DOC_STEPS[$step]) && !$exit) {
            $this->ensureDocumentSlots($comp);
            $missing = $this->missingMandatory($comp, EcComplianceDocument::CATEGORY_BY_FOLDER[self::DOC_STEPS[$step]]);
            if ($missing) {
                return back()->withErrors(['documents' => 'Upload the mandatory documents first: ' . implode(', ', $missing) . '.'])->withInput();
            }
        }

        DB::transaction(function () use ($step, $data, $request, $isOtherMineral, &$comp) {
            if ($step === 1) {
                $attrs = [
                    'customer_id'              => (int) $data['customer_id'],
                    'environment_project_id'   => $data['environment_project_id'] ?? null,
                    'environment_project_name' => ($data['environment_project_name'] ?? '') !== '' ? trim($data['environment_project_name']) : null,
                    'ec_certificate_id'        => $data['ec_certificate_id'] ?? null,
                    'project_name'             => trim($data['project_name']),
                    'district_id'              => (int) $data['district_id'],
                    'taluk_village'            => ($data['taluk_village'] ?? '') !== '' ? trim($data['taluk_village']) : null,
                    'mineral_id'               => $data['mineral_id'] ?? null,
                    'other_mineral_name'       => $isOtherMineral ? trim($data['other_mineral_name']) : null,
                    'compliance_period'        => $data['compliance_period'],
                    'compliance_year'          => $data['compliance_year'],
                    'submission_due_date'      => $data['submission_due_date'] ?? null,
                    'primary_contact_person'   => trim($data['primary_contact_person']),
                    'primary_phone'            => $data['primary_phone'],
                    'secondary_contact_person' => ($data['secondary_contact_person'] ?? '') !== '' ? trim($data['secondary_contact_person']) : null,
                    'secondary_phone'          => $data['secondary_phone'] ?? null,
                ];
                if ($comp) {
                    $comp->update($attrs);
                } else {
                    $comp = EcCompliance::create($attrs + [
                        'compliance_no'  => $this->nextNumber(EcCompliance::class, 'compliance_no', 'HYC-' . $data['compliance_year'] . '-'),
                        'status'         => 'draft',
                        'product_value'  => 0,
                        'paid_amount'    => 0,
                        'pending_amount' => 0,
                        'payment_status' => 'pending',
                        'created_by'     => Auth::id(),
                    ]);
                    $this->logComp($comp, 'draft_saved', "Half-yearly compliance draft {$comp->compliance_no} started.");
                }
                if ($request->hasFile('ec_certificate_file')) {
                    $file = $request->file('ec_certificate_file');
                    $dir = $comp->uploadDir();
                    File::ensureDirectoryExists(public_path($dir), 0755, true);
                    $name = 'PRIOR_EC_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
                    $file->move(public_path($dir), $name);
                    EcComplianceDocument::deleteStoredFile($comp->ec_certificate_file);
                    $comp->update(['ec_certificate_file' => $dir . '/' . $name, 'ec_certificate_name' => $file->getClientOriginalName()]);
                }
                session(['ec_compliance_id' => $comp->id]);
                $this->ensureDocumentSlots($comp);
            } elseif ($step === 3) {
                $comp->update([
                    'nabl_lab_name'       => $data['nabl_lab_name'] ?? null,
                    'nabl_certificate_no' => $data['nabl_certificate_no'] ?? null,
                    'monitoring_date'     => $data['monitoring_date'] ?? null,
                ]);
            } elseif ($step === 5) {
                $comp->update([
                    'parivesh_app_no'             => $data['parivesh_app_no'] ?? null,
                    'parivesh_acknowledgement_no' => $data['parivesh_acknowledgement_no'] ?? null,
                    'parivesh_uploaded_date'      => $data['parivesh_uploaded_date'] ?? null,
                ]);
            } elseif ($step === 6) {
                ApplicationHandler::where('application_type', 'ec_compliance')->where('application_id', $comp->id)->delete();
                $order = 1;
                foreach ((array) ($data['handlers'] ?? []) as $h) {
                    $name = trim((string) ($h['person_name'] ?? ''));
                    if ($name === '') continue;
                    ApplicationHandler::create([
                        'application_type' => 'ec_compliance',
                        'application_id'   => $comp->id,
                        'handlerable_type' => EcCompliance::class,
                        'handlerable_id'   => $comp->id,
                        'name'             => $name,
                        'role'             => trim((string) ($h['role'] ?? '')),
                        'notes'            => trim((string) ($h['notes'] ?? '')) ?: null,
                        'sort_order'       => $order++,
                    ]);
                }
            } elseif ($step === 7) {
                [$pv, $pa, $pe, $status, $waiverCols] = $this->compPaymentFields($request, $comp);
                if ($status !== 'free') {
                    \App\Support\PaymentConsistency::assert($request->input('payment_status') ?: null, $pv, $pa);
                }
                $wasFree = $comp->isFree();
                $note = $status === 'free' ? null : (($data['payment_notes'] ?? '') !== '' ? trim($data['payment_notes']) : null);
                $comp->update(['product_value' => $pv, 'paid_amount' => $pa, 'pending_amount' => $pe, 'payment_status' => $status, 'payment_remark' => (trim((string) ($data['payment_remark'] ?? '')) ?: null), 'payment_notes' => $note] + $waiverCols);
                ApplicationPayment::updateOrCreate(
                    ['application_type' => 'ec_compliance', 'application_id' => $comp->id],
                    [
                        'payable_type'   => EcCompliance::class,
                        'payable_id'     => $comp->id,
                        'product_value'  => $pv,
                        'paid_amount'    => $pa,
                        'pending_amount' => $pe,
                        'payment_status' => $status,
                        'notes'          => $status === 'free' ? 'Fee waived (Free): ' . ($waiverCols['waiver_reason'] ?? '') : $note,
                    ]
                );
                if ($status === 'free' && !$wasFree) {
                    $this->logComp($comp, 'fee_waived', 'Fee waived (Free). Quoted value ₹' . inr((float) $waiverCols['waived_amount']) . '. Reason: ' . $waiverCols['waiver_reason']);
                } elseif ($wasFree && $status !== 'free') {
                    $this->logComp($comp, 'fee_waiver_removed', "Fee waiver removed; payment status is now {$status}.");
                }
            }
        });

        if ($exit) {
            session()->forget('ec_compliance_id');
            return redirect()->route('ec-compliance.index')
                ->with('success', "Compliance {$comp->compliance_no} saved as a draft. Use Resume to continue it later.");
        }
        $targetStep = (int) $request->input('target_step', $step + 1);
        $nextStep = ($targetStep > $step && $targetStep <= self::WIZARD_STEPS) ? $targetStep : ($step + 1);
        return redirect()->route('ec-compliance.step', ['step' => $nextStep, 'resume' => $comp->id]);
    }

    /** [value, paid, pending, status, waiverColumns] — Lease / Mining / EC / PPT "Free" parity. */
    private function compPaymentFields(Request $request, ?EcCompliance $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        // Receipts issued in Accounts: the paid amount is fixed and the fee cannot be made Free
        if ($existing && ($request->has('paid_amount') || $status === 'free')) {
            \App\Support\ReceiptLock::assert('ec_compliance', $existing->id, $status, (float) $request->input('paid_amount', 0), (float) ($existing->paid_amount ?? 0));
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

    private function logComp(EcCompliance $c, string $action, string $description): void
    {
        ActivityLog::create([
            'loggable_type' => EcCompliance::class,
            'loggable_id'   => $c->id,
            'user_id'       => Auth::id(),
            'action'        => $action,
            'description'   => $description,
            'created_at'    => now(),
        ]);
    }

    /**
     * Step 8: submit the filing (draft -> uploaded_to_parivesh). A submitted one just saves.
     */
    public function store(Request $request)
    {
        $comp = $this->wizardCompliance($request);
        if (!$comp) {
            return redirect()->route('ec-compliance.step', 1)->with('error', 'Start with the project details.');
        }
        if (!$comp->customer_id || !$comp->project_name || !$comp->district_id || !$comp->compliance_period) {
            return redirect()->route('ec-compliance.step', ['step' => 1, 'resume' => $comp->id])->with('error', 'Complete the project details before submitting.');
        }
        if (!$comp->nabl_lab_name || !$comp->monitoring_date) {
            return redirect()->route('ec-compliance.step', ['step' => 3, 'resume' => $comp->id])->with('error', 'Enter the NABL laboratory details before submitting.');
        }
        if (!$comp->parivesh_acknowledgement_no || !$comp->parivesh_uploaded_date) {
            return redirect()->route('ec-compliance.step', ['step' => 5, 'resume' => $comp->id])->with('error', 'Enter the Parivesh acknowledgement details before submitting.');
        }
        $this->ensureDocumentSlots($comp);
        foreach (self::DOC_STEPS as $s => $folder) {
            $missing = $this->missingMandatory($comp, EcComplianceDocument::CATEGORY_BY_FOLDER[$folder]);
            if ($missing) {
                return redirect()->route('ec-compliance.step', ['step' => $s, 'resume' => $comp->id])
                    ->withErrors(['documents' => 'Upload the mandatory documents first: ' . implode(', ', $missing) . '.']);
            }
        }

        $wasDraft = $comp->isDraft();
        if (\App\Support\CompletedEdit::isOverride($comp->isCompleted())) {
            \App\Support\CompletedEdit::audit($comp, "half-yearly compliance {$comp->compliance_no}");
        }
        if ($wasDraft) {
            $comp->update(['status' => 'uploaded_to_parivesh', 'submission_date' => now()->toDateString()]);
        }
        $this->logComp($comp, $wasDraft ? 'submitted' : 'updated', $wasDraft
            ? "Half-yearly compliance {$comp->compliance_no} submitted (Parivesh ack {$comp->parivesh_acknowledgement_no})."
            : "Half-yearly compliance {$comp->compliance_no} updated from the wizard.");
        session()->forget(['ec_compliance_wizard', 'ec_compliance_id']);

        return redirect()->route('ec-compliance.show', $comp->id)
            ->with('success', "Half-Yearly Compliance {$comp->compliance_no} " . ($wasDraft ? 'recorded.' : 'updated.'));
    }

    /**
     * Show Compliance Dossier
     */
    public function show($id)
    {
        $compliance = \App\Support\BranchRead::query(EcCompliance::class, 'ec_compliance.view')->with(['customer', 'environmentProject', 'ecCertificate', 'district', 'mineral', 'handlers', 'payments', 'documents'])->findOrFail($id);
        if ($compliance->isDraft() && \App\Http\Middleware\DraftAccess::canResume('ec_compliance')) {
            return redirect()->route('ec-compliance.step', ['step' => 1, 'resume' => $compliance->id]);
        }
        if (!$compliance->isDraft() && EcCompliance::whereKey($compliance->id)->exists()) {
            $this->ensureDocumentSlots($compliance);
        }
        $compliance->load('documents');
        $comp = $compliance;
        $icons = ['documents' => 'fa-folder-open text-primary', 'site_analysis' => 'fa-flask text-warning', 'report' => 'fa-file-alt text-info', 'parivesh_upload' => 'fa-cloud-upload-alt text-success'];
        $docGroups = collect(self::DOC_STEPS)->map(function ($folder) use ($comp, $icons) {
            $category = EcComplianceDocument::CATEGORY_BY_FOLDER[$folder];
            return [
                'title'    => $folder,
                'category' => $category,
                'icon'     => $icons[$category],
                'docs'     => $this->categoryDocuments($comp, $category)->map(fn ($d) => $this->docPayload($d))->all(),
            ];
        })->values()->all();
        $canEditDocs = !$compliance->isDraft() && \App\Models\Scopes\BranchScope::matchesBranch($compliance, Auth::user())
            && Auth::user()->canAny(['ec_compliance.edit', 'ec_compliance.create']);
        return view('pages.ec_compliance.show', compact('compliance', 'comp', 'docGroups', 'canEditDocs'));
    }

    /**
     * Upload a checklist document (direct file or chunked upload token).
     * Saved under public/uploads/ec_compliance/{compliance no}.
     */
    public function uploadDocument(Request $request)
    {
        $allowed = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z',
            'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'rtf',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'xml', 'dwg', 'dxf',
            'mp4', 'mov'
        ];
        $request->validate([
            'doc_id'       => 'required|integer|exists:ec_compliance_documents,id',
            'upload_token' => 'nullable|string|max:100',
            'file'         => 'required_without:upload_token|nullable|file|max:52428800',
        ]);
        $doc = EcComplianceDocument::with('compliance')->findOrFail($request->input('doc_id'));
        $comp = $doc->compliance;
        abort_unless($comp, 404);
        $this->guardCompleted($comp);

        $dir = $comp->uploadDir();
        File::ensureDirectoryExists(public_path($dir), 0755, true);

        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', Auth::id())->firstOrFail();
            $srcRel = $upload->isAssembled()
                ? $upload->file_path
                : app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'ec_compliance', $comp->id)['file_path'];
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $relPath = $dir . '/' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            if (!@rename(public_path($srcRel), public_path($relPath))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $upload->update(['target_module' => 'ec_compliance', 'reference_id' => $comp->id, 'status' => 'completed']);
        } else {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $name = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $file->move(public_path($dir), $name);
            $relPath = $dir . '/' . $name;
        }

        if ($doc->file_path && $doc->file_path !== $relPath) {
            EcComplianceDocument::deleteStoredFile($doc->file_path);
        }
        $doc->update([
            'file_name'   => substr($origName, 0, 255),
            'file_path'   => $relPath,
            'file_type'   => $ext,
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
        $request->validate(['doc_id' => 'required|integer|exists:ec_compliance_documents,id']);
        $doc = EcComplianceDocument::with('compliance')->findOrFail($request->input('doc_id'));
        $this->guardCompleted($doc->compliance);
        EcComplianceDocument::deleteStoredFile($doc->file_path);
        if ($doc->is_custom) {
            $doc->forceDelete();
            return response()->json(['status' => 1, 'success' => true, 'message' => 'Document removed.', 'removed' => true]);
        }
        $doc->update(['file_name' => null, 'file_path' => null, 'file_type' => null, 'file_size' => null, 'status' => 'pending', 'uploaded_by' => null]);
        return response()->json(['status' => 1, 'success' => true, 'message' => 'File removed.', 'doc' => $this->docPayload($doc->fresh())]);
    }

    /** Mandatory / Optional for this filing only. */
    public function setDocumentRequirement(Request $request)
    {
        $data = $request->validate([
            'doc_id'       => 'required|integer|exists:ec_compliance_documents,id',
            'is_mandatory' => 'required|boolean',
        ]);
        $doc = EcComplianceDocument::with('compliance')->findOrFail($data['doc_id']);
        $this->guardCompleted($doc->compliance);
        $doc->update(['is_mandatory' => (bool) $data['is_mandatory']]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' is now " . ($doc->is_mandatory ? 'mandatory.' : 'optional.'), 'doc' => $this->docPayload($doc)]);
    }

    /** "Add Document": an extra checklist row on one step. */
    public function addCustomDocument(Request $request)
    {
        $data = $request->validate([
            'compliance_id'   => 'required|integer|exists:ec_compliances,id',
            'folder_category' => 'required|in:documents,site_analysis,report,parivesh_upload',
            'document_name'   => 'required|string|min:2|max:255',
            'is_mandatory'    => 'nullable|boolean',
        ], ['document_name.required' => 'Enter the document name.']);
        $this->guardCompleted(EcCompliance::find($data['compliance_id']));
        $name = trim($data['document_name']);
        if (EcComplianceDocument::where('ec_compliance_id', $data['compliance_id'])->where('folder_category', $data['folder_category'])->where('document_name', $name)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['document_name' => 'A document with this name is already in the list.']);
        }
        $doc = EcComplianceDocument::create([
            'ec_compliance_id' => $data['compliance_id'],
            'folder_category'  => $data['folder_category'],
            'document_name'    => $name,
            'is_mandatory'     => (bool) ($data['is_mandatory'] ?? false),
            'is_custom'        => true,
            'status'           => 'pending',
        ]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$name}' added.", 'doc' => $this->docPayload($doc)]);
    }

    /** Stream a stored document (also older files on the storage disk). */
    public function downloadDocument(Request $request, int $id)
    {
        $doc = EcComplianceDocument::findOrFail($id);
        $path = EcComplianceDocument::absolutePathFor($doc->file_path);
        abort_unless($path, 404);
        return $request->boolean('inline')
            ? response()->file($path)
            : response()->download($path, $doc->file_name ?: basename($path));
    }

    /**
     * Update EC Compliance Status (standard or custom manual status).
     */
    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status'       => 'required|in:documents_collected,lab_analysed,report_prepared,uploaded_to_parivesh,completed,archived',
            'status_notes' => 'nullable|string|max:1000',
        ]);

        $compliance = EcCompliance::findOrFail($id);
        $this->guardCompleted($compliance);
        $wantsJson = $request->ajax() || $request->wantsJson();
        $fail = function (string $msg) use ($wantsJson) {
            return $wantsJson
                ? response()->json(['status' => 0, 'message' => $msg], 422)
                : redirect()->back()->with('error', $msg);
        };

        if ($compliance->isDraft()) {
            return $fail('Finish the wizard (Resume) before changing the status of a draft.');
        }

        $cleanStatus = trim($request->status);

        if (in_array($cleanStatus, ['uploaded_to_parivesh', 'completed'], true)) {
            $missing = $this->missingMandatory($compliance);
            if (!empty($missing)) {
                $statusLabel = str_replace('_', ' ', $cleanStatus);
                return $fail("Cannot mark compliance as {$statusLabel}: " . count($missing) . " mandatory document(s) are missing (" . implode(', ', array_slice($missing, 0, 3)) . "). Please upload all mandatory documents first.");
            }

            $flagged = EcComplianceDocument::where('ec_compliance_id', $compliance->id)->where('status', 'revision_required')->count();
            if ($flagged > 0) {
                $statusLabel = str_replace('_', ' ', $cleanStatus);
                return $fail("Cannot mark compliance as {$statusLabel}: {$flagged} document(s) are marked for revision. Resolve and validate them first.");
            }
        }

        $updateData = ['status' => $cleanStatus];
        if ($request->has('status_notes')) {
            $updateData['status_notes'] = $request->status_notes;
        }
        $compliance->update($updateData);

        $noteLog = !empty($request->status_notes) ? " Notes: {$request->status_notes}" : '';
        ActivityLog::create([
            'loggable_type' => EcCompliance::class,
            'loggable_id'   => $compliance->id,
            'action'        => 'status_updated',
            'description'   => "EC Compliance status updated to '{$cleanStatus}'.{$noteLog}",
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        if ($wantsJson) {
            return response()->json(['status' => 1, 'message' => "Status updated to '{$cleanStatus}' successfully."]);
        }
        return redirect()->back()->with('success', "Status updated to '{$cleanStatus}' successfully.");
    }
}
