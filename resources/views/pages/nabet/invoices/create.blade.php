@extends('layouts.app')
@php $isEdit = isset($invoice) && $invoice; @endphp
@section('title', ($isEdit ? 'Edit ' . $invoice->invoice_no : 'Create NABET Invoice') . ' | GTMS')

@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="/css/nabet-ui.css?v=6" rel="stylesheet">
@endpush

@section('main_content')
@include('layouts.partials.workspace_theme')
<div class="content-body gtms-workspace default-height">
  <div class="container-fluid">
    <div id="gtms-nabet-invoice-wizard" class="lz-page nabet-page">

      {{-- Top Breadcrumb & Module Title Bar --}}
      <div class="nabet-top-bar">
        <div>
          <ul class="nabet-breadcrumb">
            <li><a href="{{ url('/dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li><a href="{{ route('nabet.directory') }}">NABET Accreditation</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li><a href="{{ route('nabet.invoices.index') }}">Invoices</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li class="fw-semibold text-dark">{{ $isEdit ? 'Edit ' . $invoice->invoice_no : '4-Step Invoice Wizard' }}</li>
          </ul>
          <h4 class="fw-bold text-dark mb-0 mt-1">{{ $isEdit ? 'Edit NABET Invoice (' . $invoice->invoice_no . ')' : 'Create NABET Invoice' }}</h4>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end ms-auto">
          <a href="{{ $isEdit ? route('nabet.invoices.show', $invoice->id) : route('nabet.invoices.index') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold">
            <i class="bi bi-arrow-left me-1"></i>{{ $isEdit ? 'Back to Invoice' : 'Invoices Register' }}
          </a>
          <span class="nabet-ui-badge" id="inv_wiz_no_badge"><i class="bi bi-receipt-cutoff"></i> {{ $isEdit ? $invoice->invoice_no : $nextInvoiceNo }}</span>
        </div>
      </div>

      {{-- Persistent Selected Category Strip --}}
      <div class="nabet-category-strip">
        <div class="nabet-cat-strip-left">
          <div class="nabet-cat-strip-icon"><i class="bi bi-receipt-cutoff"></i></div>
          <div class="min-w-0">
            <div class="nabet-cat-strip-eyebrow">Active Invoice Category</div>
            <div class="nabet-cat-strip-name text-truncate" id="inv_strip_selected_category">Annual Invoice</div>
          </div>
        </div>
        <div class="nabet-cat-strip-right">
          <span class="nabet-step-pill" id="inv_strip_step_indicator"><i class="bi bi-signpost-split"></i> Step 1 of 4</span>
          <button type="button" class="nabet-change-cat-btn" id="btn_inv_jump_step1">
            <i class="bi bi-arrow-left-right me-1"></i>Change Category
          </button>
        </div>
      </div>

      {{-- 4-Step Progress Indicator --}}
      <div class="step-progress nabet-stepper" id="nabet_inv_stepper" role="tablist" aria-label="NABET Invoice 4-step workflow">
        <div class="sp-step active" data-step-target="1"><div class="circ">1</div><div class="sp-label">Category</div></div>
        <div class="sp-step" data-step-target="2"><div class="circ">2</div><div class="sp-label">Documents</div></div>
        <div class="sp-step" data-step-target="3"><div class="circ">3</div><div class="sp-label">Payment</div></div>
        <div class="sp-step" data-step-target="4"><div class="circ">4</div><div class="sp-label">Preview</div></div>
      </div>

      {{-- =================================================================
           STEP 1: CATEGORY SELECTION (ANNUAL / TRAINING PROGRAM / OTHER)
           ================================================================= --}}
      <div class="nabet-step-pane active" id="inv-step-1" data-step="1">
        <div class="card wizard-card lz-card">
          <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
            <div>
              <div class="lz-eyebrow"><i class="bi bi-tags-fill"></i> Step 1 of 4 &bull; Invoice Category</div>
              <h4 class="lz-title mt-1">Select NABET Invoice Category</h4>
              <div class="lz-subtitle">Choose Annual Invoice, Training Program Invoice, or Other, and optionally attach client or reference details before uploading documents.</div>
            </div>
            <span class="lz-time"><i class="bi bi-clock-history me-1"></i>Step 1 / 4</span>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <div class="nabet-cat-card selected" tabindex="0" role="button" data-category-code="annual">
                <div class="nabet-cat-check"><i class="bi bi-check-lg"></i></div>
                <div class="nabet-cat-icon" style="background:rgba(37,99,235,0.1); color:#1d4ed8;">
                  <i class="bi bi-calendar2-check-fill"></i>
                </div>
                <div class="nabet-cat-title">Annual Invoice</div>
                <div class="nabet-cat-desc">Annual QCI–NABET accreditation renewal, maintenance &amp; statutory fee invoices.</div>
                <div class="nabet-cat-meta">
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Category 1</span>
                  <span class="badge bg-light text-dark border">Annual Fee</span>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="nabet-cat-card" tabindex="0" role="button" data-category-code="training_program">
                <div class="nabet-cat-check"><i class="bi bi-check-lg"></i></div>
                <div class="nabet-cat-icon" style="background:rgba(124,58,237,0.1); color:#6d28d9;">
                  <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div class="nabet-cat-title">Training Program Invoice</div>
                <div class="nabet-cat-desc">Training workshops, capacity building programs, seminar &amp; course billing records.</div>
                <div class="nabet-cat-meta">
                  <span class="badge bg-light text-dark border">Category 2</span>
                  <span class="badge bg-light text-dark border">Training</span>
                </div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="nabet-cat-card" tabindex="0" role="button" data-category-code="other">
                <div class="nabet-cat-check"><i class="bi bi-check-lg"></i></div>
                <div class="nabet-cat-icon" style="background:rgba(5,150,105,0.1); color:#047857;">
                  <i class="bi bi-receipt-cutoff"></i>
                </div>
                <div class="nabet-cat-title">Other</div>
                <div class="nabet-cat-desc">Miscellaneous assessments, re-inspection charges &amp; general NABET invoice entries.</div>
                <div class="nabet-cat-meta">
                  <span class="badge bg-light text-dark border">Category 3</span>
                  <span class="badge bg-light text-dark border">Custom / Misc</span>
                </div>
              </div>
            </div>
          </div>

          <div class="nabet-selection-banner mb-4">
            <i class="bi bi-check-circle-fill text-primary fs-5"></i>
            <div class="flex-grow-1">
              <div class="small text-dark fw-semibold">Currently Selected Invoice Category</div>
              <div class="fw-bold text-dark" id="inv_step1_selected_display">Annual Invoice</div>
            </div>
          </div>

          {{-- Optional Header & Client Details --}}
          <div class="p-3 rounded-3 border" style="background: var(--lz-surface-2);">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
              <span class="fw-bold text-dark small"><i class="bi bi-building text-primary me-1"></i>Invoice Reference &amp; Client Details (Optional)</span>
              <div class="d-flex gap-2 flex-wrap">
                <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetManageBanksModal"><i class="bi bi-sliders me-1"></i>Bank Accounts</button>
                <button type="button" class="btn btn-sm btn-outline-primary py-0 px-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#nabetAddBankModal"><i class="bi bi-plus-circle me-1"></i>Add Bank</button>
              </div>
            </div>
            <div class="row g-3">
              <div class="col-md-4">
                <label class="lz-label" for="inv_wiz_title">Invoice Title / Subject</label>
                <input type="text" id="inv_wiz_title" maxlength="255" class="form-control lz-input" placeholder="e.g. Annual Fee 2026-27 or Workshop">
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_wiz_bill_to_name">Organization / Party Name</label>
                <input type="text" id="inv_wiz_bill_to_name" maxlength="255" class="form-control lz-input" placeholder="Defaults to category name if empty">
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_wiz_date">Invoice Date</label>
                <input type="date" id="inv_wiz_date" class="form-control lz-input" value="{{ date('Y-m-d') }}">
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_wiz_app_id">Link NABET Application (Optional)</label>
                <select id="inv_wiz_app_id" class="form-select lz-input">
                  <option value="">— Standalone / Not Linked —</option>
                  @foreach($applications as $app)
                    <option value="{{ $app->id }}"
                            data-org="{{ $app->organization_name }}"
                            data-city="{{ $app->headquarters_location }}"
                            data-category="{{ $app->category_name ?: 'NABET Application' }}"
                            data-app-no="{{ $app->application_no }}">
                      {{ $app->application_no }} — {{ $app->organization_name ?: 'Untitled' }} ({{ $app->category_code }})
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_wiz_gstin">Client GSTIN (Optional)</label>
                <input type="text" id="inv_wiz_gstin" maxlength="15" class="form-control lz-input font-monospace text-uppercase" placeholder="e.g. 33AAQFG5164R1ZN">
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_wiz_bank_id">Remittance Bank Account</label>
                <select id="inv_wiz_bank_id" class="form-select lz-input">
                  <option value="">— Default / Optional —</option>
                  @foreach($bankAccounts as $acc)
                    <option value="{{ $acc->id }}" {{ $acc->is_default ? 'selected' : '' }}>
                      {{ $acc->bank_name }} — {{ $acc->account_number }}{{ $acc->is_default ? ' (Default)' : '' }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="col-12">
                <label class="lz-label" for="inv_wiz_address">Billing Address (Optional)</label>
                <input type="text" id="inv_wiz_address" maxlength="1000" class="form-control lz-input" placeholder="Registered office / billing address">
              </div>
            </div>
          </div>

          <div class="nabet-wizard-footer">
            <a href="{{ route('nabet.invoices.index') }}" class="btn btn-outline-secondary px-4 py-2">
              <i class="bi bi-arrow-left me-1"></i> Back to Register
            </a>
            <button type="button" class="btn btn-navy px-4 py-2 inv-next-btn" data-next="2">
              Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- =================================================================
           STEP 2: MULTIPLE DOCUMENT UPLOAD (+ ADD DOCUMENT OPTION)
           ================================================================= --}}
      <div class="nabet-step-pane" id="inv-step-2" data-step="2">
        <div class="card wizard-card lz-card">
          <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
            <div>
              <div class="lz-eyebrow"><i class="bi bi-folder-symlink-fill"></i> Step 2 of 4 &bull; Invoice Documents</div>
              <h4 class="lz-title mt-1">Upload Invoice &amp; Supporting Documents</h4>
              <div class="lz-subtitle">Attach multiple invoice copies, schedules, attendance sheets, or fee documents using Add Document or direct upload.</div>
            </div>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 fw-semibold">
              <i class="bi bi-tags me-1"></i><span class="js-inv-selected-cat-text">Annual Invoice</span>
            </span>
          </div>

          <div class="nabet-state-banner" id="inv_step2_state_banner">
            <i class="bi bi-info-circle-fill fs-5"></i>
            <span class="nabet-state-msg"></span>
          </div>

          <div class="nabet-dropzone" id="inv_step2_dropzone" onclick="document.getElementById('inv_step2_file_input').click()">
            <i class="bi bi-cloud-arrow-up-fill text-primary" style="font-size:2rem;"></i>
            <div class="fw-bold text-dark mt-1">Drag &amp; drop multiple invoice documents here, or click to browse</div>
            <div class="small text-dark">Supports PDF, DOC/DOCX, XLS/XLSX, Images, ZIP (Max 50 GB per file)</div>
          </div>

          <div class="nabet-doc-cat-card">
            <div class="nabet-doc-cat-head">
              <div class="nabet-doc-cat-title-wrap">
                <span class="nabet-doc-num" style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;"><i class="bi bi-file-earmark-text-fill"></i></span>
                <div>
                  <div class="nabet-doc-cat-title">Invoice Attachments Repository</div>
                  <div class="small text-dark" style="font-size:0.74rem;">Add multiple titled documents or upload batch attachments</div>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-light text-dark border rounded-pill px-2 py-1" id="inv_step2_doc_count_badge">0 Files</span>
                <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn_inv_step2_add_doc">
                  <i class="bi bi-plus-circle me-1"></i>Add Document
                </button>
                <button type="button" class="btn btn-sm btn-navy fw-semibold" id="btn_inv_step2_upload_doc">
                  <i class="bi bi-cloud-arrow-up me-1"></i>Upload Document
                </button>
                <input type="file" id="inv_step2_file_input" class="d-none" multiple>
              </div>
            </div>

            <div class="nabet-attachment-list" id="inv_step2_documents_list"></div>
          </div>

          <div class="nabet-wizard-footer">
            <button type="button" class="btn btn-outline-secondary px-4 py-2 inv-prev-btn" data-prev="1">
              <i class="bi bi-arrow-left me-1"></i> Previous
            </button>
            <button type="button" class="btn btn-navy px-4 py-2 inv-next-btn" data-next="3">
              Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- =================================================================
           STEP 3: PAYMENT SUMMARY (NABET FEE LEDGER STANDARD)
           ================================================================= --}}
      <div class="nabet-step-pane" id="inv-step-3" data-step="3">
        <div class="card wizard-card lz-card">
          <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
            <div>
              <div class="lz-eyebrow"><i class="bi bi-cash-coin"></i> Step 3 of 4 &bull; Payment Summary</div>
              <h4 class="lz-title mt-1">Payment &amp; Transaction Summary</h4>
              <div class="lz-subtitle">Enter applicable accreditation fee, amount paid, settlement status, and transaction reference details.</div>
            </div>
            <span class="lz-time"><i class="bi bi-journal-text me-1"></i>Fee Ledger</span>
          </div>

          {{-- Status Banner --}}
          <div class="nabet-pay-banner">
            <div class="d-flex align-items-center gap-3">
              <div class="p-3 rounded-3 bg-primary-subtle text-primary fs-4 d-inline-flex align-items-center justify-content-center">
                <i class="bi bi-credit-card-2-front-fill"></i>
              </div>
              <div>
                <div class="fw-bold text-dark">NABET Accreditation Fee Ledger</div>
                <div class="small text-dark" id="inv_pay_balance_disp">Enter Applicable Amount &amp; Paid Amount below to track balance.</div>
              </div>
            </div>
            <span class="gtms-status-pill" id="inv_pay_status_pill" style="background:#fffbeb; color:#d97706; border:1px solid #fde68a; padding:6px 14px; border-radius:999px; font-weight:700; font-size:0.78rem;">
              <i class="bi bi-clock-history me-1"></i>Pending Payment
            </span>
          </div>

          {{-- 3 KPI Summary Cards --}}
          <div class="row g-3 mb-4">
            <div class="col-md-4">
              <div class="nabet-pay-kpi">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="small fw-bold text-uppercase text-dark">Applicable Amount</span>
                  <i class="bi bi-receipt-cutoff text-primary fs-5"></i>
                </div>
                <div class="nabet-pay-kpi-val text-primary" id="inv_disp_applicable">&mdash; (TBD)</div>
                <div class="small text-dark">As per applicable NABET scheme fee</div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="nabet-pay-kpi">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="small fw-bold text-uppercase text-dark">Amount Paid</span>
                  <i class="bi bi-check-circle-fill text-success fs-5"></i>
                </div>
                <div class="nabet-pay-kpi-val text-success" id="inv_disp_paid">₹ 0.00</div>
                <div class="small text-dark">Confirmed transaction credit</div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="nabet-pay-kpi">
                <div class="d-flex align-items-center justify-content-between">
                  <span class="small fw-bold text-uppercase text-dark">Payment Status</span>
                  <i class="bi bi-shield-check text-warning fs-5"></i>
                </div>
                <div class="nabet-pay-kpi-val text-warning" style="font-size:1.2rem;" id="inv_disp_status_text">Pending</div>
                <div class="small text-dark" id="inv_disp_status_sub">Awaiting payment confirmation</div>
              </div>
            </div>
          </div>

          {{-- Invoice Line Items & Manual GST Configuration --}}
          <div class="lz-section p-3 rounded-3 border mb-3" style="background: #f8fafc; border-color:#cbd5e1 !important;">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2 border-bottom">
              <span class="fw-bold text-dark"><i class="bi bi-list-check text-primary me-2"></i>Invoice Line Items &amp; GST Details (Manual Entry)</span>
              <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" id="btn_inv_add_item_row">
                <i class="bi bi-plus-circle me-1"></i>Add Line Item
              </button>
            </div>

            <div class="table-responsive border rounded-3 bg-white mb-3">
              <table class="table table-sm align-middle mb-0" id="inv_wiz_items_table">
                <thead class="bg-light">
                  <tr>
                    <th style="width:44%;">Service / Description <span class="text-danger">*</span></th>
                    <th style="width:14%;">SAC Code</th>
                    <th style="width:11%;">Qty</th>
                    <th style="width:15%;">Unit Price (₹)</th>
                    <th style="width:12%;" class="text-end">Amount (₹)</th>
                    <th style="width:40px;"></th>
                  </tr>
                </thead>
                <tbody id="inv_wiz_items_tbody"></tbody>
              </table>
            </div>

            <div class="row g-3 align-items-center">
              <div class="col-md-3">
                <label class="lz-label" for="inv_wiz_gst_rate">GST Rate (%)</label>
                <select class="form-select lz-input" id="inv_wiz_gst_rate">
                  <option value="0" selected>0% (No GST / Exempt)</option>
                  <option value="5">5%</option>
                  <option value="12">12%</option>
                  <option value="18">18% (Standard)</option>
                  <option value="28">28%</option>
                </select>
              </div>
              <div class="col-md-3 d-flex align-items-end pt-md-3">
                <div class="form-check">
                  <input class="form-check-input" type="checkbox" id="inv_wiz_interstate" value="1">
                  <label class="form-check-label small fw-semibold" for="inv_wiz_interstate">Interstate (IGST)</label>
                </div>
              </div>
              <div class="col-md-6">
                <div class="p-2 rounded-2 border bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                  <span>Subtotal: <strong id="inv_tax_subtotal">₹ 0.00</strong></span>
                  <span id="inv_tax_cgst_wrap">CGST (<span id="inv_tax_half_rate">0</span>%): <strong id="inv_tax_cgst">₹ 0.00</strong></span>
                  <span id="inv_tax_sgst_wrap">SGST (<span id="inv_tax_half_rate2">0</span>%): <strong id="inv_tax_sgst">₹ 0.00</strong></span>
                  <span id="inv_tax_igst_wrap" class="d-none">IGST (<span id="inv_tax_full_rate">0</span>%): <strong id="inv_tax_igst">₹ 0.00</strong></span>
                  <span class="text-primary">Grand Total: <strong id="inv_tax_grand">₹ 0.00</strong></span>
                </div>
              </div>
            </div>
          </div>

          {{-- Payment Details & Transaction Information Form --}}
          <div class="lz-section p-3 rounded-3 border mb-3" style="background: var(--lz-surface-2);">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
              <span class="fw-bold text-dark"><i class="bi bi-wallet2 text-primary me-2"></i>Payment Details &amp; Transaction Information</span>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Saved with Invoice</span>
            </div>

            <div class="row g-3">
              <div class="col-md-4">
                <label class="lz-label" for="inv_applicable_amount">Applicable Amount (₹)</label>
                <div class="input-group">
                  <span class="input-group-text bg-light fw-bold">₹</span>
                  <input type="number" step="0.01" min="0" max="999999999" class="form-control lz-input fw-bold text-end" id="inv_applicable_amount" placeholder="0.00">
                </div>
                <div class="invalid-feedback d-block d-none" id="inv_applicable_err"></div>
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_paid_amount">Amount Paid (₹)</label>
                <div class="input-group">
                  <span class="input-group-text bg-light fw-bold text-success">₹</span>
                  <input type="number" step="0.01" min="0" max="999999999" class="form-control lz-input fw-bold text-end" id="inv_paid_amount" placeholder="0.00">
                </div>
                <div class="invalid-feedback d-block d-none" id="inv_paid_err"></div>
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_pay_status_select">Payment Status</label>
                <select class="form-select lz-input" id="inv_pay_status_select">
                  <option value="Pending" selected>Pending Payment</option>
                  <option value="Partial">Part Payment Recorded</option>
                  <option value="Paid">Payment Completed</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_pay_mode">Payment Mode</label>
                <select class="form-select lz-input" id="inv_pay_mode">
                  <option value="Online Portal / NEFT / RTGS" selected>Online Portal / NEFT / RTGS</option>
                  <option value="Bank Challan / DD">Bank Challan / DD</option>
                  <option value="UPI / Corporate Transfer">UPI / Corporate Transfer</option>
                  <option value="Cheque / DD">Cheque / DD</option>
                </select>
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_pay_date">Transaction Date</label>
                <input type="date" class="form-control lz-input" id="inv_pay_date">
              </div>
              <div class="col-md-4">
                <label class="lz-label" for="inv_pay_txn_ref">Transaction / UTR Reference Number</label>
                <input type="text" class="form-control lz-input font-monospace" id="inv_pay_txn_ref" maxlength="120" placeholder="Enter transaction / UTR reference">
              </div>
              <div class="col-12">
                <label class="lz-label" for="inv_pay_remarks">Payment Remarks</label>
                <input type="text" class="form-control lz-input" id="inv_pay_remarks" maxlength="1500" placeholder="Optional billing notes or receipt reference">
              </div>
            </div>
          </div>

          <div class="nabet-wizard-footer">
            <button type="button" class="btn btn-outline-secondary px-4 py-2 inv-prev-btn" data-prev="2">
              <i class="bi bi-arrow-left me-1"></i> Previous
            </button>
            <button type="button" class="btn btn-navy px-4 py-2 inv-next-btn" data-next="4">
              Save &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
            </button>
          </div>
        </div>
      </div>

      {{-- =================================================================
           STEP 4: FINAL PREVIEW & SUBMIT
           ================================================================= --}}
      <div class="nabet-step-pane" id="inv-step-4" data-step="4">
        <div class="card wizard-card lz-card">
          <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
            <div>
              <div class="lz-eyebrow"><i class="bi bi-clipboard2-check-fill"></i> Step 4 of 4 &bull; Final Preview &amp; Submission</div>
              <h4 class="lz-title mt-1">NABET Invoice Final Preview</h4>
              <div class="lz-subtitle">Review Invoice Category, uploaded documents, and payment summary across Steps 1 to 3 before submitting.</div>
            </div>
            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2 fw-semibold">
              <i class="bi bi-shield-check me-1"></i>Pre-Submission Review
            </span>
          </div>

          <div class="nabet-readiness-banner">
            <div class="d-flex align-items-center gap-3">
              <div class="p-2 rounded-3" style="background:rgba(255,255,255,0.16); font-size:1.4rem;">
                <i class="bi bi-patch-check-fill"></i>
              </div>
              <div>
                <div class="fw-bold" style="font-size:0.96rem;">NABET Invoice Ledger &mdash; Pre-Submission Verification</div>
                <div class="small" style="color:rgba(255,255,255,0.78);">All 3 prior steps assembled. Inspect each section below or click Edit to adjust before saving.</div>
              </div>
            </div>
            <span class="badge bg-success text-white rounded-pill px-3 py-2 fw-semibold">
              <i class="bi bi-shield-lock-fill me-1"></i>Ready to Submit
            </span>
          </div>

          <div class="row g-3 mb-4">
            <div class="col-sm-6 col-xl-3">
              <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
                <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Invoice Category</div>
                <div class="fw-bold text-primary mt-1 text-truncate" id="inv_prev_kpi_cat">Annual Invoice</div>
                <div class="small text-dark mt-1 text-truncate" id="inv_prev_kpi_title">—</div>
              </div>
            </div>
            <div class="col-sm-6 col-xl-3">
              <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
                <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Invoice Reference</div>
                <div class="fw-bold text-dark font-monospace mt-1" id="inv_prev_kpi_no">{{ $nextInvoiceNo }}</div>
                <div class="small text-dark mt-1">Standalone NABET Invoice</div>
              </div>
            </div>
            <div class="col-sm-6 col-xl-3">
              <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
                <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Attached Documents</div>
                <div class="fw-bold text-success mt-1" id="inv_prev_kpi_docs">0 Files</div>
                <div class="small text-dark mt-1">Multi-Attachment Vault</div>
              </div>
            </div>
            <div class="col-sm-6 col-xl-3">
              <div class="p-3 rounded-3 border h-100" style="background: var(--lz-surface-2);">
                <div class="small text-dark text-uppercase fw-bold" style="font-size:0.68rem;">Payment Status</div>
                <div class="fw-bold text-warning mt-1" id="inv_prev_kpi_pay">Pending (₹ 0.00)</div>
                <div class="small text-dark mt-1" id="inv_prev_kpi_app">Applicable: — (TBD)</div>
              </div>
            </div>
          </div>

          <div id="inv_step4_preview_sections"></div>

          <div class="nabet-declaration-box">
            <div class="form-check">
              <input class="form-check-input" type="checkbox" id="inv_declaration_check">
              <label class="form-check-label small fw-semibold text-dark" for="inv_declaration_check">
                I confirm that the selected invoice category, attached documents, and fee payment transaction details have been verified for accuracy prior to submission.
              </label>
            </div>
          </div>

          <div class="nabet-wizard-footer">
            <button type="button" class="btn btn-outline-secondary px-4 py-2 inv-prev-btn" data-prev="3">
              <i class="bi bi-arrow-left me-1"></i> Previous
            </button>
            <button type="button" class="btn btn-success px-4 py-2 fw-bold shadow-sm" id="btn_inv_final_submit" disabled>
              <i class="bi bi-check2-circle me-1"></i> Final Submit Invoice
            </button>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

