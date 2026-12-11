<!-- REMITTANCE BANK ACCOUNT PICKER MODAL (STANDALONE PRINT DIALOG) -->
<style>
  .bank-modal-backdrop {
    --bank-picker-inset: clamp(14px, 3vw, 22px);
    --bank-picker-surface: linear-gradient(125deg, #e5f8f3, #f0ebff);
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
  .bank-modal-backdrop.show {
    display: flex;
  }
  .bank-modal-box {
    background: #ffffff;
    border-radius: 14px;
    width: 100%;
    max-width: 680px;
    max-height: calc(100dvh - 24px);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
    overflow: hidden;
    animation: bankModalFadeIn 0.2s ease-out;
    display: flex;
    flex-direction: column;
  }
  @keyframes bankModalFadeIn {
    from { opacity: 0; transform: scale(0.97); }
    to { opacity: 1; transform: scale(1); }
  }
  .bank-modal-header {
    padding: 14px var(--bank-picker-inset);
    background: var(--bank-picker-surface);
    color: #172554;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
  }
  .bank-modal-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    display: flex;
    align-items: center;
    gap: 8px;
    letter-spacing: 0.3px;
  }
  .bank-modal-header h3 i { flex: 0 0 auto; padding: 8px; border-radius: 8px; color: #0f6656; background: #def5ee; }
  .bank-modal-close {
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
  .bank-modal-close:hover {
    background: #ddd3ff;
  }
  .bank-modal-body {
    padding: var(--bank-picker-inset);
    min-height: 0;
    overflow-y: auto;
    background: #f8fafc;
  }
  .bank-card-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
  }
  @media (min-width: 560px) {
    .bank-card-grid {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  .bank-picker-card {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px 16px;
    display: flex;
    align-items: flex-start;
    gap: 12px;
    cursor: pointer;
    transition: translate .2s ease, border-color .2s ease, background-color .2s ease, box-shadow .2s ease;
    background: #ffffff;
    position: relative;
  }
  .bank-picker-card:hover {
    border-color: #83cdbb;
    background: #f1fbf8;
    box-shadow: 0 10px 20px -10px rgb(15 118 110 / .45);
  }
  .bank-picker-card.selected {
    border-color: #9d89e8;
    background: #f2edff;
    box-shadow: 0 4px 14px rgb(93 63 178 / .16);
  }
  .bank-picker-card input[type="radio"] {
    margin-top: 3px;
    flex: 0 0 auto;
    cursor: pointer;
    accent-color: #4930a3;
    width: 17px;
    height: 17px;
  }
  .bank-picker-card-content { flex: 1; min-width: 0; overflow-wrap: anywhere; }
  .bank-picker-card-title { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; margin-bottom: 5px; }
  .bank-picker-selected-star { display: none; color: #946000; }
  .bank-picker-card.selected .bank-picker-selected-star { display: inline; }
  .bank-modal-footer {
    padding: 12px var(--bank-picker-inset);
    background: #ffffff;
    border-top: 1px solid #e2e8f0;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
  }
  .bank-modal-footer .action-btn { margin-inline-start: auto; }
  @media (prefers-reduced-motion: no-preference) {
    .bank-modal-box :is(.bank-picker-card, .bank-modal-close, .action-btn) { position: relative; }
    .bank-modal-box :is(.bank-picker-card, .bank-modal-close, .action-btn)::before {
      content: '';
      position: absolute;
      inset: 0;
      border-radius: inherit;
      pointer-events: none;
      background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-size) no-repeat;
      transition: background-position var(--hover-light-motion);
    }
    .bank-modal-box :is(.bank-picker-card, .bank-modal-close, .action-btn):is(:hover, :focus-within)::before { background-position: var(--hover-light-end); }
    .bank-picker-card:hover { translate: 0 -2px; }
  }
  @media (prefers-reduced-motion: reduce) {
    .bank-modal-box { animation: none; }
    .bank-picker-card { transition: none; }
  }
  .bank-toast-notice {
    position: fixed;
    bottom: 24px;
    right: 24px;
    background: #0f172a;
    color: #f8fafc;
    padding: 12px 20px;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.3);
    font-family: system-ui, -apple-system, sans-serif;
    font-size: 13px;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 100005;
    opacity: 0;
    transform: translateY(12px);
    transition: all 0.25s ease;
    pointer-events: none;
    border-left: 4px solid #3b82f6;
  }
  .bank-toast-notice.show {
    opacity: 1;
    transform: translateY(0);
  }
</style>

<!-- MODAL MARKUP -->
<div class="bank-modal-backdrop" id="bankPickerModalBackdrop" onclick="if(event.target===this) closeBankPickerModal()">
  <div class="bank-modal-box">
    <div class="bank-modal-header">
      <h3>
        <i class="fas fa-university" aria-hidden="true"></i>
        Official Remittance Bank Account
      </h3>
      <button type="button" class="bank-modal-close" onclick="closeBankPickerModal()" aria-label="Close bank picker">&times;</button>
    </div>

    <div class="bank-modal-body">
      <div style="font-size: 13px; color: #475569; margin-bottom: 14px;">
        Select the GTMS corporate bank account to be printed on this invoice (Tax Invoice &amp; Proforma Invoice):
      </div>

      <div class="bank-card-grid" id="bankPickerCardsGrid">
        @foreach($bankAccounts as $acc)
          @php
            $isSelected = ($selectedBankAccount->id == $acc->id);
          @endphp
          <div class="bank-picker-card {{ $isSelected ? 'selected' : '' }}"
               id="bank_picker_card_{{ $acc->id }}"
               onclick="selectRemittanceBank({{ $acc->id }})">
            <input type="radio" name="modal_bank_account_id" id="rad_bank_{{ $acc->id }}" value="{{ $acc->id }}" aria-label="{{ $acc->bank_name }}" {{ $isSelected ? 'checked' : '' }}>
            <div class="bank-picker-card-content">
              <div class="bank-picker-card-title">
                <span style="font-weight: 700; color: #0f172a; font-size: 14px;">{{ $acc->bank_name }}</span>
                <span class="bank-picker-selected-star" title="Selected account" aria-hidden="true">★</span>
                @if($acc->is_default)
                  <span style="background: #dbeafe; color: #1e40af; border: 1px solid #bfdbfe; font-size: 10px; font-weight: 700; padding: 2px 6px; border-radius: 4px;">Default</span>
                @endif
              </div>
              <div style="font-size: 12px; color: #64748b; margin-bottom: 4px;">
                <strong>A/C Name:</strong> {{ $acc->account_name }}
              </div>
              <div style="font-size: 12.5px; font-family: monospace; font-weight: 700; color: #0f172a; margin-bottom: 2px;">
                <span>A/C: {{ $acc->account_number }}</span>
                <span style="color: #94a3b8; margin: 0 4px;">&bull;</span>
                <span style="color: #1e3a8a;">IFSC: {{ $acc->ifsc_code }}</span>
              </div>
              @if(!empty($acc->branch_name))
                <div style="font-size: 11.5px; color: #64748b;">
                  Branch: {{ $acc->branch_name }}
                </div>
              @endif
            </div>
          </div>
        @endforeach
      </div>
    </div>

    <div class="bank-modal-footer">
      <span style="font-size: 12px; color: #64748b;">
        <i class="fas fa-check-circle" style="color: #10b981;"></i> Click any bank card to apply and save immediately.
      </span>
      <button type="button" class="action-btn" onclick="closeBankPickerModal()" style="padding: 6px 16px; font-size: 12px;">
        Close
      </button>
    </div>
  </div>
</div>

<!-- FLOATING TOAST NOTICE -->
<div class="bank-toast-notice" id="bankToastNotice">
  <i class="fas fa-check-circle" style="color: #3b82f6; font-size: 16px;"></i>
  <span id="bankToastMessage">Remittance bank updated successfully.</span>
</div>

<script>
  // All bank accounts database JSON for client-side instant swapping
  const gtmsBankAccounts = @json($bankAccounts);

  function openBankPickerModal() {
    var modal = document.getElementById('bankPickerModalBackdrop');
    if (modal) modal.classList.add('show');
  }

  function closeBankPickerModal() {
    var modal = document.getElementById('bankPickerModalBackdrop');
    if (modal) modal.classList.remove('show');
  }

  function showBankToast(msg) {
    var toast = document.getElementById('bankToastNotice');
    var label = document.getElementById('bankToastMessage');
    if (toast && label) {
      label.textContent = msg;
      toast.classList.add('show');
      setTimeout(function () {
        toast.classList.remove('show');
      }, 3000);
    }
  }

  function selectRemittanceBank(bankId, isSilent) {
    const bank = gtmsBankAccounts.find(b => b.id == bankId);
    if (!bank) return;

    // 1. Highlight selected card in modal
    document.querySelectorAll('.bank-picker-card').forEach(card => card.classList.remove('selected'));
    const targetCard = document.getElementById('bank_picker_card_' + bankId);
    if (targetCard) {
      targetCard.classList.add('selected');
      const rad = targetCard.querySelector('input[type="radio"]');
      if (rad) rad.checked = true;
    }

    // 2. Sync toolbar select dropdown
    const selectEl = document.getElementById('toolbarBankSelect');
    if (selectEl) {
      selectEl.value = bankId;
      for (const option of selectEl.options) {
        const starred = option.selected || option.dataset.default === 'true';
        option.textContent = option.dataset.bankLabel + (starred ? ' ★' : '');
      }
    }

    // 3. Update top bar status display
    const statusLabel = document.getElementById('topBarBankNameDisplay');
    if (statusLabel) {
      statusLabel.textContent = bank.bank_name;
    }

    // 4. Update dynamic DOM elements across the invoice (TI and PI)
    const branchFull = bank.bank_name + (bank.branch_name ? '/ ' + bank.branch_name : '');

    document.querySelectorAll('.dyn-bank-acc-name').forEach(el => el.textContent = bank.account_name);
    document.querySelectorAll('.dyn-bank-acc-num').forEach(el => el.textContent = bank.account_number);
    document.querySelectorAll('.dyn-bank-branch-name').forEach(el => el.textContent = branchFull);
    document.querySelectorAll('.dyn-bank-ifsc-code').forEach(el => el.textContent = bank.ifsc_code);

    // 5. Update URL search query without full reload
    if (window.history && window.history.replaceState) {
      const u = new URL(window.location.href);
      u.searchParams.set('bank_account_id', bankId);
      window.history.replaceState(null, '', u.toString());
    }

    // 6. Update scope links to preserve bank_account_id
    document.querySelectorAll('.scope-link').forEach(link => {
      try {
        const u = new URL(link.href, window.location.origin);
        u.searchParams.set('bank_account_id', bankId);
        link.href = u.pathname + u.search;
      } catch (e) {}
    });

    // 7. Persist selection to server via AJAX (for this receipt)
    if (!isSilent) {
      fetch("{{ route('accounts.receipts.update-bank-account', $receipt->id) }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ bank_account_id: bankId })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
          showBankToast('Official Remittance Bank updated to ' + bank.bank_name + ' (A/C: ' + bank.account_number + ')');
        }
      })
      .catch(err => {
        console.warn('Bank account sync error:', err);
      });

      // Auto-close modal after selection
      setTimeout(closeBankPickerModal, 300);
    }
  }

  // Handle dropdown change event from action bar
  function switchBankAccount(val) {
    if (val) {
      selectRemittanceBank(val);
    }
  }
</script>
