@extends('layouts.app')

@php
    $isEdit = !is_null($tempTax);
    $v = function (string $field, $fallback = '') use ($tempTax, $defaults) {
        if (old($field) !== null) {
            return old($field);
        }
        if ($tempTax) {
            $val = $tempTax->{$field};
            if ($field === 'invoice_date' && $val) {
                return $val->format('Y-m-d');
            }
            return $val ?? $fallback;
        }
        return $defaults[$field] ?? $fallback;
    };

    $initialItems = old('items');
    if (!is_array($initialItems)) {
        if ($tempTax && $tempTax->items->isNotEmpty()) {
            $initialItems = $tempTax->items->map(fn ($it) => [
                'description_bullets' => $it->description_bullets,
                'sac_code'            => $it->sac_code,
                'qty'                 => rtrim(rtrim(number_format((float) ($it->qty ?? 1), 2, '.', ''), '0'), '.'),
                'amount'              => $it->amount,
            ])->toArray();
        } else {
            $initialItems = [[
                'description_bullets' => '',
                'sac_code'            => '',
                'qty'                 => '1',
                'amount'              => '',
            ]];
        }
    }
@endphp

@section('title', ($isEdit ? 'Edit Temp Tax Invoice ' . $tempTax->invoice_no : 'Generate Temp Tax Invoice') . ' • GTMS Accounts')

@push('styles')
@include('pages.accounts.partials.theme')
<style>
    .tpi-card {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        box-shadow: 0 2px 10px -2px rgba(15, 23, 42, 0.05);
        margin-bottom: 1.25rem;
    }
    .tpi-card-header {
        background: #F8FAFC;
        border-bottom: 1px solid #E2E8F0;
        padding: 0.9rem 1.25rem;
        font-weight: 700;
        color: #0F1E4D;
        border-radius: 12px 12px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.5rem;
    }
    .tpi-item-row {
        background: #F8FAFC;
        border: 1px solid #CBD5E1;
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 12px;
        position: relative;
    }
    .tpi-summary-box {
        background: #F8FAFC;
        border: 1px solid #CBD5E1;
        border-radius: 10px;
        padding: 16px 20px;
    }
</style>
@endpush

