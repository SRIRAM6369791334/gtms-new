<style>
    .ledger-page .ledger-layout {
        --ledger-gap: clamp(.85rem, 1.8vw, 1.3rem);
        container-type: inline-size;
        padding-inline: clamp(.85rem, 2vw, 1.5rem);
    }
    .ledger-page.accounts-dashboard .accounts-heading {
        gap: .8rem;
        margin: 0 0 var(--ledger-gap) !important;
        padding: clamp(.9rem, 2vw, 1.35rem);
        border: 1px solid var(--accounts-edge);
        border-radius: 16px;
        background: var(--proforma-gradient), var(--accounts-surface);
    }
    .ledger-page .accounts-heading > div { flex: 1 1 22rem; min-width: 0; width: auto; margin: 0 !important; padding: 0; }
    .ledger-page .accounts-heading h4 { display: flex; align-items: center; gap: .65rem; }
    .ledger-page .accounts-heading h4 > i { margin-inline-end: 0 !important; }
    .ledger-page .welcome-text > span { display: block; margin-top: .4rem; }
    .ledger-page .ledger-actions { flex-wrap: wrap; gap: .55rem !important; }
    .ledger-page .accounts-heading .ledger-actions .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 42px;
        border-radius: 9px;
    }
    .ledger-page .ledger-metrics {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: var(--ledger-gap);
        margin: 0 0 var(--ledger-gap) !important;
    }
    .ledger-page .ledger-metrics > div { width: auto; min-width: 0; margin: 0; padding: 0; }
    @container (min-width: 32rem) {
        .ledger-page .ledger-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @container (min-width: 62rem) {
        .ledger-page .ledger-metrics { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    }
    @container (max-width: 40rem) {
        .ledger-page .ledger-actions { justify-content: flex-start !important; }
    }
    .ledger-page .card-kpi { --metric-tone: 13 148 136; --ledger-icon-bg: var(--proforma-mint); --ledger-icon-ink: var(--proforma-mint-ink); }
    .ledger-page .card-kpi.accounts-tone-green { --metric-tone: 16 185 129; }
    .ledger-page .card-kpi.accounts-tone-violet { --metric-tone: 124 58 237; --ledger-icon-bg: var(--proforma-lavender); --ledger-icon-ink: var(--proforma-lavender-ink); }
    .ledger-page .card-kpi.accounts-tone-red { --metric-tone: 220 38 38; --ledger-icon-bg: #ffe4ed; --ledger-icon-ink: #9d174d; }
    .ledger-page.accounts-dashboard .card-kpi .card-body { padding: 1rem !important; }
    .ledger-page .card-kpi .card-body > div { gap: .55rem; }
    .ledger-page .card-kpi .financial-number { font-size: clamp(1.12rem, 1.5vw, 1.45rem) !important; overflow-wrap: anywhere; }
    .ledger-page.accounts-dashboard .card-kpi .rounded-circle:has(> i) { background: var(--ledger-icon-bg) !important; }
    .ledger-page.accounts-dashboard .card-kpi .rounded-circle > i { color: var(--ledger-icon-ink) !important; }
    .ledger-page .accounts-filters { margin-bottom: var(--ledger-gap) !important; background: var(--proforma-gradient), var(--accounts-surface) !important; }
    .ledger-page .ledger-search { --bs-gutter-x: .75rem; --bs-gutter-y: .65rem; }
    .ledger-page .ledger-search .input-group { flex-wrap: nowrap; }
    .ledger-page .ledger-search .input-group-text {
        width: 44px;
        justify-content: center;
        background: var(--proforma-mint) !important;
        color: var(--proforma-mint-ink) !important;
    }
    .ledger-page .ledger-search :is(.btn, .form-control) { min-height: 44px; }
    .ledger-page .ledger-search .form-control { min-width: 0; }
    .ledger-page .ledger-register .card-header { gap: .7rem; background: var(--proforma-gradient), var(--accounts-surface) !important; }
    .ledger-page .ledger-register .card-header .badge {
        border-color: #cfc2f5 !important;
        background: var(--proforma-lavender) !important;
        color: var(--proforma-lavender-ink) !important;
        white-space: normal;
    }
    .ledger-page .ledger-table { min-width: 52rem; }
    .ledger-page .ledger-table :is(th, td) { padding: .75rem clamp(.55rem, 1vw, .9rem); }
    .ledger-page .ledger-table thead th { line-height: 1.35; background: var(--accounts-row); }
    .ledger-page .ledger-table .btn { min-height: 34px; }
    .ledger-page .ledger-table :is(.badge-balance-settled, .badge-balance-due) { display: inline-block; }
    .ledger-page .ledger-register .card-footer { flex-wrap: wrap; gap: .65rem; }
    .ledger-page .ledger-register .pagination { flex-wrap: wrap; margin-bottom: 0; }
    .ledger-page .account-mobile-card { padding: .9rem; background: var(--proforma-gradient), var(--accounts-row); }
    .ledger-page .account-mobile-card-actions { gap: .5rem; }
    .ledger-page.accounts-dashboard :is(button, a.btn, a.page-link, .chip-remove-btn) {
        transition: translate .22s ease, box-shadow .22s ease, background-color .18s ease, border-color .18s ease;
    }
    .ledger-page.accounts-dashboard .btn:hover { transform: none; }
    .ledger-page :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card) {
        position: relative;
        isolation: isolate;
        transition: translate .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .ledger-page :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card)::before {
        content: '';
        position: absolute;
        inset: 0;
        z-index: -1;
        border-radius: inherit;
        background:
            var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat,
            radial-gradient(ellipse at top right, rgb(var(--metric-tone, 124 58 237) / .28), transparent 76%);
        opacity: 0;
        pointer-events: none;
    }
    @media (hover: hover) {
        .ledger-page.accounts-dashboard :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card):hover {
            transform: none;
            border-color: rgb(var(--metric-tone, 124 58 237) / .45) !important;
            box-shadow: 0 13px 27px -9px rgb(var(--metric-tone, 124 58 237) / .4) !important;
        }
        .ledger-page :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card):hover::before { opacity: 1; }
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .ledger-page :is(.card-kpi, .account-mobile-card):hover { translate: 0 -3px; }
        .ledger-page :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card)::before { transition: opacity .2s ease; }
        .ledger-page :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card):hover::before { --hover-light-from: var(--hover-light-start), center; background-position: var(--hover-light-end), center; animation: hover-light-enter var(--hover-light-motion); }
    }
    @media (prefers-reduced-motion: reduce) {
        .ledger-page :is(.card-kpi, .accounts-filters, .account-mobile-card, .ledger-light-card, button, a.btn, a.page-link) { transition: none !important; }
    }
</style>
