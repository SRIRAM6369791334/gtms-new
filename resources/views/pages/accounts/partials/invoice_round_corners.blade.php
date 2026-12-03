{{--
  Rounded corners for the bordered tables on every invoice / quotation print
  (Proforma, Tax, Temp Proforma, Temp Tax, Receipt invoices, NABET invoices,
  Quotation).

  Include AFTER the page's own <style> so these rules win.
  A rounded border needs border-collapse: separate, so each cell draws only
  its right and bottom line; the table draws the outer box. Lines stay 1px.

  Tax invoices are several tables stacked into one grid (header / client /
  items / footer): only the outer corners of the whole block are rounded.
--}}
<style>
  :root { --inv-radius: 10px; --inv-line: #000000; }

  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) {
    border-collapse: separate !important;
    border-spacing: 0 !important;
    border: 1px solid var(--inv-line);
    border-radius: var(--inv-radius);
    overflow: hidden;
    /* some pages pad the table itself (e.g. "table.pi-bank-table, ... td { padding }");
       with separate borders that leaves a gap between row lines and the outer box */
    padding: 0 !important;
  }

  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) > :is(thead, tbody, tfoot) > tr > :is(td, th),
  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) > tr > :is(td, th) {
    border-top: 0;
    border-left: 0;
    border-right: 1px solid var(--inv-line);
    border-bottom: 1px solid var(--inv-line);
  }
  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) > :is(thead, tbody, tfoot) > tr > :is(td, th):last-child,
  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) > tr > :is(td, th):last-child {
    border-right: 0;
  }
  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) > :is(thead, tbody, tfoot):last-child > tr:last-child > :is(td, th),
  table:is(.pi-data-table, .pi-bank-table, .ti-invoice-grid, .boxed, .consignee-table, .cost-table, .account-table) > tr:last-child > :is(td, th) {
    border-bottom: 0;
  }

  /* Bank / account details: only as wide as the text (no empty space on the right) */
  table.pi-bank-table,
  table.account-table { width: auto !important; max-width: 100%; }

  /* Tax invoice: stacked tables form one box */
  table.ti-invoice-grid.ti-header-table { border-bottom-left-radius: 0; border-bottom-right-radius: 0; }
  table.ti-invoice-grid.ti-client-table,
  table.ti-invoice-grid.ti-items-table { border-radius: 0; }
  table.ti-invoice-grid.ti-header-table ~ table.ti-invoice-grid.ti-footer-table,
  table.ti-invoice-grid.ti-items-table ~ table.ti-invoice-grid.ti-footer-table { border-top-left-radius: 0; border-top-right-radius: 0; }
  table.ti-invoice-grid.ti-items-table:last-child { border-bottom-left-radius: var(--inv-radius); border-bottom-right-radius: var(--inv-radius); }

  /* NABET: items table continues into the amount-in-words box */
  table.boxed:has(+ .words-box) { border-bottom-left-radius: 0; border-bottom-right-radius: 0; }
  table.boxed + .words-box { border-radius: 0 0 var(--inv-radius) var(--inv-radius); }
  .bank-box { border-radius: var(--inv-radius); }
</style>
