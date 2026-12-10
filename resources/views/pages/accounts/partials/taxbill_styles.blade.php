{{--
  "Invoice" print layout (simple GST bill, #doc-taxbill), shared by
  Receipt print (?type=taxbill) and Temp Tax Invoice print (?type=taxbill)
  so both print the same. Include inside the page's <style>.
--}}
    /* ======================================================== */
    /* 4. TAX BILL (simple GST layout)                           */
    /* ======================================================== */
    .tb-page { background:#fff; width:210mm; min-height:297mm; padding:8mm 10mm; box-sizing:border-box; box-shadow:0 4px 15px rgba(0,0,0,0.2); font-family:Arial, Helvetica, sans-serif; color:#111; font-size:12px; }
    /* Same border as the Proforma Invoice: 1px black lines, rounded outer corners (partials/invoice_round_corners) */
    .tb-page + .tb-page { margin-top:20px; }
    .tb-frame { border:1px solid var(--inv-line, #000); border-radius:var(--inv-radius, 10px); overflow:hidden; display:flex; flex-direction:column; min-height:280mm; box-sizing:border-box; }
    .tb-title-row { position:relative; display:flex; align-items:center; justify-content:center; background:#f3d5e0; border-bottom:1px solid var(--inv-line, #000); min-height:36px; padding: 4px 12px; }
    .tb-title { font-weight:800; font-size:16px; letter-spacing:.08em; text-transform:uppercase; color:#1e293b; }
    .tb-title-meta { position:absolute; right:12px; top:50%; transform:translateY(-50%); font-size:11px; line-height:1.4; text-align:right; }
    .tb-title-meta span { color:#475569; font-weight:600; }
    .tb-pad { margin:0 !important; padding:10px 14px !important; border-bottom:1px solid var(--inv-line, #000); }

    /* 2-Column Party & Order Reference Grid */
    .tb-party-grid {
      display: flex;
      border-bottom: 1px solid var(--inv-line, #000);
      font-size: 11.5px;
      line-height: 1.45;
      background: #ffffff;
    }
    .tb-party-col-left {
      width: 55%;
      padding: 10px 14px;
      border-right: 1px solid var(--inv-line, #000);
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
    .tb-items th { font-size:11.5px; font-weight:700; text-align:left; padding:7px 8px; border-bottom:1px solid var(--inv-line, #000); border-right:1px solid var(--inv-line, #000); background:#f8fafc; color:#0f172a; }
    .tb-items td { padding:7px 8px; border-right:1px solid var(--inv-line, #000); vertical-align:top; font-size:11.5px; }
    .tb-items th:last-child, .tb-items td:last-child { border-right:0; }
    /* a line between two items (not above the empty filler row) */
    .tb-items > tbody > tr:not(.tb-filler) + tr:not(.tb-filler) > td { border-top:1px solid var(--inv-line, #000); }
    .tb-c-desc { width: 50%; }
    .tb-c-hsn { width: 12%; text-align: center !important; }
    .tb-c-qty { width: 8%; text-align: center !important; }
    .tb-c-rate { width: 15%; text-align: right !important; }
    .tb-c-amt { width: 15%; text-align: right !important; }
    /* item rows: HSN, Qty, Rate and Amount sit in the middle of the row, beside the description */
    .tb-items > tbody > tr:not(.tb-filler) > td { vertical-align: middle; }
    .tb-items > tbody > tr:not(.tb-filler) > td:is(.tb-c-rate, .tb-c-amt) { text-align: center !important; }
    .tb-items > thead th:is(.tb-c-hsn, .tb-c-qty, .tb-c-rate, .tb-c-amt) { text-align: center !important; }
    .tb-item-name { font-weight: 700; color: #0f172a; font-size: 12px; }
    .tb-item-ref { font-size: 11px; color: #b91c1c; margin-top: 2px; font-weight: 600; font-style: italic; }
    .tb-item-bullets { margin: 4px 0 2px 18px; padding: 0; font-size: 10.5px; color: #334155; list-style-type: disc; }
    .tb-item-bullets li { margin-bottom: 2px; line-height: 1.35; }
    .tb-filler td { height: 22px; }

    /* Bottom: Remittance & Totals */
    .tb-bottom { display:flex; border-top:1px solid var(--inv-line, #000); }
    .tb-terms { width: 58%; padding:8px 12px; border-right:1px solid var(--inv-line, #000); font-size:11.5px; box-sizing: border-box; }
    .tb-terms-title { font-weight:800; font-size:11px; color:#1e3a8a; text-transform:uppercase; margin-bottom:5px; border-bottom:1px dashed #cbd5e1; padding-bottom:3px; }
    .tb-bank { border-collapse:collapse; width: 100%; }
    .tb-bank td { padding:2px 8px 2px 0; vertical-align:top; font-size:11.5px; }
    .tb-bank td:first-child { color:#475569; font-weight: 600; width: 100px; white-space:nowrap; }
    .tb-mono { font-family:'Courier New', monospace; font-weight:700; }
    .tb-terms-note { margin-top:6px; color:#1f2937; font-size: 11px; }
    .tb-totals { width: 42%; border-collapse:collapse; font-size:11.5px; box-sizing: border-box; }
    .tb-totals td { padding:5px 10px; border-bottom:1px solid var(--inv-line, #000); }
    .tb-totals td:last-child { text-align:right; border-left:1px solid var(--inv-line, #000); width:45%; font-weight:700; }
    .tb-totals tr:last-child td { border-bottom:0; }
    .tb-grand td { background:#f3d5e0; font-weight:800 !important; font-size:12.5px; color:#0f172a; }

    /* Total in Words */
    .tb-words { border-top:1px solid var(--inv-line, #000); padding:7px 12px; font-size:11.5px; background: #fff; }
    .tb-words span { font-style:italic; text-decoration:underline; font-weight:700; color:#334155; }
    .tb-words strong, .tb-words em { font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic; }

    /* Signatures Row */
    .tb-sign-row {
      border-top: 1px solid var(--inv-line, #000);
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
      max-width: 190px;
      max-height: 120px;
      margin: 0 auto;
      display: block;
    }
    #doc-taxbill .tb-seal .seal-empty-space {
      height: 90px;
      width: 190px;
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

      /* Long invoices are split into sheets by partials/taxbill_paginate: every sheet keeps its
         top / bottom margin and is numbered */
      .tb-page { page:taxbill; padding:0 10mm !important; margin:0 !important; break-inside:avoid; page-break-inside:avoid; }
      .tb-page + .tb-page { break-before:page; page-break-before:always; }
      @page taxbill {
        size:A4 portrait;
        margin:8mm 0 12mm 0;
        @bottom-right {
          content:"Page " counter(page) " of " counter(pages);
          font-family:Arial, Helvetica, sans-serif;
          font-size:9.5px;
          color:#334155;
          padding-right:10mm;
          vertical-align:top;
        }
      }
      .tb-frame { min-height:276mm !important; }
    }
