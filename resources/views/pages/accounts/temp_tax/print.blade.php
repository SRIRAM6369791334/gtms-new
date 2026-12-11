<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  @php
    $activeType = request('type') === 'taxbill' ? 'taxbill' : 'tax';
  @endphp
  <title>{{ $activeType === 'taxbill' ? 'Invoice' : 'Tax Invoice' }} &bull; {{ $tempTax->invoice_no }} &bull; {{ $tempTax->consignee_name }} &bull; GTMS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'Times New Roman', Times, serif;
      background-color: #525659;
      color: #000;
      -webkit-font-smoothing: antialiased;
      padding: 20px 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 16px;
    }
    .no-print-bar {
      width: 210mm;
      max-width: calc(100vw - 32px);
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px 16px;
      background: #0F1E4D;
      color: #fff;
      padding: 10px 18px;
      border-radius: 8px;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      box-shadow: 0 4px 14px rgba(0,0,0,0.3);
      position: sticky;
      top: 10px;
      z-index: 9999;
    }
    .no-print-bar .brand-info { font-size: 13px; line-height: 1.4; }
    .action-links { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; }
    .action-btn {
      background: #2563eb;
      color: #fff;
      border: none;
      padding: 7px 14px;
      border-radius: 5px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      height: 34px;
    }
    .action-btn:hover { background: #1d4ed8; color: #fff; }
    .action-btn.secondary { background: #334155; }
    .action-btn.secondary:hover { background: #1e293b; }

    /* Format switch: Tax Invoice / Invoice (same as the Receipt print) */
    .bar-group { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .bar-section-label { white-space: nowrap; font-weight: 600; color: #94a3b8; font-size: 11.5px; margin-right: 6px; text-transform: uppercase; letter-spacing: 0.5px; }
    .format-switcher-group { display: inline-flex; background: #1e293b; padding: 3px; border-radius: 6px; gap: 4px; }
    .doc-switch-btn { background: transparent; color: #cbd5e1; border: none; padding: 6px 12px; border-radius: 4px; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap; line-height: 1.2; transition: all 0.15s ease; text-decoration: none; }
    .doc-switch-btn:hover { color: #ffffff; background: rgba(255, 255, 255, 0.1); }
    .doc-switch-btn.active { background: #2563eb; color: #ffffff; box-shadow: 0 2px 6px rgba(37, 99, 235, 0.4); }
    .doc-format-container { display: none; width: 210mm; }
    .doc-format-container.active-doc { display: flex; flex-direction: column; align-items: center; gap: 20px; }

    /* Invoice (#doc-taxbill) letterhead: same as the Receipt print */
    #doc-taxbill .gtms-letterhead { display: flex; align-items: center; justify-content: center; gap: 16px; padding-bottom: 8px; border-bottom: 2px solid #BA1B1F; margin-bottom: 12px; width: 100%; }
    #doc-taxbill .gtms-letterhead-logo { flex: 0 0 100px; max-width: 100px; text-align: center; }
    #doc-taxbill .gtms-letterhead-logo img { width: 122%; height: 116px; max-height: 113px; object-fit: contain; display: block; margin: 0 auto; }
    #doc-taxbill .gtms-letterhead-content { flex: 1; text-align: center; font-family: "Times New Roman", Times, serif; }
    #doc-taxbill .gtms-letterhead-title { font-size: 21px; font-weight: bold; color: #BA1B1F; letter-spacing: 0.5px; margin: 0 0 2px 0; line-height: 1.15; }
    #doc-taxbill .gtms-letterhead-accreditation { font-size: 13px; font-weight: bold; color: #000000; margin-bottom: 2px; line-height: 1.25; }
    #doc-taxbill .gtms-letterhead-address { font-size: 12px; color: #000000; line-height: 1.35; margin-bottom: 2px; }
    #doc-taxbill .gtms-letterhead-contact { font-size: 11.5px; color: #000000; line-height: 1.35; }

    /* ======================================================== */
    /* TAX INVOICE — same layout as Receipt Tax Invoice (TI)     */
    /* ======================================================== */
    .ti-page {
      background: #ffffff;
      width: 210mm;
      min-height: 297mm;
      padding: 12mm 15mm;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      display: flex;
      flex-direction: column;
      font-family: "Times New Roman", Times, serif;
      color: #000000;
      line-height: 1.35;
    }
    .ti-invoice-grid {
      width: 100%;
      border-collapse: collapse;
      font-size: 13.5px;
      border: 1px solid #000000;
    }
    .ti-invoice-grid, .ti-invoice-grid th, .ti-invoice-grid td { border: 1px solid #000000; }
    .ti-invoice-grid td, .ti-invoice-grid th { padding: 5px 8px; vertical-align: middle; }
    .ti-header-table { table-layout: fixed; width: 100%; border-collapse: collapse; }
    .ti-top-logo-cell { width: 50% !important; text-align: center; padding: 10px; vertical-align: middle; }
    .ti-top-logo-cell img { width: 125px; height: auto; display: block; margin: 0 auto; }
    .ti-top-title-cell { width: 50% !important; text-align: center; vertical-align: middle; }
    .ti-tax-invoice-heading { color: #c00000; font-size: 24px; font-weight: bold; letter-spacing: 1px; }
    .ti-company-info-cell { width: 50% !important; vertical-align: top; line-height: 1.4; padding: 8px; font-size: 12.5px; }
    .ti-company-meta-cell { width: 50% !important; padding: 0 !important; vertical-align: top; }
    table.ti-meta-sub-table { width: 100%; border-collapse: collapse; border: none; font-size: 13px; }
    table.ti-meta-sub-table td { border: 1px solid #000000; padding: 4px 6px; }
    table.ti-meta-sub-table td.m-lbl { width: 95px; font-weight: bold; }
    table.ti-meta-sub-table tr:first-child td { border-top: none; }
    table.ti-meta-sub-table tr:last-child td { border-bottom: none; }
    table.ti-meta-sub-table tr td:first-child { border-left: none; }
    table.ti-meta-sub-table tr td:last-child { border-right: none; }
    .ti-label-col { font-weight: bold; width: 50% !important; }
    .ti-value-col { width: 50% !important; }
    .ti-items-table { table-layout: fixed; width: 100%; margin-top: -1px; border-top: none !important; }
    .ti-items-table tr:first-child th, .ti-items-table tr:first-child td { border-top: none !important; }
    .ti-table-header th { font-weight: bold; text-align: center; padding: 6px; font-size: 14.5px; }
    .ti-desc-cell { width: 75%; padding: 12px 10px; vertical-align: top; }
    .ti-desc-cell ul { margin-left: 20px; list-style-type: disc; }
    .ti-desc-cell li { margin-bottom: 5px; font-size: 14.5px; }
    .ti-amount-cell { width: 25%; text-align: center; vertical-align: middle; font-weight: bold; }
    .ti-subtotal-row td.subtotal-label { text-align: right; padding-right: 14px; font-weight: bold; }
    .ti-subtotal-row td.subtotal-val { text-align: center; font-weight: bold; }
    .ti-total-row td.total-label { text-align: right; padding-right: 14px; font-weight: bold; font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic; }
    .ti-total-row td.total-val { text-align: center; font-weight: bold; }
    .ti-footer-table { table-layout: fixed; width: 100%; margin-top: -1px; border-top: none !important; }
    .ti-footer-table tr:first-child th, .ti-footer-table tr:first-child td { border-top: none !important; }
    .ti-bank-inner-table { width: 100%; border-collapse: collapse; border: none; }
    .ti-bank-inner-table td { border: 1px solid #000000; padding: 4px 6px; }
    .ti-bank-inner-table td.b-lbl { width: 110px; font-weight: bold; }
    table.ti-bank-inner-table tr:first-child td { border-top: none; }
    table.ti-bank-inner-table tr:last-child td { border-bottom: none; }
    table.ti-bank-inner-table tr td:first-child { border-left: none; }
    table.ti-bank-inner-table tr td:last-child { border-right: none; }
    .ti-sign-box-cell { text-align: center; vertical-align: bottom; padding: 10px; width: 38% !important; }
    .ti-sign-box-cell img { width: 130px; height: auto; display: block; margin: 0 auto 6px auto; }
    .ti-sign-person-title { font-weight: bold; font-size: 13px; line-height: 1.3; }

    /* Client rows continue the header grid (split out so only the top part repeats) */
    .ti-client-table { table-layout: fixed; width: 100%; margin-top: -1px; border-top: none !important; }
    .ti-client-table tr:first-child td { border-top: none !important; }

    /* Page flow wrapper: <thead> (logo, TAX INVOICE, company & invoice meta) repeats on
       every printed page when the invoice runs past one sheet. Invisible on screen. */
    table.ti-print-flow { width: 100%; border-collapse: collapse; border: none; }
    table.ti-print-flow > thead > tr > td,
    table.ti-print-flow > tbody > tr > td { padding: 0; border: none; vertical-align: top; }
    table.ti-print-flow > thead { display: table-header-group; }
    .ti-print-top-space { display: none; }

    @media print {
      /* Bottom margin box holds "Page X of Y"; using a margin box also keeps Chrome's
         own date/title/URL header & footer switched off. */
      @page {
        size: A4 portrait;
        margin: 0 0 9mm 0;
        @bottom-right {
          content: "Page " counter(page) " of " counter(pages);
          font-family: Arial, Helvetica, sans-serif;
          font-size: 9.5px;
          color: #334155;
          padding-right: 12mm;
          vertical-align: top;
        }
      }
      body { background: transparent !important; padding: 0 !important; gap: 0 !important; }
      .no-print-bar { display: none !important; }
      .ti-page { box-shadow: none !important; margin: 0 !important; width: 100% !important; min-height: 0 !important; padding: 0 15mm !important; display: block !important; }
      .ti-print-top-space { display: block; height: 12mm; }
      .doc-format-container:not(.active-doc) { display: none !important; }
      .doc-format-container.active-doc { display: block !important; width: 100% !important; }
      #doc-taxbill { page: taxbill; }
      @page taxbill { size: A4 portrait; margin: 0; }
      /* item rows, totals and the bank + seal box never split across pages */
      .ti-items-table tr.ti-subtotal-row,
      .ti-items-table tr.ti-total-row,
      .ti-footer-table,
      .ti-client-table tr { break-inside: avoid; page-break-inside: avoid; }
    }
    @include('pages.accounts.partials.taxbill_styles')
    @include('pages.accounts.partials.tax_invoice_header_styles')
    @include('pages.accounts.partials.tax_invoice_print_sizes')
    /* Same gap on all four sides (12mm). On a one-page invoice the Work Description row
       stretches to fill the sheet, so there is no empty band at the bottom. A longer invoice
       runs past the minimum height and flows onto more pages as before. */
    #doc-tax .ti-page { box-sizing: border-box; padding: 12mm; }
    #doc-tax table.ti-print-flow { height: 273mm; }
    #doc-tax table.ti-print-flow > thead > tr { height: 1px; }
    #doc-tax table.ti-print-flow > tbody > tr > td { height: 100%; }
    #doc-tax .ti-flow-body { height: 100%; display: flex; flex-direction: column; }
    #doc-tax .ti-flow-body > table.ti-items-table { flex: 1 1 auto; }
    @media print {
      @page { margin: 0 0 12mm 0; }
      #doc-tax .ti-page { padding: 0 12mm !important; }
      #doc-tax table.ti-print-flow { height: 284mm; }
    }
  </style>
  @include('pages.accounts.partials.invoice_round_corners')
</head>
<body>
  <div class="no-print-bar">
    <div class="brand-info">
      <strong style="color: #60a5fa;"><i class="fas fa-file-alt"></i> Temp Tax Invoice (Standalone)</strong> &bull;
      No: <strong>{{ $tempTax->invoice_no }}</strong> &bull;
      <span>{{ $tempTax->consignee_name }}</span>
    </div>
    <div class="bar-group">
      <span class="bar-section-label">Invoice:</span>
      <div class="format-switcher-group">
        <button type="button" id="btn-tax" class="doc-switch-btn format-btn {{ $activeType === 'tax' ? 'active' : '' }}" onclick="switchDocFormat('tax')">
          <i class="fas fa-receipt"></i> Tax Invoice (TI)
        </button>
        <button type="button" id="btn-taxbill" class="doc-switch-btn format-btn {{ $activeType === 'taxbill' ? 'active' : '' }}" onclick="switchDocFormat('taxbill')">
          <i class="fas fa-file-invoice-dollar"></i> Invoice
        </button>
      </div>
    </div>
    <div class="action-links">
      <button type="button" class="action-btn seal-status-btn blank-mode" onclick="openSealModal()" id="sealActionBtn" title="Seal & Signature Setup">
        <i class="fas fa-stamp"></i> <span id="sealStatusLabel">Seal: Blank (Manual)</span>
      </button>
      @can('temp_bill.edit')
      <a href="{{ route('accounts.temp-tax.edit', $tempTax->id) }}" class="action-btn secondary">
        <i class="fas fa-edit"></i> Edit
      </a>
      @endcan
      <a href="{{ route('accounts.receipts.proforma', ['tab' => $activeType === 'taxbill' ? 'temp-invoice' : 'temp-tax']) }}" class="action-btn secondary">
        <i class="fas fa-arrow-left"></i> Back to TI List
      </a>
      <button type="button" class="action-btn" onclick="gtmsDownloadPdf()" title="Opens the print window: choose Destination 'Save as PDF' and click Save">
        <i class="fas fa-file-pdf"></i> Download PDF
      </button>
      <button type="button" class="action-btn" onclick="window.print()">
        <i class="fas fa-print"></i> <span id="printBtnLabel">{{ $activeType === 'taxbill' ? 'Print Invoice' : 'Print Tax Invoice' }}</span>
      </button>
    </div>
  </div>

  @php
    $items = $tempTax->items;
    $gstRate = (float) ($tempTax->gst_rate ?? 0);
    $halfRateLabel = rtrim(rtrim(inr($gstRate / 2), '0'), '.');
    $gstAmount = round((float) $tempTax->gst_amount, 2);
    $sgst = round($gstAmount / 2, 2);
    $cgst = round($gstAmount - $sgst, 2);
    $wordsFormatted = $tempTax->amount_in_words ?: \App\Models\Quotation::formatRupeesOnly(\App\Models\Quotation::convertToIndianCurrencyWords((float) $tempTax->grand_total));
    $addressLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $tempTax->consignee_address) ?: [])));
    $locLine = trim(implode(', ', array_filter([$tempTax->consignee_district, $tempTax->consignee_state])));
    $authLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $tempTax->work_authorized_by) ?: [])));
    $referenceText = trim(trim((string) $tempTax->reference_mineral) . ' ' . trim((string) $tempTax->reference_details));
    $referenceLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $referenceText) ?: [])));
    $tih = [
      'invoiceNo'      => $tempTax->invoice_no,
      'invoiceDate'    => $tempTax->invoice_date?->format('d.m.Y'),
      'gstin'          => $tempTax->gstin,
      'pan'            => $tempTax->pan,
      'clientName'     => $tempTax->consignee_name,
      'addressLines'   => !empty($addressLines) ? $addressLines : array_filter([$locLine]),
      'clientGstin'    => $tempTax->consignee_gstin,
      'authLines'      => $authLines,
      'particulars'    => $tempTax->subject,
      'referenceLines' => $referenceLines,
    ];
    $hasBank = $tempTax->bank_account_name || $tempTax->bank_account_number || $tempTax->bank_name_branch || $tempTax->bank_ifsc_code;
  @endphp

  <div id="doc-tax" class="doc-format-container {{ $activeType === 'tax' ? 'active-doc' : '' }}">
  <div class="ti-page">
    <table class="ti-print-flow">
    <thead><tr><td>
    <div class="ti-print-top-space"></div>
    <!-- 1. Logo + TAX INVOICE row (repeats on every printed page) -->
    @include('pages.accounts.partials.tax_invoice_header', ['part' => 'logo'])
    </td></tr></thead>
    <tbody><tr><td><div class="ti-flow-body">

    <!-- Company & invoice meta + client rows (first page only) -->
    @include('pages.accounts.partials.tax_invoice_header', ['part' => 'details'])

    <!-- 2. Work Description, Items & Totals Table -->
    <table class="ti-invoice-grid ti-items-table">
      <colgroup>
        <col style="width: 75%;">
        <col style="width: 25%;">
      </colgroup>
      <thead>
        <tr class="ti-table-header">
          <th>WORK DESCRIPTION</th>
          <th>AMOUNT</th>
        </tr>
      </thead>
      <tbody>

        @foreach($items as $item)
        <tr>
          <td class="ti-desc-cell">
            <ul>
              @foreach($item->bullets as $bullet)
                <li>{{ $bullet }}</li>
              @endforeach
            </ul>
          </td>
          <td class="ti-amount-cell">{{ inr((float) $item->amount) }}</td>
        </tr>
        @endforeach

        @if($items->count() > 1)
        <tr class="ti-subtotal-row">
          <td class="subtotal-label">Sub Total (Taxable Value)</td>
          <td class="subtotal-val">{{ inr((float) $tempTax->subtotal) }}</td>
        </tr>
        @endif

        <tr class="ti-subtotal-row">
          <td class="subtotal-label">SGST @ {{ $halfRateLabel }} %</td>
          <td class="subtotal-val">{{ inr($sgst) }}</td>
        </tr>
        <tr class="ti-subtotal-row">
          <td class="subtotal-label">CGST @ {{ $halfRateLabel }}%</td>
          <td class="subtotal-val">{{ inr($cgst) }}</td>
        </tr>
        <tr class="ti-total-row">
          <td class="total-label" style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic;"><em>TOTAL ( {{ $wordsFormatted }} )</em></td>
          <td class="total-val">{{ inr((float) $tempTax->grand_total) }}</td>
        </tr>
      </tbody>
    </table>

    <!-- 3. Remittance Bank & Signature Footer Table -->
    <table class="ti-invoice-grid ti-footer-table">
      <colgroup>
        <col style="width: 62%;">
        <col style="width: 38%;">
      </colgroup>
      <tbody>
        <tr>
          <td style="padding: 0; vertical-align: bottom;">
            @if($hasBank)
              <table class="ti-bank-inner-table">
                <tr>
                  <td class="b-lbl">Name</td>
                  <td>{{ $tempTax->bank_account_name ?: '-' }}</td>
                </tr>
                <tr>
                  <td class="b-lbl">Account No.</td>
                  <td style="font-family: monospace; font-weight: bold;">{{ $tempTax->bank_account_number ?: '-' }}</td>
                </tr>
                <tr>
                  <td class="b-lbl">Bank/Branch</td>
                  <td>{{ $tempTax->bank_name_branch ?: '-' }}</td>
                </tr>
                <tr>
                  <td class="b-lbl">IFSC Code</td>
                  <td style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $tempTax->bank_ifsc_code ?: '-' }}</td>
                </tr>
              </table>
            @else
              <table class="ti-bank-inner-table">
                <tr>
                  <td class="b-lbl">Payment Mode</td>
                  <td style="font-weight: bold;">Cash</td>
                </tr>
              </table>
            @endif
          </td>
          <td class="ti-sign-box-cell">
            <div class="invoice-seal-slot">
              @if(!empty($sealImageUrl))
                <img src="{{ $sealImageUrl }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
                <div class="seal-empty-space" style="display: none;"></div>
              @else
                <img src="" alt="Authorized Signatory Seal" class="invoice-seal-img" style="display: none;">
                <div class="seal-empty-space"></div>
              @endif
            </div>
            <div class="ti-sign-person-title"></div>
          </td>
        </tr>
      </tbody>
    </table>
    </div></td></tr></tbody>
    </table>
  </div>
  </div>

  @include('pages.accounts.partials.tax_invoice_footer_row')
  @include('pages.accounts.partials.temp_tax_invoice_bill', ['tempTax' => $tempTax, 'activeType' => $activeType, 'sealImageUrl' => $sealImageUrl])
  @include('pages.accounts.partials.taxbill_paginate')

  <script>
    /* Switch between Tax Invoice and Invoice without reloading (same as the Receipt print) */
    function switchDocFormat(type) {
      document.querySelectorAll('.doc-format-container').forEach(function (el) { el.classList.remove('active-doc'); });
      document.querySelectorAll('.format-btn').forEach(function (btn) { btn.classList.remove('active'); });
      var doc = document.getElementById('doc-' + type);
      var btn = document.getElementById('btn-' + type);
      if (doc) { doc.classList.add('active-doc'); }
      if (btn) { btn.classList.add('active'); }
      var label = type === 'taxbill' ? 'Invoice' : 'Tax Invoice';
      document.title = label + ' \u2022 ' + @json($tempTax->invoice_no) + ' \u2022 ' + @json((string) $tempTax->consignee_name) + ' \u2022 GTMS';
      var printLbl = document.getElementById('printBtnLabel');
      if (printLbl) { printLbl.textContent = 'Print ' + label; }
      if (window.history && window.history.replaceState) {
        var url = new URL(window.location.href);
        url.searchParams.set('type', type);
        window.history.replaceState(null, '', url.toString());
      }
    }
  </script>

  @include('pages.accounts.partials.invoice_seal_modal')
@include('pages.accounts.partials.print_pdf_download')
</body>
</html>
