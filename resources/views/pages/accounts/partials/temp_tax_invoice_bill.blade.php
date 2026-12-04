{{--
  Temp Tax Invoice printed in the "Invoice" layout (#doc-taxbill): the same layout as the
  Receipt print ?type=taxbill (styles: partials/taxbill_styles), filled from the Temp Tax
  Invoice and its items. Used by temp_tax/print.blade.php.
  Needs: $tempTax (with items), $activeType ('tax' | 'taxbill'), $sealImageUrl.
--}}
@php
  $tbItems = $tempTax->items;
  $tbSub = (float) $tempTax->subtotal;
  $tbGstRate = (float) ($tempTax->gst_rate ?? 0);
  $tbRateLbl = rtrim(rtrim(number_format($tbGstRate / 2, 2), '0'), '.');
  $tbGst = round((float) $tempTax->gst_amount, 2);
  $tbSgst = round($tbGst / 2, 2);
  $tbCgst = round($tbGst - $tbSgst, 2);
  $tbFillerRows = max(0, 4 - $tbItems->count());
  $tbWords = \App\Models\Quotation::formatRupeesOnly(
      $tempTax->amount_in_words ?: \App\Models\Quotation::convertToIndianCurrencyWords((float) $tempTax->grand_total)
  );

  $tbSplit = fn ($text) => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) $text) ?: []), fn ($l) => $l !== ''));
  $tbAddress = implode(', ', array_map(fn ($l) => rtrim($l, ','), $tbSplit($tempTax->consignee_address)));
  $tbDistrict = trim((string) $tempTax->consignee_district);
  $tbState = trim((string) $tempTax->consignee_state) ?: 'Tamil Nadu';
  if ($tbAddress === '') {
      $tbAddress = trim(implode(', ', array_filter([$tbDistrict ? $tbDistrict . ' District' : '', $tbState])));
  }
  $tbClientGstin = strtoupper(trim((string) $tempTax->consignee_gstin));
  // A GSTIN carries the PAN (characters 3-12) and the state code (first 2 digits)
  $tbHasGstin = (bool) preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $tbClientGstin);
  $tbClientPan = $tbHasGstin ? substr($tbClientGstin, 2, 10) : 'N/A';
  $tbStateCode = $tbHasGstin ? substr($tbClientGstin, 0, 2) : '33';
  $tbPlace = $tbDistrict !== '' ? $tbDistrict . ' District' : $tbState;
  $tbAuthLines = $tbSplit($tempTax->work_authorized_by);
  if (empty($tbAuthLines)) {
      $tbAuthLines = ['Dr.S.Karuppannan, Managing Partner,', 'Geo Technical Mining Solutions.'];
  }
  $tbReference = trim(trim((string) $tempTax->reference_mineral) . ' ' . implode(' ', $tbSplit($tempTax->reference_details)));
  $tbHasBank = $tempTax->bank_account_name || $tempTax->bank_account_number || $tempTax->bank_name_branch || $tempTax->bank_ifsc_code;
@endphp

