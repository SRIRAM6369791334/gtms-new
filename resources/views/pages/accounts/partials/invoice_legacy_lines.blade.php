{{--
  On the receipt print page (users with receipt.edit):
  - shows the "Invoice saved" message after coming back from the Edit Invoice page;
  - offers to move extra lines that the old "Add Line" button kept only in this browser
    into the invoice items, where they are saved for everyone.
  Needs: $receipt, $invoiceData (the Invoice's own data), $activeScope.
--}}
@php
  $icItems = collect($invoiceData['items'] ?? [])->values()->map(fn ($it, $i) => [
      'orig'         => $i,
      'service_name' => (string) ($it['service_name'] ?? ''),
      'ref'          => (string) ($it['ref'] ?? ''),
      'sac'          => (string) ($it['sac'] ?? ''),
      'bullets'      => array_values((array) ($it['bullets'] ?? [])),
      'amount'       => (float) ($it['amount'] ?? 0),
  ])->all();
@endphp
<style>
  .ic-toast { position: fixed; top: 18px; left: 50%; transform: translateX(-50%); z-index: 10000; padding: 10px 18px; border-radius: 8px; background: #166534; color: #fff; font: 600 14px system-ui, sans-serif; box-shadow: 0 8px 24px rgba(0,0,0,.25); transition: opacity .4s; }
  .ic-cancel { padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 6px; background: #fff; color: #334155; font: 600 13px system-ui, sans-serif; cursor: pointer; }
  .ic-legacy-bar { margin: 0 0 10px; padding: 10px 12px; border: 1px solid #f59e0b; border-radius: 8px; background: #fffbeb; color: #78350f;
    font: 13px system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; display: flex; flex-wrap: wrap; gap: 8px 14px; align-items: center; justify-content: space-between; }
  .ic-legacy-actions { display: flex; gap: 8px; }
  .ic-legacy-bar button:disabled { opacity: .6; cursor: wait; }
  .ic-legacy-msg { flex-basis: 100%; color: #b91c1c; }
  .ic-legacy-msg:empty { display: none; }
  @media print { .ic-legacy-bar, .ic-toast { display: none !important; } }
</style>
<script>
  (() => {
    const original = @json($icItems);
    const scope = @json($activeScope);
    const csrf = @json(csrf_token());
    const action = @json(route('accounts.receipts.update-invoice-content', $receipt));
    const savedKey = 'gtmsInvoiceSaved:{{ $receipt->id }}';
    const money = n => n.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const toNum = v => { const s = String(v).replace(/[,\s₹]/g, ''); if (s === '') return NaN; const n = Number(s); return isFinite(n) ? n : NaN; };

    // Shown once after saving on the Edit Invoice page
    document.addEventListener('DOMContentLoaded', () => {
      try {
        const msg = sessionStorage.getItem(savedKey);
        if (!msg) return;
        sessionStorage.removeItem(savedKey);
        const toast = document.createElement('div');
        toast.className = 'ic-toast';
        toast.setAttribute('role', 'status');
        toast.innerHTML = '<i class="fas fa-circle-check" aria-hidden="true"></i> ';
        toast.append(msg);
        document.body.appendChild(toast);
        setTimeout(() => { toast.style.opacity = '0'; setTimeout(() => toast.remove(), 450); }, 3500);
      } catch {}
    });

    async function send(items) {
      const response = await fetch(action, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
        body: JSON.stringify({
          scope,
          doc: 'taxbill', // the old extra lines were on the Invoice only
          particulars: @json($invoiceData['particulars'] ?? ''),
          locationDetails: @json($invoiceData['locationDetails'] ?? ''),
          mineralName: @json($invoiceData['mineralName'] ?? ''),
          districtName: @json($invoiceData['districtName'] ?? ''),
          items,
        }),
      });
      const data = await response.json().catch(() => ({}));
      if (response.ok && data.success) return null;
      return { message: Object.values(data.errors ?? {}).flat()[0] || data.message || 'Could not save the invoice.' };
    }

    // Lines added with the old "Add Line" button lived only in one browser.
    // Offer to move them into this invoice's items, where they are saved for everyone.
    (() => {
      const key = 'gtmsTaxbillCells:{{ $receipt->id }}';
      let saved = null;
      try { saved = JSON.parse(localStorage.getItem(key) || 'null'); } catch {}
      const amountOf = v => { const n = toNum(v); return n > 0 ? Math.round(n * 100) / 100 : 0; };
      const extra = (saved && !Array.isArray(saved) && Array.isArray(saved.extra) ? saved.extra : [])
        .map(d => ({ desc: (d.desc ?? []).map(t => String(t).trim()).filter(Boolean), hsn: String(d.hsn ?? '').trim(), amount: amountOf(d.amt) }))
        .filter(d => d.desc.length || d.amount > 0);
      const doc = document.getElementById('doc-taxbill');
      if (!extra.length || !doc) return;

      const dropExtra = () => {
        try {
          const cells = saved && Array.isArray(saved.cells) ? saved.cells : [];
          cells.length ? localStorage.setItem(key, JSON.stringify({ cells })) : localStorage.removeItem(key);
        } catch {}
      };
      const total = extra.reduce((s, d) => s + d.amount, 0);
      const bar = document.createElement('div');
      bar.className = 'ic-legacy-bar';
      bar.setAttribute('role', 'status');
      bar.innerHTML =
        '<div><strong><i class="fas fa-triangle-exclamation"></i> ' + extra.length + ' extra line(s) saved only in this browser</strong>' +
        ' (Rs. ' + money(total) + ' before GST). Other computers and users do not see them. Move them into this invoice to save them for everyone.</div>' +
        '<div class="ic-legacy-actions"><button type="button" class="seal-btn-primary" data-act="move">Move into invoice</button>' +
        '<button type="button" class="ic-cancel" data-act="discard">Discard</button></div>' +
        '<div class="ic-legacy-msg" role="alert"></div>';
      doc.prepend(bar);
      const msg = bar.querySelector('.ic-legacy-msg');

      bar.addEventListener('click', async e => {
        const act = e.target.closest('[data-act]')?.dataset.act;
        if (!act) return;
        if (act === 'discard') {
          if (!await GTMS.confirm('Discard these extra lines from this browser? They are not on the saved invoice.')) return;
          dropExtra();
          bar.remove();
          return;
        }
        bar.querySelectorAll('button').forEach(b => b.disabled = true);
        msg.textContent = '';
        const items = original.map(it => ({ ...it })).concat(extra.map(d => ({
          orig: null,
          service_name: (d.desc[0] || 'Additional item').slice(0, 255),
          ref: '',
          sac: /^[0-9]{1,8}$/.test(d.hsn) ? d.hsn : '',
          bullets: d.desc.slice(1, 21).map(t => t.slice(0, 500)),
          amount: d.amount,
        })));
        try {
          const err = await send(items);
          if (!err) {
            dropExtra();
            try { sessionStorage.setItem(savedKey, 'Extra lines moved into the invoice.'); } catch {}
            window.location.reload();
            return;
          }
          msg.textContent = err.message;
        } catch {
          msg.textContent = 'Could not move the lines. Please try again.';
        }
        bar.querySelectorAll('button').forEach(b => b.disabled = false);
      });
    })();

  })();
</script>
