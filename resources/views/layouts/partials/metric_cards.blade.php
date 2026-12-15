<style media="screen">
    #main-wrapper .content-body :is(
        .stat-card, .cust-kpi-card, .kpi-metric-card, .ct-kpi-card, .ct-vault-kpi-card,
        .ro-kpi-card, .usr-kpi-card, .dossier-kpi-card, .bento-kpi-card, .app-kpi-card,
        .mining-kpi-card, .mpt-kpi-card, .pr-kpi-card, .pf-kpi-card, .nabet-kpi-card,
        .card-kpi-pro, .s7-kpi, .s8-kpi-card, .rv-kpi, .pr-val-stat, .nabet-pay-kpi,
        .card-kpi, .kpi-card, .gviz-tile, .ninv-bento.h-100[class*="ninv-accent-"],
        .payment-balances > div, .dg-kpi, .ecc-kpi, .widget-stat, .fin-metric-box
    ) {
        --tile-tone: 37 99 235;
        --tile-surface: rgb(255 255 255 / .62);
        --tile-tint: .13;

        &:is(.kpi-active, .kpi-approved, .kpi-emerald, .kpi-border-emerald,
            .ec-kpi-active, .env-kpi-approved, .mining-kpi-approved, .ppt-kpi-approved,
            .comp-kpi-complete, .mp-kpi-completed, .mpt-kpi-status-completed,
            .dgps-kpi-ready, .drone-kpi-ready, .s7-kpi-paid, .s8-kpi-location,
            .accounts-tone-green, .ninv-accent-emerald, .stat-validated, .fin-paid,
            .gviz-tile:first-child, .col-6:nth-child(2) > .stat-card),
        &:has(.icon-active, .icon-mining, .icon-green, .icon-emerald, .kpi-icon.kpi-emerald, #disp_paid, .bgl-success,
            .ct-vault-kpi-icon.bg-success-subtle, .nabet-kpi-icon.text-success,
            .nabet-pay-kpi-val.text-success, .bi-geo-alt-fill.text-success, #calc_remaining_balance) {
            --tile-tone: 22 163 74;
        }
        &:is(.kpi-validation, .kpi-inactive, .kpi-orange, .kpi-amber, .kpi-border-amber,
            .dgps-kpi-field, .drone-kpi-acq, .ec-kpi-pdf, .comp-kpi-lab, .env-kpi-scrutiny,
            .mining-kpi-scrutiny, .ppt-kpi-validation, .mpt-kpi-audit, .s7-kpi-pending,
            .s8-kpi-docs, .stat-pending, .ninv-accent-amber, .gviz-tile:nth-child(3), .fin-pending,
            .col-6:nth-child(3) > .stat-card),
        &:has(.icon-pending, .icon-stock, .icon-orange, .icon-amber, .kpi-icon.kpi-amber, .bgl-warning,
            .ct-vault-kpi-icon.bg-warning-subtle, .nabet-kpi-icon.text-warning,
            .nabet-pay-kpi-val.text-warning, .bi-folder-check.text-warning, #disp_target_pending) {
            --tile-tone: 217 119 6;
        }
        &:is(.kpi-purple, .kpi-roles, .kpi-border-purple, .dgps-kpi-uploaded,
            .drone-kpi-uploaded, .ec-kpi-sync, .comp-kpi-uploaded, .env-kpi-ec,
            .mining-kpi-draft, .ppt-kpi-archived, .s8-kpi-finance, .accounts-tone-violet,
            .gviz-tile:nth-child(4), .col-6:nth-child(4) > .stat-card),
        &:has(.icon-purple, .icon-ec, .cust-kpi-icon.icon-leases, .kpi-icon.kpi-purple,
            .nabet-kpi-icon:not(.text-primary, .text-warning, .text-success), .rv-kpi .bi-cash-stack) {
            --tile-tone: 124 58 237;
        }
        &:is(.kpi-cyan, .mp-kpi-progress, .mpt-kpi-duration, .mpt-kpi-status-progress),
        &:has(.kpi-icon.kpi-sky, .ct-vault-kpi-icon.bg-info-subtle) { --tile-tone: 2 132 199; }
        &:has(.icon-teal) { --tile-tone: 13 148 136; }
        &:is(.kpi-review, .mp-kpi-returned, .mpt-kpi-status-returned, .accounts-tone-red, .stat-flagged),
        &:has(#disp_pending, .bgl-danger) {
            --tile-tone: 220 38 38;
        }
        body[data-theme-version="dark"] & {
            --tile-surface: rgb(32 34 44 / .62);
            --tile-tint: .18;
        }
        position: relative;
        overflow: hidden;
        border: 1px solid rgb(var(--tile-tone) / .14) !important;
        border-radius: 16px;
        background: radial-gradient(120% 90% at 100% 0%, rgb(var(--tile-tone) / var(--tile-tint)), transparent 55%),
            var(--tile-surface) !important;
        &:hover {
            border-color: rgb(var(--tile-tone) / .38) !important;
            box-shadow: var(--portal-shadow) !important;
        }

        /* One accent and one sweep, including cards that used the opposite layer order. */
        &::before, &::after {
            content: "";
            position: absolute;
            inset: 0;
            width: auto;
            height: auto;
            pointer-events: none;
            opacity: 1;
            z-index: 0;
            transform: none;
            animation: none;
            transition: none;
        }
        &::before {
            height: 3px;
            bottom: auto;
            border-radius: 0;
            background: linear-gradient(90deg, rgb(var(--tile-tone)), rgb(var(--tile-tone) / .25));
            transform-origin: left;
            transform: scaleX(.32);
        }
        &::after {
            background: var(--portal-light) -300% center / 75% 100% no-repeat;
        }
        @media (hover: hover) and (prefers-reduced-motion: no-preference) {
            &::before { transition: transform .55s ease; }
            &:hover::before { transform: scaleX(1); }
            &:hover::after {
                background-position: 420% center;
                transition: background-position var(--portal-motion);
            }
        }

        & :is(.kpi-icon, .kpi-icon-box, .fin-ic, .ai-icon > span, .s8-kpi-icon-badge,
            .usr-kpi-icon-wrap, .ro-kpi-icon-wrap, .pr-kpi-squircle, .pf-kpi-squircle,
            [class$="-kpi-icon"], [class*="-kpi-icon "], .top-row .ic,
            .card-kpi .rounded-circle, .kpi-card .rounded-circle) {
            background: linear-gradient(135deg, rgb(var(--tile-tone)), rgb(var(--tile-tone) / .72)) !important;
            border-color: transparent !important;
            color: white !important;
            box-shadow: 0 10px 20px -8px rgb(var(--tile-tone) / .6);
            & i { color: white !important; }
        }
    }
</style>
