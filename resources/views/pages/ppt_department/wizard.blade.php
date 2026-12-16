@extends('layouts.app')
@section('title', 'PPT Department Workflow')
@section('main_content')
@include('layouts.partials.workspace_theme')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">
@php
  // 7-step wizard (DB draft): Client · District · Mineral · Documents · Handling Team · Payment · Review
  $labels = ['Client', 'District', 'Mineral', 'Documents', 'Handling Team', 'Payment', 'Review'];
  $total  = count($labels);
  $isFinal = $step === $total;
  $err = fn ($k) => $errors->first($k);
  $val = fn ($k, $fallback = '') => old($k, $fallback);
  $handlers = old('handlers', $app?->handlers?->map(fn ($h) => ['person_name' => $h->name, 'role' => $h->role, 'notes' => $h->notes])->all() ?? []);
  if (empty($handlers)) $handlers = [['person_name' => '', 'role' => '', 'notes' => '']];
  $payStatus = old('payment_status', $app?->payment_status ?? 'pending');
  $payValue  = old('product_value', $app ? ($app->isFree() ? (float) $app->waived_amount : (float) $app->product_value) : 0);
  $payPaid   = old('paid_amount', $app ? (float) $app->paid_amount : 0);
  $allDocs   = collect($docs)->flatMap(fn ($f) => $f['docs']);
  $missingMandatory = $allDocs->filter(fn ($d) => $d['mandatory'] && !$d['file_url'])->pluck('name');
@endphp

