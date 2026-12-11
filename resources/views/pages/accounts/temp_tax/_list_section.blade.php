@php
    // Same temp records, two print formats: Tax Invoice (default) or Invoice (?type=taxbill)
    $asInvoice  = !empty($asInvoice);
    $printQuery = $asInvoice ? ['type' => 'taxbill'] : [];
    $docLabel   = $asInvoice ? 'Temp Invoice' : 'Temp Tax Invoice';
@endphp
<div class="card border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
    <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
        <div>
            <h5 class="mb-0 fw-bold text-dark">
                <i class="fas {{ $asInvoice ? 'fa-file-invoice' : 'fa-file-signature' }} text-primary me-2"></i>{{ $docLabel }}s (Standalone)
            </h5>
            <div class="small text-muted mt-0.5">
                {{ $asInvoice ? 'Invoice format (opens as Invoice) of the temp tax invoices' : 'Independent tax invoices' }} for any client — completely isolated from Payment Receipts, Ledger, Reports &amp; Tax Invoices.
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $tempTaxInvoices->count() }} Standalone Records</span>
            @can('temp_bill.create')
                <a href="{{ route('accounts.temp-tax.create') }}" class="btn btn-sm btn-navy">
                    <i class="fas fa-plus me-1"></i> Generate {{ $asInvoice ? 'Temp Invoice' : 'Temp TI' }}
                </a>
            @endcan
        </div>
    </div>

    <div class="table-responsive">
        <table class="table receipts-table align-middle mb-0 table-hover">
            <thead>
                <tr>
                    <th style="width: 16%;">{{ $asInvoice ? 'Temp Invoice #' : 'Temp TI #' }}</th>
                    <th style="width: 10%;">Date</th>
                    <th style="width: 24%;">Consignee / Client</th>
                    <th style="width: 24%;">Subject &amp; Reference</th>
                    <th style="width: 12%; text-align: right;">Grand Total (₹)</th>
                    <th style="width: 14%; text-align: center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tempTaxInvoices as $tpi)
                    <tr>
                        <td>
                            <a href="{{ route('accounts.temp-tax.print', [$tpi->id] + $printQuery) }}" target="_blank" class="fw-bold text-primary text-decoration-none">
                                {{ $tpi->invoice_no }}
                            </a>
                            <div>
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.66rem;">Standalone Temp</span>
                            </div>
                        </td>
                        <td>
                            <span class="text-dark fw-semibold">{{ $tpi->invoice_date ? $tpi->invoice_date->format('d M Y') : '-' }}</span>
                        </td>
                        <td>
                            <div class="fw-bold text-dark">{{ $tpi->consignee_name }}</div>
                            <div class="small text-muted">
                                {{ $tpi->contact_person ? $tpi->contact_person . ($tpi->contact_no ? ' • ' : '') : '' }}{{ $tpi->contact_no }}
                            </div>
                        </td>
                        <td>
                            <div class="small fw-semibold text-dark text-truncate" style="max-width: 240px;" title="{{ $tpi->subject }}">
                                {{ $tpi->subject ?: ($asInvoice ? 'Invoice' : 'Tax Invoice') }}
                            </div>
                            @if($tpi->reference_mineral || $tpi->reference_details)
                                <div class="small text-muted text-truncate" style="max-width: 240px;" title="{{ trim($tpi->reference_mineral . ' ' . $tpi->reference_details) }}">
                                    {{ trim($tpi->reference_mineral . ' ' . $tpi->reference_details) }}
                                </div>
                            @endif
                        </td>
                        <td class="text-end financial-number">
                            <div class="fw-bold text-primary fs-6">₹ {{ inr((float) $tpi->grand_total) }}</div>
                            <div class="small text-muted" style="font-size: 0.7rem;">
                                GST {{ rtrim(rtrim(inr((float) $tpi->gst_rate), '0'), '.') }}%
                            </div>
                        </td>
                        <td class="text-center">
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="{{ route('accounts.temp-tax.print', [$tpi->id] + $printQuery) }}" target="_blank" class="btn btn-outline-primary" title="Print {{ $docLabel }}">
                                    <i class="fas fa-print"></i>
                                </a>
                                @can('temp_bill.edit')
                                    <a href="{{ route('accounts.temp-tax.edit', $tpi->id) }}" class="btn btn-outline-warning" title="Edit {{ $docLabel }}">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                @endcan
                                @can('temp_bill.delete')
                                    <form method="POST" action="{{ route('accounts.temp-tax.destroy', $tpi->id) }}" class="d-inline" onsubmit="return confirm('Remove {{ $docLabel }} {{ $tpi->invoice_no }}? This removes the temporary record (both its Tax Invoice and Invoice).');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" style="border-top-left-radius: 0; border-bottom-left-radius: 0;" title="Remove {{ $docLabel }}">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <div class="text-muted mb-2"><i class="fas fa-file-alt fa-2x opacity-50"></i></div>
                            <div class="fw-bold text-dark">No {{ $docLabel }}s Created Yet</div>
                            <div class="small text-muted mb-3">Create a standalone Tax Invoice for any client (even unregistered clients) without affecting payments or ledgers.</div>
                            @can('temp_bill.create')
                                <a href="{{ route('accounts.temp-tax.create') }}" class="btn btn-sm btn-navy">
                                    <i class="fas fa-plus me-1"></i> Generate First Temp TI
                                </a>
                            @endcan
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
