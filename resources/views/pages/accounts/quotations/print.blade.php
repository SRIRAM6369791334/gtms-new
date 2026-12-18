<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Quotation - {{ $quotation->quotation_number }} - {{ $quotation->company_name ?: $quotation->customer_name }}</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* margin 0 hides the browser's date/title/URL header; bottom 7mm reserves space for the pinned footer & page counter */
    @page {
      size: A4 portrait;
      margin: 0 0 7mm 0;
      @bottom-right {
        content: "Page " counter(page) " of " counter(pages);
        font: bold 11px Arial, Helvetica, sans-serif;
        margin-right: 14mm;
      }
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: "Times New Roman", Times, serif;
      background-color: #525659;
      color: #000000;
      line-height: 1.4;
      padding: 24px;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 24px;
    }


    /* Continuous Sheet Layout (no artificial empty page gaps) */
    .page {
      background: #ffffff;
      width: 210mm;
      min-height: auto;
      padding: 14mm 12mm 12mm 12mm;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      position: relative;
      page-break-after: auto;
      font-family: "Times New Roman", Times, serif;
      font-size: 18px;
      color: #000000;
      line-height: 1.35;
    }

    /* GTMS Authentic Letterhead Header */
    .gtms-letterhead {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      padding-top: 6px;
      padding-bottom: 12px;
      border-bottom: 2px solid #BA1B1F;
      margin-bottom: 14px;
    }

    .gtms-letterhead-logo {
      flex: 0 0 115px;
      max-width: 115px;
      text-align: center;
    }

    .gtms-letterhead-logo img {
      width: 122%;
      height: 130px;
      max-height: 130px;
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
      font-size: 27px;
      font-weight: bold;
      color: #BA1B1F;
      letter-spacing: 0.5px;
      margin: 0 0 2px 0;
      line-height: 1.12;
    }

    .gtms-letterhead-accreditation {
      font-size: 17px;
      font-weight: bold;
      color: #000000;
      margin-bottom: 2px;
      line-height: 1.2;
    }

    .gtms-letterhead-address {
      font-size: 16px;
      color: #000000;
      line-height: 1.22;
      margin-bottom: 2px;
    }

    .gtms-letterhead-contact {
      font-size: 15.5px;
      color: #000000;
      line-height: 1.25;
    }

    .doc-title {
      text-align: center;
      font-size: 24px;
      font-weight: bold;
      text-decoration: underline;
      letter-spacing: 1.5px;
      margin-bottom: 10px;
    }

    .meta-bar {
      display: flex;
      justify-content: space-between;
      font-size: 16px;
      font-weight: bold;
      margin-bottom: 10px;
    }

    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 16px;
    }

    table,
    th,
    td {
      border: 1px solid #000000;
    }

    th,
    td {
      padding: 5px 8px;
    }

    .consignee-table {
      margin-bottom: 12px;
      font-size: 16px;
    }

    .consignee-table td.header-cell {
      font-weight: bold;
      width: 42%;
      vertical-align: top;
    }

    .consignee-table td.value-cell {
      width: 58%;
      vertical-align: top;
    }

    .subject-row td {
      padding: 6px 8px;
      font-size: 17px;
    }

    .section-heading-main {
      font-size: 17.5px;
      font-weight: bold;
      text-decoration: underline;
      margin: 12px 0 10px 0;
    }

    .section-heading {
      font-size: 16.5px;
      font-weight: bold;
      text-decoration: underline;
      margin: 10px 0 4px 0;
    }

    ul.scope-list {
      margin-left: 24px;
      margin-bottom: 8px;
      list-style-type: disc;
    }

    ul.scope-list li {
      margin-bottom: 3px;
      font-size: 16px;
    }

    .cost-table {
      margin-top: 8px;
      margin-bottom: 10px;
      font-size: 16.5px;
    }

    .cost-table th {
      background-color: #f8fafc;
      font-weight: bold;
      text-align: center;
      padding: 5px 6px;
      font-size: 16px;
    }

    .cost-table td {
      padding: 4px 6px;
      vertical-align: top;
      font-size: 16.5px;
    }

    .cost-table td.cell-sno {
      width: 6%;
      text-align: center;
      font-weight: 600;
    }

    .cost-table td.cell-desc {
      width: 44%;
      text-align: left;
    }

    .cost-table td.cell-desc .service-title {
      font-weight: bold;
      color: #000000;
      font-size: 17px;
      margin-bottom: 2px;
      line-height: 1.25;
    }

    .cost-table td.cell-desc .service-desc {
      font-size: 15.5px;
      color: #374151;
      line-height: 1.25;
    }

    .cost-table td.cell-desc ul.service-desc-list {
      margin: 3px 0 0 18px;
      padding: 0;
      list-style-type: disc;
      font-size: 15.5px;
      color: #374151;
      line-height: 1.3;
    }

    .cost-table td.cell-desc ul.service-desc-list li {
      margin-bottom: 2px;
    }

    .cost-table td.cell-qty {
      width: 10%;
      text-align: center;
      font-weight: 500;
    }

    .cost-table td.cell-unit {
      width: 9%;
      text-align: center;
      color: #374151;
    }

    .cost-table td.cell-rate {
      width: 15%;
      text-align: right;
      font-weight: 500;
    }

    .cost-table td.cell-total {
      width: 16%;
      text-align: right;
      font-weight: bold;
    }

    .cost-table tr.row-total td.label {
      text-align: right;
      font-weight: bold;
      font-style: italic;
      padding-right: 10px;
      font-size: 16.5px;
    }

    .cost-table tr.row-total td.val {
      text-align: right;
      font-weight: bold;
      padding-right: 6px;
      font-size: 16.5px;
    }

    .terms-box {
      margin-top: 12px;
      margin-bottom: 12px;
      font-size: 15.5px;
    }

    .terms-box .section-heading {
      font-size: 16.5px;
      margin: 4px 0 4px 0;
    }

    .terms-box ol {
      margin-left: 20px;
      margin-top: 3px;
      margin-bottom: 4px;
    }

    .terms-box li {
      margin-bottom: 4px;
      line-height: 1.32;
    }

    .account-table {
      width: auto;
      min-width: 75%;
      margin-top: 4px;
      font-size: 15.5px;
    }

    .account-table td {
      padding: 3px 7px;
    }

    .account-table td.lbl {
      width: 150px;
      font-weight: bold;
    }

    .terms-box,
    .remittance-box,
    .signatory-box {
      break-inside: avoid;
      page-break-inside: avoid;
    }

    /* Repeating Print Header/Footer Shell (repeats GTMS Letterhead on Page 2+) */
    table.print-flow {
      width: 100%;
      border-collapse: collapse;
      border: none !important;
    }

    table.print-flow>thead>tr>td,
    table.print-flow>tbody>tr>td,
    table.print-flow>tfoot>tr>td {
      border: none !important;
      padding: 0 !important;
      vertical-align: top;
    }

    table.print-flow>thead {
      display: table-header-group;
    }

    table.print-flow>tfoot {
      display: table-footer-group;
    }

    table.print-flow>tfoot>tr>td {
      vertical-align: bottom;
    }

    table.print-flow>tfoot .pi-footer-banner {
      margin-top: 20px;
    }

    .print-top-space,
    .print-bottom-space,
    .pi-fixed-footer {
      display: none;
    }

    @include('pages.accounts.partials.proforma_services_footer_styles')

    @media print {
      body {
        background: none;
        padding: 0;
        gap: 0;
        display: block;
      }

      .page {
        box-shadow: none;
        padding: 0 14mm;
        margin: 0;
        width: 100%;
        min-height: auto;
        display: block;
        line-height: 1.22;
      }

      .gtms-letterhead {
        padding-top: 0;
        padding-bottom: 5px;
        margin-bottom: 6px;
      }

      .gtms-letterhead-logo img {
        height: 96px !important;
        max-height: 96px !important;
      }

      .print-top-space {
        display: block;
        height: 8mm;
      }

      table.print-flow>tfoot {
        break-inside: avoid;
      }

      /* tfoot keeps its height as a spacer so content never runs under the pinned footer */
      table.print-flow>tfoot .pi-footer-banner {
        visibility: hidden;
        margin-top: 6px;
        padding-top: 7px;
      }

      table.print-flow>tfoot .pi-footer-banner li + li {
        margin-top: 3px;
      }

      .pi-fixed-footer {
        display: block;
        position: fixed;
        left: 0;
        right: 0;
        bottom: 0;
        padding: 6px 14mm 0 14mm;
      }

      .pi-fixed-footer .pi-footer-banner {
        margin-top: 0;
        border-top: 1px solid #ba1b1f;
        padding-top: 7px;
      }

      .pi-fixed-footer .pi-footer-banner li + li {
        margin-top: 3px;
      }

      .cost-table thead {
        display: table-header-group;
      }

      .cost-table th,
      .cost-table td {
        padding: 3px 6px;
      }

      .cost-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
      }

      /* When the cost table spans pages, draw side/top borders on cells so lines stop at the last row on each page */
      table.cost-table {
        border-left: 0 !important;
        border-right: 0 !important;
      }

      table.cost-table > :is(thead, tbody) > tr > :is(td, th):first-child {
        border-left: 1px solid #000000 !important;
      }

      table.cost-table > :is(thead, tbody) > tr > :is(td, th):last-child {
        border-right: 1px solid #000000 !important;
      }

      table.cost-table:has(> thead) {
        border-top: 0 !important;
      }

      table.cost-table > thead > tr:first-child > th {
        border-top: 1px solid #000000 !important;
      }

      table.cost-table > thead > tr:first-child > th:first-child {
        border-top-left-radius: var(--inv-radius, 10px);
      }

      table.cost-table > thead > tr:first-child > th:last-child {
        border-top-right-radius: var(--inv-radius, 10px);
      }

      table.cost-table > tbody > tr.row-total + tr.row-total {
        break-before: avoid;
        page-break-before: avoid;
      }
    }
  </style>
  @include('pages.accounts.partials.invoice_round_corners')
  @include('pages.accounts.partials.print_toolbar_styles')
  <style>
    .signatory-box .invoice-seal-caption {
      font-size: 14.5px;
      margin-bottom: 4px;
    }

    .remittance-signatory-row {
      display: flex;
      justify-content: space-between;
      align-items: stretch;
      gap: 18px;
      margin-top: 14px;
      break-inside: avoid;
      page-break-inside: avoid;
    }

    .remittance-col {
      flex: 1 1 50%;
      width: 50%;
      min-width: 0;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
    }

    .remittance-col .remittance-box {
      margin-top: 0;
    }

    .remittance-col table.account-table {
      width: 100% !important;
      min-width: 0;
      font-size: 14.5px;
    }

    .remittance-col table.account-table td {
      padding: 4px 7px;
      vertical-align: top;
    }

    .remittance-col table.account-table td.lbl {
      width: 138px;
      white-space: nowrap;
    }

    .signatory-box .prepared-meta {
      margin-top: 10px;
      font-size: 14px;
      color: #64748b;
      text-align: center;
    }

    .signatory-box {
      flex: 1 1 50%;
      width: 50%;
      min-width: 0;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      align-items: center;
      text-align: center;
      padding-top: 4px;
    }

    .signatory-box .signatory-inner {
      width: 100%;
      max-width: 340px;
      text-align: center;
    }
  </style>
