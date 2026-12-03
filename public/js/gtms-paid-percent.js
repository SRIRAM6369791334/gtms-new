/*
 * Payment steps (all modules): show how much of the quoted value is paid.
 * Any form with inputs named "product_value" and "paid_amount" gets a small
 * "40% paid · ₹30,000.00 pending" line under the Paid Amount field, updated as the user types.
 * Hidden when the fee is waived (payment_status = free).
 */
(function () {
  'use strict';
  var inr = function (n) {
    return '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  function attach(form) {
    var val = form.querySelector('[name="product_value"]');
    var paid = form.querySelector('[name="paid_amount"]');
    if (!val || !paid || paid.dataset.pctBound) return;
    paid.dataset.pctBound = '1';

    var box = document.createElement('div');
    box.className = 'gtms-paid-pct small mt-1';
    box.setAttribute('aria-live', 'polite');
    box.innerHTML = '<div class="d-flex justify-content-between gap-2"><span class="gtms-paid-pct-text fw-semibold"></span><span class="gtms-paid-pct-rest text-muted"></span></div>' +
      '<div class="progress mt-1" style="height:5px;"><div class="progress-bar" role="progressbar" style="width:0%"></div></div>';
    // place it after the input (or after its input-group)
    var anchor = paid.closest('.input-group') || paid;
    anchor.parentNode.insertBefore(box, anchor.nextSibling);

    var text = box.querySelector('.gtms-paid-pct-text');
    var rest = box.querySelector('.gtms-paid-pct-rest');
    var bar = box.querySelector('.progress-bar');
    var status = form.querySelector('[name="payment_status"]');

    function update() {
      var free = status && (status.type === 'radio'
        ? (form.querySelector('[name="payment_status"]:checked') || {}).value === 'free'
        : status.value === 'free');
      var v = parseFloat(val.value) || 0, p = parseFloat(paid.value) || 0;
      if (free || v <= 0) { box.style.display = 'none'; return; }
      box.style.display = '';
      var pct = Math.max(0, Math.round((p / v) * 1000) / 10);
      var over = p > v;
      text.textContent = (pct > 100 ? '100+' : pct) + '% paid';
      text.className = 'gtms-paid-pct-text fw-semibold ' + (over ? 'text-danger' : pct >= 100 ? 'text-success' : pct > 0 ? 'text-primary' : 'text-muted');
      rest.textContent = over ? 'Paid is more than the quoted value' : (v - p > 0 ? inr(v - p) + ' pending' : 'Fully paid');
      bar.style.width = Math.min(100, pct) + '%';
      bar.className = 'progress-bar ' + (over ? 'bg-danger' : pct >= 100 ? 'bg-success' : 'bg-primary');
    }
    ['input', 'change'].forEach(function (ev) {
      val.addEventListener(ev, update);
      paid.addEventListener(ev, update);
    });
    form.addEventListener('change', function (e) { if (e.target.name === 'payment_status') update(); });
    // some pages fill the paid amount with preset buttons (Full / Half)
    form.addEventListener('click', function () { setTimeout(update, 0); });
    update();
  }

  function scan() { document.querySelectorAll('form').forEach(attach); }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', scan); else scan();
})();
