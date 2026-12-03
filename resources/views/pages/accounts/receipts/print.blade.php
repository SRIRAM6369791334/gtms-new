<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $activeType === 'proforma' ? 'Proforma Invoice' : ($activeType === 'taxbill' ? 'Invoice' : 'Tax Invoice') }} &bull; {{ $activeType === 'proforma' ? $invoiceData['piInvoiceNo'] : ($activeType === 'taxbill' ? $invoiceData['invInvoiceNo'] : $invoiceData['tiInvoiceNo']) }} &bull; {{ $receipt->customer->company_name ?: $receipt->customer->customer_name }} &bull; GTMS</title>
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
    #doc-proforma .pi-page { font-size: 18px; }
    #doc-proforma .gtms-letterhead-title { font-size: 23px; }
    #doc-proforma .gtms-letterhead-accreditation { font-size: 15px; }
    #doc-proforma .gtms-letterhead-address { font-size: 14px; }
    #doc-proforma .gtms-letterhead-contact { font-size: 13.5px; }
    #doc-proforma .invoice-seal-caption { font-size: 14.5px; }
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
      font-size: 22px;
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
    }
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
      body {
        background: transparent !important;
        padding: 0 !important;
        gap: 0 !important;
      }
      body:has(#doc-proforma.active-doc) {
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
      .pi-page, .ti-page {
        box-shadow: none !important;
        margin: 0 !important;
        width: 100% !important;
        padding: 16mm 20mm !important;
      }
      #doc-proforma .pi-page {
        display: block;
        min-height: 0;
        padding: 4mm 20mm !important;
        line-height: 1.22;
        page-break-after: always !important;
      }
      #doc-proforma .gtms-letterhead {
        padding-bottom: 5px;
        margin-bottom: 8px;
      }
      #doc-proforma .pi-sub-ref-box {
        line-height: inherit;
      }
      #doc-proforma .pi-signature-area {
        margin: 8px 0;
      }
      #doc-proforma .pi-accounts-section {
        margin-bottom: 6px;
      }
      #doc-proforma .pi-page:last-child {
        page-break-after: auto !important;
      }
    }

    /* ======================================================== */
    /* 4. TAX BILL (simple GST layout)                           */
    /* ======================================================== */
    .tb-page { background:#fff; width:210mm; min-height:297mm; padding:8mm 10mm; box-sizing:border-box; box-shadow:0 4px 15px rgba(0,0,0,0.2); font-family:Arial, Helvetica, sans-serif; color:#111; font-size:12px; }
    .tb-frame { border:1.5px solid #222; display:flex; flex-direction:column; min-height:280mm; box-sizing:border-box; }
    .tb-title-row { position:relative; display:flex; align-items:center; justify-content:center; background:#f3d5e0; border-bottom:1.5px solid #222; min-height:36px; padding: 4px 12px; }
    .tb-title { font-weight:800; font-size:16px; letter-spacing:.08em; text-transform:uppercase; color:#1e293b; }
    .tb-title-meta { position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:11px; line-height:1.4; text-align:right; }
    .tb-title-meta span { color:#475569; font-weight:600; }
    .tb-pad { margin:0 !important; padding:10px 14px !important; border-bottom:1.5px solid #222; }

    /* 2-Column Party & Order Reference Grid */
    .tb-party-grid {
      display: flex;
      border-bottom: 1.5px solid #222;
      font-size: 11.5px;
      line-height: 1.45;
      background: #ffffff;
    }
    .tb-party-col-left {
      width: 55%;
      padding: 10px 14px;
      border-right: 1.5px solid #222;
      box-sizing: border-box;
    }
    .tb-party-col-right {
      width: 45%;
      padding: 10px 14px;
      box-sizing: border-box;
    }
    .tb-party-section-title {
      font-weight: 800;
      font-size: 11px;
      color: #1e3a8a;
      letter-spacing: 0.04em;
      margin-bottom: 6px;
      text-transform: uppercase;
      border-bottom: 1px dashed #cbd5e1;
      padding-bottom: 3px;
    }
    .tb-party-name {
      font-weight: 800;
      font-size: 13.5px;
      color: #b91c1c;
      margin-bottom: 4px;
      letter-spacing: 0.02em;
    }
    .tb-party-line {
      margin-bottom: 3px;
      color: #1f2937;
    }

    /* Items Table */
    .tb-items { width:100%; border-collapse:collapse; flex:1 1 auto; }
    .tb-items th { font-size:11.5px; font-weight:700; text-align:left; padding:7px 8px; border-bottom:1.5px solid #222; border-right:1px solid #222; background:#f8fafc; color:#0f172a; }
    .tb-items td { padding:7px 8px; border-right:1px solid #222; vertical-align:top; font-size:11.5px; }
    .tb-items th:last-child, .tb-items td:last-child { border-right:0; }
    .tb-c-desc { width: 50%; }
    .tb-c-hsn { width: 12%; text-align: center !important; }
    .tb-c-qty { width: 8%; text-align: center !important; }
    .tb-c-rate { width: 15%; text-align: right !important; }
    .tb-c-amt { width: 15%; text-align: right !important; }
    .tb-item-name { font-weight: 700; color: #0f172a; font-size: 12px; }
    .tb-item-ref { font-size: 11px; color: #b91c1c; margin-top: 2px; font-weight: 600; font-style: italic; }
    .tb-item-bullets { margin: 4px 0 2px 18px; padding: 0; font-size: 10.5px; color: #334155; list-style-type: disc; }
    .tb-item-bullets li { margin-bottom: 2px; line-height: 1.35; }
    .tb-filler td { height: 22px; }

    /* Bottom: Remittance & Totals */
    .tb-bottom { display:flex; border-top:1.5px solid #222; }
    .tb-terms { width: 58%; padding:8px 12px; border-right:1.5px solid #222; font-size:11.5px; box-sizing: border-box; }
    .tb-terms-title { font-weight:800; font-size:11px; color:#1e3a8a; text-transform:uppercase; margin-bottom:5px; border-bottom:1px dashed #cbd5e1; padding-bottom:3px; }
    .tb-bank { border-collapse:collapse; width: 100%; }
    .tb-bank td { padding:2px 8px 2px 0; vertical-align:top; font-size:11.5px; }
    .tb-bank td:first-child { color:#475569; font-weight: 600; width: 100px; white-space:nowrap; }
    .tb-mono { font-family:'Courier New', monospace; font-weight:700; }
    .tb-terms-note { margin-top:6px; color:#1f2937; font-size: 11px; }
    .tb-totals { width: 42%; border-collapse:collapse; font-size:11.5px; box-sizing: border-box; }
    .tb-totals td { padding:5px 10px; border-bottom:1px solid #222; }
    .tb-totals td:last-child { text-align:right; border-left:1px solid #222; width:45%; font-weight:700; }
    .tb-totals tr:last-child td { border-bottom:0; }
    .tb-grand td { background:#f3d5e0; font-weight:800 !important; font-size:12.5px; color:#0f172a; }

    /* Total in Words */
    .tb-words { border-top:1.5px solid #222; padding:7px 12px; font-size:11.5px; background: #fff; }
    .tb-words span { font-style:italic; text-decoration:underline; font-weight:700; color:#334155; }
    .tb-words strong, .tb-words em { font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic; }

    /* Signatures Row */
    .tb-sign-row {
      border-top: 1.5px solid #222;
      padding: 10px 14px;
      display: flex;
      justify-content: space-between;
      align-items: flex-end;
      box-sizing: border-box;
      background: #ffffff;
    }
    .tb-sign-terms {
      width: 52%;
      font-size: 10.5px;
      line-height: 1.4;
      color: #334155;
    }
    .tb-sign-terms-title {
      font-weight: 700;
      text-decoration: underline;
      margin-bottom: 3px;
      color: #0f172a;
    }
    .tb-sign-box {
      width: 44%;
      text-align: center;
      display: flex;
      flex-direction: column;
      align-items: center;
    }
    .tb-sign-for {
      font-weight: 700;
      font-style: italic;
      font-size: 11.5px;
      margin-bottom: 4px;
      color: #0f172a;
    }
    #doc-taxbill .invoice-seal-slot.tb-seal {
      display: flex;
      justify-content: center;
      align-items: center;
      margin: 4px auto;
      width: 100%;
    }
    #doc-taxbill .tb-seal .invoice-seal-img {
      max-width: 130px;
      max-height: 85px;
      margin: 0 auto;
      display: block;
    }
    #doc-taxbill .tb-seal .seal-empty-space {
      height: 55px;
      width: 130px;
    }
    .tb-sign-label {
      font-weight: 700;
      font-style: italic;
      font-size: 11.5px;
      color: #0f172a;
    }
    @media print {
      /* one A4 page: 297mm minus 8mm top/bottom padding on .tb-page */
      .tb-page { box-shadow:none !important; width:100% !important; min-height:0 !important; padding:8mm 10mm !important; }
      .tb-frame { min-height:276mm !important; }
      .tb-sign, .tb-bottom, .tb-words { break-inside:avoid; page-break-inside:avoid; }
      .tb-title-row, .tb-grand td { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    }
  </style>
  @include('pages.accounts.partials.invoice_round_corners')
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
    @if(count($invoiceData['items']) <= 4)
      <!-- SINGLE PAGE PROFORMA INVOICE (Auto-Fit for 1 to 4 items) -->
      <div class="pi-page">
        <div>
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
                <!-- <div><strong>GSTIN:</strong> 33AAQFG5164R1ZN &nbsp;|&nbsp; <strong>PAN:</strong> AAQFG5164R</div> -->
                <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
                <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
              </div>
            </div>
          </header>

          <h1 class="pi-doc-title">Proforma Invoice</h1>

          <div class="pi-top-meta-grid">
            <div class="pi-consignee-box">
              <div class="pi-consignee-title">Consignee Name:</div>
              <div class="pi-text-red">{{ $receipt->customer->company_name ?: $receipt->customer->customer_name }},</div>
              @if($receipt->customer->address ?: $receipt->customer->area)<div class=\"pi-text-red\">{{ $receipt->customer->address ?: $receipt->customer->area }},</div>@endif
              <div class="pi-text-red">{{ $invoiceData['districtName'] ? $invoiceData['districtName'] . ', ' : '' }}Tamil Nadu.</div>
              @if($receipt->customer->gstin)
                <div class="pi-text-red" style="font-weight: bold; margin-top: 2px;">GSTIN: {{ $receipt->customer->gstin }}</div>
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
                <td>{{ $invoiceData['contactPerson'] }}</td>
              </tr>
              <tr>
                <td style="font-weight: bold;">Contact No</td>
                <td class="pi-text-red">{{ $invoiceData['contactNo'] }}</td>
              </tr>
            </tbody>
          </table>

          <div class="pi-sub-ref-box">
            <div class="line">
              <strong><em>Sub: {{ $invoiceData['particulars'] }} – Reg.</em></strong>
            </div>
            <div class="line">
              <strong>Ref:</strong> <span style="color: #dc2626;">{{ $invoiceData['mineralName'] }}</span> quarry lease {{ $invoiceData['locationDetails'] }}
            </div>
          </div>

          <table class="pi-data-table">
            <thead>
              <tr>
                <th style="width: 8%;">Sl.<br>No.</th>
                <th style="width: 72%;">Description</th>
                <th style="width: 20%;">Amount<br>Rs.</th>
              </tr>
            </thead>
            <tbody>
              @foreach($invoiceData['items'] as $item)
              <tr>
                <td class="pi-col-sl">{{ $item['sl'] }}</td>
                <td class="pi-col-desc">
                  <!-- <div style="font-weight: bold; margin-bottom: 2px; color: #0F1E4D;">
                    {{ $item['service_name'] }}
                    @if(!empty($item['sac'])) <span style="font-size: 12.5px; font-weight: normal; color: #475569;">[SAC: {{ $item['sac'] }}]</span> @endif
                  </div> -->
                  @if(!empty($item['ref']))
                    <!-- <div style="font-size: 11px; color: #dc2626; font-weight: 600; margin-bottom: 3px; font-style: italic;">
                      {{ $item['ref'] }}
                    </div> -->
                  @endif
                  <ul class="pi-item-list">
                    @foreach($item['bullets'] as $bullet)
                      <li>{{ $bullet }}</li>
                    @endforeach
                  </ul>
                </td>
                <td class="pi-col-amount">{{ number_format($item['amount'], 2) }}</td>
              </tr>
              @endforeach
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
                  <strong>Total</strong> ( {{ \App\Models\Quotation::formatRupeesOnly($invoiceData['amountInWords']) }} )
                </td>
                <td class="val">{{ number_format($invoiceData['grandTotal'], 2) }}</td>
              </tr>
            </tbody>
          </table>

          <div class="pi-signature-area">
            <div class="pi-ref-staff">Reference Staff of GTMS –</div>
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

          @if($isCashPayment)
            <div class="pi-accounts-section">
              <div class="pi-accounts-title">Payment Mode:</div>
              <table class="pi-bank-table" style="width: 50%;">
                <tbody>
                  <tr><td class="b-lbl">Payment Mode</td><td style="font-weight: bold;">Cash</td></tr>
                </tbody>
              </table>
            </div>
          @else
            <div class="pi-accounts-section">
              <div class="pi-accounts-title">Official Remittance Account Details:</div>
              <div style="display: flex; gap: 12px;">
                <div class="pi-account-block" style="flex: 1;">
                  <table class="pi-bank-table" style="width: 100%;">
                    <tbody>
                      <tr><td class="b-lbl">Name</td><td class="dyn-bank-acc-name">{{ $selectedBankAccount->account_name }}</td></tr>
                      <tr><td class="b-lbl">Account No.</td><td class="dyn-bank-acc-num" style="font-family: monospace; font-weight: bold;">{{ $selectedBankAccount->account_number }}</td></tr>
                      <tr><td class="b-lbl">Bank / Branch</td><td class="dyn-bank-branch-name">{{ $selectedBankAccount->bank_name }}{{ !empty($selectedBankAccount->branch_name) ? '/ ' . $selectedBankAccount->branch_name : '' }}</td></tr>
                      <tr><td class="b-lbl">IFSC Code</td><td class="dyn-bank-ifsc-code" style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $selectedBankAccount->ifsc_code }}</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          @endif
        </div>

        @include('pages.accounts.partials.proforma_services_footer')
      </div>
    @else
      <!-- MULTI-PAGE PROFORMA INVOICE (Consolidated 5+ items) -->
      <!-- PAGE 1 OF 2 -->
      <div class="pi-page">
        <div>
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
                <div><strong>GSTIN:</strong> 33AAQFG5164R1ZN &nbsp;|&nbsp; <strong>PAN:</strong> AAQFG5164R</div>
                <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
                <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
              </div>
            </div>
          </header>

          <h1 class="pi-doc-title">Proforma Invoice</h1>

          <div class="pi-top-meta-grid">
            <div class="pi-consignee-box">
              <div class="pi-consignee-title">Consignee Name:</div>
              <div class="pi-text-red">{{ $receipt->customer->company_name ?: $receipt->customer->customer_name }},</div>
              @if($receipt->customer->address ?: $receipt->customer->area)<div class=\"pi-text-red\">{{ $receipt->customer->address ?: $receipt->customer->area }},</div>@endif
              <div class="pi-text-red">{{ $invoiceData['districtName'] ? $invoiceData['districtName'] . ', ' : '' }}Tamil Nadu.</div>
              @if($receipt->customer->gstin)
                <div class="pi-text-red" style="font-weight: bold; margin-top: 2px;">GSTIN: {{ $receipt->customer->gstin }}</div>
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
                <td>{{ $invoiceData['contactPerson'] }}</td>
              </tr>
              <tr>
                <td style="font-weight: bold;">Contact No</td>
                <td class="pi-text-red">{{ $invoiceData['contactNo'] }}</td>
              </tr>
            </tbody>
          </table>

          <div class="pi-sub-ref-box">
            <div class="line">
              <strong><em>Sub: {{ $invoiceData['particulars'] }} – Reg.</em></strong>
            </div>
            <div class="line">
              <strong>Ref:</strong> <span style="color: #dc2626;">{{ $invoiceData['mineralName'] }}</span> quarry lease {{ $invoiceData['locationDetails'] }}
            </div>
          </div>

          <table class="pi-data-table">
            <thead>
              <tr>
                <th style="width: 8%;">Sl.<br>No.</th>
                <th style="width: 72%;">Description</th>
                <th style="width: 20%;">Amount<br>Rs.</th>
              </tr>
            </thead>
            <tbody>
              @foreach(array_slice($invoiceData['items'], 0, 4) as $item)
              <tr>
                <td class="pi-col-sl">{{ $item['sl'] }}</td>
                <td class="pi-col-desc">
                  <div style="font-weight: bold; margin-bottom: 2px; color: #0F1E4D;">
                    {{ $item['service_name'] }}
                    @if(!empty($item['sac'])) <span style="font-size: 12.5px; font-weight: normal; color: #475569;">[SAC: {{ $item['sac'] }}]</span> @endif
                  </div>
                  @if(!empty($item['ref']))
                    <div style="font-size: 13px; color: #dc2626; font-weight: 600; margin-bottom: 3px; font-style: italic;">
                      {{ $item['ref'] }}
                    </div>
                  @endif
                  <ul class="pi-item-list">
                    @foreach($item['bullets'] as $bullet)
                      <li>{{ $bullet }}</li>
                    @endforeach
                  </ul>
                </td>
                <td class="pi-col-amount">{{ number_format($item['amount'], 2) }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        @include('pages.accounts.partials.proforma_services_footer')
      </div>

      <!-- PAGE 2 OF 2 -->
      <div class="pi-page">
        <div>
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
                <div><strong>GSTIN:</strong> 33AAQFG5164R1ZN &nbsp;|&nbsp; <strong>PAN:</strong> AAQFG5164R</div>
                <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
                <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
              </div>
            </div>
          </header>

          <table class="pi-data-table">
            <thead>
              <tr>
                <th style="width: 8%;">Sl.<br>No.</th>
                <th style="width: 72%;">Description</th>
                <th style="width: 20%;">Amount<br>Rs.</th>
              </tr>
            </thead>
            <tbody>
              @foreach(array_slice($invoiceData['items'], 4) as $item)
              <tr>
                <td class="pi-col-sl">{{ $item['sl'] }}</td>
                <td class="pi-col-desc">
                  <div style="font-weight: bold; margin-bottom: 2px; color: #0F1E4D;">
                    {{ $item['service_name'] }}
                    @if(!empty($item['sac'])) <span style="font-size: 12.5px; font-weight: normal; color: #475569;">[SAC: {{ $item['sac'] }}]</span> @endif
                  </div>
                  @if(!empty($item['ref']))
                    <div style="font-size: 13px; color: #dc2626; font-weight: 600; margin-bottom: 3px; font-style: italic;">
                      {{ $item['ref'] }}
                    </div>
                  @endif
                  <ul class="pi-item-list">
                    @foreach($item['bullets'] as $bullet)
                      <li>{{ $bullet }}</li>
                    @endforeach
                  </ul>
                </td>
                <td class="pi-col-amount">{{ number_format($item['amount'], 2) }}</td>
              </tr>
              @endforeach
              <!-- Totals -->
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
                  <strong>Total</strong> ( {{ \App\Models\Quotation::formatRupeesOnly($invoiceData['amountInWords']) }} )
                </td>
                <td class="val">{{ number_format($invoiceData['grandTotal'], 2) }}</td>
              </tr>
            </tbody>
          </table>

          <div class="pi-signature-area">
            <div class="pi-ref-staff">Reference Staff of GTMS –</div>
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

          @if($isCashPayment)
            <div class="pi-accounts-section">
              <div class="pi-accounts-title">Payment Mode:</div>
              <table class="pi-bank-table" style="width: 50%;">
                <tbody>
                  <tr><td class="b-lbl">Payment Mode</td><td style="font-weight: bold;">Cash</td></tr>
                </tbody>
              </table>
            </div>
          @else
            <div class="pi-accounts-section">
              <div class="pi-accounts-title">Official Remittance Account Details:</div>
              <div style="display: flex; gap: 12px;">
                <div class="pi-account-block" style="flex: 1;">
                  <table class="pi-bank-table" style="width: 100%;">
                    <tbody>
                      <tr><td class="b-lbl">Name</td><td class="dyn-bank-acc-name">{{ $selectedBankAccount->account_name }}</td></tr>
                      <tr><td class="b-lbl">Account No.</td><td class="dyn-bank-acc-num" style="font-family: monospace; font-weight: bold;">{{ $selectedBankAccount->account_number }}</td></tr>
                      <tr><td class="b-lbl">Bank / Branch</td><td class="dyn-bank-branch-name">{{ $selectedBankAccount->bank_name }}{{ !empty($selectedBankAccount->branch_name) ? '/ ' . $selectedBankAccount->branch_name : '' }}</td></tr>
                      <tr><td class="b-lbl">IFSC Code</td><td class="dyn-bank-ifsc-code" style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $selectedBankAccount->ifsc_code }}</td></tr>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          @endif
        </div>

        @include('pages.accounts.partials.proforma_services_footer')
      </div>
    @endif
  </div>


  <!-- =================================================================== -->
  <!-- 3. TAX INVOICE CONTAINER (Reference TI.html EXACT TEMPLATE)         -->
  <!-- =================================================================== -->
  <div id="doc-tax" class="doc-format-container {{ $activeType === 'tax' ? 'active-doc' : '' }}">
    <div class="ti-page">
      <!-- 1. Header Table (Exact 50% / 50% Center Alignment) -->
      <table class="ti-invoice-grid ti-header-table">
        <colgroup>
          <col style="width: 50%;">
          <col style="width: 50%;">
        </colgroup>
        <tbody>
          <!-- Top Row: Logo & Heading -->
          <tr>
            <td class="ti-top-logo-cell">
              <img src="{{ asset('images/invoices/gtms_logo.png') }}" alt="GTMS Logo">
            </td>
            <td class="ti-top-title-cell">
              <div class="ti-tax-invoice-heading">TAX INVOICE</div>
            </td>
          </tr>

          <!-- Company Details & Invoice Meta -->
          <tr>
            <td class="ti-company-info-cell">
              <div class="ti-company-name">GEO TECHNICAL MINING SOLUTIONS</div>
              <div class="ti-company-iso">(A NABET Accredited &amp; ISO Certified)</div>
              <div>No: 2/548/D, Thadangam, Thokkampatti (post),</div>
              <div>Dharmapuri-636705. Tamil Nadu.</div>
              <!-- <div style="margin-top: 3px;"><strong>GSTIN:</strong> 33AAQFG5164R1ZN &nbsp;|&nbsp; <strong>PAN:</strong> AAQFG5164R</div> -->
              <!-- <div style="margin-top: 2px;"><strong>Mob:</strong> +91 7010076633, +91 9790462882</div> -->
              <div style="margin-top: 2px;"><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;</div>
            </td>
            <td class="ti-company-meta-cell">
              <table class="ti-meta-sub-table">
                <tr>
                  <td class="m-lbl">Invoice No.:</td>
                  <td><strong>{{ $invoiceData['tiInvoiceNo'] }}</strong></td>
                </tr>
                <tr>
                  <td class="m-lbl">Invoice Date:</td>
                  <td><strong>{{ $invoiceData['invoiceDate'] }}</strong></td>
                </tr>
                <tr>
                  <td class="m-lbl">GSTIN:</td>
                  <td><strong>33AAQFG5164R1ZN</strong></td>
                </tr>
                <tr>
                  <td class="m-lbl">PAN:</td>
                  <td><strong>AAQFG5164R</strong></td>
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

          <!-- Client Info Rows (Exact 50% / 50% Center Alignment) -->
          <tr>
            <td class="ti-label-col">CLIENT NAME</td>
            <td class="ti-value-col" style="color: #c00000; font-style: italic; font-weight: bold;">
              {{ strtoupper($receipt->customer->company_name ?: $receipt->customer->customer_name) }}
            </td>
          </tr>
          <tr>
            <td class="ti-label-col">CLIENT ADDRESS</td>
            <td class="ti-value-col" style="font-style: italic;">
              {{ $receipt->customer->address ?: ($receipt->customer->area ?: ($invoiceData['districtName'] ? $invoiceData['districtName'] . ' District, ' : '') . 'Tamil Nadu') }}
            </td>
          </tr>
          <tr>
            <td class="ti-label-col">GSTIN</td>
            <td class="ti-value-col">
              {{ $receipt->customer->gstin ?: 'Unregistered / Exempt' }}@if(!$receipt->customer->gstin && $receipt->customer->pan) &nbsp;|&nbsp; PAN: {{ $receipt->customer->pan }}@endif
            </td>
          </tr>
          <tr>
            <td class="ti-label-col">WORK AUTHORIZED BY</td>
            <td class="ti-value-col">
              Dr.S.Karuppannan,<br>
              Managing Partner,<br>
              Geo Technical Mining Solutions.
            </td>
          </tr>
          <tr>
            <td class="ti-label-col">PARTICULARS</td>
            <td class="ti-value-col">
              <strong><em>{{ $invoiceData['particulars'] }}</em></strong>
            </td>
          </tr>
          <tr>
            <td class="ti-label-col">REFERENCE</td>
            <td class="ti-value-col">
              <em>{{ $invoiceData['mineralName'] }} quarry lease {{ $invoiceData['locationDetails'] }}</em>
            </td>
          </tr>
        </tbody>
      </table>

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
        <table class="tb-items">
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
              <tr>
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
                <td class="tb-c-hsn">{{ $item['sac'] ?? '998349' }}</td>
                <td class="tb-c-qty">1</td>
                <td class="tb-c-rate">{{ number_format((float) $item['amount'], 2) }}</td>
                <td class="tb-c-amt">{{ number_format((float) $item['amount'], 2) }}</td>
              </tr>
            @endforeach
            @for($i = 0; $i < $tbFillerRows; $i++)
              <tr class="tb-filler"><td></td><td></td><td></td><td></td><td></td></tr>
            @endfor
          </tbody>
        </table>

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
            <tr><td>Total (Taxable Value)</td><td>{{ number_format($tbSub, 2) }}</td></tr>
            <tr><td>Add : CGST @ {{ $tbRateLbl }}%</td><td>{{ number_format((float) $invoiceData['cgst'], 2) }}</td></tr>
            <tr><td>Add : SGST @ {{ $tbRateLbl }}%</td><td>{{ number_format((float) $invoiceData['sgst'], 2) }}</td></tr>
            <tr class="tb-grand"><td>Grand Total</td><td>₹ {{ number_format((float) $invoiceData['grandTotal'], 2) }}</td></tr>
          </table>
        </div>

        <div class="tb-words"><span>Total Amount (INR - In Words) :</span> <strong style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic;"><em>{{ \App\Models\Quotation::formatRupeesOnly($invoiceData['amountInWords']) }}</em></strong></div>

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
      if (type === 'proforma') {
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
</body>
</html>