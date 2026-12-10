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
  /* Print: when the Description table runs over a sheet, its side lines are drawn by the cells, not
     the table, so they stop at the last whole row instead of hanging down to the sheet's foot */
  @media print {
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) { border-left: 0 !important; border-right: 0 !important; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) > :is(thead, tbody) > tr > :is(td, th):first-child { border-left: 1px solid #000000 !important; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) > :is(thead, tbody) > tr > :is(td, th):last-child { border-right: 1px solid #000000 !important; }
    /* the top line too: the table's own top line is drawn only on its first sheet, so the column
       headings repeated on the next sheet had no line above them */
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table):has(> thead) { border-top: 0 !important; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) > thead > tr:first-child > th { border-top: 1px solid #000000 !important; }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) > thead > tr:first-child > th:first-child { border-top-left-radius: var(--inv-radius, 10px); }
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table:not(.pi-contact-table) > thead > tr:first-child > th:last-child { border-top-right-radius: var(--inv-radius, 10px); }
    /* Each sheet is filled as far as it goes (no gap under the items): the Total / SGST / CGST /
       grand-total rows stay together as one block but may start a new sheet without the last item,
       and the Reference Staff / bank / seal block (break-inside: avoid) moves on whole when it does not fit */
    :is(#doc-proforma, #doc-bill, #pi-temp) table.pi-data-table > tbody > tr.pi-total-row + tr.pi-total-row { break-before: avoid; page-break-before: avoid; }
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
<script>
  /* Proforma print, fit to one sheet: a short invoice that runs only a little past one A4 sheet
     (typically just the Reference Staff / bank / seal row spilling onto a second sheet) is scaled
     down to fit one sheet. Longer invoices (more than ~20% over) are left alone and flow over
     sheets as before. The print layout is measured by switching on the page's own @media print
     rules for a moment, just before printing. */
  (function () {
    var LIMIT_MM = 287, MAX_OVER = 1.2, MM = 96 / 25.4;

    function printRulesText() {
      var out = [];
      Array.prototype.forEach.call(document.styleSheets, function (sheet) {
        var rules; try { rules = sheet.cssRules; } catch (e) { return; }
        (function walk(list) {
          Array.prototype.forEach.call(list || [], function (r) {
            if (r.media && r.cssRules) {
              if (/\bprint\b/.test(r.media.mediaText) && !/\bscreen\b/.test(r.media.mediaText)) {
                Array.prototype.forEach.call(r.cssRules, function (inner) { if (inner.selectorText) out.push(inner.cssText); });
              }
            }
          });
        })(rules);
      });
      return out.join('\n');
    }

    function targetPage() {
      var pages = Array.prototype.filter.call(document.querySelectorAll('.pi-page'), function (p) {
        return p.querySelector('table.pi-print-flow') && p.querySelector('table.pi-data-table:not(.pi-contact-table)')
          && !p.closest('#doc-bill') && !p.querySelector('.gb-pages');
      });
      // the Receipt page holds several documents: only the one being printed counts
      pages = pages.filter(function (p) { var d = p.closest('.doc-format-container'); return !d || d.classList.contains('active-doc'); });
      return pages.length === 1 ? pages[0] : null;
    }

    function clearFit() { var s = document.getElementById('pi-fit-style'); if (s) s.remove(); }

    function fit() {
      clearFit();
      var page = targetPage(); if (!page) return;
      var sim = document.createElement('style');
      sim.textContent = printRulesText() + '\nhtml, body { width: 210mm !important; min-width: 0 !important; }';
      document.head.appendChild(sim);
      var table = page.querySelector('table.pi-print-flow');
      var oldH = table.style.height; table.style.height = 'auto';
      var h = table.getBoundingClientRect().height / MM;
      table.style.height = oldH;
      sim.remove();
      if (!(h > LIMIT_MM && h <= LIMIT_MM * MAX_OVER)) return;
      var z = Math.floor((LIMIT_MM - 1) / h * 1000) / 1000;
      var css = document.createElement('style');
      css.id = 'pi-fit-style';
      css.textContent = '@media print { .pi-page.pi-fit, .pi-fit-footer { zoom: ' + z + '; }'
        + ' .pi-page.pi-fit table.pi-print-flow { height: ' + (LIMIT_MM / z).toFixed(2) + 'mm !important; } }';
      document.head.appendChild(css);
      document.querySelectorAll('.pi-fit, .pi-fit-footer').forEach(function (el) { el.classList.remove('pi-fit', 'pi-fit-footer'); });
      page.classList.add('pi-fit');
      var scope = page.closest('.doc-format-container') || document;
      scope.querySelectorAll('.pi-fixed-footer').forEach(function (f) { f.classList.add('pi-fit-footer'); });
    }

    window.gtmsFitProforma = fit;
    window.addEventListener('beforeprint', fit);
    // print emulation / PDF export (no beforeprint event there)
    if (window.matchMedia) {
      var mq = window.matchMedia('print');
      var onMq = function (e) { if (e.matches) fit(); };
      if (mq.addEventListener) mq.addEventListener('change', onMq); else if (mq.addListener) mq.addListener(onMq);
    }
  })();
</script>
