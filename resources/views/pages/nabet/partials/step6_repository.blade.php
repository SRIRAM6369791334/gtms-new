{{-- STEP 6: ORGANIZATIONAL DOCUMENT REPOSITORY (5 CATEGORIES, 50 EXACT FOLDERS) --}}
<div class="nabet-step-pane" id="nabet-step-6" data-step="6">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-archive-fill"></i> Step 6 of 10 &bull; Organizational Document Repository</div>
        <h4 class="lz-title mt-1">Organizational Document Repository (50 Folders)</h4>
        <div class="lz-subtitle">Browse all 5 NABET organizational categories and 50 controlled GTMS-F folders. Click any folder to upload, add, view, download, or manage multiple attachments.</div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary text-white rounded-pill px-3 py-2 fw-semibold">
          <i class="bi bi-folder2-open me-1"></i><span id="repo_populated_count">0</span> / 50 Folders With Files
        </span>
      </div>
    </div>

    {{-- 5-Category Color-Coded Infographic Ribbon Cards (Matches NABET PDF Palette) --}}
    <div class="nabet-info-cat-grid" id="step6_info_cat_cards"></div>

    {{-- Search & Category Quick Filter Bar --}}
    <div class="row g-2 align-items-center mb-3">
      <div class="col-md-7">
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-search text-dark"></i></span>
          <input type="text" class="form-control lz-input" id="repo_folder_search" placeholder="Search folder code (e.g. GTMS-F-03B1) or name...">
        </div>
      </div>
      <div class="col-md-5 d-flex justify-content-md-end gap-2 flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn_repo_expand_all"><i class="bi bi-arrows-expand me-1"></i>Expand All</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn_repo_collapse_all"><i class="bi bi-arrows-collapse me-1"></i>Collapse All</button>
      </div>
    </div>

    {{-- 5 Expandable Categories Accordion (Exact 50 Folders Rendered by nabet-ui.js) --}}
    <div class="accordion nabet-repo-accordion" id="nabetRepoAccordion"></div>

    <div class="small text-dark mt-3 d-flex align-items-center gap-2">
      <i class="bi bi-info-circle text-primary"></i>
      <span>Source note from NABET inventory: Continuous numbering 01&ndash;50 preserved; folder code <code>GTMS-F-02B</code> appears for both entries (03 &amp; 04) exactly as defined in the source document.</span>
    </div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="5">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="7">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
