@extends('layouts.app')

@section('title', 'Receipt Voucher ' . $receipt->receipt_number . ' - GTMS Accounts')

@push('styles')
@include('pages.accounts.partials.theme')
<style>
    .receipt-container {
        max-width: 900px;
        margin: 0 auto;
    }
    .btn-navy {
        background-color: #0F1E4D;
        color: #ffffff;
        border: none;
    }
    .btn-navy:hover {
        background-color: #1a2f6c;
        color: #ffffff;
    }
    .voucher-banner {
        background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
        color: #fff;
        border-radius: 12px 12px 0 0;
        padding: 24px;
    }
    .amount-highlight-box {
        background-color: #ecfdf5;
        border: 2px solid #a7f3d0;
        border-radius: 10px;
        padding: 16px;
    }
    .detail-table td, .detail-table th {
        padding: 8px 12px;
        font-size: 0.9rem;
    }
    .words-box {
        background-color: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        padding: 12px 16px;
        font-size: 0.95rem;
        color: #0F1E4D;
    }
    .receipt-detail-page .receipt-container { max-width: 1040px; }
    .receipt-detail-page .accounts-heading {
        padding: clamp(.9rem, 2vw, 1.4rem);
        border: 1px solid var(--accounts-edge);
        border-radius: 16px;
        background: var(--proforma-gradient), var(--accounts-surface);
    }
    .receipt-detail-page .accounts-heading > div { gap: 1rem; }
    .receipt-detail-page .breadcrumb { margin-bottom: .6rem !important; }
    .receipt-detail-page .accounts-heading h4 { display: flex; align-items: center; gap: .65rem; }
    .receipt-detail-page .accounts-heading h4 i { margin-inline-end: 0 !important; }
    .receipt-detail-page .receipt-actions { flex-wrap: wrap; gap: .55rem !important; }
    .receipt-detail-page .receipt-actions :is(.btn, .btn-group) { min-height: 40px; }
    .receipt-detail-page .receipt-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
    }
    .receipt-detail-page .receipt-print-actions {
        align-items: stretch;
        border: 1px solid #46588e;
        border-radius: 10px;
        background: linear-gradient(135deg, #101d45, #1e3a80);
    }
    .receipt-detail-page .receipt-actions .receipt-print-actions > .btn {
        margin: 0 !important;
        border: 0 !important;
        background: transparent !important;
        box-shadow: none !important;
        color: #fff !important;
        translate: none;
    }
    .receipt-detail-page .receipt-actions .receipt-print-actions > .btn:first-child { border-radius: 9px 0 0 9px; }
    .receipt-detail-page .receipt-actions .receipt-print-actions > .dropdown-toggle-split {
        min-width: 38px;
        padding-inline: .75rem;
        border-inline-start: 1px solid rgb(255 255 255 / .32) !important;
        border-radius: 0 9px 9px 0;
    }
    .receipt-detail-page .receipt-actions .receipt-print-actions > .btn:is(:hover, :focus-visible, .show) {
        background: rgb(255 255 255 / .12) !important;
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .receipt-detail-page .receipt-print-actions { transition: translate .22s ease; }
        .receipt-detail-page .receipt-print-actions:hover { translate: 0 -2px; }
    }
    .receipt-detail-page .voucher-banner {
        padding: clamp(1rem, 2.6vw, 1.65rem);
        border-bottom: 1px solid var(--ink-100);
        background: var(--proforma-gradient), var(--accounts-surface);
        color: var(--navy-950);
    }
    .receipt-detail-page .voucher-banner > div { gap: .8rem; }
    .receipt-detail-page .voucher-banner .text-white { color: var(--navy-950) !important; }
    .receipt-detail-page .voucher-body { padding: clamp(.9rem, 2.8vw, 1.65rem) !important; }
    .receipt-detail-page .voucher-parties > div { display: flex; }
    .receipt-detail-page .receipt-party {
        width: 100%;
        min-width: 0;
        padding: .9rem 1rem;
        overflow-wrap: anywhere;
    }
    .receipt-detail-page .receipt-party,
    .receipt-detail-page .amount-highlight-box,
    .receipt-detail-page .words-box {
        border: 1px solid var(--ink-100);
        border-radius: 12px;
        background: var(--accounts-row);
        color: var(--navy-950);
    }
    .receipt-detail-page .amount-highlight-box { background: linear-gradient(120deg, rgb(45 212 191 / .16), transparent), var(--accounts-row); }
    .receipt-detail-page .words-box { background: linear-gradient(120deg, rgb(167 139 250 / .16), transparent), var(--accounts-row); }
    .receipt-detail-page .receipt-party > .bg-light { background: var(--paper-raised) !important; }
    .receipt-detail-page .voucher-table { border: 1px solid var(--ink-100); border-radius: 11px; }
    .receipt-detail-page .detail-table { margin: 0; }
    .receipt-detail-page :is(.detail-table, .receipt-schedule table) th {
        background: var(--proforma-lavender) !important;
        color: var(--proforma-lavender-ink);
    }
    .receipt-detail-page .detail-table td { overflow-wrap: anywhere; }
    .receipt-detail-page .receipt-schedule table { min-width: 38rem; }
    .receipt-detail-page .receipt-schedule .card-header { background: var(--proforma-gradient) !important; }
    .receipt-detail-page .receipt-footer { gap: .65rem; flex-wrap: wrap; }
    .receipt-detail-page .receipt-footer .btn { min-height: 38px; display: inline-flex; align-items: center; }
    .receipt-detail-page :is(button, a.btn, a.dropdown-item) {
        transition: translate .22s ease, box-shadow .22s ease, background-color .18s ease, border-color .18s ease, color .18s ease;
    }
    .receipt-detail-page.accounts-dashboard .btn:hover { transform: none; }
    :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card {
        --receipt-card-tone: 13 148 136;
        position: relative;
        isolation: isolate;
        transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .receipt-detail-page :is(.words-box, .receipt-schedule).receipt-light-card { --receipt-card-tone: 124 58 237; }
    :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card::before {
        content: '';
        position: absolute;
        z-index: -1;
        inset: 0;
        border-radius: inherit;
        background:
            var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat,
            radial-gradient(ellipse at top right, rgb(var(--receipt-card-tone) / .28), transparent 76%);
        opacity: 0;
        pointer-events: none;
    }
    @media (hover: hover) {
        :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card:hover {
            border-color: rgb(var(--receipt-card-tone) / .5) !important;
            box-shadow: 0 13px 27px -9px rgb(var(--receipt-card-tone) / .42), 0 0 15px rgb(var(--receipt-card-tone) / .12) !important;
        }
        :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card:hover::before { opacity: 1; }
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card:hover { transform: translateY(-3px); }
        :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card::before { transition: opacity .2s ease; }
        :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card:hover::before { --hover-light-from: var(--hover-light-start), center; background-position: var(--hover-light-end), center; animation: hover-light-enter var(--hover-light-motion); }
    }
    @media (prefers-reduced-motion: reduce) {
        :is(.receipt-detail-page, #changeReceiptBankModal) .receipt-light-card { transition: none; }
    }
    #changeReceiptBankModal .modal-content {
        max-height: calc(100dvh - 2 * var(--bs-modal-margin, .5rem));
        overflow: hidden;
        border-radius: 16px;
    }
    #changeReceiptBankModal form { display: flex; flex-direction: column; min-height: 0; }
    #changeReceiptBankModal :is(.modal-header, .modal-body) { background: var(--proforma-gradient), var(--proforma-modal-surface) !important; }
    #changeReceiptBankModal .modal-body { overflow-y: auto; }
    #changeReceiptBankModal .modal-title { color: var(--navy-950) !important; }
    #changeReceiptBankModal .modal-title i { padding: .45rem; border-radius: 7px; background: var(--proforma-mint); color: var(--proforma-mint-ink) !important; }
    #changeReceiptBankModal .btn-close { filter: none; }
    body[data-theme-version="dark"] #changeReceiptBankModal .btn-close { filter: invert(1); }
    #changeReceiptBankModal .receipt-light-card { height: 100%; background: var(--proforma-modal-surface) !important; overflow-wrap: anywhere; }
    #changeReceiptBankModal .receipt-light-card:has(input:checked) { border-color: #a796df !important; background: var(--proforma-lavender) !important; }
    #changeReceiptBankModal .modal-footer { flex-wrap: wrap; gap: .55rem; }
    #changeReceiptBankModal .modal-footer .btn { min-height: 38px; border-radius: 8px; }
</style>
@endpush

@section('main_content')
@include('pages.accounts.partials.dashboard_theme')
@include('pages.accounts.quotations.button_effects')
@include('pages.accounts.partials.receipt_popup_theme')

<div class="content-body default-height accounts-dashboard account-button-effects receipt-detail-page">
<div class="container-fluid py-3 px-4">
    <!-- Breadcrumb & Top Bar -->
    <div class="receipt-container mb-4 accounts-heading">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 text-dark small">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}" class="text-decoration-none text-muted">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('accounts.receipts.index') }}" class="text-decoration-none text-muted">Invoice Receipts</a></li>
                        <li class="breadcrumb-item active text-primary" aria-current="page">{{ $receipt->receipt_number }}</li>
                    </ol>
                </nav>
                <h4 class="mb-0 fw-bold text-dark">
                    <i class="fas fa-file-invoice text-primary me-2"></i>Official Money Receipt Voucher
                </h4>
            </div>
            <div class="d-flex receipt-actions">
                <a href="{{ route('accounts.receipts.index') }}" class="btn btn-outline-secondary btn-sm shadow-sm">
                    <i class="fas fa-arrow-left me-1"></i> Receipts List
                </a>
                <div class="btn-group receipt-print-actions shadow-sm" role="group" aria-label="Print invoice">
                    <a href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => 'tax']) }}" target="_blank" class="btn btn-primary btn-sm">
                        <i class="fas fa-print me-1"></i> Print Tax Invoice
                    </a>
                    <button type="button" class="btn btn-primary btn-sm dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false" title="Choose Invoice Format">
                        <span class="visually-hidden">Toggle Dropdown</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => 'proforma']) }}" target="_blank">
                                <i class="fas fa-file-alt text-warning me-2"></i> Proforma Invoice (PI)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => 'tax']) }}" target="_blank">
                                <i class="fas fa-receipt text-success me-2"></i> Tax Invoice (TI)
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => 'taxbill']) }}" target="_blank">
                                <i class="fas fa-file-invoice-dollar text-success me-2"></i> Invoice
                            </a>
                        </li>
                    </ul>
                </div>
                <button type="button" class="btn btn-outline-success btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#receiptVoucherExportModal">
                    <i class="fas fa-file-export me-1"></i> Export Voucher
                </button>
                @can('account.create')
                <a href="{{ route('accounts.payments.create') }}" class="btn btn-navy btn-sm shadow-sm">
                    <i class="fas fa-plus me-1"></i> New Payment
                </a>
                @endcan
            </div>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="receipt-container mb-4">
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    @endif

    <!-- Official Voucher Container -->
    <div class="receipt-container">
        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; overflow: hidden;">
            <!-- Voucher Header Banner -->
            <div class="voucher-banner">
                <div class="d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                            <span class="badge bg-warning text-dark fw-bold px-3 py-1">OFFICIAL MONEY RECEIPT</span>
                            @if($receipt->total_installments > 1)
                                <span class="badge bg-info text-dark fw-bold px-2 py-1">
                                    <i class="fas fa-layer-group me-1"></i> INSTALLMENT #{{ $receipt->installment_number }} OF {{ $receipt->total_installments }}
                                </span>
                            @endif
                        </div>
                        <h3 class="fw-bold mb-0 text-white">{{ $receipt->receipt_number }}</h3>
                        <div class="opacity-75 small mt-1">Granite / Mining Tracking Management System (GTMS) ERP</div>
                    </div>
                    <div class="text-sm-end mt-3 mt-sm-0">
                        <div class="small opacity-75">Date of Issuance</div>
                        <div class="fs-5 fw-bold text-white">
                            {{ $receipt->transaction_date ? $receipt->transaction_date->format('d F Y') : '-' }}
                        </div>
                        @if($receipt->balance_due > 0)
                            {{-- advance / part payment: the application still has money due --}}
                            <div class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle mt-1">
                                <i class="fas fa-hourglass-half me-1"></i> PART PAYMENT &bull; ₹ {{ inr($receipt->balance_due) }} DUE
                            </div>
                        @else
                            <div class="badge bg-success-subtle text-success border border-success-subtle mt-1">
                                <i class="fas fa-check-circle me-1"></i> TRANSACTION SETTLED
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="card-body voucher-body">
                <!-- Received From (Payer) & Application Ref Row -->
                <div class="row g-3 mb-4 voucher-parties">
                    <div class="col-md-6">
                      <div class="receipt-party receipt-light-card">
                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Received With Thanks From</h6>
                        <h5 class="fw-bold text-dark mb-1">
                            {{ $receipt->customer->company_name ?: $receipt->customer->customer_name }}
                        </h5>
                        @if($receipt->customer->company_name && $receipt->customer->customer_name)
                            <div class="text-secondary small mb-1">Contact: {{ $receipt->customer->customer_name }}</div>
                        @endif
                        <div class="text-dark small">
                            @if($receipt->customer->mobile_num)
                                <div><i class="fas fa-phone-alt me-1 text-secondary"></i> {{ $receipt->customer->mobile_num }}</div>
                            @endif
                            @if($receipt->customer->gstin)
                                <div><i class="fas fa-id-card me-1 text-secondary"></i> GSTIN: <strong>{{ $receipt->customer->gstin }}</strong></div>
                            @endif
                            @if($receipt->customer->address)
                                <div class="mt-1"><i class="fas fa-map-marker-alt me-1 text-secondary"></i> {{ $receipt->customer->address }}</div>
                            @endif
                        </div>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="receipt-party receipt-light-card">
                        <h6 class="text-uppercase text-muted fw-bold small mb-2">Statutory Service &amp; Application Reference</h6>
                        <div class="p-3 bg-light rounded border">
                            <div class="fw-bold text-primary mb-1">
                                {{ ucfirst($receipt->application_type ?: 'General Payment') }}
                            </div>
                            <div class="text-dark fw-semibold small">
                                Ref: {{ $receipt->application_reference }}
                            </div>
                            @if($receipt->application)
                                @php
                                    $app = $receipt->application;
                                    $concession = array_filter([$app->village ?? null, $app->taluk ?? null, $app->location ?? null]);
                                @endphp
                                @if(!empty($concession))
                                    <div class="text-dark small mt-1">
                                        <i class="fas fa-compass me-1"></i> Location: {{ implode(', ', $concession) }}
                                    </div>
                                @endif
                            @endif
                            @if($receipt->quotation)
                                <div class="text-dark small mt-1">
                                    <i class="fas fa-link me-1"></i> Linked Quotation:
                                    <a href="{{ route('accounts.quotations.show', $receipt->quotation->id) }}" class="text-decoration-none">
                                        {{ $receipt->quotation->quotation_number }}
                                    </a>
                                </div>
                            @endif
                        </div>
                      </div>
                    </div>
                </div>

                <!-- Prominent Amount Highlight Callout -->
                <div class="amount-highlight-box receipt-light-card mb-4">
                    <div class="row align-items-center">
                        <div class="col-sm-6">
                            <div class="text-success fw-bold text-uppercase small">Amount Received in Cash / Bank</div>
                            <h2 class="mb-0 fw-bold text-success financial-number">
                                ₹ {{ inr($receipt->amount_paid) }}
                            </h2>
                            @if((float) ($receipt->gst_amount ?? 0) > 0)
                                <div class="small fw-semibold text-muted mt-1">Fee ₹ {{ inr((float) $receipt->amount_paid - (float) $receipt->gst_amount) }} + GST ₹ {{ inr($receipt->gst_amount) }}</div>
                            @endif
                        </div>
                        <div class="col-sm-6 text-sm-end mt-2 mt-sm-0">
                            <span class="badge bg-white text-dark border px-3 py-2 fs-6">
                                <i class="fas fa-credit-card text-primary me-1"></i> Mode: {{ $receipt->payment_mode }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Amount in Words Box -->
                <div class="words-box receipt-light-card mb-4">
                    <div class="text-dark small fw-semibold text-uppercase mb-1">Indian Currency in Words:</div>
                    <div class="fw-bold fs-6">
                        {{ $receipt->amount_in_words }}
                    </div>
                </div>

                <!-- Financial Statement of Account Table -->
                <div class="table-responsive voucher-table mb-4">
                    <table class="table table-bordered detail-table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Transaction Parameter</th>
                                <th>Details / Audit Values</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="fw-semibold text-muted" style="width: 35%;">Payment Mode &amp; Method</td>
                                <td class="fw-bold text-dark">{{ $receipt->payment_mode }}</td>
                            </tr>
                            @php $isCashMode = strtolower(trim((string) $receipt->payment_mode)) === 'cash'; @endphp
                            @if(!$isCashMode)
                            <tr>
                                <td class="fw-semibold text-muted">Official Remittance Bank</td>
                                <td>
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1"><i class="fas fa-university me-1"></i> {{ $selectedBankAccount->bank_name ?? 'Indian Overseas Bank' }}</span>
                                            <span class="fw-bold text-dark font-monospace">A/C: {{ $selectedBankAccount->account_number ?? '107302000001265' }}</span>
                                            <span class="text-secondary small">&bull; IFSC: {{ $selectedBankAccount->ifsc_code ?? 'IOBA0001073' }}</span>
                                            @if(!empty($selectedBankAccount->branch_name))
                                                <span class="text-muted small">({{ $selectedBankAccount->branch_name }})</span>
                                            @endif
                                        </div>
                                        @can('receipt.edit')
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" style="font-size: 0.72rem; height: 22px;" data-bs-toggle="modal" data-bs-target="#changeReceiptBankModal">
                                            <i class="fas fa-pen me-1"></i> Change
                                        </button>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @endif
                            @if($receipt->bank_name)
                            <tr>
                                <td class="fw-semibold text-muted">Issuing / Depository Bank</td>
                                <td>{{ $receipt->bank_name }}</td>
                            </tr>
                            @endif
                            @if($receipt->reference_number)
                            <tr>
                                <td class="fw-semibold text-muted">UTR / Cheque / Reference No</td>
                                <td class="fw-bold text-dark font-monospace">{{ $receipt->reference_number }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="fw-semibold text-muted">Previously Paid on Application</td>
                                <td class="financial-number">₹ {{ inr($receipt->previous_paid) }}</td>
                            </tr>
                            <tr>
                                <td class="fw-semibold text-muted">Current Amount Collected</td>
                                <td class="fw-bold text-success financial-number">₹ {{ inr($receipt->amount_paid) }}</td>
                            </tr>
                            @if((float) ($receipt->gst_amount ?? 0) > 0)
                            <tr>
                                <td class="fw-semibold text-muted">&nbsp;&nbsp;of which GST</td>
                                <td class="financial-number">₹ {{ inr($receipt->gst_amount) }}</td>
                            </tr>
                            @endif
                            <tr>
                                <td class="fw-semibold text-muted">Remaining Balance Due</td>
                                <td class="financial-number">
                                    @if($receipt->balance_due > 0)
                                        <span class="fw-bold text-danger financial-number">₹ {{ inr($receipt->balance_due) }}</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success">Fully Settled (₹ 0.00)</span>
                                    @endif
                                </td>
                            </tr>
                            @if($receipt->notes)
                            <tr>
                                <td class="fw-semibold text-muted">Officer Remarks / Narration</td>
                                <td class="text-secondary fst-italic">{{ $receipt->notes }}</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>

                @if(isset($siblingReceipts) && $siblingReceipts->count() > 1)
                <!-- Complete Application Installment Chain Schedule -->
                <div class="mb-4">
                    <div class="card receipt-schedule receipt-light-card border rounded-3 overflow-hidden shadow-sm">
                        <div class="card-header py-2.5 px-3 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <span class="fw-bold text-dark small">
                                <i class="fas fa-layer-group text-primary me-1"></i> Application Payment Schedule &amp; Installment Chain ({{ $siblingReceipts->count() }} Payments Recorded)
                            </span>
                            <span class="badge bg-primary text-white" style="font-size: 0.70rem;">
                                Active: Installment #{{ $receipt->installment_number }}
                            </span>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0" style="font-size: 0.82rem;">
                                <thead class="table-light text-uppercase text-muted" style="font-size: 0.70rem;">
                                    <tr>
                                        <th class="ps-3 py-2">Installment #</th>
                                        <th>Date</th>
                                        <th>Receipt #</th>
                                        <th>Mode</th>
                                        <th class="text-end">Amount Paid</th>
                                        <th class="text-end">Balance After</th>
                                        <th class="text-center pe-3">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($siblingReceipts as $idx => $sRec)
                                        <tr class="{{ $sRec->id === $receipt->id ? 'table-primary bg-primary-subtle fw-semibold' : '' }}">
                                            <td class="ps-3 py-2">
                                                <span class="badge {{ $sRec->id === $receipt->id ? 'bg-primary text-white' : 'bg-light text-dark border' }}">
                                                    Installment #{{ $idx + 1 }}
                                                </span>
                                                @if($sRec->id === $receipt->id)
                                                    <span class="badge bg-dark text-white ms-1" style="font-size:0.65rem;">Active Voucher</span>
                                                @endif
                                            </td>
                                            <td>{{ $sRec->transaction_date ? $sRec->transaction_date->format('d M Y') : '-' }}</td>
                                            <td>
                                                <a href="{{ route('accounts.receipts.show', $sRec->id) }}" class="fw-bold text-decoration-none {{ $sRec->id === $receipt->id ? 'text-primary' : 'text-dark' }}">
                                                    {{ $sRec->receipt_number }}
                                                </a>
                                            </td>
                                            <td><span class="badge bg-light text-primary border">{{ $sRec->payment_mode }}</span></td>
                                            <td class="text-end text-success fw-bold">₹ {{ inr($sRec->amount_paid) }}</td>
                                            <td class="text-end {{ $sRec->balance_due > 0 ? 'text-danger' : 'text-success' }}">
                                                {{ $sRec->balance_due > 0 ? '₹ ' . inr($sRec->balance_due) : 'Settled' }}
                                            </td>
                                            <td class="text-center pe-3">
                                                <div class="btn-group btn-group-sm">
                                                    @if($sRec->id !== $receipt->id)
                                                        <a href="{{ route('accounts.receipts.show', $sRec->id) }}" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.72rem; height: 24px;" title="View Voucher">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                    @endif
                                                    <a href="{{ route('accounts.receipts.print', $sRec->id) }}" target="_blank" class="btn btn-outline-primary py-0 px-2" style="font-size: 0.72rem; height: 24px;" title="Print Voucher">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                @endif

                <!-- Audit Footnote & Signatory Zone -->
                <div class="row align-items-end mt-4 pt-3 border-top">
                    <div class="col-sm-7">
                        <div class="small text-muted">
                            <div><i class="fas fa-user-shield me-1"></i> Recorded By: <strong>{{ $receipt->creator->name ?? 'System Officer' }}</strong></div>
                            @if($receipt->branch)
                                <div><i class="fas fa-building me-1"></i> Branch: {{ $receipt->branch->name }}</div>
                            @endif
                            <div><i class="fas fa-clock me-1"></i> System Timestamp: {{ $receipt->created_at ? $receipt->created_at->format('d/m/Y H:i:s') : '-' }}</div>
                        </div>
                    </div>
                    <div class="col-sm-5 text-sm-end mt-3 mt-sm-0">
                        <div class="d-inline-block text-center">
                            <!-- @if(file_exists(public_path('images/invoices/gtms_stamp.png')))
                                <img src="{{ asset('images/invoices/gtms_stamp.png') }}" alt="GTMS Official Seal" style="max-height: 70px; opacity: 0.9;" class="mb-1">
                            @endif -->
                            <div class="fw-bold small text-dark">Authorized Signatory</div>
                            <div class="text-muted" style="font-size: 0.75rem;">Accounts Department &bull; GTMS</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Action Bar -->
            <div class="card-footer receipt-footer bg-light border-top py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="small text-muted">Computer-generated official receipt voucher issued under GTMS ERP.</span>
                <a href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => 'tax']) }}" target="_blank" class="btn btn-navy btn-sm">
                    <i class="fas fa-print me-1"></i> Print Tax Invoice
                </a>
            </div>
        </div>
    </div>
