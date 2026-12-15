<style>
    :where(.account-button-effects, .quotation-button-effects, .payment-page-container, #quotationsExportModal, #quotationDossierExportModal, #confirmPaymentModal, #receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #changeReceiptBankModal, #addBankAccountModal) :is(button, a.btn, a.btn-action, a:is(.nav-link, .dropdown-item):where(.account-button-effects *), .status-tab-pill, .filter-btn-reset, a.page-link, .chip-remove-btn, .btn-clear-filters, .stepper-card, .quick-pill) {
        --control-tone: 37 99 235;
        translate: 0 0;
        transition: translate .22s cubic-bezier(.16, 1, .3, 1), box-shadow .22s ease,
            background-color .18s ease, border-color .18s ease, color .18s ease;
    }
    .quotation-page .btn-action-print { --control-tone: 124 58 237; }
    .quotation-page .btn-action-edit { --control-tone: 180 83 9; }
    .quotation-button-effects :is(.btn-action-delete, .btn-row-delete) { --control-tone: 220 38 38; }
    .quotation-button-effects :is(.btn-outline-success, .stepper-card[data-step="3"]) { --control-tone: 22 163 74; }
    .quotation-button-effects .stepper-card[data-step="2"] { --control-tone: 124 58 237; }

    :where(.account-button-effects, .quotation-button-effects, .payment-page-container, #quotationsExportModal, #quotationDossierExportModal, #confirmPaymentModal, #receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #changeReceiptBankModal, #addBankAccountModal) :is(button, a.btn, a.btn-action, a:is(.nav-link, .dropdown-item):where(.account-button-effects *), .status-tab-pill, .filter-btn-reset, a.page-link, .chip-remove-btn, .btn-clear-filters, .stepper-card, .quick-pill):not(:disabled, .disabled, [aria-disabled="true"]):is(:hover, :focus-visible) {
        translate: 0 -2px;
        box-shadow: 0 7px 15px -5px rgb(var(--control-tone) / .42) !important;
    }
    :where(.account-button-effects, .quotation-button-effects, .payment-page-container, #quotationsExportModal, #quotationDossierExportModal, #confirmPaymentModal, #receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #changeReceiptBankModal, #addBankAccountModal) :is(button, a.btn, a.btn-action, a:is(.nav-link, .dropdown-item):where(.account-button-effects *), .status-tab-pill, .filter-btn-reset, a.page-link, .chip-remove-btn, .btn-clear-filters, .stepper-card, .quick-pill):focus-visible {
        outline: 2px solid #3b82f6;
        outline-offset: 2px;
    }
    @media (prefers-reduced-motion: no-preference) {
        :where(.account-button-effects, .quotation-button-effects, .payment-page-container, #quotationsExportModal, #quotationDossierExportModal, #confirmPaymentModal, #receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #changeReceiptBankModal, #addBankAccountModal) :is(button, a.btn, a.btn-action, a:is(.nav-link, .dropdown-item):where(.account-button-effects *), .status-tab-pill, .filter-btn-reset, a.page-link, .chip-remove-btn, .btn-clear-filters, .stepper-card, .quick-pill):not(:disabled, .disabled, [aria-disabled="true"])::before {
            content: '';
            position: absolute;
            inset: 0;
            border-radius: inherit;
            background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
            pointer-events: none;
        }
        :where(.account-button-effects, .quotation-button-effects, .payment-page-container, #quotationsExportModal, #quotationDossierExportModal, #confirmPaymentModal, #receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #changeReceiptBankModal, #addBankAccountModal) :is(button, a.btn, a.btn-action, a:is(.nav-link, .dropdown-item):where(.account-button-effects *), .status-tab-pill, .filter-btn-reset, a.page-link, .chip-remove-btn, .btn-clear-filters, .stepper-card, .quick-pill):not(:disabled, .disabled, [aria-disabled="true"]):is(:hover, :focus-visible)::before {
            background-position: var(--hover-light-end);
            animation: hover-light-enter var(--hover-light-motion);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        :where(.account-button-effects, .quotation-button-effects, .payment-page-container, #quotationsExportModal, #quotationDossierExportModal, #confirmPaymentModal, #receiptsExportModal, #receiptVoucherExportModal, #ledgerExportModal, #ledgerDossierExportModal, #reportsExportModal, #changeReceiptBankModal, #addBankAccountModal) :is(button, a.btn, a.btn-action, a:is(.nav-link, .dropdown-item):where(.account-button-effects *), .status-tab-pill, .filter-btn-reset, a.page-link, .chip-remove-btn, .btn-clear-filters, .stepper-card, .quick-pill) {
            translate: none !important;
            transition: none;
        }
    }
</style>