{{-- Add Invoice Document Modal --}}
<div class="modal gtms-workspace-modal fade" id="nabetInvAddDocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 shadow-lg overflow-hidden">
      <div class="modal-header nabet-modal-header border-0">
        <div class="d-flex align-items-center gap-2">
          <i class="bi bi-file-earmark-plus-fill fs-5"></i>
          <div>
            <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 1.05rem;">Add Invoice Document</h5>
            <small class="text-white-50">Attach titled document(s) to this invoice</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="nabet_inv_add_doc_form">
        <div class="modal-body p-4">
          <div class="mb-3">
            <label class="lz-label" for="nabet_inv_add_doc_title">Document Name / Title <span class="text-danger">*</span></label>
            <input type="text" class="form-control lz-input" id="nabet_inv_add_doc_title" maxlength="255" placeholder="e.g. Training Program Invoice, Receipt Copy" required>
          </div>
          <div class="mb-3">
            <label class="lz-label" for="nabet_inv_add_doc_files">Select File(s) <span class="text-danger">*</span></label>
            <input type="file" class="form-control lz-input" id="nabet_inv_add_doc_files" multiple required>
            <div class="lz-hint mt-1"><i class="bi bi-info-circle me-1"></i>Allowed: PDF, Office Docs, Images, ZIP (Max 50 GB via Chunked Upload).</div>
          </div>
          <div class="alert alert-danger py-2 px-3 small d-none mb-0" id="nabet_inv_add_doc_error"></div>
        </div>
        <div class="modal-footer bg-light border-top">
          <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-navy btn-sm px-4"><i class="bi bi-cloud-arrow-up me-1"></i>Attach Document</button>
        </div>
      </form>
    </div>
  </div>
</div>

@include('pages.nabet.invoices.partials.bank_modal')
@endsection

@push('scripts')
<script>window.NABET_INVOICE_BOOTSTRAP = @json($bootstrap ?? null);</script>
<script src="/js/nabet-invoice-wizard.js?v=5"></script>
@endpush
