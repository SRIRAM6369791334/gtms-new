{{-- STEP 4: APPLICATION & DOCUMENT SUBMISSION (MULTI-EMPLOYEE 4.1–4.7) --}}
<div class="nabet-step-pane" id="nabet-step-4" data-step="4">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-folder-symlink-fill"></i> Step 4 of 10 &bull; Application Documents</div>
        <h4 class="lz-title mt-1">Application &amp; Document Submission</h4>
        <div class="lz-subtitle">Add multiple employees and upload attachments across the 7 NABET document categories (4.1 – 4.7) for each employee.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-award me-1"></i><span class="js-selected-category-text">QCI–NABET EIA Consultant Organization</span>
      </span>
    </div>

    {{-- Overall Progress Banner --}}
    <div class="p-3 rounded-3 border mb-3" style="background: var(--lz-surface-2);">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="bi bi-people-fill me-1"></i>EMPLOYEE DOCUMENTS</span>
          <span class="small fw-semibold text-dark">7 Document Categories (4.1 – 4.7) per Employee &bull; Multi-Attachment Enabled</span>
        </div>
        <div class="small fw-bold text-primary" id="step4_progress_text">0 Employees &bull; 0 categories populated</div>
      </div>
      <div class="progress" style="height: 8px; border-radius: 99px;">
        <div class="progress-bar bg-primary" id="step4_progress_bar" role="progressbar" style="width: 0%;"></div>
      </div>
    </div>

    {{-- Add Employee Quick Bar --}}
    <div class="p-3 rounded-3 border mb-3" style="background: #f8fafc; border-color: #cbd5e1 !important;">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
        <div class="fw-bold text-dark small text-uppercase" style="letter-spacing:0.04em;">
          <i class="bi bi-person-plus-fill text-primary me-1"></i> Add Employee for Document Submission
        </div>
        <span class="small text-muted">Each employee gets their own 4.1 – 4.7 upload checklist</span>
      </div>
      <div class="row g-2 align-items-center">
        <div class="col-md-5">
          <input type="text" class="form-control lz-input" id="step4_new_emp_name" maxlength="150"
                 placeholder="Employee Name (e.g. Venkatesh, Karthik)">
        </div>
        <div class="col-md-4">
          <input type="text" class="form-control lz-input" id="step4_new_emp_role" maxlength="120"
                 placeholder="Designation / Role (Optional, e.g. EIA Coordinator)">
        </div>
        <div class="col-md-3 d-grid">
          <button type="button" class="btn btn-navy fw-semibold" id="btn_step4_add_employee">
            <i class="bi bi-person-plus me-1"></i>+ Add Employee
          </button>
        </div>
      </div>
    </div>

    {{-- Drag & Drop Quick Upload Zone with Employee + Category Selectors --}}
    <div class="nabet-dropzone" id="step4_dropzone">
      <i class="bi bi-cloud-arrow-up-fill text-primary" style="font-size:1.9rem;"></i>
      <div class="fw-bold text-dark mt-1">Drag &amp; drop multiple files here, or click to upload to selected employee &amp; category</div>
      <div class="small text-dark mb-2">Allowed: PDF, DOC/DOCX, XLS/XLSX, JPG, PNG, ZIP, KML, KMZ, GPX (Max 50 GB per file)</div>
      <div class="d-inline-flex align-items-center gap-2 flex-wrap justify-content-center" onclick="event.stopPropagation()">
        <select class="form-select form-select-sm lz-input" id="step4_dz_target_emp" style="width:auto; min-width:190px;">
          <option value="">-- Select Employee --</option>
        </select>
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

    {{-- Employee Cards Container (Rendered by nabet-ui.js) --}}
    <div id="step4_employees_container" class="d-flex flex-column gap-3"></div>

    {{-- Legacy Unassigned Attachments (if any pre-existing uploads have no employee) --}}
    <div id="step4_unassigned_container" class="mt-3"></div>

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
