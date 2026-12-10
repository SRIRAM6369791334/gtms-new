{{--
  The 4 documents of one receipt as direct links: Proforma Invoice, Tax Invoice, Invoice, Bill
  (accounts/receipts/{id}/print?type=...). data-rgp-skip: they open straight away, without the
  group print popup. Vars: $receipt, $docActive (the list's own type, highlighted).
--}}
@once
<style>
  .rdl-links { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 6px; justify-content: center; }
  .rdl-link { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border: 1px solid #cbd5e1; border-radius: 999px; font-size: 0.7rem; font-weight: 600; color: #334155; background: #fff; text-decoration: none; white-space: nowrap; line-height: 1.5; }
  .rdl-link:hover { border-color: #1e3a8a; color: #1e3a8a; background: #eff6ff; }
  .rdl-link.is-active { border-color: #1e3a8a; background: #1e3a8a; color: #fff; }
  .rdl-link i { font-size: 0.65rem; }
  .account-mobile-card-actions .rdl-links { width: 100%; justify-content: flex-start; }
</style>
@endonce
<div class="rdl-links">
  @foreach(['proforma' => ['PI', 'Proforma Invoice', 'fa-file-alt'], 'tax' => ['TI', 'Tax Invoice', 'fa-receipt'], 'taxbill' => ['Invoice', 'Invoice', 'fa-file-invoice-dollar'], 'bill' => ['Bill', 'Bill', 'fa-file-invoice']] as $docType => [$docShort, $docName, $docIcon])
    <a href="{{ route('accounts.receipts.print', ['receipt' => $receipt->id, 'type' => $docType]) }}" target="_blank" rel="noopener"
       class="rdl-link {{ ($docActive ?? null) === $docType ? 'is-active' : '' }}" data-rgp-skip
       title="Print {{ $docName }} of {{ $receipt->receipt_number }}"><i class="fas {{ $docIcon }}"></i>{{ $docShort }}</a>
  @endforeach
</div>
