<style media="screen">
    :root {
        --portal-fill: linear-gradient(135deg, #873f6d, #633b82, #332d7e);
        --portal-light: var(--hover-light-gradient, linear-gradient(105deg, transparent, rgb(255 255 255 / .7), transparent));
        --portal-shadow: 0 13px 27px -9px rgb(13 148 136 / .45), 0 0 15px rgb(13 148 136 / .12);
        --portal-motion: var(--hover-light-motion, .85s ease-in-out);
        --portal-wash: linear-gradient(125deg, rgb(45 212 191 / .14), rgb(167 139 250 / .17));
        --portal-surface: #fff;
        --portal-line: #d9e0ec;
    }
    body[data-theme-version="dark"] {
        --portal-surface: #1c2030;
        --portal-line: #394057;
    }
    #main-wrapper .content-body:not(.proforma-directory), body:has(> #deployment-badge) {
        background-image: var(--portal-wash);
    }
    #main-wrapper .content-body:not(.gtms-workspace, .proforma-directory) .card > .card-header {
        background-image: var(--portal-wash);
    }
    #main-wrapper .content-body:not(.proforma-directory) :is(
        .page-titles, .accounts-heading, .accounts-filters, .quotation-heading,
        .ct-page-header, .filter-toolbar-card, .branch-header-bar, .usr-top-bar,
        .ro-top-bar, .nabet-top-bar, .nabet-cockpit-header, .gtms-workspace-heading,
        .mp-header-suite, .ec-header-suite, .comp-header-suite, .dgps-header-suite,
        .drone-header-suite, .env-header-suite, .mining-header-suite, .ppt-header-suite
    ) {
        background: var(--portal-wash), var(--portal-surface);
        border-radius: 1rem;
        padding: clamp(.875rem, 1.6vw, 1.5rem);
        gap: .875rem;
    }
    :is(.content-body, .modal) :is(.form-control, .form-select):not(.form-control-sm, .form-select-sm, textarea, [type="file"], .input-group-sm *) {
        min-height: 2.625rem;
    }
    :is(.content-body, .modal) :is(.form-control, .form-select):focus:not(.is-invalid) {
        border-color: #8972ce;
        box-shadow: 0 0 0 3px rgb(114 84 191 / .13);
    }
    .content-body .table > tbody > tr:hover {
        --bs-table-hover-bg: rgb(45 212 191 / .09);
    }
    .modal .modal-content {
        border-radius: 1rem;
        border-color: var(--portal-line);
    }
    .modal .modal-header:not(.bg-danger, .bg-warning, .text-white, [style*="background"]) {
        background-image: var(--portal-wash);
        border-radius: 1rem 1rem 0 0;
    }
    .modal :is(.modal-footer, .modal-header) { gap: .75rem; }
    :is(.top-action-bar, .screen-action-bar, .toolbar-print, div.no-print-bar) {
        background: var(--portal-wash), #fff;
        color: #18254d;
        border-radius: 1rem;
        gap: .75rem;
    }
    .top-action-bar { padding: .875rem; }
    div.no-print-bar .bar-section-label { color: #425174; }
    :is(#main-wrapper, .modal, [role="dialog"], .login-wrap, #forgotPasswordModal,
        .no-print-bar, .top-action-bar, .screen-action-bar, .toolbar-print,
        .app-modal-box, .bank-modal-box, #print_seal_form, #deployment-badge ~ header,
        .swal2-popup)
    :is(.btn-navy, .btn-primary, .btn-auth-submit, .page-item.active .page-link,
        .paginate_button.current, .ct-page-btn.active, .btn-primary-action, .btn-action-primary,
        .btn-app-primary, .btn-branch-primary, .btn-comp-primary, .btn-dgps-primary,
        .dash-table-cards .btn-table-action,
        .btn-dos-primary, .btn-drone-primary, .btn-ec-primary, .btn-env-primary,
        .btn-mining-primary, .btn-mp-primary, .btn-mpt-primary, .btn-ppt-primary,
        .btn-ro-primary, .usr-btn-primary, .lz-btn-primary, .filter-btn-submit,
        .btn-cust-add, .ct-btn-filter, .ct-search-btn, .pf-btn-cta, .pr-btn-cta,
        .btn-issue-receipt, .ct-btn-track, .btn-save-status, .btn-enviro-b2-continue,
        .s-btn-submit, .s-btn-final, .s1-btn-submit, .s2-btn-submit, .s3-btn-submit,
        .s4-btn-submit, .s4-btn-proceed, .s5-btn-submit, .s5-modal-btn-submit,
        .s6-btn-continue, .s7-btn-continue, .s8-btn-submit, .nabet-next-btn,
        .rgp-btn.primary, .seal-btn-primary, .swal2-confirm, .btn-print,
        .action-btn:not(.secondary, .seal-status-btn, .bank-cards-btn, .filter-btn, #bankActionBtn),
        .screen-action-bar button:not(.btn-seal), #print_seal_form button[type="submit"],
        #deployment-badge ~ header nav a):not(.btn-danger, .btn-outline-danger, .btn-action-delete) {
        background: var(--portal-fill) !important;
        border-color: transparent;
        color: white !important;
        font-weight: 600;
    }
    :is(.master-directory, .gtms-workspace-modal) :is(.btn-navy, .btn-primary, .btn-danger) {
        min-height: 44px;
        padding: .6rem 1rem;
        border-radius: .625rem;
    }
    :is(#main-wrapper, .modal, [role="dialog"], dialog, .seal-modal-box,
        .login-wrap, #forgotPasswordModal, .no-print-bar, .top-action-bar,
        .screen-action-bar, .toolbar-print, .app-modal-box, .bank-modal-box,
        #print_seal_form, #deployment-badge ~ header, .swal2-popup)
    :is(button, a.btn, a[class*="btn-"], a[class*="-btn"], .btn-action-icon,
        label.btn, label[class*="btn-"], label[class*="-btn"], .env-act,
        .dossier-btn, .dock-btn, .usr-action-btn, .panel-link, .dossier-back-link,
        .ct-meta-pill, .mpt-vault-pill, .app-vault-pill, .admin-tab, .rgp-doc,
        .s5-browse-link, .s8-doc-link, .gviz-link, .gow-reset, .notif-footer-link,
        .mineral-more-btn, .mineral-less-btn, .portal-toggle, .ei-switch a,
        a.paginate_button, .page-link, .nav-link, .quick-pill, .status-tab-pill,
        .quick-launch-bar > .quick-action-pill,
        .chip-remove-btn, .rgp-ic, .dropdown-item, #deployment-badge ~ header nav a):not(
        .proforma-directory *, .header-action-btn, .user-profile-pill, .dlabnav *,
        :disabled, .disabled, [aria-disabled="true"], .accordion-button,
        .dropdown-toggle[data-id], .select2-selection__clear, .position-absolute,
        .sp-step, .sp-step-btn, .fa, .fas, .far, .bi
    ) {
        translate: 0 0;
        isolation: isolate;

        &::before {
            content: '';
            position: absolute;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            border-radius: inherit;
            opacity: 1;
            background:
                var(--portal-light) -300% center / 75% 100% no-repeat,
                radial-gradient(ellipse at top right, rgb(13 148 136 / var(--portal-glow, 0)), transparent 76%) center;
        }
        &:is(:hover, :focus-visible) {
            --portal-glow: .3;
            box-shadow: var(--portal-shadow) !important;
            border-color: rgb(13 148 136 / .48);
        }
        &:is(:hover, :focus-visible)::before {
            animation: none;
            background-position: 420% center, center;
            @media (prefers-reduced-motion: no-preference) {
                transition: background-position var(--portal-motion);
            }
        }
    }
    .gtms-workspace .card, .login-wrap .login-card {
        --workspace-card-light: var(--portal-light);
        --hover-light-motion: var(--portal-motion);
        --hover-light-width: 75%;
        --hover-light-start: -300% center;
        --hover-light-end: 420% center;
        --workspace-shadow: rgb(13 148 136 / .18);
        --workspace-hover-line: rgb(13 148 136 / .48);
        @media (prefers-reduced-motion: reduce) {
            --hover-light-motion: 0s;
        }
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .content-body:not(.gtms-workspace, .proforma-directory)
        .card:not(.kpi-card, .card-kpi, [class*="-kpi-card"], .receipt-light-card, .ledger-light-card)
        > .card-body:where(:not([style*="background"], [class*="bg-"])) {
            background-image: var(--portal-light);
            background-size: 75% 100%;
            background-repeat: no-repeat;
            background-position: -300% center;

            &:hover {
                background-position: 420% center;
                transition: background-position var(--portal-motion);
            }
        }
    }
    /* Submit inputs cannot host a pseudo-element. Keep the fill behind the sweep. */
    #main-wrapper input.btn-primary[type="submit"]:enabled {
        background: var(--portal-light) -300% center / 75% 100% no-repeat, var(--portal-fill) !important;
        &:is(:hover, :focus-visible) {
            box-shadow: var(--portal-shadow) !important;
            @media (prefers-reduced-motion: no-preference) {
                background-position: 420% center, center !important;
                transition: background-position var(--portal-motion);
            }
        }
    }
    /* Use a separate layer to preserve each card's existing background. */
    :where(#main-wrapper, .modal, dialog, [role="dialog"]) :where(
        .dash-panel, .district-stat-card, .stat-card, .admin-panel, .doc-panel, .doc-checklist-panel,
        .header-menu-card, .gow-type-tile,
        .cust-panel, .profile-sidebar-card, .profile-address-card, .dossier-table-panel,
        .ct-hero-card, .ct-active-filters-card, .ct-empty-state-card, .app-choice-card,
        .dgps-directory-card, .drone-directory-card, .ec-directory-card, .comp-directory-card,
        .env-directory-card, .app-directory-card, .mining-directory-card, .ppt-directory-card,
        .dr-flight-card, .dr-ext-card, .ec-show-cert-card, .env-activity-card,
        .folder-card, .folder-tile, .mineral-card, .nature-card, .plan-card,
        .mining-main-card, .mining-banner-card, .mpt-card, .pf-panel, .pf-team-panel,
        .pr-panel, .pr-content-panel, .pp-parcel-card, .workflow-action-card,
        .data-tile, .rv-tile, .ecs-tile, .opt-tile, .bento-card, .lz-card, .rv-card,
        .s1-main-card, .s2-main-card, .s3-main-card, .s4-main-card, .s5-main-card,
        .s6-main-card, .s7-main-card, .s8-main-card, .s1-lookup-card, .ecc-lookup, .dg-lookup, .s1-section-card,
        .s1-notice-card, .s2-notice-card, .s3-notice-card, .s4-notice-card, .s5-notice-card,
        .s3-tile, .s6-banner-card, .s6-table-card, .s8-banner-card, .s8-section-panel,
        .s8-data-tile, .s8-declaration-card, .s8-folder-card, .s8-ledger-card,
        .nabet-register-card, .nabet-bank-card, .nabet-cat-card, .nabet-doc-cat-card,
        .nabet-info-cat-card, .nabet-folder-tile, .category-select-card, .ro-perm-tile,
        .bank-account-option-card, .filter-toolbar-card, .filter-card-pro, .voucher-card,
        .payment-tax-panel, .taxbill-line-card, .mini-ledger-card
    ) {
        position: relative;
        &:hover {
            box-shadow: var(--portal-shadow) !important;
        }
        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
            &::before {
                content: '';
                position: absolute;
                inset: 0;
                border-radius: inherit;
                pointer-events: none;
                background: var(--portal-light) -300% center / 75% 100% no-repeat;
            }
            &:hover::before {
                background-position: 420% center;
                transition: background-position var(--portal-motion);
            }
        }
    }
    /* These components already render their own sweep or selection indicator. */
    :is(#main-wrapper, .modal, [role="dialog"], .bank-modal-box, .seal-modal-box) :is(
        .card, .dash-stat-card, .dash-tech-card, .quotation-summary-card, .kpi-card,
        [class*="-kpi-card"], .kpi-metric-card, .wizard-card, .dossier-card,
        .account-mobile-card, .ct-customer-card, .ct-doc-card, .pf-folder-card,
        .pf-doc-card, .mpt-vault-card, .mpt-step-card, .ledger-light-card,
        .receipt-light-card, .gviz-tile, .ei-card, .ninv-bento, .tpi-card,
        .card-panel, .ecs-card, .dossier-sub-card, .info-chip-card, .doc-card,
        .s2-section-card, .s3-section-card, .s4-folder-card, .mpt-doc-panel,
        .ct-pillar-card, .ct-service-card, .stepper-card, .gviz-panel,
        .profile-footprint-box, .partner-contact-item, .ei-item, .ei-summary, .ei-doc-pane,
        .nabet-assess-card, .mp-directory-card, .usr-main-panel, .ro-main-card,
        .branch-panel, .ro-perm-module-card, .export-format-card, .bank-picker-card,
        .seal-option-card, .seal-upload-zone, .header-action-btn, .user-profile-pill,
        .nav-header .nav-control
    ):not(.proforma-directory *, .disabled, [aria-disabled="true"]):hover {
        box-shadow: var(--portal-shadow) !important;
        border-color: rgb(13 148 136 / .48);
    }
</style>
