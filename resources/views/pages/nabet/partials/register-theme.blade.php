<style>
@media screen {
    :is(.nabet-register-shell, .nabet-register-confirm, #nabetManageBanksModal, #nabetAddBankModal) {
        --nb-inset: clamp(.85rem, 2vw, 1.35rem);
        --nb-gap: clamp(.65rem, 1.5vw, 1.1rem);
        --nb-surface: #fff;
        --nb-subtle: #f8fafc;
        --nb-border: #dae1ee;
        --nb-text: #0f172a;
        --nb-muted: #526278;
        --nb-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
        --nb-mint: #def5ee;
        --nb-mint-ink: #0f6656;
        --nb-lavender: #eae5ff;
        --nb-lavender-ink: #4930a3;
        --nb-focus: #7862cd;
        --nb-hover: #f5f2ff;
    }
    body[data-theme-version="dark"] :is(.nabet-register-shell, .nabet-register-confirm, #nabetManageBanksModal, #nabetAddBankModal) {
        --nb-surface: #1a1d27;
        --nb-subtle: #222634;
        --nb-border: #353b4c;
        --nb-text: #f1f5f9;
        --nb-muted: #a5b4cb;
        --nb-mint: #20443c;
        --nb-mint-ink: #99f6e4;
        --nb-lavender: #392d55;
        --nb-lavender-ink: #ddd6fe;
        --nb-focus: #b7a6ff;
        --nb-hover: #2b263b;
    }
    .nabet-register-shell > .container-fluid { padding-inline: var(--nb-inset); }
    .nabet-register-page .nabet-cockpit-header {
        padding: var(--nb-inset);
        gap: var(--nb-gap);
        background: var(--nb-wash), var(--nb-surface);
    }
    .nabet-register-page .nabet-brand-squircle {
        background: var(--nb-lavender);
        color: var(--nb-lavender-ink);
        box-shadow: none;
    }
    .nabet-register-page .nabet-cockpit-header .btn { display: inline-flex; align-items: center; min-height: 40px; }
    .nabet-register-page :is(.nabet-cockpit-header, .nabet-filter-bar) .btn-navy {
        background: linear-gradient(125deg, #17366b, #4930a3) !important;
        border-color: transparent !important;
    }
    .nabet-register-page .nabet-register-kpis { --bs-gutter-x: var(--nb-gap); --bs-gutter-y: var(--nb-gap); }
    .nabet-register-page .nabet-kpi-card {
        padding: var(--nb-inset);
        gap: .55rem;
        background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--nb-surface);
    }
    .nabet-register-page .nabet-register-kpis > :nth-child(even) .nabet-kpi-card {
        background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--nb-surface);
    }
    .nabet-register-page .nabet-kpi-card > :first-child { min-width: 0; overflow-wrap: anywhere; }
    .nabet-register-page .nabet-kpi-card:hover { border-color: var(--nb-focus); }
    .nabet-register-page :is(.nabet-filter-bar, .nabet-register-footer) {
        padding: var(--nb-inset);
        background: var(--nb-subtle);
        border-color: var(--nb-border) !important;
    }
    .nabet-register-page .nabet-filter-row { --bs-gutter-x: .65rem; --bs-gutter-y: .65rem; }
    .nabet-register-page .nabet-filter-row :is(.form-control, .form-select, .input-group-text, .btn),
    #nabetAddBankModal .form-control { min-height: 40px; }
    .nabet-register-page .nabet-register-footer .form-select { min-height: 36px; }
    .nabet-register-page :is(.nabet-filter-bar, .nabet-register-footer) :is(.form-control, .form-select, .input-group-text),
    #nabetAddBankModal .form-control {
        background-color: var(--nb-surface) !important;
        color: var(--nb-text) !important;
        border-color: var(--nb-border) !important;
    }
    .nabet-register-page .nabet-filter-row .btn { display: inline-flex; align-items: center; justify-content: center; }
    .nabet-register-page #btn_dir_reset_filters:hover { background: var(--nb-mint); color: var(--nb-mint-ink); }
    .nabet-register-page :is(.nabet-filter-chip.active, .page-item.active .page-link) {
        background: var(--nb-lavender) !important;
        color: var(--nb-lavender-ink) !important;
        border-color: var(--nb-focus) !important;
        box-shadow: none;
    }
    .nabet-register-page .pagination { flex-wrap: wrap; }
    .nabet-register-page .nabet-register-table thead th {
        --bs-table-bg: var(--nb-lavender);
        --bs-table-color: var(--nb-lavender-ink);
        background: var(--nb-lavender) !important;
        color: var(--nb-lavender-ink) !important;
    }
    .nabet-register-page .nabet-register-table tbody tr:hover td { background: var(--nb-hover); }
    .nabet-register-page .table-action-group { display: inline-flex; gap: .35rem; align-items: center; justify-content: flex-end; }
    .nabet-register-page .table-action-group .btn-action-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 34px;
        min-height: 34px;
        border-radius: 8px;
    }
    :is(#nabetManageBanksModal, #nabetAddBankModal) .modal-content { background: var(--nb-surface); color: var(--nb-text); }
    :is(#nabetManageBanksModal, #nabetAddBankModal) :is(.modal-header, .modal-footer) {
        background: var(--nb-wash), var(--nb-surface) !important;
        border-color: var(--nb-border) !important;
        padding: var(--nb-inset) !important;
        gap: var(--nb-gap);
    }
    :is(#nabetManageBanksModal, #nabetAddBankModal) .modal-title { color: var(--nb-text) !important; }
    :is(#nabetManageBanksModal, #nabetAddBankModal) :is(.modal-footer > *, .modal-header .btn-close) { margin: 0; }
    :is(#nabetManageBanksModal, #nabetAddBankModal) .modal-header .btn-close { flex-shrink: 0; }
    :is(#nabetManageBanksModal, #nabetAddBankModal) .modal-body { padding: var(--nb-inset) !important; }
    #nabetAddBankModal .row { --bs-gutter-x: var(--nb-gap); --bs-gutter-y: var(--nb-gap); }
    #nabetAddBankModal .lz-label { display: block; margin-bottom: .3rem; }
    #nabetManageBanksModal #nb_manage_list > .bg-white {
        background: var(--nb-subtle) !important;
        border-color: var(--nb-border) !important;
    }
    :is(#nabetManageBanksModal, #nabetAddBankModal) .text-dark { color: var(--nb-text) !important; }
    :is(#nabetManageBanksModal, #nabetAddBankModal) .text-muted { color: var(--nb-muted) !important; }
    body[data-theme-version="dark"] :is(#nabetManageBanksModal, #nabetAddBankModal) .btn-close { filter: invert(1); }
    .swal2-popup.nabet-register-confirm { background: var(--nb-wash), var(--nb-surface); }
    .nabet-register-confirm .swal2-title { color: var(--nb-text) !important; }
    .nabet-register-confirm .swal2-html-container { color: var(--nb-muted) !important; }
    .nabet-register-confirm .swal2-actions .swal2-cancel {
        background: var(--nb-lavender) !important;
        color: var(--nb-lavender-ink) !important;
    }
    :is(.nabet-register-page, #nabetManageBanksModal, #nabetAddBankModal, .nabet-register-confirm) :is(a, button, input, select):focus-visible {
        outline: 2px solid var(--nb-focus);
        outline-offset: 2px;
    }
}

@media screen and (prefers-reduced-motion: no-preference) {
    :is(.nabet-register-page, #nabetManageBanksModal, #nabetAddBankModal, .nabet-register-confirm)
        :is(.btn, .btn-close, .btn-action-icon, .nabet-filter-chip, .page-link, .swal2-styled) { position: relative; }
    .nabet-register-page .nabet-kpi-card::after,
    :is(.nabet-register-page, #nabetManageBanksModal, #nabetAddBankModal, .nabet-register-confirm)
        :is(.btn, .btn-close, .btn-action-icon, .nabet-filter-chip, .page-link, .swal2-styled):not(:disabled, .disabled, .disabled *, [aria-disabled="true"])::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
        opacity: .4;
    }
    .nabet-register-page .nabet-kpi-card:hover::after,
    :is(.nabet-register-page, #nabetManageBanksModal, #nabetAddBankModal, .nabet-register-confirm)
        :is(.btn, .btn-close, .btn-action-icon, .nabet-filter-chip, .page-link, .swal2-styled):is(:hover, :focus-visible)::before {
        background-position: var(--hover-light-end);
        animation: hover-light-enter var(--hover-light-motion);
    }
}
</style>
