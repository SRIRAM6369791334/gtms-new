@extends('layouts.app')
@php $isEdit = isset($invoice) && $invoice; @endphp
@section('title', ($isEdit ? 'Edit ' . $invoice->invoice_no : 'Create NABET Invoice') . ' | GTMS')

@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="/css/nabet-ui.css?v=5" rel="stylesheet">
@endpush

@section('main_content')
@include('layouts.partials.workspace_theme')
<div class="content-body gtms-workspace default-height">
  <div class="container-fluid">
    <div id="gtms-nabet-invoice-create" class="lz-page nabet-page" style="max-width: 1100px;">

      <div class="nabet-top-bar">
        <div>
          <ul class="nabet-breadcrumb">
            <li><a href="{{ url('/dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li><a href="{{ route('nabet.directory') }}">NABET Accreditation</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li><a href="{{ route('nabet.invoices.index') }}">Invoices</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li class="fw-semibold text-dark">{{ $isEdit ? 'Edit ' . $invoice->invoice_no : 'Create Invoice' }}</li>
          </ul>
          <h4 class="fw-bold text-dark mb-0 mt-1">{{ $isEdit ? 'Edit Standalone NABET Invoice (' . $invoice->invoice_no . ')' : 'Create Standalone NABET Invoice' }}</h4>
        </div>
        <a href="{{ $isEdit ? route('nabet.invoices.show', $invoice->id) : route('nabet.invoices.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold">
          <i class="bi bi-arrow-left me-1"></i>{{ $isEdit ? 'Back to Invoice' : 'Back to Invoices' }}
        </a>
      </div>

      @if($errors->any())
        <div class="alert alert-danger py-2 px-3 small mb-3">
          <strong>Please fix the following errors:</strong>
          <ul class="mb-0 ps-3 mt-1">
            @foreach($errors->all() as $err)
              <li>{{ $err }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      <form method="POST" action="{{ $isEdit ? route('nabet.invoices.update', $invoice->id) : route('nabet.invoices.store') }}" id="nabet_invoice_form">
        @csrf
        @if($isEdit)
          @method('PUT')
        @endif

        <div class="card wizard-card lz-card">
          <div class="lz-head d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
              <div class="lz-eyebrow"><i class="bi bi-receipt-cutoff"></i> Standalone NABET Billing</div>
              <h5 class="lz-title mt-1 mb-0">Invoice Header &amp; Client Details</h5>
            </div>
            <span class="badge bg-dark font-monospace px-3 py-2" id="preview_inv_no">{{ $nextInvoiceNo }}</span>
          </div>

          <div class="row g-3 mb-4">
            @php
              $selAppId = old('nabet_application_id', $invoice?->nabet_application_id ?? $selectedApplication?->id);
              $selAppTotal = $selectedApplication ? round(max((float)($selectedApplication->applicable_amount ?? 0), (float)($selectedApplication->paid_amount ?? 0)), 2) : 0;
              $selAppPaid = $selectedApplication ? round((float)($selectedApplication->paid_amount ?? 0), 2) : 0;
              $selType  = old('invoice_type', $invoice?->invoice_type ?? ($selAppPaid > 0 ? 'tax_invoice' : 'tax_invoice'));
              $selDate  = old('invoice_date', $invoice?->invoice_date?->format('Y-m-d') ?? $selectedApplication?->transaction_date?->format('Y-m-d') ?? date('Y-m-d'));
              $selDue   = old('due_date', $invoice?->due_date?->format('Y-m-d') ?? date('Y-m-d', strtotime('+15 days')));
            @endphp
            <div class="col-md-6">
              <label class="lz-label" for="inv_app_id">NABET Application <span class="text-danger">*</span></label>
              <select name="nabet_application_id" id="inv_app_id" class="form-select" required>
                <option value="">— Select NABET Application —</option>
                @foreach($applications as $app)
                  <option value="{{ $app->id }}"
                          data-org="{{ $app->organization_name }}"
                          data-city="{{ $app->headquarters_location }}"
                          data-category="{{ $app->category_name ?: 'QCI–NABET Accreditation Consultancy' }}"
                          data-app-no="{{ $app->application_no }}"
                          data-app-amount="{{ (float) ($app->applicable_amount ?? 0) }}"
                          data-paid-amount="{{ (float) ($app->paid_amount ?? 0) }}"
                          data-pay-mode="{{ $app->payment_mode ?? '' }}"
                          data-txn-ref="{{ $app->transaction_ref ?? '' }}"
                          {{ (string)$selAppId === (string)$app->id ? 'selected' : '' }}>
                    {{ $app->application_no }} — {{ $app->organization_name ?: 'Untitled Organization' }} ({{ $app->category_code }})
                  </option>
                @endforeach
              </select>
            </div>
            <div class="col-md-3">
              <label class="lz-label" for="inv_type">Invoice Type <span class="text-danger">*</span></label>
              <select name="invoice_type" id="inv_type" class="form-select" required>
                <option value="tax_invoice" {{ $selType === 'tax_invoice' ? 'selected' : '' }}>Tax Invoice</option>
                <option value="proforma_invoice" {{ $selType === 'proforma_invoice' ? 'selected' : '' }}>Proforma Invoice</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="lz-label" for="inv_date">Invoice Date <span class="text-danger">*</span></label>
              <input type="date" name="invoice_date" id="inv_date" class="form-control lz-input" value="{{ $selDate }}" required>
            </div>

            <div class="col-md-5">
              <label class="lz-label" for="bill_to_name">Bill To Organization Name <span class="text-danger">*</span></label>
              <input type="text" name="bill_to_name" id="bill_to_name" maxlength="255" class="form-control lz-input @error('bill_to_name') is-invalid @enderror" value="{{ old('bill_to_name', $invoice?->bill_to_name ?? $selectedApplication?->organization_name) }}" placeholder="Organization Name" required>
            </div>
            <div class="col-md-4">
              <label class="lz-label" for="bill_to_gstin">Client GSTIN (Optional)</label>
              <input type="text" name="bill_to_gstin" id="bill_to_gstin" maxlength="15" pattern="[0-9]{2}[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}[1-9A-Za-z]{1}Z[0-9A-Za-z]{1}" class="form-control lz-input font-monospace text-uppercase @error('bill_to_gstin') is-invalid @enderror" value="{{ old('bill_to_gstin', $invoice?->bill_to_gstin) }}" placeholder="e.g. 33AAQFG5164R1ZN">
            </div>
            <div class="col-md-3">
              <label class="lz-label" for="inv_due_date">Due Date</label>
              <input type="date" name="due_date" id="inv_due_date" class="form-control lz-input @error('due_date') is-invalid @enderror" value="{{ $selDue }}">
            </div>
            <div class="col-12">
              <label class="lz-label" for="bill_to_address">Billing Address</label>
              <textarea name="bill_to_address" id="bill_to_address" maxlength="1000" rows="2" class="form-control lz-input @error('bill_to_address') is-invalid @enderror" placeholder="Registered office / billing address">{{ old('bill_to_address', $invoice?->bill_to_address ?? $selectedApplication?->headquarters_location) }}</textarea>
            </div>
          </div>

          {{-- STANDALONE NABET REMITTANCE BANK ACCOUNT SELECTOR --}}
          @php $defaultBankId = old('nabet_bank_account_id', $invoice?->nabet_bank_account_id ?? ($bankAccounts->first()?->id ?? null)); @endphp
          <div class="p-3 rounded-3 border mb-4" style="background:#f8fafc; border-color:#cbd5e1 !important;">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
              <div class="fw-bold text-dark small d-flex align-items-center gap-2">
                <i class="bi bi-bank2 text-primary fs-6"></i>
                <span>Official NABET Remittance Bank Account (Printed on A4 Invoice)</span>
              </div>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetManageBanksModal">
                  <i class="bi bi-sliders me-1"></i>Manage Accounts
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetAddBankModal">
                  <i class="bi bi-plus-circle me-1"></i>Add Bank Account
                </button>
              </div>
            </div>
            <div class="row g-2" id="nabetBankCardsGrid">
              @forelse($bankAccounts as $acc)
                @php $sel = ((string)$defaultBankId === (string)$acc->id); @endphp
                <div class="col-md-6">
                  <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-white w-100 mb-0 nabet-bank-card {{ $sel ? 'border-primary bg-primary-subtle' : '' }}" style="cursor:pointer;">
                    <input type="radio" name="nabet_bank_account_id" value="{{ $acc->id }}" class="form-check-input mt-1" {{ $sel ? 'checked' : '' }}>
                    <div class="flex-grow-1 small">
                      <div class="d-flex justify-content-between align-items-center">
                        <strong class="text-dark">{{ $acc->bank_name }}</strong>
                        @if($acc->is_default)<span class="badge bg-primary-subtle text-primary border">Default</span>@endif
                      </div>
                      <div class="text-muted">{{ $acc->account_name }}</div>
                      <div class="font-monospace fw-bold text-dark mt-1">A/C: {{ $acc->account_number }} &bull; <span class="text-primary">IFSC: {{ $acc->ifsc_code }}</span></div>
                      @if($acc->branch_name)<div class="text-muted" style="font-size:0.72rem;">Branch: {{ $acc->branch_name }}</div>@endif
                      <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 nabet-card-del" data-id="{{ $acc->id }}" data-label="{{ $acc->bank_name }} - {{ $acc->account_number }}" style="font-size:0.72rem;"><i class="bi bi-trash3 me-1"></i>Delete</button></div>
                    </div>
                  </label>
                </div>
              @empty
                <div class="col-12" id="nabetEmptyBankNotice">
                  <div class="alert alert-warning py-2 px-3 mb-0 small">
                    <i class="bi bi-info-circle me-1"></i>No NABET bank accounts added yet. Click <strong>Add Bank Account</strong> above to add one.
                  </div>
                </div>
              @endforelse
            </div>
          </div>

          {{-- LINE ITEMS TABLE --}}
          @php
            $prefillBasePrice = ($selAppTotal ?? 0) > 0 ? round($selAppTotal / 1.18, 2) : 25000;
            $prefillDesc = $selectedApplication
              ? (($selectedApplication->category_name ?: 'QCI–NABET Accreditation Consultancy') . ' (' . $selectedApplication->application_no . ')')
              : 'QCI–NABET Accreditation Consultancy & Documentation Fee';
            $formItems = old('items')
              ? collect(old('items'))->map(fn($it) => (object)$it)
              : (($isEdit && $invoice->items->count())
                  ? $invoice->items
                  : collect([(object)['description' => $prefillDesc, 'sac_code' => '998349', 'quantity' => 1, 'unit_price' => $prefillBasePrice]]));
          @endphp
          <div class="d-flex align-items-center justify-content-between mb-2">
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-list-check text-primary me-1"></i>Invoice Line Items</h6>
            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn_add_inv_row">
              <i class="bi bi-plus-circle me-1"></i>Add Line Item
            </button>
          </div>

          <div class="table-responsive border rounded-3 mb-4">
            <table class="table table-sm align-middle mb-0" id="inv_items_table">
              <thead class="bg-light">
                <tr>
                  <th style="width:45%;">Service / Fee Description <span class="text-danger">*</span></th>
                  <th style="width:14%;">SAC Code</th>
                  <th style="width:12%;">Qty</th>
                  <th style="width:15%;">Unit Price (₹)</th>
                  <th style="width:14%;" class="text-end">Amount (₹)</th>
                  <th style="width:40px;"></th>
                </tr>
              </thead>
              <tbody id="inv_items_tbody">
                @foreach($formItems as $idx => $item)
                  @php $lineAmt = (float)($item->quantity ?? 1) * (float)($item->unit_price ?? 0); @endphp
                  <tr class="inv-item-row">
                    <td><input type="text" name="items[{{ $idx }}][description]" class="form-control form-control-sm" value="{{ $item->description ?? '' }}" required></td>
                    <td><input type="text" name="items[{{ $idx }}][sac_code]" class="form-control form-control-sm font-monospace" value="{{ $item->sac_code ?? '998349' }}"></td>
                    <td><input type="number" name="items[{{ $idx }}][quantity]" class="form-control form-control-sm inv-qty" value="{{ (float)($item->quantity ?? 1) }}" min="0.01" step="0.01" required></td>
                    <td><input type="number" name="items[{{ $idx }}][unit_price]" class="form-control form-control-sm inv-price" value="{{ (float)($item->unit_price ?? 0) }}" min="0" step="0.01" required></td>
                    <td class="text-end fw-bold inv-line-total pe-2">{{ inr($lineAmt) }}</td>
                    <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-rm-inv-row"><i class="bi bi-x"></i></button></td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          {{-- TAX, PAYMENT & LIVE TOTALS --}}
          @php
            $selGst = (float) old('gst_rate', $invoice ? (float)$invoice->gst_rate : 18);
            $selInter = (bool) old('is_interstate', $invoice?->is_interstate ?? false);
            $selPaid = (float) old('paid_amount', $invoice ? (float)$invoice->paid_amount : ($selAppPaid ?? 0));
            $selMode = old('payment_mode', $invoice?->payment_mode ?? $selectedApplication?->payment_mode ?? 'Online Portal / NEFT / RTGS');
            $selRef = old('transaction_ref', $invoice?->transaction_ref ?? $selectedApplication?->transaction_ref);
          @endphp
          <div class="row g-4">
            <div class="col-md-6">
              <div class="p-3 rounded-3 border bg-light h-100">
                <div class="fw-bold text-dark small mb-3"><i class="bi bi-wallet2 text-primary me-1"></i>Tax &amp; Payment Details</div>
                <div class="row g-3">
                  <div class="col-sm-6">
                    <label class="lz-label">GST Rate (%)</label>
                    <select name="gst_rate" id="inv_gst_rate" class="form-select">
                      @foreach([0 => '0% (Exempt)', 5 => '5%', 12 => '12%', 18 => '18% (Standard)', 28 => '28%'] as $gVal => $gLbl)
                        <option value="{{ $gVal }}" {{ (int)$selGst === $gVal ? 'selected' : '' }}>{{ $gLbl }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-sm-6 d-flex align-items-end">
                    <div class="form-check mb-2">
                      <input class="form-check-input" type="checkbox" name="is_interstate" id="inv_interstate" value="1" {{ $selInter ? 'checked' : '' }}>
                      <label class="form-check-label small fw-semibold" for="inv_interstate">Interstate (IGST)</label>
                    </div>
                  </div>
                  <div class="col-sm-6">
                    <label class="lz-label">{{ $isEdit ? 'Paid Amount (₹)' : 'Initial Paid Amount (₹)' }}</label>
                    <input type="number" name="paid_amount" id="inv_paid_amount" class="form-control lz-input" value="{{ $selPaid }}" min="0" step="0.01">
                  </div>
                  <div class="col-sm-6">
                    <label class="lz-label">Payment Mode</label>
                    <select name="payment_mode" class="form-select">
                      @foreach(['Online Portal / NEFT / RTGS' => 'NEFT / RTGS / Online', 'UPI / Corporate Transfer' => 'UPI / Bank Transfer', 'Cheque / DD' => 'Cheque / DD'] as $pmVal => $pmLbl)
                        <option value="{{ $pmVal }}" {{ $selMode === $pmVal ? 'selected' : '' }}>{{ $pmLbl }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="col-12">
                    <label class="lz-label">Transaction / UTR Reference</label>
                    <input type="text" name="transaction_ref" class="form-control lz-input font-monospace" value="{{ $selRef }}" placeholder="Optional UTR / receipt ref">
                  </div>
                  <div class="col-12">
                    <label class="lz-label">Remarks / Terms</label>
                    <textarea name="notes" rows="2" class="form-control lz-input" placeholder="Payment terms or bank notes">{{ old('notes', $invoice?->notes) }}</textarea>
                  </div>
                </div>
              </div>
            </div>

            <div class="col-md-6">
              <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between">
                <div>
                  <div class="fw-bold text-dark small mb-3"><i class="bi bi-calculator text-primary me-1"></i>Live Invoice Summary</div>
                  <div class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">Subtotal</span>
                    <strong id="sum_subtotal">₹ 25,000.00</strong>
                  </div>
                  <div id="row_cgst" class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">CGST (<span id="lbl_half_gst">9</span>%)</span>
                    <strong id="sum_cgst">₹ 2,250.00</strong>
                  </div>
                  <div id="row_sgst" class="d-flex justify-content-between py-2 border-bottom small">
                    <span class="text-muted">SGST (<span id="lbl_half_gst2">9</span>%)</span>
                    <strong id="sum_sgst">₹ 2,250.00</strong>
                  </div>
                  <div id="row_igst" class="d-flex justify-content-between py-2 border-bottom small d-none">
                    <span class="text-muted">IGST (<span id="lbl_full_gst">18</span>%)</span>
                    <strong id="sum_igst">₹ 0.00</strong>
                  </div>
                  <div class="d-flex justify-content-between py-2 border-bottom">
                    <span class="fw-bold text-dark">Grand Total</span>
                    <strong class="fs-5 text-primary" id="sum_grand">₹ 29,500.00</strong>
                  </div>
                  <div class="d-flex justify-content-between py-2 small">
                    <span class="text-muted">Balance Due</span>
                    <strong class="text-danger" id="sum_balance">₹ 29,500.00</strong>
                  </div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top mt-3">
                  <a href="{{ $isEdit ? route('nabet.invoices.show', $invoice->id) : route('nabet.invoices.index') }}" class="btn btn-outline-secondary px-4">Cancel</a>
                  <button type="submit" class="btn btn-navy px-4"><i class="bi bi-check2-circle me-1"></i>{{ $isEdit ? 'Update Invoice' : 'Generate Invoice' }}</button>
                </div>
              </div>
            </div>
          </div>
        </div>
      </form>

    </div>
  </div>
</div>
@include('pages.nabet.invoices.partials.bank_modal')
@endsection

@push('scripts')
<script>
window.addEventListener('nabet:banks-updated', function (ev) {
    const grid = document.getElementById('nabetBankCardsGrid');
    if (!grid) return;
    const accounts = ev.detail?.accounts || [];
    const currentChecked = document.querySelector('input[name="nabet_bank_account_id"]:checked')?.value;
    const chosenId = ev.detail?.preferredId || currentChecked || accounts[0]?.id || null;
    const esc = s => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

    if (!accounts.length) {
        grid.innerHTML = `<div class="col-12" id="nabetEmptyBankNotice"><div class="alert alert-warning py-2 px-3 mb-0 small"><i class="bi bi-info-circle me-1"></i>No NABET bank accounts added yet. Click <strong>Add Bank Account</strong> above to add one.</div></div>`;
        return;
    }

    grid.innerHTML = accounts.map(acc => {
        const sel = String(chosenId) === String(acc.id);
        return `<div class="col-md-6">
          <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-white w-100 mb-0 nabet-bank-card ${sel ? 'border-primary bg-primary-subtle' : ''}" style="cursor:pointer;">
            <input type="radio" name="nabet_bank_account_id" value="${acc.id}" class="form-check-input mt-1" ${sel ? 'checked' : ''}>
            <div class="flex-grow-1 small">
              <div class="d-flex justify-content-between align-items-center">
                <strong class="text-dark">${esc(acc.bank_name)}</strong>
                ${acc.is_default ? '<span class="badge bg-primary-subtle text-primary border">Default</span>' : ''}
              </div>
              <div class="text-muted">${esc(acc.account_name)}</div>
              <div class="font-monospace fw-bold text-dark mt-1">A/C: ${esc(acc.account_number)} &bull; <span class="text-primary">IFSC: ${esc(acc.ifsc_code)}</span></div>
              ${acc.branch_name ? `<div class="text-muted" style="font-size:0.72rem;">Branch: ${esc(acc.branch_name)}</div>` : ''}
              <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 nabet-card-del" data-id="${acc.id}" data-label="${esc(acc.bank_name)} - ${esc(acc.account_number)}" style="font-size:0.72rem;"><i class="bi bi-trash3 me-1"></i>Delete</button></div>
            </div>
          </label>
        </div>`;
    }).join('');
});

// Delete a bank account straight from its card
document.getElementById('nabetBankCardsGrid')?.addEventListener('click', async function (e) {
    const btn = e.target.closest('.nabet-card-del');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    if (!confirm('Delete bank account "' + btn.dataset.label + '"?\n\nIt will no longer be shown for new invoices. Invoices that already use it are not changed.')) return;
    btn.disabled = true;
    const res = await fetch(@json(url('/nabet/invoices/bank-accounts')) + '/' + btn.dataset.id, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' }
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok || !data.status) {
        btn.disabled = false;
        alert(data.message || 'Could not delete the bank account.');
        return;
    }
    if (window.nabetReloadBanks) await window.nabetReloadBanks();
    else btn.closest('.col-md-6')?.remove();
});

document.getElementById('nabetBankCardsGrid')?.addEventListener('change', function(e) {
    if (!e.target.matches('input[name="nabet_bank_account_id"]')) return;
    document.querySelectorAll('#nabetBankCardsGrid .nabet-bank-card').forEach(el => el.classList.remove('border-primary', 'bg-primary-subtle'));
    e.target.closest('.nabet-bank-card')?.classList.add('border-primary', 'bg-primary-subtle');
});
</script>
<script>
(function () {
    let rowIdx = {{ $formItems->count() }};
    const fmt = n => '₹ ' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function recalc() {
        let sub = 0;
        document.querySelectorAll('#inv_items_tbody .inv-item-row').forEach(tr => {
            const q = parseFloat(tr.querySelector('.inv-qty').value) || 0;
            const p = parseFloat(tr.querySelector('.inv-price').value) || 0;
            const lt = q * p;
            sub += lt;
            tr.querySelector('.inv-line-total').textContent = lt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        });
        const rate = parseFloat(document.getElementById('inv_gst_rate').value) || 0;
        const inter = document.getElementById('inv_interstate').checked;
        const tax = (sub * rate) / 100;
        const grand = sub + tax;
        const paid = Math.min(grand, parseFloat(document.getElementById('inv_paid_amount').value) || 0);
        const bal = Math.max(0, grand - paid);

        document.getElementById('sum_subtotal').textContent = fmt(sub);
        document.getElementById('lbl_half_gst').textContent = (rate / 2);
        document.getElementById('lbl_half_gst2').textContent = (rate / 2);
        document.getElementById('lbl_full_gst').textContent = rate;
        document.getElementById('row_cgst').classList.toggle('d-none', inter);
        document.getElementById('row_sgst').classList.toggle('d-none', inter);
        document.getElementById('row_igst').classList.toggle('d-none', !inter);
        document.getElementById('sum_cgst').textContent = fmt(tax / 2);
        document.getElementById('sum_sgst').textContent = fmt(tax / 2);
        document.getElementById('sum_igst').textContent = fmt(tax);
        document.getElementById('sum_grand').textContent = fmt(grand);
        document.getElementById('sum_balance').textContent = fmt(bal);
    }

    document.getElementById('inv_app_id')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (opt?.dataset.org) document.getElementById('bill_to_name').value = opt.dataset.org;
        if (opt?.dataset.city) document.getElementById('bill_to_address').value = opt.dataset.city;
        const appTotal = Math.max(parseFloat(opt?.dataset.appAmount || 0) || 0, parseFloat(opt?.dataset.paidAmount || 0) || 0);
        if (appTotal > 0) {
            const gst = parseFloat(document.getElementById('inv_gst_rate')?.value || 18) || 0;
            const firstPrice = document.querySelector('#inv_items_tbody .inv-price');
            const firstDesc = document.querySelector('#inv_items_tbody input[name*="[description]"]');
            if (firstPrice) firstPrice.value = (appTotal / (1 + (gst / 100))).toFixed(2);
            if (firstDesc && opt?.dataset.category) {
                firstDesc.value = `${opt.dataset.category} (${opt.dataset.appNo || ''})`;
            }
            const paidEl = document.getElementById('inv_paid_amount');
            if (paidEl) paidEl.value = (parseFloat(opt?.dataset.paidAmount || 0) || 0).toFixed(2);
            const refEl = document.querySelector('input[name="transaction_ref"]');
            if (refEl && opt?.dataset.txnRef) refEl.value = opt.dataset.txnRef;
            recalc();
        }
    });

    document.getElementById('btn_add_inv_row')?.addEventListener('click', () => {
        const tr = document.createElement('tr');
        tr.className = 'inv-item-row';
        tr.innerHTML = `
          <td><input type="text" name="items[${rowIdx}][description]" class="form-control form-control-sm" placeholder="Service description" required></td>
          <td><input type="text" name="items[${rowIdx}][sac_code]" class="form-control form-control-sm font-monospace" value="998349"></td>
          <td><input type="number" name="items[${rowIdx}][quantity]" class="form-control form-control-sm inv-qty" value="1" min="0.01" step="0.01" required></td>
          <td><input type="number" name="items[${rowIdx}][unit_price]" class="form-control form-control-sm inv-price" value="0" min="0" step="0.01" required></td>
          <td class="text-end fw-bold inv-line-total pe-2">0.00</td>
          <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-rm-inv-row"><i class="bi bi-x"></i></button></td>`;
        document.getElementById('inv_items_tbody').appendChild(tr);
        rowIdx++;
        recalc();
    });

    document.getElementById('inv_items_tbody')?.addEventListener('input', recalc);
    document.getElementById('inv_items_tbody')?.addEventListener('click', e => {
        const btn = e.target.closest('.btn-rm-inv-row');
        if (!btn) return;
        if (document.querySelectorAll('#inv_items_tbody .inv-item-row').length > 1) {
            btn.closest('tr').remove();
            recalc();
        }
    });
    ['inv_gst_rate', 'inv_interstate', 'inv_paid_amount'].forEach(id => {
        document.getElementById(id)?.addEventListener('change', recalc);
        document.getElementById(id)?.addEventListener('input', recalc);
    });
    document.getElementById('bill_to_gstin')?.addEventListener('input', function () {
        this.value = this.value.toUpperCase().replace(/[^0-9A-Z]/g, '');
        this.classList.remove('is-invalid');
    });
    document.getElementById('nabet_invoice_form')?.addEventListener('submit', function (e) {
        const errors = [];
        const invDate = document.getElementById('inv_date')?.value || '';
        const dueDate = document.getElementById('inv_due_date')?.value || '';
        const gstinEl = document.getElementById('bill_to_gstin');
        const gstin = (gstinEl?.value || '').trim().toUpperCase();
        const billToEl = document.getElementById('bill_to_name');

        if (!document.getElementById('inv_app_id')?.value) errors.push('Please select a NABET Application.');
        if (!billToEl?.value.trim()) errors.push('Bill To Organization Name is required.');
        if (gstin && !/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/.test(gstin)) {
            gstinEl?.classList.add('is-invalid');
            errors.push('Client GSTIN must be a valid 15-character format (e.g. 33AAQFG5164R1ZN).');
        }
        if (invDate && dueDate && dueDate < invDate) {
            document.getElementById('inv_due_date')?.classList.add('is-invalid');
            errors.push('Due Date cannot be earlier than Invoice Date.');
        }

        let sub = 0;
        const rows = document.querySelectorAll('#inv_items_tbody .inv-item-row');
        if (!rows.length) errors.push('At least one invoice line item is required.');
        rows.forEach((tr, i) => {
            const desc = tr.querySelector('input[name*="[description]"]')?.value.trim();
            const qty = parseFloat(tr.querySelector('.inv-qty')?.value) || 0;
            const price = parseFloat(tr.querySelector('.inv-price')?.value);
            if (!desc) errors.push(`Line item #${i + 1}: Description is required.`);
            if (qty <= 0) errors.push(`Line item #${i + 1}: Quantity must be greater than 0.`);
            if (isNaN(price) || price < 0) errors.push(`Line item #${i + 1}: Unit Price must be 0 or greater.`);
            sub += qty * (isNaN(price) ? 0 : price);
        });
        const rate = parseFloat(document.getElementById('inv_gst_rate')?.value) || 0;
        const grand = sub + (sub * rate) / 100;
        const paid = parseFloat(document.getElementById('inv_paid_amount')?.value) || 0;
        if (paid < 0 || paid > grand + 0.01) {
            errors.push(`Paid Amount (₹${paid.toFixed(2)}) cannot exceed Grand Total (₹${grand.toFixed(2)}).`);
        }

        if (errors.length) {
            e.preventDefault();
            if (window.toastr) window.toastr.error(errors[0]);
            else alert(errors.join('\n'));
        }
    });
    recalc();
})();
</script>
@endpush
