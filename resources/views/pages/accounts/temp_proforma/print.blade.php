<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Proforma Invoice &bull; {{ $tempProforma->invoice_no }} &bull; {{ $tempProforma->consignee_name }} &bull; GTMS</title>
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

    .pi-page {
      background: #ffffff;
      width: 210mm;
      min-height: 297mm;
      padding: 14mm 12mm 12mm 12mm;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      page-break-after: always;
      font-family: "Times New Roman", Times, serif;
      font-size: 18px;
      color: #000000;
      line-height: 1.35;
    }
    .pi-page .invoice-seal-caption { font-size: 14.5px; }
    .gtms-letterhead {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 18px;
      padding-top: 6px;
      padding-bottom: 16px;
      border-bottom: 2px solid #BA1B1F;
      margin-bottom: 20px;
      width: 100%;
    }
    .gtms-letterhead-logo { flex: 0 0 115px; max-width: 115px; text-align: center; }
    .gtms-letterhead-logo img { width: 122%; height: 130px; max-height: 130px; object-fit: contain; display: block; margin: 0 auto; }
    .gtms-letterhead-content { flex: 1; text-align: center; }
    .gtms-letterhead-title { font-size: 27px; font-weight: bold; color: #BA1B1F; letter-spacing: 0.5px; margin: 0 0 4px 0; line-height: 1.25; }
    .gtms-letterhead-accreditation { font-size: 17px; font-weight: bold; color: #000000; margin-bottom: 5px; line-height: 1.4; }
    .gtms-letterhead-address { font-size: 16px; color: #000000; margin-bottom: 5px; line-height: 1.45; }
    .gtms-letterhead-contact { font-size: 15.5px; color: #000000; line-height: 1.5; }

    .pi-doc-title { text-align: center; font-size: 24px; font-weight: bold; text-decoration: underline; letter-spacing: 1.5px; margin-bottom: 8px; }
    .pi-top-meta-grid { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 15.5px; }
    .pi-consignee-box { width: 52%; }
    .pi-consignee-title { font-weight: bold; margin-bottom: 3px; font-size: 16px; }
    .pi-consignee-box .pi-text-red { font-size: 17.5px; }
    table.pi-sub-ref-table tr.pi-sub-line td { font-size: 16px; }
    table.pi-sub-ref-table tr.pi-ref-line td { font-size: 15.5px; }
    .pi-total-words { font-weight: bold; font-style: italic; }
    .pi-text-red { color: #dc2626; font-weight: bold; }
    .pi-invoice-meta-table { width: auto; max-width: 45%; margin-left: auto; border-collapse: collapse; border: none; }
    .pi-invoice-meta-table td { border: none; padding: 1px 4px; font-size: 15px; }
    .pi-invoice-meta-table td:last-child { padding-right: 0; overflow-wrap: anywhere; }
    .pi-invoice-meta-table td.lbl { width: 100px; font-weight: bold; }

    table.pi-data-table { width: 100%; border-collapse: collapse; font-size: 15px; margin-bottom: 8px; }
    .pi-contact-table td:last-child { text-align: center; }
    table.pi-data-table.pi-contact-table td { font-size: 16px; }
    table.pi-data-table, table.pi-data-table th, table.pi-data-table td { border: 1px solid #000000; }
    table.pi-data-table th { padding: 5px; font-weight: bold; text-align: center; }
    table.pi-data-table td { padding: 4px 6px; vertical-align: top; }
    table.pi-sub-ref-table { width: 100%; border: none !important; border-collapse: collapse; margin-bottom: 8px; font-size: 15px; line-height: 1.35; }
    table.pi-sub-ref-table td { border: none !important; padding: 0; }
    table.pi-sub-ref-table td.lbl { width: 1%; font-weight: bold; vertical-align: top; white-space: nowrap; padding-right: 6px; }
    table.pi-sub-ref-table td.val { vertical-align: top; }
    table.pi-sub-ref-table tr.pi-ref-line td.val { text-align: justify; }
    .pi-sub-ref-box { font-size: 15px; margin-bottom: 8px; line-height: 1.35; }
    .pi-sub-ref-box .line { margin-bottom: 4px; }
    ul.pi-item-list { margin-left: 18px; list-style-type: disc; }
    ul.pi-item-list li { margin-bottom: 2px; }
    .pi-col-sl { text-align: center; width: 45px; font-weight: bold; }
    .pi-col-desc { width: 75%; }
    .pi-col-amount { text-align: center; width: 20%; vertical-align: middle; font-weight: bold; }
    /* beat `table.pi-data-table td { vertical-align: top }` so the amount sits in the middle of its row */
    table.pi-data-table td:is(.pi-col-amount, .pi-col-sl) { vertical-align: middle; text-align: center; }
    .pi-total-row td.lbl { text-align: right; font-weight: bold; padding-right: 12px; }
    .pi-total-row td.val { text-align: center; font-weight: bold; }

    .pi-signature-area { display: flex; justify-content: space-between; align-items: flex-start; margin: 12px 0; font-size: 15px; }
    .pi-ref-staff { font-weight: bold; }
    .pi-sign-box { text-align: center; margin-right: 20px; }
    .pi-sign-box .sign-title { font-weight: bold; margin-bottom: 4px; }
    .pi-sign-box img { width: 140px; height: auto; display: block; margin: 0 auto; }

    .pi-accounts-section { font-size: 15px; margin-bottom: 12px; }
    .pi-accounts-title { font-weight: bold; margin-bottom: 4px; }
    table.pi-bank-table { width: auto; border-collapse: collapse; font-size: 14.5px; }
    table.pi-bank-table, table.pi-bank-table td { border: 1px solid #000000; padding: 2px 5px; white-space: nowrap; }
    table.pi-bank-table td.b-lbl { width: auto; font-weight: bold; padding-right: 12px; }
    @include('pages.accounts.partials.proforma_services_footer_styles')

    /* Page flow wrapper: letterhead in <thead> and footer in <tfoot> repeat on every
       printed page (Chrome repeats table header/footer groups when a table breaks).
       The table fills the sheet, so on a one-page invoice the footer sits at the bottom. */
    table.pi-print-flow { width: 100%; height: 100%; flex: 1 1 auto; border-collapse: collapse; border: none; }
    table.pi-print-flow > tbody > tr > td { height: 100%; }
    table.pi-print-flow > tbody > tr > td,
    table.pi-print-flow > thead > tr > td,
    table.pi-print-flow > tfoot > tr > td { padding: 0; border: none; vertical-align: top; }
    table.pi-print-flow > thead { display: table-header-group; }
    table.pi-print-flow > tfoot { display: table-footer-group; }
    table.pi-print-flow > tfoot > tr > td { vertical-align: bottom; }
    .pi-print-top-space { display: none; }
    /* print-only copy of the services footer, pinned to the bottom of every printed sheet */
    .pi-fixed-footer { display: none; }

    @media print {
      @page {
        size: A4 portrait;
        margin: 0 0 7mm 0;
        @bottom-right {
          content: "Page " counter(page) " of " counter(pages);
          font: bold 11px Arial, Helvetica, sans-serif;
          margin-right: 14mm;
        }
      }
      body { background: transparent; padding: 0; display: block; }
      .no-print-bar { display: none !important; }
      .pi-page { box-shadow: none; margin: 0; width: 100%; min-height: 0; padding: 0 14mm; display: block; line-height: 1.22; break-after: auto; }
      .pi-page + .pi-page { break-before: page; }
      .gtms-letterhead { padding-top: 0; padding-bottom: 5px; margin-bottom: 8px; }
      .gtms-letterhead-logo img { height: 108px !important; max-height: 108px !important; }
      .pi-signature-area { margin: 8px 0; }
      .pi-accounts-section { margin-bottom: 6px; }
      .pi-sub-ref-table, .pi-sub-ref-box { line-height: inherit; }
      table.pi-print-flow { height: auto; }
      table.pi-print-flow > tbody > tr > td { height: auto; }
      .pi-print-top-space { display: block; height: 4mm; }
      table.pi-print-flow > tfoot { break-inside: avoid; }
      /* tfoot keeps its height as a spacer so content never runs under the pinned footer */
      table.pi-print-flow > tfoot .pi-footer-banner { visibility: hidden; }
      .pi-fixed-footer { display: block; position: fixed; left: 0; right: 0; bottom: 0; padding: 0 14mm; }
      table.pi-data-table tr,
      .pi-signature-area,
      .pi-accounts-section,
      .pi-sub-ref-table { break-inside: avoid; page-break-inside: avoid; }
    }
  </style>
  @include('pages.accounts.partials.invoice_round_corners')
  @include('pages.accounts.partials.proforma_print_sizes')
</head>
<body id="pi-temp">
  <div class="no-print-bar">
    <div class="brand-info">
      <strong style="color: #60a5fa;"><i class="fas fa-file-alt"></i> Temp Proforma Invoice (Standalone)</strong> &bull;
      No: <strong>{{ $tempProforma->invoice_no }}</strong> &bull;
      <span>{{ $tempProforma->consignee_name }}</span>
    </div>
    <div class="action-links">
      <button type="button" class="action-btn seal-status-btn blank-mode" onclick="openSealModal()" id="sealActionBtn" title="Seal & Signature Setup">
        <i class="fas fa-stamp"></i> <span id="sealStatusLabel">Seal: Blank (Manual)</span>
      </button>
      @can('temp_bill.edit')
      <a href="{{ route('accounts.temp-proforma.edit', $tempProforma->id) }}" class="action-btn secondary">
        <i class="fas fa-edit"></i> Edit
      </a>
      @endcan
      <a href="{{ route('accounts.receipts.proforma', ['tab' => 'temp']) }}" class="action-btn secondary">
        <i class="fas fa-arrow-left"></i> Back to PI List
      </a>
      <button type="button" class="action-btn" onclick="gtmsDownloadPdf()" title="Opens the print window: choose Destination 'Save as PDF' and click Save">
        <i class="fas fa-file-pdf"></i> Download PDF
      </button>
      <button type="button" class="action-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print Proforma Invoice
      </button>
    </div>
  </div>

  @php
    $items = $tempProforma->items;
    // one flow: the sheet fills with as many items as fit, the rest runs on (letterhead and
    // footer repeat on every sheet); a fixed 4-per-page split left half-empty sheets
    $chunks = collect([$items]);
    $gstRate = (float) ($tempProforma->gst_rate ?? 0);
    $halfRateLabel = rtrim(rtrim(inr($gstRate / 2), '0'), '.');
    $gstAmount = round((float) $tempProforma->gst_amount, 2);
    $sgst = round($gstAmount / 2, 2);
    $cgst = round($gstAmount - $sgst, 2);
    $wordsFormatted = $tempProforma->amount_in_words ?: \App\Models\Quotation::formatRupeesOnly(\App\Models\Quotation::convertToIndianCurrencyWords((float) $tempProforma->grand_total));
    $locLine = trim(implode(', ', array_filter([$tempProforma->consignee_district, $tempProforma->consignee_state])));
  @endphp

  @foreach($chunks as $pageIndex => $chunkItems)
    @php $isFirst = ($pageIndex === 0); $isLast = ($pageIndex === $chunks->count() - 1); @endphp
    <div class="pi-page {{ $isFirst ? 'pi-page-first' : '' }}">
      <table class="pi-print-flow">
        <thead><tr><td>
          <div class="pi-print-top-space"></div>
        <header class="gtms-letterhead">
          <div class="gtms-letterhead-logo">
            <img src="{{ asset('images/invoices/gtms_logo.png') }}" alt="GTMS Logo">
          </div>
          <div class="gtms-letterhead-content">
            <div class="gtms-letterhead-title">GEO TECHNICAL MINING SOLUTIONS</div>
            <div class="gtms-letterhead-accreditation">(A NABET Accredited &amp; ISO Certified)</div>
            <div class="gtms-letterhead-address">
              No: 2/548/D, Thadangam, Thokkampatti (post),<br>
              Dharmapuri-636705. Tamil Nadu.
            </div>
            <div class="gtms-letterhead-contact">
              <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
              <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
            </div>
          </div>
        </header>
        </td></tr></thead>
        <tfoot><tr><td>
          @include('pages.accounts.partials.proforma_services_footer')
        </td></tr></tfoot>
        <tbody><tr><td>

        @if($isFirst)
          <h1 class="pi-doc-title">Proforma Invoice</h1>

          <div class="pi-top-meta-grid">
            <div class="pi-consignee-box">
              <div class="pi-consignee-title">Consignee Name:</div>
              <div class="pi-text-red">{{ $tempProforma->consignee_name }},</div>
              @if($tempProforma->consignee_address)
                @php
                  $addrLines = preg_split('/\r\n|\r|\n/', (string) $tempProforma->consignee_address) ?: [];
                  $addrLines = array_values(array_filter(array_map('trim', $addrLines), fn($l) => $l !== ''));
                @endphp
                @foreach($addrLines as $aLine)
                  <div class="pi-text-red">{{ rtrim($aLine, ',') }},</div>
                @endforeach
              @endif
              @if($locLine)
                <div class="pi-text-red">{{ rtrim($locLine, '.') }}.</div>
              @endif
            </div>
            <table class="pi-invoice-meta-table">
              <tr>
                <td class="lbl">Invoice No</td>
                <td>: {{ $tempProforma->invoice_no }}</td>
              </tr>
              <tr>
                <td class="lbl">Date</td>
                <td>: {{ $tempProforma->invoice_date?->format('d/m/Y') }}</td>
              </tr>
              @if($tempProforma->gstin)
              <tr>
                <td class="lbl">GSTIN</td>
                <td>: {{ $tempProforma->gstin }}</td>
              </tr>
              @endif
              @if($tempProforma->pan)
              <tr>
                <td class="lbl">PAN</td>
                <td>: {{ $tempProforma->pan }}</td>
              </tr>
              @endif
            </table>
          </div>

          <table class="pi-data-table pi-contact-table" style="width: 100%; margin-bottom: 8px;">
            <tbody>
              <tr>
                <td style="width: 50%; font-weight: bold;">Work Order via</td>
                <td style="width: 50%; font-weight: bold;">{{ $tempProforma->work_order_via ?: 'Telephonic Discussion' }}</td>
              </tr>
              <tr>
                <td style="font-weight: bold;">Contact Person &amp; Designation</td>
                <td class="pi-text-red">{{ $tempProforma->contact_person ?: $tempProforma->consignee_name }}</td>
              </tr>
              <tr>
                <td style="font-weight: bold;">Contact No</td>
                <td class="pi-text-red">{{ $tempProforma->contact_no ?: '-' }}</td>
              </tr>
              @if($tempProforma->consignee_gstin)
              <tr>
                <td style="font-weight: bold;">GST No</td>
                <td class="pi-text-red">{{ $tempProforma->consignee_gstin }}</td>
              </tr>
              @endif
            </tbody>
          </table>

          @if($tempProforma->subject || $tempProforma->reference_mineral || $tempProforma->reference_details)
          <table class="pi-sub-ref-table">
            @if($tempProforma->subject)
            <tr class="pi-sub-line">
              <td class="lbl" style="padding-bottom: 4px;"><em>Sub:</em></td>
              <td class="val" style="padding-bottom: 4px; font-weight: bold;"><em>{{ $tempProforma->subject }}</em></td>
            </tr>
            @endif
            @if($tempProforma->reference_mineral || $tempProforma->reference_details)
            @php
              $refLines = preg_split('/\r\n|\r|\n/', (string) $tempProforma->reference_details) ?: [];
              $refLines = array_values(array_filter(array_map('trim', $refLines), fn($l) => $l !== ''));
            @endphp
            <tr class="pi-ref-line">
              <td class="lbl">Ref:</td>
              <td class="val">
                {{-- Mineral name runs inline with the first reference line (still highlighted red) --}}
                {{-- all reference lines run as one justified paragraph, so it spans the full width --}}
                <div style="margin-bottom: 2px;">
                  @if($tempProforma->reference_mineral)<span style="color: #dc2626; font-weight: bold;">{{ $tempProforma->reference_mineral }}</span>@endif{{ ($tempProforma->reference_mineral && !empty($refLines)) ? ' ' : '' }}{{ implode(' ', $refLines) }}
                </div>
              </td>
            </tr>
            @endif
          </table>
          @endif
        @endif

        <table class="pi-data-table">
          <thead>
            <tr>
              <th style="width: 8%;">Sl.<br>No.</th>
              <th style="width: 72%;">Description</th>
              <th style="width: 20%;">Amount<br>Rs.</th>
            </tr>
          </thead>
          <tbody>
            @foreach($chunkItems as $item)
            <tr>
              <td class="pi-col-sl">{{ $item->sort_order }}</td>
              <td class="pi-col-desc">
                @if($item->service_title)
                  <!-- <div style="font-weight: bold; margin-bottom: 2px; color: #0F1E4D;">
                    {{ $item->service_title }}
                    @if($item->sac_code)
                      <span style="font-size: 12.5px; font-weight: normal; color: #475569;">[SAC: {{ $item->sac_code }}]</span>
                    @endif
                  </div> -->
                @endif
                @if($item->item_ref)
                  <!-- <div style="font-size: 11px; color: #dc2626; font-weight: 600; margin-bottom: 3px; font-style: italic;">
                    {{ $item->item_ref }}
                  </div> -->
                @endif
                <ul class="pi-item-list">
                  @foreach($item->bullets as $bullet)
                    <li>{{ $bullet }}</li>
                  @endforeach
                </ul>
              </td>
              <td class="pi-col-amount">{{ inr((float) $item->amount) }}</td>
            </tr>
            @endforeach

            @if($isLast)
              <tr class="pi-total-row">
                <td colspan="2" class="lbl">Total</td>
                <td class="val">{{ inr((float) $tempProforma->subtotal) }}</td>
              </tr>
              @if($gstRate > 0)
              <tr class="pi-total-row">
                <td colspan="2" class="lbl" style="font-style: italic;">SGST @ {{ $halfRateLabel }}%</td>
                <td class="val">{{ inr($sgst) }}</td>
              </tr>
              <tr class="pi-total-row">
                <td colspan="2" class="lbl" style="font-style: italic;">CGST @ {{ $halfRateLabel }}%</td>
                <td class="val">{{ inr($cgst) }}</td>
              </tr>
              @endif
              <tr class="pi-total-row">
                <td colspan="2" class="lbl" style="font-style: italic; font-weight: normal; padding-left: 8px;">
                  <strong style="font-style: normal;">Total</strong> <span class="pi-total-words">( {{ $wordsFormatted }} )</span>
                </td>
                <td class="val">{{ inr((float) $tempProforma->grand_total) }}</td>
              </tr>
            @endif
          </tbody>
        </table>

        @if($isLast)
        {{-- Own row: in print the free space of a one-page invoice goes above it (see proforma_print_sizes) --}}
        </td></tr><tr class="pi-sig-row"><td>
          <div class="pi-signature-area">
            <div class="pi-sign-left">
              <div class="pi-ref-staff">Reference Staff of GTMS – {{ $tempProforma->reference_staff }}</div>
              @if($tempProforma->bank_account_name || $tempProforma->bank_account_number || $tempProforma->bank_name_branch || $tempProforma->bank_ifsc_code)
              <div class="pi-accounts-section">
                <div class="pi-accounts-title">Account Details:</div>
                <table class="pi-bank-table">
                  <tbody>
                    @if($tempProforma->bank_account_name)
                      <tr><td class="b-lbl">Name</td><td>{{ $tempProforma->bank_account_name }}</td></tr>
                    @endif
                    @if($tempProforma->bank_account_number)
                      <tr><td class="b-lbl">Account No.</td><td style="font-family: monospace; font-weight: bold;">{{ $tempProforma->bank_account_number }}</td></tr>
                    @endif
                    @if($tempProforma->bank_name_branch)
                      <tr><td class="b-lbl">Bank / Branch</td><td>{{ $tempProforma->bank_name_branch }}</td></tr>
                    @endif
                    @if($tempProforma->bank_ifsc_code)
                      <tr><td class="b-lbl">IFSC Code</td><td style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $tempProforma->bank_ifsc_code }}</td></tr>
                    @endif
                  </tbody>
                </table>
              </div>
              @endif
            </div>
            <div class="pi-sign-box">
              <div class="sign-title">{{ $tempProforma->authorized_signatory_label ?: 'Authorized Signatory' }}</div>
              <div class="invoice-seal-slot">
                @if(!empty($sealImageUrl))
                  <img src="{{ $sealImageUrl }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
                  <div class="seal-empty-space" style="display: none;"></div>
                @else
                  <img src="" alt="Authorized Signatory Seal" class="invoice-seal-img" style="display: none;">
                  <div class="seal-empty-space"></div>
                @endif
              </div>
            </div>
          </div>

        @endif
        </td></tr></tbody>
      </table>

    </div>
  @endforeach

  <div class="pi-fixed-footer">
    @include('pages.accounts.partials.proforma_services_footer')
  </div>

  @include('pages.accounts.partials.invoice_seal_modal')
@include('pages.accounts.partials.print_pdf_download')
</body>
</html>