<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Bill &bull; {{ $tempBill->consignee_name }} &bull; {{ $tempBill->bill_date?->format('d.m.Y') }} &bull; GTMS</title>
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
      <strong style="color: #60a5fa;"><i class="fas fa-file-invoice"></i> Temp Bill (Standalone)</strong> &bull;
      No: <strong>{{ $tempBill->bill_no }}</strong> &bull;
      <span>{{ $tempBill->consignee_name }}</span>
    </div>
    <div class="action-links">
      <button type="button" class="action-btn seal-status-btn blank-mode" onclick="openSealModal()" id="sealActionBtn" title="Seal & Signature Setup">
        <i class="fas fa-stamp"></i> <span id="sealStatusLabel">Seal: Blank (Manual)</span>
      </button>
      @can('temp_bill.edit')
      <a href="{{ route('accounts.temp-bill.edit', $tempBill->id) }}" class="action-btn secondary">
        <i class="fas fa-edit"></i> Edit
      </a>
      @endcan
      <a href="{{ route('accounts.receipts.proforma', ['tab' => 'temp-bill']) }}" class="action-btn secondary">
        <i class="fas fa-arrow-left"></i> Back to Bills
      </a>
      <button type="button" class="action-btn" onclick="gtmsDownloadPdf()" title="Opens the print window: choose Destination 'Save as PDF' and click Save">
        <i class="fas fa-file-pdf"></i> Download PDF
      </button>
      <button type="button" class="action-btn" onclick="window.print()">
        <i class="fas fa-print"></i> Print Bill
      </button>
    </div>
  </div>

  @php
    $splitLines = fn ($text) => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text) ?: []), fn ($l) => $l !== ''));
    $bill = [
      'bill_no'         => $tempBill->bill_no,
      'date'            => $tempBill->bill_date?->format('d.m.Y'),
      // no GSTIN / PAN line in the Bill's letterhead (as the receipt Bill)
      'gstin'           => null,
      'pan'             => null,
      'consignee_lines' => array_merge(
          [$tempBill->consignee_name],
          $splitLines($tempBill->consignee_address),
          [$tempBill->consignee_district, $tempBill->consignee_state]
      ),
      'work_order_via'  => $tempBill->work_order_via,
      'contact_person'  => $tempBill->contact_person,
      'contact_no'      => $tempBill->contact_no,
      'consignee_gstin' => $tempBill->consignee_gstin,
      'subject'         => $tempBill->subject,
      'ref_mineral'     => $tempBill->reference_mineral,
      'ref_lines'       => $splitLines($tempBill->reference_details),
      'items'           => $tempBill->items->map(fn ($it) => ['sl' => $it->sort_order, 'bullets' => $it->bullets, 'amount' => (float) $it->amount])->all(),
      'subtotal'        => (float) ($tempBill->subtotal ?: $tempBill->items->sum('amount')),
      'gst'             => $tempBill->gst_applied ? [
          'half_rate' => $tempBill->halfGstRate(),
          'sgst'      => round((float) $tempBill->gst_amount / 2, 2),
          'cgst'      => round((float) $tempBill->gst_amount / 2, 2),
      ] : null,
      'total'           => (float) $tempBill->total_amount,
      'words'         => $tempBill->amount_in_words ?: \App\Models\Quotation::formatRupeesOnly(\App\Models\Quotation::convertToIndianCurrencyWords((float) $tempBill->total_amount)),
      'reference_staff' => $tempBill->reference_staff,
      'signatory_label' => $tempBill->authorized_signatory_label,
      'seal_url'        => $sealImageUrl ?? null,
      'bank'            => [
          'name'   => $tempBill->bank_account_name,
          'number' => $tempBill->bank_account_number,
          'branch' => $tempBill->bank_name_branch,
          'ifsc'   => $tempBill->bank_ifsc_code,
      ],
    ];
  @endphp

  @include('pages.accounts.partials.bill_document', ['bill' => $bill])

  @include('pages.accounts.partials.invoice_seal_modal')
@include('pages.accounts.partials.print_pdf_download')
</body>
</html>
