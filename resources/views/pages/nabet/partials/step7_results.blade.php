{{-- STEP 9: RESULTS & CERTIFICATES --}}
<div class="nabet-step-pane" id="nabet-step-9" data-step="9">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-patch-check-fill"></i> Step 9 of 10 &bull; Results &amp; Certificates</div>
        <h4 class="lz-title mt-1">Results &amp; Accreditation Certificates</h4>
        <div class="lz-subtitle">Upload, organize, and retain final assessment results, accreditation certificates, and supplementary NABET order documents.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-award me-1"></i><span class="js-selected-category-text">QCI–NABET EIA Consultant Organization</span>
      </span>
    </div>

    {{-- Inline Feedback State Banner --}}
    <div class="nabet-state-banner" id="step7_state_banner">
      <i class="bi bi-info-circle-fill fs-5"></i>
      <span class="nabet-state-msg"></span>
    </div>

    {{-- Drag & Drop Quick Upload Zone (Lease Step 5 Parity) --}}
    <div class="nabet-dropzone" id="step7_dropzone" onclick="document.getElementById('step7_file_input').click()">
      <i class="bi bi-cloud-arrow-up-fill text-primary" style="font-size:2rem;"></i>
      <div class="fw-bold text-dark mt-1">Drag &amp; drop Results or Certificate files here, or click to browse</div>
      <div class="small text-dark">Supports multiple PDF, Image, ZIP, or signed certificate attachments (UI preview mode)</div>
    </div>

    {{-- Dedicated Results & Certificates Management Panel --}}
    <div class="nabet-doc-cat-card">
      <div class="nabet-doc-cat-head">
        <div class="nabet-doc-cat-title-wrap">
          <span class="nabet-doc-num" style="background:#fef2f2; color:#b91c1c; border-color:#fecaca;"><i class="bi bi-award-fill"></i></span>
          <div>
            <div class="nabet-doc-cat-title">Results &amp; Certificates Repository</div>
            <div class="small text-dark" style="font-size:0.74rem;">Supports multiple final result sheets, QCI–NABET certificates, and annexures</div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="badge bg-light text-dark border rounded-pill px-2 py-1" id="step7_doc_count_badge">0 Files</span>
          <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn_step7_add_doc">
            <i class="bi bi-plus-circle me-1"></i>Add Document
          </button>
          <button type="button" class="btn btn-sm btn-navy fw-semibold" id="btn_step7_upload_doc">
            <i class="bi bi-cloud-arrow-up me-1"></i>Upload Document
          </button>
          <input type="file" id="step7_file_input" class="d-none" multiple>
        </div>
      </div>

      <div class="nabet-attachment-list" id="step7_documents_list">
        {{-- Rendered dynamically by nabet-ui.js --}}
      </div>
    </div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="8">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="10">
        Continue to Final Preview <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
