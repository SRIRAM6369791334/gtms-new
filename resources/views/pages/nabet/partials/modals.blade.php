{{-- =====================================================================
     REUSABLE MODALS FOR GTMS NABET INFOGRAPHIC MODULE (UI ONLY)
     Follows GTMS Navy Gradient Modal Header Standard
     ===================================================================== --}}

{{-- 1. ADD DOCUMENT MODAL (Reusable across Step 4, Step 6 Folder, Step 7) --}}
<div class="modal gtms-workspace-modal fade" id="nabetAddDocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-file-earmark-plus-fill fs-5"></i>
          <div>
            <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 1.05rem;">Add Document</h5>
            <small class="text-white-50" id="nabet_add_doc_target_label">Destination Category</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="nabet_add_doc_form">
        <div class="modal-body p-4">
          <input type="hidden" id="nabet_add_doc_context" value="">
          <input type="hidden" id="nabet_add_doc_key" value="">
          <input type="hidden" id="nabet_add_doc_employee_id" value="">

          <div class="mb-3">
            <label class="lz-label" for="nabet_add_doc_title">Document Name / Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control lz-input" id="nabet_add_doc_title" maxlength="255" placeholder="e.g. Approved Resume, Lab Accreditation Certificate" required>
          </div>

          <div class="mb-3">
            <label class="lz-label" for="nabet_add_doc_files">Select File(s) <span class="text-danger">*</span> <span class="text-dark fw-normal small">(Multiple attachments supported)</span></label>
            <input type="file" class="form-control lz-input" id="nabet_add_doc_files" multiple required>
            <div class="lz-hint mt-1"><i class="bi bi-info-circle me-1"></i>Allowed: PDF, Office Docs, Images, ZIP, KML/KMZ/GPX (Max 50 GB via Chunked Upload).</div>
          </div>

          <div class="alert alert-danger py-2 px-3 small d-none mb-0" id="nabet_add_doc_error"></div>
        </div>
        <div class="modal-footer bg-light border-top">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy btn-sm px-4"><i class="bi bi-cloud-arrow-up me-1"></i>Attach Document</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- 2. STEP 6: ORGANIZATIONAL FOLDER DOCUMENT MANAGEMENT MODAL --}}
<div class="modal gtms-workspace-modal fade" id="nabetFolderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="p-2 rounded-3" style="background: rgba(255,255,255,0.16);">
            <i class="bi bi-folder2-open fs-4 text-white"></i>
          </div>
          <div class="min-w-0">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge bg-warning text-dark font-monospace fw-bold" id="modal_folder_code">GTMS-F-01A</span>
              <span class="small text-white-50" id="modal_folder_category">A. Organization &amp; Infrastructure</span>
            </div>
            <h5 class="modal-title fw-bold text-white mb-0 text-truncate" id="modal_folder_name">Organization Registration File</h5>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        {{-- Folder Action Bar --}}
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-3 border-bottom">
          <div>
            <div class="fw-bold text-dark">Folder Attachments</div>
            <div class="small text-dark">Upload multiple attachments or add titled document entries to this folder.</div>
          </div>
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn_folder_add_doc">
              <i class="bi bi-plus-circle me-1"></i>Add Document
            </button>
            <button type="button" class="btn btn-sm btn-navy fw-semibold" id="btn_folder_upload_doc">
              <i class="bi bi-cloud-arrow-up me-1"></i>Upload Document
            </button>
            <input type="file" id="folder_modal_file_input" class="d-none" multiple>
          </div>
        </div>

        <div class="nabet-dropzone py-3 mb-3" id="folder_modal_dropzone" onclick="document.getElementById('folder_modal_file_input').click()">
          <i class="bi bi-cloud-arrow-up text-primary fs-4"></i>
          <div class="fw-semibold text-dark small mt-1">Drag &amp; drop files into this folder, or click to browse</div>
          <div class="text-dark" style="font-size:0.72rem;">PDF, Images, Office Docs, ZIP, KML/KMZ/GPX (Max 50 GB)</div>
        </div>

        <div class="nabet-state-banner" id="folder_modal_state_banner">
          <i class="bi bi-info-circle-fill fs-5"></i>
          <span class="nabet-state-msg"></span>
        </div>

        <div id="folder_modal_attachments_list"></div>
      </div>

      <div class="modal-footer bg-light border-top d-flex justify-content-between">
        <span class="small text-dark" id="modal_folder_footer_count">0 files in this folder</span>
        <button type="button" class="btn btn-navy btn-sm px-4" data-bs-dismiss="modal">Done</button>
      </div>
    </div>
  </div>
</div>

{{-- 3. STEP 5: ADD NC / ADD NC REPLY MODAL --}}
<div class="modal gtms-workspace-modal fade" id="nabetNcModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <div>
          <h5 class="modal-title fw-bold text-white mb-0" id="nabet_nc_modal_title">Add NC Record</h5>
          <small class="text-white-50" id="nabet_nc_modal_sub">Attach NC observation or corrective reply documents</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="nabet_nc_form">
        <div class="modal-body p-4">
          <input type="hidden" id="nabet_nc_mode" value="nc">

          <div class="mb-3 d-none" id="nabet_nc_parent_wrap">
            <label class="lz-label" for="nabet_nc_parent_select">Linked NC Record <span class="text-danger">*</span></label>
            <select class="form-select lz-input" id="nabet_nc_parent_select"></select>
          </div>

          <div class="mb-3">
            <label class="lz-label" for="nabet_nc_title">Document / Observation Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control lz-input" id="nabet_nc_title" maxlength="255" placeholder="e.g. NC-04: Calibration Certificate Renewal" required>
          </div>

          <div class="mb-3">
            <label class="lz-label" for="nabet_nc_files">Attachment(s) <span class="text-dark fw-normal small">(Multiple allowed, Max 50 GB/file)</span></label>
            <input type="file" class="form-control lz-input" id="nabet_nc_files" multiple>
          </div>

          <div class="alert alert-danger py-2 px-3 small d-none mb-0" id="nabet_nc_error"></div>
        </div>
        <div class="modal-footer bg-light border-top">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy btn-sm px-4"><i class="bi bi-check-lg me-1"></i>Save Record</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- 4. DOCUMENT PREVIEW MODAL (VIEW ACTION) --}}
<div class="modal gtms-workspace-modal fade" id="nabetPreviewDocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <div class="d-flex align-items-center gap-2 min-w-0">
          <i class="bi bi-file-earmark-text-fill fs-5"></i>
          <h5 class="modal-title fw-bold text-white mb-0 text-truncate" id="preview_doc_title">Document Preview</h5>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4 text-center">
        <div class="p-4 rounded-4 border bg-light mb-3">
          <i class="bi bi-file-earmark-pdf-fill text-danger" style="font-size: 3.2rem;"></i>
          <div class="fw-bold text-dark mt-2" id="preview_doc_filename">sample_document.pdf</div>
          <div class="small text-dark mt-1" id="preview_doc_meta">PDF &bull; 1.2 MB &bull; Uploaded Today</div>
        </div>
        <div class="small text-dark">
          <i class="bi bi-info-circle me-1"></i>UI Design Preview Mode &mdash; live document viewer connects when backend file storage is enabled.
        </div>
      </div>
      <div class="modal-footer bg-light border-top">
        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-navy btn-sm px-3" id="btn_preview_modal_download"><i class="bi bi-download me-1"></i>Download</button>
      </div>
    </div>
  </div>
</div>
