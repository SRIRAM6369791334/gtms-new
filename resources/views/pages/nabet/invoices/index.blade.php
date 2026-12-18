@extends('layouts.app')
@section('title', 'NABET Invoices Register | GTMS')

@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="/css/nabet-ui.css?v=5" rel="stylesheet">
@include('pages.nabet.partials.register-theme')
@endpush

@section('main_content')
<div class="content-body default-height nabet-register-shell">
  <div class="container-fluid">
    <div id="gtms-nabet-invoices" class="lz-page nabet-page nabet-register-page" style="max-width: 100%;">

      {{-- Executive Cockpit Header --}}
      <div class="nabet-cockpit-header flex-md-nowrap">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="nabet-brand-squircle"><i class="bi bi-receipt-cutoff"></i></div>
          <div class="min-w-0">
            <ul class="nabet-breadcrumb mb-1">
              <li><a href="{{ url('/dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
              <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
              <li><a href="{{ route('nabet.directory') }}">NABET Accreditation</a></li>
              <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
              <li class="fw-semibold text-dark">Invoices</li>
            </ul>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h4 class="fw-bold text-dark mb-0">NABET Standalone Invoices</h4>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size:0.68rem;">Isolated NABET Billing</span>
            </div>
            <div class="small text-muted mt-1">Manage Tax &amp; Proforma invoices exclusively for NABET accreditation applications (completely separate from GTMS Accounts).</div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <a href="{{ route('nabet.directory') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i>Applications
          </a>
          @can('nabet.invoice.edit')
            <button type="button" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetManageBanksModal">
              <i class="bi bi-bank2 me-1"></i>Bank Accounts
            </button>
          @endcan
          @can('nabet.invoice.create')
            <a href="{{ route('nabet.invoices.create') }}" class="btn btn-navy px-4 py-2">
              <i class="bi bi-plus-circle-fill me-1"></i>Create NABET Invoice
            </a>
          @endcan
        </div>
      </div>

      {{-- 4 KPI Cards --}}
      <div class="row mb-4 nabet-register-kpis">
        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#0F1E4D;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem;">Total Billed</span>
              <h4 class="fw-bold mb-0 mt-1 text-dark">₹ {{ inr($kpis['total_billed']) }}</h4>
              <span class="nabet-kpi-pill nabet-kpi-pill-navy">{{ $kpis['count'] }} Invoice{{ $kpis['count'] === 1 ? '' : 's' }}</span>
            </div>
            <div class="nabet-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-receipt"></i></div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#15803d;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem;">Total Collected</span>
              <h4 class="fw-bold mb-0 mt-1 text-success">₹ {{ inr($kpis['total_paid']) }}</h4>
              <span class="nabet-kpi-pill nabet-kpi-pill-green">{{ $kpis['paid_count'] }} Fully Paid</span>
            </div>
            <div class="nabet-kpi-icon bg-success-subtle text-success"><i class="bi bi-check-circle-fill"></i></div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#d97706;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem;">Balance Due</span>
              <h4 class="fw-bold mb-0 mt-1 text-warning">₹ {{ inr($kpis['total_balance']) }}</h4>
              <span class="nabet-kpi-pill nabet-kpi-pill-amber">{{ $kpis['unpaid_count'] }} Open / Partial</span>
            </div>
            <div class="nabet-kpi-icon bg-warning-subtle text-warning"><i class="bi bi-hourglass-split"></i></div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#6d28d9;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem;">Billing Isolation</span>
              <h4 class="fw-bold mb-0 mt-1" style="color:#6d28d9;">100%</h4>
              <span class="nabet-kpi-pill nabet-kpi-pill-purple">NABET Module Only</span>
            </div>
            <div class="nabet-kpi-icon" style="background:#f5f3ff; color:#6d28d9;"><i class="bi bi-shield-lock-fill"></i></div>
          </div>
        </div>
      </div>

      {{-- Register Table --}}
      <div class="nabet-register-card">
        <form method="GET" action="{{ route('nabet.invoices.index') }}" class="nabet-filter-bar" id="nabet_inv_filter_form">
          <input type="hidden" name="page" value="1">
          <input type="hidden" name="per_page" id="nabet_inv_per_page_hidden" value="{{ $perPage ?? 10 }}">
          <div class="row align-items-center nabet-filter-row">
            <div class="col-md-4">
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-dark"></i></span>
                <input type="text" name="q" class="form-control lz-input" value="{{ request('q') }}" placeholder="Search Invoice No, Title, Organization...">
              </div>
            </div>
            <div class="col-md-2">
              <select name="category" class="form-select" onchange="this.form.submit()">
                <option value="">All Categories</option>
                <option value="annual" {{ request('category') === 'annual' ? 'selected' : '' }}>Annual Invoice</option>
                <option value="training_program" {{ request('category') === 'training_program' ? 'selected' : '' }}>Training Program</option>
                <option value="other" {{ request('category') === 'other' ? 'selected' : '' }}>Other</option>
                <option value="standard" {{ request('category') === 'standard' ? 'selected' : '' }}>Application Billing</option>
              </select>
            </div>
            <div class="col-md-2">
              <select name="type" class="form-select" onchange="this.form.submit()">
                <option value="">All Types</option>
                <option value="tax_invoice" {{ request('type') === 'tax_invoice' ? 'selected' : '' }}>Tax Invoice</option>
                <option value="proforma_invoice" {{ request('type') === 'proforma_invoice' ? 'selected' : '' }}>Proforma</option>
              </select>
            </div>
            <div class="col-md-2">
              <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                <option value="partial" {{ request('status') === 'partial' ? 'selected' : '' }}>Partial</option>
                <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
              </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
              <button type="submit" class="btn btn-navy btn-sm flex-grow-1 py-2 fw-semibold"><i class="bi bi-funnel me-1"></i>Filter</button>
              <a href="{{ route('nabet.invoices.index') }}" class="btn btn-outline-secondary btn-sm py-2 px-3 fw-semibold"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
          </div>
        </form>
        <div class="table-responsive">
          <table class="table nabet-register-table mb-0">
            <thead>
              <tr>
                <th>Invoice No</th>
                <th>NABET Application</th>
                <th>Bill To Organization</th>
                <th>Type &amp; Date</th>
                <th class="text-end">Grand Total</th>
                <th class="text-end">Paid</th>
                <th class="text-end">Balance</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              @forelse($invoices as $inv)
                <tr>
                  <td>
                    <a href="{{ route('nabet.invoices.show', $inv->id) }}" class="fw-bold text-primary font-monospace text-decoration-none">{{ $inv->invoice_no }}</a>
                    @if($inv->invoice_category)
                      <div class="mt-1"><span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size:0.68rem;">{{ $inv->category_label }}</span></div>
                    @endif
                  </td>
                  <td>
                    @if($inv->application)
                      <a href="{{ route('nabet.show', $inv->application->id) }}" class="badge bg-light text-dark border font-monospace text-decoration-none">{{ $inv->application->application_no }}</a>
                      <div class="small text-muted mt-1">{{ $inv->application->category_code }}</div>
                    @else
                      <span class="badge bg-light text-dark border" style="font-size:0.7rem;">Standalone</span>
                    @endif
                  </td>
                  <td>
                    <div class="fw-bold text-dark">{{ $inv->bill_to_name }}</div>
                    @if($inv->invoice_title)
                      <div class="small text-primary" style="font-size:0.74rem;">{{ $inv->invoice_title }}</div>
                    @endif
                    @if($inv->bill_to_gstin)
                      <div class="small text-muted font-monospace" style="font-size:0.71rem;">GSTIN: {{ $inv->bill_to_gstin }}</div>
                    @endif
                  </td>
                  <td>
                    <span class="badge {{ $inv->invoice_type === 'proforma_invoice' ? 'bg-info-subtle text-info border-info-subtle' : 'bg-primary-subtle text-primary border-primary-subtle' }} border rounded-pill">
                      {{ $inv->invoice_category ? $inv->category_label : ($inv->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax Invoice') }}
                    </span>
                    @if($inv->documents->count() > 0)
                      <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill ms-1" style="font-size:0.68rem;">
                        <i class="bi bi-paperclip"></i> {{ $inv->documents->count() }}
                      </span>
                    @endif
                    <div class="small text-muted mt-1">{{ $inv->invoice_date?->format('d M Y') }}</div>
                  </td>
                  <td class="text-end fw-bold text-dark">₹ {{ inr((float)$inv->grand_total) }}</td>
                  <td class="text-end text-success fw-semibold">₹ {{ inr((float)$inv->paid_amount) }}</td>
                  <td class="text-end text-danger fw-semibold">₹ {{ inr((float)$inv->balance_due) }}</td>
                  <td>
                    @if($inv->status === 'paid')
                      <span class="nabet-nc-status nabet-nc-status-verified">Paid</span>
                    @elseif($inv->status === 'partial')
                      <span class="nabet-nc-status nabet-nc-status-reply">Partial</span>
                    @else
                      <span class="nabet-nc-status nabet-nc-status-open">Unpaid</span>
                    @endif
                  </td>
                  <td class="text-end">
                    <div class="table-action-group">
                      <a href="{{ route('nabet.invoices.show', $inv->id) }}" class="btn-action-icon btn-action-view" title="View Invoice"><i class="bi bi-eye"></i></a>
                      @can('nabet.invoice.edit')
                        <a href="{{ route('nabet.invoices.edit', $inv->id) }}" class="btn-action-icon" style="background:#eef2ff; border-color:#c7d2fe; color:#4338ca;" title="Edit Invoice"><i class="bi bi-pencil-square"></i></a>
                      @endcan
                      <!-- <a href="{{ route('nabet.invoices.print', $inv->id) }}" target="_blank" class="btn-action-icon" style="background:#f1f5f9; border-color:#cbd5e1; color:#334155;" title="Print Official A4 Invoice"><i class="bi bi-printer"></i></a> -->
                      @can('nabet.invoice.delete')
                        <button type="button" class="btn-action-icon btn-del-nabet-inv" data-id="{{ $inv->id }}" data-no="{{ $inv->invoice_no }}" style="background:#fef2f2; border-color:#fecaca; color:#dc2626;" title="Delete Invoice"><i class="bi bi-trash3"></i></button>
                      @endcan
                    </div>
                  </td>
                </tr>
              @empty
                <tr>
                  <td colspan="9" class="text-center py-5">
                    <div class="text-muted mb-2"><i class="bi bi-receipt fs-2 d-block mb-1"></i>No NABET invoices created yet.</div>
                    <a href="{{ route('nabet.invoices.create') }}" class="btn btn-sm btn-navy"><i class="bi bi-plus-circle me-1"></i>Create First NABET Invoice</a>
                  </td>
                </tr>
              @endforelse
            </tbody>
          </table>
        </div>

        {{-- Pagination Bar (Directory Parity) --}}
        <div class="nabet-register-footer border-top d-flex align-items-center justify-content-between flex-wrap gap-2 small text-dark">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span>
              @if($invoices->total() > 0)
                Showing {{ $invoices->firstItem() }}–{{ $invoices->lastItem() }} of {{ $invoices->total() }} NABET invoice{{ $invoices->total() === 1 ? '' : 's' }}
              @else
                Showing 0 NABET invoices
              @endif
            </span>
            <select class="form-select form-select-sm" id="nabet_inv_page_size" style="width:auto; font-size:0.76rem;">
              @foreach([5, 10, 25, 50] as $sz)
                <option value="{{ $sz }}" {{ (int)($perPage ?? 10) === $sz ? 'selected' : '' }}>{{ $sz }} / page</option>
              @endforeach
            </select>
          </div>
          <nav aria-label="NABET Invoices Pagination">
            <ul class="pagination pagination-sm mb-0">
              <li class="page-item {{ $invoices->onFirstPage() ? 'disabled' : '' }}">
                <a class="page-link" href="{{ $invoices->previousPageUrl() ?: '#' }}">&laquo;</a>
              </li>
              @php
                $curPage = $invoices->currentPage();
                $lastPage = max(1, $invoices->lastPage());
                $startPage = max(1, $curPage - 2);
                $endPage = min($lastPage, $curPage + 2);
              @endphp
              @if($startPage > 1)
                <li class="page-item"><a class="page-link" href="{{ $invoices->url(1) }}">1</a></li>
                @if($startPage > 2)<li class="page-item disabled"><span class="page-link">&hellip;</span></li>@endif
              @endif
              @for($p = $startPage; $p <= $endPage; $p++)
                <li class="page-item {{ $p === $curPage ? 'active' : '' }}">
                  <a class="page-link" href="{{ $invoices->url($p) }}">{{ $p }}</a>
                </li>
              @endfor
              @if($endPage < $lastPage)
                @if($endPage < $lastPage - 1)<li class="page-item disabled"><span class="page-link">&hellip;</span></li>@endif
                <li class="page-item"><a class="page-link" href="{{ $invoices->url($lastPage) }}">{{ $lastPage }}</a></li>
              @endif
              <li class="page-item {{ $invoices->hasMorePages() ? '' : 'disabled' }}">
                <a class="page-link" href="{{ $invoices->nextPageUrl() ?: '#' }}">&raquo;</a>
              </li>
            </ul>
          </nav>
        </div>
      </div>

    </div>
  </div>
</div>
@include('pages.nabet.invoices.partials.bank_modal')
@endsection

@push('scripts')
<script>
document.getElementById('nabet_inv_page_size')?.addEventListener('change', function () {
    const url = new URL(window.location.href);
    url.searchParams.set('per_page', this.value);
    url.searchParams.set('page', '1');
    window.location.href = url.toString();
});
document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-del-nabet-inv');
    if (!btn) return;
    const id = btn.dataset.id, no = btn.dataset.no;
    const runDel = () => {
        fetch(`{{ url('/nabet/invoices') }}/${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json' }
        }).then(r => r.json()).then(res => { if (res.status === 1) window.location.reload(); });
    };
    if (window.Swal) {
        window.Swal.fire({ icon: 'warning', title: `Delete ${no}?`, text: 'This will remove the standalone NABET invoice.', showCancelButton: true, customClass: { popup: 'nabet-register-confirm' }, confirmButtonColor: '#dc2626', confirmButtonText: 'Delete' })
            .then(r => { if (r.isConfirmed) runDel(); });
    } else if (confirm(`Delete ${no}?`)) runDel();
});
</script>
@endpush
