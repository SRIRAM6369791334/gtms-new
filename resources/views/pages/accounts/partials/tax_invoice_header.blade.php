{{--
  Tax Invoice header, shared by the Receipt Tax Invoice (receipts/print, type=tax)
  and the Temp Tax Invoice (temp_tax/print) so both print the same layout.

  $part = 'logo'    -> logo + "TAX INVOICE" row (temp tax repeats it on every printed page)
  $part = 'details' -> company / invoice meta rows + client rows

  $tih = [
    'invoiceNo', 'invoiceDate' (already formatted), 'gstin', 'pan',
    'clientName', 'addressLines' (array), 'clientGstin',
    'authLines' (array), 'particulars', 'referenceLines' (array),
  ]
  Styles: partials/tax_invoice_header_styles (include inside the page <style>).
--}}
@if(($part ?? 'details') === 'logo')
  <table class="ti-invoice-grid ti-header-table tih-logo-table">
    <colgroup>
      <col style="width: 50%;">
      <col style="width: 50%;">
    </colgroup>
    <tbody>
      <tr>
        <td class="tih-logo-cell">
          <img src="{{ asset('images/invoices/gtms_logo.png') }}" alt="GTMS Logo">
        </td>
        <td class="tih-title-cell">
          <div class="tih-title">TAX INVOICE</div>
        </td>
      </tr>
    </tbody>
  </table>
@else
  {{-- Company details (left) beside invoice meta (right), one line per row --}}
  <table class="ti-invoice-grid ti-client-table tih-company-table">
    <colgroup>
      <col style="width: 50%;">
      <col style="width: 17%;">
      <col style="width: 33%;">
    </colgroup>
    <tbody>
      <tr>
        <td class="tih-strong">GEO TECHNICAL MINING SOLUTIONS</td>
        <td class="tih-lbl">Invoice No.:</td>
        <td class="tih-strong">{{ $tih['invoiceNo'] }}</td>
      </tr>
      <tr>
        <td class="tih-strong">(ISO 9001: 2015 Certified Company)</td>
        <td class="tih-lbl">Invoice Date:</td>
        <td class="tih-strong">{{ $tih['invoiceDate'] }}</td>
      </tr>
      <tr>
        <td>No: 2/548/D,</td>
        <td class="tih-lbl">GSTIN:</td>
        <td>{{ $tih['gstin'] ?: '33AAQFG5164R1ZN' }}</td>
      </tr>
      <tr>
        <td>Thadangam, Thokkampatti (post),</td>
        <td class="tih-lbl">PAN:</td>
        <td>{{ $tih['pan'] ?: 'AAQFG5164R' }}</td>
      </tr>
      <tr>
        <td>Dharmapuri-636705.</td>
        <td class="tih-lbl">Web:</td>
        <td>www.gtmsind.com</td>
      </tr>
      <tr>
        <td>Ph: +91 9443937841, 7010076633.</td>
        <td class="tih-lbl tih-span-to-end" rowspan="2">Ofc Ph.:</td>
        <td>04342-232777</td>
      </tr>
      <tr>
        <td>E-mail: info.gtmsdpi@gmail.com.</td>
        <td>04342-292377</td>
      </tr>
    </tbody>
  </table>

  {{-- Client rows --}}
  <table class="ti-invoice-grid ti-client-table tih-client-table">
    <colgroup>
      <col style="width: 23%;">
      <col style="width: 77%;">
    </colgroup>
    <tbody>
      <tr>
        <td class="tih-lbl">CLIENT NAME</td>
        <td class="tih-client-name">{{ $tih['clientName'] }}</td>
      </tr>
      <tr>
        <td class="tih-lbl">CLIENT ADDRESS</td>
        <td class="tih-italic">
          @forelse($tih['addressLines'] as $line)
            {{ $line }}@if(!$loop->last)<br>@endif
          @empty
            -
          @endforelse
        </td>
      </tr>
      <tr>
        <td class="tih-lbl">GSTIN</td>
        <td class="tih-strong tih-italic">{{ $tih['clientGstin'] ?: 'Unregistered / Exempt' }}</td>
      </tr>
      <tr>
        <td class="tih-lbl">WORK AUTHORIZED BY</td>
        <td class="tih-italic">
          @forelse($tih['authLines'] as $line)
            {{ $line }}@if(!$loop->last)<br>@endif
          @empty
            -
          @endforelse
        </td>
      </tr>
      <tr>
        <td class="tih-lbl">PARTICULARS</td>
        <td class="tih-strong tih-italic">{{ $tih['particulars'] ?: '-' }}</td>
      </tr>
      <tr>
        <td class="tih-lbl">REFERENCE</td>
        <td class="tih-italic tih-justify">
          @forelse($tih['referenceLines'] as $line)
            {{ $line }}@if(!$loop->last)<br>@endif
          @empty
            -
          @endforelse
        </td>
      </tr>
    </tbody>
  </table>
@endif
