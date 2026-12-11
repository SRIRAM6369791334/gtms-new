@include('pages.accounts.partials.dashboard_canvas')

<style>
    .quotation-detail-page .page-titles {
        background: transparent;
        padding-inline: 0;
        padding-top: 0;
        border: 0;
        box-shadow: none;
    }
    .quotation-detail-page .page-titles .breadcrumb {
        display: inline-flex;
        flex-wrap: wrap;
        padding: .24rem .65rem !important;
        border: 1px solid #fde68a;
        border-radius: 999px;
        color: #92400e;
        background: #fef3c7;
        font-weight: 650;
    }
    .quotation-detail-page .page-titles .breadcrumb :is(a, .active),
    .quotation-detail-page .page-titles .breadcrumb-item::before {
        color: #92400e !important;
    }
    .quotation-detail-page .breadcrumb a:hover { text-decoration: underline !important; }
    .quotation-detail-page .page-titles h4 {
        color: var(--navy-950) !important;
        flex-wrap: wrap;
        font: 700 clamp(1.2rem, .95rem + .65vw, 1.72rem)/1.28 'Sora', sans-serif;
        letter-spacing: -.025em;
    }
    .quotation-detail-page .page-titles h4 > span:not(.badge, .mono-voucher-badge) {
        font: inherit;
        letter-spacing: inherit;
    }
    .quotation-detail-page .page-titles h4 > .mono-voucher-badge {
        background: var(--accounts-surface);
        border-color: var(--ink-100);
        color: var(--navy-950);
        font-weight: 700;
    }
    .quotation-detail-page .quotation-title-icon {
        display: inline-grid;
        place-items: center;
        flex: 0 0 42px;
        width: 42px;
        height: 42px;
        border-radius: 12px;
        color: #fff;
        background: linear-gradient(135deg, #2563eb, #60a5fa);
        box-shadow: 0 8px 16px -7px rgba(37, 99, 235, .55);
        font-size: 1.12rem;
    }
    .quotation-detail-page .quotation-header-actions,
    .quotation-detail-page .sticky-floating-bar,
    .quotation-detail-page .sticky-floating-bar > div {
        flex-wrap: wrap;
    }
    .quotation-detail-page .page-titles .btn,
    .quotation-detail-page .sticky-floating-bar .btn { border-radius: 999px; }
    .quotation-detail-page:not(.quotation-button-effects) :is(.page-titles .btn, .sticky-floating-bar .btn, .btn-step-nav) {
        transition: box-shadow .18s ease, transform .18s ease, background-color .18s ease;
    }
    .quotation-detail-page:not(.quotation-button-effects) :is(.page-titles .btn, .sticky-floating-bar .btn, .btn-step-nav):hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 18px -7px rgba(30, 64, 175, .25) !important;
    }
    .quotation-detail-page :is(.btn-navy, .btn-step-nav.btn-primary) {
        background: linear-gradient(135deg, #2563eb, #1e40af);
        border-color: #1d4ed8;
        color: #fff;
    }

    .quotation-detail-page .bento-card,
    .quotation-detail-page .stepper-card {
        --section-tone: 37 99 235;
        border: 1px solid var(--accounts-edge);
        border-radius: 16px;
        background:
            radial-gradient(24rem 9rem at 100% 0%, rgb(var(--section-tone) / .13), transparent 80%),
            var(--accounts-surface);
        box-shadow: var(--accounts-shadow);
        transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    .quotation-detail-page .card-accent-navy,
    .quotation-detail-page .stepper-card[data-step="2"] { --section-tone: 124 58 237; }
    .quotation-detail-page .card-accent-sky { --section-tone: 2 132 199; }
    .quotation-detail-page .card-accent-amber { --section-tone: 217 119 6; }
    .quotation-detail-page .card-accent-emerald,
    .quotation-detail-page .stepper-card[data-step="3"] { --section-tone: 22 163 74; }
    .quotation-detail-page .bento-card:is(:hover, :focus-within) {
        border-color: rgb(var(--section-tone) / .28);
        box-shadow: 0 12px 26px -13px rgb(var(--section-tone) / .24);
    }
    .quotation-detail-page .bento-card > :is(.card-header, .border-bottom.bg-white) {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem .75rem;
        background:
            linear-gradient(90deg, rgb(var(--section-tone) / .9), rgb(var(--section-tone) / .18)) left top / 6rem 3px no-repeat !important;
        border-color: var(--ink-100) !important;
    }
    .quotation-detail-page .bento-card > .bg-white:not(.border-bottom) { background: transparent !important; }
    .quotation-detail-page .bento-card > .card-header > .d-flex { flex-wrap: wrap; }
    .quotation-detail-page .bento-card :is(h5, h6) { color: var(--navy-950) !important; }
    .quotation-detail-page .step-badge {
        border-radius: 999px;
        border-color: rgb(var(--section-tone) / .24);
        background: rgb(var(--section-tone) / .09);
        color: var(--navy-950);
        white-space: nowrap;
    }
    .quotation-detail-page .stepper-card {
        color: var(--navy-950);
        padding: .75rem .9rem;
        gap: .65rem;
    }
    .quotation-detail-page .stepper-card:is(:hover, .active) {
        border-color: rgb(var(--section-tone) / .45);
        box-shadow: 0 8px 18px -9px rgb(var(--section-tone) / .4);
    }
    .quotation-detail-page .stepper-icon-badge,
    .quotation-detail-page .stepper-card.active .stepper-icon-badge {
        background: linear-gradient(135deg, rgb(var(--section-tone)), rgb(var(--section-tone) / .7));
        border: 0;
        color: #fff;
        box-shadow: 0 7px 13px -6px rgb(var(--section-tone) / .65);
    }
    .quotation-detail-page .stepper-card.completed .stepper-icon-badge { background: #047857; }
    .quotation-detail-page .stepper-card-sub { color: var(--ink-500); }
    .quotation-detail-page .stepper-card:focus-visible,
    .quotation-detail-page .btn:focus-visible {
        outline: 2px solid #3b82f6;
        outline-offset: 3px;
    }

    .quotation-detail-page #quotationForm {
        --quotation-field-height: 44px;
        --quotation-field-padding: .75rem;
        --quotation-field-radius: 9px;
    }
    .quotation-detail-page #quotationForm .row.g-3 {
        --bs-gutter-x: 1rem;
        --bs-gutter-y: .9rem;
    }
    .quotation-detail-page #quotationForm .card-body.p-4 {
        padding: clamp(1rem, 2.4vw, 1.5rem) !important;
    }
    .quotation-detail-page #quotationForm .panel-inset {
        padding: clamp(.85rem, 1.75vw, 1.15rem);
        border-radius: 12px;
    }
    .quotation-detail-page #quotationForm .form-subsection-title {
        margin-bottom: .85rem;
        padding-bottom: .55rem;
    }
    .quotation-detail-page #quotationForm .form-label {
        color: var(--navy-950) !important;
        font-size: .78rem !important;
        line-height: 1.3;
        min-height: 1.15rem;
        margin-bottom: .35rem !important;
        text-transform: none !important;
        letter-spacing: 0 !important;
    }
    .quotation-detail-page #quotationForm .form-text {
        margin-top: .375rem !important;
        line-height: 1.4;
    }
    .quotation-detail-page #quotationForm :is(.form-control, .form-select, .select2-selection--single) {
        border-color: var(--ink-100) !important;
        background-color: var(--paper-raised) !important;
        color: var(--navy-950) !important;
        height: var(--quotation-field-height) !important;
        border-radius: var(--quotation-field-radius) !important;
        padding-block: .5rem !important;
        padding-inline-start: var(--quotation-field-padding) !important;
    }
    .quotation-detail-page #quotationForm .form-control {
        padding-inline-end: var(--quotation-field-padding) !important;
    }
    .quotation-detail-page #quotationForm .form-select {
        padding-inline-end: 2rem !important;
        background-position: right .7rem center;
        text-overflow: ellipsis;
    }
    .quotation-detail-page #quotationForm textarea.form-control {
        height: auto !important;
        padding-block: .65rem !important;
    }
    .quotation-detail-page #quotationForm .select2-selection--single {
        padding-inline-end: 2rem !important;
    }
    .quotation-detail-page #quotationForm .select2-selection__rendered {
        width: 100%;
        height: auto !important;
        min-height: 0 !important;
        padding: 0 !important;
        line-height: 1.5 !important;
        color: var(--navy-950) !important;
    }
    .quotation-detail-page #quotationForm .select2-selection__arrow {
        top: 50% !important;
        right: .65rem !important;
        height: 1.25rem !important;
        transform: translateY(-50%);
    }
    .quotation-detail-page #quotationForm .icon-input-group > .input-icon-box {
        flex: 0 0 2.5rem;
        min-width: 0;
        min-height: var(--quotation-field-height);
        border-color: var(--ink-100);
        border-radius: var(--quotation-field-radius) 0 0 var(--quotation-field-radius);
    }
    .quotation-detail-page #quotationForm .icon-input-group:focus-within > .input-icon-box,
    .quotation-detail-page #quotationForm .input-group:focus-within > .input-group-text {
        border-color: #3b82f6 !important;
    }
    .quotation-detail-page #quotationForm .icon-input-group > :is(.form-control, .form-select) {
        flex: 1 1 0;
        min-width: 0;
        border-radius: 0 var(--quotation-field-radius) var(--quotation-field-radius) 0 !important;
    }
    .quotation-detail-page #quotationForm .input-group > .form-control:not(.item-rate) {
        min-width: 0;
        border-radius: var(--quotation-field-radius) 0 0 var(--quotation-field-radius) !important;
    }
    .quotation-detail-page #quotationForm .input-group > .input-group-text {
        height: var(--quotation-field-height) !important;
        padding-block: 0 !important;
        align-items: center;
        border-color: var(--ink-100) !important;
    }
    .quotation-detail-page #quotationForm .input-group > .input-group-text:last-child {
        border-radius: 0 var(--quotation-field-radius) var(--quotation-field-radius) 0 !important;
    }
    .quotation-detail-page #quotationForm :is(.form-control, .form-select, .select2-selection--single):hover {
        border-color: #93c5fd !important;
    }
    .quotation-detail-page #quotationForm :is(.form-control, .form-select):focus,
    .quotation-detail-page #quotationForm .select2-container:is(.select2-container--focus, .select2-container--open) .select2-selection--single {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, .15) !important;
    }
    .quotation-detail-page #quotationForm :is(.form-control, .form-select).is-invalid {
        border-color: var(--bs-form-invalid-border-color, #dc3545) !important;
    }
    .quotation-detail-page :is(.panel-inset, .financial-summary-deck, .bento-card-nav-footer, .totals-summary-box) {
        background: var(--accounts-row) !important;
        border-color: var(--ink-100) !important;
    }
    .quotation-detail-page .sticky-floating-bar {
        gap: .65rem;
        background: var(--paper-raised);
        border-color: var(--ink-100);
        box-shadow: var(--accounts-shadow);
    }
    .quotation-detail-page :is(.meta-label, .form-subsection-title) { color: var(--ink-500); }
    .quotation-detail-page :is(.meta-value, .meta-value a, .table-line-items tbody td) { color: var(--navy-950); }
    .quotation-detail-page :is(.table-items, .table-line-items) thead th {
        background: rgb(var(--section-tone) / .055);
        border-bottom: 1px solid var(--ink-100);
        color: var(--ink-500);
    }
    .quotation-detail-page :is(.table-items, .table-line-items) tbody tr td {
        background: var(--accounts-row);
        transition: background-color .18s ease;
    }
    .quotation-detail-page :is(.table-items, .table-line-items) tbody tr:is(:hover, :focus-within) td {
        background-color: var(--accounts-row-hover);
    }
    .quotation-detail-page .table-items .item-main-row td:has(.item-rate) { min-width: 7.5rem; }
    .quotation-detail-page #quotationForm .table-items .item-main-row :is(.form-control, .input-group-text, .btn-catalog-picker, .item-subtotal-box) {
        height: var(--quotation-field-height) !important;
    }
    .quotation-detail-page #quotationForm .table-items .item-main-row .form-control {
        padding-block: .35rem !important;
    }
    .quotation-detail-page #quotationForm .table-items .btn-catalog-picker {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding-block: 0 !important;
        border-start-end-radius: var(--quotation-field-radius);
        border-end-end-radius: var(--quotation-field-radius);
    }
    .quotation-detail-page #quotationForm .table-items .item-subtotal-box {
        padding: 0 .65rem;
        border-radius: var(--quotation-field-radius);
    }
    .quotation-detail-page .table-items .input-group:has(.item-rate) {
        display: grid;
        grid-template-columns: 1.55rem minmax(0, 1fr);
        align-items: stretch;
    }
    .quotation-detail-page .table-items .input-group:has(.item-rate) .input-group-text {
        min-width: 0;
        width: 100%;
        justify-content: center;
        padding-inline: 0 !important;
        border: 1px solid var(--ink-100) !important;
        border-radius: var(--quotation-field-radius) 0 0 var(--quotation-field-radius) !important;
    }
    .quotation-detail-page #quotationForm .table-items .item-rate {
        width: 100%;
        min-width: 0;
        padding-inline: .35rem !important;
        border-radius: 0 var(--quotation-field-radius) var(--quotation-field-radius) 0 !important;
    }
    .quotation-detail-page #quotationForm .desc-wrapper {
        gap: .55rem;
        padding: .25rem .65rem;
    }
    .quotation-detail-page #quotationForm .desc-prefix {
        flex-shrink: 0;
        font-size: .7rem;
    }
    .quotation-detail-page #quotationForm .desc-input {
        flex: 1 1 auto;
        min-width: 0;
        padding-inline: .4rem !important;
    }

    @media (min-width: 768px) and (max-width: 991.98px) {
        .quotation-detail-page .form-stepper { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        .quotation-detail-page #quotationForm .desc-wrapper {
            flex-direction: column;
            align-items: stretch;
            gap: .15rem;
        }
        .quotation-detail-page .bento-card > :is(.card-header, .card-body.p-4, .card-footer) {
            padding-inline: 1rem !important;
        }
        .quotation-detail-page .sticky-floating-bar { padding: .65rem .8rem; }
    }
    @media (prefers-reduced-motion: reduce) {
        .quotation-detail-page :is(.bento-card, .stepper-card, .stepper-icon-badge, .btn, .table-items td, .table-line-items td) {
            transition: none !important;
        }
        .quotation-detail-page :is(.page-titles .btn, .sticky-floating-bar .btn, .btn-step-nav, .stepper-card):hover {
            transform: none;
        }
    }
</style>
