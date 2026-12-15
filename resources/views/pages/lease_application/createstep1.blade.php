@extends('layouts.app')
@section('title', 'Lease Application - Step 1 | Applicant Identity & Mining Concession')
@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
@endpush

@section('main_content')
@include('layouts.partials.workspace_theme')

<div class="content-body gtms-workspace default-height">
  <div class="container-fluid py-3">

    <!-- UNIQUE SCOPED CONTAINER FOR STEP 1 (Guarantees zero CSS leakage to other steps/pages) -->
    <div id="gtms-step1-page" class="wizard-wrap lz-page">

      <!-- ========================================================= -->
      <!-- STEPPER PROGRESS BAR (NATIVE GTMS HARMONIZED)             -->
      <!-- ========================================================= -->
      <div class="step-progress">
        <div class="sp-step active"><div class="circ">1</div><div class="sp-label">Application</div></div>
        <div class="sp-step"><div class="circ">2</div><div class="sp-label">Basic &amp; MIMAS</div></div>
        <div class="sp-step"><div class="circ">3</div><div class="sp-label">Category</div></div>
        <div class="sp-step"><div class="circ">4</div><div class="sp-label">Folders</div></div>
        <div class="sp-step"><div class="circ">5</div><div class="sp-label">Documents</div></div>
        <div class="sp-step"><div class="circ">6</div><div class="sp-label">Handlers</div></div>
        <div class="sp-step"><div class="circ">7</div><div class="sp-label">Payment</div></div>
        <div class="sp-step"><div class="circ">8</div><div class="sp-label">Review</div></div>
      </div>

      <!-- ========================================================= -->
      <!-- MAIN STEP 1 WIZARD CARD                                   -->
      <!-- ========================================================= -->
      <div class="wizard-card s1-main-card lz-card">

        <!-- HEADER BANNER -->
        <div class="s1-header-block mb-3 lz-head">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
            <div class="wc-eyebrow s1-eyebrow lz-eyebrow">
              <i class="bi bi-shield-check me-1"></i> Step 1 of 8 &bull; Dossier Initiation
            </div>
            <span class="s1-time-tag lz-time">
              <i class="bi bi-clock-history me-1"></i> Est. ~2 mins
            </span>
          </div>
          <h4 class="s1-title lz-title">Applicant Identity &amp; Mineral Concession</h4>
          <div class="wc-sub s1-subtitle lz-subtitle">
            Start by entering the applicant's official identity, mineral concession types, and statutory tax credentials.
          </div>
        </div>

        <!-- ========================================================= -->
        <!-- CUSTOMER UNIQUE ID / MIMAS LOOKUP CARD                    -->
        <!-- ========================================================= -->
        <div class="s1-lookup-card mb-3.5 p-3">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
            <label class="s1-lookup-label fw-bold mb-0" for="mimas_search_input">
              <i class="bi bi-fingerprint me-1.5"></i> Customer Unique ID Lookup
            </label>
            <span class="badge s1-lookup-badge">
              <i class="bi bi-lightning-charge-fill me-1"></i> Instant Autofill
            </span>
          </div>
          <p class="s1-lookup-desc mt-2 mb-2.5">
            Enter or select the applicant's Customer Unique ID (e.g. MIMAS number or Customer ID). The system will automatically retrieve and populate all registered profile information.
          </p>

          <div class="input-group s1-input-group s1-lookup-input-group lz-group">
            <span class="input-group-text s1-addon s1-lookup-addon lz-addon"><i class="bi bi-search"></i></span>
            <input type="text" id="mimas_search_input" class="form-control text-uppercase fw-bold s1-input s1-lookup-field lz-input" 
                   placeholder="Type or select Customer Unique ID (e.g. TN-MMS-SLM-001)" list="mimas_datalist" autocomplete="off">
            <button class="btn s1-btn-fetch px-3 fw-bold" type="button" id="btn_lookup_mimas">
              <i class="bi bi-arrow-repeat me-1.5"></i> Fetch Details
            </button>
          </div>

          <datalist id="mimas_datalist">
            @if(isset($customers))
              @foreach($customers as $c)
                <option value="{{ $c->mimas_no }}">{{ $c->company_name }} ({{ $c->customer_name }})</option>
              @endforeach
            @endif
          </datalist>

          <div id="mimas_feedback_box" class="mt-2.5" style="display:none;"></div>
        </div>

        <!-- ========================================================= -->
        <!-- MAIN STEP 1 FORM                                          -->
        <!-- ========================================================= -->
        <form id="step1_form" method="POST" action="{{ route('step1.save') }}" data-validate novalidate>
          @csrf
          @if(!empty($draft['step1']))
          <script>
            document.addEventListener('DOMContentLoaded', function() {
              @foreach($draft['step1'] as $key => $value)
                @if(!is_array($value))
                  var el = document.getElementById(@json('field_' . $key));
                  if (el) el.value = @json((string) $value);
                @endif
              @endforeach
            });
          </script>
          @endif
          <input type="hidden" name="customer_id" id="field_customer_id">
          <input type="hidden" name="mimas_no" id="field_mimas_no">

          <!-- SECTION 1: APPLICANT & ENTERPRISE PROFILE -->
          <div class="s1-section-card mb-3 lz-section">
            <div class="s1-section-header lz-section-head">
              <i class="bi bi-person-badge text-primary me-2"></i>
              <span class="s1-section-title lz-section-title">Applicant &amp; Business Profile</span>
            </div>

            <div class="row gx-3 gy-3 s1-form-row lz-row">
              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_client_name">
                  Client / Representative Name <span class="text-danger ms-1">*</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-person"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field lz-input" id="field_client_name" name="client_name" placeholder="e.g. R. Kumaresan" required data-v="name" data-v-label="Client name">
                </div>
                <div class="form-text-hint s1-hint lz-hint">As it appears on applicant's official government ID proof.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_company_name">
                  Company / Quarry Name&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-building"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field lz-input" id="field_company_name" name="company_name" placeholder="e.g. Sri Bala Traders" data-v="company" data-v-label="Company">
                </div>
                <div class="form-text-hint s1-hint lz-hint">Quarry, firm, or entity name if applicable.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_applicant_type_id">
                  Applicant Category <span class="text-danger ms-1">*</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-person-vcard"></i></span>
                  <select class="form-select s1-input auto-filled-field lz-input" id="field_applicant_type_id" name="applicant_type_id" data-v-label="Applicant category" required>
                    <option value="" selected disabled>-- Select Category --</option>
                    @if(isset($applicantTypes))
                      @foreach($applicantTypes as $type)
                        <option value="{{ $type->id }}" {{ (string)old('applicant_type_id', $draft['step1']['applicant_type_id'] ?? '') === (string)$type->id ? 'selected' : '' }}>
                          {{ $type->name }}
                        </option>
                      @endforeach
                    @endif
                  </select>
                </div>
                <div class="form-text-hint s1-hint lz-hint">Individual, Partnership, Pvt Ltd, etc.</div>
              </div>

              <!-- District Jurisdiction: one or more districts (the first one is the main district) -->
              @php
                $parcelRows = $draft['step1']['parcels'] ?? [];
                if (empty($parcelRows) && !empty($draft['step1']['district_id'])) {
                  $parcelRows = [['district_id' => $draft['step1']['district_id']]];
                }
              @endphp
              <div class="col-12" id="parcels_block">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                  <span class="d-flex align-items-center gap-2">
                    <label class="form-label s1-label lz-label mb-0">District Jurisdiction <span class="text-danger ms-1">*</span></label>
                    <span class="badge s1-parcel-counter rounded-pill" id="parcel_count_badge">1 district</span>
                  </span>
                  <button type="button" class="btn s1-btn-add-parcel" id="btn_add_parcel">
                    <i class="bi bi-plus-circle-fill me-1"></i>Add District
                  </button>
                </div>
                <div class="row gx-3 gy-2" id="parcel_rows"></div>
                <div class="form-text-hint s1-hint lz-hint">District Mining Office where the lease is situated. The first district is the application's main district.</div>
              </div>
            </div>
          </div>

          <template id="parcel_row_template">
            <div class="col-md-4 s1-district-item">
              <div class="input-group s1-input-group lz-group">
                <span class="input-group-text s1-addon lz-addon s1-district-no" title="Main district">1</span>
                <select class="form-select s1-input lz-input p-district" data-field="district_id" data-v-label="District" required>
                  <option value="">Select District</option>
                  @foreach(($districts ?? collect()) as $d)
                    <option value="{{ $d->id }}">{{ $d->name }}</option>
                  @endforeach
                </select>
                <button type="button" class="btn s1-btn-remove-district btn-remove-parcel" title="Remove this district">
                  <i class="bi bi-trash3-fill"></i>
                </button>
              </div>
            </div>
          </template>

          <!-- SECTION 1B: SITE DETAILS & LEASE PERIOD -->
          <div class="s1-section-card mb-3 lz-section">
            <div class="s1-section-header lz-section-head">
              <i class="bi bi-geo-alt-fill text-primary me-2"></i>
              <span class="s1-section-title lz-section-title">Site Details</span>
            </div>

            <div class="row gx-3 gy-3 s1-form-row lz-row">
              <div class="col-12">
                <label class="form-label s1-label lz-label" for="field_site_details">
                  Site Details <span class="text-danger ms-1">*</span>
                </label>
                <textarea class="form-control s1-input lz-input" id="field_site_details" name="site_details" rows="6" data-v-label="Site Details">{{ $draft['step1']['site_details'] ?? '' }}</textarea>
                <div class="invalid-feedback d-block site_details_error"></div>
                <div class="form-text-hint s1-hint lz-hint">Taluk, village, survey number, patta number, land type, extent and any other land details.</div>
              </div>

              <div class="col-md-4">
                <label class="form-label s1-label lz-label" for="field_lease_period_years">
                  Lease Period&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-calendar3"></i></span>
                  <input type="number" class="form-control s1-input lz-input" id="field_lease_period_years" name="lease_period_years"
                         min="1" max="99" step="1" inputmode="numeric" placeholder="e.g. 5" data-v-label="Lease period"
                         value="{{ $draft['step1']['lease_period_years'] ?? '' }}">
                  <span class="input-group-text s1-addon lz-addon s1-years-addon">Years</span>
                </div>
                <div class="form-text-hint s1-hint lz-hint">Number of years, e.g. 5 or 10.</div>
              </div>
            </div>
          </div>

          <!-- SECTION 2: MINERAL CONCESSION TYPE(S) -->
          <div class="s1-section-card mb-3 lz-section">
            <div class="s1-section-header d-flex align-items-center justify-content-between flex-wrap gap-2 lz-section-head">
              <div class="d-flex align-items-center">
                <i class="bi bi-gem text-warning me-2"></i>
                <span class="s1-section-title lz-section-title">Mineral Concession Type(s) <span class="text-danger ms-0.5">*</span></span>
              </div>
              <span class="badge s1-multi-badge">
                <i class="bi bi-check2-all me-1"></i>Multi-Select Enabled
              </span>
            </div>

            <div class="row g-2 mt-0.5" id="minerals_selection_grid">
              @php
                $selectedMineralIds = [];
                if (!empty($draft['step1']['mineral_ids']) && is_array($draft['step1']['mineral_ids'])) {
                    $selectedMineralIds = $draft['step1']['mineral_ids'];
                } elseif (!empty($draft['step1']['mineral_id'])) {
                    $selectedMineralIds = [(int)$draft['step1']['mineral_id']];
                }
              @endphp
              @if(isset($minerals))
                @foreach($minerals as $m)
                  @php
                    $isOther = (strtolower($m->name) === 'others' || strtolower($m->name) === 'other');
                    $isChecked = in_array($m->id, $selectedMineralIds);
                  @endphp
                  <div class="col-6 col-md-3">
                    <input type="checkbox" class="btn-check mineral-checkbox" name="mineral_ids[]"
                           id="mineral_{{ $m->id }}" value="{{ $m->id }}"
                           data-name="{{ $m->name }}"
                           data-is-other="{{ $isOther ? '1' : '0' }}"
                           {{ $isChecked ? 'checked' : '' }}>
                    <label class="btn s1-mineral-pill w-100 text-start d-flex align-items-center justify-content-between" for="mineral_{{ $m->id }}">
                      <span class="d-flex align-items-center text-truncate me-1">
                        <i class="bi bi-gem s1-gem-icon"></i>
                        <span class="fw-semibold text-truncate s1-mineral-name">{{ $m->name }}</span>
                      </span>
                      <span class="s1-check-badge">
                        <i class="bi bi-check-lg"></i>
                      </span>
                    </label>
                  </div>
                @endforeach
              @endif
            </div>

            <!-- Dynamic Manual Entry for "Others" -->
            @php
              $hasOtherChecked = in_array(8, $selectedMineralIds) || !empty($draft['step1']['other_mineral_name']);
            @endphp
            <div id="other_mineral_box" class="mt-2.5 p-3 rounded-3 s1-other-box" style="display: {{ $hasOtherChecked ? 'block' : 'none' }};">
              <label class="form-label s1-label fw-bold mb-1 lz-label" for="field_other_mineral_name">
                <i class="bi bi-pencil-square text-primary me-1"></i> Specify Other Mineral Name <span class="text-danger ms-0.5">*</span>
              </label>
              <input type="text" class="form-control s1-input lz-input" id="field_other_mineral_name" name="other_mineral_name" 
                     placeholder="Type manual mineral name (e.g. Quartzite, Silica Sand, Black Granite...)"
                     value="{{ $draft['step1']['other_mineral_name'] ?? '' }}">
              <div class="form-text-hint s1-hint mt-1.5 lz-hint">
                <i class="bi bi-info-circle me-1"></i>Specify the mineral name when "Others" is selected. Stored in statutory dossier.
              </div>
            </div>
          </div>

          <!-- SECTION 3: CONTACT INFORMATION -->
          <div class="s1-section-card mb-3 lz-section">
            <div class="s1-section-header lz-section-head">
              <i class="bi bi-telephone-inbound text-info me-2"></i>
              <span class="s1-section-title lz-section-title">Contact &amp; Site Representatives</span>
            </div>

            <div class="row gx-3 gy-3 s1-form-row lz-row">
              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_mobile_num">
                  Primary Phone Number <span class="text-danger ms-1">*</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-telephone"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field lz-input" id="field_mobile_num" name="mobile_num" placeholder="10-digit primary phone number" required data-v="mobile" data-v-label="Primary phone number">
                </div>
                <div class="form-text-hint s1-hint lz-hint">Primary phone for SMS alerts and official notices.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_email">
                  Email Address&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-envelope"></i></span>
                  <input type="email" class="form-control s1-input auto-filled-field lz-input" id="field_email" name="email" placeholder="customer@example.com" data-v="email" data-v-label="Email">
                </div>
                <div class="form-text-hint s1-hint lz-hint">Receives e-copies of proceedings and fee receipts.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_secondary_contact_person">
                  Secondary Contact Person&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-person-gear"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field lz-input" id="field_secondary_contact_person" name="secondary_contact_person" placeholder="e.g. Quarry Manager / Site In-charge" data-v="text" data-v-label="Secondary contact person">
                </div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_secondary_mobile_num">
                  Secondary Phone Number&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-phone"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field lz-input" id="field_secondary_mobile_num" name="secondary_mobile_num" placeholder="10-digit secondary phone number" data-v="mobile" data-v-label="Secondary phone number" data-v-different="mobile_num">
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION 4: STATUTORY, TAX & LAND DIMENSIONS -->
          <div class="s1-section-card mb-3 lz-section">
            <div class="s1-section-header lz-section-head">
              <i class="bi bi-shield-check text-success me-2"></i>
              <span class="s1-section-title lz-section-title">Statutory Identifiers &amp; Land Extent</span>
            </div>

            <div class="row gx-3 gy-3 s1-form-row lz-row">
              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_pan">
                  PAN Number&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-credit-card-2-front"></i></span>
                  <input type="text" class="form-control text-uppercase s1-input auto-filled-field lz-input" id="field_pan" name="pan" placeholder="AAACS1234F" data-v="pan" data-v-label="PAN">
                </div>
                <div class="form-text-hint s1-hint lz-hint">10-character alphanumeric Income Tax PAN.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_aadhaar_no">
                  Aadhaar Number&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-person-vcard"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field aadhaar-format lz-input" id="field_aadhaar_no" name="aadhaar_no" placeholder="9876-5432-1012" data-v="aadhaar" data-v-label="Aadhaar">
                </div>
                <div class="form-text-hint s1-hint lz-hint">12-digit UIDAI number (automatically formatted).</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_gstin">
                  GSTIN (15 Digits)&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-receipt"></i></span>
                  <input type="text" class="form-control text-uppercase s1-input auto-filled-field lz-input" id="field_gstin" name="gstin" placeholder="33AAACS1234F1Z5" data-v="gstin" data-v-label="GSTIN">
                </div>
                <div class="form-text-hint s1-hint lz-hint">15-character Goods and Services Tax Identification Number.</div>
              </div>

              <div class="col-md-6">
                <label class="form-label s1-label lz-label" for="field_area">
                  Quarry Area (Hectares)&nbsp;<span class="s1-opt-tag lz-opt">(Optional)</span>
                </label>
                <div class="input-group s1-input-group lz-group">
                  <span class="input-group-text s1-addon lz-addon"><i class="bi bi-bounding-box-circles"></i></span>
                  <input type="text" class="form-control s1-input auto-filled-field lz-input" id="field_area" name="area" placeholder="e.g. 1.90.57 or 14.20" pattern="^[0-9]+(\.[0-9]+)*$" title="Enter standard decimal (e.g. 1.05) or Hectare-Are-Sq.M format (e.g. 1.90.57)">
                </div>
                <div class="form-text-hint s1-hint lz-hint">Accepts decimal (e.g. 1.05) or Patta Revenue format (e.g. 1.90.57). Left empty: total of the district rows' hectares.</div>
              </div>

              <div class="col-12">
                <label class="form-label s1-label lz-label" for="field_address">
                  Registered Business Address&nbsp;<span class="s1-opt-tag lz-opt">(Official Postal Address)</span>
                </label>
                <textarea class="form-control s1-input s1-textarea auto-filled-field lz-input lz-textarea" id="field_address" name="address" rows="3" placeholder="Street, Taluk, Village, Pincode..." data-v="address" data-v-label="Address"></textarea>
              </div>
            </div>
          </div>

          <!-- SYSTEM NOTICE PANEL -->
          <div class="s1-notice-card mt-3 mb-0 p-3 lz-notice">
            <div class="d-flex align-items-center gap-2.5">
              <i class="bi bi-info-circle-fill s1-notice-icon m-4 lz-notice-icon"></i>
              <div class="s1-notice-text lz-notice-text">
                An <b>application number</b> will be auto-generated once you save this step (format: <code class="s1-code">LA-YYYY-NNNN</code>). You'll use it to track the application through validation, approval and archiving.
              </div>
            </div>
          </div>

        </form>

        <!-- ========================================================= -->
        <!-- WIZARD ACTIONS FOOTER                                     -->
        <!-- ========================================================= -->
        <div class="wizard-actions s1-actions d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 lz-actions">
          <a href="{{ route('application.index') }}" class="btn btn-outline-secondary s1-btn-cancel lz-btn lz-btn-ghost lz-btn-cancel">
            <i class="bi bi-x-lg me-1"></i> Cancel
          </a>
          @can('application.create')
          <div class="d-flex align-items-center gap-2">
            <button type="button" id="btn_save_later_step1" class="btn s1-btn-draft px-3 lz-btn lz-btn-outline">
              <i class="bi bi-save me-1"></i> Save &amp; Continue Later
            </button>
            <button type="button" id="btn_save_step1" class="btn s1-btn-submit px-4 lz-btn lz-btn-primary">
              <span>Save &amp; Continue</span>
              <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </div>
          @endcan
        </div>

      </div>

    </div>
  </div>
