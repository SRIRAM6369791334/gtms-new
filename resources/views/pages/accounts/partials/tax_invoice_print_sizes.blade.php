    /* ---- Tax Invoice text sizes (header 15px, client name 16.5px, items 17.5px, bank 14.5px) and tighter rows ----
       Shared by the Receipt Tax Invoice (receipts/print?type=tax) and the Temp Tax Invoice
       (temp_tax/print), both #doc-tax. Include inside the page's <style>, after
       tax_invoice_header_styles. Page padding / fill rules stay in each page. */
    #doc-tax table.tih-logo-table td,
    #doc-tax table.tih-company-table td,
    #doc-tax table.tih-client-table td { font-size: 15px; padding: 2px 8px; line-height: 1.15; }
    /* company / invoice meta and client rows: roomier cells (the logo row stays tight) */
    #doc-tax table.tih-company-table td,
    #doc-tax table.tih-client-table td { padding: 4px 10px; line-height: 1.22; }
    #doc-tax table.tih-client-table td.tih-client-name { font-size: 16.5px; }
    #doc-tax table.tih-logo-table td.tih-logo-cell { padding: 2px 8px; }
    #doc-tax table.tih-logo-table td.tih-logo-cell img { width: 100px; }

    #doc-tax table.ti-items-table,
    #doc-tax table.ti-items-table :is(th, td),
    #doc-tax table.ti-items-table li { font-size: 17.5px; }
    #doc-tax table.ti-items-table :is(th, td) { padding: 3px 8px; line-height: 1.18; }
    #doc-tax table.ti-items-table td.ti-desc-cell { padding: 4px 10px; }
    #doc-tax table.ti-items-table li { margin-bottom: 0; }
    /* the item rows take any extra height; header and total rows stay tight */
    #doc-tax table.ti-items-table tr:is(.ti-table-header, .ti-subtotal-row, .ti-total-row) { height: 1px; }

    #doc-tax table.ti-footer-table,
    #doc-tax table.ti-footer-table .ti-bank-inner-table td,
    #doc-tax .ti-sign-person-title,
    #doc-tax .invoice-seal-caption { font-size: 14.5px; }
    #doc-tax table.ti-footer-table .ti-bank-inner-table td { padding: 2px 6px; }

    #doc-tax .ti-sign-box-cell .invoice-seal-slot,
    #doc-tax .ti-sign-box-cell .invoice-seal-slot .seal-empty-space { height: 116px !important; min-height: 116px !important; }
    #doc-tax .ti-sign-box-cell .invoice-seal-slot.has-caption,
    #doc-tax .ti-sign-box-cell .invoice-seal-slot.has-caption .seal-empty-space { height: 110px !important; min-height: 110px !important; }
    #doc-tax .ti-sign-box-cell img.invoice-seal-img { max-height: 114px !important; }
    #doc-tax .ti-sign-box-cell .invoice-seal-slot.has-caption img.invoice-seal-img { max-height: 108px !important; }
