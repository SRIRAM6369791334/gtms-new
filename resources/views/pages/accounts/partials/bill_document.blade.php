{{--
  "BILL" (no GST) in the Proforma layout, as in Bills.pdf. Shared by the Temp Bill print
  (temp_bill/print, inside <body id="pi-temp">) and the Receipt print ?type=bill (inside
  #doc-bill), so it uses the Proforma classes and their styles there (pi-*, proforma_print_sizes).
  Needs $bill = [
    'date', 'gstin', 'pan',
    'consignee_lines'  => [name, address lines...]   (printed red, each ends with "," and the last with "."),
    'work_order_via', 'contact_person', 'contact_no', 'consignee_gstin' (optional),
    'subject', 'ref_mineral', 'ref_lines' => [...],
    'items'            => [['sl' => 1, 'bullets' => [...], 'amount' => 25000.0], ...],
    'total', 'words'   (e.g. "Fifty Thousand Rupees Only"),
    'reference_staff', 'signatory_label', 'seal_url',
    'bank'             => ['mode' => 'cash'] or ['name', 'number', 'branch', 'ifsc'] (optional: Account Details),
  ]
--}}
@php
  $billItems = collect($bill['items'] ?? []);
  $billChunks = $billItems->count() <= 4 ? collect([$billItems]) : $billItems->chunk(4);
  $billLines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $bill['consignee_lines'] ?? []), fn ($l) => $l !== ''));
  $billRefLines = array_values(array_filter(array_map(fn ($l) => trim((string) $l), $bill['ref_lines'] ?? []), fn ($l) => $l !== ''));
  $billMineral = trim((string) ($bill['ref_mineral'] ?? ''));
