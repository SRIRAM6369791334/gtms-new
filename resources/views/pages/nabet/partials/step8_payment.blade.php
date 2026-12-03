{{-- STEP 8: PAYMENT (DB-BACKED NABET LEDGER — FOLLOWING GTMS LEASE STEP 7 PATTERN) --}}
<div class="nabet-step-pane" id="nabet-step-8" data-step="8">
  <div class="card wizard-card lz-card">
    <div class="lz-head d-flex align-items-start justify-content-between flex-wrap gap-2">
      <div>
        <div class="lz-eyebrow"><i class="bi bi-cash-coin"></i> Step 8 of 9 &bull; Payment Summary</div>
        <h4 class="lz-title mt-1">Payment &amp; Transaction Summary</h4>
        <div class="lz-subtitle">Enter applicable accreditation fee, amount paid, settlement status, and transaction reference details.</div>
      </div>
      <span class="lz-time"><i class="bi bi-journal-text me-1"></i>Fee Ledger</span>
    </div>

    {{-- Status Banner (Lease Step 7 Standard) --}}
    <div class="nabet-pay-banner">
      <div class="d-flex align-items-center gap-3">
        <div class="p-3 rounded-3 bg-primary-subtle text-primary fs-4 d-inline-flex align-items-center justify-content-center">
          <i class="bi bi-credit-card-2-front-fill"></i>
        </div>
        <div>
          <div class="fw-bold text-dark">NABET Accreditation Fee Ledger</div>
          <div class="small text-dark" id="nabet_pay_balance_disp">Enter Applicable Amount &amp; Paid Amount below to calculate balance due.</div>
        </div>
      </div>
      <span class="gtms-status-pill" id="nabet_pay_status_pill" style="background:#fffbeb; color:#d97706; border:1px solid #fde68a; padding:6px 14px; border-radius:999px; font-weight:700; font-size:0.78rem;">
        <i class="bi bi-clock-history me-1"></i>Pending Payment
      </span>
    </div>

    {{-- 3 KPI Summary Cards (Applicable Amount / Paid / Status) --}}
    <div class="row g-3 mb-4">
      <div class="col-md-4">
        <div class="nabet-pay-kpi">
          <div class="d-flex align-items-center justify-content-between">
            <span class="small fw-bold text-uppercase text-dark">Applicable Amount</span>
            <i class="bi bi-receipt-cutoff text-primary fs-5"></i>
          </div>
          <div class="nabet-pay-kpi-val text-primary" id="nabet_disp_applicable">&mdash; (TBD)</div>
          <div class="small text-dark">As per applicable NABET scheme fee</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="nabet-pay-kpi">
          <div class="d-flex align-items-center justify-content-between">
            <span class="small fw-bold text-uppercase text-dark">Amount Paid</span>
            <i class="bi bi-check-circle-fill text-success fs-5"></i>
          </div>
          <div class="nabet-pay-kpi-val text-success" id="nabet_disp_paid">₹ 0.00</div>
          <div class="small text-dark">Confirmed transaction credit</div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="nabet-pay-kpi">
          <div class="d-flex align-items-center justify-content-between">
            <span class="small fw-bold text-uppercase text-dark">Payment Status</span>
            <i class="bi bi-shield-check text-warning fs-5"></i>
          </div>
          <div class="nabet-pay-kpi-val text-warning" style="font-size:1.2rem;" id="nabet_disp_status_text">Pending</div>
          <div class="small text-dark" id="nabet_disp_status_sub">Awaiting payment confirmation</div>
        </div>
      </div>
    </div>

    {{-- Payment Details & Transaction Information Form --}}
    <div class="lz-section p-3 rounded-3 border mb-3" style="background: var(--lz-surface-2);">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
        <span class="fw-bold text-dark"><i class="bi bi-wallet2 text-primary me-2"></i>Payment Details &amp; Transaction Information</span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Saved with Application</span>
      </div>

      <div class="row g-3">
        <div class="col-md-4">
          <label class="lz-label" for="nabet_applicable_amount">Applicable Amount (₹)</label>
          <div class="input-group">
            <span class="input-group-text bg-light fw-bold">₹</span>
            <input type="number" step="0.01" min="0" max="999999999" class="form-control lz-input fw-bold text-end" id="nabet_applicable_amount" placeholder="0.00">
          </div>
          <div class="invalid-feedback d-block d-none" id="nabet_applicable_err"></div>
        </div>
        <div class="col-md-4">
          <label class="lz-label" for="nabet_paid_amount">Amount Paid (₹)</label>
          <div class="input-group">
            <span class="input-group-text bg-light fw-bold text-success">₹</span>
            <input type="number" step="0.01" min="0" max="999999999" class="form-control lz-input fw-bold text-end" id="nabet_paid_amount" placeholder="0.00">
          </div>
          <div class="invalid-feedback d-block d-none" id="nabet_paid_err"></div>
        </div>
        <div class="col-md-4">
          <label class="lz-label" for="nabet_pay_status_select">Payment Status</label>
          <select class="form-select lz-input" id="nabet_pay_status_select">
            <option value="Pending" selected>Pending Payment</option>
            <option value="Partial">Part Payment Recorded</option>
            <option value="Paid">Payment Completed</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="lz-label" for="nabet_pay_mode">Payment Mode</label>
          <select class="form-select lz-input" id="nabet_pay_mode">
            <option value="Online Portal / NEFT / RTGS" selected>Online Portal / NEFT / RTGS</option>
            <option value="Bank Challan / DD">Bank Challan / DD</option>
            <option value="UPI / Corporate Transfer">UPI / Corporate Transfer</option>
          </select>
        </div>
        <div class="col-md-4">
          <label class="lz-label" for="nabet_pay_date">Transaction Date</label>
          <input type="date" class="form-control lz-input" id="nabet_pay_date">
        </div>
        <div class="col-md-4">
          <label class="lz-label" for="nabet_pay_txn_ref">Transaction / UTR Reference Number</label>
          <input type="text" class="form-control lz-input font-monospace" id="nabet_pay_txn_ref" maxlength="120" placeholder="Enter transaction / UTR reference">
        </div>
        <div class="col-12">
          <label class="lz-label" for="nabet_pay_remarks">Payment Remarks</label>
          <input type="text" class="form-control lz-input" id="nabet_pay_remarks" maxlength="1000" placeholder="Optional billing notes or receipt reference">
        </div>
      </div>
    </div>

    <div class="nabet-wizard-footer">
      <button type="button" class="btn btn-outline-secondary px-4 py-2 nabet-prev-btn" data-prev="7">
        <i class="bi bi-arrow-left me-1"></i> Previous
      </button>
      <button type="button" class="btn btn-navy px-4 py-2 nabet-next-btn" data-next="9">
        Continue to Final Preview <i class="bi bi-arrow-right ms-1"></i>
      </button>
    </div>
  </div>
</div>
