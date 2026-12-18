@extends('layouts.app')
@section('title', 'NABET Invoice ' . $invoice->invoice_no . ' • GTMS')

@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="/css/nabet-ui.css?v=5" rel="stylesheet">
<style>
    /* GTMS Accounts Swiss Modernism 2.0 Bento Parity (Standalone NABET) */
    .ninv-bento {
        background: var(--lz-surface, #FFFFFF);
        border-radius: 14px;
        border: 1px solid var(--lz-border, #E2E8F0);
        box-shadow: 0 2px 10px -2px rgba(15, 23, 42, 0.05);
        transition: box-shadow 0.2s ease;
    }
    .ninv-bento:hover { box-shadow: 0 6px 18px -3px rgba(15, 23, 42, 0.08); }
    .ninv-accent-navy    { border-top: 3px solid #0F1E4D; }
    .ninv-accent-emerald { border-top: 3px solid #059669; }
    .ninv-accent-amber   { border-top: 3px solid #D97706; }
    .ninv-accent-blue    { border-top: 3px solid #2563EB; }

    .ninv-meta-label {
        font-size: 0.71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #475569;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 5px;
    }
    .ninv-meta-val {
        font-size: 0.94rem;
        font-weight: 600;
        color: #0F172A;
        line-height: 1.45;
    }
    body[data-theme-version="dark"] .ninv-meta-label { color: #94a3b8; }
    body[data-theme-version="dark"] .ninv-meta-val { color: #f8fafc; }

    .ninv-voucher-badge {
        font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        font-size: 0.88rem;
        font-weight: 700;
        color: #0F1E4D;
        background: #EFF6FF;
        border: 1px solid #BFDBFE;
        border-radius: 7px;
        padding: 4px 10px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .ninv-sac-pill {
        font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
        font-size: 0.78rem;
        font-weight: 700;
        color: #0F172A;
        background: #F1F5F9;
        border: 1px solid #CBD5E1;
        border-radius: 5px;
        padding: 2px 8px;
        display: inline-block;
    }
    .ninv-iter-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #F1F5F9;
        color: #475569;
        font-weight: 700;
        font-size: 0.75rem;
        border: 1px solid #CBD5E1;
    }
    .ninv-table thead th {
        background: #F8FAFC;
        color: #1E293B;
        font-weight: 700;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        border-bottom: 2px solid #CBD5E1;
        padding: 12px 16px;
        white-space: nowrap;
    }
    .ninv-table tbody td {
        padding: 14px 16px;
        vertical-align: middle;
        font-size: 0.88rem;
        border-bottom: 1px solid #E2E8F0;
    }
    .ninv-endorsement {
        background: linear-gradient(135deg, #F0F7FF 0%, #FFFFFF 100%);
        border: 1px solid #BFDBFE;
        border-left: 4px solid #1E3A8A;
        border-radius: 10px;
        padding: 16px 20px;
    }
    body[data-theme-version="dark"] .ninv-endorsement {
        background: rgba(30, 58, 138, 0.16);
        border-color: rgba(59, 130, 246, 0.35);
    }
    .ninv-summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 9px 0;
        border-bottom: 1px dashed #E2E8F0;
        font-size: 0.88rem;
    }
    .ninv-summary-row:last-child { border-bottom: none; }
</style>
@endpush

@section('main_content')
@include('layouts.partials.workspace_theme')
@php
  $isProforma = $invoice->invoice_type === 'proforma_invoice';
  $docTypeLabel = $invoice->invoice_category ? $invoice->category_label : ($isProforma ? 'Proforma Invoice' : 'Tax Invoice');
@endphp

<div class="content-body gtms-workspace default-height">
  <div class="container-fluid">
    <div id="gtms-nabet-invoice-show" class="lz-page nabet-page" style="max-width: 1220px;">

      {{-- 1. EXECUTIVE COCKPIT HEADER (Accounts Quotation Show Parity) --}}
      <div class="nabet-cockpit-header flex-md-nowrap">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="nabet-brand-squircle"><i class="bi bi-receipt-cutoff"></i></div>
          <div class="min-w-0">
            <ul class="nabet-breadcrumb mb-1">
              <li><a href="{{ url('/dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
              <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
              <li><a href="{{ route('nabet.directory') }}">NABET Accreditation</a></li>
              <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
              <li><a href="{{ route('nabet.invoices.index') }}">Invoices</a></li>
              <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
              <li class="fw-semibold text-dark">{{ $invoice->invoice_no }}</li>
            </ul>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h4 class="fw-bold text-dark mb-0">{{ $docTypeLabel }}</h4>
              <span class="ninv-voucher-badge"><i class="bi bi-hash"></i>{{ $invoice->invoice_no }}</span>
              @if($invoice->status === 'paid')
                <span class="nabet-nc-status nabet-nc-status-verified"><i class="bi bi-check-circle-fill"></i> Paid</span>
              @elseif($invoice->status === 'partial')
                <span class="nabet-nc-status nabet-nc-status-reply"><i class="bi bi-pie-chart-fill"></i> Partial Payment</span>
              @else
                <span class="nabet-nc-status nabet-nc-status-open"><i class="bi bi-clock-history"></i> Unpaid</span>
              @endif
            </div>
            <div class="small text-muted mt-1">Standalone NABET Billing &bull; Issued {{ $invoice->invoice_date?->format('d M Y') }} @if($invoice->due_date) &bull; Due {{ $invoice->due_date->format('d M Y') }} @endif</div>
          </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">
          <a href="{{ route('nabet.invoices.index') }}" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i>All Invoices
          </a>
          @if($invoice->application)
            <a href="{{ route('nabet.show', $invoice->application->id) }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold">
              <i class="bi bi-journal-bookmark me-1"></i>Dossier
            </a>
          @endif
          @if($invoice->status !== 'paid')
            <button type="button" class="btn btn-success btn-sm px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetRecordPayModal">
              <i class="bi bi-cash-coin me-1"></i>Record Payment
            </button>
          @endif
          @can('nabet.invoice.edit')
            <a href="{{ route('nabet.invoices.edit', $invoice->id) }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold">
              <i class="bi bi-pencil-square me-1"></i>Edit Invoice
            </a>
          @endcan
          <!-- <button type="button" class="btn btn-outline-dark btn-sm px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetSealModal">
            <i class="bi bi-patch-check me-1"></i>Seal &amp; Sign
          </button>
          <a href="{{ route('nabet.invoices.print', $invoice->id) }}" target="_blank" class="btn btn-navy btn-sm px-4 py-2">
            <i class="bi bi-printer-fill me-1"></i>Print Official A4
          </a> -->
        </div>
      </div>

      {{-- 2. 4-BENTO FINANCIAL KPI STRIP --}}
      <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
          <div class="ninv-bento ninv-accent-navy p-3 h-100">
            <div class="ninv-meta-label"><i class="bi bi-receipt text-primary"></i> Grand Total</div>
            <div class="fs-4 fw-bold text-dark mt-1">₹ {{ inr((float)$invoice->grand_total) }}</div>
            <div class="small text-muted mt-1">Subtotal ₹ {{ inr((float)$invoice->subtotal) }} + {{ $invoice->gst_rate }}% GST</div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="ninv-bento ninv-accent-emerald p-3 h-100">
            <div class="ninv-meta-label"><i class="bi bi-check-circle-fill text-success"></i> Amount Collected</div>
            <div class="fs-4 fw-bold text-success mt-1">₹ {{ inr((float)$invoice->paid_amount) }}</div>
            <div class="small text-muted mt-1">{{ $invoice->payment_mode ?: 'Awaiting settlement' }}</div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="ninv-bento ninv-accent-amber p-3 h-100">
            <div class="ninv-meta-label"><i class="bi bi-hourglass-split text-warning"></i> Balance Due</div>
            <div class="fs-4 fw-bold {{ $invoice->balance_due > 0 ? 'text-danger' : 'text-success' }} mt-1">₹ {{ inr((float)$invoice->balance_due) }}</div>
            <div class="small text-muted mt-1">{{ $invoice->due_date ? 'Due ' . $invoice->due_date->format('d M Y') : 'Immediate settlement' }}</div>
          </div>
        </div>
        <div class="col-sm-6 col-lg-3">
          <div class="ninv-bento ninv-accent-blue p-3 h-100">
            <div class="ninv-meta-label"><i class="bi bi-award-fill text-primary"></i> NABET Application</div>
            <div class="fs-6 fw-bold font-monospace text-primary mt-2">
              @if($invoice->application)
                <a href="{{ route('nabet.show', $invoice->application->id) }}" class="text-decoration-none">{{ $invoice->application->application_no }}</a>
              @else
                —
              @endif
            </div>
            <div class="small text-muted mt-1 text-truncate">{{ $invoice->application?->category_name ?: 'Standalone NABET' }}</div>
          </div>
        </div>
      </div>

      {{-- 3. 2-COLUMN CLIENT & INVOICE METADATA BENTO CARDS --}}
      <div class="row g-3 mb-4">
        <div class="col-lg-7">
          <div class="ninv-bento p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-building text-primary me-2"></i>Client / Bill-To Organization</h6>
              @if($invoice->bill_to_gstin)
                <span class="ninv-sac-pill">GSTIN: {{ $invoice->bill_to_gstin }}</span>
              @endif
            </div>
            <div class="row g-3">
              <div class="col-12">
                <div class="ninv-meta-label">Organization Name</div>
                <div class="ninv-meta-val">{{ $invoice->bill_to_name }}</div>
              </div>
              <div class="col-12">
                <div class="ninv-meta-label">Billing Address</div>
                <div class="small text-dark">{{ $invoice->bill_to_address ?: 'Not specified' }}</div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="ninv-bento p-4 h-100">
            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-file-earmark-text text-primary me-2"></i>Invoice &amp; Tax Particulars</h6>
              <span class="badge bg-light text-dark border">{{ $invoice->is_interstate ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' }}</span>
            </div>
            <div class="row g-3 small">
              <div class="col-6">
                <div class="ninv-meta-label">Invoice Date</div>
                <div class="fw-bold text-dark">{{ $invoice->invoice_date?->format('d M Y') }}</div>
              </div>
              <div class="col-6">
                <div class="ninv-meta-label">Due Date</div>
                <div class="fw-bold text-dark">{{ $invoice->due_date ? $invoice->due_date->format('d M Y') : '—' }}</div>
              </div>
              <div class="col-6">
                <div class="ninv-meta-label">Payment Mode</div>
                <div class="fw-bold text-dark">{{ $invoice->payment_mode ?: '—' }}</div>
              </div>
              <div class="col-6">
                <div class="ninv-meta-label">Transaction / UTR Ref</div>
                <div class="fw-bold font-monospace text-dark">{{ $invoice->transaction_ref ?: '—' }}</div>
              </div>
              @if($invoice->transaction_date)
                <div class="col-6">
                  <div class="ninv-meta-label">Transaction Date</div>
                  <div class="fw-bold text-dark">{{ $invoice->transaction_date->format('d M Y') }}</div>
                </div>
              @endif
              @if($invoice->invoice_title)
                <div class="col-6">
                  <div class="ninv-meta-label">Invoice Subject</div>
                  <div class="fw-bold text-dark">{{ $invoice->invoice_title }}</div>
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>

      {{-- 4. LINE ITEMS BENTO TABLE --}}
      <div class="ninv-bento overflow-hidden mb-4">
        <div class="px-4 py-3 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-list-ul text-primary me-2"></i>Itemized Services &amp; Statutory Fees</h6>
          <span class="badge bg-light text-dark border">{{ $invoice->items->count() }} Line Item{{ $invoice->items->count() === 1 ? '' : 's' }}</span>
        </div>
        <div class="table-responsive">
          <table class="table ninv-table mb-0">
            <thead>
              <tr>
                <th style="width:54px;">#</th>
                <th>Service / Accreditation Description</th>
                <th style="width:120px;">SAC Code</th>
                <th class="text-end" style="width:90px;">Qty</th>
                <th class="text-end" style="width:140px;">Rate (₹)</th>
                <th class="text-end" style="width:150px;">Amount (₹)</th>
              </tr>
            </thead>
            <tbody>
              @foreach($invoice->items as $i => $item)
                <tr>
                  <td><span class="ninv-iter-pill">{{ $i + 1 }}</span></td>
                  <td class="fw-semibold text-dark">{{ $item->description }}</td>
                  <td><span class="ninv-sac-pill">{{ $item->sac_code ?: '998349' }}</span></td>
                  <td class="text-end">{{ number_format((float)$item->quantity, 2) }}</td>
                  <td class="text-end">{{ inr((float)$item->unit_price) }}</td>
                  <td class="text-end fw-bold text-dark">₹ {{ inr((float)$item->line_total) }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>

      {{-- 4B. ATTACHED INVOICE DOCUMENTS --}}
      @if($invoice->documents->count() > 0)
        <div class="ninv-bento overflow-hidden mb-4">
          <div class="px-4 py-3 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-paperclip text-primary me-2"></i>Attached Invoice Documents</h6>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $invoice->documents->count() }} File{{ $invoice->documents->count() === 1 ? '' : 's' }}</span>
          </div>
          <div class="p-3 d-flex flex-column gap-2">
            @foreach($invoice->documents as $doc)
              @php
                $dBytes = (int) ($doc->file_size ?? 0);
                $dSize = $dBytes >= 1048576 ? round($dBytes / 1048576, 1) . ' MB' : max(1, (int) round($dBytes / 1024)) . ' KB';
              @endphp
              <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-2 rounded-3 border bg-white">
                <div class="d-flex align-items-center gap-2 min-w-0">
                  <div class="p-2 rounded-2 bg-primary-subtle text-primary"><i class="bi bi-file-earmark-check-fill"></i></div>
                  <div class="min-w-0">
                    <div class="fw-bold text-dark small text-truncate">{{ $doc->document_title }}</div>
                    <div class="small text-muted" style="font-size:0.74rem;">{{ $doc->file_name }} &bull; {{ $dSize }} &bull; {{ $doc->created_at?->format('d M Y, h:i A') }}</div>
                  </div>
                </div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <a href="{{ route('nabet.invoices.documents.download', $doc->id) }}?inline=1" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info py-1 px-2" title="View Document"><i class="bi bi-eye"></i> View</a>
                  <a href="{{ route('nabet.invoices.documents.download', $doc->id) }}" class="btn btn-sm btn-outline-primary py-1 px-2" title="Download Document"><i class="bi bi-download"></i></a>
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif

      {{-- 4C. PAYMENT TRANSACTION RECORDS --}}
      <div class="ninv-bento overflow-hidden mb-4">
        <div class="px-4 py-3 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
          <h6 class="fw-bold text-dark mb-0"><i class="bi bi-cash-coin text-success me-2"></i>Payment Transaction Records</h6>
          <div class="d-flex align-items-center gap-2">
            <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $invoice->paymentRecords->count() }} Record{{ $invoice->paymentRecords->count() === 1 ? '' : 's' }}</span>
            @can('nabet.invoice.edit')
              <a href="{{ route('nabet.invoices.edit', $invoice->id) }}?step=3" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold">
                <i class="bi bi-plus-circle me-1"></i>Add / Manage Payments
              </a>
            @endcan
          </div>
        </div>
        @if($invoice->paymentRecords->count() > 0)
          <div class="table-responsive">
            <table class="table ninv-table mb-0">
              <thead>
                <tr>
                  <th style="width:54px;">#</th>
                  <th>Date</th>
                  <th>Payment Mode</th>
                  <th>Status</th>
                  <th>UTR / Reference</th>
                  <th>Remarks</th>
                  <th class="text-end">Applicable (₹)</th>
                  <th class="text-end">Amount Paid (₹)</th>
                </tr>
              </thead>
              <tbody>
                @foreach($invoice->paymentRecords as $prIdx => $pr)
                  @php $prSt = strtolower($pr->payment_status ?: 'pending'); @endphp
                  <tr>
                    <td><span class="ninv-iter-pill">{{ $prIdx + 1 }}</span></td>
                    <td>{{ $pr->transaction_date ? $pr->transaction_date->format('d M Y') : '—' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $pr->payment_mode ?: '—' }}</span></td>
                    <td><span class="badge {{ $prSt === 'paid' ? 'bg-success-subtle text-success' : ($prSt === 'partial' ? 'bg-info-subtle text-primary' : 'bg-warning-subtle text-warning') }} border">{{ strtoupper($prSt) }}</span></td>
                    <td class="font-monospace">{{ $pr->transaction_ref ?: '—' }}</td>
                    <td class="text-muted">{{ $pr->remarks ?: '—' }}</td>
                    <td class="text-end fw-semibold">{{ $pr->applicable_amount !== null ? '₹ ' . inr((float)$pr->applicable_amount) : '—' }}</td>
                    <td class="text-end fw-bold text-success">₹ {{ inr((float)$pr->amount) }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="p-3 text-center text-muted small">No individual payment transaction records recorded yet.</div>
        @endif
      </div>

      {{-- 5. AMOUNT IN WORDS ENDORSEMENT + FINANCIAL SUMMARY LEDGER --}}
      <div class="row g-4">
        <div class="col-lg-7">
          <div class="ninv-endorsement mb-3">
            <div class="ninv-meta-label text-primary"><i class="bi bi-patch-check-fill"></i> Total Amount Chargeable (In Words)</div>
            <div class="fw-bold fst-italic text-dark" style="font-size:1.02rem;">{{ $amountInWords }}</div>
          </div>

          <div class="ninv-bento p-4 mb-3">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
              <h6 class="fw-bold text-dark mb-0"><i class="bi bi-bank2 text-primary me-2"></i>Remittance Bank Account</h6>
              <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-3 fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#nabetManageBanksModal" title="Edit or delete bank accounts"><i class="bi bi-sliders me-1"></i>Manage / Delete</button>
                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3 fw-semibold text-nowrap" data-bs-toggle="modal" data-bs-target="#nabetAddBankModal"><i class="bi bi-plus-circle me-1"></i>Add Bank</button>
              </div>
            </div>
            <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-2 mb-2">
              <select id="show_bank_select" class="form-select flex-grow-1">
                <option value="">— No Bank Account Selected —</option>
                @foreach($bankAccounts as $acc)
                  <option value="{{ $acc->id }}" {{ $invoice->nabet_bank_account_id == $acc->id ? 'selected' : '' }}>
                    {{ $acc->bank_name }} — A/C {{ $acc->account_number }} ({{ $acc->ifsc_code }})
                  </option>
                @endforeach
              </select>
              <button type="button" class="btn btn-navy px-4 flex-shrink-0" style="height:40px;" id="btn_assign_show_bank">Save</button>
            </div>
            @if($invoice->bankAccount)
              <div class="small p-2 rounded-2 bg-light border">
                <strong>{{ $invoice->bankAccount->bank_name }}</strong> &bull; {{ $invoice->bankAccount->account_name }}<br>
                <span class="font-monospace">A/C: {{ $invoice->bankAccount->account_number }} | IFSC: {{ $invoice->bankAccount->ifsc_code }}</span>
                @if($invoice->bankAccount->branch_name) &bull; Branch: {{ $invoice->bankAccount->branch_name }} @endif
              </div>
            @endif
          </div>

          <div class="ninv-bento p-4">
            <h6 class="fw-bold text-dark mb-2"><i class="bi bi-card-text text-primary me-2"></i>Terms, Remarks &amp; Seal Mode</h6>
            <div class="small text-muted mb-2">
              {{ $invoice->notes ?: 'All payments are payable to Geo Technical Mining Solutions towards NABET Accreditation Consultancy Services.' }}
            </div>
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 pt-2 border-top small">
              <span><strong>Seal &amp; Signature Mode:</strong>
                @if($invoice->seal_mode === 'uploaded' && $invoice->seal_image_path)
                  <span class="badge bg-success-subtle text-success border">Uploaded Digital Seal</span>
                @else
                  <span class="badge bg-light text-dark border">Blank Space (Manual Stamp)</span>
                @endif
                @if($invoice->seal_caption)
                  <span class="d-block mt-1"><strong>Line Below Seal:</strong> {{ $invoice->seal_caption }}</span>
                @endif
              </span>
              <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3 text-nowrap" data-bs-toggle="modal" data-bs-target="#nabetSealModal">Configure Seal</button>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="ninv-bento ninv-accent-navy p-4">
            <h6 class="fw-bold text-dark mb-3 pb-2 border-bottom"><i class="bi bi-calculator text-primary me-2"></i>Tax &amp; Settlement Breakdown</h6>
            <div class="ninv-summary-row">
              <span class="text-muted">Taxable Subtotal</span>
              <strong class="text-dark">₹ {{ inr((float)$invoice->subtotal) }}</strong>
            </div>
            @if($invoice->is_interstate)
              <div class="ninv-summary-row">
                <span class="text-muted">IGST ({{ $invoice->gst_rate }}%)</span>
                <strong class="text-dark">₹ {{ inr((float)$invoice->igst_amount) }}</strong>
              </div>
            @else
              <div class="ninv-summary-row">
                <span class="text-muted">CGST ({{ $invoice->gst_rate / 2 }}%)</span>
                <strong class="text-dark">₹ {{ inr((float)$invoice->cgst_amount) }}</strong>
              </div>
              <div class="ninv-summary-row">
                <span class="text-muted">SGST ({{ $invoice->gst_rate / 2 }}%)</span>
                <strong class="text-dark">₹ {{ inr((float)$invoice->sgst_amount) }}</strong>
              </div>
            @endif
            <div class="ninv-summary-row pt-3">
              <span class="fw-bold text-dark fs-6">Grand Total</span>
              <strong class="text-primary fs-5">₹ {{ inr((float)$invoice->grand_total) }}</strong>
            </div>
            <div class="ninv-summary-row text-success">
              <span>Amount Paid</span>
              <strong>₹ {{ inr((float)$invoice->paid_amount) }}</strong>
            </div>
            <div class="ninv-summary-row {{ $invoice->balance_due > 0 ? 'text-danger' : 'text-success' }} fw-bold">
              <span>Balance Due</span>
              <span>₹ {{ inr((float)$invoice->balance_due) }}</span>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

{{-- Record Payment Modal --}}
<div class="modal fade" id="nabetRecordPayModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <h5 class="modal-title fw-bold text-white mb-0">Record Payment — {{ $invoice->invoice_no }}</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="nabet_record_pay_form">
        <div class="modal-body p-4">
          <div class="alert alert-danger py-2 px-3 small d-none" id="rec_pay_err"></div>
          <div class="mb-3">
            <label class="lz-label">Payment Amount (₹) <span class="text-danger">*</span></label>
            <input type="number" step="0.01" min="0.01" max="{{ $invoice->balance_due }}" id="rec_pay_amt" class="form-control lz-input" value="{{ $invoice->balance_due }}" required>
            <div class="small text-muted mt-1">Maximum collectible balance: <strong>₹ {{ inr((float)$invoice->balance_due) }}</strong></div>
          </div>
          <div class="mb-3">
            <label class="lz-label">Payment Mode <span class="text-danger">*</span></label>
            <select id="rec_pay_mode" class="form-select" required>
              <option value="Online Portal / NEFT / RTGS">Online Portal / NEFT / RTGS</option>
              <option value="UPI / Corporate Transfer">UPI / Corporate Transfer</option>
              <option value="Cheque / DD">Cheque / DD</option>
            </select>
          </div>
          <div class="mb-0">
            <label class="lz-label">Transaction / UTR Reference</label>
            <input type="text" id="rec_pay_ref" maxlength="120" class="form-control lz-input font-monospace" placeholder="UTR / Receipt Number">
          </div>
        </div>
        <div class="modal-footer bg-light border-top">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-success btn-sm px-4 fw-semibold">Save Payment</button>
        </div>
      </form>
    </div>
  </div>
</div>
{{-- Seal & Signature Upload Modal (Accounts Parity) --}}
<div class="modal fade" id="nabetSealModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <h5 class="modal-title fw-bold text-white mb-0"><i class="bi bi-patch-check-fill me-2"></i>Invoice Seal &amp; Signature</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="nabet_seal_form">
        <div class="modal-body p-4">
          <div class="alert alert-danger py-2 px-3 small d-none" id="nabet_seal_err"></div>
          <div class="mb-3">
            <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-light mb-2" style="cursor:pointer;">
              <input type="radio" name="seal_mode" value="blank" class="form-check-input mt-1" {{ $invoice->seal_mode !== 'uploaded' ? 'checked' : '' }}>
              <div class="small"><strong class="text-dark">Blank Space Mode (Manual Rubber Stamp &amp; Sign)</strong><div class="text-muted">Leaves clean white space above Authorized Signatory on A4 print.</div></div>
            </label>
            <label class="d-flex align-items-start gap-2 p-3 rounded-3 border bg-light" style="cursor:pointer;">
              <input type="radio" name="seal_mode" value="uploaded" class="form-check-input mt-1" {{ $invoice->seal_mode === 'uploaded' ? 'checked' : '' }}>
              <div class="small"><strong class="text-dark">Uploaded Digital Seal &amp; Signature</strong><div class="text-muted">Prints your uploaded PNG/JPG seal &amp; signature image directly on the A4 invoice.</div></div>
            </label>
          </div>

          <div class="mb-3">
            <label class="lz-label">Upload Seal / Signature Image (PNG, JPG, WEBP — Max 5MB)</label>
            <input type="file" id="nabet_seal_file" class="form-control lz-input" accept=".png,.jpg,.jpeg,.webp">
          </div>

          <div class="mb-3">
            <label class="lz-label" for="nabet_seal_caption">Line Below Seal <span class="text-muted fw-normal">(optional, e.g. Authorized by GTMS)</span></label>
            <input type="text" id="nabet_seal_caption" class="form-control lz-input" maxlength="120" value="{{ $invoice->seal_caption }}" placeholder="e.g. Authorized by GTMS">
            <div class="invalid-feedback" id="nabet_seal_caption_err"></div>
          </div>

          @if($invoice->seal_image_path)
            <div class="p-3 rounded-3 border text-center bg-light">
              <div class="small text-muted mb-2">Current Uploaded Seal &amp; Signature:</div>
              <img src="{{ asset($invoice->seal_image_path) }}" alt="Uploaded Seal" style="max-height:90px; max-width:220px; object-fit:contain;">
              <div class="mt-2">
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2" id="btn_remove_nabet_seal"><i class="bi bi-trash3 me-1"></i>Remove Seal</button>
              </div>
            </div>
          @endif
        </div>
        <div class="modal-footer bg-light border-top">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-navy btn-sm px-4">Save Seal Settings</button>
        </div>
      </form>
    </div>
  </div>
</div>

@include('pages.nabet.invoices.partials.bank_modal')
@endsection

@push('scripts')
<script>
const ninvCsrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

document.getElementById('btn_assign_show_bank')?.addEventListener('click', function() {
    fetch(@json(route('nabet.invoices.bank-account.assign', $invoice->id)), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': ninvCsrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ nabet_bank_account_id: document.getElementById('show_bank_select').value || null })
    }).then(r => r.json()).then(res => { if (res.status === 1) window.location.reload(); });
});

window.addEventListener('nabet:banks-updated', function(ev) {
    const pref = ev.detail?.preferredId;
    if (!pref) { window.location.reload(); return; }
    fetch(@json(route('nabet.invoices.bank-account.assign', $invoice->id)), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': ninvCsrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ nabet_bank_account_id: pref })
    }).then(() => window.location.reload());
});

document.getElementById('nabet_seal_form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const err = document.getElementById('nabet_seal_err');
    err.classList.add('d-none');
    const fd = new FormData();
    const mode = document.querySelector('#nabet_seal_form input[name="seal_mode"]:checked')?.value || 'blank';
    const f = document.getElementById('nabet_seal_file')?.files?.[0];
    const hasExistingSeal = @json((bool)$invoice->seal_image_path);

    if (f) {
        const ext = (f.name.split('.').pop() || '').toLowerCase();
        if (!['png', 'jpg', 'jpeg', 'webp'].includes(ext)) {
            err.textContent = 'Unsupported seal image format. Allowed: PNG, JPG, JPEG, WEBP.';
            err.classList.remove('d-none');
            return;
        }
        if (f.size > 5 * 1024 * 1024) {
            err.textContent = 'Seal image file size must not exceed 5 MB.';
            err.classList.remove('d-none');
            return;
        }
        fd.append('seal_image', f);
    } else if (mode === 'uploaded' && !hasExistingSeal) {
        err.textContent = 'Please choose a Seal & Signature image file before selecting Uploaded mode.';
        err.classList.remove('d-none');
        return;
    }

    const capInput = document.getElementById('nabet_seal_caption');
    const capErr = document.getElementById('nabet_seal_caption_err');
    const caption = (capInput?.value || '').replace(/\s+/g, ' ').trim();
    capInput?.classList.remove('is-invalid');
    if (caption.length > 120) {
        capErr.textContent = 'Line below seal must be 120 characters or less.';
        capInput.classList.add('is-invalid');
        return;
    }
    fd.append('seal_caption', caption);

    fd.append('seal_mode', mode);
    fetch(@json(route('nabet.invoices.seal.upload', $invoice->id)), {
        method: 'POST',
        headers: { 'X-CSRF-TOKEN': ninvCsrf, 'Accept': 'application/json' },
        body: fd
    }).then(r => r.json()).then(res => {
        if (res.status === 1) window.location.reload();
        else if (res.errors && res.errors.seal_caption) {
            capErr.textContent = res.errors.seal_caption[0];
            capInput.classList.add('is-invalid');
        } else {
            const firstErr = res.errors ? Object.values(res.errors)[0]?.[0] : null;
            err.textContent = firstErr || res.message || 'Could not update seal.';
            err.classList.remove('d-none');
        }
    });
});

document.getElementById('btn_remove_nabet_seal')?.addEventListener('click', function() {
    fetch(@json(route('nabet.invoices.seal.remove', $invoice->id)), {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': ninvCsrf, 'Accept': 'application/json' }
    }).then(r => r.json()).then(res => { if (res.status === 1) window.location.reload(); });
});

document.getElementById('nabet_record_pay_form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const err = document.getElementById('rec_pay_err');
    err.classList.add('d-none');
    const maxBal = {{ (float) $invoice->balance_due }};
    const amt = parseFloat(document.getElementById('rec_pay_amt').value);
    const mode = document.getElementById('rec_pay_mode').value;

    if (isNaN(amt) || amt < 0.01) {
        err.textContent = 'Please enter a valid payment amount (minimum ₹0.01).';
        err.classList.remove('d-none');
        return;
    }
    if (amt > maxBal + 0.01) {
        err.textContent = `Payment amount cannot exceed current balance due (₹${maxBal.toFixed(2)}).`;
        err.classList.remove('d-none');
        return;
    }
    if (!mode) {
        err.textContent = 'Please select a Payment Mode.';
        err.classList.remove('d-none');
        return;
    }

    fetch(@json(route('nabet.invoices.payment', $invoice->id)), {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': ninvCsrf,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            amount: amt,
            payment_mode: mode,
            transaction_ref: document.getElementById('rec_pay_ref').value.trim()
        })
    }).then(r => r.json()).then(res => {
        if (res.status === 1) window.location.reload();
        else {
            const firstErr = res.errors ? Object.values(res.errors)[0]?.[0] : null;
            err.textContent = firstErr || res.message || 'Payment update failed.';
            err.classList.remove('d-none');
        }
    });
});
</script>
@endpush
