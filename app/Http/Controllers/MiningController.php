<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\District;
use App\Models\Mineral;
use App\Models\ApplicantType;
use App\Models\PlanType;
use App\Models\NatureOfWork;
use App\Models\MiningApplication;
use App\Models\MiningDocument;
use App\Models\Folder;
use App\Models\DocumentField;
use App\Models\EnvironmentProject;
use App\Models\EnvironmentDocument;
use App\Models\ActivityLog;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use App\Models\ChunkedUpload;
use App\Services\ChunkedUploadService;

class MiningController extends Controller
{
    /**
     * 1. Mining Plan - Master Applications Table
     */
    public function index()
    {
        $totalApplications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->count();
        $draftCount = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->where('status', 'draft')->count();
        $approvedCount = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->where('status', 'approved')->count();
        $scrutinyCount = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->whereIn('status', ['scrutiny', 'inspection', 'presentation'])->count();
        
        $districts = District::where('status', 1)->orderBy('name')->get();
        $natureOfWorks = NatureOfWork::where('status', 1)->orderBy('name')->get();

        $applications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'district', 'mineral', 'minerals', 'planType', 'natureOfWork', 'documents', 'leaseApplication', 'environmentProjects'])
            ->latest()
            ->get();

        return view('pages.mining-portal.index', compact(
            'totalApplications',
            'draftCount',
            'approvedCount',
            'scrutinyCount',
            'districts',
            'natureOfWorks',
            'applications'
        ));
    }

    /**
     * New Application Intake Wizard
     */
    public function newApplication(Request $request)
    {
        // Reload safety: the wizard URL gets ?resume=<draft id> after the first
        // autosave. If a reload happens without it (e.g. before that save came
        // back), reopen the draft this session was filling in instead of
        // starting over at Step 1. A plain /newapplication starts a new one.
        if (!$request->filled('resume') && !$request->filled('lease_id')) {
            if (!$request->has('step')) {
                session()->forget('mining_wizard_draft_id');
            } elseif ((int) $request->query('step') > 1 && ($draftId = session('mining_wizard_draft_id'))) {
                $draft = MiningApplication::where('id', $draftId)->where('status', 'draft')->first();
                if ($draft) {
                    return redirect()->route('newapplication', ['resume' => $draft->id, 'step' => (int) $request->query('step')]);
                }
                session()->forget('mining_wizard_draft_id');
            }
        }

        $customers =Customer::orderBy('customer_name')->get();
        $districts = District::where('status', 1)->orderBy('name')->get();
        $minerals = Mineral::where('status', 1)->orderBy('name')->get();
        $applicantTypes = ApplicantType::where('status', 1)->orderBy('name')->get();
        $planTypes = PlanType::where('status', 1)->orderBy('name')->get();
        $natureOfWorks = NatureOfWork::where('status', 1)->orderBy('id')->get();

        $miningModuleId = DB::table('modules')->where('code', 'mining')->value('id');
        $folderCounts = [];
        $folders = [];
        $documentFields = [];
        if ($miningModuleId) {
            $folders = Folder::activeFor('mining')->orderBy('sort_order')->get();
            foreach ($natureOfWorks as $now) {
                $counts = [];
                foreach ($folders as $folder) {
                    $count = DocumentField::where('folder_id', $folder->id)
                        ->where('nature_of_work_id', $now->id)->count();
                    $counts[$folder->name] = $count;
                }
                $folderCounts[$now->id] = $counts;
            }
            $documentFields = DocumentField::where('status', 1)
                ->whereIn('folder_id', $folders->pluck('id'))
                ->orderBy('sort_order')
                ->get();
        }

        // Prefill Data (from resume ID or lease_id)
        $prefillData = [
            'current_step'   => max(1, min(9, (int)$request->query('step', 1))),
            'validity_years' => 5,
            'validity_unit'  => 'years',
        ];
        if ($request->filled('resume')) {
            $resumeApp = MiningApplication::with([
                'customer', 'district', 'mineral', 'minerals', 'planType', 'natureOfWork',
                'leaseApplication.surveyNumbers', 'leaseApplication.documents', 'documents'
            ])->find($request->input('resume'));

            if ($resumeApp) {
                if (!$request->attributes->get('correctionRecord')?->is($resumeApp)) {
                    \App\Services\ApplicationEditAccess::guardIntake('mining', $resumeApp, route('projectfolder'));
                }
                $customer = $resumeApp->customer;
                $lease = $resumeApp->leaseApplication;
                $mineralIds = $resumeApp->minerals->isNotEmpty()
                    ? $resumeApp->minerals->pluck('id')->toArray()
                    : ($resumeApp->mineral_id ? [$resumeApp->mineral_id] : ($lease?->minerals?->pluck('id')->toArray() ?? []));

                $prefillData = [
                    'current_step'             => max(1, min(9, (int)$request->query('step', $resumeApp->current_step ?? 1))),
                    'mining_app_id'            => $resumeApp->id,
                    'application_no'           => $resumeApp->application_no,
                    'common_id'                => $resumeApp->common_id,
                    'customer_id'              => $resumeApp->customer_id,
                    'client_name'              => $customer?->customer_name ?? ($lease?->contact_person ?? ''),
                    'company_name'             => $customer?->company_name ?? '',
                    'mimas_no'                 => $customer?->mimas_no ?? '',
                    'secondary_contact_person' => $customer?->secondary_contact_person ?? ($lease?->secondary_contact_person ?? ''),
                    'mobile_num'               => $customer?->mobile_num ?? ($lease?->contact_mobile ?? ''),
                    'secondary_mobile_num'     => $customer?->secondary_mobile_num ?? ($lease?->secondary_contact_mobile ?? ''),
                    'email'                    => $customer?->email ?? '',
                    'pan'                      => $customer?->pan ?? '',
                    'aadhaar_no'               => $customer?->aadhaar_no ?? '',
                    'gstin'                    => $customer?->gstin ?? '',
                    'address'                  => $customer?->address ?? ($lease?->taluk ?? ''),
                    'nature_of_work_id'        => $resumeApp->nature_of_work_id,
                    'other_nature_of_work_name'=> $resumeApp->other_nature_of_work_name ?? '',
                    'stockyard_customer_name'  => $resumeApp->stockyard_customer_name ?? '',
                    'stockyard_mineral_name'   => $resumeApp->stockyard_mineral_name ?? '',
                    'applicant_type_id'        => $resumeApp->applicant_type_id,
                    'plan_type_id'             => $resumeApp->plan_type_id,
                    'district_id'              => $resumeApp->district_id,
                    'taluk'                    => $resumeApp->taluk ?? ($lease?->taluk ?? ''),
                    'village'                  => $resumeApp->village ?? ($lease?->village ?? ''),
                    'survey_numbers_text'      => $resumeApp->survey_numbers_text ?? ($lease?->surveyNumbers?->pluck('survey_no')->filter()->join(', ') ?? ''),
                    'area_extent_ha'           => $resumeApp->area_extent_ha ?? ($lease?->area_extent_ha ?? ''),
                    'validity_years'           => $resumeApp->validity_years ?? ($lease?->lease_period_years ?? 5),
                    'validity_unit'            => $resumeApp->validity_unit ?? 'years',
                    'mineral_ids'              => $mineralIds,
                    'other_mineral_name'       => $resumeApp->other_mineral_name ?? ($lease?->other_mineral_name ?? ''),
                    'existing_docs'            => $resumeApp->documents,
                    'handlers'                 => $resumeApp->handlers ?? collect(),
                    'product_value'            => $resumeApp->product_value ?? 0,
                    'paid_amount'              => $resumeApp->paid_amount ?? 0,
                    'pending_amount'           => $resumeApp->pending_amount ?? 0,
                    'payment_status'           => $resumeApp->payment_status ?? 'pending',
                    'waived_amount'            => $resumeApp->waived_amount,
                    'waiver_reason'            => $resumeApp->waiver_reason,
                    'payment_remark'           => $resumeApp->payment_remark,
                    'revision_app'             => $resumeApp->revision_ppt_id ? $resumeApp : null,
                ];
            }
        } elseif ($request->filled('lease_id')) {
            $lease = \App\Models\LeaseApplication::with(['customer', 'district', 'mineral', 'minerals', 'surveyNumbers', 'documents'])->find($request->input('lease_id'));
            if ($lease) {
                $customer = $lease->customer;
                $mineralIds = $lease->minerals->isNotEmpty()
                    ? $lease->minerals->pluck('id')->toArray()
                    : ($lease->mineral_id ? [$lease->mineral_id] : []);

                $prefillData = [
                    'lease_application_id'     => $lease->id,
                    'common_id'                => $lease->common_id,
                    'customer_id'              => $lease->customer_id,
                    'client_name'              => $customer?->customer_name ?? ($lease->contact_person ?? ''),
                    'company_name'             => $customer?->company_name ?? '',
                    'mimas_no'                 => $customer?->mimas_no ?? '',
                    'secondary_contact_person' => $lease->secondary_contact_person ?? ($customer?->secondary_contact_person ?? ''),
                    'mobile_num'               => $customer?->mobile_num ?? ($lease->contact_mobile ?? ''),
                    'secondary_mobile_num'     => $lease->secondary_contact_mobile ?? ($customer?->secondary_mobile_num ?? ''),
                    'email'                    => $customer?->email ?? '',
                    'pan'                      => $customer?->pan ?? '',
                    'aadhaar_no'               => $customer?->aadhaar_no ?? '',
                    'gstin'                    => $customer?->gstin ?? '',
                    'address'                  => $customer?->address ?? ($lease->taluk ?? ''),
                    'district_id'              => $lease->district_id,
                    'taluk'                    => $lease->taluk,
                    'village'                  => $lease->village,
                    'survey_numbers_text'      => $lease->surveyNumbers->pluck('survey_no')->filter()->join(', '),
                    'area_extent_ha'           => $lease->area_extent_ha,
                    'validity_years'           => $lease->lease_period_years ?? 5,
                    'validity_unit'            => 'years',
                    'mineral_ids'              => $mineralIds,
                    'other_mineral_name'       => $lease->other_mineral_name ?? '',
                    'existing_docs'            => $lease->documents,
                    'handlers'                 => $lease->handlers ?? collect(),
                    'product_value'            => $lease->product_value ?? 0,
                    'paid_amount'              => $lease->paid_amount ?? 0,
                    'pending_amount'           => $lease->pending_amount ?? 0,
                    // A waived (free) lease fee does not carry over: mining has no
                    // 'free' status, so start its own payment as pending.
                    'payment_status'           => in_array($lease->payment_status, ['pending', 'partial', 'paid'], true) ? $lease->payment_status : 'pending',
                ];
            }
        }

        // Step guard: without a draft (resume) or a lease to continue there is
        // nothing to show in later steps, so a bare ?step=N always starts at 1.
        if (empty($prefillData['mining_app_id']) && empty($prefillData['lease_application_id'])) {
            $prefillData['current_step'] = 1;
        }

        return view('pages.mining-portal.newapplication', compact(
            'customers',
            'districts',
            'minerals',
            'applicantTypes',
            'planTypes',
            'natureOfWorks',
            'folderCounts',
            'folders',
            'documentFields',
            'prefillData'
        ));
    }

    /**
     * Store newly created Mining Application
     */
    public function store(Request $request)
    {
        // Authorize an existing plan before any customer updates.
        if ($request->filled('mining_app_id')) {
            \App\Services\ApplicationEditAccess::guardIntake('mining', MiningApplication::findOrFail($request->integer('mining_app_id')), route('projectfolder'));
        }
        $now = NatureOfWork::find($request->nature_of_work_id);
        $isMiningPlan = $now && strtolower(trim($now->name)) === 'mining plan';
        $isOthersNatureOfWork = $now && strtolower(trim($now->name)) === 'others';
        $isStockyard = $now && strtolower(trim($now->name)) === 'stockyard';

        $validityUnit = $request->input('validity_unit') === 'months' ? 'months' : 'years';
        $maxValidity  = $validityUnit === 'months' ? 600 : 50;

        $rules = [
            'nature_of_work_id'         => 'required|exists:nature_of_works,id',
            'other_nature_of_work_name' => $isOthersNatureOfWork ? 'required|string|max:255' : 'nullable|string|max:255',
            'stockyard_customer_name'   => $isStockyard ? 'required|string|max:255' : 'nullable|string|max:255',
            'stockyard_mineral_name'    => $isStockyard ? 'required|string|max:255' : 'nullable|string|max:255',
            'applicant_type_id'         => 'required|exists:applicant_types,id',
            'district_id'               => 'required|exists:districts,id',
            'taluk'                     => 'nullable|string|max:255',
            'village'                   => 'nullable|string|max:255',
            'survey_numbers_text'       => 'nullable|string|max:500',
            'area_extent_ha'            => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+(\.[0-9]+)*$/'],
            'validity_unit'             => 'nullable|in:years,months',
            'validity_years'            => "nullable|integer|min:1|max:{$maxValidity}",
            'other_mineral_name'        => 'nullable|string|max:255',
        ];

        if ($isMiningPlan) {
            $rules['plan_type_id'] = 'required|exists:plan_types,id';
            // Allow either mineral_ids array or single mineral_id
            if ($request->has('mineral_ids')) {
                $rules['mineral_ids'] = 'required|array|min:1';
                $rules['mineral_ids.*'] = 'exists:minerals,id';
            } else {
                $rules['mineral_id'] = 'required|exists:minerals,id';
            }
        } else {
            $rules['plan_type_id'] = 'nullable|exists:plan_types,id';
            $rules['mineral_ids'] = 'nullable|array';
            $rules['mineral_id'] = 'nullable|exists:minerals,id';
        }

        // Check if customer_id is provided or if new customer details are submitted
        $this->normalizeIdentityInput($request);
        if ($request->filled('customer_id')) {
            $rules['customer_id'] = 'required|exists:customers,id';
            // existing customer: still check formats of anything typed
            $rules = array_merge($this->identityFormatRules(false), $rules);
        } else {
            // new customer: name, company and mobile are mandatory, all formats checked
            $rules = array_merge($rules, $this->identityFormatRules(true));
        }
        $rules = array_merge($rules, $this->paymentRules());

        if ($request->has('custom_docs')) {
            $rules['custom_docs'] = 'array';
            $rules['custom_docs.*.folder_id'] = ['required', 'integer', \Illuminate\Validation\Rule::in(Folder::activeFor('mining')->pluck('id'))];
        }
        $request->validate($rules, $this->identityFormatMessages());

        // Resolve mineral IDs array
        $mineralIds = $request->input('mineral_ids', []);
        if (empty($mineralIds) && $request->filled('mineral_id')) {
            $mineralIds = [$request->input('mineral_id')];
        }
        $primaryMineralId = !empty($mineralIds) ? $mineralIds[0] : null;

        // Resolve or create Customer record (Lease Application Pattern)
        $customerId = $request->customer_id;
        $customer = null;
        if ($customerId) {
            $customer = Customer::withTrashed()->find($customerId);
        }
        if (!$customer) {
            $mimasNo = $request->mimas_no ?: ('MMS-' . strtoupper(uniqid()));
            $customer = Customer::withTrashed()->where('mimas_no', $mimasNo)->first();
            if (!$customer && !empty($request->aadhaar_no)) {
                $customer = Customer::withTrashed()->where('aadhaar_no', $request->aadhaar_no)->first();
            }
            if ($customer && $customer->trashed() && \App\Models\Scopes\BranchScope::matchesBranch($customer, Auth::user())) {
                $customer->restore();
            }
            if (!$customer) {
                $customer = Customer::create([
                    'customer_name'            => $request->client_name,
                    'secondary_contact_person' => $request->secondary_contact_person,
                    'company_name'             => $request->company_name,
                    'mimas_no'                 => $mimasNo,
                    'mobile_num'               => $request->mobile_num,
                    'secondary_mobile_num'     => $request->secondary_mobile_num,
                    'email'                    => $request->email,
                    'district_id'              => $request->district_id,
                    'mineral_id'               => $primaryMineralId,
                    // No fabricated identity numbers: leave empty when not provided.
                    'pan'                      => $request->pan ?: null,
                    'aadhaar_no'               => $request->aadhaar_no ?: null,
                    'gstin'                    => $request->gstin,
                    'area'                     => $request->area_extent_ha,
                    'address'                  => $request->address,
                    'status'                   => 1,
                    'created_by'               => Auth::id(),
                ]);
            } else {
                $custUpdates = [];
                if (!empty($request->secondary_contact_person) && empty($customer->secondary_contact_person)) {
                    $custUpdates['secondary_contact_person'] = $request->secondary_contact_person;
                }
                if (!empty($request->secondary_mobile_num) && empty($customer->secondary_mobile_num)) {
                    $custUpdates['secondary_mobile_num'] = $request->secondary_mobile_num;
                }
                if (!empty($custUpdates) && \App\Models\Scopes\BranchScope::matchesBranch($customer, Auth::user())) {
                    $customer->update($custUpdates);
                }
            }
            $customerId = $customer->id;
        }

        $existingForPay = $request->filled('mining_app_id') ? MiningApplication::find($request->input('mining_app_id')) : null;
        [$prodVal, $paidVal, $pendingVal, $payStatus, $waiverCols] = $this->miningPaymentFields($request, $existingForPay);
        \App\Support\PaymentConsistency::assert(
            $request->input('payment_status') ?: null,
            (float) $request->input('product_value', 0),
            (float) $request->input('paid_amount', 0)
        );

        if ($request->filled('mining_app_id')) {
            $miningApp = MiningApplication::findOrFail($request->input('mining_app_id'));
            \App\Support\CompletedEdit::guard($miningApp->isCompleted(), route('projectfolder'));
            if (\App\Support\CompletedEdit::isOverride($miningApp->isCompleted())) {
                \App\Support\CompletedEdit::audit($miningApp, "mining application {$miningApp->application_no}", 'corrected details of', 'mining_application');
            }
            $isDraftOrInitial = ($miningApp->status === 'draft' || $miningApp->stage === '6.1');
            $appUpdates = [
                'customer_id'               => $customerId,
                'nature_of_work_id'         => $request->nature_of_work_id,
                'other_nature_of_work_name' => $isOthersNatureOfWork ? $request->input('other_nature_of_work_name') : null,
                'stockyard_customer_name'   => $isStockyard ? trim((string) $request->input('stockyard_customer_name')) : null,
                'stockyard_mineral_name'    => $isStockyard ? trim((string) $request->input('stockyard_mineral_name')) : null,
                'applicant_type_id'         => $request->applicant_type_id,
                'district_id'         => $request->district_id,
                'mineral_id'          => $isMiningPlan ? $primaryMineralId : null,
                'other_mineral_name'  => $isMiningPlan ? $request->input('other_mineral_name') : null,
                'plan_type_id'        => $isMiningPlan ? $request->plan_type_id : null,
                'taluk'               => $request->taluk,
                'village'             => $request->village,
                'survey_numbers_text' => $request->survey_numbers_text,
                'area_extent_ha'      => $request->area_extent_ha,
                'validity_years'      => $request->filled('validity_years') ? (int) $request->input('validity_years') : ($miningApp->validity_years ?? 5),
                'validity_unit'       => $request->filled('validity_unit') ? $validityUnit : ($miningApp->validity_unit ?? 'years'),
                'product_value'       => $prodVal,
                'paid_amount'         => $paidVal,
                'pending_amount'      => $pendingVal,
                'payment_status'      => $payStatus,
                'payment_remark'      => trim((string) $request->input('payment_remark', '')) ?: null,
            ] + $waiverCols + [
                'stage'               => $isDraftOrInitial ? '6.2' : $miningApp->stage,
                'current_step'        => 9,
                'status'              => $isDraftOrInitial ? 'scrutiny' : $miningApp->status,
            ];

            // Ensure common_id exists if previously empty
            // Single source: the master project (lease-born or standalone).
            if (empty($miningApp->common_id) || empty($miningApp->master_project_id)) {
                $master = $miningApp->master_project_id
                    ? \App\Models\MasterProject::find($miningApp->master_project_id)
                    : $this->resolveMasterProject($request, true, $miningApp->customer_id, $miningApp->lease_application_id);
                if ($master) {
                    $appUpdates['common_id'] = $master->master_application_id;
                    $appUpdates['master_project_id'] = $master->id;
                }
            }

            $miningApp->update($appUpdates);
            if ($miningApp->leaseApplication && $request->filled('validity_years') && ($appUpdates['validity_unit'] ?? 'years') === 'years') {
                $miningApp->leaseApplication->update(['lease_period_years' => (int) $request->input('validity_years')]);
            }
        } else {
            [$applicationNo, $generatedCommonId] = $this->generateMiningAppNumber();
            $master = $this->resolveMasterProject($request, true, $customerId ?? null);
            $commonId = $master?->master_application_id;

            $miningApp = app(\App\Services\MiningReplacement::class)->create([
                'common_id'           => $commonId,
                'master_project_id'   => $master?->id,
                'lease_application_id'=> $request->input('lease_application_id') ?: null,
                'application_no'      => $applicationNo,
                'customer_id'               => $customerId,
                'nature_of_work_id'         => $request->nature_of_work_id,
                'other_nature_of_work_name' => $isOthersNatureOfWork ? $request->input('other_nature_of_work_name') : null,
                'stockyard_customer_name'   => $isStockyard ? trim((string) $request->input('stockyard_customer_name')) : null,
                'stockyard_mineral_name'    => $isStockyard ? trim((string) $request->input('stockyard_mineral_name')) : null,
                'applicant_type_id'         => $request->applicant_type_id,
                'district_id'         => $request->district_id,
                'mineral_id'          => $isMiningPlan ? $primaryMineralId : null,
                'other_mineral_name'  => $isMiningPlan ? $request->input('other_mineral_name') : null,
                'plan_type_id'        => $isMiningPlan ? $request->plan_type_id : null,
                'taluk'               => $request->taluk,
                'village'             => $request->village,
                'survey_numbers_text' => $request->survey_numbers_text,
                'area_extent_ha'      => $request->area_extent_ha,
                'validity_years'      => $request->filled('validity_years') ? (int) $request->input('validity_years') : 5,
                'validity_unit'       => $validityUnit,
                'product_value'       => $prodVal,
                'paid_amount'         => $paidVal,
                'pending_amount'      => $pendingVal,
                'payment_status'      => $payStatus,
                'payment_remark'      => trim((string) $request->input('payment_remark', '')) ?: null,
            ] + $waiverCols + [
                'stage'               => '6.2',
                'current_step'        => 9,
                'status'              => 'scrutiny',
                'branch_id'           => Auth::user()->branch_id ?? null,
                'created_by'          => Auth::id(),
            ]);

            if ($miningApp->leaseApplication && $request->filled('validity_years') && $validityUnit === 'years') {
                $miningApp->leaseApplication->update(['lease_period_years' => (int) $request->input('validity_years')]);
            }
        }

        $applicationNo = $miningApp->application_no;

        // Persist polymorphic application_payments
        ApplicationPayment::updateOrCreate(
            [
                'application_type' => 'mining',
                'application_id'   => $miningApp->id,
            ],
            [
                'payable_type'   => MiningApplication::class,
                'payable_id'     => $miningApp->id,
                'product_value'  => $prodVal,
                'paid_amount'    => $paidVal,
                'pending_amount' => $pendingVal,
                'payment_status' => $payStatus,
            ]
        );

        // Persist Handlers
        $this->syncMiningHandlers($miningApp, $request->input('handlers', []));

        // Sync multiple minerals to pivot table
        if ($isMiningPlan && !empty($mineralIds)) {
            $miningApp->minerals()->sync($mineralIds);
        } elseif (!$isMiningPlan) {
            // Minerals belong to Mining Plan only; drop any left from an earlier choice
            $miningApp->minerals()->detach();
        }

        $miningModuleId = DB::table('modules')->where('code', 'mining')->value('id');
        if ($miningModuleId) {
            $folders = Folder::activeFor('mining')->get();
            $uploadedFiles = $request->file('doc_files', []);
            $subDir = 'uploads/mining/' . $applicationNo;
            $destPath = public_path($subDir);

            if (!empty($uploadedFiles) && !file_exists($destPath)) {
                mkdir($destPath, 0777, true);
            }

            foreach ($folders as $folder) {
                $fields = DocumentField::where('folder_id', $folder->id)
                    ->where('nature_of_work_id', $request->nature_of_work_id)
                    ->orderBy('sort_order')
                    ->get();

                foreach ($fields as $field) {
                    $hasFile = isset($uploadedFiles[$field->id]) && $uploadedFiles[$field->id]->isValid();
                    $fileName = null;
                    $filePath = null;
                    $fileType = null;
                    $fileSize = null;
                    $status = 'pending';
                    $uploadedBy = null;
                    $uploadedAt = null;

                    if ($hasFile) {
                        $f = $uploadedFiles[$field->id];
                        $origName = $f->getClientOriginalName();
                        $safeName = time() . '_' . $field->id . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
                        $f->move($destPath, $safeName);

                        $fileName = $origName;
                        $filePath = $subDir . '/' . $safeName;
                        $fileType = $f->getClientOriginalExtension();
                        $fileSize = filesize($destPath . '/' . $safeName);
                        $status = 'uploaded';
                        $uploadedBy = Auth::id();
                        $uploadedAt = now();
                    }

                    $existingDoc = MiningDocument::where('mining_application_id', $miningApp->id)
                        ->where('document_field_id', $field->id)
                        ->first();

                    if ($existingDoc) {
                        $updates = [];
                        if (MiningDocument::isFilenameLike($existingDoc->document_name, $existingDoc->file_name)) {
                            $updates['document_name'] = $field->name;
                        }
                        if ($hasFile) {
                            $updates += [
                                'folder_id'   => $folder->id,
                                'file_name'   => $fileName,
                                'file_path'   => $filePath,
                                'file_type'   => $fileType,
                                'file_size'   => $fileSize,
                                'status'      => $status,
                                'uploaded_by' => $uploadedBy,
                                'uploaded_at' => $uploadedAt,
                            ];
                        }
                        if (!empty($updates)) {
                            $existingDoc->update($updates);
                        }
                    } else {
                        // every checklist document of the chosen Nature of Work gets a row,
                        // so its Mandatory / Optional choice (doc_requirements) can be saved
                        MiningDocument::create([
                            'mining_application_id' => $miningApp->id,
                            'folder_id'             => $folder->id,
                            'document_field_id'     => $field->id,
                            'document_name'         => $field->name,
                            'file_name'             => $fileName,
                            'file_path'             => $filePath,
                            'file_type'             => $fileType,
                            'file_size'             => $fileSize,
                            'status'                => $status,
                            'uploaded_by'           => $uploadedBy,
                            'uploaded_at'           => $uploadedAt,
                        ]);
                    }
                }
            }

            // Empty checklist slots of another Nature of Work (seeded earlier or left
            // after the user changed the Nature of Work) must not block Stage 6.3.
            // Rows that already hold a file are kept.
            MiningDocument::where('mining_application_id', $miningApp->id)
                ->whereNull('file_path')
                ->whereIn('document_field_id', DocumentField::where('nature_of_work_id', '!=', (int) $request->nature_of_work_id)->select('id'))
                ->delete();

            // Process Custom Documents added by user in Step 6
            if ($request->has('custom_docs')) {
                $customDocs = $request->input('custom_docs', []);
                $customFiles = $request->file('custom_doc_files', []);

                foreach ($customDocs as $cIdx => $cDoc) {
                    $cFolderId = $cDoc['folder_id'] ?? null;
                    $cDocName  = $cDoc['name'] ?? null;
                    if (!$cFolderId || !$cDocName) continue;

                    $hasFile = isset($customFiles[$cIdx]) && $customFiles[$cIdx]->isValid();
                    $fileName = null;
                    $filePath = null;
                    $fileType = null;
                    $fileSize = null;
                    $status = 'pending';
                    $uploadedBy = null;
                    $uploadedAt = null;

                    if ($hasFile) {
                        if (!file_exists($destPath)) {
                            mkdir($destPath, 0777, true);
                        }
                        $f = $customFiles[$cIdx];
                        $origName = $f->getClientOriginalName();
                        $safeName = time() . '_custom_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
                        $f->move($destPath, $safeName);

                        $fileName = $origName;
                        $filePath = $subDir . '/' . $safeName;
                        $fileType = $f->getClientOriginalExtension();
                        $fileSize = filesize($destPath . '/' . $safeName);
                        $status = 'uploaded';
                        $uploadedBy = Auth::id();
                        $uploadedAt = now();
                    }

                    $existingCustom = MiningDocument::where('mining_application_id', $miningApp->id)
                        ->whereNull('document_field_id')
                        ->where('folder_id', $cFolderId)
                        ->where('document_name', $cDocName)
                        ->first();

                    if ($existingCustom) {
                        if ($hasFile) {
                            $existingCustom->update([
                                'file_name'   => $fileName,
                                'file_path'   => $filePath,
                                'file_type'   => $fileType,
                                'file_size'   => $fileSize,
                                'status'      => $status,
                                'uploaded_by' => $uploadedBy,
                                'uploaded_at' => $uploadedAt,
                            ]);
                        }
                    } else {
                        MiningDocument::create([
                            'mining_application_id' => $miningApp->id,
                            'folder_id'             => $cFolderId,
                            'document_field_id'     => null,
                            'document_name'         => $cDocName,
                            'file_name'             => $fileName,
                            'file_path'             => $filePath,
                            'file_type'             => $fileType,
                            'file_size'             => $fileSize,
                            'status'                => $status,
                            'uploaded_by'           => $uploadedBy,
                            'uploaded_at'           => $uploadedAt,
                        ]);
                    }
                }
            }
        }

        $this->applyDocRequirements($miningApp, $request->input('doc_requirements'));

        session()->forget('mining_wizard_draft_id');

        if ($replacement = app(\App\Services\MiningReplacement::class)->review($miningApp)) {
            return redirect()->to($replacement['url']);
        }

        // PPT revision loop: corrections saved -> next choose Move to PPT / Move to EC
        if ($miningApp->fresh()->revision_ppt_id) {
            return redirect()->route('process', ['id' => $miningApp->id])
                ->with('success', "Revision saved for {$applicationNo}. Now choose Move to PPT or Move to EC.");
        }

        return redirect()->route('projectfolder', ['id' => $miningApp->id])
            ->with('success', 'Mining Application ' . $applicationNo . ' registered successfully!');
    }

    /**
     * AJAX auto-save endpoint when advancing steps or editing draft wizard
     */
    public function autoSaveStep(Request $request)
    {
        $appId = $request->input('mining_app_id');
        $step = max(1, min(9, (int)$request->input('current_step', 1)));
        if ($appId && ($lockedApp = MiningApplication::find($appId))) {
            \App\Services\ApplicationEditAccess::guardIntake('mining', $lockedApp, route('projectfolder'));
        }

        $autoValidityUnit = $request->input('validity_unit') === 'months' ? 'months' : 'years';
        $autoMaxValidity  = $autoValidityUnit === 'months' ? 600 : 50;

        // Autosave is partial, so formats are checked only for fields that are filled
        $this->normalizeIdentityInput($request);
        $validator = Validator::make($request->all(), array_merge($this->identityFormatRules(false), [
            'mining_app_id'     => 'nullable|integer|exists:mining_applications,id',
            'customer_id'       => 'nullable|integer|exists:customers,id',
            'nature_of_work_id' => 'nullable|exists:nature_of_works,id',
            'applicant_type_id' => 'nullable|exists:applicant_types,id',
            'district_id'       => 'nullable|exists:districts,id',
            'area_extent_ha'    => ['nullable', 'string', 'max:50', 'regex:/^[0-9]+(\.[0-9]+)*$/'],
            'validity_unit'     => 'nullable|in:years,months',
            'validity_years'    => "nullable|integer|min:1|max:{$autoMaxValidity}",
            'product_value'     => 'nullable|numeric|min:0',
            'paid_amount'       => 'nullable|numeric|min:0',
            'payment_status'    => 'nullable|in:pending,partial,paid,free',
            // draft save: reason may still be empty; the final submit requires it
            'waiver_reason'     => 'nullable|string|max:1000',
            'payment_remark'    => 'nullable|string|max:1000',
        ]), $this->identityFormatMessages());
        if ($validator->fails()) {
            return response()->json([
                'status'  => 0,
                'message' => 'Please fix the highlighted fields.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // A new draft needs a client: never attach it to a placeholder customer
        if (!$appId && !$request->filled('customer_id') && !$request->filled('client_name')) {
            return response()->json([
                'status'  => 0,
                'message' => 'Enter the client details in Step 1 before the draft can be saved.',
                'errors'  => ['client_name' => ['Enter the client / representative name.']],
            ], 422);
        }

        // Resolve or create Customer record if client info is present
        $customerId = $request->input('customer_id');
        $customer = null;
        if ($customerId) {
            $customer = Customer::withTrashed()->find($customerId);
        }
        if (!$customer && $request->filled('client_name')) {
            $mimasNo = $request->input('mimas_no') ?: ('MMS-' . strtoupper(uniqid()));
            $customer = Customer::withTrashed()->where('mimas_no', $mimasNo)->first();
            if (!$customer && $request->filled('aadhaar_no')) {
                $customer = Customer::withTrashed()->where('aadhaar_no', $request->input('aadhaar_no'))->first();
            }
            if ($customer && $customer->trashed() && \App\Models\Scopes\BranchScope::matchesBranch($customer, Auth::user())) {
                $customer->restore();
            }
            if (!$customer) {
                $customer = Customer::create([
                    'customer_name'            => $request->input('client_name'),
                    'secondary_contact_person' => $request->input('secondary_contact_person'),
                    'company_name'             => $request->input('company_name'),
                    'mimas_no'                 => $mimasNo,
                    'mobile_num'               => $request->input('mobile_num'),
                    'secondary_mobile_num'     => $request->input('secondary_mobile_num'),
                    'email'                    => $request->input('email'),
                    'district_id'              => $request->input('district_id') ?: null,
                    'pan'                      => $request->input('pan'),
                    'aadhaar_no'               => $request->input('aadhaar_no'),
                    'gstin'                    => $request->input('gstin'),
                    'address'                  => $request->input('address'),
                    'status'                   => 1,
                    'branch_id'                => Auth::user()->branch_id ?? null,
                    'created_by'               => Auth::id(),
                ]);
            }
            $customerId = $customer->id;
        } elseif ($customer) {
            $customerUpdates = array_filter([
                'customer_name'            => $request->input('client_name'),
                'secondary_contact_person' => $request->input('secondary_contact_person'),
                'company_name'             => $request->input('company_name'),
                'mobile_num'               => $request->input('mobile_num'),
                'secondary_mobile_num'     => $request->input('secondary_mobile_num'),
                'email'                    => $request->input('email'),
                'pan'                      => $request->input('pan'),
                'aadhaar_no'               => $request->input('aadhaar_no'),
                'gstin'                    => $request->input('gstin'),
                'address'                  => $request->input('address'),
            ], fn($v) => !is_null($v));
            if (!empty($customerUpdates) && \App\Models\Scopes\BranchScope::matchesBranch($customer, Auth::user())) {
                $customer->update($customerUpdates);
            }
            $customerId = $customer->id;
        }

        $now = NatureOfWork::find($request->input('nature_of_work_id'));
        $isMiningPlan = $now && strtolower(trim($now->name)) === 'mining plan';
        $isOthers = $now && strtolower(trim($now->name)) === 'others';
        $isStockyard = $now && strtolower(trim($now->name)) === 'stockyard';

        $mineralIds = $request->input('mineral_ids', []);
        if (empty($mineralIds) && $request->filled('mineral_id')) {
            $mineralIds = [$request->input('mineral_id')];
        }
        $primaryMineralId = !empty($mineralIds) ? $mineralIds[0] : null;

        $existingForPay = $appId ? MiningApplication::find($appId) : null;
        [$prodVal, $paidVal, $pendingVal, $payStatus, $waiverCols] = $this->miningPaymentFields($request, $existingForPay);

        if ($appId) {
            $miningApp = MiningApplication::findOrFail($appId);
            $appUpdates = [
                'current_step' => $step,
            ];
            if ($customerId) $appUpdates['customer_id'] = $customerId;
            if ($request->filled('nature_of_work_id')) {
                $appUpdates['nature_of_work_id'] = $request->input('nature_of_work_id');
                $appUpdates['other_nature_of_work_name'] = $isOthers ? $request->input('other_nature_of_work_name') : null;
                $appUpdates['stockyard_customer_name'] = $isStockyard ? $request->input('stockyard_customer_name') : null;
                $appUpdates['stockyard_mineral_name'] = $isStockyard ? $request->input('stockyard_mineral_name') : null;
            }
            if ($request->filled('applicant_type_id')) $appUpdates['applicant_type_id'] = $request->input('applicant_type_id');
            if ($request->filled('district_id')) $appUpdates['district_id'] = $request->input('district_id');
            if ($isMiningPlan) {
                if ($primaryMineralId) $appUpdates['mineral_id'] = $primaryMineralId;
                if ($request->filled('other_mineral_name')) $appUpdates['other_mineral_name'] = $request->input('other_mineral_name');
                if ($request->filled('plan_type_id')) $appUpdates['plan_type_id'] = $request->input('plan_type_id');
            }
            if ($request->filled('taluk')) $appUpdates['taluk'] = $request->input('taluk');
            if ($request->filled('village')) $appUpdates['village'] = $request->input('village');
            if ($request->filled('survey_numbers_text')) $appUpdates['survey_numbers_text'] = $request->input('survey_numbers_text');
            if ($request->filled('area_extent_ha')) $appUpdates['area_extent_ha'] = $request->input('area_extent_ha');
            if ($request->filled('validity_unit')) {
                $appUpdates['validity_unit'] = $autoValidityUnit;
            }
            $effectiveUnit = $request->filled('validity_unit')
                ? $autoValidityUnit
                : ($miningApp->validity_unit ?? 'years');
            if ($request->filled('validity_years')) {
                $valYears = (int) $request->input('validity_years');
                $appUpdates['validity_years'] = $valYears;
                if ($miningApp->leaseApplication && $effectiveUnit === 'years') {
                    $miningApp->leaseApplication->update(['lease_period_years' => $valYears]);
                }
            }
            if ($request->filled('product_value') || $payStatus === 'free') {
                $appUpdates['product_value'] = $prodVal;
                $appUpdates['paid_amount'] = $paidVal;
                $appUpdates['pending_amount'] = $pendingVal;
                $appUpdates['payment_status'] = $payStatus;
                $appUpdates += $waiverCols;
            }
            if ($request->has('payment_remark')) {
                $appUpdates['payment_remark'] = trim((string) $request->input('payment_remark')) ?: null;
            }

            $miningApp->update($appUpdates);

            if ($isMiningPlan && !empty($mineralIds)) {
                $miningApp->minerals()->sync($mineralIds);
            } elseif ($now && !$isMiningPlan) {
                $miningApp->minerals()->detach();
            }

            if ($miningApp->leaseApplication && $request->filled('validity_years') && $effectiveUnit === 'years') {
                $miningApp->leaseApplication->update(['lease_period_years' => (int) $request->input('validity_years')]);
            }
        } else {
            // Create initial draft mining application
            [$applicationNo, $generatedCommonId] = $this->generateMiningAppNumber();
            $master = $this->resolveMasterProject($request, false, $customerId ?? null);
            $commonId = $master?->master_application_id;

            $miningApp = app(\App\Services\MiningReplacement::class)->create([
                'common_id'                 => $commonId,
                'master_project_id'         => $master?->id,
                'lease_application_id'      => $request->input('lease_application_id') ?: null,
                'application_no'            => $applicationNo,
                // Real values only: fields not chosen yet stay NULL until their step
                'customer_id'               => $customerId,
                'nature_of_work_id'         => $request->input('nature_of_work_id') ?: null,
                'other_nature_of_work_name' => $isOthers ? $request->input('other_nature_of_work_name') : null,
                'stockyard_customer_name'   => $isStockyard ? $request->input('stockyard_customer_name') : null,
                'stockyard_mineral_name'    => $isStockyard ? $request->input('stockyard_mineral_name') : null,
                'applicant_type_id'         => $request->input('applicant_type_id') ?: null,
                'district_id'               => $request->input('district_id') ?: null,
                'mineral_id'                => $primaryMineralId,
                'other_mineral_name'        => $isMiningPlan ? $request->input('other_mineral_name') : null,
                'plan_type_id'              => $isMiningPlan ? $request->input('plan_type_id') : null,
                'taluk'                     => $request->input('taluk'),
                'village'                   => $request->input('village'),
                'survey_numbers_text'       => $request->input('survey_numbers_text'),
                'area_extent_ha'            => $request->input('area_extent_ha'),
                'validity_years'            => $request->filled('validity_years') ? (int) $request->input('validity_years') : 5,
                'validity_unit'             => $autoValidityUnit,
                'stage'                     => '6.1',
                'current_step'              => $step,
                'status'                    => 'draft',
                'branch_id'                 => Auth::user()->branch_id ?? null,
                'created_by'                => Auth::id(),
            ]);

            if ($isMiningPlan && !empty($mineralIds)) {
                $miningApp->minerals()->sync($mineralIds);
            }

            if ($miningApp->leaseApplication && $request->filled('validity_years') && $autoValidityUnit === 'years') {
                $miningApp->leaseApplication->update(['lease_period_years' => (int) $request->input('validity_years')]);
            }
        }

        // Handlers (Step 7): save them with the draft once the user has reached
        // that step, so a reload (?resume=) shows them and the final submit
        // doesn't overwrite them with empty rows.
        if ($step >= 7 && is_array($request->input('handlers'))) {
            $this->syncMiningHandlers($miningApp, $request->input('handlers'));
        }
        // Document Mandatory / Optional choices (Step 6)
        if ($step >= 6) {
            $this->applyDocRequirements($miningApp, $request->input('doc_requirements'));
        }

        // Remember the draft so a reload without ?resume= reopens it (see newApplication)
        session(['mining_wizard_draft_id' => $miningApp->id]);

        return response()->json([
            'status'         => 1,
            'mining_app_id'  => $miningApp->id,
            'application_no' => $miningApp->application_no,
            'common_id'      => $miningApp->common_id,
            'current_step'   => $miningApp->current_step,
            'message'        => 'Step auto-saved successfully.',
            'replacement' => app(\App\Services\MiningReplacement::class)->review($miningApp),
        ]);
    }

    /**
     * 2. Project Folders - Table List (when no ?id=) OR Full Dossier (when ?id=X)
     */
    public function projectFolder(Request $request)
    {
        $appId = $request->query('id');
        $folders = Folder::activeFor('mining')->orderBy('sort_order')->get();

        // If specific ID is provided -> Show Full Application Dossier
        if ($appId) {
            $application = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'district', 'mineral', 'minerals', 'planType', 'natureOfWork', 'documents', 'leaseApplication', 'handlers'])->find($appId);
            
            if (!$application) {
                return redirect()->route('projectfolder')->with('error', 'The requested mining application dossier was not found.');
            }

            $folderStats = [];
            $totalDocs = 0;
            $uploadedDocs = 0;

            foreach ($folders as $folder) {
                $docs = MiningDocument::with(['uploader', 'documentField'])
                    ->where('mining_application_id', $application->id)
                    ->where('folder_id', $folder->id)
                    ->orderBy('id')
                    ->get()
                    ->sortBy(fn ($d) => [$d->documentField?->sort_order ?? 999999, $d->id])
                    ->values();
                $count = $docs->count();
                $uploaded = $docs->whereIn('status', ['uploaded', 'validated', 'approved'])->count();
                $totalDocs += $count;
                $uploadedDocs += $uploaded;
                $folderStats[$folder->id] = [
                    'folder' => $folder,
                    'total' => $count,
                    'uploaded' => $uploaded,
                    'percent' => $count > 0 ? round(($uploaded / $count) * 100) : 0,
                    'documents' => $docs,
                ];
            }

            $overallPercent = $totalDocs > 0 ? round(($uploadedDocs / $totalDocs) * 100) : 0;
            $activeFolderId = ($folders->firstWhere('id', $request->query('folder')) ?? $folders->first())?->id;

            // Also load other applications for quick-switch dropdown
            $allApplications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'natureOfWork'])->latest()->get();

            return view('pages.mining-portal.projectfolder', compact(
                'application',
                'folders',
                'folderStats',
                'overallPercent',
                'totalDocs',
                'uploadedDocs',
                'allApplications',
                'activeFolderId'
            ));
        }

        // When NO ID is provided -> Show Table of All Applications with Folder Progress
        $applications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'district', 'mineral', 'minerals', 'planType', 'natureOfWork', 'documents', 'leaseApplication'])
            ->latest()
            ->get();

        $totalApplications = $applications->count();
        $inScrutinyCount = $applications->whereIn('status', ['scrutiny', 'in_scrutiny', 'review', 'inspection', 'presentation'])->count();
        $approvedCount = $applications->where('status', 'approved')->count();
        $draftCount = $applications->where('status', 'draft')->count();
        $totalFilesStored = DB::table('mining_documents')->whereIn('status', ['uploaded', 'validated', 'approved'])->count();

        $districts = District::where('status', 1)->orderBy('name')->get();
        $natureOfWorks = NatureOfWork::where('status', 1)->orderBy('name')->get();

        return view('pages.mining-portal.projectfolder', compact(
            'applications',
            'folders',
            'totalApplications',
            'inScrutinyCount',
            'approvedCount',
            'draftCount',
            'totalFilesStored',
            'districts',
            'natureOfWorks'
        ));
    }

    /**
     * Document Upload and Management View
     */
    public function Document(Request $request)
    {
        $appId = $request->query('id') ?: ($request->route('id') ?: null);
        $folderId = $request->query('folder');

        if (!$appId) {
            return redirect()->route('projectfolder')->with('warning', 'Please select an application to view documents.');
        }

        $application = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'district', 'mineral', 'planType', 'natureOfWork'])->findOrFail($appId);

        $folders = Folder::activeFor('mining')->orderBy('sort_order')->get();

        if (!$folderId && $folders->count() > 0) {
            $folderId = $folders->first()->id;
        }

        $activeFolder = $folders->firstWhere('id', $folderId) ?? $folders->first();

        abort_unless($activeFolder, 422, 'No active Mining folders are configured.');
        // Folder summary counts
        $folderCounts = [];
        foreach ($folders as $f) {
            $fDocs = MiningDocument::where('mining_application_id', $application->id)
                ->where('folder_id', $f->id)
                ->get();
            $folderCounts[$f->id] = [
                'total' => $fDocs->count(),
                'uploaded' => $fDocs->whereIn('status', ['uploaded', 'validated', 'approved'])->count(),
            ];
        }

        // Active folder document checklist
        $documents = MiningDocument::with('documentField')
            ->where('mining_application_id', $application->id)
            ->where('folder_id', $activeFolder->id)
            ->orderBy('id')
            ->get()
            ->sortBy(fn ($d) => [$d->documentField?->sort_order ?? 999999, $d->id])
            ->values();

        $allApplications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with('customer')->orderBy('id', 'desc')->get();
        $totalAppDocs = MiningDocument::where('mining_application_id', $application->id)->count();
        $uploadedAppDocs = MiningDocument::where('mining_application_id', $application->id)
            ->whereIn('status', ['uploaded', 'validated', 'approved'])->count();

        return view('pages.mining-portal.document', compact(
            'application',
            'folders',
            'activeFolder',
            'folderCounts',
            'documents',
            'allApplications',
            'totalAppDocs',
            'uploadedAppDocs'
        ));
    }

    /**
     * Upload single document file against checklist item (AJAX & Form supported) with safe unlinking.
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
            'upload_token'          => 'required_without:file|nullable|string',
            'mining_application_id' => 'nullable|integer',
            'application_id'        => 'nullable|integer',
            'document_id'           => 'nullable|integer',
            'doc_id'                => 'nullable|integer',
            'field_id'              => 'nullable|integer',
            'document_field_id'     => 'nullable|integer',
            'folder_id'             => 'nullable|integer',
            'document_name'         => 'nullable|string|max:255',
            'doc_item'              => 'nullable',
        ]);

        $appId = $request->input('mining_application_id') ?: $request->input('application_id');
        $docId = $request->input('document_id') ?: $request->input('doc_id');
        $fieldId = $request->input('field_id') ?: $request->input('document_field_id');
        $folderId = $request->input('folder_id');
        $docNameInput = $request->input('document_name');
        $rawDocItem = $request->input('doc_item') ?? ($fieldId ?? $docId);

        $doc = null;
        if ($docId) {
            $doc = MiningDocument::find($docId);
        } elseif ($appId && $fieldId) {
            $doc = MiningDocument::where('mining_application_id', $appId)
                ->where('document_field_id', $fieldId)
                ->first();
        } elseif ($appId && $docNameInput) {
            // Custom document (no checklist field): exact name in the same folder only.
            // A LIKE match here could overwrite a different document's file.
            $doc = MiningDocument::where('mining_application_id', $appId)
                ->whereNull('document_field_id')
                ->where('document_name', $docNameInput)
                ->when($folderId, fn ($q) => $q->where('folder_id', $folderId))
                ->first();
        }

        $app = null;
        if ($appId) {
            $app = MiningApplication::find($appId);
        } elseif ($doc && $doc->mining_application_id) {
            $app = MiningApplication::find($doc->mining_application_id);
            $appId = $app?->id;
        }

        if ($app && $app->isChecklistLocked()) {
            $lockMsg = 'This Mining Plan is already ' . ($app->stage === '6.4' ? 'completed (Stage 6.4)' : 'approved (Stage ' . ($app->stage ?: '6.3') . ')') . '; documents are locked.';
            if ($request->filled('_form_redirect') || (!$request->expectsJson() && !$request->ajax())) {
                return back()->with('error', $lockMsg);
            }
            return response()->json(['status' => 0, 'success' => false, 'message' => $lockMsg], 422);
        }

        if ($doc) {
            abort_if($appId && (int) $doc->mining_application_id !== (int) $appId, 404);
            $folderId = $doc->folder_id;
        } else {
            if ($fieldId) {
                $field = DocumentField::where('status', 1)->findOrFail($fieldId);
                $folderId = $field->folder_id;
            }
            $folderId = Folder::uploadId('mining', $folderId);
        }

        $appNo = $app ? $app->application_no : 'DRAFT_' . time();
        $subDir = 'uploads/mining/' . $appNo;
        $destPath = public_path($subDir);
        File::ensureDirectoryExists($destPath, 0777, true);

        $oldFilePath = $doc?->file_path;
        $sessionDocs = session('mining_wizard.uploaded_docs', []);
        $docItemKey = $rawDocItem !== null && $rawDocItem !== '' ? (string)$rawDocItem : ($docNameInput ?? ('field_' . $fieldId));
        if (!$oldFilePath && isset($sessionDocs[$docItemKey]['file_path'])) {
            $oldFilePath = $sessionDocs[$docItemKey]['file_path'];
        }

        // Handle Chunked Upload Token
        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', auth()->id())->firstOrFail();
            $appId = $appId ?? $upload->reference_id;

            if (!$upload->isAssembled()) {
                $assembly = app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'mining', $appId);
                $filePath = $assembly['file_path'];
            } else {
                $filePath = $upload->file_path;
            }
            // the chunked upload is now attached to the document: close it (was left "processing")
            $upload->update(['target_module' => 'mining', 'reference_id' => $appId, 'status' => 'completed']);

            // Unlink old file if different
            if ($oldFilePath && $oldFilePath !== $filePath) {
                if (file_exists(public_path($oldFilePath))) @unlink(public_path($oldFilePath));
                if (file_exists(public_path('storage/' . $oldFilePath))) @unlink(public_path('storage/' . $oldFilePath));
                if (file_exists(storage_path('app/public/' . $oldFilePath))) @unlink(storage_path('app/public/' . $oldFilePath));
            }

            $fileName = substr((string)($upload->original_name ?? $upload->file_name), 0, 255);
            $fileSize = $upload->total_size;
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $isZip = in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'], true);
            $formattedSize = $fileSize >= 1048576 ? round($fileSize / 1048576, 2) . ' MB' : round($fileSize / 1024, 1) . ' KB';

            $docName = $this->resolveUploadDocumentName(
                $doc,
                $fieldId,
                $docNameInput,
                $upload->metadata['document_name'] ?? $fileName
            );

            if ($doc) {
                $doc->update([
                    'document_name' => $docName,
                    'file_name'   => $fileName,
                    'file_path'   => $filePath,
                    'file_type'   => $ext,
                    'file_size'   => $fileSize,
                    'status'      => 'uploaded',
                    'uploaded_by' => Auth::id(),
                    'uploaded_at' => now(),
                ]);
            } elseif ($app) {
                $doc = MiningDocument::create([
                    'mining_application_id' => $app->id,
                    'folder_id'             => $folderId,
                    'document_field_id'     => $fieldId,
                    'document_name'         => $docName,
                    'file_name'             => $fileName,
                    'file_path'             => $filePath,
                    'file_type'             => $ext,
                    'file_size'             => $fileSize,
                    'status'                => 'uploaded',
                    'uploaded_by'           => Auth::id(),
                    'uploaded_at'           => now(),
                ]);
            }

            $sessionDocs[$docItemKey] = [
                'doc_item'        => $docItemKey,
                'doc_id'          => $doc?->id,
                'field_id'        => $fieldId,
                'folder_id'       => $folderId,
                'document_name'   => $docName,
                'file_name'       => $fileName,
                'file_path'       => $filePath,
                'file_url'        => asset($filePath),
                'file_size'       => $formattedSize,
                'file_size_bytes' => $fileSize,
                'is_zip'          => $isZip,
                'uploaded_at'     => now()->toDateTimeString(),
            ];
            session(['mining_wizard.uploaded_docs' => $sessionDocs]);

            if ($request->filled('_form_redirect') || (!$request->expectsJson() && !$request->ajax())) {
                return back()->with('success', 'Document "' . $docName . '" uploaded successfully!');
            }

            return response()->json([
                'status'        => 1,
                'success'       => true,
                'message'       => $fileName . ' uploaded & saved successfully',
                'doc_id'        => $doc?->id,
                'doc_item'      => $docItemKey,
                'field_id'      => $fieldId,
                'folder_id'     => $folderId,
                'document_name' => $docName,
                'file_name'     => $fileName,
                'file_path'     => $filePath,
                'file_url'      => asset($filePath),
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
        $formattedSize = $fileSize >= 1048576 ? round($fileSize / 1048576, 2) . ' MB' : round($fileSize / 1024, 1) . ' KB';

        $docName = $this->resolveUploadDocumentName($doc, $fieldId, $docNameInput, $origName);

        $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
        $file->move($destPath, $safeName);
        $relPath = $subDir . '/' . $safeName;

        // Unlink old file if different
        if ($oldFilePath && $oldFilePath !== $relPath) {
            if (file_exists(public_path($oldFilePath))) @unlink(public_path($oldFilePath));
            if (file_exists(public_path('storage/' . $oldFilePath))) @unlink(public_path('storage/' . $oldFilePath));
            if (file_exists(storage_path('app/public/' . $oldFilePath))) @unlink(storage_path('app/public/' . $oldFilePath));
        }

        if ($doc) {
            $doc->update([
                'document_name' => $docName,
                'file_name'     => $origName,
                'file_path'     => $relPath,
                'file_type'     => $ext,
                'file_size'     => $fileSize,
                'status'        => 'uploaded',
                'uploaded_by'   => Auth::id(),
                'uploaded_at'   => now(),
            ]);
        } elseif ($app) {
            $doc = MiningDocument::create([
                'mining_application_id' => $app->id,
                'folder_id'             => $folderId,
                'document_field_id'     => $fieldId,
                'document_name'         => $docName,
                'file_name'             => $origName,
                'file_path'             => $relPath,
                'file_type'             => $ext,
                'file_size'             => $fileSize,
                'status'                => 'uploaded',
                'uploaded_by'           => Auth::id(),
                'uploaded_at'           => now(),
            ]);
        }

        $sessionDocs[$docItemKey] = [
            'doc_item'        => $docItemKey,
            'doc_id'          => $doc?->id,
            'field_id'        => $fieldId,
            'folder_id'       => $folderId,
            'document_name'   => $docName,
            'file_name'       => $origName,
            'file_path'       => $relPath,
            'file_url'        => asset($relPath),
            'file_size'       => $formattedSize,
            'file_size_bytes' => $fileSize,
            'is_zip'          => $isZip,
            'uploaded_at'     => now()->toDateTimeString(),
        ];
        session(['mining_wizard.uploaded_docs' => $sessionDocs]);

        if ($request->filled('_form_redirect') || (!$request->expectsJson() && !$request->ajax())) {
            return back()->with('success', 'Document "' . $docName . '" uploaded successfully!');
        }

        return response()->json([
            'status'        => 1,
            'success'       => true,
            'message'       => $origName . ' uploaded & saved successfully',
            'doc_id'        => $doc?->id,
            'doc_item'      => $docItemKey,
            'field_id'      => $fieldId,
            'folder_id'     => $folderId,
            'document_name' => $docName,
            'file_name'     => $origName,
            'file_path'     => $relPath,
            'file_url'      => asset($relPath),
            'file_size'     => $formattedSize,
            'is_zip'        => $isZip,
        ]);
    }

    /**
     * Resolve authoritative checklist/document title on upload so raw filenames never overwrite checklist names.
     */
    protected function resolveUploadDocumentName(?MiningDocument $doc, $fieldId, ?string $docNameInput, string $fallback): string
    {
        if (!empty(trim((string) $docNameInput))) {
            return trim((string) $docNameInput);
        }

        if ($doc && !MiningDocument::isFilenameLike($doc->document_name, $doc->file_name)) {
            return $doc->document_name;
        }

        if ($doc && $doc->document_field_id && $doc->documentField && !empty($doc->documentField->name)) {
            return $doc->documentField->name;
        }

        $resolvedFieldId = $fieldId ?: $doc?->document_field_id;
        if ($resolvedFieldId) {
            $fieldName = DocumentField::whereKey($resolvedFieldId)->value('name');
            if (!empty($fieldName)) {
                return $fieldName;
            }
        }

        return $fallback;
    }

    /**
     * Remove single document file (AJAX & Form supported) with safe unlinking.
     */
    public function removeDocument(Request $request)
    {
        $appId = $request->input('mining_application_id') ?: $request->input('application_id');
        $docId = $request->input('document_id') ?: $request->input('doc_id');
        $fieldId = $request->input('field_id') ?: $request->input('document_field_id');
        $docNameInput = $request->input('document_name');
        $rawDocItem = $request->input('doc_item') ?? ($fieldId ?? $docId);

        $doc = null;
        if ($docId) {
            $doc = MiningDocument::find($docId);
        } elseif ($appId && $fieldId) {
            $doc = MiningDocument::where('mining_application_id', $appId)
                ->where('document_field_id', $fieldId)
                ->first();
        } elseif ($appId && $docNameInput) {
            $doc = MiningDocument::where('mining_application_id', $appId)
                ->where('document_name', $docNameInput)
                ->first();
        }

        $lockApp = $doc?->miningApplication ?? ($appId ? MiningApplication::find($appId) : null);
        if ($lockApp && $lockApp->isChecklistLocked()) {
            $lockMsg = 'This Mining Plan is already approved/completed; documents cannot be removed.';
            if ($request->filled('_form_redirect') || (!$request->expectsJson() && !$request->ajax())) {
                return back()->with('error', $lockMsg);
            }
            return response()->json(['status' => 0, 'success' => false, 'message' => $lockMsg], 422);
        }

        if ($doc) {
            $path = $doc->file_path;
            if ($path) {
                if (file_exists(public_path($path))) @unlink(public_path($path));
                if (file_exists(public_path('storage/' . $path))) @unlink(public_path('storage/' . $path));
                if (file_exists(storage_path('app/public/' . $path))) @unlink(storage_path('app/public/' . $path));
            }

            if ($request->boolean('delete_record') && empty($doc->document_field_id)) {
                // Wizard custom row removed: drop the record, not just the file
                $doc->delete();
            } else {
                $doc->update([
                    'file_name'   => null,
                    'file_path'   => null,
                    'file_type'   => null,
                    'file_size'   => null,
                    'status'      => 'pending',
                    'uploaded_by' => null,
                    'uploaded_at' => null,
                ]);
            }
        }

        // Clean session draft
        $sessionDocs = session('mining_wizard.uploaded_docs', []);
        $docItemKey = $rawDocItem !== null && $rawDocItem !== '' ? (string)$rawDocItem : ($docNameInput ?? ('field_' . $fieldId));
        if (isset($sessionDocs[$docItemKey])) {
            $draftPath = $sessionDocs[$docItemKey]['file_path'] ?? null;
            if ($draftPath) {
                if (file_exists(public_path($draftPath))) @unlink(public_path($draftPath));
                if (file_exists(public_path('storage/' . $draftPath))) @unlink(public_path('storage/' . $draftPath));
                if (file_exists(storage_path('app/public/' . $draftPath))) @unlink(storage_path('app/public/' . $draftPath));
            }
            unset($sessionDocs[$docItemKey]);
            session(['mining_wizard.uploaded_docs' => $sessionDocs]);
        }

        if ($request->filled('_form_redirect') || (!$request->expectsJson() && !$request->ajax())) {
            return back()->with('success', 'Document removed successfully.');
        }

        return response()->json([
            'status'   => 1,
            'success'  => true,
            'message'  => 'Document removed successfully.',
            'doc_id'   => $doc?->id,
            'doc_item' => $docItemKey,
            'field_id' => $fieldId,
        ]);
    }

    /**
     * 3. Process Flow - Table List (when no ?id=) OR Full Stage Workflow (when ?id=X)
     */
    public function Process(Request $request)
    {
        $appId = $request->query('id');

        // If specific ID is provided -> Show Full Process Workflow & Validation Loop
        if ($appId) {
            $application = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with([
                'customer', 'district', 'mineral', 'minerals', 'planType', 'natureOfWork',
                'documents.documentField', 'documents.folder',
                'leaseApplication.documents', 'leaseApplication.category', 'leaseApplication.surveyNumbers'
            ])->find($appId);
            
            if (!$application) {
                return redirect()->route('process')->with('error', 'The requested application was not found.');
            }

            $documents = $application->documents
                ->sortBy(fn ($d) => [$d->folder?->sort_order ?? 999999, $d->documentField?->sort_order ?? 999999, $d->id])
                ->values();
            $application->setRelation('documents', $documents);

            $validatedCount = $documents->where('status', 'validated')->count();
            $rejectedCount = $documents->where('status', 'revision_required')->count();
            $uploadedCount = $documents->where('status', 'uploaded')->count();
            $pendingCount = $documents->where('status', 'pending')->count();

            // Also load all applications for quick-switch dropdown
            $allApplications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'natureOfWork'])->latest()->get();

            // Unified Lifecycle Activity Logs (Lease + Mining)
            $leaseId = $application->lease_application_id;
            $activityLogs = \App\Models\ActivityLog::where(function($q) use ($application, $leaseId) {
                $q->where(function($sub) use ($application) {
                    $sub->where('loggable_type', 'mining_application')
                        ->where('loggable_id', $application->id);
                });
                if ($leaseId) {
                    $q->orWhere(function($sub) use ($leaseId) {
                        $sub->where('loggable_type', 'lease_application')
                            ->where('loggable_id', $leaseId);
                    });
                }
            })
            ->orderByDesc('created_at')
            ->get();

            return view('pages.mining-portal.process', compact(
                'application',
                'documents',
                'validatedCount',
                'rejectedCount',
                'uploadedCount',
                'pendingCount',
                'allApplications',
                'activityLogs'
            ));
        }

        // When NO ID is provided -> Show Table of All Applications with Stage & Validation Queue
        $applications = \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->with(['customer', 'district', 'mineral', 'minerals', 'planType', 'natureOfWork', 'documents', 'leaseApplication'])
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->count(),
            'stage_61' => \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->where('stage', '6.1')->count(),
            'stage_62' => \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->where('stage', '6.2')->count(),
            'stage_advanced' => \App\Support\BranchRead::query(MiningApplication::class, 'mining.view')->where('stage', '>=', '6.3')->count(),
        ];

        return view('pages.mining-portal.process', compact('applications', 'stats'));
    }

    /**
     * Review / Validate individual document (Validation Loop)
     */
    /**
     * Folder Dossier: switch one checklist document between Mandatory and Optional.
     */
    public function setDocumentRequirement(Request $request, $id)
    {
        $doc = MiningDocument::with('miningApplication')->findOrFail($id);
        if ($doc->miningApplication && $doc->miningApplication->isChecklistLocked()) {
            return response()->json([
                'status'  => 0,
                'message' => 'This Mining Plan is already approved/completed; requirements are locked.',
            ], 422);
        }
        $data = $request->validate([
            'requirement' => 'required|in:mandatory,optional',
        ]);
        $isMandatory = $data['requirement'] === 'mandatory';
        $doc->update(['is_mandatory' => $isMandatory]);

        $docTitle = $doc->display_title;
        $this->logMiningActivity(
            $doc->mining_application_id,
            'document_requirement_changed',
            "Document '{$docTitle}' marked " . ($isMandatory ? 'Mandatory' : 'Optional') . '.'
        );

        return response()->json([
            'status'       => 1,
            'is_mandatory' => $isMandatory,
            'message'      => "'{$docTitle}' is now " . ($isMandatory ? 'Mandatory' : 'Optional') . '.',
        ]);
    }

    public function validateDocument(Request $request, $id)
    {
        $doc = MiningDocument::with('documentField')->findOrFail($id);
        $app = MiningApplication::find($doc->mining_application_id);
        $hasLeftoverUploaded = ($doc->status === 'uploaded' && filled($doc->file_path));
        if ($app && $app->isChecklistLocked() && !$hasLeftoverUploaded) {
            return back()->with('error', 'This application is already approved; its documents can no longer be validated or flagged.');
        }
        $action = $request->input('action');
        $reviewNote = $request->input('review_note');
        $docTitle = $doc->display_title;

        if ($action === 'pass') {
            $doc->update([
                'status' => 'validated',
                'review_note' => $reviewNote ?? 'Document validated and verified by Mines Department.',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
            $msg = 'Document "' . $docTitle . '" passed validation.';
        } else {
            $doc->update([
                'status' => 'revision_required',
                'review_note' => $reviewNote ?? 'Correction required: Resubmit correct document.',
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);
            $msg = 'Document "' . $docTitle . '" flagged for correction.';
        }

        return back()->with('success', $msg);
    }

    /**
     * Advance stage (6.1 -> 6.2 -> 6.3 -> 6.4). 6.4 is the final stage.
     */
    public function advanceStage(Request $request, $id)
    {
        $app = MiningApplication::with('documents')->findOrFail($id);
        $request->validate([
            'stage' => 'required|in:6.1,6.2,6.3,6.4',
        ]);
        $targetStage = $request->input('stage');

        // Moving a completed (approved / 6.4) plan back to an earlier stage reopens it: Super Admin only.
        // Forward moves (6.3 -> 6.4, report generation) stay open to staff.
        if ($app->isCompleted() && (float) $targetStage < (float) ($app->stage ?: '6.3')) {
            \App\Support\CompletedEdit::guard(true, route('projectfolder'));
        }

        // Approve (6.3) and every later stage need all checklist documents
        // validated; the page hides those buttons otherwise, the server checks too.
        if (in_array($targetStage, ['6.3', '6.4'], true) && !$this->allDocumentsValidated($app)) {
            $missing = $app->missingMandatoryDocuments();
            $msg = $missing->isNotEmpty()
                ? 'Upload the mandatory document(s) first: ' . $missing->map->display_title->take(5)->implode(', ') . ($missing->count() > 5 ? ' and ' . ($missing->count() - 5) . ' more' : '') . '.'
                : 'Validate every uploaded document (and clear flagged ones) before Stage ' . $targetStage . '.';
            return back()->with('error', $msg);
        }

        $statusMap = [
            '6.1' => 'draft',
            '6.2' => 'scrutiny',
            '6.3' => 'approved',
            '6.4' => 'approved',
        ];

        $fromStage = $app->stage;
        $app->update([
            'stage' => $targetStage,
            'status' => $statusMap[$targetStage],
        ]);

        $this->logMiningActivity($app->id, 'stage_changed', 'Stage changed from ' . ($fromStage ?: '-') . ' to ' . $targetStage . '.');

        return back()->with('success', 'Application stage updated to ' . $targetStage . '.');
    }

    /**
     * Replace the mining application's handling team with the submitted rows
     * (rows without a name are skipped).
     */
    private function syncMiningHandlers(MiningApplication $miningApp, $handlers): void
    {
        if (!is_array($handlers)) return;
        ApplicationHandler::where('application_type', 'mining')->where('application_id', $miningApp->id)->delete();
        $order = 0;
        foreach ($handlers as $h) {
            $name = trim((string) ($h['name'] ?? ''));
            if ($name === '') continue;
            ApplicationHandler::create([
                'application_type' => 'mining',
                'application_id'   => $miningApp->id,
                'handlerable_type' => MiningApplication::class,
                'handlerable_id'   => $miningApp->id,
                'name'             => $name,
                'role'             => trim((string) ($h['role'] ?? '')),
                'notes'            => trim((string) ($h['notes'] ?? '')),
                'sort_order'       => $order++,
            ]);
        }
    }

    private function allDocumentsValidated(MiningApplication $app): bool
    {
        return $app->isReadyForApproval();
    }

    /**
     * Save the wizard's per-document Mandatory / Optional choice
     * (doc_requirements[field_id] = mandatory|optional) on this application's rows.
     */
    private function applyDocRequirements(MiningApplication $miningApp, $reqs): void
    {
        if (!is_array($reqs)) return;
        foreach ($reqs as $fieldId => $val) {
            if (!in_array($val, ['mandatory', 'optional'], true)) continue;
            MiningDocument::where('mining_application_id', $miningApp->id)
                ->where('document_field_id', (int) $fieldId)
                ->update(['is_mandatory' => $val === 'mandatory']);
        }
    }

    private function logMiningActivity(int $miningId, string $action, string $description): void
    {
        try {
            ActivityLog::create([
                'user_id'       => Auth::id(),
                'action'        => $action,
                'description'   => $description,
                'loggable_type' => 'mining_application',
                'loggable_id'   => $miningId,
                'ip_address'    => request()->ip(),
                'user_agent'    => request()->userAgent(),
                'created_at'    => now(),
            ]);
        } catch (\Exception $e) {
            \Log::warning('Mining activity log failed: ' . $e->getMessage());
        }
    }

    /**
     * Helper: Concurrency-safe atomic application number & Common ID generator for Mining Applications
     * Returns: [$applicationNo, $commonId]
     */
    /**
     * Resolve the master project that owns this mining plan's GTMS ID.
     * Order: linked lease's master -> existing master named in the request -> new standalone master.
     * With $allowCreate = false (drafts) no new pipeline entry is created and null may be returned.
     */
    /**
     * Upper/lower-case identity fields so the format rules match what users type.
     */
    private function normalizeIdentityInput(Request $request): void
    {
        $request->merge(array_filter([
            'pan'      => $request->filled('pan') ? strtoupper(trim($request->input('pan'))) : null,
            'gstin'    => $request->filled('gstin') ? strtoupper(trim($request->input('gstin'))) : null,
            'mimas_no' => $request->filled('mimas_no') ? strtoupper(trim($request->input('mimas_no'))) : null,
            'email'    => $request->filled('email') ? trim($request->input('email')) : null,
            // Same XXXX-XXXX-XXXX form Lease and Customers store, so lookups
            // match and the unique index sees one value per person.
            'aadhaar_no' => $request->filled('aadhaar_no') ? $this->formatAadhaar($request->input('aadhaar_no')) : null,
        ], fn ($v) => $v !== null));
    }

    /**
     * 12-digit Aadhaar as XXXX-XXXX-XXXX; any other input is returned trimmed
     * so the format rule can reject it.
     */
    private function formatAadhaar(?string $value): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $value);
        if (strlen($digits) !== 12) {
            return trim((string) $value);
        }
        return substr($digits, 0, 4) . '-' . substr($digits, 4, 4) . '-' . substr($digits, 8, 4);
    }

    /**
     * Format rules for applicant identity fields (same as Customers / Lease).
     * $requireCore: client name, company and mobile are mandatory (final submit
     * with a new customer); autosave validates formats only when present.
     */
    private function identityFormatRules(bool $requireCore): array
    {
        $req = $requireCore ? 'required' : 'nullable';
        return [
            'client_name'              => [$req, 'string', 'min:2', 'max:100', "regex:/^[A-Za-z][A-Za-z .'\-]*$/"],
            'company_name'             => [$req, 'string', 'max:255'],
            'secondary_contact_person' => ['nullable', 'string', 'max:100'],
            'mobile_num'               => [$req, 'regex:/^[6-9][0-9]{9}$/'],
            'secondary_mobile_num'     => ['nullable', 'regex:/^[6-9][0-9]{9}$/', 'different:mobile_num'],
            'email'                    => ['nullable', 'email', 'max:255'],
            'pan'                      => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'],
            'aadhaar_no'               => ['nullable', 'regex:/^[2-9][0-9]{3}[ -]?[0-9]{4}[ -]?[0-9]{4}$/'],
            'gstin'                    => ['nullable', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/'],
            'address'                  => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * Payment fields for a mining application, same rules as Lease Step 7:
     * Free (fee waived) stores value = paid = pending = 0 and keeps the quoted
     * value in waived_amount with a mandatory reason, so Accounts dues, ledgers
     * and invoices show nothing to collect.
     *
     * @return array{0: float, 1: float, 2: float, 3: string, 4: array} [value, paid, pending, status, waiver columns]
     */
    private function miningPaymentFields(Request $request, ?MiningApplication $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        // Receipts issued in Accounts: the paid amount is fixed and the fee cannot be made Free
        if ($existing && ($request->has('paid_amount') || $status === 'free')) {
            \App\Support\ReceiptLock::assert('mining', $existing->id, $status, (float) $request->input('paid_amount', 0), (float) ($existing->paid_amount ?? 0));
        }
        static $hasWaiverCols = null;
        $hasWaiverCols ??= \Illuminate\Support\Facades\Schema::hasColumn('mining_applications', 'waived_amount');
        if (!$hasWaiverCols) {
            // Migration 2026_11_14_000003 not run yet: "free" cannot be stored
            if ($status === 'free') {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'payment_status' => 'The Free option needs a database update (run php artisan migrate).',
                ]);
            }
            $value = (float) $request->input('product_value', 0);
            $paid = (float) $request->input('paid_amount', 0);
            $pending = max(0, $value - $paid);
            return [$value, $paid, $pending, $status ?: ($paid <= 0 ? 'pending' : ($pending <= 0 ? 'paid' : 'partial')), []];
        }
        if ($status === 'free') {
            $wasFree = $existing && $existing->payment_status === 'free';
            return [0.0, 0.0, 0.0, 'free', [
                'waived_amount' => (float) $request->input('product_value', 0),
                'waiver_reason' => trim((string) $request->input('waiver_reason')),
                // keep the original waiver author/date unless it is newly waived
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

    private function paymentRules(): array
    {
        return [
            'product_value'  => 'nullable|numeric|min:0',
            'paid_amount'    => 'nullable|numeric|min:0',
            'payment_status' => 'nullable|in:pending,partial,paid,free',
            'waiver_reason'  => 'required_if:payment_status,free|nullable|string|min:5|max:1000',
            'payment_remark' => 'nullable|string|max:1000',
        ];
    }

    private function identityFormatMessages(): array
    {
        return [
            'client_name.regex'          => 'Client name may contain letters, spaces, dots and hyphens only.',
            'mobile_num.regex'           => 'Mobile number must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_mobile_num.regex' => 'Secondary mobile number must be 10 digits and start with 6, 7, 8 or 9.',
            'secondary_mobile_num.different' => 'Secondary mobile number must be different from the primary number.',
            'pan.regex'                  => 'PAN must be 5 letters, 4 numbers and 1 letter (e.g. ABCDE1234F).',
            'aadhaar_no.regex'           => 'Aadhaar must be 12 digits (e.g. 9876-5432-1012).',
            'gstin.regex'                => 'GSTIN must be a valid 15-character number (e.g. 33ABCDE1234F1Z5).',
            'waiver_reason.required_if'  => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'          => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'         => 'Remark may not be longer than 1000 characters.',
            'area_extent_ha.regex'       => 'Area must be numbers separated by dots, e.g. 2.45 (hectares) or 19.00.4 (patta).',
        ];
    }

    private function resolveMasterProject(Request $request, bool $allowCreate, $customerId = null, $leaseId = null): ?\App\Models\MasterProject
    {
        $pipeline = app(\App\Services\MasterPipelineService::class);

        $leaseId = $leaseId ?: $request->input('lease_application_id');
        if ($leaseId && ($lease = \App\Models\LeaseApplication::find($leaseId))) {
            return $pipeline->createOrGetMasterProject($lease, Auth::user());
        }

        $requested = $request->input('common_id');
        if ($requested && ($existing = \App\Models\MasterProject::where('master_application_id', $requested)->first())) {
            return $existing;
        }

        if (!$allowCreate) {
            return null;
        }

        return $pipeline->createStandaloneMasterProject([
            'customer_id' => $customerId ?: null,
            'branch_id'   => Auth::user()->branch_id ?? null,
            'district_id' => $request->input('district_id') ?: null,
            'taluk'       => $request->input('taluk'),
            'village'     => $request->input('village'),
        ], 'mining', Auth::user());
    }

    private function generateMiningAppNumber(): array
    {
        $year = date('Y');
        $prefix = "MP-{$year}-";

        // Query both MP- and legacy MDG- to find the true max sequence number for this year with row locking
        $maxApp = DB::table('mining_applications')
            ->where(function($q) use ($year) {
                $q->where('application_no', 'like', "MP-{$year}-%")
                  ->orWhere('application_no', 'like', "MDG-{$year}-%");
            })
            // Soft-deleted rows still hold their number in the UNIQUE index,
            // so they must count too (otherwise a deleted MP-..-0001 is reused -> 500).
            ->orderByRaw("CAST(SUBSTRING_INDEX(application_no, '-', -1) AS UNSIGNED) DESC")
            ->lockForUpdate()
            ->first();

        $nextSeq = 1;
        if ($maxApp && preg_match('/-(\d+)(?:-[A-Za-z]+)?$/', $maxApp->application_no, $matches)) {
            $nextSeq = (int)$matches[1] + 1;
        }

        $formattedSeq = str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
        $appNo = $prefix . $formattedSeq;
        $commonId = "GTMS-{$year}-{$formattedSeq}";

        return [$appNo, $commonId];
    }

    /**
     * Move a completed Mining Plan (Stage 6.4) to Environment Clearance -
     * same flow as Lease -> Mining: gated on the final stage, one EC record per
     * mining plan (idempotent), same Common ID, validated files carried over.
     * The EC record starts as a DRAFT with no category; the user resumes it from
     * /eviron and picks B1 / B2 in the EC wizard (see EnverionsoneController@store).
     */
    public function moveToEnvironment(Request $request, $id)
    {
        $mining = MiningApplication::with(['customer', 'district', 'documents', 'leaseApplication'])->findOrFail($id);
        $wantsJson = $request->ajax() || $request->wantsJson();

        // Only a Mining Plan (2.1) continues to Environment Clearance
        if (!$mining->canMoveToEnvironment()) {
            $msg = 'Only a Mining Plan (2.1) can be moved to Environment Clearance. This work type ends at Mining.';
            if ($wantsJson) {
                return response()->json(['status' => 0, 'gate' => 'nature_of_work', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        // Idempotency: one Environment record per mining plan
        $existingEnv = EnvironmentProject::where('mining_application_id', $mining->id)->first();
        if ($existingEnv) {
            $msg = "This Mining Plan is already linked to Environment Clearance {$existingEnv->project_code}.";
            $url = $existingEnv->is_intake_draft ? route('eviron.create', ['resume' => $existingEnv->id]) : route('eviron.show', $existingEnv->id);
            if ($wantsJson) {
                return response()->json([
                    'status'        => 1,
                    'already_moved' => true,
                    'message'       => $msg,
                    'project_code'  => $existingEnv->project_code,
                    'common_id'     => $existingEnv->common_id ?: $mining->common_id,
                    'redirect'      => $url,
                ]);
            }
            return redirect($url)->with('info', $msg);
        }

        // Gate: like Lease (approved before moving), the mining plan must be
        // complete - Stage 6.4 reached and its documents in order.
        if ((string) $mining->stage !== '6.4' || !$this->allDocumentsValidated($mining)) {
            $msg = 'Complete Stage 6.4 (Final MIMAS Upload & Reports) before moving this Mining Plan to Environment Clearance.';
            if ($wantsJson) {
                return response()->json(['status' => 0, 'gate' => 'stage', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        [$envProject, $clonedCount] = DB::transaction(function () use ($mining) {
            // Draft code; the final ENV-B1/B2-YYYY-NNNN code is given when the
            // user completes the EC wizard and picks the category.
            $year   = date('Y');
            $prefix = "ENV-DRAFT-{$year}-";
            $last = EnvironmentProject::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->withTrashed()
                ->where('project_code', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByRaw("CAST(SUBSTRING_INDEX(project_code, '-', -1) AS UNSIGNED) DESC")
                ->first();
            $seq = $last ? (int) substr($last->project_code, strrpos($last->project_code, '-') + 1) + 1 : 1;
            do {
                $code = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (EnvironmentProject::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->withTrashed()->where('project_code', $code)->exists());

            $cust = $mining->customer;
            $location = trim(implode(', ', array_filter([$mining->village, $mining->taluk])));
            if (mb_strlen($location) > 255) {
                $location = mb_substr($location, 0, 255);
            }
            $envProject = EnvironmentProject::create([
                'project_code'             => $code,
                'common_id'                => $mining->common_id,
                'master_project_id'        => $mining->master_project_id,
                'customer_id'              => $mining->customer_id,
                'mining_application_id'    => $mining->id,
                'lease_application_id'     => $mining->lease_application_id,
                'category'                 => null,
                'sub_category'             => null,
                'project_name'             => $cust?->company_name ?: (($cust?->customer_name ?? 'Mining Plan') . ' Environment Project'),
                'district_id'              => $mining->district_id,
                'location'                 => $location ?: null,
                'taluk'                    => $mining->taluk ?: null,
                'village'                  => $mining->village ?: null,
                'survey_numbers'           => $mining->survey_numbers_text ?: null,
                'area_extent_ha'           => $mining->area_extent_ha ?: null,
                'mineral_id'               => $mining->mineral_id ?: null,
                'other_mineral_name'       => $mining->other_mineral_name ?: null,
                'lease_tenure_value'       => $mining->validity_years ?: null,
                'lease_tenure_unit'        => $mining->validity_years ? ($mining->validity_unit ?: 'years') : null,
                'approved_mining_plan_no'  => $mining->approval_order_no ?: null,
                'go_number'                => $mining->leaseApplication?->go_number ?: null,
                'contact_name'             => $cust?->customer_name,
                'secondary_contact_person' => $cust?->secondary_contact_person,
                'contact_phone'            => $cust?->mobile_num,
                'secondary_phone'          => $cust?->secondary_mobile_num,
                'contact_email'            => $cust?->email,
                'parivesh_email'           => $cust?->parivesh_email,
                'parivesh_password'        => $cust?->parivesh_password,
                'email_password'           => $cust?->email_password,
                'product_value'            => 0,
                'paid_amount'              => 0,
                'pending_amount'           => 0,
                'payment_status'           => 'pending',
                'status'                   => 'draft',
                'branch_id'                => $mining->branch_id ?? (Auth::user()->branch_id ?? 1),
                'created_by'               => Auth::id(),
            ]);

            // Carry over the validated mining files into the EC "Documents" folder;
            // they are moved to the right folder once the category is chosen.
            $holdFolder = Folder::activeFor('environment')
                ->where('name', 'Documents')->first()
                ?? Folder::activeFor('environment')->orderBy('sort_order')->first();

            $cloned = 0;
            // Same storage method as Lease / Mining: public/uploads/<module>/<code>/
            $destDir = EnvironmentDocument::uploadDir($code);
            if (!is_dir(public_path($destDir))) {
                @mkdir(public_path($destDir), 0775, true);
            }
            foreach ($mining->documents as $mDoc) {
                if (!$holdFolder || $mDoc->status !== 'validated' || !$mDoc->file_path || !file_exists(public_path($mDoc->file_path))) {
                    continue;
                }
                $src  = public_path($mDoc->file_path);
                $dest = $destDir . '/mining_' . $mDoc->id . '_' . basename($src);
                if (!@copy($src, public_path($dest))) {
                    continue;
                }

                EnvironmentDocument::create([
                    'environment_project_id' => $envProject->id,
                    'folder_id'              => $holdFolder->id,
                    'document_field_id'      => null,
                    'document_name'          => $mDoc->document_name . ' (from Mining)',
                    'file_name'              => $mDoc->file_name ?: basename($src),
                    'file_path'              => $dest,
                    'file_type'              => $mDoc->file_type,
                    'file_size'              => filesize(public_path($dest)),
                    'status'                 => 'uploaded',
                    'uploaded_by'            => Auth::id(),
                    'uploaded_at'            => now(),
                ]);
                $cloned++;
            }

            ActivityLog::create([
                'loggable_type' => EnvironmentProject::class,
                'loggable_id'   => $envProject->id,
                'user_id'       => Auth::id(),
                'action'        => 'project_created',
                'description'   => "Environment Clearance draft {$code} created from Mining Plan {$mining->application_no}. {$cloned} validated document(s) carried over. Category (B1/B2) to be selected on resume.",
                'created_at'    => now(),
            ]);

            return [$envProject, $cloned];
        });

        $this->logMiningActivity(
            $mining->id,
            'moved_to_environment',
            "Promoted to Environment Clearance draft {$envProject->project_code} under Common Tracking ID: " . ($mining->common_id ?: '-') . ". {$clonedCount} validated document(s) carried over."
        );

        // Keep the master pipeline in step with this module move.
        try {
            app(\App\Services\MasterPipelineService::class)->syncModuleMove($mining->master_project_id, 'environment', $envProject, Auth::user());
        } catch (\Throwable $e) {
            \Log::warning('Master pipeline sync failed (mining -> environment): ' . $e->getMessage());
        }

        $successMsg = "Mining Plan moved to Environment Clearance as draft {$envProject->project_code}. {$clonedCount} document(s) carried over. Resume it in Environment Clearance to choose B1 / B2.";

        if ($wantsJson) {
            return response()->json([
                'status'       => 1,
                'message'      => $successMsg,
                'project_code' => $envProject->project_code,
                'common_id'    => $mining->common_id,
                'cloned_count' => $clonedCount,
                'redirect'     => route('eviron.create', ['resume' => $envProject->id]),
            ]);
        }

        return back()->with('success', $successMsg);
    }
}
