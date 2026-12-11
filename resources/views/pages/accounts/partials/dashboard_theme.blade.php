@include('pages.accounts.partials.dashboard_canvas')

<style>
    .accounts-dashboard {
        --accounts-control-height: 44px;
        --accounts-control-radius: 9px;
        --accounts-blue: 37 99 235;
    }
    .accounts-dashboard .accounts-heading {
        background: transparent;
        padding-inline: 0;
        box-shadow: none;
    }
    .accounts-dashboard .accounts-heading .breadcrumb {
        display: inline-flex;
        flex-wrap: wrap;
        padding: .24rem .65rem !important;
        border: 1px solid #fde68a;
        border-radius: 999px;
        background: #fef3c7;
        font-size: .75rem;
        font-weight: 650;
    }
    .accounts-dashboard .accounts-heading .breadcrumb :is(a, .active),
    .accounts-dashboard .accounts-heading .breadcrumb-item::before { color: #92400e !important; }
    .accounts-dashboard .accounts-heading .breadcrumb a:hover { text-decoration: underline !important; }
    .accounts-dashboard .accounts-heading h4 {
        color: var(--navy-950) !important;
        font-family: 'Sora', sans-serif;
        font-size: clamp(1.25rem, 1.05rem + .7vw, 1.8rem);
        letter-spacing: -.025em;
        line-height: 1.3;
    }
    .accounts-dashboard .accounts-heading h4 > i {
        display: inline-grid;
        place-items: center;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        color: #fff !important;
        background: linear-gradient(135deg, #2563eb, #60a5fa);
        box-shadow: 0 7px 14px -7px rgba(37, 99, 235, .65);
        font-size: .95rem;
    }
    .accounts-dashboard .accounts-heading .btn { border-radius: 999px; }
    .accounts-dashboard .accounts-heading > .d-flex { flex-wrap: wrap; }

    .accounts-dashboard :is(.card, .ei-card, .voucher-card) {
        border: 1px solid var(--accounts-edge) !important;
        border-radius: 16px !important;
        background: var(--accounts-surface) !important;
        box-shadow: var(--accounts-shadow) !important;
    }
    .accounts-dashboard :is(.card-header, .ei-card-header, .voucher-header) {
        background:
            linear-gradient(90deg, rgb(var(--accounts-blue) / .85), rgb(var(--accounts-blue) / .12)) left top / 5rem 3px no-repeat,
            linear-gradient(110deg, rgb(var(--accounts-blue) / .055), transparent 72%) !important;
        border-color: var(--ink-100) !important;
        border-radius: 15px 15px 0 0;
        color: var(--navy-950);
        gap: .55rem;
        flex-wrap: wrap;
    }
    .accounts-dashboard :is(.card-kpi, .kpi-card) {
        --metric-tone: 37 99 235;
        background:
            linear-gradient(90deg, rgb(var(--metric-tone)), rgb(var(--metric-tone) / .2)) left top / 32% 3px no-repeat,
            radial-gradient(120% 95% at 100% 0%, rgb(var(--metric-tone) / .16), transparent 55%),
            var(--accounts-surface) !important;
        overflow: hidden;
        transition: box-shadow .2s ease, transform .2s ease, border-color .2s ease;
    }
    .accounts-dashboard .accounts-tone-green { --metric-tone: 22 163 74; }
    .accounts-dashboard .accounts-tone-violet { --metric-tone: 124 58 237; }
    .accounts-dashboard .accounts-tone-red { --metric-tone: 220 38 38; }
    .accounts-dashboard :is(.card-kpi, .kpi-card):hover {
        transform: translateY(-3px);
        border-color: rgb(var(--metric-tone) / .3) !important;
        box-shadow: 0 13px 28px -14px rgb(var(--metric-tone) / .42) !important;
    }
    .accounts-dashboard :is(.card-kpi, .kpi-card) .card-body {
        padding: 1rem 1.15rem !important;
        gap: .65rem;
    }
    .accounts-dashboard :is(.card-kpi, .kpi-card) :is(.text-white, .text-white-50) { color: var(--ink-500) !important; }
    .accounts-dashboard :is(.card-kpi, .kpi-card) .financial-number {
        color: var(--navy-950) !important;
        font-size: clamp(1rem, .78rem + .55vw, 1.45rem) !important;
        overflow-wrap: anywhere;
    }
    .accounts-dashboard :is(.card-kpi, .kpi-card) .rounded-circle:has(> i) {
        display: grid !important;
        place-items: center;
        flex: 0 0 42px;
        width: 42px !important;
        height: 42px !important;
        margin-inline-start: .4rem;
        padding: 0 !important;
        border-radius: 12px !important;
        background: linear-gradient(135deg, rgb(var(--metric-tone)), rgb(var(--metric-tone) / .7)) !important;
        box-shadow: 0 8px 15px -7px rgb(var(--metric-tone) / .65);
    }
    .accounts-dashboard :is(.card-kpi, .kpi-card) .rounded-circle > i {
        font-size: 1.05rem !important;
        color: #fff !important;
    }

    .accounts-dashboard .accounts-filters {
        background: linear-gradient(140deg, rgb(var(--accounts-blue) / .07), transparent 60%), var(--accounts-surface) !important;
    }
    .accounts-dashboard form :is(.form-label, .form-label-fintech) {
        margin-bottom: .35rem !important;
        font-size: .8rem !important;
        line-height: 1.35;
        color: var(--navy-950) !important;
        letter-spacing: 0;
        text-transform: none;
    }
    .accounts-dashboard form .form-label-fintech {
        justify-content: flex-start;
        gap: .35rem;
    }
    .accounts-dashboard form .form-label-fintech > :is(.badge, .text-muted) {
        margin-inline-start: auto;
    }
    .accounts-dashboard form :is(.form-control, .form-select, .form-control-fintech, .form-select-fintech, .select2-selection--single):not(textarea) {
        height: var(--accounts-control-height) !important;
        min-width: 0;
    }
    .accounts-dashboard form :is(.form-control, .form-select, .form-control-fintech, .form-select-fintech, .select2-selection--single) {
        padding: .55rem .75rem !important;
        color: var(--navy-950) !important;
        border: 1px solid var(--ink-100) !important;
        border-radius: var(--accounts-control-radius) !important;
        background-color: var(--paper-raised) !important;
        transition: border-color .18s ease, box-shadow .18s ease;
    }
    .accounts-dashboard form :is(.form-select, .form-select-fintech, .select2-selection--single) {
        padding-inline-end: 2rem !important;
    }
    .accounts-dashboard form .select2-selection--single {
        display: flex !important;
        align-items: center !important;
    }
    .accounts-dashboard form .select2-selection__rendered {
        width: 100%;
        height: auto !important;
        min-height: 0 !important;
        padding: 0 !important;
        color: var(--navy-950) !important;
        line-height: 1.45 !important;
    }
    .accounts-dashboard form .select2-selection__arrow {
        top: 50% !important;
        right: .65rem !important;
        height: 1rem !important;
        transform: translateY(-50%);
    }
    .accounts-dashboard form :is(.form-control, .form-select, .form-control-fintech, .form-select-fintech, .select2-selection--single):hover {
        border-color: #93c5fd !important;
    }
    .accounts-dashboard form :is(.form-control, .form-select, .form-control-fintech, .form-select-fintech):focus,
    .accounts-dashboard form .select2-container:is(.select2-container--focus, .select2-container--open) .select2-selection--single {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, .15) !important;
    }
    .accounts-dashboard form .is-invalid { border-color: var(--bs-form-invalid-border-color, #dc3545) !important; }
    .accounts-dashboard form .input-group-text {
        min-height: var(--accounts-control-height);
        background: var(--accounts-row) !important;
        border-color: var(--ink-100) !important;
    }
    .accounts-dashboard form .input-group > .input-group-text:first-child { border-radius: 9px 0 0 9px; }
    .accounts-dashboard form .input-group > .input-group-text + .form-control { border-radius: 0 9px 9px 0 !important; }
    .accounts-dashboard .accounts-filters form .btn { min-height: var(--accounts-control-height); }

    .accounts-dashboard :is(.table-responsive > table, .table-voucher) thead th {
        background-color: rgb(var(--accounts-blue) / .065) !important;
        border-color: var(--ink-100);
    }
    .accounts-dashboard :is(.table-responsive > table, .table-voucher) tbody td {
        border-color: var(--ink-100);
        padding-block: .65rem;
        transition: background-color .18s ease;
    }
    .accounts-dashboard :is(.table-responsive > table, .table-voucher) tbody tr:is(:hover, :focus-within) > td {
        --bs-table-hover-bg: var(--accounts-row-hover);
        background-color: var(--accounts-row-hover);
    }
    .accounts-dashboard :is(.table-responsive > table, .table-voucher) tbody tr:is(:hover, :focus-within) > td:first-child:not([colspan]) {
        box-shadow: inset 3px 0 #3b82f6;
    }
    .accounts-dashboard .account-mobile-card {
        background: var(--accounts-row);
        border: 1px solid var(--ink-100);
        border-radius: 12px;
    }
    .accounts-dashboard :is(.btn, .nav-pills .nav-link, .ei-switch a, .tab-filter-btn) {
        transition: border-color .18s ease, background-color .18s ease, box-shadow .18s ease, transform .18s ease;
    }
    .accounts-dashboard :is(.btn, .nav-pills .nav-link, .ei-switch a, .tab-filter-btn):hover:not(:disabled, .disabled) {
        transform: translateY(-1px);
        box-shadow: 0 6px 14px -8px rgba(30, 64, 175, .35);
    }
    .accounts-dashboard :is(.btn, .nav-pills .nav-link, .ei-switch a, .tab-filter-btn):focus-visible {
        outline: 2px solid #3b82f6;
        outline-offset: 2px;
    }
    .accounts-dashboard :is(.btn-navy, .accounts-filters [type="submit"], .btn-issue-receipt) {
        background: linear-gradient(135deg, #2563eb, #1e40af);
        border-color: #1d4ed8;
        color: #fff;
    }
    .accounts-dashboard .nav-pills .nav-link {
        background: var(--accounts-surface);
        border: 1px solid var(--ink-100);
        border-radius: 999px;
        color: var(--navy-950);
    }
    .accounts-dashboard .nav-pills .nav-link.active {
        background: linear-gradient(135deg, #2563eb, #1e40af);
        border-color: #1d4ed8;
        color: #fff;
    }

    .accounts-dashboard .voucher-banner {
        background: linear-gradient(120deg, #0f1e4d, #1e40af 72%, #2956b2);
    }
    .accounts-dashboard :is(.voucher-header, .voucher-body, .ei-item-body) {
        padding-inline: clamp(1rem, 2.1vw, 1.65rem);
    }
    .accounts-dashboard .voucher-header,
    .accounts-dashboard .voucher-section-divider { border-color: var(--ink-100); }
    .accounts-dashboard .hero-amount-group { border-radius: 12px; }
    .accounts-dashboard .hero-amount-input { min-width: 0; }
    .accounts-dashboard .hero-amount-group:focus-within { border-color: #3b82f6; }
    .accounts-dashboard .ei-item,
    .accounts-dashboard :is(.ei-summary, .ei-doc-pane, .ei-only) {
        background-color: var(--accounts-row);
        border-color: var(--ink-100);
        border-radius: 12px;
    }
    .accounts-dashboard .ei-item:is(:hover, :focus-within) {
        border-color: #93c5fd;
        background-color: var(--accounts-row-hover);
    }
    .accounts-dashboard form .ei-money > input { padding-inline-start: 1.8rem !important; }
    .accounts-dashboard .ei-actionbar {
        margin-inline: 0;
        border: 1px solid var(--ink-100);
        border-radius: 12px 12px 0 0;
        background: var(--paper-raised);
        box-shadow: var(--accounts-shadow);
    }

    @media (max-width: 575.98px) {
        .accounts-dashboard :is(.card-header, .ei-card-header, .ei-actionbar) { padding-inline: 1rem !important; }
    }
    @media (prefers-reduced-motion: reduce) {
        .accounts-dashboard :is(.card-kpi, .kpi-card, .btn, .nav-pills .nav-link, .ei-switch a, .tab-filter-btn) {
            transition: none !important;
        }
        .accounts-dashboard :is(.card-kpi, .kpi-card, .btn, .nav-pills .nav-link, .ei-switch a, .tab-filter-btn):hover {
            transform: none !important;
        }
    }
</style>
