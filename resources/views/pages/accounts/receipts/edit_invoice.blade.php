@extends('layouts.app')

@php
    $eiSub = (float) ($invoiceData['subtotal'] ?? 0);
    // The Bill has no GST unless its GST box is ticked (then it uses the PI's rate)
    $eiBillGst = $activeType === 'bill' && !empty($invoiceData['billGst']);
    $eiBillRate = (float) ($billHalfRate ?? 0.09);
    $eiHalfRate = $activeType === 'bill' ? ($eiBillGst ? $eiBillRate : 0.0) : ($eiSub > 0 ? ((float) ($invoiceData['cgst'] ?? 0)) / $eiSub : 0.09);
    $eiRateLabel = round(($activeType === 'bill' ? $eiBillRate : $eiHalfRate) * 100, 2);
    $eiItems = collect($invoiceData['items'] ?? [])->values()->map(fn ($it, $i) => [
        'orig'         => $i,
        'service_name' => (string) ($it['service_name'] ?? ''),
        'ref'          => (string) ($it['ref'] ?? ''),
        'sac'          => (string) ($it['sac'] ?? ''),
        'bullets'      => array_values((array) ($it['bullets'] ?? [])),
        'amount'       => (float) ($it['amount'] ?? 0),
        'hsn'          => (string) ($lineDetails[$i]['hsn'] ?? ''),
        'qty'          => (string) ($lineDetails[$i]['qty'] ?? '1'),
    ])->all();
    // Document-wise details: what prints now, and the default a blank box brings back
    $eiDocs = [
        'workOrderVia'  => (string) ($invoiceData['workOrderVia'] ?? ''),
        'contactPerson' => (string) ($invoiceData['contactPerson'] ?? ''),
        'contactNo'     => (string) ($invoiceData['contactNo'] ?? ''),
        'authLines'     => implode("\n", (array) ($invoiceData['authLines'] ?? [])),
    ];
    $eiDocDefaults = [
        'workOrderVia'  => (string) ($docDefaults['workOrderVia'] ?? ''),
        'contactPerson' => (string) ($docDefaults['contactPerson'] ?? ''),
        'contactNo'     => (string) ($docDefaults['contactNo'] ?? ''),
        'authLines'     => implode("\n", (array) ($docDefaults['authLines'] ?? [])),
    ];
    $eiCustomer = $receipt->customer;
    $eiClient = $eiCustomer ? ($eiCustomer->company_name ?: $eiCustomer->customer_name) : '-';
    $eiCustomerGstinDefault = strtoupper(trim((string) ($eiCustomer?->gstin ?? '')));
    $eiCustomerGstin = array_key_exists('customerGstin', $invoiceData)
        ? (string) $invoiceData['customerGstin']
        : $eiCustomerGstinDefault;
    $eiTypeLabel = ['tax' => 'Tax Invoice', 'proforma' => 'Proforma Invoice', 'taxbill' => 'Invoice', 'bill' => 'Bill'][$activeType] ?? 'Invoice';
    // The four documents of this receipt; the switcher picks the one being edited
    $eiDocList = [
        'proforma' => ['label' => 'Proforma Invoice', 'short' => 'PI',      'no' => $invoiceData['piInvoiceNo'] ?? '-',  'icon' => 'fa-file-alt',            'color' => '#D97706'],
        'tax'      => ['label' => 'Tax Invoice',      'short' => 'TI',      'no' => $invoiceData['tiInvoiceNo'] ?? '-',  'icon' => 'fa-receipt',             'color' => '#059669'],
        'taxbill'  => ['label' => 'Invoice',          'short' => 'Invoice', 'no' => $invoiceData['invInvoiceNo'] ?? '-', 'icon' => 'fa-file-invoice-dollar', 'color' => '#2563EB'],
        'bill'     => ['label' => 'Bill',             'short' => 'Bill',    'no' => $receipt->receipt_number,              'icon' => 'fa-file-lines',          'color' => '#7C3AED'],
    ];
@endphp

@section('title', 'Edit ' . $eiTypeLabel . ' ' . ($eiDocList[$activeType]['no'] ?? '') . ' • GTMS Accounts')

