<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use App\Models\Customer;
use App\Models\District;
use App\Models\DocumentField;
use App\Models\EnvironmentDocument;
use App\Models\EnvironmentProject;
use App\Models\Folder;
use App\Models\Mineral;
use App\Models\PptApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\DgpsDocument;
use App\Models\DgpsSurvey;
use App\Models\EcCertificate;
use App\Models\MasterProject;
use App\Services\MasterPipelineService;

class EnverionsoneController extends Controller
{
    use \App\Http\Controllers\Concerns\WizardStoreHelpers;

    // ─── Module ID for Environment folders ────────────────────────────────
    const ENV_MODULE_ID = 1;

    /**
     * UNIFIED Landing Page — lists all Environment Clearance projects (B1 + B2)
     * with real dynamic KPI cards from DB (no static numbers).
     */
    public function index(Request $request)
    {
        if ($request->filled('draft_saved')) {
            $code = preg_replace('/[^A-Z0-9\-]/', '', strtoupper((string) $request->query('draft_saved')));
            session()->now('success', "Draft {$code} saved. Use Resume to continue it later.");
        }

        $allProjectIds = EnvironmentProject::pluck('id');

        // ── Dynamic KPIs ──────────────────────────────────────────────────
        $kpis = [
            'total'        => EnvironmentProject::count(),
            'b1_count'     => EnvironmentProject::where('category', 'B1')->count(),
            'b2_count'     => EnvironmentProject::where('category', 'B2')->count(),
            'approved'     => EnvironmentProject::where('status', 'approved')->count(),
            'in_progress'  => EnvironmentProject::whereIn('status', ['draft', 'validation'])->count(),
            'doc_uploaded' => EnvironmentDocument::whereIn('environment_project_id', $allProjectIds)
                ->whereNotNull('file_path')->count(),
            'doc_approved' => EnvironmentDocument::whereIn('environment_project_id', $allProjectIds)
                ->where('status', 'approved')->count(),
            'ec_issued'    => \App\Models\EcCertificate::count(),
        ];

        $query = EnvironmentProject::with(['customer', 'district', 'documents', 'ecCertificates', 'dgpsSurvey'])->latest();

        if ($request->filled('category') && in_array($request->category, ['B1', 'B2'])) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('project_code', 'like', "%{$s}%")
                  ->orWhere('project_name', 'like', "%{$s}%")
                  ->orWhereHas('customer', function($cq) use ($s) {
                      $cq->where('customer_name', 'like', "%{$s}%")
                         ->orWhere('company_name', 'like', "%{$s}%")
                         ->orWhere('mimas_no', 'like', "%{$s}%");
                  });
            });
        }

        $allProjects = $query->paginate(20)->withQueryString();

        $recentActivities = ActivityLog::where('loggable_type', EnvironmentProject::class)
            ->latest()
            ->take(6)
            ->get();

        return view('pages.eviron.index', compact('kpis', 'allProjects', 'recentActivities'));
    }

    /**
     * Category Selection Wizard (GET) — Step 1: Pick B1/B2, Step 2: Project Details
     */
    public function create(Request $request)
    {
        $step     = (int) $request->query('step', 1);
        $category = $request->query('category', null);
        $subCat   = $request->query('sub_category', null);

        // Resume an intake draft (ENV-DRAFT-*): saved from this wizard or moved from a Mining Plan
        $draft = null;
        $pf = [];
        $draftDocs = [];
        $draftHandlers = collect();
        if ($request->filled('resume')) {
            $draft = EnvironmentProject::with(['customer', 'miningApplication', 'documents'])->find((int) $request->query('resume'));
            if (!$draft) {
                return redirect()->route('eviron.index')->with('error', 'Environment Clearance draft not found.');
            }
            if (!$draft->is_intake_draft) {
                return redirect()->route('eviron.show', $draft->id)->with('info', "{$draft->project_code} is already completed.");
            }
            $cust = $draft->customer;
            $pf = [
                'customer_id'              => $draft->customer_id,
                'lease_application_id'     => $draft->lease_application_id,
                'client_name'              => $cust?->customer_name ?? $draft->contact_name,
                'company_name'             => $cust?->company_name,
                'project_name'             => $draft->project_name,
                'district_id'              => $draft->district_id,
                'location'                 => $draft->location,
                'taluk'                    => $draft->taluk ?? $draft->miningApplication?->taluk,
                'village'                  => $draft->village ?? $draft->miningApplication?->village,
                'survey_numbers'           => $draft->survey_numbers ?? $draft->miningApplication?->survey_numbers_text,
                'area_extent_ha'           => $draft->area_extent_ha ?? $draft->miningApplication?->area_extent_ha,
                'mineral_id'               => $draft->mineral_id ?? $draft->miningApplication?->mineral_id,
                'other_mineral_name'       => $draft->other_mineral_name ?? $draft->miningApplication?->other_mineral_name,
                'lease_tenure_value'       => $draft->lease_tenure_value ?? $draft->miningApplication?->validity_years,
                'lease_tenure_unit'        => $draft->lease_tenure_unit ?? ($draft->miningApplication?->validity_years ? 'years' : 'years'),
                'approved_mining_plan_no'  => $draft->approved_mining_plan_no ?? $draft->miningApplication?->approval_order_no,
                'go_number'                => $draft->go_number,
                'contact_name'             => $draft->contact_name,
                'secondary_contact_person' => $draft->secondary_contact_person,
                'contact_phone'            => $draft->contact_phone,
                'secondary_phone'          => $draft->secondary_phone,
                'contact_email'            => $draft->contact_email,
                'mimas_no'                 => $cust?->mimas_no,
                'parivesh_password'        => $draft->parivesh_password,
                'email_password'           => $draft->email_password,
                // a free draft shows its quoted (waived) value in the value box
                'product_value'            => $draft->payment_status === 'free' ? $draft->waived_amount : $draft->product_value,
                'paid_amount'              => $draft->paid_amount,
                'payment_status'           => $draft->payment_status,
                'waiver_reason'            => $draft->waiver_reason,
                'payment_remark'           => $draft->payment_remark,
            ];
            if ($draft->category) {
                $category = $category ?: $draft->category;
                $subCat   = $subCat ?: $draft->sub_category;
                $draftDocs = $this->draftDocumentsPayload($draft);
            }
            $draftHandlers = ApplicationHandler::where('application_type', 'environment')
                ->where('application_id', $draft->id)->orderBy('sort_order')->get();
        }

        // Datalist for the Customer Unique ID lookup only (no contact data in the page)
        $customers = Customer::whereNotNull('mimas_no')->where('mimas_no', '!=', '')
            ->with('district:id,name')
            ->orderBy('customer_name')
            ->get(['id', 'mimas_no', 'customer_name', 'company_name', 'district_id']);
        $districts = District::where('status', 1)->orderBy('name')->get();
        $minerals  = Mineral::where('status', 1)->orderBy('name')->get();

        return view('pages.eviron.create', compact(
            'step', 'category', 'subCat', 'customers', 'districts', 'minerals',
            'draft', 'pf', 'draftDocs', 'draftHandlers'
        ));
    }

    /**
     * Store new Environment Project (POST) — handles B1-SC1, B1-SC2, B2
     */
    public function store(Request $request)
    {
        $isOtherMineral = $request->filled('mineral_id')
            && strcasecmp(trim((string) Mineral::whereKey($request->input('mineral_id'))->value('name')), 'Others') === 0;

        $validated = $request->validate([
            'category'      => 'required|in:B1,B2',
            'sub_category'  => 'nullable|in:TOR,EIA,ETA,SC1,SC2',
            'resume_id'     => 'nullable|integer|exists:environment_projects,id',
            'customer_id'   => 'nullable|integer|exists:customers,id',
            'client_name'   => 'required|string|max:255',
            'company_name'  => 'nullable|string|max:255',
            'project_name'  => 'required|string|max:255',
            'district_id'   => 'required|exists:districts,id',
            'location'                 => 'nullable|string|max:1000',
            'taluk'                    => 'nullable|string|max:255',
            'village'                  => 'nullable|string|max:255',
            'survey_numbers'           => 'nullable|string|max:1000',
            'area_extent_ha'           => ['nullable', 'string', 'max:50', 'regex:/^\d+(\.\d+){0,2}$/'],
            'mineral_id'               => 'nullable|integer|exists:minerals,id',
            'other_mineral_name'       => ($isOtherMineral ? 'required' : 'nullable') . '|string|min:2|max:255',
            'lease_tenure_value'       => 'nullable|integer|min:1|max:36500',
            'lease_tenure_unit'        => 'nullable|in:years,months,days',
            'approved_mining_plan_no'  => 'nullable|string|max:100',
            'go_number'                => 'nullable|string|max:100',
            'contact_name'             => 'nullable|string|max:255',
            'secondary_contact_person' => 'nullable|string|max:255',
            'contact_phone'            => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'secondary_phone'          => ['nullable', 'regex:/^[6-9][0-9]{9}$/', 'different:contact_phone'],
            'contact_email'            => 'nullable|email|max:255',
            'parivesh_password'        => 'nullable|string|max:255',
            'email_password'           => 'nullable|string|max:255',
            'mimas_no'                 => 'nullable|string|max:50',
            'mining_application_id'    => 'nullable|integer|exists:mining_applications,id',
            'lease_application_id'     => 'nullable|integer|exists:lease_applications,id',
            'product_value'            => 'nullable|numeric|min:0',
            'paid_amount'              => 'nullable|numeric|min:0',
            'payment_status'           => 'nullable|in:pending,partial,paid,free',
            'waiver_reason'            => 'required_if:payment_status,free|nullable|string|min:5|max:1000',
            'payment_remark'           => 'nullable|string|max:1000',
            'handlers'                 => 'nullable|array',
            'handlers.*.person_name'   => 'nullable|string|max:255',
            'handlers.*.role'          => 'nullable|required_with:handlers.*.person_name|string|max:255',
        ], [
            'handlers.*.role.required_with' => 'Enter the role for this person.',
            'waiver_reason.required_if' => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'         => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'        => 'Remark may not be longer than 1000 characters.',
            'contact_phone.regex'   => 'Contact phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.regex' => 'Secondary phone must be 10 digits and start with 6, 7, 8 or 9.',
            'aadhaar_no.regex'      => 'Aadhaar must be 12 digits (e.g. 9876-5432-1012).',
        ]);

        \App\Support\PaymentConsistency::assert(
            $request->input('payment_status') ?: null,
            (float) $request->input('product_value', 0),
            (float) $request->input('paid_amount', 0)
        );

        // B1 must have sub_category
        if ($validated['category'] === 'B1' && empty($validated['sub_category'])) {
            return back()->withErrors(['sub_category' => 'B1 Category requires a Sub Category selection (TOR).'])
                ->withInput();
        }

        return DB::transaction(function () use ($validated, $request, $isOtherMineral) {
            // Resuming a draft moved from a Mining Plan: complete that record
            // (same Common ID, carried documents) instead of creating a new one.
            $draft = null;
            if (!empty($validated['resume_id'])) {
                $draft = EnvironmentProject::whereKey($validated['resume_id'])
                    ->where('project_code', 'like', 'ENV-DRAFT-%')
                    ->lockForUpdate()
                    ->first();
                if (!$draft) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'category' => 'This Environment Clearance draft was already completed.',
                    ]);
                }
                // Mandatory checklist documents must be uploaded (the wizard checks this too)
                $missing = EnvironmentDocument::where('environment_project_id', $draft->id)
                    ->whereNull('file_path')->get()
                    ->filter(fn ($d) => $d->isMandatory());
                if ($missing->isNotEmpty()) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'documents' => $missing->count() . ' mandatory document(s) not uploaded: '
                            . $missing->pluck('document_name')->take(5)->implode(', ')
                            . ($missing->count() > 5 ? ' and ' . ($missing->count() - 5) . ' more' : '')
                            . '. Upload them in Step 3, or set them to Optional.',
                    ]);
                }
            }

            $year = date('Y');
            $cat  = $validated['category'];
            $sc   = null;
            if ($cat === 'B1') {
                $rawSc = $validated['sub_category'] ?? 'TOR';
                $sc    = in_array($rawSc, ['EIA', 'ETA', 'SC2']) ? 'EIA' : 'TOR';
            }

            // Generate unique project code
            $prefix      = "ENV-{$cat}-{$year}-";
            $lastProject = EnvironmentProject::where('project_code', 'like', $prefix . '%')
                ->withTrashed()
                ->lockForUpdate()
                ->orderByRaw("CAST(SUBSTRING_INDEX(project_code, '-', -1) AS UNSIGNED) DESC")
                ->first();
            $lastNum = $lastProject ? (int) substr($lastProject->project_code, strrpos($lastProject->project_code, '-') + 1) : 0;
            $seq = $lastNum + 1;
            do {
                $code = $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (EnvironmentProject::withTrashed()->where('project_code', $code)->exists());

            // Resolve or link customer
            $customerId = $this->resolveCustomerId($validated);

            if ($customerId && (!empty($validated['parivesh_password']) || !empty($validated['email_password']))) {
                $syncCust = Customer::find($customerId);
                if ($syncCust) {
                    $custUpdate = [];
                    if (!empty($validated['parivesh_password'])) $custUpdate['parivesh_password'] = $validated['parivesh_password'];
                    if (!empty($validated['email_password'])) $custUpdate['email_password'] = $validated['email_password'];
                    $syncCust->update($custUpdate);
                }
            }

            [$pv, $pa, $pe, $status, $waiverCols] = $this->envPaymentFields($request, $draft);

            $miningAppId = $draft?->mining_application_id ?? $request->input('mining_application_id');
            $leaseAppId  = $draft?->lease_application_id ?? $request->input('lease_application_id');
            if ($miningAppId && !$leaseAppId) {
                $mApp = \App\Models\MiningApplication::find($miningAppId);
                $leaseAppId = $mApp?->lease_application_id;
            }

            // Create environment project (or complete the resumed draft)
            $projectAttrs = [
                'project_code'             => $code,
                'customer_id'              => $customerId,
                'mining_application_id'    => $miningAppId,
                'lease_application_id'     => $leaseAppId,
                'category'                 => $cat,
                'sub_category'             => $sc,
                'b1_stage'                 => ($cat === 'B1') ? 'sc1_prep' : null,
                'project_name'             => $validated['project_name'],
                'district_id'              => $validated['district_id'],
                'location'                 => $validated['location'] ?? null,
                'taluk'                    => $validated['taluk'] ?? null,
                'village'                  => $validated['village'] ?? null,
                'survey_numbers'           => $validated['survey_numbers'] ?? null,
                'area_extent_ha'           => $validated['area_extent_ha'] ?? null,
                'mineral_id'               => $validated['mineral_id'] ?? null,
                'other_mineral_name'       => $isOtherMineral ? trim((string) ($validated['other_mineral_name'] ?? '')) : null,
                'lease_tenure_value'       => $validated['lease_tenure_value'] ?? null,
                'lease_tenure_unit'        => !empty($validated['lease_tenure_value']) ? ($validated['lease_tenure_unit'] ?? 'years') : null,
                'approved_mining_plan_no'  => $validated['approved_mining_plan_no'] ?? null,
                'go_number'                => $validated['go_number'] ?? null,
                'contact_name'             => $validated['contact_name'] ?? $validated['client_name'],
                'secondary_contact_person' => $validated['secondary_contact_person'] ?? null,
                'contact_phone'            => $validated['contact_phone'],
                'secondary_phone'          => $validated['secondary_phone'] ?? null,
                'contact_email'            => $validated['contact_email'] ?? null,
                'parivesh_password'        => $validated['parivesh_password'] ?? null,
                'email_password'           => $validated['email_password'] ?? null,
                'product_value'            => $pv,
                'paid_amount'              => $pa,
                'pending_amount'           => $pe,
                'payment_status'           => $status,
                'payment_remark'           => trim((string) ($validated['payment_remark'] ?? '')) ?: null,
                'status'                   => 'draft',
                'branch_id'                => auth()->user()->branch_id ?? 1,
                'created_by'               => Auth::id(),
            ] + $waiverCols;
            $wasFree = $draft && $draft->payment_status === 'free';
            $draftCode = null;
            if ($draft) {
                $draftCode = $draft->project_code;
                unset($projectAttrs['created_by'], $projectAttrs['branch_id']);
                $draft->update($projectAttrs);
                $project = $draft;
            } else {
                $project = EnvironmentProject::create($projectAttrs);
            }

            // Save Application Handlers (a resumed draft may already hold autosaved rows)
            if ($draft && is_array($request->input('handlers'))) {
                ApplicationHandler::where('application_type', 'environment')->where('application_id', $project->id)->delete();
            }
            if ($request->has('handlers') && is_array($request->input('handlers'))) {
                foreach ($request->input('handlers') as $idx => $h) {
                    $name = trim($h['person_name'] ?? ($h['name'] ?? ''));
                    if (!empty($name)) {
                        ApplicationHandler::create([
                            'application_type' => 'environment',
                            'application_id'   => $project->id,
                            'handlerable_type' => EnvironmentProject::class,
                            'handlerable_id'   => $project->id,
                            'name'             => $name,
                            'role'             => trim((string) ($h['role'] ?? '')),
                            'notes'            => $h['notes'] ?? null,
                            'sort_order'       => $idx + 1,
                        ]);
                    }
                }
            }

            // Save Application Payment
            ApplicationPayment::updateOrCreate([
                'application_type' => 'environment',
                'application_id'   => $project->id,
            ], [
                'payable_type'     => EnvironmentProject::class,
                'payable_id'       => $project->id,
                'product_value'    => $pv,
                'paid_amount'      => $pa,
                'pending_amount'   => $pe,
                'payment_status'   => $status,
                'notes'            => $status === 'free'
                    ? 'Fee waived (Free): ' . ($waiverCols['waiver_reason'] ?? '')
                    : $request->input('payment_notes', 'Initial Environment Clearance registration fee settlement'),
            ]);

            if ($status === 'free' && !$wasFree) {
                ActivityLog::create([
                    'loggable_type' => EnvironmentProject::class,
                    'loggable_id'   => $project->id,
                    'user_id'       => Auth::id(),
                    'action'        => 'fee_waived',
                    'description'   => 'Application fee waived (Free). Quoted value ₹' . number_format((float) ($waiverCols['waived_amount'] ?? 0), 2) . '. Reason: ' . ($waiverCols['waiver_reason'] ?? ''),
                    'created_at'    => now(),
                ]);
            } elseif ($wasFree && $status !== 'free') {
                ActivityLog::create([
                    'loggable_type' => EnvironmentProject::class,
                    'loggable_id'   => $project->id,
                    'user_id'       => Auth::id(),
                    'action'        => 'fee_waiver_removed',
                    'description'   => 'Fee waiver removed; payment status is now ' . $status . '.',
                    'created_at'    => now(),
                ]);
            }

            // Auto-generate document checklist slots for this category
            $this->autoGenerateDocumentSlots($project);

            // Documents carried over from the Mining Plan sit in a holding folder
            // until the category is known; put them in this category's folders.
            if ($draft) {
                $folderNames = $project->folder_names;
                $envFolders = Folder::where('module_id', self::ENV_MODULE_ID)
                    ->whereIn('name', $folderNames)->get()->keyBy('name');
                $mainFolder = $envFolders->get($folderNames[0] ?? '') ?? $envFolders->first();
                $gisFolder  = $envFolders->get('GIS & Maps') ?? $mainFolder;
                if ($mainFolder) {
                    EnvironmentDocument::where('environment_project_id', $project->id)
                        ->whereNull('document_field_id')
                        ->whereNotNull('file_path')
                        ->whereNotIn('folder_id', $envFolders->pluck('id'))
                        ->get()
                        ->each(function ($d) use ($mainFolder, $gisFolder) {
                            $isGis = (bool) preg_match('/\b(kml|kmz|gis|map|dgps|way ?points?)\b/i', $d->document_name . ' ' . $d->file_name);
                            $d->update(['folder_id' => ($isGis ? $gisFolder : $mainFolder)->id]);
                        });
                }
            }

            // Handle optional document uploads from Step 3 intake wizard
            if ($request->hasFile('documents')) {
                $files = $request->file('documents');
                $dir   = EnvironmentDocument::uploadDir($project->project_code);
                foreach ($files as $fieldId => $file) {
                    if ($file && $file->isValid()) {
                        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
                        $size = $file->getSize();
                        $ext  = $file->extension();
                        $file->move(public_path($dir), $filename);
                        $path = $dir . '/' . $filename;
                        $doc = EnvironmentDocument::where('environment_project_id', $project->id)
                            ->where('document_field_id', $fieldId)
                            ->first();
                        if ($doc) {
                            $doc->update([
                                'file_name'   => $file->getClientOriginalName(),
                                'file_path'   => $path,
                                'file_type'   => $ext,
                                'file_size'   => $size,
                                'status'      => 'uploaded',
                                'uploaded_by' => Auth::id(),
                                'uploaded_at' => now(),
                            ]);
                        }
                    }
                }
            }

            ActivityLog::create([
                'loggable_type' => EnvironmentProject::class,
                'loggable_id'   => $project->id,
                'action'        => 'project_created',
                'description'   => $draft
                    ? "Environment Clearance draft {$draftCode} completed as {$code} ({$cat}" . ($sc ? "/{$sc}" : '') . ")."
                    : "Environment Clearance project {$code} ({$cat}" . ($sc ? "/{$sc}" : '') . ") created.",
                'user_id'       => Auth::id(),
                'created_at'    => now(),
            ]);

            return redirect()->route('eviron.show', $project->id)
                ->with('success', "Project {$code} created successfully! You can now upload documents.");
        });
    }

    /**
     * UNIFIED Project Show — dynamic folder tabs based on category + sub_category.
     * Works for B1/SC1, B1/SC2, and B2.
     */
    public function show(int $id)
    {
        // An intake draft (ENV-DRAFT-*) is finished in the wizard
        $draft = EnvironmentProject::whereKey($id)->where('project_code', 'like', 'ENV-DRAFT-%')->first(['id']);
        if ($draft) {
            return redirect()->route('eviron.create', ['resume' => $draft->id])
                ->with('info', 'Complete this Environment Clearance draft.');
        }

        $project = EnvironmentProject::with([
            'customer',
            'district',
            'mineral',
            'ecCertificates',
            'handlers',
            'payments',
            'pptStage1',
            'pptStage2',
            'pptApplications',
            'dgpsSurvey',
            'miningApplication.mineral',
            'miningApplication.minerals',
            'miningApplication.natureOfWork',
            'miningApplication.handlers',
            'leaseApplication.surveyNumbers',
            'leaseApplication.minerals',
            'leaseApplication.mineral',
            'leaseApplication.category',
            'leaseApplication.handlers',
        ])->findOrFail($id);

        // Auto-generate or synchronize document slots
        $this->autoGenerateDocumentSlots($project);

        // Get folder names for this project type
        $folderNames = $project->folder_names;

        $folders = Folder::where('module_id', self::ENV_MODULE_ID)
            ->whereIn('name', $folderNames)
            ->orderBy('sort_order')
            ->get();

        // Load documents grouped by folder
        $documentsByFolder = [];
        foreach ($folders as $folder) {
            $documentsByFolder[$folder->id] = EnvironmentDocument::where('environment_project_id', $project->id)
                ->where('folder_id', $folder->id)
                ->orderBy('id')
                ->get();
        }

        // Process flow stage (6.1 – 6.4) — based on project status.
        // "Reported" = reports generated, so all four stages are complete (5).
        // Once the project has gone to the PPT Department (or has an EC), the
        // status words "validation" / "approved" describe the SEAC appraisal,
        // not these stages — the four stages stay complete.
        // An open PPT revision reopens the project: its stages run again from the real status.
        $pastPptGate = !$project->revision_ppt_id && ($project->ppt_stage_1_id || $project->ppt_stage_2_id
            || $project->ecCertificates->isNotEmpty()
            || in_array($project->b1_stage, ['sc1_ppt_review', 'sc2_prep', 'sc2_ppt_review', 'completed'], true));
        $processStage = $pastPptGate ? 5 : self::processStageFor($project->status);
        $stageGate = $this->stageGate($project);

        // All projects for switcher dropdown
        $allProjects = EnvironmentProject::with('customer')->latest()->get();

        return view('pages.eviron.show', compact(
            'project', 'folders', 'documentsByFolder', 'processStage', 'allProjects', 'stageGate'
        ));
    }

    /**
     * What blocks the next Process Flow stage (Mining 6.1 – 6.4 parity):
     * mandatory documents still missing, documents flagged for revision, and
     * uploaded documents not reviewed yet.
     */
    private function stageGate(EnvironmentProject $project): array
    {
        $folderIds = Folder::where('module_id', self::ENV_MODULE_ID)
            ->whereIn('name', $project->folder_names)->pluck('id');
        $docs = EnvironmentDocument::with('documentField')
            ->where('environment_project_id', $project->id)
            ->whereIn('folder_id', $folderIds)
            ->get();

        $missing = $docs->filter(fn ($d) => blank($d->file_path) && $d->isMandatory())->pluck('document_name')->values();
        return [
            'uploaded'          => $docs->whereNotNull('file_path')->count(),
            'missing_mandatory' => $missing,
            'flagged'           => $docs->where('status', 'revision_required')->count(),
            'unreviewed'        => $docs->filter(fn ($d) => filled($d->file_path) && $d->status === 'uploaded')->count(),
        ];
    }

    /**
     * Move the project one Process Flow stage forward:
     * 6.1 Upload → 6.2 Validate (status validation) → 6.3 Approve (approved) → 6.4 Reports (reported).
     */
    public function advanceStage(Request $request, int $id)
    {
        $project = EnvironmentProject::findOrFail($id);
        $data = $request->validate(['to' => 'required|in:validation,approved,reported']);
        $to = $data['to'];
        $current = self::processStageFor($project->status);
        $allowedFrom = ['validation' => [1], 'approved' => [2, 3], 'reported' => [4]][$to];

        $fail = function (string $msg) use ($request) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 0, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        };

        if ($project->is_intake_draft) {
            return $fail('Complete the application in the wizard first.');
        }
        if (!in_array($current, $allowedFrom, true)) {
            return $fail('This step is not available at the current stage.');
        }

        $gate = $this->stageGate($project);
        if (in_array($to, ['validation', 'approved'], true)) {
            if ($gate['uploaded'] === 0) {
                return $fail('Upload the project documents first.');
            }
            if ($gate['missing_mandatory']->isNotEmpty()) {
                return $fail('Upload the mandatory document(s) first: ' . $gate['missing_mandatory']->take(5)->implode(', ')
                    . ($gate['missing_mandatory']->count() > 5 ? ' and ' . ($gate['missing_mandatory']->count() - 5) . ' more' : '') . '.');
            }
        }
        if ($to === 'approved' && $gate['flagged'] > 0) {
            return $fail($gate['flagged'] . ' document(s) are marked for revision. Resolve them before approving.');
        }

        $labels = ['validation' => '6.2 Validate Data', 'approved' => '6.3 Approve Data', 'reported' => '6.4 Generate Reports'];
        DB::transaction(function () use ($project, $to, $labels) {
            $project->update(['status' => $to]);
            if ($to === 'approved') {
                // approving the data validates every uploaded document still waiting for review
                EnvironmentDocument::where('environment_project_id', $project->id)
                    ->whereNotNull('file_path')->where('status', 'uploaded')
                    ->update(['status' => 'validated', 'reviewed_by' => Auth::id(), 'reviewed_at' => now()]);
            }
            ActivityLog::create([
                'loggable_type' => EnvironmentProject::class,
                'loggable_id'   => $project->id,
                'action'        => 'stage_advanced',
                'description'   => "Process Flow moved to {$labels[$to]}" . ($to === 'reported' ? ' — all four stages complete.' : '.'),
                'user_id'       => Auth::id(),
                'created_at'    => now(),
            ]);
        });

        $msg = $to === 'reported'
            ? 'Reports generated. Stages 6.1 – 6.4 are complete.'
            : "Moved to {$labels[$to]}.";
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['status' => 1, 'message' => $msg]);
        }
        return back()->with('success', $msg);
    }

    /**
     * Upload a document for an eviron project (supports direct file, replacement unlinking, and AJAX).
     */
    public function uploadDocument(Request $request, $id = null, $document = null)
    {
        $allowedExtensions = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'svg', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z', 'tar', 'gz',
            'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'csv', 'rtf',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'xml', 'dwg', 'dxf', 'shp', 'las', 'laz', 'ply', 'obs', 'rnx', 'dat', 'xyz',
            'mp4', 'webm', 'mkv', 'avi', 'mov'
        ];

        $request->validate([
            'upload_token' => 'nullable|string|max:100',
            'file' => [
                'required_without:upload_token',
                'nullable',
                'file',
                'max:524288000',
                function ($attribute, $value, $fail) use ($allowedExtensions) {
                    if ($value instanceof \Illuminate\Http\UploadedFile) {
                        $ext = strtolower($value->getClientOriginalExtension());
                        if (!in_array($ext, $allowedExtensions, true)) {
                            $fail("The {$attribute} must be a file of type: " . implode(', ', $allowedExtensions));
                        }
                    }
                }
            ],
            'project_id'             => 'nullable',
            'environment_project_id' => 'nullable',
            'document_id'            => 'nullable',
            'doc_id'                 => 'nullable',
            'doc_item'               => 'nullable',
            'folder_id'              => 'nullable|integer',
            'document_name'          => 'nullable|string|max:255',
        ]);

        $projectId = $id ?: ($request->input('project_id') ?: $request->input('environment_project_id'));
        $docId = $document ?: ($request->input('doc_id') ?: ($request->input('document_id') ?: $request->input('doc_item')));
        $docNameInput = $request->input('document_name');
        if ($projectId && is_numeric($projectId)) {
            $this->guardCompleted(EnvironmentProject::find($projectId));
        }

        $project = $projectId ? EnvironmentProject::find($projectId) : null;

        $doc = null;
        if ($docId && is_numeric($docId)) {
            $doc = EnvironmentDocument::find($docId);
            // a document of another project must not be overwritten
            if ($doc && $project && (int) $doc->environment_project_id !== (int) $project->id) {
                abort(404);
            }
        }
        if (!$doc && $project && $docNameInput) {
            $doc = EnvironmentDocument::where('environment_project_id', $project->id)
                ->where(function ($q) use ($docNameInput) {
                    $q->where('document_name', $docNameInput)
                      ->orWhere('document_name', 'like', '%' . $docNameInput . '%');
                })->first();
        }

        if (!$doc && $project) {
            $doc = EnvironmentDocument::create([
                'environment_project_id' => $project->id,
                'folder_id'              => $request->input('folder_id') ?: 1,
                'document_field_id'      => null,
                'document_name'          => $docNameInput ?: ($request->file('file') ? $request->file('file')->getClientOriginalName() : 'Document'),
                'status'                 => 'pending',
            ]);
        }

        $oldFilePath = $doc?->file_path;
        $sessionDocs = session('enviro_b1_wizard.uploaded_docs', []);
        $docItemKey = $request->input('doc_item') ?? ($doc?->id ?? ($docNameInput ?? 'doc_0'));
        if (!$oldFilePath && isset($sessionDocs[$docItemKey]['file_path'])) {
            $oldFilePath = $sessionDocs[$docItemKey]['file_path'];
        }

        $projectCode = $project?->project_code ?: 'B1_General';
        $dir      = EnvironmentDocument::uploadDir($projectCode);
        if (!is_dir(public_path($dir))) {
            @mkdir(public_path($dir), 0775, true);
        }
        if ($request->filled('upload_token')) {
            // Large file sent in chunks (GtmsChunkUploader): assemble, then move next to the other EC files
            $upload = \App\Models\ChunkedUpload::where('upload_token', $request->input('upload_token'))
                ->where('user_id', Auth::id())->firstOrFail();
            if (!$upload->isAssembled()) {
                $assembly = app(\App\Services\ChunkedUploadService::class)->assembleFile($upload->upload_token, 'environment', $project?->id);
                $srcRel = $assembly['file_path'];
            } else {
                $srcRel = $upload->file_path;
            }
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExtensions, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'The file must be a file of type: ' . implode(', ', $allowedExtensions)]);
            }
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $path = $dir . '/' . $safeName;
            if (!@rename(public_path($srcRel), public_path($path))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $fileSize = filesize(public_path($path));
        } else {
            $file     = $request->file('file');
            $origName = $file->getClientOriginalName();
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $fileSize = $file->getSize();
            $file->move(public_path($dir), $safeName);
            $path     = $dir . '/' . $safeName;
        }

        // Remove the replaced file (older files may still sit on the storage disk)
        if ($oldFilePath && $oldFilePath !== $path) {
            EnvironmentDocument::deleteStoredFile($oldFilePath);
        }

        $formattedSize = $fileSize >= 1048576 ? round($fileSize / 1048576, 2) . ' MB' : round($fileSize / 1024, 1) . ' KB';
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $isZip = in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true);

        if ($doc) {
            $doc->update([
                'file_name'   => substr($origName, 0, 255),
                'file_path'   => $path,
                'file_type'   => $ext,
                'file_size'   => $fileSize,
                'status'      => 'uploaded',
                'uploaded_by' => Auth::id(),
                'uploaded_at' => now(),
            ]);
        }

        $sessionDocs[$docItemKey] = [
            'doc_item'        => $docItemKey,
            'doc_id'          => $doc?->id,
            'doc_name'        => $doc?->document_name ?? $origName,
            'file_name'       => $origName,
            'file_path'       => $path,
            'file_url'        => asset($path),
            'file_size'       => $formattedSize,
            'file_size_bytes' => $fileSize,
            'is_zip'          => $isZip,
            'uploaded_at'     => now()->format('d M Y, h:i A'),
        ];
        session(['enviro_b1_wizard.uploaded_docs' => $sessionDocs]);

        if ($request->ajax() || $request->wantsJson() || $request->expectsJson() || $request->is('enviro_b1/*') || $request->is('enviro-b1/*') || $request->is('eviron/documents/*')) {
            return response()->json([
                'status'       => 1,
                'success'      => true,
                'message'      => "'" . ($doc?->document_name ?? $origName) . "' uploaded successfully.",
                'doc_id'       => $doc?->id,
                'doc_item'     => $docItemKey,
                'file_name'    => $origName,
                'file_path'    => $path,
                'file_url'     => asset($path),
                'file_size'    => $formattedSize,
                'size_bytes'   => $fileSize,
                'is_zip'       => $isZip,
            ]);
        }

        return back()->with('success', "'" . ($doc?->document_name ?? $origName) . "' uploaded successfully.");
    }

    /**
     * Remove an uploaded document for an environment project.
     */
    public function removeDocument(Request $request, $id = null, $document = null)
    {
        $projectId = $id ?: ($request->input('project_id') ?: $request->input('environment_project_id'));
        $docId = $document ?: ($request->input('doc_id') ?: ($request->input('document_id') ?: $request->input('doc_item')));
        $docNameInput = $request->input('document_name');
        if ($projectId && is_numeric($projectId)) {
            $this->guardCompleted(EnvironmentProject::find($projectId));
        }

        $doc = null;
        if ($docId && is_numeric($docId)) {
            $doc = EnvironmentDocument::find($docId);
        }
        if (!$doc && $projectId && $docNameInput) {
            $doc = EnvironmentDocument::where('environment_project_id', $projectId)
                ->where(function ($q) use ($docNameInput) {
                    $q->where('document_name', $docNameInput);
                })->first();
        }

        if ($doc) {
            EnvironmentDocument::deleteStoredFile($doc->file_path);

            if ($doc->document_field_id) {
                $doc->update([
                    'file_name'   => null,
                    'file_path'   => null,
                    'file_type'   => null,
                    'file_size'   => null,
                    'status'      => 'pending',
                    'uploaded_by' => null,
                    'uploaded_at' => null,
                ]);
            } else {
                $doc->delete();
            }
        }

        $sessionDocs = session('enviro_b1_wizard.uploaded_docs', []);
        $docItemKey = $request->input('doc_item') ?? $docId ?? $docNameInput;
        if ($docItemKey && isset($sessionDocs[$docItemKey])) {
            $sessionPath = $sessionDocs[$docItemKey]['file_path'] ?? null;
            if ($sessionPath) {
                EnvironmentDocument::deleteStoredFile($sessionPath);
            }
            unset($sessionDocs[$docItemKey]);
            session(['enviro_b1_wizard.uploaded_docs' => $sessionDocs]);
        }

        if ($request->ajax() || $request->wantsJson() || $request->expectsJson() || $request->is('enviro_b1/*') || $request->is('enviro-b1/*') || $request->is('eviron/documents/*')) {
            return response()->json([
                'status'   => 1,
                'success'  => true,
                'message'  => 'Document removed successfully.',
                'doc_id'   => $doc?->id ?? $docId,
                'doc_item' => $docItemKey,
            ]);
        }

        return back()->with('success', 'Document removed successfully.');
    }

    /**
     * Add and upload a custom document to an environment project folder.
     */
    public function addDocument(Request $request, int $id)
    {
        $request->validate([
            'folder_id'     => 'required|integer',
            'document_name' => 'required|string|max:255',
            'file'          => 'required|file|max:25600',
        ]);

        $project  = EnvironmentProject::findOrFail($id);
        $this->guardCompleted($project);
        $file     = $request->file('file');
        $dir      = EnvironmentDocument::uploadDir($project->project_code);
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $file->getClientOriginalName());
        $size     = $file->getSize();
        $ext      = $file->extension();
        $file->move(public_path($dir), $filename);
        $path     = $dir . '/' . $filename;

        EnvironmentDocument::create([
            'environment_project_id' => $id,
            'folder_id'              => $request->folder_id,
            'document_field_id'      => null,
            'document_name'          => $request->document_name,
            'file_name'              => $file->getClientOriginalName(),
            'file_path'              => $path,
            'file_type'              => $ext,
            'file_size'              => $size,
            'status'                 => 'uploaded',
            'uploaded_by'            => Auth::id(),
            'uploaded_at'            => now(),
        ]);

        return back()->with('success', "'{$request->document_name}' added and uploaded successfully.");
    }

    /**
     * Review a document (approve / request revision).
     */
    public function reviewDocument(Request $request, int $id, int $document)
    {
        $request->validate([
            'status'      => 'required|in:approved,revision_required',
            'review_note' => 'nullable|string|max:500',
        ]);

        $doc = EnvironmentDocument::where('environment_project_id', $id)->findOrFail($document);

        $doc->update([
            'status'      => $request->status,
            'review_note' => $request->review_note,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return back()->with('success', 'Document status updated successfully.');
    }

    /**
     * Update overall project status (standard or custom manual status).
     */
    /**
     * Edit the project details of a submitted EC project (e.g. during a PPT
     * revision). Errors come back under each field of the Edit details popup.
     */
    /** A completed project is locked: staff go back to the dossier, only a Super Admin may edit. */
    private function guardCompleted($project): void
    {
        if ($project) {
            \App\Support\CompletedEdit::guard($project->isCompleted(), route('eviron.show', $project->id));
        }
    }

    public function updateDetails(Request $request, int $id)
    {
        $project = EnvironmentProject::findOrFail($id);
        $this->guardCompleted($project);
        if (\App\Support\CompletedEdit::isOverride($project->isCompleted())) {
            \App\Support\CompletedEdit::audit($project, "EC project {$project->project_code}", 'corrected details of');
        }
        $isOtherMineral = $request->filled('mineral_id')
            && strcasecmp(trim((string) Mineral::whereKey($request->input('mineral_id'))->value('name')), 'Others') === 0;
        // PAN / GSTIN: typed in capitals, empty means "none"
        foreach (['pan', 'gstin'] as $k) {
            if ($request->has($k)) {
                $request->merge([$k => strtoupper(preg_replace('/\s+/', '', (string) $request->input($k)))]);
            }
        }
        $data = $request->validate([
            'pan'                      => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'gstin'                    => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'project_name'             => 'required|string|max:255',
            'district_id'              => 'required|integer|exists:districts,id',
            'location'                 => 'nullable|string|max:1000',
            'taluk'                    => 'nullable|string|max:255',
            'village'                  => 'nullable|string|max:255',
            'survey_numbers'           => 'nullable|string|max:1000',
            'area_extent_ha'           => ['nullable', 'string', 'max:50', 'regex:/^\d+(\.\d+){0,2}$/'],
            'mineral_id'               => 'nullable|integer|exists:minerals,id',
            'other_mineral_name'       => ($isOtherMineral ? 'required' : 'nullable') . '|string|min:2|max:255',
            'lease_tenure_value'       => 'nullable|integer|min:1|max:36500',
            'lease_tenure_unit'        => 'nullable|in:years,months,days',
            'approved_mining_plan_no'  => 'nullable|string|max:100',
            'go_number'                => 'nullable|string|max:100',
            'contact_name'             => 'required|string|max:255',
            'contact_phone'            => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'secondary_contact_person' => 'nullable|string|max:255',
            'secondary_phone'          => ['nullable', 'regex:/^[6-9][0-9]{9}$/', 'different:contact_phone'],
            'contact_email'            => 'nullable|email|max:255',
            'parivesh_password'        => 'nullable|string|max:255',
            'email_password'           => 'nullable|string|max:255',
        ], [
            'pan.regex'                 => 'PAN must be 10 characters like ABCDE1234F.',
            'gstin.regex'               => 'GSTIN must be a valid 15-character number (e.g. 33ABCDE1234F1Z5).',
            'project_name.required'     => 'Enter the project name.',
            'district_id.required'      => 'Select the district.',
            'area_extent_ha.regex'      => 'Enter extent as a number (e.g. 2.45) or Ha.Are.Sq.m (e.g. 2.45.50).',
            'other_mineral_name.required' => 'Specify the mineral name for "Others".',
            'contact_name.required'     => 'Enter the contact person.',
            'contact_phone.required'    => 'Enter the contact phone.',
            'contact_phone.regex'       => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.regex'     => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.different' => 'Secondary phone must be different from the primary phone.',
        ]);
        if (!$isOtherMineral) {
            $data['other_mineral_name'] = null;
        }
        if (empty($data['lease_tenure_value'])) {
            $data['lease_tenure_unit'] = null;
        }
        // empty password boxes keep the saved passwords
        foreach (['parivesh_password', 'email_password'] as $k) {
            if (($data[$k] ?? '') === '') unset($data[$k]);
        }
        $trackedFields = [
            'project_name', 'district_id', 'location', 'taluk', 'village', 'survey_numbers',
            'area_extent_ha', 'mineral_id', 'other_mineral_name', 'lease_tenure_value',
            'lease_tenure_unit', 'approved_mining_plan_no', 'go_number',
            'contact_name', 'contact_phone', 'secondary_contact_person', 'secondary_phone', 'contact_email',
        ];
        $changed = array_keys(array_diff_assoc(
            array_map('strval', array_intersect_key($data, array_flip($trackedFields))),
            array_map('strval', $project->only($trackedFields))
        ));
        // PAN / GSTIN live on the customer
        $taxFields = [];
        foreach (['pan', 'gstin'] as $k) {
            if (array_key_exists($k, $data)) {
                $taxFields[$k] = ($data[$k] === '' || $data[$k] === null) ? null : $data[$k];
                unset($data[$k]);
            }
        }
        if ($taxFields && $project->customer) {
            foreach ($taxFields as $k => $v) {
                if ((string) $project->customer->{$k} !== (string) $v) {
                    $changed[] = $k;
                }
            }
            $project->customer->update($taxFields);
        }
        $project->update($data);
        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class,
            'loggable_id'   => $project->id,
            'action'        => 'details_updated',
            'description'   => 'Project details edited' . ($changed ? ' (' . implode(', ', $changed) . ')' : '') . ($project->revision_ppt_id ? ' during the PPT revision.' : '.'),
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        return $request->ajax() || $request->wantsJson()
            ? response()->json(['status' => 1, 'message' => 'Project details saved.'])
            : redirect()->route('eviron.show', $project->id)->with('success', 'Project details saved.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status'       => 'required|in:draft,validation,validated,revision_required,reported,approved,archived',
            'status_notes' => 'nullable|string|max:1000',
        ]);

        $project = EnvironmentProject::findOrFail($id);
        $this->guardCompleted($project);
        $cleanStatus = trim($request->status);

        // Approval needs reviewed documents: none flagged for revision and at
        // least one uploaded or validated (same rule as the B2 dossier).
        if ($cleanStatus === 'approved' && $project->status !== 'approved') {
            $docs = EnvironmentDocument::where('environment_project_id', $id);
            if ((clone $docs)->where('status', 'revision_required')->exists()) {
                return back()->with('error', 'Some documents are marked for revision. Resolve them before approving the project.');
            }
            if ((clone $docs)->whereIn('status', ['uploaded', 'validated', 'approved'])->doesntExist()) {
                return back()->with('error', 'Upload the project documents before approving the project.');
            }
        }

        $updateData = ['status' => $cleanStatus];
        if ($request->has('status_notes')) {
            $updateData['status_notes'] = $request->status_notes;
        }
        $project->update($updateData);

        // Auto-upgrade uploaded documents to validated when approving
        if (strtolower($cleanStatus) === 'approved') {
            EnvironmentDocument::where('environment_project_id', $id)
                ->where('status', 'uploaded')
                ->update(['status' => 'validated']);
        }

        $noteLog = !empty($request->status_notes) ? " Notes: {$request->status_notes}" : '';
        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class,
            'loggable_id'   => $project->id,
            'action'        => 'status_updated',
            'description'   => "Project status changed to '{$cleanStatus}'.{$noteLog}",
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        return back()->with('success', "Project status updated to '{$cleanStatus}' successfully.");
    }

    /**
     * Download a document file.
     */
    public function downloadDocument(Request $request, int $document)
    {
        $doc = EnvironmentDocument::findOrFail($document);
        abort_unless($doc->file_path, 404, 'File path not recorded.');

        $full = $doc->absolutePath();
        if (!$full) {
            return back()->with('error', "The requested file '{$doc->file_name}' does not exist on disk.");
        }

        // ?inline=1 opens the file in the browser tab ("View"); default stays a download
        $name = $doc->file_name ?: basename($full);
        if ($request->boolean('inline')) {
            return response()->file($full, ['Content-Disposition' => 'inline; filename="' . str_replace('"', '', $name) . '"']);
        }
        return response()->download($full, $name);
    }

    // ─── BACKWARD COMPATIBLE: B1 Sub Category 1 view ─────────────────────
    /**
     * Sub Category 1 (Site & Mining Documentation — 5 Folders)
     * Now: if project_id given → redirect to unified show page
     *       if no project → redirect to create wizard
     */
    public function index1(Request $request)
    {
        $projectId = $request->query('project_id');

        if ($projectId) {
            $project = EnvironmentProject::find($projectId);
            if ($project) {
                return redirect()->route('eviron.show', $project->id);
            }
        }

        // No project id → pick first B1/TOR project or redirect to create
        $project = EnvironmentProject::where('category', 'B1')
            ->whereIn('sub_category', ['TOR', 'SC1'])
            ->latest()->first();

        if (!$project) {
            return redirect()->route('eviron.create', ['category' => 'B1', 'sub_category' => 'TOR'])
                ->with('info', 'No B1 TOR application found. Please create a new one.');
        }

        return redirect()->route('eviron.show', $project->id);
    }

    // ─── BACKWARD COMPATIBLE: B1 EIA view ─────────────────────────────────
    /**
     * EIA (EIA & TNPCB Submission — 6 Folders)
     * Now: redirects to unified show page.
     */
    public function index2(Request $request)
    {
        $projectId = $request->query('project_id');

        if ($projectId) {
            $project = EnvironmentProject::find($projectId);
            if ($project) {
                return redirect()->route('eviron.show', $project->id);
            }
        }

        $project = EnvironmentProject::where('category', 'B1')
            ->whereIn('sub_category', ['EIA', 'ETA', 'SC2'])
            ->latest()->first();

        if (!$project) {
            return redirect()->route('eviron.create', ['category' => 'B1', 'sub_category' => 'EIA'])
                ->with('info', 'No B1 EIA application found. Please create a new one.');
        }

        return redirect()->route('eviron.show', $project->id);
    }

    /**
     * Submit Sub Category 1 (SC1) to PPT Department for Stage 1 ToR Presentation.
     */
    /**
     * Process Flow position for a project status: 1–4 = current stage
     * (6.1 Upload, 6.2 Validate, 6.3 Approve, 6.4 Reports), 5 = all four complete.
     */
    public static function processStageFor(?string $status): int
    {
        return match ($status) {
            'validation'              => 2,   // 6.1 done, validating
            'validated'               => 3,   // validation done, approval pending
            'approved'                => 4,   // approved, reports pending
            'reported', 'archived'    => 5,   // all four complete
            default                   => 1,
        };
    }

    public function submitSc1ToPpt(Request $request, int $id)
    {
        $project = EnvironmentProject::with(['handlers', 'customer', 'district'])->findOrFail($id);
        abort_unless($project->category === 'B1', 400, 'Only Category B1 applications require PPT appraisal.');
        // Same rule as the dossier button: only while Stage 1 (ToR) is being prepared
        if ($project->b1_stage !== 'sc1_prep' && !$project->pptStage1) {
            return back()->with('error', 'Stage 1 (ToR) presentation can be scheduled only while the project is in ToR preparation.');
        }
        // ... and only after Process Flow stages 6.1 – 6.4 are complete
        if (!$project->pptStage1 && self::processStageFor($project->status) <= 4) {
            $msg = 'Complete all four Process Flow stages (6.1 Upload, 6.2 Validate, 6.3 Approve, 6.4 Generate Reports) before submitting the TOR to the PPT Department.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 0, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $ppt = $project->pptStage1;
        if (!$ppt) {
            $appNo = $this->nextNumber(PptApplication::class, 'application_no', 'PPT-' . date('Y') . '-');

            $ppt = PptApplication::create([
                'application_no'         => $appNo,
                'customer_id'            => $project->customer_id,
                'environment_project_id' => $project->id,
                'presentation_stage'     => 'tor_presentation',
                'project_name'           => $project->project_name . ' (Stage 1: ToR Presentation)',
                'district_id'            => $project->district_id,
                'taluk_village'          => trim(implode(', ', array_filter([$project->village_name, $project->taluk_name]))) ?: ($project->location ?? 'Quarry Site'),
                'mineral_id'             => $project->mineral_id ?? $project->miningApplication?->mineral_id ?? $project->leaseApplication?->mineral_id,
                'other_mineral_name'     => $project->other_mineral_name ?? $project->miningApplication?->other_mineral_name ?? $project->leaseApplication?->other_mineral_name,
                'parivesh_password'      => $project->parivesh_password ?? $project->customer?->parivesh_password,
                'email_password'         => $project->email_password ?? $project->customer?->email_password,
                'status'                 => 'agenda_scheduled',
                'product_value'          => 0.00,
                'paid_amount'            => 0.00,
                'pending_amount'         => 0.00,
                'payment_status'         => 'pending',
                'branch_id'              => $project->branch_id ?? 1,
                'created_by'             => Auth::id(),
            ]);

            if ($project->handlers && $project->handlers->count() > 0) {
                foreach ($project->handlers as $h) {
                    ApplicationHandler::create([
                        'application_type' => 'ppt',
                        'application_id'   => $ppt->id,
                        'name'             => $h->name,
                        'role'             => $h->role,
                        'notes'            => $h->notes ?? 'SEAC ToR presentation defense team',
                        'sort_order'       => $h->sort_order ?? 1,
                    ]);
                }
            }
        }

        $project->update([
            'ppt_stage_1_id' => $ppt->id,
            'b1_stage'       => 'sc1_ppt_review',
            'status'         => 'validation',
        ]);

        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class,
            'loggable_id'   => $project->id,
            'action'        => 'sc1_submitted_to_ppt',
            'description'   => "TOR completed and submitted to PPT Department for ToR Presentation ({$ppt->application_no}).",
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        // Keep the master pipeline in step with this module move.
        try {
            app(\App\Services\MasterPipelineService::class)->syncModuleMove($project->master_project_id, 'ppt', $ppt, Auth::user());
        } catch (\Throwable $e) {
            \Log::warning('Master pipeline sync failed (environment -> ppt): ' . $e->getMessage());
        }

        $successMsg = "Stage 1 (TOR) submitted to PPT Department ({$ppt->application_no})! Awaiting SEAC ToR Presentation Approval.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'        => 1,
                'message'       => $successMsg,
                'ppt_app_no'    => $ppt->application_no,
                'ppt_id'        => $ppt->id,
                'stage_label'   => 'Stage 1: ToR Presentation Gate',
                'ppt_url'       => route('ppt-department.show', $ppt->id),
                'ppt_step_url'  => route('ppt-department.step', 1) . '?resume=' . $ppt->id,
                'redirect'      => route('eviron.show', $project->id),
            ]);
        }

        return redirect()->route('eviron.show', $project->id)
            ->with('success', $successMsg);
    }

    /**
     * Submit EIA to PPT Department for Stage 2 Final EC Presentation.
     */
    public function submitSc2ToPpt(Request $request, int $id)
    {
        $project = EnvironmentProject::with(['handlers', 'customer', 'district'])->findOrFail($id);
        abort_unless($project->category === 'B1' && in_array($project->sub_category, ['EIA', 'ETA', 'SC2']), 400, 'Project must be in EIA stage.');
        if ($project->b1_stage !== 'sc2_prep' && !$project->pptStage2) {
            return back()->with('error', 'Stage 2 (Final EC) presentation can be scheduled only after the ToR presentation is approved.');
        }

        $ppt = $project->pptStage2;
        if (!$ppt) {
            $appNo = $this->nextNumber(PptApplication::class, 'application_no', 'PPT-' . date('Y') . '-');

            $ppt = PptApplication::create([
                'application_no'         => $appNo,
                'customer_id'            => $project->customer_id,
                'environment_project_id' => $project->id,
                'presentation_stage'     => 'final_ec_presentation',
                'project_name'           => $project->project_name . ' (Stage 2: Final EC Presentation)',
                'district_id'            => $project->district_id,
                'taluk_village'          => trim(implode(', ', array_filter([$project->village_name, $project->taluk_name]))) ?: ($project->location ?? 'Quarry Site'),
                'mineral_id'             => $project->mineral_id ?? $project->miningApplication?->mineral_id ?? $project->leaseApplication?->mineral_id,
                'other_mineral_name'     => $project->other_mineral_name ?? $project->miningApplication?->other_mineral_name ?? $project->leaseApplication?->other_mineral_name,
                'parivesh_password'      => $project->parivesh_password ?? $project->customer?->parivesh_password,
                'email_password'         => $project->email_password ?? $project->customer?->email_password,
                'status'                 => 'agenda_scheduled',
                'product_value'          => 0.00,
                'paid_amount'            => 0.00,
                'pending_amount'         => 0.00,
                'payment_status'         => 'pending',
                'branch_id'              => $project->branch_id ?? 1,
                'created_by'             => Auth::id(),
            ]);

            if ($project->handlers && $project->handlers->count() > 0) {
                foreach ($project->handlers as $h) {
                    ApplicationHandler::create([
                        'application_type' => 'ppt',
                        'application_id'   => $ppt->id,
                        'name'             => $h->name,
                        'role'             => $h->role,
                        'notes'            => $h->notes ?? 'Final SEAC / SEIAA EC presentation defense team',
                        'sort_order'       => $h->sort_order ?? 1,
                    ]);
                }
            }
        }

        $project->update([
            'ppt_stage_2_id' => $ppt->id,
            'b1_stage'       => 'sc2_ppt_review',
            'status'         => 'validation',
        ]);

        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class,
            'loggable_id'   => $project->id,
            'action'        => 'sc2_submitted_to_ppt',
            'description'   => "EIA completed and submitted to PPT Department for Final EC Presentation ({$ppt->application_no}).",
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        // Keep the master pipeline in step with this module move.
        try {
            app(\App\Services\MasterPipelineService::class)->syncModuleMove($project->master_project_id, 'ppt', $ppt, Auth::user());
        } catch (\Throwable $e) {
            \Log::warning('Master pipeline sync failed (environment -> ppt): ' . $e->getMessage());
        }

        $successMsg = "Stage 2 (EIA) submitted to PPT Department ({$ppt->application_no})! Awaiting SEAC/SEIAA Final EC Appraisal.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'        => 1,
                'message'       => $successMsg,
                'ppt_app_no'    => $ppt->application_no,
                'ppt_id'        => $ppt->id,
                'stage_label'   => 'Stage 2: Final EC Presentation Gate',
                'ppt_url'       => route('ppt-department.show', $ppt->id),
                'ppt_step_url'  => route('ppt-department.step', 1) . '?resume=' . $ppt->id,
                'redirect'      => route('eviron.show', $project->id),
            ]);
        }

        return redirect()->route('eviron.show', $project->id)
            ->with('success', $successMsg);
    }

    /**
     * Submit Category B2 to PPT Department for SEAC EC Presentation.
     */
    public function submitB2ToPpt(Request $request, int $id)
    {
        $project = EnvironmentProject::with(['handlers', 'customer', 'district'])->findOrFail($id);
        abort_unless($project->category === 'B2', 400, 'Only Category B2 applications can be submitted via B2 PPT gate.');
        if (!$project->pptStage1 && $project->ecCertificates()->exists()) {
            return back()->with('error', 'This project already has an EC certificate.');
        }
        // Same gate as B1 ToR: only after Process Flow stages 6.1 – 6.4 are complete
        if (!$project->pptStage1 && self::processStageFor($project->status) <= 4) {
            $msg = 'Complete all four Process Flow stages (6.1 Upload, 6.2 Validate, 6.3 Approve, 6.4 Generate Reports) before submitting to the PPT Department.';
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['status' => 0, 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $ppt = $project->pptStage1;
        if (!$ppt) {
            $appNo = $this->nextNumber(PptApplication::class, 'application_no', 'PPT-' . date('Y') . '-');

            $ppt = PptApplication::create([
                'application_no'         => $appNo,
                'customer_id'            => $project->customer_id,
                'environment_project_id' => $project->id,
                'presentation_stage'     => 'b2_presentation',
                'project_name'           => $project->project_name . ' (Category B2: SEAC EC Presentation)',
                'district_id'            => $project->district_id,
                'taluk_village'          => trim(implode(', ', array_filter([$project->village_name, $project->taluk_name]))) ?: ($project->location ?? 'Quarry Site'),
                'mineral_id'             => $project->mineral_id ?? $project->miningApplication?->mineral_id ?? $project->leaseApplication?->mineral_id,
                'other_mineral_name'     => $project->other_mineral_name ?? $project->miningApplication?->other_mineral_name ?? $project->leaseApplication?->other_mineral_name,
                'parivesh_password'      => $project->parivesh_password ?? $project->customer?->parivesh_password,
                'email_password'         => $project->email_password ?? $project->customer?->email_password,
                'status'                 => 'agenda_scheduled',
                'product_value'          => 0.00,
                'paid_amount'            => 0.00,
                'pending_amount'         => 0.00,
                'payment_status'         => 'pending',
                'branch_id'              => $project->branch_id ?? 1,
                'created_by'             => Auth::id(),
            ]);

            if ($project->handlers && $project->handlers->count() > 0) {
                foreach ($project->handlers as $h) {
                    ApplicationHandler::create([
                        'application_type' => 'ppt',
                        'application_id'   => $ppt->id,
                        'name'             => $h->name,
                        'role'             => $h->role,
                        'notes'            => $h->notes ?? 'SEAC Category B2 EC presentation defense team',
                        'sort_order'       => $h->sort_order ?? 1,
                    ]);
                }
            }
        }

        $project->update([
            'ppt_stage_1_id' => $ppt->id,
            'status'         => 'validation',
        ]);

        ActivityLog::create([
            'loggable_type' => EnvironmentProject::class,
            'loggable_id'   => $project->id,
            'action'        => 'b2_submitted_to_ppt',
            'description'   => "Category B2 project submitted to PPT Department for SEAC Presentation ({$ppt->application_no}).",
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        // Keep the master pipeline in step with this module move.
        try {
            app(\App\Services\MasterPipelineService::class)->syncModuleMove($project->master_project_id, 'ppt', $ppt, Auth::user());
        } catch (\Throwable $e) {
            \Log::warning('Master pipeline sync failed (environment -> ppt): ' . $e->getMessage());
        }

        $successMsg = "Category B2 submitted to PPT Department ({$ppt->application_no})! Awaiting SEAC Presentation Approval.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status'        => 1,
                'message'       => $successMsg,
                'ppt_app_no'    => $ppt->application_no,
                'ppt_id'        => $ppt->id,
                'stage_label'   => 'Category B2: SEAC Presentation Gate',
                'ppt_url'       => route('ppt-department.show', $ppt->id),
                'ppt_step_url'  => route('ppt-department.step', 1) . '?resume=' . $ppt->id,
                'redirect'      => route('eviron.show', $project->id),
            ]);
        }

        return redirect()->route('eviron.show', $project->id)
            ->with('success', $successMsg);
    }

    // ─── DOCUMENT SLOTS GENERATOR ────────────────────────────────────────

    /**
     * Payment columns for an EC project, Lease / Mining "Free" parity: a free
     * project stores value = paid = pending = 0 and keeps the quote and the
     * reason in waived_amount / waiver_reason (author + date kept when already free).
     * Returns [value, paid, pending, status, waiverColumns].
     */
    private function envPaymentFields(Request $request, ?EnvironmentProject $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        if ($status === 'free') {
            $wasFree = $existing && $existing->payment_status === 'free';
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
        return [$value, $paid, $pending, $status, [
            'waived_amount' => null, 'waiver_reason' => null, 'waived_by' => null, 'waived_at' => null,
        ]];
    }

    /**
     * Existing customer for the wizard's applicant (by id, MIMAS no, or name +
     * mobile), or a new one. Used by store() and by autosave from Step 2.
     */
    private function resolveCustomerId(array $validated): ?int
    {
        $customerId = $validated['customer_id'] ?? null;
        if (!$customerId) {
            // Match on MIMAS number first; a name alone is not unique, so
            // a name match also needs the same mobile number.
            $customer = !empty($validated['mimas_no'])
                ? Customer::withTrashed()->where('mimas_no', $validated['mimas_no'])->first()
                : null;
            $customer ??= Customer::withTrashed()
                ->where('customer_name', $validated['client_name'])
                ->where('mobile_num', $validated['contact_phone'])
                ->first();
            if ($customer) {
                if ($customer->trashed()) $customer->restore();
                $customerId = $customer->id;
            } else {
                $customer = Customer::create([
                    'customer_name'            => $validated['client_name'],
                    'company_name'             => $validated['company_name'] ?? null,
                    'mobile_num'               => $validated['contact_phone'],
                    'secondary_mobile_num'     => $validated['secondary_phone'] ?? null,
                    'secondary_contact_person' => $validated['secondary_contact_person'] ?? null,
                    'email'                    => $validated['contact_email'] ?? null,
                    'parivesh_password'        => $validated['parivesh_password'] ?? null,
                    'email_password'           => $validated['email_password'] ?? null,
                    'mimas_no'                 => $validated['mimas_no'] ?? null,
                    'branch_id'                => auth()->user()->branch_id ?? null,
                    'status'                   => 1,
                    'created_by'               => Auth::id(),
                ]);
                $customerId = $customer->id;
            }
        }
        return $customerId ? (int) $customerId : null;
    }

    /* ------------------------------------------------------------------
     |  INTAKE WIZARD DRAFTS (Lease / Mining wizard parity)
     |  A draft is an EnvironmentProject with an ENV-DRAFT-* code. It is
     |  created on the first autosave, filled step by step, documents are
     |  uploaded straight into it, and store() completes it with the final
     |  ENV-B1/B2-* code.
     * ------------------------------------------------------------------ */

    /**
     * Next free ENV-DRAFT-YYYY-NNNN code (soft-deleted codes count too).
     */
    public static function nextDraftCode(): string
    {
        $prefix = 'ENV-DRAFT-' . date('Y') . '-';
        $last = EnvironmentProject::withTrashed()
            ->where('project_code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByRaw("CAST(SUBSTRING_INDEX(project_code, '-', -1) AS UNSIGNED) DESC")
            ->first();
        $seq = $last ? (int) substr($last->project_code, strrpos($last->project_code, '-') + 1) + 1 : 1;
        do {
            $code = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $seq++;
        } while (EnvironmentProject::withTrashed()->where('project_code', $code)->exists());
        return $code;
    }

    /**
     * AJAX autosave from the create wizard (every Continue / Save Draft).
     * Creates the draft on the first call; later calls update it.
     */
    public function autosave(Request $request)
    {
        $data = $request->validate([
            'resume_id'                => 'nullable|integer|exists:environment_projects,id',
            'current_step'             => 'nullable|integer|min:1|max:5',
            'category'                 => 'nullable|in:B1,B2',
            'sub_category'             => 'nullable|in:TOR,EIA,ETA',
            'customer_id'              => 'nullable|integer|exists:customers,id',
            'client_name'              => 'nullable|string|max:255',
            'company_name'             => 'nullable|string|max:255',
            'project_name'             => 'nullable|string|max:255',
            'district_id'              => 'nullable|exists:districts,id',
            'location'                 => 'nullable|string|max:1000',
            'taluk'                    => 'nullable|string|max:255',
            'village'                  => 'nullable|string|max:255',
            'survey_numbers'           => 'nullable|string|max:1000',
            'area_extent_ha'           => ['nullable', 'string', 'max:50', 'regex:/^\d+(\.\d+){0,2}$/'],
            'mineral_id'               => 'nullable|integer|exists:minerals,id',
            'other_mineral_name'       => 'nullable|string|max:255',
            'lease_tenure_value'       => 'nullable|integer|min:1|max:36500',
            'lease_tenure_unit'        => 'nullable|in:years,months,days',
            'approved_mining_plan_no'  => 'nullable|string|max:100',
            'go_number'                => 'nullable|string|max:100',
            'contact_name'             => 'nullable|string|max:255',
            'secondary_contact_person' => 'nullable|string|max:255',
            'contact_phone'            => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'secondary_phone'          => ['nullable', 'regex:/^[6-9][0-9]{9}$/', 'different:contact_phone'],
            'contact_email'            => 'nullable|email|max:255',
            'parivesh_password'        => 'nullable|string|max:255',
            'email_password'           => 'nullable|string|max:255',
            'mimas_no'                 => 'nullable|string|max:50',
            'product_value'            => 'nullable|numeric|min:0',
            'paid_amount'              => 'nullable|numeric|min:0',
            'payment_status'           => 'nullable|in:pending,partial,paid,free',
            'waiver_reason'            => 'nullable|string|max:1000',
            'payment_remark'           => 'nullable|string|max:1000',
            'handlers'                 => 'nullable|array',
            'handlers.*.person_name'   => 'nullable|string|max:255',
            'handlers.*.role'          => 'nullable|required_with:handlers.*.person_name|string|max:255',
            'handlers.*.notes'         => 'nullable|string|max:500',
        ], [
            'contact_phone.regex'               => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.regex'             => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_phone.different'         => 'Secondary phone must be different from the primary phone.',
            'handlers.*.role.required_with'     => 'Enter the role for this person.',
        ]);
        $step = (int) ($data['current_step'] ?? 1);

        $project = DB::transaction(function () use ($data, $request, $step) {
            $draft = null;
            if (!empty($data['resume_id'])) {
                $draft = EnvironmentProject::whereKey($data['resume_id'])
                    ->where('project_code', 'like', 'ENV-DRAFT-%')
                    ->lockForUpdate()
                    ->first();
                if (!$draft) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'category' => 'This Environment Clearance draft was already completed.',
                    ]);
                }
            }

            $attrs = [];
            foreach ([
                'project_name', 'district_id', 'location', 'taluk', 'village', 'survey_numbers',
                'area_extent_ha', 'mineral_id', 'other_mineral_name', 'lease_tenure_value',
                'lease_tenure_unit', 'approved_mining_plan_no', 'go_number',
                'contact_name', 'secondary_contact_person',
                'contact_phone', 'secondary_phone', 'contact_email', 'parivesh_password', 'email_password',
            ] as $k) {
                if ($request->has($k)) {
                    $attrs[$k] = ($data[$k] ?? null) === '' ? null : ($data[$k] ?? null);
                }
            }
            if ($request->filled('customer_id')) {
                $attrs['customer_id'] = (int) $data['customer_id'];
            } elseif ($step >= 2 && !empty($data['client_name']) && !empty($data['contact_phone'])) {
                // keep the applicant with the draft (same rule as the final submit)
                $attrs['customer_id'] = $this->resolveCustomerId($data);
            }
            if (!empty($data['client_name']) && empty($data['contact_name'])) {
                $attrs['contact_name'] = $data['client_name'];
            }
            if ($step >= 5 && $request->has('product_value')) {
                [$pv, $pa, $pe, $payStatus, $waiverCols] = $this->envPaymentFields($request, $draft);
                $attrs['product_value']  = $pv;
                $attrs['paid_amount']    = $pa;
                $attrs['pending_amount'] = $pe;
                $attrs['payment_status'] = $payStatus;
                $attrs += $waiverCols;
            }
            if ($step >= 5 && $request->has('payment_remark')) {
                $attrs['payment_remark'] = trim((string) $request->input('payment_remark')) ?: null;
            }

            $newCategory = $data['category'] ?? null;
            $newSub      = $newCategory === 'B1' ? ((($data['sub_category'] ?? 'TOR') === 'ETA') ? 'EIA' : ($data['sub_category'] ?? 'TOR')) : null;

            if (!$draft) {
                $draft = EnvironmentProject::create($attrs + [
                    'project_code' => self::nextDraftCode(),
                    'category'     => $newCategory,
                    'sub_category' => $newSub,
                    'b1_stage'     => $newCategory === 'B1' ? 'sc1_prep' : null,
                    'status'       => 'draft',
                    'branch_id'    => Auth::user()->branch_id ?? 1,
                    'created_by'   => Auth::id(),
                ]);
                ActivityLog::create([
                    'loggable_type' => EnvironmentProject::class,
                    'loggable_id'   => $draft->id,
                    'user_id'       => Auth::id(),
                    'action'        => 'draft_saved',
                    'description'   => "Environment Clearance draft {$draft->project_code} started from the intake wizard.",
                    'created_at'    => now(),
                ]);
            } else {
                if ($newCategory && ($newCategory !== $draft->category || $newSub !== $draft->sub_category)) {
                    $attrs['category']     = $newCategory;
                    $attrs['sub_category'] = $newSub;
                    $attrs['b1_stage']     = $newCategory === 'B1' ? 'sc1_prep' : null;
                }
                if ($attrs) {
                    $draft->update($attrs);
                }
            }

            if ($draft->category) {
                $this->syncDraftSlots($draft);
            }

            if ($step >= 4 && is_array($request->input('handlers'))) {
                ApplicationHandler::where('application_type', 'environment')->where('application_id', $draft->id)->delete();
                $order = 1;
                foreach ($request->input('handlers') as $h) {
                    $name = trim((string) ($h['person_name'] ?? ''));
                    if ($name === '') continue;
                    ApplicationHandler::create([
                        'application_type' => 'environment',
                        'application_id'   => $draft->id,
                        'handlerable_type' => EnvironmentProject::class,
                        'handlerable_id'   => $draft->id,
                        'name'             => $name,
                        'role'             => trim((string) ($h['role'] ?? '')),
                        'notes'            => trim((string) ($h['notes'] ?? '')) ?: null,
                        'sort_order'       => $order++,
                    ]);
                }
            }

            return $draft->fresh();
        });

        return response()->json([
            'status'       => 1,
            'draft_id'     => $project->id,
            'customer_id'  => $project->customer_id,
            'project_code' => $project->project_code,
            'category'     => $project->category,
            'sub_category' => $project->sub_category,
            'documents'    => $project->category ? $this->draftDocumentsPayload($project) : [],
            'message'      => "Draft {$project->project_code} saved.",
        ]);
    }

    /**
     * Keep a draft's checklist in line with its category: add the category's
     * slots, drop empty slots of other folders, and move uploaded files that
     * sit in another category's folder into this category's main folder.
     */
    private function syncDraftSlots(EnvironmentProject $project): void
    {
        $this->autoGenerateDocumentSlots($project);

        $folderNames = $project->folder_names;
        $folders = Folder::where('module_id', self::ENV_MODULE_ID)->whereIn('name', $folderNames)->get()->keyBy('name');
        $ids = $folders->pluck('id');
        $main = $folders->get($folderNames[0] ?? '') ?? $folders->first();
        $gis  = $folders->get('GIS & Maps') ?? $main;

        EnvironmentDocument::where('environment_project_id', $project->id)
            ->whereNull('file_path')
            ->whereNotIn('folder_id', $ids)
            ->forceDelete();

        if ($main) {
            EnvironmentDocument::where('environment_project_id', $project->id)
                ->whereNotNull('file_path')
                ->whereNotIn('folder_id', $ids)
                ->get()
                ->each(function ($d) use ($main, $gis) {
                    $isGis = (bool) preg_match('/\b(kml|kmz|gis|map|dgps|way ?points?)\b/i', $d->document_name . ' ' . $d->file_name);
                    $d->update(['folder_id' => ($isGis ? $gis : $main)->id, 'document_field_id' => null]);
                });
        }
    }

    /**
     * Folders + checklist rows of a draft, for the wizard's Step 3.
     */
    private function draftDocumentsPayload(EnvironmentProject $project): array
    {
        $folderNames = $project->folder_names;
        $folders = Folder::where('module_id', self::ENV_MODULE_ID)->whereIn('name', $folderNames)->get()
            ->sortBy(fn ($f) => array_search($f->name, $folderNames, true))->values();
        $docs = EnvironmentDocument::with('documentField')
            ->where('environment_project_id', $project->id)
            ->orderByRaw('document_field_id IS NULL')
            ->orderBy('id')
            ->get()
            ->groupBy('folder_id');

        return $folders->map(function ($f) use ($docs, $project) {
            return [
                'id'   => $f->id,
                'name' => $f->name,
                'docs' => ($docs->get($f->id) ?? collect())
                    ->sortBy(fn ($d) => [$d->document_field_id ? 0 : 1, $d->documentField?->sort_order ?? 9999, $d->id])
                    ->values()
                    ->map(function ($d) use ($project) {
                        $size = (int) $d->file_size;
                        return [
                            'id'          => $d->id,
                            'name'        => $d->document_name,
                            'mandatory'   => $d->isMandatory(),
                            'is_custom'   => !$d->document_field_id,
                            'status'      => $d->status,
                            'file_name'   => $d->file_name,
                            'file_url'    => $d->publicUrl(),
                            'file_size'   => $d->file_path ? ($size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB') : null,
                            'upload_url'  => route('eviron.documents.upload', [$project->id, $d->id]),
                            'remove_url'  => route('eviron.documents.remove', [$project->id, $d->id]),
                            'req_url'     => route('eviron.documents.requirement', [$project->id, $d->id]),
                        ];
                    })->all(),
            ];
        })->all();
    }

    /**
     * GET: checklist of a draft (wizard Step 3 refresh).
     */
    public function draftDocuments(int $id)
    {
        $project = EnvironmentProject::findOrFail($id);
        return response()->json(['status' => 1, 'documents' => $project->category ? $this->draftDocumentsPayload($project) : []]);
    }

    /**
     * Wizard Step 3 "Add Document": a custom checklist row in one of the
     * project's folders (the file is then uploaded into it like any other row).
     */
    public function addDraftDocument(Request $request, int $id)
    {
        $project = EnvironmentProject::findOrFail($id);
        $this->guardCompleted($project);
        $data = $request->validate([
            'folder_id'     => 'required|integer',
            'document_name' => 'required|string|min:2|max:255',
        ], [
            'document_name.required' => 'Enter the document name.',
        ]);

        $folder = Folder::where('module_id', self::ENV_MODULE_ID)
            ->whereKey($data['folder_id'])
            ->whereIn('name', $project->folder_names)
            ->first();
        if (!$folder) {
            throw \Illuminate\Validation\ValidationException::withMessages(['folder_id' => 'This folder does not belong to the selected category.']);
        }

        $name = trim($data['document_name']);
        $exists = EnvironmentDocument::where('environment_project_id', $project->id)
            ->where('folder_id', $folder->id)
            ->whereRaw('LOWER(document_name) = ?', [mb_strtolower($name)])
            ->exists();
        if ($exists) {
            throw \Illuminate\Validation\ValidationException::withMessages(['document_name' => 'A document with this name already exists in this folder.']);
        }

        $doc = EnvironmentDocument::create([
            'environment_project_id' => $project->id,
            'folder_id'              => $folder->id,
            'document_field_id'      => null,
            'document_name'          => $name,
            'is_mandatory'           => false,
            'status'                 => 'pending',
        ]);

        return response()->json([
            'status'    => 1,
            'doc_id'    => $doc->id,
            'documents' => $this->draftDocumentsPayload($project),
            'message'   => "'{$name}' added to {$folder->name}.",
        ]);
    }

    /**
     * Switch one checklist document between Mandatory and Optional.
     */
    public function setDocumentRequirement(Request $request, int $id, int $document)
    {
        $this->guardCompleted(EnvironmentProject::find($id));
        $doc = EnvironmentDocument::where('environment_project_id', $id)->findOrFail($document);
        $data = $request->validate(['requirement' => 'required|in:mandatory,optional']);
        $doc->update(['is_mandatory' => $data['requirement'] === 'mandatory']);
        return response()->json([
            'status'       => 1,
            'is_mandatory' => $doc->is_mandatory,
            'message'      => "'{$doc->document_name}' is now " . ($doc->is_mandatory ? 'Mandatory' : 'Optional') . '.',
        ]);
    }

    /**
     * Auto-generate EnvironmentDocument slots for every document_field
     * belonging to the correct folders for this project's category + sub_category.
     */
    public function autoGenerateDocumentSlots(EnvironmentProject $project): void
    {
        // 1. Purge legacy mismatched placeholder slots that point to module 3 (mining) folders
        $invalidFolderIds = Folder::where('module_id', '!=', self::ENV_MODULE_ID)->pluck('id');
        if ($invalidFolderIds->isNotEmpty()) {
            EnvironmentDocument::where('environment_project_id', $project->id)
                ->whereIn('folder_id', $invalidFolderIds)
                ->whereNull('file_path')
                ->delete();
        }

        $folderNames = $project->folder_names;

        $folders = Folder::where('module_id', self::ENV_MODULE_ID)
            ->whereIn('name', $folderNames)
            ->get();

        foreach ($folders as $folder) {
            $fields = DocumentField::where('folder_id', $folder->id)
                ->where('status', 1)
                ->orderBy('sort_order')
                ->get();

            foreach ($fields as $field) {
                // Avoid duplicates
                $exists = EnvironmentDocument::where('environment_project_id', $project->id)
                    ->where('folder_id', $folder->id)
                    ->where('document_field_id', $field->id)
                    ->exists();

                if (!$exists) {
                    EnvironmentDocument::create([
                        'environment_project_id' => $project->id,
                        'folder_id'              => $folder->id,
                        'document_field_id'      => $field->id,
                        'document_name'          => $field->name,
                        'status'                 => 'pending',
                    ]);
                }
            }
        }
    }

    /**
     * Cross-Module Transition: Promote Environment Project / EC Certificate to DGPS Survey.
     */
    public function moveToDgps(Request $request, int $id)
    {
        $project = EnvironmentProject::with([
            'customer',
            'district',
            'documents',
            'ecCertificates',
            'miningApplication',
            'leaseApplication',
            'masterProject',
            'dgpsSurvey'
        ])->findOrFail($id);

        $wantsJson = $request->ajax() || $request->wantsJson();

        // 1. Idempotency Check: if already moved to DGPS
        $existingDgps = $project->dgpsSurvey ?: DgpsSurvey::where('environment_project_id', $project->id)->first();
        if ($existingDgps) {
            $msg = "This Environment Clearance project is already linked to DGPS Survey: {$existingDgps->survey_no}.";
            $url = $existingDgps->isDraft()
                ? route('dgps-survey.step', ['step' => 1, 'resume' => $existingDgps->id])
                : route('dgps-survey.show', $existingDgps->id);
            if ($wantsJson) {
                return response()->json([
                    'status'        => 1,
                    'already_moved' => true,
                    'message'       => $msg,
                    'survey_no'     => $existingDgps->survey_no,
                    'common_id'     => $existingDgps->common_id ?: $project->common_id,
                    'redirect'      => $url,
                ]);
            }
            return redirect($url)->with('info', $msg);
        }

        // 2. Gate Verification:
        // Must have an issued EC Certificate with an uploaded file
        $ecCert = $project->ecCertificates->first();
        if (!$ecCert) { // flow: EC -> PPT -> EC Certificate -> DGPS
            $msg = 'Issue the EC Certificate first. DGPS Survey starts from the EC Certificate (EC → PPT → EC Certificate → DGPS).';
            if ($wantsJson) {
                return response()->json(['status' => 0, 'gate' => 'status', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        if (empty($ecCert->certificate_file) && empty($ecCert->file_path)) {
            $msg = 'Upload the issued EC Certificate document before moving to DGPS Land Survey.';
            if ($wantsJson) {
                return response()->json(['status' => 0, 'gate' => 'status', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $dgpsSurvey = DB::transaction(function () use ($project) {
            $year = date('Y');
            $prefix = "DGPS-{$year}-";

            // Generate sequential collision-safe DGPS survey number
            $last = DgpsSurvey::withTrashed()
                ->where('survey_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByRaw("CAST(SUBSTRING_INDEX(survey_no, '-', -1) AS UNSIGNED) DESC")
                ->first();
            $seq = $last ? (int) substr($last->survey_no, strrpos($last->survey_no, '-') + 1) + 1 : 1;
            do {
                $surveyNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (DgpsSurvey::withTrashed()->where('survey_no', $surveyNo)->exists());

            // Master Project & Common ID resolution
            $pipeline = app(MasterPipelineService::class);
            $master = null;
            if ($project->master_project_id) {
                $master = MasterProject::find($project->master_project_id);
            } elseif ($project->leaseApplication) {
                $master = $pipeline->createOrGetMasterProject($project->leaseApplication, Auth::user());
            } elseif ($project->miningApplication && $project->miningApplication->master_project_id) {
                $master = MasterProject::find($project->miningApplication->master_project_id);
            }

            $commonId = $project->common_id ?: ($master?->master_application_id);
            if (!$commonId) {
                $commonId = $pipeline->generateMasterId();
                $project->update(['common_id' => $commonId]);
            }

            if (!$master) {
                $master = $pipeline->createStandaloneMasterProject([
                    'master_application_id'  => $commonId,
                    'customer_id'            => $project->customer_id,
                    'branch_id'              => $project->branch_id ?? 1,
                    'district_id'            => $project->district_id,
                    'survey_numbers'         => $project->survey_numbers_list ?: ($project->location ?? ''),
                    'mineral_name'           => $project->primary_mineral_name ?: 'Mineral Concession',
                    'environment_project_id' => $project->id,
                    'current_stage'          => 'survey_dgps',
                    'pipeline_status'        => 'in_progress',
                ], 'survey_dgps', Auth::user());
                $project->update(['master_project_id' => $master->id]);
            }

            // Area / location from the linked applications only (no placeholder values);
            // the user completes the rest in the DGPS wizard.
            $leaseArea = $project->area_extent_ha_display
                ?: ($project->miningApplication?->area_extent_ha ?: $project->leaseApplication?->area_extent_ha);
            $place = trim(implode(', ', array_filter([$project->village_name, $project->taluk_name, $project->district?->name])));
            $location = $place !== '' ? $place : ($project->location ?: null);

            // EC Certificate ID
            $ecCert = $project->ecCertificates->first();

            // Create DGPS Survey Record
            $survey = DgpsSurvey::create([
                'survey_no'              => $surveyNo,
                'customer_id'            => $project->customer_id,
                'lease_application_id'   => $project->lease_application_id,
                'mining_application_id'  => $project->mining_application_id,
                'environment_project_id' => $project->id,
                'ec_certificate_id'      => $ecCert?->id,
                'master_project_id'      => $master?->id,
                'common_id'              => $commonId,
                'lease_area_ha'          => $leaseArea !== null && $leaseArea !== '' ? (string) $leaseArea : null,
                'location'               => $location,
                'survey_status'          => 'draft',
                'report_status'          => 'pending',
                'product_value'          => 0,
                'paid_amount'            => 0,
                'pending_amount'         => 0,
                'payment_status'         => 'pending',
                'branch_id'              => $project->branch_id ?? (Auth::user()?->branch_id ?? 1),
                'created_by'             => Auth::id(),
            ]);

            if ($master) {
                $master->update(['dgps_survey_id' => $survey->id]);
                try {
                    $pipeline->forwardStage($master, 'survey_dgps', [
                        'record_id' => $survey->id,
                        'reason'    => "Promoted from Environment Clearance {$project->project_code} to DGPS Survey",
                    ], Auth::user());
                } catch (\Throwable $t) {
                    // Stage ordering guard - link is already set
                }
            }

            // Copy / Clone any relevant statutory documents
            $destDir = public_path("uploads/dgps/{$surveyNo}");
            if (!is_dir($destDir)) {
                @mkdir($destDir, 0775, true);
            }

            // 1. If EC Certificate has a file, attach it as statutory reference
            if ($ecCert && !empty($ecCert->certificate_file) && file_exists(public_path($ecCert->certificate_file))) {
                $src = public_path($ecCert->certificate_file);
                $fileName = basename($src);
                $relPath = "uploads/dgps/{$surveyNo}/{$fileName}";
                @copy($src, public_path($relPath));
                DgpsDocument::create([
                    'dgps_survey_id' => $survey->id,
                    'folder_id'      => DgpsSurveyController::folderIdByName('Field Data'),
                    'document_name'  => 'Environmental Clearance Certificate (' . ($ecCert->ec_ref_no ?: 'EC') . ')',
                    'is_custom'      => true,
                    'file_name'      => $fileName,
                    'file_path'      => $relPath,
                    'status'         => 'uploaded',
                ]);
            }

            // 2. Clone any KML or CAD or approved files from Environment Project
            foreach ($project->documents()->whereNotNull('file_path')->get() as $envDoc) {
                if (empty($envDoc->file_path) || !file_exists(public_path($envDoc->file_path))) {
                    continue;
                }
                $ext = strtolower(pathinfo($envDoc->file_path, PATHINFO_EXTENSION));
                if (in_array($ext, ['kml', 'kmz', 'dwg', 'dxf', 'pdf'])) {
                    $src = public_path($envDoc->file_path);
                    $fn = basename($src);
                    $rel = "uploads/dgps/{$surveyNo}/{$fn}";
                    @copy($src, public_path($rel));

                    $folderId = DgpsSurveyController::folderIdByName(in_array($ext, ['kml', 'kmz', 'dwg', 'dxf'], true) ? 'AutoCAD Maps' : 'Field Data');
                    DgpsDocument::create([
                        'dgps_survey_id' => $survey->id,
                        'folder_id'      => $folderId,
                        'document_name'  => $envDoc->document_name ?: $fn,
                        'is_custom'      => true,
                        'file_name'      => $fn,
                        'file_path'      => $rel,
                        'status'         => 'uploaded',
                    ]);
                }
            }

            return $survey;
        });

        $redirectUrl = route('dgps-survey.step', ['step' => 1, 'resume' => $dgpsSurvey->id]);
        $msg = "DGPS survey draft {$dgpsSurvey->survey_no} created. Complete the request details to continue.";

        if ($wantsJson) {
            return response()->json([
                'status'        => 1,
                'message'       => $msg,
                'survey_no'     => $dgpsSurvey->survey_no,
                'common_id'     => $dgpsSurvey->common_id,
                'redirect'      => $redirectUrl,
            ]);
        }

        return redirect($redirectUrl)->with('success', $msg);
    }

    public static function generateSlots(EnvironmentProject $project): void
    {
        (new self())->autoGenerateDocumentSlots($project);
    }
}
