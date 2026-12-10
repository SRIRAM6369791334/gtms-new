@php
  $typeLabels = ['proforma' => 'Proforma Invoice', 'tax' => 'Tax Invoice', 'taxbill' => 'Invoice', 'bill' => 'Bill'];
  $docUrls = $receipts->map(fn ($r) => [
      'no'  => $r->receipt_number,
      'url' => route('accounts.receipts.print', ['receipt' => $r->id, 'type' => $type]),
  ])->values();
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>{{ $typeLabels[$type] }} × {{ $receipts->count() }} — {{ $receipts->first()?->customer?->company_name ?: $receipts->first()?->customer?->customer_name }}</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  {{--
    Combined print of several receipts' invoices (one project group / Common ID).
    Each receipt's own print page is loaded and its document taken as it is, so
    every invoice keeps its own number, look and A4 pagination. The styles of
    the print page are copied in once; its pagination scripts run once at the end.
  --}}
  <style>
    .cp-bar { position: sticky; top: 0; z-index: 9999; display: flex; flex-wrap: wrap; align-items: center; gap: 8px;
      padding: 8px 14px; background: #0f172a; color: #e2e8f0; font: 600 13px/1.4 system-ui, -apple-system, Segoe UI, sans-serif; }
    .cp-bar strong { color: #93c5fd; }
    .cp-bar .cp-sp { flex: 1; }
    .cp-bar a, .cp-bar button { border: 1px solid #334155; background: #1e293b; color: #e2e8f0; border-radius: 4px;
      padding: 4px 10px; font: inherit; font-size: 12px; text-decoration: none; cursor: pointer; }
    .cp-bar a.active { background: #2563eb; border-color: #2563eb; color: #fff; }
    .cp-bar .cp-print { background: #16a34a; border-color: #16a34a; color: #fff; }
    .cp-bar .cp-print:disabled { opacity: .5; cursor: wait; }
    #cpStatus { font-weight: 500; color: #cbd5e1; }
    #cpStatus.err { color: #fca5a5; }
    .cp-doc > .doc-format-container { display: block !important; }
    .cp-doc + .cp-doc { break-before: page; page-break-before: always; }
    @media print { .cp-bar { display: none !important; } }
  </style>
</head>
<body>
  <div class="cp-bar">
    <span><strong>{{ $receipts->count() }}</strong> {{ $typeLabels[$type] }}{{ $receipts->count() > 1 ? 's' : '' }} together</span>
    <span id="cpStatus">Loading…</span>
    <span class="cp-sp"></span>
    @foreach($typeLabels as $t => $label)
      <a href="{{ route('accounts.receipts.combined-print', ['ids' => $receipts->pluck('id')->all(), 'type' => $t]) }}" class="{{ $t === $type ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
    <button type="button" class="cp-print" id="cpPrint" disabled onclick="window.print()">Print / Save PDF</button>
  </div>

  <div id="cpDocs"></div>

  <script>
  (function () {
    var docs = @json($docUrls);
    var type = @json($type);
    var holder = document.getElementById('cpDocs');
    var status = document.getElementById('cpStatus');
    var printBtn = document.getElementById('cpPrint');
    var scriptsRun = {};

    // Copy the print page's styles in once (head and body <style>, stylesheet links).
    function adoptStyles(page) {
      page.querySelectorAll('link[rel="stylesheet"], style').forEach(function (el) {
        if (el.closest('.no-print-bar')) return;
        document.head.appendChild(document.importNode(el, true));
      });
    }

    // Run the print page's own layout scripts (Invoice / Bill pagination, Tax Invoice footer) once.
    function runLayoutScripts(page) {
      page.querySelectorAll('script:not([src])').forEach(function (s) {
        var code = s.textContent;
        var key = /gtmsPaginateTaxbill/.test(code) ? 'taxbill' : /gtmsPaginateBill/.test(code) ? 'bill' : /ti-footer-table/.test(code) ? 'tifooter' : null;
        if (!key || scriptsRun[key]) return;
        scriptsRun[key] = true;
        var run = document.createElement('script');
        run.textContent = code;
        document.body.appendChild(run);
      });
    }

    var lastPage = null;
    var done = 0;
    function next(i) {
      if (i >= docs.length) {
        if (lastPage) runLayoutScripts(lastPage);
        status.textContent = done + ' of ' + docs.length + ' ready';
        printBtn.disabled = done === 0;
        if (window.gtmsPaginateTaxbill) setTimeout(window.gtmsPaginateTaxbill, 50);
        if (window.gtmsPaginateBill) setTimeout(window.gtmsPaginateBill, 50);
        return;
      }
      status.textContent = 'Loading ' + (i + 1) + ' of ' + docs.length + ' (' + docs[i].no + ')…';
      fetch(docs[i].url, { credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.text(); })
        .then(function (html) {
          var page = new DOMParser().parseFromString(html, 'text/html');
          if (i === 0) adoptStyles(page);
          var doc = page.getElementById('doc-' + type);
          if (!doc) throw new Error('document not found');
          doc.classList.add('active-doc');
          var wrap = document.createElement('section');
          wrap.className = 'cp-doc';
          wrap.dataset.receipt = docs[i].no;
          wrap.appendChild(document.importNode(doc, true));
          holder.appendChild(wrap);
          lastPage = page;
          done++;
        })
        .catch(function (e) {
          status.classList.add('err');
          var note = document.createElement('p');
          note.className = 'cp-bar';
          note.textContent = 'Could not load ' + docs[i].no + ': ' + e.message;
          holder.appendChild(note);
        })
        .then(function () { next(i + 1); });
    }
    next(0);
  })();
  </script>
</body>
</html>
