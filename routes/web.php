<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductStockController;
use App\Http\Controllers\UnitController;
use App\Http\Controllers\MiningController;
use App\Http\Controllers\EnverionsoneController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\EnvironmentalB2Controller;
use App\Http\Controllers\PptDepartmentController;
use App\Http\Controllers\EcCertificateController;
use App\Http\Controllers\DgpsSurveyController;
use App\Http\Controllers\DroneSurveyController;
use App\Http\Controllers\EcComplianceController;

use App\Http\Controllers\CustomerDirectoryController;
use App\Http\Controllers\CustomerTrackingController;
use App\Http\Controllers\Accounts\QuotationController;
use App\Http\Controllers\Accounts\PaymentCollectionController;
use App\Http\Controllers\Accounts\PaymentReceiptController;
use App\Http\Controllers\Accounts\TempProformaInvoiceController;
use App\Http\Controllers\Accounts\TempTaxInvoiceController;
use App\Http\Controllers\Accounts\TempBillController;
use App\Http\Controllers\Accounts\CustomerLedgerController;
use App\Http\Controllers\Accounts\FinancialReportController;
use App\Http\Middleware\CorrectionWorkflow;
use App\Http\Middleware\DraftAccess;
use App\Http\Controllers\ChunkUploadController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\MasterPipelineController;
use App\Http\Controllers\NabetController;
use App\Http\Controllers\NabetInvoiceController;


