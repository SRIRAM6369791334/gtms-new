{{-- STEP 4: APPLICATION & DOCUMENT SUBMISSION (7 DEFAULT CATEGORIES) --}}
<div class="nabet-step-pane" id="nabet-step-4" data-step="4">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-folder-symlink-fill"></i> Step 4 of 9 &bull; Application Documents</div>
        <h4 class="lz-title mt-1">Application &amp; Document Submission</h4>
        <div class="lz-subtitle">Upload and manage multiple attachments across the 7 default NABET application document categories.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-award me-1"></i><span class="js-selected-category-text">QCI–NABET EIA Consultant Organization</span>
      </span>
    </div>

    {{-- Overall Progress Banner (Lease Step 5 Standard) --}}
    <div class="p-3 rounded-3 border mb-3" style="background: var(--lz-surface-2);">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div class="d-flex align-items-center gap-2">
          <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="bi bi-folder-check me-1"></i>DOCUMENT SUBMISSION</span>
          <span class="small fw-semibold text-dark">7 Default Application Categories &bull; Multi-Attachment Enabled</span>
        </div>
        <div class="small fw-bold text-primary" id="step4_progress_text">0 / 7 categories populated</div>
      </div>
      <div class="progress" style="height: 8px; border-radius: 99px;">
        <div class="progress-bar bg-primary" id="step4_progress_bar" role="progressbar" style="width: 0%;"></div>
      </div>
    </div>

    {{-- Drag & Drop Quick Upload Zone with Target Category Selector (Lease Step 5 Parity) --}}
    <div class="nabet-dropzone" id="step4_dropzone">
      <i class="bi bi-cloud-arrow-up-fill text-primary" style="font-size:1.9rem;"></i>
      <div class="fw-bold text-dark mt-1">Drag &amp; drop multiple files here, or click to upload to selected category</div>
      <div class="small text-dark mb-2">Allowed: PDF, DOC/DOCX, XLS/XLSX, JPG, PNG, ZIP, KML, KMZ, GPX (Max 25 MB per file)</div>
      <div class="d-inline-flex align-items-center gap-2 flex-wrap justify-content-center" onclick="event.stopPropagation()">
        <select class="form-select form-select-sm lz-input" id="step4_dz_target_cat" style="width:auto; min-width:240px;">
          <option value="resume_ih">4.1 Resume – IH Employee</option>
          <option value="resume_emp">4.2 Resume – Empaneled Employee</option>
          <option value="certs_appt">4.3 Certificates &amp; Appointment Orders</option>
          <option value="personal_resume">4.4 Personal Resume</option>
          <option value="eia_resume">4.5 EIA Resume</option>
          <option value="field_photos">4.6 Field Photos</option>
          <option value="field_log">4.7 Field Log Data</option>
        </select>
        <button type="button" class="btn btn-sm btn-navy px-3" id="btn_step4_dz_browse"><i class="bi bi-folder2-open me-1"></i>Browse Files</button>
        <input type="file" id="step4_dz_input" class="d-none" multiple>
      </div>
    </div>

    {{-- Inline UI Feedback State Banner (Loading / Success / Error) --}}
    <div class="nabet-state-banner" id="step4_state_banner">
      <i class="bi bi-info-circle-fill fs-5"></i>
      <span class="nabet-state-msg"></span>
    </div>

    {{-- 7 Default Document Categories Container (Rendered by nabet-ui.js) --}}
    <div id="step4_categories_container"></div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="3">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="5">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
