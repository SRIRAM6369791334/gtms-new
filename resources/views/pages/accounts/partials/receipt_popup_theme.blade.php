<style>
    .proforma-directory,
    .receipt-detail-page,
    .receipt-invoice-editor,
    .ledger-page,
    .reports-page,
    #receiptsExportModal,
    #receiptVoucherExportModal,
    #ledgerExportModal,
    #ledgerDossierExportModal,
    #reportsExportModal,
    #changeReceiptBankModal,
    #rgpModal {
        --proforma-mint: #def5ee;
        --proforma-mint-ink: #0f6656;
        --proforma-lavender: #eae5ff;
        --proforma-lavender-ink: #4930a3;
        --proforma-gradient: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
        --proforma-modal-surface: var(--paper-raised, #fff);
    }
    :is(.proforma-directory, .receipt-detail-page) [title="Choose Invoice Format"] + .dropdown-menu {
        min-width: 13rem;
        padding: .4rem;
        border: 1px solid var(--ink-100);
        border-radius: 12px;
        background: var(--proforma-gradient), var(--proforma-modal-surface);
    }
    :is(.proforma-directory, .receipt-detail-page) [title="Choose Invoice Format"] + .dropdown-menu .dropdown-item {
        display: flex;
        align-items: center;
        gap: .5rem;
        padding: .35rem .5rem !important;
        border-radius: 7px;
        color: var(--navy-950);
        font-weight: 600;
    }
    :is(.proforma-directory, .receipt-detail-page) [title="Choose Invoice Format"] + .dropdown-menu .dropdown-item:is(:hover, :focus-visible) {
        background: var(--proforma-mint);
        color: var(--proforma-mint-ink);
    }
    :is(.proforma-directory, .receipt-detail-page) [title="Choose Invoice Format"] + .dropdown-menu .dropdown-item > i {
        display: grid;
        place-items: center;
        flex: 0 0 1.65rem;
        height: 1.65rem;
        margin: 0 !important;
        border-radius: 6px;
        background: var(--proforma-lavender);
        color: var(--proforma-lavender-ink) !important;
    }
    :is(.proforma-directory, .receipt-detail-page) [title="Choose Invoice Format"] + .dropdown-menu li:nth-child(even) i {
        background: var(--proforma-mint);
        color: var(--proforma-mint-ink) !important;
    }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-content { max-height: calc(100dvh - 2 * var(--bs-modal-margin, .5rem)); }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-body {
        overflow-y: auto;
        background: var(--proforma-gradient), var(--proforma-modal-surface) !important;
    }
    :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: .65rem;
        margin-inline: 0;
    }
    :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] > div { width: auto; margin: 0; padding: 0; }
    :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] .flex-grow-1 { min-width: 0; }
    :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] .justify-content-between { flex-wrap: wrap; gap: .3rem; }
    @media (max-width: 767.98px) {
        :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 575.98px) {
        :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) :is(.modal-header, .modal-body, .modal-footer) { padding-inline: 1rem !important; }
        :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] .export-format-card { padding: .55rem; }
        :is(#receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) [id$="_formats"] .fmt-icon-box { width: 28px; height: 28px; }
        :is(#receiptVoucherExportModal_btn_download, #ledgerExportModal_btn_download, #ledgerDossierExportModal_btn_download, #reportsExportModal_btn_download) { min-width: 0 !important; }
    }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header {
        gap: .65rem;
        background: var(--proforma-gradient), var(--proforma-modal-surface) !important;
    }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header > div { min-width: 0; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header .rounded-circle {
        flex: 0 0 36px;
        border-radius: 9px !important;
        background: var(--proforma-mint) !important;
    }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header .rounded-circle i { color: var(--proforma-mint-ink) !important; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-title { color: var(--navy-950) !important; overflow-wrap: anywhere; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header small { color: var(--ink-500) !important; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header .btn-close { flex-shrink: 0; filter: none; }
    body[data-theme-version="dark"] :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .modal-header .btn-close { filter: invert(1); }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) :is(.modal-body > .form-label, .export-configuration .form-label) { color: var(--navy-950) !important; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .export-configuration .input-group { flex-wrap: nowrap; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) input[id$="_filename"] { min-width: 0; min-height: 42px; border-radius: 0; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .export-configuration .input-group-text {
        justify-content: center;
        min-width: 2.55rem;
        border-color: var(--ink-100);
        background: var(--proforma-mint) !important;
        color: var(--proforma-mint-ink) !important;
    }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .export-configuration .input-group-text[id$="_extension"] {
        background: var(--proforma-lavender) !important;
        color: var(--proforma-lavender-ink) !important;
    }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .export-notice { flex-wrap: wrap; gap: .45rem; color: var(--ink-500) !important; }
    :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal) .export-notice .badge { background: var(--proforma-lavender) !important; color: var(--proforma-lavender-ink) !important; }
    #rgpModal {
        --rgp-inset: clamp(.85rem, 2vw, 1.25rem);
        align-items: center;
        padding-block: 3dvh;
    }
    #rgpModal .rgp-box {
        display: flex;
        flex-direction: column;
        max-width: 1040px;
        max-height: 94dvh;
        overflow: hidden;
        border-radius: 16px;
        background: var(--proforma-modal-surface);
        color: var(--navy-950);
    }
    #rgpModal :is(.rgp-head, .rgp-foot) {
        flex: 0 0 auto;
        padding: .9rem var(--rgp-inset);
        border-color: var(--ink-100);
    }
    #rgpModal .rgp-head { background: var(--proforma-gradient); }
    #rgpModal .rgp-head h5 { color: var(--navy-950); }
    #rgpModal .rgp-sub { margin-top: .35rem; color: var(--ink-500); overflow-wrap: anywhere; }
    #rgpModal .rgp-x { flex: 0 0 30px; height: 30px; border-radius: 8px; background: var(--proforma-lavender); color: var(--proforma-lavender-ink); }
    #rgpModal .rgp-types { padding: .7rem var(--rgp-inset); gap: .45rem; }
    #rgpModal .rgp-types label { padding: .35rem .75rem; border-radius: 8px; border-color: var(--ink-100); }
    #rgpModal .rgp-types label:has(input:checked),
    #rgpModal .rgp-types input:checked + span { background: var(--proforma-lavender); color: var(--proforma-lavender-ink); }
    #rgpModal .rgp-types label:has(input:checked) { border-color: #b9abef; }
    #rgpModal :is(.rgp-body, .rgp-form, .rgp-pick) {
        min-height: 0;
        max-height: none;
        padding: .75rem var(--rgp-inset) 1rem;
        overflow: auto;
        overscroll-behavior: contain;
    }
    #rgpModal .rgp-table { min-width: 39rem; }
    #rgpModal .rgp-table th { background: var(--proforma-lavender); color: var(--proforma-lavender-ink); }
    #rgpModal .rgp-table :is(th, td) { padding: .55rem .65rem; border-bottom-color: var(--ink-100); }
    #rgpModal .rgp-table .rgp-group td { background: var(--proforma-mint); color: var(--proforma-mint-ink); }
    #rgpModal .rgp-table :is(.rgp-current, tbody tr:not(.rgp-group):hover) td { background: rgb(167 139 250 / .12); }
    #rgpModal .rgp-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .8rem 1rem; }
    #rgpModal .rgp-grid label { margin-bottom: .35rem; color: var(--ink-500); }
    #rgpModal .rgp-grid input { min-height: 40px; border-radius: 8px; background: var(--proforma-modal-surface); color: var(--navy-950); }
    #rgpModal .rgp-info { padding: .8rem .9rem; margin-bottom: .95rem; background: var(--proforma-gradient); }
    #rgpModal .rgp-docs-row { gap: .65rem; margin-bottom: 1rem; }
    #rgpModal :is(.rgp-doc, .rgp-docbtn) { min-width: 0; padding: .7rem .85rem; overflow-wrap: anywhere; }
    #rgpModal .rgp-docbtn.is-active { border-color: #9b89df; background: var(--proforma-lavender); }
    #rgpModal .rgp-btn { min-height: 38px; border-radius: 8px; }
    #rgpModal .rgp-btn.primary { border-color: #3730a3; background: linear-gradient(135deg, #4f46e5, #3730a3); }
    #rgpModal .rgp-ic { width: 30px; height: 29px; border-radius: 7px; }
    #rgpModal .rgp-ic:not(.rgp-ic-edit) { background: var(--proforma-mint); color: var(--proforma-mint-ink); }
    #rgpModal :is(.rgp-btn, .rgp-doc, .rgp-docbtn, .rgp-ic, .rgp-x):not(:disabled):is(:hover, :focus-visible) {
        box-shadow: 0 6px 13px -5px rgb(79 70 229 / .45);
    }
    @media (prefers-reduced-motion: no-preference) {
        :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #rgpModal, #appPaymentHistoryModal, #changeReceiptBankModal, .receipt-detail-page, .receipt-invoice-editor, .ledger-page, .reports-page, #detailedChartModal) :is(button, a.btn, .ei-switch a, .rgp-doc, .rgp-ic, .export-format-card) {
            --popup-light: 139 92 246;
            --popup-light-strength: .4;
            position: relative;
        }
        :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #rgpModal, #appPaymentHistoryModal, #changeReceiptBankModal, .receipt-detail-page, .receipt-invoice-editor, .ledger-page, .reports-page, #detailedChartModal) :is(.rgp-btn.primary, .btn-navy, .btn-primary) {
            --popup-light: 255 255 255;
            --popup-light-strength: .85;
        }
        :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #rgpModal, #appPaymentHistoryModal, #changeReceiptBankModal, .receipt-detail-page, .receipt-invoice-editor, .ledger-page, .reports-page, #detailedChartModal) :is(button, a.btn, .ei-switch a, .rgp-doc, .rgp-ic, .export-format-card):not(:disabled, .disabled, [aria-disabled="true"])::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: linear-gradient(112deg, transparent 8%, rgb(var(--popup-light) / var(--popup-light-strength)) 50%, transparent 92%) -105% center / 55% 100% no-repeat;
            pointer-events: none;
            transition: background-position .65s ease;
        }
        :is(#receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #rgpModal, #appPaymentHistoryModal, #changeReceiptBankModal, .receipt-detail-page, .receipt-invoice-editor, .ledger-page, .reports-page, #detailedChartModal) :is(button, a.btn, .ei-switch a, .rgp-doc, .rgp-ic, .export-format-card):not(:disabled, .disabled, [aria-disabled="true"]):is(:hover, :focus-visible)::before {
            background-position: 210% center;
        }
        #rgpModal :is(.rgp-btn, .rgp-doc, .rgp-docbtn, .rgp-ic, .rgp-x) { transition: translate .2s ease, box-shadow .2s ease; }
        #rgpModal :is(.rgp-btn, .rgp-doc, .rgp-docbtn, .rgp-ic, .rgp-x):not(:disabled):is(:hover, :focus-visible) { translate: 0 -2px; }
    }
    @media (max-width: 575.98px) {
        #rgpModal .rgp-grid { grid-template-columns: minmax(0, 1fr); }
        #rgpModal .rgp-foot .rgp-count { flex-basis: 100%; }
    }
</style>