</div>

@endsection

@section('scripts')
<!-- SCOPED CSS FOR STEP 1: ZERO IMPACT ON OTHER PAGES, 100% LIGHT & DARK MODE COMPLIANT -->
<style>
  /* ==========================================================================
     LIGHT MODE STYLES (Strictly Scoped to #gtms-step1-page)
     ========================================================================== */
  #gtms-step1-page {
    max-width: 860px;
    margin: 0 auto;
    padding: 12px 10px 48px;
  }

  /* STEPPER PROGRESS TUNING */

/* MAIN CARD */

/* LOOKUP CARD - LIGHT */
  #gtms-step1-page .s1-lookup-card {
    background: #f0f7ff;
    border: 1.5px solid #bfdbfe;
    border-radius: 12px;
    padding: 16px 18px;
    margin-bottom: 22px;
    transition: all 0.2s ease;
  }

  #gtms-step1-page .s1-lookup-label {
    font-size: 0.88rem;
    color: #1e40af;
    line-height: 1.2;
  }

  #gtms-step1-page .s1-lookup-badge {
    background-color: #2563eb;
    color: #ffffff;
    font-size: 0.70rem;
    padding: 3px 7px;
    border-radius: 5px;
    font-weight: 600;
  }

  #gtms-step1-page .s1-lookup-desc {
    color: #475569;
    font-size: 0.80rem;
    line-height: 1.45;
  }

  #gtms-step1-page .s1-lookup-input-group .s1-lookup-addon {
    width: 42px;
    height: 42px;
    padding: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
  }

  #gtms-step1-page .s1-lookup-input-group .s1-lookup-field {
    height: 42px;
    border-left: none;
    border-right: none;
    border-radius: 0;
    font-size: 0.88rem;
    padding: 8px 12px;
  }

  #gtms-step1-page .s1-lookup-input-group .s1-btn-fetch {
    background-color: #0F1E4D;
    border-color: #0F1E4D;
    color: #ffffff;
    font-size: 0.84rem;
    height: 40px;
    border-radius: 0 8px 8px 0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0 18px;
    transition: all 0.2s ease;
  }

  #gtms-step1-page .s1-btn-fetch:hover {
    background-color: #081233;
    border-color: #081233;
    color: #ffffff;
  }

  /* SECTION PANELS - LIGHT */

