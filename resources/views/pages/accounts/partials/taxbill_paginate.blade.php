{{--
  Splits the "Invoice" (simple GST bill, .tb-page) into A4 sheets by measuring the real layout,
  like the Bill (partials/bill_document): each sheet is filled as far as it goes (no gap), an item
  never splits, the bank + totals block, the amount in words and the signature row each move on
  whole to the next sheet when they do not fit, and every sheet after the first repeats the
  letterhead and the column headings (not the INVOICE / Invoice No / Date strip). Shared by Receipt print (?type=taxbill) and Temp Tax Invoice print.
  Include once, after the .tb-page markup.
--}}
<script>
(function () {
  if (window.gtmsPaginateTaxbill) return;
  var MM = 96 / 25.4;
  var LIMIT_MM = 276; // printable height of one sheet (A4 297mm - 8mm top - 12mm bottom margin, rounded down)

  function frameOf(page) { return page.querySelector('.tb-frame'); }
  function natural(page) {
    var frame = frameOf(page);
    var old = frame.style.minHeight;
    frame.style.minHeight = '0';
    var h = frame.offsetHeight;
    frame.style.minHeight = old;
    return h;
  }
  function fits(page) { return natural(page) <= LIMIT_MM * MM; }
  function rows(page) { return Array.prototype.slice.call(page.querySelectorAll('table.tb-items > tbody > tr:not(.tb-filler)')); }
  function tails(page) { return Array.prototype.slice.call(frameOf(page).querySelectorAll(':scope > .tb-bottom, :scope > .tb-words, :scope > .tb-sign-row')); }

  function blankFrom(page) {
    var next = page.cloneNode(true);
    next.querySelectorAll('.tb-title-row, .tb-party-grid, table.tb-items > tbody > tr, .tb-frame > .tb-bottom, .tb-frame > .tb-words, .tb-frame > .tb-sign-row').forEach(function (el) { el.remove(); });
    next.querySelectorAll('[id]').forEach(function (el) { el.removeAttribute('id'); });
    next.classList.add('tb-page-next');
    return next;
  }

  function paginate(first) {
    if (first.dataset.paged === '1' || first.classList.contains('tb-page-next') || !first.offsetParent) return;
    first.dataset.paged = '1';
    var cur = first;
    var guard = 0;
    while (!fits(cur) && guard++ < 200) {
      var fillers = first.parentNode.querySelectorAll('table.tb-items tr.tb-filler');
      if (fillers.length) { fillers.forEach(function (f) { f.remove(); }); if (fits(cur)) break; }
      var next = blankFrom(first);
      cur.after(next);
      var frame = frameOf(next);
      // fill the sheet: the last blocks (signature, then words, then bank + totals) move on one
      // by one, each whole; items move only when the items alone do not fit
      var t = tails(cur);
      while (!fits(cur) && t.length) {
        var nextTail = frame.querySelector(':scope > .tb-bottom, :scope > .tb-words, :scope > .tb-sign-row');
        frame.insertBefore(t.pop(), nextTail);
      }
      var body = next.querySelector('table.tb-items > tbody');
      while (!fits(cur) && rows(cur).length > 1) {
        var r = rows(cur);
        body.insertBefore(r[r.length - 1], body.firstChild);
      }
      cur = next;
    }
    var pages = Array.prototype.slice.call(first.parentNode.querySelectorAll(':scope > .tb-page'));
    pages.forEach(function (p, i) {
      var table = p.querySelector('table.tb-items');
      if (table && i > 0 && !rows(p).length) { table.remove(); return; }
      // one empty row under the items takes all the spare height, so the items stay at the
      // top (a stretched table would otherwise share it out between the item rows)
      if (table) {
        table.querySelectorAll('tr.tb-filler').forEach(function (f) { f.remove(); });
        var grow = document.createElement('tr');
        grow.className = 'tb-filler tb-grow';
        grow.innerHTML = '<td></td><td></td><td></td><td></td><td></td>';
        table.tBodies[0].appendChild(grow);
        var spare = Math.floor(LIMIT_MM * MM - natural(p)) - 2;
        grow.querySelectorAll('td').forEach(function (td) { td.style.padding = '0'; td.style.height = Math.max(0, spare) + 'px'; });
      }
    });
  }

  window.gtmsPaginateTaxbill = function () {
    document.querySelectorAll('.tb-page:not(.tb-page-next)').forEach(paginate);
  };
  var run = function () { setTimeout(window.gtmsPaginateTaxbill, 0); };
  if (document.readyState === 'complete') run(); else window.addEventListener('load', run);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(run);
  window.addEventListener('beforeprint', window.gtmsPaginateTaxbill);
  // an Invoice hidden at load (Receipt print tabs) is paged as soon as it gets a size
  if (window.ResizeObserver) {
    var ro = new ResizeObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.contentRect.height > 0) { paginate(en.target); if (en.target.dataset.paged === '1') ro.unobserve(en.target); }
      });
    });
    var watch = function () { document.querySelectorAll('.tb-page:not(.tb-page-next)').forEach(function (p) { ro.observe(p); }); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watch); else watch();
  }
  document.addEventListener('click', function (e) { if (e.target.closest('.doc-switch-btn')) setTimeout(run, 50); });
})();
</script>
