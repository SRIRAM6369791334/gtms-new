@extends('layouts.app')
@section('title', 'Drone Survey')
@section('main_content')
@include('layouts.partials.workspace_theme')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">
@php
  // 6-step wizard (DB draft). Step 3 checklist comes from the document master (module "drone").
  $labels = ['Survey Request', 'Data Acquisition', 'Processing & Upload', 'Handling Team', 'Payment', 'Review & Submit'];
  $total = count($labels);
  $isFinal = $step === $total;
  $err = fn ($k) => $errors->first($k);
  $val = fn ($k, $fallback = '') => old($k, $fallback);
  $droneUrls = [
    'upload' => route('drone-survey.upload'),
    'remove' => route('drone-survey.remove'),
    'req'    => route('drone-survey.documents.requirement'),
    'custom' => route('drone-survey.documents.custom'),
  ];
@endphp

<div class="content-body gtms-workspace default-height" id="gtms-drone-wizard-page">
  <div class="container-fluid">
    <div class="wizard-wrap" style="max-width:1000px;">

      @include('layouts.partials.wizard_step_progress', [
        'labels'      => $labels,
        'step'        => $step,
        'total'       => $total,
        'stepUrls'    => $survey ? collect(range(1, $total))->mapWithKeys(fn ($n) => [$n => route('drone-survey.step', ['step' => $n, 'resume' => $survey->id])])->all() : [],
        'formId'      => !$isFinal ? 'dgWizardForm' : null,
        'exitInputId' => 'dg_exit',
      ])

      <div class="wizard-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="wc-eyebrow mb-0">Step {{ $step }} of {{ $total }} &middot; Drone Photogrammetry Survey</div>
          @if($survey)
            <span class="dg-chip"><i class="bi bi-floppy me-1"></i>{{ $survey->isDraft() ? 'Draft' : 'Saved' }} <strong class="font-monospace">{{ $survey->survey_no }}</strong></span>
          @endif
        </div>

        @if(session('error'))<div class="alert alert-danger mt-3 mb-0" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>@endif
        @if(session('success') && $survey)<div class="alert alert-success mt-3 mb-0" role="status"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>@endif

        <form method="POST" action="{{ $isFinal ? route('drone-survey.store') : route('drone-survey.saveStep', $step) }}" id="dgWizardForm" class="mt-3" novalidate>
          @csrf
          @if($survey)<input type="hidden" name="resume" value="{{ $survey->id }}">@endif
          <input type="hidden" name="exit" id="dg_exit" value="0">

          {{-- ============ STEP 1: REQUEST ============ --}}
          @if($step === 1)
            <h4>Survey Request &amp; Location</h4>
            <div class="wc-sub">Choose the customer and link the lease / mining plan / DGPS survey this drone survey is for.</div>

            @php
              $selCustomer = (int) $val('customer_id', $survey?->customer_id ?? $preCustomer);
              $selCust = $customers->firstWhere('id', $selCustomer);
              $custJs = $customers->map(fn ($c) => [
                'id' => $c->id, 'mimas' => strtoupper((string) $c->mimas_no), 'name' => $c->company_name ?: $c->customer_name, 'phone' => $c->mobile_num,
              ])->values()->all();
              $selLease = (string) $val('lease_application_id', $survey?->lease_application_id);
              $selMining = (string) $val('mining_application_id', $survey?->mining_application_id);
              $selDgps = (string) $val('dgps_survey_id', $survey?->dgps_survey_id);
              $selProj = (string) $val('environment_project_id', $survey?->environment_project_id);
              $selEc = (string) $val('ec_certificate_id', $survey?->ec_certificate_id);
              $leaseNoVal = (string) $val('lease_application_no', $survey?->leaseApplication?->application_no ?? $survey?->lease_application_no ?? $leaseApps->firstWhere('id', (int) $selLease)?->application_no ?? '');
              $miningNoVal = (string) $val('mining_application_no', $survey?->miningApplication?->application_no ?? $survey?->mining_application_no ?? $miningApps->firstWhere('id', (int) $selMining)?->application_no ?? '');
              $dgpsNoVal = (string) $val('dgps_survey_no', $survey?->dgpsSurvey?->survey_no ?? $survey?->dgps_survey_no ?? $dgpsSurveys->firstWhere('id', (int) $selDgps)?->survey_no ?? '');
              $leaseJs = $leaseApps->map(fn ($l) => [
                'id' => $l->id, 'no' => (string) $l->application_no, 'customer_id' => $l->customer_id,
                'area' => $l->area_extent_ha, 'place' => trim(($l->village ?? '') . ', ' . ($l->taluk ?? ''), ', '),
              ])->values()->all();
              $miningJs = $miningApps->map(fn ($m) => [
                'id' => $m->id, 'no' => (string) $m->application_no, 'customer_id' => $m->customer_id,
                'lease_id' => $m->lease_application_id, 'area' => $m->area_extent_ha, 'place' => trim(($m->village ?? '') . ', ' . ($m->taluk ?? ''), ', '),
              ])->values()->all();
              $dgpsJs = $dgpsSurveys->map(fn ($d) => [
                'id' => $d->id, 'no' => (string) $d->survey_no, 'customer_id' => $d->customer_id,
                'lease_id' => $d->lease_application_id, 'mining_id' => $d->mining_application_id,
                'area' => $d->surveyed_area_ha ?: $d->lease_area_ha, 'place' => (string) $d->location,
              ])->values()->all();
            @endphp
            @if($survey?->dgpsSurvey)
              <div class="alert alert-info py-2 small"><i class="fa fa-map-marker-alt me-1"></i> Linked to DGPS survey <strong>{{ $survey->dgpsSurvey->survey_no }}</strong>. Customer, lease and area were carried over — check and complete the request.</div>
            @endif
            <div class="mb-3">
              <label for="drone_unique_id" class="form-label fw-bold">Drone Unique ID @unless($survey)<span class="text-danger">*</span>@endunless</label>
              <input id="drone_unique_id" class="form-control @error('survey_no') is-invalid @enderror"
                     type="text" name="survey_no" maxlength="50" autocomplete="off"
                     value="{{ $survey ? $survey->survey_no : old('survey_no') }}"
                     placeholder="e.g. GTMS/DRONE/2026/001" @if($survey) readonly @else required @endif>
              @error('survey_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
              <div class="form-text">{{ $survey ? 'This ID is locked after the first save.' : 'Use up to 50 characters. The ID must be unique across all branches and cannot be changed after saving.' }}</div>
            </div>
            @include('partials.customer-mode', ['customers' => $customers])
            <div class="dg-lookup p-3 rounded-3 mb-3">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <label class="s1-lookup-label fw-bold mb-0" for="dg_cust_search"><i class="fa fa-fingerprint me-1"></i> Customer Unique ID <span class="text-danger">*</span></label>
                <span class="badge s1-lookup-badge"><i class="fa fa-bolt me-1"></i> Instant Autofill</span>
              </div>
              <div class="input-group s1-lookup-input-group">
                <span class="input-group-text s1-lookup-addon"><i class="fa fa-search"></i></span>
                <input type="text" id="dg_cust_search" class="form-control text-uppercase fw-bold s1-lookup-field {{ $err('customer_id') ? 'is-invalid' : '' }}" list="dg_cust_list" autocomplete="off"
                       placeholder="Type the MIMAS / customer ID" value="{{ $selCust?->mimas_no }}">
              </div>
              <datalist id="dg_cust_list">
                @foreach($customers as $c)
                  @if($c->mimas_no)<option value="{{ $c->mimas_no }}">{{ $c->company_name ?: $c->customer_name }}</option>@endif
                @endforeach
              </datalist>
              <input type="hidden" name="customer_id" id="dg_customer_id" value="{{ $selCustomer ?: '' }}">
              <div class="small mt-1" id="dg_cust_name">{{ $selCust ? ($selCust->company_name ?: $selCust->customer_name) . ($selCust->mobile_num ? ' · ' . $selCust->mobile_num : '') : '' }}</div>
              @if($err('customer_id'))<div class="invalid-feedback d-block">{{ $err('customer_id') }}</div>@endif
              <div class="invalid-feedback d-block d-none" id="dg_cust_err">No customer has this ID.</div>
            </div>

            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="dg_lease">Lease Application</label>
                <select class="form-select {{ $err('lease_application_id') ? 'is-invalid' : '' }}" name="lease_application_id" id="dg_lease">
                  <option value="">-- Not linked --</option>
                  @foreach($leaseApps as $l)
                    <option value="{{ $l->id }}" data-customer="{{ $l->customer_id }}" data-area="{{ $l->area_extent_ha }}" data-place="{{ $l->surveyLocationLabel() }}" @selected($selLease === (string) $l->id)>{{ $l->application_no }}</option>
                  @endforeach
                </select>
                @if($err('lease_application_id'))<div class="invalid-feedback d-block">{{ $err('lease_application_id') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="dg_mining">Mining Plan</label>
                <select class="form-select {{ $err('mining_application_id') ? 'is-invalid' : '' }}" name="mining_application_id" id="dg_mining">
                  <option value="">-- Not linked --</option>
                  @foreach($miningApps as $m)
                    <option value="{{ $m->id }}" data-customer="{{ $m->customer_id }}" data-lease="{{ $m->lease_application_id }}" data-area="{{ $m->area_extent_ha }}" data-place="{{ implode(', ', array_filter([trim((string) $m->village), trim((string) $m->taluk), $m->district?->name])) }}" @selected($selMining === (string) $m->id)>{{ $m->application_no }}</option>
                  @endforeach
                </select>
                @if($err('mining_application_id'))<div class="invalid-feedback d-block">{{ $err('mining_application_id') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="dg_dgps">DGPS Survey</label>
                <select class="form-select {{ $err('dgps_survey_id') ? 'is-invalid' : '' }}" name="dgps_survey_id" id="dg_dgps">
                  <option value="">-- Not linked --</option>
                  @foreach($dgpsSurveys as $d)
                    <option value="{{ $d->id }}" data-customer="{{ $d->customer_id }}" data-lease="{{ $d->lease_application_id }}" data-mining="{{ $d->mining_application_id }}" data-area="{{ $d->surveyed_area_ha ?: $d->lease_area_ha }}" data-place="{{ $d->location }}" @selected($selDgps === (string) $d->id)>{{ $d->survey_no }}</option>
                  @endforeach
                </select>
                @if($err('dgps_survey_id'))<div class="invalid-feedback d-block">{{ $err('dgps_survey_id') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="dg_proj">Environment (EC) Project</label>
                <select class="form-select {{ $err('environment_project_id') ? 'is-invalid' : '' }}" name="environment_project_id" id="dg_proj">
                  <option value="">-- Not linked --</option>
                  @foreach($envProjects as $p)
                    @php $pArea = $p->miningApplication?->area_extent_ha ?: $p->leaseApplication?->area_extent_ha; $pApp = $p->miningApplication ?: $p->leaseApplication; @endphp
                    <option value="{{ $p->id }}" data-customer="{{ $p->customer_id }}" data-lease="{{ $p->lease_application_id }}" data-area="{{ $pArea }}"
                            data-place="{{ trim(implode(', ', array_filter([$pApp?->village, $pApp?->taluk, $p->district?->name])) ?: (string) $p->location) }}"
                            @selected($selProj === (string) $p->id)>{{ $p->project_code }} · {{ $p->project_name }}</option>
                  @endforeach
                </select>
                @if($err('environment_project_id'))<div class="invalid-feedback d-block">{{ $err('environment_project_id') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="dg_ec">Issued EC Certificate</label>
                <select class="form-select {{ $err('ec_certificate_id') ? 'is-invalid' : '' }}" name="ec_certificate_id" id="dg_ec">
                  <option value="">-- Not linked --</option>
                  @foreach($ecCertificates as $ec)
                    <option value="{{ $ec->id }}" data-project="{{ $ec->environment_project_id }}" data-customer="{{ $ec->customer_id }}" @selected($selEc === (string) $ec->id)>{{ $ec->ec_ref_no }}</option>
                  @endforeach
                </select>
                @if($err('ec_certificate_id'))<div class="invalid-feedback d-block">{{ $err('ec_certificate_id') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy" for="dg_area">Lease Area (Ha)</label>
                <input class="form-control font-monospace {{ $err('lease_area') ? 'is-invalid' : '' }}" name="lease_area" id="dg_area" maxlength="50" value="{{ $val('lease_area', $survey?->lease_area) }}">
                @if($err('lease_area'))<div class="invalid-feedback d-block">{{ $err('lease_area') }}</div>@else<div class="form-text">Number (3.85) or Ha.Are.Sq.m (2.45.50).</div>@endif
              </div>
              <div class="col-md-8">
                <label class="form-label fw-bold text-navy" for="dg_loc">Survey Location (Village, Taluk, District) <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('location') ? 'is-invalid' : '' }}" name="location" id="dg_loc" maxlength="255" value="{{ $val('location', $survey?->location) }}">
                @if($err('location'))<div class="invalid-feedback d-block">{{ $err('location') }}</div>@endif
              </div>
            </div>

          {{-- ============ STEP 2: DATA ACQUISITION ============ --}}
          @elseif($step === 2)
            <h4>Drone Flight &amp; Data Acquisition</h4>
            <div class="wc-sub">DGCA flight details: date, pilot, aircraft and capture settings.</div>
            @php $flightRows = old('flights', $flightRows ?? [[]]); @endphp
            <div class="dr-flight-card mb-3">
              <div class="dr-flight-head d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="fw-bold" style="font-size:.88rem;color:#1e293b;"><i class="bi bi-airplane-fill me-1 text-primary"></i>Flights <span class="badge dr-flight-counter rounded-pill ms-1" id="flight_count_badge">1 flight</span></span>
                <button type="button" class="btn dr-flight-add" id="btn_add_flight"><i class="bi bi-plus-circle-fill me-1"></i>Add New</button>
              </div>
              @if($errors->has('flights'))<div class="invalid-feedback d-block px-3 pt-2">{{ $errors->first('flights') }}</div>@endif
              <div id="flight_rows">
                @foreach(array_values($flightRows) as $fi => $frow)
                  @include('pages.drone_survey.partials.flight_row', ['i' => $fi, 'row' => $frow, 'errors' => $errors])
                @endforeach
              </div>
            </div>
            <template id="flight_row_template">
              @include('pages.drone_survey.partials.flight_row', ['i' => '__I__', 'row' => [], 'errors' => $errors])
            </template>
            <style>
              .dr-flight-card { border:1.5px solid #e2e8f0; border-radius:12px; overflow:hidden; background:#fff; }
              .dr-flight-head { background:#f8fafc; border-bottom:1.5px solid #e2e8f0; padding:10px 14px; }
              .dr-flight-counter { background:#e2e8f0; color:#475569; font-weight:600; font-size:.74rem; padding:4px 10px; }
              .dr-flight-add { background:linear-gradient(135deg,#0F1E4D 0%,#1e3a8a 100%); color:#fff; border:none; font-weight:600; font-size:.8rem; padding:6px 14px; border-radius:8px; }
              .dr-flight-add:hover { color:#fff; }
              .dr-flight-row { padding:12px 14px 16px; border-bottom:1px solid #f1f5f9; }
              .dr-flight-row:last-child { border-bottom:none; }
              .dr-flight-index { width:26px; height:26px; border-radius:7px; background:#f1f5f9; color:#475569; font-weight:700; font-size:.76rem; display:inline-flex; align-items:center; justify-content:center; border:1px solid #e2e8f0; }
              .dr-flight-caption { font-size:.76rem; font-weight:600; color:#64748b; }
              .dr-flight-remove { width:30px; height:30px; padding:0; border-radius:8px; border:1.5px solid #fecdd3; background:#fff1f2; color:#e11d48; display:inline-flex; align-items:center; justify-content:center; font-size:.8rem; }
              .dr-flight-remove:hover { background:#e11d48; color:#fff; }
            </style>

          {{-- ============ STEP 3: PROCESS & UPLOAD ============ --}}
          @elseif($step === 3)
            <h4><i class="fa fa-cube me-2 text-primary"></i>Processing &amp; Deliverables</h4>
            <div class="wc-sub">Requisition papers, flight logs and processed outputs. Files are saved as soon as you choose them.</div>
            @foreach ([
                ['ext', 'extractions', 'Extracted Material', 'Extracted', $extractionRows ?? []],
                ['dump', 'dumped', 'Dumped Mineral', 'Dumped', $dumpedRows ?? []],
            ] as [$prefix, $field, $heading, $kind, $savedRows])
            @php $extRows = old($field, $savedRows) ?: [[]]; @endphp
            <div class="dr-ext-card mb-4">
              <div class="dr-ext-head d-flex align-items-center justify-content-between flex-wrap gap-2">
                <span class="fw-bold" style="font-size:.88rem;color:#1e293b;"><i class="bi bi-layers-fill me-1 text-primary"></i>{{ $heading }} <span class="badge dr-ext-counter rounded-pill ms-1" id="{{ $prefix }}_count_badge">1 row</span></span>
                <button type="button" class="btn dr-ext-add" id="btn_add_{{ $prefix }}"><i class="bi bi-plus-circle-fill me-1"></i>Add Row</button>
              </div>
              <div class="table-responsive">
                <table class="table align-middle mb-0 dr-ext-table">
                  <thead>
                    <tr>
                      <th style="width:38px;" class="text-center">#</th>
                      <th>Mineral</th>
                      <th style="width:190px;">{{ $kind }} Volume (m³)</th>
                      <th style="width:150px;">Bulk Density</th>
                      <th style="width:190px;">{{ $kind }} Volume (MT)</th>
                      <th style="width:50px;"></th>
                    </tr>
                  </thead>
                  <tbody id="{{ $prefix }}_rows" data-material="{{ $field }}" data-prefix="{{ $prefix }}">
                    @foreach(array_values($extRows) as $xi => $xr)
                      @include('pages.drone_survey.partials.extraction_row', ['i' => $xi, 'row' => $xr, 'errors' => $errors])
                    @endforeach
                  </tbody>
                  <tfoot>
                    <tr>
                      <td></td>
                      <td class="text-end fw-bold small text-muted">Total</td>
                      <td class="fw-bold font-monospace" id="{{ $prefix }}_total_vol">0</td>
                      <td></td>
                      <td class="fw-bold font-monospace" id="{{ $prefix }}_total_mt">0</td>
                      <td></td>
                    </tr>
                  </tfoot>
                </table>
              </div>
              <div class="small text-muted px-3 py-2">{{ $kind }} Volume (MT) = {{ $kind }} Volume (m³) × Bulk Density. It is calculated for you.</div>
            </div>
            <template id="{{ $prefix }}_row_template">
              <table><tbody>@include('pages.drone_survey.partials.extraction_row', ['i' => '__I__', 'row' => [], 'errors' => $errors])</tbody></table>
            </template>
            @endforeach
            <style>
              .dr-ext-card { border:1.5px solid #e2e8f0; border-radius:12px; overflow:hidden; background:#fff; }
              .dr-ext-head { background:#f8fafc; border-bottom:1.5px solid #e2e8f0; padding:10px 14px; }
              .dr-ext-counter { background:#e2e8f0; color:#475569; font-weight:600; font-size:.74rem; padding:4px 10px; }
              .dr-ext-add { background:linear-gradient(135deg,#0F1E4D 0%,#1e3a8a 100%); color:#fff; border:none; font-weight:600; font-size:.8rem; padding:6px 14px; border-radius:8px; }
              .dr-ext-add:hover { color:#fff; }
              .dr-ext-table thead th { font-size:.72rem; text-transform:uppercase; letter-spacing:.03em; color:#64748b; background:#fff; }
              .dr-ext-table td { vertical-align:top; }
              .dr-ext-table th:nth-child(2), .dr-ext-table td:nth-child(2) { min-width:220px; }
              .dr-ext-table { min-width:760px; }
              .dr-ext-remove { width:30px; height:30px; padding:0; border-radius:8px; border:1.5px solid #fecdd3; background:#fff1f2; color:#e11d48; display:inline-flex; align-items:center; justify-content:center; font-size:.8rem; }
              .dr-ext-remove:hover { background:#e11d48; color:#fff; }
              .dr-ext-mt { background:#f1f5f9; font-weight:700; }
            </style>
            @if($err('documents'))<div class="alert alert-danger py-2 small" role="alert"><i class="bi bi-exclamation-circle me-1"></i>{{ $err('documents') }}</div>@endif
            @foreach($docGroups as $g)
              <div class="dg-folder mb-3">
                <div class="fw-bold text-navy mb-2"><i class="bi bi-folder2-open me-1"></i>{{ $g['folder']->name }}</div>
                @include('partials.doc-checklist', [
                  'ownerId' => $survey->id, 'ownerField' => 'survey_id', 'group' => $g['folder']->id, 'groupField' => 'folder_id',
                  'docs' => $g['docs'], 'urls' => $droneUrls, 'chunkModule' => 'drone', 'allowAdd' => $g['folder']->id > 0,
                ])
              </div>
            @endforeach

          {{-- ============ STEP 4: HANDLING TEAM ============ --}}
          @elseif($step === 4)
            @php
              $hRows = old('handlers', $handlers->map(fn ($h) => ['person_name' => $h->name, 'role' => $h->role, 'notes' => $h->notes])->all());
              if (empty($hRows)) $hRows = [['person_name' => '', 'role' => '', 'notes' => '']];
            @endphp
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
              <div><h4 class="mb-1">Survey Handling Team</h4><div class="wc-sub mb-0">Pilots, GIS analysts and staff responsible for this survey.</div></div>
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
            @php
              $payStatus = old('payment_status', $survey->payment_status ?? 'pending');
              $payValue = old('product_value', $survey->isFree() ? (float) $survey->waived_amount : (float) $survey->product_value);
              $payPaid = old('paid_amount', (float) $survey->paid_amount);
            @endphp
            <h4 class="mb-1">Payment Details &amp; Billing Ledger</h4>
            <div class="wc-sub">Survey fee and client settlement.</div>
            <div class="row g-3 mb-3">
              <div class="col-md-4"><div class="p-3 rounded-3 border dg-kpi"><div class="small fw-semibold text-uppercase" id="val_label">Service Value</div><div class="h4 fw-bold mb-0 mt-1" id="disp_val">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border dg-kpi"><div class="small fw-semibold text-uppercase text-success">Paid Amount</div><div class="h4 fw-bold mb-0 mt-1 text-success" id="disp_paid">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border dg-kpi"><div class="small fw-semibold text-uppercase text-danger">Pending Balance</div><div class="h4 fw-bold mb-0 mt-1 text-danger" id="disp_pending">₹ 0.00</div></div></div>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_val">Service Value (₹)</label>
                <input type="number" step="0.01" min="0" name="product_value" id="f_val" class="form-control fw-bold {{ $err('product_value') ? 'is-invalid' : '' }}" value="{{ number_format((float) $payValue, 2, '.', '') }}">
                @if($err('product_value'))<div class="invalid-feedback d-block">{{ $err('product_value') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="f_paid">Paid Amount (₹) - Advance Paid Amount</label>
                @php $paidLocked = \App\Support\ReceiptLock::has('drone', $survey?->id); @endphp
                <input type="number" step="0.01" min="0" name="paid_amount" id="f_paid" class="form-control fw-bold {{ $err('paid_amount') ? 'is-invalid' : '' }}" value="{{ number_format((float) ($paidLocked ? $survey->paid_amount : $payPaid), 2, '.', '') }}" @readonly($paidLocked) data-receipt-locked="{{ $paidLocked ? 1 : 0 }}">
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
                <input type="text" class="form-control" name="payment_notes" id="f_notes" maxlength="1000" value="{{ $val('payment_notes', $survey->payment_notes) }}">
              </div>
              <div class="col-12">
                <label class="form-label fw-bold text-navy small" for="f_payment_remark">Remark <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea class="form-control {{ $err('payment_remark') ? 'is-invalid' : '' }}" name="payment_remark" id="f_payment_remark" rows="2" maxlength="1000"
                          placeholder="e.g. Advance received by cash on 01-Dec-2026, balance after report submission">{{ $val('payment_remark', $survey?->payment_remark) }}</textarea>
                @if($err('payment_remark'))<div class="invalid-feedback d-block">{{ $err('payment_remark') }}</div>@endif
                <div class="form-text">Notes about the advance or payment (mode, date, who received it).</div>
              </div>
              <div class="col-12 {{ $payStatus === 'free' ? '' : 'd-none' }}" id="waiver_box">
                <div class="p-3 rounded-3" style="background:#f5f3ff; border:1.5px dashed #a78bfa;">
                  <label class="form-label fw-semibold mb-1" for="waiver_reason" style="color:#5b21b6;"><i class="fa fa-gift me-1"></i> Reason for waiving the fee <span class="text-danger">*</span></label>
                  <textarea class="form-control {{ $err('waiver_reason') ? 'is-invalid' : '' }}" name="waiver_reason" id="waiver_reason" rows="2" maxlength="1000">{{ $val('waiver_reason', $survey->waiver_reason) }}</textarea>
                  @if($err('waiver_reason'))<div class="invalid-feedback d-block">{{ $err('waiver_reason') }}</div>@endif
                  <small class="text-muted">Kept permanently with the survey. Nothing is due or invoiced.</small>
                </div>
              </div>
            </div>

          {{-- ============ STEP 6: REVIEW & SUBMIT ============ --}}
          @elseif($step === 6)
            <h4>Review &amp; Submit</h4>
            <div class="wc-sub">Check the details. Use the step numbers above to change anything.</div>
            @if($missing)
              <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i> Mandatory documents still missing: {{ implode(', ', $missing) }}.</div>
            @endif
            <div class="row g-3">
              <div class="col-md-6">
                <div class="p-3 border rounded h-100">
                  <h6 class="fw-bold text-navy mb-2"><i class="bi bi-geo-alt me-1"></i> Request</h6>
                  <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Drone Unique ID</dt><dd class="col-7 font-monospace fw-bold text-break">{{ $survey->survey_no }}</dd>
                    <dt class="col-5 text-muted fw-normal">Customer</dt><dd class="col-7">{{ $survey->customer?->company_name ?: $survey->customer?->customer_name }}</dd>
                    <dt class="col-5 text-muted fw-normal">Lease</dt><dd class="col-7">{{ $survey->leaseApplication?->application_no ?: ($survey->lease_application_no ?: '—') }}</dd>
                    <dt class="col-5 text-muted fw-normal">Mining Plan</dt><dd class="col-7">{{ $survey->miningApplication?->application_no ?: ($survey->mining_application_no ?: '—') }}</dd>
                    <dt class="col-5 text-muted fw-normal">DGPS Survey</dt><dd class="col-7">{{ $survey->dgpsSurvey?->survey_no ?: ($survey->dgps_survey_no ?: '—') }}</dd>
                    <dt class="col-5 text-muted fw-normal">Location</dt><dd class="col-7">{{ $survey->location }}</dd>
                    <dt class="col-5 text-muted fw-normal">Lease Area</dt><dd class="col-7 font-monospace">{{ $survey->lease_area ? $survey->lease_area . ' Ha' : '—' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Volume</dt><dd class="col-7 font-monospace">{{ $survey->extracted_volume_cbm !== null ? number_format((float) $survey->extracted_volume_cbm, 2) . ' m³' : '—' }}</dd>
                    @foreach (['Extracted Material' => $extractionRows ?? [], 'Dumped Mineral' => $dumpedRows ?? []] as $heading => $materials)
                    @if ($materials)
                      <dt class="col-12 mt-2">{{ $heading }}</dt>
                    @endif
                    @foreach($materials as $xr)
                      @if(!empty($xr['mineral_name']) || !empty($xr['volume_cbm']))
                        <dt class="col-5 text-muted fw-normal">{{ $xr['mineral_name'] ?: 'Mineral' }}</dt>
                        <dd class="col-7 font-monospace small">{{ $xr['volume_cbm'] !== null ? rtrim(rtrim(number_format((float) $xr['volume_cbm'], 3), '0'), '.') . ' m³' : '—' }}{{ $xr['bulk_density'] !== null ? ' × ' . rtrim(rtrim(number_format((float) $xr['bulk_density'], 4), '0'), '.') : '' }}{{ $xr['volume_mt'] !== null ? ' = ' . rtrim(rtrim(number_format((float) $xr['volume_mt'], 3), '0'), '.') . ' MT' : '' }}</dd>
                      @endif
                    @endforeach
                    @endforeach
                  </dl>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-3 border rounded h-100">
                  <h6 class="fw-bold text-navy mb-2"><i class="bi bi-clipboard-check me-1"></i> Survey</h6>
                  <dl class="row small mb-0">
                    <dt class="col-5 text-muted fw-normal">Flight Date</dt><dd class="col-7">{{ $survey->flight_date?->format('d M Y') ?: '—' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Pilot</dt><dd class="col-7">{{ $survey->drone_pilot_name ?: '—' }}{{ $survey->pilot_rpc_no ? ' · RPC ' . $survey->pilot_rpc_no : '' }}</dd>
                    <dt class="col-5 text-muted fw-normal">Drone</dt><dd class="col-7">{{ $survey->drone_model ?: '—' }}{{ $survey->drone_uin_no ? ' · UIN ' . $survey->drone_uin_no : '' }}{{ $survey->altitude_meters ? ' · ' . $survey->altitude_meters . ' m' : '' }}{{ $survey->gsd_cm_px ? ' · GSD ' . $survey->gsd_cm_px . ' cm/px' : '' }}</dd>
                    @if(($flightRows ?? []) && count($flightRows) > 1)
                      <dt class="col-5 text-muted fw-normal">Flights</dt>
                      <dd class="col-7"><a href="{{ route('drone-survey.step', ['step' => 2, 'resume' => $survey->id]) }}">{{ count($flightRows) }} flights</a> — {{ collect($flightRows)->map(fn ($f) => ($f['flight_date'] ? \Carbon\Carbon::parse($f['flight_date'])->format('d M') : '—') . ' ' . ($f['drone_pilot_name'] ?: ''))->implode(', ') }}</dd>
                    @endif
                    @foreach($docGroups as $g)
                      <dt class="col-5 text-muted fw-normal">{{ $g['folder']->name }}</dt>
                      <dd class="col-7"><a href="{{ route('drone-survey.step', ['step' => 3, 'resume' => $survey->id]) }}">{{ collect($g['docs'])->where('uploaded', true)->count() }} of {{ count($g['docs']) }} uploaded</a></dd>
                    @endforeach
                    <dt class="col-5 text-muted fw-normal">Team</dt><dd class="col-7">{{ $handlers->isEmpty() ? '—' : $handlers->map(fn ($h) => $h->name . ' (' . $h->role . ')')->implode(', ') }}</dd>
                    <dt class="col-5 text-muted fw-normal">Payment</dt>
                    <dd class="col-7">
                      @if($survey->isFree())
                        <span style="color:#5b21b6;"><strong>Free</strong> — quoted ₹ {{ inr((float) $survey->waived_amount) }}. {{ $survey->waiver_reason }}</span>
                      @else
                        ₹ {{ inr((float) $survey->product_value) }} · paid ₹ {{ inr((float) $survey->paid_amount) }} · {{ ucfirst($survey->payment_status) }}
                      @endif
                    </dd>
                  </dl>
                </div>
              </div>
            </div>
          @endif

          <div class="wizard-actions mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            @if($step === 1)
              <a href="{{ route('drone-survey.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-x-lg"></i> Cancel</a>
            @else
              <a href="{{ route('drone-survey.step', ['step' => $step - 1, 'resume' => $survey?->id]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            @endif
            <div class="d-flex gap-2 flex-wrap">
              @if(!$isFinal)
                <button type="submit" class="btn btn-outline-primary btn-sm px-3" id="btn_save_exit"><i class="bi bi-floppy me-1"></i> Save Draft &amp; Exit</button>
              @endif
              <button type="submit" class="btn text-white px-4" id="btn_next" style="background:{{ $isFinal ? '#15803d' : '#0F1E4D' }};" {{ $isFinal && $missing ? 'disabled' : '' }}>
                @if($isFinal)<i class="bi bi-check2-circle me-1"></i> {{ $survey?->isDraft() ? 'Submit Drone Survey' : 'Save Changes' }}@else Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>@endif
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<style>
#gtms-drone-wizard-page .dg-chip { font-size:.78rem; background:#eef2ff; color:#3730a3; border:1px solid #c7d2fe; border-radius:999px; padding:3px 10px; }
#gtms-drone-wizard-page .dg-kpi { background:#f8fafc; }
body[data-theme-version="dark"] #gtms-drone-wizard-page .dg-kpi { background:#0f172a; border-color:#334155 !important; }
</style>

<script>
(function () {
  const form = document.getElementById('dgWizardForm');
  document.getElementById('btn_save_exit')?.addEventListener('click', () => { document.getElementById('dg_exit').value = '1'; });
  document.getElementById('btn_next')?.addEventListener('click', () => { document.getElementById('dg_exit').value = '0'; });
  form.addEventListener('submit', (e) => {
    if (form.dataset.sending === '1') { e.preventDefault(); return; }
    form.dataset.sending = '1';
    form.querySelectorAll('.wizard-actions button[type="submit"]').forEach((b) => (b.disabled = true));
  });
  const unlock = () => { form.dataset.sending = '0'; form.querySelectorAll('.wizard-actions button').forEach((x) => (x.disabled = false)); };
  const isExit = () => document.getElementById('dg_exit').value === '1';

  // Step 3: keep both sets of rows and their totals independent.
  document.querySelectorAll('tbody[data-material]').forEach((extBox) => {
    const { prefix, material } = extBox.dataset;
    const addButton = document.getElementById('btn_add_' + prefix);
    const tpl = document.getElementById(prefix + '_row_template');
    const num = (value, scale) => {
      const n = parseFloat(value);
      return Number.isFinite(n) ? Math.round(n * scale) / scale : null;
    };
    const fmt = (n) => (Math.round(n * 1000) / 1000).toLocaleString('en-IN', { maximumFractionDigits: 3 });
    const recalc = () => {
      let tv = 0, tm = 0;
      extBox.querySelectorAll('.dr-ext-row').forEach((tr) => {
        const v = num(tr.querySelector('[data-f="volume_cbm"]').value, 1000);
        const d = num(tr.querySelector('[data-f="bulk_density"]').value, 10000);
        const out = tr.querySelector('.dr-ext-mt');
        if (v !== null && d !== null) { const m = Math.round(v * d * 1000) / 1000; out.value = m; tm += m; } else { out.value = ''; }
        if (v !== null) tv += v;
      });
      document.getElementById(prefix + '_total_vol').textContent = fmt(tv);
      document.getElementById(prefix + '_total_mt').textContent = fmt(tm);
    };
    const renumber = () => {
      const rows = extBox.querySelectorAll('.dr-ext-row');
      addButton.disabled = rows.length >= 50;
      rows.forEach((tr, i) => {
        tr.querySelector('.row-num').textContent = i + 1;
        tr.querySelectorAll('[data-f]').forEach((el) => { el.name = material + '[' + i + '][' + el.dataset.f + ']'; });
        tr.querySelector('.dr-ext-remove').style.visibility = rows.length > 1 ? 'visible' : 'hidden';
      });
      document.getElementById(prefix + '_count_badge').textContent = rows.length + (rows.length === 1 ? ' row' : ' rows');
      recalc();
    };
    addButton.addEventListener('click', () => {
      const wrap = document.createElement('div');
      wrap.innerHTML = tpl.innerHTML.replace(/__I__/g, String(extBox.querySelectorAll('.dr-ext-row').length));
      const tr = wrap.querySelector('.dr-ext-row');
      extBox.appendChild(tr);
      renumber();
      tr.querySelector('[data-f="mineral_name"]').focus();
    });
    extBox.addEventListener('input', recalc);
    extBox.addEventListener('click', (e) => {
      const b = e.target.closest('.dr-ext-remove'); if (!b) return;
      if (extBox.querySelectorAll('.dr-ext-row').length > 1) { b.closest('.dr-ext-row').remove(); renumber(); }
    });
    renumber();
  });

  // ---- Step 2: several flights (Add New / remove)
  const flightBox = document.getElementById('flight_rows');
  if (flightBox) {
    const tpl = document.getElementById('flight_row_template');
    const renumber = () => {
      const rows = flightBox.querySelectorAll('.dr-flight-row');
      rows.forEach((row, i) => {
        row.querySelector('.dr-flight-index').textContent = i + 1;
        row.querySelector('.dr-flight-caption').textContent = 'Flight ' + (i + 1);
        row.querySelectorAll('[data-f]').forEach((el) => { el.name = 'flights[' + i + '][' + el.dataset.f + ']'; });
        row.querySelector('.dr-flight-remove').style.visibility = rows.length > 1 ? 'visible' : 'hidden';
      });
      document.getElementById('flight_count_badge').textContent = rows.length + (rows.length === 1 ? ' flight' : ' flights');
    };
    document.getElementById('btn_add_flight').addEventListener('click', () => {
      const wrap = document.createElement('div');
      wrap.innerHTML = tpl.innerHTML.replace(/__I__/g, String(flightBox.querySelectorAll('.dr-flight-row').length));
      const row = wrap.querySelector('.dr-flight-row');
      flightBox.appendChild(row);
      renumber();
      row.querySelector('[data-f="flight_date"]').focus();
    });
    flightBox.addEventListener('click', (e) => {
      const b = e.target.closest('.dr-flight-remove');
      if (!b) return;
      if (flightBox.querySelectorAll('.dr-flight-row').length > 1) { b.closest('.dr-flight-row').remove(); renumber(); }
    });
    renumber();
  }

  // ---- Step 1: customer lookup, link dropdown filtering + autofill of empty fields
  const search = document.getElementById('dg_cust_search');
  if (search) {
    const CUSTOMERS = {!! json_encode($custJs ?? []) !!};
    const hid = document.getElementById('dg_customer_id'), nameEl = document.getElementById('dg_cust_name'), errEl = document.getElementById('dg_cust_err');
    const lease = document.getElementById('dg_lease'), mining = document.getElementById('dg_mining'), dgps = document.getElementById('dg_dgps');
    const proj = document.getElementById('dg_proj'), ec = document.getElementById('dg_ec');
    const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    // Autofill: a field is overwritten when it is empty or still holds the value we filled in
    // last time (data-auto). Anything the user typed themselves is kept.
    const autoFill = (id, v) => {
      const el = document.getElementById(id); if (!el) return;
      const cur = el.value.trim();
      if (cur === '' || (el.dataset.auto !== undefined && cur === el.dataset.auto)) { el.value = v || ''; el.dataset.auto = el.value; }
    };
    const clearAuto = (id) => { const el = document.getElementById(id); if (el && el.dataset.auto !== undefined && el.value.trim() === el.dataset.auto) { el.value = ''; el.dataset.auto = ''; } };
    // On load, values that match the selected link were filled from it: keep them replaceable
    const markAuto = (sel) => {
      const o = sel && sel.selectedOptions[0]; if (!o || !o.value) return;
      [['dg_area', o.dataset.area], ['dg_loc', o.dataset.place]].forEach(([id, v]) => { const el = document.getElementById(id); if (el && v && el.value.trim() === v) el.dataset.auto = v; });
    };
    const filter = (sel, ok) => { [...sel.options].forEach((o) => { if (!o.value) return; const y = ok(o); o.hidden = !y; o.disabled = !y; }); if (sel.selectedOptions[0]?.disabled) sel.value = ''; };
    const refilter = () => {
      const cid = hid.value;
      filter(lease, (o) => cid && o.dataset.customer === cid);
      filter(mining, (o) => cid && o.dataset.customer === cid);
      filter(dgps, (o) => cid && o.dataset.customer === cid);
      filter(proj, (o) => cid && o.dataset.customer === cid);
      const pid = proj.value;
      filter(ec, (o) => pid ? o.dataset.project === pid : (cid && (o.dataset.customer === cid || [...proj.options].some((p) => p.value && !p.disabled && p.value === o.dataset.project))));
    };
    const pickCustomer = (initial) => {
      const v = search.value.trim().toUpperCase();
      const c = CUSTOMERS.find((x) => x.mimas && x.mimas === v);
      errEl.classList.toggle('d-none', !!c || !v);
      if (!c) { if (!initial) { hid.value = ''; nameEl.textContent = ''; } refilter(); return; }
      // another customer: drop the old customer's autofilled area / location
      if (!initial && hid.value && hid.value !== String(c.id)) { clearAuto('dg_area'); clearAuto('dg_loc'); }
      hid.value = c.id;
      nameEl.innerHTML = '<i class="bi bi-check-circle-fill text-success me-1"></i>' + esc(c.name) + (c.phone ? ' · ' + esc(c.phone) : '');
      refilter();
    };
    search.addEventListener('change', () => pickCustomer(false));
    search.addEventListener('input', () => { if (search.value.trim().length >= 3) pickCustomer(false); });
    document.querySelectorAll('[name="customer_mode"]').forEach((r) => r.addEventListener('change', () => setTimeout(refilter, 0)));
    const fromOption = (o) => { if (!o || !o.value) return; autoFill('dg_area', o.dataset.area); autoFill('dg_loc', o.dataset.place); };
    lease.addEventListener('change', () => fromOption(lease.selectedOptions[0]));
    mining.addEventListener('change', () => {
      const o = mining.selectedOptions[0];
      if (o && o.value && o.dataset.lease && !lease.value) lease.value = o.dataset.lease;
      fromOption(o);
    });
    dgps.addEventListener('change', () => {
      const o = dgps.selectedOptions[0];
      if (o && o.value) {
        if (o.dataset.lease && !lease.value) lease.value = o.dataset.lease;
        if (o.dataset.mining && !mining.value) mining.value = o.dataset.mining;
      }
      fromOption(o);
    });
    proj.addEventListener('change', () => {
      const o = proj.selectedOptions[0];
      if (o && o.value && o.dataset.lease && !lease.value) lease.value = o.dataset.lease;
      fromOption(o); refilter();
    });
    form.addEventListener('submit', (e) => {
      if (isExit() || hid.value || (document.querySelector('[name="customer_mode"]:checked') || {}).value === 'new') return;
      e.preventDefault(); e.stopImmediatePropagation(); unlock();
      errEl.textContent = search.value.trim() ? 'No customer has this ID.' : 'Select the customer (type the Customer Unique ID).';
      errEl.classList.remove('d-none'); search.classList.add('is-invalid'); search.focus();
    }, true);
    [lease, mining, dgps, proj].forEach(markAuto);
    pickCustomer(true);
  }

  // ---- Step 3: block "Save & Continue" while mandatory documents are missing
  if (document.querySelector('.ecc-checklist')) {
    form.addEventListener('submit', (e) => {
      const missing = document.querySelectorAll('.ecc-checklist .ecc-row .ecc-meta .text-danger').length;
      if (isExit() || !missing) return;
      e.preventDefault(); e.stopImmediatePropagation(); unlock();
      let box = document.getElementById('dg_doc_err');
      if (!box) { box = document.createElement('div'); box.id = 'dg_doc_err'; box.className = 'alert alert-danger py-2 small'; box.setAttribute('role', 'alert'); document.querySelector('.dg-folder').before(box); }
      box.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Upload all mandatory documents before continuing (' + missing + ' pending), or mark one Optional.';
      box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }, true);
  }

  // ---- Step 4: handlers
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

  // ---- Step 5: payment + Free waiver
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