/* INPUT GROUPS - LIGHT */

/* MINERAL PILLS - LIGHT */
  #gtms-step1-page .s1-multi-badge {
    background-color: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
    font-size: 0.69rem;
    padding: 3px 7px;
    border-radius: 4px;
    font-weight: 600;
    line-height: 1;
  }

  #gtms-step1-page .s1-mineral-pill {
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #334155;
    border-radius: 8px;
    cursor: pointer;
    height: 42px;
    min-height: 42px;
    padding: 0 10px 0 12px;
    margin-bottom: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: all 0.18s ease-in-out;
  }

  #gtms-step1-page .s1-mineral-pill:hover {
    border-color: #0F1E4D;
    background: #f8fafc;
    transform: translateY(-1px);
  }

  #gtms-step1-page .s1-gem-icon {
    color: #64748b;
    font-size: 0.92rem;
    width: 18px;
    margin-right: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    line-height: 1;
    flex-shrink: 0;
    transition: color 0.18s ease;
  }

  #gtms-step1-page .s1-mineral-name {
    font-size: 0.84rem;
    font-weight: 600;
    line-height: 1;
  }

  #gtms-step1-page .s1-check-badge {
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: #f1f5f9;
    color: transparent;
    border: 1px solid #cbd5e1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    transition: all 0.18s ease;
    flex-shrink: 0;
    margin-left: 4px;
  }

  #gtms-step1-page .btn-check:checked + .s1-mineral-pill {
    background-color: #0F1E4D !important;
    border-color: #0F1E4D !important;
    color: #ffffff !important;
    box-shadow: 0 3px 8px rgba(15, 30, 77, 0.20);
  }

  #gtms-step1-page .btn-check:checked + .s1-mineral-pill .s1-gem-icon {
    color: #fbbf24 !important;
  }

  #gtms-step1-page .btn-check:checked + .s1-mineral-pill .s1-check-badge {
    background-color: #ffffff !important;
    color: #0F1E4D !important;
    border-color: #ffffff !important;
  }

  #gtms-step1-page .s1-other-box {
    background: #f8fafc;
    border: 1.5px dashed #93c5fd;
    padding: 12px 14px;
    border-radius: 8px;
  }

  /* DISTRICT JURISDICTION ROWS - LIGHT (same look as Step 6 personnel block) */
  #gtms-step1-page .s1-parcel-card {
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    overflow: hidden;
    background: #ffffff;
  }
  #gtms-step1-page .s1-parcel-head {
    background: #f8fafc;
    border-bottom: 1.5px solid #e2e8f0;
    padding: 10px 14px;
  }
  #gtms-step1-page .s1-parcel-title { font-size: 0.88rem; color: #1e293b; }
  #gtms-step1-page .s1-parcel-sub {
    font-size: 0.76rem;
    color: #64748b;
    padding: 8px 14px 0;
  }
  #gtms-step1-page .s1-parcel-counter {
    background: #e2e8f0;
    color: #475569;
    font-weight: 600;
    font-size: 0.74rem;
    padding: 4px 10px;
  }
  #gtms-step1-page .s1-btn-add-parcel {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    color: #ffffff;
    border: none;
    font-weight: 600;
    font-size: 0.80rem;
    padding: 6px 14px;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.18);
    transition: all 0.2s ease;
  }
  #gtms-step1-page .s1-btn-add-parcel:hover {
    background: linear-gradient(135deg, #0a1435 0%, #172e6e 100%);
    color: #ffffff;
    transform: translateY(-1px);
  }
  #gtms-step1-page .s1-parcel-row {
    padding: 12px 14px 14px;
    border-bottom: 1px solid #f1f5f9;
  }
  #gtms-step1-page .s1-parcel-row:last-child { border-bottom: none; }
  #gtms-step1-page .s1-row-index {
    width: 26px;
    height: 26px;
    border-radius: 7px;
    background: #f1f5f9;
    color: #475569;
    font-weight: 700;
    font-size: 0.76rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
  }
  #gtms-step1-page .s1-row-caption { font-size: 0.76rem; font-weight: 600; color: #64748b; }
  /* District Jurisdiction items (Applicant & Business Profile) */
  #gtms-step1-page .s1-district-no { font-weight: 700; min-width: 38px; justify-content: center; }
  /* Lease Period: "Years" box at the right end of the field */
  #gtms-step1-page .lz-group .lz-addon.s1-years-addon {
    width: auto;
    padding: 0 16px;
    font-size: 0.85rem;
    font-weight: 600;
    border-right: 1.5px solid var(--lz-border-strong) !important;
    border-left: none !important;
    border-radius: 0 10px 10px 0;
  }
  #gtms-step1-page .lz-group #field_lease_period_years { border-right: none !important; border-radius: 0 !important; -moz-appearance: textfield; }
  #gtms-step1-page #field_lease_period_years::-webkit-outer-spin-button,
  #gtms-step1-page #field_lease_period_years::-webkit-inner-spin-button { -webkit-appearance: none; margin: 0; }
  #gtms-step1-page .s1-btn-remove-district {
    border: 1.5px solid #fecdd3;
    background: #fff1f2;
    color: #e11d48;
    padding: 0 12px;
    font-size: 0.80rem;
  }
  #gtms-step1-page .s1-btn-remove-district:hover { background: #e11d48; color: #ffffff; border-color: #e11d48; }
  /* Site Details editor (Summernote Lite) */
  #gtms-step1-page .note-editor.note-frame { border: 1.5px solid #e2e8f0; border-radius: 10px; overflow: hidden; margin-bottom: 0; }
  #gtms-step1-page .note-editor.note-frame.s1-note-invalid { border-color: #dc3545; }
  #gtms-step1-page .note-editor .note-toolbar { background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
  #gtms-step1-page .note-editor .note-editable { background: #ffffff; color: #1e293b; font-size: 0.86rem; line-height: 1.55; }
  #gtms-step1-page .note-editor .note-placeholder { font-size: 0.86rem; }
  body[data-theme-version="dark"] #gtms-step1-page .note-editor.note-frame { border-color: #2e3236; }
  body[data-theme-version="dark"] #gtms-step1-page .note-editor .note-toolbar { background: #1f2225; border-color: #2e3236; }
  body[data-theme-version="dark"] #gtms-step1-page .note-editor .note-editable { background: #17191b; color: #e2e8f0; }
  #gtms-step1-page .s1-btn-remove-row {
    width: 30px;
    height: 30px;
    padding: 0;
    border-radius: 8px;
    border: 1.5px solid #fecdd3;
    background: #fff1f2;
    color: #e11d48;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.80rem;
    transition: all 0.15s ease;
  }
  #gtms-step1-page .s1-btn-remove-row:hover {
    background: #e11d48;
    border-color: #e11d48;
    color: #ffffff;
  }

  /* NOTICE CARD - LIGHT */

