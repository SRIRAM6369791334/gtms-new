{{--
  Proforma Invoice print: text sizes, seal size and spacing, shared by
  Temp Proforma (temp_proforma/print, <body id="pi-temp">) and the Receipt
  Proforma (receipts/print?type=proforma, #doc-proforma) so both print the same. The Bill
  (partials/bill_document: Receipt ?type=bill #doc-bill, and Temp Bill #pi-temp) uses them too.
  Include AFTER the page's own <style>. The :is(#doc-proforma, #doc-bill, #pi-temp) prefix
  carries an id, so these rules win over the pages' and the seal modal's rules.
--}}
<style>
  /* Header (letterhead): tighter lines */
  :is(#doc-proforma, #doc-bill, #pi-temp) .gtms-letterhead-title { line-height: 1.12; margin: 0 0 2px 0; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .gtms-letterhead-accreditation { line-height: 1.2; margin-bottom: 2px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .gtms-letterhead-address { line-height: 1.22; margin-bottom: 2px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .gtms-letterhead-contact { line-height: 1.25; }

  /* Sub: and Ref: */
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-sub-ref-table tr.pi-sub-line td,
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-sub-ref-table tr.pi-ref-line td { font-size: 17.5px; }

  /* Description table (Sl. No. / Description / Amount and the total rows): all text */
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table),
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) :is(th, td) { font-size: 17.5px; }

  /* Reference staff, Account Details and the text above / below the seal */
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-signature-area { font-size: 15.5px; align-items: flex-end; gap: 16px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-left { flex: 1 1 auto; min-width: 0; align-self: stretch; display: flex; flex-direction: column; justify-content: space-between; gap: 6px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-left .pi-accounts-section { margin: 0; font-size: 15.5px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-accounts-title { font-size: 15.5px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-bank-table,
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-bank-table td { font-size: 15.5px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-bank-table td { padding: 2px 7px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box { flex: 0 0 auto; min-width: 210px; margin-right: 10px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .sign-title { font-size: 15.5px; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .invoice-seal-caption { font-size: 15.5px; line-height: 1.2; }

  /* Seal: larger (146px; was 172px, trimmed so the 8mm top gap below still fits one A4 page) */
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot,
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot .seal-empty-space { height: 146px !important; min-height: 146px !important; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot.has-caption,
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot.has-caption .seal-empty-space { height: 116px !important; min-height: 116px !important; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box img.invoice-seal-img { width: auto !important; max-width: 260px !important; max-height: 144px !important; }
  :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot.has-caption img.invoice-seal-img { max-height: 114px !important; }
  /* Bill / Temp Bill: a little smaller than the Proforma seal so the bill stays on one page */
  :is(#doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot,
  :is(#doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot .seal-empty-space { height: 142px !important; min-height: 142px !important; }
  :is(#doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot.has-caption,
  :is(#doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot.has-caption .seal-empty-space { height: 110px !important; min-height: 110px !important; }
  :is(#doc-bill, #pi-temp) .pi-sign-box img.invoice-seal-img { max-height: 140px !important; }
  :is(#doc-bill, #pi-temp) .pi-sign-box .invoice-seal-slot.has-caption img.invoice-seal-img { max-height: 108px !important; }

  /* Single 1px grid lines: the Receipt page's "#doc-proforma table.pi-data-table td { border: 1px solid }"
     (id selector) beat invoice_round_corners, so with separate borders every cell drew its own box
     and lines doubled. Same rule as invoice_round_corners, with the id so it wins. */
  :is(#doc-proforma, #doc-bill, #pi-temp) table:is(.pi-data-table, .pi-bank-table) { border: 1px solid #000000; }
  :is(#doc-proforma, #doc-bill, #pi-temp) table:is(.pi-data-table, .pi-bank-table) > :is(thead, tbody, tfoot) > tr > :is(td, th) {
    border-top: 0; border-left: 0; border-right: 1px solid #000000; border-bottom: 1px solid #000000;
  }
  :is(#doc-proforma, #doc-bill, #pi-temp) table:is(.pi-data-table, .pi-bank-table) > :is(thead, tbody, tfoot) > tr > :is(td, th):last-child { border-right: 0; }
  :is(#doc-proforma, #doc-bill, #pi-temp) table:is(.pi-data-table, .pi-bank-table) > :is(thead, tbody, tfoot):last-child > tr:last-child > :is(td, th) { border-bottom: 0; }

  /* Print: keep the whole invoice on one A4 page */
  @media print {
    :is(#doc-proforma, #doc-bill, #pi-temp) .gtms-letterhead-logo img { height: 96px !important; max-height: 96px !important; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-signature-area { margin: 6px 0 0 0; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-doc-title { margin-bottom: 6px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-footer-banner { margin-top: 6px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .gtms-letterhead { margin-bottom: 4px; }
    /* Top gap 8mm on every printed page: at 2mm office printers cut off the top of the letterhead
       (they cannot print within ~5mm of the paper edge) */
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-print-top-space { height: 8mm; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-sign-box .sign-title { margin-bottom: 2px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) th { padding: 3px 5px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) td { padding: 3px 6px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-footer-banner { padding-top: 7px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-footer-banner li + li { margin-top: 3px; }
    /* Pinned footer: keep its red top line 6px inside the pinned box (same total height as the
       tfoot spacer), so print previews that clip the box's top edge still draw the line */
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-fixed-footer { padding-top: 6px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) .pi-fixed-footer .pi-footer-banner { margin-top: 0; border-top: 1px solid #ba1b1f; }

    /* One-page invoice: the page-flow table is one sheet tall and the extra height goes to the
       signature row (Reference Staff / Account Details / seal), which sits at the bottom, just above
       the footer. So the free space shows above "Reference Staff" instead of under Account Details.
       A longer invoice is taller than the sheet, gets no extra height and flows as before. */
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-print-flow { height: 287mm; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-print-flow > tbody > tr:not(.pi-sig-row) { height: 1px; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-print-flow > tbody > tr.pi-sig-row > td { vertical-align: bottom !important; }

  }
</style>
<script>
  /* Chrome places the pinned (position: fixed) print footer using the page's current scroll.
     On a one-page invoice printed after scrolling down, the footer falls off the sheet and is
     not printed. Scroll to the top while printing and put the scroll back afterwards. */
  (function () {
    var savedY = null;
    window.addEventListener('beforeprint', function () {
      if (savedY === null) { savedY = window.scrollY; }
      window.scrollTo(0, 0);
    });
    window.addEventListener('afterprint', function () {
      if (savedY !== null) { window.scrollTo(0, savedY); savedY = null; }
    });
  })();
</script>
