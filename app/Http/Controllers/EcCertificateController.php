<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ApplicationHandler;
use App\Models\ApplicationPayment;
use App\Models\Customer;
use App\Models\EcCertificate;
use App\Models\EnvironmentProject;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use App\Models\ChunkedUpload;
use App\Services\ChunkedUploadService;

class EcCertificateController extends Controller
{
    /**
     * List all issued Environmental Clearance Certificates with dynamic KPI metrics
     */
    public function index(Request $request)
    {
        $kpis = [
            'total_projects' => EnvironmentProject::count(),
            'total_certs'    => EcCertificate::where('status', '!=', 'draft')->count(),
            'approved'       => EnvironmentProject::where('status', 'approved')->count(),
            'ready_download' => EcCertificate::whereNotNull('certificate_file')->count(),
            'issued'         => EcCertificate::where('status', 'active')->count(),
            'communicated'   => EcCertificate::whereNotNull('parivesh_app_no')->count(),
            'expired_count'  => EcCertificate::whereIn('status', ['expired', 'revoked', 'surrendered'])->count(),
        ];

        $query = EcCertificate::with(['environmentProject.customer', 'environmentProject.district', 'environmentProject.dgpsSurvey', 'customer', 'leaseApplication', 'dgpsSurvey'])
            ->latest();

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('ec_ref_no', 'like', "%{$s}%")
                    ->orWhere('parivesh_app_no', 'like', "%{$s}%")
                    ->orWhere('applicant_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $certificates = $query->get();

        $districts = \App\Models\District::where('status', 1)->orderBy('name')->get();

        return view('pages.ec_certificate.index', compact('certificates', 'kpis', 'districts'));
    }

    /**
     * View authentic details of an already issued EC Certificate
     */
    public function show(int $id)
    {
        $certificate = EcCertificate::with(['environmentProject.customer', 'environmentProject.district', 'environmentProject.dgpsSurvey', 'customer', 'dgpsSurvey'])->findOrFail($id);
        if ($certificate->isDraft() && \App\Http\Middleware\DraftAccess::canResume('ec_certificate')) {
            return redirect()->route('ec-certificate.step', ['step' => $certificate->current_step ?: 1, 'resume' => $certificate->id]);
        }
        $certificate->loadMissing(['environmentProject.miningApplication.mineral', 'environmentProject.leaseApplication.mineral', 'waivedByUser', 'creator']);
        $handlers = ApplicationHandler::where('application_type', 'ec')->where('application_id', $certificate->id)->orderBy('sort_order')->get();
        $paymentNote = ApplicationPayment::where('application_type', 'ec')->where('application_id', $certificate->id)->value('notes');
        // Half-yearly compliance filings made against this certificate (drafts are not filings yet)
        $compliances = \App\Models\EcCompliance::where('ec_certificate_id', $certificate->id)->latest()->get(['id', 'compliance_no', 'compliance_period', 'compliance_year', 'status', 'submission_date']);
        $activity = ActivityLog::where('loggable_type', EcCertificate::class)->where('loggable_id', $certificate->id)->latest('created_at')->limit(8)->get();
        return view('pages.ec_certificate.show', compact('certificate', 'handlers', 'paymentNote', 'compliances', 'activity'));
    }

    /* ------------------------------------------------------------------
     |  WIZARD (DB draft — Lease / Mining / EC / PPT parity)
     |  1 Approval Details · 2 Certificate PDF · 3 Communication
     |  4 Handling Team · 5 Payment · 6 Review & Issue
     |  The certificate is saved as a draft (status "draft") from Step 1; every
     |  "Save & Continue" / "Save Draft & Exit" writes to it and Step 6 issues it.
     * ------------------------------------------------------------------ */

    public const WIZARD_STEPS = 6;

    /** Draft being edited (session / ?resume= / a project's open draft), or null. */
    private function wizardCertificate(Request $request): ?EcCertificate
    {
        if ($request->boolean('new')) {
            session()->forget(['ec_wizard', 'ec_wizard_id']);
        }
        if ($request->filled('resume')) {
            $cert = EcCertificate::find((int) $request->input('resume'));
            if ($cert) {
                $this->guardCompleted($cert);
                session(['ec_wizard_id' => $cert->id]);
                return $cert;
            }
        }
        // "Issue EC Certificate" from a project reopens that project's draft
        if ($request->filled('project_id')) {
            $open = EcCertificate::where('environment_project_id', (int) $request->input('project_id'))->where('status', 'draft')->latest('id')->first();
            if ($open) {
                session(['ec_wizard_id' => $open->id]);
                return $open;
            }
            session()->forget('ec_wizard_id');
            return null;
        }
        $id = session('ec_wizard_id');
        $cert = $id ? EcCertificate::find($id) : null;
        $this->guardCompleted($cert);
        return $cert;
    }

    /** An issued certificate is locked: staff go back to the dossier, only a Super Admin may edit. */
    private function guardCompleted(?EcCertificate $cert): void
    {
        if ($cert) {
            \App\Support\CompletedEdit::guard($cert->isCompleted(), route('ec-certificate.show', $cert->id));
        }
    }

    /** Projects that can receive a certificate: approved, without an issued certificate. */
    private function eligibleProjects(?EcCertificate $cert)
    {
        return EnvironmentProject::with(['customer:id,customer_name,company_name,mimas_no,parivesh_email,parivesh_password,email_password', 'district:id,name'])
            ->where('project_code', 'not like', 'ENV-DRAFT-%')
            ->where(function ($q) use ($cert) {
                $q->where('status', 'approved')->orWhere('b1_stage', 'completed');
                if ($cert) $q->orWhere('id', $cert->environment_project_id);
            })
            ->whereDoesntHave('ecCertificates', function ($q) use ($cert) {
                if ($cert) $q->where('id', '!=', $cert->id);
            })
            ->orderBy('project_code')
            ->get(['id', 'project_code', 'project_name', 'customer_id', 'district_id', 'category', 'sub_category', 'status', 'contact_phone', 'contact_email', 'parivesh_email', 'parivesh_password', 'email_password']);
    }

    /**
     * 6-Step EC Issuance Wizard
     */
    public function wizard(int $step, Request $request)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS, 404);
        $cert = $request->attributes->get('correctionRecord') ?? $this->wizardCertificate($request);
        if (!$cert && $step > 1) {
            return redirect()->route('ec-certificate.step', 1);
        }
        $cert?->load(['environmentProject.customer', 'environmentProject.district']);

