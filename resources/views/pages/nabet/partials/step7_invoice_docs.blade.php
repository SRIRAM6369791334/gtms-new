{{-- STEP 7: INVOICE DOCUMENTS REPOSITORY (CLONED FROM STEP 6: A. EIA INVOICE & B. AEA INVOICE) --}}
<div class="nabet-step-pane" id="nabet-step-7" data-step="7">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-receipt-cutoff"></i> Step 7 of 10 &bull; Invoice Documents</div>
        <h4 class="lz-title mt-1">Invoice Documents (<span class="js-selected-category-text">EIA</span>)</h4>
        <div class="lz-subtitle">Upload and manage fee receipts and invoice documents for your selected Step 1 category (Application, Desktop Assessment, Office Assessment &amp; Other), or add custom documents.</div>
      </div>
      <div class="d-flex align-items-center gap-2">
        <span class="badge bg-primary text-white rounded-pill px-3 py-2 fw-semibold">
          <i class="bi bi-folder2-open me-1"></i><span id="inv_doc_populated_count">0</span> / <span id="inv_doc_total_count">4</span> Folders With Files
        </span>
      </div>
    </div>

    {{-- Inline Feedback State Banner --}}
    <div class="nabet-state-banner" id="step7_inv_state_banner">
      <i class="bi bi-info-circle-fill fs-5"></i>
      <span class="nabet-state-msg"></span>
    </div>

    {{-- 2-Category Color-Coded Infographic Ribbon Cards (A. EIA Invoice & B. AEA Invoice) --}}
    <div class="nabet-info-cat-grid nabet-info-cat-grid-2" id="step7_info_cat_cards"></div>

    {{-- Search & Category Quick Filter Bar --}}
    <div class="row g-2 align-items-center mb-3">
      <div class="col-md-7">
        <div class="input-group">
          <span class="input-group-text bg-light"><i class="bi bi-search text-dark"></i></span>
          <input type="text" class="form-control lz-input" id="inv_doc_folder_search" placeholder="Search fee category (e.g. Application Fees, Desktop Assessment)...">
        </div>
      </div>
      <div class="col-md-5 d-flex justify-content-md-end gap-2 flex-wrap">
        <button type="button" class="btn btn-sm btn-outline-primary" id="btn_inv_doc_expand_all"><i class="bi bi-arrows-expand me-1"></i>Expand All</button>
        <button type="button" class="btn btn-sm btn-outline-secondary" id="btn_inv_doc_collapse_all"><i class="bi bi-arrows-collapse me-1"></i>Collapse All</button>
      </div>
    </div>

    {{-- 2 Expandable Categories Accordion (A. EIA Invoice & B. AEA Invoice Rendered by nabet-ui.js) --}}
    <div class="accordion nabet-repo-accordion" id="nabetInvoiceDocsAccordion"></div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="6">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="8">
        Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
