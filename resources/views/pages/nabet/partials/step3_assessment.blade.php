{{-- STEP 3: ASSESSMENT PROCESS (RA & SA RECORDS) --}}
<div class="nabet-step-pane" id="nabet-step-3" data-step="3">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-clipboard2-pulse-fill"></i> Step 3 of 10 &bull; Assessment Process</div>
        <h4 class="lz-title mt-1">Assessment Process &mdash; RA or SA Records</h4>
        <div class="lz-subtitle">Select either Re-Accreditation (RA) or Surveillance Assessment (SA), add the serial record(s), and mark the active record to continue.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-award me-1"></i><span class="js-selected-category-text">QCI–NABET EIA Consultant Organization</span>
      </span>
    </div>

    {{-- Selected Assessment Record Banner --}}
    <div class="alert alert-light border rounded-3 d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4" style="background: #eff6ff; border-color: #bfdbfe !important;">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-check2-circle text-primary fs-5"></i>
        <div>
          <div class="small text-dark text-uppercase fw-semibold" style="font-size: 0.68rem;">Active Selected Assessment Record</div>
          <div class="fw-bold text-dark" id="nabet_selected_assessment_label">RA Record #1 (Serial: 1)</div>
        </div>
      </div>
      <span class="badge bg-primary text-white rounded-pill px-3 py-1" id="nabet_selected_assessment_badge">Type: RA</span>
    </div>

    {{-- Assessment Track Switcher: Choose Either RA OR SA --}}
    <div class="p-3 rounded-3 border bg-light mb-4">
      <div class="small fw-bold text-uppercase text-muted mb-2" style="font-size: 0.72rem; letter-spacing: 0.04em;">
        Select Assessment Track (Choose Either One) <span class="text-danger">*</span>
      </div>
      <div class="row g-2" id="nabet_assess_track_selector">
        <div class="col-md-6">
          <label class="d-flex align-items-center gap-3 p-3 rounded-3 border bg-white nabet-track-option active" data-track="RA" style="cursor:pointer;">
            <input type="radio" name="nabet_assess_track" value="RA" class="form-check-input mt-0" checked>
            <div>
              <div class="fw-bold text-dark"><span class="badge bg-primary me-1">3.1</span> RA Records</div>
              <div class="small text-muted" style="font-size: 0.75rem;">Re-Accreditation Assessment serial entries</div>
            </div>
          </label>
        </div>
        <div class="col-md-6">
          <label class="d-flex align-items-center gap-3 p-3 rounded-3 border bg-white nabet-track-option" data-track="SA" style="cursor:pointer;">
            <input type="radio" name="nabet_assess_track" value="SA" class="form-check-input mt-0">
            <div>
              <div class="fw-bold text-dark"><span class="badge bg-success me-1">3.2</span> SA Records</div>
              <div class="small text-muted" style="font-size: 0.75rem;">Surveillance Assessment serial entries</div>
            </div>
          </label>
        </div>
      </div>
    </div>

    <div class="row g-4">
      {{-- SECTION 1: RA RECORDS --}}
      <div class="col-12" id="nabet_panel_ra">
        <div class="nabet-assess-card">
          <div class="nabet-assess-head">
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-primary rounded-2 px-2 py-1">3.1</span>
              <div>
                <div class="fw-bold text-dark">RA Records</div>
                <div class="small text-dark" style="font-size: 0.74rem;">Re-Accreditation Assessment serial entries</div>
              </div>
            </div>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" id="ra_count_badge">2 Records</span>
          </div>

          <div class="nabet-assess-body">
            <div class="mb-3">
              <label class="lz-label" for="input_ra_number">RA Serial Number <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-light fw-bold text-primary">RA-</span>
                <input type="number" min="1" max="9999" step="1" class="form-control lz-input" id="input_ra_number" placeholder="Enter serial number (e.g. 3)">
                <button type="button" class="btn btn-navy px-3" id="btn_add_ra_record">
                  <i class="bi bi-plus-circle me-1"></i>Add RA Record
                </button>
              </div>
              <div class="invalid-feedback d-block d-none" id="ra_input_error"></div>
            </div>

            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">Select</th>
                    <th>Serial Entry</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 96px;">Actions</th>
                  </tr>
                </thead>
                <tbody id="ra_records_tbody">
                  {{-- Rendered dynamically by nabet-ui.js --}}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      {{-- SECTION 2: SA RECORDS --}}
      <div class="col-12 d-none" id="nabet_panel_sa">
        <div class="nabet-assess-card">
          <div class="nabet-assess-head">
            <div class="d-flex align-items-center gap-2">
              <span class="badge bg-success rounded-2 px-2 py-1">3.2</span>
              <div>
                <div class="fw-bold text-dark">SA Records</div>
                <div class="small text-dark" style="font-size: 0.74rem;">Surveillance Assessment serial entries</div>
              </div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" id="sa_count_badge">2 Records</span>
          </div>

          <div class="nabet-assess-body">
            <div class="mb-3">
              <label class="lz-label" for="input_sa_number">SA Serial Number <span class="text-danger">*</span></label>
              <div class="input-group">
                <span class="input-group-text bg-light fw-bold text-success">SA-</span>
                <input type="number" min="1" max="9999" step="1" class="form-control lz-input" id="input_sa_number" placeholder="Enter serial number (e.g. 3)">
                <button type="button" class="btn btn-success px-3 fw-semibold" id="btn_add_sa_record">
                  <i class="bi bi-plus-circle me-1"></i>Add SA Record
                </button>
              </div>
              <div class="invalid-feedback d-block d-none" id="sa_input_error"></div>
            </div>

            <div class="table-responsive">
              <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th style="width: 44px;">Select</th>
                    <th>Serial Entry</th>
                    <th>Status</th>
                    <th class="text-end" style="width: 96px;">Actions</th>
                  </tr>
                </thead>
                <tbody id="sa_records_tbody">
                  {{-- Rendered dynamically by nabet-ui.js --}}
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="2">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="4">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
