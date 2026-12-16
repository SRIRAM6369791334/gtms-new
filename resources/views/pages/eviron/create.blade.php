@extends('layouts.app')
@section('title', $editProject ? 'Edit Environment Clearance Application' : 'New Environment Clearance Application')
@section('main_content')
@include('layouts.partials.workspace_theme')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">

<div class="content-body gtms-workspace default-height" id="gtms-eviron-create-page">
  <div class="container-fluid">

    {{-- Breadcrumb & Top Bar --}}
    <div class="page-titles d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="{{ route('eviron.index') }}">Environment Clearance</a></li>
          <li class="breadcrumb-item active">{{ $editProject ? 'Edit ' . $editProject->project_code : 'New Application (5-Step Wizard)' }}</li>
        </ol>
        <a href="{{ $editProject ? route('eviron.show', $editProject) : route('eviron.index') }}" class="btn btn-outline-secondary btn-sm ms-auto flex-shrink-0">
          <i class="fa fa-arrow-left me-1"></i> {{ $editProject ? 'Back to Project' : 'Back to Applications' }}
        </a>
    </div>

    @if (isset($errors) && $errors->any())
      <div class="alert alert-danger py-2 mb-4">
        <ul class="mb-0">
          @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    {{-- ================= NATIVE GTMS 5-STEP PROGRESS BAR ================= --}}
    <div class="step-progress mb-4" id="eviron_stepper">
      <div class="sp-step active" data-step="1" id="step_indicator_1" style="cursor:pointer;" onclick="jumpToStep(1)">
        <div class="circ">1</div>
        <div class="sp-label">Category</div>
      </div>
      <div class="sp-step" data-step="2" id="step_indicator_2" style="cursor:pointer;" onclick="jumpToStep(2)">
        <div class="circ">2</div>
        <div class="sp-label">Applicant &amp; Site</div>
      </div>
      <div class="sp-step" data-step="3" id="step_indicator_3" style="cursor:pointer;" onclick="jumpToStep(3)">
        <div class="circ">3</div>
        <div class="sp-label">Documents</div>
      </div>
      <div class="sp-step" data-step="4" id="step_indicator_4" style="cursor:pointer;" onclick="jumpToStep(4)">
        <div class="circ">4</div>
        <div class="sp-label">Handling Team</div>
      </div>
      <div class="sp-step" data-step="5" id="step_indicator_5" style="cursor:pointer;" onclick="jumpToStep(5)">
        <div class="circ">5</div>
        <div class="sp-label">Payment &amp; Review</div>
      </div>
    </div>

    {{-- Multi-Step Intake Form with File Upload Support --}}
    <form method="POST" action="{{ $editProject ? route('eviron.update-step', $editProject) : route('eviron.store') }}" id="newEvironForm" enctype="multipart/form-data" novalidate>
      @csrf
      <input type="hidden" name="resume_id" id="field_draft_id" value="{{ $draft->id ?? '' }}">
      @if(!empty($draft) && $draft->mining_application_id)
        <input type="hidden" name="mining_application_id" value="{{ $draft->mining_application_id }}">
      @endif
      @if($editProject)
        <div class="alert alert-info mb-4" role="status">Choose a step to edit. Save each step with its save button.</div>
        <div id="edit_step_error" class="alert alert-danger d-none" role="alert"></div>
      @else
      <div class="alert alert-warning d-flex align-items-start gap-2 mb-4 {{ empty($draft) ? 'd-none' : '' }}" role="status" id="draft_banner">
        <i class="fa fa-play-circle mt-1"></i>
        <div class="small">
          <div class="fw-bold">Draft <span class="font-monospace" id="draft_banner_code">{{ $draft->project_code ?? '' }}</span>@if(!empty($draft) && $draft->miningApplication) &mdash; from Mining Plan {{ $draft->miningApplication->application_no }}@endif</div>
          @if(!empty($draft) && $draft->miningApplication)
            Applicant and location details are filled in from the Mining Plan.
            @php $carried = $draft->documents->whereNotNull('file_path')->whereNull('document_field_id')->count(); @endphp
            @if($carried) <strong>{{ $carried }}</strong> validated document(s) were carried over. @endif
          @endif
          Your progress is saved on every <strong>Continue</strong>. Use <strong>Save Draft &amp; Exit</strong> to finish later from Environment Clearance &rarr; <strong>Resume</strong>.
          @if(!empty($draft) && $draft->common_id)
            <span class="d-block text-muted">Common ID: <strong class="font-monospace">{{ $draft->common_id }}</strong></span>
          @endif
        </div>
      </div>
      @endif

      {{-- ========================================================================= --}}
      {{-- STEP 1: CLEARANCE CATEGORY & STATUTORY FRAMEWORK                           --}}
      {{-- ========================================================================= --}}
      <div class="step-pane wizard-card" id="pane_step_1">
        <div class="s1-header-block mb-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <div class="wc-eyebrow" style="color:#0F1E4D; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.06em;">
              <i class="fa fa-layer-group me-1 text-primary"></i> Step 1 of 5 &bull; Clearance Category &amp; Framework
            </div>
            <div class="badge bg-light text-dark border px-2 py-1" style="font-size:0.75rem;">
              <i class="fa fa-clock me-1 text-muted"></i> Est. ~1 min
            </div>
          </div>
          <h4 class="fw-bold mb-1" style="color:#0F1E4D;">Select Environmental Clearance Category</h4>
          <div class="text-dark small">Choose between Category B1 (EIA Study Required) or Category B2 (Direct Environment Clearance)</div>
        </div>

        <div class="row g-3 mb-4">
          {{-- B1 Category Card --}}
          <div class="col-md-6">
            <div class="category-select-card h-100 p-3 rounded-3 border position-relative" id="card_cat_b1" style="cursor:pointer; transition: all 0.2s;">
              <div class="d-flex align-items-start gap-3">
                <input type="radio" name="category" value="B1" id="radio_cat_b1" class="form-check-input mt-1" @checked(old('category', $category) === 'B1') @disabled($categoryLocked) required>
                <div class="flex-grow-1">
                  <label for="radio_cat_b1" class="d-flex align-items-center justify-content-between mb-1" style="cursor:pointer; width:100%;">
                    <span class="fw-bold fs-6 text-navy" style="color:#0F1E4D;">Category B1</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">EIA Study Required</span>
                  </label>
                  <p class="text-dark small mb-2" onclick="document.getElementById('radio_cat_b1').click();">
                    Large-scale mining leases (>5.00.0 Ha or Major Minerals) requiring Terms of Reference (ToR), EIA Baseline Data Collection, Public Hearing &amp; TNPCB submission.
                  </p>

                  {{-- B1 Sub Category Selector (Appears when B1 is checked) --}}
                  <div id="b1_subcategory_box" class="mt-3 pt-3 border-top {{ old('category', $category) === 'B1' ? '' : 'd-none' }}">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <label class="form-label small fw-bold text-dark mb-0">B1 Statutory Stage *</label>
                      <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size:10px;">
                        <i class="fa fa-route me-1"></i> 2-Stage Sequential Flow
                      </span>
                    </div>
                    <div class="p-3 rounded border" id="pill_sc1" style="background:#f0fdf4; border-color:#86efac !important;">
                      <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                          @php $isEiaEdit = $editProject && in_array($subCat, ['EIA', 'ETA', 'SC2'], true); @endphp
                          <input type="radio" name="sub_category" value="{{ $isEiaEdit ? 'EIA' : 'TOR' }}" id="radio_sc1" class="form-check-input mt-0" checked @disabled($categoryLocked)>
                          <div>
                            <span class="small fw-bold text-success">{{ $isEiaEdit ? 'EIA' : 'TOR' }}</span>
                            <div class="text-muted" style="font-size:0.75rem;">{{ $isEiaEdit ? 'EIA & TNPCB Submission' : 'ToR & Mining Documents (5 Folders)' }}</div>
                          </div>
                        </div>
                        <span class="badge bg-success text-white" style="font-size:10px;">{{ $isEiaEdit ? 'Stage 2' : 'Stage 1' }} Active</span>
                      </div>
                    </div>
                    <div class="alert alert-info py-2 px-3 small mt-2 mb-0" style="font-size:0.78rem; background:#f0f9ff; border:1px solid #bae6fd; color:#0369a1;">
                      <i class="fa fa-info-circle me-1"></i> <strong>Sequential B1 Workflow:</strong> All B1 applications start at <strong>TOR</strong>. Once approved by the <strong>PPT Department (ToR Presentation)</strong>, Stage 2 (EIA) unlocks automatically with full EIA baseline folders.
                    </div>
                  </div>

                </div>
              </div>
            </div>
          </div>

          {{-- B2 Category Card --}}
          <div class="col-md-6">
            <div class="category-select-card h-100 p-3 rounded-3 border position-relative" id="card_cat_b2" style="cursor:pointer; transition: all 0.2s;">
              <div class="d-flex align-items-start gap-3">
                <input type="radio" name="category" value="B2" id="radio_cat_b2" class="form-check-input mt-1" @checked(old('category', $category) === 'B2' || (!old('category') && !$category)) @disabled($categoryLocked) required>
                <div class="flex-grow-1">
                  <label for="radio_cat_b2" class="d-flex align-items-center justify-content-between mb-1" style="cursor:pointer; width:100%;">
                    <span class="fw-bold fs-6 text-navy" style="color:#0F1E4D;">Category B2</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Direct EC</span>
                  </label>
                  <p class="text-dark small mb-2" onclick="document.getElementById('radio_cat_b2').click();">
                    Standard mining concessions (&le;5.00.0 Ha Minor Minerals) with direct document preparation, Site Photographs (DGPS, Fencing, Greenbelt), EMP, and PARIVESH submission.
                  </p>
                  <div class="text-dark small mt-2">
                    <i class="fa fa-folder-tree me-1 text-primary"></i> 6 Folders: Documents, Site Photos, Report, GIS, Signed Reports, PARIVESH.
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>


        @if($categoryLocked)
          <p class="text-muted small">The category is locked because this project has moved to a later stage.</p>
        @endif
        {{-- Wizard Action Buttons for Step 1 --}}
        <div class="wizard-actions d-flex justify-content-between align-items-center pt-3 border-top">
          <a href="{{ route('eviron.index') }}" class="btn btn-outline-secondary px-4">
            <i class="fa fa-times me-1"></i> Cancel
          </a>
          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-primary px-3 btn-save-draft"><i class="fa fa-save me-1"></i> {{ $editProject ? 'Save & Close' : 'Save Draft & Exit' }}</button>
            <button type="button" class="btn btn-navy px-4 py-2" id="btn_step1_next" style="background:#0F1E4D; color:#fff;" onclick="nextStep(2)">
              {{ $editProject && !$categoryLocked ? 'Save & Continue to Applicant Details' : 'Continue to Applicant Details' }} <i class="fa fa-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- ========================================================================= --}}
      {{-- STEP 2: APPLICANT & QUARRY INFORMATION                                     --}}
      {{-- ========================================================================= --}}
      <div class="step-pane wizard-card d-none" id="pane_step_2">
        <div class="s1-header-block mb-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <div class="wc-eyebrow" style="color:#0F1E4D; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.06em;">
              <i class="fa fa-user-check me-1 text-primary"></i> Step 2 of 5 &bull; Applicant &amp; Quarry Information
            </div>
            <div class="badge bg-light text-dark border px-2 py-1" style="font-size:0.75rem;">
              <i class="fa fa-clock me-1 text-muted"></i> Est. ~2-3 mins
            </div>
          </div>
          <h4 class="fw-bold mb-1" style="color:#0F1E4D;">Applicant Legal Profile &amp; Concession Demarcation</h4>
          <div class="text-dark small">Enter client credentials, MIMAS registration, revenue boundaries, and quarry site specifications</div>
        </div>

        @if($editProject)
          <p class="text-muted small">Applicant name, company and MIMAS number update the linked customer profile.</p>
        @else
        {{-- CUSTOMER UNIQUE ID LOOKUP CARD --}}
        <div class="s1-lookup-card mb-4">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <label class="s1-lookup-label mb-0" for="mimas_search_input">
              <i class="fa fa-fingerprint me-1.5"></i> Customer Unique ID Lookup
            </label>
            <span class="badge s1-lookup-badge"><i class="fa fa-bolt me-1"></i> Instant Autofill</span>
          </div>
          <p class="s1-lookup-desc mb-3">Enter or select the applicant's Customer Unique ID (e.g. MIMAS number or Customer ID). The system will automatically retrieve and populate all registered profile information.</p>
          
          <div class="input-group s1-lookup-input-group">
            <span class="input-group-text s1-lookup-addon"><i class="fa fa-search"></i></span>
            <input type="text" id="mimas_search_input" class="form-control text-uppercase fw-bold s1-lookup-field" 
                   placeholder="Type or select Customer Unique ID (e.g. TN-MMS-SLM-001)" list="mimas_datalist" autocomplete="off">
            <button class="btn s1-btn-fetch px-3 fw-bold" type="button" id="btn_lookup_mimas">
              <i class="fa fa-sync-alt me-1"></i> Fetch Details
            </button>
          </div>
          
          <datalist id="mimas_datalist">
            @if(isset($customers))
              @foreach($customers as $c)
                @if(!empty($c->mimas_no))
                  <option value="{{ $c->mimas_no }}">{{ $c->company_name ? $c->company_name . ' (' . $c->customer_name . ')' : $c->customer_name }} [{{ $c->district?->name ?? 'N/A' }}]</option>
                @endif
              @endforeach
            @endif
          </datalist>

          <div id="mimas_feedback_box" class="mt-2" style="display:none;"></div>
        </div>
        @endif

        <input type="hidden" name="customer_id" id="field_customer_id" value="{{ old('customer_id', $pf['customer_id'] ?? '') }}">
        <input type="hidden" name="lease_application_id" id="field_lease_id" value="{{ old('lease_application_id', $pf['lease_application_id'] ?? '') }}">

        <div class="row g-3 mb-4">
          {{-- Client Name --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-user me-1 text-muted"></i> Client / Applicant Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control auto-filled-field" name="client_name" id="client_name" value="{{ old('client_name', $pf['client_name'] ?? '') }}" required data-v="name" data-v-label="Client name" placeholder="e.g. R. Kumaresan">
          </div>

          {{-- Company Name --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-building me-1 text-muted"></i> Company / Enterprise Name</label>
            <input type="text" class="form-control auto-filled-field" name="company_name" id="company_name" value="{{ old('company_name', $pf['company_name'] ?? '') }}" placeholder="e.g. Sri Bala Minerals &amp; Traders">
          </div>

          {{-- Project Name --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-file-contract me-1 text-muted"></i> Project / Quarry Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control auto-filled-field" name="project_name" id="project_name" value="{{ old('project_name', $pf['project_name'] ?? '') }}" required data-v-label="Project name" placeholder="e.g. Salem Rough Stone &amp; Gravel Quarry">
          </div>

          {{-- District --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-map-marker-alt me-1 text-muted"></i> District Mining Office <span class="text-danger">*</span></label>
            <select class="form-select auto-filled-field" name="district_id" id="district_id" required data-v-label="District">
              <option value="">-- Select District --</option>
              @foreach($districts as $d)
                <option value="{{ $d->id }}" {{ old('district_id', $pf['district_id'] ?? '') == $d->id ? 'selected' : '' }}>{{ $d->name }}</option>
              @endforeach
            </select>
          </div>

          {{-- Taluk --}}
          <div class="col-md-4">
            <label class="form-label fw-semibold" for="taluk"><i class="fa fa-map me-1 text-muted"></i> Taluk</label>
            <input type="text" class="form-control auto-filled-field" name="taluk" id="taluk" value="{{ old('taluk', $pf['taluk'] ?? '') }}" placeholder="e.g. Gangavalli Taluk">
          </div>

          {{-- Revenue Village --}}
          <div class="col-md-4">
            <label class="form-label fw-semibold" for="village"><i class="fa fa-home me-1 text-muted"></i> Revenue Village</label>
            <input type="text" class="form-control auto-filled-field" name="village" id="village" value="{{ old('village', $pf['village'] ?? '') }}" placeholder="e.g. Thammampatti">
          </div>

          {{-- Total Extent (Ha) --}}
          <div class="col-md-4">
            <label class="form-label fw-semibold" for="area_extent_ha"><i class="fa fa-ruler-combined me-1 text-muted"></i> Extent (Hectares)</label>
            <input type="text" class="form-control font-monospace auto-filled-field" name="area_extent_ha" id="area_extent_ha" maxlength="50" value="{{ old('area_extent_ha', $pf['area_extent_ha'] ?? '') }}" placeholder="e.g. 2.45 or 2.45.50">
            <div class="form-text small">Number (2.45) or Ha.Are.Sq.m (2.45.50).</div>
          </div>

          {{-- Survey Field Numbers (S.F. Nos) --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="survey_numbers"><i class="fa fa-compass me-1 text-muted"></i> Survey Field Numbers (S.F. Nos)</label>
            <input type="text" class="form-control auto-filled-field" name="survey_numbers" id="survey_numbers" maxlength="1000" value="{{ old('survey_numbers', $pf['survey_numbers'] ?? '') }}" placeholder="e.g. 124/1, 124/2A, 125/3">
          </div>

          {{-- Site / Quarry Location --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="location"><i class="fa fa-map-pin me-1 text-muted"></i> Site / Quarry Location Notes</label>
            <input type="text" class="form-control auto-filled-field" name="location" id="location" value="{{ old('location', $pf['location'] ?? '') }}" placeholder="e.g. Quarry site landmark / cluster details (not customer address)">
          </div>

          {{-- Mineral Name --}}
          @php
            $selMineralId = old('mineral_id', $pf['mineral_id'] ?? '');
            $selMineralRow = isset($minerals) ? $minerals->firstWhere('id', (int) $selMineralId) : null;
            $isOtherMineralSel = $selMineralRow && strcasecmp(trim((string) $selMineralRow->name), 'Others') === 0;
          @endphp
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="mineral_id"><i class="fa fa-gem me-1 text-muted"></i> Mineral Name</label>
            <select class="form-select auto-filled-field" name="mineral_id" id="mineral_id">
              <option value="">-- Select Mineral --</option>
              @if(isset($minerals))
                @foreach($minerals as $m)
                  <option value="{{ $m->id }}" data-is-other="{{ strcasecmp(trim((string) $m->name), 'Others') === 0 ? '1' : '0' }}" {{ (string) $selMineralId === (string) $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                @endforeach
              @endif
            </select>
          </div>

          {{-- Lease / Permit Period --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="lease_tenure_value"><i class="fa fa-hourglass-half me-1 text-muted"></i> Lease / Permit Period</label>
            <div class="input-group">
              <input type="number" min="1" max="36500" class="form-control" name="lease_tenure_value" id="lease_tenure_value" value="{{ old('lease_tenure_value', $pf['lease_tenure_value'] ?? '') }}" placeholder="e.g. 5 or 50">
              <select class="form-select" name="lease_tenure_unit" id="lease_tenure_unit" style="max-width:130px;">
                @php $tUnit = old('lease_tenure_unit', $pf['lease_tenure_unit'] ?? 'years'); @endphp
                <option value="years" {{ $tUnit === 'years' ? 'selected' : '' }}>Years</option>
                <option value="months" {{ $tUnit === 'months' ? 'selected' : '' }}>Months</option>
                <option value="days" {{ $tUnit === 'days' ? 'selected' : '' }}>Days</option>
              </select>
            </div>
            <div class="form-text small">Enter e.g. 5 Years or 50 Days (for Ordinary Earth / short permits).</div>
          </div>

          {{-- Other Mineral Name --}}
          <div class="col-md-12 {{ $isOtherMineralSel ? '' : 'd-none' }}" id="env_other_mineral_box">
            <label class="form-label fw-semibold" for="other_mineral_name">Specify Mineral Name <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="other_mineral_name" id="other_mineral_name" maxlength="255" value="{{ old('other_mineral_name', $pf['other_mineral_name'] ?? '') }}" placeholder="Enter mineral name">
          </div>

          {{-- Approved Mining Plan No & G.O. No (Optional for Direct EC) --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="approved_mining_plan_no"><i class="fa fa-file-alt me-1 text-muted"></i> Approved Mining Plan No. <span class="text-muted small">(Optional)</span></label>
            <input type="text" class="form-control font-monospace" name="approved_mining_plan_no" id="approved_mining_plan_no" maxlength="100" value="{{ old('approved_mining_plan_no', $pf['approved_mining_plan_no'] ?? '') }}" placeholder="e.g. Rc.No.1234/MM/2026">
          </div>

          <div class="col-md-6">
            <label class="form-label fw-semibold" for="go_number"><i class="fa fa-landmark me-1 text-muted"></i> Government Order (G.O.) / Proceedings <span class="text-muted small">(Optional)</span></label>
            <input type="text" class="form-control font-monospace" name="go_number" id="go_number" maxlength="100" value="{{ old('go_number', $pf['go_number'] ?? '') }}" placeholder="e.g. G.O.(Ms) No. ... / Precise Area Memo">
          </div>

          {{-- Contact Person --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-id-badge me-1 text-muted"></i> Contact Person</label>
            <input type="text" class="form-control auto-filled-field" name="contact_name" id="contact_name" value="{{ old('contact_name', $pf['contact_name'] ?? '') }}" placeholder="Authorized representative">
          </div>

          {{-- Secondary Contact Person --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-user-friends me-1 text-muted"></i> Secondary Contact Person <span class="text-dark small">(Optional)</span></label>
            <input type="text" class="form-control auto-filled-field" name="secondary_contact_person" id="secondary_contact_person" value="{{ old('secondary_contact_person', $pf['secondary_contact_person'] ?? '') }}" placeholder="Site supervisor / alternate contact">
          </div>

          {{-- Primary Phone Number --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-phone me-1 text-muted"></i> Primary Phone Number <span class="text-danger">*</span></label>
            <input type="text" class="form-control auto-filled-field" name="contact_phone" id="contact_phone" value="{{ old('contact_phone', $pf['contact_phone'] ?? '') }}" required data-v="mobile" data-v-label="Primary phone" inputmode="numeric" placeholder="10-digit primary phone number">
          </div>

          {{-- Secondary Phone Number --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-phone-alt me-1 text-muted"></i> Secondary Phone Number <span class="text-dark small">(Optional)</span></label>
            <input type="text" class="form-control auto-filled-field" name="secondary_phone" id="secondary_phone" value="{{ old('secondary_phone', $pf['secondary_phone'] ?? '') }}" data-v="mobile" data-v-label="Secondary phone" data-v-different="contact_phone" inputmode="numeric" placeholder="10-digit secondary phone number">
          </div>

          {{-- Contact Email --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-envelope me-1 text-muted"></i> Contact Email</label>
            <input type="email" class="form-control auto-filled-field" name="contact_email" id="contact_email" value="{{ old('contact_email', $pf['contact_email'] ?? '') }}" data-v="email" data-v-label="Email" placeholder="applicant@example.com">
          </div>

          {{-- Customer Unique ID / MIMAS --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold"><i class="fa fa-hashtag me-1 text-muted"></i> Customer Unique ID / MIMAS No</label>
            <input type="text" class="form-control auto-filled-field" name="mimas_no" id="mimas_no" value="{{ old('mimas_no', $pf['mimas_no'] ?? '') }}" placeholder="e.g. TN-MMS-SLM-001">
          </div>

          @if($editProject)
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="env_pan">PAN</label>
              <input type="text" class="form-control text-uppercase" name="pan" id="env_pan" maxlength="10" value="{{ $pf['pan'] ?? '' }}">
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold" for="env_gstin">GSTIN</label>
              <input type="text" class="form-control text-uppercase" name="gstin" id="env_gstin" maxlength="15" value="{{ $pf['gstin'] ?? '' }}">
            </div>
          @endif

          {{-- Parivesh Portal Email --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="field_parivesh_email">
              <i class="fa fa-envelope-open me-1 text-muted"></i> Parivesh Portal Email
            </label>
            <input type="email" class="form-control auto-filled-field" name="parivesh_email" id="field_parivesh_email" value="{{ old('parivesh_email', $pf['parivesh_email'] ?? '') }}" data-v="email" data-v-label="Parivesh Portal Email" placeholder="e.g. parivesh@example.com">
            <div class="form-text small text-muted">Registered email ID used for Parivesh portal login</div>
          </div>

          {{-- Parivesh Portal Password --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold">
              <i class="fa fa-key me-1 text-muted"></i> Parivesh Portal Password
            </label>
            <div class="input-group">
              <input type="password" class="form-control auto-filled-field font-monospace" name="parivesh_password" id="field_parivesh_password" value="{{ old('parivesh_password', $pf['parivesh_password'] ?? '') }}" placeholder="e.g. Parivesh@Pass2026" autocomplete="new-password">
              <button class="btn btn-outline-secondary btn-toggle-pass-visibility" type="button" data-target="field_parivesh_password" title="Toggle visibility">
                <i class="fa fa-eye"></i>
              </button>
              <button class="btn btn-outline-secondary btn-copy-pass" type="button" data-target="field_parivesh_password" title="Copy password">
                <i class="fa fa-copy"></i>
              </button>
            </div>
            <div class="form-text small text-muted">Statutory clearance portal credential (saved in plain text)</div>
          </div>

          {{-- Portal Email Password --}}
          <div class="col-md-6">
            <label class="form-label fw-semibold">
              <i class="fa fa-lock me-1 text-muted"></i> Portal / Email Password
            </label>
            <div class="input-group">
              <input type="password" class="form-control auto-filled-field font-monospace" name="email_password" id="field_email_password" value="{{ old('email_password', $pf['email_password'] ?? '') }}" placeholder="e.g. Email@Pass2026" autocomplete="new-password">
              <button class="btn btn-outline-secondary btn-toggle-pass-visibility" type="button" data-target="field_email_password" title="Toggle visibility">
                <i class="fa fa-eye"></i>
              </button>
              <button class="btn btn-outline-secondary btn-copy-pass" type="button" data-target="field_email_password" title="Copy password">
                <i class="fa fa-copy"></i>
              </button>
            </div>
            <div class="form-text small text-muted">Applicant correspondence email credential (saved in plain text)</div>
          </div>
        </div>

        {{-- Wizard Action Buttons for Step 2 --}}
        <div class="wizard-actions d-flex justify-content-between align-items-center pt-3 border-top">
          <button type="button" class="btn btn-outline-secondary px-4" onclick="goToStep(1)">
            <i class="fa fa-arrow-left me-1"></i> Back to Category
          </button>
          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-primary px-3 btn-save-draft"><i class="fa fa-save me-1"></i> {{ $editProject ? 'Save & Close' : 'Save Draft & Exit' }}</button>
            <button type="button" class="btn btn-navy px-4 py-2" id="btn_step2_next" style="background:#0F1E4D; color:#fff;" onclick="nextStep(3)">
              {{ $editProject ? 'Save & Continue to Statutory Documents' : 'Continue to Statutory Documents' }} <i class="fa fa-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- ========================================================================= --}}
      {{-- STEP 3: STATUTORY DOCUMENTS & DIGITAL PLANS CHECKLIST (THE NEW 3RD STEP)  --}}
      {{-- ========================================================================= --}}
      <div class="step-pane wizard-card d-none" id="pane_step_3">
        <div class="s1-header-block mb-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <div class="wc-eyebrow" style="color:#0F1E4D; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.06em;">
              <i class="fa fa-folder-open me-1 text-primary"></i> Step 3 of 5 &bull; Statutory Document Repository
            </div>
            <div class="badge bg-light text-dark border px-2 py-1" style="font-size:0.75rem;">
              <i class="fa fa-clock me-1 text-muted"></i> Est. ~3-5 mins
            </div>
          </div>
          <h4 class="fw-bold mb-1" style="color:#0F1E4D;">Statutory Document Checklist &amp; Digital Plans</h4>
          <div class="text-dark small">Option to attach essential clearance documents and survey plans now or finalize later in the Project Dossier</div>
        </div>

        {{-- Overall Completion Progress Banner (Lease Application Step 5 Parity) --}}
        <div class="p-3 mb-4 rounded-3 border" style="background: linear-gradient(135deg, #f8fafc 0%, #eff6ff 100%); border-color:#bfdbfe !important;">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div>
              <span class="badge bg-navy text-white px-2 py-1 me-2" style="background:#0F1E4D;">OVERALL COMPLETION</span>
              <span class="small fw-bold text-navy" style="color:#0F1E4D;">Statutory Intake Checklist Progress:</span>
              <strong class="text-primary ms-1" id="step3_attached_count_badge">0 / 0 files attached</strong>
            </div>
            <span class="badge bg-primary text-white fs-6 px-3 py-1" id="step3_percent_badge">0%</span>
          </div>
          <div class="progress" style="height: 10px; border-radius: 6px; background: #e2e8f0;">
            <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" id="step3_progress_bar" role="progressbar" style="width: 0%;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
          </div>
        </div>

        @error('documents')
          <div class="alert alert-danger small py-2" role="alert"><i class="fa fa-exclamation-circle me-1"></i>{{ $message }}</div>
        @enderror
        {{-- Draft checklist (rendered from the saved draft; each file uploads immediately, like Lease Step 5) --}}
        <div id="step3_docs_root">
          <div class="text-center text-muted small py-4" id="step3_docs_empty">
            <i class="fa fa-spinner fa-spin me-1"></i> Loading the checklist for the selected category&hellip;
          </div>
        </div>

        {{-- Flexible Intake Standard Notice Card --}}
        <div class="p-3 mb-4 rounded-3 border" style="background:#f8fafc; border-left: 4px solid #0F1E4D !important;">
          <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-navy text-white px-2 py-0.5" style="background:#0F1E4D; font-size:11px;">FLEXIBLE INTAKE STANDARD</span>
            <span class="fw-semibold small text-dark">Pre-uploading documents at intake is optional</span>
          </div>
          <p class="text-dark small mb-0">
            {{ $editProject ? 'Document changes are saved as you make them.' : 'Files are saved to the draft as soon as you upload them. Pending files can also be uploaded from the Project Dossier.' }}
          </p>
        </div>

        {{-- Wizard Action Buttons for Step 3 --}}
        <div class="wizard-actions d-flex justify-content-between align-items-center pt-3 border-top">
          <button type="button" class="btn btn-outline-secondary px-4" onclick="goToStep(2)">
            <i class="fa fa-arrow-left me-1"></i> Back to Applicant Details
          </button>
          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-primary px-3 btn-save-draft"><i class="fa fa-save me-1"></i> {{ $editProject ? 'Save & Close' : 'Save Draft & Exit' }}</button>
            <button type="button" class="btn btn-navy px-4 py-2" id="btn_step3_next" style="background:#0F1E4D; color:#fff;" onclick="nextStep(4)">
              Continue to Handling Team <i class="fa fa-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- ========================================================================= --}}
      {{-- STEP 4: PROJECT HANDLING TEAM & IN-CHARGE PERSONS                          --}}
      {{-- ========================================================================= --}}
      <div class="step-pane wizard-card d-none" id="pane_step_4">
        <div class="s1-header-block mb-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <div class="wc-eyebrow" style="color:#0F1E4D; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.06em;">
              <i class="fa fa-users-gear me-1 text-primary"></i> Step 4 of 5 &bull; Handling Team &amp; In-Charge Persons
            </div>
            <div class="badge bg-light text-dark border px-2 py-1" style="font-size:0.75rem;">
              <i class="fa fa-clock me-1 text-muted"></i> Est. ~1-2 mins
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between">
            <div>
              <h4 class="fw-bold mb-1" style="color:#0F1E4D;">Project Handling Team &amp; In-Charge Persons</h4>
              <div class="text-dark small">Assign environmental coordinators, field officers, EIA coordinators, and liaison personnel</div>
            </div>
            <button type="button" class="btn btn-sm btn-navy px-3" id="btn_add_env_handler" style="background:#0F1E4D; color:#fff;">
              <i class="fa fa-user-plus me-1 text-warning"></i> + Add Person
            </button>
          </div>
        </div>

        <div class="table-responsive mb-3">
          <table class="table table-bordered align-middle" id="env_handlers_table">
            <thead class="bg-light text-navy" style="font-size:0.85rem;">
              <tr>
                <th style="width: 50px;" class="text-center">#</th>
                <th style="width: 30%;">Person Name <span class="text-danger">*</span></th>
                <th style="width: 30%;">Role / Designation <span class="text-danger">*</span></th>
                <th>Notes &amp; Responsibilities</th>
                <th style="width: 70px;" class="text-center">Action</th>
              </tr>
            </thead>
            <tbody id="env_handlers_tbody">
              @php $hRows = (isset($draftHandlers) && $draftHandlers->isNotEmpty()) ? $draftHandlers : collect([null]); @endphp
              @foreach($hRows as $hi => $h)
              <tr>
                <td class="text-center fw-bold row-num">{{ $hi + 1 }}</td>
                <td>
                  @if($editProject && $h->id)
                    <input type="hidden" name="handlers[{{ $hi }}][id]" value="{{ $h->id }}">
                  @endif
                  <input type="text" name="handlers[{{ $hi }}][person_name]" class="form-control form-control-sm handler-name" value="{{ $h->name ?? '' }}" data-v="name" data-v-label="Person name" placeholder="e.g. Ramesh Kumar">
                </td>
                <td>
                  <input type="text" name="handlers[{{ $hi }}][role]" class="form-control form-control-sm handler-role" value="{{ $h->role ?? '' }}" data-v-label="Role" placeholder="e.g. EIA Coordinator, Field Officer">
                </td>
                <td>
                  <input type="text" name="handlers[{{ $hi }}][notes]" class="form-control form-control-sm" value="{{ $h->notes ?? '' }}" placeholder="e.g. Site inspection, Public hearing liaison">
                </td>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-outline-danger btn-remove-handler {{ !$editProject && $hRows->count() === 1 ? 'disabled' : '' }}" aria-label="Remove person">
                    <i class="fa fa-trash"></i>
                  </button>
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div class="alert alert-info py-2 px-3 small rounded-2 mb-4" style="background:#f0f9ff; border:1px solid #bae6fd; color:#0369a1;">
          <i class="fa fa-info-circle me-1"></i> You can type custom roles manually (e.g. <em>EIA Coordinator, Field Geologist, Environmental Chemist, Documentation In-Charge</em>).
        </div>

        {{-- Wizard Action Buttons for Step 4 --}}
        <div class="wizard-actions d-flex justify-content-between align-items-center pt-3 border-top">
          <button type="button" class="btn btn-outline-secondary px-4" onclick="goToStep(3)">
            <i class="fa fa-arrow-left me-1"></i> Back to Documents
          </button>
          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-outline-primary px-3 btn-save-draft"><i class="fa fa-save me-1"></i> {{ $editProject ? 'Save & Close' : 'Save Draft & Exit' }}</button>
            <button type="button" class="btn btn-navy px-4 py-2" id="btn_step4_next" style="background:#0F1E4D; color:#fff;" onclick="nextStep(5)">
              {{ $editProject ? 'Save & Continue to Financial Settlement' : 'Continue to Financial Settlement' }} <i class="fa fa-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- ========================================================================= --}}
      {{-- STEP 5: PAYMENT & FINANCIAL SETTLEMENT & FINAL SUBMIT                      --}}
      {{-- ========================================================================= --}}
      <div class="step-pane wizard-card d-none" id="pane_step_5">
        <div class="s1-header-block mb-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
            <div class="wc-eyebrow" style="color:#0F1E4D; font-weight:700; font-size:0.75rem; text-transform:uppercase; letter-spacing:0.06em;">
              <i class="fa fa-coins me-1 text-primary"></i> Step 5 of 5 &bull; Financial Settlement &amp; Review
            </div>
            <div class="badge bg-light text-dark border px-2 py-1" style="font-size:0.75rem;">
              <i class="fa fa-clock me-1 text-muted"></i> Est. ~1-2 mins
            </div>
          </div>
          <h4 class="fw-bold mb-1" style="color:#0F1E4D;">Payment Ledger &amp; Application Final Submission</h4>
          <div class="text-dark small">Record statutory clearance quotation, client advance paid, and track pending settlement</div>
        </div>

        <!-- Real-Time Metrics -->
        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <div class="p-3 rounded-3 border" style="background:#f8fafc; border-left: 4px solid #0F1E4D !important;">
              <div class="text-dark small fw-semibold text-uppercase">Service / Product Value</div>
              <div class="h4 fw-bold mb-0 text-navy mt-1" id="disp_env_product_val">₹ 0.00</div>
              <small class="text-muted" style="font-size:11px;">Clearance package quotation</small>
            </div>
          </div>
          <div class="col-md-4">
            <div class="p-3 rounded-3 border" style="background:#f0fdf4; border-left: 4px solid #10b981 !important;">
              <div class="text-success small fw-semibold text-uppercase">Paid Amount</div>
              <div class="h4 fw-bold mb-0 text-success mt-1" id="disp_env_paid_val">₹ 0.00</div>
              <small class="text-muted" style="font-size:11px;">Advance / received so far</small>
            </div>
          </div>
          <div class="col-md-4">
            <div class="p-3 rounded-3 border" style="background:#fff7ed; border-left: 4px solid #f97316 !important;">
              <div class="text-warning-emphasis small fw-semibold text-uppercase">Pending Balance Due</div>
              <div class="h4 fw-bold mb-0 text-danger mt-1" id="disp_env_pending_val">₹ 0.00</div>
              <small class="text-muted" style="font-size:11px;">Auto-calculated outstanding</small>
            </div>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-md-4">
            <label class="form-label fw-semibold">Product / Service Value (₹) *</label>
            <div class="input-group">
              <span class="input-group-text bg-white fw-bold">₹</span>
              <input type="number" step="0.01" min="0" name="product_value" id="env_product_value" class="form-control fw-bold" placeholder="0.00" value="{{ old('product_value', number_format((float) ($pf['product_value'] ?? 0), 2, '.', '')) }}" required>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Paid Amount (₹) - Advance Paid Amount *</label>
            <div class="input-group">
              <span class="input-group-text bg-white fw-bold text-success">₹</span>
              <input type="number" step="0.01" min="0" name="paid_amount" id="env_paid_amount" class="form-control fw-bold text-success" placeholder="0.00" value="{{ old('paid_amount', number_format((float) ($pf['paid_amount'] ?? 0), 2, '.', '')) }}" @readonly($paidAmountLocked) required>
            </div>
          </div>
          <div class="col-md-4">
            <label class="form-label fw-semibold">Pending Balance (₹)</label>
            <div class="input-group">
              <span class="input-group-text bg-light text-muted">₹</span>
              <input type="number" step="0.01" name="pending_amount" id="env_pending_amount" class="form-control bg-light fw-bold text-danger" placeholder="0.00" readonly value="{{ old('pending_amount', '0.00') }}">
            </div>
          </div>

          {{-- Quick Settlement Presets --}}
          <div class="col-md-12">
            <div class="d-flex align-items-center gap-2">
              <span class="text-dark small fw-semibold">Quick Presets:</span>
              <button type="button" class="btn btn-xs btn-outline-success py-0 px-2 fw-semibold" id="btn_preset_full" style="font-size:11px;">100% Full</button>
              <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 fw-semibold" id="btn_preset_half" style="font-size:11px;">50% Advance</button>
              <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 fw-semibold" id="btn_preset_zero" style="font-size:11px;">Clear (₹0)</button>
            </div>
          </div>

          <div class="col-md-6">
            <label class="form-label fw-semibold">Payment Status *</label>
            <select class="form-select" name="payment_status" id="env_payment_status">
              <option value="pending" {{ old('payment_status', $pf['payment_status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending (Full Balance Due)</option>
              <option value="partial" {{ old('payment_status', $pf['payment_status'] ?? '') === 'partial' ? 'selected' : '' }}>Partial Payment Received</option>
              <option value="paid" {{ old('payment_status', $pf['payment_status'] ?? '') === 'paid' ? 'selected' : '' }}>Paid (Fully Settled)</option>
              <option value="free" @selected(old('payment_status', $pf['payment_status'] ?? '') === 'free') @disabled($paidAmountLocked)>Free — fee waived (no charge)</option>
            </select>
          </div>

          {{-- Free (fee waived): reason is mandatory and kept (Lease / Mining parity) --}}
          <div class="col-12 {{ old('payment_status', $pf['payment_status'] ?? '') === 'free' ? '' : 'd-none' }}" id="env_waiver_box">
            <div class="p-3 rounded-3" style="background:#f5f3ff; border:1.5px dashed #a78bfa;">
              <label class="form-label fw-semibold mb-1" for="env_waiver_reason" style="color:#5b21b6;">
                <i class="fa fa-gift me-1"></i> Reason for waiving the fee <span class="text-danger">*</span>
              </label>
              <textarea class="form-control" name="waiver_reason" id="env_waiver_reason" rows="2" maxlength="1000" data-v-label="Waiver reason"
                        placeholder="e.g. Long-standing client; EC fee covered under the mining plan package">{{ old('waiver_reason', $pf['waiver_reason'] ?? '') }}</textarea>
              <div class="d-flex justify-content-between mt-1">
                <small class="text-muted">Kept permanently with the application. Nothing is due or invoiced.</small>
                <small class="text-muted"><span id="env_waiver_count">0</span>/1000</small>
              </div>
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold" for="env_payment_notes">Payment Notes / Reference</label>
            @if($editProject)
              <textarea class="form-control" name="payment_notes" id="env_payment_notes" rows="2">{{ $paymentNotes }}</textarea>
            @else
              <input type="text" class="form-control" name="payment_notes" id="env_payment_notes" value="{{ old('payment_notes') }}" placeholder="e.g. Advance paid via Cheque #1029 / NEFT Ref">
            @endif
          </div>
          @if($paidAmountLocked)
            <p class="text-muted small">The paid amount is locked because this project has issued receipts.</p>
          @endif
          <div class="col-12">
            <label class="form-label fw-semibold" for="env_payment_remark">Remark <span class="text-muted fw-normal">(Optional)</span></label>
            <textarea class="form-control" name="payment_remark" id="env_payment_remark" rows="2" maxlength="1000" data-v-label="Remark"
                      placeholder="e.g. Advance received by cash on 01-Dec-2026, balance after EC grant">{{ old('payment_remark', $pf['payment_remark'] ?? '') }}</textarea>
            <small class="text-muted">Notes about the advance or payment (mode, date, who received it).</small>
          </div>
        </div>

        {{-- Pre-Submission Intake Review Card --}}
        <div class="card p-3 mb-4 rounded-3 border" style="background:#f8fafc; border-color:#e2e8f0;">
          <h6 class="fw-bold text-navy mb-2" style="color:#0F1E4D;">
            <i class="fa fa-clipboard-check me-1 text-primary"></i> Pre-Submission Application Review
          </h6>
          <div class="row g-2 small">
            <div class="col-md-3">
              <span class="text-muted">Selected Category:</span>
              <strong class="d-block text-dark" id="rev_category">Category B2 (Direct EC)</strong>
            </div>
            <div class="col-md-3">
              <span class="text-muted">Applicant Name:</span>
              <strong class="d-block text-dark" id="rev_applicant">&mdash;</strong>
            </div>
            <div class="col-md-3">
              <span class="text-muted">District Mining Office:</span>
              <strong class="d-block text-dark" id="rev_district">&mdash;</strong>
            </div>
            <div class="col-md-3">
              <span class="text-muted">Documents Attached:</span>
              <strong class="d-block text-success" id="rev_docs_count">0 files attached</strong>
            </div>
          </div>
        </div>

        {{-- Wizard Action Buttons for Step 5 --}}
        <div class="wizard-actions d-flex justify-content-between align-items-center pt-3 border-top">
          <button type="button" class="btn btn-outline-secondary px-4" onclick="goToStep(4)">
            <i class="fa fa-arrow-left me-1"></i> Back to Handling Team
          </button>
          <div class="d-flex gap-2 flex-wrap">
            @unless($editProject)<button type="button" class="btn btn-outline-primary px-3 btn-save-draft"><i class="fa fa-save me-1"></i> Save Draft &amp; Exit</button>@endunless
            <button type="submit" class="btn btn-navy px-5 py-2.5 fw-bold" id="btnSubmitEviron" style="background:#0F1E4D; color:#fff;">
              <i class="fa fa-check-circle me-1 text-success"></i> {{ $editProject ? 'Save Payment & Close' : 'Create Project & Initialize Folders' }}
            </button>
          </div>
        </div>
      </div>

    </form>

  </div>
</div>

<style>
/* Scoped 5-Step Stepper Styling (Lease Application Parity) */
#gtms-eviron-create-page .step-progress {
  display: flex;
  align-items: flex-start;
  margin-bottom: 24px;
}
#gtms-eviron-create-page .step-progress .sp-step {
  flex: 1;
  text-align: center;
  position: relative;
}
#gtms-eviron-create-page .step-progress .sp-step:not(:last-child)::after {
  content: '';
  position: absolute;
  /* The shared workspace rule centres each connector between the circles. */
  pointer-events: none;
  height: 2px;
  background: #e2e8f0;
  z-index: 0;
}
#gtms-eviron-create-page .step-progress .sp-step.done:not(:last-child)::after {
  background: #10b981;
}
#gtms-eviron-create-page .step-progress .circ {
  width: calc(2 * var(--step-radius, 16px));
  height: calc(2 * var(--step-radius, 16px));
  border-radius: 50%;
  background: #fff;
  border: 2px solid #cbd5e1;
  color: #64748b;
  font-weight: 700;
  display: flex;
  margin-inline: auto;
  align-items: center;
  justify-content: center;
  position: relative;
  z-index: 1;
  font-size: 0.82rem;
  transition: all 0.2s ease;
}
#gtms-eviron-create-page .step-progress .sp-step.done .circ {
  background: #10b981;
  border-color: #10b981;
  color: #fff;
}
#gtms-eviron-create-page .step-progress .sp-step.active .circ {
  background: #0F1E4D;
  border-color: #0F1E4D;
  color: #fff;
  box-shadow: 0 0 0 4px rgba(15, 30, 77, 0.15);
}
#gtms-eviron-create-page .step-progress .sp-label {
  font-size: 0.74rem;
  font-weight: 700;
  margin-top: 6px;
  color: #64748b;
  transition: color 0.2s ease;
}
#gtms-eviron-create-page .step-progress .sp-step.done .sp-label {
  color: #10b981;
}
#gtms-eviron-create-page .step-progress .sp-step.active .sp-label {
  color: #0F1E4D;
}

/* Wizard Card Container */
#gtms-eviron-create-page .wizard-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 26px 30px;
  box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
}

/* Checklist Rows in Step 3 */
#gtms-eviron-create-page .checklist-row:hover {
  background: #f1f5f9 !important;
  border-color: #cbd5e1 !important;
  transform: translateY(-1px);
}
#gtms-eviron-create-page .checklist-row.file-attached {
  background: #f0fdf4 !important;
  border-color: #86efac !important;
}
#gtms-eviron-create-page .checklist-row.file-attached .ci-icon {
  background: #10b981 !important;
  color: #ffffff !important;
}

/* Autofilled Field Visual Pulse (Lease App Parity) */
#gtms-eviron-create-page .field-autofilled {
  background-color: #f0fdf4 !important;
  border-color: #86efac !important;
  box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.25) !important;
  transition: all 0.4s ease;
}

/* Dark Mode Harmonization */
body[data-theme-version="dark"] #gtms-eviron-create-page .wizard-card {
  background: #1e293b;
  border-color: #334155;
  color: #f8fafc;
}
body[data-theme-version="dark"] #gtms-eviron-create-page .step-progress .circ {
  background: #0f172a;
  border-color: #334155;
  color: #94a3b8;
}
body[data-theme-version="dark"] #gtms-eviron-create-page .step-progress .sp-step:not(:last-child)::after {
  background: #334155;
}
body[data-theme-version="dark"] #gtms-eviron-create-page .checklist-row {
  background: #0f172a !important;
  border-color: #334155 !important;
}

/* ---------- Step 3 checklist rows (draft uploads) ---------- */
#gtms-eviron-create-page .env-doc-row {
  display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
  padding: 10px 12px; margin-bottom: 8px;
  background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px;
  transition: border-color .15s, background .15s;
}
#gtms-eviron-create-page .env-doc-row:hover { border-color: #cbd5e1; }
#gtms-eviron-create-page .env-doc-row.is-uploaded { background: #f0fdf4; border-color: #86efac; }
/* Drag & drop a file onto a row to upload it there */
#gtms-eviron-create-page .env-doc-row.row-dragover { background: #eff6ff; border: 2px dashed #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,.12); }
#gtms-eviron-create-page .env-doc-row.row-dragover * { pointer-events: none; }
#gtms-eviron-create-page .env-drop-hint { color: #64748b; font-size: 10.5px; }
/* Report approval tick */
#gtms-eviron-create-page .env-approval { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; margin-bottom: 12px; border: 1px solid #fde68a; background: #fffbeb; border-radius: 10px; }
#gtms-eviron-create-page .env-approval.is-approved { border-color: #86efac; background: #f0fdf4; }
#gtms-eviron-create-page .env-approval .form-check-input { width: 2.4em; height: 1.25em; margin-top: .15em; cursor: pointer; }
#gtms-eviron-create-page .env-approval-title { font-weight: 700; font-size: .85rem; color: #0F1E4D; }
#gtms-eviron-create-page .env-approval-note { font-size: 11.5px; color: #475569; }
#gtms-eviron-create-page .env-doc-main { display: flex; align-items: center; gap: 10px; flex: 1 1 260px; min-width: 0; }
#gtms-eviron-create-page .env-doc-icon {
  width: 34px; height: 34px; flex: 0 0 34px; border-radius: 50%;
  display: inline-flex; align-items: center; justify-content: center;
  background: #e2e8f0; color: #94a3b8; font-size: .85rem;
}
#gtms-eviron-create-page .env-doc-row.is-uploaded .env-doc-icon { background: #16a34a; color: #fff; }
#gtms-eviron-create-page .env-doc-text { min-width: 0; flex: 1; }
#gtms-eviron-create-page .env-doc-name { font-size: .84rem; line-height: 1.3; overflow-wrap: anywhere; }
#gtms-eviron-create-page .env-doc-meta { overflow-wrap: anywhere; }

#gtms-eviron-create-page .env-doc-actions {
  display: flex; align-items: center; gap: 6px; flex: 0 0 auto; margin-left: auto;
}
#gtms-eviron-create-page .env-req-select {
  -webkit-appearance: none; appearance: none;
  width: 112px; height: 32px; min-height: 32px; padding: 0 26px 0 10px; margin: 0;
  font-size: .76rem; font-weight: 700; line-height: 30px; border-radius: 999px; cursor: pointer;
  background-repeat: no-repeat; background-position: right 9px center; background-size: 9px 6px;
  background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 10 6'%3e%3cpath fill='none' stroke='%2364748b' stroke-width='1.6' d='M1 1l4 4 4-4'/%3e%3c/svg%3e");
}
#gtms-eviron-create-page .env-req-select.is-mandatory { background-color: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
#gtms-eviron-create-page .env-req-select.is-optional { background-color: #fff; color: #475569; border: 1px solid #cbd5e1; }
#gtms-eviron-create-page .env-req-select:focus { outline: 2px solid #93c5fd; outline-offset: 1px; }

#gtms-eviron-create-page .env-act {
  display: inline-flex; align-items: center; justify-content: center; gap: 6px;
  height: 32px; min-width: 32px; padding: 0 10px; margin: 0;
  border-radius: 8px; border: 1px solid transparent; background: #fff;
  font-size: .78rem; font-weight: 600; line-height: 1; white-space: nowrap; text-decoration: none; cursor: pointer;
  transition: background .15s, color .15s, border-color .15s;
}
#gtms-eviron-create-page .env-act i { font-size: .8rem; }
#gtms-eviron-create-page .env-act:disabled { opacity: .55; cursor: not-allowed; }
#gtms-eviron-create-page .env-act-view,
#gtms-eviron-create-page .env-act-remove { width: 32px; padding: 0; }
#gtms-eviron-create-page .env-act-upload { background: #0F1E4D; color: #fff; border-color: #0F1E4D; }
#gtms-eviron-create-page .env-act-upload:hover { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }
#gtms-eviron-create-page .env-act-replace { color: #334155; border-color: #cbd5e1; }
#gtms-eviron-create-page .env-act-replace:hover { background: #f1f5f9; }
#gtms-eviron-create-page .env-act-view { color: #0369a1; border-color: #bae6fd; background: #f0f9ff; }
#gtms-eviron-create-page .env-act-view:hover { background: #0369a1; color: #fff; border-color: #0369a1; }
#gtms-eviron-create-page .env-act-remove { color: #dc2626; border-color: #fecaca; background: #fff; }
#gtms-eviron-create-page .env-act-remove:hover { background: #dc2626; color: #fff; border-color: #dc2626; }
#gtms-eviron-create-page .env-act-resume { background: #f59e0b; color: #1f2937; border-color: #f59e0b; }

@media (max-width: 575.98px) {
  #gtms-eviron-create-page .env-doc-actions { width: 100%; justify-content: flex-end; }
  #gtms-eviron-create-page .env-act-label { display: none; }
  #gtms-eviron-create-page .env-act-upload,
  #gtms-eviron-create-page .env-act-replace,
  #gtms-eviron-create-page .env-act-resume { width: 32px; padding: 0; }
}

body[data-theme-version="dark"] #gtms-eviron-create-page .env-doc-row { background: #0f172a; border-color: #334155; }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-doc-row.is-uploaded { background: rgba(22,163,74,.12); border-color: rgba(34,197,94,.4); }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-doc-icon { background: #1e293b; color: #64748b; }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-req-select.is-optional,
body[data-theme-version="dark"] #gtms-eviron-create-page .env-act-replace,
body[data-theme-version="dark"] #gtms-eviron-create-page .env-act-remove { background-color: #1e293b; border-color: #334155; color: #cbd5e1; }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-req-select.is-mandatory { background-color: rgba(220,38,38,.15); border-color: rgba(220,38,38,.4); color: #fca5a5; }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-act-view { background: rgba(3,105,161,.18); border-color: rgba(56,189,248,.35); color: #7dd3fc; }

/* "Add Document" (custom row) under each folder */
#gtms-eviron-create-page .env-add-doc {
  margin-top: 12px; padding: 10px 12px; border: 1.5px dashed #cbd5e1; border-radius: 10px; background: #fff;
}
#gtms-eviron-create-page .env-add-doc-title { font-size: .78rem; font-weight: 700; color: #0F1E4D; margin-bottom: 8px; }
#gtms-eviron-create-page .env-add-doc-fields { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
#gtms-eviron-create-page .env-add-doc-name { flex: 1 1 220px; min-width: 0; }
#gtms-eviron-create-page .env-add-doc-name .form-control { height: 32px; font-size: .8rem; }
#gtms-eviron-create-page .env-add-pick { max-width: 190px; overflow: hidden; }
#gtms-eviron-create-page .env-add-pick .env-act-label { overflow: hidden; text-overflow: ellipsis; }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-add-doc { background: #0f172a; border-color: #334155; }
body[data-theme-version="dark"] #gtms-eviron-create-page .env-add-doc-title { color: #e2e8f0; }
</style>


<script>
let currentStep = 1;
const totalSteps = 5;
const localCustomerList = [];  // contact data is fetched per customer from the lookup API

// Function to Navigate to Specific Step with Validation
function goToStep(stepNumber) {
  if (stepNumber < 1 || stepNumber > totalSteps) return;

  // Update step panes visibility
  for (let i = 1; i <= totalSteps; i++) {
    const pane = document.getElementById('pane_step_' + i);
    const indicator = document.getElementById('step_indicator_' + i);

    if (pane) {
      if (i === stepNumber) {
        pane.classList.remove('d-none');
      } else {
        pane.classList.add('d-none');
      }
    }

    if (indicator) {
      if (i < stepNumber) {
        indicator.classList.remove('active');
        indicator.classList.add('done');
        indicator.querySelector('.circ').innerHTML = '<i class="fa fa-check"></i>';
      } else if (i === stepNumber) {
        indicator.classList.add('active');
        indicator.classList.remove('done');
        indicator.querySelector('.circ').textContent = i;
      } else {
        indicator.classList.remove('active', 'done');
        indicator.querySelector('.circ').textContent = i;
      }
    }
  }

  currentStep = stepNumber;

  // Update Category Specific Visibility in Step 3
  syncCategoryWithStep3();

  // If entering Step 5, refresh review summary metrics
  if (stepNumber === 5) {
    refreshStep5Review();
  }

  // Smooth scroll to top of wizard
  const topEl = document.getElementById('eviron_stepper');
  if (topEl) {
    topEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
}

// Synchronize selected Category with Step 3 document folders
function syncCategoryWithStep3() { if (window.updateStep3CompletionStats) window.updateStep3CompletionStats(); }

// Refresh Step 5 Pre-Submission Review Summary
function refreshStep5Review() {
  const isB1 = document.getElementById('radio_cat_b1')?.checked;
  const revCat = document.getElementById('rev_category');
  if (revCat) {
    const subCategory = document.getElementById('radio_sc1')?.value;
    revCat.textContent = isB1 ? 'Category B1 (' + (subCategory === 'EIA' ? 'EIA' : 'ToR Intake') + ')' : 'Category B2 (Direct EC)';
  }

  const clientName = document.getElementById('client_name')?.value || '—';
  const companyName = document.getElementById('company_name')?.value;
  const revApplicant = document.getElementById('rev_applicant');
  if (revApplicant) {
    revApplicant.textContent = companyName ? (companyName + ' (' + clientName + ')') : clientName;
  }

  const districtSelect = document.getElementById('district_id');
  const revDistrict = document.getElementById('rev_district');
  if (revDistrict && districtSelect && districtSelect.selectedIndex > 0) {
    revDistrict.textContent = districtSelect.options[districtSelect.selectedIndex].text;
  }
}

document.addEventListener('DOMContentLoaded', function() {
  // Category Selection Highlighting
  const radioCatB1 = document.getElementById('radio_cat_b1');
  const radioCatB2 = document.getElementById('radio_cat_b2');
  const cardCatB1 = document.getElementById('card_cat_b1');
  const cardCatB2 = document.getElementById('card_cat_b2');
  const b1SubBox = document.getElementById('b1_subcategory_box');

  function updateCategoryHighlight() {
    if (radioCatB1 && radioCatB1.checked) {
      if (cardCatB1) {
        cardCatB1.style.borderColor = '#0F1E4D';
        cardCatB1.style.background = '#f8fafc';
      }
      if (cardCatB2) {
        cardCatB2.style.borderColor = '#e2e8f0';
        cardCatB2.style.background = '#ffffff';
      }
      if (b1SubBox) b1SubBox.classList.remove('d-none');
    } else {
      if (cardCatB2) {
        cardCatB2.style.borderColor = '#059669';
        cardCatB2.style.background = '#f0fdf4';
      }
      if (cardCatB1) {
        cardCatB1.style.borderColor = '#e2e8f0';
        cardCatB1.style.background = '#ffffff';
      }
      if (b1SubBox) b1SubBox.classList.add('d-none');
    }
    syncCategoryWithStep3();
  }

  if (cardCatB1) {
    cardCatB1.addEventListener('click', function(e) {
      if (e.target !== radioCatB1) radioCatB1.click();
    });
  }
  if (cardCatB2) {
    cardCatB2.addEventListener('click', function(e) {
      if (e.target !== radioCatB2) radioCatB2.click();
    });
  }
  if (radioCatB1) radioCatB1.addEventListener('change', updateCategoryHighlight);
  if (radioCatB2) radioCatB2.addEventListener('change', updateCategoryHighlight);

  updateCategoryHighlight();

  // ====== MIMAS / CUSTOMER LOOKUP (INSTANT & CROSS-MODULE SYNC) ======
  const btnLookupMimas = document.getElementById('btn_lookup_mimas');
  const mimasSearchInput = document.getElementById('mimas_search_input');
  const mimasFeedbackBox = document.getElementById('mimas_feedback_box');

  function populateCustomerFields(c, sourceLabel) {
    if (!c) return;

    if (document.getElementById('field_customer_id')) document.getElementById('field_customer_id').value = c.id || '';
    if (document.getElementById('client_name')) document.getElementById('client_name').value = c.customer_name || '';
    if (document.getElementById('company_name')) document.getElementById('company_name').value = c.company_name || '';
    if (document.getElementById('contact_name')) document.getElementById('contact_name').value = c.customer_name || '';
    if (document.getElementById('secondary_contact_person')) document.getElementById('secondary_contact_person').value = c.secondary_contact_person || '';
    if (document.getElementById('contact_phone')) document.getElementById('contact_phone').value = c.mobile_num || '';
    if (document.getElementById('secondary_phone')) document.getElementById('secondary_phone').value = c.secondary_mobile_num || '';
    if (document.getElementById('contact_email')) document.getElementById('contact_email').value = c.email || '';
    if (document.getElementById('field_parivesh_email') && c.parivesh_email) document.getElementById('field_parivesh_email').value = c.parivesh_email;
    if (document.getElementById('mimas_no')) document.getElementById('mimas_no').value = c.mimas_no || c.mimas_number || '';
    // Saved portal passwords are fetched for this one customer only
    if (c.id && window.GTMS && GTMS.credentials) {
      GTMS.credentials('customer', c.id).then(function (cred) {
        var fpe = document.getElementById('field_parivesh_email');
        var fp = document.getElementById('field_parivesh_password');
        var fe = document.getElementById('field_email_password');
        if (fpe && !fpe.value && cred.parivesh_email) fpe.value = cred.parivesh_email;
        if (fp && cred.parivesh_password) fp.value = cred.parivesh_password;
        if (fe && cred.email_password) fe.value = cred.email_password;
      }).catch(function () {});
    }

    // District Dropdown Auto-Selection
    if (c.district_id && document.getElementById('district_id')) {
      document.getElementById('district_id').value = c.district_id;
    }

    // Note: Do NOT copy customer's registered office address (c.address) into site/location fields.

    // Project / Quarry Name suggestion (if empty or previously autofilled)
    const projInput = document.getElementById('project_name');
    if (projInput && (!projInput.value || projInput.dataset.autofilled === '1')) {
      const baseName = c.company_name || c.customer_name || 'Concession';
      projInput.value = baseName + ' Quarry';
      projInput.dataset.autofilled = '1';
    }

    // Visual cue pulse on all autofilled fields (Lease App Parity)
    document.querySelectorAll('.auto-filled-field').forEach(el => {
      el.classList.add('field-autofilled');
      setTimeout(() => el.classList.remove('field-autofilled'), 3000);
    });

    // Feedback alert card
    if (mimasFeedbackBox) {
      mimasFeedbackBox.style.display = 'block';
      mimasFeedbackBox.innerHTML = `
        <div class="alert alert-success py-2 px-3 small mb-0 d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm rounded-3 border-success">
          <div>
            <i class="fa fa-check-circle me-1 text-success"></i>
            <strong>Customer Profile Loaded:</strong> ${c.customer_name || ''} 
            ${c.company_name ? '&bull; <strong>' + c.company_name + '</strong>' : ''} 
            ${c.district_name ? '&bull; <span class="text-muted">' + c.district_name + '</span>' : ''}
            &bull; <span class="badge bg-success text-white">ID: ${c.mimas_no || c.id}</span>
          </div>
          <span class="badge bg-success text-white"><i class="fa fa-bolt me-1"></i> Populated</span>
        </div>
      `;
    }

    if (typeof toastr !== 'undefined') {
      toastr.success('Customer details populated: ' + (c.company_name || c.customer_name));
    }
  }

  function findCustomerLocally(query) {
    if (!query || typeof localCustomerList === 'undefined') return null;
    const q = query.trim().toLowerCase();
    const cleanDigits = q.replace(/\D/g, '');

    return localCustomerList.find(c => {
      if (c.mimas_no && c.mimas_no.toLowerCase() === q) return true;
      if (c.mimas_number && c.mimas_number.toLowerCase() === q) return true;
      if (String(c.id) === q) return true;
      if (c.customer_name && c.customer_name.toLowerCase() === q) return true;
      if (c.company_name && c.company_name.toLowerCase() === q) return true;
      if (cleanDigits.length >= 10 && c.mobile_num && c.mobile_num.replace(/\D/g, '').includes(cleanDigits)) return true;
      return false;
    });
  }

  let isPerformingLookup = false;

  function performMimasLookup() {
    if (!mimasSearchInput) return;
    const query = mimasSearchInput.value.trim();
    if (!query) {
      if (mimasFeedbackBox) {
        mimasFeedbackBox.style.display = 'block';
        mimasFeedbackBox.innerHTML = `
          <div class="alert alert-warning py-2 px-3 small mb-0 rounded-3">
            <i class="fa fa-exclamation-triangle me-1 text-warning"></i>
            Please enter or select a Customer Unique ID or MIMAS number first.
          </div>
        `;
      }
      return;
    }

    if (isPerformingLookup) return;
    isPerformingLookup = true;

    // 1. Instant local match (0ms latency)
    const localMatch = findCustomerLocally(query);
    if (localMatch) {
      populateCustomerFields(localMatch, 'local');
    }

    // 2. Fetch canonical customer record from server
    if (btnLookupMimas) {
      btnLookupMimas.disabled = true;
      btnLookupMimas.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Fetching...';
    }

    const endpoint = `{{ url('/customers/lookup-mimas') }}?q=${encodeURIComponent(query)}`;
    const altEndpoint = `{{ url('/eviron/api/customer-lookup') }}/${encodeURIComponent(query)}`;

    fetch(endpoint, {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(async res => {
      if (!res.ok) {
        // Fallback to alternate environment route if first returns 403 or 404
        const altRes = await fetch(altEndpoint, {
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (altRes.ok) return altRes.json();
      }
      return res.json();
    })
    .then(res => {
      if (btnLookupMimas) {
        btnLookupMimas.disabled = false;
        btnLookupMimas.innerHTML = '<i class="fa fa-sync-alt me-1"></i> Fetch Details';
      }
      isPerformingLookup = false;

      if (res && res.status === 1 && res.data) {
        populateCustomerFields(res.data, 'server');
      } else if (!localMatch) {
        if (mimasFeedbackBox) {
          mimasFeedbackBox.style.display = 'block';
          mimasFeedbackBox.innerHTML = `
            <div class="alert alert-warning py-2 px-3 small mb-0 rounded-3">
              <i class="fa fa-exclamation-triangle me-1 text-warning"></i>
              No customer found matching "${query}". You can enter applicant details manually.
            </div>
          `;
        }
      }
    })
    .catch(err => {
      console.error('MIMAS Lookup Error:', err);
      if (btnLookupMimas) {
        btnLookupMimas.disabled = false;
        btnLookupMimas.innerHTML = '<i class="fa fa-sync-alt me-1"></i> Fetch Details';
      }
      isPerformingLookup = false;

      if (!localMatch && mimasFeedbackBox) {
        mimasFeedbackBox.style.display = 'block';
        mimasFeedbackBox.innerHTML = `
          <div class="alert alert-warning py-2 px-3 small mb-0 rounded-3">
            <i class="fa fa-exclamation-triangle me-1 text-warning"></i>
            Could not reach customer directory. You can enter applicant details manually.
          </div>
        `;
      }
    });
  }

  if (btnLookupMimas) {
    btnLookupMimas.addEventListener('click', performMimasLookup);
  }

  if (mimasSearchInput) {
    // Enter key
    mimasSearchInput.addEventListener('keydown', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        performMimasLookup();
      }
    });

    // Datalist selection or change event
    mimasSearchInput.addEventListener('change', function() {
      if (this.value.trim().length >= 3) {
        performMimasLookup();
      }
    });

    // Instant keystroke matching
    mimasSearchInput.addEventListener('input', function() {
      const val = this.value.trim();
      if (val.length >= 6) {
        const found = findCustomerLocally(val);
        if (found) {
          populateCustomerFields(found, 'instant');
        }
      }
    });
  }

  // ====== FINANCIAL LEDGER & PRESETS ======
  const inpVal = document.getElementById('env_product_value');
  const inpPaid = document.getElementById('env_paid_amount');
  const paidAmountLocked = @json($paidAmountLocked);
  const inpPending = document.getElementById('env_pending_amount');
  const selStatus = document.getElementById('env_payment_status');
  const dispVal = document.getElementById('disp_env_product_val');
  const dispPaid = document.getElementById('disp_env_paid_val');
  const dispPending = document.getElementById('disp_env_pending_val');

  const waiverBox = document.getElementById('env_waiver_box');
  const waiverInput = document.getElementById('env_waiver_reason');
  const waiverCount = document.getElementById('env_waiver_count');
  const presetBtns = ['btn_preset_full', 'btn_preset_half', 'btn_preset_zero'].map((id) => document.getElementById(id)).filter(Boolean);
  const valLabel = dispVal ? dispVal.parentElement.querySelector('.text-uppercase') : null;
  const isFree = () => selStatus && selStatus.value === 'free';
  const inr = (n) => '₹ ' + n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  function calcFinance() {
    const v = parseFloat(inpVal.value) || 0;
    if (isFree()) {
      // Free: nothing is paid or due; the value box keeps the quoted (waived) amount
      inpPaid.value = '0.00';
      if (inpPending) inpPending.value = '0.00';
      if (dispVal) dispVal.innerHTML = '<s class="text-muted">' + inr(v) + '</s>';
      if (dispPaid) dispPaid.textContent = inr(0);
      if (dispPending) dispPending.textContent = inr(0);
      if (valLabel) valLabel.textContent = 'Quoted · Waived';
      return;
    }
    const p = parseFloat(inpPaid.value) || 0;
    const bal = Math.max(0, v - p);

    if (inpPending) inpPending.value = bal.toFixed(2);
    if (dispVal) dispVal.textContent = inr(v);
    if (dispPaid) dispPaid.textContent = inr(p);
    if (dispPending) dispPending.textContent = inr(bal);
    if (valLabel) valLabel.textContent = 'Service / Product Value';

    if (selStatus) {
      if (p <= 0) selStatus.value = 'pending';
      else if (bal <= 0 && v > 0) selStatus.value = 'paid';
      else selStatus.value = 'partial';
    }
  }

  function syncFreeMode(focus) {
    const free = isFree();
    if (waiverBox) waiverBox.classList.toggle('d-none', !free);
    inpPaid.readOnly = free || paidAmountLocked;
    inpPaid.classList.toggle('bg-light', inpPaid.readOnly);
    presetBtns.forEach((b) => (b.disabled = inpPaid.readOnly));
    calcFinance();
    if (free && focus && waiverInput) waiverInput.focus();
  }

  if (inpVal) inpVal.addEventListener('input', calcFinance);
  if (inpPaid) inpPaid.addEventListener('input', calcFinance);
  if (selStatus) selStatus.addEventListener('change', () => syncFreeMode(true));
  if (waiverInput && waiverCount) {
    const upd = () => { waiverCount.textContent = waiverInput.value.length; };
    waiverInput.addEventListener('input', upd);
    upd();
  }

  // Quick Preset Buttons
  document.getElementById('btn_preset_full')?.addEventListener('click', function() {
    const v = parseFloat(inpVal.value) || 0;
    inpPaid.value = v.toFixed(2);
    calcFinance();
  });
  document.getElementById('btn_preset_half')?.addEventListener('click', function() {
    const v = parseFloat(inpVal.value) || 0;
    inpPaid.value = (v / 2).toFixed(2);
    calcFinance();
  });
  document.getElementById('btn_preset_zero')?.addEventListener('click', function() {
    inpPaid.value = '0.00';
    calcFinance();
  });

  syncFreeMode(false);

  // ====== DYNAMIC HANDLING TEAM ROWS ======
  let handlerIdx = document.querySelectorAll('#env_handlers_tbody tr').length;
  const btnAddHandler = document.getElementById('btn_add_env_handler');
  const handlersTbody = document.getElementById('env_handlers_tbody');

  if (btnAddHandler && handlersTbody) {
    btnAddHandler.addEventListener('click', function() {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td class="text-center fw-bold row-num">${handlerIdx + 1}</td>
        <td>
          <input type="text" name="handlers[${handlerIdx}][person_name]" class="form-control form-control-sm handler-name" data-v="name" data-v-label="Person name" placeholder="e.g. Subashini Devi">
        </td>
        <td>
          <input type="text" name="handlers[${handlerIdx}][role]" class="form-control form-control-sm handler-role" data-v-label="Role" placeholder="e.g. Environmental Chemist">
        </td>
        <td>
          <input type="text" name="handlers[${handlerIdx}][notes]" class="form-control form-control-sm" placeholder="e.g. Sampling, Water testing">
        </td>
        <td class="text-center">
          <button type="button" class="btn btn-sm btn-outline-danger btn-remove-handler">
            <i class="fa fa-trash"></i>
          </button>
        </td>
      `;
      handlersTbody.appendChild(tr);
      handlerIdx++;
      reindexHandlers();
    });

    handlersTbody.addEventListener('click', function(e) {
      const btn = e.target.closest('.btn-remove-handler');
      if (btn && !btn.classList.contains('disabled')) {
        const tr = btn.closest('tr');
        if (tr && (@json((bool) $editProject) || handlersTbody.children.length > 1)) {
          tr.remove();
          reindexHandlers();
        }
      }
    });
  }

  function reindexHandlers() {
    if (!handlersTbody) return;
    const rows = handlersTbody.querySelectorAll('tr');
    rows.forEach((row, i) => {
      const numCell = row.querySelector('.row-num');
      if (numCell) numCell.textContent = i + 1;

      const removeBtn = row.querySelector('.btn-remove-handler');
      if (removeBtn) {
        if (!@json((bool) $editProject) && rows.length === 1) {
          removeBtn.classList.add('disabled');
          removeBtn.style.opacity = '0.4';
        } else {
          removeBtn.classList.remove('disabled');
          removeBtn.style.opacity = '1';
        }
      }
    });
  }

  // Toggle password visibility (text <-> password) & copy
  document.addEventListener('click', function(e) {
    const toggleBtn = e.target.closest('.btn-toggle-pass-visibility');
    if (toggleBtn) {
      const targetId = toggleBtn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (input) {
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        toggleBtn.innerHTML = isPass ? '<i class="fa fa-eye"></i>' : '<i class="fa fa-eye-slash"></i>';
      }
    }

    const copyBtn = e.target.closest('.btn-copy-pass');
    if (copyBtn) {
      const targetId = copyBtn.getAttribute('data-target');
      const input = document.getElementById(targetId);
      if (input && input.value) {
        navigator.clipboard.writeText(input.value).then(() => {
          const origHtml = copyBtn.innerHTML;
          copyBtn.innerHTML = '<i class="fa fa-check text-success"></i>';
          setTimeout(() => { copyBtn.innerHTML = origHtml; }, 2000);
          if (typeof toastr !== 'undefined') toastr.info('Password copied to clipboard');
        });
      }
    }
  });
});
</script>
<script src="/js/gtms-chunk-uploader.js?v=1"></script>
<script>
/* =====================================================================
   EC INTAKE WIZARD — DRAFT, AUTOSAVE & STEP 3 UPLOADS (Lease / Mining parity)
   ===================================================================== */
(function () {
  const editMode = @json((bool) $editProject);
  const categoryLocked = @json($categoryLocked);
  const AUTOSAVE_URL = @json($editProject ? route('eviron.update-step', $editProject) : route('eviron.autosave'));
  const dossierUrl = @json($editProject ? route('eviron.show', $editProject) : null);
  const CUSTOM_DOC_URL = @json(url('/eviron')) + '/__ID__/documents/custom';
  const INDEX_URL = @json(route('eviron.index'));
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('#newEvironForm input[name="_token"]')?.value || '';
  const CHUNK_THRESHOLD = 20 * 1024 * 1024;   // same as Lease Step 5
  const form = document.getElementById('newEvironForm');
  const draftInput = document.getElementById('field_draft_id');
  const editError = document.getElementById('edit_step_error');
  let draftDocs = @json($draftDocs ?? []);
  let savedCategory = @json(($draft->category ?? null) ? ($draft->category . '|' . ($draft->sub_category ?? '')) : null);

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const toast = (icon, text) => { if (window.GTMS && GTMS.toast) GTMS.toast(icon, text); else if (window.toastr) toastr[icon === 'error' ? 'error' : 'success'](text); };
  function showSaveError(message) {
    if (editError) {
      editError.textContent = message;
      editError.classList.remove('d-none');
    } else {
      toast('error', message);
    }
  }

  // ---------- Field errors (under the field, no popups) ----------
  function fieldError(el, msg) {
    if (!el) return;
    el.classList.add('is-invalid');
    let fb = el.parentElement.querySelector(':scope > .invalid-feedback.env-err');
    if (!fb) {
      fb = document.createElement('div');
      fb.className = 'invalid-feedback env-err d-block';
      (el.closest('.input-group') || el).insertAdjacentElement('afterend', fb);
    }
    fb.textContent = msg;
  }
  function clearErrors(scope) {
    scope.querySelectorAll('.is-invalid').forEach((el) => el.classList.remove('is-invalid'));
    scope.querySelectorAll('.invalid-feedback.env-err').forEach((el) => el.remove());
  }
  function focusFirstInvalid(scope) {
    const first = scope.querySelector('.is-invalid');
    if (first) { first.scrollIntoView({ behavior: 'smooth', block: 'center' }); first.focus({ preventScroll: true }); }
  }

  function validatePane(step) {
    const pane = document.getElementById('pane_step_' + step);
    if (!pane) return true;
    clearErrors(pane);
    let ok = true;
    if (step === 1) {
      if (!form.querySelector('input[name="category"]:checked')) {
        const box = document.getElementById('card_cat_b2');
        fieldError(box, 'Select a clearance category.'); ok = false;
      }
    }
    pane.querySelectorAll('[required]').forEach((el) => {
      if (!String(el.value || '').trim()) { fieldError(el, (el.dataset.vLabel || 'This field') + ' is required.'); ok = false; }
    });
    if (window.GTMSValidate) {
      pane.querySelectorAll('[data-v]').forEach((el) => {
        if (el.classList.contains('is-invalid')) return;
        if (String(el.value || '').trim() && !GTMSValidate.check(el)) ok = false;
      });
    }
    if (!editMode && step === 3 && draftDocs.length) {
      // Mandatory documents must be uploaded (or switched to Optional) before moving on
      const root = document.getElementById('step3_docs_root');
      root.querySelectorAll('.env-doc-error.env-mand-err').forEach((e) => { e.textContent = ''; e.classList.add('d-none'); e.classList.remove('env-mand-err'); });
      root.querySelector('.env-mand-summary')?.remove();
      const missing = allDocs().filter((d) => d.mandatory && !d.file_url);
      if (missing.length) {
        ok = false;
        missing.forEach((d) => {
          const err = root.querySelector('.env-doc-row[data-doc-id="' + d.id + '"] .env-doc-error');
          if (err) { err.textContent = 'Mandatory: upload this document, or set it to Optional.'; err.classList.remove('d-none'); err.classList.add('env-mand-err'); }
        });
        root.insertAdjacentHTML('afterbegin', '<div class="alert alert-danger small py-2 env-mand-summary" role="alert"><i class="fa fa-exclamation-circle me-1"></i>' +
          missing.length + ' mandatory document' + (missing.length > 1 ? 's are' : ' is') + ' not uploaded. Upload ' + (missing.length > 1 ? 'them' : 'it') + ', or change ' + (missing.length > 1 ? 'them' : 'it') + ' to Optional.</div>');
        // open the folder tab of the first missing document
        const firstRow = root.querySelector('.env-doc-row[data-doc-id="' + missing[0].id + '"]');
        const paneEl = firstRow?.closest('.tab-pane');
        if (paneEl && !paneEl.classList.contains('active')) root.querySelector('.nav-link[data-bs-target="#' + paneEl.id + '"]')?.click();
        firstRow?.querySelector('.env-doc-pick')?.focus();
        firstRow?.scrollIntoView({ block: 'center' });
        return false;
      }
    }
    if (step === 4) {
      pane.querySelectorAll('#env_handlers_tbody tr').forEach((tr) => {
        const n = tr.querySelector('.handler-name'), r = tr.querySelector('.handler-role');
        if (n && r && n.value.trim() && !r.value.trim()) { fieldError(r, 'Enter the role for this person.'); ok = false; }
        if (n && r && !n.value.trim() && r.value.trim()) { fieldError(n, 'Enter the person name for this role.'); ok = false; }
      });
    }
    if (step === 5) {
      const st = document.getElementById('env_payment_status');
      const wr = document.getElementById('env_waiver_reason');
      if (st && st.value === 'free' && wr && wr.value.trim().length < 5) {
        fieldError(wr, wr.value.trim() ? 'Please describe the waiver reason (at least 5 characters).' : 'Please enter the reason for waiving the fee.');
        ok = false;
      }
    }
    if (!ok) focusFirstInvalid(pane);
    return ok;
  }

  // ---------- Autosave ----------
  function formPayload(step) {
    const fd = new FormData(form);
    fd.delete('_method');
    if (editMode) {
      const pane = document.getElementById('pane_step_' + step);
      const stepFields = new Set(Array.from(pane.querySelectorAll('[name]'), field => field.name));
      for (const name of Array.from(fd.keys())) {
        if (!stepFields.has(name)) fd.delete(name);
      }
    }
    fd.set('current_step', step);
    return fd;
  }
  async function autosave(step) {
    editError?.classList.add('d-none');
    if (editMode && (step === 3 || (step === 1 && categoryLocked))) return;

    let res;
    try {
      res = await fetch(AUTOSAVE_URL, {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        body: formPayload(step),
      });
    } catch (error) {
      showSaveError('Could not reach the server. Please try again.');
      throw error;
    }
    const data = await res.json().catch(() => ({}));
    if (res.status === 422) {
      const errs = data.errors || {};
      let shown = false;
      Object.keys(errs).forEach((k) => {
        const parts = k.split('.');
        const name = parts[0] + parts.slice(1).map((x) => '[' + x + ']').join('');
        const el = form.querySelector('[name="' + k + '"]') || form.querySelector('[name="' + name + '"]');
        if (el && el.type !== 'radio' && el.type !== 'hidden') { fieldError(el, errs[k][0]); shown = true; }
      });
      if (!shown) showSaveError(Object.values(errs)[0]?.[0] || data.message || 'Please check the highlighted fields.');
      focusFirstInvalid(form);
      throw new Error('validation');
    }
    if (!res.ok || !data.status) {
      showSaveError(data.message || 'Could not save. Please try again.');
      throw new Error('save');
    }
    if (editMode) {
      if (Array.isArray(data.documents)) {
        draftDocs = data.documents;
        savedCategory = data.category + '|' + (data.sub_category || '');
        renderChecklist();
      }
      if (Array.isArray(data.handler_ids)) {
        const ids = data.handler_ids.slice();
        form.querySelectorAll('.handler-name').forEach((field) => {
          if (!field.value.trim()) return;
          const name = field.name.replace('[person_name]', '[id]');
          let idInput = field.parentElement.querySelector('input[type="hidden"]');
          if (!idInput) {
            idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = name;
            field.before(idInput);
          }
          idInput.value = ids.shift();
        });
      }
      return data;
    }
    draftInput.value = data.draft_id;
    if (data.customer_id) { const ci = document.getElementById('field_customer_id'); if (ci) ci.value = data.customer_id; }
    document.getElementById('draft_banner')?.classList.remove('d-none');
    const codeEl = document.getElementById('draft_banner_code');
    if (codeEl) codeEl.textContent = data.project_code;
    try {
      const u = new URL(window.location.href);
      u.searchParams.set('resume', data.draft_id);
      window.history.replaceState({}, '', u.toString());
    } catch (e) {}
    const catKey = data.category ? (data.category + '|' + (data.sub_category || '')) : null;
    if (catKey !== savedCategory || data.documents.length) {
      draftDocs = data.documents || [];
      savedCategory = catKey;
    renderChecklist();
    }
    return data;
  }

  let busy = false;
  window.nextStep = async function (target) {
    if (busy) return;
    if (target > currentStep && !validatePane(currentStep)) return;
    busy = true;
    const btns = form.querySelectorAll('.wizard-actions button');
    btns.forEach((b) => (b.disabled = true));
    try {
      await autosave(currentStep);
      goToStep(target);
      try { const u = new URL(window.location.href); u.searchParams.set('step', target); window.history.replaceState({}, '', u.toString()); } catch (e) {}
    } catch (e) { /* errors already shown */ }
    finally { busy = false; btns.forEach((b) => (b.disabled = false)); }
  };
  window.jumpToStep = function (target) {
    if (busy) return;
    if (editMode) {
      editError?.classList.add('d-none');
      goToStep(target);
      return;
    }
    if (target <= currentStep) goToStep(target);
    else if (target === currentStep + 1) window.nextStep(target);
  };

  async function saveAndClose(btn) {
    if (busy || (editMode && !validatePane(currentStep))) return;
    busy = true;
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
    try {
      const d = await autosave(currentStep);
      window.location.href = editMode ? dossierUrl : INDEX_URL + '?draft_saved=' + encodeURIComponent(d.project_code);
    } catch (e) {
      btn.disabled = false; btn.innerHTML = orig; busy = false;
    }
  }
  document.querySelectorAll('.btn-save-draft').forEach((btn) => {
    btn.addEventListener('click', () => saveAndClose(btn));
  });

  // Category change: the checklist follows the saved category (re-saved on Continue)
  form.querySelectorAll('input[name="category"], input[name="sub_category"]').forEach((r) => r.addEventListener('change', () => {
    const cat = form.querySelector('input[name="category"]:checked')?.value || '';
    const sub = cat === 'B1' ? (form.querySelector('input[name="sub_category"]:checked')?.value || 'TOR') : '';
    const key = cat + '|' + sub;
    const root = document.getElementById('step3_docs_root');
    if (savedCategory && key !== savedCategory && root) {
      root.querySelector('.env-cat-changed')?.remove();
      root.insertAdjacentHTML('afterbegin', '<div class="alert alert-info small py-2 env-cat-changed"><i class="fa fa-info-circle me-1"></i>Category changed. The checklist updates when you press <strong>Continue</strong>. Files already uploaded are kept.</div>');
    }
  }));

  // ---------- Step 3 checklist ----------
  function allDocs() { return draftDocs.flatMap((f) => f.docs); }

  function rowHtml(d) {
    const has = !!d.file_url;
    const isZip = has && /\.(zip|rar|7z|tar|gz)$/i.test(d.file_name || '');
    return '<div class="env-doc-row ' + (has ? 'is-uploaded' : '') + '" data-doc-id="' + d.id + '">' +
      '<div class="env-doc-main">' +
        '<div class="env-doc-icon"><i class="fa ' + (has ? 'fa-check' : 'fa-file') + '"></i></div>' +
        '<div class="env-doc-text">' +
          '<div class="fw-semibold text-dark small env-doc-name">' + esc(d.name) + '</div>' +
          '<div class="small env-doc-meta" style="font-size:11px;">' + (has ? '<span class="text-success fw-semibold">' + esc(d.file_name) + '</span>' + (d.file_size ? ' &middot; ' + esc(d.file_size) : '') : '<span class="text-muted">Not uploaded</span> <span class="env-drop-hint">&middot; <i class="fa fa-hand-pointer"></i> drag &amp; drop a file here</span>') + '</div>' +
          '<div class="env-doc-progress d-none mt-1"><div class="progress" style="height:6px;"><div class="progress-bar bg-primary" style="width:0%"></div></div><div class="text-muted env-doc-progress-text" style="font-size:10.5px;"></div></div>' +
          '<div class="text-danger small env-doc-error d-none" style="font-size:11px;"></div>' +
        '</div>' +
      '</div>' +
      '<div class="env-doc-actions">' +
        '<select class="env-req-select ' + (d.mandatory ? 'is-mandatory' : 'is-optional') + '" data-url="' + esc(d.req_url) + '" data-prev="' + (d.mandatory ? 'mandatory' : 'optional') + '" aria-label="Requirement for ' + esc(d.name) + '">' +
          '<option value="mandatory"' + (d.mandatory ? ' selected' : '') + '>Mandatory</option>' +
          '<option value="optional"' + (!d.mandatory ? ' selected' : '') + '>Optional</option>' +
        '</select>' +
        (has ? '<a href="' + esc(d.file_url) + '" target="_blank" rel="noopener" class="env-act env-act-view env-doc-view" title="View file" aria-label="View file" data-file-url="' + esc(d.file_url) + '" data-file-name="' + esc(d.file_name) + '" data-file-size="' + esc(d.file_size || '') + '" data-doc-name="' + esc(d.name) + '" data-is-zip="' + (isZip ? '1' : '0') + '"><i class="fa ' + (isZip ? 'fa-file-archive' : 'fa-eye') + '"></i></a>' : '') +
        '<button type="button" class="env-act ' + (has ? 'env-act-replace' : 'env-act-upload') + ' env-doc-pick" title="' + (has ? 'Replace file' : 'Upload file') + '"><i class="fa ' + (has ? 'fa-sync-alt' : 'fa-cloud-upload-alt') + '"></i><span class="env-act-label">' + (has ? 'Replace' : 'Upload') + '</span></button>' +
        (has ? '<button type="button" class="env-act env-act-remove env-doc-remove" title="Remove file" aria-label="Remove file"><i class="fa fa-trash"></i></button>' : '') +
        '<input type="file" class="d-none env-doc-file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip,.rar,.7z,.kml,.kmz,.t02,.dwg,.dxf,.tif,.tiff,.mp4,.txt,.csv">' +
      '</div>' +
    '</div>';
  }

  // Report folder: "Report Approved" tick. Ticking copies every uploaded Report file to Signed Reports.
  function approvalHtml(f) {
    const a = f.approval;
    if (!a) return '';
    return '<div class="env-approval ' + (a.approved ? 'is-approved' : '') + '">' +
      '<div class="form-check form-switch mb-0"><input class="form-check-input env-approval-check" type="checkbox" role="switch" id="envApprove' + f.id + '" data-url="' + esc(a.url) + '"' + (a.approved ? ' checked' : '') + '></div>' +
      '<label class="mb-0" for="envApprove' + f.id + '" style="cursor:pointer;">' +
        '<div class="env-approval-title">' + (a.approved ? '<i class="fa fa-check-circle text-success me-1"></i>Report Approved' : 'Report Approved?') + '</div>' +
        '<div class="env-approval-note">' + (a.approved
          ? 'Approved on ' + esc(a.approved_at || '') + '. The Report files were copied to <strong>Signed Reports</strong>. Tick again after re-uploading to copy new files (Signed Reports files are never overwritten).'
          : 'Tick once the Report is approved: every uploaded Report file is copied to the same document in <strong>Signed Reports</strong>, so you need not upload them again. Signed Reports documents that already have a file are kept.') +
        '</div>' +
      '</label></div>';
  }

  function renderChecklist() {
    const root = document.getElementById('step3_docs_root');
    if (!root) return;
    if (!draftDocs.length) {
      root.innerHTML = '<div class="text-center text-muted small py-4"><i class="fa fa-info-circle me-1"></i> Select a category in Step 1 and press <strong>Continue</strong> to load its checklist.</div>';
      updateStep3CompletionStats();
      return;
    }
    const selected = root.querySelector('.nav-link.active')?.dataset.folderId;
    const active = draftDocs.some((folder) => String(folder.id) === selected) ? selected : null;
    let tabs = '<ul class="nav nav-pills gap-2 mb-3 flex-wrap" role="tablist">';
    let panes = '<div class="tab-content border rounded-3 p-3 bg-white mb-4">';
    draftDocs.forEach((f, i) => {
      const isActive = active ? String(f.id) === active : i === 0;
      const up = f.docs.filter((d) => d.file_url).length;
      tabs += '<li class="nav-item" role="presentation"><button class="nav-link py-1 px-3 ' + (isActive ? 'active' : '') + '" data-folder-id="' + f.id + '" data-bs-toggle="pill" data-bs-target="#env-f-' + f.id + '" type="button" role="tab" style="font-size:0.82rem;border-radius:8px;">' +
        '<span class="badge rounded-circle bg-white text-dark me-1">' + (i + 1) + '</span>' + esc(f.name) +
        ' <span class="badge bg-light text-dark ms-1">' + up + '/' + f.docs.length + '</span></button></li>';
      panes += '<div class="tab-pane fade ' + (isActive ? 'show active' : '') + '" id="env-f-' + f.id + '" role="tabpanel">' +
        '<div class="d-flex align-items-center justify-content-between pb-2 mb-3 border-bottom"><strong class="text-navy" style="color:#0F1E4D;">' + esc(f.name) + '</strong><span class="badge bg-light text-dark border">' + f.docs.length + ' Items</span></div>' +
        approvalHtml(f) +
        (f.docs.length ? f.docs.map(rowHtml).join('') : '<div class="text-muted small">No checklist items in this folder.</div>') +
        (f.accepts_new === false ? '' : '<div class="env-add-doc" data-folder-id="' + f.id + '">' +
          '<div class="env-add-doc-title"><i class="fa fa-plus-circle me-1"></i> Add another document to ' + esc(f.name) + '</div>' +
          '<div class="env-add-doc-fields">' +
            '<div class="env-add-doc-name"><input type="text" class="form-control form-control-sm env-add-name" maxlength="255" placeholder="Document name, e.g. Additional Survey Sketch" aria-label="New document name"></div>' +
            '<label class="env-act env-act-replace env-add-pick mb-0" title="Choose file (optional)"><i class="fa fa-paperclip"></i><span class="env-act-label env-add-file-label">Choose file</span><input type="file" class="d-none env-add-file" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.webp,.zip,.rar,.7z,.kml,.kmz,.t02,.dwg,.dxf,.tif,.tiff,.mp4,.txt,.csv"></label>' +
            '<button type="button" class="env-act env-act-upload env-add-btn"><i class="fa fa-plus"></i><span class="env-act-label">Add Document</span></button>' +
          '</div>' +
          '<div class="text-danger small env-add-error d-none" style="font-size:11px;"></div>' +
        '</div>') +
      '</div>';
    });
    tabs += '</ul>';
    panes += '</div>';
    root.innerHTML = tabs + panes;
    restorePausedUploads();
    updateStep3CompletionStats();
  }

  window.updateStep3CompletionStats = function () {
    const docs = allDocs();
    const total = docs.length;
    const attached = docs.filter((d) => d.file_url).length;
    const missing = docs.filter((d) => d.mandatory && !d.file_url).length;
    const pct = total ? Math.round((attached / total) * 100) : 0;
    const c = document.getElementById('step3_attached_count_badge');
    if (c) c.textContent = attached + ' / ' + total + ' files attached' + (missing ? ' · ' + missing + ' mandatory pending' : '');
    const p = document.getElementById('step3_percent_badge');
    if (p) p.textContent = pct + '%';
    const bar = document.getElementById('step3_progress_bar');
    if (bar) { bar.style.width = pct + '%'; bar.setAttribute('aria-valuenow', pct); }
    const rev = document.getElementById('rev_docs_count');
    if (rev) rev.textContent = attached + ' / ' + total + ' files attached';
  };
  window.syncCategoryWithStep3 = function () { window.updateStep3CompletionStats(); };

  function findDoc(id) { for (const f of draftDocs) for (const d of f.docs) if (String(d.id) === String(id)) return d; return null; }
  function replaceDoc(id, patch) { const d = findDoc(id); if (d) Object.assign(d, patch); }

  function rowEls(row) {
    return {
      prog: row.querySelector('.env-doc-progress'),
      bar: row.querySelector('.env-doc-progress .progress-bar'),
      text: row.querySelector('.env-doc-progress-text'),
      err: row.querySelector('.env-doc-error'),
    };
  }
  function setProgress(row, loaded, total, label) {
    const e = rowEls(row);
    e.prog.classList.remove('d-none');
    const pct = total ? Math.min(100, Math.round((loaded / total) * 100)) : 0;
    e.bar.style.width = pct + '%';
    e.text.textContent = (label || 'Uploading') + ' ' + pct + '% (' + (loaded / 1048576).toFixed(1) + ' / ' + (total / 1048576).toFixed(1) + ' MB)';
  }
  function rowError(row, msg) {
    const e = rowEls(row);
    e.prog.classList.add('d-none');
    e.err.textContent = msg;
    e.err.classList.remove('d-none');
  }
  function lsKey(docId) { return 'gtms_env_upload_' + (draftInput.value || 'new') + '_' + docId; }

  function finishUpload(row, docId, data) {
    try { localStorage.removeItem(lsKey(docId)); } catch (e) {}
    replaceDoc(docId, { file_url: data.file_url, file_name: data.file_name, file_size: data.file_size, status: 'uploaded' });
  renderChecklist();
    toast('success', data.message || 'File uploaded.');
  }

  async function sendSmall(row, doc, file) {
    return new Promise((resolve, reject) => {
      const fd = new FormData();
      fd.append('file', file);
      fd.append('_token', CSRF);
      const xhr = new XMLHttpRequest();
      xhr.open('POST', doc.upload_url, true);
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      xhr.setRequestHeader('Accept', 'application/json');
      xhr.upload.onprogress = (ev) => { if (ev.lengthComputable) setProgress(row, ev.loaded, ev.total); };
      xhr.onload = () => {
        let data = {};
        try { data = JSON.parse(xhr.responseText); } catch (e) {}
        if (xhr.status >= 200 && xhr.status < 300 && (data.status || data.success)) resolve(data);
        else reject(new Error((data.errors && Object.values(data.errors)[0]?.[0]) || data.message || 'Upload failed.'));
      };
      xhr.onerror = () => reject(new Error('Network error. Please try again.'));
      xhr.send(fd);
    });
  }

  async function sendChunked(row, doc, file, resumeToken) {
    if (typeof GtmsChunkUploader === 'undefined') throw new Error('Large-file uploader not loaded.');
    const uploader = new GtmsChunkUploader({
      file: file,
      chunkSize: file.size > 1024 * 1024 * 1024 ? 25 * 1024 * 1024 : 10 * 1024 * 1024,
      targetModule: 'environment',
      referenceId: Number(draftInput.value) || null,
      metadata: { document_name: doc.name, document_id: doc.id },
      uploadToken: resumeToken || null,
      csrfToken: CSRF,
      onProgress: (p) => setProgress(row, p.loaded, p.total, 'Uploading (large file)'),
      onChunkSuccess: (c) => {
        try { localStorage.setItem(lsKey(doc.id), JSON.stringify({ token: c.uploadToken, name: file.name, size: file.size })); } catch (e) {}
      },
    });
    row._uploader = uploader;
    await uploader.start();
    if (uploader.status !== 'completed') throw new Error('paused');
    const fd = new FormData();
    fd.append('upload_token', uploader.uploadToken);
    fd.append('_token', CSRF);
    const res = await fetch(doc.upload_url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }, body: fd });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !(data.status || data.success)) throw new Error((data.errors && Object.values(data.errors)[0]?.[0]) || data.message || 'Upload failed.');
    return data;
  }

  async function uploadFile(row, file, resumeToken) {
    const doc = findDoc(row.dataset.docId);
    if (!doc) return;
    const e = rowEls(row);
    e.err.classList.add('d-none');
    row.querySelectorAll('button, select').forEach((b) => (b.disabled = true));
    setProgress(row, 0, file.size);
    try {
      const data = (file.size > CHUNK_THRESHOLD || resumeToken) ? await sendChunked(row, doc, file, resumeToken) : await sendSmall(row, doc, file);
      finishUpload(row, doc.id, data);
    } catch (err) {
      row.querySelectorAll('button, select').forEach((b) => (b.disabled = false));
      if (err.message !== 'paused') rowError(row, err.message || 'Upload failed.');
      restorePausedUploads();
    }
  }

  // Paused large uploads (page closed mid-way) -> Resume / Discard, like Lease Step 5
  function restorePausedUploads() {
    document.querySelectorAll('.env-doc-row').forEach((row) => {
      let saved = null;
      try { saved = JSON.parse(localStorage.getItem(lsKey(row.dataset.docId)) || 'null'); } catch (e) {}
      if (!saved || !saved.token || row.querySelector('.env-doc-resume')) return;
      const meta = row.querySelector('.env-doc-meta');
      meta.innerHTML = '<span class="text-warning fw-semibold"><i class="fa fa-pause-circle me-1"></i>Upload paused: ' + esc(saved.name) + ' (' + (saved.size / 1048576).toFixed(1) + ' MB). Choose the same file to resume.</span>';
      const pick = row.querySelector('.env-doc-pick');
      pick.insertAdjacentHTML('beforebegin', '<button type="button" class="env-act env-act-resume env-doc-resume" title="Resume upload"><i class="fa fa-play"></i><span class="env-act-label">Resume</span></button><button type="button" class="env-act env-act-remove env-doc-discard" title="Discard paused upload" aria-label="Discard paused upload"><i class="fa fa-times"></i></button>');
    });
  }

  const root = document.getElementById('step3_docs_root');

  // "Add Document": create a custom row in this folder, then upload the chosen file into it
  async function addCustomDocument(box) {
    const nameEl = box.querySelector('.env-add-name');
    const fileEl = box.querySelector('.env-add-file');
    const errEl = box.querySelector('.env-add-error');
    const btn = box.querySelector('.env-add-btn');
    const showErr = (msg) => { errEl.textContent = msg; errEl.classList.remove('d-none'); nameEl.classList.add('is-invalid'); };
    errEl.classList.add('d-none'); nameEl.classList.remove('is-invalid');
    const name = nameEl.value.trim();
    if (name.length < 2) { showErr('Enter the document name.'); nameEl.focus(); return; }
    if (!draftInput.value) { showErr('Save Step 1 first (press Continue).'); return; }
    const file = fileEl.files && fileEl.files[0];
    btn.disabled = true;
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i><span class="env-act-label">Adding...</span>';
    try {
      const fd = new FormData();
      fd.append('folder_id', box.dataset.folderId);
      fd.append('document_name', name);
      const res = await fetch(CUSTOM_DOC_URL.replace('__ID__', draftInput.value), {
        method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd,
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok || !data.status) {
        const msg = (data.errors && (data.errors.document_name || data.errors.folder_id || [])[0]) || data.message || 'Could not add the document.';
        throw new Error(msg);
      }
      draftDocs = data.documents || draftDocs;
    renderChecklist();
      toast('success', data.message || 'Document added.');
      if (file) {
        const row = document.querySelector('.env-doc-row[data-doc-id="' + data.doc_id + '"]');
        if (row) uploadFile(row, file, null);
      }
    } catch (err) {
      btn.disabled = false;
      btn.innerHTML = orig;
      showErr(err.message);
    }
  }

  if (root) {
    root.addEventListener('click', async (e) => {
      const addBtn = e.target.closest('.env-add-btn');
      if (addBtn) { addCustomDocument(addBtn.closest('.env-add-doc')); return; }
      const row = e.target.closest('.env-doc-row');
      if (!row) return;
      if (e.target.closest('.env-doc-pick') || e.target.closest('.env-doc-resume')) {
        row.dataset.resume = e.target.closest('.env-doc-resume') ? '1' : '';
        row.querySelector('.env-doc-file').click();
        return;
      }
      if (e.target.closest('.env-doc-discard')) {
        let saved = null;
        try { saved = JSON.parse(localStorage.getItem(lsKey(row.dataset.docId)) || 'null'); } catch (er) {}
        if (saved && saved.token) {
          fetch('/api/upload/chunk/cancel', { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Content-Type': 'application/json', 'Accept': 'application/json' }, body: JSON.stringify({ upload_token: saved.token }) }).catch(() => {});
        }
        try { localStorage.removeItem(lsKey(row.dataset.docId)); } catch (er) {}
      renderChecklist();
        return;
      }
      if (e.target.closest('.env-doc-view')) {
        const a = e.target.closest('.env-doc-view');
        if (window.GtmsOpenWith) {
          e.preventDefault();
          GtmsOpenWith.open({ url: a.dataset.fileUrl, name: a.dataset.fileName, size: a.dataset.fileSize, docName: a.dataset.docName, isZip: a.dataset.isZip === '1' });
        }
        return;
      }
      if (e.target.closest('.env-doc-remove')) {
        const doc = findDoc(row.dataset.docId);
        if (!doc) return;
        const removeMessage = editMode ? 'Remove this file from the application?' : 'Remove this file from the draft?';
        const ask = (window.GTMS && GTMS.confirm)
          ? GTMS.confirm(removeMessage, { title: 'Remove document?', confirmText: 'Yes, remove it', danger: true })
          : Promise.resolve(window.confirm(removeMessage));
        const ok = await ask;
        if (!ok) return;
        const btn = e.target.closest('.env-doc-remove');
        btn.disabled = true;
        try {
          const res = await fetch(doc.remove_url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
          const data = await res.json().catch(() => ({}));
          if (!res.ok || !(data.status || data.success)) throw new Error(data.message || 'Could not remove the file.');
          if (doc.is_custom) {
            draftDocs.forEach((f) => { f.docs = f.docs.filter((d) => d.id !== doc.id); });
          } else {
            replaceDoc(doc.id, { file_url: null, file_name: null, file_size: null, status: 'pending' });
          }
        renderChecklist();
          toast('success', 'Document removed.');
        } catch (err) { btn.disabled = false; rowError(row, err.message); }
      }
    });

    root.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && e.target.closest('.env-add-name')) {
        e.preventDefault();
        addCustomDocument(e.target.closest('.env-add-doc'));
      }
    });

    // Report approval tick
    root.addEventListener('change', async (e) => {
      const box = e.target.closest('.env-approval-check');
      if (!box) return;
      const approved = box.checked;
      box.disabled = true;
      try {
        const res = await fetch(box.dataset.url, {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ approved }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.status) throw new Error((data.errors && Object.values(data.errors)[0]?.[0]) || data.message || 'Could not save the approval.');
        draftDocs = data.documents || draftDocs;
        renderChecklist();
        toast('success', data.message || 'Saved.');
      } catch (err) {
        box.checked = !approved;
        box.disabled = false;
        toast('error', err.message);
      }
    });

    // Drag & drop: drop a file on any document row to upload it into that document
    const dropAlert = (title, text) => {
      if (window.Swal) Swal.fire({ icon: 'warning', title: title, text: text, confirmButtonText: 'OK', confirmButtonColor: '#0F1E4D' });
      else alert(title + ': ' + text);
    };
    const dropRow = (e) => {
      const row = e.target.closest('.env-doc-row');
      if (!row || !e.dataTransfer || ![...(e.dataTransfer.types || [])].includes('Files')) return null;
      return row;
    };
    ['dragenter', 'dragover'].forEach((type) => root.addEventListener(type, (e) => {
      if (!e.dataTransfer || ![...(e.dataTransfer.types || [])].includes('Files')) return;
      const row = dropRow(e);
      root.querySelectorAll('.env-doc-row.row-dragover').forEach((r) => { if (r !== row) r.classList.remove('row-dragover'); });
      if (!row) return; // outside a document row: the shared drop script (gtms-file-drop.js) decides
      e.preventDefault(); // never let the browser open the file instead
      row.classList.add('row-dragover');
      e.dataTransfer.dropEffect = 'copy';
    }));
    root.addEventListener('dragleave', (e) => {
      const row = e.target.closest('.env-doc-row');
      if (row && !row.contains(e.relatedTarget)) row.classList.remove('row-dragover');
    });
    root.addEventListener('drop', (e) => {
      if (!e.dataTransfer || !e.dataTransfer.files?.length) return;
      root.querySelectorAll('.env-doc-row.row-dragover').forEach((r) => r.classList.remove('row-dragover'));
      const row = dropRow(e);
      if (!row) return; // e.g. the "Add Document" box: the shared drop script fills its file picker
      e.preventDefault();
      if (row.querySelector('.env-doc-pick')?.disabled) { dropAlert('Upload in progress', 'Wait for the current upload to finish, then drop the next file.'); return; }
      if (e.dataTransfer.files.length > 1) { dropAlert('Only one file allowed', 'You dropped ' + e.dataTransfer.files.length + ' files. Each document takes one file, so nothing was uploaded. Drop one file at a time.'); return; }
      try { localStorage.removeItem(lsKey(row.dataset.docId)); } catch (er) {}
      uploadFile(row, e.dataTransfer.files[0], null);
    });

    root.addEventListener('change', async (e) => {
      const addFile = e.target.closest('.env-add-file');
      if (addFile) {
        const lbl = addFile.closest('.env-add-doc').querySelector('.env-add-file-label');
        const f = addFile.files && addFile.files[0];
        if (lbl) lbl.textContent = f ? (f.name.length > 22 ? f.name.slice(0, 20) + '…' : f.name) : 'Choose file';
        return;
      }
      const input = e.target.closest('.env-doc-file');
      if (input) {
        const row = input.closest('.env-doc-row');
        const file = input.files && input.files[0];
        input.value = '';
        if (!file) return;
        let token = null;
        if (row.dataset.resume === '1') {
          try { const saved = JSON.parse(localStorage.getItem(lsKey(row.dataset.docId)) || 'null'); if (saved && saved.name === file.name && saved.size === file.size) token = saved.token; } catch (er) {}
          if (!token) { rowError(row, 'Choose the same file that was paused to resume it.'); return; }
        } else {
          try { localStorage.removeItem(lsKey(row.dataset.docId)); } catch (er) {}
        }
        uploadFile(row, file, token);
        return;
      }
      const sel = e.target.closest('.env-req-select');
      if (sel) {
        const val = sel.value, prev = sel.dataset.prev;
        sel.disabled = true;
        try {
          const fd = new FormData(); fd.append('requirement', val);
          const res = await fetch(sel.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
          const data = await res.json().catch(() => ({}));
          if (!res.ok || !data.status) throw new Error(data.message || 'Could not update.');
          sel.dataset.prev = val;
          sel.classList.toggle('is-mandatory', val === 'mandatory');
          sel.classList.toggle('is-optional', val !== 'mandatory');
          replaceDoc(sel.closest('.env-doc-row').dataset.docId, { mandatory: val === 'mandatory' });
          updateStep3CompletionStats();
          // set to Optional: its "Mandatory" error goes away; refresh the summary count
          if (val !== 'mandatory') {
            const err = sel.closest('.env-doc-row').querySelector('.env-mand-err');
            if (err) { err.textContent = ''; err.classList.add('d-none'); err.classList.remove('env-mand-err'); }
          }
          const sum = root.querySelector('.env-mand-summary');
          if (sum) {
            const left = allDocs().filter((d) => d.mandatory && !d.file_url).length;
            if (!left) sum.remove();
            else sum.innerHTML = '<i class="fa fa-exclamation-circle me-1"></i>' + left + ' mandatory document' + (left > 1 ? 's are' : ' is') + ' not uploaded. Upload ' + (left > 1 ? 'them' : 'it') + ', or change ' + (left > 1 ? 'them' : 'it') + ' to Optional.';
          }
        } catch (err) { sel.value = prev; toast('error', err.message); }
        finally { sel.disabled = false; }
      }
    });
  }

  // Enter in a text field must not submit the wizard (the browser's implicit
  // submit would create the project from any step). Users move on with the
  // step buttons only. Textareas keep new lines; field-specific Enter actions
  // (MIMAS lookup, add custom document) run first on their own elements.
  form.addEventListener('keydown', (e) => {
    if (e.key !== 'Enter' || e.isComposing) return;
    const el = e.target;
    if (el.tagName === 'INPUT' || el.tagName === 'SELECT') e.preventDefault();
  });

  // Final submit: validate, then guard against double submission
  form.addEventListener('submit', (e) => {
    if (editMode) {
      e.preventDefault();
      saveAndClose(e.submitter || document.getElementById('btnSubmitEviron'));
      return;
    }
    if (form.dataset.submitting === '1') { e.preventDefault(); return; }
    for (let s = 1; s <= 5; s++) {
      if (!validatePane(s)) { e.preventDefault(); if (s !== currentStep) { goToStep(s); validatePane(s); } return; }
    }
    form.dataset.submitting = '1';
    const b = document.getElementById('btnSubmitEviron');
    if (b) { b.disabled = true; b.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Creating project...'; }
  });

  // Clear a field's error as soon as it is edited
  form.addEventListener('input', (e) => {
    const el = e.target;
    if (el.classList && el.classList.contains('is-invalid')) {
      el.classList.remove('is-invalid');
      const fb = (el.closest('.input-group') || el).parentElement.querySelector('.invalid-feedback.env-err');
      if (fb) fb.remove();
    }
  });

renderChecklist();

  // Toggle "Others" mineral input in Step 2
  const envMinSel = document.getElementById('mineral_id');
  const envOtherMinBox = document.getElementById('env_other_mineral_box');
  if (envMinSel && envOtherMinBox) {
    const syncOtherMin = () => {
      const opt = envMinSel.selectedOptions[0];
      const isOther = !!(opt && opt.dataset.isOther === '1');
      envOtherMinBox.classList.toggle('d-none', !isOther);
    };
    envMinSel.addEventListener('change', syncOtherMin);
    syncOtherMin();
  }

  // Resume: open at the saved step (category chosen -> Step 2 onwards)
  document.addEventListener('DOMContentLoaded', () => {
    const want = parseInt(new URLSearchParams(window.location.search).get('step') || '0', 10);
    if (draftInput.value && want > 1 && want <= 5) goToStep(want);
  });
})();
</script>

@endsection
