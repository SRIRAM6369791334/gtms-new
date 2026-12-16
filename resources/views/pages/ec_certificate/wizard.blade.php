@extends('layouts.app')
@section('title', 'Issue EC Certificate')
@section('main_content')
@include('layouts.partials.workspace_theme')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">
@php
  // 6-step wizard (DB draft): Approval Details · Certificate PDF · Communication · Handling Team · Payment · Review & Issue
  $labels = ['Approval Details', 'Certificate PDF', 'Communication', 'Handling Team', 'Payment', 'Review & Issue'];
  $total = count($labels);
  $isFinal = $step === $total;
  $err = fn ($k) => $errors->first($k);
  $val = fn ($k, $fallback = '') => old($k, $fallback);
  $project = $cert?->environmentProject;
  $hRows = old('handlers', $handlers->map(fn ($h) => ['person_name' => $h->name, 'role' => $h->role, 'notes' => $h->notes])->all());
  if (empty($hRows)) $hRows = [['person_name' => '', 'role' => '', 'notes' => '']];
  $payStatus = old('payment_status', $cert?->payment_status ?? 'pending');
  $payValue = old('product_value', $cert ? ($cert->isFree() ? (float) $cert->waived_amount : (float) $cert->product_value) : 0);
  $payPaid = old('paid_amount', $cert ? (float) $cert->paid_amount : 0);
  $hasFile = $cert && $cert->certificate_file && is_file(public_path($cert->certificate_file));
@endphp

