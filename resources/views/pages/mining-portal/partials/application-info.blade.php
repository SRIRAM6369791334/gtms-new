{{--
    Mining application — full information dossier (Lease viewapplication parity).
    Used on /projectfolder?id=X and /process?id=X.
    Needs: $application (MiningApplication).
--}}
@php
    $mi        = $application;
    $miCust    = $mi->customer;
    $miNow     = strtolower(trim($mi->natureOfWork?->name ?? ''));
    $miIsMP    = $miNow === 'mining plan';
    $miIsSY    = $miNow === 'stockyard';
    $miIsOther = $miNow === 'others';

    $miNowLabel = $mi->natureOfWork?->name ?? 'N/A';
    if ($miIsOther && $mi->other_nature_of_work_name) {
        $miNowLabel .= ' (' . $mi->other_nature_of_work_name . ')';
    }

    if ($miIsSY) {
        $miMineral = $mi->stockyard_mineral_name ?: 'N/A';
    } else {
        $miMineralList = $mi->minerals && $mi->minerals->isNotEmpty()
            ? $mi->minerals->pluck('name')->all()
            : ($mi->mineral ? [$mi->mineral->name] : []);
        if ($mi->other_mineral_name) $miMineralList[] = 'Other: ' . $mi->other_mineral_name;
        $miMineral = $miMineralList ? implode(', ', $miMineralList) : 'N/A';
    }

    $miAcres = is_numeric($mi->area_extent_ha) ? number_format((float) $mi->area_extent_ha * 2.47105, 2) : null;

    $miPay      = strtolower((string) ($mi->payment_status ?? 'pending'));
    $miPayLabel = match ($miPay) {
        'paid'    => 'Fully Paid',
        'partial' => 'Partially Paid',
        'free'    => 'Free (Fee Waived)',
        default   => 'Pending',
    };
    $miPayClass = match ($miPay) {
        'paid'    => 'mai-pill-green',
        'partial' => 'mai-pill-blue',
        'free'    => 'mai-pill-violet',
        default   => 'mai-pill-amber',
    };
    $miWaiver = $miPay === 'free' && $mi->waived_by ? \App\Models\User::find($mi->waived_by) : null;
    $miHandlers = $mi->handlers ?? collect();
    $miVal = fn ($v, $fallback = 'N/A') => filled($v) ? $v : $fallback;
@endphp

