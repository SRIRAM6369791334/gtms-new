@extends('layouts.app')
@section('title', 'EC Half-Yearly Compliance')
@section('main_content')
@include('layouts.partials.workspace_theme')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">
@php
  // 8-step wizard (DB draft). Steps 2-5 are document checklists from the document master.
  $labels = ['EC Info', 'Documents', 'Site Analysis', 'Report', 'Parivesh Upload', 'Handling Team', 'Payment', 'Review & Submit'];
  $total = count($labels);
  $isFinal = $step === $total;
  $err = fn ($k) => $errors->first($k);
  $val = fn ($k, $fallback = '') => old($k, $fallback);
  $docTitles = [
    2 => ['Statutory Documents', 'Upload the statutory documents and site photographs for this compliance period.', 'fa-folder-open'],
    3 => ['Site Analysis Study (NABL)', 'Laboratory details and the NABL-accredited monitoring reports.', 'fa-flask'],
    4 => ['Report Preparation', 'Front page, covering letter and the point-by-point compliance report.', 'fa-file-alt'],
    5 => ['Upload to Parivesh', 'Record the Parivesh submission and attach the acknowledgement.', 'fa-cloud-upload-alt'],
  ];
@endphp

<div class="content-body gtms-workspace default-height" id="gtms-ecc-wizard-page">
  <div class="container-fluid">
    <div class="wizard-wrap" style="max-width:1000px;">

      <div class="step-progress">
        @foreach($labels as $i => $label)
          @php $n = $i + 1; @endphp
          <div class="sp-step {{ $n < $step ? 'done' : ($n === $step ? 'active' : '') }}">
            @if($comp && $n < $step)
              <a href="{{ route('ec-compliance.step', ['step' => $n, 'resume' => $comp->id]) }}" class="text-decoration-none" aria-label="Go to step {{ $n }}: {{ $label }}"><div class="circ"><i class="bi bi-check-lg"></i></div></a>
            @else
              <div class="circ">@if($n < $step)<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</div>
            @endif
            <div class="sp-label">{{ $label }}</div>
          </div>
        @endforeach
      </div>

      <div class="wizard-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="wc-eyebrow mb-0">Step {{ $step }} of {{ $total }} &middot; EC Half-Yearly Compliance</div>
          @if($comp)
            <span class="ecc-chip"><i class="bi bi-floppy me-1"></i>{{ $comp->isDraft() ? 'Draft' : 'Filed' }} <strong class="font-monospace">{{ $comp->compliance_no }}</strong></span>
          @endif
        </div>

        @if(session('error'))<div class="alert alert-danger mt-3 mb-0" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif

        <form method="POST" action="{{ $isFinal ? route('ec-compliance.store') : route('ec-compliance.saveStep', $step) }}" id="eccWizardForm" class="mt-3" enctype="multipart/form-data" novalidate>
          @csrf
          @if($comp)<input type="hidden" name="resume" value="{{ $comp->id }}">@endif
          <input type="hidden" name="exit" id="ecc_exit" value="0">

          {{-- ============ STEP 1: EC INFO ============ --}}
          @if($step === 1)
            <h4>Quarry &amp; EC Details</h4>
            <div class="wc-sub">Choose the customer, link the EC project and certificate, and set the compliance period.</div>

            @php
              $selCustomer = (int) $val('customer_id', $comp?->customer_id ?? $preselectCustomer);
              $selCust = $customers->firstWhere('id', $selCustomer);
              $custJs = $customers->map(fn ($c) => [
                'id' => $c->id, 'mimas' => strtoupper((string) $c->mimas_no), 'name' => $c->company_name ?: $c->customer_name,
                'contact' => $c->customer_name, 'phone' => $c->mobile_num, 'contact2' => $c->secondary_contact_person, 'phone2' => $c->secondary_mobile_num,
              ])->values()->all();
            @endphp
            <div class="ecc-lookup p-3 rounded-3 mb-3">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <label class="s1-lookup-label fw-bold mb-0" for="ecc_cust_search"><i class="fa fa-fingerprint me-1"></i> Customer Unique ID <span class="text-danger">*</span></label>
                <span class="badge s1-lookup-badge"><i class="fa fa-bolt me-1"></i> Instant Autofill</span>
              </div>
              <div class="input-group s1-lookup-input-group">
                <span class="input-group-text s1-lookup-addon"><i class="fa fa-search"></i></span>
                <input type="text" id="ecc_cust_search" class="form-control text-uppercase fw-bold s1-lookup-field {{ $err('customer_id') ? 'is-invalid' : '' }}" list="ecc_cust_list" autocomplete="off"
                       placeholder="Type the MIMAS / customer ID" value="{{ $selCust?->mimas_no }}">
              </div>
              <datalist id="ecc_cust_list">
                @foreach($customers as $c)
                  @if($c->mimas_no)<option value="{{ $c->mimas_no }}">{{ $c->company_name ?: $c->customer_name }}</option>@endif
                @endforeach
              </datalist>
              <input type="hidden" name="customer_id" id="ecc_customer_id" value="{{ $selCustomer ?: '' }}">
              <div class="small mt-1" id="ecc_cust_name">{{ $selCust ? ($selCust->company_name ?: $selCust->customer_name) : '' }}</div>
              @if($err('customer_id'))<div class="invalid-feedback d-block">{{ $err('customer_id') }}</div>@endif
              <div class="invalid-feedback d-block d-none" id="ecc_cust_err">No customer has this ID.</div>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_pcp">Primary Contact Person <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('primary_contact_person') ? 'is-invalid' : '' }}" name="primary_contact_person" id="ecc_pcp" maxlength="255" value="{{ $val('primary_contact_person', $comp?->primary_contact_person) }}">
                @if($err('primary_contact_person'))<div class="invalid-feedback d-block">{{ $err('primary_contact_person') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_pph">Primary Phone <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('primary_phone') ? 'is-invalid' : '' }}" name="primary_phone" id="ecc_pph" maxlength="10" inputmode="numeric" value="{{ $val('primary_phone', $comp?->primary_phone) }}">
                @if($err('primary_phone'))<div class="invalid-feedback d-block">{{ $err('primary_phone') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_scp">Secondary Contact Person</label>
                <input class="form-control" name="secondary_contact_person" id="ecc_scp" maxlength="255" value="{{ $val('secondary_contact_person', $comp?->secondary_contact_person) }}">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_sph">Secondary Phone</label>
                <input class="form-control {{ $err('secondary_phone') ? 'is-invalid' : '' }}" name="secondary_phone" id="ecc_sph" maxlength="10" inputmode="numeric" value="{{ $val('secondary_phone', $comp?->secondary_phone) }}">
                @if($err('secondary_phone'))<div class="invalid-feedback d-block">{{ $err('secondary_phone') }}</div>@endif
              </div>

              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_proj">Environment (EC) Project</label>
                @php $selProj = (string) $val('environment_project_id', $comp?->environment_project_id ?? $preProject); @endphp
                <select class="form-select {{ $err('environment_project_id') ? 'is-invalid' : '' }}" name="environment_project_id" id="ecc_proj">
                  <option value="">-- Not linked --</option>
                  @foreach($envProjects as $p)
                    <option value="{{ $p->id }}" data-customer="{{ $p->customer_id }}" data-name="{{ $p->project_name }}" data-district="{{ $p->district_id }}"
                            data-mineral="{{ $p->miningApplication?->mineral_id ?: $p->leaseApplication?->mineral_id }}"
                            data-place="{{ $p->leaseApplication ? trim(($p->leaseApplication->village ?? '') . ', ' . ($p->leaseApplication->taluk ?? ''), ', ') : $p->location }}"
                            @selected($selProj === (string) $p->id)>{{ $p->project_code }} · {{ $p->project_name }}</option>
                  @endforeach
                </select>
                @if($err('environment_project_id'))<div class="invalid-feedback d-block">{{ $err('environment_project_id') }}</div>@endif
                <div class="form-text" id="ecc_proj_hint">Only this customer's EC projects are listed.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_ec">Issued EC Certificate</label>
                @php $selEc = (string) $val('ec_certificate_id', $comp?->ec_certificate_id ?? $preEc); @endphp
                <select class="form-select {{ $err('ec_certificate_id') ? 'is-invalid' : '' }}" name="ec_certificate_id" id="ecc_ec">
                  <option value="">-- Not linked --</option>
                  @foreach($ecCertificates as $ec)
                    <option value="{{ $ec->id }}" data-project="{{ $ec->environment_project_id }}" data-parivesh="{{ $ec->parivesh_app_no }}" @selected($selEc === (string) $ec->id)>{{ $ec->ec_ref_no }}{{ $ec->issue_date ? ' · ' . $ec->issue_date->format('d M Y') : '' }}</option>
                  @endforeach
                </select>
                @if($err('ec_certificate_id'))<div class="invalid-feedback d-block">{{ $err('ec_certificate_id') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_epn">Project Name / Proposal No. (if not linked)</label>
                <input class="form-control" name="environment_project_name" id="ecc_epn" maxlength="255" value="{{ $val('environment_project_name', $comp?->environment_project_name) }}">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_ecfile">Prior EC Certificate Copy</label>
                <input type="file" class="form-control {{ $err('ec_certificate_file') ? 'is-invalid' : '' }}" name="ec_certificate_file" id="ecc_ecfile" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.zip,.rar,.7z,.kml,.kmz,.t02,.gpx,.geojson,.dwg,.dxf">
                @if($err('ec_certificate_file'))<div class="invalid-feedback d-block">{{ $err('ec_certificate_file') }}</div>@endif
                @if($comp?->ec_certificate_file && \App\Models\EcComplianceDocument::absolutePathFor($comp->ec_certificate_file))
                  <div class="form-text"><i class="bi bi-paperclip"></i> <a href="{{ is_file(public_path($comp->ec_certificate_file)) ? asset($comp->ec_certificate_file) : '#' }}" target="_blank" rel="noopener">{{ $comp->ec_certificate_name ?: basename($comp->ec_certificate_file) }}</a> — choose a file to replace it.</div>
                @else
                  <div class="form-text">Optional when an issued EC certificate is linked.</div>
                @endif
              </div>

              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_pname">Quarry / Project Name <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('project_name') ? 'is-invalid' : '' }}" name="project_name" id="ecc_pname" maxlength="255" value="{{ $val('project_name', $comp?->project_name) }}">
                @if($err('project_name'))<div class="invalid-feedback d-block">{{ $err('project_name') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_district">District <span class="text-danger">*</span></label>
                @php $selDist = (string) $val('district_id', $comp?->district_id); @endphp
                <select class="form-select {{ $err('district_id') ? 'is-invalid' : '' }}" name="district_id" id="ecc_district">
                  <option value="">-- Select district --</option>
                  @foreach($districts as $d)<option value="{{ $d->id }}" @selected($selDist === (string) $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                @if($err('district_id'))<div class="invalid-feedback d-block">{{ $err('district_id') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_place">Taluk / Village</label>
                <input class="form-control" name="taluk_village" id="ecc_place" maxlength="255" value="{{ $val('taluk_village', $comp?->taluk_village) }}">
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="ecc_mineral">Mineral</label>
                @php $selMin = (string) $val('mineral_id', $comp?->mineral_id); @endphp
                <select class="form-select" name="mineral_id" id="ecc_mineral">
                  <option value="">-- Select mineral --</option>
                  @foreach($minerals as $m)<option value="{{ $m->id }}" data-others="{{ strcasecmp(trim($m->name), 'Others') === 0 ? 1 : 0 }}" @selected($selMin === (string) $m->id)>{{ $m->name }}</option>@endforeach
                </select>
              </div>
              {{-- "Others": type the mineral name (Lease / Mining parity) --}}
              @php $isOthersSel = $minerals->first(fn ($m) => (string) $m->id === $selMin && strcasecmp(trim($m->name), 'Others') === 0); @endphp
              <div class="col-md-6 {{ ($isOthersSel || $err('other_mineral_name')) ? '' : 'd-none' }}" id="ecc_other_mineral_wrap">
                <label class="form-label fw-bold text-navy" for="ecc_other_mineral">Mineral Name <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('other_mineral_name') ? 'is-invalid' : '' }}" name="other_mineral_name" id="ecc_other_mineral" maxlength="255"
                       value="{{ $val('other_mineral_name', $comp?->other_mineral_name) }}" placeholder="Type the mineral name">
                @if($err('other_mineral_name'))<div class="invalid-feedback d-block">{{ $err('other_mineral_name') }}</div>@endif
                <div class="form-text small">Since you selected "Others", enter the mineral name.</div>
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="ecc_period">Compliance Period <span class="text-danger">*</span></label>
                @php $per = $val('compliance_period', $comp?->compliance_period); @endphp
                <select class="form-select {{ $err('compliance_period') ? 'is-invalid' : '' }}" name="compliance_period" id="ecc_period">
                  <option value="">-- Select --</option>
                  <option value="April - September" @selected($per === 'April - September')>April – September</option>
                  <option value="October - March" @selected($per === 'October - March')>October – March</option>
                </select>
                @if($err('compliance_period'))<div class="invalid-feedback d-block">{{ $err('compliance_period') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="ecc_year">Compliance Year <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('compliance_year') ? 'is-invalid' : '' }}" name="compliance_year" id="ecc_year" maxlength="4" inputmode="numeric" value="{{ $val('compliance_year', $comp?->compliance_year ?? now()->year) }}">
                @if($err('compliance_year'))<div class="invalid-feedback d-block">{{ $err('compliance_year') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="ecc_due">Submission Due Date</label>
                <input type="date" class="form-control {{ $err('submission_due_date') ? 'is-invalid' : '' }}" name="submission_due_date" id="ecc_due" value="{{ $val('submission_due_date', $comp?->submission_due_date?->toDateString()) }}">
                @if($err('submission_due_date'))<div class="invalid-feedback d-block">{{ $err('submission_due_date') }}</div>@endif
              </div>
            </div>
            @if($comp)<div class="small text-muted mt-3">Filing number: <strong class="font-monospace">{{ $comp->compliance_no }}</strong></div>@else<div class="small text-muted mt-3">The filing number is given when you save this step.</div>@endif

          {{-- ============ STEPS 2-5: DOCUMENT CHECKLISTS ============ --}}
          @elseif(isset($docTitles[$step]))
            @php [$title, $sub, $ic] = $docTitles[$step]; @endphp
            <h4><i class="fa {{ $ic }} me-2 text-primary"></i>{{ $title }}</h4>
            <div class="wc-sub">{{ $sub }} Files are saved as soon as you choose them.</div>

            @if($step === 3)
              <div class="row g-3 mb-3">
                <div class="col-md-5">
                  <label class="form-label fw-bold text-navy" for="ecc_lab">NABL Laboratory Name <span class="text-danger">*</span></label>
                  <input class="form-control {{ $err('nabl_lab_name') ? 'is-invalid' : '' }}" name="nabl_lab_name" id="ecc_lab" maxlength="255" value="{{ $val('nabl_lab_name', $comp->nabl_lab_name) }}">
                  @if($err('nabl_lab_name'))<div class="invalid-feedback d-block">{{ $err('nabl_lab_name') }}</div>@endif
                </div>
                <div class="col-md-4">
                  <label class="form-label fw-bold text-navy" for="ecc_labno">NABL Certificate No.</label>
                  <input class="form-control font-monospace" name="nabl_certificate_no" id="ecc_labno" maxlength="100" value="{{ $val('nabl_certificate_no', $comp->nabl_certificate_no) }}">
                </div>
                <div class="col-md-3">
                  <label class="form-label fw-bold text-navy" for="ecc_mon">Monitoring Date <span class="text-danger">*</span></label>
                  <input type="date" class="form-control {{ $err('monitoring_date') ? 'is-invalid' : '' }}" name="monitoring_date" id="ecc_mon" value="{{ $val('monitoring_date', $comp->monitoring_date?->toDateString()) }}">
                  @if($err('monitoring_date'))<div class="invalid-feedback d-block">{{ $err('monitoring_date') }}</div>@endif
                </div>
              </div>
            @elseif($step === 5)
              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label class="form-label fw-bold text-navy" for="ecc_papp">Parivesh Proposal No.</label>
                  <input class="form-control font-monospace" name="parivesh_app_no" id="ecc_papp" maxlength="100" value="{{ $val('parivesh_app_no', $comp->parivesh_app_no ?? $comp->ecCertificate?->parivesh_app_no) }}">
                </div>
                <div class="col-md-5">
                  <label class="form-label fw-bold text-navy" for="ecc_ack">Parivesh Acknowledgement No. <span class="text-danger">*</span></label>
                  <input class="form-control font-monospace {{ $err('parivesh_acknowledgement_no') ? 'is-invalid' : '' }}" name="parivesh_acknowledgement_no" id="ecc_ack" maxlength="100" value="{{ $val('parivesh_acknowledgement_no', $comp->parivesh_acknowledgement_no) }}">
                  @if($err('parivesh_acknowledgement_no'))<div class="invalid-feedback d-block">{{ $err('parivesh_acknowledgement_no') }}</div>@endif
                </div>
                <div class="col-md-3">
                  <label class="form-label fw-bold text-navy" for="ecc_upd">Uploaded On <span class="text-danger">*</span></label>
                  <input type="date" class="form-control {{ $err('parivesh_uploaded_date') ? 'is-invalid' : '' }}" name="parivesh_uploaded_date" id="ecc_upd" value="{{ $val('parivesh_uploaded_date', $comp->parivesh_uploaded_date?->toDateString()) }}">
                  @if($err('parivesh_uploaded_date'))<div class="invalid-feedback d-block">{{ $err('parivesh_uploaded_date') }}</div>@endif
                </div>
              </div>
            @endif

            @if($err('documents'))<div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-exclamation-circle me-1"></i>{{ $err('documents') }}</div>@endif
            @include('pages.ec_compliance.partials.doc-checklist', ['compId' => $comp->id, 'category' => $category, 'docs' => $docs])

          {{-- ============ STEP 6: HANDLING TEAM ============ --}}
          @elseif($step === 6)
            @php
              $hRows = old('handlers', $handlers->map(fn ($h) => ['person_name' => $h->name, 'role' => $h->role, 'notes' => $h->notes])->all());
              if (empty($hRows)) $hRows = [['person_name' => '', 'role' => '', 'notes' => '']];
            @endphp
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
              <div><h4 class="mb-1">Project Handling Team</h4><div class="wc-sub mb-0">People responsible for this compliance filing.</div></div>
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

          {{-- ============ STEP 7: PAYMENT ============ --}}
          @elseif($step === 7)
            @php
              $payStatus = old('payment_status', $comp->payment_status ?? 'pending');
              $payValue = old('product_value', $comp->isFree() ? (float) $comp->waived_amount : (float) $comp->product_value);
              $payPaid = old('paid_amount', (float) $comp->paid_amount);
            @endphp
            <h4 class="mb-1">Payment Details &amp; Billing Ledger</h4>
            <div class="wc-sub">Compliance service fee and client settlement.</div>
            <div class="row g-3 mb-3">
              <div class="col-md-4"><div class="p-3 rounded-3 border ecc-kpi"><div class="small fw-semibold text-uppercase" id="val_label">Service Value</div><div class="h4 fw-bold mb-0 mt-1" id="disp_val">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border ecc-kpi"><div class="small fw-semibold text-uppercase text-success">Paid Amount</div><div class="h4 fw-bold mb-0 mt-1 text-success" id="disp_paid">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border ecc-kpi"><div class="small fw-semibold text-uppercase text-danger">Pending Balance</div><div class="h4 fw-bold mb-0 mt-1 text-danger" id="disp_pending">₹ 0.00</div></div></div>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_val">Service Value (₹)</label>
                <input type="number" step="0.01" min="0" name="product_value" id="f_val" class="form-control fw-bold {{ $err('product_value') ? 'is-invalid' : '' }}" value="{{ number_format((float) $payValue, 2, '.', '') }}">
                @if($err('product_value'))<div class="invalid-feedback d-block">{{ $err('product_value') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_paid">Paid Amount (₹) - Advance Paid Amount</label>
                @php $paidLocked = \App\Support\ReceiptLock::has('ec_compliance', $comp?->id); @endphp
                <input type="number" step="0.01" min="0" name="paid_amount" id="f_paid" class="form-control fw-bold {{ $err('paid_amount') ? 'is-invalid' : '' }}" value="{{ number_format((float) ($paidLocked ? $comp->paid_amount : $payPaid), 2, '.', '') }}" @readonly($paidLocked) data-receipt-locked="{{ $paidLocked ? 1 : 0 }}">
                @if($err('paid_amount'))<div class="invalid-feedback d-block">{{ $err('paid_amount') }}</div>@endif
                @if($paidLocked)<div class="small text-danger mt-1"><i class="bi bi-lock-fill"></i> Locked: receipts are issued for this application. Use Accounts for payment corrections.</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_pend">Pending Balance (₹)</label>
                <input type="number" step="0.01" id="f_pend" class="form-control bg-light fw-bold" readonly>
              </div>
              <div class="col-12 d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-semibold">Quick presets:</span>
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
                <input type="text" class="form-control" name="payment_notes" id="f_notes" maxlength="1000" value="{{ $val('payment_notes', $paymentNote) }}">
              </div>
              <div class="col-12">
                <label class="form-label fw-bold text-navy small" for="f_payment_remark">Remark <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea class="form-control {{ $err('payment_remark') ? 'is-invalid' : '' }}" name="payment_remark" id="f_payment_remark" rows="2" maxlength="1000"
                          placeholder="e.g. Advance received by cash on 01-Dec-2026, balance after report submission">{{ $val('payment_remark', $comp?->payment_remark) }}</textarea>
                @if($err('payment_remark'))<div class="invalid-feedback d-block">{{ $err('payment_remark') }}</div>@endif
                <div class="form-text">Notes about the advance or payment (mode, date, who received it).</div>
              </div>
              <div class="col-12 {{ $payStatus === 'free' ? '' : 'd-none' }}" id="waiver_box">
                <div class="p-3 rounded-3" style="background:#f5f3ff; border:1.5px dashed #a78bfa;">
                  <label class="form-label fw-semibold mb-1" for="waiver_reason" style="color:#5b21b6;"><i class="fa fa-gift me-1"></i> Reason for waiving the fee <span class="text-danger">*</span></label>
                  <textarea class="form-control {{ $err('waiver_reason') ? 'is-invalid' : '' }}" name="waiver_reason" id="waiver_reason" rows="2" maxlength="1000">{{ $val('waiver_reason', $comp->waiver_reason) }}</textarea>
                  @if($err('waiver_reason'))<div class="invalid-feedback d-block">{{ $err('waiver_reason') }}</div>@endif
                  <small class="text-muted">Kept permanently with the filing. Nothing is due or invoiced.</small>
                </div>
              </div>
            </div>

          {{-- ============ STEP 8: REVIEW & SUBMIT ============ --}}
          @elseif($step === 8)
            <h4>Review &amp; Submit</h4>
            <div class="wc-sub">Check the details. Use the step numbers above to change anything.</div>
            @if($missing)
              <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i> Mandatory documents still missing: {{ implode(', ', $missing) }}.</div>
            @endif
            <div class="row g-3">
              <div class="col-md-6">
                <div class="p-3 border rounded h-100">
                  <h6 class="fw-bold text-navy mb-2"><i class="bi bi-building me-1"></i> Project</h6>
                  <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Filing No.</dt><dd class="col-7 font-monospace fw-bold">{{ $comp->compliance_no }}</dd>
                    <dt class="col-5 text-muted fw-normal">Customer</dt><dd class="col-7">{{ $comp->customer?->company_name ?: $comp->customer?->customer_name }}</dd>
                    <dt class="col-5 text-muted fw-normal">Quarry</dt><dd class="col-7">{{ $comp->project_name }}</dd>
                    <dt class="col-5 text-muted fw-normal">District / Place</dt><dd class="col-7">{{ $comp->district?->name }}{{ $comp->taluk_village ? ' · ' . $comp->taluk_village : '' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Mineral</dt><dd class="col-7">{{ $comp->other_mineral_name ? $comp->other_mineral_name . ' (Others)' : ($comp->mineral?->name ?: '—') }}</dd>
                    <dt class="col-5 text-muted fw-normal">EC Project</dt><dd class="col-7">{{ $comp->environmentProject ? $comp->environmentProject->project_code . ' · ' . $comp->environmentProject->project_name : ($comp->environment_project_name ?: '—') }}</dd>
                    <dt class="col-5 text-muted fw-normal">EC Certificate</dt><dd class="col-7">{{ $comp->ecCertificate?->ec_ref_no ?: '—' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Period</dt><dd class="col-7">{{ $comp->compliance_period }} {{ $comp->compliance_year }}{{ $comp->submission_due_date ? ' · due ' . $comp->submission_due_date->format('d M Y') : '' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Contact</dt><dd class="col-7">{{ $comp->primary_contact_person }} · {{ $comp->primary_phone }}</dd>
                  </dl>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 border rounded h-100">
                  <h6 class="fw-bold text-navy mb-2"><i class="bi bi-clipboard-check me-1"></i> Filing</h6>
                  <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">NABL Lab</dt><dd class="col-7">{{ $comp->nabl_lab_name ?: '—' }}{{ $comp->monitoring_date ? ' · ' . $comp->monitoring_date->format('d M Y') : '' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Parivesh Ack.</dt><dd class="col-7 font-monospace">{{ $comp->parivesh_acknowledgement_no ?: '—' }}{{ $comp->parivesh_uploaded_date ? ' · ' . $comp->parivesh_uploaded_date->format('d M Y') : '' }}</dd>
                    @foreach($docSummary as $s => $ds)
                      <dt class="col-5 text-muted fw-normal">{{ $ds['folder'] }}</dt>
                      <dd class="col-7"><a href="{{ route('ec-compliance.step', ['step' => $s, 'resume' => $comp->id]) }}">{{ $ds['uploaded'] }} of {{ $ds['total'] }} uploaded</a></dd>
                    @endforeach
                    <dt class="col-5 text-muted fw-normal">Team</dt><dd class="col-7">{{ $handlers->isEmpty() ? '—' : $handlers->map(fn ($h) => $h->name . ' (' . $h->role . ')')->implode(', ') }}</dd>
                    <dt class="col-5 text-muted fw-normal">Payment</dt>
                    <dd class="col-7">
                      @if($comp->isFree())
                        <span style="color:#5b21b6;"><strong>Free</strong> — quoted ₹ {{ inr((float) $comp->waived_amount) }}. {{ $comp->waiver_reason }}</span>
                      @else
                        ₹ {{ inr((float) $comp->product_value) }} · paid ₹ {{ inr((float) $comp->paid_amount) }} · {{ ucfirst($comp->payment_status) }}
                      @endif
                    </dd>
                  </dl>
                </div>
              </div>
            </div>
          @endif

          <div class="wizard-actions mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            @if($step === 1)
              <a href="{{ route('ec-compliance.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-x-lg"></i> Cancel</a>
            @else
              <a href="{{ route('ec-compliance.step', ['step' => $step - 1, 'resume' => $comp?->id]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            @endif
            <div class="d-flex gap-2 flex-wrap">
              @if(!$isFinal)
                <button type="submit" class="btn btn-outline-primary btn-sm px-3" id="btn_save_exit"><i class="bi bi-floppy me-1"></i> Save Draft &amp; Exit</button>
              @endif
              <button type="submit" class="btn text-white px-4" id="btn_next" style="background:{{ $isFinal ? '#15803d' : '#0F1E4D' }};" {{ $isFinal && $missing ? 'disabled' : '' }}>
                @if($isFinal)<i class="bi bi-check2-circle me-1"></i> {{ $comp?->isDraft() ? 'Submit Compliance Filing' : 'Save Changes' }}@else Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>@endif
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<style>
#gtms-ecc-wizard-page .ecc-chip { font-size:.78rem; background:#eef2ff; color:#3730a3; border:1px solid #c7d2fe; border-radius:999px; padding:3px 10px; }
#gtms-ecc-wizard-page .ecc-kpi { background:#f8fafc; }
body[data-theme-version="dark"] #gtms-ecc-wizard-page .ecc-kpi { background:#0f172a; border-color:#334155 !important; }
</style>

<script>
(function () {
  const form = document.getElementById('eccWizardForm');
  document.getElementById('btn_save_exit')?.addEventListener('click', () => { document.getElementById('ecc_exit').value = '1'; });
  document.getElementById('btn_next')?.addEventListener('click', () => { document.getElementById('ecc_exit').value = '0'; });
  form.addEventListener('submit', (e) => {
    if (form.dataset.sending === '1') { e.preventDefault(); return; }
    form.dataset.sending = '1';
    form.querySelectorAll('.wizard-actions button[type="submit"]').forEach((b) => (b.disabled = true));
  });
  const unlock = () => { form.dataset.sending = '0'; form.querySelectorAll('.wizard-actions button').forEach((x) => (x.disabled = false)); };

  // ---- Step 1: customer lookup, project / certificate filtering, autofill of empty fields
  const search = document.getElementById('ecc_cust_search');
  if (search) {
    const CUSTOMERS = {!! json_encode($custJs ?? []) !!};
    const hid = document.getElementById('ecc_customer_id'), nameEl = document.getElementById('ecc_cust_name'), errEl = document.getElementById('ecc_cust_err');
    const proj = document.getElementById('ecc_proj'), ec = document.getElementById('ecc_ec');
    const fillIfEmpty = (id, v) => { const el = document.getElementById(id); if (el && !el.value.trim() && v) el.value = v; };
    const filterProjects = () => {
      const cid = hid.value;
      [...proj.options].forEach((o) => { if (!o.value) return; const ok = cid && o.dataset.customer === cid; o.hidden = !ok; o.disabled = !ok; });
      if (proj.selectedOptions[0]?.disabled) proj.value = '';
      filterCerts();
    };
    const filterCerts = () => {
      const pid = proj.value;
      [...ec.options].forEach((o) => { if (!o.value) return; const ok = pid ? o.dataset.project === pid : !!hid.value && [...proj.options].some((p) => p.value && !p.disabled && p.value === o.dataset.project); o.hidden = !ok; o.disabled = !ok; });
      if (ec.selectedOptions[0]?.disabled) ec.value = '';
    };
    const pickCustomer = (initial) => {
      const v = search.value.trim().toUpperCase();
      const c = CUSTOMERS.find((x) => x.mimas && x.mimas === v);
      errEl.classList.toggle('d-none', !!c || !v);
      if (!c) { if (!initial) { hid.value = ''; nameEl.textContent = ''; } filterProjects(); return; }
      hid.value = c.id; nameEl.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>' + c.name.replace(/</g, '&lt;');
      if (!initial) { fillIfEmpty('ecc_pcp', c.contact); fillIfEmpty('ecc_pph', c.phone); fillIfEmpty('ecc_scp', c.contact2); fillIfEmpty('ecc_sph', c.phone2); }
      filterProjects();
    };
    // Mineral "Others": show the mineral-name box (and require it)
    const minSel = document.getElementById('ecc_mineral'), otherWrap = document.getElementById('ecc_other_mineral_wrap');
    const syncOther = () => {
      if (!minSel || !otherWrap) return;
      const isOther = minSel.selectedOptions[0]?.dataset.others === '1';
      otherWrap.classList.toggle('d-none', !isOther);
      if (isOther) document.getElementById('ecc_other_mineral')?.focus({ preventScroll: true });
    };
    minSel?.addEventListener('change', syncOther);
    search.addEventListener('change', () => pickCustomer(false));
    search.addEventListener('input', () => { if (search.value.trim().length >= 3) pickCustomer(false); });
    proj.addEventListener('change', () => {
      const o = proj.selectedOptions[0];
      if (o && o.value) {
        fillIfEmpty('ecc_pname', o.dataset.name); fillIfEmpty('ecc_place', o.dataset.place);
        const d = document.getElementById('ecc_district'); if (!d.value && o.dataset.district) d.value = o.dataset.district;
        const m = document.getElementById('ecc_mineral'); if (!m.value && o.dataset.mineral) { m.value = o.dataset.mineral; m.dispatchEvent(new Event('change')); }
      }
      filterCerts();
    });
    form.addEventListener('submit', (e) => {
      if (document.getElementById('ecc_exit').value === '1' || hid.value) return;
      e.preventDefault(); e.stopImmediatePropagation(); unlock();
      errEl.textContent = search.value.trim() ? 'No customer has this ID.' : 'Select the customer (type the Customer Unique ID).';
      errEl.classList.remove('d-none'); search.classList.add('is-invalid'); search.focus();
    }, true);
    pickCustomer(true);
  }

  // ---- Steps 2-5: block "Save & Continue" while mandatory documents are missing
  const checklist = document.querySelector('.ecc-checklist');
  if (checklist) {
    form.addEventListener('submit', (e) => {
      // a mandatory row without a file shows "Not uploaded — required"
      const missing = checklist.querySelectorAll('.ecc-row .ecc-meta .text-danger').length;
      if (document.getElementById('ecc_exit').value === '1' || !missing) return;
      e.preventDefault(); e.stopImmediatePropagation(); unlock();
      let box = document.getElementById('ecc_doc_err');
      if (!box) { box = document.createElement('div'); box.id = 'ecc_doc_err'; box.className = 'alert alert-danger py-2 small mt-2'; box.setAttribute('role', 'alert'); checklist.before(box); }
      box.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Upload all mandatory documents before continuing (' + missing + ' pending), or mark one Optional.';
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);
  }

  // ---- Step 6: handlers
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
      if (bad) { e.preventDefault(); e.stopImmediatePropagation(); unlock(); bad.focus(); }
    }, true);
  }

  // ---- Step 7: payment + Free waiver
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
      document.getElementById('val_label').textContent = 'Service Value';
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
