{{--
  "BILL" (GST optional per bill), in the GTMS invoice family: red letterhead like the PI / TI,
  and the Invoice's own colours inside the frame (pink #f3d5e0 title row and grand total, navy
  section labels with a dashed rule, red client name, light table header, 1px black lines,
  rounded corners). Simple, one A4.
  Shared by the Temp Bill print (temp_bill/print, inside <body id="pi-temp">) and the Receipt
  print ?type=bill (inside #doc-bill). All classes are gb-* and styled here only; the seal
  (invoice-seal-slot) and the Receipt page's bank switcher (dyn-bank-*) hook into the same
  classes as on the other documents.
  Needs $bill = [
    'bill_no' (optional), 'date', 'gstin', 'pan',
    'consignee_lines'  => [name, address lines...],
    'consignee_address' (optional, saved multiline address shown before remaining address lines),
    'work_order_via', 'contact_person', 'contact_no', 'consignee_gstin' (optional),
    'subject', 'ref_mineral', 'ref_lines' => [...],
    'items'            => [['sl' => 1, 'bullets' => [...], 'amount' => 25000.0], ...],
    'subtotal' (optional, = total when no GST),
    'gst'              => null, or ['half_rate' => 9, 'sgst' => .., 'cgst' => ..] when GST is added,
    'total', 'words'   (the bill amount, incl. GST when added; e.g. "Fifty Thousand Rupees Only"),
    'reference_staff', 'signatory_label', 'seal_url',
    'bank'             => ['mode' => 'cash'] or ['name', 'number', 'branch', 'ifsc'] (optional),
  ]
--}}
@php
  $billItems = collect($bill['items'] ?? [])->values();
  // Rendered as ONE page with every item; gtmsPaginateBill() (script below) then fills each A4
  // sheet with as many items as really fit, measured in the browser, and moves the rest (and the
  // totals when they no longer fit) on to the next sheet.
  $billGst = !empty($bill['gst']) ? $bill['gst'] : null;
  $billLines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $bill['consignee_lines'] ?? []), fn ($l) => $l !== ''));
  $billName = rtrim($billLines[0] ?? '-', ',.');
  $billAddress = array_map(fn ($l) => rtrim($l, ','), array_slice($billLines, 1));
  $billRefLines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $bill['ref_lines'] ?? []), fn ($l) => $l !== ''));
  $billMineral = trim((string) ($bill['ref_mineral'] ?? ''));
  $billTotal = (float) ($bill['total'] ?? 0);
  $billSubtotal = (float) ($bill['subtotal'] ?? $billTotal);
  $billPct = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, '.', ''), '0'), '.');
  $billBank = $bill['bank'] ?? [];
  $billIsCash = ($billBank['mode'] ?? null) === 'cash';
  $billHasBank = !$billIsCash && (($billBank['name'] ?? '') . ($billBank['number'] ?? '') . ($billBank['branch'] ?? '') . ($billBank['ifsc'] ?? '')) !== '';