</div>
</div>

@if(!$isCashMode)
<!-- Change Remittance Bank Modal -->
<div class="modal fade" id="changeReceiptBankModal" tabindex="-1" aria-labelledby="changeReceiptBankModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-navy text-white py-3 px-4" style="background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);">
                <h5 class="modal-title fw-bold text-white fs-6" id="changeReceiptBankModalLabel">
                    <i class="fas fa-university me-2 text-warning"></i> Select Official Remittance Bank Account
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('accounts.receipts.update-bank-account', $receipt->id) }}" method="POST" id="formChangeReceiptBank">
                @csrf
                <div class="modal-body p-4 ">
                    <p class="text-muted small mb-3">
                        Select the official GTMS bank account to be printed on this receipt's Tax Invoice (TI) and Proforma Invoice (PI):
                    </p>
                    <div class="row g-2">
                        @foreach($bankAccounts as $acc)
                            @php $isCurrent = ($selectedBankAccount->id == $acc->id); @endphp
                            <div class="col-md-6">
                                <label class="receipt-light-card p-3 bg-white rounded border d-flex align-items-start gap-3 w-100 mb-0 {{ $isCurrent ? 'border-primary shadow-sm' : '' }}" style="cursor: pointer;">
                                    <input type="radio" name="bank_account_id" value="{{ $acc->id }}" class="form-check-input mt-1" {{ $isCurrent ? 'checked' : '' }}>
                                    <div class="flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fw-bold text-dark">{{ $acc->bank_name }}</span>
                                            @if($acc->is_default)
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle small" style="font-size: 0.65rem;">Default</span>
                                            @endif
                                        </div>
                                        <div class="small text-muted mb-1" style="font-size: 0.78rem;"><strong>A/C Name:</strong> {{ $acc->account_name }}</div>
                                        <div class="font-monospace fw-bold text-dark small">
                                            A/C: {{ $acc->account_number }} &bull; <span class="text-primary">IFSC: {{ $acc->ifsc_code }}</span>
                                        </div>
                                        @if($acc->branch_name)
                                            <div class="small text-secondary mt-1" style="font-size: 0.74rem;">Branch: {{ $acc->branch_name }}</div>
                                        @endif
                                    </div>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="modal-footer bg-white border-top py-2 px-4 d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-primary fw-semibold"><i class="fas fa-check me-1"></i> Save Bank Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@include('pages.accounts.partials.export_modal', [
    'id' => 'receiptVoucherExportModal',
    'title' => 'Money Receipt Voucher ' . $receipt->receipt_number,
    'tableSelector' => 'table.detail-table',
    'filename' => 'GTMS_Receipt_' . str_replace('/', '_', $receipt->receipt_number)
])
@endsection

@push('scripts')
@include('pages.accounts.partials.receipt_group_print_modal')
@endpush
