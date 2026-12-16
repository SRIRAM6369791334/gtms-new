{{-- STEP 2: ORGANIZATION DETAILS --}}
<div class="nabet-step-pane" id="nabet-step-2" data-step="2">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-building-fill-gear"></i> Step 2 of 10 &bull; Organization Profile</div>
        <h4 class="lz-title mt-1">Organization Details</h4>
        <div class="lz-subtitle">Enter comprehensive organization profile, accreditation scope, address, and contact details using the rich-text editor below.</div>
      </div>
      <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold">
        <i class="bi bi-award me-1"></i><span class="js-selected-category-text">QCI–NABET EIA Consultant Organization</span>
      </span>
    </div>

    <div class="lz-section mb-3">
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="lz-label" for="nabet_org_name">Organization / Consultancy Name <span class="text-danger">*</span></label>
          <input type="text" class="form-control lz-input" id="nabet_org_name" maxlength="255" required value="GTMS Environmental & Geological Consultancy Services Pvt. Ltd." placeholder="Enter registered organization name">
          <div class="invalid-feedback" id="nabet_org_name_err">Organization Name is required (minimum 2 characters).</div>
        </div>
        <div class="col-md-3">
          <label class="lz-label" for="nabet_org_reg">Registration / Accreditation Ref</label>
          <input type="text" class="form-control lz-input font-monospace" id="nabet_org_reg" maxlength="120" value="NABET/EIA/2026/GTMS-01" placeholder="e.g. NABET/EIA/...">
        </div>
        <div class="col-md-3">
          <label class="lz-label" for="nabet_org_city">Headquarters / Location</label>
          <input type="text" class="form-control lz-input" id="nabet_org_city" maxlength="255" value="Chennai, Tamil Nadu" placeholder="City, State">
        </div>
      </div>

      <label class="lz-label mb-2">Organization Details &amp; Accreditation Profile <span class="text-danger">*</span> <span class="text-dark fw-normal small">(Rich-Text Editor)</span></label>

      {{-- Summernote-Style Rich Text Editor --}}
      <div class="nabet-editor-shell">
        <div class="nabet-editor-toolbar" role="toolbar" aria-label="Formatting toolbar">
          <div class="nabet-tb-group">
            <button type="button" class="nabet-tb-btn" data-cmd="bold" title="Bold"><i class="bi bi-type-bold"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="italic" title="Italic"><i class="bi bi-type-italic"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="underline" title="Underline"><i class="bi bi-type-underline"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="strikeThrough" title="Strikethrough"><i class="bi bi-type-strikethrough"></i></button>
          </div>
          <div class="nabet-tb-group">
            <button type="button" class="nabet-tb-btn" data-cmd="formatBlock" data-val="H5" title="Heading"><i class="bi bi-type-h2"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="formatBlock" data-val="P" title="Paragraph"><i class="bi bi-paragraph"></i></button>
          </div>
          <div class="nabet-tb-group">
            <button type="button" class="nabet-tb-btn" data-cmd="insertUnorderedList" title="Bullet List"><i class="bi bi-list-ul"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="insertOrderedList" title="Numbered List"><i class="bi bi-list-ol"></i></button>
          </div>
          <div class="nabet-tb-group">
            <button type="button" class="nabet-tb-btn" data-cmd="justifyLeft" title="Align Left"><i class="bi bi-text-left"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="justifyCenter" title="Align Center"><i class="bi bi-text-center"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="justifyRight" title="Align Right"><i class="bi bi-text-right"></i></button>
          </div>
          <div class="nabet-tb-group">
            <button type="button" class="nabet-tb-btn" data-cmd="undo" title="Undo"><i class="bi bi-arrow-counterclockwise"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="redo" title="Redo"><i class="bi bi-arrow-clockwise"></i></button>
            <button type="button" class="nabet-tb-btn" data-cmd="removeFormat" title="Clear Formatting"><i class="bi bi-eraser"></i></button>
          </div>
        </div>

        <div id="nabet_org_editor" class="nabet-editor-body" contenteditable="true" data-placeholder="Enter detailed organization overview, legal status, key sectors, laboratory tie-ups, and QMS scope...">
          <p><strong>Organization Overview:</strong> GTMS Environmental &amp; Geological Consultancy Services Pvt. Ltd. is an established multidisciplinary consultancy specializing in Mining Plans, Environmental Impact Assessments (EIA), DGPS &amp; Drone Surveys, and Regulatory Compliance across Tamil Nadu.</p>
          <ul>
            <li><strong>Registered Office:</strong> Industrial Estate, Guindy, Chennai &ndash; 600032, Tamil Nadu</li>
            <li><strong>Accreditation Sectors:</strong> Mining of Minerals (Opencast), Building &amp; Construction, and Environmental Monitoring</li>
            <li><strong>Quality Management System:</strong> ISO 9001:2015 aligned QMS with 50 controlled GTMS-F document folders</li>
          </ul>
        </div>

        <div class="nabet-editor-footer">
          <span><i class="bi bi-pencil-square me-1"></i>Rich-text editor active (Summernote-compatible layout)</span>
          <span id="nabet_editor_stats">Words: 0 &bull; Characters: 0</span>
        </div>
      </div>
      <div class="invalid-feedback d-none" id="nabet_org_editor_err">Organization Details &amp; Accreditation Profile content is required.</div>
      <div class="lz-hint mt-2"><i class="bi bi-info-circle me-1"></i>Changes are retained in the UI session preview and reflected automatically in Step 9 (Final Preview).</div>
    </div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="1">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="3">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
