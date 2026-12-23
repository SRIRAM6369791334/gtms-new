<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\LeaseApplication;
use App\Models\MasterProject;
use App\Services\MasterPipelineService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MasterPipelineController extends Controller
{
    public function __construct(
        protected MasterPipelineService $pipelineService
    ) {}

    /**
     * Hide missing stages for this view without changing the stored workflow.
     */
    private function hideDeletedStages(MasterProject $master): array
    {
        $hidden = $visible = [];
        foreach (['lease'=>'leaseApplication','mining'=>'miningApplication','environment'=>'environmentProject',
            'ppt'=>'pptApplication','survey_dgps'=>'dgpsSurvey','survey_drone'=>'droneSurvey'] as $key=>$relation) {
            $field = \Illuminate\Support\Str::snake($relation).'_id';
            if ($master->$relation) $visible[] = $key;
            elseif ($master->$field) $hidden[] = $key;
        }
        if (in_array($master->current_stage,$hidden,true)) $master->current_stage = end($visible) ?: null;
        return $hidden;
    }

    public function index(Request $request): View
    {
        $branchId = $request->input('branch_id');
        $stage    = $request->input('stage');
        $status   = $request->input('status');
        $search   = trim((string) $request->input('search', ''));

        // Base KPI Query respecting active branch tenancy
        $kpiQuery = MasterProject::query()->visibleInPipeline();
        if (!empty($branchId)) {
            $kpiQuery->where('branch_id', $branchId);
        }

        $kpis = [
            'total_projects'          => (clone $kpiQuery)->count(),
            'active_pipeline'         => (clone $kpiQuery)->active()->count(),
            'in_progress'             => (clone $kpiQuery)->where('pipeline_status', 'in_progress')->count(),
            'returned_for_correction' => (clone $kpiQuery)->where('pipeline_status', 'returned_for_correction')->count(),
            'completed'               => (clone $kpiQuery)->where('pipeline_status', 'completed')->count(),
        ];

        // Filterable projects query with eager loaded relationships
        $query = MasterProject::visibleInPipeline()->with([
            'customer',
            'branch',
            'district',
            'leaseApplication',
            'dgpsSurvey',
            'droneSurvey',
            'miningApplication',
            'environmentProject',
            'pptApplication',
            'latestMovement',
        ]);

        if ($search !== '') {
            $query->search($search);
        }

        if (!empty($stage)) {
            $query->stage($stage);
        }

        if (!empty($status)) {
            $query->where('pipeline_status', $status);
        }

        if (!empty($branchId)) {
            $query->where('branch_id', $branchId);
        }

        $projects = $query->orderBy('created_at', 'desc')->get();

        $projects->each(fn ($project) => $this->hideDeletedStages($project));
        $branches = Branch::orderBy('branch_name')->get();

        $stages = [
            'lease'        => 'Lease Application',
            'survey_dgps'  => 'DGPS Land Survey',
            'survey_drone' => 'Drone Survey',
            'mining'       => 'Mining Plan Preparation',
            'environment'  => 'Environmental Clearance',
            'ppt'          => 'SEAC PPT Presentation',
            'completed'    => 'Completed',
        ];

        $statuses = [
            'in_progress'             => 'In Progress',
            'returned_for_correction' => 'Returned for Correction',
            'under_scrutiny'          => 'Under Scrutiny',
            'completed'               => 'Completed',
        ];

        return view('pages.master_pipeline.index', compact(
            'projects',
            'kpis',
            'branches',
            'stages',
            'statuses',
            'branchId',
            'stage',
            'status',
            'search'
        ));
    }

    /**
     * Display the 360° Visual Master Project Timeline Dashboard.
     */
    public function timeline(int|string $id): View
    {
        $master = MasterProject::visibleInPipeline()->with([
            'customer',
            'branch',
            'district',
            'leaseApplication.documents.folder',
            'dgpsSurvey.documents.folder',
            'droneSurvey.documents.folder',
            'miningApplication.documents.folder',
            'environmentProject.documents.folder',
            'pptApplication.documents.folder',
            'movements.officer',
        ])->findOrFail($id);

        $hiddenStages = $this->hideDeletedStages($master);
        $timelineData = $this->pipelineService->getTimelineData($master);

        $ecCertificate = \App\Models\EcCertificate::where('status', '!=', 'draft')
            ->where(function ($w) use ($master) {
                $w->whereRaw('1=0');
                if ($master->environment_project_id) $w->orWhere('environment_project_id', $master->environment_project_id);
                if ($master->lease_application_id) {
                    $w->orWhere('lease_application_id', $master->lease_application_id);
                }
            })->latest('id')->first();
        $envP = $master->environmentProject;

        $departments = [
            'lease' => [
                'name'   => 'Lease Application',
                'code'   => 'LA',
                'model'  => $master->leaseApplication,
                'no'     => $master->leaseApplication?->application_no ?? ($master->lease_application_id ? 'LA-' . $master->lease_application_id : 'Pending'),
                'status' => $master->leaseApplication?->status ?? 'Not Initiated',
                'stage'  => 'lease',
                'url'    => $master->leaseApplication ? route('viewapplication', ['id' => $master->leaseApplication->id]) : null,
            ],
            'mining' => [
                'name'   => 'Mining Plan',
                'code'   => 'MP',
                'model'  => $master->miningApplication,
                'no'     => $master->miningApplication?->application_no ?? $master->miningApplication?->application_number ?? ($master->miningApplication ? 'MP-' . $master->miningApplication->id : 'Pending'),
                'status' => $master->miningApplication?->status ?? 'Not Initiated',
                'stage'  => 'mining',
                'url'    => $master->miningApplication ? route('projectfolder', ['id' => $master->miningApplication->id]) : null,
            ],
            'environment' => [
                'name'   => 'Environmental Clearance',
                'code'   => 'ENV',
                'model'  => $master->environmentProject,
                'no'     => $master->environmentProject?->project_code ?? ($master->environmentProject ? 'ENV-' . $master->environmentProject->id : 'Pending'),
                'status' => !$envP ? 'Not Initiated'
                    : ($envP->is_intake_draft ? 'Draft'
                    : ($ecCertificate ? 'EC Issued'
                    : ($envP->ppt_stage_1_id && $envP->status === 'validation' ? 'PPT / SEAC Appraisal'
                    : ($envP->ppt_stage_1_id && $envP->status === 'approved' ? 'SEAC Approved' : $envP->status)))),
                'stage'  => 'environment',
                'url'    => $master->environmentProject ? route('eviron.show', $master->environmentProject->id) : null,
            ],
            'ppt' => [
                'name'   => 'PPT Presentation',
                'code'   => 'PPT',
                'model'  => $master->pptApplication,
                'no'     => $master->pptApplication?->application_no ?? ($master->pptApplication ? 'PPT-' . $master->pptApplication->id : 'Pending'),
                'status' => $master->pptApplication?->status ?? 'Not Initiated',
                'stage'  => 'ppt',
                'url'    => $master->pptApplication ? route('ppt-department.show', $master->pptApplication->id) : null,
            ],
            'ec_certificate' => [
                'name'   => 'EC Certificate',
                'code'   => 'EC-CERT',
                'model'  => $ecCertificate,
                'no'     => $ecCertificate?->ec_ref_no ?? $ecCertificate?->parivesh_app_no ?? ($ecCertificate ? 'EC-' . $ecCertificate->id : 'Pending'),
                'status' => $ecCertificate?->status ?? 'Not Initiated',
                'stage'  => 'ec_certificate',
                'url'    => $ecCertificate ? route('ec-certificate.show', $ecCertificate->id) : route('ec-certificate.index'),
            ],
            'survey_dgps' => [
                'name'   => 'DGPS Survey',
                'code'   => 'DGPS',
                'model'  => $master->dgpsSurvey,
                'no'     => $master->dgpsSurvey?->survey_no ?? $master->dgpsSurvey?->application_number ?? ($master->dgpsSurvey ? 'DGPS-' . $master->dgpsSurvey->id : 'Pending'),
                'status' => $master->dgpsSurvey?->survey_status ?? $master->dgpsSurvey?->status ?? 'Not Initiated',
                'stage'  => 'survey_dgps',
                'url'    => $master->dgpsSurvey ? route('dgps-survey.show', $master->dgpsSurvey->id) : null,
            ],
            'survey_drone' => [
                'name'   => 'Drone Photogrammetry',
                'code'   => 'DRN',
                'model'  => $master->droneSurvey,
                'no'     => $master->droneSurvey?->survey_no ?? $master->droneSurvey?->application_number ?? ($master->droneSurvey ? 'DRN-' . $master->droneSurvey->id : 'Pending'),
                'status' => $master->droneSurvey?->survey_status ?? $master->droneSurvey?->status ?? 'Not Initiated',
                'stage'  => 'survey_drone',
                'url'    => $master->droneSurvey ? route('drone-survey.show', $master->droneSurvey->id) : null,
            ],
        ];

        foreach (['lease'=>'lease_application_id','mining'=>'mining_application_id','environment'=>'environment_project_id',
            'ppt'=>'ppt_application_id','survey_dgps'=>'dgps_survey_id','survey_drone'=>'drone_survey_id'] as $key=>$column) {
            if ($master->$column && !$departments[$key]['model']) {
                unset($departments[$key], $timelineData['department_metrics'][$key]);
            }
        }

        // Standardize and compile customer-uploaded documents department-wise
        $departmentDocuments = [];
        $totalUploadedCount = 0;
        $totalConfiguredSlots = 0;

        foreach ($departments as $deptKey => $deptInfo) {
            $model = $deptInfo['model'];
            $docsList = collect();

            if ($deptKey === 'ec_certificate' && $model && !empty($model->certificate_file)) {
                $filePath = (string) $model->certificate_file;
                $fileExists = !empty($filePath) && @file_exists(public_path($filePath)) && @is_file(public_path($filePath));
                $docsList->push((object) [
                    'id'            => 'ec_' . $model->id,
                    'document_name' => 'Environmental Clearance Certificate',
                    'file_name'     => basename($filePath),
                    'file_path'     => $filePath,
                    'file_size'     => $fileExists ? @filesize(public_path($filePath)) : null,
                    'file_type'     => strtolower(pathinfo($filePath, PATHINFO_EXTENSION)),
                    'folder_name'   => 'Final Statutory Clearance',
                    'status'        => $model->status ?? 'approved',
                    'uploaded_at'   => $model->created_at,
                    'is_uploaded'   => true,
                    'file_exists'   => $fileExists,
                ]);
            } elseif ($model && method_exists($model, 'documents')) {
                foreach ($model->documents as $doc) {
                    $hasFile = !empty($doc->file_path) || !empty($doc->file_name);
                    $filePath = (string) $doc->file_path;
                    $fileName = $doc->file_name ?: basename($filePath);
                    $fileType = strtolower($doc->file_type ?: pathinfo($fileName, PATHINFO_EXTENSION));
                    $fileExists = !empty($filePath) && @file_exists(public_path($filePath)) && @is_file(public_path($filePath));

                    $docsList->push((object) [
                        'id'            => $doc->id,
                        'document_name' => $doc->document_name ?: ($fileName ?: 'Statutory Document'),
                        'file_name'     => $fileName,
                        'file_path'     => $filePath,
                        'file_size'     => ($fileExists ? @filesize(public_path($filePath)) : null) ?? $doc->file_size,
                        'file_type'     => $fileType,
                        'folder_name'   => $doc->folder?->name ?? 'General Documents',
                        'status'        => $doc->status ?? 'pending',
                        'uploaded_at'   => $doc->uploaded_at ?? $doc->created_at,
                        'is_uploaded'   => $hasFile,
                        'file_exists'   => $fileExists,
                    ]);
                }
            }

            $uploadedDocs = $docsList->filter(fn($d) => $d->is_uploaded)->values();
            $totalUploadedCount += $uploadedDocs->count();
            $totalConfiguredSlots += $docsList->count();

            $departmentDocuments[$deptKey] = [
                'name'           => $deptInfo['name'],
                'code'           => $deptInfo['code'],
                'stage'          => $deptKey,
                'model_exists'   => !is_null($model),
                'app_no'         => $deptInfo['no'],
                'dossier_url'    => $deptInfo['url'],
                'all_documents'  => $docsList,
                'uploaded_docs'  => $uploadedDocs,
                'uploaded_count' => $uploadedDocs->count(),
                'total_slots'    => $docsList->count(),
            ];
        }

        $customer = $master->customer ?: $master->leaseApplication?->customer;

        // EC half-yearly compliance filed against this project / certificate (not a pipeline stage
        // of its own, shown so the timeline matches Customer 360)
        $ecCompliance = \App\Models\EcCompliance::where('status', '!=', 'draft')
            ->where(function ($q) use ($master, $ecCertificate) {
                $q->where('environment_project_id', $master->environment_project_id ?: 0);
                if ($ecCertificate) {
                    $q->orWhere('ec_certificate_id', $ecCertificate->id);
                }
            })->latest('id')->first();

        if (!$ecCertificate && \App\Models\EcCertificate::onlyTrashed()->where(function ($q) use ($master) {
            $q->where('environment_project_id',$master->environment_project_id ?: 0)
                ->orWhere('lease_application_id',$master->lease_application_id ?: 0);
        })->exists()) $hiddenStages[] = 'ec_certificate';
        if (!$ecCompliance && \App\Models\EcCompliance::onlyTrashed()->where(function ($q) use ($master,$ecCertificate) {
            $q->where('environment_project_id',$master->environment_project_id ?: 0)
                ->orWhere('ec_certificate_id',$ecCertificate?->id ?: 0);
        })->exists()) $hiddenStages[] = 'ec_compliance';
        foreach ($hiddenStages as $hidden) unset($departments[$hidden],$timelineData['department_metrics'][$hidden],$departmentDocuments[$hidden]);
        $timelineData['movements'] = $timelineData['movements']->reject(fn ($m) =>
            in_array($m->from_department,$hiddenStages,true) || in_array($m->to_department,$hiddenStages,true))->values();
        $master->setRelation('movements',$timelineData['movements']);

        return view('pages.master_pipeline.timeline', compact(
            'hiddenStages',
            'master',
            'customer',
            'ecCompliance',
            'ecCertificate',
            'timelineData',
            'departments',
            'departmentDocuments',
            'totalUploadedCount',
            'totalConfiguredSlots'
        ));
    }

    /**
     * Promote an existing Lease Application to a Master Project.
     */
    public function createFromLease(Request $request, int|string $leaseId): RedirectResponse|JsonResponse
    {
        $lease = LeaseApplication::findOrFail($leaseId);
        $master = $this->pipelineService->createOrGetMasterProject($lease, Auth::user());

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Master Project {$master->master_application_id} initialized successfully.",
                'data'    => $master,
                'url'     => route('master-pipeline.timeline', $master->id),
            ]);
        }

        return redirect()->route('master-pipeline.timeline', $master->id)
            ->with('success', "Master Project {$master->master_application_id} initialized successfully.");
    }

    /**
     * Forward Master Project stage forward.
     */
    public function forward(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $master = MasterProject::findOrFail($id);

        $validated = $request->validate([
            'to_department' => 'required|string',
            'priority'      => 'nullable|string|in:urgent,high,normal,low',
            'reason'        => 'nullable|string',
        ]);

        try {
            $movement = $this->pipelineService->forwardStage(
                $master,
                $validated['to_department'],
                $request->all(),
                Auth::user()
            );

            $label = $this->pipelineService->getDepartmentLabel($validated['to_department']);

            if ($request->wantsJson()) {
                return response()->json([
                    'success'  => true,
                    'message'  => "Stage successfully advanced to {$label}.",
                    'movement' => $movement,
                ]);
            }

            return redirect()->route('master-pipeline.timeline', $master->id)
                ->with('success', "Stage successfully advanced to {$label}.");
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('master-pipeline.timeline', $master->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Return downstream project back to an upstream department for correction.
     */
    public function returnForCorrection(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $master = MasterProject::findOrFail($id);

        $validated = $request->validate([
            'from_department'     => 'required|string',
            'to_department'       => 'required|string',
            'reason'              => 'required|string|min:5',
            'priority'            => 'required|in:normal,high,urgent',
            'mistake_category'    => 'nullable|string',
            'rectification_notes' => 'nullable|string',
        ]);

        try {
            $movement = $this->pipelineService->returnForCorrection(
                $master,
                $validated['from_department'],
                $validated['to_department'],
                $validated['reason'],
                $validated['priority'],
                $validated['mistake_category'] ?? null,
                Auth::user(),
                $validated['rectification_notes'] ?? null
            );

            $targetLabel = $this->pipelineService->getDepartmentLabel($validated['to_department']);

            if ($request->wantsJson()) {
                return response()->json([
                    'success'  => true,
                    'message'  => "Project returned for correction to {$targetLabel}. Real-time alerts dispatched.",
                    'movement' => $movement,
                ]);
            }

            return redirect()->route('master-pipeline.timeline', $master->id)
                ->with('alert', "Project returned for correction to {$targetLabel}. Real-time alerts dispatched.");
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('master-pipeline.timeline', $master->id)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Resubmit corrected file back to scrutiny department.
     */
    public function resubmit(Request $request, int|string $id): RedirectResponse|JsonResponse
    {
        $master = MasterProject::findOrFail($id);

        $validated = $request->validate([
            'from_department'     => 'required|string',
            'to_department'       => 'required|string',
            'rectification_notes' => 'required|string',
        ]);

        try {
            $movement = $this->pipelineService->resubmitFix(
                $master,
                $validated['from_department'],
                $validated['to_department'],
                $validated['rectification_notes'],
                Auth::user()
            );

            $targetLabel = $this->pipelineService->getDepartmentLabel($validated['to_department']);

            if ($request->wantsJson()) {
                return response()->json([
                    'success'  => true,
                    'message'  => "Corrections resubmitted successfully to {$targetLabel}.",
                    'movement' => $movement,
                ]);
            }

            return redirect()->route('master-pipeline.timeline', $master->id)
                ->with('success', "Corrections resubmitted successfully to {$targetLabel}.");
        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->route('master-pipeline.timeline', $master->id)
                ->with('error', $e->getMessage());
        }
    }
}