<div id="doc-taxbill" class="doc-format-container {{ $activeType === 'taxbill' ? 'active-doc' : '' }}">
  <div class="tb-page">
    <div class="tb-frame">

      {{-- Title strip --}}
      <div class="tb-title-row">
        <div class="tb-title">INVOICE</div>
        <div class="tb-title-meta">
          <div><span>Invoice No :</span> <strong>{{ $tempTax->invoice_no }}</strong></div>
          <div><span>Date :</span> <strong>{{ $tempTax->invoice_date?->format('d.m.Y') }}</strong></div>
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
            <div><strong>GSTIN:</strong> {{ $tempTax->gstin ?: '33AAQFG5164R1ZN' }} &nbsp;|&nbsp; <strong>PAN:</strong> {{ $tempTax->pan ?: 'AAQFG5164R' }}</div>
            <div><strong>Mob:</strong> +91 7010076633, +91 9790462882</div>
            <div><strong>E-mail:</strong> info.gtmsdpi@gmail.com, &nbsp;<strong>Website:</strong> www.gtmsind.com</div>
          </div>
        </div>
      </header>

      {{-- Party & Reference Details (2-Column Grid) --}}
      <div class="tb-party-grid">
        <div class="tb-party-col-left">
          <div class="tb-party-section-title">Details of Recipient (Billed To):</div>
          <div class="tb-party-name">{{ strtoupper((string) $tempTax->consignee_name) }}</div>
          <div class="tb-party-line">
            <strong>Address:</strong> {{ $tbAddress }}
          </div>
          <div class="tb-party-line">
            <strong>GSTIN:</strong> {{ $tbClientGstin ?: 'Unregistered / Exempt' }} &nbsp;|&nbsp; <strong>PAN:</strong> {{ $tbClientPan }}
          </div>
          <div class="tb-party-line">
            <strong>State:</strong> {{ $tbState }} &nbsp;|&nbsp; <strong>State Code:</strong> {{ $tbStateCode }} &nbsp;|&nbsp; <strong>Place of Supply:</strong> {{ $tbPlace }} ({{ $tbStateCode }})
          </div>
          @if($tempTax->contact_person || $tempTax->contact_no)
            <div class="tb-party-line">
              <strong>Contact Person:</strong> {{ $tempTax->contact_person }} {{ $tempTax->contact_no ? '· Mob: ' . $tempTax->contact_no : '' }}
            </div>
          @endif
        </div>

        <div class="tb-party-col-right">
          <div class="tb-party-section-title">Order &amp; Reference Details:</div>
          <div class="tb-party-line">
            <strong>Work Authorized By:</strong><br>
            @foreach($tbAuthLines as $line){{ $line }}@if(!$loop->last)<br>@endif @endforeach
          </div>
          @if($tempTax->subject)
            <div class="tb-party-line" style="margin-top: 4px;">
              <strong>Particulars:</strong> <em>{{ $tempTax->subject }}</em>
            </div>
          @endif
          @if($tbReference !== '')
            <div class="tb-party-line" style="margin-top: 4px;">
              <strong>Reference:</strong> <em>{{ $tbReference }}</em>
            </div>
          @endif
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
                @if(count($item->bullets) > 0)
                  <ul class="tb-item-bullets">
                    @foreach($item->bullets as $bullet)
                      <li>{{ $bullet }}</li>
                    @endforeach
                  </ul>
                @endif
              </td>
              @php $tbQty = (float) ($item->qty ?? 1) > 0 ? (float) $item->qty : 1.0; @endphp
              <td class="tb-c-hsn">{{ $item->sac_code ?: '998349' }}</td>
              <td class="tb-c-qty">{{ rtrim(rtrim(number_format($tbQty, 2, '.', ''), '0'), '.') }}</td>
              <td class="tb-c-rate">{{ number_format((float) $item->amount / $tbQty, 2) }}</td>
              <td class="tb-c-amt">{{ number_format((float) $item->amount, 2) }}</td>
            </tr>
          @endforeach
          @for($i = 0; $i < $tbFillerRows; $i++)
            <tr class="tb-filler"><td></td><td></td><td></td><td></td><td></td></tr>
          @endfor
        </tbody>
      </table>

      {{-- Remittance + totals --}}
      <div class="tb-bottom">
        <div class="tb-terms">
          @if($tbHasBank)
            <div class="tb-terms-title">Official Remittance Bank Details</div>
            <table class="tb-bank">
              <tr><td>A/c Name</td><td><strong>{{ $tempTax->bank_account_name ?: '-' }}</strong></td></tr>
              <tr><td>A/c No.</td><td class="tb-mono"><strong>{{ $tempTax->bank_account_number ?: '-' }}</strong></td></tr>
              <tr><td>Bank / Branch</td><td>{{ $tempTax->bank_name_branch ?: '-' }}</td></tr>
              <tr><td>IFSC</td><td class="tb-mono" style="color: #1e3a8a;"><strong>{{ $tempTax->bank_ifsc_code ?: '-' }}</strong></td></tr>
            </table>
          @else
            <div class="tb-terms-title">Payment Details</div>
            <table class="tb-bank">
              <tr><td>Payment Mode</td><td><strong>Cash</strong></td></tr>
            </table>
          @endif
        </div>
        <table class="tb-totals">
          <tr><td>Total (Taxable Value)</td><td>{{ number_format($tbSub, 2) }}</td></tr>
          <tr><td>Add : CGST @ {{ $tbRateLbl }}%</td><td>{{ number_format($tbCgst, 2) }}</td></tr>
          <tr><td>Add : SGST @ {{ $tbRateLbl }}%</td><td>{{ number_format($tbSgst, 2) }}</td></tr>
          <tr class="tb-grand"><td>Grand Total</td><td>₹ {{ number_format((float) $tempTax->grand_total, 2) }}</td></tr>
        </table>
      </div>

      <div class="tb-words"><span>Total Amount (INR - In Words) :</span> <strong style="font-family: Georgia, 'Times New Roman', Times, serif; font-style: italic;"><em>{{ $tbWords }}</em></strong></div>

      <div class="tb-sign-row">
        <div class="tb-sign-terms">
          <div class="tb-sign-terms-title">Declaration:</div>
          <div>We declare that this invoice shows the actual price of the services described and that all particulars are true and correct.</div>
          <div style="margin-top: 35px; font-weight: 700; color: #475569;">Customer / Authorized Representative Signature</div>
        </div>
        <div class="tb-sign-box">
          <div class="tb-sign-for">For GEO TECHNICAL MINING SOLUTIONS</div>
          <div class="invoice-seal-slot tb-seal">
            @if(!empty($sealImageUrl))
              <img src="{{ $sealImageUrl }}" alt="Authorized Signatory Seal" class="invoice-seal-img">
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