#gtms-step1-page .s1-code {
    background: #dbeafe;
    color: #1e40af;
    padding: 1px 5px;
    border-radius: 4px;
    font-size: 0.78rem;
  }

  /* ACTIONS - LIGHT */

#gtms-step1-page .field-autofilled {
    background-color: #f0fdf4 !important;
    border-color: #86efac !important;
    transition: all 0.4s ease;
  }

  /* ==========================================================================
     DARK MODE STYLES (Strictly Scoped to body[data-theme-version="dark"] #gtms-step1-page)
     ========================================================================== */

/* LOOKUP CARD - DARK */
  body[data-theme-version="dark"] #gtms-step1-page .s1-lookup-card {
    background: #181c26 !important;
    border-color: #2a3d66 !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-lookup-label {
    color: #93c5fd !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-lookup-desc {
    color: #94a3b8 !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-lookup-input-group .s1-lookup-addon {
    background-color: #161717 !important;
    border-color: #374151 !important;
    color: #93c5fd !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-lookup-input-group .s1-lookup-field {
    background-color: #161717 !important;
    border-color: #374151 !important;
    color: #f8fafc !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-btn-fetch {
    background-color: #2563eb !important;
    border-color: #2563eb !important;
    color: #ffffff !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-btn-fetch:hover {
    background-color: #1d4ed8 !important;
    border-color: #1d4ed8 !important;
  }

  /* SECTION PANELS - DARK */