        $projects = $this->eligibleProjects($cert);
        $preselect = $cert?->environment_project_id ?? ($request->filled('project_id') ? (int) $request->input('project_id') : null);
        $handlers = $cert
            ? ApplicationHandler::where('application_type', 'ec')->where('application_id', $cert->id)->orderBy('sort_order')->get()
            : collect();
        $paymentNote = $cert ? ApplicationPayment::where('application_type', 'ec')->where('application_id', $cert->id)->value('notes') : null;

        return view('pages.ec_certificate.wizard', compact('step', 'cert', 'projects', 'preselect', 'handlers', 'paymentNote'));
    }

    /**
     * Save one step into the draft, then continue (or exit with "Save Draft & Exit").
     */
    public function saveStep(Request $request, int $step)
    {
        abort_unless($step >= 1 && $step <= self::WIZARD_STEPS - 1, 404);
        $cert = $this->wizardCertificate($request);
        if (!$cert && $step > 1) {
            return redirect()->route('ec-certificate.step', 1)->with('error', 'Start with the approval details.');
        }

        $rules = match ($step) {
            1 => [
                'environment_project_id' => 'required|integer|exists:environment_projects,id',
                'ec_ref_no'              => ['required', 'string', 'max:100',
                    \Illuminate\Validation\Rule::unique('ec_certificates', 'ec_ref_no')->ignore($cert?->id)->whereNull('deleted_at')],
                'parivesh_app_no'        => 'nullable|string|max:100',
                'parivesh_email'         => 'nullable|email|max:255',
                'parivesh_password'      => 'nullable|string|max:255',
                'email_password'         => 'nullable|string|max:255',
                'applicant_name'         => 'required|string|max:255',
                'issue_date'             => 'required|date',
                'validity_years'         => 'required|integer|min:1|max:30',
                'communication_type'     => 'required|in:Grant,Rejection,ToR',
                'conditions_summary'     => 'nullable|string|max:2000',
            ],
            3 => [
                'recipient_email'    => 'nullable|email|max:255',
                'recipient_phone'    => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
                'communication_note' => 'nullable|string|max:1000',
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
            'environment_project_id.required' => 'Select the approved Environment Clearance project.',
            'ec_ref_no.required'              => 'Enter the EC reference number from the SEIAA letter.',
            'ec_ref_no.unique'                => 'This EC reference number is already used by another certificate.',
            'applicant_name.required'         => 'Enter the applicant name.',
            'issue_date.required'             => 'Enter the EC issue date.',
            'validity_years.required'         => 'Enter the EC validity in years.',
            'recipient_phone.regex'           => 'Phone must be 10 digits and start with 6, 7, 8 or 9.',
            'handlers.*.role.required_with'   => 'Enter the role for this person.',
            'waiver_reason.required_if'       => 'Please enter the reason for waiving the fee.',
            'waiver_reason.min'               => 'Please describe the waiver reason (at least 5 characters).',
            'payment_remark.max'           => 'Remark may not be longer than 1000 characters.',
        ]);

        if ($step === 1) {
            $project = EnvironmentProject::find($data['environment_project_id']);
            $eligible = $project && $this->eligibleProjects($cert)->contains('id', $project->id);
            if (!$eligible) {
                return back()->withErrors(['environment_project_id' => 'This project is not approved yet or already has an issued certificate.'])->withInput();
            }
        }

        DB::transaction(function () use ($step, $data, $request, &$cert) {
            if ($step === 1) {
                $project = EnvironmentProject::find($data['environment_project_id']);
                $issue = Carbon::parse($data['issue_date']);
                $attrs = [
                    'environment_project_id' => $project->id,
                    'customer_id'            => $project->customer_id,
                    'lease_application_id'   => $project->lease_application_id,
                    'ec_ref_no'              => trim($data['ec_ref_no']),
                    'parivesh_app_no'        => ($data['parivesh_app_no'] ?? '') !== '' ? trim($data['parivesh_app_no']) : null,
                    'parivesh_email'         => ($data['parivesh_email'] ?? '') !== '' ? trim($data['parivesh_email']) : null,
                    'parivesh_password'      => $data['parivesh_password'] ?? null,
                    'email_password'         => $data['email_password'] ?? null,
                    'applicant_name'         => trim($data['applicant_name']),
                    'issue_date'             => $issue->toDateString(),
                    'validity_years'         => (int) $data['validity_years'],
                    'expiry_date'            => (clone $issue)->addYears((int) $data['validity_years'])->toDateString(),
                    'communication_type'     => $data['communication_type'],
                    'conditions_summary'     => ($data['conditions_summary'] ?? '') !== '' ? trim($data['conditions_summary']) : null,
                ];
                if ($cert) {
                    $cert->update($attrs);
                } else {
                    $cert = EcCertificate::create($attrs + ['status' => 'draft', 'created_by' => Auth::id()]);
                    $this->logCert($cert, 'draft_saved', "EC certificate draft for {$project->project_code} started ({$cert->ec_ref_no}).");
                }
                session(['ec_wizard_id' => $cert->id]);
            } elseif ($step === 3) {
                $cert->update([
                    'recipient_email'    => $data['recipient_email'] ?? null,
                    'recipient_phone'    => $data['recipient_phone'] ?? null,
                    'communication_note' => ($data['communication_note'] ?? '') !== '' ? trim($data['communication_note']) : null,
                ]);
            } elseif ($step === 4) {
                ApplicationHandler::where('application_type', 'ec')->where('application_id', $cert->id)->delete();
                $order = 1;
                foreach ((array) ($data['handlers'] ?? []) as $h) {
                    $name = trim((string) ($h['person_name'] ?? ''));
                    if ($name === '') continue;
                    ApplicationHandler::create([
                        'application_type' => 'ec',
                        'application_id'   => $cert->id,
                        'handlerable_type' => EcCertificate::class,
                        'handlerable_id'   => $cert->id,
                        'name'             => $name,
                        'role'             => trim((string) ($h['role'] ?? '')),
                        'notes'            => trim((string) ($h['notes'] ?? '')) ?: null,
                        'sort_order'       => $order++,
                    ]);
                }
            } elseif ($step === 5) {
                [$pv, $pa, $pe, $status, $waiverCols] = $this->certPaymentFields($request, $cert);
                if ($status !== 'free') {
                    \App\Support\PaymentConsistency::assert($request->input('payment_status') ?: null, $pv, $pa);
                }
                $wasFree = $cert->isFree();
                $cert->update(['product_value' => $pv, 'paid_amount' => $pa, 'pending_amount' => $pe, 'payment_status' => $status, 'payment_remark' => (trim((string) ($data['payment_remark'] ?? '')) ?: null)] + $waiverCols);
                ApplicationPayment::updateOrCreate(
                    ['application_type' => 'ec', 'application_id' => $cert->id],
                    [
                        'payable_type'   => EcCertificate::class,
                        'payable_id'     => $cert->id,
                        'product_value'  => $pv,
                        'paid_amount'    => $pa,
                        'pending_amount' => $pe,
                        'payment_status' => $status,
                        'notes'          => $status === 'free' ? 'Fee waived (Free): ' . ($waiverCols['waiver_reason'] ?? '') : ($data['payment_notes'] ?? null),
                    ]
                );
                if ($status === 'free' && !$wasFree) {
                    $this->logCert($cert, 'fee_waived', 'Fee waived (Free). Quoted value ₹' . inr((float) $waiverCols['waived_amount']) . '. Reason: ' . $waiverCols['waiver_reason']);
                } elseif ($wasFree && $status !== 'free') {
                    $this->logCert($cert, 'fee_waiver_removed', "Fee waiver removed; payment status is now {$status}.");
                }
            }
        });

        $targetStep = (int) $request->input('target_step', $step + 1);
        $nextStep = ($targetStep > $step && $targetStep <= self::WIZARD_STEPS) ? $targetStep : ($step + 1);

        // remember the furthest step reached: Resume opens there
        $reached = min(self::WIZARD_STEPS, $request->boolean('exit') ? $step : $nextStep);
        if ($cert && $reached > (int) $cert->current_step) {
            $cert->forceFill(['current_step' => $reached])->save();
        }

        if ($request->boolean('exit')) {
            session()->forget('ec_wizard_id');
            return redirect()->route('ec-certificate.index')
                ->with('success', "EC certificate {$cert->ec_ref_no} saved as a draft. Use Resume to continue it later.");
        }
        return redirect()->route('ec-certificate.step', ['step' => $nextStep, 'resume' => $cert->id]);
    }

    /** [value, paid, pending, status, waiverColumns] — Lease / Mining / EC / PPT "Free" parity. */
    private function certPaymentFields(Request $request, ?EcCertificate $existing = null): array
    {
        $status = $request->input('payment_status') ?: null;
        // Receipts issued in Accounts: the paid amount is fixed and the fee cannot be made Free
        if ($existing && ($request->has('paid_amount') || $status === 'free')) {
            \App\Support\ReceiptLock::assert('ec', $existing->id, $status, (float) $request->input('paid_amount', 0), (float) ($existing->paid_amount ?? 0));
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

    private function logCert(EcCertificate $cert, string $action, string $description): void
    {
        ActivityLog::create([
            'loggable_type' => EcCertificate::class,
            'loggable_id'   => $cert->id,
            'user_id'       => Auth::id(),
            'action'        => $action,
            'description'   => $description,
            'created_at'    => now(),
        ]);
    }

    /**
     * Step 6: issue the certificate (draft -> active). An issued one just saves.
     */
    public function store(Request $request)
    {
        $cert = $this->wizardCertificate($request);
        if (!$cert) {
            return redirect()->route('ec-certificate.step', 1)->with('error', 'Start with the approval details.');
        }
        if (!$cert->ec_ref_no || !$cert->environment_project_id || !$cert->applicant_name || !$cert->issue_date) {
            return redirect()->route('ec-certificate.step', ['step' => 1, 'resume' => $cert->id])
                ->with('error', 'Complete the approval details before issuing.');
        }
        if (!$cert->certificate_file || !is_file(public_path($cert->certificate_file))) {
            return redirect()->route('ec-certificate.step', ['step' => 2, 'resume' => $cert->id])
                ->with('error', 'Upload the signed EC certificate / letter (PDF) before issuing.');
        }
        $missingExtra = $cert->documents()->where('is_mandatory', true)->get()->reject->hasFile();
        if ($missingExtra->isNotEmpty()) {
            return redirect()->route('ec-certificate.step', ['step' => 2, 'resume' => $cert->id])
                ->with('error', 'Upload the mandatory document(s): ' . $missingExtra->pluck('document_name')->implode(', ') . ', or set them to Optional.');
        }

        $wasDraft = $cert->isDraft();
        if (\App\Support\CompletedEdit::isOverride($cert->isCompleted())) {
            \App\Support\CompletedEdit::audit($cert, "EC certificate #{$cert->id}");
        }
        if ($wasDraft) {
            $cert->update(['status' => 'active']);
            ActivityLog::create([
                'loggable_type' => EnvironmentProject::class,
                'loggable_id'   => $cert->environment_project_id,
                'user_id'       => Auth::id(),
                'action'        => 'EC Certificate Issued',
                'description'   => "Environmental Clearance Certificate '{$cert->ec_ref_no}' ({$cert->communication_type}) recorded for {$cert->applicant_name}.",
                'created_at'    => now(),
            ]);
        }
        $this->logCert($cert, $wasDraft ? 'issued' : 'updated', $wasDraft ? "EC certificate {$cert->ec_ref_no} issued." : "EC certificate {$cert->ec_ref_no} updated from the wizard.");
        session()->forget(['ec_wizard', 'ec_wizard_id']);

        return redirect()->route('ec-certificate.show', $cert->id)
            ->with('success', "EC Certificate '{$cert->ec_ref_no}' " . ($wasDraft ? 'issued' : 'updated') . " for {$cert->applicant_name}.");
    }

    /**
     * Update EC Certificate Status (standard or custom manual status).
     */
    public function updateStatus(Request $request, int $id)
    {
        $request->validate([
            'status'       => 'required|in:active,expired,revoked,surrendered',
            'status_notes' => 'nullable|string|max:1000',
        ]);

        $certificate = EcCertificate::findOrFail($id);
        $cleanStatus = trim($request->status);

        $updateData = ['status' => $cleanStatus];
        if ($request->has('status_notes')) {
            $updateData['status_notes'] = $request->status_notes;
        }
        $certificate->update($updateData);

        $noteLog = !empty($request->status_notes) ? " Notes: {$request->status_notes}" : '';
        ActivityLog::create([
            'loggable_type' => EcCertificate::class,
            'loggable_id'   => $certificate->id,
            'action'        => 'status_updated',
            'description'   => "EC Certificate status updated to '{$cleanStatus}'.{$noteLog}",
            'user_id'       => Auth::id(),
            'created_at'    => now(),
        ]);

        return redirect()->back()->with('success', "Status updated to '{$cleanStatus}' successfully.");
    }

    /**
     * Upload / replace the certificate PDF of a draft (or issued) certificate —
     * direct file or chunked upload token. Saved under public/uploads/ec_certificates/{project}.
     */
    public function uploadDocument(Request $request)
    {
        $allowed = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'xml', 'dwg', 'dxf'
        ];
        $request->validate([
            'certificate_id' => 'required|integer|exists:ec_certificates,id',
            'upload_token'   => 'nullable|string|max:100',
            'file'           => 'required_without:upload_token|nullable|file|max:52428800',
        ]);
        $cert = EcCertificate::with('environmentProject')->findOrFail($request->input('certificate_id'));
        $this->guardCompleted($cert);

        $projCode = trim(preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) ($cert->environmentProject?->project_code ?: 'ENV-GENERAL')), '_') ?: 'ENV-GENERAL';
        $subDir = 'uploads/ec_certificates/' . $projCode;
        File::ensureDirectoryExists(public_path($subDir), 0755, true);

        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', Auth::id())->firstOrFail();
            $srcRel = $upload->isAssembled()
                ? $upload->file_path
                : app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'ec_certificates', $cert->id)['file_path'];
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Upload the certificate as PDF, Word or an image.']);
            }
            $relPath = $subDir . '/EC_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            if (!@rename(public_path($srcRel), public_path($relPath))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $upload->update(['target_module' => 'ec_certificates', 'reference_id' => $cert->id, 'status' => 'completed']);
        } else {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'Upload the certificate as PDF, Word or an image.']);
            }
            $name = 'EC_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $file->move(public_path($subDir), $name);
            $relPath = $subDir . '/' . $name;
        }

        $old = $cert->certificate_file;
        if ($old && $old !== $relPath) {
            foreach ([public_path($old), storage_path('app/public/' . $old)] as $p) {
                if (is_file($p)) @unlink($p);
            }
        }
        $cert->update(['certificate_file' => $relPath]);
        $size = filesize(public_path($relPath));

        return response()->json([
            'status'    => 1,
            'success'   => true,
            'message'   => $origName . ' uploaded.',
            'file_name' => $origName,
            'file_url'  => asset($relPath),
            'file_size' => $size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB',
            'cert_id'   => $cert->id,
        ]);
    }

    /**
     * Remove the certificate PDF.
     */
    // ── Step 2 extra documents ("Add Document"), shared checklist partial ──

    public function docPayload(\App\Models\EcCertificateDocument $d): array
    {
        $has = $d->hasFile();
        $size = $has ? (int) ($d->file_size ?: @filesize(public_path($d->file_path))) : 0;
        return [
            'id'        => $d->id,
            'name'      => $d->document_name,
            'mandatory' => (bool) $d->is_mandatory,
            'custom'    => true,
            'uploaded'  => $has,
            'file_name' => $has ? $d->file_name : null,
            'file_url'  => $has ? $d->publicUrl() : null,
            'file_size' => $has ? ($size >= 1048576 ? round($size / 1048576, 2) . ' MB' : round($size / 1024, 1) . ' KB') : null,
            'ext'       => $has ? strtolower(pathinfo((string) $d->file_name, PATHINFO_EXTENSION)) : null,
        ];
    }

    public function addExtraDocument(Request $request)
    {
        $data = $request->validate([
            'certificate_id' => 'required|integer|exists:ec_certificates,id',
            'document_name'  => 'required|string|min:2|max:255',
            'is_mandatory'   => 'nullable|boolean',
        ], ['document_name.required' => 'Enter the document name.']);
        $this->guardCompleted(EcCertificate::find($data['certificate_id']));
        $name = trim($data['document_name']);
        if (\App\Models\EcCertificateDocument::where('ec_certificate_id', $data['certificate_id'])->where('document_name', $name)->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages(['document_name' => 'A document with this name is already in the list.']);
        }
        $doc = \App\Models\EcCertificateDocument::create([
            'ec_certificate_id' => $data['certificate_id'],
            'document_name'     => $name,
            'is_mandatory'      => (bool) ($data['is_mandatory'] ?? false),
            'is_custom'         => true,
            'status'            => 'pending',
        ]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$name}' added.", 'doc' => $this->docPayload($doc)]);
    }

    public function uploadExtraDocument(Request $request)
    {
        $allowed = [
            'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'tif', 'tiff',
            'zip', 'rar', '7z',
            'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf',
            'kml', 'kmz', 't02', 'gpx', 'geojson', 'osm', 'xml', 'dwg', 'dxf',
            'mp4', 'mov'
        ];
        $request->validate([
            'doc_id'       => 'required|integer|exists:ec_certificate_documents,id',
            'upload_token' => 'nullable|string|max:100',
            'file'         => 'required_without:upload_token|nullable|file|max:52428800',
        ]);
        $doc = \App\Models\EcCertificateDocument::with('certificate.environmentProject')->findOrFail($request->input('doc_id'));
        $cert = $doc->certificate;
        $this->guardCompleted($cert);
        abort_unless($cert, 404);
        $projCode = trim(preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) ($cert->environmentProject?->project_code ?: 'ENV-GENERAL')), '_') ?: 'ENV-GENERAL';
        $dir = 'uploads/ec_certificates/' . $projCode;
        File::ensureDirectoryExists(public_path($dir), 0755, true);

        if ($request->filled('upload_token')) {
            $upload = ChunkedUpload::where('upload_token', $request->input('upload_token'))->where('user_id', Auth::id())->firstOrFail();
            $srcRel = $upload->isAssembled()
                ? $upload->file_path
                : app(ChunkedUploadService::class)->assembleFile($upload->upload_token, 'ec_certificates', $cert->id)['file_path'];
            $origName = (string) ($upload->original_name ?? $upload->file_name ?? basename($srcRel));
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $relPath = $dir . '/DOC_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            if (!@rename(public_path($srcRel), public_path($relPath))) {
                abort(500, 'Could not store the uploaded file.');
            }
            $upload->update(['target_module' => 'ec_certificates', 'reference_id' => $cert->id, 'status' => 'completed']);
        } else {
            $file = $request->file('file');
            $origName = $file->getClientOriginalName();
            $ext = strtolower($file->getClientOriginalExtension());
            if (!in_array($ext, $allowed, true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['file' => 'This file type is not allowed.']);
            }
            $name = 'DOC_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_\.-]/', '_', $origName);
            $file->move(public_path($dir), $name);
            $relPath = $dir . '/' . $name;
        }
        if ($doc->file_path && $doc->file_path !== $relPath) {
            \App\Models\EcCertificateDocument::deleteStoredFile($doc->file_path);
        }
        $doc->update([
            'file_name' => substr($origName, 0, 255), 'file_path' => $relPath, 'file_type' => $ext,
            'file_size' => @filesize(public_path($relPath)) ?: null, 'status' => 'uploaded',
            'uploaded_by' => Auth::id(), 'uploaded_at' => now(),
        ]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' uploaded.", 'doc' => $this->docPayload($doc->fresh())]);
    }

    public function removeExtraDocument(Request $request)
    {
        $request->validate(['doc_id' => 'required|integer|exists:ec_certificate_documents,id']);
        $doc = \App\Models\EcCertificateDocument::with('certificate')->findOrFail($request->input('doc_id'));
        $this->guardCompleted($doc->certificate);
        \App\Models\EcCertificateDocument::deleteStoredFile($doc->file_path);
        $doc->delete();
        return response()->json(['status' => 1, 'success' => true, 'message' => 'Document removed.', 'removed' => true]);
    }

    public function setExtraRequirement(Request $request)
    {
        $data = $request->validate([
            'doc_id'       => 'required|integer|exists:ec_certificate_documents,id',
            'is_mandatory' => 'required|boolean',
        ]);
        $doc = \App\Models\EcCertificateDocument::with('certificate')->findOrFail($data['doc_id']);
        $this->guardCompleted($doc->certificate);
        $doc->update(['is_mandatory' => (bool) $data['is_mandatory']]);
        return response()->json(['status' => 1, 'success' => true, 'message' => "'{$doc->document_name}' is now " . ($doc->is_mandatory ? 'mandatory.' : 'optional.'), 'doc' => $this->docPayload($doc)]);
    }

    public function removeDocument(Request $request)
    {
        $request->validate(['certificate_id' => 'required|integer|exists:ec_certificates,id']);
        $cert = EcCertificate::findOrFail($request->input('certificate_id'));
        $this->guardCompleted($cert);
        if ($cert->certificate_file) {
            foreach ([public_path($cert->certificate_file), storage_path('app/public/' . $cert->certificate_file)] as $p) {
                if (is_file($p)) @unlink($p);
            }
        }
        $cert->update(['certificate_file' => null]);
        return response()->json(['status' => 1, 'success' => true, 'message' => 'Certificate file removed.']);
    }

    /**
     * Promote EC Certificate to DGPS Survey.
     */
    public function moveToDgps(Request $request, int $id)
    {
        $certificate = EcCertificate::with(['environmentProject', 'customer', 'dgpsSurvey'])->findOrFail($id);

        if ($certificate->environmentProject) {
            return (new EnverionsoneController())->moveToDgps($request, $certificate->environmentProject->id);
        }

        // Standalone EC Certificate fallback
        $wantsJson = $request->ajax() || $request->wantsJson();
        if ($certificate->isDraft() || (empty($certificate->certificate_file) && empty($certificate->file_path))) {
            $msg = 'Please complete the certificate details and upload the EC Certificate document before moving to DGPS Land Survey.';
            if ($wantsJson) {
                return response()->json(['status' => 0, 'gate' => 'status', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $missingDocs = $certificate->documents()
            ->where('is_mandatory', true)
            ->whereNull('file_path')
            ->pluck('document_name');

        if ($missingDocs->isNotEmpty()) {
            $msg = 'Upload the mandatory supporting document(s) first: ' . $missingDocs->take(3)->implode(', ') . '.';
            if ($wantsJson) {
                return response()->json(['status' => 0, 'gate' => 'documents', 'message' => $msg], 422);
            }
            return back()->with('error', $msg);
        }

        $existingDgps = $certificate->dgpsSurvey ?: \App\Models\DgpsSurvey::where('ec_certificate_id', $certificate->id)->first();
        if ($existingDgps) {
            $msg = "This EC Certificate is already linked to DGPS Survey: {$existingDgps->survey_no}.";
            $url = $existingDgps->isDraft()
                ? route('dgps-survey.step', ['step' => 1, 'resume' => $existingDgps->id])
                : route('dgps-survey.show', $existingDgps->id);
            if ($wantsJson) {
                return response()->json([
                    'status'        => 1,
                    'already_moved' => true,
                    'message'       => $msg,
                    'survey_no'     => $existingDgps->survey_no,
                    'redirect'      => $url,
                ]);
            }
            return redirect($url)->with('info', $msg);
        }

        $dgpsSurvey = DB::transaction(function () use ($certificate) {
            $year = date('Y');
            $prefix = "DGPS-{$year}-";
            $last = \App\Models\DgpsSurvey::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->withTrashed()
                ->where('survey_no', 'like', $prefix . '%')
                ->lockForUpdate()
                ->orderByRaw("CAST(SUBSTRING_INDEX(survey_no, '-', -1) AS UNSIGNED) DESC")
                ->first();
            $seq = $last ? (int) substr($last->survey_no, strrpos($last->survey_no, '-') + 1) + 1 : 1;
            do {
                $surveyNo = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
                $seq++;
            } while (\App\Models\DgpsSurvey::withoutGlobalScope(\App\Models\Scopes\BranchScope::class)->withTrashed()->where('survey_no', $surveyNo)->exists());

            $survey = \App\Models\DgpsSurvey::create([
                'survey_no'              => $surveyNo,
                'customer_id'            => $certificate->customer_id,
                'lease_application_id'   => $certificate->lease_application_id,
                'ec_certificate_id'      => $certificate->id,
                'lease_area_ha'          => $certificate->leaseApplication?->area_extent_ha ?: null,
                'survey_status'          => 'draft',
                'report_status'          => 'pending',
                'product_value'          => 0,
                'paid_amount'            => 0,
                'pending_amount'         => 0,
                'payment_status'         => 'pending',
                'branch_id'              => Auth::user()?->branch_id ?? 1,
                'created_by'             => Auth::id(),
            ]);

            if (!empty($certificate->certificate_file) && file_exists(public_path($certificate->certificate_file))) {
                $destDir = public_path("uploads/dgps/{$surveyNo}");
                if (!is_dir($destDir)) @mkdir($destDir, 0775, true);
                $fn = basename(public_path($certificate->certificate_file));
                $rel = "uploads/dgps/{$surveyNo}/{$fn}";
                @copy(public_path($certificate->certificate_file), public_path($rel));
                \App\Models\DgpsDocument::create([
                    'dgps_survey_id' => $survey->id,
                    'folder_id'      => \App\Http\Controllers\DgpsSurveyController::folderIdByName('Field Data'),
                    'document_name'  => 'EC Certificate (' . ($certificate->ec_ref_no ?: 'EC') . ')',
                    'is_custom'      => true,
                    'file_name'      => $fn,
                    'file_path'      => $rel,
                    'status'         => 'uploaded',
                ]);
            }

            return $survey;
        });

        $redirectUrl = route('dgps-survey.step', ['step' => 1, 'resume' => $dgpsSurvey->id]);
        $msg = "DGPS survey draft {$dgpsSurvey->survey_no} created. Complete the request details to continue.";
        if ($wantsJson) {
            return response()->json([
                'status'    => 1,
                'message'   => $msg,
                'survey_no' => $dgpsSurvey->survey_no,
                'redirect'  => $redirectUrl,
            ]);
        }
        return redirect($redirectUrl)->with('success', $msg);
    }
}
