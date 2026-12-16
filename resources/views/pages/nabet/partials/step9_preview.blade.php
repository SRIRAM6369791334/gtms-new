{{-- STEP 10: FINAL PREVIEW (ALL 9 PREVIOUS STEPS — FOLLOWING GTMS LEASE STEP 8 PATTERN) --}}
<div class="nabet-step-pane" id="nabet-step-10" data-step="10">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-clipboard2-check-fill"></i> Step 10 of 10 &bull; Final Preview &amp; Submission</div>
        <h4 class="lz-title mt-1">Application Final Preview</h4>
        <div class="lz-subtitle">Review all details captured across Steps 1 to 9. Use the Edit buttons to jump directly to any step before final submission.</div>
      </div>
      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-shield-check me-1"></i>Pre-Submission Review
      </span>
    </div>

    {{-- Executive Audit & Readiness Banner (Lease Step 8 Parity) --}}
    <div class="nabet-readiness-banner">
      <div class="d-flex align-items-center gap-3">
        <div class="p-2 rounded-3" style="background:rgba(255,255,255,0.16); font-size:1.4rem;">
          <i class="bi bi-patch-check-fill"></i>
        </div>
        <div>
          <div class="fw-bold" style="font-size:0.96rem;">NABET Accreditation Dossier &mdash; Pre-Submission Verification</div>
          <div class="small" style="color:rgba(255,255,255,0.78);">All 9 prior stages assembled. Inspect each section below or click any Edit button to adjust before final submission.</div>
        </div>
      </div>
      <span class="badge bg-success text-white rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-shield-lock-fill me-1"></i>Ready for Final Submit
      </span>
    </div>

    {{-- 4-Bento Executive Summary Overview --}}
    <div class="row g-3 mb-4">
      <div class="col-sm-6 col-xl-3">
        <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
          <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Selected Category</div>
          <div class="fw-bold text-primary mt-1 text-truncate" id="prev_kpi_category">QCI–NABET EIA Consultant Organization</div>
          <div class="small text-dark mt-1" id="prev_kpi_org">GTMS Consultancy</div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-3">
        <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
          <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Assessment Records</div>
          <div class="fw-bold text-dark mt-1" id="prev_kpi_assess">RA: 2 &bull; SA: 2</div>
          <div class="small text-primary mt-1" id="prev_kpi_active_assess">Active: RA-1</div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-3">
        <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
          <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Total Documents</div>
          <div class="fw-bold text-success mt-1" id="prev_kpi_docs">0 Files Attached</div>
          <div class="small text-dark mt-1" id="prev_kpi_repo_folders">0 / 50 Repo Folders</div>
        </div>
      </div>
      <div class="col-sm-6 col-xl-3">
        <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
          <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">NC &amp; Payment Status</div>
          <div class="fw-bold text-warning mt-1" id="prev_kpi_payment">Pending</div>
          <div class="small text-dark mt-1" id="prev_kpi_nc">3 NC Threads</div>
        </div>
      </div>
    </div>

    {{-- Live Readiness / Missing Items Alert --}}
    <div id="step9_missing_alert" class="alert alert-warning border-warning-subtle d-none align-items-center gap-2 rounded-3 mb-3 small">
      <i class="bi bi-exclamation-triangle-fill fs-5 text-warning"></i>
      <div id="step9_missing_text"></div>
    </div>

    {{-- Structured Preview Panels for Steps 1–9 (Rendered Dynamically by nabet-ui.js) --}}
    <div id="step9_preview_sections"></div>

    {{-- Pre-Submission Declaration (Lease Step 8 Parity) --}}
    <div class="nabet-declaration-box">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" id="nabet_declaration_check">
        <label class="form-check-label small fw-semibold text-dark" for="nabet_declaration_check">
          I confirm that the selected NABET category, organization profile, RA/SA assessment records, application documents, NC replies, and organizational repository folders have been reviewed for accuracy prior to submission.
        </label>
      </div>
    </div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="9">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-success px-4 py-2 fw-bold shadow-sm" id="btn_nabet_final_submit" disabled>
        <i class="bi bi-check2-circle me-1"></i> Final Submit Application
      </button>
    </div>
  </div>
</div>