/* INPUTS & ADDONS - DARK */

/* MINERAL PILLS - DARK */
  body[data-theme-version="dark"] #gtms-step1-page .s1-multi-badge {
    background-color: #1e293b !important;
    color: #60a5fa !important;
    border-color: #2563eb !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-mineral-pill {
    background: #161717 !important;
    border-color: #374151 !important;
    color: #e2e8f0 !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-mineral-pill:hover {
    border-color: #60a5fa !important;
    background: #1e2433 !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-gem-icon {
    color: #94a3b8 !important;
    width: 18px !important;
    margin-right: 8px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-check-badge {
    background: #262930 !important;
    border-color: #374151 !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .btn-check:checked + .s1-mineral-pill {
    background-color: #2563eb !important;
    border-color: #60a5fa !important;
    color: #ffffff !important;
    box-shadow: 0 3px 10px rgba(37, 99, 235, 0.35) !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .btn-check:checked + .s1-mineral-pill .s1-gem-icon {
    color: #fef08a !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .btn-check:checked + .s1-mineral-pill .s1-check-badge {
    background-color: #ffffff !important;
    color: #2563eb !important;
    border-color: #ffffff !important;
  }

  body[data-theme-version="dark"] #gtms-step1-page .s1-other-box {
    background: #161717 !important;
    border-color: #2563eb !important;
  }

  /* DISTRICT JURISDICTION ROWS - DARK */
  body[data-theme-version="dark"] #gtms-step1-page .s1-parcel-card {
    background: #1a1b1d !important;
    border-color: #2e3440 !important;
  }
  body[data-theme-version="dark"] #gtms-step1-page .s1-parcel-head {
    background: #212327 !important;
    border-bottom-color: #2e3440 !important;
  }
  body[data-theme-version="dark"] #gtms-step1-page .s1-parcel-title { color: #f1f5f9 !important; }
  body[data-theme-version="dark"] #gtms-step1-page .s1-parcel-sub,
  body[data-theme-version="dark"] #gtms-step1-page .s1-row-caption { color: #94a3b8 !important; }
  body[data-theme-version="dark"] #gtms-step1-page .s1-parcel-counter {
    background: #25282a !important;
    color: #cbd5e1 !important;
  }
  body[data-theme-version="dark"] #gtms-step1-page .s1-btn-add-parcel {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 100%) !important;
    color: #ffffff !important;
  }
  body[data-theme-version="dark"] #gtms-step1-page .s1-parcel-row { border-bottom-color: #25282a !important; }
  body[data-theme-version="dark"] #gtms-step1-page .s1-row-index {
    background: #25282a !important;
    border-color: #3b4252 !important;
    color: #cbd5e1 !important;
  }
  body[data-theme-version="dark"] #gtms-step1-page .s1-btn-remove-row {
    background: rgba(244, 63, 94, 0.12) !important;
    border-color: rgba(244, 63, 94, 0.35) !important;
    color: #fb7185 !important;
  }
  body[data-theme-version="dark"] #gtms-step1-page .s1-btn-remove-row:hover {
    background: #e11d48 !important;
    border-color: #e11d48 !important;
    color: #ffffff !important;
  }

  /* NOTICE CARD - DARK */

