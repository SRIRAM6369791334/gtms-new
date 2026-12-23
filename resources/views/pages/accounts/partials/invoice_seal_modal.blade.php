@include('partials.sweetalert')
<!-- INVOICE SEAL & SIGNATURE MANAGEMENT MODAL & CONTROLS -->
<style>
  .seal-modal-backdrop {
    --seal-modal-inset: clamp(14px, 3vw, 22px);
    --seal-modal-gradient: linear-gradient(125deg, #e5f8f3, #f0ebff);
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(4px);
    z-index: 100001;
    justify-content: center;
    align-items: center;
    padding: 12px;
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  }
  .seal-modal-backdrop.show {
    display: flex;
  }
  .seal-modal-box {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 580px;
    max-height: calc(100dvh - 24px);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
    overflow: hidden;
    animation: sealModalFadeIn 0.2s ease-out;
    display: flex;
    flex-direction: column;
  }
  @keyframes sealModalFadeIn {
    from { opacity: 0; transform: scale(0.97); }
    to { opacity: 1; transform: scale(1); }
  }
  .seal-modal-header {
    padding: 14px var(--seal-modal-inset);
    background: var(--seal-modal-gradient);
    color: #172554;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
  }
  .seal-modal-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    letter-spacing: 0.3px;
  }
  .seal-modal-header h3 i { flex: 0 0 auto; padding: 8px; border-radius: 8px; background: #def5ee; color: #0f6656; }
  .seal-modal-close {
    flex: 0 0 32px;
    height: 32px;
    border-radius: 8px;
    background: #eae5ff;
    border: none;
    color: #4930a3;
    font-size: 22px;
    cursor: pointer;
    line-height: 1;
    padding: 0 4px;
    transition: color 0.15s;
  }
  .seal-modal-close:hover {
    background: #ddd3ff;
  }
  .seal-modal-body {
    padding: var(--seal-modal-inset);
    min-height: 0;
    overflow-y: auto;
    background: #f8fafc;
  }
  .seal-option-cards {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 14px;
  }
  .seal-option-card {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: flex-start;
    gap: 10px;
    cursor: pointer;
    transition: border-color .2s ease, background-color .2s ease, box-shadow .2s ease;
    background: #fff;
  }
  .seal-option-card:hover {
    border-color: #83cdbb;
    background: #f1fbf8;
    box-shadow: 0 10px 20px -10px rgb(15 118 110 / .45);
  }
  .seal-option-card.selected {
    border-color: #9d89e8;
    background: #f2edff;
    box-shadow: 0 4px 14px rgb(93 63 178 / .16);
  }
  .seal-option-card input[type="radio"] {
    margin-top: 4px;
    cursor: pointer;
    accent-color: #4930a3;
    flex: 0 0 auto;
    width: 18px;
    height: 18px;
  }
  .seal-option-info {
    flex: 1;
    min-width: 0;
  }
  .seal-option-title {
    font-weight: 700;
    font-size: 14px;
    color: #0f172a;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 4px;
  }
  .seal-option-title i { color: #0f6656; }
  .seal-recommended { padding: 2px 7px; border-radius: 5px; background: #def5ee; color: #0f6656; font-size: 11px; }
  .seal-option-desc {
    font-size: 12px;
    color: #64748b;
    line-height: 1.4;
  }
  .seal-upload-zone {
    border: 2px dashed #cbd5e1;
    border-radius: 10px;
    padding: 18px;
    text-align: center;
    background: #ffffff;
    transition: all 0.2s;
    cursor: pointer;
    margin-top: 10px;
  }
  .seal-upload-zone:hover {
    border-color: #83cdbb;
    background: #f1fbf8;
  }
  .seal-upload-zone i {
    font-size: 32px;
    color: #64748b;
    margin-bottom: 8px;
  }
  .seal-preview-box {
    margin-top: 14px;
    padding: 12px;
    background: #edf8f4;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
  }
  .seal-preview-box > div { min-width: 0; flex-wrap: wrap; }
  .seal-preview-box img {
    max-height: 60px;
    max-width: 160px;
    object-fit: contain;
    background: #fff;
    padding: 4px;
    border-radius: 4px;
    border: 1px solid #cbd5e1;
  }
  .seal-modal-footer {
    padding: 12px var(--seal-modal-inset);
    background: #fff;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
  }
  .seal-btn-primary {
    background: linear-gradient(135deg, #2949a2, #3730a3);
    color: #fff;
    border: none;
    padding: 8px 18px;
    border-radius: 8px;
    min-height: 36px;
    margin-inline-start: auto;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background 0.15s;
  }
  .seal-btn-primary:hover {
    background: #3730a3;
  }
  .seal-btn-danger {
    background: transparent;
    color: #dc2626;
    border: 1px solid #fecaca;
    padding: 6px 12px;
    border-radius: 6px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all 0.15s;
  }
  .seal-btn-danger:hover {
    background: #fee2e2;
  }
  .seal-modal-box :is(button, .seal-option-card, .seal-upload-zone):focus-visible,
  .seal-option-card:has(input:focus-visible) { outline: 2px solid #6554c0; outline-offset: 2px; }
  @media (prefers-reduced-motion: no-preference) {
    .seal-modal-box :is(button, .seal-option-card, .seal-upload-zone) { position: relative; }
    .seal-modal-box :is(button, .seal-option-card, .seal-upload-zone)::before {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: inherit;
      pointer-events: none;
      background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
    }
    .seal-modal-box :is(button, .seal-option-card, .seal-upload-zone):not(:disabled):is(:hover, :focus-within)::before { background-position: var(--hover-light-end); animation: hover-light-enter var(--hover-light-motion); }
  }
  @media (prefers-reduced-motion: reduce) {
    .seal-modal-box { animation: none; }
    .seal-modal-box :is(button, .seal-option-card, .seal-upload-zone) { transition: none; }
  }
  .action-btn.seal-status-btn {
    background: #0284c7;
  }
  .action-btn.seal-status-btn:hover {
    background: #0369a1;
  }
  .action-btn.seal-status-btn.blank-mode {
    background: #475569;
  }
  .action-btn.seal-status-btn.blank-mode:hover {
    background: #334155;
  }

  /* Invoice Seal Slot inside Document */
  .invoice-seal-slot {
    min-height: 110px;
    height: 110px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    margin: 4px 0;
    width: 100%;
  }
  .seal-empty-space {
    height: 110px;
    min-height: 110px;
    width: 100%;
    display: block;
    background: transparent;
  }
  /* Dynamic one-line caption printed under the seal (e.g. "Authorized by GTMS") */
  .invoice-seal-caption {
    display: block;
    width: 100%;
    text-align: center;
    font-family: "Times New Roman", Times, serif;
    font-size: 12.5px;
    font-weight: bold;
    color: #000000;
    line-height: 16px;
    margin-top: 2px;
    /* each Enter in "Line Below Seal" prints as its own centered line */
    white-space: pre-line;
    overflow-wrap: anywhere;
  }
  /* With a caption the slot gives up 18px so seal + caption keep the original 80px
     footprint and no invoice grows onto an extra page. */
  .invoice-seal-slot.has-caption,
  .invoice-seal-slot.has-caption .seal-empty-space {
    height: 92px !important;
    min-height: 92px !important;
  }
  .invoice-seal-slot.has-caption {
    margin-bottom: 0 !important;
  }
  .invoice-seal-slot.has-caption .invoice-seal-img {
    max-height: 90px !important;
  }
  .invoice-seal-caption:empty {
    display: none;
  }
  .seal-caption-section {
    border-top: 1px solid #e2e8f0;
    padding-top: 14px;
    margin-top: 14px;
  }
  .seal-caption-input {
    width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 8px 10px;
    font-size: 13px;
    font-family: inherit;
    resize: vertical;
    line-height: 1.4;
  }
  .seal-caption-input:focus {
    outline: none;
    border-color: #9d89e8;
    box-shadow: 0 0 0 3px rgb(93 63 178 / .15);
  }
  .seal-caption-input.is-invalid {
    border-color: #dc2626;
  }
  .seal-caption-error {
    color: #dc2626;
    font-size: 11.5px;
    margin-top: 4px;
    display: none;
  }
  .invoice-seal-img {
    max-width: 190px;
    max-height: 108px;
    width: auto;
    height: auto;
    display: block;
    margin: 0 auto;
    object-fit: contain;
  }

  @media print {
    .seal-modal-backdrop, .no-print-bar {
      display: none !important;
    }
    .invoice-seal-slot {
      height: 110px !important;
      min-height: 110px !important;
    }
    /* no display:!important here: the seal script shows / hides this with an
       inline style, and forcing it visible pushed the seal outside its slot */
    .seal-empty-space {
      height: 110px !important;
      min-height: 110px !important;
      width: 100% !important;
    }
    .invoice-seal-img {
      max-height: 108px !important;
    }
  }

  /* Proforma invoices: larger seal (beats the shared 80px slot and `.pi-sign-box img { width:140px }`) */
  .pi-sign-box .invoice-seal-slot,
  .pi-sign-box .invoice-seal-slot .seal-empty-space {
    height: 160px !important;
    min-height: 160px !important;
  }
  .pi-sign-box .invoice-seal-slot.has-caption,
  .pi-sign-box .invoice-seal-slot.has-caption .seal-empty-space {
    height: 140px !important;
    min-height: 140px !important;
  }
  .pi-sign-box img.invoice-seal-img {
    width: auto !important;
    max-width: 280px !important;
    max-height: 158px !important;
  }
  .pi-sign-box .invoice-seal-slot.has-caption img.invoice-seal-img {
    max-height: 138px !important;
  }
</style>

<!-- MODAL MARKUP -->
<div id="sealModal" class="seal-modal-backdrop" onclick="handleSealBackdropClick(event)">
  <div class="seal-modal-box" role="dialog" aria-modal="true" aria-labelledby="sealModalTitle">
    <div class="seal-modal-header">
      <h3 id="sealModalTitle"><i class="fas fa-stamp" aria-hidden="true"></i> Invoice Seal &amp; Authorized Signatory</h3>
      <button type="button" class="seal-modal-close" onclick="closeSealModal()" aria-label="Close seal settings">&times;</button>
    </div>

    <div class="seal-modal-body">
      <div class="seal-option-cards">
        <!-- Option 1: Blank for Manual Rubber Stamp & Pen Sign -->
        <label class="seal-option-card" id="card-mode-blank" onclick="selectSealMode('blank')">
          <input type="radio" name="seal_display_mode" value="blank" id="radio-mode-blank">
          <div class="seal-option-info">
            <div class="seal-option-title">
              <i class="fas fa-pen-nib text-secondary"></i> Blank (Empty White Space)
              <span class="seal-recommended">Recommended</span>
            </div>
            <div class="seal-option-desc">
              Leaves an 80px clean empty white space on the invoice. You can take a physical printout and manually affix the rubber stamp seal and pen signature before handing to customer.
            </div>
          </div>
        </label>

        <!-- Option 2: Digital Seal & Signature -->
        <label class="seal-option-card" id="card-mode-digital" onclick="selectSealMode('digital')">
          <input type="radio" name="seal_display_mode" value="digital" id="radio-mode-digital">
          <div class="seal-option-info">
            <div class="seal-option-title">
              <i class="fas fa-file-image text-primary"></i> Digital Seal &amp; Signature (Uploaded Image)
            </div>
            <div class="seal-option-desc">
              Displays your manually uploaded official seal and signature image on the invoice.
            </div>
          </div>
        </label>
      </div>

      <!-- Upload Section (Shown when digital mode or user wants to upload) -->
      <div id="sealUploadSection" style="display: none; border-top: 1px solid #e2e8f0; padding-top: 14px;">
        <div style="font-weight: 700; font-size: 13px; color: #1e293b; margin-bottom: 6px;">
          <i class="fas fa-upload me-1 text-primary"></i> Upload Custom Seal &amp; Signature Image
        </div>
        <div class="seal-upload-zone" onclick="document.getElementById('sealFileInput').click()">
          <i class="fas fa-cloud-upload-alt"></i>
          <div style="font-weight: 600; font-size: 13px; color: #334155;">Click to browse or drag &amp; drop seal image</div>
          <div style="font-size: 11.5px; color: #64748b; margin-top: 3px;">Supports PNG, JPG, JPEG, WEBP (Max 5MB • Transparent PNG recommended)</div>
          <input type="file" id="sealFileInput" accept="image/png,image/jpeg,image/webp,image/svg+xml" style="display: none;" onchange="handleSealFileSelected(event)">
        </div>

        <div id="sealUploadLoading" style="display: none; text-align: center; padding: 10px; color: #2563eb; font-weight: 600; font-size: 13px;">
          <i class="fas fa-spinner fa-spin me-1"></i> Uploading and saving seal...
        </div>

        <div id="sealPreviewContainer" class="seal-preview-box" style="display: none;">
          <div style="display: flex; align-items: center; gap: 10px;">
            <img id="sealPreviewImg" src="" alt="Seal Preview">
            <div>
              <div style="font-weight: 700; font-size: 12.5px; color: #0f172a;">Active Seal &amp; Signature</div>
              <div style="font-size: 11px; color: #15803d;"><i class="fas fa-check-circle"></i> Ready to print</div>
            </div>
          </div>
          <button type="button" class="seal-btn-danger" onclick="deleteCustomSeal()">
            <i class="fas fa-trash-alt"></i> Remove
          </button>
        </div>
      </div>

      <!-- Dynamic line printed under the seal on every invoice -->
      <div class="seal-caption-section">
        <label for="sealCaptionInput" style="display: block; font-weight: 700; font-size: 13px; color: #1e293b; margin-bottom: 4px;">
          <i class="fas fa-signature me-1 text-primary"></i> Line Below Seal <span style="font-weight: 400; color: #64748b;">(optional, shows on all invoices)</span>
        </label>
        <textarea id="sealCaptionInput" class="seal-caption-input" rows="3" maxlength="120" placeholder="e.g. Authorized by GTMS&#10;Barath"></textarea>
        <div id="sealCaptionError" class="seal-caption-error"></div>
        <div style="font-size: 11.5px; color: #64748b; margin-top: 4px;">Press <strong>Enter</strong> for a new line (up to 3 lines, each centered under the seal). Leave empty to hide it. Saved when you click <strong>Apply &amp; Close</strong>.</div>
      </div>
    </div>

    <div class="seal-modal-footer">
      <span style="font-size: 12px; color: #64748b;" id="sealActiveModeHint">
        Mode: <strong>Blank for Manual Stamping</strong>
      </span>
      <button type="button" class="seal-btn-primary" id="sealApplyBtn" onclick="applySealCaptionAndClose()">
        <i class="fas fa-check"></i> Apply &amp; Close
      </button>
    </div>
  </div>
</div>

<script>
  (function() {
    // Current Seal State
    var serverSealUrl = "{{ $sealImageUrl ?? '' }}";
    var currentSealUrl = localStorage.getItem('gtms_invoice_seal_url') || serverSealUrl;
    var currentSealMode = localStorage.getItem('gtms_invoice_seal_mode');
    var currentSealCaption = @json(\App\Http\Controllers\Accounts\InvoiceSealController::getSealCaption() ?? '');

    // Default mode: If no image has been uploaded, default strictly to 'blank'!
    if (!currentSealMode) {
      currentSealMode = currentSealUrl ? 'digital' : 'blank';
    }

    window.openSealModal = function() {
      var modal = document.getElementById('sealModal');
      if (modal) {
        syncSealModalUI();
        var capInput = document.getElementById('sealCaptionInput');
        if (capInput) {
          capInput.value = currentSealCaption || '';
          capInput.classList.remove('is-invalid');
        }
        var capErr = document.getElementById('sealCaptionError');
        if (capErr) capErr.style.display = 'none';
        modal.classList.add('show');
      }
    };

    window.closeSealModal = function() {
      var modal = document.getElementById('sealModal');
      if (modal) {
        modal.classList.remove('show');
      }
    };

    // Save the "line below seal" (server-side, shared by all invoices), then close
    window.applySealCaptionAndClose = function() {
      var capInput = document.getElementById('sealCaptionInput');
      var capErr = document.getElementById('sealCaptionError');
      var applyBtn = document.getElementById('sealApplyBtn');
      // keep Enter line breaks: tidy spaces per line, drop blank lines, max 3 lines (same as the server)
      var value = capInput ? capInput.value.split(/\r\n|\r|\n/)
        .map(function(l) { return l.replace(/[ \t]+/g, ' ').trim(); })
        .filter(function(l) { return l !== ''; })
        .slice(0, 3).join('\n') : '';

      if (value.length > 120) {
        if (capInput) capInput.classList.add('is-invalid');
        if (capErr) { capErr.textContent = 'Line below seal must be 120 characters or less.'; capErr.style.display = 'block'; }
        return;
      }
      if (value === (currentSealCaption || '')) {
        closeSealModal();
        return;
      }

      if (applyBtn) applyBtn.disabled = true;
      var formData = new FormData();
      formData.append('caption', value);
      formData.append('_token', '{{ csrf_token() }}');

      fetch('{{ route("accounts.invoices.seal.caption") }}', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: formData
      })
      .then(function(res) { return res.json().then(function(data) { return { ok: res.ok, data: data }; }); })
      .then(function(r) {
        if (applyBtn) applyBtn.disabled = false;
        if (!r.ok || !r.data.success) {
          var msg = (r.data.errors && r.data.errors.caption && r.data.errors.caption[0]) || r.data.message || 'Could not save the line below seal.';
          if (capInput) capInput.classList.add('is-invalid');
          if (capErr) { capErr.textContent = msg; capErr.style.display = 'block'; }
          return;
        }
        currentSealCaption = r.data.caption || '';
        if (capInput) capInput.classList.remove('is-invalid');
        if (capErr) capErr.style.display = 'none';
        applySealToInvoices();
        closeSealModal();
      })
      .catch(function() {
        if (applyBtn) applyBtn.disabled = false;
        if (capInput) capInput.classList.add('is-invalid');
        if (capErr) { capErr.textContent = 'Could not save the line below seal. Check your connection and try again.'; capErr.style.display = 'block'; }
      });
    };

    window.handleSealBackdropClick = function(event) {
      if (event.target && event.target.id === 'sealModal') {
        closeSealModal();
      }
    };

    window.selectSealMode = function(mode) {
      if (mode === 'digital' && !currentSealUrl) {
        // Show upload section and auto-trigger picker
        document.getElementById('sealUploadSection').style.display = 'block';
        document.getElementById('sealFileInput').click();
      }
      currentSealMode = mode;
      localStorage.setItem('gtms_invoice_seal_mode', mode);
      applySealToInvoices();
      syncSealModalUI();
    };

    window.handleSealFileSelected = function(event) {
      var file = event.target.files && event.target.files[0];
      if (!file) return;

      var formData = new FormData();
      formData.append('seal_image', file);
      formData.append('_token', '{{ csrf_token() }}');

      var loading = document.getElementById('sealUploadLoading');
      if (loading) loading.style.display = 'block';

      fetch('{{ route("accounts.invoices.seal.upload") }}', {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest'
        },
        body: formData
      })
      .then(function(res) { return res.json(); })
      .then(function(data) {
        if (loading) loading.style.display = 'none';
        if (data.success && data.url) {
          currentSealUrl = data.url;
          currentSealMode = 'digital';
          localStorage.setItem('gtms_invoice_seal_url', data.url);
          localStorage.setItem('gtms_invoice_seal_mode', 'digital');
          applySealToInvoices();
          syncSealModalUI();
        } else {
          GTMS.alert(data.message || 'Error uploading seal image.');
        }
      })
      .catch(function(err) {
        if (loading) loading.style.display = 'none';
        // Client-side fallback via FileReader if offline
        var reader = new FileReader();
        reader.onload = function(e) {
          currentSealUrl = e.target.result;
          currentSealMode = 'digital';
          localStorage.setItem('gtms_invoice_seal_url', e.target.result);
          localStorage.setItem('gtms_invoice_seal_mode', 'digital');
          applySealToInvoices();
          syncSealModalUI();
        };
        reader.readAsDataURL(file);
      });
    };

    window.deleteCustomSeal = async function() {
      if (!await GTMS.confirm('Are you sure you want to remove the uploaded seal? Invoices will revert to blank empty white space for manual physical stamping.')) {
        return;
      }

      fetch('{{ route("accounts.invoices.seal.remove") }}', {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-TOKEN': '{{ csrf_token() }}'
        }
      }).catch(function() {});

      currentSealUrl = '';
      currentSealMode = 'blank';
      localStorage.removeItem('gtms_invoice_seal_url');
      localStorage.setItem('gtms_invoice_seal_mode', 'blank');
      applySealToInvoices();
      syncSealModalUI();
    };

    function syncSealModalUI() {
      var radioBlank = document.getElementById('radio-mode-blank');
      var radioDigital = document.getElementById('radio-mode-digital');
      var cardBlank = document.getElementById('card-mode-blank');
      var cardDigital = document.getElementById('card-mode-digital');
      var uploadSec = document.getElementById('sealUploadSection');
      var previewBox = document.getElementById('sealPreviewContainer');
      var previewImg = document.getElementById('sealPreviewImg');
      var hint = document.getElementById('sealActiveModeHint');

      if (currentSealMode === 'blank' || !currentSealUrl) {
        if (radioBlank) radioBlank.checked = true;
        if (cardBlank) cardBlank.classList.add('selected');
        if (cardDigital) cardDigital.classList.remove('selected');
        if (hint) hint.innerHTML = 'Mode: <strong>Blank for Manual Stamping &amp; Signing</strong>';
      } else {
        if (radioDigital) radioDigital.checked = true;
        if (cardDigital) cardDigital.classList.add('selected');
        if (cardBlank) cardBlank.classList.remove('selected');
        if (hint) hint.innerHTML = 'Mode: <strong style="color:#059669;">Digital Seal Attached</strong>';
      }

      // Show upload section always if digital, or if preview exists
      if (uploadSec) {
        uploadSec.style.display = (currentSealMode === 'digital' || currentSealUrl) ? 'block' : 'block';
      }

      if (currentSealUrl) {
        if (previewBox) previewBox.style.display = 'flex';
        if (previewImg) previewImg.src = currentSealUrl;
      } else {
        if (previewBox) previewBox.style.display = 'none';
      }
    }

    function applySealToInvoices() {
      var slots = document.querySelectorAll('.invoice-seal-slot');
      slots.forEach(function(slot) {
        var img = slot.querySelector('.invoice-seal-img');
        var space = slot.querySelector('.seal-empty-space');

        // Caption directly under the seal slot (shown in both modes when set); line breaks show via white-space: pre-line
        var caption = slot.nextElementSibling;
        if (!caption || !caption.classList.contains('invoice-seal-caption')) {
          caption = document.createElement('div');
          caption.className = 'invoice-seal-caption';
          slot.insertAdjacentElement('afterend', caption);
        }
        caption.textContent = currentSealCaption || '';
        slot.classList.toggle('has-caption', !!currentSealCaption);

        if (currentSealMode === 'digital' && currentSealUrl) {
          if (img) {
            img.src = currentSealUrl;
            img.style.display = 'block';
          }
          if (space) {
            space.style.display = 'none';
          }
        } else {
          // BLANK MODE (Default & Empty White Space)
          if (img) {
            img.style.display = 'none';
          }
          if (space) {
            space.style.display = 'block';
          }
        }
      });

      // Update toolbar action button badge
      var btn = document.getElementById('sealActionBtn');
      var label = document.getElementById('sealStatusLabel');
      if (btn && label) {
        if (currentSealMode === 'digital' && currentSealUrl) {
          btn.classList.remove('blank-mode');
          label.textContent = 'Seal: Digital Attached';
        } else {
          btn.classList.add('blank-mode');
          label.textContent = 'Seal: Blank (Manual)';
        }
      }
    }

    // Initialize immediately on DOM load
    document.addEventListener('DOMContentLoaded', function() {
      applySealToInvoices();
    });

    // Also apply right away in case DOM is already ready
    applySealToInvoices();
  })();
</script>
