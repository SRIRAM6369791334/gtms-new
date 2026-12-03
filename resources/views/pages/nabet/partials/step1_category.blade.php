{{-- STEP 1: CATEGORY SELECTION --}}
<div class="nabet-step-pane active" id="nabet-step-1" data-step="1">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-award-fill"></i> Step 1 of 9 &bull; Accreditation Category</div>
        <h4 class="lz-title mt-1">Select NABET Application Category</h4>
        <div class="lz-subtitle">Choose the applicable accreditation scheme. Your selected category will remain pinned across all nine steps of the workflow.</div>
      </div>
      <span class="lz-time"><i class="bi bi-clock-history me-1"></i>Est. ~1 min</span>
    </div>

    <div class="lz-section mb-3">
      <div class="lz-section-head d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <span class="fw-bold text-dark"><i class="bi bi-diagram-3-fill text-primary me-2"></i>Accreditation Scheme Selection <span class="text-danger">*</span></span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1">2 Categories Available</span>
      </div>

      <div class="row g-3">
        {{-- Category 1 --}}
        <div class="col-md-6">
          <div class="nabet-cat-card selected" data-category="QCI–NABET EIA Consultant Organization" data-category-code="EIA" data-category-sub="QCI–NABET Scheme, Version 3" role="button" tabindex="0">
            <div class="nabet-cat-check"><i class="bi bi-check-lg"></i></div>
            <div class="nabet-cat-icon nabet-cat-icon-eia"><i class="bi bi-buildings-fill"></i></div>
            <span class="nabet-cat-badge">Category 1 &bull; Scheme, Version 3</span>
            <h5 class="nabet-cat-title">QCI–NABET EIA Consultant Organization</h5>
            <p class="nabet-cat-desc">Accreditation for Environmental Impact Assessment (EIA) Consultant Organizations covering In-House &amp; Empaneled experts, RA/SA assessments, and QMS documentation.</p>
            <ul class="nabet-cat-features">
              <li><i class="bi bi-check-circle-fill"></i> Full 50-Folder Organizational Document Repository</li>
              <li><i class="bi bi-check-circle-fill"></i> RA &amp; SA Assessment Records &amp; NC Tracking</li>
              <li><i class="bi bi-check-circle-fill"></i> IH / Empaneled Resumes, Field Photos &amp; Log Data</li>
            </ul>
          </div>
        </div>

        {{-- Category 2 --}}
        <div class="col-md-6">
          <div class="nabet-cat-card" data-category="AEA Category" data-category-code="AEA" data-category-sub="Accredited Environmental Auditor / AEA Workflow" role="button" tabindex="0">
            <div class="nabet-cat-check"><i class="bi bi-check-lg"></i></div>
            <div class="nabet-cat-icon nabet-cat-icon-aea"><i class="bi bi-patch-check-fill"></i></div>
            <span class="nabet-cat-badge">Category 2 &bull; AEA Track</span>
            <h5 class="nabet-cat-title">AEA Category</h5>
            <p class="nabet-cat-desc">Dedicated accreditation workflow under the AEA Category with organization profile, assessment records, document submission, NC replies, and final certification.</p>
            <ul class="nabet-cat-features">
              <li><i class="bi bi-check-circle-fill"></i> Structured AEA Profile &amp; Assessment Tracking</li>
              <li><i class="bi bi-check-circle-fill"></i> Multi-Attachment Digital Document Submission</li>
              <li><i class="bi bi-check-circle-fill"></i> Complete Organizational Repository &amp; Preview</li>
            </ul>
          </div>
        </div>
      </div>

      {{-- Active Selection Confirmation Banner --}}
      <div class="alert alert-light border mt-4 mb-0 d-flex align-items-center justify-content-between flex-wrap gap-2 rounded-3" style="background: #f0fdf4; border-color: #bbf7d0 !important;">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-check-circle-fill text-success fs-5"></i>
          <div>
            <div class="small text-dark fw-semibold text-uppercase" style="font-size: 0.68rem;">Currently Selected Category</div>
            <div class="fw-bold text-dark" id="step1_selected_display">QCI–NABET EIA Consultant Organization</div>
          </div>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1" id="step1_selected_code">Scheme: EIA</span>
      </div>
    </div>

    <div class="nabet-wizard-footer">
      <div class="text-dark small"><i class="bi bi-info-circle me-1"></i>Select a category card above to proceed to Organization Details.</div>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="2">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