@push('styles')
@include('pages.accounts.partials.theme')
<style>
    .ei-card { background: #fff; border: 1px solid #E2E8F0; border-radius: 12px; box-shadow: 0 2px 10px -2px rgba(15, 23, 42, .05); margin-bottom: 1.25rem; }
    .ei-card-header { background: #F8FAFC; border-bottom: 1px solid #E2E8F0; padding: .9rem 1.25rem; font-weight: 700; color: #0F1E4D; border-radius: 12px 12px 0 0;
        display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: .5rem; }
    .ei-hint { font-size: .75rem; color: #64748B; font-weight: 400; }
    #eiForm .invalid-feedback:not(:empty) { display: block; }
    #eiForm .ei-money > input.is-invalid { background-image: none; }
    .ei-info { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: .75rem 1.25rem; }
    .ei-info dt { font-size: .72rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #64748B; margin: 0; }
    .ei-info dd { margin: 2px 0 0; font-weight: 700; color: #0F172A; overflow-wrap: anywhere; }
    .ei-info dd.mono { font-family: ui-monospace, Consolas, monospace; font-size: .9rem; }

    .ei-item { background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 10px; margin-bottom: 12px; transition: border-color .15s, background .15s; }
    .ei-item:focus-within { border-color: #2563EB; background: #F5F9FF; box-shadow: 0 0 0 3px rgba(37, 99, 235, .12); }
    .ei-item.ei-flash { animation: eiFlash 1.2s ease-out; }
    @keyframes eiFlash { from { background: #DBEAFE; } to { background: #F8FAFC; } }
    .ei-item-head { display: flex; align-items: center; gap: .6rem; padding: .55rem .75rem .55rem 1rem; border-bottom: 1px solid #E2E8F0; }
    .ei-item-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; color: #334155; }
    .ei-item-name:empty::before { content: "New item"; color: #94A3B8; font-style: italic; font-weight: 400; }
    .ei-item-amt { font-weight: 700; color: #0F172A; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .ei-item-body { padding: 1rem; }
    .ei-money { position: relative; }
    .ei-money > span { position: absolute; left: .65rem; top: 50%; transform: translateY(-50%); color: #475569; font-weight: 600; pointer-events: none; }
    .ei-money > input { padding-left: 1.6rem; text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
    .ei-bullets, .ei-autogrow { overflow-y: hidden; resize: vertical; line-height: 1.45; }
    .ei-bullets { min-height: 76px; }
    .ei-only { margin-top: .75rem; padding: .6rem .75rem; border: 1px dashed #CBD5E1; border-radius: 8px; background: #fff; }
    .ei-only-title { font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #7C3AED; margin-bottom: .35rem; }
    .ei-doc-pane { height: 100%; padding: 1rem; border: 1px solid #E2E8F0; border-radius: 10px; background: #F8FAFC; }
    .ei-doc-title { display: flex; align-items: center; gap: .5rem; margin-bottom: .75rem; font-weight: 700; color: #0F1E4D; }
    .ei-doc-badge { font-size: .7rem; font-weight: 700; padding: .15rem .5rem; border-radius: 999px; background: #EDE9FE; color: #6D28D9; }
    .ei-default { font-size: .75rem; color: #64748B; margin-top: .25rem; display: flex; flex-wrap: wrap; gap: .25rem .5rem; align-items: baseline; }
    .ei-default button { border: 0; background: none; padding: 0; color: #2563EB; font-weight: 600; font-size: .75rem; text-decoration: underline; }
    .ei-default button[hidden] { display: none; }
    .ei-switch { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .6rem; }
    .ei-switch a { color: inherit; text-decoration: none; }
    .ei-switch .ei-sw-state { display: block; font-size: .7rem; font-weight: 600; margin-top: .1rem; }
    .ei-switch .ei-sw-state.same { color: #64748B; }
    .ei-switch .ei-sw-state.own { color: #B45309; }
    .ei-also { display: flex; flex-wrap: wrap; gap: .5rem .75rem; }
    .ei-also label { display: inline-flex; align-items: center; gap: .45rem; padding: .45rem .75rem; border: 1px solid #CBD5E1; border-radius: 8px; background: #fff; cursor: pointer; font-weight: 600; font-size: .85rem; }
    .ei-also label:has(input:checked) { border-color: #2563EB; background: #EFF6FF; color: #1D4ED8; }
    .ei-switch button, .ei-switch a { display: flex; align-items: center; gap: .65rem; text-align: left; padding: .7rem .85rem; border: 2px solid #E2E8F0; border-radius: 10px; background: #fff; transition: border-color .15s, box-shadow .15s, background .15s; }
    .ei-switch a:hover, .ei-switch button:hover { border-color: #93C5FD; }
    .ei-switch a i { font-size: 1.25rem; color: var(--doc-color); width: 1.4rem; text-align: center; }
    .ei-switch .ei-sw-label { display: block; font-weight: 700; color: #0F172A; line-height: 1.2; }
    .ei-switch .ei-sw-no { display: block; font: 600 .75rem ui-monospace, Consolas, monospace; color: #64748B; overflow-wrap: anywhere; }
    .ei-switch a[aria-current="page"] { border-color: var(--doc-color); background: color-mix(in srgb, var(--doc-color) 8%, #fff); box-shadow: 0 0 0 3px color-mix(in srgb, var(--doc-color) 18%, transparent); }
    .ei-switch a[aria-current="page"] .ei-sw-label::after { content: " ✓"; color: var(--doc-color); }
    @media (max-width: 767px) { .ei-switch { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .ei-own { font-size: .7rem; font-weight: 700; color: var(--doc-color); background: color-mix(in srgb, var(--doc-color) 10%, #fff); border: 1px solid color-mix(in srgb, var(--doc-color) 35%, #fff); border-radius: 999px; padding: .15rem .55rem; }
    .ei-shared { font-size: .7rem; font-weight: 600; color: #475569; background: #F1F5F9; border: 1px solid #E2E8F0; border-radius: 999px; padding: .15rem .55rem; }
    #eiForm[data-doc="proforma"] [data-for]:not([data-for~="proforma"]),
    #eiForm[data-doc="tax"] [data-for]:not([data-for~="tax"]),
    #eiForm[data-doc="taxbill"] [data-for]:not([data-for~="taxbill"]),
    #eiForm[data-doc="bill"] [data-for]:not([data-for~="bill"]) { display: none !important; }
    #eiForm[data-doc="proforma"] [data-no="proforma"], #eiForm[data-doc="tax"] [data-no="tax"],
    #eiForm[data-doc="taxbill"] [data-no="taxbill"] { color: #1D4ED8; text-decoration: underline; text-underline-offset: 3px; }
    .ei-add { border: 2px dashed #93C5FD; background: #fff; color: #1D4ED8; border-radius: 10px; padding: .7rem; font-weight: 600; width: 100%; }
    .ei-add:hover { background: #EFF6FF; border-color: #2563EB; }

    .ei-summary { background: #F8FAFC; border: 1px solid #CBD5E1; border-radius: 10px; padding: 16px 20px; height: 100%; }
    .ei-summary .row-line { display: flex; justify-content: space-between; align-items: center; margin-bottom: .45rem; font-variant-numeric: tabular-nums; }
    .ei-was { font-size: .8rem; color: #B45309; font-weight: 600; }
    .ei-was:empty { display: none; }
    .ei-words { font-family: Georgia, "Times New Roman", serif; font-style: italic; font-size: 1rem; font-weight: 700; color: #0F172A; }

    .ei-actionbar { position: sticky; bottom: 0; z-index: 20; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .75rem;
        margin: 0 -1.5rem; padding: .75rem 1.5rem; background: rgba(255, 255, 255, .96); border-top: 1px solid #E2E8F0; box-shadow: 0 -6px 16px -8px rgba(15, 23, 42, .15); backdrop-filter: blur(4px); }
    .ei-total-chip { font-weight: 700; color: #0F1E4D; font-variant-numeric: tabular-nums; }
    .ei-total-chip b { color: #1D4ED8; font-size: 1.1rem; }
    .ei-dirty { font-size: .8rem; font-weight: 600; color: #B45309; }
    .ei-spin { display: inline-block; width: 13px; height: 13px; border: 2px solid currentColor; border-right-color: transparent; border-radius: 50%; animation: eiSpin .7s linear infinite; vertical-align: -2px; }
    @keyframes eiSpin { to { transform: rotate(360deg); } }
    .ei-toast { position: fixed; top: 18px; left: 50%; transform: translateX(-50%); z-index: 2000; padding: 10px 18px; border-radius: 8px; background: #166534; color: #fff; font-weight: 600; box-shadow: 0 8px 24px rgba(0, 0, 0, .25); transition: opacity .4s; }

    .receipt-invoice-editor {
        --invoice-inset: clamp(.85rem, 2vw, 1.3rem);
        --invoice-gap: clamp(.85rem, 2vw, 1.25rem);
    }
    .receipt-invoice-editor .ei-layout { max-width: 1180px; padding-inline: var(--invoice-inset); }
    .receipt-invoice-editor.accounts-dashboard .accounts-heading {
        gap: var(--invoice-gap) !important;
        margin-bottom: var(--invoice-gap) !important;
        padding: var(--invoice-inset);
        border: 1px solid var(--accounts-edge);
        border-radius: 16px;
        background: var(--proforma-gradient), var(--accounts-surface);
    }
    .receipt-invoice-editor .accounts-heading > div { min-width: 0; }
    .receipt-invoice-editor .accounts-heading .breadcrumb { margin-bottom: .6rem !important; }
    .receipt-invoice-editor #eiDocNo { white-space: normal; overflow-wrap: anywhere; }
    .receipt-invoice-editor .ei-card { margin-bottom: var(--invoice-gap); }
    .receipt-invoice-editor.accounts-dashboard .ei-card-header {
        padding: .8rem var(--invoice-inset);
        gap: .55rem .9rem;
        background: var(--proforma-gradient) !important;
    }
    .receipt-invoice-editor .ei-card-header > span { min-width: 0; }
    .receipt-invoice-editor .ei-card-header > span:first-child > i {
        display: inline-grid;
        place-items: center;
        width: 1.85rem;
        height: 1.85rem;
        border-radius: 7px;
        background: var(--proforma-mint);
        color: var(--proforma-mint-ink) !important;
    }
    .receipt-invoice-editor .ei-card > :is(.p-3, .p-4) { padding: var(--invoice-inset) !important; }
    .receipt-invoice-editor #eiForm .row.g-3 { --bs-gutter-x: 1rem; --bs-gutter-y: .9rem; }
    .receipt-invoice-editor #eiForm .form-label { margin-bottom: .4rem !important; }
    .receipt-invoice-editor #eiForm input.form-control { min-height: 42px; }
    .receipt-invoice-editor #eiForm textarea.form-control { padding-block: .55rem; }
    .receipt-invoice-editor .ei-info { grid-template-columns: repeat(auto-fit, minmax(min(100%, 11rem), 1fr)); }
    .receipt-invoice-editor .ei-hint { color: var(--ink-500); }
    .receipt-invoice-editor.accounts-dashboard .ei-switch a {
        min-width: 0;
        gap: .55rem;
        border-color: var(--ink-100);
        background: var(--paper-raised);
    }
    .receipt-invoice-editor.accounts-dashboard .ei-switch a[aria-current="page"] {
        border-color: #b7a7eb;
        background: linear-gradient(130deg, rgb(167 139 250 / .22), transparent), var(--paper-raised);
        box-shadow: 0 0 0 2px rgb(124 58 237 / .10);
    }
    .receipt-invoice-editor .ei-switch a > i {
        display: grid;
        place-items: center;
        flex: 0 0 1.9rem;
        height: 1.9rem;
        border-radius: 7px;
        background: var(--proforma-mint);
        color: var(--proforma-mint-ink);
        font-size: .95rem;
    }
    .receipt-invoice-editor .ei-switch a[aria-current="page"] > i { background: var(--proforma-lavender); color: var(--proforma-lavender-ink); }
    .receipt-invoice-editor .ei-switch a > span { min-width: 0; }
    .receipt-invoice-editor .ei-switch .ei-sw-label { color: var(--navy-950); overflow-wrap: anywhere; }
    .receipt-invoice-editor .ei-item-head { flex-wrap: wrap; padding: .6rem var(--invoice-inset); }
    .receipt-invoice-editor .ei-item-body { padding: var(--invoice-inset); }
    .receipt-invoice-editor .ei-money > span {
        display: grid;
        place-items: center;
        inset: 1px auto 1px 1px;
        width: 2.2rem;
        border-radius: 8px 0 0 8px;
        background: var(--proforma-mint);
        color: var(--proforma-mint-ink);
        transform: none;
    }
    .receipt-invoice-editor.accounts-dashboard #eiForm .ei-money > input { padding-inline-start: 2.6rem !important; }
    .receipt-invoice-editor .ei-summary { padding: var(--invoice-inset); background-image: var(--proforma-gradient); }
    .receipt-invoice-editor .ei-summary .row-line { flex-wrap: wrap; gap: .3rem .65rem; }
    .receipt-invoice-editor .ei-doc-title { flex-wrap: wrap; color: var(--navy-950); }
    .receipt-invoice-editor .ei-add { background: var(--paper-raised); border-color: #a9d9ce; color: var(--navy-950); }
    .receipt-invoice-editor .ei-add:hover { border-color: #67bca8; background: var(--proforma-mint); color: var(--proforma-mint-ink); }
    .receipt-invoice-editor .ei-also label { background: var(--paper-raised); border-color: var(--ink-100); }
    .receipt-invoice-editor .ei-also label:has(input:checked) { background: var(--proforma-lavender); color: var(--proforma-lavender-ink); border-color: #b7a7eb; }
    .receipt-invoice-editor.accounts-dashboard .ei-actionbar { padding: .7rem var(--invoice-inset); background: var(--proforma-gradient), var(--paper-raised); }
    .receipt-invoice-editor .ei-total-chip { padding: .3rem .6rem; border-radius: 8px; background: var(--proforma-lavender); color: var(--proforma-lavender-ink); }
    .receipt-invoice-editor .ei-total-chip b { color: inherit; }
    .receipt-invoice-editor .ei-actionbar .btn { min-height: 40px; border-radius: 8px; }
    .receipt-invoice-editor.accounts-dashboard :is(button, a.btn, .ei-switch a) {
        transition: translate .22s ease, box-shadow .22s ease, background-color .18s ease, border-color .18s ease;
    }
    .receipt-invoice-editor.accounts-dashboard :is(.btn, .ei-switch a):hover { transform: none; }
    .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane) {
        --invoice-card-tone: 13 148 136;
        position: relative;
        isolation: isolate;
        transition: box-shadow .2s ease, border-color .2s ease;
    }
    .receipt-invoice-editor :is(.ei-summary, .ei-doc-pane) { --invoice-card-tone: 124 58 237; }
    .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane)::before {
        content: '';
        position: absolute;
        z-index: -1;
        inset: 0;
        border-radius: inherit;
        background:
            var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat,
            radial-gradient(ellipse at top right, rgb(var(--invoice-card-tone) / .24), transparent 76%);
        pointer-events: none;
        opacity: 0;
    }
    @media (hover: hover) {
        .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane):hover {
            border-color: rgb(var(--invoice-card-tone) / .42) !important;
            box-shadow: 0 12px 24px -12px rgb(var(--invoice-card-tone) / .45) !important;
        }
        .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane):hover::before { opacity: 1; }
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane)::before { transition: opacity .2s ease; }
        .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane):hover::before { --hover-light-from: var(--hover-light-start), center; background-position: var(--hover-light-end), center; animation: hover-light-enter var(--hover-light-motion); }
        .receipt-invoice-editor .ei-switch a:is(:hover, :focus-visible) { translate: 0 -2px; box-shadow: 0 7px 15px -6px rgb(79 70 229 / .38); }
    }
    @media (max-width: 575.98px) {
        .receipt-invoice-editor .ei-item-name { flex-basis: calc(100% - 4rem); }
        .receipt-invoice-editor .ei-actionbar > div:last-child { width: 100%; }
        .receipt-invoice-editor .ei-actionbar > div:last-child .btn { flex: 1 1 auto; }
    }
    @media (prefers-reduced-motion: reduce) {
        .receipt-invoice-editor :is(.ei-card, .ei-item, .ei-summary, .ei-doc-pane, button, a.btn, .ei-switch a) { transition: none !important; }
    }
</style>
@endpush

@section('main_content')
@include('pages.accounts.partials.dashboard_theme')
@include('pages.accounts.quotations.button_effects')
@include('pages.accounts.partials.receipt_popup_theme')

<div class="content-body default-height accounts-dashboard account-button-effects receipt-invoice-editor">
<div class="container-fluid py-3 ei-layout">
    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2 accounts-heading">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('accounts.receipts.index') }}" class="text-decoration-none text-muted">Invoice Receipts</a></li>
                    <li class="breadcrumb-item"><a href="{{ $returnUrl }}" class="text-decoration-none text-muted" id="eiCrumb">{{ $receipt->receipt_number }}</a></li>
                    <li class="breadcrumb-item active fw-semibold text-primary">Edit Invoice</li>
                </ol>
            </nav>
            <h4 class="mb-0 fw-bold text-dark"><i class="fas fa-file-pen text-primary me-2"></i>Edit <span id="eiDocLabel">{{ $eiTypeLabel }}</span>
                <span class="badge bg-light text-dark border font-monospace ms-1 align-middle" style="font-size: .8rem;" id="eiDocNo">{{ $eiDocList[$activeType]['no'] }}</span></h4>
            <div class="small text-muted mt-1">
                Invoice numbers and date stay the same; GST and totals are worked out for you.
            </div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ $backUrl }}" class="btn btn-outline-secondary btn-sm" data-ei-leave id="eiBack">
                <i class="fas fa-arrow-left me-1"></i> Back to <span @if(!$backLabel) data-doc-label @endif>{{ $backLabel ?? $eiTypeLabel }}</span>
            </a>
        </div>
    </div>

    {{-- Which document is being edited --}}
    <div class="ei-card">
        <div class="ei-card-header">
            <span><i class="fas fa-hand-pointer me-2 text-primary"></i>Which invoice are you editing?</span>
            <span class="ei-hint">Each document keeps its own items and amounts. Saving here changes only <strong>{{ $eiTypeLabel }}</strong>, unless you tick others below.</span>
        </div>
        <div class="p-3">
            <div class="ei-switch" role="group" aria-label="Document to edit">
                @foreach($eiDocList as $type => $doc)
                    <a href="{{ $editUrls[$type] }}" data-switch="{{ $type }}" @if($type === $activeType) aria-current="page" @else data-ei-leave @endif style="--doc-color: {{ $doc['color'] }};">
                        <i class="fas {{ $doc['icon'] }}" aria-hidden="true"></i>
                        <span><span class="ei-sw-label">{{ $doc['label'] }}</span><span class="ei-sw-no">{{ $doc['no'] }}</span>
                            @if($type === $activeType)
                                <span class="ei-sw-state" style="color: {{ $doc['color'] }};">Editing now</span>
                            @elseif($sameAs[$type] ?? false)
                                <span class="ei-sw-state same">Same items as this</span>
                            @else
                                <span class="ei-sw-state own"><i class="fas fa-code-branch me-1"></i>Has its own items</span>
                            @endif
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    <div class="alert alert-danger border-0 shadow-sm mb-3" id="eiError" role="alert" hidden></div>

    <form id="eiForm" action="{{ route('accounts.receipts.update-invoice-content', $receipt) }}" data-doc="{{ $activeType }}" novalidate>
        {{-- 1. Fixed details --}}
        <div class="ei-card">
            <div class="ei-card-header">
                <span><i class="fas fa-hashtag me-2 text-primary"></i>1. Invoice Numbers &amp; Client</span>
                <span class="badge bg-light text-muted border small"><i class="fas fa-lock me-1"></i>Numbers locked</span>
            </div>
            <div class="p-4">
                <dl class="ei-info mb-0">
                    <div><dt>Proforma Invoice No</dt><dd class="mono" data-no="proforma">{{ $invoiceData['piInvoiceNo'] ?? '-' }}</dd></div>
                    <div><dt>Tax Invoice No</dt><dd class="mono" data-no="tax">{{ $invoiceData['tiInvoiceNo'] ?? '-' }}</dd></div>
                    <div><dt>Invoice No</dt><dd class="mono" data-no="taxbill">{{ $invoiceData['invInvoiceNo'] ?? '-' }}</dd></div>
                    <div><dt>Invoice Date</dt><dd>{{ str_replace('/', '.', (string) ($invoiceData['invoiceDate'] ?? '-')) }}</dd></div>
                    <div><dt>Client</dt><dd>{{ $eiClient }}</dd></div>
                    <div><dt>Receipt</dt><dd class="mono">{{ $receipt->receipt_number }}</dd></div>
                </dl>
                <div class="mt-3 pt-3 border-top row g-2 align-items-start">
                    <div class="col-md-5 col-lg-4">
                        <label for="ei_customer_gstin" class="form-label small fw-bold mb-1">
                            Customer GST Number (GSTIN) <span class="ei-hint">(15-char)</span>
                        </label>
                        <input type="text"
                               id="ei_customer_gstin"
                               name="customerGstin"
                               class="form-control form-control-sm font-monospace text-uppercase"
                               maxlength="15"
                               placeholder="e.g. 33AAQFG5164R1ZN"
                               value="{{ $eiCustomerGstin }}">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-7 col-lg-8">
                        <div class="ei-hint" id="eiCustomerGstinHint" style="padding-top: 1.75rem;">
                            @if($eiCustomerGstinDefault !== '')
                                <i class="fas fa-circle-check text-success me-1"></i>Saved on customer: <strong class="font-monospace text-dark">{{ $eiCustomerGstinDefault }}</strong>. Edit to override on this invoice, or clear to use customer's GSTIN.
                            @else
                                <i class="fas fa-circle-info text-primary me-1"></i>Customer has no GSTIN saved yet. Entering a GSTIN here will automatically save it to the customer profile too.
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. Particulars & reference --}}
        <div class="ei-card">
            <div class="ei-card-header">
                <span><i class="fas fa-file-lines me-2 text-primary"></i>2. Particulars &amp; Reference</span>
                <span class="ei-own" style="--doc-color: {{ $eiDocList[$activeType]['color'] }};"><i class="fas fa-file me-1"></i>Only for {{ $eiTypeLabel }}</span>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="ei_particulars" class="form-label small fw-bold mb-1">Particulars <span class="ei-hint">(service heading, printed in the PARTICULARS row)</span></label>
                        <input type="text" id="ei_particulars" name="particulars" class="form-control form-control-sm" maxlength="500" placeholder="e.g. Drone Aerial Survey &amp; Volumetric Report" value="{{ $invoiceData['particulars'] ?? '' }}">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="ei_mineral" class="form-label small fw-bold mb-1">Mineral</label>
                        <input type="text" id="ei_mineral" name="mineralName" class="form-control form-control-sm" maxlength="150" placeholder="e.g. Gravel" value="{{ $invoiceData['mineralName'] ?? '' }}">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-md-6">
                        <label for="ei_district" class="form-label small fw-bold mb-1">District</label>
                        <input type="text" id="ei_district" name="districtName" class="form-control form-control-sm" maxlength="150" placeholder="e.g. Kancheepuram" value="{{ $invoiceData['districtName'] ?? '' }}">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-12">
                        <label for="ei_location" class="form-label small fw-bold mb-1">Location details <span class="ei-hint">(printed in the REFERENCE row, after the mineral name)</span></label>
                        <textarea id="ei_location" name="locationDetails" rows="2" class="form-control form-control-sm ei-autogrow" maxlength="1000" placeholder="e.g. quarry lease of Kancheepuram District.">{{ $invoiceData['locationDetails'] ?? '' }}</textarea>
                        <div class="invalid-feedback"></div>
                        <div class="ei-hint mt-1">REFERENCE row on the Tax Invoice: <span class="fst-italic text-dark" id="eiRefPreview"></span></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. Items --}}
        <div class="ei-card">
            <div class="ei-card-header">
                <span><i class="fas fa-list-ol me-2 text-primary"></i>3. Work Description &amp; Amount <span class="badge bg-primary-subtle text-primary border ms-1" id="eiCount"></span> <span class="ei-own ms-1" style="--doc-color: {{ $eiDocList[$activeType]['color'] }};"><i class="fas fa-file me-1"></i>Only for {{ $eiTypeLabel }}</span></span>
                <button type="button" class="btn btn-sm btn-navy" data-ei-add><i class="fas fa-plus me-1"></i> Add Item</button>
            </div>
            <div class="p-4">
                <div id="eiItems"></div>
                <button type="button" class="ei-add" data-ei-add><i class="fas fa-plus me-1"></i> Add another item</button>

                {{-- Totals --}}
                <div class="row g-3 mt-2 align-items-stretch">
                    <div class="col-lg-7">
                        <div class="ei-summary d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold text-uppercase text-primary mb-1">Total Amount in Words (Preview)</div>
                                <div class="ei-words" id="eiWords"></div>
                            </div>
                            <div class="small text-muted mt-3" data-for="bill"><i class="fas fa-circle-info me-1"></i>Bill GST is optional: tick "Add GST" for SGST + CGST ({{ $eiRateLabel * 2 }}%, same as the PI), otherwise the total is the subtotal of the items. Every save is recorded in the activity log.</div>
                            <div class="small text-muted mt-3" data-for="proforma tax taxbill"><i class="fas fa-circle-info me-1"></i>GST rate stays as on this invoice ({{ round($eiHalfRate * 200, 2) }}%). Every save is recorded in the activity log.</div>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="ei-summary" aria-live="polite">
                            <div class="form-check form-switch mb-2 pb-2 border-bottom" data-for="bill">
                                <input class="form-check-input" type="checkbox" role="switch" id="eiBillGst" @checked($eiBillGst)>
                                <label class="form-check-label fw-semibold" for="eiBillGst">Add GST to this Bill <span class="text-muted fw-normal small">(SGST {{ $eiRateLabel }}% + CGST {{ $eiRateLabel }}%)</span></label>
                            </div>
                            <div class="row-line"><span class="small fw-semibold text-muted">Subtotal:</span><span class="fw-bold" id="eiSub"></span></div>
                            <div class="row-line ei-gst-row"><span class="small fw-semibold text-muted">SGST @ {{ $eiRateLabel }}%:</span><span class="fw-bold" id="eiSgst"></span></div>
                            <div class="row-line ei-gst-row"><span class="small fw-semibold text-muted">CGST @ {{ $eiRateLabel }}%:</span><span class="fw-bold" id="eiCgst"></span></div>
                            <hr class="my-2">
                            <div class="row-line" data-for="bill" id="eiBillNoGst"><span class="small fw-semibold text-muted">GST:</span><span class="small text-muted">Not added to this Bill</span></div>
                            <div class="row-line mb-0"><span class="fw-bold text-dark" id="eiGrandLabel">Grand Total:</span><span class="fw-bold fs-5 text-primary" id="eiGrand"></span></div>
                            <div class="text-end ei-was" id="eiWas"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. Document-wise details --}}
        <div class="ei-card">
            <div class="ei-card-header">
                <span><i class="fas fa-layer-group me-2 text-primary"></i>4. Document-wise Details</span>
                <span class="ei-hint">Only for <strong id="eiDocLabel2">{{ $eiTypeLabel }}</strong>. Clear a box to use the default again.</span>
            </div>
            <div class="p-4">
                <div class="row g-3">
                    <div class="col-12" data-for="proforma bill">
                        <div class="ei-doc-pane">
                            <div class="ei-doc-title"><i class="fas fa-file-alt text-warning"></i> Proforma Invoice &amp; Bill <span class="ei-doc-badge">PI · Bill</span></div>
                            <div class="mb-3">
                                <label for="ei_doc_wov" class="form-label small fw-bold mb-1">Work Order Via</label>
                                <input type="text" id="ei_doc_wov" class="form-control form-control-sm" data-doc="workOrderVia" maxlength="255" value="{{ $eiDocs['workOrderVia'] }}" placeholder="{{ $eiDocDefaults['workOrderVia'] }}">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div class="row g-2">
                                <div class="col-sm-7">
                                    <label for="ei_doc_cp" class="form-label small fw-bold mb-1">Contact Person</label>
                                    <input type="text" id="ei_doc_cp" class="form-control form-control-sm" data-doc="contactPerson" maxlength="150" value="{{ $eiDocs['contactPerson'] }}" placeholder="{{ $eiDocDefaults['contactPerson'] }}">
                                    <div class="invalid-feedback"></div>
                                </div>
                                <div class="col-sm-5">
                                    <label for="ei_doc_cn" class="form-label small fw-bold mb-1">Contact No</label>
                                    <input type="text" id="ei_doc_cn" class="form-control form-control-sm" data-doc="contactNo" maxlength="60" inputmode="tel" value="{{ $eiDocs['contactNo'] }}" placeholder="{{ $eiDocDefaults['contactNo'] }}">
                                    <div class="invalid-feedback"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12" data-for="tax">
                        <div class="ei-doc-pane">
                            <div class="ei-doc-title"><i class="fas fa-receipt text-success"></i> Tax Invoice <span class="ei-doc-badge">TI</span></div>
                            <label for="ei_doc_auth" class="form-label small fw-bold mb-1">Work Authorized By <span class="ei-hint">(each line prints on its own line, up to 6)</span></label>
                            <textarea id="ei_doc_auth" class="form-control form-control-sm ei-autogrow" data-doc="authLines" rows="3" placeholder="{{ $eiDocDefaults['authLines'] }}">{{ $eiDocs['authLines'] }}</textarea>
                            <div class="invalid-feedback"></div>
                        </div>
                    </div>
                    <div class="col-12" data-for="taxbill">
                        <div class="ei-doc-pane">
                            <div class="ei-doc-title"><i class="fas fa-file-invoice-dollar text-primary"></i> Invoice <span class="ei-doc-badge">Invoice</span></div>
                            <div class="small text-muted">The Invoice's own <strong>HSN</strong> and <strong>Qty</strong> are in each item above, in the <span class="text-nowrap">"Invoice only"</span> box.</div>
                        </div>
                    </div>
                    <div class="col-12" data-for="bill">
                        <div class="small text-muted"><i class="fas fa-circle-info me-1"></i>The Bill has no GST: its total is the subtotal of the items.</div>
                    </div>
                    <div class="col-12">
                        <div class="small text-muted"><i class="fas fa-circle-info me-1"></i>Client name and address come from the customer's details.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 5. Copy the same content to other documents --}}
        <div class="ei-card">
            <div class="ei-card-header">
                <span><i class="fas fa-copy me-2 text-primary"></i>5. Also save these items to <span class="ei-hint">(optional)</span></span>
                <span class="ei-hint">Ticked documents get the same particulars, reference and items. Their own details (section 4) stay.</span>
            </div>
            <div class="p-3">
                <div class="ei-also">
                    @foreach($eiDocList as $type => $doc)
                        @continue($type === $activeType)
                        <label><input type="checkbox" class="form-check-input m-0" name="also[]" value="{{ $type }}">
                            <i class="fas {{ $doc['icon'] }}" style="color: {{ $doc['color'] }};" aria-hidden="true"></i> {{ $doc['label'] }}
                            <span class="small fw-normal {{ ($sameAs[$type] ?? false) ? 'text-muted' : 'text-warning-emphasis' }}">({{ ($sameAs[$type] ?? false) ? 'same now' : 'different now' }})</span>
                        </label>
                    @endforeach
                </div>
                <div class="small text-muted mt-2"><i class="fas fa-circle-info me-1"></i>Leave all unticked to change only {{ $eiTypeLabel }}.</div>
            </div>
        </div>

        {{-- Action bar (stays in view while scrolling) --}}
        <div class="ei-actionbar">
            <div class="d-flex flex-wrap align-items-center gap-3">
                <span class="ei-total-chip">Total <b id="eiGrandBar"></b></span>
                <span class="ei-dirty" id="eiDirty" hidden><i class="fas fa-circle me-1" style="font-size: 7px; vertical-align: 2px;"></i>Unsaved changes</span>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ $backUrl }}" class="btn btn-light border" data-ei-leave id="eiCancel">Cancel</a>
                <button type="submit" class="btn btn-outline-primary fw-semibold" data-after="stay" title="Save (Ctrl+S)"><i class="fas fa-save me-1"></i> Save</button>
                <button type="submit" class="btn btn-navy fw-semibold" data-after="view"><i class="fas fa-eye me-1"></i> Save &amp; View <span data-doc-label>{{ $eiTypeLabel }}</span></button>
            </div>
        </div>
    </form>
</div>
</div>

<template id="eiItemTemplate">
    <fieldset class="ei-item">
        <legend class="visually-hidden"></legend>
        <div class="ei-item-head">
            <span class="badge bg-primary-subtle text-primary border ei-item-no"></span>
            <span class="ei-item-name"></span>
            <span class="ei-item-amt"></span>
            <div class="btn-group btn-group-sm" role="group" aria-label="Item order">
                <button type="button" class="btn btn-outline-secondary" data-move="-1" title="Move up" aria-label="Move item up"><i class="fas fa-arrow-up"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-move="1" title="Move down" aria-label="Move item down"><i class="fas fa-arrow-down"></i></button>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Remove this item"><i class="fas fa-trash-alt me-1"></i>Remove</button>
        </div>
        <div class="ei-item-body">
            <div class="row g-2">
                <div class="col-md-7">
                    <label class="form-label small fw-bold mb-1">Service name <span class="text-danger">*</span></label>
                    <input type="text" class="form-control form-control-sm" data-k="service_name" maxlength="255" placeholder="e.g. DGPS Survey">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold mb-1">HSN / SAC</label>
                    <input type="text" class="form-control form-control-sm font-monospace" data-k="sac" inputmode="numeric" maxlength="8" placeholder="998342">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold mb-1">Amount <span class="text-danger">*</span> <span class="ei-hint">(before GST)</span></label>
                    <div class="ei-money"><span aria-hidden="true">₹</span><input type="text" class="form-control form-control-sm" data-k="amount" inputmode="decimal" autocomplete="off" placeholder="0.00"></div>
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Reference <span class="ei-hint">(optional)</span></label>
                    <input type="text" class="form-control form-control-sm" data-k="ref" maxlength="255" placeholder="e.g. Flight Ref: DRN-2026-0002">
                    <div class="invalid-feedback"></div>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold mb-1">Work description <span class="ei-hint">(each line prints as a bullet point, up to 20)</span></label>
                    <textarea class="form-control form-control-sm ei-bullets" data-k="bullets" rows="3" placeholder="First point&#10;Second point"></textarea>
                    <div class="invalid-feedback"></div>
                </div>
            </div>
            <div class="ei-only" data-for="taxbill">
                <div class="ei-only-title"><i class="fas fa-file-invoice-dollar me-1"></i>Invoice only</div>
                <div class="row g-2 align-items-start">
                    <div class="col-sm-4 col-md-3">
                        <label class="form-label small fw-semibold mb-1">HSN <span class="ei-hint">(HSN column)</span></label>
                        <input type="text" class="form-control form-control-sm font-monospace" data-k="hsn" inputmode="numeric" maxlength="8" placeholder="Blank = -">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-sm-3 col-md-2">
                        <label class="form-label small fw-semibold mb-1">Qty</label>
                        <input type="text" class="form-control form-control-sm text-center" data-k="qty" inputmode="decimal" maxlength="25" placeholder="1">
                        <div class="invalid-feedback"></div>
                    </div>
                    <div class="col-sm-5 col-md-7">
                        <div class="small text-muted" style="padding-top: 1.9rem;">Rate per unit: <strong class="text-dark ei-rate"></strong></div>
                    </div>
                </div>
            </div>
        </div>
    </fieldset>
</template>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('eiForm');
    const list = document.getElementById('eiItems');
    const tpl = document.getElementById('eiItemTemplate');
    const errorBox = document.getElementById('eiError');
    const dirtyFlag = document.getElementById('eiDirty');
    const submits = [...form.querySelectorAll('[type="submit"]')];
    const original = @json($eiItems);
    const docDefaults = @json($eiDocDefaults);
    const docFields = [...form.querySelectorAll('[data-doc]')];
    const billGstBox = document.getElementById('eiBillGst');
    const billRate = @json($eiBillRate);
    let halfRate = @json($eiHalfRate);
    const scope = @json($activeScope);
    const csrf = @json(csrf_token());
    const returnUrls = @json($returnUrls);
    const docList = @json($eiDocList);
    const doc = form.dataset.doc;
    const returnUrl = returnUrls[doc];
    const alsoBoxes = [...form.querySelectorAll('input[name="also[]"]')];
    const savedKey = 'gtmsInvoiceSaved:{{ $receipt->id }}';
    const $ = id => document.getElementById(id);
    const money = n => n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const round2 = n => Math.round(n * 100) / 100;
    const toNum = v => { const s = String(v).replace(/[,\s₹]/g, ''); if (s === '') return NaN; const n = Number(s); return isFinite(n) ? n : NaN; };
    const totalOf = sub => { const g = round2(sub * halfRate); return { sub, g, total: round2(sub + g + g) }; };
    let savedTotal = totalOf(round2(original.reduce((a, it) => a + Number(it.amount || 0), 0))).total;
    let baseline = '';
    let leaving = false;

    function toast(msg) {
        const t = document.createElement('div');
        t.className = 'ei-toast';
        t.setAttribute('role', 'status');
        t.innerHTML = '<i class="fas fa-circle-check me-1"></i>' + msg;
        document.body.appendChild(t);
        setTimeout(() => { t.style.opacity = '0'; setTimeout(() => t.remove(), 450); }, 3000);
    }

    function words(num) {
        num = round2(parseFloat(num) || 0);
        let whole = Math.floor(num);
        const paise = Math.round((num - whole) * 100);
        const ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        const under100 = n => n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '');
        const parts = [];
        [[10000000, 'Crore'], [100000, 'Lakh'], [1000, 'Thousand'], [100, 'Hundred'], [1, '']].forEach(([d, label]) => {
            if (whole < d) return;
            const v = Math.floor(whole / d); whole %= d;
            const chunk = v < 100 ? under100(v) : ones[Math.floor(v / 100)] + ' Hundred' + (v % 100 ? ' and ' + under100(v % 100) : '');
            parts.push(chunk + (label ? ' ' + label : ''));
        });
        return (parts.join(' ').trim() || 'Zero') + ' Rupees' + (paise > 0 ? ' and ' + under100(paise) + ' Paise' : '') + ' Only';
    }

    const grow = ta => { ta.style.height = 'auto'; ta.style.height = (ta.scrollHeight + 2) + 'px'; };

    function addRow(item, focus) {
        const node = tpl.content.firstElementChild.cloneNode(true);
        node.dataset.orig = item.orig ?? '';
        node.querySelector('[data-k="service_name"]').value = item.service_name ?? '';
        node.querySelector('[data-k="ref"]').value = item.ref ?? '';
        node.querySelector('[data-k="sac"]').value = item.sac ?? '';
        node.querySelector('[data-k="bullets"]').value = (item.bullets ?? []).join('\n');
        node.querySelector('[data-k="amount"]').value = item.amount !== undefined && item.amount !== '' ? money(Number(item.amount)) : '';
        node.querySelector('[data-k="hsn"]').value = item.hsn ?? '';
        node.querySelector('[data-k="qty"]').value = item.qty || '1';
        list.appendChild(node);
        grow(node.querySelector('[data-k="bullets"]'));
        renumber();
        if (focus) {
            node.scrollIntoView({ block: 'center', behavior: 'smooth' });
            node.querySelector('[data-k="service_name"]').focus({ preventScroll: true });
        }
        return node;
    }

    const rowName = row => row.querySelector('[data-k="service_name"]').value.trim();

    function renumber() {
        const rows = [...list.children];
        rows.forEach((row, i) => {
            row.querySelector('.ei-item-no').textContent = 'Sl. No. ' + (i + 1);
            row.querySelector('legend').textContent = 'Item ' + (i + 1);
            row.querySelector('.ei-item-name').textContent = rowName(row);
            const amt = toNum(row.querySelector('[data-k="amount"]').value);
            row.querySelector('.ei-item-amt').textContent = amt >= 0 ? '₹ ' + money(amt) : '';
            const qty = toNum(row.querySelector('[data-k="qty"]').value || '1');
            row.querySelector('.ei-rate').textContent = amt >= 0 && qty > 0 ? '₹ ' + money(round2(amt / qty)) : '-';
            row.querySelector('[data-remove]').disabled = rows.length === 1;
            row.querySelector('[data-move="-1"]').disabled = i === 0;
            row.querySelector('[data-move="1"]').disabled = i === rows.length - 1;
        });
        $('eiCount').textContent = rows.length + (rows.length === 1 ? ' item' : ' items');
        updateTotals();
    }

    function updateTotals() {
        let sub = 0;
        list.querySelectorAll('[data-k="amount"]').forEach(el => { const n = toNum(el.value); if (n > 0) sub += n; });
        const t = totalOf(round2(sub));
        $('eiSub').textContent = '₹ ' + money(t.sub);
        $('eiSgst').textContent = '₹ ' + money(t.g);
        $('eiCgst').textContent = '₹ ' + money(t.g);
        // The Bill: GST rows only when its GST box is ticked (halfRate is 0 otherwise)
        const billGstOn = doc === 'bill' && billGstBox?.checked;
        document.querySelectorAll('.ei-gst-row').forEach(el => el.style.display = doc === 'bill' && !billGstOn ? 'none' : '');
        const noGst = $('eiBillNoGst'); if (noGst) noGst.style.display = billGstOn ? 'none' : '';
        const shown = t.total;
        $('eiGrandLabel').textContent = doc === 'bill' ? 'Bill Total:' : 'Grand Total:';
        $('eiGrand').textContent = '₹ ' + money(shown);
        $('eiGrandBar').textContent = '₹ ' + money(shown);
        $('eiWords').textContent = '"' + words(shown) + '"';
        $('eiWas').textContent = Math.abs(t.total - savedTotal) >= 0.005 ? 'Saved total: ₹ ' + money(savedTotal) : '';
    }

    function updateRefPreview() {
        const text = [form.mineralName.value.trim(), 'quarry lease', form.locationDetails.value.trim()].filter(Boolean).join(' ');
        $('eiRefPreview').textContent = text;
    }

    const state = () => JSON.stringify([docFields.map(el => el.value), alsoBoxes.map(el => el.checked), !!billGstBox?.checked, form.customerGstin.value.trim().toUpperCase(), form.particulars.value, form.locationDetails.value, form.mineralName.value, form.districtName.value,
        [...list.children].map(row => [row.dataset.orig, ...[...row.querySelectorAll('[data-k]')].map(el => el.dataset.k === 'amount' ? toNum(el.value) : el.value)])]);
    const isDirty = () => state() !== baseline;
    const refreshDirty = () => { dirtyFlag.hidden = !isDirty(); };

    function setError(el, msg) {
        el.classList.toggle('is-invalid', !!msg);
        // The message box sits right after the field (or after its ₹ wrapper)
        const after = n => n?.nextElementSibling?.classList.contains('invalid-feedback') ? n.nextElementSibling : null;
        const fb = after(el) || after(el.parentElement);
        if (fb) fb.textContent = msg || '';
        msg ? el.setAttribute('aria-invalid', 'true') : el.removeAttribute('aria-invalid');
    }
    function clearErrors() {
        form.querySelectorAll('.is-invalid').forEach(el => setError(el, ''));
        errorBox.hidden = true;
        errorBox.textContent = '';
    }
    function showErrors(problems) {
        problems.forEach(p => setError(p.el, p.msg));
        errorBox.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> ' +
            (problems.length === 1 ? 'Please fix the highlighted field.' : 'Please fix the ' + problems.length + ' highlighted fields.');
        errorBox.hidden = false;
        problems[0].el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        problems[0].el.focus({ preventScroll: true });
    }

    // Each document-wise box shows its default and a one-click way back to it
    const normalise = (key, v) => key === 'authLines' ? v.split('\n').map(s => s.trim()).filter(Boolean).join('\n') : v.trim();
    docFields.forEach(el => {
        const key = el.dataset.doc;
        const def = docDefaults[key] || '';
        const box = document.createElement('div');
        box.className = 'ei-default';
        box.innerHTML = '<span>Default: <em></em></span> <button type="button">Use default</button>';
        box.querySelector('em').textContent = def.replace(/\n/g, ' / ') || '(blank)';
        const btn = box.querySelector('button');
        const sync = () => { btn.hidden = normalise(key, el.value) === normalise(key, def); };
        btn.addEventListener('click', () => {
            el.value = def;
            el.dispatchEvent(new Event('input', { bubbles: true }));
            el.focus();
        });
        el.addEventListener('input', sync);
        (el.nextElementSibling?.classList.contains('invalid-feedback') ? el.nextElementSibling : el).after(box);
        sync();
    });

    // Initial state
    original.forEach(item => addRow(item));
    form.querySelectorAll('.ei-autogrow').forEach(grow);
    updateRefPreview();
    baseline = state();
    refreshDirty();
    try { const m = sessionStorage.getItem(savedKey + ':edit'); if (m) { sessionStorage.removeItem(savedKey + ':edit'); toast(m); } } catch {}

    form.addEventListener('keydown', e => {
        // Enter in a text box must not save the invoice; only the Save buttons (or Ctrl+S) do
        if (e.key === 'Enter' && !e.isComposing && e.target.tagName === 'INPUT') e.preventDefault();
    });
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (!submits[0].disabled) form.requestSubmit(submits[0]); }
    });
    form.addEventListener('change', e => { if (e.target.name === 'also[]') refreshDirty(); });
    // Bill GST on/off: SGST + CGST at the PI's rate, or none
    billGstBox?.addEventListener('change', () => { halfRate = billGstBox.checked ? billRate : 0; updateTotals(); refreshDirty(); });
    form.addEventListener('input', e => {
        const k = e.target.dataset.k;
        if (e.target.tagName === 'TEXTAREA') grow(e.target);
        if (k === 'amount' || k === 'service_name' || k === 'qty') renumber();
        if (e.target.name === 'mineralName' || e.target.name === 'locationDetails') updateRefPreview();
        if (e.target.classList.contains('is-invalid')) {
            setError(e.target, '');
            const left = form.querySelectorAll('.is-invalid').length;
            if (!left) errorBox.hidden = true;
            else errorBox.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> ' + (left === 1 ? 'Please fix the highlighted field.' : 'Please fix the ' + left + ' highlighted fields.');
        }
        refreshDirty();
    });
    // Amounts read as 1,00,000.00 once you leave the box
    list.addEventListener('focusout', e => {
        if (e.target.dataset.k !== 'amount') return;
        const n = toNum(e.target.value);
        if (n >= 0) e.target.value = money(round2(n));
    });
    list.addEventListener('click', async e => {
        const row = e.target.closest('.ei-item');
        if (!row) return;
        const move = e.target.closest('[data-move]');
        if (move && !move.disabled) {
            const up = move.dataset.move === '-1';
            const sibling = up ? row.previousElementSibling : row.nextElementSibling;
            if (sibling) up ? sibling.before(row) : sibling.after(row);
            renumber(); refreshDirty();
            row.classList.remove('ei-flash'); void row.offsetWidth; row.classList.add('ei-flash');
            row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
            (move.disabled ? row.querySelector('[data-move]:not(:disabled)') : move)?.focus();
            return;
        }
        if (e.target.closest('[data-remove]')) {
            const name = rowName(row);
            const hasContent = name || row.querySelector('[data-k="amount"]').value.trim() || row.querySelector('[data-k="bullets"]').value.trim();
            if (hasContent && !await GTMS.confirm('Remove item "' + (name || 'New item') + '" from this invoice?')) return;
            const next = row.nextElementSibling || row.previousElementSibling;
            row.remove(); renumber(); refreshDirty();
            next?.querySelector('[data-k="service_name"]').focus();
        }
    });
    document.querySelectorAll('[data-ei-add]').forEach(btn => btn.addEventListener('click', () => {
        addRow({ orig: null, service_name: '', ref: '', sac: '', bullets: [], amount: '' }, true);
        refreshDirty();
    }));

    // Leaving with unsaved changes asks first
    window.addEventListener('beforeunload', e => { if (!leaving && isDirty()) { e.preventDefault(); e.returnValue = ''; } });
    document.querySelectorAll('[data-ei-leave]').forEach(a => a.addEventListener('click', async e => {
        if (!isDirty() || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
        e.preventDefault();
        if (!await GTMS.confirm('You have unsaved changes. Leave without saving?', {danger: true, confirmText: 'Leave without saving'})) return;
        leaving = true;
        window.location.assign(a.href);
    }));

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const after = e.submitter?.dataset.after || 'stay';
        clearErrors();
        const rows = [...list.children];
        const items = rows.map(row => ({
            orig: row.dataset.orig === '' ? null : Number(row.dataset.orig),
            service_name: row.querySelector('[data-k="service_name"]').value.trim(),
            ref: row.querySelector('[data-k="ref"]').value.trim(),
            sac: row.querySelector('[data-k="sac"]').value.trim(),
            bullets: row.querySelector('[data-k="bullets"]').value.split('\n').map(s => s.trim()).filter(Boolean),
            amount: toNum(row.querySelector('[data-k="amount"]').value),
            ...(doc === 'taxbill' ? {
                hsn: row.querySelector('[data-k="hsn"]').value.trim(),
                qty: row.querySelector('[data-k="qty"]').value.trim().replace(/,/g, '') || '1',
            } : {}),
        }));
        // A box left at its default (or cleared) sends blank, so the default keeps following the receipt / customer
        const docs = {};
        docFields.forEach(el => {
            const key = el.dataset.doc;
            const value = key === 'authLines'
                ? el.value.split('\n').map(s => s.trim()).filter(Boolean).join('\n')
                : el.value.trim();
            const same = value === (key === 'authLines' ? docDefaults[key].split('\n').map(s => s.trim()).filter(Boolean).join('\n') : docDefaults[key].trim());
            docs[key] = key === 'authLines' ? (same ? [] : value.split('\n').filter(Boolean)) : (same ? '' : value);
        });

        const problems = [];
        const gstinVal = form.customerGstin.value.trim().toUpperCase();
        if (gstinVal && !/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/.test(gstinVal)) {
            problems.push({ el: form.customerGstin, msg: 'Enter a valid 15-character GSTIN (e.g. 33AAQFG5164R1ZN).' });
        }
        items.forEach((it, i) => {
            const el = k => rows[i].querySelector('[data-k="' + k + '"]');
            if (!it.service_name) problems.push({ el: el('service_name'), msg: 'Enter the service name.' });
            if (!(it.amount >= 0)) problems.push({ el: el('amount'), msg: 'Enter an amount, e.g. 50,000.' });
            else if (it.amount > 9999999999) problems.push({ el: el('amount'), msg: 'This amount is too large.' });
            if (it.sac && !/^[0-9]{1,8}$/.test(it.sac)) problems.push({ el: el('sac'), msg: 'Digits only, up to 8.' });
            if (doc === 'taxbill' && it.hsn && !/^[0-9]{1,8}$/.test(it.hsn)) problems.push({ el: el('hsn'), msg: 'Digits only, up to 8.' });
            // Qty box shows only on the Invoice; on the other documents it is hidden and counts as 1.
            // (Not sent for them: it would overwrite the Invoice's own Qty when "also" includes the Invoice.)
            const qty = it.qty ?? '1';
            if (doc === 'taxbill' && (!/^[0-9]{1,12}(\.[0-9]{1,12})?$/.test(qty) || !(Number(qty) > 0))) problems.push({ el: el('qty'), msg: 'Enter a number more than 0.' });
            if (it.bullets.length > 20) problems.push({ el: el('bullets'), msg: 'Up to 20 points; this has ' + it.bullets.length + '.' });
            else if (it.bullets.some(b => b.length > 500)) problems.push({ el: el('bullets'), msg: 'Each point can be up to 500 characters.' });
        });
        if (docs.authLines.length > 6) problems.push({ el: form.querySelector('[data-doc="authLines"]'), msg: 'Up to 6 lines; this has ' + docs.authLines.length + '.' });
        if (problems.length) { showErrors(problems); return; }

        const go = () => { leaving = true; window.location.href = returnUrl; };
        if (!isDirty()) {
            if (after === 'view') go(); else toast('No changes to save.');
            return;
        }

        const html = submits.map(b => b.innerHTML);
        submits.forEach(b => b.disabled = true);
        e.submitter.innerHTML = '<span class="ei-spin me-1" aria-hidden="true"></span> Saving…';
        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    scope,
                    doc,
                    also: alsoBoxes.filter(el => el.checked).map(el => el.value),
                    customerGstin: gstinVal,
                    particulars: form.particulars.value,
                    locationDetails: form.locationDetails.value,
                    mineralName: form.mineralName.value,
                    districtName: form.districtName.value,
                    items,
                    docs,
                    ...(doc === 'bill' && billGstBox ? { billGst: billGstBox.checked } : {}),
                }),
            });
            const data = await response.json().catch(() => ({}));
            if (response.ok && data.success) {
                const msg = (data.saved || [doc]).map(t => docList[t]?.label || t).join(', ') + ' saved.' +
                    (data.customerSavedGstin ? ' Customer GSTIN saved.' : '');
                if (after === 'view') {
                    try { sessionStorage.setItem(savedKey, msg); } catch {}
                    go();
                    return;
                }
                if ((data.saved || []).length > 1) {
                    try { sessionStorage.setItem(savedKey + ':edit', msg); } catch {}
                    leaving = true;
                    location.reload();
                    return;
                }
                // Stay here: what was saved is the new starting point
                if (data.customerSavedGstin) {
                    const hintEl = $('eiCustomerGstinHint');
                    if (hintEl) {
                        hintEl.innerHTML = '<i class="fas fa-circle-check text-success me-1"></i>Saved on customer: <strong class="font-monospace text-dark"></strong>. Edit to override on this invoice, or clear to use customer\'s GSTIN.';
                        hintEl.querySelector('strong').textContent = data.customerSavedGstin;
                    }
                }
                form.customerGstin.value = gstinVal;
                savedTotal = Number(data.grandTotal ?? savedTotal);
                rows.forEach((row, i) => row.dataset.orig = i);
                baseline = state();
                refreshDirty();
                updateTotals();
                toast(msg);
            } else if (response.status === 419) {
                errorBox.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Your session has expired. Copy your changes, reload the page and try again.';
                errorBox.hidden = false;
            } else {
                // Point at the field the server rejected, when it names one
                const fieldProblems = Object.entries(data.errors ?? {}).map(([key, msgs]) => {
                    const m = key.match(/^items\.(\d+)\.(\w+)/);
                    const d = key.match(/^docs\.(\w+)/);
                    const el = m ? rows[+m[1]]?.querySelector('[data-k="' + m[2] + '"]')
                        : d ? form.querySelector('[data-doc="' + d[1] + '"]') : form.elements[key];
                    return el ? { el, msg: [].concat(msgs)[0] } : null;
                }).filter(Boolean);
                if (fieldProblems.length) showErrors(fieldProblems);
                else {
                    errorBox.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> ';
                    errorBox.append(Object.values(data.errors ?? {}).flat()[0] || data.message || 'Could not save the invoice.');
                    errorBox.hidden = false;
                    errorBox.scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
            }
        } catch {
            errorBox.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Could not save the invoice. Check your connection and try again.';
            errorBox.hidden = false;
        }
        submits.forEach((b, i) => { b.disabled = false; b.innerHTML = html[i]; });
    });
});
</script>
@endpush
