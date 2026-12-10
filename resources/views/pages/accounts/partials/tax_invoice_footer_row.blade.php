{{--
  Tax Invoice print: when the invoice runs past one sheet, moves the bank + seal box
  (table.ti-footer-table) into the last row of the items table. Chrome keeps rows of one table
  together on a page break (Sub Total / SGST / CGST / TOTAL with the last item), but it cuts a
  separate table that follows inside the page-flow cell, so a long invoice used to split the
  bank + seal box over two sheets. As a row of the same table it moves whole (to the next sheet
  when it does not fit under the totals).
  A one-sheet invoice keeps the box where it is (there the items row stretches to fill the sheet,
  and a stretched table would share that space with the box).
  Styles: partials/tax_invoice_header_styles. Shared by Receipt print (?type=tax) and Temp Tax
  Invoice print. Include once, after #doc-tax.
--}}
<script>
(function () {
  var MM = 96 / 25.4;
  var MARGIN_MM = 4; // the print sheet is about 1mm shorter than the screen sheet: stay on the safe side

  function place(footer) {
    if (footer.closest('table.ti-items-table')) return;
    var body = footer.parentNode;
    var items = body.querySelector(':scope > table.ti-items-table');
    if (!items || !items.tBodies.length || !body.offsetParent) return;
    // natural height of the content, without the items row stretched to fill the sheet
    var oldFlex = items.style.flex;
    items.style.flex = 'none';
    var used = 0;
    Array.prototype.forEach.call(body.children, function (el) { used += el.offsetHeight; });
    var room = body.clientHeight;
    items.style.flex = oldFlex;
    if (used <= room - MARGIN_MM * MM) return; // fits on one sheet
    var row = document.createElement('tr');
    row.className = 'ti-footer-row';
    var cell = document.createElement('td');
    cell.colSpan = 2;
    row.appendChild(cell);
    items.tBodies[0].appendChild(row);
    cell.appendChild(footer);
  }
  function run() { document.querySelectorAll('#doc-tax table.ti-footer-table').forEach(place); }

  if (document.readyState === 'complete') run(); else window.addEventListener('load', run);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(run);
  window.addEventListener('beforeprint', run);
  // Receipt print: the Tax Invoice tab may be hidden at load
  document.addEventListener('click', function (e) { if (e.target.closest('.doc-switch-btn')) setTimeout(run, 50); });
})();
</script>