@endphp
{{-- The id prefix beats the pages' own "#doc-proforma/#doc-bill ..." and "#pi-temp ..." rules --}}
<style>
  :is(#doc-bill, #pi-temp) .pi-bill-doc .pi-invoice-meta-table { align-self: flex-start; }
  :is(#doc-bill, #pi-temp) .pi-bill-doc .pi-invoice-meta-table td.lbl { font-weight: normal; width: 80px; }
  :is(#doc-bill, #pi-temp) .pi-bill-doc .pi-invoice-meta-table td { font-size: 16px; padding: 1px 4px; }
  :is(#doc-bill, #pi-temp) .pi-bill-doc .pi-total-row.pi-bill-total td { font-weight: bold; }
  :is(#doc-bill, #pi-temp) .pi-bill-doc .pi-total-row.pi-bill-total td.lbl { text-align: right; }
  :is(#doc-bill, #pi-temp) .pi-bill-doc .pi-ref-staff { font-weight: normal; }
</style>
@foreach($billChunks as $pageIndex => $chunkItems)
  @php $isFirst = ($pageIndex === 0); $isLast = ($pageIndex === $billChunks->count() - 1); @endphp
  <div class="pi-page pi-bill-doc {{ $isFirst ? 'pi-page-first' : '' }}">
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
        <h1 class="pi-doc-title">BILL</h1>

        <div class="pi-top-meta-grid">
          <div class="pi-consignee-box">
            <div class="pi-consignee-title">Consignee Name:</div>
            @foreach($billLines as $i => $line)
              <div class="pi-text-red">{{ rtrim($line, ',.') }}{{ $loop->last ? '.' : ',' }}</div>
            @endforeach
          </div>
          <table class="pi-invoice-meta-table">
            <tr>
              <td class="lbl">Date</td>
              <td>: {{ $bill['date'] ?? '' }}</td>
            </tr>
            @if(!empty($bill['gstin']))
            <tr>
              <td class="lbl">GSTIN</td>
              <td>: {{ $bill['gstin'] }}</td>
            </tr>
            @endif
            @if(!empty($bill['pan']))
            <tr>
              <td class="lbl">PAN</td>
              <td>: {{ $bill['pan'] }}</td>
            </tr>
            @endif
          </table>
        </div>

        <table class="pi-data-table pi-contact-table" style="width: 100%; margin-bottom: 8px;">
          <tbody>
            <tr>
              <td style="width: 50%; font-weight: bold;">Work Order via</td>
              <td style="width: 50%; font-weight: bold;">{{ ($bill['work_order_via'] ?? '') ?: 'Telephonic Discussion' }}</td>
            </tr>
            <tr>
              <td>Contact Person &amp; Designation</td>
              <td class="pi-text-red">{{ ($bill['contact_person'] ?? '') ?: ($billLines[0] ?? '-') }}</td>
            </tr>
            <tr>
              <td>Contact No</td>
              <td class="pi-text-red">{{ ($bill['contact_no'] ?? '') ?: '-' }}</td>
            </tr>
            @if(!empty($bill['consignee_gstin']))
            <tr>
              <td>GST No</td>
              <td class="pi-text-red">{{ $bill['consignee_gstin'] }}</td>
            </tr>
            @endif
          </tbody>
        </table>

        @if(!empty($bill['subject']) || $billMineral !== '' || !empty($billRefLines))
        <table class="pi-sub-ref-table">
          @if(!empty($bill['subject']))
          <tr class="pi-sub-line">
            <td class="lbl" style="padding-bottom: 4px;">Sub:</td>
            <td class="val" style="padding-bottom: 4px; font-weight: bold;">{{ $bill['subject'] }}</td>
          </tr>
          @endif
          @if($billMineral !== '' || !empty($billRefLines))
          <tr class="pi-ref-line">
            <td class="lbl">Ref:</td>
            <td class="val">
              <div style="margin-bottom: 2px;">{{ $billMineral }}{{ ($billMineral !== '' && !empty($billRefLines)) ? ' ' : '' }}{{ $billRefLines[0] ?? '' }}</div>
              @foreach(array_slice($billRefLines, 1) as $rLine)
                <div style="margin-bottom: 2px;">{{ $rLine }}</div>
              @endforeach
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
            <td class="pi-col-sl" style="vertical-align: middle; font-weight: normal;">{{ $item['sl'] }}</td>
            <td class="pi-col-desc">
              <ul class="pi-item-list">
                @foreach($item['bullets'] as $bullet)
                  <li>{{ $bullet }}</li>
                @endforeach
              </ul>
            </td>
            <td class="pi-col-amount" style="font-weight: normal;">{{ number_format((float) $item['amount'], 2) }}</td>
          </tr>
          @endforeach

          @if($isLast)
            <tr class="pi-total-row pi-bill-total">
              <td colspan="2" class="lbl">TOTAL ({{ $bill['words'] ?? '' }})</td>
              <td class="val">{{ number_format((float) ($bill['total'] ?? 0), 2) }}</td>
            </tr>
          @endif
        </tbody>
      </table>

      @if($isLast)
      {{-- Own row: in print the free space of a one-page bill goes above it (see proforma_print_sizes) --}}
      </td></tr><tr class="pi-sig-row"><td>
        <div class="pi-signature-area">
          <div class="pi-sign-left">
            <div class="pi-ref-staff">Reference Staff of GTMS – {{ $bill['reference_staff'] ?? '' }}</div>
            @if(($bill['bank']['mode'] ?? null) === 'cash')
              <div class="pi-accounts-section">
                <div class="pi-accounts-title">Payment Mode:</div>
                <table class="pi-bank-table">
                  <tbody>
                    <tr><td class="b-lbl">Payment Mode</td><td style="font-weight: bold;">Cash</td></tr>
                  </tbody>
                </table>
              </div>
            @elseif(!empty($bill['bank']) && (($bill['bank']['name'] ?? '') . ($bill['bank']['number'] ?? '') . ($bill['bank']['branch'] ?? '') . ($bill['bank']['ifsc'] ?? '')) !== '')
              {{-- dyn-bank-* classes: the Receipt page's bank switcher updates these cells --}}
              <div class="pi-accounts-section">
                <div class="pi-accounts-title">Account Details:</div>
                <table class="pi-bank-table">
                  <tbody>
                    @if(!empty($bill['bank']['name']))
                      <tr><td class="b-lbl">Name</td><td class="dyn-bank-acc-name">{{ $bill['bank']['name'] }}</td></tr>
                    @endif
                    @if(!empty($bill['bank']['number']))
                      <tr><td class="b-lbl">Account No.</td><td class="dyn-bank-acc-num" style="font-family: monospace; font-weight: bold;">{{ $bill['bank']['number'] }}</td></tr>
                    @endif
                    @if(!empty($bill['bank']['branch']))
                      <tr><td class="b-lbl">Bank / Branch</td><td class="dyn-bank-branch-name">{{ $bill['bank']['branch'] }}</td></tr>
                    @endif
                    @if(!empty($bill['bank']['ifsc']))
                      <tr><td class="b-lbl">IFSC Code</td><td class="dyn-bank-ifsc-code" style="font-family: monospace; font-weight: bold; color: #1E3A8A;">{{ $bill['bank']['ifsc'] }}</td></tr>
                    @endif
                  </tbody>
                </table>
              </div>
            @endif
          </div>
          <div class="pi-sign-box">
            <div class="sign-title" style="font-weight: normal;">{{ ($bill['signatory_label'] ?? '') ?: 'Authorized Signatory' }}</div>
            <div class="invoice-seal-slot">
              @if(!empty($bill['seal_url']))
                <img src="{{ $bill['seal_url'] }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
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
