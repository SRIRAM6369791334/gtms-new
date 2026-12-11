@extends('layouts.app')

@section('title', 'Quotations Management • GTMS')

@section('main_content')
@push('styles')
    @include('pages.accounts.partials.theme')
@endpush

@include('pages.accounts.quotations.appearance')

<style>
    .quotation-heading {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 1.25rem;
    }

    .quotation-breadcrumb {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .25rem .65rem;
        margin-bottom: .5rem;
        border: 1px solid #fde68a;
        border-radius: 999px;
        background: #fef3c7;
        color: #92400e;
        font-size: .72rem;
        font-weight: 700;
    }
    .quotation-breadcrumb a { color: inherit; }
    .quotation-breadcrumb a:hover { text-decoration: underline; }

    .quotation-heading h1 {
        color: var(--navy-950);
        background: linear-gradient(90deg, var(--navy-950), #1e40af);
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
        font-family: 'Sora', sans-serif;
        font-size: clamp(1.45rem, 1.1rem + 1.2vw, 1.95rem);
        font-weight: 700;
        letter-spacing: -.02em;
        margin: .15rem 0 0;
    }

    body[data-theme-version="dark"] .quotation-heading h1 {
        background-image: linear-gradient(90deg, var(--navy-950), #93c5fd);
    }
    .quotation-heading .btn { min-height: 40px; border-radius: 999px; }
    .quotation-heading .btn-outline-primary {
        background: var(--accounts-surface);
        color: var(--navy-950);
        border-color: var(--accounts-edge);
        box-shadow: var(--accounts-shadow);
    }
    .quotation-heading .btn-outline-primary:hover { border-color: #93c5fd; }
    .quotation-heading .btn-primary {
        background: linear-gradient(135deg, #2563eb, #1e40af);
        border-color: #1d4ed8;
        box-shadow: 0 3px 8px rgba(37, 99, 235, .22);
    }
    .quotation-heading .btn-primary:hover {
        background: linear-gradient(135deg, #1d4ed8, #1e3a8a);
        border-color: #1e40af;
        box-shadow: 0 5px 14px rgba(37, 99, 235, .28);
    }

    .quotation-summary-card {
        --summary-hover-ease: cubic-bezier(.16, 1, .3, 1);
        --summary-sheen-opacity: .55;
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: .85rem;
        height: 100%;
        padding: 1.15rem 1.2rem 1.1rem;
        border: 1px solid rgb(var(--summary-tone) / .16);
        border-radius: 16px;
        position: relative;
        overflow: hidden;
        isolation: isolate;
        background:
            radial-gradient(120% 90% at 100% 0%, rgb(var(--summary-tone) / .13), transparent 55%),
            var(--accounts-surface);
        color: var(--navy-950);
        box-shadow: var(--accounts-shadow);
        text-decoration: none;
        transition: transform .25s var(--summary-hover-ease), box-shadow .25s ease, border-color .25s ease;
    }

    .quotation-summary-card[aria-current] {
        border-color: rgb(var(--summary-tone) / .38);
        box-shadow: 0 2px 4px rgba(15, 23, 42, .04), 0 12px 28px -8px rgba(15, 23, 42, .12);
    }
    .quotation-summary-card:is(:hover, :focus-visible) {
        color: var(--navy-950);
        border-color: rgb(var(--summary-tone) / .38);
        box-shadow: 0 20px 38px -16px rgb(var(--summary-tone) / .45), 0 2px 6px rgba(15, 23, 42, .05);
        transform: translateY(-5px);
    }
    .quotation-summary-card:active { transform: translateY(-2px) scale(.99); }

    .quotation-summary-card::before {
        content: '';
        position: absolute;
        inset: 0 0 auto;
        height: 3px;
        background: linear-gradient(90deg, rgb(var(--summary-tone)), rgb(var(--summary-tone) / .25));
        transform: scaleX(.32);
        transform-origin: left;
        transition: transform .55s var(--summary-hover-ease);
    }
    .quotation-summary-card::after {
        content: '';
        position: absolute;
        inset: 0 auto 0 -70%;
        width: 50%;
        background: linear-gradient(105deg, transparent, rgb(255 255 255 / var(--summary-sheen-opacity)), transparent);
        transform: skewX(-18deg);
        pointer-events: none;
        transition: left .75s ease;
        z-index: 1;
    }
    .quotation-summary-card:is(:hover, :focus-visible)::before { transform: scaleX(1); }
    .quotation-summary-card:is(:hover, :focus-visible)::after { left: 130%; }
    .quotation-summary-card:focus-visible,
    .quotation-heading .btn:focus-visible,
    .status-tab-pill:focus-visible,
    .quotation-code-link:focus-visible {
        outline: 2px solid #2563eb;
        outline-offset: 3px;
    }

    .summary-blue { --summary-tone: 37 99 235; --summary-ink: #1e40af; }
    .summary-purple { --summary-tone: 124 58 237; --summary-ink: #5b21b6; }
    .summary-green { --summary-tone: 22 163 74; --summary-ink: #166534; }
    .summary-amber { --summary-tone: 217 119 6; --summary-ink: #92400e; }

    body[data-theme-version="dark"] .quotation-summary-card { --summary-sheen-opacity: .10; }
    body[data-theme-version="dark"] .quotation-summary-label,
    body[data-theme-version="dark"] .quotation-summary-note {
        color: #cbd5e1;
    }

    .quotation-summary-icon,
    .quotation-panel-icon {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: linear-gradient(135deg, rgb(var(--summary-tone)), rgb(var(--summary-tone) / .72));
        color: #fff;
        box-shadow: 0 10px 20px -8px rgb(var(--summary-tone) / .6);
        font-size: 1.15rem;
        transition: transform .25s ease;
    }
    .quotation-summary-icon { transition: transform .45s cubic-bezier(.34, 1.56, .64, 1); }
    .quotation-summary-card:is(:hover, :focus-visible) .quotation-summary-icon {
        transform: translateY(-2px) rotate(-8deg) scale(1.08);
    }
    .quotation-panel-icon { --summary-tone: 37 99 235; width: 40px; height: 40px; border-radius: 12px; }

    .quotation-summary-copy { min-width: 0; }

    .quotation-summary-label {
        display: block;
        margin: .3rem 0 .6rem;
        font-size: .72rem;
        font-weight: 700;
        letter-spacing: .03em;
        text-transform: uppercase;
        color: var(--ink-500);
    }

    .quotation-summary-note {
        display: inline-block;
        padding: .18rem .55rem;
        border: 1px solid rgb(var(--summary-tone) / .16);
        border-radius: 999px;
        background: rgb(var(--summary-tone) / .09);
        color: var(--summary-ink);
        font-size: .72rem;
        font-weight: 650;
    }

    .quotation-summary-value {
        display: block;
        margin: .15rem 0;
        font-size: clamp(1.25rem, 1rem + 1vw, 2rem);
        font-weight: 750;
        line-height: 1.05;
        font-variant-numeric: tabular-nums;
        overflow-wrap: anywhere;
    }

    /* Quick Status Segmented Filter Tabs */
    .quotation-status-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        margin-bottom: 1.1rem !important;
    }
    .status-tab-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 6px 14px;
        border-radius: 9999px;
        background-color: var(--accounts-row);
        border: 1px solid var(--ink-100);
        color: var(--navy-950);
        font-size: 0.82rem;
        font-weight: 700;
        text-decoration: none;
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        line-height: 1.2;
    }
    .status-tab-pill:not(.active):is(:hover, :focus-visible) {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
        box-shadow: 0 5px 12px rgba(37, 99, 235, .12);
    }
    .status-tab-pill.active {
        background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);
        border-color: #0F1E4D;
        color: #FFFFFF;
        box-shadow: 0 3px 10px rgba(15, 30, 77, 0.22);
    }
    .status-tab-pill .status-tab-count {
        padding: 2px 7px;
        border-radius: 9999px;
        font-size: 0.72rem;
        font-weight: 800;
        background-color: #E2E8F0;
        color: #0F172A;
        font-variant-numeric: tabular-nums;
        line-height: 1;
    }
    .status-tab-pill.active .status-tab-count {
        background-color: rgba(255, 255, 255, 0.28);
        color: #FFFFFF;
    }
    .status-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .dot-draft { background-color: #64748B; }
    .dot-sent { background-color: #0284C7; }
    .dot-accepted { background-color: #10B981; }
    .dot-converted { background-color: #8B5CF6; }
    .dot-rejected { background-color: #EF4444; }

    /* Filter toolbar */
    .filter-card-pro {
        --filter-border: var(--ink-100);
        border-radius: 14px;
        border: 1px solid var(--filter-border);
        background: linear-gradient(140deg, rgba(59, 130, 246, .065), transparent 60%), var(--accounts-row);
        padding: .85rem 1rem 1rem;
        margin-bottom: .75rem !important;
    }
    .quotation-filter-title {
        align-items: center;
        gap: .5rem;
        margin: 0 0 .65rem;
        color: var(--navy-950);
        font-size: .9rem;
        font-weight: 750;
    }
    .quotation-filter-title i {
        display: grid;
        place-items: center;
        width: 1.65rem;
        height: 1.65rem;
        border-radius: 7px;
        background: #dbeafe;
        color: #1d4ed8;
    }
    .quotation-filter-toggle {
        padding: .35rem 0;
        border: 0;
        background: transparent;
        color: var(--navy-950);
        font-weight: 700;
    }
    .quotation-filter-toggle[aria-expanded="true"] .bi-chevron-down { transform: rotate(180deg); }
    .quotation-filter-form {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        align-items: end;
        gap: .65rem .75rem;
    }
    .quotation-filter-field { min-width: 0; }
    .quotation-filter-wide,
    .quotation-filter-status,
    .quotation-filter-actions { grid-column: 1 / -1; }
    .quotation-filter-actions {
        display: flex;
        justify-content: flex-end;
        gap: .4rem;
    }
    @media (min-width: 768px) {
        .quotation-filter-form { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .quotation-filter-wide { grid-column: span 2; }
        .quotation-filter-status, .quotation-filter-actions { grid-column: auto; }
    }
    @media (min-width: 1400px) {
        .quotation-filter-form { grid-template-columns: minmax(0, 1.45fr) minmax(0, 1.15fr) repeat(3, minmax(0, 1fr)) auto; }
        .quotation-filter-wide { grid-column: auto; }
    }
    .filter-card-pro .form-label {
        color: var(--navy-950) !important;
        font-weight: 650 !important;
        font-size: .78rem !important;
        margin-bottom: .32rem !important;
        display: block;
    }
    .filter-card-pro .form-control,
    .filter-card-pro .form-select,
    .filter-card-pro .select2-container .select2-selection--single {
        border: 1px solid var(--filter-border) !important;
        background-color: var(--paper-raised) !important;
        color: var(--navy-950);
        font-weight: 550;
        height: 42px !important;
        min-width: 0;
        font-size: .82rem;
        border-radius: 9px !important;
        transition: border-color .18s ease, box-shadow .18s ease;
    }
    .filter-card-pro :is(.form-control, .form-select, .select2-selection--single):hover {
        border-color: #93c5fd !important;
    }
    .filter-card-pro :is(.form-control, .form-select):focus,
    .filter-card-pro .select2-container:is(.select2-container--focus, .select2-container--open) .select2-selection--single {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, .18);
    }
    .filter-btn-submit,
    .filter-btn-reset {
        height: 42px !important;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 9px;
        white-space: nowrap;
    }
    .filter-btn-submit {
        padding-inline: .75rem;
        background: linear-gradient(135deg, #2563eb, #1e40af);
        border-color: #1d4ed8;
        color: #fff;
        font-size: .82rem;
        font-weight: 700;
    }
    .filter-btn-submit:is(:hover, :focus-visible) {
        background: linear-gradient(135deg, #1d4ed8, #1e3a8a);
        box-shadow: 0 6px 14px rgba(37, 99, 235, .22);
    }
    .filter-btn-reset {
        width: 42px;
        flex: 0 0 42px;
        border: 1px solid var(--filter-border);
        background-color: var(--paper-raised);
        color: var(--navy-950);
    }
    .filter-btn-reset:is(:hover, :focus-visible) {
        background-color: #eff6ff;
        border-color: #93c5fd;
        color: #1e40af;
    }

    .filter-card-pro .select2-container .select2-selection--single {
        display: flex !important;
        align-items: center !important;
        padding: 0 10px !important;
    }
    .filter-card-pro .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px !important;
        color: var(--navy-950) !important;
        font-weight: 550 !important;
        font-size: .82rem !important;
        padding-left: 0 !important;
    }
    .filter-card-pro .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px !important;
        right: 8px !important;
    }

    /* Table & Container Styles (Pixel-Perfect Fixed Layout) */
    .table-card-pro {
        border-radius: 16px;
        border: 1px solid var(--accounts-edge);
        background: var(--accounts-surface);
        box-shadow: var(--accounts-shadow);
        overflow: hidden;
    }
    .table-card-pro > .card-header {
        background: transparent;
        border-color: var(--ink-100) !important;
    }
    .table-card-pro > .card-header .badge {
        background-color: #eff6ff !important;
        color: #1e40af !important;
        border: 1px solid #bfdbfe;
    }
    .quotation-table-frame { padding-inline: 1.5rem; }
    .table-quotations {
        table-layout: fixed;
        width: 100%;
        min-width: 900px;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0 .4rem;
    }
    .table-quotations thead th {
        background-color: var(--paper-raised) !important;
        color: var(--ink-500) !important;
        font-weight: 800 !important;
        font-size: .71rem !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        border-bottom: 1px solid var(--ink-100) !important;
        padding: 10px 12px !important;
        vertical-align: middle !important;
        white-space: nowrap;
        line-height: 1.3;
    }
    .table-quotations tbody td {
        padding: 14px 12px !important;
        vertical-align: middle !important;
        font-size: 0.86rem !important;
        background-color: var(--accounts-row);
        border-block: 1px solid var(--ink-100) !important;
        line-height: 1.35;
        box-shadow: none;
        transition: background-color .2s ease, border-color .2s ease;
    }
    .table-quotations tbody td:first-child {
        border-radius: 12px 0 0 12px;
        border-inline-start: 1px solid var(--ink-100);
    }
    .table-quotations tbody td:last-child {
        border-radius: 0 12px 12px 0;
        border-inline-end: 1px solid var(--ink-100);
    }
    .table-quotations tbody tr:hover > td,
    .table-quotations tbody tr:focus-within > td {
        background-color: var(--accounts-row-hover);
        border-color: rgba(59, 130, 246, .25) !important;
    }
    .table-quotations tbody tr:is(:hover, :focus-within) > td:first-child:not([colspan]) {
        box-shadow: inset 3px 0 #3b82f6;
    }
    .table-quotations tbody tr:is(:hover, :focus-within) .quotation-code-link { color: #2563eb; }
    .quotation-row-title,
    .quotation-row-total {
        color: var(--navy-950);
        font-weight: 750;
        overflow-wrap: anywhere;
    }
    .quotation-row-total { font-size: 1rem; }
    .quotation-row-detail {
        color: var(--ink-500);
        font-size: .77rem;
        line-height: 1.4;
        margin-top: .2rem;
        overflow-wrap: anywhere;
    }
    .quotation-row-detail a { color: inherit; }
    .quotation-row-detail a:hover { color: var(--bs-link-hover-color); }
    .quotation-row-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: baseline;
        column-gap: .4rem;
    }
    .quotation-row-meta > span + span::before {
        content: '·';
        margin-inline-end: .4rem;
    }
    .quotation-row-nowrap { white-space: nowrap; }
    .table-quotations .btn-action:not(:hover):not(:focus-visible) {
        background: transparent;
        color: var(--ink-500);
        border-color: transparent;
    }
    .table-quotations .btn-action-view:not(:hover):not(:focus-visible) {
        background: #eff6ff;
        color: #1d4ed8;
    }
    .quotation-page .account-mobile-card {
        background: var(--accounts-row);
        border: 1px solid var(--ink-100);
        border-radius: 12px;
    }

    /* Quotation Number & Copy Button */
    .quote-code-container {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        line-height: 1;
    }
    .quotation-code-link {
        font-family: 'SFMono-Regular', Menlo, Monaco, Consolas, monospace;
        font-size: 0.9rem;
        font-weight: 800;
        color: #0F1E4D;
        text-decoration: none;
        transition: color 0.15s ease;
        line-height: 1;
    }
    .quotation-code-link:hover {
        color: #2563EB;
        text-decoration: underline;
    }
    .btn-copy-code {
        background: transparent;
        border: none;
        padding: 0;
        width: 20px;
        height: 20px;
        font-size: 0.75rem;
        color: #64748B;
        border-radius: 4px;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
    }
    .btn-copy-code:is(:hover, :focus-visible) {
        color: #0F1E4D;
        background-color: #E2E8F0;
    }

    /* High-Contrast Semantic Status Pills */
    .status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 0.76rem;
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: 0.02em;
        white-space: nowrap;
    }
    .status-dot-indicator {
        width: 6.5px;
        height: 6.5px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .status-pill-draft {
        background-color: #F1F5F9;
        color: #0F172A;
        border: 1.5px solid #64748B;
    }
    .status-pill-sent {
        background-color: #E0F2FE;
        color: #0369A1;
        border: 1.5px solid #0284C7;
    }
    .status-pill-accepted {
        background-color: #DCFCE7;
        color: #15803D;
        border: 1.5px solid #16A34A;
    }
    .status-pill-converted {
        background-color: #EDE9FE;
        color: #6D28D9;
        border: 1.5px solid #7C3AED;
    }
    .status-pill-rejected {
        background-color: #FEE2E2;
        color: #B91C1C;
        border: 1.5px solid #DC2626;
    }

    /* Semantic Action Buttons (30px Size, Strict Centering) */
    .action-btn-group {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        justify-content: center;
        margin: 0 auto;
    }
    .btn-action {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border-radius: 7px;
        font-size: 0.84rem;
        border: 1.5px solid transparent;
        text-decoration: none;
        cursor: pointer;
        padding: 0;
        line-height: 1;
    }
    .btn-action-view {
        background-color: #EFF6FF;
        color: #1D4ED8;
        border-color: #93C5FD;
    }
    .btn-action-view:is(:hover, :focus-visible) {
        background-color: #1D4ED8;
        color: #FFFFFF;
        border-color: #1D4ED8;
    }
    .btn-action-print {
        background-color: #F5F3FF;
        color: #6D28D9;
        border-color: #C4B5FD;
    }
    .btn-action-print:is(:hover, :focus-visible) {
        background-color: #6D28D9;
        color: #FFFFFF;
        border-color: #6D28D9;
    }
    .btn-action-edit {
        background-color: #FFFBEB;
        color: #B45309;
        border-color: #FCD34D;
    }
    .btn-action-edit:is(:hover, :focus-visible) {
        background-color: #B45309;
        color: #FFFFFF;
        border-color: #B45309;
    }
    .btn-action-delete {
        background-color: #FEF2F2;
        color: #B91C1C;
        border-color: #FCA5A5;
    }
    .btn-action-delete:is(:hover, :focus-visible) {
        background-color: #DC2626;
        color: #FFFFFF;
        border-color: #DC2626;
    }

    .quotation-pagination {
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: .75rem 1rem;
        padding: .9rem 1.5rem;
        border-top: 1px solid var(--ink-100);
    }
    .quotation-pagination .pagination {
        gap: .35rem;
        flex-wrap: wrap;
        margin: 0;
    }
    .quotation-pagination .page-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        min-width: 2.25rem;
        min-height: 2.25rem;
        margin: 0;
        padding: .35rem .65rem;
        border: 1px solid var(--ink-100);
        border-radius: 8px;
        background: var(--paper-raised);
        color: var(--navy-950);
        font-size: .8rem;
    }
    .quotation-pagination a.page-link:is(:hover, :focus-visible) {
        border-color: #93c5fd;
        background: #eff6ff;
        color: #1e40af;
    }
    .quotation-pagination .active .page-link {
        border-color: #1d4ed8;
        background: #1d4ed8;
        color: #fff;
    }
    .quotation-pagination .disabled .page-link {
        background: transparent;
        color: var(--ink-500);
        opacity: .7;
    }
    .quotation-pagination-summary {
        color: var(--ink-500);
        font-size: .8rem;
    }
    @media (max-width: 575.98px) {
        .quotation-pagination { padding-inline: 1rem; }
        .quotation-pagination .page-link { min-height: 44px; }
        .quotation-pagination .quotation-page-number:not(.active) { display: none; }
    }

    @media (max-width: 1199.98px) {
        .quotation-table-frame { padding-inline: 1rem; }
        .table-quotations { min-width: 710px; }
        .table-quotations thead th {
            white-space: normal !important;
            overflow-wrap: anywhere;
            padding-inline: 8px !important;
        }
        .table-quotations tbody td { padding-inline: 8px !important; }
        .table-quotations .quote-code-container { max-width: 100%; }
        .table-quotations .quotation-code-link { overflow-wrap: anywhere; }
        .table-quotations .action-btn-group { flex-wrap: wrap; max-width: 68px; }
    }

    @media (prefers-reduced-motion: reduce) {
        .quotation-summary-card,
        .quotation-summary-card::before,
        .quotation-summary-icon,
        .status-tab-pill,
        .filter-card-pro :is(.form-control, .form-select, .select2-selection--single),
        .filter-btn-submit,
        .filter-btn-reset,
        .table-quotations tbody td,
        .btn-action { transition: none; }
        .quotation-summary-card::after { display: none; }
        .quotation-summary-card:is(:hover, :focus-visible, :active),
        .quotation-summary-card:is(:hover, :focus-visible) .quotation-summary-icon { transform: none; }
    }
</style>

@include('pages.accounts.quotations.button_effects')

<div class="content-body quotation-page quotation-button-effects">
    <div class="container-fluid">
        <header class="quotation-heading">
            <div>
                <div class="quotation-breadcrumb">
                    <i class="bi bi-receipt" aria-hidden="true"></i>
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                    <span aria-hidden="true">/</span>
                    <span>Accounts</span>
                </div>
                <h1>Quotations</h1>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#quotationsExportModal">
                    <i class="fas fa-file-export me-1" aria-hidden="true"></i> Export
                </button>
                @can('account.create')
                    <a href="{{ route('accounts.quotations.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus me-1" aria-hidden="true"></i> New Quotation
                    </a>
                @endcan
            </div>
        </header>

        <!-- Feedback Alerts -->
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2 px-3 mb-3 border-0 shadow-sm" role="alert">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show py-2 px-3 mb-3 border-0 shadow-sm" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>{{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @php
            $summaryFilters = request()->except(['status', 'sort', 'page']);
            $currentStatus = request('status');
            $valueSort = request('sort') === 'value';
            $summaryCards = [
                [
                    'label' => 'Total Quotations', 'value' => number_format($stats['total_count']),
                    'note' => 'All statuses', 'color' => 'blue', 'icon' => 'fa-file-invoice',
                    'filters' => [], 'active' => !$currentStatus && !$valueSort,
                ],
                [
                    'label' => 'Pipeline Value', 'value' => '₹ ' . inr($stats['total_amount']),
                    'note' => 'Sort by highest value', 'color' => 'purple', 'icon' => 'fa-chart-line',
                    'filters' => ['sort' => 'value'], 'active' => !$currentStatus && $valueSort,
                ],
                [
                    'label' => 'Accepted / Converted', 'value' => number_format($stats['accepted_count']),
                    'note' => '₹ ' . inr($stats['accepted_amount']), 'color' => 'green', 'icon' => 'fa-check-circle',
                    'filters' => ['status' => 'accepted-or-converted'], 'active' => $currentStatus === 'accepted-or-converted',
                ],
                [
                    'label' => 'Draft / Sent', 'value' => number_format($stats['pending_count']),
                    'note' => '₹ ' . inr($stats['pending_amount']), 'color' => 'amber', 'icon' => 'fa-hourglass-half',
                    'filters' => ['status' => 'draft-or-sent'], 'active' => $currentStatus === 'draft-or-sent',
                ],
            ];
        @endphp

        <div class="row g-3 g-xl-4 mb-4">
            @foreach($summaryCards as $summaryCard)
                <div class="col-6 col-xl-3">
                    <a href="{{ route('accounts.quotations.index', array_merge($summaryFilters, $summaryCard['filters'])) }}"
                       class="quotation-summary-card summary-{{ $summaryCard['color'] }}"
                       @if($summaryCard['active']) aria-current="true" @endif>
                        <span class="quotation-summary-icon" aria-hidden="true">
                            <i class="fas {{ $summaryCard['icon'] }}"></i>
                        </span>
                        <span class="quotation-summary-copy">
                            <strong class="quotation-summary-value">{{ $summaryCard['value'] }}</strong>
                            <span class="quotation-summary-label">{{ $summaryCard['label'] }}</span>
                            <span class="quotation-summary-note">{{ $summaryCard['note'] }}</span>
                        </span>
                    </a>
                </div>
            @endforeach
        </div>

        <section class="card table-card-pro" aria-labelledby="quotation-list-heading">
            <div class="card-header py-3 px-3 px-md-4 d-flex flex-wrap gap-2 justify-content-between align-items-center border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <span class="quotation-panel-icon" aria-hidden="true"><i class="bi bi-file-earmark-text"></i></span>
                    <div>
                        <h2 id="quotation-list-heading" class="h5 mb-0 fw-bold">All Quotations</h2>
                        @if($valueSort)
                            <small class="text-muted">Highest value first</small>
                        @endif
                    </div>
                </div>
                <span class="badge bg-light text-dark">
                    {{ $quotations->firstItem() ?? 0 }}–{{ $quotations->lastItem() ?? 0 }} of {{ $quotations->total() }}
                </span>
            </div>

            <div class="px-3 px-md-4 pt-3">
            <!-- Quick Status Segmented Filter Tabs -->
            <div class="quotation-status-tabs">
                <a href="{{ route('accounts.quotations.index', request()->except(['status', 'page'])) }}"
                   class="status-tab-pill {{ !request()->filled('status') ? 'active' : '' }}">
                    <span>All Proposals</span>
                    <span class="status-tab-count">{{ number_format($stats['total_count']) }}</span>
                </a>
                <a href="{{ route('accounts.quotations.index', array_merge(request()->except(['page']), ['status' => 'draft'])) }}"
                   class="status-tab-pill {{ request('status') === 'draft' ? 'active' : '' }}">
                    <span class="status-dot dot-draft"></span>
                    <span>Draft</span>
                    <span class="status-tab-count">{{ number_format($statusCounts['draft'] ?? 0) }}</span>
                </a>
                <a href="{{ route('accounts.quotations.index', array_merge(request()->except(['page']), ['status' => 'sent'])) }}"
                   class="status-tab-pill {{ request('status') === 'sent' ? 'active' : '' }}">
                    <span class="status-dot dot-sent"></span>
                    <span>Sent</span>
                    <span class="status-tab-count">{{ number_format($statusCounts['sent'] ?? 0) }}</span>
                </a>
                <a href="{{ route('accounts.quotations.index', array_merge(request()->except(['page']), ['status' => 'accepted'])) }}"
                   class="status-tab-pill {{ request('status') === 'accepted' ? 'active' : '' }}">
                    <span class="status-dot dot-accepted"></span>
                    <span>Accepted</span>
                    <span class="status-tab-count">{{ number_format($statusCounts['accepted'] ?? 0) }}</span>
                </a>
                <a href="{{ route('accounts.quotations.index', array_merge(request()->except(['page']), ['status' => 'converted'])) }}"
                   class="status-tab-pill {{ request('status') === 'converted' ? 'active' : '' }}">
                    <span class="status-dot dot-converted"></span>
                    <span>Converted</span>
                    <span class="status-tab-count">{{ number_format($statusCounts['converted'] ?? 0) }}</span>
                </a>
                <a href="{{ route('accounts.quotations.index', array_merge(request()->except(['page']), ['status' => 'rejected'])) }}"
                   class="status-tab-pill {{ request('status') === 'rejected' ? 'active' : '' }}">
                    <span class="status-dot dot-rejected"></span>
                    <span>Rejected</span>
                    <span class="status-tab-count">{{ number_format($statusCounts['rejected'] ?? 0) }}</span>
                </a>
            </div>

            <!-- Filter & Search Command Bar -->
            <div class="filter-card-pro">
                    <h3 class="quotation-filter-title d-none d-md-flex">
                        <i class="bi bi-sliders" aria-hidden="true"></i> Filters
                    </h3>
                    <button class="quotation-filter-toggle w-100 d-flex d-md-none justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#quotationFilterCollapse" aria-expanded="{{ request()->hasAny(['search', 'q', 'customer_id', 'date_from', 'date_to', 'start_date', 'end_date']) ? 'true' : 'false' }}" aria-controls="quotationFilterCollapse">
                        <span><i class="bi bi-sliders me-2" aria-hidden="true"></i>Filters</span>
                        <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </button>
                    <div class="collapse d-md-block {{ request()->hasAny(['search', 'q', 'customer_id', 'date_from', 'date_to', 'start_date', 'end_date']) ? 'show' : '' }}" id="quotationFilterCollapse">
                        <form action="{{ route('accounts.quotations.index') }}" method="GET" class="quotation-filter-form mt-2 mt-md-0" role="search" aria-label="Filter quotations">
                            @if($valueSort)
                                <input type="hidden" name="sort" value="value">
                            @endif
                            <div class="quotation-filter-field quotation-filter-wide">
                                <label for="quotation-search" class="form-label">
                                    Search
                                </label>
                                <input type="text" id="quotation-search" name="search" class="form-control" placeholder="Quotation no, client, quarry, phone..." value="{{ request('search', request('q')) }}">
                            </div>
                            <div class="quotation-filter-field quotation-filter-wide">
                                <label for="filter_customer_id" class="form-label">
                                    Client / Entity
                                </label>
                                <select name="customer_id" id="filter_customer_id" class="form-select select2-customer">
                                    <option value="">-- All Clients --</option>
                                    @foreach($customers as $c)
                                        <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                            {{ $c->customer_name }} {{ $c->company_name ? "({$c->company_name})" : '' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="quotation-filter-field quotation-filter-status">
                                <label for="quotation-status" class="form-label">
                                    Status
                                </label>
                                <select id="quotation-status" name="status" class="form-select">
                                    <option value="">All statuses</option>
                                    <option value="accepted-or-converted" @selected($currentStatus === 'accepted-or-converted')>Accepted / Converted</option>
                                    <option value="draft-or-sent" @selected($currentStatus === 'draft-or-sent')>Draft / Sent</option>
                                    <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Draft</option>
                                    <option value="sent" {{ request('status') === 'sent' ? 'selected' : '' }}>Sent to Client</option>
                                    <option value="accepted" {{ request('status') === 'accepted' ? 'selected' : '' }}>Accepted</option>
                                    <option value="converted" {{ request('status') === 'converted' ? 'selected' : '' }}>Converted to Job</option>
                                    <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Rejected / Void</option>
                                </select>
                            </div>
                            <div class="quotation-filter-field">
                                <label for="quotation-date-from" class="form-label">
                                    From Date
                                </label>
                                <input type="date" id="quotation-date-from" name="date_from" class="form-control" value="{{ request('date_from', request('start_date')) }}">
                            </div>
                            <div class="quotation-filter-field">
                                <label for="quotation-date-to" class="form-label">To Date</label>
                                <input type="date" id="quotation-date-to" name="date_to" class="form-control" value="{{ request('date_to', request('end_date')) }}">
                            </div>
                            <div class="quotation-filter-actions">
                                <button type="submit" class="btn btn-primary filter-btn-submit">
                                    Apply filters
                                </button>
                                <a href="{{ route('accounts.quotations.index') }}" class="filter-btn-reset" aria-label="Reset all quotation filters" title="Reset All Filters" data-bs-toggle="tooltip">
                                    <i class="fas fa-redo"></i>
                                </a>
                            </div>
                        </form>
                    </div>
            </div>

            <!-- Active Filter Chips (P0.5) -->
            @include('pages.accounts.partials.filter_chips', ['route' => 'accounts.quotations.index', 'customers' => $customers])
            </div>

            <div class="card-body p-0">
                <div class="table-responsive d-none d-md-block quotation-table-frame">
                    <table class="table table-hover table-sticky table-quotations mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 4%;">#</th>
                                <th style="width: 18%;">Quotation No & Date</th>
                                <th style="width: 18%;">Client & Entity</th>
                                <th style="width: 18%;">Quarry Location / Extent</th>
                                <th class="text-end" style="width: 14%;">Total Value (₹)</th>
                                <th class="text-center" style="width: 12%;">Status</th>
                                <th class="text-center" style="width: 16%;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($quotations as $quotation)
                            <tr>
                                <td class="text-center text-muted">
                                    {{ $loop->iteration + ($quotations->currentPage() - 1) * $quotations->perPage() }}
                                </td>
                                <td>
                                    <div class="quote-code-container">
                                        <a href="{{ route('accounts.quotations.show', $quotation->id) }}" class="quotation-code-link">
                                            {{ $quotation->quotation_number }}
                                        </a>
                                        <button type="button" class="btn-copy-code" onclick="copyQuotationCode('{{ $quotation->quotation_number }}', this)" title="Copy Number" data-bs-toggle="tooltip">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    </div>
                                    <div class="quotation-row-detail quotation-row-meta">
                                        <span>{{ $quotation->created_at->format('d-M-Y') }}</span>
                                        <span class="quotation-row-nowrap" title="Validity Period">
                                            {{ $quotation->validity_days }}d valid
                                        </span>
                                    </div>
                                </td>
                                <td>
                                    <div class="quotation-row-title">
                                        {{ $quotation->company_name ?: $quotation->customer_name }}
                                    </div>
                                    @if($quotation->company_name && $quotation->customer_name && $quotation->company_name !== $quotation->customer_name)
                                        <div class="quotation-row-detail">Attn: {{ $quotation->customer_name }}</div>
                                    @endif
                                    <div class="quotation-row-detail">
                                        @if($quotation->phone)
                                            <a href="tel:{{ $quotation->phone }}" class="quotation-row-nowrap" title="Call Client">
                                                <i class="fas fa-phone-alt me-1" aria-hidden="true"></i>{{ $quotation->phone }}
                                            </a>
                                        @endif
                                        @if($quotation->gst_number)
                                            <div>GST: {{ $quotation->gst_number }}</div>
                                        @endif
                                    </div>
                                </td>
                                <td>
                                    <div class="quotation-row-title">
                                        {{ $quotation->quarry_name ?: ($quotation->village ? $quotation->village . ' Quarry' : 'Quarry Concession') }}
                                    </div>
                                    <div class="quotation-row-detail">
                                        <span>
                                            @if($quotation->survey_numbers) S.F. {{ $quotation->survey_numbers }} &bull; @endif
                                            @if($quotation->village) {{ $quotation->village }}, @endif
                                            {{ $quotation->district?->name ?? 'Tamil Nadu' }}
                                        </span>
                                    </div>
                                    @if($quotation->area_extent_ha || $quotation->mineral_name)
                                    <div class="quotation-row-detail quotation-row-meta">
                                        @if($quotation->area_extent_ha)
                                            <span>
                                                {{ is_numeric($quotation->area_extent_ha) ? number_format((float)$quotation->area_extent_ha, 4) : $quotation->area_extent_ha }} Ha
                                            </span>
                                        @endif
                                        @if($quotation->mineral_name)
                                            <span>
                                                {{ $quotation->mineral_name }}
                                            </span>
                                        @endif
                                    </div>
                                    @endif
                                </td>
                                <td style="text-align: right;" class="financial-number">
                                    <div class="quotation-row-total">
                                        ₹ {{ inr($quotation->total_amount) }}
                                    </div>
                                    <div class="quotation-row-detail">
                                        Sub: ₹ {{ inr($quotation->subtotal) }}
                                        @if($quotation->tax_amount > 0)
                                            <span class="quotation-row-nowrap">(+18% GST)</span>
                                        @endif
                                    </div>
                                    <div class="quotation-row-detail">
                                        {{ $quotation->items->count() }} {{ \Illuminate\Support\Str::plural('Service', $quotation->items->count()) }}
                                    </div>
                                </td>
                                <td style="text-align: center;">
                                    @php
                                        $badgeConfig = match($quotation->status) {
                                            'sent' => ['class' => 'status-pill-sent', 'label' => 'Sent to Client', 'dot' => '#0284C7'],
                                            'accepted' => ['class' => 'status-pill-accepted', 'label' => 'Accepted', 'dot' => '#16A34A'],
                                            'converted' => ['class' => 'status-pill-converted', 'label' => 'Converted', 'dot' => '#7C3AED'],
                                            'rejected' => ['class' => 'status-pill-rejected', 'label' => 'Rejected', 'dot' => '#DC2626'],
                                            default => ['class' => 'status-pill-draft', 'label' => 'Draft', 'dot' => '#475569'],
                                        };
                                    @endphp
                                    <span class="status-pill {{ $badgeConfig['class'] }}">
                                        <span class="status-dot-indicator" style="background-color: {{ $badgeConfig['dot'] }};"></span>
                                        {{ $badgeConfig['label'] }}
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <div class="action-btn-group">
                                        <a href="{{ route('accounts.quotations.show', $quotation->id) }}"
                                           class="btn-action btn-action-view"
                                           title="View Details"
                                           data-bs-toggle="tooltip">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounts.quotations.print', $quotation->id) }}"
                                           target="_blank"
                                           class="btn-action btn-action-print"
                                           title="Print Standalone A4"
                                           data-bs-toggle="tooltip">
                                            <i class="fas fa-print"></i>
                                        </a>
                                        @can('account.edit')
                                        <a href="{{ route('accounts.quotations.edit', $quotation->id) }}"
                                           class="btn-action btn-action-edit"
                                           title="Edit Quotation"
                                           data-bs-toggle="tooltip">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                        @endcan
                                        @can('account.delete')
                                        <button type="button"
                                                class="btn-action btn-action-delete"
                                                title="Delete Quotation"
                                                data-bs-toggle="tooltip"
                                                onclick="confirmDeleteQuotation('{{ $quotation->id }}', '{{ $quotation->quotation_number }}')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                        <form id="delete-form-{{ $quotation->id }}" action="{{ route('accounts.quotations.destroy', $quotation->id) }}" method="POST" style="display: none;">
                                            @csrf
                                            @method('DELETE')
                                        </form>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="p-0">
                                    @include('pages.accounts.partials.empty_state', [
                                        'icon' => 'fas fa-file-invoice',
                                        'title' => 'No Quotations Found',
                                        'desc' => 'There are no quotation records matching your search or filter parameters.',
                                        'resetRoute' => route('accounts.quotations.index'),
                                        'createRoute' => route('accounts.quotations.create'),
                                        'createLabel' => 'Generate First Quotation',
                                        'createPermission' => 'account.create'
                                    ])
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Responsive Mobile Card View (< 768px) --}}
                <div class="d-md-none p-3">
                    @forelse($quotations as $quotation)
                        <div class="account-mobile-card">
                            <div class="account-mobile-card-header">
                                <div>
                                    <div class="quote-code-container">
                                        <a href="{{ route('accounts.quotations.show', $quotation->id) }}" class="quotation-code-link">
                                            {{ $quotation->quotation_number }}
                                        </a>
                                        <button type="button" class="btn-copy-code" onclick="copyQuotationCode('{{ $quotation->quotation_number }}', this)">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    </div>
                                    <div style="color: #1E293B; font-size: 0.78rem; font-weight: 600; margin-top: 3px;">
                                        <i class="far fa-calendar-alt text-primary me-1"></i>{{ $quotation->created_at->format('d-M-Y') }} &bull; {{ $quotation->validity_days }}d valid
                                    </div>
                                </div>
                                @php
                                    $badgeConfig = match($quotation->status) {
                                        'sent' => ['class' => 'status-pill-sent', 'label' => 'Sent', 'dot' => '#0284C7'],
                                        'accepted' => ['class' => 'status-pill-accepted', 'label' => 'Accepted', 'dot' => '#16A34A'],
                                        'converted' => ['class' => 'status-pill-converted', 'label' => 'Converted', 'dot' => '#7C3AED'],
                                        'rejected' => ['class' => 'status-pill-rejected', 'label' => 'Rejected', 'dot' => '#DC2626'],
                                        default => ['class' => 'status-pill-draft', 'label' => 'Draft', 'dot' => '#475569'],
                                    };
                                @endphp
                                <span class="status-pill {{ $badgeConfig['class'] }}">
                                    <span class="status-dot-indicator" style="background-color: {{ $badgeConfig['dot'] }};"></span>
                                    {{ $badgeConfig['label'] }}
                                </span>
                            </div>
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label" style="color: #334155; font-weight: 700;">Client / Firm:</span>
                                <span class="account-mobile-card-value text-truncate fw-bold" style="max-width:210px; color: #0F172A;">{{ $quotation->company_name ?: $quotation->customer_name }}</span>
                            </div>
                            @if($quotation->quarry_name || $quotation->village)
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label" style="color: #334155; font-weight: 700;">Location:</span>
                                <span class="account-mobile-card-value text-truncate" style="max-width:210px; color: #1E293B; font-weight: 600;">{{ $quotation->quarry_name ?: $quotation->village }}</span>
                            </div>
                            @endif
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label" style="color: #334155; font-weight: 700;">Total Value:</span>
                                <span class="account-mobile-card-value financial-number fs-6 fw-bolder" style="color: #0F1E4D;">₹ {{ inr($quotation->total_amount) }}</span>
                            </div>
                            <div class="account-mobile-card-actions">
                                <a href="{{ route('accounts.quotations.show', $quotation->id) }}" class="btn-action btn-action-view" title="View Details">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('accounts.quotations.print', $quotation->id) }}" target="_blank" class="btn-action btn-action-print" title="Print">
                                    <i class="fas fa-print"></i>
                                </a>
                                @can('account.edit')
                                <a href="{{ route('accounts.quotations.edit', $quotation->id) }}" class="btn-action btn-action-edit" title="Edit">
                                    <i class="fas fa-pen"></i>
                                </a>
                                @endcan
                                @can('account.delete')
                                <button type="button" class="btn-action btn-action-delete" title="Delete" onclick="confirmDeleteQuotation('{{ $quotation->id }}', '{{ $quotation->quotation_number }}')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                                @endcan
                            </div>
                        </div>
                    @empty
                        @include('pages.accounts.partials.empty_state', [
                            'icon' => 'fas fa-file-invoice',
                            'title' => 'No Quotations Found',
                            'desc' => 'There are no quotation records matching your search or filter parameters.',
                            'resetRoute' => route('accounts.quotations.index'),
                            'createRoute' => route('accounts.quotations.create'),
                            'createLabel' => 'Generate First Quotation',
                            'createPermission' => 'account.create'
                        ])
                    @endforelse
                </div>

                {{ $quotations->onEachSide(1)->links('pages.accounts.quotations.pagination') }}
            </div>
        </section>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Select2 on Client Dropdown
        if (window.jQuery && jQuery.fn.select2 && $('#filter_customer_id').length) {
            $('#filter_customer_id').select2({
                placeholder: '-- All Clients --',
                allowClear: true,
                width: '100%'
            });
        }

        // Initialize Bootstrap 5 Tooltips
        if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
            var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
            tooltipTriggerList.map(function (el) {
                return new bootstrap.Tooltip(el);
            });
        }
    });

    // Copy Quotation Number to Clipboard with visual feedback
    function copyQuotationCode(code, btn) {
        if (!navigator.clipboard) {
            var tempInput = document.createElement("input");
            tempInput.value = code;
            document.body.appendChild(tempInput);
            tempInput.select();
            document.execCommand("copy");
            document.body.removeChild(tempInput);
            showCopiedFeedback(btn);
            return;
        }
        navigator.clipboard.writeText(code).then(function () {
            showCopiedFeedback(btn);
        });
    }

    function showCopiedFeedback(btn) {
        var originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check text-success"></i>';
        if (typeof toastr !== 'undefined') {
            toastr.options = { timeOut: 1800, positionClass: 'toast-bottom-right' };
            toastr.success('Quotation number copied to clipboard!');
        }
        setTimeout(function () {
            btn.innerHTML = originalHtml;
        }, 1800);
    }

    // SweetAlert2 Confirmation Dialog for Deletion
    function confirmDeleteQuotation(id, quoteNo) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Delete Quotation?',
                text: 'Are you sure you want to remove quotation ' + quoteNo + '? This will also soft-delete its line items.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#DC2626',
                cancelButtonColor: '#64748B',
                confirmButtonText: 'Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('delete-form-' + id).submit();
                }
            });
        } else {
            if (confirm('Are you sure you want to delete quotation ' + quoteNo + '?')) {
                document.getElementById('delete-form-' + id).submit();
            }
        }
    }
</script>
@endpush

@include('pages.accounts.partials.export_modal', [
    'id' => 'quotationsExportModal',
    'title' => 'Quotations Directory',
    'tableSelector' => 'table.table-quotations',
    'filename' => 'GTMS_Quotations_' . date('Ymd')
])
@include('pages.accounts.partials.live_search_highlight', [
    'input' => '#quotationFilterCollapse input[name=search]',
    'rows'  => 'table.table-quotations > tbody > tr, .account-mobile-card',
])
@include('pages.accounts.partials.date_picker')
@endsection
