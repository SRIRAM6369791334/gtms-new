<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $activeType === 'bill' ? 'Bill' : ($activeType === 'proforma' ? 'Proforma Invoice' : ($activeType === 'taxbill' ? 'Invoice' : 'Tax Invoice')) }} &bull; {{ $activeType === 'bill' ? $receipt->receipt_number : ($activeType === 'proforma' ? $invoiceData['piInvoiceNo'] : ($activeType === 'taxbill' ? $invoiceData['invInvoiceNo'] : $invoiceData['tiInvoiceNo'])) }} &bull; {{ $receipt->customer->company_name ?: $receipt->customer->customer_name }} &bull; GTMS</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Global Reset & Base Setup */
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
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

    /* Floating Screen Action Bar */
    .no-print-bar {
      width: 210mm;
      max-width: calc(100vw - 32px);
      box-sizing: border-box;
      display: flex;
      flex-direction: column;
      gap: 10px;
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
    .bar-row-top {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px 16px;
      width: 100%;
    }
    .bar-row-bottom {
      display: flex;
      justify-content: flex-start;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px 22px;
      width: 100%;
      padding-top: 10px;
      border-top: 1px solid rgba(255, 255, 255, 0.15);
      font-size: 12px;
    }
    .bar-group { display: flex; align-items: center; gap: 8px; min-width: 0; }
    .bar-section-label {
      white-space: nowrap;
      font-weight: 600;
      color: #94a3b8;
      font-size: 11.5px;
      margin-right: 6px;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }
    .no-print-bar .brand-info {
      font-size: 13px;
      min-width: 0;
      flex: 1 1 260px;
      line-height: 1.4;
    }
    .format-switcher-group {
      display: inline-flex;
      background: #1e293b;
      padding: 3px;
      border-radius: 6px;
      gap: 4px;
    }
    .doc-switch-btn {
      background: transparent;
      color: #cbd5e1;
      border: none;
      padding: 6px 12px;
      border-radius: 4px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      white-space: nowrap;
      line-height: 1.2;
      transition: all 0.15s ease;
      text-decoration: none;
    }
    .doc-switch-btn:hover {
      color: #ffffff;
      background: rgba(255, 255, 255, 0.1);
    }
    .doc-switch-btn.active {
      background: #2563eb;
      color: #ffffff;
      box-shadow: 0 2px 6px rgba(37, 99, 235, 0.4);
    }
    .action-links {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      justify-content: flex-end;
      gap: 8px;
    }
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
      white-space: nowrap;
      line-height: 1.2;
      height: 34px;
      box-sizing: border-box;
      transition: background 0.15s ease;
    }
    #bankActionBtn span { max-width: 170px; overflow: hidden; text-overflow: ellipsis; }
    #toolbarBankSelect { height: 28px; max-width: 220px; }
    .action-btn:hover {
      background: #1d4ed8;
      color: #fff;
    }
    .action-btn.secondary {
      background: #334155;
    }
    .action-btn.secondary:hover {
      background: #1e293b;
    }

    /* Container Visibility Control */
    .doc-format-container {
      display: none;
      width: 210mm;
    }
    .doc-format-container.active-doc {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 20px;
    }


    /* ======================================================== */
    /* 2. PROFORMA INVOICE (reference PI.html EXACT STYLES)     */
    /* ======================================================== */
    .pi-page {
      background: #ffffff;
      width: 210mm;
      min-height: 297mm;
      padding: 10mm 12mm;
      box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      position: relative;
      page-break-after: always;
      font-family: "Times New Roman", Times, serif;
      color: #000000;
      line-height: 1.35;
    }
    :is(#doc-proforma, #doc-bill) .pi-page { font-size: 18px; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-title { font-size: 23px; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-accreditation { font-size: 15px; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-address { font-size: 14px; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-contact { font-size: 13.5px; }
    :is(#doc-proforma, #doc-bill) .invoice-seal-caption { font-size: 14.5px; }
    .pi-header-banner {
      width: 100%;
      margin-bottom: 8px;
    }
    .pi-header-banner img {
      width: 100%;
      height: auto;
      display: block;
    }
    .gtms-letterhead {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 16px;
      padding-bottom: 8px;
      border-bottom: 2px solid #BA1B1F;
      margin-bottom: 12px;
      width: 100%;
    }
    .gtms-letterhead-logo {
      flex: 0 0 100px;
      max-width: 100px;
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
      font-size: 21px;
      font-weight: bold;
      color: #BA1B1F;
      letter-spacing: 0.5px;
      margin: 0 0 2px 0;
      line-height: 1.15;
    }
    .gtms-letterhead-accreditation {
      font-size: 13px;
      font-weight: bold;
      color: #000000;
      margin-bottom: 2px;
      line-height: 1.25;
    }
    .gtms-letterhead-address {
      font-size: 12px;
      color: #000000;
      line-height: 1.35;
      margin-bottom: 2px;
    }
    .gtms-letterhead-contact {
      font-size: 11.5px;
      color: #000000;
      line-height: 1.35;
    }
    .pi-doc-title {
      text-align: center;
      font-size: 24px;
      font-weight: bold;
      text-decoration: underline;
      letter-spacing: 1.5px;
      margin-bottom: 8px;
    }
    .pi-top-meta-grid {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
      font-size: 15.5px;
    }
    .pi-consignee-box {
      width: 50%;
    }
    .pi-consignee-title {
      font-weight: bold;
      margin-bottom: 3px;
      font-size: 16px;
    }
    .pi-consignee-box .pi-text-red { font-size: 17.5px; }
    .pi-sub-ref-box .pi-sub-line { font-size: 16px; }
    .pi-sub-ref-box .pi-ref-line { font-size: 15.5px; }
    .pi-total-words { font-weight: bold; font-style: italic; }
    .pi-text-red {
      color: #dc2626;
      font-weight: bold;
    }
    .pi-invoice-meta-table {
      width: auto;
      max-width: 45%;
      margin-left: auto;
      border-collapse: collapse;
      border: none;
    }
    .pi-invoice-meta-table td {
      border: none;
      padding: 1px 4px;
      font-size: 15px;
    }
    .pi-invoice-meta-table td:last-child {
      padding-right: 0;
      overflow-wrap: anywhere;
    }
    .pi-invoice-meta-table td.lbl {
      width: 100px;
      font-weight: bold;
    }
    table.pi-data-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 15px;
      margin-bottom: 8px;
    }
    table.pi-data-table, table.pi-data-table th, table.pi-data-table td {
      border: 1px solid #000000;
    }
    table.pi-data-table th {
      padding: 5px;
      font-weight: bold;
      text-align: center;
    }
    table.pi-data-table td {
      padding: 4px 6px;
      vertical-align: top;
    }
    .pi-contact-table td:last-child {
      text-align: center;
    }
    table.pi-data-table.pi-contact-table td { font-size: 16px; }
    .pi-sub-ref-box {
      font-size: 15px;
      margin-bottom: 8px;
      line-height: 1.35;
    }
    .pi-sub-ref-box .line {
      margin-bottom: 4px;
    }
    ul.pi-item-list {
      margin-left: 18px;
      list-style-type: disc;
    }
    ul.pi-item-list li {
      margin-bottom: 2px;
    }
    .pi-col-sl {
      text-align: center;
      width: 45px;
      font-weight: bold;
    }
    .pi-col-desc {
      width: 75%;
    }
    .pi-col-amount {
      text-align: center;
      width: 20%;
      vertical-align: middle;
      font-weight: bold;
    }
    .pi-total-row td.lbl {
      text-align: right;
      font-weight: bold;
      padding-right: 12px;
    }
    .pi-total-row td.val {
      text-align: center;
      font-weight: bold;
    }
    .pi-signature-area {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      margin: 12px 0;
      font-size: 15px;
    }
    .pi-ref-staff {
      font-weight: bold;
    }
    .pi-sign-box {
      text-align: center;
      margin-right: 20px;
    }
    .pi-sign-box .sign-title {
      font-weight: bold;
      margin-bottom: 4px;
    }
    .pi-sign-box img {
      width: 140px;
      height: auto;
      display: block;
      margin: 0 auto;
    }
    .pi-accounts-section {
      font-size: 15px;
      margin-bottom: 12px;
    }
    .pi-accounts-title {
      font-weight: bold;
      margin-bottom: 4px;
    }
    .pi-account-block {
      margin-bottom: 8px;
    }
    .pi-account-block .acc-header {
      font-weight: bold;
      margin-bottom: 2px;
    }
    table.pi-bank-table {
      width: 65%;
      border-collapse: collapse;
      font-size: 14.5px;
    }
    table.pi-bank-table, table.pi-bank-table td {
      border: 1px solid #000000;
      padding: 2px 6px;
    }
    table.pi-bank-table td.b-lbl {
      width: 130px;
      font-weight: bold;
    }
    @include('pages.accounts.partials.proforma_services_footer_styles')

    /* ---- Proforma: same layout as the Temp Proforma print (temp_proforma/print.blade.php), scoped to :is(#doc-proforma, #doc-bill) ---- */
    :is(#doc-proforma, #doc-bill) .pi-fixed-footer { display: none; }
    :is(#doc-proforma, #doc-bill) .pi-page {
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
    :is(#doc-proforma, #doc-bill) .pi-page .invoice-seal-caption { font-size: 14.5px; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead {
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
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-logo { flex: 0 0 115px; max-width: 115px; text-align: center; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-logo img { width: 122%; height: 130px; max-height: 130px; object-fit: contain; display: block; margin: 0 auto; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-content { flex: 1; text-align: center; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-title { font-size: 27px; font-weight: bold; color: #BA1B1F; letter-spacing: 0.5px; margin: 0 0 4px 0; line-height: 1.25; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-accreditation { font-size: 17px; font-weight: bold; color: #000000; margin-bottom: 5px; line-height: 1.4; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-address { font-size: 16px; color: #000000; margin-bottom: 5px; line-height: 1.45; }
    :is(#doc-proforma, #doc-bill) .gtms-letterhead-contact { font-size: 15.5px; color: #000000; line-height: 1.5; }
    :is(#doc-proforma, #doc-bill) .pi-doc-title { text-align: center; font-size: 24px; font-weight: bold; text-decoration: underline; letter-spacing: 1.5px; margin-bottom: 8px; }
    :is(#doc-proforma, #doc-bill) .pi-top-meta-grid { display: flex; justify-content: space-between; margin-bottom: 8px; font-size: 15.5px; }
    :is(#doc-proforma, #doc-bill) .pi-consignee-box { width: 52%; }
    :is(#doc-proforma, #doc-bill) .pi-consignee-title { font-weight: bold; margin-bottom: 3px; font-size: 16px; }
    :is(#doc-proforma, #doc-bill) .pi-consignee-box .pi-text-red { font-size: 17.5px; }
    :is(#doc-proforma, #doc-bill) table.pi-sub-ref-table tr.pi-sub-line td { font-size: 16px; }
    :is(#doc-proforma, #doc-bill) table.pi-sub-ref-table tr.pi-ref-line td { font-size: 15.5px; }
    :is(#doc-proforma, #doc-bill) .pi-total-words { font-weight: bold; font-style: italic; }
    :is(#doc-proforma, #doc-bill) .pi-text-red { color: #dc2626; font-weight: bold; }
    :is(#doc-proforma, #doc-bill) .pi-invoice-meta-table { width: auto; max-width: 45%; margin-left: auto; border-collapse: collapse; border: none; }
    :is(#doc-proforma, #doc-bill) .pi-invoice-meta-table td { border: none; padding: 1px 4px; font-size: 15px; }
    :is(#doc-proforma, #doc-bill) .pi-invoice-meta-table td:last-child { padding-right: 0; overflow-wrap: anywhere; }
    :is(#doc-proforma, #doc-bill) .pi-invoice-meta-table td.lbl { width: 100px; font-weight: bold; }
    :is(#doc-proforma, #doc-bill) table.pi-data-table { width: 100%; border-collapse: collapse; font-size: 15px; margin-bottom: 8px; }
    :is(#doc-proforma, #doc-bill) .pi-contact-table td:last-child { text-align: center; }
    :is(#doc-proforma, #doc-bill) table.pi-data-table.pi-contact-table td { font-size: 16px; }
    :is(#doc-proforma, #doc-bill) table.pi-data-table, :is(#doc-proforma, #doc-bill) table.pi-data-table th, :is(#doc-proforma, #doc-bill) table.pi-data-table td { border: 1px solid #000000; }
    :is(#doc-proforma, #doc-bill) table.pi-data-table th { padding: 5px; font-weight: bold; text-align: center; }
    :is(#doc-proforma, #doc-bill) table.pi-data-table td { padding: 4px 6px; vertical-align: top; }
    :is(#doc-proforma, #doc-bill) table.pi-sub-ref-table { width: 100%; border: none !important; border-collapse: collapse; margin-bottom: 8px; font-size: 15px; line-height: 1.35; }
    :is(#doc-proforma, #doc-bill) table.pi-sub-ref-table td { border: none !important; padding: 0; }
    :is(#doc-proforma, #doc-bill) table.pi-sub-ref-table td.lbl { width: 1%; font-weight: bold; vertical-align: top; white-space: nowrap; padding-right: 6px; }
    :is(#doc-proforma, #doc-bill) table.pi-sub-ref-table td.val { vertical-align: top; }
    :is(#doc-proforma, #doc-bill) .pi-sub-ref-box { font-size: 15px; margin-bottom: 8px; line-height: 1.35; }
    :is(#doc-proforma, #doc-bill) .pi-sub-ref-box .line { margin-bottom: 4px; }
    :is(#doc-proforma, #doc-bill) ul.pi-item-list { margin-left: 18px; list-style-type: disc; }
    :is(#doc-proforma, #doc-bill) ul.pi-item-list li { margin-bottom: 2px; }
    :is(#doc-proforma, #doc-bill) .pi-col-sl { text-align: center; width: 45px; font-weight: bold; }
    :is(#doc-proforma, #doc-bill) .pi-col-desc { width: 75%; }
    :is(#doc-proforma, #doc-bill) .pi-col-amount { text-align: center; width: 20%; vertical-align: middle; font-weight: bold; }
    :is(#doc-proforma, #doc-bill) table.pi-data-table td.pi-col-amount { vertical-align: middle; }
    :is(#doc-proforma, #doc-bill) .pi-total-row td.lbl { text-align: right; font-weight: bold; padding-right: 12px; }
    :is(#doc-proforma, #doc-bill) .pi-total-row td.val { text-align: center; font-weight: bold; }
    :is(#doc-proforma, #doc-bill) .pi-signature-area { display: flex; justify-content: space-between; align-items: flex-start; margin: 12px 0; font-size: 15px; }
    :is(#doc-proforma, #doc-bill) .pi-ref-staff { font-weight: bold; }
    :is(#doc-proforma, #doc-bill) .pi-sign-box { text-align: center; margin-right: 20px; }
    :is(#doc-proforma, #doc-bill) .pi-sign-box .sign-title { font-weight: bold; margin-bottom: 4px; }
    :is(#doc-proforma, #doc-bill) .pi-sign-box img { width: 140px; height: auto; display: block; margin: 0 auto; }
    :is(#doc-proforma, #doc-bill) .pi-accounts-section { font-size: 15px; margin-bottom: 12px; }
    :is(#doc-proforma, #doc-bill) .pi-accounts-title { font-weight: bold; margin-bottom: 4px; }
    :is(#doc-proforma, #doc-bill) table.pi-bank-table { width: auto; border-collapse: collapse; font-size: 14.5px; }
    :is(#doc-proforma, #doc-bill) table.pi-bank-table, :is(#doc-proforma, #doc-bill) table.pi-bank-table td { border: 1px solid #000000; padding: 2px 5px; white-space: nowrap; }
    :is(#doc-proforma, #doc-bill) table.pi-bank-table td.b-lbl { width: auto; font-weight: bold; padding-right: 12px; }
    :is(#doc-proforma, #doc-bill) table.pi-print-flow { width: 100%; height: 100%; flex: 1 1 auto; border-collapse: collapse; border: none; }
    :is(#doc-proforma, #doc-bill) table.pi-print-flow > tbody > tr > td { height: 100%; }
    :is(#doc-proforma, #doc-bill) table.pi-print-flow > tbody > tr > td, :is(#doc-proforma, #doc-bill) table.pi-print-flow > thead > tr > td, :is(#doc-proforma, #doc-bill) table.pi-print-flow > tfoot > tr > td { padding: 0; border: none; vertical-align: top; }
    :is(#doc-proforma, #doc-bill) table.pi-print-flow > thead { display: table-header-group; }
    :is(#doc-proforma, #doc-bill) table.pi-print-flow > tfoot { display: table-footer-group; }
    :is(#doc-proforma, #doc-bill) table.pi-print-flow > tfoot > tr > td { vertical-align: bottom; }
    :is(#doc-proforma, #doc-bill) .pi-print-top-space { display: none; }
    :is(#doc-proforma, #doc-bill) .pi-fixed-footer { display: none; }

    /* ======================================================== */
    /* 3. TAX INVOICE (Reference TI.html EXACT STYLES)          */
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
    .ti-invoice-grid, .ti-invoice-grid th, .ti-invoice-grid td {
      border: 1px solid #000000;
    }
    .ti-invoice-grid td, .ti-invoice-grid th {
      padding: 5px 8px;
      vertical-align: middle;
    }
    .ti-header-table {
      table-layout: fixed;
      width: 100%;
      border-collapse: collapse;
    }
    .ti-top-logo-cell {
      width: 50% !important;
      text-align: center;
      padding: 10px;
      vertical-align: middle;
    }
    .ti-top-logo-cell img {
      width: 125px;
      height: auto;
      display: block;
      margin: 0 auto;
    }
    .ti-top-title-cell {
      width: 50% !important;
      text-align: center;
      vertical-align: middle;
    }
    .ti-tax-invoice-heading {
      color: #c00000;
      font-size: 24px;
      font-weight: bold;
      letter-spacing: 1px;
    }
    .ti-company-info-cell {
      width: 50% !important;
      vertical-align: top;
      line-height: 1.4;
      padding: 8px;
      font-size: 12.5px;
    }
    .ti-company-meta-cell {
      width: 50% !important;
      padding: 0 !important;
      vertical-align: top;
    }
    table.ti-meta-sub-table {
      width: 100%;
      border-collapse: collapse;
      border: none;
      font-size: 13px;
    }
    table.ti-meta-sub-table td {
      border: 1px solid #000000;
      padding: 4px 6px;
    }
    table.ti-meta-sub-table td.m-lbl {
      width: 95px;
      font-weight: bold;
    }
    table.ti-meta-sub-table tr:first-child td {
      border-top: none;
    }
    table.ti-meta-sub-table tr:last-child td {
      border-bottom: none;
    }
    table.ti-meta-sub-table tr td:first-child {
      border-left: none;
    }
    table.ti-meta-sub-table tr td:last-child {
      border-right: none;
    }
    .ti-client-table {
      table-layout: fixed;
      width: 100%;
      margin-top: -1px;
      border-top: none;
    }
    .ti-label-col {
      font-weight: bold;
      width: 50% !important;
    }
    .ti-value-col {
      width: 50% !important;
    }
    .ti-items-table {
      table-layout: fixed;
      width: 100%;
      margin-top: -1px;
      border-top: none !important;
    }
    .ti-items-table tr:first-child th,
    .ti-items-table tr:first-child td {
      border-top: none !important;
    }
    .ti-table-header th {
      font-weight: bold;
      text-align: center;
      padding: 6px;
      font-size: 14.5px;
    }
    .ti-desc-cell {
      width: 75%;
      padding: 12px 10px;
      vertical-align: top;
    }
    .ti-desc-cell ul {
      margin-left: 20px;
      list-style-type: disc;
    }
    .ti-desc-cell li {
      margin-bottom: 5px;
      font-size: 14.5px;
    }
    .ti-amount-cell {
      width: 25%;
      text-align: center;
      vertical-align: middle;
      font-weight: bold;
    }
    .ti-subtotal-row td.subtotal-label {
      text-align: right;
      padding-right: 14px;
      font-weight: bold;
    }
    .ti-subtotal-row td.subtotal-val {
      text-align: center;
      font-weight: bold;
    }
    .ti-total-row td.total-label {
      text-align: right;
      padding-right: 14px;
      font-weight: bold;
      font-family: Georgia, 'Times New Roman', Times, serif;
      font-style: italic;
    }
    .ti-total-row td.total-val {
      text-align: center;
      font-weight: bold;
    }
    .ti-footer-table {
      table-layout: fixed;
      width: 100%;
      margin-top: -1px;
      border-top: none !important;
    }
    .ti-footer-table tr:first-child th,
    .ti-footer-table tr:first-child td {
      border-top: none !important;
    }
    .ti-bank-inner-table {
      width: 100%;
      border-collapse: collapse;
      border: none;
    }
    .ti-bank-inner-table td {
      border: 1px solid #000000;
      padding: 4px 6px;
    }
    .ti-bank-inner-table td.b-lbl {
      width: 110px;
      font-weight: bold;
    }
    table.ti-bank-inner-table tr:first-child td {
      border-top: none;
    }
    table.ti-bank-inner-table tr:last-child td {
      border-bottom: none;
    }
    table.ti-bank-inner-table tr td:first-child {
      border-left: none;
    }
    table.ti-bank-inner-table tr td:last-child {
      border-right: none;
    }
    .ti-sign-box-cell {
      text-align: center;
      vertical-align: bottom;
      padding: 10px;
      width: 38% !important;
    }
    .ti-sign-box-cell img {
      width: 130px;
      height: auto;
      display: block;
      margin: 0 auto 6px auto;
    }
    .ti-sign-person-title {
      font-weight: bold;
      font-size: 13px;
      line-height: 1.3;
    }

    /* Print Styles */
    @media print {
      /* margin 0 hides the browser's date/title/URL header & footer; spacing lives in the page padding */
      @page {
        size: A4 portrait;
        margin: 0;
      }
      @page proforma {
        size: A4 portrait;
        margin: 0 0 7mm 0;
        @bottom-right {
          content: "Page " counter(page) " of " counter(pages);
          font: bold 11px Arial, Helvetica, sans-serif;
          margin-right: 14mm;
        }
      }
      body {
        background: transparent !important;
        padding: 0 !important;
        gap: 0 !important;
      }
      body:has(:is(#doc-proforma, #doc-bill).active-doc) {
        display: block;
      }
      .no-print-bar {
        display: none !important;
      }
      .doc-format-container:not(.active-doc) {
        display: none !important;
      }
      .doc-format-container.active-doc {
        display: block !important;
        width: 100% !important;
      }
      .ti-page {
        box-shadow: none !important;
        margin: 0 !important;
        width: 100% !important;
        padding: 16mm 20mm !important;
      }
      /* Proforma prints like the Temp Proforma: letterhead repeats (thead), footer pinned to the sheet bottom, page numbers */
      :is(#doc-proforma, #doc-bill) { page: proforma; }
      :is(#doc-proforma, #doc-bill) .pi-page { box-shadow: none !important; margin: 0 !important; width: 100% !important; min-height: 0; padding: 0 14mm !important; display: block; line-height: 1.22; break-after: auto; page-break-after: auto !important; }
      :is(#doc-proforma, #doc-bill) .pi-page + .pi-page { break-before: page; }
      :is(#doc-proforma, #doc-bill) .gtms-letterhead { padding-top: 0; padding-bottom: 5px; margin-bottom: 8px; }
      :is(#doc-proforma, #doc-bill) .gtms-letterhead-logo img { height: 108px !important; max-height: 108px !important; }
      :is(#doc-proforma, #doc-bill) .pi-signature-area { margin: 8px 0; }
      :is(#doc-proforma, #doc-bill) .pi-accounts-section { margin-bottom: 6px; }
      :is(#doc-proforma, #doc-bill) .pi-sub-ref-table { line-height: inherit; }
      :is(#doc-proforma, #doc-bill) table.pi-print-flow { height: auto; }
      :is(#doc-proforma, #doc-bill) table.pi-print-flow > tbody > tr > td { height: auto; }
      :is(#doc-proforma, #doc-bill) .pi-print-top-space { display: block; height: 4mm; }
      :is(#doc-proforma, #doc-bill) table.pi-print-flow > tfoot { break-inside: avoid; }
      :is(#doc-proforma, #doc-bill) table.pi-print-flow > tfoot .pi-footer-banner { visibility: hidden; }
      :is(#doc-proforma, #doc-bill) .pi-fixed-footer { display: block; position: fixed; left: 0; right: 0; bottom: 0; padding: 0 14mm; }
      :is(#doc-proforma, #doc-bill) table.pi-data-table tr,
      :is(#doc-proforma, #doc-bill) .pi-signature-area,
      :is(#doc-proforma, #doc-bill) .pi-accounts-section,
      :is(#doc-proforma, #doc-bill) .pi-sub-ref-table { break-inside: avoid; page-break-inside: avoid; }
    }

    @include('pages.accounts.partials.taxbill_styles')
    @include('pages.accounts.partials.tax_invoice_header_styles')
  </style>
  @include('pages.accounts.partials.invoice_round_corners')
  @include('pages.accounts.partials.proforma_print_sizes')
</head>
<body>
  @php $isCashPayment = strtolower(trim((string) $receipt->payment_mode)) === 'cash'; @endphp

  <!-- Floating Screen Action Bar with Document Switcher & Scope Controls -->
  <div class="no-print-bar">
    <div class="bar-row-top">
      <div class="brand-info">
        <strong style="color: #60a5fa;"><i class="fas fa-file-invoice"></i> GTMS Document Portal</strong> &bull;
        Ref: <strong>{{ $receipt->receipt_number }}</strong> &bull;
        <span>{{ $receipt->customer->company_name ?: $receipt->customer->customer_name }}</span>
      </div>

      <!-- ACTIONS -->
      <div class="action-links">
        @if(!$isCashPayment)
        <button type="button" class="action-btn" onclick="openBankPickerModal()" id="bankActionBtn" title="Select Remittance Bank Account" style="background: rgba(30, 58, 138, 0.4); border: 1px solid #3b82f6; color: #93c5fd;">
          <i class="fas fa-university" style="color: #60a5fa;"></i> <span id="topBarBankNameDisplay">{{ $selectedBankAccount->bank_name ?? 'Indian Overseas Bank' }}</span>
        </button>
        @endif
        <button type="button" class="action-btn seal-status-btn blank-mode" onclick="openSealModal()" id="sealActionBtn" title="Seal & Signature Setup">
          <i class="fas fa-stamp"></i> <span id="sealStatusLabel">Seal: Blank (Manual)</span>
        </button>
        <a href="{{ route('accounts.receipts.show', $receipt->id) }}" class="action-btn secondary">
          <i class="fas fa-arrow-left"></i> Details
        </a>
        <a href="{{ route('accounts.receipts.index') }}" class="action-btn secondary">
          <i class="fas fa-list"></i> Receipts
        </a>
        <button type="button" class="action-btn" onclick="gtmsDownloadPdf()" title="Opens the print window: choose Destination 'Save as PDF' and click Save">
          <i class="fas fa-file-pdf"></i> Download PDF
        </button>
        <button type="button" class="action-btn" onclick="window.print()">
          <i class="fas fa-print"></i> Print Document
        </button>
      </div>
    </div>

    <div class="bar-row-bottom">
      <!-- FORMAT SWITCHER BUTTONS -->
      <div class="bar-group">
        <span class="bar-section-label">Invoice:</span>
        <div class="format-switcher-group">
          <button type="button" id="btn-proforma" class="doc-switch-btn format-btn {{ $activeType === 'proforma' ? 'active' : '' }}" onclick="switchDocFormat('proforma')">
            <i class="fas fa-file-alt"></i> Proforma Invoice (PI)
          </button>
          <button type="button" id="btn-tax" class="doc-switch-btn format-btn {{ $activeType === 'tax' ? 'active' : '' }}" onclick="switchDocFormat('tax')">
            <i class="fas fa-receipt"></i> Tax Invoice (TI)
          </button>
          <button type="button" id="btn-taxbill" class="doc-switch-btn format-btn {{ $activeType === 'taxbill' ? 'active' : '' }}" onclick="switchDocFormat('taxbill')">
            <i class="fas fa-file-invoice-dollar"></i> Invoice
          </button>
          <button type="button" id="btn-bill" class="doc-switch-btn format-btn {{ $activeType === 'bill' ? 'active' : '' }}" onclick="switchDocFormat('bill')">
            <i class="fas fa-file-invoice"></i> Bill
          </button>
        </div>
      </div>

      <!-- SCOPE SWITCHER (Single Service vs Consolidated) -->
      <!-- <div class="bar-group">
        <span class="bar-section-label">Scope:</span>
        <div class="format-switcher-group">
          <a href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => $activeType, 'scope' => 'single', 'bank_account_id' => $selectedBankAccount->id ?? null]) }}"
             class="doc-switch-btn scope-link {{ $activeScope === 'single' ? 'active' : '' }}"
             title="Generate invoice for this specific statutory service only">
            <i class="fas fa-file"></i> This Service Only
          </a>
          <a href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => $activeType, 'scope' => 'consolidated', 'bank_account_id' => $selectedBankAccount->id ?? null]) }}"
             class="doc-switch-btn scope-link {{ $activeScope === 'consolidated' ? 'active' : '' }}"
             title="Generate consolidated invoice itemizing all customer statutory applications">
            <i class="fas fa-layer-group"></i> Consolidated @if($invoiceData['customerAppsCount'] > 0)({{ $invoiceData['customerAppsCount'] }} applications)@endif
          </a>
        </div>
      </div> -->

      <!-- REMITTANCE BANK SWITCHER -->
      <div class="bar-group">
        <span class="bar-section-label"><i class="fas fa-university text-warning"></i> Bank:</span>
        <div class="format-switcher-group" style="padding: 3px; align-items: center;">
          <select id="toolbarBankSelect" onchange="switchBankAccount(this.value)" style="background: #0f172a; color: #f8fafc; border: 1px solid #334155; border-radius: 4px; padding: 3px 8px; font-size: 11.5px; font-weight: 600; cursor: pointer; outline: none;">
            @foreach($bankAccounts as $acc)
              <option value="{{ $acc->id }}" {{ $selectedBankAccount->id == $acc->id ? 'selected' : '' }}>
                {{ $acc->bank_name }} (..{{ substr($acc->account_number, -4) }}) {{ $acc->is_default ? '★' : '' }}
              </option>
            @endforeach
          </select>
          <button type="button" class="doc-switch-btn" onclick="openBankPickerModal()" title="View &amp; select Remittance Bank Cards" style="background: #2563eb; color: #fff; font-size: 11px; padding: 3px 8px;">
            <i class="fas fa-th-large"></i> Cards
          </button>
        </div>
      </div>
    </div>
  </div>





  <!-- =================================================================== -->
  <!-- 2. PROFORMA INVOICE CONTAINER (reference PI.html EXACT TEMPLATE)     -->
  <!-- =================================================================== -->
  <div id="doc-proforma" class="doc-format-container {{ $activeType === 'proforma' ? 'active-doc' : '' }}">
    @php
      $piItems = collect($invoiceData['items']);
      $piChunks = $piItems->count() <= 4 ? collect([$piItems]) : $piItems->chunk(4);
    @endphp
    @foreach($piChunks as $pageIndex => $chunkItems)
      @php $isFirst = ($pageIndex === 0); $isLast = ($pageIndex === $piChunks->count() - 1); @endphp
      <div class="pi-page {{ $isFirst ? 'pi-page-first' : '' }}">
        <table class="pi-print-flow">
          <thead><tr><td>
            <div class="pi-print-top-space"></div>
        <header class="gtms-letterhead">
          <div class="gtms-letterhead-logo">
            <img src="{{ asset('assets/images/gtms_logo.png') }}" alt="GTMS Logo">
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
                <div class="pi-text-red">{{ $receipt->customer->company_name ?: $receipt->customer->customer_name }},</div>
                @if($receipt->customer->address ?: $receipt->customer->area)<div class="pi-text-red">{{ $receipt->customer->address ?: $receipt->customer->area }},</div>@endif
                <div class="pi-text-red">{{ $invoiceData['districtName'] ? $invoiceData['districtName'] . ', ' : '' }}Tamil Nadu.</div>
                @if($receipt->customer->gstin)
                  <div class="pi-text-red" style="margin-top: 2px;">GSTIN: {{ $receipt->customer->gstin }}</div>
                @endif
              </div>
              <table class="pi-invoice-meta-table">
                <tr>
                  <td class="lbl">Invoice No</td>
                  <td>: {{ $invoiceData['piInvoiceNo'] }}</td>
                </tr>
                <tr>
                  <td class="lbl">Date</td>
                  <td>: {{ $invoiceData['invoiceDate'] }}</td>
                </tr>
                <tr>
                  <td class="lbl">GSTIN</td>
                  <td>: 33AAQFG5164R1ZN</td>
                </tr>
                <tr>
                  <td class="lbl">PAN</td>
                  <td>: AAQFG5164R</td>
                </tr>
              </table>
            </div>

            <table class="pi-data-table pi-contact-table" style="width: 100%; margin-bottom: 8px;">
              <tbody>
                <tr>
                  <td style="width: 50%; font-weight: bold;">Work Order via</td>
                  <td style="width: 50%; font-weight: bold;">{{ $invoiceData['workOrderVia'] }}</td>
                </tr>
                <tr>
                  <td style="font-weight: bold;">Contact Person &amp; Designation</td>
                  <td class="pi-text-red">{{ $invoiceData['contactPerson'] }}</td>
                </tr>
                <tr>
                  <td style="font-weight: bold;">Contact No</td>
                  <td class="pi-text-red">{{ $invoiceData['contactNo'] }}</td>
                </tr>
              </tbody>
            </table>

            <table class="pi-sub-ref-table">
              <tr class="pi-sub-line">
                <td class="lbl" style="padding-bottom: 4px;"><em>Sub:</em></td>
                <td class="val" style="padding-bottom: 4px; font-weight: bold;"><em>{{ $invoiceData['particulars'] }} – Reg.</em></td>
              </tr>
              <tr class="pi-ref-line">
                <td class="lbl">Ref:</td>
                <td class="val"><span style="color: #dc2626; font-weight: bold;">{{ $invoiceData['mineralName'] }}</span> quarry lease {{ $invoiceData['locationDetails'] }}</td>
              </tr>
            </table>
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
                <td class="pi-col-sl">{{ $item['sl'] }}</td>
                <td class="pi-col-desc">
                  <ul class="pi-item-list">
                    @foreach($item['bullets'] as $bullet)
                      <li>{{ $bullet }}</li>
                    @endforeach
                  </ul>
                </td>
                <td class="pi-col-amount">{{ number_format($item['amount'], 2) }}</td>
              </tr>
              @endforeach

              @if($isLast)
                <tr class="pi-total-row">
                  <td colspan="2" class="lbl">Total</td>
                  <td class="val">{{ number_format($invoiceData['subtotal'], 2) }}</td>
                </tr>
                <tr class="pi-total-row">
                  <td colspan="2" class="lbl" style="font-style: italic;">SGST @ 9%</td>
                  <td class="val">{{ number_format($invoiceData['sgst'], 2) }}</td>
                </tr>
                <tr class="pi-total-row">
                  <td colspan="2" class="lbl" style="font-style: italic;">CGST @ 9%</td>
                  <td class="val">{{ number_format($invoiceData['cgst'], 2) }}</td>
                </tr>
                <tr class="pi-total-row">
                  <td colspan="2" class="lbl" style="font-style: italic; font-weight: normal; padding-left: 8px;">
                    <strong style="font-style: normal;">Total</strong> <span class="pi-total-words">( {{ \App\Models\Quotation::formatRupeesOnly($invoiceData['amountInWords']) }} )</span>
                  </td>
                  <td class="val">{{ number_format($invoiceData['grandTotal'], 2) }}</td>
                </tr>
              @endif
            </tbody>
          </table>

          @if($isLast)
          {{-- Own row: in print the free space of a one-page invoice goes above it (see proforma_print_sizes) --}}
          </td></tr><tr class="pi-sig-row"><td>
            <div class="pi-signature-area">
              <div class="pi-sign-left">
                <div class="pi-ref-staff">Reference Staff of GTMS –</div>
                @if($isCashPayment)
                  <div class="pi-accounts-section">
                    <div class="pi-accounts-title">Payment Mode:</div>
                    <table class="pi-bank-table">
                      <tbody>
                        <tr><td class="b-lbl">Payment Mode</td><td style="font-weight: bold;">Cash</td></tr>
                      </tbody>
                    </table>
                  </div>
                @else
                  <div class="pi-accounts-section">
                    <div class="pi-accounts-title">Account Details:</div>
                    <table class="pi-bank-table">
                      <tbody>
                        <tr><td class="b-lbl">Name</td><td class="dyn-bank-acc-name">{{ $selectedBankAccount->account_name }}</td></tr>
                        <tr><td class="b-lbl">Account No.</td><td class="dyn-bank-acc-num" style="font-family: monospace; font-weight: bold;">{{ $selectedBankAccount->account_number }}</td></tr>
                        <tr><td class="b-lbl">Bank / Branch</td><td class="dyn-bank-branch-name">{{ $selectedBankAccount->bank_name }}{{ !empty($selectedBankAccount->branch_name) ? '/ ' . $selectedBankAccount->branch_name : '' }}</td></tr>
                        <tr><td class="b-lbl">IFSC Code</td><td class="dyn-bank-ifsc-code" style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $selectedBankAccount->ifsc_code }}</td></tr>
                      </tbody>
                    </table>
                  </div>
                @endif
              </div>
              <div class="pi-sign-box">
                <div class="sign-title">Authorized Signatory</div>
                <div class="invoice-seal-slot">
                  @if(!empty($invoiceData['sealImageUrl']))
                    <img src="{{ $invoiceData['sealImageUrl'] }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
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
  </div>


  <!-- =================================================================== -->
  <!-- 2b. BILL CONTAINER (no GST, Proforma layout: partials/bill_document) -->
  <!-- =================================================================== -->
  <div id="doc-bill" class="doc-format-container {{ $activeType === 'bill' ? 'active-doc' : '' }}">
    @php
      $billCustomer = $receipt->customer;
      $billSubtotal = (float) $invoiceData['subtotal'];
      $receiptBill = [
        'date'            => str_replace('/', '.', (string) $invoiceData['invoiceDate']),
        'gstin'           => '33AAQFG5164R1ZN',
        'pan'             => 'AAQFG5164R',
        'consignee_lines' => [
            $billCustomer->company_name ?: $billCustomer->customer_name,
            $billCustomer->address ?: $billCustomer->area,
            $invoiceData['districtName'] ? $invoiceData['districtName'] . ' District' : '',
            'Tamil Nadu',
        ],
        'work_order_via'  => $invoiceData['workOrderVia'],
        'contact_person'  => $invoiceData['contactPerson'],
        'contact_no'      => $invoiceData['contactNo'],
        'consignee_gstin' => $billCustomer->gstin,
        'subject'         => $invoiceData['particulars'] . ' – Reg',
        'ref_mineral'     => $invoiceData['mineralName'],
        'ref_lines'       => ['quarry lease ' . $invoiceData['locationDetails']],
        'items'           => collect($invoiceData['items'])->map(fn ($it) => ['sl' => $it['sl'], 'bullets' => $it['bullets'], 'amount' => (float) $it['amount']])->all(),
        'total'           => $billSubtotal,
        'words'           => \App\Models\Quotation::formatRupeesOnly(\App\Models\Quotation::convertToIndianCurrencyWords($billSubtotal)),
        'reference_staff' => '',
        'signatory_label' => 'Authorized Signatory',
        'seal_url'        => $invoiceData['sealImageUrl'] ?? null,
        'bank'            => $isCashPayment ? ['mode' => 'cash'] : [
            'name'   => $selectedBankAccount->account_name ?? '',
            'number' => $selectedBankAccount->account_number ?? '',
            'branch' => ($selectedBankAccount->bank_name ?? '') . (!empty($selectedBankAccount->branch_name) ? '/ ' . $selectedBankAccount->branch_name : ''),
            'ifsc'   => $selectedBankAccount->ifsc_code ?? '',
        ],
      ];
    @endphp
    @include('pages.accounts.partials.bill_document', ['bill' => $receiptBill])
  </div>


  <!-- =================================================================== -->
  <!-- 3. TAX INVOICE CONTAINER (Reference TI.html EXACT TEMPLATE)         -->
  <!-- =================================================================== -->
  <div id="doc-tax" class="doc-format-container {{ $activeType === 'tax' ? 'active-doc' : '' }}">
    <div class="ti-page">
      @php
        $tiCust = $receipt->customer;
        $tiAddress = $tiCust->address ?: ($tiCust->area ?: ($invoiceData['districtName'] ? $invoiceData['districtName'] . ' District, ' : '') . 'Tamil Nadu');
        $tiGstin = $tiCust->gstin ?: ('Unregistered / Exempt' . (!$tiCust->gstin && $tiCust->pan ? ' | PAN: ' . $tiCust->pan : ''));
        $tih = [
          'invoiceNo'      => $invoiceData['tiInvoiceNo'],
          'invoiceDate'    => str_replace('/', '.', (string) $invoiceData['invoiceDate']),
          'gstin'          => '33AAQFG5164R1ZN',
          'pan'            => 'AAQFG5164R',
          'clientName'     => $tiCust->company_name ?: $tiCust->customer_name,
          'addressLines'   => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $tiAddress) ?: []))),
          'clientGstin'    => $tiGstin,
          'authLines'      => ['Dr.S. Karuppannan,', 'Managing Partner,', 'Geo Technical Mining Solutions.'],
          'particulars'    => $invoiceData['particulars'],
          'referenceLines' => [trim($invoiceData['mineralName'] . ' quarry lease ' . $invoiceData['locationDetails'])],
        ];
      @endphp
      <!-- 1. Logo + TAX INVOICE, company & invoice meta, client rows (shared with Temp Tax Invoice) -->
      @include('pages.accounts.partials.tax_invoice_header', ['part' => 'logo'])
      @include('pages.accounts.partials.tax_invoice_header', ['part' => 'details'])

      <!-- 3. Work Description, Items & Totals Table -->
      <table class="ti-invoice-grid ti-items-table">
        <colgroup>
          <col style="width: 75%;">
          <col style="width: 25%;">
        </colgroup>
        <tbody>
          <!-- Items Table Header -->
          <tr class="ti-table-header">
            <th>WORK DESCRIPTION</th>
            <th>AMOUNT</th>
          </tr>

          <!-- Dynamic Items Rows -->
          @foreach($invoiceData['items'] as $item)
          <tr>
            <td class="ti-desc-cell">
              <!-- <div style="font-weight: bold; font-size: 13.5px; color: #0F1E4D; margin-bottom: 4px;">
                @if($invoiceData['isConsolidated'] && count($invoiceData['items']) > 1)
                  {{ $item['sl'] }}.
                @endif
                {{ $item['service_name'] }}
                @if(!empty($item['sac']))
                  <span style="font-weight: normal; font-size: 11px; color: #475569;">(SAC: {{ $item['sac'] }})</span>
                @endif
              </div> -->
              @if(!empty($item['ref']))
                <!-- <div style="font-size: 11.5px; color: #c00000; font-weight: bold; margin-bottom: 5px; font-style: italic;">
                  {{ $item['ref'] }}
                </div> -->
              @endif
              <ul>
                @foreach($item['bullets'] as $bullet)
                  <li>{{ $bullet }}</li>
                @endforeach
              </ul>
            </td>
            <td class="ti-amount-cell">{{ number_format($item['amount'], 2) }}</td>
          </tr>
          @endforeach

          @if(count($invoiceData['items']) > 1)
          <tr class="ti-subtotal-row">
            <td class="subtotal-label">Sub Total (Taxable Value)</td>
            <td class="subtotal-val">{{ number_format($invoiceData['subtotal'], 2) }}</td>
          </tr>
          @endif

          <!-- Tax & Total Rows -->
          <tr class="ti-subtotal-row">
            <td class="subtotal-label">SGST @ 9 %</td>
            <td class="subtotal-val">{{ number_format($invoiceData['sgst'], 2) }}</td>
          </tr>
          <tr class="ti-subtotal-row">
            <td class="subtotal-label">CGST @ 9%</td>
            <td class="subtotal-val">{{ number_format($invoiceData['cgst'], 2) }}</td>
          </tr>
          <tr class="ti-total-row">
            <td class="total-label" style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic;"><em>TOTAL ( {{ \App\Models\Quotation::formatRupeesOnly($invoiceData['amountInWords']) }} )</em></td>
            <td class="total-val">{{ number_format($invoiceData['grandTotal'], 2) }}</td>
          </tr>
        </tbody>
      </table>

      <!-- 4. Remittance Bank & Signature Footer Table -->
      <table class="ti-invoice-grid ti-footer-table">
        <colgroup>
          <col style="width: 62%;">
          <col style="width: 38%;">
        </colgroup>
        <tbody>
          <tr>
            <td style="padding: 0; vertical-align: bottom;">
              @if($isCashPayment)
                <table class="ti-bank-inner-table">
                  <tr>
                    <td class="b-lbl">Payment Mode</td>
                    <td style="font-weight: bold;">Cash</td>
                  </tr>
                </table>
              @else
                <table class="ti-bank-inner-table">
                  <tr>
                    <td class="b-lbl">Name</td>
                    <td class="dyn-bank-acc-name">{{ $selectedBankAccount->account_name }}</td>
                  </tr>
                  <tr>
                    <td class="b-lbl">Account No.</td>
                    <td class="dyn-bank-acc-num" style="font-family: monospace; font-weight: bold;">{{ $selectedBankAccount->account_number }}</td>
                  </tr>
                  <tr>
                    <td class="b-lbl">Bank/Branch</td>
                    <td class="dyn-bank-branch-name">{{ $selectedBankAccount->bank_name }}{{ !empty($selectedBankAccount->branch_name) ? '/ ' . $selectedBankAccount->branch_name : '' }}</td>
                  </tr>
                  <tr>
                    <td class="b-lbl">IFSC Code</td>
                    <td class="dyn-bank-ifsc-code" style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $selectedBankAccount->ifsc_code }}</td>
                  </tr>
                </table>
              @endif
            </td>
            <td class="ti-sign-box-cell">
              <div class="invoice-seal-slot">
                @if(!empty($invoiceData['sealImageUrl']))
                  <img src="{{ $invoiceData['sealImageUrl'] }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
                  <div class="seal-empty-space" style="display: none;"></div>
                @else
                  <img src="" alt="Authorized Signatory Seal" class="invoice-seal-img" style="display: none;">
                  <div class="seal-empty-space"></div>
                @endif
              </div>
              <div class="ti-sign-person-title">
                <!-- Ms. V. Kaviya,<br>
                Finance Executive - GTMS -->
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <!-- =================================================================== -->
  <!-- 4. TAX BILL (simple GST tax invoice: header pad, party, item grid)  -->
  <!-- =================================================================== -->
  @php
    $tbCust = $receipt->customer;
    $tbItems = $invoiceData['items'];
    $tbSub = (float) $invoiceData['subtotal'];
    $tbRate = $tbSub > 0 ? round(((float) $invoiceData['cgst']) / $tbSub * 100, 2) : 9;
    $tbRateLbl = rtrim(rtrim(number_format($tbRate, 2), '0'), '.');
    $tbFillerRows = max(0, 4 - count($tbItems));
  @endphp
  <div id="doc-taxbill" class="doc-format-container {{ $activeType === 'taxbill' ? 'active-doc' : '' }}">
    <div class="tb-page">
      <div class="tb-frame">

        {{-- Title strip --}}
        <div class="tb-title-row">
          <div class="tb-title">INVOICE</div>
          <div class="tb-title-meta">
            <div><span>Invoice No :</span> <strong>{{ $invoiceData['invInvoiceNo'] }}</strong></div>
            <div><span>Date :</span> <strong>{{ $invoiceData['invoiceDate'] }}</strong></div>
          </div>
        </div>

        {{-- Header pad --}}
        <header class="gtms-letterhead tb-pad">
          <div class="gtms-letterhead-logo">
            <img src="{{ asset('assets/images/gtms_logo.png') }}" alt="GTMS Logo">
          </div>
          <div class="gtms-letterhead-content">
            <div class="gtms-letterhead-title">GEO TECHNICAL MINING SOLUTIONS</div>
            <div class="gtms-letterhead-accreditation">(A NABET Accredited &amp; ISO Certified)</div>
            <div class="gtms-letterhead-address">
              No: 2/548/D, Thadangam, Thokkampatti (post),<br>
              Dharmapuri-636705. Tamil Nadu.
            </div>
            <div class="gtms-letterhead-contact">
              <div><strong>GSTIN:</strong> 33AAQFG5164R1ZN &nbsp;|&nbsp; <strong>PAN:</strong> AAQFG5164R</div>
              <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
              <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
            </div>
          </div>
        </header>

        {{-- Party & Reference Details (2-Column Grid) --}}
        <div class="tb-party-grid">
          <div class="tb-party-col-left">
            <div class="tb-party-section-title">Details of Recipient (Billed To):</div>
            <div class="tb-party-name">{{ strtoupper($tbCust->company_name ?: $tbCust->customer_name) }}</div>
            <div class="tb-party-line">
              <strong>Address:</strong> {{ $tbCust->address ?: ($tbCust->area ?: ($invoiceData['districtName'] ? $invoiceData['districtName'] . ' District, ' : '') . 'Tamil Nadu') }}
            </div>
            <div class="tb-party-line">
              <strong>GSTIN:</strong> {{ $tbCust->gstin ?: 'Unregistered / Exempt' }} &nbsp;|&nbsp; <strong>PAN:</strong> {{ $tbCust->pan ?: 'N/A' }}
            </div>
            <div class="tb-party-line">
              <strong>State:</strong> Tamil Nadu &nbsp;|&nbsp; <strong>State Code:</strong> 33 &nbsp;|&nbsp; <strong>Place of Supply:</strong> {{ $invoiceData['districtName'] ? $invoiceData['districtName'] . ' District' : 'Tamil Nadu' }} (33)
            </div>
            @if($tbCust->customer_name || $tbCust->mobile_num)
              <div class="tb-party-line">
                <strong>Contact Person:</strong> {{ $tbCust->customer_name }} {{ $tbCust->mobile_num ? '· Mob: ' . $tbCust->mobile_num : '' }}
              </div>
            @endif
          </div>

          <div class="tb-party-col-right">
            <div class="tb-party-section-title">Order &amp; Reference Details:</div>
            <div class="tb-party-line">
              <strong>Work Authorized By:</strong><br>
              Dr.S.Karuppannan, Managing Partner,<br>
              Geo Technical Mining Solutions.
            </div>
            <div class="tb-party-line" style="margin-top: 4px;">
              <strong>Particulars:</strong> <em>{{ $invoiceData['particulars'] }}</em>
            </div>
            <div class="tb-party-line" style="margin-top: 4px;">
              <strong>Reference:</strong> <em>{{ $invoiceData['mineralName'] }} quarry lease {{ $invoiceData['locationDetails'] }}</em>
            </div>
          </div>
        </div>

        {{-- Items --}}
        <table class="tb-items" id="tbItemsTable"
               data-sub="{{ $tbSub }}" data-cgst="{{ (float) $invoiceData['cgst'] }}" data-sgst="{{ (float) $invoiceData['sgst'] }}"
               data-grand="{{ (float) $invoiceData['grandTotal'] }}" data-rate="{{ $tbRate }}">
          <thead>
            <tr>
              <th class="tb-c-desc">Particulars (Descriptions &amp; Specifications)</th>
              <th class="tb-c-hsn">HSN / SAC</th>
              <th class="tb-c-qty">Qty</th>
              <th class="tb-c-rate">Rate (Rs.)</th>
              <th class="tb-c-amt">Amount (Rs.)</th>
            </tr>
          </thead>
          <tbody>
            @foreach($tbItems as $item)
              <tr class="tb-item-row" data-amount="{{ (float) $item['amount'] }}">
                <td class="tb-c-desc">
                  <!-- <div class="tb-item-name">{{ $item['sl'] }}. {{ $item['service_name'] }}</div>
                  @if(!empty($item['ref']))<div class="tb-item-ref">{{ $item['ref'] }}</div>@endif -->
                  @if(!empty($item['bullets']) && count($item['bullets']) > 0)
                    <ul class="tb-item-bullets">
                      @foreach($item['bullets'] as $bullet)
                        <li>{{ $bullet }}</li>
                      @endforeach
                    </ul>
                  @endif
                </td>
                {{-- HSN / SAC and Qty: click to type on screen (see tb-edit script below); Rate = Amount / Qty --}}
                <td class="tb-c-hsn tb-edit" contenteditable="true" spellcheck="false" data-field="hsn" data-default="{{ $item['sac'] ?? '998349' }}" title="Click to edit HSN / SAC">{{ $item['sac'] ?? '998349' }}</td>
                <td class="tb-c-qty tb-edit" contenteditable="true" spellcheck="false" data-field="qty" data-default="1" inputmode="decimal" title="Click to edit Qty (Rate = Amount / Qty)">1</td>
                <td class="tb-c-rate">{{ number_format((float) $item['amount'], 2) }}</td>
                <td class="tb-c-amt">{{ number_format((float) $item['amount'], 2) }}</td>
              </tr>
            @endforeach
            @for($i = 0; $i < $tbFillerRows; $i++)
              <tr class="tb-filler"><td></td><td></td><td></td><td></td><td></td></tr>
            @endfor
          </tbody>
        </table>
        <div class="tb-add-line-bar">
          <button type="button" id="tbAddLineBtn" class="tb-add-line-btn"><i class="fas fa-plus"></i> Add Line</button>
          <span>Added lines and the HSN / SAC, Qty you type stay in this browser for this receipt (not saved to the server).</span>
        </div>

        {{-- Terms (remittance) + totals --}}
        <div class="tb-bottom">
          <div class="tb-terms">
            @if($isCashPayment)
              <div class="tb-terms-title">Payment Details</div>
              <table class="tb-bank">
                <tr><td>Payment Mode</td><td><strong>Cash</strong></td></tr>
              </table>
              <div class="tb-terms-note"><strong>Payment Reference:</strong> {{ $receipt->receipt_number }}</div>
            @else
              <div class="tb-terms-title">Official Remittance Bank Details</div>
              <table class="tb-bank">
                <tr><td>A/c Name</td><td class="dyn-bank-acc-name"><strong>{{ $selectedBankAccount->account_name }}</strong></td></tr>
                <tr><td>A/c No.</td><td class="dyn-bank-acc-num tb-mono"><strong>{{ $selectedBankAccount->account_number }}</strong></td></tr>
                <tr><td>Bank / Branch</td><td class="dyn-bank-branch-name">{{ $selectedBankAccount->bank_name }}{{ !empty($selectedBankAccount->branch_name) ? ' / ' . $selectedBankAccount->branch_name : '' }}</td></tr>
                <tr><td>IFSC</td><td class="dyn-bank-ifsc-code tb-mono" style="color: #1e3a8a;"><strong>{{ $selectedBankAccount->ifsc_code }}</strong></td></tr>
              </table>
              <div class="tb-terms-note"><strong>Payment Reference:</strong> {{ $receipt->receipt_number }}</div>
            @endif
          </div>
          <table class="tb-totals">
            <tr><td>Total (Taxable Value)</td><td id="tbTotSub">{{ number_format($tbSub, 2) }}</td></tr>
            <tr><td>Add : CGST @ {{ $tbRateLbl }}%</td><td id="tbTotCgst">{{ number_format((float) $invoiceData['cgst'], 2) }}</td></tr>
            <tr><td>Add : SGST @ {{ $tbRateLbl }}%</td><td id="tbTotSgst">{{ number_format((float) $invoiceData['sgst'], 2) }}</td></tr>
            <tr class="tb-grand"><td>Grand Total</td><td id="tbTotGrand">₹ {{ number_format((float) $invoiceData['grandTotal'], 2) }}</td></tr>
          </table>
        </div>

        <div class="tb-words"><span>Total Amount (INR - In Words) :</span> <strong style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic;"><em id="tbTotWords">{{ \App\Models\Quotation::formatRupeesOnly($invoiceData['amountInWords']) }}</em></strong></div>

        <div class="tb-sign-row">
          <div class="tb-sign-terms">
            <div class="tb-sign-terms-title">Declaration:</div>
            <div>We declare that this invoice shows the actual price of the services described and that all particulars are true and correct.</div>
            <div style="margin-top: 35px; font-weight: 700; color: #475569;">Customer / Authorized Representative Signature</div>
          </div>
          <div class="tb-sign-box">
            <div class="tb-sign-for">For GEO TECHNICAL MINING SOLUTIONS</div>
            <div class="invoice-seal-slot tb-seal">
              @if(!empty($invoiceData['sealImageUrl']))
                <img src="{{ $invoiceData['sealImageUrl'] }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
                <div class="seal-empty-space" style="display: none;"></div>
              @else
                <img src="" alt="Authorized Signatory Seal" class="invoice-seal-img" style="display: none;">
                <div class="seal-empty-space"></div>
              @endif
            </div>
            <div class="tb-sign-label">Authorised Signatory</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Invoice format: editable HSN / SAC and Qty, and extra lines added with "Add Line".
       Kept in this browser per receipt (localStorage); nothing is saved to the server. -->
  <style>
    .tb-add-line-bar { display: flex; align-items: center; gap: 10px; padding: 6px 8px; border-top: 1px dashed #93c5fd; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; font-size: 11px; color: #64748b; }
    .tb-add-line-btn { background: #2563eb; color: #fff; border: 0; border-radius: 4px; padding: 4px 10px; font-size: 11.5px; font-weight: 600; cursor: pointer; }
    .tb-add-line-btn:hover { background: #1d4ed8; }
    #doc-taxbill .tb-extra-row td.tb-c-desc { position: relative; }
    #doc-taxbill .tb-row-del { position: absolute; top: 4px; right: 4px; border: 0; background: #fee2e2; color: #b91c1c; border-radius: 3px; font-size: 11px; line-height: 1; padding: 3px 6px; cursor: pointer; }
    #doc-taxbill .tb-extra-row ul.tb-item-bullets { min-height: 18px; padding-right: 26px; }
    @media screen {
      #doc-taxbill .tb-edit { outline: 1px dashed #93c5fd; outline-offset: -3px; cursor: text; }
      #doc-taxbill .tb-edit:hover { background: #f0f7ff; }
      #doc-taxbill .tb-edit:focus { background: #eff6ff; outline: 2px solid #2563eb; }
      #doc-taxbill .tb-edit.tb-edit-bad { outline: 2px solid #dc2626; background: #fef2f2; }
    }
    @media print {
      .tb-add-line-bar, #doc-taxbill .tb-row-del { display: none !important; }
    }
  </style>
  <script>
    (function () {
      var table = document.getElementById('tbItemsTable');
      if (!table) { return; }
      var tbody = table.tBodies[0];
      var key = 'gtmsTaxbillCells:{{ $receipt->id }}';
      var MIN_ROWS = 4;
      var base = {
        sub: parseFloat(table.getAttribute('data-sub')) || 0,
        cgst: parseFloat(table.getAttribute('data-cgst')) || 0,
        sgst: parseFloat(table.getAttribute('data-sgst')) || 0,
        grand: parseFloat(table.getAttribute('data-grand')) || 0,
        rate: parseFloat(table.getAttribute('data-rate')) || 0
      };
      var origWords = (document.getElementById('tbTotWords') || {}).textContent || '';
      var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
      var fmt = function (n) { return n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
      var parseNum = function (txt) {
        var t = String(txt || '').replace(/[,\s₹]/g, '').trim();
        return /^\d+(\.\d+)?$/.test(t) && parseFloat(t) > 0 ? parseFloat(t) : null;
      };

      // Same wording as App\Models\Quotation::formatRupeesOnly(convertToIndianCurrencyWords())
      function words(num) {
        var ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        var tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
        var two = function (n) { return n < 20 ? ones[n] : tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : ''); };
        var three = function (n) { return (n >= 100 ? ones[Math.floor(n / 100)] + ' Hundred' + (n % 100 ? ' ' : '') : '') + (n % 100 ? two(n % 100) : ''); };
        num = round2(num);
        var whole = Math.floor(num), paise = Math.round((num - whole) * 100), parts = [];
        var crore = Math.floor(whole / 10000000); whole %= 10000000;
        var lakh = Math.floor(whole / 100000); whole %= 100000;
        var thousand = Math.floor(whole / 1000); whole %= 1000;
        if (crore) { parts.push(three(crore) + ' Crore'); }
        if (lakh) { parts.push(two(lakh) + ' Lakh'); }
        if (thousand) { parts.push(two(thousand) + ' Thousand'); }
        if (whole) { parts.push(three(whole)); }
        return (parts.join(' ') || 'Zero') + ' Rupees' + (paise ? ' and ' + two(paise) + ' Paise' : '') + ' Only';
      }

      function itemRows() { return Array.prototype.slice.call(tbody.querySelectorAll('tr.tb-item-row')); }
      function extraRows() { return Array.prototype.slice.call(tbody.querySelectorAll('tr.tb-extra-row')); }

      function syncFillers() {
        tbody.querySelectorAll('tr.tb-filler').forEach(function (f) { f.remove(); });
        for (var i = itemRows().length; i < MIN_ROWS; i++) {
          var f = document.createElement('tr');
          f.className = 'tb-filler';
          f.innerHTML = '<td></td><td></td><td></td><td></td><td></td>';
          tbody.appendChild(f);
        }
      }

      function applyRate(row) {
        var qtyCell = row.querySelector('[data-field="qty"]');
        var qty = parseNum(qtyCell.textContent);
        qtyCell.classList.toggle('tb-edit-bad', qty === null);
        var amount = parseFloat(row.getAttribute('data-amount')) || 0;
        row.querySelector('.tb-c-rate').textContent = amount > 0 ? fmt(amount / (qty || 1)) : '';
      }

      function applyTotals() {
        var extra = 0;
        extraRows().forEach(function (r) { extra += parseFloat(r.getAttribute('data-amount')) || 0; });
        extra = round2(extra);
        // No added amount: keep the receipt's own figures exactly
        var tax = round2(extra * base.rate / 100);
        var sub = round2(base.sub + extra), cgst = round2(base.cgst + tax), sgst = round2(base.sgst + tax);
        var grand = extra > 0 ? round2(sub + cgst + sgst) : base.grand;
        document.getElementById('tbTotSub').textContent = fmt(sub);
        document.getElementById('tbTotCgst').textContent = fmt(cgst);
        document.getElementById('tbTotSgst').textContent = fmt(sgst);
        document.getElementById('tbTotGrand').textContent = '₹ ' + fmt(grand);
        document.getElementById('tbTotWords').textContent = extra > 0 ? words(grand) : origWords;
      }

      function rowData(row) {
        return {
          hsn: row.querySelector('[data-field="hsn"]').textContent.trim(),
          qty: row.querySelector('[data-field="qty"]').textContent.trim()
        };
      }

      function save() {
        var data = {
          cells: itemRows().filter(function (r) { return !r.classList.contains('tb-extra-row'); }).map(rowData),
          extra: extraRows().map(function (r) {
            var d = rowData(r);
            d.desc = Array.prototype.map.call(r.querySelectorAll('ul.tb-item-bullets li'), function (li) { return li.textContent.trim(); })
              .filter(function (t) { return t !== ''; });
            d.amt = r.getAttribute('data-amount') || '';
            return d;
          })
        };
        try { localStorage.setItem(key, JSON.stringify(data)); } catch (e) {}
      }

      function wireCell(row, cell) {
        cell.addEventListener('keydown', function (e) {
          // Enter makes a new bullet in Particulars; elsewhere it ends editing
          if (e.key === 'Enter' && cell.getAttribute('data-field') !== 'desc') { e.preventDefault(); cell.blur(); }
        });
        cell.addEventListener('paste', function (e) {
          e.preventDefault();
          var text = (e.clipboardData || window.clipboardData).getData('text');
          if (cell.getAttribute('data-field') !== 'desc') { text = text.replace(/\s+/g, ' ').trim(); }
          document.execCommand('insertText', false, text);
        });
        cell.addEventListener('input', function () {
          if (cell.getAttribute('data-field') === 'amt') {
            var a = parseNum(cell.textContent);
            cell.classList.toggle('tb-edit-bad', a === null);
            row.setAttribute('data-amount', a || 0);
          }
          applyRate(row); applyTotals(); save();
        });
        cell.addEventListener('blur', function () {
          var field = cell.getAttribute('data-field');
          if (field === 'desc') {
            if (!cell.querySelector('li')) { cell.innerHTML = '<li></li>'; }
          } else if (field === 'amt') {
            var a = parseNum(cell.textContent);
            cell.textContent = a ? fmt(a) : '';
          } else {
            if (cell.textContent.trim() === '' || (field === 'qty' && parseNum(cell.textContent) === null)) {
              cell.textContent = cell.getAttribute('data-default');
            }
          }
          applyRate(row); applyTotals(); save();
        });
      }

      function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

      function addRow(d) {
        d = d || {};
        var desc = (d.desc && d.desc.length) ? d.desc : [''];
        var amt = parseNum(d.amt);
        var tr = document.createElement('tr');
        tr.className = 'tb-item-row tb-extra-row';
        tr.setAttribute('data-amount', amt || 0);
        tr.innerHTML =
          '<td class="tb-c-desc"><ul class="tb-item-bullets tb-edit" contenteditable="true" spellcheck="false" data-field="desc" title="Type the particulars (Enter = new bullet)">' +
            desc.map(function (t) { return '<li>' + esc(t) + '</li>'; }).join('') + '</ul>' +
            '<button type="button" class="tb-row-del" title="Remove this line">&times;</button></td>' +
          '<td class="tb-c-hsn tb-edit" contenteditable="true" spellcheck="false" data-field="hsn" data-default="998349" title="Click to edit HSN / SAC">' + esc(d.hsn || '998349') + '</td>' +
          '<td class="tb-c-qty tb-edit" contenteditable="true" spellcheck="false" data-field="qty" data-default="1" title="Click to edit Qty (Rate = Amount / Qty)">' + esc(d.qty || '1') + '</td>' +
          '<td class="tb-c-rate"></td>' +
          '<td class="tb-c-amt tb-edit" contenteditable="true" spellcheck="false" data-field="amt" title="Type the Amount (Rs.)">' + (amt ? fmt(amt) : '') + '</td>';
        var firstFiller = tbody.querySelector('tr.tb-filler');
        tbody.insertBefore(tr, firstFiller);
        tr.querySelectorAll('.tb-edit').forEach(function (c) { wireCell(tr, c); });
        tr.querySelector('.tb-row-del').addEventListener('click', function () {
          tr.remove(); syncFillers(); applyTotals(); save();
        });
        applyRate(tr);
        syncFillers();
        return tr;
      }

      // Existing receipt lines: HSN / SAC and Qty are editable
      itemRows().forEach(function (row) {
        row.querySelectorAll('.tb-edit').forEach(function (c) { wireCell(row, c); });
      });

      // Restore what was typed / added before for this receipt (older saves were a plain array)
      try {
        var saved = JSON.parse(localStorage.getItem(key) || 'null');
        var cells = Array.isArray(saved) ? saved : (saved && saved.cells) || [];
        itemRows().forEach(function (row, i) {
          if (!cells[i]) { return; }
          if (cells[i].hsn) { row.querySelector('[data-field="hsn"]').textContent = cells[i].hsn; }
          if (cells[i].qty) { row.querySelector('[data-field="qty"]').textContent = cells[i].qty; }
        });
        if (saved && Array.isArray(saved.extra)) { saved.extra.forEach(function (d) { addRow(d); }); }
      } catch (e) {}
      itemRows().forEach(applyRate);
      syncFillers();
      applyTotals();

      document.getElementById('tbAddLineBtn').addEventListener('click', function () {
        var tr = addRow();
        save();
        var li = tr.querySelector('ul.tb-item-bullets');
        li.focus();
      });
    })();
  </script>

  <!-- Interactive Client-side Document Switching Script -->
  <script>
    function switchDocFormat(type) {
      // 1. Hide all document containers
      document.querySelectorAll('.doc-format-container').forEach(function(el) {
        el.classList.remove('active-doc');
      });

      // 2. Remove active class from buttons
      document.querySelectorAll('.format-btn').forEach(function(btn) {
        btn.classList.remove('active');
      });

      // 3. Activate selected document container & button
      var targetDoc = document.getElementById('doc-' + type);
      var targetBtn = document.getElementById('btn-' + type);
      if (targetDoc) {
        targetDoc.classList.add('active-doc');
      }
      if (targetBtn) {
        targetBtn.classList.add('active');
      }

      // 4. Update Document Title
      if (type === 'bill') {
        document.title = "Bill • " + "{{ $receipt->receipt_number }}" + " • GTMS";
      } else if (type === 'proforma') {
        document.title = "Proforma Invoice • " + "{{ $invoiceData['piInvoiceNo'] }}" + " • GTMS";
      } else if (type === 'taxbill') {
        document.title = "Invoice • " + "{{ $invoiceData['invInvoiceNo'] }}" + " • GTMS";
      } else {
        document.title = "Tax Invoice • " + "{{ $invoiceData['tiInvoiceNo'] }}" + " • GTMS";
      }

      // 5. Update URL state without reload
      if (window.history && window.history.replaceState) {
        var currentUrl = new URL(window.location.href);
        currentUrl.searchParams.set('type', type);
        window.history.replaceState(null, '', currentUrl.toString());
      }

      // 6. Update scope switch links to preserve format type
      document.querySelectorAll('.scope-link').forEach(function(link) {
        try {
          var u = new URL(link.href, window.location.origin);
          u.searchParams.set('type', type);
          link.href = u.pathname + u.search;
        } catch(e) {}
      });
    }
  </script>

  @include('pages.accounts.partials.invoice_seal_modal')
  @if(!$isCashPayment)
    @include('pages.accounts.partials.receipt_bank_modal')
  @endif
@include('pages.accounts.partials.print_pdf_download')
</body>
</html>