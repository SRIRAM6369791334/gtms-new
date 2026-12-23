<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $invoice->invoice_type === 'proforma_invoice' ? 'Proforma Invoice' : 'Tax Invoice' }} — {{ $invoice->invoice_no }}</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <style>
    /* margin 0 hides the browser's date/title/URL header & footer; spacing lives in the page padding */
    @page { size: A4 portrait; margin: 0; }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: "Times New Roman", Times, serif;
      background-color: #525659;
      color: #000000;
      line-height: 1.4;
      padding: 20px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 18px;
    }
    .screen-action-bar {
      width: 210mm;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      background: #0F1E4D;
      color: #ffffff;
      padding: 10px 16px;
      border-radius: 8px;
      box-shadow: 0 4px 14px rgba(0,0,0,0.25);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .screen-action-bar a, .screen-action-bar button {
      background: #2563EB;
      color: #ffffff;
      border: none;
      padding: 7px 13px;
      border-radius: 5px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .screen-action-bar a.btn-back { background: #334155; }
    .screen-action-bar button.btn-seal { background: #059669; }
    .screen-action-bar select {
      background: #1e293b;
      color: #ffffff;
      border: 1px solid #475569;
      border-radius: 5px;
      padding: 6px 10px;
      font-size: 12.5px;
      max-width: 230px;
    }
    .page {
      background: #ffffff;
      width: 210mm;
      min-height: 297mm;
      padding: 12mm 14mm 14mm 14mm;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
      display: flex;
      flex-direction: column;
    }
    .gtms-letterhead {
      display: flex;
      align-items: center;
      justify-content: flex-start;
      gap: 16px;
      padding-bottom: 8px;
      border-bottom: 2px solid #BA1B1F;
      margin-bottom: 14px;
    }
    .gtms-letterhead-logo {
      flex: 0 0 110px;
      max-width: 110px;
      text-align: center;
    }
    .gtms-letterhead-logo img {
      width: 122%;
      height: 116px;
      max-height: 113px;
      object-fit: contain;
      display: block;
      margin: 0 auto;
    }
    .gtms-letterhead-content {
      flex: 1;
      text-align: center;
      font-family: "Times New Roman", Times, serif;
    }
    .gtms-letterhead-title {
      font-size: 22px;
      font-weight: bold;
      color: #BA1B1F;
      letter-spacing: 0.5px;
      margin: 0 0 2px 0;
      line-height: 1.15;
    }
    .gtms-letterhead-accreditation {
      font-size: 13.5px;
      font-weight: bold;
      color: #000000;
      margin-bottom: 3px;
      line-height: 1.25;
    }
    .gtms-letterhead-address {
      font-size: 12.5px;
      color: #000000;
      line-height: 1.35;
      margin-bottom: 2px;
    }
    .gtms-letterhead-contact {
      font-size: 12px;
      color: #000000;
      line-height: 1.35;
    }

    .doc-title { text-align: center; font-size: 19px; font-weight: bold; text-decoration: underline; letter-spacing: 1.5px; margin-bottom: 12px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    table.boxed th, table.boxed td { border: 1px solid #000000; padding: 6px 8px; vertical-align: top; }
    table.boxed thead th { background: #f1f5f9; font-weight: bold; text-align: left; }
    .text-right { text-align: right !important; }
    .text-center { text-align: center !important; }
    .fw-bold { font-weight: bold; }
    .words-box { border: 1px solid #000; border-top: none; padding: 8px 10px; font-size: 13px; background: #fafafa; }
    .bank-box { border: 1px solid #000; margin-top: 12px; padding: 8px 10px; font-size: 12.5px; }
    .sign-grid { display: flex; justify-content: space-between; margin-top: auto; padding-top: 22px; font-size: 13px; }
    .sign-box { width: 46%; }
    .sign-box.right { text-align: right; }
    .sign-space { height: 100px; display: flex; align-items: center; justify-content: flex-end; }
    .sign-space img { max-height: 96px; max-width: 260px; object-fit: contain; }
    .seal-caption-line { font-weight: bold; font-size: 12.5px; margin-bottom: 2px; word-break: break-word; }

    /* Vanilla Seal Modal on Print Sheet (Accounts Parity) */
    .seal-backdrop {
      display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.72);
      z-index: 9999; justify-content: center; align-items: center; padding: 16px;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    }
    .seal-backdrop.show { display: flex; }
    .seal-box { background: #fff; border-radius: 12px; width: 100%; max-width: 480px; overflow: hidden; box-shadow: 0 20px 45px rgba(0,0,0,0.35); }
    .seal-head { background: #0F1E4D; color: #fff; padding: 14px 18px; display: flex; justify-content: space-between; align-items: center; font-weight: 700; }
    .seal-body { padding: 18px; font-size: 13.5px; }
    .seal-foot { padding: 12px 18px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end; gap: 8px; }

    @media screen and (max-width: 840px) {
      body { padding: 8px; align-items: stretch; gap: 10px; }
      .screen-action-bar { width: 100%; max-width: 100%; padding: 10px 12px; }
      .screen-action-bar select { max-width: 100%; flex: 1 1 180px; }
      .page { width: 100%; max-width: 100%; min-height: auto; padding: 12px 10px; }
      .gtms-letterhead { flex-direction: column; text-align: center; gap: 6px; }
      .gtms-letterhead-logo { flex: 0 0 auto; max-width: 84px; }
      .gtms-letterhead-logo img { width: 72px; height: 72px; max-height: 72px; }
      .gtms-letterhead-title { font-size: 16px; }
      .gtms-letterhead-accreditation { font-size: 12px; }
      .gtms-letterhead-address, .gtms-letterhead-contact { font-size: 11px; }
      table.boxed { font-size: 10.5px; }
      table.boxed th, table.boxed td { padding: 4px 4px; word-break: break-word; }
      .sign-grid { flex-direction: column; gap: 18px; }
      .sign-box, .sign-box.right { width: 100%; text-align: left; }
      .sign-space { justify-content: flex-start; }
    }

    table.print-flow { width: 100%; border-collapse: collapse; border: none !important; }
    table.print-flow > thead > tr > td,
    table.print-flow > tbody > tr > td { border: none !important; padding: 0 !important; vertical-align: top; }
    table.print-flow > thead { display: table-header-group; }

    @media print {
      body { background: #ffffff; padding: 0; gap: 0; display: block; }
      .screen-action-bar, .seal-backdrop { display: none !important; }
      /* margins come from @page so every sheet keeps them when the invoice runs over */
      @page { margin: 10mm 12mm; }
      .page { box-shadow: none; width: 100%; min-height: auto; padding: 0; display: block; }
      table.boxed tr, .bank-box, .sign-grid { break-inside: avoid; page-break-inside: avoid; }
      table.boxed thead { display: table-header-group; }
    }
  </style>
  @include('pages.accounts.partials.invoice_round_corners')
@include('layouts.partials.portal_gloss')
</head>
<body>
  <div class="screen-action-bar">
    <a href="{{ route('nabet.invoices.show', $invoice->id) }}" class="btn-back"><i class="fa fa-arrow-left"></i> Back</a>
    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
      <select id="print_bank_select" title="Select Remittance Bank Account">
        <option value="">Bank: None Selected</option>
        @foreach($bankAccounts as $acc)
          <option value="{{ $acc->id }}" {{ $invoice->nabet_bank_account_id == $acc->id ? 'selected' : '' }}>
            {{ $acc->bank_name }} ({{ $acc->account_number }})
          </option>
        @endforeach
      </select>
      <button type="button" class="btn-seal" id="btn_open_print_seal"><i class="fa fa-stamp"></i> Seal &amp; Sign</button>
      <button type="button" onclick="gtmsDownloadPdf()" title="Opens the print window: choose Destination 'Save as PDF' and click Save"><i class="fa fa-file-pdf"></i> Download PDF</button>
      <button type="button" onclick="window.print()"><i class="fa fa-print"></i> Print / PDF</button>
    </div>
  </div>

  <div class="page">
    <table class="print-flow">
      <thead>
        <tr>
          <td>
            <header class="gtms-letterhead">
              <div class="gtms-letterhead-logo">
                <img src="{{ asset('images/invoices/gtms_logo.png') }}" alt="GTMS Logo">
              </div>
              <div class="gtms-letterhead-content">
                <h1 class="gtms-letterhead-title">GEO TECHNICAL MINING SOLUTIONS</h1>
                <div class="gtms-letterhead-accreditation">(A NABET Accredited &amp; ISO Certified)</div>
                <div class="gtms-letterhead-address">
                  No: 2/548/D, Thadangam, Thokkampatti (post),<br>
                  Dharmapuri-636705. Tamil Nadu.
                </div>
                <div class="gtms-letterhead-contact">
                  <!-- <div><strong>GSTIN:</strong> 33AAQFG5164R1ZN &nbsp;|&nbsp; <strong>PAN:</strong> AAQFG5164R</div> -->
                  <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
                  <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
                </div>
              </div>
            </header>
          </td>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>

    <div class="doc-title">{{ $invoice->invoice_type === 'proforma_invoice' ? 'PROFORMA INVOICE' : 'TAX INVOICE' }}</div>

    <table class="boxed" style="margin-bottom: 12px;">
      <tr>
        <td style="width: 56%;">
          <div class="fw-bold" style="margin-bottom:3px; text-decoration:underline;">Details of Recipient (Billed To):</div>
          <div class="fw-bold" style="font-size:14px;">{{ strtoupper($invoice->bill_to_name) }}</div>
          @if($invoice->bill_to_address)<div><strong>Address:</strong> {{ $invoice->bill_to_address }}</div>@endif
          <div style="margin-top:3px;"><strong>GSTIN:</strong> {{ $invoice->bill_to_gstin ?: 'Unregistered / Exempt' }}</div>
          <!-- <div style="margin-top:4px;"><strong>Work Authorized By:</strong> Dr.S.Karuppannan, Managing Partner, Geo Technical Mining Solutions.</div> -->
        </td>
        <td style="width: 44%;">
          <div><strong>Invoice No.:</strong> {{ $invoice->invoice_no }}</div>
          <div><strong>Invoice Date:</strong> {{ $invoice->invoice_date?->format('d-m-Y') }}</div>
          @if($invoice->due_date)<div><strong>Due Date:</strong> {{ $invoice->due_date->format('d-m-Y') }}</div>@endif
          <div><strong>NABET App No.:</strong> {{ $invoice->application?->application_no ?? '—' }}</div>
          <div><strong>Particulars:</strong> {{ $invoice->application?->category_name ?: 'QCI–NABET Consultancy' }}</div>
          <div><strong>Status:</strong> {{ strtoupper($invoice->status) }}</div>
        </td>
      </tr>
    </table>

    <table class="boxed">
      <thead>
        <tr>
          <th class="text-center" style="width: 7%;">S.No</th>
          <th>Description of NABET Services</th>
          <th class="text-center" style="width: 13%;">SAC</th>
          <th class="text-right" style="width: 10%;">Qty</th>
          <th class="text-right" style="width: 16%;">Rate (₹)</th>
          <th class="text-right" style="width: 18%;">Amount (₹)</th>
        </tr>
      </thead>
      <tbody>
        @foreach($invoice->items as $i => $item)
          <tr>
            <td class="text-center">{{ $i + 1 }}</td>
            <td>{{ $item->description }}</td>
            <td class="text-center">{{ $item->sac_code ?: '998349' }}</td>
            <td class="text-right">{{ number_format((float)$item->quantity, 2) }}</td>
            <td class="text-right">{{ inr((float)$item->unit_price) }}</td>
            <td class="text-right fw-bold">{{ inr((float)$item->line_total) }}</td>
          </tr>
        @endforeach
        <tr><td colspan="5" class="text-right fw-bold">Taxable Subtotal</td><td class="text-right fw-bold">{{ inr((float)$invoice->subtotal) }}</td></tr>
        @if($invoice->is_interstate)
          <tr><td colspan="5" class="text-right">IGST @ {{ $invoice->gst_rate }}%</td><td class="text-right">{{ inr((float)$invoice->igst_amount) }}</td></tr>
        @else
          <tr><td colspan="5" class="text-right">CGST @ {{ $invoice->gst_rate / 2 }}%</td><td class="text-right">{{ inr((float)$invoice->cgst_amount) }}</td></tr>
          <tr><td colspan="5" class="text-right">SGST @ {{ $invoice->gst_rate / 2 }}%</td><td class="text-right">{{ inr((float)$invoice->sgst_amount) }}</td></tr>
        @endif
        <tr style="background:#f8fafc;">
          <td colspan="5" style="vertical-align: middle;">
            <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:nowrap;">
              <span style="font-size:12px; line-height:1.3; flex:1 1 auto; min-width:0;"><strong>Amount Chargeable (in words):</strong> <em style="font-style:italic;">{{ $amountInWords }}</em></span>
              <span class="fw-bold" style="font-size:13.5px; white-space:nowrap; flex-shrink:0; margin-left:auto; text-align:right;">GRAND TOTAL (₹)</span>
            </div>
          </td>
          <td class="text-right fw-bold" style="font-size:14px; vertical-align: middle;">₹ {{ inr((float)$invoice->grand_total) }}</td>
        </tr>
        <tr><td colspan="5" class="text-right">Amount Paid (₹)</td><td class="text-right">{{ inr((float)$invoice->paid_amount) }}</td></tr>
        <tr><td colspan="5" class="text-right fw-bold">Balance Due (₹)</td><td class="text-right fw-bold">₹ {{ inr((float)$invoice->balance_due) }}</td></tr>
      </tbody>
    </table>

    @if($invoice->paymentRecords->count() > 0)
      <table class="boxed" style="margin-top: 10px;">
        <thead>
          <tr>
            <th style="width:40px; text-align:center;">#</th>
            <th>Transaction Date</th>
            <th>Payment Mode</th>
            <th>Status</th>
            <th>UTR / Reference</th>
            <th>Remarks</th>
            <th class="text-right">Applicable (₹)</th>
            <th class="text-right">Paid Amount (₹)</th>
          </tr>
        </thead>
        <tbody>
          @foreach($invoice->paymentRecords as $prIdx => $pr)
            <tr>
              <td style="text-align:center;">{{ $prIdx + 1 }}</td>
              <td>{{ $pr->transaction_date ? $pr->transaction_date->format('d M Y') : '—' }}</td>
              <td>{{ $pr->payment_mode ?: '—' }}</td>
              <td>{{ strtoupper($pr->payment_status ?: 'pending') }}</td>
              <td>{{ $pr->transaction_ref ?: '—' }}</td>
              <td>{{ $pr->remarks ?: '—' }}</td>
              <td class="text-right">{{ $pr->applicable_amount !== null ? '₹ ' . inr((float)$pr->applicable_amount) : '—' }}</td>
              <td class="text-right fw-bold">₹ {{ inr((float)$pr->amount) }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    @endif

    @if($invoice->bankAccount)
      <div class="bank-box">
        <div class="fw-bold" style="margin-bottom:3px; text-decoration:underline;">Company's Remittance Bank Details (NABET Desk):</div>
        <div><strong>Bank Name:</strong> {{ $invoice->bankAccount->bank_name }} &nbsp;|&nbsp; <strong>A/C Name:</strong> {{ $invoice->bankAccount->account_name }}</div>
        <div><strong>A/C Number:</strong> {{ $invoice->bankAccount->account_number }} &nbsp;|&nbsp; <strong>IFSC Code:</strong> {{ $invoice->bankAccount->ifsc_code }} @if($invoice->bankAccount->branch_name) &nbsp;|&nbsp; <strong>Branch:</strong> {{ $invoice->bankAccount->branch_name }} @endif</div>
      </div>
    @endif

    <div style="margin-top: 10px; font-size: 12px;">
      <div><strong>Payment Mode:</strong> {{ $invoice->payment_mode ?: 'NEFT / RTGS / Online' }} @if($invoice->transaction_ref) &nbsp;|&nbsp; <strong>Txn Ref:</strong> {{ $invoice->transaction_ref }} @endif</div>
      <div style="margin-top: 4px;"><strong>Declaration:</strong> {{ $invoice->notes ?: 'We declare that this invoice shows the actual price of the NABET accreditation services described and that all particulars are true and correct.' }}</div>
    </div>

    <div class="sign-grid">
      <div class="sign-box">
        <div class="fw-bold">Receiver's Signature</div>
        <div class="sign-space"></div>
        <div>(Client Seal &amp; Signature)</div>
      </div>
      <div class="sign-box right">
        <div class="fw-bold">For GEO TECHNICAL MINING SOLUTIONS</div>
        <div class="sign-space">
          @if($invoice->seal_mode === 'uploaded' && $invoice->seal_image_path)
            <img src="{{ asset($invoice->seal_image_path) }}" alt="Authorized Seal & Signature">
          @endif
        </div>
        @if($invoice->seal_caption)
          <div class="seal-caption-line">{{ $invoice->seal_caption }}</div>
        @endif
        <div class="fw-bold">Authorized Signatory</div>
      </div>
    </div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  {{-- Vanilla Seal & Signature Modal on A4 Print View --}}
  <div class="seal-backdrop" id="printSealBackdrop">
    <div class="seal-box">
      <div class="seal-head">
        <span><i class="fa fa-stamp"></i> Seal &amp; Signature Settings</span>
        <button type="button" id="btn_close_print_seal" style="background:none;border:none;color:#fff;font-size:20px;cursor:pointer;">&times;</button>
      </div>
      <form id="print_seal_form">
        <div class="seal-body">
          <div id="print_seal_err" style="display:none;margin-bottom:10px;padding:8px 10px;border-radius:6px;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;font-size:12.5px;"></div>
          <label style="display:flex;gap:8px;margin-bottom:10px;cursor:pointer;">
            <input type="radio" name="seal_mode" value="blank" {{ $invoice->seal_mode !== 'uploaded' ? 'checked' : '' }}>
            <span><strong>Blank Space Mode</strong> — Manual stamp &amp; ink signature</span>
          </label>
          <label style="display:flex;gap:8px;margin-bottom:12px;cursor:pointer;">
            <input type="radio" name="seal_mode" value="uploaded" {{ $invoice->seal_mode === 'uploaded' ? 'checked' : '' }}>
            <span><strong>Uploaded Digital Seal &amp; Signature</strong></span>
          </label>
          <div style="margin-bottom:12px;">
            <label style="display:block;font-weight:600;margin-bottom:4px;">Upload PNG / JPG / WEBP Seal Image:</label>
            <input type="file" id="print_seal_file" accept=".png,.jpg,.jpeg,.webp" style="width:100%;">
          </div>
          <div style="margin-bottom:12px;">
            <label for="print_seal_caption" style="display:block;font-weight:600;margin-bottom:4px;">Line Below Seal <span style="font-weight:400;color:#64748b;">(optional, e.g. Authorized by GTMS)</span></label>
            <input type="text" id="print_seal_caption" maxlength="120" value="{{ $invoice->seal_caption }}" placeholder="e.g. Authorized by GTMS" style="width:100%;padding:6px 8px;border:1px solid #cbd5e1;border-radius:5px;font-size:13px;">
            <div id="print_seal_caption_err" style="display:none;color:#dc2626;font-size:11.5px;margin-top:3px;"></div>
          </div>
          @if($invoice->seal_image_path)
            <div style="text-align:center;padding:8px;border:1px dashed #cbd5e1;border-radius:8px;">
              <img src="{{ asset($invoice->seal_image_path) }}" alt="Current Seal" style="max-height:70px;object-fit:contain;">
              <div style="margin-top:6px;">
                <button type="button" id="btn_print_rm_seal" style="background:#dc2626;color:#fff;border:none;padding:4px 10px;border-radius:4px;font-size:12px;cursor:pointer;">Remove Seal</button>
              </div>
            </div>
          @endif
        </div>
        <div class="seal-foot">
          <button type="button" id="btn_cancel_print_seal" style="background:#e2e8f0;color:#1e293b;border:none;padding:7px 14px;border-radius:5px;cursor:pointer;">Cancel</button>
          <button type="submit" style="background:#0F1E4D;color:#fff;border:none;padding:7px 16px;border-radius:5px;font-weight:600;cursor:pointer;">Apply &amp; Refresh</button>
        </div>
      </form>
    </div>
  </div>

  <script>
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    document.getElementById('print_bank_select')?.addEventListener('change', function() {
      fetch(@json(route('nabet.invoices.bank-account.assign', $invoice->id)), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ nabet_bank_account_id: this.value || null })
      }).then(r => r.json()).then(res => { if (res.status === 1) window.location.reload(); });
    });

    const backdrop = document.getElementById('printSealBackdrop');
    document.getElementById('btn_open_print_seal')?.addEventListener('click', () => backdrop.classList.add('show'));
    document.getElementById('btn_close_print_seal')?.addEventListener('click', () => backdrop.classList.remove('show'));
    document.getElementById('btn_cancel_print_seal')?.addEventListener('click', () => backdrop.classList.remove('show'));

    document.getElementById('print_seal_form')?.addEventListener('submit', function(e) {
      e.preventDefault();
      const err = document.getElementById('print_seal_err');
      err.style.display = 'none';
      const fd = new FormData();
      const mode = document.querySelector('#print_seal_form input[name="seal_mode"]:checked')?.value || 'blank';
      const f = document.getElementById('print_seal_file')?.files?.[0];
      const hasExistingSeal = @json((bool)$invoice->seal_image_path);

      if (f) {
        const ext = (f.name.split('.').pop() || '').toLowerCase();
        if (!['png', 'jpg', 'jpeg', 'webp'].includes(ext)) {
          err.textContent = 'Unsupported seal image format. Allowed: PNG, JPG, JPEG, WEBP.';
          err.style.display = 'block';
          return;
        }
        if (f.size > 5 * 1024 * 1024) {
          err.textContent = 'Seal image file size must not exceed 5 MB.';
          err.style.display = 'block';
          return;
        }
        fd.append('seal_image', f);
      } else if (mode === 'uploaded' && !hasExistingSeal) {
        err.textContent = 'Please upload a PNG/JPG/WEBP seal image before choosing Uploaded mode.';
        err.style.display = 'block';
        return;
      }

      const capInput = document.getElementById('print_seal_caption');
      const capErr = document.getElementById('print_seal_caption_err');
      const caption = (capInput?.value || '').replace(/\s+/g, ' ').trim();
      capErr.style.display = 'none';
      if (caption.length > 120) {
        capErr.textContent = 'Line below seal must be 120 characters or less.';
        capErr.style.display = 'block';
        return;
      }
      fd.append('seal_caption', caption);

      fd.append('seal_mode', mode);
      fetch(@json(route('nabet.invoices.seal.upload', $invoice->id)), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
        body: fd
      }).then(r => r.json()).then(res => {
        if (res.status === 1) window.location.reload();
        else if (res.errors && res.errors.seal_caption) {
          capErr.textContent = res.errors.seal_caption[0];
          capErr.style.display = 'block';
        } else {
          const firstErr = res.errors ? Object.values(res.errors)[0]?.[0] : null;
          err.textContent = firstErr || res.message || 'Please upload a valid seal image.';
          err.style.display = 'block';
        }
      });
    });

    document.getElementById('btn_print_rm_seal')?.addEventListener('click', function() {
      fetch(@json(route('nabet.invoices.seal.remove', $invoice->id)), {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
      }).then(r => r.json()).then(res => { if (res.status === 1) window.location.reload(); });
    });
  </script>
@include('pages.accounts.partials.print_pdf_download')
@include('partials.sweetalert')
<script src="/js/gtms-file-drop.js?v=5"></script>
</body>
</html>