@section('main_content')
@include('layouts.partials.workspace_theme')
<div class="content-body gtms-workspace default-height">
<div class="container-fluid py-3 px-4" style="max-width: 1180px;">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 gtms-workspace-heading">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('accounts.receipts.proforma', ['tab' => 'temp-tax']) }}" class="text-decoration-none text-muted">Proforma Invoice (PI)</a></li>
                    <li class="breadcrumb-item active fw-semibold text-primary">{{ $isEdit ? 'Edit Temp TI' : 'New Temp TI' }}</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark">
                <i class="fas fa-file-alt text-primary me-2"></i>{{ $isEdit ? 'Edit Temp Tax Invoice' : 'Generate Temp Tax Invoice' }}
            </h4>
            <div class="small text-muted mt-1">
                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle me-1">Standalone Mode</span>
                Works for any client (even unregistered clients). Does <strong>not</strong> affect Ledger, Reports, Receipts, Tax Invoice, or Applications.
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('accounts.receipts.proforma', ['tab' => 'temp-tax']) }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Invoice List
            </a>
            @if($isEdit)
                <a href="{{ route('accounts.temp-tax.print', $tempTax->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-print me-1"></i> Print Current
                </a>
            @endif
        </div>
    </div>

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-1"></i> Please check the highlighted fields:</div>
            <ul class="mb-0 ps-3 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('accounts.temp-tax.update', $tempTax->id) : route('accounts.temp-tax.store') }}" id="tempPiForm" data-validate novalidate>
        @csrf
        @if($isEdit)
            @method('PUT')
        @else
            <input type="hidden" name="submission_token" value="{{ $submissionToken ?? old('submission_token') }}">
        @endif

        {{-- 1. Invoice Header & Meta --}}
        <div class="tpi-card">
            <div class="tpi-card-header">
                <span><i class="fas fa-hashtag me-2 text-primary"></i>1. Invoice No, Date &amp; Company GSTIN / PAN</span>
                <span class="badge bg-light text-dark border small">All fields are editable</span>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold">Tax Invoice No <span class="text-danger">*</span></label>
                        <input type="text" name="invoice_no" class="form-control form-control-sm fw-bold @error('invoice_no') is-invalid @enderror" minlength="3" maxlength="100" data-v-label="Tax Invoice No" value="{{ $v('invoice_no') }}" required>
                        @error('invoice_no')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold">Date <span class="text-danger">*</span></label>
                        <input type="date" name="invoice_date" class="form-control form-control-sm @error('invoice_date') is-invalid @enderror" data-v-label="Invoice Date" value="{{ $v('invoice_date') }}" required>
                        @error('invoice_date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold">Company GSTIN</label>
                        <input type="text" name="gstin" class="form-control form-control-sm font-monospace @error('gstin') is-invalid @enderror" data-v="gstin" data-v-label="Company GSTIN" placeholder="e.g. 33AAQFG5164R1ZN" value="{{ $v('gstin') }}">
                        @error('gstin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold">Company PAN</label>
                        <input type="text" name="pan" class="form-control form-control-sm font-monospace @error('pan') is-invalid @enderror" data-v="pan" data-v-label="Company PAN" placeholder="e.g. AAQFG5164R" value="{{ $v('pan') }}">
                        @error('pan')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Client Details (same rows as the Tax Invoice) --}}
        <div class="tpi-card">
            <div class="tpi-card-header">
                <span><i class="fas fa-user-tie me-2 text-primary"></i>2. Client Details</span>
                <div style="min-width: 260px;">
                    <select id="helper_customer_autofill" class="form-select form-select-sm" title="Optional quick-copy from existing customer">
                        <option value="">-- Optional: Quick-copy existing client --</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}"
                                    data-name="{{ $c->company_name ?: $c->customer_name }}"
                                    data-address="{{ $c->address ?: $c->area }}"
                                    data-gstin="{{ $c->gstin }}">
                                {{ $c->company_name ? $c->company_name . ' (' . $c->customer_name . ')' : $c->customer_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Client Name <span class="text-danger">*</span></label>
                        <input type="text" name="consignee_name" id="f_consignee_name" class="form-control form-control-sm @error('consignee_name') is-invalid @enderror" data-v="company" data-v-label="Client Name" placeholder="e.g. M/s. Sri Murugan Quarry / Thiru. K. Perumal" value="{{ $v('consignee_name') }}" required>
                        @error('consignee_name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">GSTIN (Client)</label>
                        <input type="text" name="consignee_gstin" id="f_consignee_gstin" class="form-control form-control-sm font-monospace @error('consignee_gstin') is-invalid @enderror" data-v="gstin" data-v-label="Client GSTIN" placeholder="Blank = Unregistered / Exempt" value="{{ $v('consignee_gstin') }}">
                        @error('consignee_gstin')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Client Address <span class="text-muted fw-normal">(Enter = new line in print)</span></label>
                        <textarea name="consignee_address" id="f_consignee_address" rows="3" class="form-control form-control-sm @error('consignee_address') is-invalid @enderror" data-v-label="Client Address" maxlength="1000" placeholder="KK Nagar, Mappedu (Post), Mappedu Village,&#10;Tiruvallur Taluk & District.">{{ $v('consignee_address') }}</textarea>
                        @error('consignee_address')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Work Authorized By <span class="text-muted fw-normal">(Enter = new line in print)</span></label>
                        <textarea name="work_authorized_by" rows="3" class="form-control form-control-sm @error('work_authorized_by') is-invalid @enderror" maxlength="1000" placeholder="Dr.S.Karuppannan,&#10;Managing Partner,&#10;Geo Technical Mining Solutions.">{{ $v('work_authorized_by') }}</textarea>
                        @error('work_authorized_by')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Particulars</label>
                        <input type="text" name="subject" class="form-control form-control-sm @error('subject') is-invalid @enderror" minlength="3" maxlength="1000" placeholder="e.g. Preparation of Mining Plan & DGPS Survey" value="{{ $v('subject') }}">
                        @error('subject')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Reference <span class="text-muted fw-normal">(Enter = new line in print)</span></label>
                        <textarea name="reference_details" rows="2" class="form-control form-control-sm @error('reference_details') is-invalid @enderror" maxlength="3000" placeholder="e.g. Rough Stone quarry lease at S.F.Nos. 102/1A, Alathur Village, Sankari Taluk, Salem District.">{{ old('reference_details') ?? ($tempTax ? trim(($tempTax->reference_mineral ?? '') . ' ' . ($tempTax->reference_details ?? '')) : '') }}</textarea>
                        @error('reference_details')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Dynamic Line Items --}}
        <div class="tpi-card">
            <div class="tpi-card-header">
                <span><i class="fas fa-list-ol me-2 text-primary"></i>3. Work Description &amp; Amount</span>
                <button type="button" class="btn btn-sm btn-navy" id="btnAddItemRow">
                    <i class="fas fa-plus me-1"></i> Add Item Row
                </button>
            </div>
            <div class="p-4">
                <div id="tpiItemsContainer">
                    @foreach($initialItems as $idx => $item)
                        <div class="tpi-item-row" data-row-index="{{ $idx }}">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge bg-primary-subtle text-primary border item-sl-badge">Sl. No. {{ $idx + 1 }}</span>
                                <button type="button" class="btn btn-xs btn-outline-danger btn-remove-item-row py-0 px-2" style="font-size: 0.75rem;">
                                    <i class="fas fa-trash-alt me-1"></i> Remove Row
                                </button>
                            </div>
                            <div class="row g-2">
                                <div class="col-md-7">
                                    <label class="form-label small fw-semibold mb-1">Work Description <span class="text-danger">*</span> <span class="text-muted fw-normal">(each new line becomes a bullet point in print)</span></label>
                                    <textarea name="items[{{ $idx }}][description_bullets]" rows="3" class="form-control form-control-sm @error("items.$idx.description_bullets") is-invalid @enderror" minlength="3" data-v-label="Work Description" placeholder="Enter work description lines (one bullet per line)..." required>{{ $item['description_bullets'] ?? '' }}</textarea>
                                    @error("items.$idx.description_bullets")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">HSN / SAC</label>
                                    <input type="text" name="items[{{ $idx }}][sac_code]" class="form-control form-control-sm font-monospace @error("items.$idx.sac_code") is-invalid @enderror" inputmode="numeric" maxlength="8" placeholder="998349" value="{{ $item['sac_code'] ?? '' }}">
                                    @error("items.$idx.sac_code")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-1">
                                    <label class="form-label small fw-semibold mb-1">Qty</label>
                                    <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][qty]" class="form-control form-control-sm text-center @error("items.$idx.qty") is-invalid @enderror" placeholder="1" value="{{ $item['qty'] ?? '1' }}">
                                    @error("items.$idx.qty")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-bold mb-1">Amount (₹) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" name="items[{{ $idx }}][amount]" class="form-control form-control-sm fw-bold text-end tpi-amount-input @error("items.$idx.amount") is-invalid @enderror" data-v="decimal" data-v-label="Amount" placeholder="0.00" value="{{ $item['amount'] ?? '' }}" required>
                                    @error("items.$idx.amount")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Totals & Tax Rate --}}
                <div class="row g-3 mt-2 align-items-stretch">
                    <div class="col-lg-7">
                        <div class="tpi-summary-box h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold text-uppercase text-primary mb-1">Total Amount in Words (Preview)</div>
                                <div class="fw-bold text-dark" id="tpiWordsPreview" style="font-family: Georgia, 'Times New Roman', serif; font-style: italic; font-size: 1rem;">
                                    "Zero Rupees Only"
                                </div>
                            </div>
                            <div class="mt-3">
                                <label class="form-label small fw-semibold mb-1">Internal Notes (Optional, not printed)</label>
                                <input type="text" name="notes" class="form-control form-control-sm" placeholder="Optional remark for your reference..." value="{{ $v('notes') }}">
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="tpi-summary-box h-100">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">Subtotal (Total):</span>
                                <span class="fw-bold financial-number" id="tpiSubtotalDisplay">₹ 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                                <span class="small fw-semibold text-muted">GST Rate (%):</span>
                                <div class="d-flex align-items-center gap-2">
                                    <select id="tpiGstPreset" class="form-select form-select-sm" style="width: 140px;">
                                        <option value="18">18% (SGST+CGST)</option>
                                        <option value="0">0% (No GST)</option>
                                        <option value="12">12% GST</option>
                                        <option value="5">5% GST</option>
                                        <option value="custom">Custom %</option>
                                    </select>
                                    <input type="number" step="0.01" min="0" max="100" name="gst_rate" id="tpiGstRate" class="form-control form-control-sm text-end fw-bold @error('gst_rate') is-invalid @enderror" style="width: 80px;" value="{{ $v('gst_rate', '18') }}" required>
                                </div>
                            </div>
                            @error('gst_rate')<div class="invalid-feedback d-block text-end mb-2">{{ $message }}</div>@enderror
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="small fw-semibold text-muted">SGST @ <span id="tpiHalfRate1">9</span>%:</span>
                                <span class="fw-bold financial-number" id="tpiSgstDisplay">₹ 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-semibold text-muted">CGST @ <span id="tpiHalfRate2">9</span>%:</span>
                                <span class="fw-bold financial-number" id="tpiGstDisplay">₹ 0.00</span>
                            </div>
                            <hr class="my-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-dark">Grand Total:</span>
                                <span class="fw-bold fs-5 text-primary financial-number" id="tpiGrandTotalDisplay">₹ 0.00</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Bank & Signatory --}}
        <div class="tpi-card">
            <div class="tpi-card-header">
                <span><i class="fas fa-university me-2 text-primary"></i>4. Bank Details (leave blank = Payment Mode: Cash)</span>
                <div style="min-width: 260px;">
                    <select id="helper_bank_autofill" class="form-select form-select-sm" title="Quick-copy from saved bank accounts">
                        <option value="">-- Quick-copy company bank account --</option>
                        @foreach($bankAccounts as $b)
                            <option value="{{ $b->id }}"
                                    data-accname="{{ $b->account_name }}"
                                    data-accnum="{{ $b->account_number }}"
                                    data-bank="{{ $b->bank_name }}{{ $b->branch_name ? '/ ' . $b->branch_name : '' }}"
                                    data-ifsc="{{ $b->ifsc_code }}">
                                {{ $b->bank_name }} (..{{ substr($b->account_number, -4) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold">Account Name</label>
                        <input type="text" name="bank_account_name" id="f_bank_acc_name" class="form-control form-control-sm" value="{{ $v('bank_account_name') }}">
                    </div>
                    <div class="col-md-3 col-sm-6">
                        <label class="form-label small fw-bold">Account No.</label>
                        <input type="text" name="bank_account_number" id="f_bank_acc_num" class="form-control form-control-sm font-monospace @error('bank_account_number') is-invalid @enderror" inputmode="numeric" maxlength="25" placeholder="6 to 25 digits" value="{{ $v('bank_account_number') }}">
                        @error('bank_account_number')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4 col-sm-6">
                        <label class="form-label small fw-bold">Bank / Branch</label>
                        <input type="text" name="bank_name_branch" id="f_bank_name_branch" class="form-control form-control-sm @error('bank_name_branch') is-invalid @enderror" maxlength="255" value="{{ $v('bank_name_branch') }}">
                        @error('bank_name_branch')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-2 col-sm-6">
                        <label class="form-label small fw-bold">IFSC Code</label>
                        <input type="text" name="bank_ifsc_code" id="f_bank_ifsc" class="form-control form-control-sm font-monospace text-uppercase @error('bank_ifsc_code') is-invalid @enderror" maxlength="11" placeholder="e.g. IOBA0001073" value="{{ $v('bank_ifsc_code') }}">
                        @error('bank_ifsc_code')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Action Footer --}}
        <div class="d-flex justify-content-end gap-2 pb-4 flex-wrap">
            <a href="{{ route('accounts.receipts.proforma', ['tab' => 'temp-tax']) }}" class="btn btn-light border">Cancel</a>
            <button type="submit" name="after_save" value="list" class="btn btn-outline-primary fw-semibold">
                <i class="fas fa-save me-1"></i> {{ $isEdit ? 'Update Temp TI' : 'Save Temp TI' }}
            </button>
            <button type="submit" name="after_save" value="print" class="btn btn-navy fw-semibold">
                <i class="fas fa-print me-1"></i> {{ $isEdit ? 'Update & Print A4' : 'Generate & Print A4' }}
            </button>
        </div>
    </form>
</div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const container = document.getElementById('tpiItemsContainer');
    const addBtn = document.getElementById('btnAddItemRow');
    const gstInput = document.getElementById('tpiGstRate');
    const gstPreset = document.getElementById('tpiGstPreset');

    function syncPresetSelect() {
        const val = String(parseFloat(gstInput.value || 0));
        if (['0', '5', '12', '18'].includes(val)) {
            gstPreset.value = val;
        } else {
            gstPreset.value = 'custom';
        }
    }
    syncPresetSelect();

    gstPreset.addEventListener('change', function () {
        if (this.value !== 'custom') {
            gstInput.value = this.value;
            recalcTotals();
        }
    });
    gstInput.addEventListener('input', function () {
        syncPresetSelect();
        recalcTotals();
    });

    function reindexRows() {
        const rows = container.querySelectorAll('.tpi-item-row');
        rows.forEach((row, idx) => {
            row.setAttribute('data-row-index', idx);
            const badge = row.querySelector('.item-sl-badge');
            if (badge) badge.textContent = 'Sl. No. ' + (idx + 1);
            row.querySelectorAll('[name]').forEach(el => {
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
            });
            const removeBtn = row.querySelector('.btn-remove-item-row');
            if (removeBtn) {
                removeBtn.disabled = rows.length <= 1;
            }
        });
    }

    function numberToIndianWords(num) {
        num = Math.round((parseFloat(num) || 0) * 100) / 100;
        let whole = Math.floor(num);
        const paise = Math.round((num - whole) * 100);
        const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        const under100 = (n) => n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
        const divs = [10000000, 100000, 1000, 100, 1];
        const labels = ['Crore', 'Lakh', 'Thousand', 'Hundred', ''];
        const parts = [];
        divs.forEach((d, i) => {
            if (whole >= d) {
                const v = Math.floor(whole / d);
                whole %= d;
                if (v > 0) {
                    const chunk = v < 100 ? under100(v) : ones[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' and ' + under100(v % 100) : '');
                    parts.push(chunk + (labels[i] ? ' ' + labels[i] : ''));
                }
            }
        });
        const str = parts.join(' ').trim() || 'Zero';
        const paiseStr = paise > 0 ? ' and ' + under100(paise) + ' Paise' : '';
        return str + ' Rupees' + paiseStr + ' Only';
    }

    function recalcTotals() {
        let subtotal = 0;
        container.querySelectorAll('.tpi-amount-input').forEach(inp => {
            subtotal += parseFloat(inp.value) || 0;
        });
        subtotal = Math.round(subtotal * 100) / 100;
        const rate = Math.max(0, parseFloat(gstInput.value) || 0);
        const gst = Math.round(subtotal * (rate / 100) * 100) / 100;
        const grand = Math.round((subtotal + gst) * 100) / 100;

        document.getElementById('tpiSubtotalDisplay').textContent = '₹ ' + subtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const sgst = Math.round((gst / 2) * 100) / 100;
        const cgst = Math.round((gst - sgst) * 100) / 100;
        const half = String(Math.round((rate / 2) * 100) / 100);
        document.getElementById('tpiHalfRate1').textContent = half;
        document.getElementById('tpiHalfRate2').textContent = half;
        document.getElementById('tpiSgstDisplay').textContent = '₹ ' + sgst.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('tpiGstDisplay').textContent = '₹ ' + cgst.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('tpiGrandTotalDisplay').textContent = '₹ ' + grand.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('tpiWordsPreview').textContent = '"' + numberToIndianWords(grand) + '"';
    }

    container.addEventListener('input', function (e) {
        if (e.target.classList.contains('tpi-amount-input')) {
            recalcTotals();
        }
    });

    container.addEventListener('click', function (e) {
        const btn = e.target.closest('.btn-remove-item-row');
        if (!btn) return;
        const rows = container.querySelectorAll('.tpi-item-row');
        if (rows.length <= 1) return;
        btn.closest('.tpi-item-row').remove();
        reindexRows();
        recalcTotals();
    });

    addBtn.addEventListener('click', function () {
        const idx = container.querySelectorAll('.tpi-item-row').length;
        const div = document.createElement('div');
        div.className = 'tpi-item-row';
        div.innerHTML = `
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="badge bg-primary-subtle text-primary border item-sl-badge">Sl. No. ${idx + 1}</span>
                <button type="button" class="btn btn-xs btn-outline-danger btn-remove-item-row py-0 px-2" style="font-size: 0.75rem;">
                    <i class="fas fa-trash-alt me-1"></i> Remove Row
                </button>
            </div>
            <div class="row g-2">
                <div class="col-md-7">
                    <label class="form-label small fw-semibold mb-1">Work Description <span class="text-danger">*</span> <span class="text-muted fw-normal">(each new line becomes a bullet point in print)</span></label>
                    <textarea name="items[${idx}][description_bullets]" rows="3" class="form-control form-control-sm" minlength="3" data-v-label="Work Description" placeholder="Enter work description lines (one bullet per line)..." required></textarea>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">HSN / SAC</label>
                    <input type="text" name="items[${idx}][sac_code]" class="form-control form-control-sm font-monospace" inputmode="numeric" maxlength="8" placeholder="998349">
                </div>
                <div class="col-md-1">
                    <label class="form-label small fw-semibold mb-1">Qty</label>
                    <input type="number" step="0.01" min="0.01" name="items[${idx}][qty]" class="form-control form-control-sm text-center" placeholder="1" value="1">
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-bold mb-1">Amount (₹) <span class="text-danger">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="items[${idx}][amount]" class="form-control form-control-sm fw-bold text-end tpi-amount-input" data-v="decimal" data-v-label="Amount" placeholder="0.00" required>
                </div>
            </div>
        `;
        container.appendChild(div);
        reindexRows();
        if (window.GTMSValidate) window.GTMSValidate.prepare(div);
    });

    // Optional Customer quick-copy helper (plain text copy only)
    const custHelper = document.getElementById('helper_customer_autofill');
    if (custHelper) {
        custHelper.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('f_consignee_name').value = opt.dataset.name || '';
            document.getElementById('f_consignee_address').value = opt.dataset.address || '';
            document.getElementById('f_consignee_gstin').value = (opt.dataset.gstin || '').toUpperCase();
        });
    }

    // Optional Bank quick-copy helper
    const bankHelper = document.getElementById('helper_bank_autofill');
    if (bankHelper) {
        bankHelper.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            if (!opt || !opt.value) return;
            document.getElementById('f_bank_acc_name').value = opt.dataset.accname || '';
            document.getElementById('f_bank_acc_num').value = opt.dataset.accnum || '';
            document.getElementById('f_bank_name_branch').value = opt.dataset.bank || '';
            document.getElementById('f_bank_ifsc').value = opt.dataset.ifsc || '';
        });
    }

    // Client-side validation for custom formats (Invoice No min, Amount > 0, GST 0-100, SAC, Bank A/C, IFSC)
    const form = document.getElementById('tempPiForm');
    if (form) {
        function setCustomErr(el, msg) {
            const parent = el.parentElement;
            let err = parent.querySelector('.tpi-custom-err');
            if (!err) {
                err = document.createElement('div');
                err.className = 'invalid-feedback d-block tpi-custom-err';
                el.insertAdjacentElement('afterend', err);
            }
            err.textContent = msg || '';
            el.classList.toggle('is-invalid', !!msg);
        }

        form.addEventListener('submit', function (e) {
            let firstBad = null;
            const checkCustom = (el, ok, msg) => {
                if (!el) return;
                setCustomErr(el, ok ? '' : msg);
                if (!ok && !firstBad) firstBad = el;
            };

            const invNo = form.querySelector('[name="invoice_no"]');
            if (invNo) checkCustom(invNo, invNo.value.trim().length >= 3, 'Invoice Number must be at least 3 characters.');

            const gstVal = parseFloat(gstInput.value);
            checkCustom(gstInput, !isNaN(gstVal) && gstVal >= 0 && gstVal <= 100, 'GST Rate must be between 0 and 100.');

            const accNum = document.getElementById('f_bank_acc_num');
            if (accNum && accNum.value.trim() !== '') {
                checkCustom(accNum, /^[0-9]{6,25}$/.test(accNum.value.trim()), 'Account No. must be 6 to 25 digits.');
            } else if (accNum) {
                setCustomErr(accNum, '');
            }

            const ifsc = document.getElementById('f_bank_ifsc');
            if (ifsc && ifsc.value.trim() !== '') {
                ifsc.value = ifsc.value.trim().toUpperCase();
                checkCustom(ifsc, /^[A-Z]{4}0[A-Z0-9]{6}$/.test(ifsc.value), 'IFSC must be 11 characters (e.g. IOBA0001073).');
            } else if (ifsc) {
                setCustomErr(ifsc, '');
            }

            container.querySelectorAll('.tpi-item-row').forEach(row => {
                const amt = row.querySelector('.tpi-amount-input');
                if (amt) {
                    const aVal = parseFloat(amt.value);
                    checkCustom(amt, !isNaN(aVal) && aVal >= 0.01, 'Amount must be greater than ₹0.00.');
                }

                const desc = row.querySelector('textarea[name*="[description_bullets]"]');
                if (desc) {
                    const hasLine = desc.value.split(/\r?\n/).some(l => l.trim().length > 0);
                    checkCustom(desc, hasLine && desc.value.trim().length >= 3, 'Enter at least 3 characters of description.');
                }
            });

            if (firstBad || e.defaultPrevented) {
                e.preventDefault();
                if (firstBad) {
                    firstBad.focus({ preventScroll: true });
                    firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                return;
            }

            if (form.dataset.submitting === '1') {
                e.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
        });

        window.addEventListener('pageshow', function () {
            form.dataset.submitting = '0';
        });
    }

    reindexRows();
    recalcTotals();
});
</script>
@endpush