@endphp
<style>
  /* ===== BILL (gb-*). The id prefix beats the pages' own rules and the seal modal's. ===== */
  :is(#doc-bill, #pi-temp) .gb-page {
    /* letterhead red as on the PI / TI; the rest are the Invoice's colours */
    --gb-red: #BA1B1F; --gb-accent: #b91c1c; --gb-navy: #1e3a8a; --gb-ink: #0f172a; --gb-text: #1f2937; --gb-muted: #475569;
    --gb-tint: #f3d5e0; --gb-head: #f8fafc; --gb-rule: #cbd5e1; --gb-line: #000; --gb-radius: 10px;
    background: #fff; width: 210mm; min-height: 297mm; padding: 9mm 12mm 7mm; box-sizing: border-box;
    box-shadow: 0 4px 15px rgba(0, 0, 0, .2); display: flex; flex-direction: column;
    font-family: Arial, Helvetica, sans-serif; font-size: 13px; line-height: 1.4; color: var(--gb-text);
    -webkit-print-color-adjust: exact; print-color-adjust: exact;
  }
  :is(#doc-bill, #pi-temp) .gb-page *, :is(#doc-bill, #pi-temp) .gb-page *::before, :is(#doc-bill, #pi-temp) .gb-page *::after { box-sizing: border-box; }
  :is(#doc-bill, #pi-temp) .gb-page + .gb-page { margin-top: 16px; }

  /* Letterhead: the same company block as the other GTMS documents */
  :is(#doc-bill, #pi-temp) .gb-letterhead { display: flex; align-items: center; gap: 14px; padding-bottom: 8px; border-bottom: 2px solid var(--gb-red); margin-bottom: 10px; }
  :is(#doc-bill, #pi-temp) .gb-logo { width: 110px; height: 110px; object-fit: contain; flex: 0 0 auto; }
  :is(#doc-bill, #pi-temp) .gb-lh-text { flex: 1; text-align: center; font-family: "Times New Roman", Times, serif; }
  :is(#doc-bill, #pi-temp) .gb-company { font-size: 26px; font-weight: bold; color: var(--gb-red); letter-spacing: .5px; line-height: 1.2; }
  :is(#doc-bill, #pi-temp) .gb-accr { font-size: 15px; font-weight: bold; margin: 2px 0 3px; }
  :is(#doc-bill, #pi-temp) .gb-lh-line { font-size: 13.5px; line-height: 1.4; white-space: nowrap; }
  :is(#doc-bill, #pi-temp) .gb-lh-ids { margin-top: 2px; font-size: 13.5px; font-weight: bold; }

  /* One framed box, like the Invoice: 1px black lines, rounded outer corners */
  :is(#doc-bill, #pi-temp) .gb-frame { display: flex; flex-direction: column; border: var(--gb-bw, 1px) solid var(--gb-line); border-radius: var(--gb-radius); overflow: hidden; }
  /* Title row, like the Invoice: BILL in the middle, number and date on the right */
  :is(#doc-bill, #pi-temp) .gb-title { position: relative; display: flex; align-items: center; justify-content: center; min-height: 40px; background: var(--gb-tint); border-bottom: var(--gb-bw, 1px) solid var(--gb-line); padding: 5px 12px; }
  :is(#doc-bill, #pi-temp) .gb-title h1 { margin: 0; font-size: 20px; font-weight: 800; letter-spacing: .3em; color: #1e293b; }
  :is(#doc-bill, #pi-temp) .gb-title h1 small { display: block; text-align: center; font-size: 10px; letter-spacing: .12em; color: var(--gb-muted); font-weight: bold; margin-top: 1px; }
  :is(#doc-bill, #pi-temp) .gb-title-meta { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); text-align: right; font-size: 12px; line-height: 1.45; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) .gb-title-meta span { color: var(--gb-muted); font-weight: 600; }
  /* continuation sheet (no title row): the first block's top line would double the frame's line */
  :is(#doc-bill, #pi-temp) .gb-frame > :first-child { border-top: 0; }
  /* The bill amount, where the eye looks first */
  :is(#doc-bill, #pi-temp) .gb-amount-box { margin-top: 7px; border: var(--gb-bw, 1px) solid var(--gb-line); border-radius: 6px; background: var(--gb-tint); padding: 5px 10px; display: flex; justify-content: space-between; align-items: baseline; gap: 10px; }
  :is(#doc-bill, #pi-temp) .gb-amount-box span { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) .gb-amount-box span small { display: block; font-size: 9.5px; font-weight: 600; letter-spacing: .02em; color: var(--gb-muted); text-transform: none; }
  :is(#doc-bill, #pi-temp) .gb-amount-box b { font-size: 17px; color: var(--gb-accent); white-space: nowrap; }

  :is(#doc-bill, #pi-temp) .gb-row { display: flex; border-bottom: var(--gb-bw, 1px) solid var(--gb-line); }
  :is(#doc-bill, #pi-temp) .gb-col { padding: 7px 12px; }
  :is(#doc-bill, #pi-temp) .gb-col + .gb-col { border-left: var(--gb-bw, 1px) solid var(--gb-line); }
  /* Section labels and client name exactly like the Invoice's */
  :is(#doc-bill, #pi-temp) .gb-lbl { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: var(--gb-navy); margin-bottom: 5px; padding-bottom: 3px; border-bottom: var(--gb-bw, 1px) dashed var(--gb-rule); }
  :is(#doc-bill, #pi-temp) .gb-client { font-size: 15px; font-weight: 800; color: var(--gb-accent); letter-spacing: .02em; }
  :is(#doc-bill, #pi-temp) .gb-kv { border-collapse: collapse; }
  :is(#doc-bill, #pi-temp) .gb-bank-stack .gb-kv td:first-child { width: 1%; white-space: nowrap; }
  :is(#doc-bill, #pi-temp) .gb-kv td { padding: 1.5px 0; vertical-align: top; border: 0; }
  :is(#doc-bill, #pi-temp) .gb-kv td:first-child { padding-right: 10px; white-space: nowrap; color: var(--gb-muted); font-weight: 600; }
  :is(#doc-bill, #pi-temp) .gb-kv td:first-child::after { content: " :"; }
  :is(#doc-bill, #pi-temp) .gb-kv td:last-child { font-weight: bold; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) .gb-mono { font-family: "Courier New", monospace; font-weight: bold; }
  :is(#doc-bill, #pi-temp) .gb-subref div + div { margin-top: 2px; }
  /* label in its own column, so a wrapped line starts under the first word, not under "Ref:" */
  :is(#doc-bill, #pi-temp) .gb-subref .gb-kv { display: flex; align-items: baseline; }
  :is(#doc-bill, #pi-temp) .gb-subref b.gb-k { flex: 0 0 auto; min-width: 38px; padding-right: 6px; }
  :is(#doc-bill, #pi-temp) .gb-subref .gb-kv-val { flex: 1 1 auto; min-width: 0; }
  :is(#doc-bill, #pi-temp) .gb-subref .gb-ref .gb-kv-val { text-align: justify; }
  :is(#doc-bill, #pi-temp) .gb-red { color: var(--gb-accent); font-weight: bold; }

  /* Items: the table fills the frame, so its column lines run down to the totals */
  :is(#doc-bill, #pi-temp) table.gb-items { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
  :is(#doc-bill, #pi-temp) table.gb-items th { background: var(--gb-head); color: var(--gb-ink); font-size: 12px; font-weight: bold; padding: 7px 10px; border: 0; border-bottom: var(--gb-bw, 1px) solid var(--gb-line); text-align: left; }
  :is(#doc-bill, #pi-temp) table.gb-items td { padding: 7px 10px; vertical-align: top; border: 0; }
  :is(#doc-bill, #pi-temp) table.gb-items :is(th, td) + :is(th, td) { border-left: var(--gb-bw, 1px) solid var(--gb-line); }
  :is(#doc-bill, #pi-temp) table.gb-items tbody tr + tr:not(.gb-fill) td { padding-top: 9px; }
  /* a line under every item, across all three columns */
  :is(#doc-bill, #pi-temp) table.gb-items tbody tr.gb-item + tr.gb-item td { border-top: var(--gb-bw, 1px) solid var(--gb-line); }
  :is(#doc-bill, #pi-temp) table.gb-items .gb-c-sl { width: 62px; text-align: center; white-space: nowrap; }
  :is(#doc-bill, #pi-temp) table.gb-items .gb-c-amt { width: 150px; text-align: center; white-space: nowrap; }
  /* Sl. No. and Amount sit in the middle of their cell, both ways */
  :is(#doc-bill, #pi-temp) table.gb-items :is(th, td):is(.gb-c-sl, .gb-c-amt) { text-align: center; vertical-align: middle; }
  :is(#doc-bill, #pi-temp) table.gb-items td.gb-c-amt { font-weight: bold; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) table.gb-items ul { margin: 0; padding-left: 16px; list-style: disc; color: #334155; }
  :is(#doc-bill, #pi-temp) table.gb-items li + li { margin-top: 2px; }

  /* Totals */
  :is(#doc-bill, #pi-temp) .gb-totals { display: flex; border-top: var(--gb-bw, 1px) solid var(--gb-line); }
  :is(#doc-bill, #pi-temp) .gb-words { flex: 1; padding: 7px 12px; border-right: var(--gb-bw, 1px) solid var(--gb-line); }
  :is(#doc-bill, #pi-temp) .gb-words-v { font-family: Georgia, "Times New Roman", serif; font-style: italic; font-weight: bold; font-size: 14px; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) table.gb-sum { width: 300px; border-collapse: separate; border-spacing: 0; font-size: 13px; table-layout: fixed; }
  :is(#doc-bill, #pi-temp) table.gb-sum td { padding: 5px 10px; border: 0; border-bottom: var(--gb-bw, 1px) solid var(--gb-line); }
  /* value column as wide as the items' Amount column, so its line continues straight down */
  :is(#doc-bill, #pi-temp) table.gb-sum td:last-child { text-align: right; font-weight: bold; white-space: nowrap; border-left: var(--gb-bw, 1px) solid var(--gb-line); width: 150px; }
  :is(#doc-bill, #pi-temp) table.gb-sum td:first-child { color: var(--gb-text); }
  :is(#doc-bill, #pi-temp) table.gb-sum tr:last-child td { border-bottom: 0; background: var(--gb-tint); font-size: 14.5px; font-weight: 800; color: var(--gb-ink); }
  /* totals centred, in line with the centred Sl. No. / Amount columns above */
  :is(#doc-bill, #pi-temp) table.gb-sum td, :is(#doc-bill, #pi-temp) table.gb-sum td:last-child { text-align: center; vertical-align: middle; }
  :is(#doc-bill, #pi-temp) table.gb-sum .gb-nogst td { font-size: 12px; color: var(--gb-muted); font-weight: normal; }

  /* Bank / payment and signature */
  :is(#doc-bill, #pi-temp) .gb-bottom { display: flex; border-top: var(--gb-bw, 1px) solid var(--gb-line); break-inside: avoid; page-break-inside: avoid; }
  :is(#doc-bill, #pi-temp) .gb-bank { flex: 1; padding: 8px 12px; border-right: var(--gb-bw, 1px) solid var(--gb-line); display: flex; flex-direction: column; justify-content: space-between; gap: 6px; }
  :is(#doc-bill, #pi-temp) .gb-staff { font-size: 12.5px; }
  :is(#doc-bill, #pi-temp) .gb-declare { font-size: 11px; color: var(--gb-text); line-height: 1.35; }
  :is(#doc-bill, #pi-temp) .gb-declare b { text-decoration: underline; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) .gb-sign { width: 300px; padding: 8px 12px; text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: space-between; }
  :is(#doc-bill, #pi-temp) .gb-sign-for { font-weight: bold; font-style: italic; font-size: 12.5px; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) .gb-sign-label { font-weight: bold; font-size: 13px; color: var(--gb-ink); }
  :is(#doc-bill, #pi-temp) .gb-sign .invoice-seal-slot,
  :is(#doc-bill, #pi-temp) .gb-sign .invoice-seal-slot .seal-empty-space { height: 146px !important; min-height: 146px !important; margin: 2px 0 !important; }
  :is(#doc-bill, #pi-temp) .gb-sign .invoice-seal-slot.has-caption,
  :is(#doc-bill, #pi-temp) .gb-sign .invoice-seal-slot.has-caption .seal-empty-space { height: 128px !important; min-height: 128px !important; }
  :is(#doc-bill, #pi-temp) .gb-sign img.invoice-seal-img { width: auto !important; max-width: 270px !important; max-height: 144px !important; margin: 0 auto; display: block; }
  :is(#doc-bill, #pi-temp) .gb-sign .invoice-seal-slot.has-caption img.invoice-seal-img { max-height: 108px !important; }
  :is(#doc-bill, #pi-temp) .gb-frame { margin-bottom: 8px; }

  /* Services line, as on the other documents' footer */
  :is(#doc-bill, #pi-temp) .gb-footer { margin-top: auto; padding-top: 5px; border-top: var(--gb-bw, 1px) solid var(--gb-red); text-align: center; font-size: 10px; letter-spacing: -0.15px; margin-left: -8px; margin-right: -8px; font-weight: bold; color: #334155; line-height: 1.6; white-space: nowrap; }

  @media print {
    :is(#doc-bill, #pi-temp) .gb-page { width: 100% !important; min-height: 288mm; padding: 8mm 12mm 2mm !important; margin: 0 !important; box-shadow: none !important; }
    :is(#doc-bill, #pi-temp) .gb-page + .gb-page { margin-top: 0 !important; break-before: page; page-break-before: always; }
    :is(#doc-bill, #pi-temp) table.gb-items tr { break-inside: avoid; page-break-inside: avoid; }
  }
</style>
<div class="gb-pages">
  <div class="gb-page">
    <header class="gb-letterhead">
      <img class="gb-logo" src="{{ asset('images/invoices/gtms_logo.png') }}" alt="GTMS Logo">
      <div class="gb-lh-text">
        <div class="gb-company">GEO TECHNICAL MINING SOLUTIONS</div>
        <div class="gb-accr">(A NABET Accredited &amp; ISO Certified)</div>
        <div class="gb-lh-line">No: 2/548/D, Thadangam, Thokkampatti (post), Dharmapuri-636705. Tamil Nadu.</div>
        <div class="gb-lh-line"><b>Mob:</b> +91 7010076633, +91 9790462882 &nbsp;<b>E-mail:</b> info.gtmsdpi@gmail.com, &nbsp;<b>Website:</b> www.gtmsind.com</div>
        @if(!empty($bill['gstin']) || !empty($bill['pan']))
          <div class="gb-lh-ids">@if(!empty($bill['gstin']))GSTIN: {{ $bill['gstin'] }}@endif @if(!empty($bill['gstin']) && !empty($bill['pan']))&nbsp;|&nbsp;@endif @if(!empty($bill['pan']))PAN: {{ $bill['pan'] }}@endif</div>
        @endif
      </div>
    </header>

    <div class="gb-frame">
      <div class="gb-title">
        <h1>BILL<small>{{ $billGst ? 'GST ' . $billPct($billGst['half_rate'] * 2) . '% INCLUDED' : 'NON-GST' }}</small></h1>
        <div class="gb-title-meta">
          @if(!empty($bill['bill_no']))<div><span>Bill No :</span> <b class="gb-mono">{{ $bill['bill_no'] }}</b></div>@endif
          <div><span>Date :</span> <b>{{ $bill['date'] ?? '' }}</b></div>
        </div>
      </div>

        <div class="gb-row gb-first-only">
          <div class="gb-col" style="flex: 1 1 55%;">
            <div class="gb-lbl">Bill To</div>
            <div class="gb-client">{{ $billName }}</div>
            @if(($bill['consignee_address'] ?? '') !== '')
              <div style="white-space: pre-line;">{{ $bill['consignee_address'] }}</div>
            @endif
            @foreach($billAddress as $line)
              <div>{{ $line }}{{ $loop->last && !str_ends_with($line, '.') ? '.' : '' }}</div>
            @endforeach
            @if(!empty($bill['consignee_gstin']))<div style="margin-top: 3px;">GSTIN : <b>{{ $bill['consignee_gstin'] }}</b></div>@endif
          </div>
          <div class="gb-col" style="flex: 1 1 45%;">
            <div class="gb-lbl">Work Details</div>
            <table class="gb-kv">
              <tr><td>Work Order via</td><td>{{ ($bill['work_order_via'] ?? '') ?: 'Telephonic Discussion' }}</td></tr>
              <tr><td>Contact Person</td><td>{{ ($bill['contact_person'] ?? '') ?: $billName }}</td></tr>
              <tr><td>Contact No</td><td>{{ ($bill['contact_no'] ?? '') ?: '-' }}</td></tr>
            </table>
            <div class="gb-amount-box"><span>Bill Amount<small>{{ $billGst ? 'Incl. SGST + CGST' : 'No GST' }}</small></span><b>₹ {{ inr($billTotal) }}</b></div>
          </div>
        </div>

        @if(!empty($bill['subject']) || $billMineral !== '' || !empty($billRefLines))
          <div class="gb-row gb-first-only">
            <div class="gb-col gb-subref" style="flex: 1;">
              @if(!empty($bill['subject']))<div class="gb-kv"><b class="gb-k">Sub:</b><span class="gb-kv-val"><b><i>{{ $bill['subject'] }}</i></b></span></div>@endif
              @if($billMineral !== '' || !empty($billRefLines))
                <div class="gb-ref gb-kv"><b class="gb-k">Ref:</b><span class="gb-kv-val">@if($billMineral !== '')<span class="gb-red">{{ $billMineral }}</span> @endif{{ implode(' ', $billRefLines) }}</span></div>
              @endif
            </div>
          </div>
        @endif

      <table class="gb-items">
        <thead>
          <tr>
            <th class="gb-c-sl">Sl. No.</th>
            <th>Description</th>
            <th class="gb-c-amt">Amount (Rs.)</th>
          </tr>
        </thead>
        <tbody>
          @foreach($billItems as $item)
            <tr class="gb-item">
              <td class="gb-c-sl">{{ $item['sl'] }}</td>
              <td>
                <ul>
                  @foreach($item['bullets'] as $bullet)
                    <li>{{ $bullet }}</li>
                  @endforeach
                </ul>
              </td>
              <td class="gb-c-amt">{{ inr((float) $item['amount']) }}</td>
            </tr>
          @endforeach
          @php $billFill = max(0, 4 - $billItems->count()) * 7; @endphp
          @if($billFill > 0)<tr class="gb-fill"><td style="height: {{ $billFill }}mm;"></td><td></td><td></td></tr>@endif
        </tbody>
      </table>

        <div class="gb-totals gb-tail">
          <div class="gb-words">
            <div class="gb-lbl">Amount in Words</div>
            <div class="gb-words-v">{{ $bill['words'] ?? '' }}</div>
          </div>
          <table class="gb-sum">
            @if($billGst)
              <tr><td>Taxable Value</td><td>{{ inr($billSubtotal) }}</td></tr>
              <tr><td>SGST @ {{ $billPct($billGst['half_rate']) }}%</td><td>{{ inr((float) $billGst['sgst']) }}</td></tr>
              <tr><td>CGST @ {{ $billPct($billGst['half_rate']) }}%</td><td>{{ inr((float) $billGst['cgst']) }}</td></tr>
            @else
              <tr><td>Total</td><td>{{ inr($billTotal) }}</td></tr>
            @endif
            <tr><td>Bill Amount</td><td>₹ {{ inr($billTotal) }}</td></tr>
          </table>
        </div>

        <div class="gb-bottom gb-tail">
          <div class="gb-bank">
            <div>
              <div class="gb-lbl">{{ $billIsCash ? 'Payment Mode' : 'Account Details' }}</div>
              @if($billIsCash)
                <table class="gb-kv"><tr><td>Payment Mode</td><td>Cash</td></tr></table>
              @elseif($billHasBank)
                {{-- dyn-bank-* classes: the Receipt page's bank switcher updates these cells;
                     'banks' (a combined invoice) lists every bank its receipts were paid to --}}
                <div class="gb-bank-stack" style="display: inline-grid; grid-template-columns: max-content; row-gap: 4px; max-width: 100%;">
                @foreach(!empty($bill['banks']) ? $bill['banks'] : [$billBank] as $billBank)
                <table class="gb-kv" style="width: 100%;">
                  @if(!empty($billBank['name']))<tr><td>Name</td><td class="dyn-bank-acc-name">{{ $billBank['name'] }}</td></tr>@endif
                  @if(!empty($billBank['number']))<tr><td>Account No.</td><td class="dyn-bank-acc-num gb-mono">{{ $billBank['number'] }}</td></tr>@endif
                  @if(!empty($billBank['branch']))<tr><td>Bank / Branch</td><td class="dyn-bank-branch-name">{{ $billBank['branch'] }}</td></tr>@endif
                  @if(!empty($billBank['ifsc']))<tr><td>IFSC Code</td><td class="dyn-bank-ifsc-code gb-mono" style="color: var(--gb-navy);">{{ $billBank['ifsc'] }}</td></tr>@endif
                </table>
                @endforeach
                </div>
              @else
                <div>-</div>
              @endif
            </div>
            <div>
              <div class="gb-staff">Reference Staff of GTMS – <b>{{ $bill['reference_staff'] ?? '' }}</b></div>
              <div class="gb-declare" style="margin-top: 5px;"><b>Declaration:</b> We declare that this bill shows the actual price of the services described and that all particulars are true and correct.{{ $billGst ? '' : ' GST is not charged on this bill.' }}</div>
            </div>
          </div>
          <div class="gb-sign">
            <div class="gb-sign-for">For GEO TECHNICAL MINING SOLUTIONS</div>
            <div class="invoice-seal-slot">
              @if(!empty($bill['seal_url']))
                <img src="{{ $bill['seal_url'] }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
                <div class="seal-empty-space" style="display: none;"></div>
              @else
                <img src="" alt="Authorized Signatory Seal" class="invoice-seal-img" style="display: none;">
                <div class="seal-empty-space"></div>
              @endif
            </div>
            <div class="gb-sign-label">{{ ($bill['signatory_label'] ?? '') ?: 'Authorized Signatory' }}</div>
          </div>
        </div>
    </div>

    <footer class="gb-footer">
      Exploration &amp; Geological Investigation&nbsp;•&nbsp;Ground Water Investigation&nbsp;•&nbsp;E.I.A, E.M.P &amp; E.C&nbsp;•&nbsp;Water &amp; Soil Analysis&nbsp;•&nbsp;Mining Plan, SOM, PMCP, FMCP, Drone<br>
      D.G.P.S, G.P.S &amp; Total Station Survey&nbsp;•&nbsp;Boundary Fixing &amp; Property Survey&nbsp;•&nbsp;Contour &amp; Topography Survey&nbsp;•&nbsp;Soil Stability Investigation
    </footer>
  </div>
</div>
<script>
/*
 * Splits the BILL into A4 sheets by measuring the real layout: each sheet takes as many items as
 * fit, the totals / signature follow straight after the last item (on the next sheet only when
 * they no longer fit), and every sheet after the first repeats only the letterhead, the title
 * row and the column headings. Runs again when the bill becomes visible (Receipt print tabs).
 */
(function () {
  if (window.gtmsPaginateBill) return;
  var MM = 96 / 25.4;
  var LIMIT_MM = 289; // natural sheet height that still prints on one A4 (screen padding included)

  function natural(page) {
    var old = page.style.minHeight;
    page.style.minHeight = '0';
    var h = page.scrollHeight;
    page.style.minHeight = old;
    return h;
  }
  function fits(page) { return natural(page) <= LIMIT_MM * MM; }
  function rows(page) { return Array.prototype.slice.call(page.querySelectorAll('tbody tr.gb-item')); }
  function tails(page) { return Array.prototype.slice.call(page.querySelectorAll('.gb-frame > .gb-tail')); }

  var MIN_ZOOM = 0.82; // smallest scale still read comfortably (about 18% over one sheet)
  function setZoom(page, z) {
    Array.prototype.forEach.call(page.children, function (el) { el.style.zoom = z === 1 ? '' : String(z); });
    // keep the grid lines a full 1px when scaled: a 0.9px line is dropped or drawn unevenly
    // by the print preview, so some cell borders went missing
    if (z === 1) page.style.removeProperty('--gb-bw'); else page.style.setProperty('--gb-bw', (1 / z).toFixed(3) + 'px');
  }
  function shrinkToFit(page) {
    var z = Math.floor(LIMIT_MM * MM / natural(page) * 1000) / 1000;
    if (z < MIN_ZOOM) return;
    // the text re-wraps a little wider when scaled, so step down until it fits
    for (; z >= MIN_ZOOM; z = Math.round((z - 0.01) * 1000) / 1000) {
      setZoom(page, z);
      if (fits(page)) return;
    }
    setZoom(page, 1);
  }

  // a continuation sheet: letterhead, column headings and footer only (no BILL title row again)
  function blankFrom(page) {
    var next = page.cloneNode(true);
    next.querySelectorAll('.gb-first-only, .gb-title, tbody tr, .gb-frame > .gb-tail').forEach(function (el) { el.remove(); });
    next.classList.add('gb-page-cont');
    return next;
  }

  function paginate(wrap) {
    var first = wrap.querySelector('.gb-page');
    if (!first || wrap.dataset.paged === '1' || !first.offsetParent) return;
    wrap.dataset.paged = '1';
    var fill = first.querySelector('tr.gb-fill');
    var cur = first;
    var guard = 0;
    if (!fits(first) && fill) { fill.remove(); fill = null; }
    // a bill only a little longer than one sheet (typically just the bank / seal block spilling
    // over) is scaled down a little to fit one sheet, like the Proforma, instead of carrying that
    // block alone onto a second sheet; longer bills flow over sheets below
    if (!fits(first)) shrinkToFit(first);
    while (!fits(cur) && guard++ < 200) {
      var next = blankFrom(first);
      var body = next.querySelector('tbody');
      cur.after(next);
      // fill each sheet as far as it goes, with no gap: first the signature block, then the
      // totals move on to the next sheet (each whole, never cut); items move only when even
      // the items alone do not fit
      var frame = next.querySelector('.gb-frame');
      var t = tails(cur);
      while (!fits(cur) && t.length) { frame.insertBefore(t.pop(), frame.querySelector('.gb-tail')); }
      while (!fits(cur) && rows(cur).length > 1) {
        var r = rows(cur);
        body.insertBefore(r[r.length - 1], body.firstChild);
      }
      cur = next;
    }
    var pages = wrap.querySelectorAll('.gb-page');
    pages.forEach(function (p, i) {
      // a sheet that only carries the totals / signature needs no empty items table
      var table = p.querySelector('table.gb-items');
      if (table && i > 0 && !rows(p).length) table.remove();
    });
  }

  window.gtmsPaginateBill = function () {
    document.querySelectorAll('.gb-pages').forEach(paginate);
  };
  var run = function () { setTimeout(window.gtmsPaginateBill, 0); };
  if (document.readyState === 'complete') run(); else window.addEventListener('load', run);
  if (document.fonts && document.fonts.ready) document.fonts.ready.then(run);
  window.addEventListener('beforeprint', window.gtmsPaginateBill);
  // a bill hidden at load (Receipt print tabs) is paged as soon as it gets a size
  if (window.ResizeObserver) {
    var ro = new ResizeObserver(function (entries) {
      entries.forEach(function (en) { if (en.contentRect.height > 0) { paginate(en.target); if (en.target.dataset.paged === '1') ro.unobserve(en.target); } });
    });
    var watch = function () { document.querySelectorAll('.gb-pages').forEach(function (w) { ro.observe(w); }); };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', watch); else watch();
  }
  // Receipt print: the bill tab may be hidden at load
  document.addEventListener('click', function (e) { if (e.target.closest('.doc-switch-btn')) setTimeout(run, 50); });
})();
</script>
