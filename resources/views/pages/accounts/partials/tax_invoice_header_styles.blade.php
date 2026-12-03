    /* ---- Tax Invoice header (partials/tax_invoice_header) ---- */
    table.tih-logo-table td,
    table.tih-company-table td,
    table.tih-client-table td {
      font-family: "Times New Roman", Times, serif;
      font-size: 14.5px;
      line-height: 1.3;
      padding: 5px 8px;
      vertical-align: middle;
    }
    table.tih-logo-table td.tih-logo-cell { text-align: center; padding: 8px; }
    table.tih-logo-table td.tih-logo-cell img { width: 135px; height: auto; display: block; margin: 0 auto; }
    /* "TAX INVOICE" sits in the middle of its box, across and down */
    table.tih-logo-table td.tih-title-cell { text-align: center; vertical-align: middle; }
    .tih-title { color: #c00000; font-size: 30px; font-weight: bold; letter-spacing: 0.5px; }
    table.tih-company-table td.tih-lbl,
    table.tih-client-table td.tih-lbl { font-weight: bold; }
    table.tih-client-table td.tih-lbl { text-transform: uppercase; }
    .tih-strong { font-weight: bold; }
    .tih-italic { font-style: italic; }
    .tih-justify { text-align: justify; }
    table.tih-client-table td.tih-client-name { color: #c00000; font-weight: bold; }
    /* stacked under the logo row: the table above draws the dividing line, so these draw no
       top edge and are not pulled up. (A -1px overlap only works at 100% zoom: at other zooms a
       1px border renders thinner than 1px, the two lines miss each other and look doubled.) */
    table.tih-company-table,
    table.tih-client-table,
    table.ti-invoice-grid.ti-items-table,
    table.ti-invoice-grid.ti-footer-table { margin-top: 0 !important; border-top: 0 !important; }
    /* "Ofc Ph.:" spans down to the last row: the table's own bottom edge is its line
       (its cell line on top of that drew a second, slightly higher line) */
    table.tih-company-table td.tih-span-to-end { border-bottom: 0 !important; }

    /* Seal in the bank + signature box: larger (beats the shared 80px seal slot) */
    .ti-sign-box-cell { padding: 6px 8px !important; }
    .ti-sign-box-cell .invoice-seal-slot,
    .ti-sign-box-cell .invoice-seal-slot .seal-empty-space { height: 120px !important; min-height: 120px !important; margin: 0 !important; }
    .ti-sign-box-cell .invoice-seal-slot.has-caption,
    .ti-sign-box-cell .invoice-seal-slot.has-caption .seal-empty-space { height: 104px !important; min-height: 104px !important; }
    .ti-sign-box-cell img.invoice-seal-img { width: auto !important; max-width: 220px !important; max-height: 118px !important; margin: 0 auto !important; }
    .ti-sign-box-cell .invoice-seal-slot.has-caption img.invoice-seal-img { max-height: 102px !important; }
    /* Bank rows stretch to the height of the (taller) seal box: no empty band above "Name" */
    table.ti-footer-table > tbody > tr > td:first-child { height: 1px; }
    table.ti-footer-table table.ti-bank-inner-table { height: 100%; }