<div class="mai-dossier mb-4" id="miningAppInfo">
    <div class="mai-head">
        <div class="d-flex align-items-center gap-2">
            <span class="mai-head-icon"><i class="bi bi-journal-text"></i></span>
            <div>
                <div class="mai-head-title">Application Information Dossier</div>
                <div class="mai-head-sub">Applicant, location, work scope, handling team and payment details</div>
            </div>
        </div>
        <button type="button" class="mai-toggle" data-bs-toggle="collapse" data-bs-target="#miningAppInfoBody" aria-expanded="true" aria-controls="miningAppInfoBody">
            <span class="mai-toggle-text">Hide Details</span> <i class="bi bi-chevron-up"></i>
        </button>
    </div>

    <div class="collapse show" id="miningAppInfoBody">
        {{-- CHAPTER I: APPLICANT --}}
        <div class="mai-chapter">
            <div class="mai-chapter-head">
                <span class="mai-tag">Chapter I</span>
                <div>
                    <h6 class="mai-title"><i class="bi bi-person-vcard text-primary me-1"></i>Applicant &amp; Legal Entity Profile</h6>
                    <div class="mai-sub">Customer identity, tax identifiers and contacts</div>
                </div>
                <span class="mai-chip ms-auto"><i class="bi bi-hash"></i> Application ID: {{ $mi->id }}</span>
            </div>
            <div class="row g-2">
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Client / Firm Name</div><div class="mai-value">{{ $miVal($miCust?->company_name ?: $miCust?->customer_name) }}</div><div class="mai-cell-sub">Proprietor: {{ $miVal($miCust?->customer_name) }}</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Customer Unique ID</div><div class="mai-value font-monospace">{{ $miVal($miCust?->mimas_no) }}</div><div class="mai-cell-sub">Mining Directorate Account</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Applicant Category</div><div class="mai-value">{{ $miVal($mi->applicantType?->name) }}</div><div class="mai-cell-sub">Legal entity type</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Aadhaar (UIDAI)</div><div class="mai-value font-monospace">{{ $miVal($miCust?->aadhaar_no) }}</div><div class="mai-cell-sub">Individual Identity Proof</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Income Tax PAN</div><div class="mai-value font-monospace">{{ $miVal($miCust?->pan) }}</div><div class="mai-cell-sub">Tax Assessment Identifier</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">GSTIN</div><div class="mai-value font-monospace">{{ $miVal($miCust?->gstin, 'Not Registered') }}</div><div class="mai-cell-sub">Goods &amp; Services Tax</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Primary Communication</div><div class="mai-value">{{ $miVal($miCust?->mobile_num) }}</div><div class="mai-cell-sub">{{ $miVal($miCust?->customer_name, 'Representative') }}</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Official Email</div><div class="mai-value mai-break">{{ $miVal($miCust?->email) }}</div><div class="mai-cell-sub">Proceedings &amp; Digital Notices</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Site / Secondary Contact</div><div class="mai-value">{{ $miVal($miCust?->secondary_mobile_num) }}</div><div class="mai-cell-sub">{{ $miVal($miCust?->secondary_contact_person, 'Not specified') }}</div></div></div>
                @if(filled($miCust?->address))
                    <div class="col-12"><div class="mai-cell mai-cell-row"><i class="bi bi-geo-alt-fill text-danger"></i><span class="mai-label mb-0">Registered Office Address:</span><span class="mai-value fw-medium">{{ $miCust->address }}</span></div></div>
                @endif
            </div>
        </div>

        {{-- CHAPTER II: LOCATION --}}
        <div class="mai-chapter">
            <div class="mai-chapter-head">
                <span class="mai-tag">Chapter II</span>
                <div>
                    <h6 class="mai-title"><i class="bi bi-compass text-success me-1"></i>Geo-Spatial Location &amp; Extent</h6>
                    <div class="mai-sub">Revenue jurisdiction, survey numbers and land extent</div>
                </div>
                <span class="mai-chip ms-auto"><i class="bi bi-rulers"></i> Extent: {{ filled($mi->area_extent_ha) ? $mi->area_extent_ha . ' Ha' : 'N/A' }}</span>
            </div>
            <div class="row g-2">
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">District</div><div class="mai-value">{{ $miVal($mi->district?->name) }}</div><div class="mai-cell-sub">District Mining Office</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Taluk &amp; Village</div><div class="mai-value">{{ $miVal($mi->village) }}</div><div class="mai-cell-sub">Taluk: {{ $miVal($mi->taluk) }}</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Total Extent (Hectares)</div><div class="mai-value">{{ filled($mi->area_extent_ha) ? $mi->area_extent_ha . ' Ha' : 'N/A' }}</div><div class="mai-cell-sub">{{ $miAcres ? '(' . $miAcres . ' Acres)' : 'Statutory land extent' }}</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Survey Field No (S.F. No)</div><div class="mai-value mai-break">{{ $miVal($mi->survey_numbers_text) }}</div><div class="mai-cell-sub">Parcel identifiers</div></div></div>
            </div>
        </div>

        {{-- CHAPTER III: WORK SCOPE & MINERAL --}}
        <div class="mai-chapter">
            <div class="mai-chapter-head">
                <span class="mai-tag">Chapter III</span>
                <div>
                    <h6 class="mai-title"><i class="bi bi-gem text-warning me-1"></i>Nature of Work, Mineral &amp; Plan</h6>
                    <div class="mai-sub">Work classification, mineral scope and linked records</div>
                </div>
                <span class="mai-chip ms-auto"><i class="bi bi-diagram-3"></i> {{ $miNowLabel }}</span>
            </div>
            <div class="row g-2">
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Nature of Work</div><div class="mai-value">{{ $miNowLabel }}</div><div class="mai-cell-sub">Statutory work classification</div></div></div>
                @if($miIsSY)
                    <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Stockyard Customer</div><div class="mai-value">{{ $miVal($mi->stockyard_customer_name) }}</div><div class="mai-cell-sub">Entered manually</div></div></div>
                @endif
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Mineral{{ $miIsSY ? '' : '(s)' }}</div><div class="mai-value">{{ $miMineral }}</div><div class="mai-cell-sub">{{ $miIsSY ? 'Entered manually' : 'Mineral concession scope' }}</div></div></div>
                @if($miIsMP)
                    <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Plan Type</div><div class="mai-value">{{ $miVal($mi->planType?->name) }}</div><div class="mai-cell-sub">Plan prepared</div></div></div>
                @endif
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Validity / Tenure</div><div class="mai-value">{{ $mi->validity_years ? $mi->validity_years . ' Years' : 'N/A' }}</div><div class="mai-cell-sub">@if($mi->start_date){{ $mi->start_date->format('d M Y') }} – {{ $mi->end_date?->format('d M Y') ?? '…' }}@else Term dates not set @endif</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Mining Application No</div><div class="mai-value font-monospace">{{ $miVal($mi->application_no) }}</div><div class="mai-cell-sub">Common ID: {{ $miVal($mi->common_id) }}</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Linked Lease Application</div><div class="mai-value font-monospace">@if($mi->leaseApplication)<a href="{{ route('viewapplication', ['id' => $mi->leaseApplication->id]) }}">{{ $mi->leaseApplication->application_no ?? ('#' . $mi->leaseApplication->id) }}</a>@else Standalone @endif</div><div class="mai-cell-sub">Source of this application</div></div></div>
                <div class="col-xl-3 col-md-4 col-sm-6"><div class="mai-cell"><div class="mai-label">Filed On</div><div class="mai-value">{{ $mi->created_at?->format('d M Y, h:i A') ?? 'N/A' }}</div><div class="mai-cell-sub">By {{ $miVal($mi->creator?->name, 'System') }}</div></div></div>
            </div>
        </div>

        {{-- CHAPTER IV & V: TEAM + PAYMENT --}}
        <div class="row g-3">
            <div class="col-lg-6">
                <div class="mai-chapter h-100 mb-0">
                    <div class="mai-chapter-head">
                        <span class="mai-tag">Chapter IV</span>
                        <div>
                            <h6 class="mai-title"><i class="bi bi-people text-info me-1"></i>Project Handling Team</h6>
                            <div class="mai-sub">Assigned technical personnel</div>
                        </div>
                        <span class="mai-chip ms-auto">{{ $miHandlers->count() }} Members</span>
                    </div>
                    @if($miHandlers->isEmpty())
                        <div class="mai-empty"><i class="bi bi-person-dash me-1"></i>No handlers assigned yet.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0 mai-table">
                                <thead><tr><th>#</th><th>Name</th><th>Role / Designation</th><th>Notes</th></tr></thead>
                                <tbody>
                                    @foreach($miHandlers as $h)
                                        <tr><td>{{ $loop->iteration }}</td><td class="fw-semibold">{{ $h->name }}</td><td>{{ $miVal($h->role, '—') }}</td><td>{{ $miVal($h->notes, '—') }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="mai-chapter h-100 mb-0">
                    <div class="mai-chapter-head">
                        <span class="mai-tag">Chapter V</span>
                        <div>
                            <h6 class="mai-title"><i class="bi bi-wallet2 text-success me-1"></i>Financial &amp; Billing Ledger</h6>
                            <div class="mai-sub">Settlement status and balance</div>
                        </div>
                        <span class="mai-pill {{ $miPayClass }} ms-auto">{{ $miPayLabel }}</span>
                    </div>
                    <div class="row g-2">
                        <div class="col-sm-4"><div class="mai-cell"><div class="mai-label">{{ $miPay === 'free' ? 'Quoted (Waived)' : 'Quoted Value' }}</div><div class="mai-value">₹ {{ number_format((float) ($miPay === 'free' ? ($mi->waived_amount ?? $mi->product_value) : $mi->product_value), 2) }}</div></div></div>
                        <div class="col-sm-4"><div class="mai-cell"><div class="mai-label">Paid Amount</div><div class="mai-value text-success">₹ {{ number_format((float) $mi->paid_amount, 2) }}</div></div></div>
                        <div class="col-sm-4"><div class="mai-cell"><div class="mai-label">Pending Balance</div><div class="mai-value {{ (float) $mi->pending_amount > 0 ? 'text-danger' : '' }}">₹ {{ number_format((float) $mi->pending_amount, 2) }}</div></div></div>
                    </div>
                    @if($miPay === 'free')
                        <div class="mai-note mt-2">
                            <i class="bi bi-gift me-1"></i>Fee waived — no amount is due or invoiced.
                            @if($mi->waiver_reason)<div><strong>Reason:</strong> {{ $mi->waiver_reason }}</div>@endif
                            @if($miWaiver || $mi->waived_at)<div class="text-dark small">Waived{{ $miWaiver ? ' by ' . $miWaiver->name : '' }}{{ $mi->waived_at ? ' on ' . $mi->waived_at->format('d M Y, h:i A') : '' }}</div>@endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.mai-dossier { background: var(--mai-bg, #fff); border: 1px solid #e2e8f0; border-radius: 14px; padding: 16px; }
.mai-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
.mai-head-icon { width: 38px; height: 38px; border-radius: 10px; background: #eef2ff; color: #3730a3; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; }
.mai-head-title { font-weight: 700; color: #0f172a; font-size: 15px; }
.mai-head-sub { color: #64748b; font-size: 12.5px; }
.mai-toggle { border: 1px solid #cbd5e1; background: #f8fafc; color: #1e293b; border-radius: 8px; padding: 6px 12px; font-size: 12.5px; font-weight: 600; }
.mai-toggle:hover { background: #eef2ff; border-color: #a5b4fc; }
.mai-toggle.collapsed .bi { transform: rotate(180deg); }
#miningAppInfoBody { padding-top: 14px; }
.mai-chapter { border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; margin-bottom: 14px; background: #fcfdff; }
.mai-chapter-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px dashed #e2e8f0; }
.mai-tag { background: #0f172a; color: #fff; font-size: 10.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; padding: 3px 8px; border-radius: 6px; white-space: nowrap; }
.mai-title { margin: 0; font-weight: 700; color: #0f172a; font-size: 14px; }
.mai-sub { color: #64748b; font-size: 12px; }
.mai-chip { background: #f1f5f9; border: 1px solid #e2e8f0; color: #334155; border-radius: 999px; padding: 3px 10px; font-size: 12px; font-weight: 600; }
.mai-cell { height: 100%; background: #fff; border: 1px solid #edf2f7; border-radius: 10px; padding: 10px 12px; }
.mai-cell-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.mai-label { font-size: 10.5px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #64748b; margin-bottom: 3px; }
.mai-value { font-size: 14px; font-weight: 700; color: #0f172a; word-break: break-word; }
.mai-break { overflow-wrap: anywhere; }
.mai-cell-sub { font-size: 11.5px; color: #94a3b8; margin-top: 2px; }
.mai-table th { font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #f8fafc; }
.mai-table td { font-size: 13px; }
.mai-empty { color: #64748b; font-size: 13px; padding: 10px; background: #f8fafc; border-radius: 8px; }
.mai-pill { font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 999px; }
.mai-pill-green { background: #dcfce7; color: #15803d; }
.mai-pill-blue { background: #dbeafe; color: #1d4ed8; }
.mai-pill-violet { background: #ede9fe; color: #6d28d9; }
.mai-pill-amber { background: #fef3c7; color: #b45309; }
.mai-note { background: #f5f3ff; border: 1px solid #ddd6fe; border-radius: 8px; padding: 8px 10px; font-size: 13px; color: #4c1d95; }
body[data-theme-version="dark"] .mai-dossier,
body[data-theme-version="dark"] .mai-chapter,
body[data-theme-version="dark"] .mai-cell { background: #1e2433; border-color: #2f3747; }
body[data-theme-version="dark"] .mai-head-title,
body[data-theme-version="dark"] .mai-title,
body[data-theme-version="dark"] .mai-value { color: #e2e8f0; }
body[data-theme-version="dark"] .mai-chip,
body[data-theme-version="dark"] .mai-toggle,
body[data-theme-version="dark"] .mai-empty,
body[data-theme-version="dark"] .mai-table th { background: #262d3d; border-color: #2f3747; color: #cbd5e1; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var body = document.getElementById('miningAppInfoBody');
    if (!body) return;
    var txt = document.querySelector('#miningAppInfo .mai-toggle-text');
    body.addEventListener('hidden.bs.collapse', function () { if (txt) txt.textContent = 'Show Details'; });
    body.addEventListener('shown.bs.collapse', function () { if (txt) txt.textContent = 'Hide Details'; });
});
</script>
