<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Tax Invoice &bull; {{ $tempTax->invoice_no }} &bull; {{ $tempTax->consignee_name }} &bull; GTMS</title>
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
    .ti-table-header th { font-weight: bold; text-align: center; padding: 6px; }
    .ti-desc-cell { width: 75%; padding: 12px 10px; vertical-align: top; }
    .ti-desc-cell ul { margin-left: 20px; list-style-type: disc; }
    .ti-desc-cell li { margin-bottom: 5px; }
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
          padding-right: 15mm;
          vertical-align: top;
        }
      }
      body { background: transparent !important; padding: 0 !important; gap: 0 !important; }
      .no-print-bar { display: none !important; }
      .ti-page { box-shadow: none !important; margin: 0 !important; width: 100% !important; min-height: 0 !important; padding: 0 15mm !important; display: block !important; }
      .ti-print-top-space { display: block; height: 12mm; }
      /* item rows, totals and the bank + seal box never split across pages */
      .ti-items-table tr.ti-subtotal-row,
      .ti-items-table tr.ti-total-row,
      .ti-footer-table,
      .ti-client-table tr { break-inside: avoid; page-break-inside: avoid; }
      .ti-footer-table { break-before: avoid; page-break-before: avoid; }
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
    <div class="action-links">
      <button type="button" class="action-btn seal-status-btn blank-mode" onclick="openSealModal()" id="sealActionBtn" title="Seal & Signature Setup">
        <i class="fas fa-stamp"></i> <span id="sealStatusLabel">Seal: Blank (Manual)</span>
      </button>
      @can('account.edit')
      <a href="{{ route('accounts.temp-tax.edit', $tempTax->id) }}" class="action-btn secondary">
        <i class="fas fa-edit"></i> Edit
      </a>
      @endcan
      <a href="{{ route('accounts.receipts.proforma', ['tab' => 'temp-tax']) }}" class="action-btn secondary">
        <i class="fas fa-arrow-left"></i> Back to TI List
      </a>
      <button type="button" class="action-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print Tax Invoice
      </button>
    </div>
  </div>

  @php
    $items = $tempTax->items;
    $gstRate = (float) ($tempTax->gst_rate ?? 0);
    $halfRateLabel = rtrim(rtrim(number_format($gstRate / 2, 2), '0'), '.');
    $gstAmount = round((float) $tempTax->gst_amount, 2);
    $sgst = round($gstAmount / 2, 2);
    $cgst = round($gstAmount - $sgst, 2);
    $wordsFormatted = $tempTax->amount_in_words ?: \App\Models\Quotation::formatRupeesOnly(\App\Models\Quotation::convertToIndianCurrencyWords((float) $tempTax->grand_total));
    $addressLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $tempTax->consignee_address) ?: [])));
    $locLine = trim(implode(', ', array_filter([$tempTax->consignee_district, $tempTax->consignee_state])));
    $authLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $tempTax->work_authorized_by) ?: [])));
    $referenceText = trim(trim((string) $tempTax->reference_mineral) . ' ' . trim((string) $tempTax->reference_details));
    $referenceLines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $referenceText) ?: [])));
    $hasBank = $tempTax->bank_account_name || $tempTax->bank_account_number || $tempTax->bank_name_branch || $tempTax->bank_ifsc_code;
  @endphp

  <div class="ti-page">
    <table class="ti-print-flow">
    <thead><tr><td>
    <div class="ti-print-top-space"></div>
    <!-- 1. Logo + TAX INVOICE row (repeats on every printed page; kept short because
         Chrome does not repeat a table header taller than about a quarter page) -->
    <table class="ti-invoice-grid ti-header-table">
      <colgroup>
        <col style="width: 50%;">
        <col style="width: 50%;">
      </colgroup>
      <tbody>
        <tr>
          <td class="ti-top-logo-cell">
            <img src="{{ asset('images/invoices/gtms_logo.png') }}" alt="GTMS Logo">
          </td>
          <td class="ti-top-title-cell">
            <div class="ti-tax-invoice-heading">TAX INVOICE</div>
          </td>
        </tr>


      </tbody>
    </table>
    </td></tr></thead>
    <tbody><tr><td>

    <!-- Company & invoice meta + client rows (first page only) -->
    <table class="ti-invoice-grid ti-client-table">
      <colgroup>
        <col style="width: 50%;">
        <col style="width: 50%;">
      </colgroup>
      <tbody>
        <tr>
          <td class="ti-company-info-cell">
            <div class="ti-company-name">GEO TECHNICAL MINING SOLUTIONS</div>
            <div class="ti-company-iso">(A NABET Accredited &amp; ISO Certified)</div>
            <div>No: 2/548/D, Thadangam, Thokkampatti (post),</div>
            <div>Dharmapuri-636705. Tamil Nadu.</div>
            <div style="margin-top: 2px;"><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;</div>
          </td>
          <td class="ti-company-meta-cell">
            <table class="ti-meta-sub-table">
              <tr>
                <td class="m-lbl">Invoice No.:</td>
                <td><strong>{{ $tempTax->invoice_no }}</strong></td>
              </tr>
              <tr>
                <td class="m-lbl">Invoice Date:</td>
                <td><strong>{{ $tempTax->invoice_date?->format('d/m/Y') }}</strong></td>
              </tr>
              <tr>
                <td class="m-lbl">GSTIN:</td>
                <td><strong>{{ $tempTax->gstin ?: '33AAQFG5164R1ZN' }}</strong></td>
              </tr>
              <tr>
                <td class="m-lbl">PAN:</td>
                <td><strong>{{ $tempTax->pan ?: 'AAQFG5164R' }}</strong></td>
              </tr>
              <tr>
                <td class="m-lbl">Web:</td>
                <td>www.gtmsind.com</td>
              </tr>
              <tr>
                <td class="m-lbl">Mob:</td>
                <td>+91 9790462882<br>+91 7010076633</td>
              </tr>
            </table>
          </td>
        </tr>
        <tr>
          <td class="ti-label-col">CLIENT NAME</td>
          <td class="ti-value-col" style="color: #c00000; font-style: italic; font-weight: bold;">
            {{ strtoupper($tempTax->consignee_name) }}
          </td>
        </tr>
        <tr>
          <td class="ti-label-col">CLIENT ADDRESS</td>
          <td class="ti-value-col" style="font-style: italic;">
            @forelse($addressLines as $line)
              {{ $line }}@if(!$loop->last)<br>@endif
            @empty
              {{ $locLine ?: '-' }}
            @endforelse
          </td>
        </tr>
        <tr>
          <td class="ti-label-col">GSTIN</td>
          <td class="ti-value-col">
            {{ $tempTax->consignee_gstin ?: 'Unregistered / Exempt' }}
          </td>
        </tr>
        <tr>
          <td class="ti-label-col">WORK AUTHORIZED BY</td>
          <td class="ti-value-col">
            @forelse($authLines as $line)
              {{ $line }}@if(!$loop->last)<br>@endif
            @empty
              -
            @endforelse
          </td>
        </tr>
        <tr>
          <td class="ti-label-col">PARTICULARS</td>
          <td class="ti-value-col">
            <strong><em>{{ $tempTax->subject ?: '-' }}</em></strong>
          </td>
        </tr>
        <tr>
          <td class="ti-label-col">REFERENCE</td>
          <td class="ti-value-col">
            <em>
              @forelse($referenceLines as $line)
                {{ $line }}@if(!$loop->last)<br>@endif
              @empty
                -
              @endforelse
            </em>
          </td>
        </tr>
      </tbody>
    </table>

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
          <td class="ti-amount-cell">{{ number_format((float) $item->amount, 2) }}</td>
        </tr>
        @endforeach

        @if($items->count() > 1)
        <tr class="ti-subtotal-row">
          <td class="subtotal-label">Sub Total (Taxable Value)</td>
          <td class="subtotal-val">{{ number_format((float) $tempTax->subtotal, 2) }}</td>
        </tr>
        @endif

        <tr class="ti-subtotal-row">
          <td class="subtotal-label">SGST @ {{ $halfRateLabel }} %</td>
          <td class="subtotal-val">{{ number_format($sgst, 2) }}</td>
        </tr>
        <tr class="ti-subtotal-row">
          <td class="subtotal-label">CGST @ {{ $halfRateLabel }}%</td>
          <td class="subtotal-val">{{ number_format($cgst, 2) }}</td>
        </tr>
        <tr class="ti-total-row">
          <td class="total-label" style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic;"><em>TOTAL ( {{ $wordsFormatted }} )</em></td>
          <td class="total-val">{{ number_format((float) $tempTax->grand_total, 2) }}</td>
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
    </td></tr></tbody>
    </table>
  </div>

  @include('pages.accounts.partials.invoice_seal_modal')
</body>
</html>