// Public Health & Version Status Endpoint
Route::get('/system/version', function () {
    return response()->json([
        'app' => config('app.name', 'GTMS'),
        'status' => 'online',
        'build' => 'v1.0.3-second-verification-success',
        'verified_by' => 'Okay verifed',
        'auto_deploy_status' => '100_PERCENT_AUTONOMOUS',
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('system.version');

// Guest Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::get('/login', [AuthController::class, 'showLogin']);
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:15,1')->name('login.post');

});

// Authenticated System Routes
Route::middleware('auth')->group(function () {
    Route::controller(\App\Http\Controllers\ApplicationCorrectionController::class)
        ->prefix('application-corrections/{module}/{id}')->name('corrections.')->whereNumber('id')->group(function () {
            Route::match(['GET','POST'], '/access', 'manage')->name('manage');
            Route::get('/timing', 'timing')->name('timing');
            Route::get('/wizard/{step}', 'wizard')->whereNumber('step')->name('wizard');
            Route::get('/edit', 'edit')->name('edit');
            Route::post('/edit', 'save')->name('save');
        });

    Route::controller(\App\Http\Controllers\ApplicationTrashController::class)
        ->prefix('deleted-applications')->name('trash.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/progress', 'progress')->name('progress');
            Route::get('/{module}/{id}/{action}', 'preview')->whereNumber('id')->name('preview');
            Route::match(['POST','DELETE'], '/{module}/{id}/{action}', 'submit')->whereNumber('id')->name('submit');
        });

    Route::controller(\App\Http\Controllers\SuperAdminPasswordController::class)
        ->prefix('profile/reset-password')->name('super-password.')->group(function () {
            Route::get('/', 'show')->name('show');
            Route::post('/send', 'send')->name('send');
            Route::post('/', 'update')->name('update');
        });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/notifications', [NotificationController::class, 'index'])
        ->middleware('permission:notification.view|notification.manage')->name('notifications.index');
    Route::middleware('permission:notification.manage')->group(function () {
        Route::post('/notifications/{id}/mark-as-read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-as-read');
        Route::post('/notifications/{id}/mark-as-unread', [NotificationController::class, 'markAsUnread'])->name('notifications.mark-as-unread');
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('notifications.mark-all-read');
        // Match clear-all before the dynamic notification ID.
        Route::delete('/notifications/clear-all', [NotificationController::class, 'clearAll'])->name('notifications.clear-all');
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::post('/notifications/seed-demo', [NotificationController::class, 'seedDemo'])->name('notifications.seed-demo');
    });

    Route::get('/dashboard', function () {
        // Active applications (not draft, not approved)
        $leaseActive = \App\Models\LeaseApplication::whereNotIn('status', ['draft', 'approved'])->count();
        $miningActive = \App\Models\MiningApplication::whereNotIn('status', ['draft', 'approved'])->count();
        $activeCount = $leaseActive + $miningActive;

        // Pending validation
        $pendingCount = \App\Models\LeaseApplication::where('status', 'under_scrutiny')->count() 
                      + \App\Models\MiningApplication::where('status', 'scrutiny')->count();

        // Approved & verified
        $approvedCount = \App\Models\LeaseApplication::where('status', 'approved')->count() 
                       + \App\Models\MiningApplication::where('status', 'approved')->count();

        // Archived
        $archivedCount = \App\Models\LeaseApplication::onlyTrashed()->count() 
                       + \App\Models\MiningApplication::onlyTrashed()->count();

        // Technical Operations & Surveys
        $dgpsTotal = \App\Models\DgpsSurvey::count();
        $dgpsCompleted = \App\Models\DgpsSurvey::where('survey_status', 'completed')->count();
        $droneTotal = \App\Models\DroneSurvey::count();
        $droneReady = \App\Models\DroneSurvey::where('survey_status', 'deliverables_ready')->count();
        $envProjectsTotal = \App\Models\EnvironmentProject::count();
        $ecComplianceTotal = \App\Models\EcCompliance::count();

        // Recent applications
        $recentLeases = \App\Models\LeaseApplication::with(['customer.district', 'district', 'mineral', 'minerals'])->orderBy('created_at', 'desc')->take(5)->get();
        $recentApplications = $recentLeases->map(function($lease) {
            // Application district (District Mining Office where the lease is filed) — the same
            // value the application dossier shows; the customer's home district is only a fallback
            $appDistrict = $lease->district?->name;
            $customerDistrict = $lease->customer?->district?->name;
            $districtDisplay = $appDistrict ?? $customerDistrict ?? 'N/A';

            // Show ALL minerals from the pivot table (BelongsToMany)
            // Replace "Others" with the actual other_mineral_name from the application
            $allMinerals = $lease->minerals;
            if ($allMinerals->isEmpty()) {
                // Fallback to the single mineral_id column
                $singleName = $lease->mineral?->name ?? 'N/A';
                if (strtolower($singleName) === 'others' && !empty($lease->other_mineral_name)) {
                    $singleName = $lease->other_mineral_name;
                }
                $mineralNames = [$singleName];
            } else {
                $mineralNames = $allMinerals->map(function($m) use ($lease) {
                    if (strtolower($m->name) === 'others' && !empty($lease->other_mineral_name)) {
                        return $lease->other_mineral_name;
                    }
                    return $m->name;
                })->values()->all();
            }

            return (object)[
                'id' => $lease->id,
                'client' => $lease->customer->company_name ?? $lease->customer->customer_name ?? 'N/A',
                'district' => $districtDisplay,
                'minerals' => $mineralNames,
                'plan_type' => 'Lease Application',
                'stage' => ucwords(str_replace('_', ' ', $lease->status)),
                'status_class' => match($lease->status) {
                    'approved' => 'ok',
                    'under_scrutiny', 'scrutiny' => 'warn',
                    'revision_required' => 'danger',
                    default => 'navy'
                },
                'icon' => match($lease->status) {
                    'approved' => 'check2',
                    'under_scrutiny', 'scrutiny' => 'hourglass-split',
                    'revision_required' => 'exclamation-triangle',
                    default => 'cloud-arrow-up'
                }
            ];
        });

        // Recent Technical Surveys (combining DGPS and Drone surveys)
        $recentDgps = \App\Models\DgpsSurvey::with('customer')->latest()->take(3)->get()->map(function($s) {
            return (object)[
                'id' => $s->id,
                'survey_no' => $s->survey_no,
                'client' => $s->customer->company_name ?? $s->customer->customer_name ?? 'N/A',
                'location' => $s->location ?? 'N/A',
                'type' => 'DGPS Demarcation',
                'type_class' => 'primary',
                'status' => ucwords(str_replace('_', ' ', $s->survey_status ?? 'completed')),
                'status_class' => ($s->survey_status === 'completed') ? 'ok' : 'warn',
                'url' => route('dgps-survey.show', $s->id),
                'date' => $s->created_at?->format('d M Y') ?? 'Recent'
            ];
        });

        $recentDrones = \App\Models\DroneSurvey::with('customer')->latest()->take(3)->get()->map(function($s) {
            return (object)[
                'id' => $s->id,
                'survey_no' => $s->survey_no,
                'client' => $s->customer->company_name ?? $s->customer->customer_name ?? 'N/A',
                'location' => $s->location ?? 'N/A',
                'type' => 'Drone Topography',
                'type_class' => 'info',
                'status' => ucwords(str_replace('_', ' ', $s->survey_status ?? 'scheduled')),
                'status_class' => ($s->survey_status === 'deliverables_ready') ? 'ok' : 'navy',
                'url' => route('drone-survey.show', $s->id),
                'date' => $s->created_at?->format('d M Y') ?? 'Recent'
            ];
        });

        $recentSurveys = $recentDgps->concat($recentDrones)->take(5);

        // Recent Activity Logs
        $recentActivities = \App\Models\ActivityLog::with('user')->latest()->take(6)->get()->map(function($l) {
            return (object)[
                'id' => $l->id,
                'user' => $l->user?->name ?? 'System Officer',
                'action' => ucwords(str_replace(['_', '.'], ' ', $l->action ?? 'Activity')),
                'description' => $l->description ?? 'No details provided',
                'time_ago' => $l->created_at?->diffForHumans() ?? 'Recently',
                'date' => $l->created_at?->format('d M, H:i') ?? '',
                'badge_class' => match(true) {
                    str_contains($l->action, 'approve') || str_contains($l->action, 'validate') => 'chip-ok',
                    str_contains($l->action, 'reject') || str_contains($l->action, 'revision') => 'chip-danger',
                    str_contains($l->action, 'submit') => 'chip-navy',
                    default => 'chip-warn'
                }
            ];
        });

        // District Breakdown
        $districtStats = \App\Models\LeaseApplication::join('districts', 'lease_applications.district_id', '=', 'districts.id')
            ->select('districts.name', \Illuminate\Support\Facades\DB::raw('count(*) as total'))
            ->groupBy('districts.name')
            ->orderByDesc('total')
            ->take(4)
            ->get();

        // Financial Snapshot
        $totalPaid = (float)(\App\Models\ApplicationPayment::sum('paid_amount') ?? 0);
        $totalPending = (float)(\App\Models\ApplicationPayment::sum('pending_amount') ?? 0);
        $totalBilled = $totalPaid + $totalPending;
        $recoveryRate = $totalBilled > 0 ? round(($totalPaid / $totalBilled) * 100, 1) : 0;

        // Breakdown for Chart
        $chartData = [
            'labels' => ['DGPS Demarcation', 'Drone Topo', 'Environment Clearances', 'Lease Applications', 'Mining Plans'],
            'data' => [
                $dgpsTotal,
                $droneTotal,
                $envProjectsTotal,
                \App\Models\LeaseApplication::count() ?? 0,
                \App\Models\MiningApplication::count() ?? 0
            ]
        ];

        // Dynamic Greeting & Jurisdiction Region
        $hour = (int)date('H');
        $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
        $regionName = auth()->user()?->branch?->name ?? 'Statutory Mining Jurisdiction';

        return view('pages.index', compact(
            'activeCount', 'pendingCount', 'approvedCount', 'archivedCount',
            'dgpsTotal', 'dgpsCompleted', 'droneTotal', 'droneReady', 'envProjectsTotal', 'ecComplianceTotal',
            'recentApplications', 'recentSurveys', 'recentActivities', 'districtStats',
            'totalPaid', 'totalPending', 'totalBilled', 'recoveryRate',
            'chartData', 'greeting', 'regionName'
        ));
    })->middleware('permission:dashboard.view')->name('dashboard');

    // Customer Directory (Live Dynamic CRUD)
    Route::middleware('permission:customer.view')->group(function () {
        Route::get('/customers', [CustomerDirectoryController::class, 'index'])->name('customers.index');
        Route::get('/customers/lookup-mimas', [CustomerDirectoryController::class, 'lookupByMimas'])->name('customers.lookup.mimas.query');
        Route::get('/customers/lookup-mimas/{mimas_no}', [CustomerDirectoryController::class, 'lookupByMimas'])->where('mimas_no', '.*')->name('customers.lookup.mimas');
        Route::get('/customers/{slug}', [CustomerDirectoryController::class, 'show'])->name('customers.show');
        Route::get('/customer-tracking', [CustomerTrackingController::class, 'index'])->name('customer-tracking.index');
        Route::get('/customer-tracking/search', [CustomerTrackingController::class, 'search'])->name('customer-tracking.search');
        Route::get('/customer-tracking/{customer}', [CustomerTrackingController::class, 'show'])->name('customer-tracking.show');
        Route::get('/customer-tracking/{customer}/proforma-invoice', [CustomerTrackingController::class, 'proformaInvoice'])->name('customer-tracking.proforma-invoice');
        Route::get('/customer-tracking/{customer}/tax-invoice', [CustomerTrackingController::class, 'taxInvoice'])->name('customer-tracking.tax-invoice');
    });
    Route::post('/customer-tracking/{customer}/issue-invoice/{type}', [CustomerTrackingController::class, 'issueInvoice'])
        ->middleware('permission:account.create')->name('customer-tracking.issue-invoice');
    Route::post('/customeradd', [CustomerDirectoryController::class, 'store'])->name('customeradd')->middleware('permission:customer.create');
    Route::post('/customeredit', [CustomerDirectoryController::class, 'update'])->name('customeredit')->middleware('permission:customer.edit');
    Route::post('/customerdelete', [CustomerDirectoryController::class, 'destroy'])->name('customerdelete')->middleware('permission:customer.delete');


    // Role routes
    Route::middleware('permission:roles.view')->group(function () {
        Route::get('/roles', [RolesController::class, 'index'])->name('roles.index');
        Route::get('roles/{id}/permissions', [RolesController::class, 'getPermissions'])->name('roles.permissions');
    });
    Route::post('roleadd', [RolesController::class, 'store'])->name('roleadd')->middleware('permission:roles.create');
    Route::post('roleupdate', [RolesController::class, 'update'])->name('roleupdate')->middleware('permission:roles.edit');
    Route::post('roledelete', [RolesController::class, 'destroy'])->name('roledelete')->middleware('permission:roles.delete');

    // User routes
    Route::middleware('permission:users.view')->group(function () {
        Route::get('/user', [UserController::class, 'index'])->name('user.index');
    });
    Route::post('useradd', [UserController::class, 'store'])->name('useradd')->middleware('permission:users.create');
    Route::post('useredit', [UserController::class, 'update'])->name('useredit')->middleware('permission:users.edit');
    Route::post('userdelete', [UserController::class, 'destroy'])->name('userdelete')->middleware('permission:users.delete');

    // Branch / Department routes
    Route::middleware('permission:branch.view')->group(function () {
        Route::get('/branch', [BranchController::class, 'index'])->name('branch.index');
    });
    Route::post('branchadd', [BranchController::class, 'store'])->name('branchadd')->middleware('permission:branch.create');
    Route::post('branchedit', [BranchController::class, 'update'])->name('branchedit')->middleware('permission:branch.edit');
    Route::post('branchdelete', [BranchController::class, 'destroy'])->name('branchdelete')->middleware('permission:branch.delete');

    // Category routes
    Route::resource('/category', CategoryController::class)->only('index')->middleware('permission:category.view');
    Route::post('categoryadd', [CategoryController::class, 'store'])->name('categoryadd')->middleware('permission:category.create');
    Route::post('categoryedit', [CategoryController::class, 'update'])->name('categoryedit')->middleware('permission:category.edit');
    Route::post('categorydelete', [CategoryController::class, 'destroy'])->name('categorydelete')->middleware('permission:category.delete');

    // Unit routes
    Route::resource('/unit', UnitController::class)->only('index')->middleware('permission:unit.view');

    // Product routes
    Route::resource('/product', ProductController::class)->only('index')->middleware('permission:product.view');
    Route::post('productadd', [ProductController::class, 'store'])->name('productadd')->middleware('permission:product.create');

    // Product Stock routes
    Route::resource('/productstock', ProductStockController::class)->only('index')->middleware('permission:product.view');

    // Customer / Lease Application routes
    Route::middleware('permission:application.view')->group(function () {
        Route::get('/application', [CustomerController::class, 'index'])->name('application.index');
        Route::get('/viewapplication', [CustomerController::class, 'viewApplication'])->name('viewapplication');
    });
    Route::middleware(DraftAccess::class.':lease')->group(function () {
        Route::get('/step1', [CustomerController::class, 'step1'])->name('step1');
        Route::post('/step1', [CustomerController::class, 'saveStep1'])->name('step1.save');
        Route::get('/step2', [CustomerController::class, 'step2'])->name('step2');
        Route::post('/step2', [CustomerController::class, 'saveStep2'])->name('step2.save');
        Route::get('/step3', [CustomerController::class, 'step3'])->name('step3');
        Route::post('/step3', [CustomerController::class, 'saveStep3'])->name('step3.save');
        Route::get('/step4', [CustomerController::class, 'step4'])->name('step4');
        Route::get('/step5', [CustomerController::class, 'step5'])->name('step5');
        Route::post('/step5/upload', [CustomerController::class, 'uploadDocument'])->name('step5.upload');
        Route::post('/step5/remove', [CustomerController::class, 'removeDocument'])->name('step5.remove');
        Route::post('/step5/requirement', [CustomerController::class, 'saveDocumentRequirement'])->name('step5.requirement');
        Route::get('/step6', [CustomerController::class, 'step6'])->name('step6');
        Route::post('/step6', [CustomerController::class, 'saveStep6'])->name('step6.save');
        Route::get('/step7', [CustomerController::class, 'step7'])->name('step7');
        Route::post('/step7', [CustomerController::class, 'saveStep7'])->name('step7.save');
        Route::get('/step8', [CustomerController::class, 'step8'])->name('step8');
        Route::post('/application/submit', [CustomerController::class, 'submit'])->name('application.submit');
        Route::get('/application/{id}/resume', [CustomerController::class, 'resumeDraft'])->name('application.resume');
    });

    // Existing permissions or a live, application-specific correction grant.
    Route::middleware(CorrectionWorkflow::class.':application.edit')->group(function () {
        Route::post('/application/document/{id}/status', [CustomerController::class, 'updateDocumentStatus'])->name('application.document.status');
        Route::post('/application/{id}/move-to-mining', [CustomerController::class, 'moveToMining'])->name('application.moveToMining');
    });
    Route::middleware(CorrectionWorkflow::class.':mining.edit')->group(function () {
        Route::post('/mining/document/{id}/validate', [MiningController::class, 'validateDocument'])->name('mining.document.validate');
        Route::post('/mining/application/{id}/move-to-environment', [MiningController::class, 'moveToEnvironment'])->name('mining.application.moveToEnvironment');
    });
    Route::middleware(CorrectionWorkflow::class.':environment.b2.review')->group(function () {
        Route::post('/eviron/{id}/documents/{document}/review', [EnverionsoneController::class, 'reviewDocument'])->name('eviron.documents.review');
        Route::post('/environment-b2/documents/{document}/review', [EnvironmentalB2Controller::class, 'review'])->name('environment-b2.documents.review');
        Route::post('/eviron/{id}/submit-sc1-ppt', [EnverionsoneController::class, 'submitSc1ToPpt'])->name('eviron.submitSc1ToPpt');
        Route::post('/eviron/{id}/submit-sc2-ppt', [EnverionsoneController::class, 'submitSc2ToPpt'])->name('eviron.submitSc2ToPpt');
        Route::post('/eviron/{id}/submit-b2-ppt', [EnverionsoneController::class, 'submitB2ToPpt'])->name('eviron.submitB2ToPpt');
        Route::post('/eviron/{id}/move-to-dgps', [EnverionsoneController::class, 'moveToDgps'])->whereNumber('id')->name('eviron.moveToDgps');
    });
    Route::middleware(CorrectionWorkflow::class.':ec_certificate.edit')->group(function () {
        Route::post('/ec-certificate/{id}/move-to-dgps', [EcCertificateController::class, 'moveToDgps'])->whereNumber('id')->name('ec-certificate.moveToDgps');
    });
    Route::middleware(CorrectionWorkflow::class.':ppt.edit')->group(function () {
        Route::post('/ppt-department/documents/{id}/status', [PptDepartmentController::class, 'updateDocumentStatus'])->whereNumber('id')->name('ppt-department.documents.status');
    });
    Route::middleware(CorrectionWorkflow::class.':drone.edit,drone.create')->group(function () {
        Route::post('/dgps-survey/{id}/move-to-drone', [DroneSurveyController::class, 'moveFromDgps'])->whereNumber('id')->name('dgps-survey.moveToDrone');
    });

    // Lease Application Workflow Routes (Process Flow 6.2-6.4)
    Route::middleware('permission:application.edit')->group(function () {
        Route::post('/application/{id}/validate', [CustomerController::class, 'validateApplication'])->name('application.validate');
        Route::post('/application/{id}/approve', [CustomerController::class, 'approveApplication'])->name('application.approve');
        Route::post('/application/{id}/reject', [CustomerController::class, 'rejectApplication'])->name('application.reject');
        Route::post('/application/document/{id}/upload', [CustomerController::class, 'uploadDossierDocument'])->name('application.document.upload');
    });
    Route::middleware('permission:application.view')->group(function () {
        Route::get('/application/{id}/report', [CustomerController::class, 'generateReport'])->name('application.report');
    });
    // Parivesh / Email portal passwords on demand (per-type permission checked in the controller)
    Route::post('/credentials/{type}/{id}', [\App\Http\Controllers\PortalCredentialController::class, 'show'])
        ->whereIn('type', ['customer', 'environment', 'ppt', 'ec_certificate'])
        ->whereNumber('id')
        ->middleware('throttle:60,1')
        ->name('portal-credentials.show');
    Route::middleware(['permission:application.view|application.create', 'throttle:30,1'])->group(function () {
        Route::post('/application/{id}/mimas-password', [CustomerController::class, 'mimasPassword'])->name('application.mimasPassword');
    });

    // Mining Plan routes
    Route::middleware('permission:mining.view')->group(function () {
        Route::get('/miningplan', [MiningController::class, 'index'])->name('miningplan.index');
        Route::get('/projectfolder', [MiningController::class, 'projectFolder'])->name('projectfolder');
        Route::get('/document', [MiningController::class, 'Document'])->name('document');
        Route::get('/mining/documents/{id?}', [MiningController::class, 'Document'])->name('mining.documents');
        Route::get('/process', [MiningController::class, 'Process'])->name('process');
    });
    Route::middleware(DraftAccess::class.':mining')->group(function () {
        Route::get('/newapplication', [MiningController::class, 'newApplication'])->name('newapplication');
        Route::post('/newapplication', [MiningController::class, 'store'])->name('newapplication.store');
        Route::post('/newapplication/autosave', [MiningController::class, 'autoSaveStep'])->name('newapplication.autosave');
    });
    Route::middleware('permission:mining.create|mining.edit')->group(function () {
        Route::post('/mining/document/upload', [MiningController::class, 'uploadDocument'])->middleware(DraftAccess::class.':mining,document')->name('mining.document.upload');
        Route::post('/mining/document/remove', [MiningController::class, 'removeDocument'])->middleware(DraftAccess::class.':mining,document')->name('mining.document.remove');
        Route::post('/mining/document/{id}/requirement', [MiningController::class, 'setDocumentRequirement'])->middleware(DraftAccess::class.':mining,document')->name('mining.document.requirement');
        // Revision loop: revised mining plan moves on to PPT or EC
        Route::post('/mining/application/{id}/revision-move', [\App\Http\Controllers\PptRevisionController::class, 'fromMining'])->whereNumber('id')->name('mining.application.revisionMove');
    });
    Route::middleware('permission:mining.edit')->group(function () {
        Route::post('/mining/application/{id}/stage', [MiningController::class, 'advanceStage'])->name('mining.application.stage');
    });

    // ─── Environment Clearance — Unified Routes ───────────────────────────
    // Create Wizard — Step 1: Category Selection, Step 2: Project Details
    Route::middleware(DraftAccess::class.':environment')->group(function () {
        Route::get('/eviron/create', [EnverionsoneController::class, 'create'])->name('eviron.create');
        Route::post('/eviron', [EnverionsoneController::class, 'store'])->name('eviron.store');
        Route::post('/eviron/autosave', [EnverionsoneController::class, 'autosave'])->name('eviron.autosave');
    });

    Route::get('/eviron/{id}/draft-documents', [EnverionsoneController::class, 'draftDocuments'])
        ->whereNumber('id')
        ->middleware(['permission:environment.view|environment.create|environment.b2.create|environment.edit', DraftAccess::class.':environment,document'])
        ->name('eviron.draft-documents');

    Route::middleware('permission:environment.view')->group(function () {
        // Unified Landing Page (B1 + B2 all projects)
        Route::get('/eviron', [EnverionsoneController::class, 'index'])->name('eviron.index');

        // Unified Project Show (dynamic folder tabs — SC1 / SC2 / B2)
        Route::get('/eviron/{id}', [EnverionsoneController::class, 'show'])->whereNumber('id')->name('eviron.show');
        Route::get('/eviron/{id}/edit', [EnverionsoneController::class, 'edit'])->whereNumber('id')->middleware('permission:environment.edit')->name('eviron.edit');
        Route::post('/eviron/{id}/edit-step', [EnverionsoneController::class, 'updateStep'])->whereNumber('id')->middleware('permission:environment.edit')->name('eviron.update-step');

        Route::get('/eviron/api/customer-lookup/{mimas_no}', [CustomerDirectoryController::class, 'lookupByMimas'])->where('mimas_no', '.*')->name('eviron.customer-lookup');

        // Backward-compatible routes (still accessible, now redirect to show page)
        Route::get('/environstage1', [EnverionsoneController::class, 'index1'])->name('environstage1');
        Route::get('/environstage2', [EnverionsoneController::class, 'index2'])->name('environstage2');

        // B2 workflow — list & detail (kept for backward compat)
        Route::get('/environment-b2', [EnvironmentalB2Controller::class, 'index'])->name('environment-b2.index');
        Route::middleware('permission:environment.b2.create')->group(function () {
            Route::get('/environment-b2/step/{step}', [EnvironmentalB2Controller::class, 'wizard'])->whereNumber('step')->name('environment-b2.step');
            Route::post('/environment-b2', [EnvironmentalB2Controller::class, 'store'])->name('environment-b2.store');
        });
        Route::get('/environment-b2/{project}', [EnvironmentalB2Controller::class, 'show'])->name('environment-b2.show');

        // Document download (shared between B1 & B2)
        Route::get('/environment-b2/documents/{document}/download', [EnvironmentalB2Controller::class, 'download'])->name('environment-b2.documents.download');
        Route::get('/eviron/documents/{document}/download', [EnverionsoneController::class, 'downloadDocument'])->name('eviron.documents.download');
    });


    Route::middleware('permission:environment.b2.upload|environment.create|environment.edit|environment.b2.create')->group(function () {
        // Revision loop: revised EC project moves back to PPT
        Route::post('/eviron/{id}/revision-move', [\App\Http\Controllers\PptRevisionController::class, 'fromEnvironment'])->whereNumber('id')->name('eviron.revisionMove');
        // Edit project details of a submitted EC project (revision parity with Mining "Edit details")
        Route::post('/eviron/{id}/details', [EnverionsoneController::class, 'updateDetails'])->whereNumber('id')->name('eviron.updateDetails');
        // Unified document upload (for B1 & B2 via eviron/{id})
        Route::post('/eviron/{id}/documents/{document}/upload', [EnverionsoneController::class, 'uploadDocument'])->middleware(DraftAccess::class.':environment,document')->name('eviron.documents.upload');
        Route::post('/eviron/{id}/documents/add', [EnverionsoneController::class, 'addDocument'])->middleware(DraftAccess::class.':environment,document')->name('eviron.documents.add');
        Route::post('/eviron/{id}/documents/{document}/remove', [EnverionsoneController::class, 'removeDocument'])->middleware(DraftAccess::class.':environment,document')->name('eviron.documents.remove');
        Route::post('/eviron/{id}/documents/{document}/requirement', [EnverionsoneController::class, 'setDocumentRequirement'])->whereNumber(['id', 'document'])->middleware(DraftAccess::class.':environment,document')->name('eviron.documents.requirement');
        Route::post('/eviron/{id}/documents/custom', [EnverionsoneController::class, 'addDraftDocument'])->whereNumber('id')->middleware(DraftAccess::class.':environment,document')->name('eviron.documents.custom');
        // Report approval tick (B1 ToR / B2): approved Report files are copied to Signed Reports
        Route::post('/eviron/{id}/report-approval', [EnverionsoneController::class, 'approveReport'])->whereNumber('id')->name('eviron.report-approval');
        Route::post('/eviron/documents/remove', [EnverionsoneController::class, 'removeDocument'])->middleware(DraftAccess::class.':environment,document')->name('eviron.documents.remove_direct');
        Route::post('/enviro_b1/upload-document', [EnverionsoneController::class, 'uploadDocument'])->name('enviro_b1.upload_document');
        Route::post('/enviro-b1/upload', [EnverionsoneController::class, 'uploadDocument'])->name('enviro-b1.upload');
        Route::post('/enviro_b1/remove-document', [EnverionsoneController::class, 'removeDocument'])->name('enviro_b1.remove_document');
        Route::post('/enviro-b1/remove', [EnverionsoneController::class, 'removeDocument'])->name('enviro-b1.remove');

        // B2 upload & remove routes
        Route::post('/environment-b2/documents/{document}/upload', [EnvironmentalB2Controller::class, 'upload'])->name('environment-b2.documents.upload');
        Route::post('/environment-b2/documents/{document}/remove', [EnvironmentalB2Controller::class, 'removeDocument'])->name('environment-b2.documents.remove');
        Route::post('/environment-b2/documents/remove', [EnvironmentalB2Controller::class, 'removeDocument'])->name('environment-b2.documents.remove_direct');
        Route::post('/enviro_b2/upload-document', [EnvironmentalB2Controller::class, 'upload'])->name('enviro_b2.upload_document');
        Route::post('/enviro_b2/remove-document', [EnvironmentalB2Controller::class, 'removeDocument'])->name('enviro_b2.remove_document');
    });

    Route::middleware('permission:environment.b2.review')->group(function () {
        // Unified project status update
        Route::post('/eviron/{id}/status', [EnverionsoneController::class, 'updateStatus'])->name('eviron.status');
        Route::post('/eviron/{id}/advance-stage', [EnverionsoneController::class, 'advanceStage'])->whereNumber('id')->name('eviron.advanceStage');

        // B2 legacy review
        Route::post('/environment-b2/{project}/status', [EnvironmentalB2Controller::class, 'updateStatus'])->name('environment-b2.status');
    });


    // EC Certificate Issuance
    Route::middleware('permission:ec_certificate.view')->group(function () {
        Route::get('/ec-certificate', [EcCertificateController::class, 'index'])->name('ec-certificate.index');
        Route::get('/ec-certificate/{id}', [EcCertificateController::class, 'show'])->whereNumber('id')->name('ec-certificate.show');
    });
    Route::middleware(DraftAccess::class.':ec_certificate')->group(function () {
        Route::get('/ec-certificate/step/{step}', [EcCertificateController::class, 'wizard'])->whereNumber('step')->name('ec-certificate.step');
        Route::post('/ec-certificate/step/{step}', [EcCertificateController::class, 'saveStep'])->whereNumber('step')->name('ec-certificate.saveStep');
        Route::post('/ec-certificate', [EcCertificateController::class, 'store'])->name('ec-certificate.store');
    });
    Route::middleware('permission:ec_certificate.create|ec_certificate.edit')->group(function () {
        Route::post('/ec-certificate/upload', [EcCertificateController::class, 'uploadDocument'])->name('ec-certificate.upload');
        Route::post('/ec-certificate/remove', [EcCertificateController::class, 'removeDocument'])->name('ec-certificate.remove');
        // step 2 extra documents (Add Document)
        Route::post('/ec-certificate/documents/add', [EcCertificateController::class, 'addExtraDocument'])->name('ec-certificate.documents.add');
        Route::post('/ec-certificate/documents/upload', [EcCertificateController::class, 'uploadExtraDocument'])->name('ec-certificate.documents.upload');
        Route::post('/ec-certificate/documents/remove', [EcCertificateController::class, 'removeExtraDocument'])->name('ec-certificate.documents.remove');
        Route::post('/ec-certificate/documents/requirement', [EcCertificateController::class, 'setExtraRequirement'])->name('ec-certificate.documents.requirement');
    });
    Route::middleware('permission:ec_certificate.edit')->group(function () {
        Route::post('/ec-certificate/{id}/status', [EcCertificateController::class, 'updateStatus'])->whereNumber('id')->name('ec-certificate.status');
    });

    // PPT Department
    Route::middleware('permission:ppt.view')->group(function () {
        Route::get('/ppt-department', [PptDepartmentController::class, 'index'])->name('ppt-department.index');
        Route::get('/ppt-department/{id}', [PptDepartmentController::class, 'show'])->whereNumber('id')->name('ppt-department.show');
        Route::get('/ppt-department/{id}/report', [PptDepartmentController::class, 'generateReport'])->whereNumber('id')->name('ppt-department.report');
        Route::get('/ppt-department/documents/{document}/download', [PptDepartmentController::class, 'downloadDocument'])->whereNumber('document')->name('ppt-department.documents.download');
    });
    Route::middleware(DraftAccess::class.':ppt')->group(function () {
        Route::get('/ppt-department/step/{step}', [PptDepartmentController::class, 'wizard'])->whereNumber('step')->name('ppt-department.step');
        Route::post('/ppt-department/step/{step}', [PptDepartmentController::class, 'saveStep'])->whereNumber('step')->name('ppt-department.saveStep');
        Route::post('/ppt-department', [PptDepartmentController::class, 'store'])->name('ppt-department.store');
    });
    Route::middleware('permission:ppt.create|ppt.edit')->group(function () {
        Route::post('/ppt-department/upload', [PptDepartmentController::class, 'uploadDocument'])->middleware(DraftAccess::class.':ppt,document')->name('ppt-department.upload');
        Route::post('/ppt-department/remove', [PptDepartmentController::class, 'removeDocument'])->middleware(DraftAccess::class.':ppt,document')->name('ppt-department.remove');
        // Wizard: files go straight into the draft
        Route::post('/ppt-department/{id}/documents/{document}/upload', [PptDepartmentController::class, 'uploadDraftDocument'])->whereNumber(['id', 'document'])->middleware(DraftAccess::class.':ppt,document')->name('ppt-department.documents.upload');
        Route::post('/ppt-department/{id}/documents/{document}/remove', [PptDepartmentController::class, 'removeDraftDocument'])->whereNumber(['id', 'document'])->middleware(DraftAccess::class.':ppt,document')->name('ppt-department.documents.remove');
        Route::post('/ppt-department/{id}/documents/{document}/requirement', [PptDepartmentController::class, 'setDocumentRequirement'])->whereNumber(['id', 'document'])->middleware(DraftAccess::class.':ppt,document')->name('ppt-department.documents.requirement');
        Route::post('/ppt-department/{id}/documents/custom', [PptDepartmentController::class, 'addCustomDocument'])->whereNumber('id')->middleware(DraftAccess::class.':ppt,document')->name('ppt-department.documents.custom');
        // Revision loop: send the application back to Mining / EC after the SEAC / SEIAA Agenda
        Route::post('/ppt-department/{id}/revision-move', [\App\Http\Controllers\PptRevisionController::class, 'fromPpt'])->whereNumber('id')->name('ppt-department.revisionMove');
        // A PPT created on its own: link it to the client's EC project
        Route::post('/ppt-department/{id}/link-project', [PptDepartmentController::class, 'linkProject'])->whereNumber('id')->name('ppt-department.linkProject');
    });
    Route::middleware('permission:ppt.edit')->group(function () {
        Route::post('/ppt-department/{id}/validate', [PptDepartmentController::class, 'validateApplication'])->whereNumber('id')->name('ppt-department.validate');
        Route::post('/ppt-department/{id}/status', [PptDepartmentController::class, 'updateStatus'])->whereNumber('id')->name('ppt-department.status');
        Route::post('/ppt-department/{id}/approve-stage', [PptDepartmentController::class, 'approvePresentation'])->whereNumber('id')->name('ppt-department.approveStage');
    });

    // DGPS Survey
    Route::middleware('permission:dgps.view')->group(function () {
        Route::get('/dgps-survey', [DgpsSurveyController::class, 'index'])->name('dgps-survey.index');
        Route::get('/dgps-survey/{id}', [DgpsSurveyController::class, 'show'])->whereNumber('id')->name('dgps-survey.show');
        Route::get('/dgps-survey/documents/{id}/download', [DgpsSurveyController::class, 'downloadDocument'])->whereNumber('id')->name('dgps-survey.documents.download');
    });
    Route::middleware(DraftAccess::class.':dgps')->group(function () {
        Route::get('/dgps-survey/step/{step}', [DgpsSurveyController::class, 'wizard'])->whereNumber('step')->name('dgps-survey.step');
        Route::post('/dgps-survey/step/{step}', [DgpsSurveyController::class, 'saveStep'])->whereNumber('step')->name('dgps-survey.saveStep');
        Route::post('/dgps-survey', [DgpsSurveyController::class, 'store'])->name('dgps-survey.store');
    });
    Route::middleware('permission:dgps.edit|dgps.create')->group(function () {
        Route::post('/dgps-survey/upload', [DgpsSurveyController::class, 'uploadDocument'])->middleware(DraftAccess::class.':dgps,document')->name('dgps-survey.upload');
        Route::post('/dgps-survey/remove', [DgpsSurveyController::class, 'removeDocument'])->middleware(DraftAccess::class.':dgps,document')->name('dgps-survey.remove');
        Route::post('/dgps_survey/remove-document', [DgpsSurveyController::class, 'removeDocument'])->middleware(DraftAccess::class.':dgps,document')->name('dgps_survey.remove_document');
        Route::post('/dgps-survey/documents/requirement', [DgpsSurveyController::class, 'setDocumentRequirement'])->middleware(DraftAccess::class.':dgps,document')->name('dgps-survey.documents.requirement');
        Route::post('/dgps-survey/documents/custom', [DgpsSurveyController::class, 'addCustomDocument'])->middleware(DraftAccess::class.':dgps,document')->name('dgps-survey.documents.custom');
    });

    // Drone Survey
    Route::middleware('permission:drone.view')->group(function () {
        Route::get('/drone-survey', [DroneSurveyController::class, 'index'])->name('drone-survey.index');
        Route::get('/drone-survey/{id}', [DroneSurveyController::class, 'show'])->whereNumber('id')->name('drone-survey.show');
        Route::get('/drone-survey/documents/{id}/download', [DroneSurveyController::class, 'downloadDocument'])->whereNumber('id')->name('drone-survey.documents.download');
    });
    Route::middleware(DraftAccess::class.':drone')->group(function () {
        Route::get('/drone-survey/step/{step}', [DroneSurveyController::class, 'wizard'])->whereNumber('step')->name('drone-survey.step');
        Route::post('/drone-survey/step/{step}', [DroneSurveyController::class, 'saveStep'])->whereNumber('step')->name('drone-survey.saveStep');
        Route::post('/drone-survey', [DroneSurveyController::class, 'store'])->name('drone-survey.store');
    });
    Route::middleware('permission:drone.edit|drone.create')->group(function () {
        Route::post('/drone-survey/upload', [DroneSurveyController::class, 'uploadDocument'])->middleware(DraftAccess::class.':drone,document')->name('drone-survey.upload');
        Route::post('/drone-survey/remove', [DroneSurveyController::class, 'removeDocument'])->middleware(DraftAccess::class.':drone,document')->name('drone-survey.remove');
        Route::post('/drone_survey/remove-document', [DroneSurveyController::class, 'removeDocument'])->middleware(DraftAccess::class.':drone,document')->name('drone_survey.remove_document');
        Route::post('/drone-survey/documents/requirement', [DroneSurveyController::class, 'setDocumentRequirement'])->middleware(DraftAccess::class.':drone,document')->name('drone-survey.documents.requirement');
        Route::post('/drone-survey/documents/custom', [DroneSurveyController::class, 'addCustomDocument'])->middleware(DraftAccess::class.':drone,document')->name('drone-survey.documents.custom');
        Route::post('/drone-survey/{id}/complete', [DroneSurveyController::class, 'markComplete'])->whereNumber('id')->name('drone-survey.complete');
    });

    // EC Compliance (Half Yearly Compliance)
    Route::middleware('permission:ec_compliance.view')->group(function () {
        Route::get('/ec-compliance', [EcComplianceController::class, 'index'])->name('ec-compliance.index');
        Route::get('/ec-compliance/{id}', [EcComplianceController::class, 'show'])->whereNumber('id')->name('ec-compliance.show');
        Route::get('/ec-compliance/documents/{id}/download', [EcComplianceController::class, 'downloadDocument'])->whereNumber('id')->name('ec-compliance.documents.download');
    });
    Route::middleware(DraftAccess::class.':ec_compliance')->group(function () {
        Route::get('/ec-compliance/step/{step}', [EcComplianceController::class, 'wizard'])->whereNumber('step')->name('ec-compliance.step');
        Route::post('/ec-compliance/step/{step}', [EcComplianceController::class, 'saveStep'])->whereNumber('step')->name('ec-compliance.saveStep');
        Route::post('/ec-compliance', [EcComplianceController::class, 'store'])->name('ec-compliance.store');
    });
    Route::middleware('permission:ec_compliance.edit|ec_compliance.create')->group(function () {
        Route::post('/ec-compliance/{id}/status', [EcComplianceController::class, 'updateStatus'])->whereNumber('id')->name('ec-compliance.status');
        Route::post('/ec-compliance/upload', [EcComplianceController::class, 'uploadDocument'])->middleware(DraftAccess::class.':ec_compliance,document')->name('ec-compliance.upload');
        Route::post('/ec-compliance/remove', [EcComplianceController::class, 'removeDocument'])->middleware(DraftAccess::class.':ec_compliance,document')->name('ec-compliance.remove');
        Route::post('/ec-compliance/documents/requirement', [EcComplianceController::class, 'setDocumentRequirement'])->middleware(DraftAccess::class.':ec_compliance,document')->name('ec-compliance.documents.requirement');
        Route::post('/ec-compliance/documents/custom', [EcComplianceController::class, 'addCustomDocument'])->middleware(DraftAccess::class.':ec_compliance,document')->name('ec-compliance.documents.custom');
    });

    // Accounts & Financial Management Module
    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::get('/', function () {
            return redirect()->route('accounts.quotations.index');
        })->name('index');

        // Bank Accounts Management & Live AJAX Routes
        Route::get('/bank-accounts', [QuotationController::class, 'getBankAccounts'])
            ->middleware('permission:account.view')
            ->name('bank-accounts.index');

        Route::post('/bank-accounts', [QuotationController::class, 'storeBankAccount'])
            ->middleware('permission:account.create')
            ->name('bank-accounts.store');

        Route::delete('/bank-accounts/{bankAccount}', [QuotationController::class, 'destroyBankAccount'])
            ->whereNumber('bankAccount')
            ->middleware('permission:account.delete|account.edit')
            ->name('bank-accounts.destroy');

        // Customer Concessions AJAX lookup
        Route::get('/quotations/customer-concessions/{customer}', [QuotationController::class, 'getCustomerConcessions'])
            ->middleware('permission:account.view')
            ->name('quotations.customer-concessions');

        // High-Fidelity Standalone Print View
        Route::get('/quotations/{quotation}/print', [QuotationController::class, 'print'])
            ->middleware('permission:account.view')
            ->name('quotations.print');

        // Quotations CRUD Routes with Granular Permissions
        Route::get('/quotations', [QuotationController::class, 'index'])
            ->middleware('permission:account.view')
            ->name('quotations.index');

        Route::get('/quotations/create', [QuotationController::class, 'create'])
            ->middleware('permission:account.create')
            ->name('quotations.create');

        Route::post('/quotations', [QuotationController::class, 'store'])
            ->middleware('permission:account.create')
            ->name('quotations.store');

        Route::get('/quotations/{quotation}', [QuotationController::class, 'show'])
            ->middleware('permission:account.view')
            ->name('quotations.show');

        Route::get('/quotations/{quotation}/edit', [QuotationController::class, 'edit'])
            ->middleware('permission:account.edit')
            ->name('quotations.edit');

        Route::put('/quotations/{quotation}', [QuotationController::class, 'update'])
            ->middleware('permission:account.edit')
            ->name('quotations.update');

        Route::delete('/quotations/{quotation}', [QuotationController::class, 'destroy'])
            ->middleware('permission:account.delete')
            ->name('quotations.destroy');

        // Centralized Payment Collection Engine
        Route::get('/payments/create', [PaymentCollectionController::class, 'create'])
            ->middleware('permission:account.create')
            ->name('payments.create');

        Route::post('/payments', [PaymentCollectionController::class, 'store'])
            ->middleware('permission:account.create')
            ->name('payments.store');

        Route::get('/payments/customer-dues/{customer}', [PaymentCollectionController::class, 'getCustomerPendingDues'])
            ->middleware('permission:account.view')
            ->name('payments.customer-dues');

        // Official Money Receipt Vouchers & Dedicated Invoice Directories
        Route::get('/proforma-invoices', [PaymentReceiptController::class, 'proformaInvoices'])
            ->middleware('permission:receipt.view|temp_bill.view')
            ->name('receipts.proforma');

        // Standalone Temp Proforma Invoices (zero coupling with receipts, ledger, reports)
        Route::prefix('temp-proforma')->name('temp-proforma.')->group(function () {
            Route::get('/create', [TempProformaInvoiceController::class, 'create'])
                ->middleware('permission:temp_bill.create')
                ->name('create');
            Route::post('/', [TempProformaInvoiceController::class, 'store'])
                ->middleware('permission:temp_bill.create')
                ->name('store');
            Route::get('/{tempProforma}/edit', [TempProformaInvoiceController::class, 'edit'])
                ->middleware('permission:temp_bill.edit')
                ->name('edit');
            Route::put('/{tempProforma}', [TempProformaInvoiceController::class, 'update'])
                ->middleware('permission:temp_bill.edit')
                ->name('update');
            Route::get('/{tempProforma}/print', [TempProformaInvoiceController::class, 'print'])
                ->middleware('permission:temp_bill.view')
                ->name('print');
            Route::delete('/{tempProforma}', [TempProformaInvoiceController::class, 'destroy'])
                ->middleware('permission:temp_bill.delete')
                ->name('destroy');
        });

        // Standalone Temp Tax Invoices (zero coupling with receipts, ledger, reports)
        Route::prefix('temp-tax')->name('temp-tax.')->group(function () {
            Route::get('/create', [TempTaxInvoiceController::class, 'create'])
                ->middleware('permission:temp_bill.create')
                ->name('create');
            Route::post('/', [TempTaxInvoiceController::class, 'store'])
                ->middleware('permission:temp_bill.create')
                ->name('store');
            Route::get('/{tempTax}/edit', [TempTaxInvoiceController::class, 'edit'])
                ->middleware('permission:temp_bill.edit')
                ->name('edit');
            Route::put('/{tempTax}', [TempTaxInvoiceController::class, 'update'])
                ->middleware('permission:temp_bill.edit')
                ->name('update');
            Route::get('/{tempTax}/print', [TempTaxInvoiceController::class, 'print'])
                ->middleware('permission:temp_bill.view')
                ->name('print');
            Route::delete('/{tempTax}', [TempTaxInvoiceController::class, 'destroy'])
                ->middleware('permission:temp_bill.delete')
                ->name('destroy');
        });

        // Standalone Temp Bills, no GST (zero coupling with receipts, ledger, reports)
        Route::prefix('temp-bill')->name('temp-bill.')->group(function () {
            Route::get('/create', [TempBillController::class, 'create'])
                ->middleware('permission:temp_bill.create')
                ->name('create');
            Route::post('/', [TempBillController::class, 'store'])
                ->middleware('permission:temp_bill.create')
                ->name('store');
            Route::get('/{tempBill}/edit', [TempBillController::class, 'edit'])
                ->middleware('permission:temp_bill.edit')
                ->name('edit');
            Route::put('/{tempBill}', [TempBillController::class, 'update'])
                ->middleware('permission:temp_bill.edit')
                ->name('update');
            Route::get('/{tempBill}/print', [TempBillController::class, 'print'])
                ->middleware('permission:temp_bill.view')
                ->name('print');
            Route::delete('/{tempBill}', [TempBillController::class, 'destroy'])
                ->middleware('permission:temp_bill.delete')
                ->name('destroy');
        });

        Route::get('/tax-invoices', [PaymentReceiptController::class, 'taxInvoices'])
            ->middleware('permission:receipt.view')
            ->name('receipts.tax');

        Route::get('/invoices', [PaymentReceiptController::class, 'invoices'])
            ->middleware('permission:receipt.view')
            ->name('receipts.invoice');

        Route::get('/receipts', [PaymentReceiptController::class, 'index'])
            ->middleware('permission:receipt.view')
            ->name('receipts.index');

        Route::get('/receipts/application-history/{type}/{id}', [PaymentReceiptController::class, 'getApplicationReceipts'])
            ->middleware('permission:receipt.view')
            ->name('receipts.application-history');

        // Print several invoices of one project group (Common ID) together
        Route::get('/receipts/combined-print', [PaymentReceiptController::class, 'combinedPrint'])
            ->middleware('permission:receipt.view')
            ->name('receipts.combined-print');
        // One invoice made from several receipts (new PI / TI / Invoice number)
        Route::get('/receipts/combined-invoice/prefill', [PaymentReceiptController::class, 'combinedPrefill'])
            ->middleware('permission:receipt.view')
            ->name('receipts.combined-invoice.prefill');
        Route::post('/receipts/combined-invoice', [PaymentReceiptController::class, 'combinedStore'])
            ->middleware('permission:receipt.view')
            ->name('receipts.combined-invoice.store');
        Route::get('/receipts/combined-invoice/{invoice}', [PaymentReceiptController::class, 'combinedInvoice'])
            ->middleware('permission:receipt.view')
            ->whereNumber('invoice')
            ->name('receipts.combined-invoice');

        Route::get('/receipts/{receipt}/group', [PaymentReceiptController::class, 'group'])
            ->middleware('permission:receipt.view')
            ->name('receipts.group');

        Route::get('/receipts/{receipt}', [PaymentReceiptController::class, 'show'])
            ->middleware('permission:receipt.view')
            ->name('receipts.show');

        Route::get('/receipts/{receipt}/print', [PaymentReceiptController::class, 'print'])
            ->middleware('permission:receipt.view')
            ->name('receipts.print');

        Route::post('/receipts/{receipt}/bank-account', [PaymentReceiptController::class, 'updateBankAccount'])
            ->middleware('permission:receipt.edit')
            ->name('receipts.update-bank-account');

        Route::patch('/receipts/{receipt}/taxbill-lines', [PaymentReceiptController::class, 'updateTaxbillLines'])
            ->middleware(['permission:receipt.view', 'permission:receipt.edit'])
            ->name('receipts.update-taxbill-lines');

        Route::get('/receipts/{receipt}/edit-invoice', [PaymentReceiptController::class, 'editInvoice'])
            ->middleware(['permission:receipt.view', 'permission:receipt.edit'])
            ->name('receipts.edit-invoice');

        Route::patch('/receipts/{receipt}/invoice-content', [PaymentReceiptController::class, 'updateInvoiceContent'])
            ->middleware(['permission:receipt.view', 'permission:receipt.edit'])
            ->name('receipts.update-invoice-content');

        // Customer Financial Ledger & Statement of Account
        Route::get('/ledger', [CustomerLedgerController::class, 'index'])
            ->middleware('permission:account.view')
            ->name('ledger.index');

        Route::get('/ledger/{customer}', [CustomerLedgerController::class, 'show'])
            ->middleware('permission:account.view')
            ->name('ledger.show');

        Route::get('/ledger/{customer}/print', [CustomerLedgerController::class, 'printStatement'])
            ->middleware('permission:account.view')
            ->name('ledger.print');

        // Financial Reports & Reconciliation Engine
        Route::get('/reports', [FinancialReportController::class, 'index'])
            ->middleware('permission:account.view')
            ->name('reports.index');

        Route::get('/reports/export-csv', [FinancialReportController::class, 'exportCsv'])
            ->middleware('permission:account.view')
            ->name('reports.export-csv');

        // Invoice Seal & Signature Management (Manual Upload & Blank Space Mode)
        Route::post('/invoices/seal-upload', [\App\Http\Controllers\Accounts\InvoiceSealController::class, 'upload'])
            ->middleware('permission:account.edit|receipt.edit|temp_bill.edit')
            ->name('invoices.seal.upload');
        Route::post('/invoices/seal-remove', [\App\Http\Controllers\Accounts\InvoiceSealController::class, 'remove'])
            ->middleware('permission:account.edit|receipt.edit|temp_bill.edit')
            ->name('invoices.seal.remove');
        Route::post('/invoices/seal-caption', [\App\Http\Controllers\Accounts\InvoiceSealController::class, 'saveCaption'])
            ->middleware('permission:account.edit|receipt.edit|temp_bill.edit')
            ->name('invoices.seal.caption');
        Route::get('/invoices/seal-status', [\App\Http\Controllers\Accounts\InvoiceSealController::class, 'status'])
            ->middleware('permission:account.view|receipt.view|temp_bill.view')
            ->name('invoices.seal.status');
    });

    // Universal Master Application ID & Bidirectional Pipeline Workflow
    // Read: any department view permission. Write: any department edit permission.
    $pipelineView = 'permission:application.view|mining.view|environment.view|ppt.view|dgps.view|drone.view|ec_certificate.view|ec_compliance.view';
    $pipelineEdit = 'permission:application.edit|mining.edit|environment.edit|ppt.edit|dgps.edit|drone.edit|ec_certificate.edit|ec_compliance.edit';
    Route::prefix('master-pipeline')->name('master-pipeline.')->group(function () use ($pipelineView, $pipelineEdit) {
        Route::get('/', [MasterPipelineController::class, 'index'])->middleware($pipelineView)->name('index');
        Route::get('/timeline/{id}', [MasterPipelineController::class, 'timeline'])->middleware($pipelineView)->name('timeline');
        // POST only: creating a master project changes state.
        Route::post('/create-from-lease/{leaseId}', [MasterPipelineController::class, 'createFromLease'])->middleware($pipelineEdit)->name('create-from-lease');
        Route::post('/forward/{id}', [MasterPipelineController::class, 'forward'])->middleware($pipelineEdit)->name('forward');
        Route::post('/return/{id}', [MasterPipelineController::class, 'returnForCorrection'])->middleware($pipelineEdit)->name('return');
        Route::post('/resubmit/{id}', [MasterPipelineController::class, 'resubmit'])->middleware($pipelineEdit)->name('resubmit');
    });

    // GTMS NABET Accreditation Module (100% Standalone — Zero Cross-Module Coupling)
    Route::get('/nabet', [NabetController::class, 'directory'])
        ->middleware('permission:nabet.view')->name('nabet.directory');
    Route::get('/nabet-infographic/{id?}', [NabetController::class, 'wizard'])
        ->middleware('permission:nabet.view|nabet.create|nabet.edit')->name('nabet.index');
    Route::get('/nabet/view/{id}', [NabetController::class, 'show'])
        ->middleware('permission:nabet.view')->name('nabet.show');
    Route::get('/nabet/view/{id}/print', [NabetController::class, 'print'])
        ->middleware('permission:nabet.view')->name('nabet.print');

    // Standalone NABET Invoices Sub-Module (Decoupled from GTMS Accounts)
    Route::prefix('nabet/invoices')->name('nabet.invoices.')->group(function () {
        Route::get('/', [NabetInvoiceController::class, 'index'])
            ->middleware('permission:nabet.invoice.view')->name('index');
        Route::get('/bank-accounts', [NabetInvoiceController::class, 'bankAccountsIndex'])
            ->middleware('permission:nabet.invoice.view')->name('bank-accounts.index');
        Route::post('/bank-accounts', [NabetInvoiceController::class, 'storeBankAccount'])
            ->middleware('permission:nabet.invoice.create|nabet.invoice.edit')->name('bank-accounts.store');
        Route::put('/bank-accounts/{bankAccount}', [NabetInvoiceController::class, 'updateBankAccount'])
            ->middleware('permission:nabet.invoice.edit')->name('bank-accounts.update');
        Route::post('/bank-accounts/{bankAccount}/default', [NabetInvoiceController::class, 'setDefaultBankAccount'])
            ->middleware('permission:nabet.invoice.edit')->name('bank-accounts.default');
        Route::delete('/bank-accounts/{bankAccount}', [NabetInvoiceController::class, 'destroyBankAccount'])
            ->middleware('permission:nabet.invoice.delete|nabet.invoice.edit')->name('bank-accounts.destroy');

        Route::get('/create/{application?}', [NabetInvoiceController::class, 'create'])
            ->middleware('permission:nabet.invoice.create')->name('create');
        Route::post('/save-step', [NabetInvoiceController::class, 'saveStep'])
            ->middleware('permission:nabet.invoice.create|nabet.invoice.edit')->name('save-step');
        Route::post('/{invoice}/documents', [NabetInvoiceController::class, 'uploadDocuments'])
            ->middleware('permission:nabet.invoice.create|nabet.invoice.edit')->name('documents.upload');
        Route::post('/documents/{document}/replace', [NabetInvoiceController::class, 'replaceDocument'])
            ->middleware('permission:nabet.invoice.edit|nabet.invoice.create')->name('documents.replace');
        Route::get('/documents/{document}/download', [NabetInvoiceController::class, 'downloadDocument'])
            ->middleware('permission:nabet.invoice.view')->name('documents.download');
        Route::delete('/documents/{document}', [NabetInvoiceController::class, 'destroyDocument'])
            ->middleware('permission:nabet.invoice.delete|nabet.invoice.edit|nabet.invoice.create')->name('documents.destroy');
        Route::post('/{invoice}/payments', [NabetInvoiceController::class, 'storePaymentRecord'])
            ->middleware('permission:nabet.invoice.create|nabet.invoice.edit')->name('payments.store');
        Route::delete('/payments/{payment}', [NabetInvoiceController::class, 'destroyPaymentRecord'])
            ->middleware('permission:nabet.invoice.delete|nabet.invoice.edit|nabet.invoice.create')->name('payments.destroy');
        Route::post('/', [NabetInvoiceController::class, 'store'])
            ->middleware('permission:nabet.invoice.create')->name('store');
        Route::get('/{invoice}/edit', [NabetInvoiceController::class, 'edit'])
            ->middleware('permission:nabet.invoice.edit')->name('edit');
        Route::put('/{invoice}', [NabetInvoiceController::class, 'update'])
            ->middleware('permission:nabet.invoice.edit')->name('update');
        Route::get('/{invoice}', [NabetInvoiceController::class, 'show'])
            ->middleware('permission:nabet.invoice.view')->name('show');
        Route::get('/{invoice}/print', [NabetInvoiceController::class, 'print'])
            ->middleware('permission:nabet.invoice.view')->name('print');
        Route::post('/{invoice}/payment', [NabetInvoiceController::class, 'recordPayment'])
            ->middleware('permission:nabet.invoice.edit|nabet.invoice.create')->name('payment');
        Route::post('/{invoice}/bank-account', [NabetInvoiceController::class, 'assignBankAccount'])
            ->middleware('permission:nabet.invoice.edit')->name('bank-account.assign');
        Route::post('/{invoice}/seal', [NabetInvoiceController::class, 'updateSeal'])
            ->middleware('permission:nabet.invoice.edit|nabet.invoice.create')->name('seal.upload');
        Route::delete('/{invoice}/seal', [NabetInvoiceController::class, 'removeSeal'])
            ->middleware('permission:nabet.invoice.edit|nabet.invoice.delete')->name('seal.remove');
        Route::delete('/{invoice}', [NabetInvoiceController::class, 'destroy'])
            ->middleware('permission:nabet.invoice.delete')->name('destroy');
    });

    Route::prefix('nabet/api')->name('nabet.api.')->group(function () {
        Route::post('/applications/save-step', [NabetController::class, 'saveStep'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('save-step');
        Route::delete('/applications/{application}', [NabetController::class, 'destroyApplication'])
            ->middleware('permission:nabet.delete|nabet.manage')->name('applications.destroy');

        Route::post('/applications/{application}/assessments', [NabetController::class, 'storeAssessment'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('assessments.store');
        Route::put('/assessments/{assessment}', [NabetController::class, 'updateAssessment'])
            ->middleware('permission:nabet.edit|nabet.manage')->name('assessments.update');
        Route::post('/assessments/{assessment}/select', [NabetController::class, 'selectAssessment'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('assessments.select');
        Route::delete('/assessments/{assessment}', [NabetController::class, 'destroyAssessment'])
            ->middleware('permission:nabet.edit|nabet.delete|nabet.manage')->name('assessments.destroy');

        Route::post('/applications/{application}/employees', [NabetController::class, 'storeEmployee'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('employees.store');
        Route::put('/employees/{employee}', [NabetController::class, 'updateEmployee'])
            ->middleware('permission:nabet.edit|nabet.manage')->name('employees.update');
        Route::delete('/employees/{employee}', [NabetController::class, 'destroyEmployee'])
            ->middleware('permission:nabet.edit|nabet.delete|nabet.manage')->name('employees.destroy');

        Route::post('/applications/{application}/documents', [NabetController::class, 'uploadDocuments'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('documents.upload');
        Route::post('/documents/{document}/replace', [NabetController::class, 'replaceDocument'])
            ->middleware('permission:nabet.edit|nabet.manage')->name('documents.replace');
        Route::get('/documents/{document}/download', [NabetController::class, 'downloadDocument'])
            ->middleware('permission:nabet.view')->name('documents.download');
        Route::post('/documents/{document}/scrutiny', [NabetController::class, 'updateScrutiny'])
            ->middleware(CorrectionWorkflow::class.':nabet.edit,nabet.manage')->name('documents.scrutiny');
        Route::delete('/documents/{document}', [NabetController::class, 'destroyDocument'])
            ->middleware('permission:nabet.edit|nabet.delete|nabet.manage')->name('documents.destroy');

        Route::post('/applications/{application}/ncs', [NabetController::class, 'storeNc'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('ncs.store');
        Route::patch('/ncs/{nc}/status', [NabetController::class, 'updateNcStatus'])
            ->middleware('permission:nabet.edit|nabet.manage')->name('ncs.status');

        Route::post('/applications/{application}/payments', [NabetController::class, 'storePaymentRecord'])
            ->middleware('permission:nabet.create|nabet.edit|nabet.manage')->name('payments.store');
        Route::delete('/payments/{payment}', [NabetController::class, 'destroyPaymentRecord'])
            ->middleware('permission:nabet.edit|nabet.delete|nabet.manage')->name('payments.destroy');
    });

});

// GTMS Resilient Chunked Upload Engine API Routes
// Authenticated only: these endpoints write files to disk.
Route::middleware('auth')->prefix('api/upload/chunk')->group(function () {
    Route::post('/init', [ChunkUploadController::class, 'init'])->name('api.upload.chunk.init');
    Route::post('/upload', [ChunkUploadController::class, 'uploadChunk'])->name('api.upload.chunk.upload');
    Route::get('/status', [ChunkUploadController::class, 'status'])->name('api.upload.chunk.status');
    Route::post('/assemble', [ChunkUploadController::class, 'assemble'])->name('api.upload.chunk.assemble');
    Route::post('/cancel', [ChunkUploadController::class, 'cancel'])->name('api.upload.chunk.cancel');
    Route::delete('/cancel', [ChunkUploadController::class, 'cancel'])->name('api.upload.chunk.cancel.delete');
});


