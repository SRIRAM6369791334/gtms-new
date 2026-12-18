@push('styles')
<style>
    @media screen {
        :is(.content-body.gtms-workspace, .gtms-workspace-modal) {
            --workspace-inset: clamp(.875rem, 2vw, 1.5rem);
            --workspace-gap: clamp(.625rem, 1.4vw, 1rem);
            --workspace-surface: #fff;
            --workspace-canvas: #f4f2fa;
            --workspace-line: #d9e0ec;
            --workspace-focus: #7254bf;
            --workspace-hover-line: #a99bdd;
            --workspace-shadow: rgb(36 31 82 / .11);
            --workspace-wash: linear-gradient(125deg, rgb(45 212 191 / .14), rgb(167 139 250 / .17));
            --workspace-mint: radial-gradient(ellipse at top right, rgb(45 212 191 / .14), transparent 72%);
            --workspace-lavender: radial-gradient(ellipse at top right, rgb(167 139 250 / .18), transparent 72%);
            --workspace-card-light: linear-gradient(110deg, transparent 8%, rgb(167 139 250 / .14) 50%, transparent 92%);
        }

        body[data-theme-version="dark"] :is(.content-body.gtms-workspace, .gtms-workspace-modal) {
            --workspace-surface: #1c2030;
            --workspace-canvas: #161a26;
            --workspace-line: #394057;
            --workspace-focus: #bba9fa;
            --workspace-hover-line: #9681cd;
            --workspace-shadow: rgb(0 0 0 / .32);
        }

        .content-body.gtms-workspace {
            background: var(--workspace-wash), var(--workspace-canvas);
        }

        .content-body.gtms-workspace > .container-fluid {
            padding-inline: var(--workspace-inset);
        }

        .content-body.gtms-workspace :is(
            .page-titles, .dossier-book-masthead, .ecs-hero, .dossier-hero,
            .nabet-top-bar, .nabet-cockpit-header, .mp-header-suite, .usr-top-bar,
            .ro-top-bar, .branch-header-bar, .step-progress, .mining-banner-card
        ),
        .content-body.gtms-workspace .gtms-workspace-heading {
            padding: var(--workspace-inset);
            border: 1px solid var(--workspace-line);
            border-radius: 1rem;
            background: var(--workspace-wash), var(--workspace-surface);
        }

        .content-body.gtms-workspace :is(
            .step-progress, .mp-toolbar, .usr-toolbar, .ro-table-toolbar,
            .branch-table-toolbar, .doc-filters-bar, .filter-toolbar-card
        ) {
            gap: var(--workspace-gap);
        }

        .gtms-workspace .step-progress {
            --step-radius: 16px;
            --step-min-width: 6rem;
            overflow-x: auto;
        }

        .gtms-workspace .lz-page .step-progress {
            --step-min-width: 48px;
        }

        .gtms-workspace .lz-page .step-progress:not(.nabet-stepper) {
            --step-radius: 17px;
        }

        .content-body.gtms-workspace .step-progress > .sp-step {
            flex: 1 0 0;
            min-width: var(--step-min-width);
        }

        /* Linked and plain circles share the same centre, independent of text baselines. */
        .gtms-workspace .step-progress > .sp-step > a {
            display: block;
            width: fit-content;
            margin-inline: auto;
        }

        .gtms-workspace .step-progress > .sp-step-btn {
            background: transparent;
            border: 0;
            padding: 0;
            font: inherit;
            color: inherit;
            text-align: center;
            box-shadow: none;
            appearance: none;
            -webkit-appearance: none;
        }

        .gtms-workspace .step-progress > .sp-step-btn::before,
        .gtms-workspace .step-progress > .sp-step-clickable::before {
            content: none !important;
            display: none !important;
        }

        .gtms-workspace .step-progress > .sp-step-clickable {
            cursor: pointer;
            text-decoration: none;
        }

        .gtms-workspace .step-progress > .sp-step .circ {
            display: flex;
            margin-inline: auto;
            box-sizing: border-box;
            width: calc(2 * var(--step-radius));
            height: calc(2 * var(--step-radius));
        }

        /* The next circle's centre is one step width plus the flex gap away. */
        #main-wrapper .gtms-workspace .step-progress > .sp-step:not(:last-child)::after {
            --connector-inset: calc(var(--step-radius) + 8px);
            pointer-events: none;
            height: 2px;
            top: calc(var(--step-radius) - 1px);
            left: calc(50% + var(--connector-inset));
            right: calc(-50% + var(--connector-inset) - var(--workspace-gap));
            width: auto;
        }

        .gtms-workspace :is(.wizard-actions, .lz-actions, .nabet-wizard-footer) {
            align-items: center;
            flex-wrap: wrap;
            gap: .75rem;
        }

        .gtms-workspace :is(.wizard-actions, .lz-actions, .nabet-wizard-footer) :is(.btn, .lz-btn) {
            align-items: center;
            justify-content: center;
            min-height: 44px;
            white-space: normal;
        }

        @media (min-width: 576px) {
            .gtms-workspace :is(.wizard-actions, .lz-actions, .nabet-wizard-footer) > :last-child:not(:first-child) {
                margin-inline-start: auto;
            }
            .gtms-workspace :is(.wizard-actions, .lz-actions) > div:last-child {
                justify-content: flex-end;
                align-items: center;
            }
        }

        @media (max-width: 575.98px) {
            .gtms-workspace :is(.wizard-actions, .lz-actions, .nabet-wizard-footer) > *,
            .gtms-workspace :is(.wizard-actions, .lz-actions) :is(.btn, .lz-btn, .d-inline-flex) {
                width: 100%;
                min-width: 0;
                margin-inline: 0;
            }
        }

        .content-body.gtms-workspace :is(
            .card, .wizard-card, .dossier-card, .ecs-card, .card-panel, .ninv-bento,
            .nabet-assess-card, .nabet-preview-panel, .tpi-card,
            .mp-directory-card, .usr-main-panel, .ro-main-card, .branch-panel
        ) {
            border-color: var(--workspace-line);
        }

        .content-body.gtms-workspace :is(
            .dossier-card-header, .ecs-card-head, .tpi-card-header,
            .mp-toolbar, .usr-panel-header, .ro-panel-header, .branch-panel-header
        ) {
            border-color: var(--workspace-line);
            background: var(--workspace-wash), var(--workspace-surface);
        }

        .content-body.gtms-workspace :is(
            .bento-kpi-card, .dossier-kpi-card, .nabet-kpi-card, .mp-kpi-card,
            .usr-kpi-card, .ro-kpi-card, .branch-kpi-card, .s8-kpi-card, .card-kpi-pro
        ) {
            --workspace-card-tint: var(--workspace-mint);
            border-color: var(--workspace-line);
            background:
                var(--workspace-card-light) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat,
                var(--workspace-card-tint), var(--workspace-surface);
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .content-body.gtms-workspace :is(
            .bento-kpi-card, .dossier-kpi-card, .nabet-kpi-card, .mp-kpi-card,
            .usr-kpi-card, .ro-kpi-card, .branch-kpi-card, .s8-kpi-card, .card-kpi-pro
        ):is(:nth-child(even), :nth-child(even) > *) {
            --workspace-card-tint: var(--workspace-lavender);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(
            .card, .wizard-card, .dossier-card, .ecs-card, .card-panel, .ninv-bento, .tpi-card,
            .s2-section-card, .s3-section-card, .s4-folder-card, .ro-perm-module-card,
            .nabet-assess-card, .nabet-preview-panel, .mp-directory-card,
            .usr-main-panel, .ro-main-card, .branch-panel
        ):not(:where(.card-kpi-pro)) {
            background-image: var(--workspace-card-light);
            background-position: var(--hover-light-start);
            background-size: var(--hover-light-width) 100%;
            background-repeat: no-repeat;
            transition: border-color .2s ease, box-shadow .2s ease;

            &:is(:hover, :focus-within) {
                background-position: var(--hover-light-end);
                animation: hover-light-enter var(--hover-light-motion);
                border-color: var(--workspace-hover-line);
                box-shadow: 0 .6rem 1.25rem var(--workspace-shadow);
            }
        }

        .content-body.gtms-workspace :is(
            .bento-kpi-card, .dossier-kpi-card, .nabet-kpi-card, .mp-kpi-card,
            .usr-kpi-card, .ro-kpi-card, .branch-kpi-card, .s8-kpi-card, .card-kpi-pro
        ):is(:hover, :focus-within) {
            border-color: var(--workspace-hover-line);
            box-shadow: 0 .6rem 1.25rem var(--workspace-shadow);
            --hover-light-from: var(--hover-light-start), center;
            background-position: var(--hover-light-end), center;
            animation: hover-light-enter var(--hover-light-motion);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(
            .form-control:not(.form-control-sm):not(textarea):not([type="file"]),
            .form-select:not(.form-select-sm),
            .bootstrap-select > .dropdown-toggle,
            .mp-search-input, .mp-filter-select, .usr-search-input, .usr-filter-select,
            .ro-search-input, .ro-filter-select, .branch-search-input, .branch-select-filter,
            .ro-form-input, .ro-perm-filter-input
        ):not(.input-group-sm *) {
            min-height: 2.625rem;
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(
            .form-label, .col-form-label, .usr-form-label, .ro-form-label
        ) {
            margin-bottom: .375rem;
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(.row.g-3, .row.g-4) {
            --bs-gutter-y: var(--workspace-gap);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(.form-control, .form-select):focus {
            border-color: var(--workspace-focus);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) .modal-content {
            border-radius: 1rem;
            border-color: var(--workspace-line);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(.modal-header, .modal-footer) {
            padding: var(--workspace-inset);
            gap: var(--workspace-gap);
            border-color: var(--workspace-line);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) .modal-header {
            border-radius: inherit;
            border-end-start-radius: 0;
            border-end-end-radius: 0;
            background-image: var(--workspace-wash);
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) .modal-body {
            padding: var(--workspace-inset);
        }

        :where(.content-body.gtms-workspace, .gtms-workspace-modal) :where(
            button:not(.sp-step-btn), .btn, .dossier-btn, .env-act, .dock-btn, .usr-action-btn,
            .usr-btn-primary, .usr-btn-reset, .ro-btn-reset, .btn-branch-reset,
            .btn-mp-primary, .btn-mp-reset, .btn-mp-slate, .btn-action-icon,
            .usr-tab-pill, .ro-tab-pill, .branch-tab-pill, .mp-tab-pill,
            .doc-filter-btn, .btn-dossier-tool, .btn-cred-tool, .nabet-tb-btn,
            .pagination .page-link, .paginate_button, .nav-link
        ) {
            position: relative;

            &::before {
                content: "";
                position: absolute;
                inset: 0;
                border-radius: inherit;
                pointer-events: none;
                opacity: .36;
                background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
            }

            &:where(:not(:disabled, .disabled, [aria-disabled="true"]):is(:hover, :focus-visible))::before {
                background-position: var(--hover-light-end);
                animation: hover-light-enter var(--hover-light-motion);
            }
        }

        :is(.content-body.gtms-workspace, .gtms-workspace-modal) :is(button, a, input, select):focus-visible {
            outline: 2px solid var(--workspace-focus);
            outline-offset: 2px;
        }

        /* Shared portal-themed customer lookup card across all workspace wizards */
        .content-body.gtms-workspace :is(.s1-lookup-card, .ecc-lookup, .dg-lookup) {
            --lookup-accent: #554191;
            --lookup-mint: #ddf7ef;
            --lookup-ink: #10675d;
            background: var(--portal-wash), var(--portal-surface) !important;
            border: 1px solid var(--portal-line) !important;
            border-radius: 12px !important;
            padding: 16px 18px !important;
            transition: all 0.2s ease;
        }

        body[data-theme-version="dark"] .content-body.gtms-workspace :is(.s1-lookup-card, .ecc-lookup, .dg-lookup) {
            --lookup-accent: #ddd6fe;
            --lookup-mint: #163c3c;
            --lookup-ink: #99f6e4;
        }

        .content-body.gtms-workspace .s1-lookup-label {
            color: var(--lookup-accent) !important;
            font-size: .88rem !important;
            line-height: 1.2 !important;
        }

        .content-body.gtms-workspace .s1-lookup-badge {
            background: var(--lookup-mint) !important;
            color: var(--lookup-ink) !important;
            border: 1px solid rgb(13 148 136 / .25);
            border-radius: 999px !important;
            padding: .32rem .65rem !important;
            font-size: .72rem !important;
            font-weight: 600 !important;
        }

        .content-body.gtms-workspace .s1-lookup-desc {
            font-size: .8rem !important;
            line-height: 1.5 !important;
        }

        body[data-theme-version="dark"] .content-body.gtms-workspace .s1-lookup-desc {
            color: #cbd5e1 !important;
        }

        .content-body.gtms-workspace .s1-lookup-input-group {
            align-items: stretch;
            flex-wrap: nowrap;
            --lz-ring: 0 0 0 3px rgb(114 84 191 / .16);
        }

        .content-body.gtms-workspace .s1-lookup-input-group > :is(.s1-lookup-addon, .s1-lookup-field, .s1-btn-fetch) {
            height: auto;
            min-height: 44px;
        }

        .content-body.gtms-workspace .s1-lookup-input-group .s1-lookup-addon {
            width: 44px;
            padding: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--lookup-mint) !important;
            color: var(--lookup-ink) !important;
            border: 1px solid var(--portal-line);
            border-right: none !important;
            border-radius: 10px 0 0 10px;
        }

        .content-body.gtms-workspace .s1-lookup-input-group .s1-lookup-addon i {
            color: var(--lookup-ink) !important;
        }

        .content-body.gtms-workspace .s1-lookup-input-group .s1-lookup-field {
            min-width: 0;
            border-color: var(--portal-line);
            border-left: none !important;
            font-size: .88rem;
            box-shadow: none !important;
        }

        .content-body.gtms-workspace .s1-lookup-input-group .s1-lookup-field:not(:last-child) {
            border-right: none !important;
            border-radius: 0;
        }

        .content-body.gtms-workspace .s1-lookup-input-group .s1-lookup-field:last-child {
            border-radius: 0 10px 10px 0;
        }

        .content-body.gtms-workspace .s1-lookup-input-group:focus-within :is(.s1-lookup-addon, .s1-lookup-field),
        body[data-theme-version="dark"] .content-body.gtms-workspace .s1-lookup-input-group:focus-within :is(.s1-lookup-addon, .s1-lookup-field) {
            border-color: #8972ce !important;
        }

        .content-body.gtms-workspace .s1-lookup-input-group:focus-within .s1-lookup-addon,
        body[data-theme-version="dark"] .content-body.gtms-workspace .s1-lookup-input-group:focus-within .s1-lookup-addon {
            background: var(--lookup-mint) !important;
        }

        .content-body.gtms-workspace .s1-lookup-input-group .s1-btn-fetch {
            background: var(--portal-fill) !important;
            border-color: transparent !important;
            color: #ffffff !important;
            border-radius: 0 10px 10px 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .35rem;
            white-space: nowrap;
        }

        .content-body.gtms-workspace .s1-btn-fetch:hover {
            box-shadow: var(--portal-shadow) !important;
        }

        @media (max-width: 575px) {
            .content-body.gtms-workspace .s1-lookup-input-group {
                flex-wrap: wrap;
                row-gap: .625rem;
            }

            .content-body.gtms-workspace .s1-lookup-input-group .s1-lookup-field:not(:last-child) {
                border-right: 1px solid var(--portal-line) !important;
                border-radius: 0 10px 10px 0;
            }

            .content-body.gtms-workspace .s1-lookup-input-group .s1-btn-fetch {
                width: 100%;
                margin: 0;
                border-radius: 10px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            :is(.content-body.gtms-workspace, .gtms-workspace-modal) {
                --hover-light-motion: 0s;
            }
        }
    }
</style>
@endpush
