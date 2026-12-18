@extends('layouts.app')

@section('title', 'Quotation ' . $quotation->quotation_number . ' • GTMS')

@section('main_content')
@push('styles')
    @include('pages.accounts.partials.theme')
@endpush

<style>
    /* ─── GTMS SWISS MODERNISM 2.0 / WCAG AAA HIGH-CONTRAST TOKENS ─── */
    .bento-card {
        background: #FFFFFF;
        border-radius: 12px;
        border: 1px solid #E2E8F0;
        box-shadow: 0 2px 10px -2px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.03);
        transition: box-shadow 0.2s ease;
    }
    .bento-card:hover {
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.08);
    }
    .card-accent-navy { border-top: 3px solid #0F1E4D; }
    .card-accent-blue { border-top: 3px solid #1E3A8A; }
    .card-accent-emerald { border-top: 3px solid #059669; }
    .card-accent-sky { border-top: 3px solid #0284C7; }
    .card-accent-amber { border-top: 3px solid #D97706; }

    /* Metadata Hierarchy */
    .meta-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .meta-value {
        font-size: 0.94rem;
        font-weight: 600;
        color: #0F172A;
        line-height: 1.45;
    }
    .meta-value a {
        color: #1E3A8A;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .meta-value a:hover {
        color: #0F1E4D;
        text-decoration: underline;
    }

    /* Monospace & Value Badges */
    .mono-voucher-badge {
        font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
        font-size: 0.88rem;
        font-weight: 700;
        color: #0F172A;
        background-color: #F1F5F9;
        border: 1px solid #CBD5E1;
        border-radius: 6px;
        padding: 3px 8px;
        display: inline-flex;
        align-items: center;
        letter-spacing: 0.02em;
    }
    .sac-code-pill {
        font-family: 'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, monospace;
        font-size: 0.82rem;
        font-weight: 700;
        color: #0F172A !important;
        background-color: #F1F5F9 !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 5px;
        padding: 3px 8px;
        display: inline-block;
    }

    /* Status Pill with Indicator Dot */
    .status-indicator-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 12px;
        border-radius: 20px;
        font-size: 0.82rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .status-draft { background-color: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
    .status-draft .status-dot { background-color: #D97706; }
    .status-sent { background-color: #E0F2FE; color: #075985; border: 1px solid #BAE6FD; }
    .status-sent .status-dot { background-color: #0284C7; }
    .status-accepted { background-color: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
    .status-accepted .status-dot { background-color: #059669; }
    .status-converted { background-color: #EDE9FE; color: #5B21B6; border: 1px solid #DDD6FE; }
    .status-converted .status-dot { background-color: #7C3AED; }
    .status-rejected { background-color: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
    .status-rejected .status-dot { background-color: #DC2626; }

    /* Services Table */
    .table-line-items {
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .table-line-items thead th {
        background-color: #F8FAFC;
        color: #1E293B;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-top: none;
        border-bottom: 2px solid #CBD5E1;
        padding: 12px 16px;
        white-space: nowrap;
    }
    .table-line-items tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        font-size: 0.88rem;
        color: #1E293B;
        border-bottom: 1px solid #E2E8F0;
    }
    .table-line-items tbody tr:hover td {
        background-color: #F8FAFC;
    }
    .item-iteration-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: #F1F5F9;
        color: #475569;
        font-weight: 700;
        font-size: 0.75rem;
        border: 1px solid #CBD5E1;
    }

    /* Endorsement Banner (Amount in Words) */
    .endorsement-box {
        background: linear-gradient(135deg, #F0F7FF 0%, #FFFFFF 100%);
        border: 1px solid #BFDBFE;
        border-left: 4px solid #1E3A8A;
        border-radius: 10px;
        padding: 18px 20px;
        box-shadow: 0 1px 4px rgba(30, 58, 138, 0.04);
    }
    .endorsement-label {
        font-size: 0.72rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #1E3A8A;
        margin-bottom: 6px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .endorsement-words,
    .endorsement-words em {
        font-family: Georgia, 'Times New Roman', Times, serif !important;
        font-size: 1.08rem;
        font-weight: 700;
        color: #0F172A;
        font-style: italic !important;
        line-height: 1.45;
        letter-spacing: 0.01em;
    }

    /* Totals Summary Box */
    .totals-summary-box {
        background-color: #F8FAFC;
        border: 1px solid #CBD5E1;
        border-radius: 10px;
        padding: 18px 20px;
    }
    .totals-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 6px 0;
        font-size: 0.86rem;
        color: #475569;
    }
    .totals-row-value {
        font-weight: 600;
        color: #0F172A;
    }
    .totals-divider {
        border-top: 2px dashed #94A3B8;
        margin: 12px 0 10px;
    }
    .totals-grand-label {
        font-size: 0.98rem;
        font-weight: 800;
        color: #0F172A;
    }
    .totals-grand-value {
        font-size: 1.35rem;
        font-weight: 800;
        color: #0F1E4D;
    }

    /* Milestone Steps List */
    .milestone-step-item {
        display: flex;
        gap: 14px;
        padding: 12px 14px;
        border-radius: 8px;
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        margin-bottom: 10px;
    }
    .milestone-step-badge {
        flex-shrink: 0;
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #0284C7;
        color: #FFFFFF;
        font-weight: 700;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 4px rgba(2, 132, 199, 0.2);
    }
    .milestone-step-text {
        font-size: 0.88rem;
        color: #1E293B;
        line-height: 1.45;
        font-weight: 500;
    }

    /* Exclusions Alert Callout */
    .exclusions-callout {
        background-color: #FFFBEB;
        border: 1px solid #FDE68A;
        border-left: 4px solid #D97706;
        border-radius: 8px;
        padding: 16px 18px;
    }

    /* Copy Button Micro-interaction */
    .btn-copy-quote {
        background-color: #F1F5F9;
        border: 1px solid #CBD5E1;
        color: #475569;
        padding: 3px 8px;
        border-radius: 5px;
        font-size: 0.78rem;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-copy-quote:hover {
        background-color: #E2E8F0;
        color: #0F172A;
        border-color: #94A3B8;
    }
    .quotation-dossier {
        --dossier-gap: 1rem;
        --dossier-inset: clamp(.85rem, 2vw, 1.4rem);
    }
    .quotation-dossier .dossier-section-grid {
        --bs-gutter-x: var(--dossier-gap);
        --bs-gutter-y: var(--dossier-gap);
    }
    .quotation-dossier .page-titles h4 > .mono-voucher-badge {
        max-width: 100%;
        overflow-wrap: anywhere;
    }
    .quotation-dossier .dossier-meta {
        display: flex;
        flex-wrap: wrap;
        gap: .3rem .9rem;
        margin-top: .65rem;
        color: var(--ink-500);
        font-size: .8rem;
    }
    .quotation-dossier .dossier-table-wrap { padding-inline: var(--dossier-inset); }
    .quotation-dossier .quotation-service-table { border-spacing: 0 .4rem; }
    .quotation-dossier .quotation-service-table thead th {
        padding: .65rem .7rem;
        border-bottom: 1px solid var(--ink-100);
        white-space: normal;
    }
    .quotation-dossier .quotation-service-table tbody td {
        padding: .75rem .7rem;
        border-block: 1px solid var(--ink-100);
    }
    .quotation-dossier .quotation-service-table tbody td:first-child {
        border-inline-start: 1px solid var(--ink-100);
        border-radius: 10px 0 0 10px;
    }
    .quotation-dossier .quotation-service-table tbody td:last-child {
        border-inline-end: 1px solid var(--ink-100);
        border-radius: 0 10px 10px 0;
    }
    .quotation-dossier .quotation-service-table .financial-number { white-space: nowrap; }
    .quotation-dossier .dossier-amounts {
        padding: var(--dossier-inset);
        border-top: 1px solid var(--ink-100);
    }
    .quotation-dossier .dossier-amounts :is(.endorsement-box, .totals-summary-box) {
        height: 100%;
        padding: var(--dossier-inset);
        border-radius: 12px;
    }
    .quotation-dossier .endorsement-box {
        background: linear-gradient(145deg, rgb(37 99 235 / .075), transparent 72%), var(--accounts-row);
        border-color: var(--ink-100);
        border-inline-start-color: #2563eb;
    }
    .quotation-dossier .endorsement-words em { color: var(--navy-950); }
    .quotation-dossier .totals-row {
        align-items: baseline;
        gap: .5rem .8rem;
        color: var(--ink-500);
    }
    .quotation-dossier .totals-row > :last-child {
        margin-inline-start: auto;
        text-align: end;
        color: var(--navy-950);
    }
    .quotation-dossier .dossier-gst {
        margin-block: .35rem;
        padding: .4rem .65rem;
        border: 1px solid var(--ink-100);
        border-radius: 9px;
        background: rgb(37 99 235 / .055);
    }
    .quotation-dossier .dossier-grand-total { flex-wrap: wrap; padding-top: .25rem; }
    .quotation-dossier .totals-grand-label { color: var(--navy-950); }
    .quotation-dossier .totals-grand-value { font-size: clamp(1.05rem, .9rem + .65vw, 1.45rem); }

    #quotationDossierExportModal .modal-dialog { --bs-modal-width: 840px; }
    #quotationDossierExportModal .modal-content {
        max-height: calc(100dvh - 2 * var(--bs-modal-margin));
        border-radius: 18px !important;
        color: var(--navy-950);
        background: var(--paper-raised);
    }
    #quotationDossierExportModal .modal-header {
        align-items: flex-start;
        gap: .65rem;
        border-bottom: 1px solid var(--ink-100);
        background: linear-gradient(125deg, rgb(37 99 235 / .12), rgb(124 58 237 / .065), transparent) !important;
    }
    #quotationDossierExportModal .modal-header > div { min-width: 0; }
    #quotationDossierExportModal .modal-header .rounded-circle {
        flex: 0 0 36px;
        border-radius: 11px !important;
        background: linear-gradient(135deg, #2563eb, #60a5fa) !important;
        box-shadow: 0 8px 16px -8px #2563eb;
    }
    #quotationDossierExportModal .modal-title {
        color: var(--navy-950) !important;
        font-size: clamp(.95rem, .85rem + .35vw, 1.15rem) !important;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }
    #quotationDossierExportModal .modal-header small { color: var(--ink-500) !important; }
    #quotationDossierExportModal .modal-header .btn-close {
        flex-shrink: 0;
        margin: 0 0 0 auto;
        filter: none;
    }
    body[data-theme-version="dark"] #quotationDossierExportModal .modal-header .btn-close { filter: invert(1); }
    #quotationDossierExportModal .modal-body {
        overflow-y: auto;
        background: linear-gradient(125deg, rgb(45 212 191 / .15), rgb(96 165 250 / .08) 48%, rgb(167 139 250 / .19)), var(--paper-raised);
    }
    #quotationDossierExportModal .modal-body > .form-label { color: var(--navy-950) !important; }
    #quotationDossierExportModal_formats {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .65rem;
        margin: 0 0 1rem !important;
    }
    #quotationDossierExportModal_formats > div { width: auto; margin: 0; padding: 0; }
    #quotationDossierExportModal .export-format-card {
        --format-tone: 79 70 229;
        position: relative;
        overflow: hidden;
        padding: .75rem;
        border: 1px solid var(--ink-100);
        border-radius: 12px;
        background: var(--paper-raised);
        transition: transform .2s ease, box-shadow .22s ease, border-color .22s ease;
    }
    #quotationDossierExportModal [data-format="excel"] { --format-tone: 4 120 87; }
    #quotationDossierExportModal [data-format="pdf"] { --format-tone: 190 24 93; }
    #quotationDossierExportModal [data-format="word"] { --format-tone: 3 105 161; }
    #quotationDossierExportModal [data-format="print"] { --format-tone: 109 40 217; }
    #quotationDossierExportModal [data-format="clipboard"] { --format-tone: 154 52 18; }
    #quotationDossierExportModal .export-format-card:hover {
        border-color: rgb(var(--format-tone) / .6);
        box-shadow: 0 9px 18px -10px rgb(var(--format-tone) / .55);
    }
    #quotationDossierExportModal .export-format-card.active {
        border-color: rgb(var(--format-tone) / .75) !important;
        background: linear-gradient(135deg, rgb(var(--format-tone) / .10), transparent 85%), var(--paper-raised) !important;
        box-shadow: inset 3px 0 rgb(var(--format-tone));
    }
    #quotationDossierExportModal .fmt-icon-box {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        background: linear-gradient(145deg, rgb(var(--format-tone) / .08), rgb(var(--format-tone) / .19)), #fff !important;
        color: rgb(var(--format-tone)) !important;
        box-shadow: inset 0 0 0 1px rgb(var(--format-tone) / .16);
    }
    #quotationDossierExportModal .fmt-icon-box i { font-size: .93rem; }
    #quotationDossierExportModal .export-format-card .flex-grow-1 { min-width: 0; }
    #quotationDossierExportModal .export-format-card .justify-content-between {
        justify-content: flex-start !important;
        flex-wrap: wrap;
        gap: .22rem .4rem;
        margin-bottom: .22rem;
    }
    #quotationDossierExportModal .export-format-card .small { color: var(--ink-500) !important; }
    #quotationDossierExportModal :is(.export-configuration, .export-notice) {
        padding: .8rem !important;
        border-color: var(--ink-100) !important;
        border-radius: 11px !important;
        background: var(--paper-raised) !important;
    }
    #quotationDossierExportModal .export-notice { flex-wrap: wrap; gap: .45rem .65rem; }
    #quotationDossierExportModal .export-notice .badge {
        margin-inline-start: auto;
        border-color: #bfdbfe !important;
        border-radius: 999px;
        background: #eff6ff !important;
        color: #1e40af !important;
    }
    #quotationDossierExportModal .export-configuration .input-group {
        flex-wrap: nowrap;
        overflow: hidden;
        border: 1px solid var(--ink-100);
        border-radius: 10px;
        background: var(--paper-raised);
    }
    #quotationDossierExportModal .export-configuration .input-group:focus-within {
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgb(99 102 241 / .18);
    }
    #quotationDossierExportModal .export-configuration .input-group > * {
        margin: 0;
        border: 0;
        border-radius: 0 !important;
    }
    #quotationDossierExportModal .export-configuration .input-group-text {
        justify-content: center;
        min-width: 42px;
        background: #def5ee !important;
        color: #0f6656 !important;
    }
    #quotationDossierExportModal_filename {
        min-width: 0;
        min-height: 40px;
        padding-inline: .7rem;
        background: var(--paper-raised);
        color: var(--navy-950);
        box-shadow: none;
    }
    #quotationDossierExportModal #quotationDossierExportModal_extension {
        padding-inline: .7rem;
        background: #eae5ff !important;
        color: #4930a3 !important;
        font-variant-numeric: tabular-nums;
    }
    #quotationDossierExportModal .modal-footer {
        gap: .5rem;
        padding-block: .8rem !important;
        border-color: var(--ink-100);
        background: var(--paper-raised) !important;
    }
    #quotationDossierExportModal .modal-footer .btn { min-height: 38px; margin: 0; border-radius: 9px; }
    #quotationDossierExportModal_btn_download { background: linear-gradient(135deg, #2563eb, #1e40af) !important; }
    @media (max-width: 767.98px) {
        #quotationDossierExportModal_formats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        #quotationDossierExportModal :is(.modal-header, .modal-body, .modal-footer) { padding-inline: 1rem !important; }
        #quotationDossierExportModal .export-format-card { padding: .65rem; }
        #quotationDossierExportModal_btn_download { min-width: 0 !important; }
    }
    @media (prefers-reduced-motion: reduce) {
        #quotationDossierExportModal .export-format-card { transition: none; }
        #quotationDossierExportModal .export-format-card:hover { transform: none; }
    }

    @media (max-width: 767.98px) {
        .quotation-dossier .quotation-service-table,
        .quotation-dossier .quotation-service-table tbody { display: block; }
        .quotation-dossier .quotation-service-table thead {
            position: absolute;
            width: 1px;
            height: 1px;
            overflow: hidden;
            clip-path: inset(50%);
        }
        .quotation-dossier .quotation-service-table tbody tr {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .6rem .85rem;
            margin-block: .65rem;
            padding: .75rem;
            border: 1px solid var(--ink-100);
            border-radius: 10px;
            background: var(--accounts-row);
        }
        .quotation-dossier .quotation-service-table tbody td {
            display: block;
            padding: 0;
            border: 0;
            background: transparent;
            text-align: start !important;
        }
        .quotation-dossier .quotation-service-table tbody td:first-child,
        .quotation-dossier .quotation-service-table tbody td:last-child { border: 0; }
        .quotation-dossier .quotation-service-table td:is(:first-child, :nth-child(2), [colspan]) { grid-column: 1 / -1; }
        .quotation-dossier .quotation-service-table td[data-label]::before {
            content: attr(data-label);
            display: block;
            margin-bottom: .12rem;
            color: var(--ink-500);
            font-size: .72rem;
        }
    }
