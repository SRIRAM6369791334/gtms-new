<style>
  #taxbillLinesBtn[hidden] { display: none; }
  #taxbillLinesDialog {
    position: fixed;
    inset: 0;
    margin: auto;
    width: min(580px, calc(100% - 32px));
    max-height: calc(100dvh - 40px);
    padding: 0;
    border: 0;
    color: #0f172a;
    box-sizing: border-box;
    font: 14px system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
  }
  #taxbillLinesDialog:not([open]) { display: none; }
  #taxbillLinesDialog::backdrop {
    background: rgba(15, 23, 42, .75);
    backdrop-filter: blur(4px);
  }
  #taxbillLinesForm { display: flex; flex-direction: column; min-height: 0; }
  #taxbillLinesForm .seal-modal-header,
  #taxbillLinesForm .seal-modal-footer { flex: 0 0 auto; }
  #taxbillLinesForm .seal-modal-body { min-height: 0; }
  #taxbillLinesForm .seal-modal-footer { justify-content: flex-end; gap: 8px; }
  #taxbillLinesForm .seal-option-desc { margin: 0 0 14px; }
  .taxbill-line-card {
    min-width: 0;
    margin: 0 0 12px;
    padding: 14px 16px;
    background: #f8fafc;
    border: 2px solid #e2e8f0;
    border-radius: 10px;
  }
  .taxbill-line-card:last-of-type { margin-bottom: 0; }
  .taxbill-line-card:focus-within {
    border-color: #2563eb;
    background: #eff6ff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, .12);
  }
  .taxbill-line-card legend { float: left; width: 100%; padding: 0; margin-bottom: 10px; font-weight: 700; }
  .taxbill-lines-inputs { clear: both; display: grid; grid-template-columns: minmax(0, 2fr) minmax(0, 1fr); gap: 12px; }
  .taxbill-lines-inputs label { font-size: 13px; font-weight: 600; }
  .taxbill-lines-inputs input {
    display: block;
    width: 100%;
    min-height: 36px;
    margin-top: 4px;
    padding: 7px 9px;
    border: 1px solid #94a3b8;
    border-radius: 6px;
    box-sizing: border-box;
    background: #fff;
    color: inherit;
    font: inherit;
    font-weight: 400;
  }
  .taxbill-lines-inputs input:focus { outline: 2px solid #2563eb; outline-offset: -1px; }
  .taxbill-lines-cancel {
    padding: 8px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #fff;
    color: #334155;
    font: 600 13px system-ui, sans-serif;
    cursor: pointer;
  }
  .taxbill-lines-cancel:hover { background: #f1f5f9; }
  #taxbillLinesForm button:disabled { opacity: .6; cursor: wait; }
  #taxbillLinesError:not(:empty) { color: #b91c1c; margin-top: 12px; }
  @media print { #taxbillLinesDialog { display: none !important; } }
</style>

<dialog id="taxbillLinesDialog" class="seal-modal-box" aria-labelledby="taxbillLinesTitle">
  <form id="taxbillLinesForm" action="{{ route('accounts.receipts.update-taxbill-lines', $receipt) }}" method="post">
    @csrf
    @method('PATCH')
    <input type="hidden" name="scope" value="{{ $activeScope }}">
    <header class="seal-modal-header">
      <h3 id="taxbillLinesTitle"><i class="fas fa-pen" aria-hidden="true"></i> Edit HSN / SAC and Qty</h3>
      <button type="button" class="seal-modal-close" aria-label="Close">&times;</button>
    </header>
    <div class="seal-modal-body">
      <p class="seal-option-desc">Leave HSN / SAC empty to show a dash.</p>
      @foreach($tbItems as $index => $item)
        @php $line = $tbLineDetails[$index] ?? []; @endphp
        <fieldset class="taxbill-line-card">
          <legend>{{ $item['service_name'] }}</legend>
          <div class="taxbill-lines-inputs">
            <label>HSN / SAC
              <input type="text" inputmode="numeric" pattern="[0-9]{1,8}" maxlength="8" name="lines[{{ $index }}][hsn]"
                     value="{{ $line['hsn'] ?? '' }}" placeholder="-" data-old-default="{{ $item['sac'] ?? '998349' }}" @if($loop->first) autofocus @endif>
            </label>
            <!-- <label>Qty
              <input type="text" inputmode="decimal" pattern="[0-9]{1,12}(\.[0-9]{1,12})?" maxlength="25"
                     name="lines[{{ $index }}][qty]" value="{{ $line['qty'] ?? '1' }}" required>
            </label> -->
          </div>
        </fieldset>
      @endforeach
    </div>
    <div id="taxbillLinesError" role="alert"></div>
    <div class="seal-modal-footer">
      <button type="button" class="taxbill-lines-cancel" id="taxbillLinesCancel">Cancel</button>
      <button type="submit" class="seal-btn-primary"><i class="fas fa-check" aria-hidden="true"></i> Save changes</button>
    </div>
  </form>
</dialog>

<script>
  (() => {
    const dialog = document.getElementById('taxbillLinesDialog');
    const form = document.getElementById('taxbillLinesForm');
    const save = form.querySelector('[type="submit"]');
    const cancel = document.getElementById('taxbillLinesCancel');
    const close = form.querySelector('.seal-modal-close');
    const error = document.getElementById('taxbillLinesError');

    if (@json($activeScope === 'auto' && $tbLineDetails === [])) {
      try {
        const saved = JSON.parse(localStorage.getItem('gtmsTaxbillCells:{{ $receipt->id }}') || 'null');
        const lines = Array.isArray(saved) ? saved : saved?.cells;
        if (Array.isArray(lines)) {
          form.querySelectorAll('fieldset').forEach((row, index) => {
            const hsn = row.querySelector('[data-old-default]');
            const qty = row.querySelector('[inputmode="decimal"]');
            const oldHsn = String(lines[index]?.hsn ?? '');
            const oldQty = String(lines[index]?.qty ?? '').replace(/[,\s]/g, '');
            if (/^[0-9]{1,8}$/.test(oldHsn) && oldHsn !== hsn.dataset.oldDefault) {
              hsn.defaultValue = oldHsn;
            }
            if (/^[0-9]{1,12}(\.[0-9]{1,12})?$/.test(oldQty) && Number(oldQty) > 0) {
              qty.defaultValue = oldQty;
            }
          });
        }
      } catch {}
    }

    document.getElementById('taxbillLinesBtn').addEventListener('click', () => {
      form.reset();
      error.textContent = '';
      dialog.showModal();
    });
    cancel.addEventListener('click', () => dialog.close());
    close.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', event => {
      if (save.disabled) event.preventDefault();
    });

    form.addEventListener('submit', async event => {
      event.preventDefault();
      save.disabled = cancel.disabled = close.disabled = true;
      error.textContent = '';

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          headers: { Accept: 'application/json' },
          body: new FormData(form)
        });
        const data = await response.json();

        if (response.ok && data.success) {
          window.location.reload();
          return;
        }

        error.textContent = Object.values(data.errors ?? {}).flat()[0] || data.message || 'Could not save invoice lines.';
      } catch {
        error.textContent = 'Could not save invoice lines. Please try again.';
      }
      save.disabled = cancel.disabled = close.disabled = false;
    });
  })();
</script>