<div class="content-body gtms-workspace default-height" id="gtms-ppt-wizard-page">
  <div class="container-fluid">
    <div class="wizard-wrap" style="max-width:980px;">

      {{-- Stepper --}}
      <div class="step-progress">
        @foreach($labels as $i => $label)
          @php $n = $i + 1; $canJump = $app && $n < $step; @endphp
          <div class="sp-step {{ $n < $step ? 'done' : ($n === $step ? 'active' : '') }}">
            @if($canJump)
              <a href="{{ route('ppt-department.step', ['step' => $n, 'resume' => $app->id]) }}" class="text-decoration-none" aria-label="Go to step {{ $n }}: {{ $label }}">
                <div class="circ"><i class="bi bi-check-lg"></i></div>
              </a>
            @else
              <div class="circ">@if($n < $step)<i class="bi bi-check-lg"></i>@else{{ $n }}@endif</div>
            @endif
            <div class="sp-label">{{ $label }}</div>
          </div>
        @endforeach
      </div>

      <div class="wizard-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="wc-eyebrow mb-0">Step {{ $step }} of {{ $total }} &middot; PPT Department Statutory Presentation</div>
          @if($app)
            <span class="ppt-draft-chip"><i class="bi bi-floppy me-1"></i>{{ $app->isDraft() ? 'Draft' : 'Editing' }} <strong class="font-monospace">{{ $app->application_no }}</strong></span>
          @endif
        </div>

        @if(session('error'))
          <div class="alert alert-danger mt-3 mb-0" role="alert"><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}</div>
        @endif
        @if(session('success'))
          <div class="alert alert-success mt-3 mb-0" role="status"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
        @endif
        @if($app && $app->isWithRevision())
          <div class="alert alert-warning mt-3 mb-0 d-flex gap-2" role="status">
            <i class="bi bi-arrow-repeat fs-5"></i>
            <div>
              <div class="fw-semibold">With {{ $app->revisionTargetLabel() }} for revision #{{ $app->revision_count }} since {{ optional($app->revision_sent_at)->format('d M Y, h:i A') }}</div>
              <div class="small">Reason: {{ $app->revision_reason }}</div>
              <div class="small text-muted">It comes back here (step {{ $app->revision_resume_step ?: 4 }}) when they choose "Move to PPT".</div>
            </div>
          </div>
        @endif

        <form method="POST" action="{{ $isFinal ? route('ppt-department.store') : route('ppt-department.saveStep', $step) }}" id="pptWizardForm" class="mt-3" novalidate>
          @csrf
          @if($app)<input type="hidden" name="resume" value="{{ $app->id }}">@endif
          <input type="hidden" name="exit" id="ppt_exit" value="0">

          {{-- ============ STEP 1: CLIENT ============ --}}
          @if($step === 1)
            <h4>Client &amp; Presentation Project</h4>
            <div class="wc-sub">Find the registered client, then confirm the project and contact details.</div>

            <div class="s1-lookup-card mb-3 p-3">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <label class="s1-lookup-label fw-bold mb-0" for="mimas_search_input"><i class="fa fa-fingerprint me-1"></i> Customer Unique ID Lookup</label>
                <span class="badge s1-lookup-badge"><i class="fa fa-bolt me-1"></i> Instant Autofill</span>
              </div>
              <div class="input-group s1-lookup-input-group">
                <span class="input-group-text s1-lookup-addon"><i class="fa fa-search"></i></span>
                <input type="text" id="mimas_search_input" class="form-control text-uppercase fw-bold s1-lookup-field" list="mimas_datalist" autocomplete="off"
                       placeholder="Type Customer Unique ID, client or company name">
                <button class="btn s1-btn-fetch px-3 fw-bold" type="button" id="btn_lookup_mimas"><i class="fa fa-sync-alt me-1"></i> Fetch Details</button>
              </div>
              <datalist id="mimas_datalist">
                @foreach($customers as $c)
                  @if($c->mimas_no)<option value="{{ $c->mimas_no }}">{{ $c->company_name ?: $c->customer_name }}</option>@endif
                @endforeach
              </datalist>
              <div id="mimas_feedback_box" class="mt-2 small" role="status"></div>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="select_ppt_customer">Registered Client <span class="text-danger">*</span></label>
                <select name="customer_id" id="select_ppt_customer" class="form-select {{ $err('customer_id') ? 'is-invalid' : '' }}">
                  <option value="">-- Choose Client / Entity --</option>
                  @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ (string) $val('customer_id', $app?->customer_id) === (string) $c->id ? 'selected' : '' }}>
                      {{ $c->company_name ? $c->company_name . ' (' . $c->customer_name . ')' : $c->customer_name }}{{ $c->mimas_no ? ' · ' . $c->mimas_no : '' }}
                    </option>
                  @endforeach
                </select>
                @if($err('customer_id'))<div class="invalid-feedback d-block">{{ $err('customer_id') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="field_ppt_application_no">Application No. <span class="text-muted fw-normal small">(Optional &mdash; auto-generated if left blank)</span></label>
                <input class="form-control font-monospace fw-bold {{ $err('application_no') ? 'is-invalid' : '' }}"
                       type="text"
                       name="application_no"
                       id="field_ppt_application_no"
                       maxlength="50"
                       placeholder="e.g. PPT-{{ date('Y') }}-0001 (or leave blank to auto-generate)"
                       value="{{ $val('application_no', $app?->application_no) }}">
                @if($err('application_no'))<div class="invalid-feedback d-block">{{ $err('application_no') }}</div>@endif
                <div class="form-text text-muted small">Enter a custom/client application number, or leave blank to auto-generate.</div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="field_ppt_project_name">Project / Quarry Name <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('project_name') ? 'is-invalid' : '' }}" name="project_name" id="field_ppt_project_name" maxlength="255"
                       placeholder="e.g. Rough Stone & Gravel Quarry" value="{{ $val('project_name', $app?->project_name) }}">
                @if($err('project_name'))<div class="invalid-feedback d-block">{{ $err('project_name') }}</div>@endif
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold text-navy" for="field_ppt_mobile">Primary Phone <span class="text-danger">*</span></label>
                <input class="form-control {{ $err('primary_phone') ? 'is-invalid' : '' }}" name="primary_phone" id="field_ppt_mobile" inputmode="numeric" maxlength="10"
                       data-v="mobile" placeholder="10-digit mobile" value="{{ $val('primary_phone', $app?->rep_mobile ?: $app?->customer?->mobile_num) }}">
                @if($err('primary_phone'))<div class="invalid-feedback d-block">{{ $err('primary_phone') }}</div>@endif
              </div>
              <div class="col-md-3">
                <label class="form-label fw-bold text-navy" for="field_ppt_secondary_mobile">Secondary Phone</label>
                <input class="form-control {{ $err('secondary_phone') ? 'is-invalid' : '' }}" name="secondary_phone" id="field_ppt_secondary_mobile" inputmode="numeric" maxlength="10"
                       data-v="mobile" data-v-different="primary_phone" placeholder="Optional" value="{{ $val('secondary_phone', $app?->rep_secondary_mobile ?: $app?->customer?->secondary_mobile_num) }}">
                @if($err('secondary_phone'))<div class="invalid-feedback d-block">{{ $err('secondary_phone') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="field_ppt_parivesh_email"><i class="fa fa-envelope-open me-1 text-muted"></i> Parivesh Portal Email</label>
                <input type="email" class="form-control {{ $err('parivesh_email') ? 'is-invalid' : '' }}" name="parivesh_email" id="field_ppt_parivesh_email"
                       data-v="email" data-v-label="Parivesh Portal Email" placeholder="e.g. parivesh@example.com"
                       value="{{ $val('parivesh_email', $app?->parivesh_email ?: $app?->customer?->parivesh_email) }}">
                @if($err('parivesh_email'))<div class="invalid-feedback d-block">{{ $err('parivesh_email') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="field_ppt_parivesh_password"><i class="fa fa-key me-1 text-muted"></i> Parivesh Portal Password</label>
                <div class="input-group">
                  <input type="password" class="form-control font-monospace" name="parivesh_password" id="field_ppt_parivesh_password" autocomplete="new-password" value="{{ $val('parivesh_password', $app?->parivesh_password) }}">
                  <button class="btn btn-outline-dark btn-toggle-pass" type="button" data-target="field_ppt_parivesh_password" aria-label="Show or hide password"><i class="fa fa-eye"></i></button>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy" for="field_ppt_email_password"><i class="fa fa-lock me-1 text-muted"></i> Portal / Email Password</label>
                <div class="input-group">
                  <input type="password" class="form-control font-monospace" name="email_password" id="field_ppt_email_password" autocomplete="new-password" value="{{ $val('email_password', $app?->email_password) }}">
                  <button class="btn btn-outline-dark btn-toggle-pass" type="button" data-target="field_ppt_email_password" aria-label="Show or hide password"><i class="fa fa-eye"></i></button>
                </div>
              </div>
            </div>

          {{-- ============ STEP 2: DISTRICT ============ --}}
          @elseif($step === 2)
            <h4>District Wise Details</h4>
            <div class="wc-sub">Add the district, village and survey details of the mining concession. The first row is the application's main district.</div>

            @php $pcRows = old('parcels', $parcelRows ?? []); @endphp
            <div class="pp-parcel-card mb-3" id="parcels_block">
              <div class="pp-parcel-head d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                  <span class="pp-parcel-title fw-bold"><i class="bi bi-geo-alt-fill me-1 text-primary"></i>District Jurisdiction <span class="text-danger ms-1">*</span></span>
                  <span class="badge pp-parcel-counter rounded-pill" id="parcel_count_badge">1 district</span>
                </div>
                <button type="button" class="btn pp-btn-add-parcel" id="btn_add_parcel"><i class="bi bi-plus-circle-fill me-1"></i>+ Add District</button>
              </div>
              <div class="pp-parcel-sub">District Mining Office, village and land details where the project is situated. The first row is the application's main district.</div>
              <div id="parcel_rows"></div>
              @if($errors->has('parcels'))<div class="invalid-feedback d-block px-3 pb-2">{{ $errors->first('parcels') }}</div>@endif
            </div>

            <template id="parcel_row_template">
              <div class="pp-parcel-row">
                <div class="d-flex align-items-center justify-content-between mb-2">
                  <span class="d-flex align-items-center gap-2"><span class="pp-row-index"></span><span class="pp-row-caption">Main district</span></span>
                  <button type="button" class="btn pp-btn-remove-row btn-remove-parcel" title="Remove this district row"><i class="bi bi-trash3-fill"></i></button>
                </div>
                <div class="row gx-3 gy-2">
                  <div class="col-md-4">
                    <label class="form-label lz-label">District <span class="text-danger ms-1">*</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-geo-alt"></i></span>
                      <select class="form-select lz-input" data-field="district_id">
                        <option value="">Select District</option>
                        @foreach($districts as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach
                      </select>
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Taluk&nbsp;<span class="lz-opt">(Optional)</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-pin-map"></i></span>
                      <input type="text" class="form-control lz-input" data-field="taluk" placeholder="e.g. Salem" maxlength="255" autocomplete="off">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Village<span class="text-danger ms-1">*</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-house"></i></span>
                      <input type="text" class="form-control lz-input" data-field="village" required placeholder="e.g. Kanjamalai" maxlength="255" autocomplete="off">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Survey Number<span class="text-danger ms-1">*</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-signpost-split"></i></span>
                      <input type="text" class="form-control lz-input" data-field="survey_number" required placeholder="e.g. 112/2A, 113/1" maxlength="255" autocomplete="off">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Patta Number&nbsp;<span class="lz-opt">(Optional)</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-file-earmark-text"></i></span>
                      <input type="text" class="form-control lz-input" data-field="patta" placeholder="Patta number" maxlength="255" autocomplete="off">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Land Type&nbsp;<span class="lz-opt">(Optional)</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-layers"></i></span>
                      <input type="text" class="form-control lz-input" data-field="land_type" placeholder="e.g. Patta Land" maxlength="255" autocomplete="off">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Lease Year&nbsp;<span class="lz-opt">(Optional)</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-calendar3"></i></span>
                      <input type="text" class="form-control lz-input" data-field="lease_year" placeholder="e.g. {{ date('Y') }}" inputmode="numeric" maxlength="4" autocomplete="off">
                    </div>
                  </div>
                  <div class="col-md-4">
                    <label class="form-label lz-label">Extent (Hectares)&nbsp;<span class="lz-opt">(Optional)</span></label>
                    <div class="input-group lz-group">
                      <span class="input-group-text lz-addon"><i class="bi bi-bounding-box-circles"></i></span>
                      <input type="text" class="form-control lz-input" data-field="hectares" placeholder="000.00.00" inputmode="decimal" maxlength="50" autocomplete="off">
                    </div>
                  </div>
                </div>
              </div>
            </template>

          {{-- ============ STEP 3: MINERAL ============ --}}
          @elseif($step === 3)
            <h4>Mineral Details</h4>
            <div class="wc-sub">Select the primary mineral for this presentation dossier.</div>
            @php $selMin = (string) $val('mineral_id', $app?->mineral_id); @endphp
            @php $otherSelected = $minerals->contains(fn ($m) => (string) $m->id === $selMin && strcasecmp(trim($m->name), 'Others') === 0); @endphp
            <div class="row g-2" role="radiogroup" aria-label="Mineral">
              @foreach($minerals as $min)
                <div class="col-md-4 col-sm-6">
                  <label class="opt-tile w-100 mb-0 d-flex align-items-center gap-2 {{ $selMin === (string) $min->id ? 'selected' : '' }}" style="cursor:pointer;">
                    <input type="radio" name="mineral_id" value="{{ $min->id }}" data-is-other="{{ strcasecmp(trim($min->name), 'Others') === 0 ? '1' : '0' }}" {{ $selMin === (string) $min->id ? 'checked' : '' }} style="accent-color:#0F1E4D;">
                    <span class="fw-bold text-navy">{{ $min->name }}</span>
                  </label>
                </div>
              @endforeach
            </div>
            @if($err('mineral_id'))<div class="invalid-feedback d-block mt-2">{{ $err('mineral_id') }}</div>@endif

            {{-- "Others" selected: type the mineral name (Lease / Mining parity) --}}
            <div class="mt-3 {{ $otherSelected ? '' : 'd-none' }}" id="ppt_other_mineral_box">
              <div class="p-3 rounded-3 border" style="background:#fffbeb; border-color:#fde68a !important;">
                <label class="form-label fw-bold text-dark small text-uppercase mb-1" for="ppt_other_mineral_name">
                  <i class="fa fa-pen-to-square text-warning me-1"></i> Specify Other Mineral Name <span class="text-danger">*</span>
                </label>
                <input type="text" class="form-control {{ $err('other_mineral_name') ? 'is-invalid' : '' }}" name="other_mineral_name" id="ppt_other_mineral_name" maxlength="255"
                       placeholder="e.g. Quartz, Feldspar, Laterite..." value="{{ $val('other_mineral_name', $app?->other_mineral_name) }}">
                @if($err('other_mineral_name'))<div class="invalid-feedback d-block">{{ $err('other_mineral_name') }}</div>@endif
                <div class="form-text small">Since you selected "Others", enter the mineral name.</div>
              </div>
            </div>

          {{-- ============ STEP 4: DOCUMENTS ============ --}}
          @elseif($step === 4)
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
              <div>
                <h4 class="mb-1">PPT Documents</h4>
                <div class="wc-sub mb-0">Each file uploads and is saved to the draft as soon as you choose it. Large files upload in parts and can be resumed.</div>
              </div>
              <div class="text-end">
                <div class="small fw-semibold text-dark" id="ppt_doc_counter">0 / 0 uploaded</div>
                <div class="progress mt-1" style="height:6px; width:180px;"><div class="progress-bar bg-success" id="ppt_progress_bar" style="width:0%"></div></div>
              </div>
            </div>
            @if($revisionTargets && !$app->isWithRevision())
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2 p-2 px-3 rounded-3 border" style="background:#f8fafc;">
                <div class="small text-muted"><i class="bi bi-info-circle me-1"></i>After the <strong>SEAC Agenda</strong> or <strong>SEIAA Agenda</strong> is uploaded you can send this application to Mining or EC for corrections.</div>
                <button type="button" class="btn btn-sm btn-outline-primary" id="ppt_revision_btn"><i class="bi bi-arrow-repeat me-1"></i>Move for revision</button>
              </div>
            @elseif(!$revisionTargets)
              <div class="small mt-2 p-2 px-3 rounded-3 border" style="background:#f8fafc;" id="ppt_link_box">
                <div class="text-muted"><i class="bi bi-info-circle me-1"></i>This PPT application was created on its own, so there is no Mining Plan or EC to send it back to for revision.
                  @if($linkableProjects->isNotEmpty()) Link it to the client's EC project to enable that. @else The client has no EC project to link yet. @endif
                </div>
                @if($linkableProjects->isNotEmpty())
                  <div class="d-flex flex-wrap gap-2 align-items-start mt-2">
                    <div class="flex-grow-1" style="min-width:240px;">
                      <select class="form-select form-select-sm {{ $errors->has('environment_project_id') ? 'is-invalid' : '' }}" form="pptLinkForm" name="environment_project_id" aria-label="EC project to link">
                        <option value="">-- Select EC project --</option>
                        @foreach($linkableProjects as $lp)
                          <option value="{{ $lp->id }}">{{ $lp->project_code }} · {{ $lp->project_name }} ({{ $lp->category }}{{ $lp->sub_category ? '/' . $lp->sub_category : '' }}){{ $lp->mining_application_id ? ' · with Mining Plan' : ' · EC only' }}</option>
                        @endforeach
                      </select>
                      @error('environment_project_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" form="pptLinkForm" class="btn btn-sm btn-outline-primary"><i class="bi bi-link-45deg me-1"></i>Link EC project</button>
                  </div>
                @endif
              </div>
            @endif
            @if($err('documents'))
              <div class="alert alert-danger py-2 small mt-2" id="ppt_doc_err" role="alert">
                <i class="bi bi-exclamation-circle me-1"></i>{{ $err('documents') }}
              </div>
            @endif
            <div id="ppt_docs_root" class="mt-3"></div>

          {{-- ============ STEP 5: HANDLING TEAM ============ --}}
          @elseif($step === 5)
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
              <div>
                <h4 class="mb-1">Project Handling Team</h4>
                <div class="wc-sub mb-0">Technical team, presentation speakers and SEAC / SEIAA attendees.</div>
              </div>
              <button type="button" class="btn btn-sm text-white px-3" id="btn_add_ppt_handler" style="background:#0F1E4D;"><i class="bi bi-person-plus-fill me-1"></i> Add Person</button>
            </div>
            <div class="table-responsive">
              <table class="table table-bordered align-middle mb-2">
                <thead class="bg-light" style="font-size:.85rem;"><tr><th class="text-center" style="width:50px">#</th><th style="width:30%">Person Name</th><th style="width:30%">Role / Designation</th><th>Notes</th><th class="text-center" style="width:60px"><span class="visually-hidden">Remove</span></th></tr></thead>
                <tbody id="ppt_handlers_tbody">
                  @foreach($handlers as $hi => $h)
                    <tr>
                      <td class="text-center fw-bold row-num">{{ $loop->iteration }}</td>
                      <td>
                        <input type="text" name="handlers[{{ $hi }}][person_name]" class="form-control form-control-sm {{ $err("handlers.$hi.person_name") ? 'is-invalid' : '' }}" value="{{ $h['person_name'] ?? '' }}" placeholder="e.g. Er. M. Senthil Kumar" aria-label="Person name">
                      </td>
                      <td>
                        <input type="text" name="handlers[{{ $hi }}][role]" class="form-control form-control-sm {{ $err("handlers.$hi.role") ? 'is-invalid' : '' }}" value="{{ $h['role'] ?? '' }}" placeholder="e.g. Presentation Speaker" aria-label="Role">
                        @if($err("handlers.$hi.role"))<div class="invalid-feedback d-block">{{ $err("handlers.$hi.role") }}</div>@endif
                      </td>
                      <td><input type="text" name="handlers[{{ $hi }}][notes]" class="form-control form-control-sm" value="{{ $h['notes'] ?? '' }}" placeholder="Responsibilities" aria-label="Notes"></td>
                      <td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-ppt-handler" aria-label="Remove person"><i class="bi bi-trash"></i></button></td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            <div class="small text-muted">Leave a row empty to skip it. A role is needed for every person.</div>

          {{-- ============ STEP 6: PAYMENT ============ --}}
          @elseif($step === 6)
            <h4 class="mb-1">Payment Details &amp; Billing Ledger</h4>
            <div class="wc-sub">Presentation preparation fee and client settlement.</div>
            <div class="row g-3 mb-3">
              <div class="col-md-4"><div class="p-3 rounded-3 border" style="background:#f8fafc;"><div class="small fw-semibold text-uppercase text-dark" id="ppt_val_label">Service / Product Value</div><div class="h4 fw-bold mb-0 mt-1" id="disp_ppt_val">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border" style="background:#f0fdf4;"><div class="small fw-semibold text-uppercase text-success">Paid Amount</div><div class="h4 fw-bold mb-0 mt-1 text-success" id="disp_ppt_paid">₹ 0.00</div></div></div>
              <div class="col-md-4"><div class="p-3 rounded-3 border" style="background:#fff7ed;"><div class="small fw-semibold text-uppercase text-danger">Pending Balance</div><div class="h4 fw-bold mb-0 mt-1 text-danger" id="disp_ppt_pending">₹ 0.00</div></div></div>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="field_ppt_val">Product / Fee Value (₹)</label>
                <input type="number" step="0.01" min="0" name="product_value" id="field_ppt_val" class="form-control fw-bold {{ $err('product_value') ? 'is-invalid' : '' }}" value="{{ number_format((float) $payValue, 2, '.', '') }}">
                @if($err('product_value'))<div class="invalid-feedback d-block">{{ $err('product_value') }}</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="field_ppt_paid">Paid Amount (₹) - Advance Paid Amount</label>
                @php $paidLocked = \App\Support\ReceiptLock::has('ppt', $app?->id); @endphp
                <input type="number" step="0.01" min="0" name="paid_amount" id="field_ppt_paid" class="form-control fw-bold {{ $err('paid_amount') ? 'is-invalid' : '' }}" value="{{ number_format((float) ($paidLocked ? $app->paid_amount : $payPaid), 2, '.', '') }}" @readonly($paidLocked) data-receipt-locked="{{ $paidLocked ? 1 : 0 }}">
                @if($err('paid_amount'))<div class="invalid-feedback d-block">{{ $err('paid_amount') }}</div>@endif
                @if($paidLocked)<div class="small text-danger mt-1"><i class="bi bi-lock-fill"></i> Locked: receipts are issued for this application. Use Accounts for payment corrections.</div>@endif
              </div>
              <div class="col-md-4">
                <label class="form-label fw-bold text-navy small" for="field_ppt_pending">Pending Balance (₹)</label>
                <input type="number" step="0.01" id="field_ppt_pending" class="form-control bg-light fw-bold" readonly>
              </div>
              <div class="col-12 d-flex align-items-center gap-2 flex-wrap">
                <span class="small fw-semibold text-dark">Quick presets:</span>
                <button type="button" class="btn btn-sm btn-outline-success py-0 ppt-preset" data-preset="full">100% Paid</button>
                <button type="button" class="btn btn-sm btn-outline-primary py-0 ppt-preset" data-preset="half">50% Advance</button>
                <button type="button" class="btn btn-sm btn-outline-dark py-0 ppt-preset" data-preset="zero">Nothing Paid</button>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy small" for="field_ppt_status">Settlement Status</label>
                <select class="form-select {{ $err('payment_status') ? 'is-invalid' : '' }}" name="payment_status" id="field_ppt_status">
                  <option value="pending" {{ $payStatus === 'pending' ? 'selected' : '' }}>Pending (Full Balance Due)</option>
                  <option value="partial" {{ $payStatus === 'partial' ? 'selected' : '' }}>Partial Payment Received</option>
                  <option value="paid" {{ $payStatus === 'paid' ? 'selected' : '' }}>Paid (Fully Settled)</option>
                  <option value="free" {{ $payStatus === 'free' ? 'selected' : '' }} @disabled($paidLocked ?? false)>Free — fee waived (no charge)</option>
                </select>
                @if($err('payment_status'))<div class="invalid-feedback d-block">{{ $err('payment_status') }}</div>@endif
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-navy small" for="ppt_pay_notes">Receipt / Reference Notes</label>
                <input type="text" class="form-control" name="payment_notes" id="ppt_pay_notes" maxlength="1000" placeholder="e.g. SPCB Demand Note receipt no." value="{{ $val('payment_notes', $app?->payments?->first()?->notes && !$app?->isFree() ? $app->payments->first()->notes : '') }}">
              </div>
              <div class="col-12">
                <label class="form-label fw-bold text-navy small" for="f_payment_remark">Remark <span class="text-muted fw-normal">(Optional)</span></label>
                <textarea class="form-control {{ $err('payment_remark') ? 'is-invalid' : '' }}" name="payment_remark" id="f_payment_remark" rows="2" maxlength="1000"
                          placeholder="e.g. Advance received by cash on 01-Dec-2026, balance after report submission">{{ $val('payment_remark', $app?->payment_remark) }}</textarea>
                @if($err('payment_remark'))<div class="invalid-feedback d-block">{{ $err('payment_remark') }}</div>@endif
                <div class="form-text">Notes about the advance or payment (mode, date, who received it).</div>
              </div>
              <div class="col-12 {{ $payStatus === 'free' ? '' : 'd-none' }}" id="ppt_waiver_box">
                <div class="p-3 rounded-3" style="background:#f5f3ff; border:1.5px dashed #a78bfa;">
                  <label class="form-label fw-semibold mb-1" for="ppt_waiver_reason" style="color:#5b21b6;"><i class="fa fa-gift me-1"></i> Reason for waiving the fee <span class="text-danger">*</span></label>
                  <textarea class="form-control {{ $err('waiver_reason') ? 'is-invalid' : '' }}" name="waiver_reason" id="ppt_waiver_reason" rows="2" maxlength="1000" placeholder="Why is this presentation free of charge?">{{ $val('waiver_reason', $app?->waiver_reason) }}</textarea>
                  @if($err('waiver_reason'))<div class="invalid-feedback d-block">{{ $err('waiver_reason') }}</div>@endif
                  <small class="text-muted">Kept permanently with the application. Nothing is due or invoiced.</small>
                </div>
              </div>
            </div>

          {{-- ============ STEP 7: REVIEW ============ --}}
          @elseif($step === 7)
            <div class="ppt-review">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
              <div>
                <h4 class="mb-1 text-navy fw-bold"><i class="bi bi-clipboard2-check-fill text-primary me-2"></i>Review &amp; Final Submit</h4>
                <div class="wc-sub">Verify all applicant details, presentation credentials, statutory documents, handling personnel, and payment details before final submission.</div>
              </div>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill font-monospace fw-bold">
                <i class="bi bi-shield-check me-1"></i>Pre-Submission Review
              </span>
            </div>

            @php
              $uploadedCount = $allDocs->filter(fn ($d) => $d['file_url'])->count();
              $totalDocs = $allDocs->count();
              $paySt = $app->payment_status ?? 'pending';
            @endphp
            @if($missingMandatory->isNotEmpty())
              <div class="alert alert-warning small mb-3" role="alert">
                <i class="bi bi-exclamation-triangle me-1"></i>
                Mandatory documents still pending: <strong>{{ $missingMandatory->implode(', ') }}</strong>.
                <a href="{{ route('ppt-department.step', ['step' => 4, 'resume' => $app->id]) }}" class="alert-link ms-1">Go to Step 4 to upload or mark Optional</a>.
              </div>
            @endif

            {{-- 4-BENTO METRIC OVERVIEW --}}
            <div class="row g-3 mb-4">
              <!-- Bento 1: Applicant Entity -->
              <div class="col-xl-3 col-md-6">
                <div class="rv-kpi h-100" style="border-left: 4px solid #0284c7 !important;">
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted text-uppercase fw-bold" style="font-size:11px;">Applicant Entity</span>
                    <i class="bi bi-person-badge-fill text-primary"></i>
                  </div>
                  <div class="fw-bold text-navy text-truncate" title="{{ $app->customer?->company_name ?: ($app->customer?->customer_name ?: '—') }}">
                    {{ $app->customer?->company_name ?: ($app->customer?->customer_name ?: '—') }}
                  </div>
                  <div class="mt-1">
                    <span class="badge bg-light text-primary border font-monospace" style="font-size:11px;">MIMAS: {{ $app->customer?->mimas_no ?: '—' }}</span>
                  </div>
                </div>
              </div>

              <!-- Bento 2: Project & Mineral -->
              <div class="col-xl-3 col-md-6">
                <div class="rv-kpi h-100" style="border-left: 4px solid #10b981 !important;">
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted text-uppercase fw-bold" style="font-size:11px;">Quarry &amp; Mineral</span>
                    <i class="bi bi-geo-alt-fill text-success"></i>
                  </div>
                  <div class="fw-bold text-navy text-truncate" title="{{ $app->mineral?->name ?: 'Not specified' }}{{ $app->other_mineral_name ? ' (' . $app->other_mineral_name . ')' : '' }}">
                    {{ $app->mineral?->name ?: 'Not specified' }}{{ $app->other_mineral_name ? ' (' . $app->other_mineral_name . ')' : '' }}
                  </div>
                  <div class="mt-1">
                    <span class="badge bg-light text-success border rv-wrap" style="font-size:11px;"><i class="bi bi-pin-map-fill me-1"></i>{{ $app->district?->name ?: '—' }}{{ $app->taluk_village ? ' · ' . $app->taluk_village : '' }}</span>
                  </div>
                </div>
              </div>

              <!-- Bento 3: Statutory Uploads -->
              <div class="col-xl-3 col-md-6">
                <div class="rv-kpi h-100" style="border-left: 4px solid #f59e0b !important;">
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted text-uppercase fw-bold" style="font-size:11px;">Statutory Uploads</span>
                    <i class="bi bi-folder-check text-warning"></i>
                  </div>
                  <div class="fw-bold text-dark">
                    {{ $uploadedCount }} <span class="fs-6 text-muted fw-normal">/ {{ $totalDocs }} Files</span>
                  </div>
                  <div class="mt-1">
                    @if($allDocs->where('mandatory', true)->isEmpty())
                      <span class="badge bg-light text-secondary border" style="font-size:11px;"><i class="bi bi-info-circle me-1"></i>No mandatory documents</span>
                    @elseif($missingMandatory->isEmpty())
                      <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:11px;"><i class="bi bi-check-circle-fill me-1"></i>All Mandatory Uploaded</span>
                    @else
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle" style="font-size:11px;">{{ $missingMandatory->count() }} Mandatory Pending</span>
                    @endif
                  </div>
                </div>
              </div>

              <!-- Bento 4: Billing Ledger -->
              <div class="col-xl-3 col-md-6">
                <div class="rv-kpi h-100" style="border-left: 4px solid #8b5cf6 !important;">
                  <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="small text-muted text-uppercase fw-bold" style="font-size:11px;">Billing &amp; Ledger</span>
                    <i class="bi bi-cash-stack" style="color:#8b5cf6;"></i>
                  </div>
                  <div class="fw-bold text-success">
                    ₹ {{ inr((float) ($app->isFree() ? 0 : $app->paid_amount)) }}
                  </div>
                  <div class="mt-1 d-flex justify-content-between align-items-center">
                    <span class="small text-muted" style="font-size:11px;">Due: ₹ {{ inr((float) ($app->isFree() ? 0 : $app->pending_amount)) }}</span>
                    <span class="badge {{ $app->isFree() ? 'text-white' : ($paySt === 'paid' ? 'bg-success text-white' : ($paySt === 'partial' ? 'bg-warning text-dark' : 'bg-danger text-white')) }}" style="font-size:10.5px;{{ $app->isFree() ? 'background:#6D28D9;' : '' }}">
                      {{ $app->isFree() ? 'Free (Waived)' : ucfirst($paySt) }}
                    </span>
                  </div>
                </div>
              </div>
            </div>

            {{-- 1. APPLICANT & PRESENTATION ENTITY IDENTITY --}}
            <div class="rv-card mb-4">
              <div class="rv-card-head">
                <div class="d-flex align-items-center gap-2">
                  <div class="s8-panel-header-icon" style="width:28px; height:28px; border-radius:6px; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center;"><i class="bi bi-person-badge-fill"></i></div>
                  <h6 class="mb-0 fw-bold text-navy">1. Applicant &amp; Entity Identity</h6>
                  <span class="badge bg-secondary-subtle text-secondary border font-monospace">Step 1</span>
                </div>
                <a href="{{ route('ppt-department.step', ['step' => 1, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                  <i class="bi bi-pencil-square me-1"></i>Edit Step 1
                </a>
              </div>
              <div class="p-3">
                <div class="row g-3">
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Client / Authorized Person</div>
                      <div class="fw-bold text-dark mt-1">{{ $app->customer?->customer_name ?: '—' }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Firm / Company Name</div>
                      <div class="fw-bold text-dark mt-1">{{ $app->customer?->company_name ?: '—' }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Customer Unique ID (MIMAS)</div>
                      <div class="fw-bold text-primary font-monospace mt-1">{{ $app->customer?->mimas_no ?: '—' }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Application No.</div>
                      <div class="fw-bold text-dark font-monospace mt-1">{{ $app->application_no }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Primary Phone</div>
                      <div class="fw-bold text-dark mt-1"><i class="bi bi-telephone-fill text-muted me-1"></i>{{ $app->rep_mobile ?: ($app->customer?->mobile_num ?: '—') }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Secondary Phone</div>
                      <div class="fw-bold text-dark mt-1">{{ $app->rep_secondary_mobile ?: 'Not provided' }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Email Address</div>
                      <div class="fw-bold text-dark mt-1 text-truncate" title="{{ $app->customer?->email }}"><i class="bi bi-envelope-fill text-muted me-1"></i>{{ $app->customer?->email ?: '—' }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Presentation Project</div>
                      <div class="fw-bold text-dark mt-1 text-truncate" title="{{ $app->project_name }}">{{ $app->project_name ?: '—' }}</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {{-- 2. STATUTORY PORTAL CREDENTIALS --}}
            <div class="rv-card mb-4">
              <div class="rv-card-head">
                <div class="d-flex align-items-center gap-2">
                  <div class="s8-panel-header-icon" style="width:28px; height:28px; border-radius:6px; background:#fef9c3; color:#ca8a04; display:flex; align-items:center; justify-content:center;"><i class="bi bi-key-fill"></i></div>
                  <h6 class="mb-0 fw-bold text-navy">2. Statutory Portal Credentials</h6>
                  <span class="badge bg-secondary-subtle text-secondary border font-monospace">Step 1</span>
                </div>
                <a href="{{ route('ppt-department.step', ['step' => 1, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                  <i class="bi bi-pencil-square me-1"></i>Edit Step 1
                </a>
              </div>
              <div class="p-3">
                <div class="row g-3">
                  <div class="col-md-12">
                    <div class="rv-tile">
                      <div class="text-uppercase text-muted fw-bold mb-1" style="font-size:11px;"><i class="fa fa-envelope-open text-info me-1"></i> Parivesh Portal Email</div>
                      @if($app->parivesh_email)
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-1">
                          <span class="fw-bold">{{ $app->parivesh_email }}</span>
                          <button class="btn btn-sm btn-outline-secondary btn-copy-text" type="button" data-value="{{ $app->parivesh_email }}" title="Copy Parivesh Email"><i class="fa fa-copy"></i></button>
                        </div>
                      @else
                        <span class="text-muted small fst-italic">Not provided</span>
                      @endif
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="rv-tile">
                      <div class="text-uppercase text-muted fw-bold mb-1" style="font-size:11px;"><i class="fa fa-key text-warning me-1"></i> Parivesh Portal Password</div>
                      @if($app->parivesh_password)
                        <div class="input-group input-group-sm mt-2 rv-secret">
                          <input type="password" class="form-control font-monospace fw-bold" id="rev_parivesh_password" value="{{ $app->parivesh_password }}" readonly>
                          <button class="btn btn-outline-secondary btn-toggle-pass" type="button" data-target="rev_parivesh_password" title="Show / Hide Password"><i class="fa fa-eye"></i></button>
                          <button class="btn btn-outline-secondary btn-copy-text" type="button" data-value="{{ $app->parivesh_password }}" title="Copy Password"><i class="fa fa-copy"></i></button>
                        </div>
                      @else
                        <span class="text-muted small fst-italic">Not provided</span>
                      @endif
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="rv-tile">
                      <div class="text-uppercase text-muted fw-bold mb-1" style="font-size:11px;"><i class="fa fa-envelope-open-text text-primary me-1"></i> Portal / Email Password</div>
                      @if($app->email_password)
                        <div class="input-group input-group-sm mt-2 rv-secret">
                          <input type="password" class="form-control font-monospace fw-bold" id="rev_email_password" value="{{ $app->email_password }}" readonly>
                          <button class="btn btn-outline-secondary btn-toggle-pass" type="button" data-target="rev_email_password" title="Show / Hide Password"><i class="fa fa-eye"></i></button>
                          <button class="btn btn-outline-secondary btn-copy-text" type="button" data-value="{{ $app->email_password }}" title="Copy Password"><i class="fa fa-copy"></i></button>
                        </div>
                      @else
                        <span class="text-muted small fst-italic">Not provided</span>
                      @endif
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {{-- 3. QUARRY LOCATION & MINERAL SCOPE --}}
            <div class="rv-card mb-4">
              <div class="rv-card-head">
                <div class="d-flex align-items-center gap-2">
                  <div class="s8-panel-header-icon" style="width:28px; height:28px; border-radius:6px; background:#fee2e2; color:#ef4444; display:flex; align-items:center; justify-content:center;"><i class="bi bi-geo-alt-fill"></i></div>
                  <h6 class="mb-0 fw-bold text-navy">3. Quarry Location &amp; Mineral Scope</h6>
                  <span class="badge bg-secondary-subtle text-secondary border font-monospace">Steps 2 &amp; 3</span>
                </div>
                <div class="d-flex gap-2">
                  <a href="{{ route('ppt-department.step', ['step' => 2, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                    <i class="bi bi-pencil-square me-1"></i>Edit Step 2
                  </a>
                  <a href="{{ route('ppt-department.step', ['step' => 3, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                    <i class="bi bi-pencil-square me-1"></i>Edit Step 3
                  </a>
                </div>
              </div>
              <div class="p-3">
                <div class="row g-3">
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Jurisdiction District</div>
                      @php $rvParcels = $app->landParcels; @endphp
                      <div class="fw-bold text-dark mt-1"><i class="bi bi-building me-1 text-muted"></i>{{ $rvParcels->isNotEmpty() ? $rvParcels->map(fn ($p) => $p->district?->name)->filter()->unique()->implode(', ') : ($app->district?->name ?: '—') }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Taluk / Village / Site</div>
                      @if($rvParcels->isNotEmpty())
                        @foreach($rvParcels as $rp)
                          <div class="fw-bold text-dark mt-1" style="font-size:.84rem;"><i class="bi bi-geo me-1 text-muted"></i>{{ $rp->village ?: '—' }}@if($rp->taluk) <span class="text-muted fw-normal">· {{ $rp->taluk }}</span>@endif @if($rp->survey_number) <span class="text-muted fw-normal">· S.F.No {{ $rp->survey_number }}</span>@endif @if($rvParcels->count() > 1)<span class="text-muted fw-normal">({{ $rp->district?->name }})</span>@endif</div>
                        @endforeach
                      @else
                        <div class="fw-bold text-dark mt-1"><i class="bi bi-geo me-1 text-muted"></i>{{ $app->taluk_village ?: '—' }}</div>
                      @endif
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Mineral Type</div>
                      <div class="fw-bold text-primary mt-1"><i class="bi bi-gem me-1"></i>{{ $app->mineral?->name ?: '—' }}</div>
                    </div>
                  </div>
                  <div class="col-lg-3 col-md-6">
                    <div class="rv-tile h-100">
                      <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Specific Mineral Name</div>
                      <div class="fw-bold text-dark mt-1">{{ $app->other_mineral_name ?: ($app->mineral?->name ?: '—') }}</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {{-- 4. STATUTORY PRESENTATION DOCUMENTS --}}
            <div class="rv-card mb-4">
              <div class="rv-card-head">
                <div class="d-flex align-items-center gap-2">
                  <div class="s8-panel-header-icon" style="width:28px; height:28px; border-radius:6px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center;"><i class="bi bi-folder-check"></i></div>
                  <h6 class="mb-0 fw-bold text-navy">4. Statutory Presentation Documents</h6>
                  <span class="badge bg-secondary-subtle text-secondary border font-monospace">Step 4</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-light text-dark border fw-bold">{{ $uploadedCount }} / {{ $totalDocs }} Uploaded</span>
                  <a href="{{ route('ppt-department.step', ['step' => 4, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                    <i class="bi bi-pencil-square me-1"></i>Edit Step 4
                  </a>
                </div>
              </div>
              <div class="p-0">
                <div class="table-responsive">
                  <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                    <thead class="bg-light">
                      <tr>
                        <th style="width:40px;" class="text-center">#</th>
                        <th style="width:30%;">Document Name</th>
                        <th style="width:15%;">Requirement</th>
                        <th style="width:30%;">Attached File</th>
                        <th style="width:12%;">Status</th>
                        <th style="width:13%;" class="text-end pe-3">Action</th>
                      </tr>
                    </thead>
                    <tbody>
                      @forelse($allDocs as $dIdx => $d)
                        <tr>
                          <td class="text-center text-muted fw-bold">{{ $dIdx + 1 }}</td>
                          <td>
                            <div class="fw-bold text-navy">{{ $d['name'] }}</div>
                            @if(!empty($d['is_custom']))
                              <span class="badge bg-light text-muted border" style="font-size:10px;">Custom Upload</span>
                            @endif
                          </td>
                          <td>
                            @if($d['mandatory'])
                              <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold">Mandatory</span>
                            @else
                              <span class="badge bg-light text-muted border">Optional</span>
                            @endif
                          </td>
                          <td>
                            @if($d['file_url'])
                              <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-check-fill text-success fs-5"></i>
                                <div class="text-truncate" style="max-width:240px;">
                                  <div class="fw-semibold text-dark text-truncate" title="{{ $d['file_name'] }}">{{ $d['file_name'] }}</div>
                                  <small class="text-muted">{{ $d['file_size'] }}</small>
                                </div>
                              </div>
                            @else
                              <span class="text-muted fst-italic"><i class="bi bi-dash-circle me-1"></i>No file attached</span>
                            @endif
                          </td>
                          <td>
                            @if($d['file_url'])
                              <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2 me-1"></i>Uploaded</span>
                            @else
                              @if($d['mandatory'])
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Pending</span>
                              @else
                                <span class="badge bg-light text-muted border">Not Uploaded</span>
                              @endif
                            @endif
                          </td>
                          <td class="text-end pe-3">
                            @if($d['file_url'])
                              <a href="{{ $d['file_url'] }}" target="_blank" class="btn btn-xs btn-outline-primary" style="padding:2px 8px; font-size:11px;" title="View Document">
                                <i class="fa fa-external-link-alt me-1"></i>View
                              </a>
                            @else
                              <span class="text-muted">—</span>
                            @endif
                          </td>
                        </tr>
                      @empty
                        <tr>
                          <td colspan="6" class="text-center text-muted py-3">No documents registered.</td>
                        </tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            {{-- 5. PROJECT HANDLING PERSONNEL & DEFENSE TEAM --}}
            <div class="rv-card mb-4">
              <div class="rv-card-head">
                <div class="d-flex align-items-center gap-2">
                  <div class="s8-panel-header-icon" style="width:28px; height:28px; border-radius:6px; background:#ccfbf1; color:#0d9488; display:flex; align-items:center; justify-content:center;"><i class="bi bi-people-fill"></i></div>
                  <h6 class="mb-0 fw-bold text-navy">5. Project Handling Personnel &amp; Presentation Team</h6>
                  <span class="badge bg-secondary-subtle text-secondary border font-monospace">Step 5</span>
                </div>
                <a href="{{ route('ppt-department.step', ['step' => 5, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                  <i class="bi bi-pencil-square me-1"></i>Edit Step 5
                </a>
              </div>
              <div class="p-0">
                @if($app->handlers && $app->handlers->isNotEmpty())
                  <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" style="font-size:13px;">
                      <thead class="bg-light">
                        <tr>
                          <th style="width:50px;" class="text-center">#</th>
                          <th style="width:30%;">Person Name</th>
                          <th style="width:25%;">Role / Designation</th>
                          <th>Responsibilities &amp; Presentation Notes</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($app->handlers as $hIdx => $h)
                          <tr>
                            <td class="text-center fw-bold text-muted">{{ $hIdx + 1 }}</td>
                            <td class="fw-bold text-navy">
                              <div class="d-flex align-items-center gap-2">
                                <div style="width:28px; height:28px; border-radius:50%; background:#e0f2fe; color:#0284c7; display:flex; align-items:center; justify-content:center; font-size:13px;"><i class="bi bi-person-fill"></i></div>
                                <span>{{ $h->name }}</span>
                              </div>
                            </td>
                            <td>
                              <span class="badge bg-light text-dark border px-2 py-1">
                                <i class="bi bi-briefcase-fill me-1 text-muted"></i>{{ $h->role }}
                              </span>
                            </td>
                            <td>
                              <span class="text-muted">{{ $h->notes ?: '—' }}</span>
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @else
                  <div class="p-3 text-muted text-center"><i class="bi bi-info-circle me-1"></i>No handling personnel added to this presentation draft.</div>
                @endif
              </div>
            </div>

            {{-- 6. PRESENTATION BILLING LEDGER & SETTLEMENT --}}
            <div class="rv-card mb-4">
              <div class="rv-card-head">
                <div class="d-flex align-items-center gap-2">
                  <div class="s8-panel-header-icon" style="width:28px; height:28px; border-radius:6px; background:#ede9fe; color:#7c3aed; display:flex; align-items:center; justify-content:center;"><i class="bi bi-receipt"></i></div>
                  <h6 class="mb-0 fw-bold text-navy">6. Presentation Billing Ledger &amp; Settlement</h6>
                  <span class="badge bg-secondary-subtle text-secondary border font-monospace">Step 6</span>
                </div>
                <a href="{{ route('ppt-department.step', ['step' => 6, 'resume' => $app->id]) }}" class="btn btn-sm btn-outline-primary" style="font-size:12px; font-weight:600;">
                  <i class="bi bi-pencil-square me-1"></i>Edit Step 6
                </a>
              </div>
              <div class="p-3">
                @if($app->isFree())
                  <div class="p-3 rounded-3" style="background:#f5f3ff; border:1.5px dashed #a78bfa;">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                      <div class="fw-bold" style="color:#5b21b6; font-size:14px;"><i class="fa fa-gift me-1"></i> Free Presentation &mdash; Statutory Fee Waived</div>
                      <span class="badge text-white px-2 py-1" style="background:#6D28D9; font-size:11px;">100% Waived</span>
                    </div>
                    <div class="row g-3 small">
                      <div class="col-md-4">
                        <span class="text-muted d-block">Quoted Service Value:</span>
                        <strong class="text-dark">{{ (float) $app->waived_amount > 0 ? '₹ ' . inr((float) $app->waived_amount) : 'Not quoted' }}</strong>
                      </div>
                      <div class="col-md-4">
                        <span class="text-muted d-block">Amount Due / Invoiced:</span>
                        <strong class="text-success">₹ 0.00</strong>
                      </div>
                      <div class="col-md-4">
                        <span class="text-muted d-block">Settlement Status:</span>
                        <strong class="text-purple" style="color:#7c3aed;">Free (No payment required)</strong>
                      </div>
                      <div class="col-12 mt-2 pt-2 border-top border-purple-subtle">
                        <span class="text-muted d-block">Official Waiver Justification:</span>
                        <span class="text-dark fw-semibold">{{ $app->waiver_reason ?: 'No justification specified' }}</span>
                      </div>
                    </div>
                  </div>
                @else
                  <div class="row g-3">
                    <div class="col-lg-3 col-md-6">
                      <div class="rv-tile h-100">
                        <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Presentation Product Value</div>
                        <div class="fw-bold text-dark mt-1">₹ {{ inr((float) $app->product_value) }}</div>
                      </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                      <div class="rv-tile h-100">
                        <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Amount Remitted / Paid</div>
                        <div class="fw-bold text-success mt-1">₹ {{ inr((float) $app->paid_amount) }}</div>
                      </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                      <div class="rv-tile h-100">
                        <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Balance Due / Pending</div>
                        <div class="fw-bold text-danger mt-1">₹ {{ inr((float) $app->pending_amount) }}</div>
                      </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                      <div class="rv-tile h-100">
                        <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Settlement Status</div>
                        <div class="mt-1">
                          <span class="badge {{ $paySt === 'paid' ? 'bg-success text-white' : ($paySt === 'partial' ? 'bg-warning text-dark' : 'bg-danger text-white') }} px-2 py-1">
                            {{ ucfirst($paySt) }}
                          </span>
                        </div>
                      </div>
                    </div>
                    @if($app->payments?->first()?->notes)
                      <div class="col-12">
                        <div class="rv-tile">
                          <div class="text-uppercase text-muted fw-bold" style="font-size:10.5px; letter-spacing:0.04em;">Receipt / Reference Notes</div>
                          <div class="text-dark small mt-1">{{ $app->payments->first()->notes }}</div>
                        </div>
                      </div>
                    @endif
                  </div>
                @endif
              </div>
            </div>
            </div>
          @endif

          {{-- Actions --}}
          <div class="wizard-actions mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            @if($step === 1)
              <a href="{{ route('ppt-department.index') }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-x-lg"></i> Cancel</a>
            @else
              <a href="{{ route('ppt-department.step', ['step' => $step - 1, 'resume' => $app?->id]) }}" class="btn btn-outline-dark btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
            @endif
            <div class="d-flex gap-2 flex-wrap">
              @if(!$isFinal)
                <button type="submit" class="btn btn-outline-primary btn-sm px-3" id="btn_ppt_save_exit"><i class="bi bi-floppy me-1"></i> Save Draft &amp; Exit</button>
              @endif
              <button type="submit" class="btn text-white px-4" id="btn_ppt_next" style="background:{{ $isFinal ? '#15803d' : '#0F1E4D' }};" {{ $isFinal && $missingMandatory->isNotEmpty() ? 'disabled' : '' }}>
                @if($isFinal)
                  <i class="bi bi-check2-circle me-1"></i> {{ $app?->isDraft() ? 'Submit Application' : 'Save Changes' }}
                @else
                  Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
                @endif
              </button>
            </div>
          </div>
        </form>
        @if($step === 4 && $app && $linkableProjects->isNotEmpty())
          {{-- outside the wizard form (no nested forms); the select/button above use form="pptLinkForm" --}}
          <form id="pptLinkForm" method="POST" action="{{ route('ppt-department.linkProject', $app->id) }}" class="d-none">@csrf</form>
        @endif
        @if($step === 4 && $revisionTargets && !$app->isWithRevision())
          @php
            $rmOpts = [];
            if (in_array('mining', $revisionTargets, true)) $rmOpts[] = ['value' => 'mining', 'label' => 'Move to Mining', 'desc' => 'Reopen the Mining Plan ' . ($app->environmentProject?->miningApplication?->application_no ?? '') . ' for corrections. After the update it moves to PPT or EC.', 'icon' => 'bi-hammer'];
            if (in_array('environment', $revisionTargets, true)) $rmOpts[] = ['value' => 'environment', 'label' => 'Move to EC', 'desc' => 'Reopen the Environment Clearance ' . ($app->environmentProject?->project_code ?? '') . ' (' . ($app->environmentProject?->category ?? 'EC') . ') for corrections, then back to PPT.', 'icon' => 'bi-tree'];
          @endphp
          @include('partials.revision-move-modal', [
            'rmId' => 'pptRevisionModal',
            'rmUrl' => route('ppt-department.revisionMove', $app->id),
            'rmTitle' => 'What next for ' . $app->application_no . '?',
            'rmIntro' => 'Continue in PPT, or send the application back for corrections.',
            'rmOptions' => $rmOpts,
            'rmContinue' => 'Continue to the next step',
            'rmHidden' => ['resume_step' => 4],
          ])
        @endif
      </div>
    </div>
  </div>
</div>

<style>
#gtms-ppt-wizard-page .pp-parcel-card { border:1.5px solid #e2e8f0; border-radius:12px; overflow:hidden; background:#fff; }
#gtms-ppt-wizard-page .pp-parcel-head { background:#f8fafc; border-bottom:1.5px solid #e2e8f0; padding:10px 14px; }
#gtms-ppt-wizard-page .pp-parcel-title { font-size:.88rem; color:#1e293b; }
#gtms-ppt-wizard-page .pp-parcel-sub { font-size:.76rem; color:#64748b; padding:8px 14px 0; }
#gtms-ppt-wizard-page .pp-parcel-counter { background:#e2e8f0; color:#475569; font-weight:600; font-size:.74rem; padding:4px 10px; }
#gtms-ppt-wizard-page .pp-btn-add-parcel { background:linear-gradient(135deg,#0F1E4D 0%,#1e3a8a 100%); color:#fff; border:none; font-weight:600; font-size:.8rem; padding:6px 14px; border-radius:8px; box-shadow:0 2px 6px rgba(15,30,77,.18); }
#gtms-ppt-wizard-page .pp-btn-add-parcel:hover { color:#fff; transform:translateY(-1px); }
#gtms-ppt-wizard-page .pp-parcel-row { padding:12px 14px 14px; border-bottom:1px solid #f1f5f9; }
#gtms-ppt-wizard-page .pp-parcel-row:last-child { border-bottom:none; }
#gtms-ppt-wizard-page .pp-row-index { width:26px; height:26px; border-radius:7px; background:#f1f5f9; color:#475569; font-weight:700; font-size:.76rem; display:inline-flex; align-items:center; justify-content:center; border:1px solid #e2e8f0; }
#gtms-ppt-wizard-page .pp-row-caption { font-size:.76rem; font-weight:600; color:#64748b; }
#gtms-ppt-wizard-page .pp-btn-remove-row { width:30px; height:30px; padding:0; border-radius:8px; border:1.5px solid #fecdd3; background:#fff1f2; color:#e11d48; display:inline-flex; align-items:center; justify-content:center; font-size:.8rem; }
#gtms-ppt-wizard-page .pp-btn-remove-row:hover { background:#e11d48; border-color:#e11d48; color:#fff; }
#gtms-ppt-wizard-page .ppt-draft-chip { font-size:.78rem; background:#eef2ff; color:#3730a3; border:1px solid #c7d2fe; border-radius:999px; padding:3px 10px; }
#gtms-ppt-wizard-page .opt-tile { border:1px solid #e2e8f0; border-radius:10px; padding:10px 12px; background:#fff; }
#gtms-ppt-wizard-page .opt-tile.selected, #gtms-ppt-wizard-page .opt-tile:has(input:checked) { border-color:#0F1E4D; background:#f8fafc; }
/* Documents step (same look as the EC wizard) */
#gtms-ppt-wizard-page .env-doc-row { display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; padding:10px 12px; margin-bottom:8px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:10px; }
#gtms-ppt-wizard-page .env-doc-row.is-uploaded { background:#f0fdf4; border-color:#86efac; }
#gtms-ppt-wizard-page .env-doc-main { display:flex; align-items:center; gap:10px; flex:1 1 260px; min-width:0; }
#gtms-ppt-wizard-page .env-doc-icon { width:34px; height:34px; flex:0 0 34px; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; background:#e2e8f0; color:#94a3b8; font-size:.85rem; }
#gtms-ppt-wizard-page .env-doc-row.is-uploaded .env-doc-icon { background:#16a34a; color:#fff; }
#gtms-ppt-wizard-page .env-doc-text { min-width:0; flex:1; }
#gtms-ppt-wizard-page .env-doc-name { font-size:.84rem; font-weight:600; color:#0f172a; overflow-wrap:anywhere; }
#gtms-ppt-wizard-page .env-doc-meta { font-size:11px; overflow-wrap:anywhere; }
#gtms-ppt-wizard-page .env-doc-actions { display:flex; align-items:center; gap:6px; margin-left:auto; }
#gtms-ppt-wizard-page .env-req-select { -webkit-appearance:none; appearance:none; width:112px; height:32px; padding:0 26px 0 10px; font-size:.76rem; font-weight:700; border-radius:999px; cursor:pointer; background-repeat:no-repeat; background-position:right 9px center; background-size:9px 6px; background-image:url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 10 6'%3e%3cpath fill='none' stroke='%2364748b' stroke-width='1.6' d='M1 1l4 4 4-4'/%3e%3c/svg%3e"); }
#gtms-ppt-wizard-page .env-req-select.is-mandatory { background-color:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
#gtms-ppt-wizard-page .env-req-select.is-optional { background-color:#fff; color:#475569; border:1px solid #cbd5e1; }
#gtms-ppt-wizard-page .env-act { display:inline-flex; align-items:center; justify-content:center; gap:6px; height:32px; min-width:32px; padding:0 10px; border-radius:8px; border:1px solid transparent; background:#fff; font-size:.78rem; font-weight:600; line-height:1; white-space:nowrap; text-decoration:none; cursor:pointer; }
#gtms-ppt-wizard-page .env-act:disabled { opacity:.55; cursor:not-allowed; }
#gtms-ppt-wizard-page .env-act-view, #gtms-ppt-wizard-page .env-act-remove { width:32px; padding:0; }
#gtms-ppt-wizard-page .env-act-upload { background:#0F1E4D; color:#fff; border-color:#0F1E4D; }
#gtms-ppt-wizard-page .env-act-replace { color:#334155; border-color:#cbd5e1; }
#gtms-ppt-wizard-page .env-act-view { color:#0369a1; border-color:#bae6fd; background:#f0f9ff; }
#gtms-ppt-wizard-page .env-act-remove { color:#dc2626; border-color:#fecaca; }
#gtms-ppt-wizard-page .env-act-resume { background:#f59e0b; color:#1f2937; border-color:#f59e0b; }
#gtms-ppt-wizard-page .env-add-doc { margin-top:12px; padding:10px 12px; border:1.5px dashed #cbd5e1; border-radius:10px; background:#fff; }
#gtms-ppt-wizard-page .env-add-doc-fields { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
#gtms-ppt-wizard-page .env-add-doc-name { flex:1 1 220px; min-width:0; }
#gtms-ppt-wizard-page .env-add-doc-name .form-control { height:32px; font-size:.8rem; }
@media (max-width:575.98px) {
  #gtms-ppt-wizard-page .env-doc-actions { width:100%; justify-content:flex-end; }
  #gtms-ppt-wizard-page .env-act-label { display:none; }
  #gtms-ppt-wizard-page .env-act-upload, #gtms-ppt-wizard-page .env-act-replace, #gtms-ppt-wizard-page .env-act-resume { width:32px; padding:0; }
}
body[data-theme-version="dark"] #gtms-ppt-wizard-page .env-doc-row,
body[data-theme-version="dark"] #gtms-ppt-wizard-page .env-add-doc,
body[data-theme-version="dark"] #gtms-ppt-wizard-page .opt-tile { background:#0f172a; border-color:#334155; }
body[data-theme-version="dark"] #gtms-ppt-wizard-page .env-doc-name { color:#e2e8f0; }

/* ---- Step 7 Review: spacing, alignment, readable badges, dark mode ---- */
#gtms-ppt-wizard-page .ppt-review { --rv-bg:#ffffff; --rv-soft:#f8fafc; --rv-line:#e2e8f0; --rv-text:#0f172a; --rv-muted:#64748b; }
#gtms-ppt-wizard-page .ppt-review .rv-card { background:var(--rv-bg); border:1px solid var(--rv-line); border-radius:12px; overflow:hidden; box-shadow:0 1px 2px rgba(15,23,42,.04); }
#gtms-ppt-wizard-page .ppt-review .rv-card-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; padding:12px 16px; border-bottom:1px solid var(--rv-line); background:var(--rv-soft); }
#gtms-ppt-wizard-page .ppt-review .rv-card-head h6 { font-size:.92rem; line-height:1.3; }
#gtms-ppt-wizard-page .ppt-review .rv-card-head .btn { white-space:nowrap; }
#gtms-ppt-wizard-page .ppt-review .rv-card-head > .d-flex:first-child { min-width:0; flex:1 1 280px; }
#gtms-ppt-wizard-page .ppt-review .rv-tile { padding:10px 12px; border:1px solid var(--rv-line); border-radius:10px; background:var(--rv-soft); min-width:0; }
#gtms-ppt-wizard-page .ppt-review .rv-tile .fw-bold.mt-1 { overflow-wrap:anywhere; }
#gtms-ppt-wizard-page .ppt-review .rv-kpi { padding:14px 16px; border:1px solid var(--rv-line); border-radius:12px; background:var(--rv-bg); box-shadow:0 1px 2px rgba(15,23,42,.04); min-width:0; }
#gtms-ppt-wizard-page .ppt-review .rv-wrap { white-space:normal; text-align:left; line-height:1.35; max-width:100%; overflow-wrap:anywhere; }
#gtms-ppt-wizard-page .ppt-review .rv-secret { max-width:440px; width:100%; }
#gtms-ppt-wizard-page .ppt-review .rv-secret .btn { width:38px; display:inline-flex; align-items:center; justify-content:center; }
#gtms-ppt-wizard-page .ppt-review .table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:var(--rv-muted); font-weight:700; white-space:nowrap; background:var(--rv-soft); }
#gtms-ppt-wizard-page .ppt-review .table td { padding-top:.65rem; padding-bottom:.65rem; }
#gtms-ppt-wizard-page .ppt-review .badge.bg-light.text-muted { color:#475569 !important; background:#f1f5f9 !important; border-color:#cbd5e1 !important; font-weight:600; }
@media (max-width: 576px) {
  #gtms-ppt-wizard-page .ppt-review .rv-card-head .btn { flex:1 1 auto; }
  #gtms-ppt-wizard-page .ppt-review .table { min-width:620px; }
}
body[data-theme-version="dark"] #gtms-ppt-wizard-page .ppt-review { --rv-bg:#1e2130; --rv-soft:#181b27; --rv-line:#2f3446; --rv-text:#e2e8f0; --rv-muted:#94a3b8; }
body[data-theme-version="dark"] #gtms-ppt-wizard-page .ppt-review .text-dark,
body[data-theme-version="dark"] #gtms-ppt-wizard-page .ppt-review .text-navy { color:#e2e8f0 !important; }
body[data-theme-version="dark"] #gtms-ppt-wizard-page .ppt-review .table { --bs-table-bg:transparent; color:#e2e8f0; }
body[data-theme-version="dark"] #gtms-ppt-wizard-page .ppt-review .bg-light { background:#262a3b !important; }
body[data-theme-version="dark"] #gtms-ppt-wizard-page .ppt-review .badge.bg-light.text-muted { color:#cbd5e1 !important; background:#262a3b !important; border-color:#3b4157 !important; }
</style>

<script src="/js/gtms-chunk-uploader.js?v=1"></script>
<script>
(function () {
  const form = document.getElementById('pptWizardForm');
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || form.querySelector('input[name="_token"]').value;
  const toast = (icon, text) => { if (window.GTMS && GTMS.toast) GTMS.toast(icon, text); };
  const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // ---- Step 2: District Jurisdiction rows (add / remove, errors under each field)
  const parcelBox = document.getElementById('parcel_rows');
  if (parcelBox) {
    const tpl = document.getElementById('parcel_row_template');
    const FIELDS = ['district_id', 'taluk', 'village', 'survey_number', 'patta', 'land_type', 'lease_year', 'hectares'];
    const REQUIRED = { district_id: 'District is required.', village: 'Village is required.', survey_number: 'Survey number is required.' };
    const serverErrors = @json($errors->getMessages());
    const setErr = (el, msg) => {
      const group = el.closest('.input-group') || el;
      group.parentElement.querySelectorAll('.pp-err').forEach((x) => x.remove());
      el.classList.toggle('is-invalid', !!msg);
      if (msg) group.insertAdjacentHTML('afterend', '<div class="invalid-feedback d-block pp-err">' + esc(msg) + '</div>');
    };
    const renumber = () => {
      const rows = parcelBox.querySelectorAll('.pp-parcel-row');
      rows.forEach((row, i) => {
        row.querySelector('.pp-row-index').textContent = i + 1;
        row.querySelector('.pp-row-caption').textContent = i === 0 ? 'Main district' : 'Additional district';
        FIELDS.forEach((f) => { const el = row.querySelector('[data-field="' + f + '"]'); if (el) el.name = 'parcels[' + i + '][' + f + ']'; });
      });
      const n = rows.length;
      document.getElementById('parcel_count_badge').textContent = n + ' ' + (n === 1 ? 'district' : 'districts');
    };
    const addRow = (data, focus) => {
      const row = tpl.content.cloneNode(true).querySelector('.pp-parcel-row');
      FIELDS.forEach((f) => { const el = row.querySelector('[data-field="' + f + '"]'); if (el && data && data[f] != null) el.value = String(data[f]); });
      parcelBox.appendChild(row); renumber();
      row.querySelectorAll('[data-field]').forEach((el) => el.addEventListener('input', () => setErr(el, '')));
      if (focus) row.querySelector('[data-field="district_id"]').focus();
      return row;
    };
    const initial = @json(array_values($pcRows ?? []));
    (initial.length ? initial : [{}]).forEach((r) => addRow(r, false));
    // errors the server sent back (same text as the Lease application)
    Object.keys(serverErrors).forEach((k) => {
      const m = /^parcels\.(\d+)\.(\w+)$/.exec(k);
      if (!m) return;
      const el = parcelBox.querySelectorAll('.pp-parcel-row')[+m[1]]?.querySelector('[data-field="' + m[2] + '"]');
      if (el) setErr(el, serverErrors[k][0]);
    });

    document.getElementById('btn_add_parcel').addEventListener('click', () => addRow({}, true));
    parcelBox.addEventListener('click', (e) => {
      const btn = e.target.closest('.btn-remove-parcel'); if (!btn) return;
      const row = btn.closest('.pp-parcel-row');
      if (parcelBox.querySelectorAll('.pp-parcel-row').length <= 1) {
        row.querySelectorAll('[data-field]').forEach((el) => { el.value = ''; setErr(el, ''); });
      } else { row.remove(); renumber(); }
    });
    // check the rows before sending: errors go under the field, nothing is sent
    form.addEventListener('submit', (e) => {
      let first = null;
      parcelBox.querySelectorAll('.pp-parcel-row').forEach((row) => {
        Object.keys(REQUIRED).forEach((f) => {
          const el = row.querySelector('[data-field="' + f + '"]');
          const bad = !el.value.trim();
          setErr(el, bad ? REQUIRED[f] : '');
          if (bad && !first) first = el;
        });
        const hec = row.querySelector('[data-field="hectares"]');
        if (hec.value.trim() && !/^[0-9]+(\.[0-9]+){0,2}$/.test(hec.value.trim())) { setErr(hec, 'Enter hectares as a number (1.25) or Ha.Are.Sq.m (1.25.20).'); first = first || hec; }
        const yr = row.querySelector('[data-field="lease_year"]');
        if (yr.value.trim() && !/^[0-9]{4}$/.test(yr.value.trim())) { setErr(yr, 'Lease year must be a 4-digit year.'); first = first || yr; }
      });
      if (first) { e.preventDefault(); e.stopImmediatePropagation(); form.dataset.sending = '0'; form.querySelectorAll('.wizard-actions button').forEach((b) => (b.disabled = false)); first.focus(); }
    }, true);
  }

  // Save Draft & Exit / double-submit guard
  document.getElementById('btn_ppt_save_exit')?.addEventListener('click', () => { document.getElementById('ppt_exit').value = '1'; });
  document.getElementById('btn_ppt_next')?.addEventListener('click', () => { document.getElementById('ppt_exit').value = '0'; });
  form.addEventListener('submit', (e) => {
    if (form.dataset.sending === '1') { e.preventDefault(); return; }
    form.dataset.sending = '1';
    form.querySelectorAll('.wizard-actions button[type="submit"]').forEach((b) => (b.disabled = true));
  });

  // Password show / hide
  document.querySelectorAll('.btn-toggle-pass').forEach((btn) => btn.addEventListener('click', () => {
    const input = document.getElementById(btn.dataset.target);
    if (!input) return;
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.innerHTML = input.type === 'password' ? '<i class="fa fa-eye"></i>' : '<i class="fa fa-eye-slash"></i>';
  }));

  // Password copy to clipboard
  document.querySelectorAll('.btn-copy-text').forEach((btn) => btn.addEventListener('click', async () => {
    const val = btn.dataset.value;
    if (!val) { toast('info', 'No password available to copy'); return; }
    try {
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(val);
      } else {
        const ta = document.createElement('textarea');
        ta.value = val;
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.focus();
        ta.select();
        document.execCommand('copy');
        document.body.removeChild(ta);
      }
      const orig = btn.innerHTML;
      btn.innerHTML = '<i class="fa fa-check text-success"></i>';
      toast('success', 'Password copied to clipboard!');
      setTimeout(() => { btn.innerHTML = orig; }, 1500);
    } catch (e) {
      toast('danger', 'Failed to copy password');
    }
  }));

  // ---------- Step 1: client lookup (contact data fetched for one customer only) ----------
  const sel = document.getElementById('select_ppt_customer');
  const fb = document.getElementById('mimas_feedback_box');
  async function loadCustomer(q, fromSelect) {
    if (!q) return;
    try {
      const res = await fetch('/customers/lookup-mimas?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const raw = await res.text();
      let j = null;
      try { j = JSON.parse(raw); } catch (e) {}
      if (!res.ok || !j || !j.status || !j.data) {
        throw new Error((j && j.message) || (res.status === 404 ? 'No customer found.' : 'Unable to fetch customer details (HTTP ' + res.status + ').'));
      }
      const c = j.data;
      if (sel && !fromSelect) sel.value = String(c.id);
      const set = (id, v) => { const el = document.getElementById(id); if (el && v && !el.value) el.value = v; };
      set('field_ppt_mobile', c.mobile_num);
      set('field_ppt_secondary_mobile', c.secondary_mobile_num);
      set('field_ppt_parivesh_email', c.parivesh_email);
      set('field_ppt_project_name', c.company_name ? c.company_name + ' Quarry' : '');
      if (window.GTMS && GTMS.credentials) {
        GTMS.credentials('customer', c.id).then((cred) => {
          set('field_ppt_parivesh_email', cred.parivesh_email);
          set('field_ppt_parivesh_password', cred.parivesh_password);
          set('field_ppt_email_password', cred.email_password);
        }).catch(() => {});
      }
      if (fb) fb.innerHTML = '<span class="text-success"><i class="fa fa-check-circle me-1"></i>Loaded ' + esc(c.company_name || c.customer_name) + (c.mimas_no ? ' (' + esc(c.mimas_no) + ')' : '') + '.</span>';
    } catch (err) {
      if (fb) fb.innerHTML = '<span class="text-danger"><i class="fa fa-info-circle me-1"></i>' + esc(err.message) + '</span>';
    }
  }
  document.getElementById('btn_lookup_mimas')?.addEventListener('click', () => loadCustomer(document.getElementById('mimas_search_input').value.trim(), false));
  document.getElementById('mimas_search_input')?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); loadCustomer(e.target.value.trim(), false); } });
  sel?.addEventListener('change', () => loadCustomer(sel.value, true));
  if (sel && sel.value && !document.getElementById('field_ppt_mobile')?.value) {
    loadCustomer(sel.value, true);
  }

  // ---------- Step 3: tile highlight ----------
  document.querySelectorAll('input[name="mineral_id"]').forEach((r) => r.addEventListener('change', () => {
    document.querySelectorAll('.opt-tile').forEach((t) => t.classList.toggle('selected', t.querySelector('input').checked));
    const other = r.checked && r.dataset.isOther === '1';
    const box = document.getElementById('ppt_other_mineral_box');
    if (box) {
      box.classList.toggle('d-none', !other);
      if (other) document.getElementById('ppt_other_mineral_name')?.focus();
    }
  }));

  // ---------- Step 5: handlers ----------
  const tbody = document.getElementById('ppt_handlers_tbody');
  if (tbody) {
    const reindex = () => tbody.querySelectorAll('tr').forEach((tr, i) => {
      tr.querySelector('.row-num').textContent = i + 1;
      tr.querySelectorAll('input').forEach((inp) => { inp.name = inp.name.replace(/handlers\[\d+\]/, 'handlers[' + i + ']'); });
    });
    document.getElementById('btn_add_ppt_handler').addEventListener('click', () => {
      const tr = document.createElement('tr');
      tr.innerHTML = '<td class="text-center fw-bold row-num"></td>' +
        '<td><input type="text" name="handlers[0][person_name]" class="form-control form-control-sm" placeholder="e.g. S. Kumaran" aria-label="Person name"></td>' +
        '<td><input type="text" name="handlers[0][role]" class="form-control form-control-sm" placeholder="e.g. Technical Consultant" aria-label="Role"></td>' +
        '<td><input type="text" name="handlers[0][notes]" class="form-control form-control-sm" placeholder="Responsibilities" aria-label="Notes"></td>' +
        '<td class="text-center"><button type="button" class="btn btn-sm btn-outline-danger btn-remove-ppt-handler" aria-label="Remove person"><i class="bi bi-trash"></i></button></td>';
      tbody.appendChild(tr);
      reindex();
      tr.querySelector('input').focus();
    });
    tbody.addEventListener('click', (e) => {
      const b = e.target.closest('.btn-remove-ppt-handler');
      if (!b) return;
      if (tbody.children.length > 1) b.closest('tr').remove();
      else b.closest('tr').querySelectorAll('input').forEach((i) => (i.value = ''));
      reindex();
    });
    form.addEventListener('submit', (e) => {
      let bad = null;
      tbody.querySelectorAll('tr').forEach((tr) => {
        const [n, r] = tr.querySelectorAll('input');
        tr.querySelectorAll('.ppt-err').forEach((x) => x.remove());
        r.classList.remove('is-invalid');
        if (n.value.trim() && !r.value.trim()) {
          r.classList.add('is-invalid');
          r.insertAdjacentHTML('afterend', '<div class="invalid-feedback d-block ppt-err">Enter the role for this person.</div>');
          bad = bad || r;
        }
      });
      if (bad) { e.preventDefault(); e.stopImmediatePropagation(); form.dataset.sending = '0'; form.querySelectorAll('.wizard-actions button').forEach((x) => (x.disabled = false)); bad.focus(); }
    }, true);
  }

  // ---------- Step 6: payment + Free waiver ----------
  const fVal = document.getElementById('field_ppt_val');
  if (fVal) {
    const fPaid = document.getElementById('field_ppt_paid'), fPend = document.getElementById('field_ppt_pending');
    const fSt = document.getElementById('field_ppt_status'), box = document.getElementById('ppt_waiver_box');
    const inr = (n) => '₹ ' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const free = () => fSt.value === 'free';
    function calc(auto) {
      const v = parseFloat(fVal.value) || 0;
      if (free()) {
        fPaid.value = '0.00'; fPend.value = '0.00';
        document.getElementById('disp_ppt_val').innerHTML = '<s class="text-muted">' + inr(v) + '</s>';
        document.getElementById('ppt_val_label').textContent = 'Quoted · Waived';
        document.getElementById('disp_ppt_paid').textContent = inr(0);
        document.getElementById('disp_ppt_pending').textContent = inr(0);
        return;
      }
      const p = parseFloat(fPaid.value) || 0, bal = Math.max(0, v - p);
      fPend.value = bal.toFixed(2);
      document.getElementById('ppt_val_label').textContent = 'Service / Product Value';
      document.getElementById('disp_ppt_val').textContent = inr(v);
      document.getElementById('disp_ppt_paid').textContent = inr(p);
      document.getElementById('disp_ppt_pending').textContent = inr(bal);
      if (auto) fSt.value = p <= 0 ? 'pending' : (bal <= 0 && v > 0 ? 'paid' : 'partial');
    }
    function mode() {
      const f = free();
      box.classList.toggle('d-none', !f);
      const locked = fPaid.dataset.receiptLocked === '1'; // receipts issued: paid stays as recorded
      fPaid.readOnly = f || locked;
      document.querySelectorAll('.ppt-preset').forEach((b) => (b.disabled = f || locked));
      calc(false);
    }
    fVal.addEventListener('input', () => calc(true));
    fPaid.addEventListener('input', () => calc(true));
    fSt.addEventListener('change', () => { mode(); if (free()) document.getElementById('ppt_waiver_reason').focus(); });
    document.querySelectorAll('.ppt-preset').forEach((b) => b.addEventListener('click', () => {
      const v = parseFloat(fVal.value) || 0;
      fPaid.value = (b.dataset.preset === 'full' ? v : b.dataset.preset === 'half' ? v / 2 : 0).toFixed(2);
      calc(true);
    }));
    mode();
  }

  // ---------- Step 4: documents (EC wizard method) ----------
  const root = document.getElementById('ppt_docs_root');
  if (!root) return;
  let docs = @json($docs);
  const CUSTOM_URL = @json($app ? route('ppt-department.documents.custom', $app->id) : '');
  const APP_ID = @json($app?->id);
  const CHUNK_THRESHOLD = 20 * 1024 * 1024;
  const all = () => docs.flatMap((f) => f.docs);
  const find = (id) => all().find((d) => String(d.id) === String(id));
  const lsKey = (id) => 'gtms_ppt_upload_' + APP_ID + '_' + id;

  function rowHtml(d) {
    const has = !!d.file_url;
    const zip = has && /\.(zip|rar|7z|tar|gz)$/i.test(d.file_name || '');
    return '<div class="env-doc-row ' + (has ? 'is-uploaded' : '') + '" data-doc-id="' + d.id + '">' +
      '<div class="env-doc-main"><div class="env-doc-icon"><i class="fa ' + (has ? 'fa-check' : 'fa-file') + '"></i></div>' +
        '<div class="env-doc-text"><div class="env-doc-name">' + esc(d.name) + '</div>' +
        '<div class="env-doc-meta">' + (has ? '<span class="text-success fw-semibold">' + esc(d.file_name) + '</span>' + (d.file_size ? ' &middot; ' + esc(d.file_size) : '') : '<span class="text-muted">Not uploaded</span> ' + (window.GTMS_DROP_HINT || '')) + '</div>' +
        '<div class="env-doc-progress d-none mt-1"><div class="progress" style="height:6px;"><div class="progress-bar bg-primary" style="width:0%"></div></div><div class="text-muted env-doc-progress-text" style="font-size:10.5px;"></div></div>' +
        '<div class="text-danger env-doc-error d-none" style="font-size:11px;"></div></div></div>' +
      '<div class="env-doc-actions">' +
        '<select class="env-req-select ' + (d.mandatory ? 'is-mandatory' : 'is-optional') + '" data-url="' + esc(d.req_url) + '" data-prev="' + (d.mandatory ? 'mandatory' : 'optional') + '" aria-label="Requirement for ' + esc(d.name) + '"><option value="mandatory"' + (d.mandatory ? ' selected' : '') + '>Mandatory</option><option value="optional"' + (!d.mandatory ? ' selected' : '') + '>Optional</option></select>' +
        (has ? '<a href="' + esc(d.file_url) + '" target="_blank" rel="noopener" class="env-act env-act-view doc-view" title="View file" aria-label="View file" data-file-url="' + esc(d.file_url) + '" data-file-name="' + esc(d.file_name) + '" data-doc-name="' + esc(d.name) + '" data-is-zip="' + (zip ? '1' : '0') + '"><i class="fa ' + (zip ? 'fa-file-archive' : 'fa-eye') + '"></i></a>' : '') +
        '<button type="button" class="env-act ' + (has ? 'env-act-replace' : 'env-act-upload') + ' doc-pick" title="' + (has ? 'Replace file' : 'Upload file') + '"><i class="fa ' + (has ? 'fa-sync-alt' : 'fa-cloud-upload-alt') + '"></i><span class="env-act-label">' + (has ? 'Replace' : 'Upload') + '</span></button>' +
        (has || d.is_custom ? '<button type="button" class="env-act env-act-remove doc-remove" title="' + (d.is_custom ? 'Remove document' : 'Remove file') + '" aria-label="Remove"><i class="fa fa-trash"></i></button>' : '') +
        '<input type="file" class="d-none doc-file">' +
      '</div></div>';
  }

  function render() {
    const active = root.querySelector('.nav-link.active')?.dataset.folderId;
    let tabs = '<ul class="nav nav-pills gap-2 mb-3 flex-wrap" role="tablist">', panes = '<div class="tab-content border rounded-3 p-3 bg-white">';
    docs.forEach((f, i) => {
      const on = active ? String(f.id) === active : i === 0;
      const up = f.docs.filter((d) => d.file_url).length;
      tabs += '<li class="nav-item" role="presentation"><button class="nav-link py-1 px-3 ' + (on ? 'active' : '') + '" data-folder-id="' + f.id + '" data-bs-toggle="pill" data-bs-target="#ppt-f-' + f.id + '" type="button" role="tab" style="font-size:.8rem;border-radius:8px;">' + esc(f.name) + ' <span class="badge bg-light text-dark ms-1">' + up + '/' + f.docs.length + '</span></button></li>';
      panes += '<div class="tab-pane fade ' + (on ? 'show active' : '') + '" id="ppt-f-' + f.id + '" role="tabpanel">' + f.docs.map(rowHtml).join('') +
        '<div class="env-add-doc" data-folder-id="' + f.id + '"><div class="small fw-bold mb-2" style="color:#0F1E4D;"><i class="fa fa-plus-circle me-1"></i> Add another document to ' + esc(f.name) + '</div>' +
        '<div class="env-add-doc-fields"><div class="env-add-doc-name"><input type="text" class="form-control form-control-sm add-name" maxlength="255" placeholder="Document name" aria-label="New document name"></div>' +
        '<label class="env-act env-act-replace mb-0" title="Choose file (optional)"><i class="fa fa-paperclip"></i><span class="env-act-label add-file-label">Choose file</span><input type="file" class="d-none add-file"></label>' +
        '<button type="button" class="env-act env-act-upload add-btn"><i class="fa fa-plus"></i><span class="env-act-label">Add Document</span></button></div>' +
        '<div class="text-danger add-error d-none" style="font-size:11px;"></div></div></div>';
    });
    // One group = one plain list of statutory documents (no tab bar)
    root.innerHTML = (docs.length > 1 ? tabs + '</ul>' : '') + panes.replace('Add another document to PPT Documents', 'Add another document') + '</div>';
    restorePaused();
    const d = all(), up = d.filter((x) => x.file_url).length, miss = d.filter((x) => x.mandatory && !x.file_url).length;
    document.getElementById('ppt_doc_counter').textContent = up + ' / ' + d.length + ' uploaded' + (miss ? ' · ' + miss + ' mandatory pending' : '');
    document.getElementById('ppt_progress_bar').style.width = (d.length ? Math.round(up / d.length * 100) : 0) + '%';
    if (!miss) document.getElementById('ppt_doc_err')?.remove();
  }

  // Block "Save & Continue" while any mandatory document is still unuploaded (unless changed to Optional)
  form.addEventListener('submit', (e) => {
    if (document.getElementById('ppt_exit')?.value === '1') return;
    const missing = all().filter((x) => x.mandatory && !x.file_url);
    if (!missing.length) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    form.dataset.sending = '0';
    form.querySelectorAll('.wizard-actions button[type="submit"]').forEach((b) => (b.disabled = false));
    let box = document.getElementById('ppt_doc_err');
    if (!box) {
      box = document.createElement('div');
      box.id = 'ppt_doc_err';
      box.className = 'alert alert-danger py-2 small mt-2';
      box.setAttribute('role', 'alert');
      root.before(box);
    }
    box.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Upload all mandatory documents before continuing (' + missing.length + ' pending), or change them to Optional.';
    box.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }, true);

  function rowErr(row, msg) { row.querySelector('.env-doc-progress').classList.add('d-none'); const e = row.querySelector('.env-doc-error'); e.textContent = msg; e.classList.remove('d-none'); }
  function prog(row, loaded, total) {
    const p = row.querySelector('.env-doc-progress'); p.classList.remove('d-none');
    const pct = total ? Math.min(100, Math.round(loaded / total * 100)) : 0;
    p.querySelector('.progress-bar').style.width = pct + '%';
    p.querySelector('.env-doc-progress-text').textContent = 'Uploading ' + pct + '% (' + (loaded / 1048576).toFixed(1) + ' / ' + (total / 1048576).toFixed(1) + ' MB)';
  }
  function sendSmall(row, d, file) {
    return new Promise((resolve, reject) => {
      const fd = new FormData(); fd.append('file', file); fd.append('_token', CSRF);
      const x = new XMLHttpRequest(); x.open('POST', d.upload_url, true);
      x.setRequestHeader('X-Requested-With', 'XMLHttpRequest'); x.setRequestHeader('Accept', 'application/json');
      x.upload.onprogress = (e) => { if (e.lengthComputable) prog(row, e.loaded, e.total); };
      x.onload = () => { let j = {}; try { j = JSON.parse(x.responseText); } catch (e) {} (x.status < 300 && j.status) ? resolve(j) : reject(new Error((j.errors && Object.values(j.errors)[0]?.[0]) || j.message || 'Upload failed.')); };
      x.onerror = () => reject(new Error('Network error. Please try again.'));
      x.send(fd);
    });
  }
  async function sendChunked(row, d, file, token) {
    if (typeof GtmsChunkUploader === 'undefined') throw new Error('Large-file uploader not loaded.');
    const up = new GtmsChunkUploader({ file, chunkSize: 10 * 1024 * 1024, targetModule: 'ppt', referenceId: APP_ID, uploadToken: token || null, csrfToken: CSRF,
      metadata: { document_name: d.name, document_id: d.id },
      onProgress: (p) => prog(row, p.loaded, p.total),
      onChunkSuccess: (c) => { try { localStorage.setItem(lsKey(d.id), JSON.stringify({ token: c.uploadToken, name: file.name, size: file.size })); } catch (e) {} } });
    await up.start();
    if (up.status !== 'completed') throw new Error('paused');
    const fd = new FormData(); fd.append('upload_token', up.uploadToken); fd.append('_token', CSRF);
    const r = await fetch(d.upload_url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd });
    const j = await r.json().catch(() => ({}));
    if (!r.ok || !j.status) throw new Error(j.message || 'Upload failed.');
    return j;
  }
  async function upload(row, file, token) {
    const d = find(row.dataset.docId); if (!d) return;
    row.querySelectorAll('button,select').forEach((b) => (b.disabled = true));
    prog(row, 0, file.size);
    try {
      const j = (file.size > CHUNK_THRESHOLD || token) ? await sendChunked(row, d, file, token) : await sendSmall(row, d, file);
      try { localStorage.removeItem(lsKey(d.id)); } catch (e) {}
      Object.assign(d, { file_url: j.file_url, file_name: j.file_name, file_size: j.file_size });
      render(); toast('success', j.message);
      // SEAC / SEIAA Agenda uploaded: ask whether to continue or send back for revision
      if (/^\s*(SEAC|SEIAA)\s+Agenda\b/i.test(d.name || '')) {
        if (window.GtmsRevisionMove && document.getElementById('pptRevisionModal')) {
          GtmsRevisionMove.open('pptRevisionModal', { context: d.name + ' uploaded. Continue in PPT, or send the application back for corrections?' });
        } else if (document.getElementById('ppt_link_box') && window.Swal) {
          // created on its own: only Continue, or link an EC project first
          Swal.fire({ icon: 'info', title: d.name + ' uploaded', text: 'This PPT has no linked Mining Plan or EC project, so it can only continue in PPT. To send it back for corrections, link the client\'s EC project first.', confirmButtonText: 'Continue', confirmButtonColor: '#0F1E4D' })
            .then(() => document.getElementById('ppt_link_box').scrollIntoView({ block: 'center' }));
        }
      }
    } catch (err) {
      row.querySelectorAll('button,select').forEach((b) => (b.disabled = false));
      if (err.message !== 'paused') rowErr(row, err.message);
      restorePaused();
    }
  }
  function restorePaused() {
    root.querySelectorAll('.env-doc-row').forEach((row) => {
      let s = null; try { s = JSON.parse(localStorage.getItem(lsKey(row.dataset.docId)) || 'null'); } catch (e) {}
      if (!s || !s.token || row.querySelector('.doc-resume')) return;
      row.querySelector('.env-doc-meta').innerHTML = '<span class="text-warning fw-semibold"><i class="fa fa-pause-circle me-1"></i>Upload paused: ' + esc(s.name) + '. Choose the same file to resume.</span>';
      row.querySelector('.doc-pick').insertAdjacentHTML('beforebegin', '<button type="button" class="env-act env-act-resume doc-resume"><i class="fa fa-play"></i><span class="env-act-label">Resume</span></button><button type="button" class="env-act env-act-remove doc-discard" aria-label="Discard paused upload"><i class="fa fa-times"></i></button>');
    });
  }
  async function addDoc(box) {
    const nameEl = box.querySelector('.add-name'), fileEl = box.querySelector('.add-file'), errEl = box.querySelector('.add-error');
    errEl.classList.add('d-none'); nameEl.classList.remove('is-invalid');
    const name = nameEl.value.trim();
    const fail = (m) => { errEl.textContent = m; errEl.classList.remove('d-none'); nameEl.classList.add('is-invalid'); };
    if (name.length < 2) { fail('Enter the document name.'); nameEl.focus(); return; }
    const fd = new FormData(); fd.append('folder_id', box.dataset.folderId); fd.append('document_name', name);
    const r = await fetch(CUSTOM_URL, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
    const j = await r.json().catch(() => ({}));
    if (!r.ok || !j.status) { fail((j.errors && Object.values(j.errors)[0]?.[0]) || j.message || 'Could not add the document.'); return; }
    const file = fileEl.files && fileEl.files[0];
    docs = j.documents; render(); toast('success', j.message);
    if (file) { const row = root.querySelector('.env-doc-row[data-doc-id="' + j.doc_id + '"]'); if (row) upload(row, file, null); }
  }

  root.addEventListener('click', async (e) => {
    const add = e.target.closest('.add-btn'); if (add) { addDoc(add.closest('.env-add-doc')); return; }
    const row = e.target.closest('.env-doc-row'); if (!row) return;
    if (e.target.closest('.doc-pick') || e.target.closest('.doc-resume')) { row.dataset.resume = e.target.closest('.doc-resume') ? '1' : ''; row.querySelector('.doc-file').click(); return; }
    if (e.target.closest('.doc-discard')) {
      let s = null; try { s = JSON.parse(localStorage.getItem(lsKey(row.dataset.docId)) || 'null'); } catch (x) {}
      if (s && s.token) fetch('/api/upload/chunk/cancel', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ upload_token: s.token }) }).catch(() => {});
      try { localStorage.removeItem(lsKey(row.dataset.docId)); } catch (x) {}
      render(); return;
    }
    const view = e.target.closest('.doc-view');
    if (view && window.GtmsOpenWith) { e.preventDefault(); GtmsOpenWith.open({ url: view.dataset.fileUrl, name: view.dataset.fileName, docName: view.dataset.docName, isZip: view.dataset.isZip === '1' }); return; }
    if (e.target.closest('.doc-remove')) {
      const d = find(row.dataset.docId);
      const ok = await ((window.GTMS && GTMS.confirm) ? GTMS.confirm('Remove "' + d.name + '"' + (d.file_url ? ' file' : '') + '?', { title: 'Remove document?', confirmText: 'Yes, remove', danger: true }) : Promise.resolve(window.confirm('Remove?')));
      if (!ok) return;
      const r = await fetch(d.remove_url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const j = await r.json().catch(() => ({}));
      if (!r.ok || !j.status) { rowErr(row, j.message || 'Could not remove.'); return; }
      if (j.removed_row) docs.forEach((f) => { f.docs = f.docs.filter((x) => x.id !== d.id); });
      else Object.assign(d, { file_url: null, file_name: null, file_size: null });
      render(); toast('success', 'Document removed.');
    }
  });
  document.getElementById('ppt_revision_btn')?.addEventListener('click', () => {
    if (window.GtmsRevisionMove) GtmsRevisionMove.open('pptRevisionModal', { context: 'Continue in PPT, or send the application back for corrections?' });
  });
  root.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.closest('.add-name')) { e.preventDefault(); addDoc(e.target.closest('.env-add-doc')); } });
  root.addEventListener('change', async (e) => {
    const af = e.target.closest('.add-file');
    if (af) { const f = af.files && af.files[0]; af.closest('.env-add-doc').querySelector('.add-file-label').textContent = f ? (f.name.length > 22 ? f.name.slice(0, 20) + '…' : f.name) : 'Choose file'; return; }
    const inp = e.target.closest('.doc-file');
    if (inp) {
      const row = inp.closest('.env-doc-row'), file = inp.files && inp.files[0]; inp.value = '';
      if (!file) return;
      let token = null;
      if (row.dataset.resume === '1') {
        try { const s = JSON.parse(localStorage.getItem(lsKey(row.dataset.docId)) || 'null'); if (s && s.name === file.name && s.size === file.size) token = s.token; } catch (x) {}
        if (!token) { rowErr(row, 'Choose the same file that was paused to resume it.'); return; }
      }
      upload(row, file, token); return;
    }
    const s = e.target.closest('.env-req-select');
    if (s) {
      const v = s.value, prev = s.dataset.prev; s.disabled = true;
      try {
        const fd = new FormData(); fd.append('requirement', v);
        const r = await fetch(s.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || !j.status) throw new Error(j.message || 'Could not update.');
        find(s.closest('.env-doc-row').dataset.docId).mandatory = v === 'mandatory';
        render();
      } catch (err) { s.value = prev; toast('error', err.message); s.disabled = false; }
    }
  });
  render();
})();
</script>
@endsection