</style>

@include('pages.accounts.quotations.appearance')
@include('pages.accounts.quotations.button_effects')

<div class="content-body quotation-page quotation-detail-page quotation-button-effects quotation-dossier">
    <div class="container-fluid">
        <!-- Breadcrumb & Top Executive Action Bar -->
        <div class="row page-titles mb-4">
            <div class="col-lg-6 col-md-12 p-md-0 d-flex align-items-center">
                <div class="welcome-text">
                    <nav aria-label="breadcrumb" class="mb-1">
                        <ol class="breadcrumb mb-0 py-0" style="font-size: 0.78rem;">
                            <li class="breadcrumb-item"><a href="{{ route('accounts.quotations.index') }}" class="text-decoration-none text-muted">Accounts</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('accounts.quotations.index') }}" class="text-decoration-none text-muted">Quotations</a></li>
                            <li class="breadcrumb-item active fw-bold text-dark" aria-current="page">{{ $quotation->quotation_number }}</li>
                        </ol>
                    </nav>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                        <h4 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                            <i class="fas fa-file-invoice-dollar quotation-title-icon" aria-hidden="true"></i>
                            <span>Quotation:</span>
                            <span class="mono-voucher-badge">{{ $quotation->quotation_number }}</span>
                        </h4>

                        <!-- Copy Quotation Number Button -->
                        <button type="button" class="btn btn-copy-quote" onclick="copyQuotationNum('{{ $quotation->quotation_number }}', this)" title="Copy Quotation Number">
                            <i class="fas fa-copy me-1"></i><span>Copy</span>
                        </button>

                        @php
                            $status = $quotation->status ?? 'draft';
                            $statusConfig = match($status) {
                                'sent'      => ['class' => 'status-sent', 'label' => 'Sent to Client'],
                                'accepted'  => ['class' => 'status-accepted', 'label' => 'Accepted / Confirmed'],
                                'converted' => ['class' => 'status-converted', 'label' => 'Converted to Job'],
                                'rejected'  => ['class' => 'status-rejected', 'label' => 'Rejected'],
                                default     => ['class' => 'status-draft', 'label' => 'Draft (Internal Review)'],
                            };
                        @endphp
                        <span class="status-indicator-pill {{ $statusConfig['class'] }}">
                            <span class="status-dot"></span>
                            {{ $statusConfig['label'] }}
                        </span>
                    </div>

                    <!-- Meta Subtitle -->
                    <div class="dossier-meta">
                        <span><i class="far fa-calendar-alt me-1 text-primary"></i> Generated: <strong class="text-dark">{{ $quotation->created_at->format('d-M-Y h:i A') }}</strong></span>
                        <span><i class="fas fa-building me-1 text-primary"></i> Branch: <strong class="text-dark">{{ $quotation->branch?->branch_name ?? 'Head Office (Salem)' }}</strong></span>
                        @if($quotation->creator)
                            <span><i class="fas fa-user-edit me-1 text-primary"></i> Prepared by: <strong class="text-dark">{{ $quotation->creator->name }}</strong></span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Header Action Controls -->
            <div class="col-lg-6 col-md-12 p-md-0 justify-content-lg-end mt-3 mt-lg-0 d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('accounts.quotations.index') }}" class="btn btn-sm btn-light border fw-semibold" style="color: #334155; font-size: 0.84rem;">
                    <i class="fas fa-arrow-left me-1"></i> Directory
                </a>
                @can('account.edit')
                <a href="{{ route('accounts.quotations.edit', $quotation->id) }}" class="btn btn-sm btn-outline-primary border fw-semibold" style="font-size: 0.84rem;">
                    <i class="fas fa-edit me-1"></i> Edit Dossier
                </a>
                @endcan
                <button type="button" class="btn btn-sm btn-outline-success fw-semibold" data-bs-toggle="modal" data-bs-target="#quotationDossierExportModal" style="font-size: 0.84rem;">
                    <i class="fas fa-file-export me-1"></i> Export
                </button>
                <a href="{{ route('accounts.quotations.print', $quotation->id) }}" target="_blank" class="btn btn-sm btn-navy shadow-sm fw-semibold" style="font-size: 0.84rem;">
                    <i class="fas fa-print me-1"></i> Print A4 Dossier
                </a>
            </div>
        </div>

        <!-- Success & Error Alerts -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-4 border-0 shadow-sm d-flex align-items-center" role="alert">
                <i class="fas fa-check-circle me-2 text-success fs-5"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 px-3 mb-4 border-0 shadow-sm d-flex align-items-center" role="alert">
                <i class="fas fa-exclamation-circle me-2 text-danger fs-5"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Quotation Subject Banner -->
        @if($quotation->subject)
        <div class="alert alert-light border py-3 px-4 mb-4 rounded-3 d-flex align-items-center gap-3 bg-white shadow-sm" style="border-left: 4px solid #1E3A8A !important;">
            <div class="p-2 bg-primary-subtle text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                <i class="fas fa-heading fs-5"></i>
            </div>
            <div>
                <span class="text-uppercase fw-bold text-dark small" style="font-size: 0.70rem; letter-spacing: 0.06em;">Proposal Official Subject Line</span>
                <div class="fw-bold text-dark" style="font-size: 1.02rem; color: #0F1E4D !important;">{{ $quotation->subject }}</div>
            </div>
        </div>
        @endif

        <!-- Row 1: Bento Profile Snapshots (Client & Quarry Concession) -->
        <div class="row g-4 mb-4 dossier-section-grid">
            <!-- Client & Commercial Profile -->
            <div class="col-lg-6">
                <div class="bento-card card-accent-blue h-100">
                    <div class="py-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center rounded-top">
                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="fas fa-building text-primary me-2"></i>Client & Commercial Profile
                        </h6>
                        @if($quotation->customer)
                            <a href="{{ route('customers.show', $quotation->customer->slug ?? $quotation->customer_id) }}" class="small fw-semibold text-decoration-none" style="color: #1E3A8A;">
                                View Full Profile <i class="fas fa-arrow-right ms-1"></i>
                            </a>
                        @endif
                    </div>
                    <div class="p-4 bg-white rounded-bottom">
                        <!-- Company Name Display -->
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="meta-label">
                                <i class="far fa-id-badge text-primary"></i> Company / Commercial Firm Name
                            </div>
                            <div class="meta-value fs-5 fw-bold" style="color: #0F1E4D;">
                                {{ $quotation->company_name ?: ($quotation->customer?->company_name ?: $quotation->customer_name) }}
                            </div>
                        </div>

                        <!-- Client Metadata Grid -->
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-user text-primary"></i> Contact Person
                                </div>
                                <div class="meta-value">{{ $quotation->customer_name ?: 'N/A' }}</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-phone-alt text-primary"></i> Contact Phone
                                </div>
                                <div class="meta-value">
                                    @if($quotation->phone)
                                        <a href="tel:{{ $quotation->phone }}">
                                            <i class="fas fa-phone-volume me-1 text-success small"></i>{{ $quotation->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-envelope text-primary"></i> Email Address
                                </div>
                                <div class="meta-value text-break">
                                    @if($quotation->email)
                                        <a href="mailto:{{ $quotation->email }}">
                                            <i class="far fa-envelope-open me-1 text-info small"></i>{{ $quotation->email }}
                                        </a>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-file-invoice text-primary"></i> Client GSTIN
                                </div>
                                <div class="meta-value">
                                    @if($quotation->gst_number)
                                        <span class="badge bg-light text-dark border px-2 py-1 fw-bold" style="font-family: monospace; font-size: 0.82rem;">
                                            <i class="fas fa-check-circle text-success me-1"></i>{{ $quotation->gst_number }}
                                        </span>
                                    @else
                                        <span class="badge bg-light text-primary border px-2 py-1">Not Registered</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Registered Billing Address (Crisp High-Contrast Slate) -->
                        <div class="pt-2 border-top">
                            <div class="meta-label">
                                <i class="fas fa-map-marker-alt text-primary"></i> Registered Billing Address
                            </div>
                            <div class="meta-value fw-normal mt-1" style="color: #1E293B; line-height: 1.45;">
                                <i class="fas fa-map-pin me-1 text-secondary opacity-75"></i>
                                {{ $quotation->address ?: 'Concession Mining Area, Tamil Nadu' }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quarry Concession Particulars -->
            <div class="col-lg-6">
                <div class="bento-card card-accent-emerald h-100">
                    <div class="py-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center rounded-top">
                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="fas fa-mountain text-success me-2"></i>Quarry Concession Snapshot
                        </h6>
                        @if($quotation->leaseApplication)
                            <span class="badge bg-info-subtle text-info border border-info-subtle fw-bold px-2 py-1">
                                <i class="fas fa-link me-1"></i>Ref: {{ $quotation->leaseApplication->application_no ?: 'LA #' . $quotation->leaseApplication->id }}
                            </span>
                        @endif
                    </div>
                    <div class="p-4 bg-white rounded-bottom">
                        <!-- Quarry Concession Title -->
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="meta-label">
                                <i class="fas fa-layer-group text-success"></i> Quarry Concession Title
                            </div>
                            <div class="meta-value fs-5 fw-bold" style="color: #0F172A;">
                                {{ $quotation->quarry_name ?: ($quotation->village ? $quotation->village . ' Quarry' : 'Quarry Concession') }}
                            </div>
                        </div>

                        <!-- Quarry Metadata Grid -->
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-map-signs text-success"></i> Survey Field Nos (S.F. Nos)
                                </div>
                                <div class="meta-value">
                                    @if($quotation->survey_numbers)
                                        <span class="badge bg-light text-dark border px-2 py-1 fw-bold" style="font-family: monospace; font-size: 0.85rem;">
                                            <i class="fas fa-map-pin text-primary me-1"></i>{{ $quotation->survey_numbers }}
                                        </span>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-vector-square text-success"></i> Sanctioned Extent
                                </div>
                                <div class="meta-value">
                                    @if($quotation->area_extent_ha)
                                        <span class="badge bg-light text-dark border px-2 py-1 fw-bold">
                                            <i class="fas fa-chart-area text-success me-1"></i>{{ is_numeric($quotation->area_extent_ha) ? number_format((float)$quotation->area_extent_ha, 4) : $quotation->area_extent_ha }} Ha
                                        </span>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-map-marked-alt text-success"></i> Village & Taluk
                                </div>
                                <div class="meta-value" style="color: #1E293B;">
                                    {{ $quotation->village ?: 'N/A' }}{{ $quotation->taluk ? ', ' . $quotation->taluk : '' }}
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="meta-label">
                                    <i class="fas fa-landmark text-success"></i> Revenue District
                                </div>
                                <div class="meta-value" style="color: #1E293B;">
                                    {{ $quotation->district?->name ?? 'Tamil Nadu' }}
                                </div>
                            </div>
                            <div class="col-sm-12">
                                <div class="meta-label">
                                    <i class="fas fa-gem text-success"></i> Target Mineral / Geological Formation
                                </div>
                                <div class="meta-value fw-semibold" style="color: #0F172A;">
                                    <i class="fas fa-circle-notch text-success small me-1"></i>
                                    {{ $quotation->mineral_name ?: 'Rough Stone / Multi-Coloured Granite' }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Statutory Services Scope & Commercial Schedule Table Card -->
        <div class="bento-card card-accent-navy mb-4 overflow-hidden">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                <h5 class="mb-0 fw-bold text-dark d-flex align-items-center">
                    <i class="fas fa-list-ol text-primary me-2"></i>Statutory Services Scope & Commercial Schedule
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge bg-light text-dark border px-2 py-1 fw-bold" style="font-size: 0.8rem;">
                        <i class="fas fa-cubes text-primary me-1"></i>{{ $quotation->items->count() }} Line {{ \Illuminate\Support\Str::plural('Item', $quotation->items->count()) }}
                    </span>
                    <button type="button" class="btn btn-sm btn-outline-success border" data-bs-toggle="modal" data-bs-target="#quotationDossierExportModal" title="Export Quotation Schedule">
                        <i class="fas fa-download me-1"></i> Export
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive dossier-table-wrap">
                    <table class="table table-hover table-line-items quotation-service-table" role="table">
                        <thead>
                            <tr>
                                <th style="width: 5%; text-align: center;">#</th>
                                <th style="width: 45%;">Service Description &amp; Statutory Scope</th>
                                <th style="width: 12%; text-align: center;">Qty / Extent</th>
                                <th style="width: 10%; text-align: center;">Unit</th>
                                <th style="width: 13%; text-align: right;">Unit Rate (₹)</th>
                                <th style="width: 15%; text-align: right;">Subtotal (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($quotation->items as $item)
                            <tr>
                                <td class="text-center">
                                    <span class="item-iteration-pill">{{ $loop->iteration }}</span>
                                </td>
                                <td>
                                    <div class="fw-bold text-dark" style="font-size: 0.92rem;">{{ $item->service_name }}</div>
                                    @if($item->description)
                                        @php
                                            $descLines = array_values(array_filter(array_map(function ($line) {
                                                return trim(preg_replace('/^[•\-\*]\s*/u', '', trim($line)));
                                            }, preg_split('/\r\n|\r|\n/', $item->description)), function ($line) {
                                                return $line !== '';
                                            }));
                                        @endphp
                                        @if(count($descLines) > 0)
                                            <ul class="text-dark small mt-1 mb-0 ps-3" style="font-size: 0.81rem; line-height: 1.4; color: #475569 !important; list-style-type: disc;">
                                                @foreach($descLines as $descLine)
                                                    <li>{{ $descLine }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    @endif
                                </td>
                                <td class="text-center fw-bold text-dark financial-number" data-label="Quantity">
                                    {{ inr($item->quantity) }}
                                </td>
                                <td class="text-center text-muted fw-semibold" data-label="Unit">
                                    {{ $item->unit ?: 'Job' }}
                                </td>
                                <td style="text-align: right;" class="text-dark fw-semibold financial-number" data-label="Unit rate">
                                    ₹ {{ inr($item->unit_rate) }}
                                </td>
                                <td style="text-align: right;" class="fw-bold text-dark financial-number fs-6" data-label="Subtotal">
                                    ₹ {{ inr($item->subtotal) }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <i class="fas fa-box-open fa-2x mb-2 d-block opacity-50"></i>
                                    No line items specified for this quotation.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Financial Calculation Summary Footnote -->
                @php
                    $gstRate = (float) ($quotation->tax_rate ?? 18);
                    $gstRateLabel = rtrim(rtrim(number_format($gstRate, 2, '.', ''), '0'), '.');
                    $halfGstRateLabel = rtrim(rtrim(number_format($gstRate / 2, 3, '.', ''), '0'), '.');
                @endphp
                <div class="dossier-amounts">
                    <div class="row g-4 align-items-stretch dossier-section-grid">
                        <!-- Total Quotation Value in Words FinTech Box -->
                        <div class="col-lg-7">
                            <div class="endorsement-box h-100">
                                <div class="endorsement-label">
                                    <i class="fas fa-coins text-warning"></i>
                                    <span>Total Quotation Value in Words (Indian Currency)</span>
                                </div>
                                <div class="endorsement-words" style="font-family: Georgia, 'Times New Roman', Times, serif !important; font-style: italic !important;">
                                    <em style="font-family: Georgia, 'Times New Roman', Times, serif !important; font-style: italic !important;">"{{ $quotation->amount_in_words_rupees_only }}"</em>
                                </div>
                                <div class="d-flex align-items-center gap-2 mt-2 pt-2 border-top border-light" style="font-size: 0.78rem; color: #475569;">
                                    <i class="fas fa-shield-alt text-success"></i>
                                    <span>GST Rate {{ $gstRateLabel }}%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Commercial Summary Totals Breakdown Box -->
                        <div class="col-lg-5">
                            <div class="totals-summary-box">
                                <div class="totals-row">
                                    <span><i class="fas fa-calculator me-1 text-primary"></i> Services Net Subtotal:</span>
                                    <span class="totals-row-value financial-number">₹ {{ inr($quotation->subtotal) }}</span>
                                </div>
                                <div class="dossier-gst">
                                    <div class="totals-row">
                                        <span>CGST {{ $halfGstRateLabel }}%</span>
                                        <span class="totals-row-value financial-number">₹ {{ inr($quotation->tax_amount / 2) }}</span>
                                    </div>
                                    <div class="totals-row">
                                        <span>SGST {{ $halfGstRateLabel }}%</span>
                                        <span class="totals-row-value financial-number">₹ {{ inr($quotation->tax_amount / 2) }}</span>
                                    </div>
                                </div>
                                <div class="totals-divider"></div>
                                <div class="totals-row dossier-grand-total">
                                    <span class="totals-grand-label">
                                        <i class="fas fa-receipt me-1 text-primary"></i> Grand Total:
                                    </span>
                                    <span class="totals-grand-value financial-number">
                                        ₹ {{ inr($quotation->total_amount) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2B: Remittance Details, Terms & Exclusions Bento Grid -->
        @php
            $bank = $quotation->bankAccount ?? \App\Models\BankAccount::where('is_default', true)->first() ?? \App\Models\BankAccount::first();
        @endphp

        <div class="row g-4 mb-4 dossier-section-grid">
            <!-- Official Remittance Bank Details -->
            <div class="col-lg-4">
                <div class="bento-card card-accent-sky h-100">
                    <div class="py-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center rounded-top">
                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="fas fa-university text-primary me-2"></i>Remittance Bank Details
                        </h6>
                        <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold small">
                            <i class="fas fa-shield-alt me-1"></i>Verified
                        </span>
                    </div>
                    <div class="p-3 bg-white rounded-bottom">
                        <div class="p-3 rounded border" style="background-color: #F8FAFC; border-color: #CBD5E1 !important;">
                            <div class="mb-2">
                                <div class="meta-label mb-0" style="font-size: 0.68rem;"><i class="fas fa-building text-primary"></i> Beneficiary Name</div>
                                <div class="fw-bold text-dark" style="font-size: 0.88rem; color: #0F1E4D !important;">{{ $bank->account_name ?? 'GEO TECHNICAL MINING SOLUTIONS' }}</div>
                            </div>
                            <div class="row g-2 pt-2 border-top">
                                <div class="col-12 mb-2">
                                    <div class="meta-label mb-0" style="font-size: 0.68rem;"><i class="fas fa-hashtag text-primary"></i> Current Account No.</div>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <span class="font-monospace fw-bold text-dark" style="font-size: 0.88rem;">{{ $bank->account_number ?? '107302000001265' }}</span>
                                        <button type="button" class="copy-bank-btn" onclick="copyQuotationNum('{{ $bank->account_number ?? '107302000001265' }}', this)" title="Copy Account Number">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 mb-2 pt-2 border-top">
                                    <div class="meta-label mb-0" style="font-size: 0.68rem;"><i class="fas fa-key text-primary"></i> IFSC Code</div>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <span class="badge bg-light text-dark border px-2 py-1 fw-bold font-monospace" style="font-size: 0.82rem;">{{ $bank->ifsc_code ?? 'IOBA0001073' }}</span>
                                        <button type="button" class="copy-bank-btn" onclick="copyQuotationNum('{{ $bank->ifsc_code ?? 'IOBA0001073' }}', this)" title="Copy IFSC">
                                            <i class="fas fa-copy"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 pt-2 border-top">
                                    <div class="meta-label mb-0" style="font-size: 0.68rem;"><i class="fas fa-code-branch text-primary"></i> Bank &amp; Branch</div>
                                    <div class="small text-muted fw-semibold" style="font-size: 0.78rem;">
                                        {{ $bank->bank_name ?? 'Indian Overseas Bank' }}
                                        @if(!empty($bank->branch_name))
                                            / {{ $bank->branch_name }}
                                        @endif
                                    </div>
                                </div>
                                <div class="col-12 pt-2 border-top">
                                    <div class="meta-label mb-0" style="font-size: 0.68rem;"><i class="fas fa-signature text-primary"></i> Authorized Signatory / Branch</div>
                                    <div class="small fw-bold text-dark" style="font-size: 0.82rem;">
                                        {{ $quotation->authorized_signatory ?: 'Dr. S. Karuppannan, M.Sc., Ph.D.' }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Milestone Payment Terms & Validity -->
            <div class="col-lg-4">
                <div class="bento-card card-accent-sky h-100">
                    <div class="py-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center rounded-top">
                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="fas fa-tasks text-info me-2"></i>Payment Terms &amp; Validity
                        </h6>
                        <span class="badge bg-light text-dark border px-2 py-1 fw-bold" style="font-size: 0.8rem;">
                            <i class="far fa-clock me-1 text-primary"></i>{{ $quotation->validity_days }} Days
                        </span>
                    </div>
                    <div class="p-4 bg-white rounded-bottom">
                        <div class="meta-label mb-2">
                            <i class="fas fa-stream text-primary"></i> Payment Schedule
                        </div>

                        @php
                            $termsRaw = $quotation->payment_terms ?: "1. 50% Mobilization advance along with confirmed work order.\n2. 30% upon preparation & submission of draft statutory mining / environmental documentation.\n3. 20% upon final statutory clearance & dispatch of statutory order copies.";
                            $termsLines = array_filter(array_map('trim', explode("\n", $termsRaw)));
                        @endphp

                        <div class="mt-2">
                            @foreach($termsLines as $index => $line)
                                @php
                                    $cleanLine = preg_replace('/^\d+[\.\)]\s*/', '', $line);
                                @endphp
                                <div class="milestone-step-item">
                                    <div class="milestone-step-badge">{{ $index + 1 }}</div>
                                    <div class="milestone-step-text">
                                        {{ $cleanLine }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statutory Exclusions & Compliance Remarks -->
            <div class="col-lg-4">
                <div class="bento-card card-accent-amber h-100">
                    <div class="py-3 px-4 border-bottom bg-white d-flex justify-content-between align-items-center rounded-top">
                        <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                            <i class="fas fa-shield-alt text-warning me-2"></i>Statutory Exclusions
                        </h6>
                    </div>
                    <div class="p-4 bg-white rounded-bottom">
                        <div class="meta-label mb-2">
                            <i class="fas fa-balance-scale text-warning"></i> Government Statutory Exclusions
                        </div>

                        <div class="exclusions-callout mb-3">
                            <div class="d-flex align-items-start gap-2">
                                <i class="fas fa-exclamation-triangle text-warning mt-1"></i>
                                <div class="small fw-semibold" style="color: #0F172A; line-height: 1.5;">
                                    {{ $quotation->exclusions ?: "Government statutory scrutiny fees, SEIAA presentation fees, TNPCB consent application fees, and district DMF levies are to be paid directly by the client via government challans." }}
                                </div>
                            </div>
                        </div>

                        @if($quotation->notes)
                        <div class="pt-2 border-top">
                            <div class="meta-label mb-1">
                                <i class="fas fa-sticky-note text-secondary"></i> Internal Remarks / Workflow Notes
                            </div>
                            <div class="p-3 bg-light rounded border small text-dark fw-medium" style="line-height: 1.45;">
                                {{ $quotation->notes }}
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Connected Payment Receipts & Collections (FinTech Ledger Integration) -->
        @if($quotation->receipts && $quotation->receipts->count() > 0)
        <div class="bento-card card-accent-navy mb-4">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                <h6 class="mb-0 fw-bold text-dark d-flex align-items-center">
                    <i class="fas fa-receipt text-success me-2"></i>Linked Payment Receipts & Collections
                </h6>
                <span class="badge bg-success-subtle text-success border border-success-subtle fw-bold">
                    {{ $quotation->receipts->count() }} Recorded {{ \Illuminate\Support\Str::plural('Receipt', $quotation->receipts->count()) }}
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-line-items mb-0">
                        <thead>
                            <tr>
                                <th style="width: 15%;">Receipt Voucher</th>
                                <th style="width: 15%;">Payment Date</th>
                                <th style="width: 15%;">Payment Mode</th>
                                <th style="width: 20%;">Instrument / Ref No</th>
                                <th style="width: 15%; text-align: right;">Amount (₹)</th>
                                <th style="width: 10%; text-align: center;">Status</th>
                                <th style="width: 10%; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($quotation->receipts as $receipt)
                            <tr>
                                <td>
                                    <span class="mono-voucher-badge">{{ $receipt->receipt_number }}</span>
                                </td>
                                <td class="text-dark fw-semibold">
                                    {{ $receipt->payment_date ? \Carbon\Carbon::parse($receipt->payment_date)->format('d-M-Y') : 'N/A' }}
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border text-uppercase">
                                        {{ $receipt->payment_mode ?: 'N/A' }}
                                    </span>
                                </td>
                                <td class="text-dark small">
                                    {{ $receipt->reference_number ?: 'N/A' }}
                                </td>
                                <td style="text-align: right;" class="fw-bold text-success financial-number">
                                    ₹ {{ inr($receipt->amount) }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        Settled
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="{{ route('accounts.receipts.show', $receipt->id) }}" class="btn btn-sm btn-light border py-1 px-2" title="View Receipt Dossier">
                                        <i class="fas fa-eye text-primary"></i>
                                    </a>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        @endif

    </div>
</div>

@include('pages.accounts.partials.export_modal', [
    'id' => 'quotationDossierExportModal',
    'title' => 'Quotation Commercial Schedule • ' . $quotation->quotation_number,
    'tableSelector' => 'table.table-line-items',
    'filename' => 'GTMS_Quotation_' . str_replace(['/', '\\'], '_', $quotation->quotation_number) . '_' . date('Ymd')
])

@push('scripts')
<script>
    /**
     * Copy Quotation Number to Clipboard with Feedback
     */
    function copyQuotationNum(num, btnElement) {
        if (!navigator.clipboard) {
            // Fallback for non-https or older browser environments
            const tempInput = document.createElement("input");
            tempInput.value = num;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand("copy");
            document.body.removeChild(tempInput);
            showCopyFeedback(btnElement);
            return;
        }

        navigator.clipboard.writeText(num).then(() => {
            showCopyFeedback(btnElement);
        }).catch(err => {
            console.error('Failed to copy text: ', err);
        });
    }

    function showCopyFeedback(btnElement) {
        const originalHtml = btnElement.innerHTML;
        btnElement.innerHTML = '<i class="fas fa-check text-success me-1"></i><span class="text-success fw-bold">Copied!</span>';
        btnElement.classList.add('bg-white', 'border-success');
        
        setTimeout(() => {
            btnElement.innerHTML = originalHtml;
            btnElement.classList.remove('bg-white', 'border-success');
        }, 1800);
    }
</script>
@endpush
@endsection
