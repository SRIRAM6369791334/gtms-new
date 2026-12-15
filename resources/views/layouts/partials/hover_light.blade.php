<style>
    :root {
        --hover-light-gradient: linear-gradient(105deg, transparent, rgb(255 255 255 / .7), transparent);
        --hover-light-large: 50%;
        --hover-light-big: 36%;
        --hover-light-medium: 26%;
        --hover-light-small: 16%;
        --hover-light-motion: .85s ease-in-out;
    }

    :root,
    :where(a, button, .btn, .user-profile-pill, .stepper-card, .rgp-doc, .admin-tab, .ct-format-pill) {
        --hover-light-width: var(--hover-light-medium);
        --hover-light-start: -38% center;
        --hover-light-end: 138% center;
    }

    /* Match the travel distance to the strip width so it starts and ends off the element. */
    :where(
        .gtms-workspace .card, .env-dossier-page .card, .wizard-card, .dossier-card, .ecs-card, .card-panel,
        .ninv-bento, .tpi-card, .s2-section-card, .s3-section-card, .s4-folder-card,
        .ro-perm-module-card, .nabet-assess-card, .nabet-preview-panel,
        .mp-directory-card, .usr-main-panel, .ro-main-card, .branch-panel,
        .info-chip-card, .profile-footprint-box, .dossier-sub-card, .partner-contact-item,
        .ct-customer-card, .ct-pillar-card, .ct-service-card, .ct-doc-card, .data-cell,
        .account-mobile-card, .gviz-tile, .ei-item, .pf-folder-card, .pf-doc-card,
        .mpt-vault-card, .mpt-step-card, .pr-step-node, .pr-doc-item, .mai-cell, .doc-card-item,
        .export-format-card, .bank-picker-card, .seal-option-card, .seal-upload-zone,
        .rgp-doc, .stepper-card, .btn-lg, .nav-header .brand-text
    ) {
        --hover-light-width: var(--hover-light-big);
        --hover-light-start: -60% center;
        --hover-light-end: 160% center;
    }

    :where(
        .quotation-summary-card, .dash-stat-card, .dash-tech-card, .card-kpi, .kpi-card,
        .kpi-metric-card, .bento-kpi-card, .dossier-kpi-card, .cust-kpi-card,
        .ct-kpi-card, .ct-vault-kpi-card, .app-kpi-card, .dgps-kpi-card, .drone-kpi-card,
        .ec-kpi-card, .comp-kpi-card, .env-kpi-card, .ppt-kpi-card, .nabet-kpi-card,
        .mp-kpi-card, .mpt-kpi-card, .mining-kpi-card, .pf-kpi-card, .pr-kpi-card,
        .usr-kpi-card, .ro-kpi-card, .branch-kpi-card, .s8-kpi-card, .card-kpi-pro,
        .ct-panel-accent, .ct-dossier-banner, .mpt-doc-panel, .accounts-filters,
        .ledger-light-card, .receipt-light-card, .report-efficiency, .gviz-panel,
        .ei-card, .ei-summary, .ei-doc-pane, .no-print-bar
    ) {
        --hover-light-width: var(--hover-light-large);
        --hover-light-start: -105% center;
        --hover-light-end: 205% center;
    }

    :where(
        .btn-sm, .btn-xs, .btn-icon, .btn-icon-only, .btn-close, .btn-action-icon,
        .page-link, .paginate_button, .ct-page-btn, .chip-remove-btn, .quick-pill,
        .app-vault-pill, .filter-btn-reset, .doc-filter-btn, .rgp-ic, .rgp-x,
        .btn-copy-chip, .btn-pass-tool, .dr-flight-remove, .dr-ext-remove,
        .dock-btn, .btn-dock-icon, .btn-dock-resume, .usr-action-btn,
        .btn-dgps-dock, .btn-drone-dock, .btn-ec-dock, .btn-comp-dock,
        .btn-env-dock, .btn-ppt-dock, .pr-file-link-chip, .dropdown-toggle-split,
        .header-action-btn, .nav-header .nav-control
    ) {
        --hover-light-width: var(--hover-light-small);
        --hover-light-start: -22% center;
        --hover-light-end: 122% center;
    }
    @keyframes hover-light-enter {
        from { background-position: var(--hover-light-from, var(--hover-light-start)); }
    }
    @media (prefers-reduced-motion: reduce) {
        :root {
            --hover-light-motion: 0s;
        }
    }
</style>
