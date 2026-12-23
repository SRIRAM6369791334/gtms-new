{{-- Add / Edit NABET Remittance Bank Account Modal --}}
<div class="modal gtms-workspace-modal fade" id="nabetAddBankModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-light">
        <h6 class="modal-title fw-bold text-dark" id="nb_modal_title"><i class="bi bi-bank2 text-primary me-2"></i>Add NABET Remittance Bank Account</h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="nabet_add_bank_form">
        <input type="hidden" id="nb_edit_id" value="">
        <div class="modal-body">
          <div class="alert alert-danger py-2 small d-none" id="nb_bank_err"></div>
          <div class="row g-3">
            <div class="col-12">
              <label class="lz-label">Bank Name <span class="text-danger">*</span></label>
              <input type="text" id="nb_bank_name" maxlength="150" class="form-control lz-input" placeholder="e.g. State Bank of India" required>
            </div>
            <div class="col-12">
              <label class="lz-label">Account Holder Name <span class="text-danger">*</span></label>
              <input type="text" id="nb_acc_name" maxlength="200" class="form-control lz-input" placeholder="e.g. Geo Technical Mining Solutions" required>
            </div>
            <div class="col-md-7">
              <label class="lz-label">Account Number <span class="text-danger">*</span></label>
              <input type="text" id="nb_acc_no" pattern="[A-Za-z0-9]{6,22}" minlength="6" maxlength="22" class="form-control lz-input font-monospace" placeholder="6-22 letters / digits" required>
            </div>
            <div class="col-md-5">
              <label class="lz-label">IFSC Code <span class="text-danger">*</span></label>
              <input type="text" id="nb_ifsc" pattern="[A-Za-z]{4}0[A-Za-z0-9]{6}" minlength="11" maxlength="11" class="form-control lz-input font-monospace text-uppercase" placeholder="e.g. SBIN0001234" required>
            </div>
            <div class="col-12">
              <label class="lz-label">Branch Name</label>
              <input type="text" id="nb_branch" maxlength="150" class="form-control lz-input" placeholder="Optional branch name">
            </div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" id="nb_default" value="1">
                <label class="form-check-label small fw-semibold" for="nb_default">Set as Default NABET Bank Account</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer bg-light">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy btn-sm px-4" id="nb_submit_btn">Save Bank Account</button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- Manage All NABET Bank Accounts Modal --}}
<div class="modal gtms-workspace-modal fade" id="nabetManageBanksModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header bg-light">
        <div>
          <h6 class="modal-title fw-bold text-dark mb-0"><i class="bi bi-bank text-primary me-2"></i>Manage NABET Bank Accounts</h6>
          <div class="small text-muted" style="font-size:0.75rem;">Standalone NABET remittance accounts used on NABET Tax &amp; Proforma Invoices.</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <span class="small fw-semibold text-muted" id="nb_manage_count">Loading accounts...</span>
          <button type="button" class="btn btn-sm btn-navy px-3" id="nb_btn_open_add">
            <i class="bi bi-plus-circle me-1"></i>Add Bank Account
          </button>
        </div>
        <div class="alert alert-danger py-2 small d-none" id="nb_manage_err"></div>
        <div id="nb_manage_list" class="d-flex flex-column gap-2"></div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
