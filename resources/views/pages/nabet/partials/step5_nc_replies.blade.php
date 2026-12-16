{{-- STEP 5: NC & NC REPLIES --}}
<div class="nabet-step-pane" id="nabet-step-5" data-step="5">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-exclamation-diamond-fill"></i> Step 5 of 10 &bull; Non-Conformities</div>
        <h4 class="lz-title mt-1">NC &amp; NC Replies Management</h4>
        <div class="lz-subtitle">Record Non-Conformity (NC) documents, upload corresponding NC Replies with multiple attachments, and track resolution status.</div>
      </div>
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <span class="nabet-nc-status nabet-nc-status-open"><i class="bi bi-circle-fill" style="font-size:0.45rem;"></i> Open: <strong id="nc_stat_open">1</strong></span>
        <span class="nabet-nc-status nabet-nc-status-reply"><i class="bi bi-circle-fill" style="font-size:0.45rem;"></i> Reply Submitted: <strong id="nc_stat_reply">1</strong></span>
        <span class="nabet-nc-status nabet-nc-status-verified"><i class="bi bi-circle-fill" style="font-size:0.45rem;"></i> Verified: <strong id="nc_stat_verified">1</strong></span>
      </div>
    </div>

    {{-- Top Split: Separate NC Upload & NC Reply Upload Action Cards --}}
    <div class="row g-3 mb-4">
      <div class="col-md-6">
        <div class="p-3 rounded-3 border h-100" style="background: #fef2f2; border-color: #fecaca !important;">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <div class="fw-bold text-danger"><i class="bi bi-file-earmark-exclamation-fill me-1"></i>5.1 NC (Non-Conformity) Section</div>
            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Assessor Observation</span>
          </div>
          <p class="small text-dark mb-3">Record a new Non-Conformity notice and attach one or more NC reference documents.</p>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-danger px-3 fw-semibold" id="btn_open_new_nc_modal">
              <i class="bi bi-plus-circle me-1"></i>Add NC Document
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger px-3 fw-semibold" id="btn_quick_nc_upload">
              <i class="bi bi-upload me-1"></i>Upload NC File
            </button>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="p-3 rounded-3 border h-100" style="background: #ecfdf5; border-color: #a7f3d0 !important;">
          <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <div class="fw-bold text-success"><i class="bi bi-reply-all-fill me-1"></i>5.2 NC Reply Section</div>
            <span class="badge bg-success-subtle text-success border border-success-subtle">Corrective Action</span>
          </div>
          <p class="small text-dark mb-3">Submit corrective action evidence and multiple supporting reply attachments linked to an existing NC.</p>
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-success px-3 fw-semibold" id="btn_open_nc_reply_modal">
              <i class="bi bi-plus-circle me-1"></i>Add NC Reply Document
            </button>
            <button type="button" class="btn btn-sm btn-outline-success px-3 fw-semibold" id="btn_quick_reply_upload">
              <i class="bi bi-upload me-1"></i>Upload Reply File
            </button>
          </div>
        </div>
      </div>
    </div>

    {{-- Inline Feedback State Banner --}}
    <div class="nabet-state-banner" id="step5_state_banner">
      <i class="bi bi-info-circle-fill fs-5"></i>
      <span class="nabet-state-msg"></span>
    </div>

    {{-- Related NC & NC Reply Paired Threads --}}
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
      <h6 class="fw-bold text-dark mb-0"><i class="bi bi-link-45deg text-primary me-1"></i>5.3 Related NC &amp; NC Reply Records</h6>
      <div class="btn-group btn-group-sm" role="group" aria-label="Filter NC Status">
        <button type="button" class="btn btn-outline-secondary active nc-filter-btn" data-filter="all">All</button>
        <button type="button" class="btn btn-outline-danger nc-filter-btn" data-filter="Open">Open</button>
        <button type="button" class="btn btn-outline-warning nc-filter-btn" data-filter="Reply Submitted">Reply Submitted</button>
        <button type="button" class="btn btn-outline-success nc-filter-btn" data-filter="Verified">Verified</button>
      </div>
    </div>

    <div id="step5_nc_threads_container"></div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="4">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="6">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