body[data-theme-version="dark"] #gtms-step1-page .s1-code {
    background: #1e293b !important;
    color: #93c5fd !important;
  }

  /* BUTTONS - DARK */

body[data-theme-version="dark"] #gtms-step1-page .field-autofilled {
    background-color: #064e3b !important;
    border-color: #059669 !important;
    color: #ffffff !important;
  }
</style>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script>
$(document).ready(function() {
  // ── Site Details: rich-text box (Summernote Lite) ──
  var $site = $('#field_site_details');
  var siteEditorOn = !!$.fn.summernote;
  if (siteEditorOn) {
    $site.summernote({
      placeholder: 'Taluk, village, survey number, patta number, land type, extent ...',
      height: 200,
      disableDragAndDrop: true,
      toolbar: [
        ['style', ['bold', 'italic', 'underline', 'clear']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['table', ['table']],
        ['misc', ['undo', 'redo']]
      ],
      callbacks: {
        onChange: function() { setSiteError(''); }
      }
    });
  }
  function siteHtml() {
    return siteEditorOn ? $site.summernote('code') : $site.val();
  }
  function siteIsBlank(html) {
    return (new DOMParser().parseFromString(html || '', 'text/html').body.textContent || '').replace(/\u00a0/g, ' ').trim() === '';
  }
  function setSiteError(msg) {
    $('.site_details_error').text(msg || '');
    $site.next('.note-editor').toggleClass('s1-note-invalid', !!msg);
  }
  // Copy the editor into the textarea before the form is sent; false when empty
  function syncSiteDetails() {
    var html = siteHtml();
    if (siteIsBlank(html)) {
      $site.val('');
      setSiteError('Site Details is required.');
      return false;
    }
    $site.val(html);
    setSiteError('');
    return true;
  }
  // Server-side error for Site Details: outline the editor too
  new MutationObserver(function() {
    $site.next('.note-editor').toggleClass('s1-note-invalid', $.trim($('.site_details_error').text()) !== '');
  }).observe(document.querySelector('.site_details_error'), { childList: true, characterData: true, subtree: true });
  function focusSiteDetails() {
    var target = $site.next('.note-editor').length ? $site.next('.note-editor') : $site;
    $('html, body').animate({ scrollTop: target.offset().top - 120 }, 300);
    if (siteEditorOn) $site.summernote('focus');
  }

  // ── District Jurisdiction: Add / Remove districts ──
  var parcelRowsBox = document.getElementById('parcel_rows');
  var parcelTpl = document.getElementById('parcel_row_template');
  var parcelFields = ['district_id'];

  function renumberParcels() {
    var rows = parcelRowsBox.querySelectorAll('.s1-district-item');
    rows.forEach(function(row, i) {
      var no = row.querySelector('.s1-district-no');
      no.textContent = i + 1;
      no.title = i === 0 ? 'Main district' : 'Additional district';
      parcelFields.forEach(function(f) {
        var el = row.querySelector('[data-field="' + f + '"]');
        if (el) el.name = 'parcels[' + i + '][' + f + ']';
      });
    });
    var n = rows.length;
    $('#parcel_count_badge').text(n + ' ' + (n === 1 ? 'district' : 'districts'));
  }

  function addParcelRow(data, focus) {
    data = data || {};
    var frag = parcelTpl.content.cloneNode(true);
    var row = frag.querySelector('.s1-district-item');
    parcelFields.forEach(function(f) {
      var el = row.querySelector('[data-field="' + f + '"]');
      if (el && data[f] !== undefined && data[f] !== null) el.value = String(data[f]);
    });
    parcelRowsBox.appendChild(row);
    renumberParcels();
    if (window.GTMSValidate) GTMSValidate.prepare(row);
    if (focus) row.querySelector('.p-district').focus();
    return row;
  }

  var initialParcels = @json(array_values($parcelRows ?? []));
  if (Array.isArray(initialParcels) && initialParcels.length) {
    initialParcels.forEach(function(p) { addParcelRow(p, false); });
  } else {
    addParcelRow({}, false);
  }

  $('#btn_add_parcel').on('click', function() { addParcelRow({}, true); });

  $(parcelRowsBox).on('click', '.btn-remove-parcel', function() {
    var row = this.closest('.s1-district-item');
    if (parcelRowsBox.querySelectorAll('.s1-district-item').length <= 1) {
      // Keep one row: clear it instead
      row.querySelectorAll('input, select').forEach(function(el) {
        el.value = '';
        el.classList.remove('is-invalid', 'is-valid');
      });
      row.querySelectorAll('.gt-v-error').forEach(function(b) { b.textContent = ''; });
      if (typeof toastr !== 'undefined') toastr.info('Cleared the district. At least one district is needed.');
      return;
    }
    row.remove();
    renumberParcels();
  });

  // Handle mineral checkbox change & Other toggle
  function handleMineralChange() {
    var hasOther = false;
    $('.mineral-checkbox:checked').each(function() {
      if ($(this).data('is-other') == 1 || $(this).data('name').toLowerCase().indexOf('other') !== -1) {
        hasOther = true;
      }
    });

    if (hasOther) {
      $('#other_mineral_box').slideDown(200);
      $('#field_other_mineral_name').focus();
    } else {
      $('#other_mineral_box').slideUp(200);
    }
  }

  $(document).on('change', '.mineral-checkbox', handleMineralChange);

  function performMimasLookup() {
    var mimasNo = $('#mimas_search_input').val().trim();
    if (!mimasNo) {
      $('#mimas_feedback_box').html(
        '<div class="alert alert-warning py-2 px-3 mb-0 small rounded-3 d-flex align-items-center gap-2">' +
          '<i class="bi bi-exclamation-triangle-fill text-warning"></i>' +
          '<span>Please enter or select a Customer Unique ID first.</span>' +
        '</div>'
      ).slideDown(200);
      return;
    }

    $('#btn_lookup_mimas').prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Searching...');
    $('#mimas_feedback_box').hide();

    $.ajax({
      url: '/customers/lookup-mimas?q=' + encodeURIComponent(mimasNo),
      type: 'GET',
      dataType: 'json',
      success: function(res) {
        $('#btn_lookup_mimas').prop('disabled', false).html('<i class="bi bi-arrow-repeat me-1.5"></i> Fetch Details');
        if (res.status === 1 && res.data) {
          var c = res.data;
          // Populate form fields
          $('#field_customer_id').val(c.id);
          $('#field_mimas_no').val(c.mimas_no);
          $('#field_client_name').val(c.customer_name);
          $('#field_secondary_contact_person').val(c.secondary_contact_person || '');
          $('#field_company_name').val(c.company_name);
          $('#field_mobile_num').val(c.mobile_num);
          $('#field_secondary_mobile_num').val(c.secondary_mobile_num || '');
          $('#field_email').val(c.email || '');
          $('#field_pan').val(c.pan);
          $('#field_aadhaar_no').val(c.aadhaar_no || '');
          $('#field_gstin').val(c.gstin || '');
          $('#field_area').val(c.area || '');
          $('#field_address').val(c.address || '');

          if (c.district_id) {
            var firstDistrict = parcelRowsBox.querySelector('.s1-district-item .p-district');
            if (firstDistrict && !firstDistrict.value) {
              firstDistrict.value = c.district_id;
              firstDistrict.classList.add('field-autofilled');
              setTimeout(function() { firstDistrict.classList.remove('field-autofilled'); }, 3000);
            }
          }
          if (c.applicant_type_id) {
            $('#field_applicant_type_id').val(c.applicant_type_id);
          }
          if (c.mineral_id) {
            $('.mineral-checkbox').prop('checked', false);
            var cb = $('#mineral_' + c.mineral_id);
            if (cb.length) {
              cb.prop('checked', true);
            }
            handleMineralChange();
          }

          // Visual cue on all autofilled fields
          $('.auto-filled-field').addClass('field-autofilled');
          setTimeout(function() {
            $('.auto-filled-field').removeClass('field-autofilled');
          }, 3000);

          // Success feedback card
          $('#mimas_feedback_box').html(
            '<div class="alert alert-success  mt-2 py-2 px-3 mb-0 small rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2 shadow-sm">' +
              '<div class="d-flex align-items-center gap-2">' +
                '<i class="bi bi-check-circle-fill text-success"></i>' +
                '<span><strong>Customer Profile Loaded:</strong> ' + (c.company_name || c.customer_name) +
                ' &bull; <span class="text-muted">' + (c.district_name || 'District N/A') + '</span>' +
                ' &bull; <span class="badge bg-success-subtle text-success border border-success ms-1">ID: ' + c.mimas_no + '</span></span>' +
              '</div>' +
              '<span class="badge bg-success text-white">All details populated</span>' +
            '</div>'
          ).slideDown(200);

          if (typeof toastr !== 'undefined') {
            toastr.success('Customer details populated from Customer Unique ID #' + c.mimas_no);
          }
        }
      },
      error: function(xhr) {
        $('#btn_lookup_mimas').prop('disabled', false).html('<i class="bi bi-arrow-repeat me-1.5"></i> Fetch Details');
        var msg = 'No registered customer found matching Customer Unique ID: "' + mimasNo + '".';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          msg = xhr.responseJSON.message;
        }
        $('#mimas_feedback_box').html(
          '<div class="alert alert-danger py-2 px-3 mb-0 small rounded-3 d-flex align-items-center gap-2">' +
            '<i class="bi bi-x-circle-fill text-danger"></i>' +
            '<span>' + msg + ' Please verify the number or enter details manually.</span>' +
          '</div>'
        ).slideDown(200);

        if (typeof toastr !== 'undefined') {
          toastr.error(msg);
        }
      }
    });
  }

  // Trigger on button click
  $('#btn_lookup_mimas').on('click', performMimasLookup);

  // Trigger on Enter key in search box
  $('#mimas_search_input').on('keydown', function(e) {
    if (e.key === 'Enter') {
      e.preventDefault();
      performMimasLookup();
    }
  });

  // Trigger on selection change from datalist
  $('#mimas_search_input').on('change', function() {
    var val = $(this).val().trim();
    if (val.length >= 3) {
      performMimasLookup();
    }
  });

  // Auto-convert / mask Aadhaar input: 987654321001 -> 9876-5432-1001
  function maskAadhaar(value) {
    if (!value) return '';
    var digits = value.replace(/\D/g, '').substring(0, 12);
    var parts = [];
    for (var i = 0; i < digits.length; i += 4) {
      parts.push(digits.substring(i, i + 4));
    }
    return parts.join('-');
  }

  $(document).on('input paste keyup', '#field_aadhaar_no, .aadhaar-format', function() {
    var input = this;
    var current = $(input).val();
    var formatted = maskAadhaar(current);
    if (current !== formatted) {
      $(input).val(formatted);
    }
  });

  // Validate mineral selection helper
  function validateMinerals() {
    if ($('.mineral-checkbox:checked').length === 0) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: 'Mineral Type Required',
          text: 'Please select at least one Mineral Type.',
          confirmButtonColor: '#0F1E4D'
        });
      } else if (typeof toastr !== 'undefined') {
        toastr.error('Please select at least one Mineral Type.');
      } else {
        alert('Please select at least one Mineral Type.');
      }
      $('html, body').animate({ scrollTop: $('#minerals_selection_grid').offset().top - 100 }, 300);
      return false;
    }

    var isOtherSelected = false;
    $('.mineral-checkbox:checked').each(function() {
      if ($(this).data('is-other') == 1 || $(this).data('name').toLowerCase().indexOf('other') !== -1) {
        isOtherSelected = true;
      }
    });

    if (isOtherSelected && !$('#field_other_mineral_name').val().trim()) {
      if (typeof Swal !== 'undefined') {
        Swal.fire({
          icon: 'warning',
          title: 'Other Mineral Name Required',
          text: 'Please specify the Other Mineral Name.',
          confirmButtonColor: '#0F1E4D'
        });
      } else if (typeof toastr !== 'undefined') {
        toastr.error('Please specify the Other Mineral Name.');
      } else {
        alert('Please specify the Other Mineral Name.');
      }
      $('#field_other_mineral_name').focus();
      return false;
    }

    return true;
  }

  // Save & Continue Later via AJAX (exit = 1)
  $('#btn_save_later_step1').on('click', function() {
    var form = document.getElementById('step1_form');
    // Field rules (gtms-validate.js): errors appear under each field, no popup
    if (form && window.GTMSValidate && !GTMSValidate.validateForm(form)) {
      syncSiteDetails();
      return;
    }
    if (form && !window.GTMSValidate && !form.checkValidity()) {
      form.reportValidity();
      return;
    }
    if (!syncSiteDetails()) {
      focusSiteDetails();
      return;
    }
    if (!validateMinerals()) {
      return;
    }
    var btn = $(this);
    var mimasSearch = $('#mimas_search_input').val().trim();
    if (mimasSearch && !$('#field_mimas_no').val()) {
      $('#field_mimas_no').val(mimasSearch);
    }
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving Draft...');
    
    var formData = $('#step1_form').serialize() + '&exit=1';
    $.ajax({
      url: '{{ route("step1.save") }}',
      type: 'POST',
      data: formData,
      headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
      success: function(res) {
        if (typeof toastr !== 'undefined') {
          toastr.success('Draft saved successfully.');
        }
        window.location.href = res.redirect || '/application';
      },
      error: function(xhr) {
        btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i> Save &amp; Continue Later');
        var json = xhr.responseJSON || {};
        var draftForm = document.getElementById('step1_form');
        // Field errors (422): under each field, no popup
        if (json.errors && window.GTMSValidate && draftForm && GTMSValidate.showErrors(draftForm, json.errors)) {
          return;
        }
        var msg;
        if (json.errors) {
          msg = Object.values(json.errors).flat().join('<br>');
        } else if (json.message && xhr.status !== 500) {
          msg = $('<div>').text(json.message).html();
        } else if (xhr.status === 419) {
          msg = 'Your session expired. Please refresh the page and try again.';
        } else {
          msg = 'The server could not save the draft (error ' + (xhr.status || 'network') + '). Your entries are still on the page. Please try again or contact the administrator.';
        }
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Could not save draft',
            html: msg,
            confirmButtonColor: '#0F1E4D'
          });
        } else if (typeof toastr !== 'undefined') {
          toastr.error(msg);
        } else {
          alert(msg.replace(/<br>/g, '\n'));
        }
      }
    });
  });

  // Save Step 1 via AJAX
  $('#btn_save_step1').on('click', function() {
    var form = document.getElementById('step1_form');
    // Field rules (gtms-validate.js): errors appear under each field, no popup
    if (form && window.GTMSValidate && !GTMSValidate.validateForm(form)) {
      syncSiteDetails();
      return;
    }
    if (form && !window.GTMSValidate && !form.checkValidity()) {
      form.reportValidity();
      return;
    }
    if (!syncSiteDetails()) {
      focusSiteDetails();
      return;
    }
    if (!validateMinerals()) {
      return;
    }
    var btn = $(this);
    var mimasSearch = $('#mimas_search_input').val().trim();
    if (mimasSearch && !$('#field_mimas_no').val()) {
      $('#field_mimas_no').val(mimasSearch);
    }
    btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');
    
    $.ajax({
      url: '{{ route("step1.save") }}',
      type: 'POST',
      data: $('#step1_form').serialize(),
      headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
      success: function(res) {
        if (res.status === 1) {
          window.location.href = res.redirect || '/step2';
        }
      },
      error: function(xhr) {
        btn.prop('disabled', false).html('<span>Save &amp; Continue</span> <i class="bi bi-arrow-right ms-1"></i>');
        var json = xhr.responseJSON || {};

        // Field errors (422): show each one under its own field, no popup
        if (json.errors && window.GTMSValidate && GTMSValidate.showErrors(form, json.errors)) {
          return;
        }

        // Anything else is not a form mistake: say what actually happened
        var title = 'Could not save';
        var msg;
        if (json.errors) {
          msg = Object.values(json.errors).flat().join('<br>');
        } else if (json.message && xhr.status !== 500) {
          msg = $('<div>').text(json.message).html();
        } else if (xhr.status === 419) {
          msg = 'Your session expired. Please refresh the page and try again.';
        } else {
          msg = 'The server could not save this step (error ' + (xhr.status || 'network') + '). Your entries are still on the page. Please try again or contact the administrator.';
        }
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: title,
            html: msg,
            confirmButtonColor: '#0F1E4D'
          });
        } else if (typeof toastr !== 'undefined') {
          toastr.error(msg);
        } else {
          alert(msg.replace(/<br>/g, '\n'));
        }
      }
    });
  });
});
</script>
@endsection