(function () {
    if (window.__nabetBankModalBound) return;
    window.__nabetBankModalBound = true;

    const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
    const urls = {
        index: @json(route('nabet.invoices.bank-accounts.index')),
        store: @json(route('nabet.invoices.bank-accounts.store')),
        base:  @json(url('/nabet/invoices/bank-accounts'))
    };

    let cachedAccounts = [];
    const esc = s => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

    function openAccountForm(acc) {
        const isEdit = !!(acc && acc.id);
        document.getElementById('nb_bank_err')?.classList.add('d-none');
        document.getElementById('nb_edit_id').value = isEdit ? acc.id : '';
        document.getElementById('nb_bank_name').value = isEdit ? (acc.bank_name || '') : '';
        document.getElementById('nb_acc_name').value = isEdit ? (acc.account_name || '') : '';
        document.getElementById('nb_acc_no').value = isEdit ? (acc.account_number || '') : '';
        document.getElementById('nb_ifsc').value = isEdit ? (acc.ifsc_code || '') : '';
        document.getElementById('nb_branch').value = isEdit ? (acc.branch_name || '') : '';
        document.getElementById('nb_default').checked = isEdit ? !!acc.is_default : false;
        document.getElementById('nb_modal_title').innerHTML = isEdit
            ? '<i class="bi bi-pencil-square text-primary me-2"></i>Edit NABET Bank Account'
            : '<i class="bi bi-bank2 text-primary me-2"></i>Add NABET Remittance Bank Account';
        document.getElementById('nb_submit_btn').textContent = isEdit ? 'Update Bank Account' : 'Save Bank Account';
        bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetAddBankModal')).show();
    }

    async function loadBankAccounts(notifyGrid = false, preferredId = null) {
        const listEl = document.getElementById('nb_manage_list');
        const countEl = document.getElementById('nb_manage_count');
        const res = await fetch(urls.index, { headers: { 'Accept': 'application/json' } });
        const data = await res.json().catch(() => ({ status: 0, accounts: [] }));
        cachedAccounts = Array.isArray(data.accounts) ? data.accounts : [];

        if (countEl) {
            countEl.textContent = `${cachedAccounts.length} Active Bank Account${cachedAccounts.length === 1 ? '' : 's'}`;
        }
        if (listEl) {
            listEl.innerHTML = cachedAccounts.length ? cachedAccounts.map(acc => `
              <div class="p-3 rounded-3 border bg-white d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="small">
                  <div class="d-flex align-items-center gap-2">
                    <strong class="text-dark">${esc(acc.bank_name)}</strong>
                    ${acc.is_default ? '<span class="badge bg-primary-subtle text-primary border">Default</span>' : ''}
                  </div>
                  <div class="text-muted">${esc(acc.account_name)}</div>
                  <div class="font-monospace fw-semibold text-dark mt-1">A/C: ${esc(acc.account_number)} &bull; <span class="text-primary">IFSC: ${esc(acc.ifsc_code)}</span></div>
                  ${acc.branch_name ? `<div class="text-muted" style="font-size:0.72rem;">Branch: ${esc(acc.branch_name)}</div>` : ''}
                </div>
                <div class="d-flex align-items-center gap-1 flex-wrap">
                  ${acc.is_default ? '' : `<button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 btn-nb-default" data-id="${acc.id}" title="Set Default"><i class="bi bi-star me-1"></i>Default</button>`}
                  <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 btn-nb-edit" data-id="${acc.id}" title="Edit"><i class="bi bi-pencil-square"></i></button>
                  <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2 btn-nb-del" data-id="${acc.id}" title="Delete"><i class="bi bi-trash3"></i></button>
                </div>
              </div>
            `).join('') : '<div class="alert alert-light border text-center small mb-0">No NABET bank accounts configured yet.</div>';
        }

        if (notifyGrid) {
            window.dispatchEvent(new CustomEvent('nabet:banks-updated', { detail: { accounts: cachedAccounts, preferredId } }));
        }
    }

    document.getElementById('nabetManageBanksModal')?.addEventListener('show.bs.modal', () => loadBankAccounts(false));
    // the invoice pages' own bank cards use this after deleting an account
    window.nabetReloadBanks = (preferredId = null) => loadBankAccounts(true, preferredId);
    document.getElementById('nb_btn_open_add')?.addEventListener('click', () => openAccountForm(null));
    document.querySelectorAll('[data-bs-target="#nabetAddBankModal"]').forEach(btn => {
        btn.addEventListener('click', () => openAccountForm(null));
    });

    document.getElementById('nabet_add_bank_form')?.addEventListener('submit', async function (e) {
        e.preventDefault();
        const err = document.getElementById('nb_bank_err');
        err.classList.add('d-none');
        const editId = document.getElementById('nb_edit_id').value;
        const bankName = document.getElementById('nb_bank_name').value.trim();
        const accName = document.getElementById('nb_acc_name').value.trim();
        const accNo = document.getElementById('nb_acc_no').value.trim();
        const ifsc = document.getElementById('nb_ifsc').value.trim().toUpperCase();
        const branch = document.getElementById('nb_branch').value.trim();

        const failBank = msg => { err.textContent = msg; err.classList.remove('d-none'); };
        if (bankName.length < 2) return failBank('Bank Name is required (minimum 2 characters).');
        if (accName.length < 2) return failBank('Account Holder Name is required.');
        if (!/^[A-Za-z0-9]{6,22}$/.test(accNo)) return failBank('Account Number must contain 6 to 22 letters or digits.');
        if (!/^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifsc)) return failBank('IFSC Code must be 11 characters (e.g. SBIN0001234).');

        const payload = {
            bank_name: bankName,
            account_name: accName,
            account_number: accNo,
            ifsc_code: ifsc,
            branch_name: branch,
            is_default: document.getElementById('nb_default').checked ? 1 : 0
        };
        const res = await fetch(editId ? `${urls.base}/${editId}` : urls.store, {
            method: editId ? 'PUT' : 'POST',
            headers: { 'X-CSRF-TOKEN': csrf(), 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await res.json().catch(() => ({ status: 0, message: 'Server error' }));
        if (res.ok && data.status === 1 && data.account) {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetAddBankModal')).hide();
            this.reset();
            await loadBankAccounts(true, data.account.id);
        } else {
            const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            err.textContent = firstErr || data.message || 'Could not save bank account.';
            err.classList.remove('d-none');
        }
    });

    document.getElementById('nb_manage_list')?.addEventListener('click', async function (e) {
        const manageErr = document.getElementById('nb_manage_err');
        manageErr.classList.add('d-none');

        const editBtn = e.target.closest('.btn-nb-edit');
        if (editBtn) {
            const acc = cachedAccounts.find(a => String(a.id) === String(editBtn.dataset.id));
            if (acc) openAccountForm(acc);
            return;
        }

        const defBtn = e.target.closest('.btn-nb-default');
        if (defBtn) {
            const res = await fetch(`${urls.base}/${defBtn.dataset.id}/default`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
            });
            if (res.ok) await loadBankAccounts(true, defBtn.dataset.id);
            return;
        }

        const delBtn = e.target.closest('.btn-nb-del');
        if (delBtn) {
            if (!await GTMS.confirm('Delete this NABET bank account?\n\nIt will no longer be shown for new invoices. Invoices that already use it are not changed.')) return;
            const res = await fetch(`${urls.base}/${delBtn.dataset.id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' }
            });
            if (res.ok) {
                await loadBankAccounts(true);
            } else {
                const data = await res.json().catch(() => ({}));
                manageErr.textContent = data.message || 'Could not delete bank account.';
                manageErr.classList.remove('d-none');
            }
        }
    });
})();
</script>
@endpush
