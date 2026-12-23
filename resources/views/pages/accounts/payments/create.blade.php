@extends('layouts.app')

@section('title', 'Record Customer Payment • GTMS Accounts')

@push('styles')
    @include('pages.accounts.partials.theme')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
    <style>
        /* ═══════════════════════════════════════════════════════════════════
           GTMS FINTECH PAYMENT VOUCHER TERMINAL (ZOHO / STRIPE INSPIRED)
           Single centered luxury financial voucher with zero scroll friction.
        ═══════════════════════════════════════════════════════════════════ */

        .payment-page-container {
            max-width: 1080px;
            margin: 0 auto;
            padding-bottom: 2.5rem;
        }
        .payment-page-container,
        #confirmPaymentModal,
        #addBankAccountModal {
            --payment-mint: #def5ee;
            --payment-mint-ink: #0f6656;
            --payment-lavender: #eae5ff;
            --payment-lavender-ink: #4930a3;
            --payment-gradient: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
        }

        /* ── Master Financial Voucher Card ── */
        .voucher-card {
            background: #FFFFFF;
            border-radius: 14px;
            border: 1px solid #E2E8F0;
            border-top: 4px solid #0F1E4D;
            box-shadow: 0 10px 30px -5px rgba(15, 23, 42, 0.08), 0 4px 12px -2px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }

        /* ── Form Controls & Typography ── */
        .form-label-fintech {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #475569;
            margin-bottom: 6px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .form-control-fintech, .form-select-fintech {
            position: relative;
            height: 42px;
            line-height: 1.5;
            border: 1px solid #CBD5E1;
            color: #0F172A;
            font-weight: 500;
            font-size: 0.88rem;
            border-radius: 8px;
            padding: 8px 12px;
            background-color: #FFFFFF;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
            width: 100%;
        }

        /* ── Critical Guard: Prevent input[type="date"] picker from escaping to main-wrapper ── */
        input[type="date"] {
            position: relative !important;
        }
        input[type="date"]::-webkit-calendar-picker-indicator {
            position: static !important;
            cursor: pointer !important;
            background: initial !important;
            color: initial !important;
            opacity: 0.7 !important;
            padding: 0 !important;
            margin: 0 !important;
            width: auto !important;
            height: auto !important;
        }

        .form-control-fintech:focus, .form-select-fintech:focus {
            border-color: #1E3A8A;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.12);
            color: #0F172A;
            outline: none;
        }

        /* ── Select2 Customization ── */
        select#customer_selector { display: none !important; }
        .select2-container { width: 100% !important; }
        .select2-container .select2-selection--single {
            height: 44px !important;
            border: 1px solid #CBD5E1 !important;
            border-radius: 8px !important;
            padding: 6px 14px !important;
            display: flex !important;
            align-items: center !important;
            background-color: #FFFFFF !important;
            transition: all 0.15s ease;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 30px !important;
            color: #0F172A !important;
            font-weight: 600 !important;
            font-size: 0.88rem !important;
            padding-left: 0 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
            right: 10px !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #1E3A8A !important;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.12) !important;
            outline: none !important;
        }
        .select2-dropdown {
            border: 1.5px solid #CBD5E1 !important;
            border-radius: 8px !important;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.12) !important;
            z-index: 1050;
        }
        .select2-results__option {
            padding: 8px 14px !important;
            font-size: 0.88rem !important;
            color: #0F172A !important;
        }
        .select2-results__option--highlighted[aria-selected] {
            background-color: #0F1E4D !important;
            color: #FFFFFF !important;
        }

        /* ── Customer Capsule Dossier ── */
        .customer-dossier-capsule {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            padding: 10px 14px;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            animation: fadeIn 0.2s ease-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-4px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .client-avatar-badge {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);
            color: #FFFFFF;
            font-weight: 800;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        /* ── Hero Amount Input ── */
        .hero-amount-box {
            position: relative;
        }
        .hero-amount-group {
            display: flex;
            align-items: stretch;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            overflow: hidden;
            background: #FFFFFF;
            transition: all 0.15s ease;
        }
        .hero-amount-group:focus-within {
            border-color: #1E3A8A;
            box-shadow: 0 0 0 3px rgba(30, 58, 138, 0.12);
        }
        .hero-amount-prefix {
            background: #F8FAFC;
            border-right: 1px solid #CBD5E1;
            color: #0F1E4D;
            font-weight: 800;
            font-size: 1.4rem;
            padding: 0 16px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hero-amount-input {
            border: none !important;
            font-size: 1.45rem !important;
            font-weight: 800 !important;
            color: #0F1E4D !important;
            padding: 8px 14px !important;
            width: 100%;
            outline: none;
            letter-spacing: 0.02em;
        }
        .hero-amount-input::placeholder {
            color: #CBD5E1;
            font-weight: 600;
        }

        /* ── Preset Chips ── */
        .preset-chip {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 9px;
            border-radius: 6px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #334155;
            cursor: pointer;
            transition: all 0.12s ease;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .preset-chip:hover:not(.disabled) {
            background: #0F1E4D;
            color: #FFFFFF;
            border-color: #0F1E4D;
        }
        .preset-chip.disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }

        /* ── Live Indian Words Preview ── */
        .words-preview-strip {
            font-size: 0.78rem;
            font-weight: 600;
            color: #1E3A8A;
            font-style: italic;
            margin-top: 6px;
            line-height: 1.4;
            min-height: 20px;
        }

        /* ── Payment Method Horizontal Pills ── */
        .mode-pills-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 5px;
        }
        .mode-pill-btn {
            height: 42px;
            padding: 6px 4px;
            border-radius: 6px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #475569;
            font-size: 0.72rem;
            font-weight: 700;
            text-align: center;
            cursor: pointer;
            transition: all 0.14s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            white-space: nowrap;
        }
        .mode-pill-btn:hover {
            border-color: #1E3A8A;
            color: #0F1E4D;
            background: #F8FAFC;
        }
        .mode-pill-btn.active {
            background: #0F1E4D;
            color: #FFFFFF;
            border-color: #0F1E4D;
            box-shadow: 0 2px 6px rgba(15, 30, 77, 0.15);
        }

        /* ── Dues Allocation Table ── */
        .dues-table-box {
            border: 1px solid #E2E8F0;
            border-radius: 8px;
            overflow: hidden;
            background: #FFFFFF;
        }
        .dues-table-header-bar {
            padding: 10px 14px;
            background: #F8FAFC;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
        }
        .table-voucher {
            width: 100%;
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }
        .table-voucher thead th {
            background-color: #F8FAFC;
            color: #475569;
            font-size: 0.70rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 9px 12px;
            border-bottom: 1px solid #E2E8F0;
            white-space: nowrap;
        }
        .table-voucher tbody td {
            padding: 10px 12px;
            vertical-align: middle;
            font-size: 0.84rem;
            color: #1E293B;
            border-bottom: 1px solid #F1F5F9;
        }
        .table-voucher tbody tr {
            cursor: pointer;
            transition: background-color 0.12s ease;
        }
        .table-voucher tbody tr:hover td {
            background-color: #F8FAFC;
        }
        .table-voucher tbody tr.selected td {
            background-color: #EFF6FF !important;
        }
        .table-voucher tbody tr.selected {
            border-left: 3px solid #1E3A8A;
        }

        /* Module Icons */
        .module-icon-sm {
            width: 28px;
            height: 28px;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
            flex-shrink: 0;
        }
        .icon-box-lease      { background: #FEF3C7; color: #B45309; }
        .icon-box-mining     { background: #FFE4E6; color: #BE123C; }
        .icon-box-eviron     { background: #D1FAE5; color: #047857; }
        .icon-box-ec         { background: #DBEAFE; color: #1D4ED8; }
        .icon-box-ppt        { background: #EDE9FE; color: #6D28D9; }
        .icon-box-dgps       { background: #FCE7F3; color: #BE185D; }
        .icon-box-drone      { background: #E0F2FE; color: #0369A1; }
        .icon-box-compliance { background: #DCFCE7; color: #15803D; }
        .icon-box-general    { background: #F1F5F9; color: #475569; }

        /* Quick Pills / Filters */
        .tab-filter-btn {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 3px 10px;
            border-radius: 14px;
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #475569;
            cursor: pointer;
            transition: all 0.12s ease;
        }
        .tab-filter-btn:hover { background: #F1F5F9; color: #0F172A; }
        .tab-filter-btn.active {
            background: #0F1E4D;
            color: #FFFFFF;
            border-color: #0F1E4D;
        }

        /* Status Dot Pills */
        .status-dot-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.68rem;
            font-weight: 700;
        }
        .status-dot-pill .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .status-pending-pill { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }
        .status-pending-pill .dot { background: #DC2626; }
        .status-settled-pill { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .status-settled-pill .dot { background: #059669; }

        /* Narration Tags */
        .narration-tag {
            font-size: 0.70rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 6px;
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #475569;
            cursor: pointer;
            transition: all 0.12s ease;
            display: inline-block;
        }
        .narration-tag:hover {
            background: #EFF6FF;
            color: #1E3A8A;
            border-color: #93C5FD;
        }

        /* ── Primary Action Button ── */
        .btn-issue-receipt {
            background: #0F1E4D;
            color: #FFFFFF;
            border: 1px solid #0F1E4D;
            font-weight: 700;
            font-size: 0.92rem;
            padding: 10px 24px;
            border-radius: 8px;
            transition: all 0.18s ease-in-out;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
        }
        .btn-issue-receipt:hover {
            background: #1A327E;
            border-color: #1A327E;
            color: #FFFFFF;
            box-shadow: 0 6px 16px rgba(15, 30, 77, 0.25);
            transform: translateY(-1px);
        }
        .btn-issue-receipt:disabled {
            background: #94A3B8 !important;
            border-color: #94A3B8 !important;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: none !important;
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
            font-feature-settings: "tnum";
        }

        .accounts-dashboard .voucher-card {
            background: transparent !important;
            border: 0 !important;
            box-shadow: none !important;
            overflow: visible;
        }
        .accounts-dashboard .payment-workspace {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1.15rem;
            padding: 0;
        }
        .payment-section {
            min-width: 0;
            padding: clamp(1rem, 2.5vw, 1.4rem);
            border: 1px solid var(--accounts-edge);
            border-radius: 16px;
            background: var(--accounts-surface);
            box-shadow: var(--accounts-shadow);
        }
        .payment-workspace .payment-section > .row.g-3 {
            --bs-gutter-x: 1rem;
            --bs-gutter-y: 1rem;
        }
        .payment-section-heading {
            display: flex;
            align-items: center;
            gap: .7rem;
            margin-bottom: .9rem;
        }
        .payment-section-heading h2 {
            margin: 0;
            color: var(--navy-950);
            font-size: 1rem;
            font-weight: 750;
        }
        .payment-section-heading p {
            margin: .12rem 0 0;
            color: var(--ink-500);
            font-size: .8rem;
        }
        .payment-section-icon {
            display: grid;
            place-items: center;
            flex: 0 0 2.3rem;
            height: 2.3rem;
            border-radius: 10px;
            background: var(--payment-mint);
            color: var(--payment-mint-ink);
        }
        .payment-section-icon.is-lavender {
            background: var(--payment-lavender);
            color: var(--payment-lavender-ink);
        }
        .payment-bank-section { padding: .75rem; }
        .payment-bank-section .bank-account-option-card { border-radius: 12px; }
        .payment-amount-section {
            --amount-gap: .85rem;
            --amount-inset: .9rem;
            display: grid;
            gap: var(--amount-gap);
            background: var(--payment-gradient), var(--accounts-surface);
        }
        .payment-amount-section > .payment-section-heading { margin-bottom: 0; }
        .payment-target {
            display: flex;
            align-items: center;
            gap: .65rem;
            padding: .65rem var(--amount-inset);
            border: 1px solid var(--ink-100);
            border-radius: 11px;
            background: var(--accounts-row);
            color: var(--navy-950);
            overflow-wrap: anywhere;
        }
        .payment-target strong { display: block; line-height: 1.35; }
        .payment-target .payment-section-icon {
            flex-basis: 1.85rem;
            height: 1.85rem;
            border-radius: 8px;
            background: var(--payment-mint);
            color: var(--payment-mint-ink);
            box-shadow: none;
            font-size: .85rem;
        }
        .payment-summary-label,
        .payment-balances dt {
            display: block;
            margin-bottom: .2rem;
            color: var(--ink-500);
            font-size: .76rem;
            font-weight: 650;
        }
        .payment-balances {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 12rem), 1fr));
            gap: .55rem;
            margin: .65rem 0 1rem;
        }
        .payment-balances > div {
            padding: .65rem .75rem;
            border: 1px solid var(--ink-100);
            border-radius: 10px;
            background: var(--accounts-row);
        }
        .payment-balances dd {
            margin: 0;
            color: var(--navy-950);
            font-size: .93rem;
            font-variant-numeric: tabular-nums;
            font-weight: 750;
            overflow-wrap: anywhere;
        }
        .payment-amount-section .payment-balances {
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 13.5rem), 1fr));
            gap: var(--amount-gap);
            margin: 0;
        }
        .payment-amount-section .payment-balances > div {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: .25rem;
            padding: .7rem var(--amount-inset);
        }
        .payment-amount-section .payment-balances dt { margin: 0; line-height: 1.35; }
        .payment-amount-grid {
            display: flex;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: var(--amount-gap);
        }
        .payment-entry,
        .payment-tax-panel {
            flex: 1 1 19rem;
            min-width: 0;
        }
        .payment-tax-panel,
        .hero-amount-box {
            padding: var(--amount-inset);
            border: 1px solid var(--ink-100);
            border-radius: 11px;
            background: var(--accounts-row);
        }
        .payment-tax-heading,
        .accounts-dashboard form .hero-amount-box .form-label-fintech {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: .25rem .5rem;
            margin: 0 0 .65rem !important;
            font-size: .88rem !important;
        }
        .payment-tax-heading h3 {
            margin: 0;
            color: var(--navy-950);
            font-size: inherit;
            font-weight: 750;
        }
        .payment-tax-heading small,
        .payment-amount-unit {
            color: var(--ink-500);
            font-size: .73rem;
            font-weight: 600;
        }
        .payment-tax-panel .gst-calc-table { color: var(--navy-950) !important; }
        .gst-calc-table td { padding: .22rem 0; vertical-align: middle; }
        .gst-calc-table td:last-child { white-space: nowrap; padding-inline-start: .4rem; }
        .gst-rate-field {
            display: inline-grid;
            grid-template-columns: 2.5rem 4rem auto;
            align-items: center;
            gap: .35rem;
        }
        .gst-calc-total td { border-top: 1px solid var(--ink-100); }
        .gst-calc-total td,
        .gst-calc-balance td { font-weight: 750; }
        .payment-tax-note {
            margin: .4rem 0 0;
            color: var(--ink-500);
            font-size: .75rem;
            line-height: 1.4;
        }
        .gst-rate-input {
            width: 100%;
            min-height: 1.9rem;
            padding: .2rem .4rem;
            border: 1px solid var(--ink-100);
            border-radius: 6px;
            background: var(--paper-raised);
            color: var(--navy-950);
            font-size: .8rem;
            text-align: right;
        }
        .gst-rate-input:focus-visible { outline: 2px solid #3b82f6; outline-offset: 1px; }
        .payment-amount-grid .hero-amount-group { min-height: 3.4rem; border-color: var(--ink-100); }
        .payment-amount-grid .hero-amount-prefix {
            flex: 0 0 3rem;
            padding: 0;
            background: var(--payment-mint);
            color: var(--payment-mint-ink);
            border-color: var(--ink-100);
        }
        .payment-amount-unit {
            padding: .18rem .5rem;
            border-radius: 6px;
            background: var(--payment-lavender);
            color: var(--payment-lavender-ink);
        }
        .payment-amount-grid .hero-amount-input {
            padding-inline: .85rem !important;
            background: var(--paper-raised);
            color: var(--navy-950) !important;
        }
        .payment-amount-grid .hero-amount-input::placeholder { color: var(--ink-500); }
        .payment-amount-grid #quick_presets_row {
            display: flex;
            flex-wrap: wrap;
            gap: .4rem;
            margin-top: .65rem;
        }
        .payment-amount-grid #quick_presets_row .preset-chip {
            padding-inline: .5rem;
            white-space: nowrap;
        }
        .payment-amount-grid .words-preview-strip {
            min-height: 0;
            margin-top: .65rem;
            padding: .55rem .65rem;
            border-radius: 8px;
            background: rgb(167 139 250 / .12);
        }
        .payment-workspace :is(.mode-pill-btn, .preset-chip, .tab-filter-btn, .narration-tag) {
            border-radius: 8px;
            border-color: var(--ink-100);
            transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease;
        }
        .payment-workspace :is(.preset-chip, .narration-tag, .tab-filter-btn) { min-height: 30px; padding: .25rem .6rem; }
        .payment-workspace :is(.mode-pill-btn, .tab-filter-btn).active {
            border-color: #b5a5ee;
            background: var(--payment-lavender);
            color: var(--payment-lavender-ink);
        }
        .payment-workspace :is(.mode-pill-btn, .preset-chip, .tab-filter-btn, .narration-tag):hover:not(.active, .disabled) {
            border-color: #93d6c4;
            background: var(--payment-mint);
            color: var(--payment-mint-ink);
        }
        .accounts-dashboard .payment-page-container :is(button, a.btn),
        #confirmPaymentModal .btn-issue-receipt {
            transition: translate .22s cubic-bezier(.16, 1, .3, 1), box-shadow .22s ease,
                border-color .18s ease, background-color .18s ease, color .18s ease;
        }
        .accounts-dashboard .payment-page-container :is(.btn, .btn-issue-receipt, .tab-filter-btn):hover,
        #confirmPaymentModal .btn-issue-receipt:hover { transform: none; }
        .payment-workspace :is(.payment-section, .bank-account-option-card) {
            transition: transform .2s ease, box-shadow .2s ease, border-color .2s ease;
        }
        @media (hover: hover) {
            .payment-workspace :is(.payment-section, .bank-account-option-card):hover {
                border-color: rgb(99 102 241 / .35);
                box-shadow: 0 13px 28px -14px rgb(79 70 229 / .45);
            }
        }
        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
            .payment-workspace :is(.payment-section, .bank-account-option-card):hover { transform: translateY(-3px); }
        }
        .payment-workspace :is(button, a):focus-visible { outline: 2px solid #3b82f6; outline-offset: 2px; }
        .payment-workspace .mode-pills-row { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .payment-workspace .mode-pill-btn { min-height: 44px; }
        .payment-cash-note { margin: .75rem 0 0; }
        .payment-workspace .dues-table-box { border-color: var(--ink-100); border-radius: 11px; }
        .payment-workspace .dues-table-header-bar { background: var(--accounts-row); gap: .55rem; }
        .payment-table-scroll { max-height: 310px; overflow: auto; }
        .payment-table-scroll .table-voucher { min-width: 640px; }
        .payment-workspace .table-voucher tbody tr.selected > td {
            background: var(--accounts-row-hover);
            border-bottom-color: #bfdbfe;
        }
        .payment-history { min-width: 0; }
        .payment-history .card-header > div:first-child { width: 100%; }
        .payment-history .card-footer { background: var(--accounts-row) !important; }
        .payment-history .table-responsive > table { min-width: 680px; }
        .payment-review-section { background: var(--payment-gradient), var(--accounts-surface); }
        .payment-review { margin: 1rem 0; }
        .payment-receipt-actions,
        .payment-receipt-buttons {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: .65rem;
        }
        .payment-receipt-actions {
            justify-content: space-between;
            padding-top: .75rem;
            border-top: 1px solid var(--ink-100);
        }
        #confirmPaymentModal .modal-content { border-radius: 16px !important; }
        :is(#confirmPaymentModal, #addBankAccountModal) .modal-body {
            background: var(--payment-gradient), var(--paper-raised) !important;
        }
        :is(#confirmPaymentModal, #addBankAccountModal) .modal-title > i {
            padding: .5rem;
            border-radius: 8px;
            background: var(--payment-mint);
            color: var(--payment-mint-ink) !important;
        }
        #confirmPaymentModal .table {
            --bs-table-bg: transparent;
        }
        #confirmPaymentModal tbody tr + tr td { padding-top: .55rem; }
        #confirmPaymentModal tbody td { overflow-wrap: anywhere; }
        @media (min-width: 1100px) {
            .payment-workspace .mode-pills-row { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }
        @media (max-width: 575.98px) {
            .payment-receipt-buttons { width: 100%; }
            .payment-receipt-buttons .btn-issue-receipt { flex: 1; justify-content: center; }
        }
        @media (prefers-reduced-motion: reduce) {
            .payment-workspace :is(button, a, input, td, .hero-amount-group, .payment-section, .bank-account-option-card) { transition: none !important; }
            .payment-workspace .btn-issue-receipt:hover { transform: none; }
        }
    </style>
@endpush

@section('main_content')
@include('pages.accounts.partials.dashboard_theme')
@include('pages.accounts.quotations.button_effects')

<div class="content-body accounts-dashboard">
    <div class="container-fluid payment-page-container">

        {{-- ── Top Navigation Bar ────────────────────────────────────────── --}}
        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2 accounts-heading">
            <div>
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-1 py-0 text-muted" style="font-size: 0.76rem;">
                        <li class="breadcrumb-item"><a href="{{ url('/dashboard') }}" class="text-decoration-none text-muted">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('accounts.receipts.index') }}" class="text-decoration-none text-muted">Accounts</a></li>
                        <li class="breadcrumb-item active fw-bold text-dark" aria-current="page">Record Payment</li>
                    </ol>
                </nav>
                <h4 class="mb-0 fw-bold text-dark d-flex align-items-center gap-2">
                    <i class="fas fa-file-invoice-dollar" style="color: #0F1E4D;"></i>
                    <span>Record Customer Payment</span>
                </h4>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('accounts.receipts.index') }}" class="btn btn-outline-dark btn-sm fw-semibold shadow-sm"
                   style="border-color: #CBD5E1; color: #0F172A; height: 36px; display: inline-flex; align-items: center; font-size: 0.8rem;">
                    <i class="fas fa-receipt me-1.5" style="color: #0F1E4D;"></i> Receipts Directory
                </a>
                <a href="{{ route('accounts.quotations.index') }}" class="btn btn-outline-primary btn-sm fw-semibold shadow-sm"
                   style="border-color: #BFDBFE; color: #1E3A8A; height: 36px; display: inline-flex; align-items: center; font-size: 0.8rem;">
                    <i class="fas fa-file-invoice me-1.5"></i> Quotations
                </a>
            </div>
        </div>

        {{-- ── Flash Notifications ──────────────────────────────────────── --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-3 py-2 px-3" role="alert"
                 style="background-color: #ECFDF5; color: #065F46; border-left: 4px solid #059669 !important; border-radius: 8px;">
                <i class="fas fa-check-circle me-2 text-success"></i> <strong>Success:</strong> {{ session('success') }}
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-3 py-2 px-3" role="alert"
                 style="background-color: #FEF2F2; color: #991B1B; border-left: 4px solid #DC2626 !important; border-radius: 8px;">
                <div class="fw-bold mb-1"><i class="fas fa-exclamation-triangle me-2"></i> Submission Failed:</div>
                <ul class="mb-0 ps-3 small">
                    @foreach($errors->all() as $e)
                        <li>{{ $e }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
        @endif

        {{-- ═══════════════════════════════════════════════════════════════════
             FINANCIAL VOUCHER CARD (SINGLE COMPACT CONTAINER)
        ═══════════════════════════════════════════════════════════════════ --}}
        <div class="voucher-card">
            <form action="{{ route('accounts.payments.store') }}" method="POST" id="paymentForm">
                @csrf
                <input type="hidden" name="customer_id"           id="form_customer_id"           value="{{ old('customer_id', $selectedCustomerId) }}">
                <input type="hidden" name="application_type"      id="form_application_type"      value="{{ old('application_type', $selectedAppType ?: 'general') }}">
                <input type="hidden" name="application_id"        id="form_application_id"        value="{{ old('application_id', $selectedAppId) }}">
                <input type="hidden" name="generate_invoice_only" id="form_generate_invoice_only" value="0">

                <div class="voucher-body payment-workspace">
                    <section class="payment-section">
                        <div class="payment-section-heading">
                            <span class="payment-section-icon" aria-hidden="true"><i class="bi bi-person"></i></span>
                            <div><h2>Customer</h2></div>
                        </div>
                        <label class="form-label-fintech" for="customer_selector">
                            <span>Customer / Quarry Client <span class="text-danger">*</span></span>
                            <span class="badge bg-light text-dark border fw-bold" style="font-size: 0.68rem; border-color: #CBD5E1 !important;" id="customer_counter_badge">
                                {{ count($customers) }} Clients
                            </span>
                        </label>
                        <select id="customer_selector" style="width: 100%;">
                            <option value="">-- Search client name, company, or mobile --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}"
                                    data-name="{{ $c->customer_name }}"
                                    data-company="{{ $c->company_name }}"
                                    data-mobile="{{ $c->mobile_num }}"
                                    data-gstin="{{ $c->gstin }}"
                                    data-slug="{{ $c->slug }}"
                                    {{ (old('customer_id', $selectedCustomerId) == $c->id) ? 'selected' : '' }}>
                                    {{ $c->company_name ? $c->company_name . ' (' . $c->customer_name . ')' : $c->customer_name }}
                                    @if($c->mobile_num) • {{ $c->mobile_num }} @endif
                                </option>
                            @endforeach
                        </select>

                        {{-- Compact Customer Capsule Dossier --}}
                        <div id="customer_dossier_banner" class="customer-dossier-capsule" style="display:none;">
                            <div class="d-flex align-items-center gap-2 text-truncate">
                                <div class="client-avatar-badge" id="banner_avatar">C</div>
                                <div class="text-truncate">
                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.86rem;" id="banner_client_name">-</div>
                                    <div class="text-dark small" style="font-size: 0.72rem;">
                                        <span id="banner_mobile">-</span> • <span id="banner_gstin">GST: Unregistered</span>
                                        <a href="#" id="link_view_ledger" target="_blank" class="fw-bold text-decoration-none ms-1" style="color: #1E3A8A;">
                                            Ledger ↗
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="payment-section">
                        <div class="payment-section-heading">
                            <span class="payment-section-icon is-lavender" aria-hidden="true"><i class="bi bi-list-check"></i></span>
                            <div><h2>Apply payment</h2><p>Select an application or record a general deposit.</p></div>
                        </div>
                        <div class="dues-table-box">
                            <div class="dues-table-header-bar">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark" style="font-size: 0.82rem;">
                                        <i class="fas fa-list-check me-1" style="color: #0F1E4D;"></i> Applications and invoices
                                    </span>
                                    <span id="dues_badge_counter" class="badge bg-white border text-dark fw-bold" style="font-size: 0.68rem; border-color: #CBD5E1 !important;">
                                        0 Applications
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <div class="d-flex gap-1 flex-wrap">
                                        <button type="button" class="tab-filter-btn active" data-filter="all" id="tab_filter_all">All (<span id="count_all">0</span>)</button>
                                        <button type="button" class="tab-filter-btn" data-filter="pending" id="tab_filter_pending">Pending (<span id="count_pending">0</span>)</button>
                                        <button type="button" class="tab-filter-btn" data-filter="settled" id="tab_filter_settled">Settled (<span id="count_settled">0</span>)</button>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-warning text-dark fw-bold" id="btn_general_advance"
                                            style="border-color: #FCD34D; background-color: #FFFBEB; font-size: 0.72rem; padding: 3px 10px; height: 28px;">
                                        <i class="fas fa-coins text-warning me-1"></i> General Deposit
                                    </button>
                                </div>
                            </div>

                            {{-- Loader --}}
                            <div id="dues_loader" class="text-center py-4" style="display:none;">
                                <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                <span class="small ms-2 fw-semibold text-muted">Retrieving customer statutory records…</span>
                            </div>

                            {{-- Empty State (No client selected) --}}
                            <div id="dues_empty_state" class="text-center py-4 text-muted">
                                <i class="fas fa-hand-holding-usd fa-2x mb-2" style="color: #CBD5E1;"></i>
                                <div class="fw-bold" style="color: #0F172A; font-size: 0.86rem;">No Client Selected</div>
                                <div class="small" style="font-size: 0.76rem;">Select a quarry client from the search box above to load pending statutory fees.</div>
                            </div>

                            {{-- Table of Dues --}}
                            <div id="dues_main_container" class="payment-table-scroll" style="display:none;">
                                <table class="table-voucher">
                                    <thead>
                                        <tr>
                                            <th style="width: 4%;"></th>
                                            <th style="width: 38%;">Service Scope &amp; Concession</th>
                                            <th style="width: 22%;">Dossier Reference</th>
                                            <th style="width: 14%;" class="text-end">Agreed Fee</th>
                                            <th style="width: 14%;" class="text-end">Due Balance</th>
                                            <th style="width: 8%;" class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="dues_cards_container">
                                        {{-- Populated dynamically --}}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>

                    <section class="payment-section payment-amount-section">
                        <div class="payment-section-heading">
                            <span class="payment-section-icon" aria-hidden="true"><i class="bi bi-currency-rupee"></i></span>
                            <div><h2>Amount and balance</h2></div>
                        </div>
                        <div class="payment-target">
                            <span class="payment-section-icon" aria-hidden="true"><i class="bi bi-diagram-3"></i></span>
                            <div>
                                <span class="payment-summary-label">Apply payment to</span>
                                <strong id="disp_target_ref">General deposit</strong>
                                <span id="disp_target_service" hidden>General</span>
                                <span id="disp_target_concession" hidden></span>
                                <span id="disp_target_status" hidden>General</span>
                                <span id="disp_target_value" hidden>₹ 0.00</span>
                            </div>
                        </div>
                        <dl class="payment-balances">
                            <div><dt>Customer total due</dt><dd id="banner_total_due">—</dd></div>
                            <div><dt>Application due before payment</dt><dd id="disp_target_pending">—</dd></div>
                            <div><dt>Application balance after payment</dt><dd id="calc_remaining_balance" aria-live="polite">—</dd></div>
                        </dl>
                        <div class="payment-amount-grid">
                            <div class="payment-entry">
                                <div class="hero-amount-box" id="amount_input_section">
                                    <label class="form-label-fintech" for="amount_paid">
                                        <span>Amount Received (₹) <span class="text-danger">*</span></span>
                                        <span class="payment-amount-unit">INR</span>
                                    </label>
                                    <div class="hero-amount-group">
                                        <div class="hero-amount-prefix" aria-hidden="true">₹</div>
                                        <input type="number" step="0.01" min="0.01"
                                               name="amount_paid" id="amount_paid"
                                               class="hero-amount-input tabular-nums @error('amount_paid') is-invalid @enderror"
                                               value="{{ old('amount_paid') }}" placeholder="0.00" required>
                                    </div>
                                    @error('amount_paid')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror

                                    {{-- Preset Chips --}}
                                    <div id="quick_presets_row">
                                        <button type="button" class="preset-chip disabled" id="btn_preset_full" data-pct="100">
                                            <i class="fas fa-check-double text-success"></i> Full dues
                                        </button>
                                        <button type="button" class="preset-chip disabled" id="btn_preset_half" data-pct="50">
                                            <i class="fas fa-percentage text-info"></i> 50% Milestone
                                        </button>
                                        <button type="button" class="preset-chip disabled" id="btn_preset_25" data-pct="25">
                                            <i class="fas fa-adjust text-warning"></i> 25% Token
                                        </button>
                                        <button type="button" class="preset-chip" id="btn_preset_clear">
                                            <i class="fas fa-times text-danger"></i> Clear
                                        </button>
                                    </div>

                                    {{-- Live Indian Words Preview --}}
                                    <div class="words-preview-strip" id="calc_amount_words">
                                        <span style="color: #94A3B8; font-weight: normal; font-style: normal;">Enter amount above to preview in words…</span>
                                    </div>
                                </div>

                                {{-- Already Paid / Settled / Free Summary Box (replaces Amount Received input) --}}
                                <div id="already_paid_summary_box" class="p-3 rounded-3 border shadow-sm" style="display: none; background: #ECFDF5; border-color: #A7F3D0 !important;">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                        <span class="badge fw-bold" id="paid_summary_badge" style="font-size: 0.68rem; background: #059669; color: #FFFFFF; letter-spacing: 0.04em;">
                                            FULL PAYMENT ALREADY RECORDED
                                        </span>
                                        <span class="text-muted fw-semibold" style="font-size: 0.70rem;">No Additional Collection</span>
                                    </div>
                                    <div class="fs-4 fw-bold tabular-nums mt-1" id="paid_summary_amount" style="color: #065F46;">
                                        ₹ 0.00
                                    </div>
                                    <div class="small fst-italic fw-semibold mt-1" id="paid_summary_words" style="color: #1E3A8A; font-size: 0.76rem;"></div>
                                    <div class="small mt-1.5 fw-medium" id="paid_summary_note" style="color: #334155; font-size: 0.76rem; line-height: 1.4;"></div>
                                    <div class="mt-2 flex-wrap gap-2" id="paid_summary_actions" style="display: none;"></div>
                                </div>
                            </div>
                            {{-- GST on top of the fee: the fee (Payment step) is before GST; SGST + CGST rates may be changed here --}}
                            <div id="gst_toggle_box" class="payment-tax-panel" style="display: none;">
                                <div class="payment-tax-heading">
                                    <h3>Fee and GST breakdown</h3>
                                    <small>Change SGST / CGST % if needed</small>
                                </div>
                                <table class="w-100 tabular-nums gst-calc-table" style="font-size: 0.8rem;">
                                    <tr><td>Fee (Payment step)</td><td class="text-end" id="gst_fee_amt">₹ 0.00</td></tr>
                                    <tr>
                                        <td><div class="gst-rate-field">
                                            <label for="sgst_rate">SGST</label>
                                            <input type="number" name="sgst_rate" id="sgst_rate" class="gst-rate-input" step="0.01" min="0" max="50" value="9">
                                            <span aria-hidden="true">%</span>
                                        </div></td>
                                        <td class="text-end" id="gst_sgst_amt">₹ 0.00</td>
                                    </tr>
                                    <tr>
                                        <td><div class="gst-rate-field">
                                            <label for="cgst_rate">CGST</label>
                                            <input type="number" name="cgst_rate" id="cgst_rate" class="gst-rate-input" step="0.01" min="0" max="50" value="9">
                                            <span aria-hidden="true">%</span>
                                        </div></td>
                                        <td class="text-end" id="gst_cgst_amt">₹ 0.00</td>
                                    </tr>
                                    <tr class="gst-calc-total"><td>Total (Fee + GST)</td><td class="text-end" id="gst_total_amt">₹ 0.00</td></tr>
                                    <tr><td class="text-muted" id="gst_received_lbl">Received</td><td class="text-end text-success" id="gst_received_amt">₹ 0.00</td></tr>
                                    <tr class="gst-calc-balance"><td>Application due before payment</td><td class="text-end text-danger" id="gst_balance_amt">₹ 0.00</td></tr>
                                </table>
                                <p class="payment-tax-note" id="gst_note">A payment goes to the fee first, the rest to GST.</p>
                            </div>
                        </div>
                    </section>

                    <section class="payment-section">
                        <div class="payment-section-heading">
                            <span class="payment-section-icon is-lavender" aria-hidden="true"><i class="bi bi-credit-card"></i></span>
                            <div><h2>Payment details</h2></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-3 col-sm-6">
                                <label class="form-label-fintech" for="transaction_date">Payment Date <span class="text-danger">*</span></label>
                                <input type="date" name="transaction_date" id="transaction_date"
                                       class="form-control-fintech @error('transaction_date') is-invalid @enderror"
                                       value="{{ old('transaction_date', date('Y-m-d')) }}" required>
                                @error('transaction_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4 col-sm-6">
                                <div class="form-label-fintech" id="payment_method_label">Payment method <span class="text-danger">*</span></div>
                                <div class="mode-pills-row" role="group" aria-labelledby="payment_method_label">
                                    <button type="button" class="mode-pill-btn active" data-mode="NEFT/RTGS" id="pill_mode_neft" aria-pressed="false">
                                        <i class="fas fa-university"></i> NEFT
                                    </button>
                                    <button type="button" class="mode-pill-btn" data-mode="UPI/GPay" id="pill_mode_upi" aria-pressed="false">
                                        <i class="fas fa-qrcode"></i> UPI
                                    </button>
                                    <button type="button" class="mode-pill-btn" data-mode="Cheque" id="pill_mode_cheque" aria-pressed="false">
                                        <i class="fas fa-money-check"></i> Cheque
                                    </button>
                                    <button type="button" class="mode-pill-btn" data-mode="Cash" id="pill_mode_cash" aria-pressed="false">
                                        <i class="fas fa-coins"></i> Cash
                                    </button>
                                </div>
                                {{-- Hidden native select to preserve 100% backend compatibility --}}
                                <select name="payment_mode" id="payment_mode" class="d-none" required>
                                    <option value="NEFT/RTGS" {{ old('payment_mode', 'NEFT/RTGS') == 'NEFT/RTGS' ? 'selected' : '' }}>NEFT/RTGS</option>
                                    <option value="UPI/GPay"  {{ old('payment_mode') == 'UPI/GPay'  ? 'selected' : '' }}>UPI/GPay</option>
                                    <option value="Cheque"    {{ old('payment_mode') == 'Cheque'    ? 'selected' : '' }}>Cheque</option>
                                    <option value="Cash"      {{ old('payment_mode') == 'Cash'      ? 'selected' : '' }}>Cash</option>
                                    <option value="Other"     {{ old('payment_mode') == 'Other'     ? 'selected' : '' }}>Other</option>
                                </select>
                            </div>

                            <div class="col-md-2 col-sm-6" id="bank_name_col">
                                <label class="form-label-fintech" for="bank_name">Payment bank</label>
                                <input type="text" name="bank_name" id="bank_name"
                                       class="form-control-fintech @error('bank_name') is-invalid @enderror"
                                       value="{{ old('bank_name') }}"
                                       placeholder="e.g. SBI, HDFC">
                                @error('bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3 col-sm-6" id="ref_number_col">
                                <label class="form-label-fintech" for="reference_number">Payment reference</label>
                                <input type="text" name="reference_number" id="reference_number"
                                       class="form-control-fintech @error('reference_number') is-invalid @enderror"
                                       value="{{ old('reference_number') }}"
                                       placeholder="e.g. UTR20260929001">
                                @error('reference_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div id="cash_mode_notice" class="payment-cash-note small fw-semibold" style="display:none; font-size: 0.76rem; color: #059669 !important;">
                            <i class="fas fa-check-circle me-1"></i> Cash mode active — bank routing and UTR clearance references are not required.
                        </div>
                    </section>

                    <section class="payment-section payment-bank-section" id="remittance_bank_section">
                        @include('pages.accounts.partials.bank_account_selector', ['bankAccounts' => $bankAccounts])
                    </section>

                    <div id="app_installment_history_wrapper" class="payment-history" style="display: none;">
                        <div class="card border shadow-sm" style="border-radius: 10px; overflow: hidden; border-color: #CBD5E1 !important;">
                            <div class="card-header py-2.5 px-3 d-flex justify-content-between align-items-center flex-wrap gap-2" style="background: linear-gradient(135deg, #F8FAFC 0%, #EFF6FF 100%); border-bottom: 1px solid #E2E8F0;">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-primary text-white px-2 py-1" style="font-size: 0.70rem;">
                                        <i class="fas fa-history me-1"></i> Payment &amp; Installment History
                                    </span>
                                    <span class="fw-bold text-dark" id="hist_app_title" style="font-size: 0.84rem;">
                                        Application Payment Records
                                    </span>
                                </div>
                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        <span>Total Value:</span> <strong class="text-dark" id="hist_val_agreed">₹ 0.00</strong>
                                    </div>
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        <span>Total Received:</span> <strong class="text-success" id="hist_val_paid">₹ 0.00</strong>
                                    </div>
                                    <div class="small text-muted" style="font-size: 0.74rem;">
                                        <span>Balance Due:</span> <strong class="text-danger" id="hist_val_balance">₹ 0.00</strong>
                                    </div>
                                    <span class="badge border bg-white text-primary fw-bold" id="hist_installment_badge" style="font-size: 0.72rem;">
                                        Installment #1
                                    </span>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                {{-- If no previous receipts exist --}}
                                <div id="hist_no_receipts_msg" class="p-3 text-center text-muted" style="font-size: 0.80rem; background: #FAFBFD;">
                                    <i class="fas fa-info-circle text-primary me-1"></i>
                                    No prior payment receipts recorded for this application. Current transaction will be recorded as <strong>Installment #1 (Initial Advance)</strong>.
                                </div>

                                {{-- If previous receipts exist: Table of receipts --}}
                                <div id="hist_table_container" class="table-responsive" style="display: none; max-height: 220px;">
                                    <table class="table table-sm align-middle mb-0" style="font-size: 0.80rem;">
                                        <thead style="background: #F8FAFC; color: #475569; font-size: 0.72rem; text-transform: uppercase;">
                                            <tr>
                                                <th class="ps-3 py-2" style="width: 14%;">Installment #</th>
                                                <th style="width: 13%;">Payment Date</th>
                                                <th style="width: 18%;">Receipt Voucher #</th>
                                                <th style="width: 14%;">Mode &amp; Ref</th>
                                                <th class="text-end" style="width: 14%;">Amount Received</th>
                                                <th class="text-end" style="width: 13%;">Balance After</th>
                                                <th class="text-center pe-3" style="width: 14%;">Print / View</th>
                                            </tr>
                                        </thead>
                                        <tbody id="hist_tbody">
                                            {{-- Rows inserted via JS --}}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="card-footer py-2 px-3 bg-white border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size: 0.74rem;">
                                <div id="hist_footer_action_note" class="text-primary fw-semibold">
                                    <i class="fas fa-check-circle text-success me-1"></i> Collecting payment for this application.
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-danger fw-bold py-0 px-2" id="btn_quick_fill_balance" style="font-size: 0.72rem; height: 26px;">
                                        <i class="fas fa-wallet me-1"></i> Collect Full Balance (<span id="quick_balance_label">₹ 0</span>)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <section class="payment-section payment-review-section">
                        <div class="payment-section-heading">
                            <span class="payment-section-icon" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                            <div><h2>Review and issue receipt</h2></div>
                        </div>
                        <label class="form-label-fintech" for="notes">
                            <span>Narration / Remarks</span>
                            <span class="text-muted fw-normal" style="text-transform: none; font-size: 0.70rem;">Optional</span>
                        </label>
                        <input type="text" name="notes" id="notes"
                               class="form-control-fintech @error('notes') is-invalid @enderror"
                               value="{{ old('notes') }}"
                               placeholder="e.g. 50% Advance towards statutory processing…">
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror

                        <div class="d-flex gap-2 mt-2 flex-wrap">
                            <button type="button" class="narration-tag" data-text="50% Advance Payment">+ 50% Advance</button>
                            <button type="button" class="narration-tag" data-text="Final milestone settlement">+ Final Settlement</button>
                            <button type="button" class="narration-tag" data-text="DGPS survey charges">+ DGPS Fee</button>
                            <button type="button" class="narration-tag" data-text="Statutory Retainer Deposit">+ Retainer</button>
                        </div>
                        <dl class="payment-balances payment-review">
                            <div><dt>Customer</dt><dd id="payment_review_customer">—</dd></div>
                            <div><dt>Apply payment to</dt><dd id="payment_review_target">—</dd></div>
                            <div><dt id="payment_review_amount_label">Amount to record</dt><dd id="payment_review_amount">—</dd></div>
                        </dl>
                        <div class="payment-receipt-actions">
                            <div class="form-check d-inline-flex align-items-center gap-2 mb-0">
                                <input class="form-check-input" type="checkbox" id="check_auto_print" checked style="width: 15px; height: 15px;">
                                <label class="form-check-label small fw-semibold text-muted" for="check_auto_print" style="font-size: 0.76rem;">
                                    <i class="fas fa-print text-primary me-1"></i> Open printable receipt after issuing
                                </label>
                            </div>
                            <div class="payment-receipt-buttons">
                                <a href="{{ route('accounts.receipts.index') }}" class="btn btn-outline-dark btn-sm fw-semibold"
                                   style="border-color: #CBD5E1; color: #475569; height: 42px; display: inline-flex; align-items: center; padding: 0 16px; font-size: 0.82rem;">
                                    Cancel
                                </a>
                                <button type="button" class="btn-issue-receipt" id="btn_submit_payment">
                                    <i class="fas fa-check-circle"></i> Save &amp; Issue Receipt
                                </button>
                            </div>
                        </div>
                    </section>
                </div>
            </form>
        </div>{{-- /voucher-card --}}

    </div>{{-- /payment-page-container --}}
</div>

{{-- ═══════════════════════════════════════════════════════════════════
     CONFIRMATION MODAL (LIGHTWEIGHT CERTIFIED DIALOG)
═══════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="confirmPaymentModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header border-0 py-3 px-4" style="background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);">
                <h5 class="modal-title fw-bold fs-6 text-white" id="confirmModalLabel" style="color: #FFFFFF !important;">
                    <i class="fas fa-shield-alt me-2 text-warning"></i> Confirm Payment Collection
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <table class="table table-sm table-borderless mb-0" style="font-size: 0.88rem;">
                    <tbody>
                        <tr>
                            <td class="text-muted fw-bold ps-0" width="36%">Client / Customer</td>
                            <td class="fw-bold text-dark" id="modal_conf_client">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold ps-0">Allocated Dossier</td>
                            <td class="fw-bold" style="color: #1E3A8A;" id="modal_conf_app">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold ps-0" id="modal_conf_amount_label">Amount Received</td>
                            <td class="fw-bold text-success fs-5 tabular-nums" id="modal_conf_amount">₹ 0.00
                                <div class="small fw-semibold text-muted" id="modal_conf_split" style="font-size: 0.74rem;"></div>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold ps-0">In Words</td>
                            <td class="fst-italic fw-semibold small text-dark" id="modal_conf_words">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold ps-0">Payment Method</td>
                            <td class="fw-bold text-dark" id="modal_conf_mode">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted fw-bold ps-0">Transaction Date</td>
                            <td class="fw-bold text-dark" id="modal_conf_date">-</td>
                        </tr>
                        <tr id="modal_conf_ref_row">
                            <td class="text-muted fw-bold ps-0">Bank &amp; Ref</td>
                            <td class="tabular-nums fw-bold text-dark" id="modal_conf_ref">-</td>
                        </tr>
                    </tbody>
                </table>

                <div class="p-2.5 px-3 mt-3 mb-0 rounded-3 small fw-semibold" style="background: #F0F7FF; border: 1px solid #BFDBFE; color: #1E3A8A; font-size: 0.76rem;">
                    <i class="fas fa-info-circle me-1 text-primary"></i>
                    <span id="modal_conf_info_text">This transaction atomically updates the statutory application ledger and generates a certified sequential money receipt voucher.</span>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-4 pb-4">
                <button type="button" class="btn btn-light px-3 fw-semibold" data-bs-dismiss="modal" style="border: 1px solid #CBD5E1; color: #475569;">
                    <i class="fas fa-arrow-left me-1"></i> Edit
                </button>
                <button type="button" class="btn-issue-receipt px-4" id="btn_execute_submit">
                    <i class="fas fa-check-circle me-1"></i> Confirm &amp; Issue Receipt
                </button>
            </div>
        </div>
    </div>
</div>

@include('pages.accounts.partials.bank_account_modal')

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {

    /* ── 1. Select2 Initialization ─────────────────────────────── */
    $('#customer_selector').select2({
        placeholder: '🔍 Type customer name, company, or mobile number…',
        allowClear: true,
        width: '100%'
    });

    /* ── 2. DOM Elements & State ──────────────────────────────── */
    const formCustomerId          = document.getElementById('form_customer_id');
    const formAppType             = document.getElementById('form_application_type');
    const formAppId               = document.getElementById('form_application_id');
    const formGenerateInvoiceOnly = document.getElementById('form_generate_invoice_only');
    const amountInput             = document.getElementById('amount_paid');
    const amountInputSection      = document.getElementById('amount_input_section');
    const alreadyPaidSummaryBox   = document.getElementById('already_paid_summary_box');
    const paidSummaryBadge        = document.getElementById('paid_summary_badge');
    const paidSummaryAmount       = document.getElementById('paid_summary_amount');
    const paidSummaryWords        = document.getElementById('paid_summary_words');
    const paidSummaryNote         = document.getElementById('paid_summary_note');
    const paidSummaryActions      = document.getElementById('paid_summary_actions');
    const btnSubmitPayment        = document.getElementById('btn_submit_payment');
    const btnQuickFillBalance     = document.getElementById('btn_quick_fill_balance');
    const btnGeneralAdvance       = document.getElementById('btn_general_advance');
    const duesContainer           = document.getElementById('dues_main_container');
    const duesEmptyState          = document.getElementById('dues_empty_state');
    const duesLoader              = document.getElementById('dues_loader');
    const cardsContainer          = document.getElementById('dues_cards_container');
    const duesBadgeCounter        = document.getElementById('dues_badge_counter');
    const bannerBox               = document.getElementById('customer_dossier_banner');
    const linkLedger              = document.getElementById('link_view_ledger');

    // Display fields
    const dispService       = document.getElementById('disp_target_service');
    const dispRef           = document.getElementById('disp_target_ref');
    const dispConcession    = document.getElementById('disp_target_concession');
    const dispStatus        = document.getElementById('disp_target_status');
    const dispValue         = document.getElementById('disp_target_value');
    const dispPending       = document.getElementById('disp_target_pending');
    const calcWords         = document.getElementById('calc_amount_words');
    const calcRemaining     = document.getElementById('calc_remaining_balance');

    // Payment mode & bank elements
    const paymentModeSelect = document.getElementById('payment_mode');
    const bankNameCol       = document.getElementById('bank_name_col');
    const refNumCol         = document.getElementById('ref_number_col');
    const bankNameInput         = document.getElementById('bank_name');
    const refNumInput           = document.getElementById('reference_number');
    const cashNotice            = document.getElementById('cash_mode_notice');
    const remittanceBankSection = document.getElementById('remittance_bank_section');

    let allLoadedDues           = [];
    let currentFilter           = 'all';
    let selectedItemPending     = 0;
    let selectedCustomerName    = '';
    let selectedItem            = null;
    let selectedMode            = 'normal';
    let selectedUnreceiptedPaid = 0;

    const initialCustomerId = "{{ $selectedCustomerId }}";
    const initialAppType    = "{{ $selectedAppType }}";
    const initialAppId      = "{{ $selectedAppId }}";

    /* ── 3. Module Metadata ─── */
    const moduleIcons = {
        lease:               { icon: 'fa-file-contract',   cls: 'icon-box-lease',      name: 'Lease Application' },
        lease_application:   { icon: 'fa-file-contract',   cls: 'icon-box-lease',      name: 'Lease Application' },
        mining:              { icon: 'fa-mountain',        cls: 'icon-box-mining',     name: 'Mining Plan' },
        mining_application:  { icon: 'fa-mountain',        cls: 'icon-box-mining',     name: 'Mining Plan' },
        environment:         { icon: 'fa-leaf',            cls: 'icon-box-eviron',     name: 'Environment Clearance' },
        environment_project: { icon: 'fa-leaf',            cls: 'icon-box-eviron',     name: 'Environment Clearance' },
        ec:                  { icon: 'fa-award',           cls: 'icon-box-ec',         name: 'EC Certificate' },
        ec_certificate:      { icon: 'fa-award',           cls: 'icon-box-ec',         name: 'EC Certificate' },
        ppt:                 { icon: 'fa-briefcase',       cls: 'icon-box-ppt',        name: 'PPT Department' },
        ppt_application:     { icon: 'fa-briefcase',       cls: 'icon-box-ppt',        name: 'PPT Department' },
        dgps:                { icon: 'fa-satellite-dish',  cls: 'icon-box-dgps',       name: 'DGPS Survey' },
        dgps_survey:         { icon: 'fa-satellite-dish',  cls: 'icon-box-dgps',       name: 'DGPS Survey' },
        drone:               { icon: 'fa-paper-plane',     cls: 'icon-box-drone',      name: 'Drone Survey' },
        drone_survey:        { icon: 'fa-paper-plane',     cls: 'icon-box-drone',      name: 'Drone Survey' },
        ec_compliance:       { icon: 'fa-clipboard-check', cls: 'icon-box-compliance', name: 'EC Compliance' },
        general:             { icon: 'fa-coins',           cls: 'icon-box-general',    name: 'General Advance' }
    };

    /* ── 4. Customer Selection Handler ─── */
    function handleCustomerSelection(customerId) {
        formCustomerId.value = customerId;

        if (!customerId) {
            bannerBox.style.display       = 'none';
            document.getElementById('banner_total_due').textContent = '—';
            duesContainer.style.display   = 'none';
            duesEmptyState.style.display  = 'block';
            duesBadgeCounter.textContent  = '0 Applications';
            setGeneralAdvance();
            return;
        }

        const selectEl = document.getElementById('customer_selector');
        const selectedOpt = selectEl.options[selectEl.selectedIndex];
        if (selectedOpt) {
            selectedCustomerName = selectedOpt.getAttribute('data-company') || selectedOpt.getAttribute('data-name') || 'Client';
            const mobile = selectedOpt.getAttribute('data-mobile') || 'No phone';
            const gstin  = selectedOpt.getAttribute('data-gstin')  || 'Unregistered';
            const slug   = selectedOpt.getAttribute('data-slug')   || customerId;

            document.getElementById('banner_client_name').textContent = selectedCustomerName;
            document.getElementById('banner_mobile').textContent      = mobile;
            document.getElementById('banner_gstin').textContent       = 'GST: ' + gstin;
            document.getElementById('banner_total_due').textContent   = 'Loading dues…';
            document.getElementById('banner_avatar').textContent      = selectedCustomerName.charAt(0).toUpperCase();
            linkLedger.href = '{{ url("/accounts/ledger") }}/' + slug;

            bannerBox.style.display = 'flex';
        }

        loadCustomerDues(customerId);
    }

    $('#customer_selector').on('select2:select select2:clear change', function () {
        handleCustomerSelection(this.value);
    });

    /* ── 5. Fetch Customer Dues via AJAX ──────────────────────── */
    function loadCustomerDues(customerId) {
        duesEmptyState.style.display = 'none';
        duesContainer.style.display  = 'none';
        duesLoader.style.display     = 'block';

        fetch('{{ url("accounts/payments/customer-dues") }}/' + customerId, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => res.json())
        .then(data => {
            duesLoader.style.display = 'none';

            if (!data.success) {
                GTMS.alert('Failed to retrieve customer dues.');
                return;
            }

            allLoadedDues = data.dues || [];
            duesContainer.style.display = 'block';

            // Summary metrics for Dossier Capsule
            const s = data.summary;
            document.getElementById('banner_total_due').textContent = '₹ ' + formatIndianNumber(s.total_pending);
            duesBadgeCounter.textContent = allLoadedDues.length + ' Applications';

            // Counts for filter pills
            const pendingCount = allLoadedDues.filter(d => totalDue(d) > 0 || isNoFee(d)).length;
            const settledCount = allLoadedDues.filter(d => totalDue(d) <= 0 && !isNoFee(d)).length;
            document.getElementById('count_all').textContent     = allLoadedDues.length;
            document.getElementById('count_pending').textContent = pendingCount;
            document.getElementById('count_settled').textContent = settledCount;

            renderCards();

            // Auto-select initial or highest pending due
            if (initialAppType && initialAppId) {
                const target = allLoadedDues.find(d => d.application_type === initialAppType && d.application_id == initialAppId);
                if (target) selectApplication(target, true);
            } else if (allLoadedDues.length > 0) {
                const firstPending = allLoadedDues.find(d => d.pending_amount > 0) || allLoadedDues[0];
                selectApplication(firstPending);
            } else {
                setGeneralAdvance();
            }
        })
        .catch(err => {
            duesLoader.style.display = 'none';
            console.error('Dues fetch error:', err);
            GTMS.alert('Failed to load application dues.');
        });
    }

    /* ── 6. Render Application Rows ───────────────────────────── */
    function renderCards() {
        cardsContainer.innerHTML = '';

        let filtered = allLoadedDues.filter(item => {
            if (currentFilter === 'pending' && totalDue(item) <= 0 && !isNoFee(item)) return false;
            if (currentFilter === 'settled' && (totalDue(item) > 0 || isNoFee(item))) return false;
            return true;
        });

        if (filtered.length === 0) {
            cardsContainer.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-3 fw-semibold text-muted" style="font-size: 0.8rem;">
                        No statutory records found for the selected filter.
                    </td>
                </tr>`;
            return;
        }

        filtered.forEach(d => {
            const meta = moduleIcons[d.application_type] || moduleIcons['general'];

            let statusPillCls = 'status-pending-pill', badgeTxt = 'Pending';
            if (d.payment_status === 'free') {
                statusPillCls = 'status-settled-pill'; badgeTxt = 'Free (Waived)';
            } else if (isNoFee(d)) {
                statusPillCls = 'status-pending-pill'; badgeTxt = 'Fee Not Set';
            } else if (d.pending_amount <= 0 && gstDue(d) > 0) {
                statusPillCls = 'status-pending-pill'; badgeTxt = 'GST Due';
            } else if (d.payment_status === 'paid' || d.pending_amount <= 0) {
                statusPillCls = 'status-settled-pill'; badgeTxt = 'Settled';
            } else if (d.payment_status === 'partial') {
                statusPillCls = 'status-pending-pill'; badgeTxt = 'Partial';
            }

            const isSelected = (formAppType.value === d.application_type && formAppId.value == d.application_id);

            const tr = document.createElement('tr');
            tr.id = `card_${d.application_type}_${d.application_id}`;
            if (isSelected) tr.classList.add('selected');

            tr.innerHTML = `
                <td class="text-center">
                    <input type="radio" name="dues_row_radio" class="form-check-input" ${isSelected ? 'checked' : ''} style="cursor: pointer;">
                </td>
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <div class="module-icon-sm ${meta.cls}">
                            <i class="fas ${meta.icon}"></i>
                        </div>
                        <div>
                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                <span class="fw-bold" style="color: #0F172A; font-size: 0.84rem;">${escapeHtml(d.service_label)}</span>
                                ${d.receipts_count > 0 ? `<span class="badge bg-primary-subtle text-primary border" style="font-size: 0.65rem; padding: 2px 5px;"><i class="fas fa-layer-group me-1"></i>${d.receipts_count} ${d.receipts_count === 1 ? 'Receipt' : 'Receipts'}</span>` : ''}
                                ${d.can_generate_paid_invoice ? `<span class="badge bg-warning-subtle text-dark border border-warning-subtle" style="font-size: 0.65rem; padding: 2px 6px;"><i class="fas fa-file-invoice me-1 text-warning"></i>Invoice Pending</span>` : ''}
                            </div>
                            <div class="text-muted" style="font-size: 0.70rem;">
                                ${d.concession_info ? '<i class="fas fa-map-marker-alt text-danger me-1"></i>' + escapeHtml(d.concession_info) : 'Quarry Area'}
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-light text-dark border fw-bold" style="font-family: monospace; font-size: 0.72rem; border-color: #CBD5E1 !important;">
                        # ${escapeHtml(d.reference_number)}
                    </span>
                </td>
                <td class="text-end tabular-nums fw-semibold" style="color: #0F172A; font-size: 0.82rem;">
                    ₹ ${formatIndianNumber(totalValue(d))}
                    ${gstSplit(d).gst > 0 ? `<div class="text-muted fw-normal" style="font-size: 0.66rem;">Fee ₹ ${formatIndianNumber(d.product_value)} + GST</div>` : ''}
                </td>
                <td class="text-end tabular-nums fw-bold ${totalDue(d) > 0 ? 'text-danger' : 'text-success'}" style="font-size: 0.84rem;">
                    ₹ ${formatIndianNumber(totalDue(d))}
                    ${gstDue(d) > 0 ? `<div class="text-muted fw-semibold" style="font-size: 0.66rem;">incl. GST ₹ ${formatIndianNumber(gstDue(d))}</div>` : ''}
                </td>
                <td class="text-center">
                    <span class="status-dot-pill ${statusPillCls}">
                        <span class="dot"></span> ${badgeTxt}
                    </span>
                </td>`;

            // Row click event
            tr.addEventListener('click', function () {
                selectApplication(d, true);
            });

            cardsContainer.appendChild(tr);
        });
    }

    /* ── 7. Filter Tabs Listeners ──────────────────────────────── */
    document.querySelectorAll('.tab-filter-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tab-filter-btn').forEach(b => b.classList.remove('active'));
            this.classList.add('active');
            currentFilter = this.getAttribute('data-filter');
            renderCards();
        });
    });

    /* ── 8. Selection Logic & Installment History Binding ──────── */
    function applyPaymentModeUI(mode, item) {
        const histBadge = document.getElementById('hist_installment_badge');
        const histNote  = document.getElementById('hist_footer_action_note');

        if (mode === 'generate_invoice' && item) {
            const unreceipted = parseFloat(item.unreceipted_paid) || 0;
            const receiptsSum = parseFloat(item.receipts_sum) || 0;
            const totalPaid   = parseFloat(item.paid_amount) || 0;

            formGenerateInvoiceOnly.value = '1';
            if (amountInputSection) amountInputSection.style.display = 'none';
            amountInput.required = false;
            amountInput.value = '';

            if (alreadyPaidSummaryBox) {
                alreadyPaidSummaryBox.style.display = 'block';
                alreadyPaidSummaryBox.style.background = '#ECFDF5';
                alreadyPaidSummaryBox.style.setProperty('border-color', '#A7F3D0', 'important');
            }
            if (paidSummaryBadge) {
                paidSummaryBadge.textContent = 'FULL PAYMENT ALREADY RECORDED';
                paidSummaryBadge.style.background = '#059669';
                paidSummaryBadge.style.color = '#FFFFFF';
            }
            if (paidSummaryAmount) {
                paidSummaryAmount.textContent = '₹ ' + formatIndianNumber(unreceipted);
                paidSummaryAmount.style.color = '#065F46';
            }
            if (paidSummaryWords) {
                paidSummaryWords.style.display = 'block';
                paidSummaryWords.innerHTML = '<strong style="color:#1E3A8A;">In Words:</strong> ' + convertNumberToWords(unreceipted);
            }
            if (paidSummaryNote) {
                paidSummaryNote.textContent = receiptsSum > 0
                    ? `Total Paid ₹ ${formatIndianNumber(totalPaid)} (₹ ${formatIndianNumber(receiptsSum)} already receipted). Generating official Receipt & Invoice for the remaining ₹ ${formatIndianNumber(unreceipted)}.`
                    : 'Full payment already recorded in application. Click below to generate the official Receipt & Invoice without double-counting.';
            }
            if (paidSummaryActions) {
                paidSummaryActions.style.display = 'none';
                paidSummaryActions.innerHTML = '';
            }

            if (btnSubmitPayment) {
                btnSubmitPayment.disabled = false;
                btnSubmitPayment.innerHTML = '<i class="fas fa-file-invoice-dollar"></i> Generate Receipt &amp; Invoice';
            }
            if (btnQuickFillBalance) btnQuickFillBalance.style.display = 'none';
            if (histBadge) {
                histBadge.textContent = 'Ready to Generate Invoice';
                histBadge.className = 'badge bg-success text-white fw-bold';
            }
            if (histNote) {
                histNote.innerHTML = `<i class="fas fa-file-invoice-dollar text-success me-1"></i> Full payment already recorded. Ready to generate official Receipt &amp; Invoice for <strong>₹ ${formatIndianNumber(unreceipted)}</strong>.`;
            }
        } else if (mode === 'already_invoiced' && item) {
            const totalPaid = parseFloat(item.paid_amount) || 0;
            const historyList = item.receipts_history || [];
            const latestReceipt = historyList.length > 0 ? historyList[historyList.length - 1] : null;

            formGenerateInvoiceOnly.value = '0';
            if (amountInputSection) amountInputSection.style.display = 'none';
            amountInput.required = false;
            amountInput.value = '';

            if (alreadyPaidSummaryBox) {
                alreadyPaidSummaryBox.style.display = 'block';
                alreadyPaidSummaryBox.style.background = '#EFF6FF';
                alreadyPaidSummaryBox.style.setProperty('border-color', '#BFDBFE', 'important');
            }
            if (paidSummaryBadge) {
                paidSummaryBadge.textContent = 'INVOICE & RECEIPT ALREADY GENERATED';
                paidSummaryBadge.style.background = '#1E3A8A';
                paidSummaryBadge.style.color = '#FFFFFF';
            }
            if (paidSummaryAmount) {
                paidSummaryAmount.textContent = '₹ ' + formatIndianNumber(totalPaid) + ' Settled';
                paidSummaryAmount.style.color = '#0F1E4D';
            }
            if (paidSummaryWords) {
                paidSummaryWords.style.display = 'none';
                paidSummaryWords.innerHTML = '';
            }
            if (paidSummaryNote) {
                paidSummaryNote.textContent = 'Official receipt(s) already cover the full paid amount for this application. View or print below.';
            }
            if (paidSummaryActions) {
                if (latestReceipt) {
                    paidSummaryActions.style.display = 'flex';
                    paidSummaryActions.innerHTML = `
                        <a href="${latestReceipt.view_url}" target="_blank" class="btn btn-sm btn-outline-primary fw-semibold" style="font-size: 0.74rem;">
                            <i class="fas fa-eye me-1"></i> View Receipt (${escapeHtml(latestReceipt.receipt_number)})
                        </a>
                        <a href="${latestReceipt.print_url}" target="_blank" class="btn btn-sm btn-primary fw-semibold" style="font-size: 0.74rem;">
                            <i class="fas fa-print me-1"></i> Print Invoice
                        </a>`;
                } else {
                    paidSummaryActions.style.display = 'none';
                    paidSummaryActions.innerHTML = '';
                }
            }

            if (btnSubmitPayment) {
                btnSubmitPayment.disabled = true;
                btnSubmitPayment.innerHTML = '<i class="fas fa-check-double"></i> Already Invoiced';
            }
            if (btnQuickFillBalance) btnQuickFillBalance.style.display = 'none';
            if (histBadge) {
                histBadge.textContent = 'Settled & Invoiced';
                histBadge.className = 'badge bg-primary text-white fw-bold';
            }
            if (histNote) {
                histNote.innerHTML = `<i class="fas fa-check-double text-success me-1"></i> Full amount (<strong>₹ ${formatIndianNumber(totalPaid)}</strong>) is already receipted and invoiced.`;
            }
        } else if (mode === 'free') {
            formGenerateInvoiceOnly.value = '0';
            if (amountInputSection) amountInputSection.style.display = 'none';
            amountInput.required = false;
            amountInput.value = '';

            if (alreadyPaidSummaryBox) {
                alreadyPaidSummaryBox.style.display = 'block';
                alreadyPaidSummaryBox.style.background = '#F8FAFC';
                alreadyPaidSummaryBox.style.setProperty('border-color', '#CBD5E1', 'important');
            }
            if (paidSummaryBadge) {
                paidSummaryBadge.textContent = 'FEE WAIVED (FREE)';
                paidSummaryBadge.style.background = '#475569';
                paidSummaryBadge.style.color = '#FFFFFF';
            }
            if (paidSummaryAmount) {
                paidSummaryAmount.textContent = '₹ 0.00';
                paidSummaryAmount.style.color = '#334155';
            }
            if (paidSummaryWords) {
                paidSummaryWords.style.display = 'none';
                paidSummaryWords.innerHTML = '';
            }
            if (paidSummaryNote) {
                paidSummaryNote.textContent = "This application's fee has been waived. No payment collection or invoice generation is required.";
            }
            if (paidSummaryActions) {
                paidSummaryActions.style.display = 'none';
                paidSummaryActions.innerHTML = '';
            }

            if (btnSubmitPayment) {
                btnSubmitPayment.disabled = true;
                btnSubmitPayment.innerHTML = '<i class="fas fa-ban"></i> Fee Waived (No Invoice)';
            }
            if (btnQuickFillBalance) btnQuickFillBalance.style.display = 'none';
            if (histBadge) {
                histBadge.textContent = 'Fee Waived';
                histBadge.className = 'badge bg-secondary text-white fw-bold';
            }
            if (histNote) {
                histNote.innerHTML = '<i class="fas fa-info-circle text-muted me-1"></i> Application fee was waived (Free). No invoice can be generated.';
            }
        } else {
            formGenerateInvoiceOnly.value = '0';
            if (amountInputSection) amountInputSection.style.display = 'block';
            amountInput.required = true;
            if (alreadyPaidSummaryBox) alreadyPaidSummaryBox.style.display = 'none';
            if (paidSummaryActions) {
                paidSummaryActions.style.display = 'none';
                paidSummaryActions.innerHTML = '';
            }
            if (btnSubmitPayment) {
                btnSubmitPayment.disabled = false;
                btnSubmitPayment.innerHTML = '<i class="fas fa-check-circle"></i> Save &amp; Issue Receipt';
            }
            if (btnQuickFillBalance) {
                btnQuickFillBalance.style.display = selectedItemPending > 0 ? 'inline-block' : 'none';
            }
        }
    }

    // An application whose fee (contract value) was never entered: ₹0 value, nothing paid, nothing
    // pending, and not marked Free. There is nothing to collect against until the fee is set.
    /* GST on top of the fee: SGST + CGST at each application's rates (default 9% + 9%, from the
       server). gstEdit keeps rates changed on this page until saved with the payment. */
    const gstEdit = {};
    const gstKey = d => d.application_type + '_' + d.application_id;
    const num = v => parseFloat(v) || 0;
    function gstRates(d) {
        return gstEdit[gstKey(d)] || { sgst: num(d.sgst_rate), cgst: num(d.cgst_rate) };
    }
    function gstSplit(d) {
        if (d.is_free || d.payment_status === 'free') return { sgst: 0, cgst: 0, gst: 0 };
        const fee = num(d.product_value), r = gstRates(d);
        const sgst = Math.round(fee * r.sgst) / 100, cgst = Math.round(fee * r.cgst) / 100; // as the invoices round
        return { sgst, cgst, gst: +(sgst + cgst).toFixed(2) };
    }
    function gstDue(d) { return Math.max(0, +(gstSplit(d).gst - num(d.gst_paid)).toFixed(2)); }
    function totalValue(d) { return +(num(d.product_value) + gstSplit(d).gst).toFixed(2); }
    function totalDue(d) { return +((parseFloat(d.pending_amount) || 0) + gstDue(d)).toFixed(2); }

    function isNoFee(d) {
        return !(d.is_free || d.payment_status === 'free')
            && (parseFloat(d.product_value) || 0) <= 0
            && (parseFloat(d.paid_amount) || 0) <= 0
            && (parseFloat(d.pending_amount) || 0) <= 0
            && (parseFloat(d.receipts_sum) || 0) <= 0;
    }
    function notifyNoFee(item) {
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const msg = '<b>' + esc(item.service_label) + '</b> • #' + esc(item.reference_number) + '<br>'
            + 'No fee (Contract Value) has been entered for this application yet, so there is nothing to collect against it.'
            + '<br><br>Open the application, enter the fee in its <b>Payment</b> step (or mark it <b>Free</b> if the fee is waived), then come back here.'
            + '<br><br>To record money without an application, use <b>General Deposit</b>.';
        showPayAlert('warning', 'Fee Not Set', msg);
    }
    // SweetAlert in place of the browser's plain alert() box
    function showPayAlert(icon, title, html) {
        if (typeof Swal === 'undefined') { GTMS.alert(title + '\n\n' + String(html).replace(/<br\s*\/?>/g, '\n').replace(/<[^>]+>/g, '')); return Promise.resolve(); }
        return Swal.fire({ icon: icon, title: title, html: '<div style="text-align:left;font-size:14px;line-height:1.6">' + html + '</div>', confirmButtonText: 'OK' });
    }

    // A Free (fee waived) application takes no receipt or invoice here: say so, and point to the
    // standalone Temp Proforma / Temp Tax invoices (they do not touch the ledger or reports)
    function notifyFreeApplication(item) {
        if (typeof Swal === 'undefined') return;
        const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const canTemp = @json(auth()->user()?->can('temp_bill.create') ?? false);
        Swal.fire({
            icon: 'info',
            title: 'Free Application (Fee Waived)',
            html: '<div style="text-align:left;font-size:14px;line-height:1.6">'
                + '<b>' + esc(item.service_label) + '</b> • #' + esc(item.reference_number) + '<br>'
                + 'The fee for this application was waived, so no payment receipt, Proforma or Tax Invoice can be generated here.'
                + (canTemp ? '<br><br>To give the customer a Proforma or Tax Invoice, create a <b>Temp Proforma</b> or <b>Temp Tax Invoice</b> '
                    + '(standalone: no effect on the ledger or reports). Mention “Fee waived – Free of cost” on it.' : '')
                + '</div>',
            showConfirmButton: canTemp,
            confirmButtonText: '<i class="fas fa-file-invoice me-1"></i> Temp Proforma',
            showDenyButton: canTemp,
            denyButtonText: '<i class="fas fa-file-invoice-dollar me-1"></i> Temp Tax Invoice',
            denyButtonColor: '#0f766e',
            showCancelButton: true,
            cancelButtonText: 'Close',
            focusCancel: true,
        }).then(r => {
            if (r.isConfirmed) window.open(@json(route('accounts.temp-proforma.create')), '_blank');
            else if (r.isDenied) window.open(@json(route('accounts.temp-tax.create')), '_blank');
        });
    }

    function renderGstBox(item, mode) {
        const box = document.getElementById('gst_toggle_box');
        if (!box) return;
        const sIn = document.getElementById('sgst_rate'), cIn = document.getElementById('cgst_rate');
        const show = item && num(item.product_value) > 0 && !['free', 'no_fee', 'generate_invoice'].includes(mode);
        box.style.display = show ? 'block' : 'none';
        sIn.disabled = cIn.disabled = !show; // not sent when hidden
        if (!show) return;
        const r = gstRates(item), g = gstSplit(item);
        if (document.activeElement !== sIn) sIn.value = +r.sgst.toFixed(2);
        if (document.activeElement !== cIn) cIn.value = +r.cgst.toFixed(2);
        const feePaid = num(item.paid_amount), gstPaid = num(item.gst_paid);
        document.getElementById('gst_fee_amt').textContent = '₹ ' + formatIndianNumber(num(item.product_value));
        document.getElementById('gst_sgst_amt').textContent = '₹ ' + formatIndianNumber(g.sgst);
        document.getElementById('gst_cgst_amt').textContent = '₹ ' + formatIndianNumber(g.cgst);
        document.getElementById('gst_total_amt').textContent = '₹ ' + formatIndianNumber(totalValue(item));
        document.getElementById('gst_received_lbl').textContent = 'Received (fee ₹ ' + formatIndianNumber(feePaid) + ' + GST ₹ ' + formatIndianNumber(gstPaid) + ')';
        document.getElementById('gst_received_amt').textContent = '₹ ' + formatIndianNumber(feePaid + gstPaid);
        document.getElementById('gst_balance_amt').textContent = '₹ ' + formatIndianNumber(totalDue(item));
        const tooLow = g.gst + 0.004 < gstPaid;
        sIn.classList.toggle('is-invalid', tooLow); cIn.classList.toggle('is-invalid', tooLow);
        document.getElementById('gst_note').innerHTML = tooLow
            ? `<span class="text-danger fw-semibold">GST ₹ ${formatIndianNumber(gstPaid)} is already received: SGST + CGST cannot be less than that.</span>`
            : 'A payment goes to the fee first, the rest to GST.';
    }

    function selectApplication(item, notify) {
        formAppType.value   = item.application_type;
        formAppId.value     = item.application_id;
        selectedItemPending = totalDue(item);

        let mode = 'normal';
        if (item.is_free || item.payment_status === 'free') {
            mode = 'free';
        } else if (isNoFee(item)) {
            mode = 'no_fee';
        } else if (item.can_generate_paid_invoice) {
            mode = 'generate_invoice';
        } else if (item.already_invoiced && gstDue(item) <= 0) {
            mode = 'already_invoiced'; // fee fully receipted: GST may still be collected here
        }
        renderGstBox(item, mode);
        selectedItem = item;
        selectedMode = mode;
        if (mode === 'free' && notify) notifyFreeApplication(item);
        if (mode === 'no_fee' && notify) notifyNoFee(item);
        selectedUnreceiptedPaid = parseFloat(item.unreceipted_paid) || 0;

        dispService.textContent    = item.service_label;
        dispRef.textContent        = item.service_label + ' • #' + item.reference_number;
        dispConcession.textContent = item.concession_info || 'Quarry Area';
        dispValue.textContent      = '₹ ' + formatIndianNumber(totalValue(item));
        dispPending.textContent    = '₹ ' + formatIndianNumber(totalDue(item));
        dispStatus.textContent     = item.status_text || (totalDue(item) > 0 ? (item.pending_amount > 0 ? 'Pending' : 'GST Due') : 'Settled');

        // Pre-fill amount only for normal pending/partial mode
        if (mode === 'normal' && selectedItemPending > 0) {
            amountInput.value = selectedItemPending.toFixed(2);
        } else {
            amountInput.value = '';
        }

        // Bind Application Payment & Installment History Panel
        const histWrapper = document.getElementById('app_installment_history_wrapper');
        const histTitle   = document.getElementById('hist_app_title');
        const histAgreed  = document.getElementById('hist_val_agreed');
        const histPaid    = document.getElementById('hist_val_paid');
        const histBalance = document.getElementById('hist_val_balance');
        const histBadge   = document.getElementById('hist_installment_badge');
        const histNoRec   = document.getElementById('hist_no_receipts_msg');
        const histTableBox= document.getElementById('hist_table_container');
        const histTbody   = document.getElementById('hist_tbody');
        const quickBalLbl = document.getElementById('quick_balance_label');
        const histNote    = document.getElementById('hist_footer_action_note');

        if (histWrapper) {
            histWrapper.style.display = 'block';
            histTitle.textContent = (item.service_label || 'Application') + ' • #' + (item.reference_number || '');
            histAgreed.textContent = '₹ ' + formatIndianNumber(totalValue(item)) + (gstSplit(item).gst > 0 ? ' (fee ₹ ' + formatIndianNumber(item.product_value) + ' + GST ₹ ' + formatIndianNumber(gstSplit(item).gst) + ')' : '');
            histPaid.textContent = '₹ ' + formatIndianNumber(num(item.paid_amount) + num(item.gst_paid));
            histBalance.textContent = '₹ ' + formatIndianNumber(totalDue(item)) + (gstDue(item) > 0 ? ' (incl. GST ₹ ' + formatIndianNumber(gstDue(item)) + ')' : '');
            if (quickBalLbl) quickBalLbl.textContent = '₹ ' + formatIndianNumber(totalDue(item));

            const historyList = item.receipts_history || [];
            if (historyList.length > 0) {
                if (histNoRec) histNoRec.style.display = 'none';
                if (histTableBox) histTableBox.style.display = 'block';
                if (histTbody) {
                    histTbody.innerHTML = '';
                    historyList.forEach(r => {
                        const htr = document.createElement('tr');
                        htr.innerHTML = `
                            <td class="ps-3 py-2 fw-bold text-dark">
                                <span class="badge bg-light text-dark border">${escapeHtml(r.installment_label)}</span>
                            </td>
                            <td>${escapeHtml(r.formatted_date || '-')}</td>
                            <td>
                                <a href="${r.view_url}" target="_blank" class="fw-bold text-primary text-decoration-none">
                                    <i class="fas fa-receipt me-1"></i>${escapeHtml(r.receipt_number)}
                                </a>
                            </td>
                            <td>
                                <span class="badge bg-light text-primary border" style="font-size:0.72rem;">${escapeHtml(r.payment_mode)}</span>
                                ${r.reference_number ? `<br><small class="text-muted font-monospace" style="font-size:0.68rem;">Ref: ${escapeHtml(r.reference_number)}</small>` : ''}
                            </td>
                            <td class="text-end fw-bold text-success tabular-nums">
                                ₹ ${formatIndianNumber(r.amount_paid)}
                            </td>
                            <td class="text-end tabular-nums ${r.balance_due > 0 ? 'text-danger fw-semibold' : 'text-success fw-bold'}">
                                ${r.balance_due > 0 ? '₹ ' + formatIndianNumber(r.balance_due) : '<span class="badge bg-success-subtle text-success">Settled</span>'}
                            </td>
                            <td class="text-center pe-3">
                                <div class="btn-group btn-group-sm">
                                    <a href="${r.view_url}" target="_blank" class="btn btn-outline-secondary py-0 px-2" style="font-size: 0.72rem; height: 24px;" title="View Voucher Overview">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="${r.print_url}" target="_blank" class="btn btn-outline-primary py-0 px-2" style="font-size: 0.72rem; height: 24px;" title="Print Official Voucher">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </div>
                            </td>
                        `;
                        histTbody.appendChild(htr);
                    });
                }

                const nextInstallment = historyList.length + 1;
                if (histBadge) {
                    histBadge.textContent = 'Collecting Installment #' + nextInstallment;
                    histBadge.className = 'badge bg-primary text-white fw-bold';
                }
                if (histNote) {
                    histNote.innerHTML = `<i class="fas fa-info-circle text-primary me-1"></i> Currently collecting <strong>Installment #${nextInstallment}</strong> for this application. Total previously collected: <strong>₹ ${formatIndianNumber(item.paid_amount || 0)}</strong> across <strong>${historyList.length}</strong> voucher(s).`;
                }
            } else {
                if (histNoRec) histNoRec.style.display = 'block';
                if (histTableBox) histTableBox.style.display = 'none';
                if (histTbody) histTbody.innerHTML = '';
                if (histBadge) {
                    histBadge.textContent = 'Installment #1 (Initial Advance)';
                    histBadge.className = 'badge bg-success-subtle text-success border border-success-subtle fw-bold';
                }
                if (histNote) {
                    histNote.innerHTML = `<i class="fas fa-star text-warning me-1"></i> Recording initial advance payment (<strong>Installment #1</strong>) towards agreed statutory fee of <strong>₹ ${formatIndianNumber(item.product_value || 0)}</strong>.`;
                }
            }
        }

        applyPaymentModeUI(mode, item);
        updatePresetPillsState();
        recalculateBalance();

        // Update row highlights & radio
        document.querySelectorAll('#dues_cards_container tr').forEach(r => {
            r.classList.remove('selected');
            const radio = r.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });

        const activeRow = document.getElementById(`card_${item.application_type}_${item.application_id}`);
        if (activeRow) {
            activeRow.classList.add('selected');
            const radio = activeRow.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
        }
    }

    // SGST / CGST %: the dues, amount and status follow at once (saved with the payment)
    ['sgst_rate', 'cgst_rate'].forEach(id => document.getElementById(id)?.addEventListener('input', function () {
        if (!selectedItem) return;
        const clamp = v => Math.min(50, Math.max(0, num(v)));
        gstEdit[gstKey(selectedItem)] = {
            sgst: clamp(document.getElementById('sgst_rate').value),
            cgst: clamp(document.getElementById('cgst_rate').value),
        };
        const item = selectedItem;
        renderCards();
        selectApplication(item, false);
    }));

    /* ── 9. General Advance Mode ───────────────────────────────── */
    btnGeneralAdvance.addEventListener('click', setGeneralAdvance);

    function setGeneralAdvance() {
        formAppType.value       = 'general';
        formAppId.value         = '';
        selectedItemPending     = 0;
        selectedItem            = null;
        selectedMode            = 'normal';
        renderGstBox(null, 'normal');
        selectedUnreceiptedPaid = 0;

        dispService.textContent    = 'General Advance';
        dispRef.textContent        = 'General deposit';
        dispConcession.textContent = 'Unassigned';
        dispValue.textContent      = '₹ 0.00';
        dispPending.textContent    = '—';
        dispStatus.textContent     = 'General';

        const histWrapper = document.getElementById('app_installment_history_wrapper');
        if (histWrapper) histWrapper.style.display = 'none';

        document.querySelectorAll('#dues_cards_container tr').forEach(r => {
            r.classList.remove('selected');
            const radio = r.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        });

        applyPaymentModeUI('normal', null);
        updatePresetPillsState();
        recalculateBalance();
    }

    // Quick fill remaining balance button handler
    if (btnQuickFillBalance) {
        btnQuickFillBalance.addEventListener('click', function () {
            if (selectedItemPending > 0 && selectedMode === 'normal') {
                amountInput.value = selectedItemPending.toFixed(2);
                recalculateBalance();
            }
        });
    }

    /* ── 10. Quick Preset Pills ────────────────────────────────── */
    function updatePresetPillsState() {
        const hasPending = selectedItemPending > 0;
        document.querySelectorAll('.preset-chip[data-pct]').forEach(btn => {
            if (hasPending) {
                btn.classList.remove('disabled');
            } else {
                btn.classList.add('disabled');
            }
        });
    }

    document.querySelectorAll('.preset-chip[data-pct]').forEach(btn => {
        btn.addEventListener('click', function () {
            if (selectedItemPending <= 0) return;
            const pct = parseInt(this.dataset.pct) / 100;
            const computedVal = +(selectedItemPending * pct).toFixed(2);
            amountInput.value = computedVal;
            recalculateBalance();
        });
    });

    document.getElementById('btn_preset_clear').addEventListener('click', function () {
        amountInput.value = '';
        recalculateBalance();
    });

    /* ── 11. Narration Suggestions Tags ────────────────────────── */
    document.querySelectorAll('.narration-tag').forEach(tag => {
        tag.addEventListener('click', function () {
            const notesEl = document.getElementById('notes');
            const snippet = this.getAttribute('data-text');
            if (notesEl.value.trim().length > 0) {
                notesEl.value += '; ' + snippet;
            } else {
                notesEl.value = snippet;
            }
        });
    });

    /* ── 12. Amount & Balance Real-Time Recalculation ──────────── */
    amountInput.addEventListener('input', recalculateBalance);

    function recalculateBalance() {
        const val = parseFloat(amountInput.value) || 0;
        const hasCustomer = Boolean(formCustomerId.value);
        const invoiceOnly = selectedMode === 'generate_invoice';
        const reviewAmount = invoiceOnly ? selectedUnreceiptedPaid : val;
        document.getElementById('payment_review_customer').textContent = hasCustomer ? selectedCustomerName : '—';
        document.getElementById('payment_review_target').textContent = hasCustomer ? dispRef.textContent : '—';
        document.getElementById('payment_review_amount_label').textContent = invoiceOnly ? 'Invoice amount (already paid)' : 'Amount to record';
        document.getElementById('payment_review_amount').textContent = hasCustomer && reviewAmount > 0
            ? '₹ ' + formatIndianNumber(reviewAmount)
            : '—';

        if (selectedMode === 'generate_invoice') {
            calcRemaining.innerHTML = '<span class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i> ₹ 0.00 (Already Full Paid)</span>';
            return;
        }
        if (selectedMode === 'already_invoiced') {
            calcRemaining.innerHTML = '<span class="text-success fw-bold"><i class="fas fa-check-double me-1"></i> ₹ 0.00 (Settled &amp; Invoiced)</span>';
            return;
        }
        if (selectedMode === 'free') {
            calcRemaining.innerHTML = '<span class="text-muted fw-semibold">₹ 0.00 (Fee Waived)</span>';
            return;
        }

        // Indian words preview
        if (val <= 0) {
            calcWords.innerHTML = '<span style="color: #94A3B8; font-weight: normal; font-style: normal;">Enter amount above to preview in words…</span>';
        } else {
            calcWords.innerHTML = '<strong style="color: #1E3A8A;"><i class="fas fa-shield-alt me-1 text-success"></i> In Words:</strong> ' + convertNumberToWords(val);
        }

        // Remaining balance preview
        if (selectedItemPending > 0) {
            const rem = selectedItemPending - val;
            if (rem <= 0) {
                calcRemaining.innerHTML = '<span class="text-success fw-bold"><i class="fas fa-check-circle me-1"></i> ₹ 0.00 (Full Settlement)</span>';
            } else {
                calcRemaining.innerHTML = `<span class="text-danger fw-bold">₹ ${formatIndianNumber(rem)}</span>`;
            }
        } else {
            calcRemaining.textContent = selectedItem ? '₹ 0.00' : '—';
        }
    }

    /* ── 13. Payment Mode Pills & Dynamic Field Visibility ─────── */
    const modePills = document.querySelectorAll('.mode-pill-btn');
    modePills.forEach(pill => {
        pill.addEventListener('click', function () {
            const mode = this.getAttribute('data-mode');
            paymentModeSelect.value = mode;
            handlePaymentModeChange();
        });
    });

    function handlePaymentModeChange() {
        const mode = paymentModeSelect.value;

        // Sync active pill visual
        modePills.forEach(p => {
            const active = p.getAttribute('data-mode') === mode;
            p.classList.toggle('active', active);
            p.setAttribute('aria-pressed', String(active));
        });

        if (mode === 'Cash') {
            bankNameCol.style.display = 'none';
            refNumCol.style.display   = 'none';
            bankNameInput.disabled    = true;
            refNumInput.disabled      = true;
            bankNameInput.value       = '';
            refNumInput.value         = '';
            if (remittanceBankSection) {
                remittanceBankSection.style.display = 'none';
                remittanceBankSection.querySelectorAll('input[name="bank_account_id"]').forEach(el => { el.disabled = true; });
            }
            if (cashNotice) cashNotice.style.display = 'block';
        } else if (mode === 'UPI/GPay') {
            bankNameCol.style.display = 'none';
            refNumCol.style.display   = 'block';
            refNumCol.className       = 'col-md-5 col-sm-12';
            bankNameInput.disabled    = true;
            refNumInput.disabled      = false;
            refNumInput.placeholder   = 'e.g. UPI Ref / Google Pay ID';
            if (remittanceBankSection) {
                remittanceBankSection.style.display = 'block';
                remittanceBankSection.querySelectorAll('input[name="bank_account_id"]').forEach(el => { el.disabled = false; });
            }
            if (cashNotice) cashNotice.style.display = 'none';
        } else {
            bankNameCol.style.display = 'block';
            refNumCol.style.display   = 'block';
            bankNameCol.className     = 'col-md-2 col-sm-6';
            refNumCol.className       = 'col-md-3 col-sm-6';
            bankNameInput.disabled    = false;
            refNumInput.disabled      = false;
            bankNameInput.placeholder = 'e.g. SBI, HDFC';
            refNumInput.placeholder   = 'e.g. UTR20260929001';
            if (remittanceBankSection) {
                remittanceBankSection.style.display = 'block';
                remittanceBankSection.querySelectorAll('input[name="bank_account_id"]').forEach(el => { el.disabled = false; });
            }
            if (cashNotice) cashNotice.style.display = 'none';
        }
    }

    paymentModeSelect.addEventListener('change', handlePaymentModeChange);
    handlePaymentModeChange();

    /* ── 14. Confirmation Modal & Submit ────────────────────────── */
    document.getElementById('btn_submit_payment').addEventListener('click', function () {
        if (selectedMode === 'free') {
            if (selectedItem) notifyFreeApplication(selectedItem);
            return;
        }
        if (selectedMode === 'already_invoiced') {
            return;
        }
        if (selectedMode === 'no_fee') {
            if (selectedItem) notifyNoFee(selectedItem);
            return;
        }
        if (!formCustomerId.value) {
            showPayAlert('warning', 'Select a client', 'Please select a quarry client first from the search box.');
            return;
        }

        const isInvoiceOnly = (selectedMode === 'generate_invoice');
        const amount = isInvoiceOnly ? selectedUnreceiptedPaid : (parseFloat(amountInput.value) || 0);

        if (amount <= 0) {
            if (isInvoiceOnly) {
                showPayAlert('info', 'Nothing to invoice', 'No unreceipted paid balance is available to invoice for this application.');
            } else {
                showPayAlert('warning', 'Enter the amount', 'Please enter a valid payment collection amount (greater than ₹ 0).')
                    .then(() => amountInput.focus());
            }
            return;
        }

        const modalTitleEl   = document.getElementById('confirmModalLabel');
        const modalAmtLblEl  = document.getElementById('modal_conf_amount_label');
        const modalInfoEl    = document.getElementById('modal_conf_info_text');
        const executeBtnEl   = document.getElementById('btn_execute_submit');

        if (isInvoiceOnly) {
            if (modalTitleEl) modalTitleEl.innerHTML = '<i class="fas fa-file-invoice-dollar me-2 text-warning"></i> Confirm Receipt &amp; Invoice Generation';
            if (modalAmtLblEl) modalAmtLblEl.textContent = 'Invoice Amount (Already Paid)';
            if (modalInfoEl) modalInfoEl.textContent = 'Full payment is already recorded on this application. This action generates the official Receipt & Invoice without adding duplicate payment to the ledger.';
            if (executeBtnEl) executeBtnEl.innerHTML = '<i class="fas fa-file-invoice-dollar me-1"></i> Confirm &amp; Generate Invoice';
        } else {
            if (modalTitleEl) modalTitleEl.innerHTML = '<i class="fas fa-shield-alt me-2 text-warning"></i> Confirm Payment Collection';
            if (modalAmtLblEl) modalAmtLblEl.textContent = 'Amount Received';
            if (modalInfoEl) modalInfoEl.textContent = 'This transaction atomically updates the statutory application ledger and generates a certified sequential money receipt voucher.';
            if (executeBtnEl) executeBtnEl.innerHTML = '<i class="fas fa-check-circle me-1"></i> Confirm &amp; Issue Receipt';
        }

        document.getElementById('modal_conf_client').textContent = selectedCustomerName || 'Client';
        document.getElementById('modal_conf_app').textContent    = dispRef.textContent;
        document.getElementById('modal_conf_amount').firstChild.textContent = '₹ ' + formatIndianNumber(amount);
        // how this payment is split: the fee first, the rest to GST
        const splitEl = document.getElementById('modal_conf_split');
        if (splitEl) {
            let splitTxt = '';
            if (selectedItem && selectedMode === 'normal' && gstSplit(selectedItem).gst > 0) {
                const feePart = Math.min(amount, num(selectedItem.pending_amount));
                splitTxt = 'Fee ₹ ' + formatIndianNumber(feePart) + ' + GST ₹ ' + formatIndianNumber(+(amount - feePart).toFixed(2));
            }
            splitEl.textContent = splitTxt;
        }
        document.getElementById('modal_conf_words').textContent  = convertNumberToWords(amount);
        document.getElementById('modal_conf_mode').textContent   = paymentModeSelect.value;
        document.getElementById('modal_conf_date').textContent   = document.getElementById('transaction_date').value;

        const refVal = document.getElementById('reference_number').value.trim();
        const bankVal = document.getElementById('bank_name').value.trim();
        if (refVal || bankVal) {
            document.getElementById('modal_conf_ref').textContent = (bankVal ? bankVal + ' • ' : '') + (refVal || 'N/A');
            document.getElementById('modal_conf_ref_row').style.display = '';
        } else {
            document.getElementById('modal_conf_ref_row').style.display = 'none';
        }

        const modal = new bootstrap.Modal(document.getElementById('confirmPaymentModal'));
        modal.show();
    });

    document.getElementById('btn_execute_submit').addEventListener('click', function () {
        this.disabled = true;
        this.innerHTML = (selectedMode === 'generate_invoice')
            ? '<span class="spinner-border spinner-border-sm me-1"></span> Generating Invoice…'
            : '<span class="spinner-border spinner-border-sm me-1"></span> Recording Payment…';

        const autoPrint = document.getElementById('check_auto_print').checked;
        if (autoPrint) {
            sessionStorage.setItem('gtms_auto_print_receipt', '1');
        }

        document.getElementById('paymentForm').submit();
    });

    /* ── 15. Keyboard Shortcuts ────────────────────────────────── */
    document.addEventListener('keydown', function (e) {
        if (e.ctrlKey && e.key === 'Enter') {
            e.preventDefault();
            if (btnSubmitPayment && !btnSubmitPayment.disabled) {
                btnSubmitPayment.click();
            }
        }
        if (e.key === 'Escape') {
            setGeneralAdvance();
        }
    });

    /* ── 16. Auto-Open Receipt Print on Redirect ─────────────── */
    if (sessionStorage.getItem('gtms_auto_print_receipt') === '1') {
        sessionStorage.removeItem('gtms_auto_print_receipt');
        @if(session('receipt_id'))
            window.open('{{ url("accounts/receipts") }}/{{ session("receipt_id") }}/print', '_blank');
        @endif
    }

    /* ── 17. Number Formatting & Indian Currency Helpers ──────── */
    function formatIndianNumber(x) {
        x = Number(x).toFixed(2).toString();
        const afterPoint = x.indexOf('.') > 0 ? x.substring(x.indexOf('.')) : '';
        let beforePoint = Math.floor(parseFloat(x)).toString();
        const lastThree = beforePoint.substring(beforePoint.length - 3);
        const otherNumbers = beforePoint.substring(0, beforePoint.length - 3);
        if (otherNumbers !== '') {
            beforePoint = otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ",") + "," + lastThree;
        } else {
            beforePoint = lastThree;
        }
        return beforePoint + afterPoint;
    }

    function convertNumberToWords(amount) {
        amount = Math.round(amount * 100) / 100;
        const words = [
            '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
            'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'
        ];
        const tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        function underThousand(n) {
            let str = '';
            if (n >= 100) {
                str += words[Math.floor(n / 100)] + ' Hundred ';
                n %= 100;
            }
            if (n > 0) {
                if (str !== '') str += 'and ';
                if (n < 20) {
                    str += words[n] + ' ';
                } else {
                    str += tens[Math.floor(n / 10)] + ' ';
                    if (n % 10 > 0) str += words[n % 10] + ' ';
                }
            }
            return str.trim();
        }

        const num = Math.floor(amount);
        const decimal = Math.round((amount - num) * 100);

        if (num === 0 && decimal === 0) return 'Rupees Zero Only';

        const crore = Math.floor(num / 10000000);
        let rem = num % 10000000;
        const lakh = Math.floor(rem / 100000);
        rem %= 100000;
        const thousand = Math.floor(rem / 1000);
        rem %= 1000;
        const hundredAndBelow = rem;

        let out = '';
        if (crore > 0) out += underThousand(crore) + ' Crore ';
        if (lakh > 0) out += underThousand(lakh) + ' Lakh ';
        if (thousand > 0) out += underThousand(thousand) + ' Thousand ';
        if (hundredAndBelow > 0) out += underThousand(hundredAndBelow) + ' ';

        out = 'Rupees ' + out.trim();
        if (decimal > 0) {
            out += ' and ' + underThousand(decimal) + ' Paise';
        }
        return out + ' Only';
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    /* ── 18. Initial Trigger if customer is preselected ────────── */
    if ($('#customer_selector').val()) {
        handleCustomerSelection($('#customer_selector').val());
    }
    if (amountInput.value) {
        recalculateBalance();
    }
});
</script>
@endpush