<div class="content-body gtms-workspace default-height" id="gtms-ec-wizard-page">
  <div class="container-fluid">
    <div class="wizard-wrap" style="max-width:980px;">

      <div class="step-progress">
        @foreach($labels as $i => $label)
          @php $n = $i + 1; @endphp
          <div class="sp-step {{ $n < $step ? 'done' : ($n === $step ? 'active' : '') }}">
            @if($cert && $n < $step)
              <a href="{{ route('ec-certificate.step', ['step' => $n, 'resume' => $cert->id]) }}" class="text-decoration-none" aria-label="Go to step {{ $n }}: {{ $label }}"><div class="circ"><i class="bi bi-check-lg"></i></div></a>
            @else
              <div class="circ">@if($n < $step)<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</div>
            @endif
            <div class="sp-label">{{ $label }}</div>
          </div>
        @endforeach
      </div>

      <div class="wizard-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="wc-eyebrow mb-0">Step {{ $step }} of {{ $total }} &middot; Environmental Clearance Certificate</div>
          @if($cert)
            <span class="ec-draft-chip"><i class="bi bi-floppy me-1"></i>{{ $cert->isDraft() ? 'Draft' : 'Issued' }} <strong class="font-monospace">{{ $cert->ec_ref_no }}</strong></span>
          @endif
        </div>

        @if(session('error'))<div class="alert alert-danger mt-3 mb-0" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif
        @if(session('success'))<div class="alert alert-success mt-3 mb-0" role="status"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>@endif

        <form method="POST" action="{{ $isFinal ? route('ec-certificate.store') : route('ec-certificate.saveStep', $step) }}" id="ecWizardForm" class="mt-3" novalidate>
          @csrf
          @if($cert)<input type="hidden" name="resume" value="{{ $cert->id }}">@endif
          <input type="hidden" name="exit" id="ec_exit" value="0">

          {{-- ============ STEP 1: APPROVAL DETAILS ============ --}}
          @if($step === 1)
            <h4>Parivesh / SEIAA Approval Details</h4>
            <div class="wc-sub">Enter the details exactly as printed on the SEIAA EC letter.</div>

            @if($projects->isEmpty())
              <div class="alert alert-warning small"><i class="bi bi-info-circle me-1"></i>No approved Environment Clearance project is waiting for a certificate. A project appears here after its EC is approved.</div>
            @endif

            <div class="row g-3">
              <div class="col-12">
                <label class="form-label fw-bold text-navy" for="ec_project">Approved EC Project <span class="text-danger">*</span></label>
                <select name="environment_project_id" id="ec_project" class="form-select {{ $err('environment_project_id') ? 'is-invalid' : '' }}">
                  <option value="">-- Select project --</option>
                  @foreach($projects as $p)
                    <option value="{{ $p->id }}" data-applicant="{{ $p->customer?->company_name ?: $p->customer?->customer_name }}"
                      data-pemail="{{ $p->parivesh_email ?: $p->customer?->parivesh_email }}"
                      data-pp="{{ $p->parivesh_password ?: $p->customer?->parivesh_password }}" data-ep="{{ $p->email_password ?: $p->customer?->email_password }}"
                      {{ (string) $val('environment_project_id', $preselect) === (string) $p->id ? 'selected' : '' }}>
                      {{ $p->project_code }} · {{ $p->project_name }} · {{ $p->customer?->company_name ?: $p->customer?->customer_name }}{{ $p->district ? ' · ' . $p->district->name : '' }} ({{ $p->category }}{{ $p->sub_category ? '/' . $p->sub_category : '' }})
                    </option>
                  @endforeach
                </select>
                @if($err('environment_project_id'))<div class="invalid-feedback d-block">{{ $err('environment_project_id') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_ref_no">EC Reference No. <span class="text-danger">*</span></label>
                <input class="form-control font-monospace {{ $err('ec_ref_no') ? 'is-invalid' : '' }}" name="ec_ref_no" id="ec_ref_no" maxlength="100"
                       placeholder="As on the SEIAA letter" value="{{ $val('ec_ref_no', $cert?->ec_ref_no) }}">
                @if($err('ec_ref_no'))<div class="invalid-feedback d-block">{{ $err('ec_ref_no') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_parivesh">Parivesh Proposal / Application No.</label>
                <input class="form-control font-monospace" name="parivesh_app_no" id="ec_parivesh" maxlength="100" placeholder="From the Parivesh portal" value="{{ $val('parivesh_app_no', $cert?->parivesh_app_no) }}">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_applicant">Applicant Name <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('applicant_name') ? 'is-invalid' : '' }}" name="applicant_name" id="ec_applicant" maxlength="255" value="{{ $val('applicant_name', $cert?->applicant_name) }}">
                @if($err('applicant_name'))<div class="invalid-feedback d-block">{{ $err('applicant_name') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_comm_type">Communication Type <span class="text-danger">*</span></label>
                @php $ct = $val('communication_type', $cert?->communication_type); @endphp
                <select class="form-select {{ $err('communication_type') ? 'is-invalid' : '' }}" name="communication_type" id="ec_comm_type">
                  <option value="">-- Select --</option>
                  <option value="Grant" @selected($ct === 'Grant')>EC Grant</option>
                  <option value="ToR" @selected($ct === 'ToR')>ToR (Terms of Reference)</option>
                  <option value="Rejection" @selected($ct === 'Rejection')>Rejection</option>
                </select>
                @if($err('communication_type'))<div class="invalid-feedback d-block">{{ $err('communication_type') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="ec_issue_date">Issue Date <span class="text-danger">*</span></label>
                <input type="date" class="form-control {{ $err('issue_date') ? 'is-invalid' : '' }}" name="issue_date" id="ec_issue_date" value="{{ $val('issue_date', $cert?->issue_date?->toDateString()) }}">
                @if($err('issue_date'))<div class="invalid-feedback d-block">{{ $err('issue_date') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="ec_validity">Validity (Years Count) <span class="text-danger">*</span></label>
                <input type="number" min="1" max="30" class="form-control {{ $err('validity_years') ? 'is-invalid' : '' }}" name="validity_years" id="ec_validity" value="{{ $val('validity_years', $cert?->validity_years) }}">
                @if($err('validity_years'))<div class="invalid-feedback d-block">{{ $err('validity_years') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy">Expiry Date</label>
                <input class="form-control bg-light" id="ec_expiry" readonly value="{{ $cert?->expiry_date?->format('d M Y') }}" placeholder="Calculated">
              </div>
              <div class="col-md-12">
                <label class="form-label fw-bold text-navy" for="ec_pemail"><i class="fa fa-envelope-open me-1 text-muted"></i> Parivesh Portal Email</label>
                <input type="email" class="form-control" name="parivesh_email" id="ec_pemail" data-v="email" data-v-label="Parivesh Portal Email" placeholder="e.g. parivesh@example.com" value="{{ $val('parivesh_email', $cert?->parivesh_email ?: ($cert?->environmentProject?->parivesh_email ?: $cert?->environmentProject?->customer?->parivesh_email)) }}">
                @if($err('parivesh_email'))<div class="invalid-feedback d-block">{{ $err('parivesh_email') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_pp"><i class="fa fa-key me-1 text-muted"></i> Parivesh Portal Password</label>
                <div class="input-group">
                  <input type="password" class="form-control font-monospace" name="parivesh_password" id="ec_pp" autocomplete="new-password" value="{{ $val('parivesh_password', $cert?->parivesh_password) }}">
                  <button class="btn btn-outline-dark btn-toggle-pass" type="button" data-target="ec_pp" aria-label="Show or hide password"><i class="fa fa-eye"></i></button>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_ep"><i class="fa fa-lock me-1 text-muted"></i> Portal / Email Password</label>
                <div class="input-group">
                  <input type="password" class="form-control font-monospace" name="email_password" id="ec_ep" autocomplete="new-password" value="{{ $val('email_password', $cert?->email_password) }}">
                  <button class="btn btn-outline-dark btn-toggle-pass" type="button" data-target="ec_ep" aria-label="Show or hide password"><i class="fa fa-eye"></i></button>
                </div>
              </div>
              <div class="col-12">
                <label class="form-label fw-bold text-navy" for="ec_conditions">Specific Conditions (summary)</label>
                <textarea class="form-control" name="conditions_summary" id="ec_conditions" rows="3" maxlength="2000" placeholder="Key conditions from the EC letter">{{ $val('conditions_summary', $cert?->conditions_summary) }}</textarea>
              </div>
            </div>

          {{-- ============ STEP 2: CERTIFICATE PDF ============ --}}
          @elseif($step === 2)
            <h4>EC Documents</h4>
            <div class="wc-sub">Each file is saved to this draft as soon as you choose it.</div>
            <div class="d-flex align-items-center gap-2 mb-2">
              <span class="fw-semibold small">Signed EC Certificate / Letter</span>
              <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Mandatory</span>
            </div>
            <div class="ec-file-box p-3 rounded-3 border" id="ec_file_box"
                 data-file-url="{{ $hasFile ? asset($cert->certificate_file) : '' }}" data-file-name="{{ $hasFile ? basename($cert->certificate_file) : '' }}">
              <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="ec-file-icon"><i class="fa fa-file-pdf"></i></div>
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-bold small" id="ec_file_name">{{ $hasFile ? basename($cert->certificate_file) : 'No certificate uploaded yet' }}</div>
                  <div class="gtms-drop-hint {{ $hasFile ? 'd-none' : '' }}" id="ec_file_hint"><i class="fa fa-hand-pointer"></i> drag &amp; drop a file here</div>
                  <div class="progress mt-1 d-none" id="ec_file_prog" style="height:6px;"><div class="progress-bar bg-primary" style="width:0%"></div></div>
                  <div class="text-danger small d-none" id="ec_file_err"></div>
                </div>
                <div class="d-flex gap-2">
                  <a href="{{ $hasFile ? asset($cert->certificate_file) : '#' }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info {{ $hasFile ? '' : 'd-none' }}" id="ec_file_view"><i class="fa fa-eye me-1"></i>View</a>
                  <button type="button" class="btn btn-sm text-white" id="ec_file_pick" style="background:#0F1E4D;"><i class="fa fa-cloud-upload-alt me-1"></i><span>{{ $hasFile ? 'Replace' : 'Upload' }}</span></button>
                  <button type="button" class="btn btn-sm btn-outline-danger {{ $hasFile ? '' : 'd-none' }}" id="ec_file_remove" aria-label="Remove file"><i class="fa fa-trash"></i></button>
                  <input type="file" class="d-none" id="ec_file_input" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx,.zip,.rar,.7z,.kml,.kmz,.t02,.gpx,.geojson,.dwg,.dxf">
                </div>
              </div>
            </div>
            <div class="small text-muted mt-2">PDF, Word or image. Required before the certificate can be issued.</div>

            {{-- Other documents: Add Document, each Mandatory or Optional --}}
            <div class="mt-4">
              <div class="fw-semibold small mb-2">Other documents</div>
              @include('partials.doc-checklist', [
                'ownerId'     => $cert->id,
                'ownerField'  => 'certificate_id',
                'group'       => 'ec_cert_docs',
                'groupField'  => 'group',
                'docs'        => $cert->documents->map(fn ($d) => app(\App\Http\Controllers\EcCertificateController::class)->docPayload($d))->all(),
                'editable'    => true,
                'chunkModule' => 'ec_certificates',
                'urls'        => [
                  'upload' => route('ec-certificate.documents.upload'),
                  'remove' => route('ec-certificate.documents.remove'),
                  'req'    => route('ec-certificate.documents.requirement'),
                  'custom' => route('ec-certificate.documents.add'),
                ],
              ])
            </div>

          {{-- ============ STEP 3: COMMUNICATION ============ --}}
          @elseif($step === 3)
            <h4>Applicant Communication</h4>
            <div class="wc-sub">Record where the EC decision was / will be sent. GTMS saves these details with the certificate; it does not send email or SMS.</div>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_rec_email">Applicant Email</label>
                <input type="email" class="form-control {{ $err('recipient_email') ? 'is-invalid' : '' }}" name="recipient_email" id="ec_rec_email" maxlength="255"
                       value="{{ $val('recipient_email', $cert?->recipient_email ?? $project?->contact_email ?? $project?->customer?->email) }}">
                @if($err('recipient_email'))<div class="invalid-feedback d-block">{{ $err('recipient_email') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ec_rec_phone">Applicant Mobile</label>
                <input class="form-control {{ $err('recipient_phone') ? 'is-invalid' : '' }}" name="recipient_phone" id="ec_rec_phone" maxlength="10" inputmode="numeric"
                       value="{{ $val('recipient_phone', $cert?->recipient_phone ?? $project?->contact_phone) }}">
                @if($err('recipient_phone'))<div class="invalid-feedback d-block">{{ $err('recipient_phone') }}</div>@endif
              </div>
              <div class="col-12">
                <label class="form-label fw-bold text-navy" for="ec_comm_note">Note to Applicant</label>
                <textarea class="form-control" name="communication_note" id="ec_comm_note" rows="4" maxlength="1000" placeholder="What was communicated, how and when">{{ $val('communication_note', $cert?->communication_note) }}</textarea>
              </div>
            </div>

          {{-- ============ STEP 4: HANDLING TEAM ============ --}}
          @elseif($step === 4)
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
              <div><h4 class="mb-1">Project Handling Team</h4><div class="wc-sub mb-0">People responsible for this certificate.</div></div>
              <button type="button" class="btn btn-sm text-white px-3" id="btn_add_handler" style="background:#0F1E4D;"><i class="bi bi-person-plus-fill me-1"></i> Add Person</button>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered align-middle mb-2">
                <thead class="bg-light" style="font-size:.85rem;"><tr><th class="text-center" style="width:50px">#</th><th style="width:30%">Person Name</th><th style="width:30%">Role / Designation</th><th>Notes</th><th class="text-center" style="width:60px"><span class="visually-hidden">Remove</span></th></tr></thead>
                <tbody id="handlers_tbody">
                  @foreach($hRows as $hi => $h)
                    <tr>
                      <td class="text-center fw-bold row-num">{{ $loop->iteration }}</td>
                      <td><input type="text" name="handlers[{{ $hi }}][person_name]" class="form-control form-control-sm" value="{{ $h['person_name'] ?? '' }}" aria-label="Person name"></td>
                      <td>
                        <input type="text" name="handlers[{{ $hi }}][role]" class="form-control form-control-sm {{ $err("handlers.$hi.role") ? 'is-invalid' : '' }}" value="{{ $h['role'] ?? '' }}" aria-label="Role">
                        @if($err("handlers.$hi.role"))<div class="invalid-feedback d-block">{{ $err("handlers.$hi.role") }}</div>@endif
                      </td>
                      <td><input type="text" name="handlers[{{ $hi }}][notes]" class="form-control form-control-sm" value="{{ $h['notes'] ?? '' }}" aria-label="Notes"></td>
                      <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-handler" aria-label="Remove person"><i class="bi bi-trash"></i></button></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="small text-muted">Leave a row empty to skip it. A role is needed for every person.</div>

          {{-- ============ STEP 5: PAYMENT ============ --}}
          @elseif($step === 5)
            <h4 class="mb-1">Payment Details &amp; Billing Ledger</h4>
            <div class="wc-sub">Certificate issuance fee and client settlement.</div>
            <div class="row g-3 mb-3">
              <div class="col-md-4"><div class="p-3 rounded-3 border" style="background:#f8fafc;"><div class="small fw-semibold text-uppercase text-dark" id="val_label">Service / Product Value</div><div class="h4 fw-bold mb-0 mt-1" id="disp_val">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border" style="background:#f0fdf4;"><div class="small fw-semibold text-uppercase text-success">Paid Amount</div><div class="h4 fw-bold mb-0 mt-1 text-success" id="disp_paid">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border" style="background:#fff7ed;"><div class="small fw-semibold text-uppercase text-danger">Pending Balance</div><div class="h4 fw-bold mb-0 mt-1 text-danger" id="disp_pending">₹ 0.00</div></div></div>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_val">Product / Fee Value (₹)</label>
                <input type="number" step="0.01" min="0" name="product_value" id="f_val" class="form-control fw-bold {{ $err('product_value') ? 'is-invalid' : '' }}" value="{{ number_format((float) $payValue, 2, '.', '') }}">
                @if($err('product_value'))<div class="invalid-feedback d-block">{{ $err('product_value') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_paid">Paid Amount (₹) - Advance Paid Amount</label>
                @php $paidLocked = \App\Support\ReceiptLock::has('ec', $cert?->id); @endphp
                <input type="number" step="0.01" min="0" name="paid_amount" id="f_paid" class="form-control fw-bold {{ $err('paid_amount') ? 'is-invalid' : '' }}" value="{{ number_format((float) ($paidLocked ? $cert->paid_amount : $payPaid), 2, '.', '') }}" @readonly($paidLocked) data-receipt-locked="{{ $paidLocked ? 1 : 0 }}">
                @if($err('paid_amount'))<div class="invalid-feedback d-block">{{ $err('paid_amount') }}</div>@endif
                @if($paidLocked)<div class="small text-danger mt-1"><i class="bi bi-lock-fill"></i> Locked: receipts are issued for this application. Use Accounts for payment corrections.</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_pend">Pending Balance (₹)</label>
                <input type="number" step="0.01" id="f_pend" class="form-control bg-light fw-bold" readonly>
              </div>
              <div class="col-12 d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-semibold text-dark">Quick presets:</span>
                <button type="button" class="btn btn-sm btn-outline-success py-0 preset" data-preset="full">100% Paid</button>
                <button type="button" class="btn btn-sm btn-outline-primary py-0 preset" data-preset="half">50% Advance</button>
                <button type="button" class="btn btn-sm btn-outline-dark py-0 preset" data-preset="zero">Nothing Paid</button>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy small" for="f_status">Settlement Status</label>
                <select class="form-select {{ $err('payment_status') ? 'is-invalid' : '' }}" name="payment_status" id="f_status">
                  <option value="pending" @selected($payStatus === 'pending')>Pending (Full Balance Due)</option>
                  <option value="partial" @selected($payStatus === 'partial')>Partial Payment Received</option>
                  <option value="paid" @selected($payStatus === 'paid')>Paid (Fully Settled)</option>
                  <option value="free" @selected($payStatus === 'free') @disabled($paidLocked ?? false)>Free — fee waived (no charge)</option>
                </select>
                @if($err('payment_status'))<div class="invalid-feedback d-block">{{ $err('payment_status') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy small" for="f_notes">Receipt / Reference Notes</label>
                <input type="text" class="form-control" name="payment_notes" id="f_notes" maxlength="1000" value="{{ $val('payment_notes', $cert?->isFree() ? '' : $paymentNote) }}">
              </div>
              <div class="col-12">
                <label class="form-label fw-bold text-navy small" for="f_payment_remark">Remark <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea class="form-control {{ $err('payment_remark') ? 'is-invalid' : '' }}" name="payment_remark" id="f_payment_remark" rows="2" maxlength="1000"
                          placeholder="e.g. Advance received by cash on 01-Dec-2026, balance after report submission">{{ $val('payment_remark', $cert?->payment_remark) }}</textarea>
                @if($err('payment_remark'))<div class="invalid-feedback d-block">{{ $err('payment_remark') }}</div>@endif
                <div class="form-text">Notes about the advance or payment (mode, date, who received it).</div>
              </div>
              <div class="col-12 {{ $payStatus === 'free' ? '' : 'd-none' }}" id="waiver_box">
                <div class="p-3 rounded-3" style="background:#f5f3ff; border:1.5px dashed #a78bfa;">
                  <label class="form-label fw-semibold mb-1" for="waiver_reason" style="color:#5b21b6;"><i class="fa fa-gift me-1"></i> Reason for waiving the fee <span class="text-danger">*</span></label>
                  <textarea class="form-control {{ $err('waiver_reason') ? 'is-invalid' : '' }}" name="waiver_reason" id="waiver_reason" rows="2" maxlength="1000">{{ $val('waiver_reason', $cert?->waiver_reason) }}</textarea>
                  @if($err('waiver_reason'))<div class="invalid-feedback d-block">{{ $err('waiver_reason') }}</div>@endif
                  <small class="text-muted">Kept permanently with the certificate. Nothing is due or invoiced.</small>
                </div>
              </div>
            </div>

          {{-- ============ STEP 6: REVIEW & ISSUE ============ --}}
          @elseif($step === 6)
            <h4>Review &amp; Issue</h4>
            <div class="wc-sub">Check the details. Use the step numbers above to change anything.</div>
            <div class="row g-3">
              <div class="col-md-6">
                <div class="p-3 border rounded h-100">
                  <h6 class="fw-bold text-navy mb-2"><i class="bi bi-patch-check me-1"></i> Certificate</h6>
                  <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">EC Ref No.</dt><dd class="col-7 font-monospace fw-bold">{{ $cert->ec_ref_no }}</dd>
                    <dt class="col-5 text-muted fw-normal">Parivesh No.</dt><dd class="col-7 font-monospace">{{ $cert->parivesh_app_no ?: '—' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Parivesh Email</dt><dd class="col-7">{{ $cert->parivesh_email ?: '—' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Type</dt><dd class="col-7">{{ $cert->communication_type }}</dd>
                    <dt class="col-5 text-muted fw-normal">Issued / Valid</dt><dd class="col-7">{{ $cert->issue_date?->format('d M Y') }} · {{ $cert->validity_years }} yrs (till {{ $cert->expiry_date?->format('d M Y') }})</dd>
                    <dt class="col-5 text-muted fw-normal">File</dt><dd class="col-7">{!! $hasFile ? '<a href="' . e(asset($cert->certificate_file)) . '" target="_blank" rel="noopener">' . e(basename($cert->certificate_file)) . '</a>' : '<span class="text-danger">Not uploaded — required</span>' !!}</dd>
                  </dl>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 border rounded h-100">
                  <h6 class="fw-bold text-navy mb-2"><i class="bi bi-building me-1"></i> Project &amp; Applicant</h6>
                  <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Project</dt><dd class="col-7">{{ $project?->project_code }} · {{ $project?->project_name }}</dd>
                    <dt class="col-5 text-muted fw-normal">Applicant</dt><dd class="col-7">{{ $cert->applicant_name }}</dd>
                    <dt class="col-5 text-muted fw-normal">Communication</dt><dd class="col-7">{{ $cert->recipient_email ?: '—' }}{{ $cert->recipient_phone ? ' · ' . $cert->recipient_phone : '' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Team</dt><dd class="col-7">{{ $handlers->isEmpty() ? '—' : $handlers->map(fn ($h) => $h->name . ' (' . $h->role . ')')->implode(', ') }}</dd>
                    <dt class="col-5 text-muted fw-normal">Payment</dt>
                    <dd class="col-7">
                      @if($cert->isFree())
                        <span style="color:#5b21b6;"><strong>Free</strong> — quoted ₹ {{ inr((float) $cert->waived_amount) }}. {{ $cert->waiver_reason }}</span>
                      @else
                        ₹ {{ inr((float) $cert->product_value) }} · paid ₹ {{ inr((float) $cert->paid_amount) }} · {{ ucfirst($cert->payment_status) }}
                      @endif
                    </dd>
                  </dl>
                </div>
              </div>
            </div>
          @endif

          <div class="wizard-actions mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            @if($step === 1)
              <a href="{{ route('ec-certificate.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-x-lg"></i> Cancel</a>
            @else
              <a href="{{ route('ec-certificate.step', ['step' => $step - 1, 'resume' => $cert?->id]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            @endif
            <div class="d-flex gap-2 flex-wrap">
              @if(!$isFinal)
                <button type="submit" class="btn btn-outline-primary btn-sm px-3" id="btn_save_exit"><i class="bi bi-floppy me-1"></i> Save Draft &amp; Exit</button>
              @endif
              <button type="submit" class="btn text-white px-4" id="btn_next" style="background:{{ $isFinal ? '#15803d' : '#0F1E4D' }};" {{ $isFinal && !$hasFile ? 'disabled' : '' }}>
                @if($isFinal)<i class="bi bi-patch-check me-1"></i> {{ $cert?->isDraft() ? 'Issue Certificate' : 'Save Changes' }}@else Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>@endif
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<style>
#gtms-ec-wizard-page .ec-draft-chip { font-size:.78rem; background:#eef2ff; color:#3730a3; border:1px solid #c7d2fe; border-radius:999px; padding:3px 10px; }
#gtms-ec-wizard-page .ec-file-box { background:#f8fafc; }
#gtms-ec-wizard-page .ec-file-icon { width:44px; height:44px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; background:#fee2e2; color:#dc2626; font-size:1.2rem; }
body[data-theme-version="dark"] #gtms-ec-wizard-page .ec-file-box { background:#0f172a; border-color:#334155 !important; }
</style>

<script src="/js/gtms-chunk-uploader.js?v=1"></script>
<script>
(function () {
  const form = document.getElementById('ecWizardForm');
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('input[name="_token"]').value;
  const toast = (i, t) => { if (window.GTMS && GTMS.toast) GTMS.toast(i, t); };

  document.getElementById('btn_save_exit')?.addEventListener('click', () => { document.getElementById('ec_exit').value = '1'; });
  document.getElementById('btn_next')?.addEventListener('click', () => { document.getElementById('ec_exit').value = '0'; });
  form.addEventListener('submit', (e) => {
    if (form.dataset.sending === '1') { e.preventDefault(); return; }
    form.dataset.sending = '1';
    form.querySelectorAll('.wizard-actions button[type="submit"]').forEach((b) => (b.disabled = true));
  });
  document.querySelectorAll('.btn-toggle-pass').forEach((b) => b.addEventListener('click', () => {
    const i = document.getElementById(b.dataset.target); if (!i) return;
    i.type = i.type === 'password' ? 'text' : 'password';
    b.innerHTML = i.type === 'password' ? '<i class="fa fa-eye"></i>' : '<i class="fa fa-eye-slash"></i>';
  }));

  // Step 1: applicant from the project (only if empty) + live expiry
  const proj = document.getElementById('ec_project');
  const fillFromProject = () => {
    const opt = proj.options[proj.selectedIndex];
    const a = document.getElementById('ec_applicant');
    const v = opt?.dataset.applicant || '';
    if (a && !a.value.trim() && v) a.value = v;
    // Parivesh / email credentials already saved on the EC project (or the client)
    [['ec_pemail', 'pemail'], ['ec_pp', 'pp'], ['ec_ep', 'ep']].forEach(([id, key]) => {
      const el = document.getElementById(id);
      if (el && !el.value && opt?.dataset[key]) el.value = opt.dataset[key];
    });
  };
  proj?.addEventListener('change', fillFromProject);
  if (proj && proj.value) fillFromProject();
  const issue = document.getElementById('ec_issue_date'), yrs = document.getElementById('ec_validity'), exp = document.getElementById('ec_expiry');
  const calcExp = () => {
    if (!issue || !yrs || !exp) return;
    const d = new Date(issue.value), y = parseInt(yrs.value, 10);
    if (isNaN(d) || !y) { exp.value = ''; return; }
    d.setFullYear(d.getFullYear() + y);
    exp.value = d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
  };
  issue?.addEventListener('input', calcExp); yrs?.addEventListener('input', calcExp);

  // Step 2: certificate file (direct or chunked), saved to the draft immediately
  const pick = document.getElementById('ec_file_pick');
  if (pick) {
    const CERT_ID = @json($cert?->id);
    const input = document.getElementById('ec_file_input');
    const prog = document.getElementById('ec_file_prog'), bar = prog.querySelector('.progress-bar'), errEl = document.getElementById('ec_file_err');
    const setFile = (name, url) => {
      document.getElementById('ec_file_name').textContent = name || 'No certificate uploaded yet';
      document.getElementById('ec_file_hint')?.classList.toggle('d-none', !!url);
      const v = document.getElementById('ec_file_view'), rm = document.getElementById('ec_file_remove');
      v.classList.toggle('d-none', !url); rm.classList.toggle('d-none', !url); if (url) v.href = url;
      pick.querySelector('span').textContent = url ? 'Replace' : 'Upload';
    };
    pick.addEventListener('click', () => input.click());
    input.addEventListener('change', async () => {
      const file = input.files && input.files[0]; input.value = '';
      if (!file) return;
      errEl.classList.add('d-none'); prog.classList.remove('d-none'); bar.style.width = '0%'; pick.disabled = true;
      try {
        let res;
        if (file.size > 20 * 1024 * 1024 && typeof GtmsChunkUploader !== 'undefined') {
          const up = new GtmsChunkUploader({ file, chunkSize: 10 * 1024 * 1024, targetModule: 'ec_certificates', referenceId: CERT_ID, csrfToken: CSRF,
            onProgress: (p) => { bar.style.width = (p.percent || 0) + '%'; } });
          await up.start();
          const fd = new FormData(); fd.append('upload_token', up.uploadToken); fd.append('certificate_id', CERT_ID); fd.append('_token', CSRF);
          res = await fetch(@json(route('ec-certificate.upload')), { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd }).then((r) => r.json().then((j) => ({ ok: r.ok, j })));
        } else {
          res = await new Promise((resolve) => {
            const fd = new FormData(); fd.append('file', file); fd.append('certificate_id', CERT_ID); fd.append('_token', CSRF);
            const x = new XMLHttpRequest(); x.open('POST', @json(route('ec-certificate.upload')), true);
            x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            x.upload.onprogress = (e) => { if (e.lengthComputable) bar.style.width = Math.round(e.loaded / e.total * 100) + '%'; };
            x.onload = () => { let j = {}; try { j = JSON.parse(x.responseText); } catch (er) {} resolve({ ok: x.status < 300, j }); };
            x.onerror = () => resolve({ ok: false, j: { message: 'Network error. Please try again.' } });
            x.send(fd);
          });
        }
        if (!res.ok || !res.j.status) throw new Error((res.j.errors && Object.values(res.j.errors)[0]?.[0]) || res.j.message || 'Upload failed.');
        setFile(res.j.file_name, res.j.file_url); toast('success', res.j.message);
      } catch (err) { errEl.textContent = err.message; errEl.classList.remove('d-none'); }
      finally { prog.classList.add('d-none'); pick.disabled = false; }
    });
    document.getElementById('ec_file_remove').addEventListener('click', async () => {
      const ok = await ((window.GTMS && GTMS.confirm) ? GTMS.confirm('Remove the certificate file?', { title: 'Remove file?', confirmText: 'Yes, remove', danger: true }) : Promise.resolve(window.confirm('Remove the certificate file?')));
      if (!ok) return;
      const fd = new FormData(); fd.append('certificate_id', CERT_ID); fd.append('_token', CSRF);
      const r = await fetch(@json(route('ec-certificate.remove')), { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
      const j = await r.json().catch(() => ({}));
      if (r.ok && j.status) { setFile('', ''); toast('success', j.message); } else { errEl.textContent = j.message || 'Could not remove.'; errEl.classList.remove('d-none'); }
    });
  }

  // Step 4: handlers
  const tbody = document.getElementById('handlers_tbody');
  if (tbody) {
    const reindex = () => tbody.querySelectorAll('tr').forEach((tr, i) => {
      tr.querySelector('.row-num').textContent = i + 1;
      tr.querySelectorAll('input').forEach((inp) => { inp.name = inp.name.replace(/handlers\[\d+\]/, 'handlers[' + i + ']'); });
    });
    document.getElementById('btn_add_handler').addEventListener('click', () => {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td class="text-center fw-bold row-num"></td><td><input type="text" name="handlers[0][person_name]" class="form-control form-control-sm" aria-label="Person name"></td><td><input type="text" name="handlers[0][role]" class="form-control form-control-sm" aria-label="Role"></td><td><input type="text" name="handlers[0][notes]" class="form-control form-control-sm" aria-label="Notes"></td><td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-handler" aria-label="Remove person"><i class="bi bi-trash"></i></button></td>';
      tbody.appendChild(tr); reindex(); tr.querySelector('input').focus();
    });
    tbody.addEventListener('click', (e) => {
      const b = e.target.closest('.btn-remove-handler'); if (!b) return;
      if (tbody.children.length > 1) b.closest('tr').remove(); else b.closest('tr').querySelectorAll('input').forEach((i) => (i.value = ''));
      reindex();
    });
    form.addEventListener('submit', (e) => {
      let bad = null;
      tbody.querySelectorAll('tr').forEach((tr) => {
        const [n, r] = tr.querySelectorAll('input');
        tr.querySelectorAll('.cl-err').forEach((x) => x.remove()); r.classList.remove('is-invalid');
        if (n.value.trim() && !r.value.trim()) { r.classList.add('is-invalid'); r.insertAdjacentHTML('afterend', '<div class="invalid-feedback d-block cl-err">Enter the role for this person.</div>'); bad = bad || r; }
      });
      if (bad) { e.preventDefault(); e.stopImmediatePropagation(); form.dataset.sending = '0'; form.querySelectorAll('.wizard-actions button').forEach((x) => (x.disabled = false)); bad.focus(); }
    }, true);
  }

  // Step 5: payment + Free waiver
  const fVal = document.getElementById('f_val');
  if (fVal) {
    const fPaid = document.getElementById('f_paid'), fPend = document.getElementById('f_pend'), fSt = document.getElementById('f_status'), box = document.getElementById('waiver_box');
    const inr = (n) => '₹ ' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const free = () => fSt.value === 'free';
    function calc(auto) {
      const v = parseFloat(fVal.value) || 0;
      if (free()) {
        fPaid.value = '0.00'; fPend.value = '0.00';
        document.getElementById('disp_val').innerHTML = '<s class="text-muted">' + inr(v) + '</s>';
        document.getElementById('val_label').textContent = 'Quoted · Waived';
        document.getElementById('disp_paid').textContent = inr(0); document.getElementById('disp_pending').textContent = inr(0);
        return;
      }
      const p = parseFloat(fPaid.value) || 0, bal = Math.max(0, v - p);
      fPend.value = bal.toFixed(2);
      document.getElementById('val_label').textContent = 'Service / Product Value';
      document.getElementById('disp_val').textContent = inr(v); document.getElementById('disp_paid').textContent = inr(p); document.getElementById('disp_pending').textContent = inr(bal);
      if (auto) fSt.value = p <= 0 ? 'pending' : (bal <= 0 && v > 0 ? 'paid' : 'partial');
    }
    function mode() { const f = free(); box.classList.toggle('d-none', !f); const locked = fPaid.dataset.receiptLocked === '1'; fPaid.readOnly = f || locked; document.querySelectorAll('.preset').forEach((b) => (b.disabled = f || locked)); calc(false); }
    fVal.addEventListener('input', () => calc(true)); fPaid.addEventListener('input', () => calc(true));
    fSt.addEventListener('change', () => { mode(); if (free()) document.getElementById('waiver_reason').focus(); });
    document.querySelectorAll('.preset').forEach((b) => b.addEventListener('click', () => {
      const v = parseFloat(fVal.value) || 0;
      fPaid.value = (b.dataset.preset === 'full' ? v : b.dataset.preset === 'half' ? v / 2 : 0).toFixed(2); calc(true);
    }));
    mode();
  }
})();
</script>
@endsection
