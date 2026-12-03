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
    table.tih-logo-table td.tih-title-cell { text-align: center; vertical-align: top; padding-top: 18px; }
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
    table.tih-client-table { margin-top: 0 !important; border-top: 0 !important; }
