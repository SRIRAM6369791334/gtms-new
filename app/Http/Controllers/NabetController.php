<?php

namespace App\Http\Controllers;

use App\Models\Nabet\NabetActivityLog;
use App\Models\Nabet\NabetApplication;
use App\Models\Nabet\NabetAssessmentRecord;
use App\Models\Nabet\NabetDocument;
use App\Models\Nabet\NabetEmployee;
use App\Models\Nabet\NabetNcRecord;
use App\Models\Nabet\NabetPaymentRecord;
use App\Models\Nabet\NabetRepositoryFolder;
use App\Services\ChunkedUploadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class NabetController extends Controller
{
    private const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'rtf', 'ppt', 'pptx',
        'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
        'zip', 'rar', '7z',
        'kml', 'kmz', 't02', 'gpx', 'geojson', 'dwg', 'dxf',
    ];

    /**
     * NABET Applications Directory / Register (/nabet)
     */
    public function directory()
    {
        $applications = NabetApplication::with([
            'selectedAssessment',
            'assessmentRecords',
            'ncRecords',
            'documents',
            'invoices',
        ])->latest()->get();

        $kpis = [
            'total'            => $applications->count(),
            'eia_count'        => $applications->where('category_code', 'EIA')->count(),
            'aea_count'        => $applications->where('category_code', 'AEA')->count(),
            'under_assessment' => $applications->where('status', 'under_assessment')->count(),
            'nc_open'          => NabetNcRecord::where('status', NabetNcRecord::STATUS_OPEN)->count(),
            'accredited'       => $applications->where('status', 'accredited')->count(),
        ];

        $records = $applications->map(function (NabetApplication $app) {
            $repoFoldersPopulated = $app->documents
                ->where('section', NabetDocument::SECTION_REPOSITORY)
                ->pluck('repository_folder_id')
                ->filter()
                ->unique()
                ->count();

            $appDocCatsPopulated = $app->documents
                ->where('section', NabetDocument::SECTION_APPLICATION)
                ->pluck('category_key')
                ->filter()
                ->unique()
                ->count();

            $raCount = $app->assessmentRecords->where('record_type', 'RA')->count();
            $saCount = $app->assessmentRecords->where('record_type', 'SA')->count();
            $activeLabel = $app->selectedAssessment
                ? ($app->selectedAssessment->label . ' (Active)')
                : ($raCount + $saCount > 0 ? 'Unselected' : 'Not Added');

            $org = $app->organization_name ?: 'Untitled Organization';
            $words = preg_split('/\s+/', trim($org));
            $initials = strtoupper(substr($words[0] ?? 'N', 0, 1) . substr($words[1] ?? ($words[0] ?? 'A'), 0, 1));

            $statusLabel = match ($app->status) {
                'accredited'       => 'Accredited',
                'nc_open'          => 'NC Open',
                'under_assessment' => 'Under Assessment',
                default            => 'Draft',
            };

            $latestInvoice = $app->invoices->first();

            return [
                'id'               => $app->id,
                'canOpenEditor'    => (!$app->submitted_at || \App\Support\CompletedEdit::allowed())
                    && auth()->user()->canAny(['nabet.edit', 'nabet.create', 'nabet.manage']),
                'appNo'            => $app->application_no,
                'commonId'         => $app->common_id ?: ('GTMS-' . $app->application_no),
                'initials'         => $initials,
                'org'              => $org,
                'city'             => $app->headquarters_location ?: 'Not specified',
                'ref'              => $app->accreditation_ref ?: '—',
                'catCode'          => $app->category_code ?: 'EIA',
                'catLabel'         => $app->category_name ?: NabetApplication::CATEGORIES['EIA'],
                'assessment'       => $activeLabel,
                'raSaMeta'         => "{$raCount} RA • {$saCount} SA",
                'repoDone'         => $repoFoldersPopulated,
                'appDocsDone'      => $appDocCatsPopulated,
                'ncOpen'           => $app->ncRecords->where('status', 'open')->count(),
                'ncReply'          => $app->ncRecords->where('status', 'reply_submitted')->count(),
                'ncVerified'       => $app->ncRecords->where('status', 'verified')->count(),
                'status'           => $statusLabel,
                'payment'          => ucfirst($app->payment_status ?: 'pending'),
                'applicableAmount' => (float) ($app->applicable_amount ?? 0),
                'paidAmount'       => (float) ($app->paid_amount ?? 0),
                'invoiceId'        => $latestInvoice?->id,
                'invoiceNo'        => $latestInvoice?->invoice_no,
                'invoiceUrl'       => $latestInvoice ? route('nabet.invoices.show', $latestInvoice->id) : null,
                'createInvoiceUrl' => route('nabet.invoices.create', ['application' => $app->id]),
                'currentStep'      => (int) ($app->current_step ?: 1),
                'updated'          => $app->updated_at ? $app->updated_at->diffForHumans() : '—',
            ];
        })->values();

        return view('pages.nabet.directory', [
            'kpis'    => $kpis,
            'records' => $records,
            'applications' => $applications,
        ]);
    }

    /**
     * 10-Step NABET Application Wizard (/nabet-infographic/{id?})
     */
    public function wizard(?int $id = null)
    {
        $application = $id
            ? NabetApplication::with(['assessmentRecords', 'employees', 'ncRecords.ncDocuments', 'ncRecords.replyDocuments', 'documents.employee', 'paymentRecords'])->findOrFail($id)
            : null;

        $allFolders = NabetRepositoryFolder::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $folders = $allFolders->where('group_key', '!=', NabetRepositoryFolder::GROUP_INVOICE_DOC)->values();
        $invoiceFolders = $allFolders->where('group_key', NabetRepositoryFolder::GROUP_INVOICE_DOC)->values();

        $bootstrap = $this->buildWizardBootstrap($application, $folders, $invoiceFolders);

        return view('pages.nabet.index', [
            'application' => $application,
            'bootstrap'   => $bootstrap,
        ]);
    }

    /**
     * NABET Application Detail / Dossier View (/nabet/view/{id})
     */
    public function show(Request $request, string $id)
    {
        if ($request->boolean('print')) {
            return $this->print($id);
        }

        [$application, $folders, $dossierData] = $this->loadDossierPayload($id);
        $invoices = $application->invoices()->latest()->get();

        return view('pages.nabet.show', [
            'application' => $application,
            'dossierData' => $dossierData,
            'invoices'    => $invoices,
        ]);
    }

    /**
     * Official A4 Printable NABET Application Dossier (/nabet/view/{id}/print)
     */
    public function print(string $id)
    {
        [$application, $folders, $dossierData] = $this->loadDossierPayload($id);
        $invoices = $application->invoices()->latest()->get();

        return view('pages.nabet.print', [
            'application' => $application,
            'folders'     => $folders,
            'dossierData' => $dossierData,
            'invoices'    => $invoices,
        ]);
    }

    private function loadDossierPayload(string $id): array
    {
        $application = NabetApplication::with([
            'assessmentRecords',
            'selectedAssessment',
            'employees',
            'ncRecords.ncDocuments',
            'ncRecords.replyDocuments',
            'documents.repositoryFolder',
            'documents.employee',
            'paymentRecords',
            'activityLogs.user',
        ])
            ->where('id', is_numeric($id) ? (int) $id : 0)
            ->orWhere('application_no', $id)
            ->firstOrFail();

        $allFolders = NabetRepositoryFolder::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $folders = $allFolders->where('group_key', '!=', NabetRepositoryFolder::GROUP_INVOICE_DOC)->values();
        $invoiceFolders = $allFolders->where('group_key', NabetRepositoryFolder::GROUP_INVOICE_DOC)->values();

        $dossierData = $this->buildWizardBootstrap($application, $folders, $invoiceFolders);

        return [$application, $folders, $dossierData];
    }

    /**
     * Create or update NABET Application across Steps 1, 2, 8, 9
     */
    public function saveStep(Request $request): JsonResponse
    {
        $step = (int) $request->input('step', 1);
        $appId = $request->input('application_id');

        $application = $appId ? NabetApplication::findOrFail($appId) : null;

        if (!$application) {
            abort_unless($request->user()->canAny(['nabet.create', 'nabet.manage']), 403);
            $application = $this->createFreshApplication($request);
        }

        $userId = Auth::id();

        // Keep the repository and assessment workflow available independently.
        if ($application->submitted_at && (in_array($step, [1, 2, 10], true) || $request->has('category_code'))) {
            \App\Support\CompletedEdit::guard(true, route('nabet.show', $application->id));
        }

        if ($step === 1 || $request->has('category_code')) {
            $code = strtoupper((string) $request->input('category_code', $application->category_code ?: 'EIA'));
            if (!array_key_exists($code, NabetApplication::CATEGORIES)) {
                return response()->json(['status' => 0, 'message' => 'Invalid NABET category selected.'], 422);
            }
            $application->category_code = $code;
            $application->category_name = NabetApplication::CATEGORIES[$code];
            $application->current_step = max($application->current_step, 2);
            $this->logActivity($application, 'category_saved', 'Accreditation Category Saved', "Selected {$application->category_name}");
        }

        if ($step === 2) {
            $validated = $request->validate([
                'organization_name'         => 'required|string|max:255',
                'accreditation_ref'         => 'nullable|string|max:120',
                'headquarters_location'     => 'nullable|string|max:255',
                'organization_details_html' => 'required|string|max:50000',
            ]);
            if (trim(strip_tags((string) $validated['organization_details_html'])) === '') {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Organization Details & Accreditation Profile content is required.',
                    'errors'  => ['organization_details_html' => ['Organization Details & Accreditation Profile content is required.']],
                ], 422);
            }
            $application->fill($validated);
            $application->current_step = max($application->current_step, 3);
            $this->logActivity($application, 'organization_saved', 'Organization Profile Updated', $application->organization_name);
        }

        if ($step === 8) {
            $validated = $request->validate([
                'applicable_amount'                   => 'nullable|numeric|min:0|max:999999999',
                'paid_amount'                         => 'nullable|numeric|min:0|max:999999999',
                'payment_mode'                        => 'nullable|string|max:100',
                'payment_status'                      => 'required|in:pending,partial,paid',
                'transaction_ref'                     => 'nullable|string|max:120',
                'transaction_date'                    => 'nullable|date',
                'payment_remarks'                     => 'nullable|string|max:1000',
                'payment_records'                     => 'nullable|array',
                'payment_records.*.id'                => 'nullable|integer',
                'payment_records.*.applicable_amount' => 'nullable|numeric|min:0|max:999999999',
                'payment_records.*.amount'            => 'nullable|numeric|min:0|max:999999999',
                'payment_records.*.payment_status'    => 'nullable|in:pending,partial,paid',
                'payment_records.*.payment_mode'      => 'nullable|string|max:100',
                'payment_records.*.transaction_date'  => 'nullable|date',
                'payment_records.*.transaction_ref'   => 'nullable|string|max:120',
                'payment_records.*.remarks'           => 'nullable|string|max:1000',
            ]);

            if ($request->has('payment_records')) {
                $cards = collect($validated['payment_records'] ?? [])->values();
                $totalApp = 0.0;
                $hasAnyApp = false;
                $totalPaid = 0.0;
                $nonEmptyCards = [];

                foreach ($cards as $idx => $card) {
                    $cApp = array_key_exists('applicable_amount', $card) && $card['applicable_amount'] !== null && $card['applicable_amount'] !== ''
                        ? round((float) $card['applicable_amount'], 2)
                        : null;
                    $cPaid = round((float) ($card['amount'] ?? 0), 2);
                    $cStatus = strtolower((string) ($card['payment_status'] ?? 'pending'));
                    if (!in_array($cStatus, ['pending', 'partial', 'paid'], true)) {
                        $cStatus = 'pending';
                    }
                    $cMode = trim((string) ($card['payment_mode'] ?? 'Online Portal / NEFT / RTGS')) ?: 'Online Portal / NEFT / RTGS';
                    $cDate = !empty($card['transaction_date']) ? $card['transaction_date'] : null;
                    $cRef = !empty($card['transaction_ref']) ? trim((string) $card['transaction_ref']) : null;
                    $cRem = !empty($card['remarks']) ? trim((string) $card['remarks']) : null;

                    if ($cApp !== null && $cApp > 0 && $cPaid > $cApp + 0.01) {
                        return response()->json([
                            'status'  => 0,
                            'message' => 'Payment Record #' . ($idx + 1) . ': Amount Paid cannot exceed Applicable Amount.',
                        ], 422);
                    }

                    $hasContent = ($cApp !== null && $cApp > 0) || $cPaid > 0 || $cDate !== null || $cRef !== null || $cRem !== null || $cStatus !== 'pending';
                    if (!$hasContent) {
                        continue;
                    }

                    if ($cApp !== null) {
                        $hasAnyApp = true;
                        $totalApp += $cApp;
                    }
                    $totalPaid += $cPaid;

                    $nonEmptyCards[] = [
                        'id'                => !empty($card['id']) ? (int) $card['id'] : null,
                        'applicable_amount' => $cApp,
                        'amount'            => $cPaid,
                        'payment_status'    => $cStatus,
                        'payment_mode'      => $cMode,
                        'transaction_date'  => $cDate,
                        'transaction_ref'   => $cRef,
                        'remarks'           => $cRem,
                    ];
                }

                if ($hasAnyApp && $totalApp > 0 && $totalPaid > $totalApp + 0.01) {
                    return response()->json([
                        'status'  => 0,
                        'message' => 'Total Amount Paid cannot exceed Total Applicable Amount.',
                    ], 422);
                }

                DB::transaction(function () use ($application, $nonEmptyCards, $hasAnyApp, $totalApp, $totalPaid, $validated) {
                    $keptIds = [];
                    foreach ($nonEmptyCards as $row) {
                        $existing = $row['id']
                            ? $application->paymentRecords()->where('id', $row['id'])->first()
                            : null;
                        $payload = [
                            'applicable_amount' => $row['applicable_amount'],
                            'amount'            => $row['amount'],
                            'payment_status'    => $row['payment_status'],
                            'payment_mode'      => $row['payment_mode'],
                            'transaction_date'  => $row['transaction_date'],
                            'transaction_ref'   => $row['transaction_ref'],
                            'remarks'           => $row['remarks'],
                        ];
                        if ($existing) {
                            $existing->update($payload);
                            $keptIds[] = $existing->id;
                        } else {
                            $payload['created_by'] = Auth::id();
                            $created = $application->paymentRecords()->create($payload);
                            $keptIds[] = $created->id;
                        }
                    }

                    $application->paymentRecords()
                        ->when(!empty($keptIds), fn ($q) => $q->whereNotIn('id', $keptIds))
                        ->delete();

                    $lastCard = !empty($nonEmptyCards) ? end($nonEmptyCards) : null;
                    $derivedStatus = count($nonEmptyCards) === 1
                        ? $lastCard['payment_status']
                        : $validated['payment_status'];

                    $application->applicable_amount = $hasAnyApp ? round($totalApp, 2) : null;
                    $application->paid_amount = round($totalPaid, 2);
                    $application->payment_status = $derivedStatus;
                    $application->payment_mode = $lastCard['payment_mode'] ?? ($validated['payment_mode'] ?: $application->payment_mode);
                    $application->transaction_date = $lastCard['transaction_date'] ?? null;
                    $application->transaction_ref = $lastCard['transaction_ref'] ?? null;
                    $application->payment_remarks = $lastCard['remarks'] ?? null;
                });
            } else {
                $hasRecords = $application->paymentRecords()->exists();
                $computedPaid = $hasRecords
                    ? round((float) $application->paymentRecords()->sum('amount'), 2)
                    : round((float) ($validated['paid_amount'] ?? 0), 2);

                if (isset($validated['applicable_amount']) && (float) $validated['applicable_amount'] > 0 && $computedPaid > (float) $validated['applicable_amount'] + 0.01) {
                    return response()->json([
                        'status'  => 0,
                        'message' => 'Paid amount cannot exceed applicable amount.',
                        'errors'  => ['paid_amount' => ['Paid amount cannot exceed applicable amount.']],
                    ], 422);
                }
                $application->applicable_amount = $validated['applicable_amount'] ?? $application->applicable_amount;
                $application->paid_amount = $computedPaid;
                $application->payment_status = $validated['payment_status'];
                if (!$hasRecords) {
                    $application->payment_mode = $validated['payment_mode'] ?: $application->payment_mode;
                    $application->transaction_ref = $validated['transaction_ref'] ?? null;
                    $application->transaction_date = $validated['transaction_date'] ?? null;
                    $application->payment_remarks = $validated['payment_remarks'] ?? null;
                }
            }
            $application->current_step = max($application->current_step, 9);
            $this->logActivity($application, 'payment_updated', 'Payment Details Saved', "Status: {$application->payment_status}");
        }

        if ($step === 10) {
            $request->validate([
                'declaration_accepted' => 'accepted',
            ]);
            if (trim((string) $application->organization_name) === '') {
                return response()->json([
                    'status'  => 0,
                    'message' => 'Organization Name (Step 2) is required before final submission.',
                    'errors'  => ['organization_name' => ['Organization Name (Step 2) is required before final submission.']],
                ], 422);
            }
            $application->declaration_accepted = true;
            $application->submitted_at = $application->submitted_at ?: now();
            $application->current_step = 10;
            $hasOpenNc = $application->ncRecords()->where('status', 'open')->exists();
            $hasCert = $application->resultCertificates()->exists();
            $application->status = $hasCert ? 'accredited' : ($hasOpenNc ? 'nc_open' : 'under_assessment');
            $this->logActivity($application, 'submitted', 'Application Submitted', "NABET application {$application->application_no} submitted.");
        }

        $application->updated_by = $userId;
        $application->save();

        return response()->json([
            'status'          => 1,
            'message'         => 'Saved successfully.',
            'application_id'  => $application->id,
            'application_no'  => $application->application_no,
            'common_id'       => $application->common_id,
            'app_status'      => $application->status,
            'show_url'        => route('nabet.show', ['id' => $application->id]),
            'payment_records' => $step === 8
                ? $application->paymentRecords()->get()->map(fn ($r) => $this->formatPaymentRecord($r))->values()->all()
                : null,
        ]);
    }

    /**
     * Step 3: Add RA or SA Assessment Record
     */
    public function storeAssessment(Request $request, NabetApplication $application): JsonResponse
    {
        $validated = $request->validate([
            'record_type'   => 'required|in:RA,SA',
            'serial_number' => 'required|integer|min:1|max:9999',
        ]);

        $exists = $application->assessmentRecords()
            ->where('record_type', $validated['record_type'])
            ->where('serial_number', $validated['serial_number'])
            ->exists();

        if ($exists) {
            return response()->json([
                'status'  => 0,
                'message' => "{$validated['record_type']}-{$validated['serial_number']} already exists.",
            ], 422);
        }

        $record = $application->assessmentRecords()->create([
            'record_type'   => $validated['record_type'],
            'serial_number' => $validated['serial_number'],
            'label'         => "{$validated['record_type']}-{$validated['serial_number']}",
            'status'        => 'active',
        ]);

        $application->update([
            'selected_assessment_id' => $record->id,
            'current_step'           => max($application->current_step, 4),
            'updated_by'             => Auth::id(),
        ]);

        $this->logActivity($application, 'assessment_added', "{$record->label} Record Added", "Added and selected {$record->label}");

        return response()->json(['status' => 1, 'record' => $this->formatAssessment($record)]);
    }

    public function updateAssessment(Request $request, NabetAssessmentRecord $assessment): JsonResponse
    {
        $validated = $request->validate([
            'serial_number' => 'required|integer|min:1|max:9999',
        ]);

        $duplicate = NabetAssessmentRecord::where('nabet_application_id', $assessment->nabet_application_id)
            ->where('record_type', $assessment->record_type)
            ->where('serial_number', $validated['serial_number'])
            ->where('id', '!=', $assessment->id)
            ->exists();

        if ($duplicate) {
            return response()->json(['status' => 0, 'message' => 'That serial number already exists.'], 422);
        }

        $assessment->update([
            'serial_number' => $validated['serial_number'],
            'label'         => "{$assessment->record_type}-{$validated['serial_number']}",
        ]);

        return response()->json(['status' => 1, 'record' => $this->formatAssessment($assessment)]);
    }

    public function selectAssessment(NabetAssessmentRecord $assessment): JsonResponse
    {
        $assessment->application()->update([
            'selected_assessment_id' => $assessment->id,
            'updated_by'             => Auth::id(),
        ]);

        return response()->json(['status' => 1, 'selected_id' => $assessment->id]);
    }

    public function destroyAssessment(NabetAssessmentRecord $assessment): JsonResponse
    {
        $app = $assessment->application;
        $wasSelected = ($app && $app->selected_assessment_id === $assessment->id);
        $assessment->delete();

        if ($wasSelected && $app) {
            $fallback = $app->assessmentRecords()->first();
            $app->update(['selected_assessment_id' => $fallback?->id]);
        }

        return response()->json([
            'status'      => 1,
            'selected_id' => $app?->fresh()?->selected_assessment_id,
        ]);
    }

    /**
     * Step 4: Add, rename, or remove an Employee (each gets 4.1–4.7 document slots)
     */
    public function storeEmployee(Request $request, NabetApplication $application): JsonResponse
    {
        $validated = $request->validate([
            'employee_name' => 'required|string|max:150',
            'designation'   => 'nullable|string|max:120',
        ]);

        $nextOrder = (int) $application->employees()->withTrashed()->max('sort_order') + 1;
        $emp = $application->employees()->create([
            'employee_name' => trim($validated['employee_name']),
            'designation'   => !empty($validated['designation']) ? trim($validated['designation']) : null,
            'sort_order'    => $nextOrder,
            'created_by'    => Auth::id(),
        ]);

        $this->logActivity($application, 'employee_added', 'Employee Added (Step 4)', $emp->employee_name);

        return response()->json([
            'status'   => 1,
            'employee' => $this->formatEmployee($emp, collect()),
        ]);
    }

    public function updateEmployee(Request $request, NabetEmployee $employee): JsonResponse
    {
        $validated = $request->validate([
            'employee_name' => 'required|string|max:150',
            'designation'   => 'nullable|string|max:120',
        ]);

        $employee->update([
            'employee_name' => trim($validated['employee_name']),
            'designation'   => array_key_exists('designation', $validated) && trim((string) $validated['designation']) !== ''
                ? trim((string) $validated['designation'])
                : null,
        ]);

        $docs = $employee->documents()->where('section', NabetDocument::SECTION_APPLICATION)->get();
        $this->logActivity($employee->application, 'employee_updated', 'Employee Updated (Step 4)', $employee->employee_name);

        return response()->json([
            'status'   => 1,
            'employee' => $this->formatEmployee($employee->fresh(), $docs),
        ]);
    }

    public function destroyEmployee(NabetEmployee $employee): JsonResponse
    {
        $app = $employee->application;
        $name = $employee->employee_name;

        $employee->documents()->get()->each(function (NabetDocument $doc) {
            if ($doc->file_path && File::exists(public_path($doc->file_path))) {
                File::delete(public_path($doc->file_path));
            }
            $doc->delete();
        });

        $employee->delete();

        if ($app) {
            $this->logActivity($app, 'employee_removed', 'Employee Removed (Step 4)', $name);
        }

        return response()->json(['status' => 1]);
    }

    /**
     * Steps 4, 5, 6, 7: Multi-Attachment Document Upload
     */
    public function uploadDocuments(Request $request, NabetApplication $application, ChunkedUploadService $chunkService): JsonResponse
    {
        $request->validate([
            'section'              => 'required|in:application_doc,nc_doc,nc_reply,repository,invoice_doc,result_certificate',
            'category_key'         => 'nullable|string|max:64',
            'repository_folder_id' => 'nullable|integer|exists:nabet_repository_folders,id',
            'nc_record_id'         => 'nullable|integer|exists:nabet_nc_records,id',
            'nabet_employee_id'    => 'nullable|integer|exists:nabet_employees,id',
            'document_title'       => 'nullable|string|max:255',
            'files'                => 'required_without:upload_tokens|array|min:1',
            'files.*'              => 'file|max:52428800',
            'upload_tokens'        => 'required_without:files|array|min:1',
            'upload_tokens.*'      => 'string|max:120',
        ]);

        $employeeId = $request->input('nabet_employee_id') ? (int) $request->input('nabet_employee_id') : null;
        if ($employeeId !== null) {
            $belongsToApp = $application->employees()->whereKey($employeeId)->exists();
            if (!$belongsToApp) {
                return response()->json(['status' => 0, 'message' => 'Selected employee does not belong to this application.'], 422);
            }
        }

        $section = $request->input('section');
        $saved = [];
        $baseTitle = trim((string) $request->input('document_title', ''));
        $directFiles = $request->file('files') ?? [];
        $tokens = $request->input('upload_tokens', []);
        $totalCount = count($directFiles) + count($tokens);
        $counter = 0;

        foreach ($directFiles as $uploadedFile) {
            $counter++;
            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                return response()->json([
                    'status'  => 0,
                    'message' => "Unsupported file type .{$ext} ({$uploadedFile->getClientOriginalName()}).",
                ], 422);
            }

            $stored = $this->storeUploadedFile($application, $section, $uploadedFile);
            $docTitle = $baseTitle !== ''
                ? ($totalCount > 1 ? "{$baseTitle} ({$counter})" : $baseTitle)
                : pathinfo($uploadedFile->getClientOriginalName(), PATHINFO_FILENAME);

            $doc = $application->documents()->create([
                'section'              => $section,
                'category_key'         => $request->input('category_key'),
                'repository_folder_id' => $request->input('repository_folder_id'),
                'nc_record_id'         => $request->input('nc_record_id'),
                'nabet_employee_id'    => $employeeId,
                'document_title'       => $docTitle,
                'file_name'            => $uploadedFile->getClientOriginalName(),
                'file_path'            => $stored['path'],
                'file_size'            => $stored['size'],
                'mime_type'            => $stored['mime'],
                'scrutiny_status'      => 'pending',
                'uploaded_by'          => Auth::id(),
            ]);

            $saved[] = $this->formatDocument($doc);
        }

        foreach ($tokens as $token) {
            $counter++;
            $assembled = $chunkService->assembleFile($token, "nabet/{$application->application_no}/{$section}", null);
            $origName = (string) ($assembled['file_name'] ?? 'document.bin');
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                if (!empty($assembled['full_path']) && File::exists($assembled['full_path'])) {
                    File::delete($assembled['full_path']);
                }
                return response()->json([
                    'status'  => 0,
                    'message' => "Unsupported file type .{$ext} ({$origName}).",
                ], 422);
            }

            $docTitle = $baseTitle !== ''
                ? ($totalCount > 1 ? "{$baseTitle} ({$counter})" : $baseTitle)
                : pathinfo($origName, PATHINFO_FILENAME);

            $mime = (!empty($assembled['full_path']) && File::exists($assembled['full_path']))
                ? (mime_content_type($assembled['full_path']) ?: 'application/octet-stream')
                : 'application/octet-stream';

            $doc = $application->documents()->create([
                'section'              => $section,
                'category_key'         => $request->input('category_key'),
                'repository_folder_id' => $request->input('repository_folder_id'),
                'nc_record_id'         => $request->input('nc_record_id'),
                'nabet_employee_id'    => $employeeId,
                'document_title'       => $docTitle,
                'file_name'            => $origName,
                'file_path'            => $assembled['file_path'],
                'file_size'            => (int) ($assembled['file_size'] ?? 0),
                'mime_type'            => $mime,
                'scrutiny_status'      => 'pending',
                'uploaded_by'          => Auth::id(),
            ]);

            $saved[] = $this->formatDocument($doc);
        }

        // Auto-advance NC status from open -> reply_submitted when reply uploaded
        if ($section === NabetDocument::SECTION_NC_REPLY && $request->filled('nc_record_id')) {
            $nc = NabetNcRecord::find($request->input('nc_record_id'));
            if ($nc && $nc->status === NabetNcRecord::STATUS_OPEN) {
                $nc->update(['status' => NabetNcRecord::STATUS_REPLY_SUBMITTED, 'replied_date' => now()->toDateString()]);
            }
        }

        $this->logActivity($application, 'document_uploaded', 'Document(s) Uploaded', count($saved) . " file(s) uploaded to {$section}");

        return response()->json(['status' => 1, 'documents' => $saved]);
    }

    /**
     * Replace / Re-upload an existing document file
     */
    public function replaceDocument(Request $request, NabetDocument $document): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:52428800',
        ]);

        $uploadedFile = $request->file('file');
        $ext = strtolower($uploadedFile->getClientOriginalExtension());
        if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            return response()->json(['status' => 0, 'message' => "Unsupported file type .{$ext}."], 422);
        }

        $oldFullPath = public_path($document->file_path);
        if ($document->file_path && File::exists($oldFullPath)) {
            File::delete($oldFullPath);
        }

        $stored = $this->storeUploadedFile($document->application, $document->section, $uploadedFile);
        $document->update([
            'file_name'       => $uploadedFile->getClientOriginalName(),
            'file_path'       => $stored['path'],
            'file_size'       => $stored['size'],
            'mime_type'       => $stored['mime'],
            'scrutiny_status' => 'pending',
            'uploaded_by'     => Auth::id(),
        ]);

        $this->logActivity($document->application, 'document_replaced', 'Document Replaced', $document->document_title);

        return response()->json(['status' => 1, 'document' => $this->formatDocument($document->fresh())]);
    }

    /**
     * View (inline) or Download an uploaded NABET document
     */
    public function downloadDocument(Request $request, NabetDocument $document)
    {
        $fullPath = public_path($document->file_path);
        abort_unless($document->file_path && File::exists($fullPath), 404, 'File not found on server.');

        if ($request->boolean('inline')) {
            return response()->file($fullPath, [
                'Content-Disposition' => 'inline; filename="' . addslashes($document->file_name) . '"',
            ]);
        }

        return response()->download($fullPath, $document->file_name);
    }

    /**
     * Update Dossier Document Scrutiny Status (verified / flagged / pending)
     */
    public function updateScrutiny(Request $request, NabetDocument $document): JsonResponse
    {
        $validated = $request->validate([
            'scrutiny_status'  => 'required|in:pending,verified,flagged',
            'scrutiny_remarks' => 'nullable|string|max:500',
        ]);

        $document->update($validated);
        $this->logActivity($document->application, 'document_scrutiny', 'Document Scrutiny Updated', "{$document->document_title} marked {$validated['scrutiny_status']}");

        return response()->json(['status' => 1, 'document' => $this->formatDocument($document->fresh())]);
    }

    /**
     * Remove a document (unlink file + soft delete)
     */
    public function destroyDocument(NabetDocument $document): JsonResponse
    {
        $fullPath = public_path($document->file_path);
        if ($document->file_path && File::exists($fullPath)) {
            File::delete($fullPath);
        }
        $app = $document->application;
        $title = $document->document_title;
        $document->delete();

        if ($app) {
            $this->logActivity($app, 'document_removed', 'Document Removed', $title);
        }

        return response()->json(['status' => 1]);
    }

    /**
     * Step 5: Create New NC Record (with optional attached NC files)
     */
    public function storeNc(Request $request, NabetApplication $application): JsonResponse
    {
        $request->validate([
            'title'       => 'required|string|max:255',
            'description' => 'nullable|string|max:2000',
            'files'       => 'nullable|array',
            'files.*'     => 'file|max:52428800',
        ]);

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                if (!in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
                    return response()->json([
                        'status'  => 0,
                        'message' => "Unsupported file type .{$ext} ({$file->getClientOriginalName()}).",
                    ], 422);
                }
            }
        }

        $nextNum = $application->ncRecords()->withTrashed()->count() + 1;
        $ncCode = 'NC-' . str_pad((string) $nextNum, 2, '0', STR_PAD_LEFT);

        $nc = $application->ncRecords()->create([
            'nc_code'     => $ncCode,
            'title'       => trim((string) $request->input('title')),
            'description' => $request->input('description'),
            'status'      => NabetNcRecord::STATUS_OPEN,
            'raised_date' => now()->toDateString(),
        ]);

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $stored = $this->storeUploadedFile($application, NabetDocument::SECTION_NC_DOC, $file);
                $application->documents()->create([
                    'section'        => NabetDocument::SECTION_NC_DOC,
                    'nc_record_id'   => $nc->id,
                    'document_title' => $nc->title,
                    'file_name'      => $file->getClientOriginalName(),
                    'file_path'      => $stored['path'],
                    'file_size'      => $stored['size'],
                    'mime_type'      => $stored['mime'],
                    'uploaded_by'    => Auth::id(),
                ]);
            }
        }

        $nc->load(['ncDocuments', 'replyDocuments']);
        $this->logActivity($application, 'nc_created', "{$nc->nc_code} Recorded", $nc->title);

        return response()->json(['status' => 1, 'nc' => $this->formatNc($nc)]);
    }

    /**
     * Step 5: Update NC Status (open / reply_submitted / verified)
     */
    public function updateNcStatus(Request $request, NabetNcRecord $nc): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:open,reply_submitted,verified',
        ]);

        $updates = ['status' => $validated['status']];
        if ($validated['status'] === 'reply_submitted' && !$nc->replied_date) {
            $updates['replied_date'] = now()->toDateString();
        }
        if ($validated['status'] === 'verified') {
            $updates['verified_date'] = now()->toDateString();
        }

        $nc->update($updates);
        $this->logActivity($nc->application, 'nc_status_updated', "{$nc->nc_code} Status Updated", "Marked as {$validated['status']}");

        return response()->json(['status' => 1, 'nc' => $this->formatNc($nc->fresh(['ncDocuments', 'replyDocuments']))]);
    }

    /**
     * Archive / Soft-delete a NABET Application from Directory
     */
    public function destroyApplication(NabetApplication $application): JsonResponse
    {
        $trash = app(\App\Services\ApplicationTrash::class);
        $trash->authorize();
        $input = request()->validate(['reason'=>'required|string|max:1000','token'=>'required|string|size:64','confirm'=>'accepted']);
        $trash->apply('nabet', $application->id, 'trash', $input);
        return response()->json(['status'=>1,'message'=>'Moved to Trash']);
    }

    /**
     * Step 8: Add a Payment Transaction Record to NABET Application
     */
    public function storePaymentRecord(Request $request, NabetApplication $application): JsonResponse
    {
        $validated = $request->validate([
            'amount'            => 'required|numeric|min:0.01|max:999999999',
            'applicable_amount' => 'nullable|numeric|min:0|max:999999999',
            'payment_mode'      => 'required|string|max:100',
            'transaction_date'  => 'nullable|date',
            'transaction_ref'   => 'nullable|string|max:120',
            'remarks'           => 'nullable|string|max:1000',
        ]);

        if (array_key_exists('applicable_amount', $validated) && $validated['applicable_amount'] !== null) {
            $application->applicable_amount = round((float) $validated['applicable_amount'], 2);
            $application->save();
        }

        $currentPaid = round((float) $application->paymentRecords()->sum('amount'), 2);
        $newTotal = round($currentPaid + (float) $validated['amount'], 2);
        $appCap = $application->applicable_amount !== null ? (float) $application->applicable_amount : null;

        if ($appCap !== null && $appCap > 0 && $newTotal > $appCap + 0.01) {
            return response()->json([
                'status'  => 0,
                'message' => 'Total paid (₹' . inr($newTotal) . ') cannot exceed Applicable Amount (₹' . inr($appCap) . ').',
            ], 422);
        }

        $record = $application->paymentRecords()->create([
            'applicable_amount' => $validated['applicable_amount'] !== null ? round((float) $validated['applicable_amount'], 2) : null,
            'amount'            => round((float) $validated['amount'], 2),
            'payment_status'    => ($appCap !== null && $appCap > 0 && $newTotal < $appCap) ? 'partial' : 'paid',
            'payment_mode'      => trim($validated['payment_mode']),
            'transaction_date'  => $validated['transaction_date'] ?? null,
            'transaction_ref'   => !empty($validated['transaction_ref']) ? trim($validated['transaction_ref']) : null,
            'remarks'           => !empty($validated['remarks']) ? trim($validated['remarks']) : null,
            'created_by'        => Auth::id(),
        ]);

        $summary = $this->recalculateApplicationPayments($application);
        $this->logActivity($application, 'payment_record_added', 'Payment Record Added', '₹' . inr((float) $record->amount) . " ({$record->payment_mode})");

        return response()->json([
            'status'  => 1,
            'record'  => $this->formatPaymentRecord($record),
            'summary' => $summary,
        ]);
    }

    /**
     * Step 8: Delete a Payment Transaction Record from NABET Application
     */
    public function destroyPaymentRecord(NabetPaymentRecord $payment): JsonResponse
    {
        $app = $payment->application;
        $amt = (float) $payment->amount;
        $payment->delete();

        $summary = $app ? $this->recalculateApplicationPayments($app) : null;
        if ($app) {
            $this->logActivity($app, 'payment_record_removed', 'Payment Record Removed', '₹' . inr($amt));
        }

        return response()->json(['status' => 1, 'summary' => $summary]);
    }

    private function recalculateApplicationPayments(NabetApplication $application): array
    {
        $records = $application->paymentRecords()->get();
        $totalPaid = round((float) $records->sum('amount'), 2);
        $latest = $records->last();
        $applicable = $application->applicable_amount !== null ? (float) $application->applicable_amount : null;

        $status = 'pending';
        if ($totalPaid > 0) {
            $status = ($applicable !== null && $applicable > 0 && $totalPaid < $applicable) ? 'partial' : 'paid';
        }

        $application->update([
            'paid_amount'      => $totalPaid,
            'payment_status'   => $status,
            'payment_mode'     => $latest?->payment_mode ?? $application->payment_mode,
            'transaction_date' => $latest?->transaction_date,
            'transaction_ref'  => $latest?->transaction_ref,
            'payment_remarks'  => $latest?->remarks ?? $application->payment_remarks,
        ]);

        return [
            'applicable_amount' => $application->applicable_amount,
            'paid_amount'       => $totalPaid,
            'payment_status'    => $status,
        ];
    }

    private function formatPaymentRecord(NabetPaymentRecord $r): array
    {
        return [
            'id'                => $r->id,
            'applicable_amount' => $r->applicable_amount !== null ? (float) $r->applicable_amount : null,
            'amount'            => (float) $r->amount,
            'payment_status'    => $r->payment_status ?: 'pending',
            'payment_mode'      => $r->payment_mode ?: 'Online Portal / NEFT / RTGS',
            'transaction_date'  => $r->transaction_date ? $r->transaction_date->format('Y-m-d') : '',
            'date_label'        => $r->transaction_date ? $r->transaction_date->format('d M Y') : '—',
            'transaction_ref'   => $r->transaction_ref ?: '',
            'remarks'           => $r->remarks ?: '',
        ];
    }

    /* ======================================================================
       PRIVATE HELPERS
       ====================================================================== */

    private function createFreshApplication(Request $request): NabetApplication
    {
        $year = date('Y');
        $prefix = "NABET-{$year}-";
        $latest = NabetApplication::withTrashed()
            ->where('application_no', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('application_no');

        $seq = $latest ? ((int) substr($latest, strlen($prefix)) + 1) : 1;
        $appNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
        $code = strtoupper((string) $request->input('category_code', 'EIA'));
        if (!array_key_exists($code, NabetApplication::CATEGORIES)) {
            $code = 'EIA';
        }

        $app = NabetApplication::create([
            'application_no' => $appNo,
            'common_id'      => 'GTMS-' . $appNo,
            'category_code'  => $code,
            'category_name'  => NabetApplication::CATEGORIES[$code],
            'current_step'   => 1,
            'status'         => 'draft',
            'created_by'     => Auth::id(),
            'updated_by'     => Auth::id(),
        ]);

        $this->logActivity($app, 'created', 'NABET Application Created', "Initialized {$app->application_no} ({$app->category_name})");

        return $app;
    }

    private function storeUploadedFile(NabetApplication $application, string $section, $file): array
    {
        $dirRel = "uploads/nabet/{$application->application_no}/{$section}";
        $dirAbs = public_path($dirRel);
        if (!File::isDirectory($dirAbs)) {
            File::makeDirectory($dirAbs, 0755, true);
        }

        $safeBase = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document';
        $ext = strtolower($file->getClientOriginalExtension());
        $storedName = time() . '_' . Str::random(5) . '_' . $safeBase . '.' . $ext;
        $size = (int) $file->getSize();
        $mime = $file->getClientMimeType();

        $file->move($dirAbs, $storedName);

        return [
            'path' => "{$dirRel}/{$storedName}",
            'size' => $size,
            'mime' => $mime,
        ];
    }

    private function buildWizardBootstrap(?NabetApplication $application, $folders, $invoiceFolders = null): array
    {
        $docs = $application ? $application->documents : collect();

        $appDocs = $docs->where('section', NabetDocument::SECTION_APPLICATION);
        $step4Categories = $this->buildStep4Categories($appDocs);
        $step4UnassignedCategories = $this->buildStep4Categories(
            $appDocs->filter(fn ($d) => empty($d->nabet_employee_id))
        );
        $step4Employees = $application
            ? $application->employees->map(function (NabetEmployee $emp) use ($appDocs) {
                return $this->formatEmployee(
                    $emp,
                    $appDocs->where('nabet_employee_id', $emp->id)
                );
            })->values()->all()
            : [];

        $repoCategories = $this->buildGroupedFolders($folders, $docs, NabetDocument::SECTION_REPOSITORY, ['A', 'B', 'C', 'D', 'E'], 'cat');
        $invoiceDocCategories = $this->buildGroupedFolders($invoiceFolders ?? collect(), $docs, NabetDocument::SECTION_INVOICE_DOC, ['A', 'B'], 'invCat', true);

        $raRecords = $application
            ? $application->assessmentRecords->where('record_type', 'RA')->values()->map(fn ($r) => $this->formatAssessment($r))->all()
            : [];
        $saRecords = $application
            ? $application->assessmentRecords->where('record_type', 'SA')->values()->map(fn ($r) => $this->formatAssessment($r))->all()
            : [];

        $ncThreads = $application
            ? $application->ncRecords->values()->map(fn ($nc) => $this->formatNc($nc))->all()
            : [];

        $resultFiles = $docs
            ->where('section', NabetDocument::SECTION_RESULT)
            ->values()
            ->map(fn ($d) => $this->formatDocument($d))
            ->all();

        return [
            'application' => $application ? [
                'id'                        => $application->id,
                'application_no'            => $application->application_no,
                'common_id'                 => $application->common_id,
                'category_code'             => $application->category_code,
                'category_name'             => $application->category_name,
                'organization_name'         => $application->organization_name ?? '',
                'accreditation_ref'         => $application->accreditation_ref ?? '',
                'headquarters_location'     => $application->headquarters_location ?? '',
                'organization_details_html' => $application->organization_details_html ?? '',
                'selected_assessment_id'    => $application->selected_assessment_id,
                'applicable_amount'         => $application->applicable_amount,
                'paid_amount'               => $application->paid_amount,
                'payment_mode'              => $application->payment_mode ?? 'Online Portal / NEFT / RTGS',
                'payment_status'            => $application->payment_status ?? 'pending',
                'transaction_ref'           => $application->transaction_ref ?? '',
                'transaction_date'          => $application->transaction_date ? $application->transaction_date->format('Y-m-d') : '',
                'payment_remarks'           => $application->payment_remarks ?? '',
                'current_step'              => (int) $application->current_step,
                'status'                    => $application->status,
                'declaration_accepted'      => (bool) $application->declaration_accepted,
            ] : null,
            'raRecords'                 => $raRecords,
            'saRecords'                 => $saRecords,
            'step4Categories'           => $step4Categories,
            'step4Employees'            => $step4Employees,
            'step4UnassignedCategories' => $step4UnassignedCategories,
            'ncThreads'                 => $ncThreads,
            'repoCategories'            => $repoCategories,
            'invoiceDocCategories'      => $invoiceDocCategories,
            'step7ResultsFiles'         => $resultFiles,
            'paymentRecords'            => $application ? $application->paymentRecords->map(fn ($r) => $this->formatPaymentRecord($r))->values()->all() : [],
            'endpoints'        => [
                'saveStep'  => route('nabet.api.save-step'),
                'baseApi'   => url('/nabet/api'),
                'directory' => route('nabet.directory'),
            ],
        ];
    }

    private function buildGroupedFolders($folders, $docs, string $section, array $categoryCodes, string $idPrefix, bool $withExtraFiles = false): array
    {
        $grouped = $folders->groupBy('category_code');
        $categories = [];

        foreach ($categoryCodes as $catCode) {
            $catList = $grouped->get($catCode, collect());
            if ($catList->isEmpty()) {
                continue;
            }
            $first = $catList->first();
            $item = [
                'id'      => $idPrefix . $catCode,
                'code'    => $catCode,
                'title'   => $first->category_name,
                'color'   => $first->category_color,
                'folders' => $catList->map(function (NabetRepositoryFolder $f) use ($docs, $section) {
                    $fDocs = $docs
                        ->where('section', $section)
                        ->where('repository_folder_id', $f->id)
                        ->values()
                        ->map(fn ($d) => $this->formatDocument($d))
                        ->all();

                    return [
                        'uid'    => (string) $f->id,
                        'id'     => $f->id,
                        'serial' => str_pad((string) $f->serial_no, 2, '0', STR_PAD_LEFT),
                        'code'   => $f->folder_code,
                        'name'   => $f->folder_name,
                        'files'  => $fDocs,
                    ];
                })->values()->all(),
            ];

            if ($withExtraFiles) {
                $item['extraFiles'] = $docs
                    ->where('section', $section)
                    ->whereNull('repository_folder_id')
                    ->where('category_key', $catCode)
                    ->values()
                    ->map(fn ($d) => $this->formatDocument($d))
                    ->all();
            }

            $categories[] = $item;
        }

        return $categories;
    }

    private function formatAssessment(NabetAssessmentRecord $r): array
    {
        return [
            'id'     => $r->id,
            'type'   => $r->record_type,
            'number' => (int) $r->serial_number,
            'label'  => $r->label,
            'status' => ucfirst($r->status ?: 'recorded'),
        ];
    }

    private function buildStep4Categories($appDocs): array
    {
        $categories = [];
        foreach (NabetApplication::APPLICATION_DOC_CATEGORIES as $key => $meta) {
            $catFiles = $appDocs
                ->where('category_key', $key)
                ->values()
                ->map(fn ($d) => $this->formatDocument($d))
                ->all();

            $categories[] = [
                'key'   => $key,
                'num'   => $meta['num'],
                'title' => $meta['title'],
                'files' => $catFiles,
            ];
        }
        return $categories;
    }

    private function formatEmployee(NabetEmployee $emp, $appDocs): array
    {
        return [
            'id'          => $emp->id,
            'name'        => $emp->employee_name,
            'designation' => $emp->designation ?: '',
            'categories'  => $this->buildStep4Categories($appDocs),
        ];
    }

    private function formatDocument(NabetDocument $d): array
    {
        $bytes = (int) ($d->file_size ?? 0);
        $size = $bytes >= 1048576
            ? round($bytes / 1048576, 1) . ' MB'
            : max(1, (int) round($bytes / 1024)) . ' KB';

        return [
            'id'               => $d->id,
            'section'          => $d->section,
            'category_key'     => $d->category_key,
            'employee_id'      => $d->nabet_employee_id,
            'employee_name'    => $d->employee?->employee_name,
            'title'            => $d->document_title,
            'name'             => $d->file_name,
            'size'             => $size,
            'date'             => $d->created_at ? $d->created_at->format('d M Y, h:i A') : 'Just now',
            'scrutiny_status'  => $d->scrutiny_status ?: 'pending',
            'scrutiny_remarks' => $d->scrutiny_remarks,
            'view_url'         => route('nabet.api.documents.download', ['document' => $d->id]) . '?inline=1',
            'download_url'     => route('nabet.api.documents.download', ['document' => $d->id]),
        ];
    }

    private function formatNc(NabetNcRecord $nc): array
    {
        $statusMap = [
            'open'            => 'Open',
            'reply_submitted' => 'Reply Submitted',
            'verified'        => 'Verified',
        ];

        return [
            'id'         => $nc->id,
            'code'       => $nc->nc_code,
            'title'      => $nc->title,
            'status_key' => $nc->status,
            'status'     => $statusMap[$nc->status] ?? 'Open',
            'ncFiles'    => $nc->ncDocuments->map(fn ($d) => $this->formatDocument($d))->values()->all(),
            'replyFiles' => $nc->replyDocuments->map(fn ($d) => $this->formatDocument($d))->values()->all(),
        ];
    }

    private function logActivity(NabetApplication $app, string $action, string $title, ?string $details = null): void
    {
        $app->activityLogs()->create([
            'action'       => $action,
            'title'        => $title,
            'details'      => $details,
            'performed_by' => Auth::id(),
        ]);
    }
}