</head>

<body>

  <!-- Screen Floating Action Bar (Hidden during Print) -->
  @component('pages.accounts.partials.print_toolbar')
  @slot('heading')
  <strong class="brand-name">Quotation</strong> &bull; {{ $quotation->quotation_number }}
  @endslot

  <div class="action-links">
    <button type="button" class="action-btn seal-status-btn blank-mode" onclick="openSealModal()" id="sealActionBtn" title="Seal & Signature Setup">
      <i class="fas fa-stamp"></i> <span id="sealStatusLabel">Seal: Blank (Manual)</span>
    </button>
    <a href="{{ route('accounts.quotations.show', $quotation->id) }}" class="action-btn secondary">
      <i class="fas fa-arrow-left"></i> Back to Quotation
    </a>
    <button type="button" class="action-btn" onclick="gtmsDownloadPdf()" title="Opens the print window: choose Destination 'Save as PDF' and click Save">
      <i class="fas fa-file-pdf"></i> Download PDF
    </button>
    <button type="button" class="action-btn" onclick="window.print()">
      <i class="fas fa-print"></i> Print / Save as PDF
    </button>
  </div>
  @endcomponent

  @php
  // Subject
  $subject = $quotation->subject ?: 'Quotation for Environmental Clearance falls in "B2" Category Project';
  $bank = $quotation->bankAccount ?? \App\Models\BankAccount::where('is_default', true)->first() ?? \App\Models\BankAccount::first();
  @endphp

  <!-- CONTINUOUS PROPOSAL & SCHEDULE (repeats letterhead on Page 2+ in Print) -->
  <div class="page">
    <table class="print-flow">
      <thead>
        <tr>
          <td>
            <div class="print-top-space"></div>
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
      <tfoot>
        <tr>
          <td>
            @include('pages.accounts.partials.proforma_services_footer')
          </td>
        </tr>
      </tfoot>
      <tbody>
        <tr>
          <td>

            <h1 class="doc-title">QUOTATION</h1>

            <div class="meta-bar">
              <span>Quot No : {{ $quotation->quotation_number }}</span>
              <span>Date: {{ $quotation->created_at ? $quotation->created_at->format('d.m.Y') : date('d.m.Y') }}</span>
            </div>

            <table class="consignee-table">
              <tbody>
                <tr>
                  <td class="header-cell">Name and Address of the Consignee</td>
                  <td class="value-cell">
                    <strong>M/s. {{ $quotation->company_name ?: $quotation->customer_name }},</strong><br>
                    @if($quotation->address)
                    {!! nl2br(e($quotation->address)) !!}<br>
                    @else
                    @if($quotation->village) {{ $quotation->village }}, @endif
                    @if($quotation->taluk) {{ $quotation->taluk }}, @endif
                    {{ $quotation->district?->name ?? 'Tamil Nadu' }}<br>
                    @endif
                    Tamil Nadu State.
                    @if($quotation->gst_number)
                    <div style="margin-top: 3px;"><strong>GSTIN:</strong> {{ $quotation->gst_number }}</div>
                    @endif
                  </td>
                </tr>
                <tr>
                  <td class="header-cell">Contact Person &amp; Designation</td>
                  <td class="value-cell">
                    {{ $quotation->customer_name ?: 'Authorized Representative' }}<br>
                    {{ $quotation->phone ? '+91 ' . preg_replace('/^\+?91\s*/', '', $quotation->phone) : 'N/A' }}
                    @if($quotation->email)
                    | {{ $quotation->email }}
                    @endif
                  </td>
                </tr>
                @if($quotation->quarry_name || $quotation->survey_numbers || $quotation->area_extent_ha)
                <tr>
                  <td class="header-cell">Quarry / Project Particulars</td>
                  <td class="value-cell">
                    @if($quotation->quarry_name)<strong>{{ $quotation->quarry_name }}</strong>@endif
                    @if($quotation->survey_numbers) &bull; S.F. No: {{ $quotation->survey_numbers }}@endif
                    @if($quotation->area_extent_ha) &bull; Extent: {{ is_numeric($quotation->area_extent_ha) ? number_format((float)$quotation->area_extent_ha, 4) : $quotation->area_extent_ha }} Ha @endif
                    @if($quotation->mineral_name) &bull; Mineral: {{ $quotation->mineral_name }}@endif
                    @if($quotation->village || $quotation->taluk)
                    <br><span style="font-size: 14.5px; color: #333333;">Location: {{ implode(', ', array_filter([$quotation->village, $quotation->taluk, $quotation->district?->name])) }}</span>
                    @endif
                  </td>
                </tr>
                @endif
                <tr class="subject-row">
                  <td colspan="2">
                    <strong>Subject:</strong> {{ $subject }}
                  </td>
                </tr>
              </tbody>
            </table>

            <table class="cost-table">
              <thead>
                <tr>
                  <th style="width: 6%;">S. No.</th>
                  <th style="width: 44%; text-align: left;">Service Description &amp; Statutory Scope</th>
                  <th style="width: 10%;">Qty</th>
                  <th style="width: 9%;">Unit</th>
                  <th style="width: 15%; text-align: right;">Unit Rate (₹)</th>
                  <th style="width: 16%; text-align: right;">Total (₹)</th>
                </tr>
              </thead>
              <tbody>
                @forelse($quotation->items as $index => $item)
                <tr>
                  <td class="cell-sno">{{ $loop->iteration }}</td>
                  <td class="cell-desc">
                    <div class="service-title">{{ $item->service_name }}</div>
                    @if($item->description)
                    @php
                    $descLines = array_values(array_filter(array_map(function ($line) {
                    return trim(preg_replace('/^[•\-\*]\s*/u', '', trim($line)));
                    }, preg_split('/\r\n|\r|\n/', $item->description)), function ($line) {
                    return $line !== '';
                    }));
                    @endphp
                    @if(count($descLines) > 0)
                    <ul class="service-desc-list">
                      @foreach($descLines as $descLine)
                      <li>{{ $descLine }}</li>
                      @endforeach
                    </ul>
                    @endif
                    @endif
                  </td>
                  <td class="cell-qty">{{ inr($item->quantity) }}</td>
                  <td class="cell-unit">{{ $item->unit ?: 'Job' }}</td>
                  <td class="cell-rate">{{ inr($item->unit_rate) }}</td>
                  <td class="cell-total">{{ inr($item->subtotal) }}</td>
                </tr>
                @empty
                <tr>
                  <td class="cell-sno">1</td>
                  <td class="cell-desc">
                    <div class="service-title">Statutory Mining Scope Services</div>
                  </td>
                  <td class="cell-qty">1.00</td>
                  <td class="cell-unit">Job</td>
                  <td class="cell-rate">{{ inr($quotation->subtotal) }}</td>
                  <td class="cell-total">{{ inr($quotation->subtotal) }}</td>
                </tr>
                @endforelse

                <tr class="row-total">
                  <td colspan="5" class="label">TOTAL</td>
                  <td class="val">{{ inr($quotation->subtotal) }}</td>
                </tr>
                <tr class="row-total">
                  <td colspan="5" class="label">SGST &amp; CGST @ {{ number_format($quotation->tax_rate, 0) }}%</td>
                  <td class="val">{{ inr($quotation->tax_amount) }}</td>
                </tr>
                <tr class="row-total">
                  <td colspan="5" class="label" style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic; text-align: right; padding-right: 10px;">
                    TOTAL ({{ $quotation->amount_in_words_rupees_only }})
                  </td>
                  <td class="val">{{ inr($quotation->total_amount) }}</td>
                </tr>
              </tbody>
            </table>

            <div class="terms-box" style="margin-top: 14px; margin-bottom: 14px;">
              <div class="section-heading" style="margin-bottom: 6px;">Terms &amp; Conditions:</div>
              <ol style="margin-left: 22px; line-height: 1.38;">
                @if($quotation->payment_terms)
                @foreach(preg_split('/\r\n|\r|\n/', $quotation->payment_terms) as $line)
                @php $clean = trim(preg_replace('/^\d+[\.\)]\s*/', '', $line)); @endphp
                @if(!empty($clean))
                <li style="margin-bottom: 5px;">{{ $clean }}</li>
                @endif
                @endforeach
                @else
                <li style="margin-bottom: 5px;">All payments shall be made by Online payment or Demand Draft or Cheque, payable at GTMS.</li>
                <li style="margin-bottom: 5px;">All the applicable statutory fees at various stages of the approvals (towards EC) shall be paid by the project proponent and is not included in the scope of this proposal.</li>
                <li style="margin-bottom: 5px;">The scope of our consultancy services includes Environmental Clearance (EC) from SEIAA.</li>
                @endif
              </ol>

              @if($quotation->exclusions)
              <div class="section-heading" style="margin-top: 12px; margin-bottom: 6px;">Exclusions:</div>
              <ol style="margin-left: 22px; line-height: 1.38;">
                @foreach(preg_split('/\r\n|\r|\n/', $quotation->exclusions) as $line)
                @php $cleanEx = trim(preg_replace('/^\d+[\.\)]\s*/', '', $line)); @endphp
                @if(!empty($cleanEx))
                <li style="margin-bottom: 5px;">{{ $cleanEx }}</li>
                @endif
                @endforeach
              </ol>
              @endif
            </div>

            <div class="remittance-signatory-row">
              <div class="remittance-col">
                <div class="remittance-box">
                  <div class="section-heading" style="font-size: 16px; margin-top: 0; margin-bottom: 6px;">Official Remittance Account Details</div>
                  <table class="account-table">
                    <tbody>
                      <tr>
                        <td class="lbl">Beneficiary Name</td>
                        <td style="font-weight: bold;">{{ $bank->account_name ?? 'Geo Technical Mining Solutions' }}</td>
                      </tr>
                      <tr>
                        <td class="lbl">Account No.</td>
                        <td style="font-family: monospace; font-weight: bold; font-size: 15.5px;">{{ $bank->account_number ?? '107302000001265' }}</td>
                      </tr>
                      <tr>
                        <td class="lbl">Bank / Branch</td>
                        <td>{{ $bank->bank_name ?? 'Indian Overseas Bank' }}{{ !empty($bank->branch_name) ? '/ ' . $bank->branch_name : '' }}</td>
                      </tr>
                      <tr>
                        <td class="lbl">IFSC Code</td>
                        <td style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $bank->ifsc_code ?? 'IOBA0001073' }}</td>
                      </tr>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Authorized Signatory Stamp & Signature Block -->
              <div class="signatory-box">
                <div class="signatory-inner">
                  <div style="font-size: 15px; font-weight: bold; margin-bottom: 4px;">For GEO TECHNICAL MINING SOLUTIONS</div>
                  <div class="invoice-seal-slot">
                    @if(!empty($sealImageUrl))
                      <img src="{{ $sealImageUrl }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
                      <div class="seal-empty-space" style="display: none;"></div>
                    @else
                      <img src="" alt="Authorized Signatory Seal" class="invoice-seal-img" style="display: none;">
                      <div class="seal-empty-space"></div>
                    @endif
                  </div>
                  <div class="prepared-meta">
                    <div>Prepared by: <strong>GTMS Accounts Department</strong></div>
                    <div style="margin-top: 3px;">System Generated Document &bull; Verified Copy</div>
                  </div>
                </div>
              </div>
            </div>
          </td>
        </tr>
      </tbody>
    </table>
    
  </div>

  

  <div class="pi-fixed-footer">
    @include('pages.accounts.partials.proforma_services_footer')
  </div>

  <script>
    /* Chrome places the pinned (position: fixed) print footer using the page's current scroll.
       Scroll to the top while printing and restore afterwards so the footer stays on the sheet. */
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

  @include('pages.accounts.partials.invoice_seal_modal')
  @include('pages.accounts.partials.print_pdf_download')
</body>

</html>