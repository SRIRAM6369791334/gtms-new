{{--
  Group print popup. A click on any receipt Print / View link
  (accounts/receipts/{id}/print) first lists every invoice of the same project
  group (Common ID: Lease → Mining → Environment → PPT → EC → DGPS → Drone).
  Print one, or tick several / all and make ONE invoice of them: one letterhead,
  one Description row per application (its part payments added), one Total and GST,
  a new PI / TI / Invoice number (accounts/receipts/combined-invoice). The same
  selection keeps the same number. Date and header fields can be changed first.
  Printing one invoice (Print this one only / Print selected (1)) first asks which document
  to open: Proforma Invoice, Tax Invoice, Invoice or Bill of that receipt. The combined invoice
  form asks the same (Open which document?).
  A receipt alone in its group opens the popup as well (one row), so every print link works the same way.
  Include once per page.
--}}
<style>
  .rgp-backdrop { position: fixed; inset: 0; background: rgba(15, 23, 42, .55); z-index: 10850; display: none; align-items: flex-start; justify-content: center; padding: 4vh 12px; overflow-y: auto; }
  .rgp-backdrop.open { display: flex; }
  .rgp-box { background: #fff; border-radius: 10px; width: 100%; max-width: 980px; box-shadow: 0 20px 50px rgba(0,0,0,.3); font-size: 13px; color: #0f172a; }
  .rgp-head { display: flex; align-items: flex-start; gap: 12px; padding: 14px 18px; border-bottom: 1px solid #e2e8f0; }
  .rgp-head h5 { margin: 0; font-size: 16px; font-weight: 700; color: #1e3a8a; }
  .rgp-sub { color: #64748b; font-size: 12px; margin-top: 2px; }
  .rgp-x { margin-left: auto; border: 0; background: none; font-size: 22px; line-height: 1; color: #64748b; cursor: pointer; }
  .rgp-types { display: flex; flex-wrap: wrap; gap: 6px; padding: 10px 18px 0; align-items: center; }
  .rgp-types label { border: 1px solid #cbd5e1; border-radius: 999px; padding: 3px 12px; cursor: pointer; font-weight: 600; font-size: 12px; margin: 0; }
  .rgp-types input { display: none; }
  .rgp-types input:checked + span { color: #fff; }
  .rgp-types label:has(input:checked) { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }
  .rgp-body { padding: 10px 18px; max-height: 58vh; overflow-y: auto; }
  .rgp-table { width: 100%; border-collapse: collapse; }
  .rgp-table th { position: sticky; top: 0; background: #f1f5f9; text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .03em; color: #475569; padding: 7px 8px; border-bottom: 1px solid #e2e8f0; }
  .rgp-table td { padding: 7px 8px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
  .rgp-table tr.rgp-current td { background: #eff6ff; }
  .rgp-table tr.rgp-group td { background: #f8fafc; font-weight: 700; color: #1e3a8a; font-size: 12px; padding-top: 9px; }
  .rgp-table input[type=checkbox] { width: 16px; height: 16px; cursor: pointer; vertical-align: middle; }
  .rgp-num { font-family: ui-monospace, SFMono-Regular, Consolas, monospace; font-size: 12px; }
  .rgp-amt { text-align: right; white-space: nowrap; font-weight: 600; }
  .rgp-tag { display: inline-block; font-size: 10px; font-weight: 700; color: #1d4ed8; background: #dbeafe; border-radius: 4px; padding: 1px 6px; margin-left: 6px; }
  .rgp-foot { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 12px 18px; border-top: 1px solid #e2e8f0; }
  .rgp-foot .rgp-count { color: #475569; margin-right: auto; }
  .rgp-btn { border: 1px solid #cbd5e1; background: #fff; color: #0f172a; border-radius: 6px; padding: 7px 14px; font-weight: 600; font-size: 13px; cursor: pointer; }
  .rgp-btn.primary { background: #1e3a8a; border-color: #1e3a8a; color: #fff; }
  .rgp-btn:disabled { opacity: .5; cursor: not-allowed; }
  .rgp-msg { padding: 24px; text-align: center; color: #64748b; }
  .rgp-act { text-align: center; white-space: nowrap; width: 84px; }
  .rgp-ic { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 26px; border: 1px solid #cbd5e1; border-radius: 5px; color: #475569; text-decoration: none; font-size: 14px; margin: 0 2px; background: #fff; }
  .rgp-ic:hover { background: #f1f5f9; color: #1e3a8a; }
  .rgp-ic-edit { border-color: #f59e0b; color: #b45309; }
  .rgp-form { padding: 12px 18px; display: none; }
  .rgp-form.show { display: block; }
  .rgp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 14px; }
  .rgp-grid .full { grid-column: 1 / -1; }
  .rgp-grid label { display: block; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 3px; }
  .rgp-grid input { width: 100%; border: 1px solid #cbd5e1; border-radius: 6px; padding: 6px 9px; font-size: 13px; }
  .rgp-grid input:focus { outline: 2px solid #93c5fd; border-color: #3b82f6; }
  .rgp-diff { font-size: 11px; color: #b45309; margin-top: 2px; }
  .rgp-info { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 9px 12px; margin-bottom: 12px; line-height: 1.6; }
  .rgp-info b { color: #1e3a8a; }
  .rgp-err { color: #b91c1c; font-size: 12px; margin-top: 8px; }
  .rgp-pick { padding: 16px 18px; display: none; }
  .rgp-pick.show { display: block; }
  .rgp-pick-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
  .rgp-doc { display: flex; flex-direction: column; gap: 2px; text-align: left; border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 14px; background: #fff; cursor: pointer; color: #0f172a; text-decoration: none; }
  .rgp-doc:hover, .rgp-doc:focus { border-color: #1e3a8a; background: #eff6ff; outline: none; }
  .rgp-doc.is-default { border-color: #1e3a8a; box-shadow: 0 0 0 2px rgba(30,58,138,.15); }
  .rgp-doc b { font-size: 14px; color: #1e3a8a; }
  .rgp-doc span { font-size: 12px; color: #64748b; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; }
  @media (max-width: 575px) { .rgp-pick-grid { grid-template-columns: 1fr; } }
  .rgp-docs-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 12px; }
  .rgp-docs-row .rgp-docbtn { display: flex; flex-direction: column; align-items: flex-start; gap: 1px; border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 10px; cursor: pointer; margin: 0; background: #fff; text-align: left; width: 100%; position: relative; }
  .rgp-docs-row .rgp-docbtn:hover { border-color: #93c5fd; background: #f8fafc; }
  .rgp-docs-row .rgp-docbtn.is-active { border-color: #1e3a8a; background: #eff6ff; box-shadow: 0 0 0 2px rgba(30,58,138,.2); }
  .rgp-docs-row .rgp-docbtn.is-active::after { content: '\2713'; position: absolute; top: 6px; right: 9px; font-weight: 700; color: #1e3a8a; font-size: 13px; }
  .rgp-docs-row b { font-size: 13px; color: #1e3a8a; }
  .rgp-docs-row span { font-size: 11px; color: #64748b; font-family: ui-monospace, SFMono-Regular, Consolas, monospace; }
  .rgp-docs-title { font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: .03em; margin-bottom: 5px; }
  @media (max-width: 767px) { .rgp-docs-row { grid-template-columns: repeat(2, 1fr); } }
</style>

<div class="rgp-backdrop" id="rgpModal" role="dialog" aria-modal="true" aria-labelledby="rgpTitle">
  <div class="rgp-box">
    <div class="rgp-head">
      <div>
        <h5 id="rgpTitle">Invoices of this application group</h5>
        <div class="rgp-sub" id="rgpSub"></div>
      </div>
      <button type="button" class="rgp-x" data-rgp-close aria-label="Close">&times;</button>
    </div>
    <div class="rgp-types" id="rgpTypes">
      <label><input type="radio" name="rgpType" value="proforma"><span>Proforma Invoice</span></label>
      <label><input type="radio" name="rgpType" value="tax"><span>Tax Invoice</span></label>
      <label><input type="radio" name="rgpType" value="taxbill"><span>Invoice</span></label>
      <label><input type="radio" name="rgpType" value="bill"><span>Bill</span></label>
    </div>
    <div class="rgp-body" id="rgpBody"><div class="rgp-msg">Loading…</div></div>
    <div class="rgp-form" id="rgpForm"></div>
    <div class="rgp-pick" id="rgpPick"></div>
    <div class="rgp-foot" id="rgpFootList">
      <span class="rgp-count" id="rgpCount"></span>
      <button type="button" class="rgp-btn" data-rgp-close>Cancel</button>
      <button type="button" class="rgp-btn" id="rgpOne">Print this one only</button>
      <button type="button" class="rgp-btn primary" id="rgpSelected" disabled>Make one invoice</button>
    </div>
    <div class="rgp-foot" id="rgpFootPick" style="display:none">
      <span class="rgp-count" id="rgpPickNote"></span>
      <button type="button" class="rgp-btn" id="rgpPickBack">&larr; Back</button>
    </div>
    <div class="rgp-foot" id="rgpFootForm" style="display:none">
      <span class="rgp-count" id="rgpFormNote"></span>
      <button type="button" class="rgp-btn" id="rgpBack">&larr; Back</button>
      <button type="button" class="rgp-btn primary" id="rgpCreate">Create &amp; open</button>
    </div>
  </div>
</div>

<script>
(function () {
  if (window.__rgpReady) return;
  window.__rgpReady = true;

  var modal = document.getElementById('rgpModal');
  var body = document.getElementById('rgpBody');
  var sub = document.getElementById('rgpSub');
  var countEl = document.getElementById('rgpCount');
  var btnSel = document.getElementById('rgpSelected');
  var btnOne = document.getElementById('rgpOne');
  var groupUrl = @json(route('accounts.receipts.group', ['receipt' => '__ID__']));
  var prefillUrl = @json(route('accounts.receipts.combined-invoice.prefill'));
  var storeUrl = @json(route('accounts.receipts.combined-invoice.store'));
  var csrf = @json(csrf_token());
  var formEl = document.getElementById('rgpForm');
  var footList = document.getElementById('rgpFootList');
  var footForm = document.getElementById('rgpFootForm');
  var formNote = document.getElementById('rgpFormNote');
  var btnCreate = document.getElementById('rgpCreate');
  var typesEl = document.getElementById('rgpTypes');
  var numberCol = { proforma: 'proforma', tax: 'tax', taxbill: 'taxbill', bill: null };
  var cache = {};
  var state = { id: null, href: null, rows: [] };

  // /accounts/receipts/{id}/print links (not the combined page)
  // A View link marked data-rgp-receipt (PI / TI / Invoice lists) opens the popup too.
  var printUrl = @json(route('accounts.receipts.print', ['receipt' => '__ID__']));
  var showUrl = @json(route('accounts.receipts.show', ['receipt' => '__ID__']));
  var editUrl = @json(route('accounts.receipts.edit-invoice', ['receipt' => '__ID__']));
  var canEdit = @json((bool) auth()->user()?->can('receipt.edit'));
  function printLink(el) {
    var a = el.closest && el.closest('a[href]');
    if (!a) return null;
    if (a.dataset.rgpReceipt) {
      var u = new URL(printUrl.replace('__ID__', a.dataset.rgpReceipt), location.href);
      if (a.dataset.rgpType) u.searchParams.set('type', a.dataset.rgpType);
      return { a: a, id: a.dataset.rgpReceipt, href: u.toString(), from: a.dataset.rgpFrom || '', always: true };
    }
    var m = a.getAttribute('href').match(/\/accounts\/receipts\/(\d+)\/print(?:[?#]|$)/);
    return m ? { a: a, id: m[1], href: a.href, from: '' } : null;
  }
  function typeOf(href) {
    var t = (new URL(href, location.href)).searchParams.get('type');
    return ['proforma', 'tax', 'taxbill', 'bill'].indexOf(t) >= 0 ? t : 'proforma';
  }
  function load(id) {
    if (!cache[id]) {
      cache[id] = fetch(groupUrl.replace('__ID__', id), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .catch(function (e) { delete cache[id]; throw e; });
      cache[id].then(function (g) { cache[id].data = g; }, function () {});
    }
    return cache[id];
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
  function currentType() { var r = modal.querySelector('input[name=rgpType]:checked'); return r ? r.value : 'proforma'; }
  function checked() { return Array.prototype.map.call(body.querySelectorAll('input.rgp-row:checked'), function (c) { return c.value; }); }

  function refresh() {
    var n = checked().length;
    var total = body.querySelectorAll('input.rgp-row').length;
    countEl.textContent = n + ' of ' + total + ' selected';
    btnSel.disabled = n === 0;
    btnSel.textContent = n === 1 ? 'Print selected (1)' : (n === total ? 'Make one invoice of all (' + n + ')' : 'Make one invoice (' + n + ')');
    var all = body.querySelector('#rgpAll');
    if (all) { all.checked = n === total; all.indeterminate = n > 0 && n < total; }
    body.querySelectorAll('input.rgp-app').forEach(function (box) {
      var rows = body.querySelectorAll('input.rgp-row[data-app="' + box.dataset.app + '"]');
      var on = Array.prototype.filter.call(rows, function (r) { return r.checked; }).length;
      box.checked = on === rows.length; box.indeterminate = on > 0 && on < rows.length;
    });
  }

  function render() {
    var type = currentType();
    var col = numberCol[type];
    var html = '<table class="rgp-table"><thead><tr>' +
      '<th style="width:30px"><input type="checkbox" id="rgpAll" title="Select all"></th>' +
      '<th>Receipt</th><th>Date</th><th>' + (col ? 'Invoice No.' : 'Bill (Receipt No.)') + '</th><th class="rgp-amt">Amount (₹)</th><th class="rgp-act">View' + (canEdit ? ' / Edit' : '') + '</th></tr></thead><tbody>';
    var lastApp = null;
    state.rows.forEach(function (r) {
      var app = r.module + '|' + r.app_no;
      if (app !== lastApp) {
        lastApp = app;
        html += '<tr class="rgp-group"><td><input type="checkbox" class="rgp-app" data-app="' + esc(app) + '" title="Select this application"></td>' +
          '<td colspan="5">' + esc(r.module) + (r.app_no ? ' · <span class="rgp-num">' + esc(r.app_no) + '</span>' : '') + '</td></tr>';
      }
      html += '<tr class="' + (r.current ? 'rgp-current' : '') + '">' +
        '<td><input type="checkbox" class="rgp-row" value="' + r.id + '" data-app="' + esc(app) + '"' + (r.current ? ' checked' : '') + '></td>' +
        '<td class="rgp-num">' + esc(r.receipt_no) + (r.current ? '<span class="rgp-tag">This one</span>' : '') + '</td>' +
        '<td>' + esc(r.date) + '</td>' +
        '<td class="rgp-num">' + esc(col ? (r[col] || '—') : r.receipt_no) + '</td>' +
        '<td class="rgp-amt">' + esc(r.amount) + '</td>' +
        '<td class="rgp-act"><a class="rgp-ic" href="' + esc(showUrl.replace('__ID__', r.id)) + '" target="_blank" title="View receipt voucher ' + esc(r.receipt_no) + '">&#128065;</a>' +
        (canEdit ? '<a class="rgp-ic rgp-ic-edit" href="' + esc(editLink(r.id, type)) + '" title="Edit this ' + esc(typeName[type]) + ' (' + esc(r.receipt_no) + ')">&#9998;</a>' : '') +
        '</td></tr>';
    });
    body.innerHTML = html + '</tbody></table>';
    refresh();
  }

  function open(link) {
    state = { id: link.id, href: link.href, from: link.from, rows: [] };
    var t = modal.querySelector('input[name=rgpType][value="' + typeOf(link.href) + '"]');
    if (t) t.checked = true;
    sub.textContent = '';
    showList();
    body.innerHTML = '<div class="rgp-msg">Loading…</div>';
    countEl.textContent = '';
    btnSel.disabled = true;
    modal.classList.add('open');
    load(link.id).then(function (g) {
      state.rows = g.rows || [];
      sub.textContent = (g.customer || '') + (g.common_id ? ' · Common ID ' + g.common_id : ' · this application only') +
        ' · ' + state.rows.length + ' invoice' + (state.rows.length === 1 ? '' : 's');
      render();
    }, function (e) {
      body.innerHTML = '<div class="rgp-msg">Could not load the group (' + esc(e.message) + '). Use “Print this one only”.</div>';
    });
  }
  var typeName = { proforma: 'Proforma Invoice', tax: 'Tax Invoice', taxbill: 'Invoice', bill: 'Bill' };
  function editLink(id, type) {
    var u = new URL(editUrl.replace('__ID__', id), location.href);
    u.searchParams.set('type', type);
    if (state.from) u.searchParams.set('from', state.from);
    return u.toString();
  }
  function close() { modal.classList.remove('open'); }

  // Prefetch on hover so the popup fills at once
  document.addEventListener('mouseover', function (e) { var l = printLink(e.target); if (l) load(l.id).catch(function () {}); }, true);
  document.addEventListener('focusin', function (e) { var l = printLink(e.target); if (l) load(l.id).catch(function () {}); }, true);

  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    var l = printLink(e.target);
    if (!l || modal.contains(l.a)) return;
    e.preventDefault();
    open(l);
  }, true);

  modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-rgp-close]')) close(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.classList.contains('open')) close(); });
  modal.querySelectorAll('input[name=rgpType]').forEach(function (r) {
    r.addEventListener('change', function () { var keep = checked(); render(); body.querySelectorAll('input.rgp-row').forEach(function (c) { c.checked = keep.indexOf(c.value) >= 0; }); refresh(); });
  });
  body.addEventListener('change', function (e) {
    if (e.target.id === 'rgpAll') {
      body.querySelectorAll('input.rgp-row').forEach(function (c) { c.checked = e.target.checked; });
    } else if (e.target.classList.contains('rgp-app')) {
      body.querySelectorAll('input.rgp-row[data-app="' + e.target.dataset.app + '"]').forEach(function (c) { c.checked = e.target.checked; });
    }
    refresh();
  });

  // ---- One invoice: choose the document (PI / TI / Invoice / Bill) to open ----
  var pickEl = document.getElementById('rgpPick');
  var footPick = document.getElementById('rgpFootPick');
  function docUrl(id, type) {
    var u = new URL(printUrl.replace('__ID__', id), location.href);
    u.searchParams.set('type', type);
    return u.toString();
  }
  function showPick(id) {
    var row = state.rows.filter(function (r) { return String(r.id) === String(id); })[0] || {};
    var def = currentType();
    var html = '<div class="rgp-info">Which document of receipt <b class="rgp-num">' + esc(row.receipt_no || ('#' + id)) + '</b>' +
      (row.module ? ' (' + esc(row.module) + (row.app_no ? ' · ' + esc(row.app_no) : '') + ')' : '') + ' do you want to print?</div><div class="rgp-pick-grid">';
    ['proforma', 'tax', 'taxbill', 'bill'].forEach(function (t) {
      var no = numberCol[t] ? row[numberCol[t]] : row.receipt_no;
      html += '<a class="rgp-doc' + (t === def ? ' is-default' : '') + '" href="' + esc(docUrl(id, t)) + '" target="_blank" rel="noopener" data-rgp-doc="' + t + '">' +
        '<b>' + esc(typeName[t]) + '</b><span>' + esc(no || '—') + '</span></a>';
    });
    pickEl.innerHTML = html + '</div>';
    body.style.display = 'none'; typesEl.style.display = 'none';
    footList.style.display = 'none'; footPick.style.display = '';
    pickEl.classList.add('show');
    var first = pickEl.querySelector('.rgp-doc.is-default');
    if (first) first.focus();
  }
  function hidePick() {
    pickEl.classList.remove('show'); pickEl.innerHTML = '';
    footPick.style.display = 'none';
  }
  pickEl.addEventListener('click', function (e) {
    if (e.target.closest('.rgp-doc')) setTimeout(close, 0); // the link opens the document in a new tab
  });
  document.getElementById('rgpPickBack').addEventListener('click', function () { hidePick(); showList(); refresh(); });

  btnOne.addEventListener('click', function () {
    showPick(state.id);
  });
  btnSel.addEventListener('click', function () {
    var ids = checked();
    if (!ids.length) return;
    if (ids.length === 1) {
      showPick(ids[0]);
      return;
    }
    showForm(ids);
  });

  // ---- Step 2: one invoice of the ticked receipts (date and header fields first) ----
  var FIELDS = [
    ['particulars', 'Subject (Sub:)', true],
    ['mineralName', 'Mineral (Ref:)', false],
    ['locationDetails', 'Location (Ref: … quarry lease)', true],
    ['workOrderVia', 'Work Order via', false],
    ['contactPerson', 'Contact Person', false],
    ['contactNo', 'Contact No', false]
  ];
  function showList() {
    hidePick();
    formEl.classList.remove('show'); formEl.innerHTML = '';
    body.style.display = ''; typesEl.style.display = '';
    footList.style.display = ''; footForm.style.display = 'none';
  }
  function showForm(ids) {
    state.ids = ids;
    body.style.display = 'none'; typesEl.style.display = 'none';
    footList.style.display = 'none'; footForm.style.display = '';
    formEl.classList.add('show');
    formEl.innerHTML = '<div class="rgp-msg">Loading…</div>';
    formNote.textContent = ''; btnCreate.disabled = true;
    var u = new URL(prefillUrl, location.href);
    ids.forEach(function (id) { u.searchParams.append('ids[]', id); });
    fetch(u, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : r.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.message || ('HTTP ' + r.status)); }); })
      .then(function (p) {
        var nums = p.existing ? Object.keys(p.existing.numbers).map(function (k) { return p.existing.numbers[k]; }).join(', ') : '';
        var html = '<div class="rgp-info">' +
          '<b>' + ids.length + ' invoices → 1 combined invoice</b> · ' + p.rows + ' description row' + (p.rows === 1 ? '' : 's') +
          ' (part payments of one application added into one row) · Grand total <b>₹' + Number(p.total).toLocaleString('en-IN', { minimumFractionDigits: 2 }) + '</b><br>' +
          'Number: ' + (p.existing ? 'already created → <b>' + esc(nums) + '</b> (same number again)' : '<b>new PI / TI / Invoice number</b> will be given') + '<br>' +
          'Bank: ' + (p.banks.length > 1 ? '<b>' + p.banks.length + ' different accounts</b>, all shown: ' : '') + esc(p.banks.join(', ')) +
          '</div>' +
          // which document of the combined invoice to open
          '<div class="rgp-docs-title">Open which document?</div><div class="rgp-docs-row">' +
          ['proforma', 'tax', 'taxbill', 'bill'].map(function (t) {
            var no = p.existing && p.existing.numbers ? (t === 'bill' ? p.existing.numbers.proforma : p.existing.numbers[t]) : '';
            return '<button type="button" class="rgp-docbtn' + (t === currentType() ? ' is-active' : '') + '" data-doc="' + t + '" aria-pressed="' + (t === currentType()) + '">' +
              '<b>' + esc(typeName[t]) + '</b><span>' + esc(no || (t === 'bill' ? 'Bill of the PI number' : 'new number')) + '</span></button>';
          }).join('') + '</div>' +
          '<div class="rgp-grid">' +
          '<div><label for="rgpF_date">Invoice Date</label><input type="date" id="rgpF_date" value="' + esc(p.date) + '"></div><div></div>';
        FIELDS.forEach(function (f) {
          html += '<div class="' + (f[2] ? 'full' : '') + '"><label for="rgpF_' + f[0] + '">' + esc(f[1]) + '</label>' +
            '<input type="text" id="rgpF_' + f[0] + '" data-field="' + f[0] + '" value="' + esc(p.fields[f[0]]) + '">' +
            (p.differs[f[0]] ? '<div class="rgp-diff">Different in the selected invoices – please check</div>' : '') + '</div>';
        });
        formEl.innerHTML = html + '</div><div class="rgp-err" id="rgpErr"></div>';
        formNote.textContent = '';
        state.existing = !!p.existing;
        setCreateLabel();
        btnCreate.disabled = false;
      }, function (e) {
        formEl.innerHTML = '<div class="rgp-msg">Could not prepare the invoice (' + esc(e.message) + ').</div>';
      });
  }
  function chosenDoc() { var b = formEl.querySelector('.rgp-docbtn.is-active'); return b ? b.dataset.doc : currentType(); }
  function setCreateLabel() {
    btnCreate.textContent = (state.existing ? 'Save & open ' : 'Create & open ') + typeName[chosenDoc()];
  }
  // a document card: select it (one at a time)
  formEl.addEventListener('click', function (e) {
    var b = e.target.closest && e.target.closest('.rgp-docbtn');
    if (!b) return;
    e.preventDefault();
    formEl.querySelectorAll('.rgp-docbtn').forEach(function (x) {
      x.classList.toggle('is-active', x === b);
      x.setAttribute('aria-pressed', x === b ? 'true' : 'false');
    });
    setCreateLabel();
  });
  document.getElementById('rgpBack').addEventListener('click', function () { showList(); refresh(); });
  btnCreate.addEventListener('click', function () {
    var payload = { ids: state.ids, type: chosenDoc(), date: (document.getElementById('rgpF_date') || {}).value, fields: {} };
    formEl.querySelectorAll('input[data-field]').forEach(function (i) { payload.fields[i.dataset.field] = i.value; });
    var win = window.open('', '_blank'); // opened now, so the browser does not block it
    btnCreate.disabled = true;
    fetch(storeUrl, {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
      body: JSON.stringify(payload)
    })
      .then(function (r) { return r.json().catch(function () { return {}; }).then(function (j) { if (!r.ok) throw new Error(j.message || ('HTTP ' + r.status)); return j; }); })
      .then(function (j) {
        if (win) win.location = j.url; else location.href = j.url;
        close();
      }, function (e) {
        if (win) win.close();
        btnCreate.disabled = false;
        var err = document.getElementById('rgpErr');
        if (err) err.textContent = 'Not saved: ' + e.message;
      });
  });
})();
</script>
