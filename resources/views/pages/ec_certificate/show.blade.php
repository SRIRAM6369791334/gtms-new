@extends('layouts.app')
@section('title', $certificate->ec_ref_no . ' — EC Certificate')
@section('main_content')
@include('layouts.partials.workspace_theme')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">

<style>
#gtms-ec-cert-page { --ecs-bg:#ffffff; --ecs-soft:#f8fafc; --ecs-line:#e2e8f0; --ecs-text:#0f172a; --ecs-muted:#64748b; }
#gtms-ec-cert-page .min-w-0 { min-width:0; }
#gtms-ec-cert-page .ecs-hero { background:var(--ecs-bg); border:1px solid var(--ecs-line); border-left:4px solid #0F1E4D; border-radius:14px; padding:18px 20px; }
#gtms-ec-cert-page .ecs-eyebrow { font-size:.72rem; letter-spacing:.08em; text-transform:uppercase; color:var(--ecs-muted); font-weight:700; }
#gtms-ec-cert-page .ecs-title { color:var(--ecs-text); font-weight:800; font-size:1.35rem; overflow-wrap:anywhere; }
#gtms-ec-cert-page .ecs-sub { color:var(--ecs-muted); font-size:.88rem; }
#gtms-ec-cert-page .ecs-card { background:var(--ecs-bg); border:1px solid var(--ecs-line); border-radius:12px; overflow:hidden; }
#gtms-ec-cert-page .ecs-card-head { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; padding:12px 16px; border-bottom:1px solid var(--ecs-line); background:var(--ecs-soft); }
#gtms-ec-cert-page .ecs-card-head h6 { margin:0; font-weight:700; color:var(--ecs-text); font-size:.92rem; }
#gtms-ec-cert-page .ecs-card-body { padding:16px; }
#gtms-ec-cert-page .ecs-tile { height:100%; padding:10px 12px; border:1px solid var(--ecs-line); border-radius:10px; background:var(--ecs-soft); min-width:0; }
#gtms-ec-cert-page .ecs-k { font-size:.7rem; letter-spacing:.05em; text-transform:uppercase; color:var(--ecs-muted); font-weight:700; }
#gtms-ec-cert-page .ecs-v { font-weight:700; color:var(--ecs-text); margin-top:2px; overflow-wrap:anywhere; }
#gtms-ec-cert-page .ecs-note { background:var(--ecs-soft); border:1px solid var(--ecs-line); border-radius:8px; padding:10px 12px; color:var(--ecs-text); line-height:1.55; }
#gtms-ec-cert-page .ecs-pill { display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:999px; font-size:.75rem; font-weight:700; border:1px solid transparent; white-space:nowrap; }
#gtms-ec-cert-page .ecs-dot { width:7px; height:7px; border-radius:50%; background:currentColor; }
#gtms-ec-cert-page .ecs-pill-green { background:#ecfdf5; color:#15803d; border-color:#86efac; }
#gtms-ec-cert-page .ecs-pill-red { background:#fef2f2; color:#b91c1c; border-color:#fecaca; }
#gtms-ec-cert-page .ecs-pill-amber { background:#fffbeb; color:#a16207; border-color:#fde68a; }
#gtms-ec-cert-page .ecs-pill-purple { background:#f5f3ff; color:#6d28d9; border-color:#ddd6fe; }
#gtms-ec-cert-page .ecs-pill-blue { background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe; }
#gtms-ec-cert-page .ecs-pill-slate { background:#f1f5f9; color:#334155; border-color:#cbd5e1; }
#gtms-ec-cert-page .ecs-file { display:flex; align-items:center; gap:10px; padding:10px; border:1px solid var(--ecs-line); border-radius:10px; background:var(--ecs-soft); }
#gtms-ec-cert-page .ecs-file-ic { width:38px; height:38px; flex:0 0 38px; border-radius:10px; display:flex; align-items:center; justify-content:center; background:#fee2e2; color:#dc2626; font-size:1.1rem; }
#gtms-ec-cert-page .ecs-file-ic.is-zip { background:#fef3c7; color:#d97706; }
#gtms-ec-cert-page .ecs-drop { border:1.5px dashed #cbd5e1; border-radius:10px; padding:18px; background:var(--ecs-soft); cursor:pointer; }
#gtms-ec-cert-page .ecs-cred { display:flex; align-items:center; justify-content:space-between; gap:8px; padding:6px 0; }
#gtms-ec-cert-page .ecs-ic-btn { width:30px; height:28px; padding:0; display:inline-flex; align-items:center; justify-content:center; }
#gtms-ec-cert-page .ecs-row { display:flex; justify-content:space-between; align-items:center; padding:6px 0; border-bottom:1px dashed var(--ecs-line); font-size:.86rem; }
#gtms-ec-cert-page .ecs-row:last-of-type { border-bottom:0; }
#gtms-ec-cert-page .ecs-free { background:#f5f3ff; border:1.5px dashed #a78bfa; color:#5b21b6; border-radius:10px; padding:12px; }
#gtms-ec-cert-page .ecs-table th { font-size:.72rem; text-transform:uppercase; letter-spacing:.04em; color:var(--ecs-muted); background:var(--ecs-soft); white-space:nowrap; }
#gtms-ec-cert-page .ecs-timeline { list-style:none; padding-left:0; }
#gtms-ec-cert-page .ecs-timeline li { position:relative; padding-left:18px; margin-bottom:12px; }
#gtms-ec-cert-page .ecs-timeline li::before { content:''; position:absolute; left:3px; top:6px; width:8px; height:8px; border-radius:50%; background:#0F1E4D; }
#gtms-ec-cert-page .ecs-timeline li:not(:last-child)::after { content:''; position:absolute; left:6.5px; top:16px; bottom:-10px; width:1px; background:var(--ecs-line); }
@media (max-width: 576px) { #gtms-ec-cert-page .ecs-actions .btn { flex:1 1 auto; } }
body[data-theme-version="dark"] #gtms-ec-cert-page { --ecs-bg:#1e2130; --ecs-soft:#181b27; --ecs-line:#2f3446; --ecs-text:#e2e8f0; --ecs-muted:#94a3b8; }
@media print {
  body * { visibility:hidden; }
  #gtms-ec-cert-page .ecs-hero, #gtms-ec-cert-page .ecs-hero *, #gtms-ec-cert-page .ecs-print, #gtms-ec-cert-page .ecs-print * { visibility:visible; }
  #gtms-ec-cert-page .ecs-actions { display:none !important; }
}
.ec-show-cert-card.row-dragover, .ec-show-dropzone.row-dragover {
  background-color: #ecfdf5 !important;
  border-color: #10b981 !important;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2) !important;
}

/* Compact Custom SweetAlert Gate for Move to DGPS */
.gtms-gate-swal-compact {
  width: 420px !important;
  max-width: 92vw !important;
  padding: 1.25rem 1.25rem 1rem !important;
  border-radius: 14px !important;
  box-shadow: 0 15px 35px -5px rgba(15, 30, 77, 0.2) !important;
  border: 1px solid rgba(15, 30, 77, 0.1) !important;
  font-family: inherit !important;
}
.gtms-gate-swal-compact .swal2-icon {
  font-size: 9.5px !important;
  width: 5em !important;
  height: 5em !important;
  margin: 0.6rem auto 0.75rem !important;
  border-width: 0.25em !important;
  box-sizing: content-box !important;
}
.gtms-gate-swal-compact .swal2-icon .swal2-icon-content {
  font-size: 1.6rem !important;
}
.gtms-gate-swal-compact .swal2-icon.swal2-success [class^='swal2-success-circular-line'],
.gtms-gate-swal-compact .swal2-icon.swal2-success .swal2-success-fix {
  background: transparent !important;
}
.gtms-gate-swal-compact .swal2-title {
  font-size: 1.15rem !important;
  padding: 0 !important;
  margin: 0 0 0.65rem !important;
  font-weight: 700 !important;
  color: #0F1E4D !important;
}
.gtms-gate-swal-compact .swal2-html-container {
  margin: 0 !important;
  padding: 0 !important;
  overflow: visible !important;
}
.gtms-gate-swal-compact .swal2-actions {
  margin: 0.85rem 0 0.2rem !important;
  gap: 0.5rem !important;
}
.gtms-gate-swal-compact .swal2-confirm {
  background-color: #0F1E4D !important;
  color: #ffffff !important;
  border: none !important;
  border-radius: 8px !important;
  padding: 0.45rem 1.25rem !important;
  font-weight: 600 !important;
  font-size: 0.84rem !important;
  box-shadow: 0 4px 10px rgba(15, 30, 77, 0.18) !important;
  transition: all 0.2s ease !important;
}
.gtms-gate-swal-compact .swal2-confirm:hover {
  background-color: #1e3a8a !important;
  transform: translateY(-1px) !important;
}
.gtms-gate-swal-compact .swal2-cancel {
  background-color: #f1f5f9 !important;
  color: #1e293b !important;
  border: 1px solid #cbd5e1 !important;
  border-radius: 8px !important;
  padding: 0.45rem 1.1rem !important;
  font-weight: 600 !important;
  font-size: 0.84rem !important;
  transition: all 0.2s ease !important;
}
.gtms-gate-swal-compact .swal2-cancel:hover {
  background-color: #e2e8f0 !important;
  color: #0f172a !important;
  transform: translateY(-1px) !important;
}
</style>

<div class="content-body gtms-workspace default-height" id="gtms-ec-cert-page">
  <div class="container-fluid">
    {{-- Earlier pipeline stages: read-only view / download --}}
    @include('partials.previous_stage_documents', ['record' => $certificate])

    @php
      $proj = $certificate->environmentProject;
      $app = $proj?->miningApplication ?: $proj?->leaseApplication;
      $mineralName = $proj?->miningApplication?->mineral?->name ?: $proj?->leaseApplication?->mineral?->name;
      $place = trim(implode(', ', array_filter([$proj?->village_name, $proj?->taluk_name])), ', ');
      $area = $proj?->area_extent_ha_display;
      $st = strtolower(trim((string) $certificate->status));
      $stClass = match (true) {
        $st === 'active' => 'ecs-pill-green',
        in_array($st, ['revoked', 'expired', 'call not picked'], true) => 'ecs-pill-red',
        $st === 'surrendered' => 'ecs-pill-purple',
        default => 'ecs-pill-amber',
      };
      // Validity
      $issue = $certificate->issue_date; $expiry = $certificate->expiry_date;
      $today = now()->startOfDay();
      $daysLeft = $expiry ? (int) $today->diffInDays($expiry, false) : null;
      $validPct = ($issue && $expiry && $expiry->gt($issue))
        ? max(0, min(100, round($issue->diffInDays($today) / max(1, $issue->diffInDays($expiry)) * 100)))
        : null;
      $hasFile = $certificate->certificate_file && file_exists(public_path($certificate->certificate_file));
      $lowerCertPath = strtolower($certificate->certificate_file ?? '');
      $isCertZip = str_ends_with($lowerCertPath, '.zip') || str_ends_with($lowerCertPath, '.rar') || str_ends_with($lowerCertPath, '.7z');
      $certUrl = $hasFile ? asset($certificate->certificate_file) : '';
      $certFileName = $certificate->certificate_file ? basename($certificate->certificate_file) : '';
      $certSize = $hasFile ? filesize(public_path($certificate->certificate_file)) : 0;
      $certSizeLabel = $certSize >= 1048576 ? round($certSize / 1048576, 2) . ' MB' : round($certSize / 1024, 1) . ' KB';
      $linkedDgps = $certificate->dgpsSurvey ?: $proj?->dgpsSurvey;
      $complianceUrl = route('ec-compliance.step', ['step' => 1, 'new' => 1, 'ec_id' => $certificate->id]);
      $cPariveshEmail = $certificate->parivesh_email ?: ($proj?->parivesh_email ?: ($proj?->customer?->parivesh_email ?? null));
      $cParivesh = $certificate->parivesh_password ?: ($proj?->parivesh_password ?? null);
      $cEmail = $certificate->email_password ?: ($proj?->email_password ?? null);
      $dash = '—';
    @endphp

    {{-- Breadcrumb --}}
    <div class="row page-titles mb-3">
      <ol class="breadcrumb mb-0">
        <li class="breadcrumb-item"><a href="{{ route('eviron.index') }}">Environment Clearance</a></li>
        <li class="breadcrumb-item"><a href="{{ route('ec-certificate.index') }}">EC Certificates</a></li>
        <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $certificate->ec_ref_no }}</a></li>
      </ol>
    </div>

    @foreach(['success' => 'check-circle', 'info' => 'info-circle', 'error' => 'circle-exclamation'] as $flash => $ic)
      @if(session($flash))
        <div class="alert alert-{{ $flash === 'error' ? 'danger' : $flash }} alert-dismissible fade show py-2 mb-3" role="alert">
          <i class="fa fa-{{ $ic }} me-2"></i>{{ session($flash) }}
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
      @endif
    @endforeach

    {{-- Hero --}}
    <div class="ecs-hero mb-4">
      <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div class="min-w-0">
          <div class="ecs-eyebrow">Environmental Clearance Certificate</div>
          <h3 class="ecs-title font-monospace mb-2">{{ $certificate->ec_ref_no }}</h3>
          <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="ecs-pill {{ $stClass }}"><span class="ecs-dot"></span>{{ ucwords(str_replace('_', ' ', $certificate->status)) }}</span>
            @if($certificate->communication_type)<span class="ecs-pill ecs-pill-blue">{{ $certificate->communication_type }}</span>@endif
            @if($proj?->category)<span class="ecs-pill ecs-pill-slate">{{ $proj->category_badge }}</span>@endif
            @if($certificate->isFree())<span class="ecs-pill ecs-pill-purple"><i class="fa fa-gift me-1"></i>Free</span>@endif
            @if($daysLeft !== null)
              @if($daysLeft < 0)
                <span class="ecs-pill ecs-pill-red">Expired {{ abs($daysLeft) }} days ago</span>
              @elseif($daysLeft <= 180)
                <span class="ecs-pill ecs-pill-amber">Expires in {{ $daysLeft }} days</span>
              @endif
            @endif
          </div>
          <div class="ecs-sub mt-2">{{ $certificate->applicant_name }}{{ $proj ? ' · ' . $proj->project_name : '' }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2 ecs-actions">
          <a href="{{ route('ec-certificate.index') }}" class="btn btn-outline-secondary btn-sm"><i class="fa fa-arrow-left me-1"></i> Register</a>
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUpdateCertStatus"><i class="fa fa-tag me-1"></i> Update Status</button>
          @include('pages.corrections.button', ['module'=>'ec_certificate', 'record'=>$certificate])
          @if(\App\Http\Middleware\DraftAccess::canResume('ec_certificate') && (!$certificate->isCompleted() || \App\Support\CompletedEdit::allowed()))
          <a href="{{ route('ec-certificate.step', ['step' => 1, 'resume' => $certificate->id]) }}" class="btn btn-outline-primary btn-sm"><i class="fa fa-pen me-1"></i> Edit{{ $certificate->isCompleted() ? ' (Super Admin)' : '' }}</a>
          @endif
          <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print();"><i class="fa fa-print me-1"></i> Print</button>
          @if($hasFile)
            <a href="{{ $certUrl }}" target="_blank" rel="noopener" class="btn btn-success btn-sm"><i class="fa fa-download me-1"></i> Certificate File</a>
          @endif
        </div>
      </div>
    </div>

    <div class="row g-4">
      {{-- ===================== MAIN ===================== --}}
      <div class="col-lg-8">

        {{-- Clearance record (printable) --}}
        <div class="ecs-card mb-4 ecs-print">
          <div class="ecs-card-head">
            <h6><i class="fa fa-file-shield me-2 text-primary"></i>Clearance Record</h6>
            <span class="small text-muted">As entered from the issued EC letter</span>
          </div>
          <div class="ecs-card-body">
            <div class="row g-3">
              <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">EC Reference No.</div><div class="ecs-v font-monospace">{{ $certificate->ec_ref_no }}</div></div></div>
              <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Parivesh Proposal No.</div><div class="ecs-v font-monospace">{{ $certificate->parivesh_app_no ?: $dash }}</div></div></div>
              <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Communication Type</div><div class="ecs-v">{{ $certificate->communication_type ?: $dash }}</div></div></div>
              <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Date of Issue</div><div class="ecs-v">{{ $issue?->format('d M Y') ?: $dash }}</div></div></div>
              <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Validity</div><div class="ecs-v">{{ $certificate->validity_years ? $certificate->validity_years . ' years' : $dash }}</div></div></div>
              <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Valid Until</div><div class="ecs-v">{{ $expiry?->format('d M Y') ?: $dash }}</div></div></div>
            </div>
            @if($validPct !== null)
              <div class="mt-3">
                <div class="d-flex justify-content-between small mb-1">
                  <span class="text-muted">Validity used</span>
                  <span class="fw-semibold">{{ $daysLeft !== null && $daysLeft >= 0 ? $daysLeft . ' days left' : 'Expired' }}</span>
                </div>
                <div class="progress" style="height:8px;" role="progressbar" aria-label="Validity used" aria-valuenow="{{ $validPct }}" aria-valuemin="0" aria-valuemax="100">
                  <div class="progress-bar {{ $validPct >= 100 ? 'bg-danger' : ($validPct >= 85 ? 'bg-warning' : 'bg-success') }}" style="width: {{ $validPct }}%"></div>
                </div>
              </div>
            @endif
            <div class="mt-3">
              <div class="ecs-k mb-1">Specific Conditions</div>
              @if($certificate->conditions_summary)
                <div class="ecs-note">{!! nl2br(e($certificate->conditions_summary)) !!}</div>
              @else
                <div class="text-muted small fst-italic">No conditions recorded.@if(\App\Http\Middleware\DraftAccess::canResume('ec_certificate') && (!$certificate->isCompleted() || \App\Support\CompletedEdit::allowed())) <a href="{{ route('ec-certificate.step', ['step' => 1, 'resume' => $certificate->id]) }}">Add them</a> from the EC letter.@endif</div>
              @endif
            </div>
          </div>
        </div>

        {{-- Project & site --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head">
            <h6><i class="fa fa-mountain me-2 text-success"></i>Project &amp; Site</h6>
            @if($proj)<a href="{{ route('eviron.show', $proj->id) }}" class="btn btn-sm btn-outline-primary"><i class="fa fa-folder-open me-1"></i> Open EC Project</a>@endif
          </div>
          <div class="ecs-card-body">
            @if($proj)
              <div class="row g-3">
                <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Project</div><div class="ecs-v"><span class="font-monospace">{{ $proj->project_code }}</span><div class="small fw-normal text-muted">{{ $proj->project_name }}</div></div></div></div>
                <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Applicant</div><div class="ecs-v">{{ $certificate->applicant_name }}@if($certificate->customer?->mimas_no)<div class="small fw-normal text-muted font-monospace">{{ $certificate->customer->mimas_no }}</div>@endif</div></div></div>
                <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">District</div><div class="ecs-v">{{ $proj->district?->name ?: $dash }}</div></div></div>
                <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Village / Taluk</div><div class="ecs-v">{{ $place ?: ($proj->location ?: $dash) }}</div></div></div>
                <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Mineral</div><div class="ecs-v">{{ $mineralName ?: $dash }}</div></div></div>
                <div class="col-sm-6 col-xl-4"><div class="ecs-tile"><div class="ecs-k">Extent</div><div class="ecs-v">{{ $area ? $area . ' Ha' : $dash }}</div></div></div>
                @if($proj->survey_numbers_list)
                  <div class="col-12"><div class="ecs-tile"><div class="ecs-k">Survey Numbers</div><div class="ecs-v fw-normal">{{ $proj->survey_numbers_list }}</div></div></div>
                @endif
              </div>
            @else
              <div class="text-muted small">This certificate is not linked to an Environment Clearance project.</div>
            @endif
          </div>
        </div>

        {{-- Half-yearly compliance --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head">
            <h6><i class="fa fa-clipboard-check me-2 text-success"></i>Half-Yearly Compliance</h6>
            <a href="{{ $complianceUrl }}" class="btn btn-sm btn-success"><i class="fa fa-plus me-1"></i> Start Compliance Filing</a>
          </div>
          <div class="ecs-card-body p-0">
            @if($compliances->isEmpty())
              <div class="p-3 text-muted small">No compliance filing yet. A half-yearly report is due every six months while the EC is valid.</div>
            @else
              <div class="table-responsive">
                <table class="table align-middle mb-0 ecs-table">
                  <thead><tr><th>Filing No.</th><th>Period</th><th>Submitted</th><th>Status</th><th class="text-end">Action</th></tr></thead>
                  <tbody>
                    @foreach($compliances as $c)
                      <tr>
                        <td class="font-monospace fw-semibold">{{ $c->compliance_no }}</td>
                        <td>{{ $c->compliance_period }} {{ $c->compliance_year }}</td>
                        <td>{{ $c->submission_date?->format('d M Y') ?: $dash }}</td>
                        <td><span class="ecs-pill {{ $c->status === 'draft' ? 'ecs-pill-slate' : 'ecs-pill-green' }}">{{ ucwords(str_replace('_', ' ', $c->status)) }}</span></td>
                        <td class="text-end">
                          @if($c->status === 'draft' && \App\Http\Middleware\DraftAccess::canResume('ec_compliance'))
                            <a href="{{ route('ec-compliance.step', ['step' => 1, 'resume' => $c->id]) }}" class="btn btn-sm btn-outline-primary">Resume</a>
                          @else
                            <a href="{{ route('ec-compliance.show', $c->id) }}" class="btn btn-sm btn-outline-secondary">Open</a>
                          @endif
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif
          </div>
        </div>

        {{-- Recent activity --}}
        @if($activity->isNotEmpty())
          <div class="ecs-card mb-4">
            <div class="ecs-card-head"><h6><i class="fa fa-clock-rotate-left me-2 text-secondary"></i>Recent Activity</h6></div>
            <div class="ecs-card-body">
              <ul class="ecs-timeline mb-0">
                @foreach($activity as $a)
                  <li>
                    <div class="small fw-semibold">{{ $a->description }}</div>
                    <div class="text-muted" style="font-size:.75rem;">{{ $a->created_at?->format('d M Y, h:i A') }}{{ $a->user?->name ? ' · ' . $a->user->name : '' }}</div>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>
        @endif
      </div>

      {{-- ===================== SIDEBAR ===================== --}}
      <div class="col-lg-4">

        {{-- Certificate file (upload / replace / remove handled by the page script) --}}
        <div class="ecs-card mb-4 ec-show-cert-card" id="ec_show_cert_card" data-cert-id="{{ $certificate->id }}">
          <div class="ecs-card-head">
            <h6><i class="fa fa-file-contract me-2 text-primary"></i>Certificate File</h6>
            @if($hasFile)
              <span class="ecs-pill {{ $isCertZip ? 'ecs-pill-amber' : 'ecs-pill-green' }}">{{ $isCertZip ? 'ZIP archive' : 'Attached' }}</span>
            @else
              <span class="ecs-pill ecs-pill-red">Missing</span>
            @endif
          </div>
          <div class="ecs-card-body">
            <input type="file" class="d-none ec-show-file-input" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx,.zip,.rar,.7z,.kml,.kmz,.t02,.gpx,.geojson,.dwg,.dxf">
            @if($hasFile)
              <div class="ecs-file">
                <div class="ecs-file-ic {{ $isCertZip ? 'is-zip' : '' }}"><i class="bi {{ $isCertZip ? 'bi-file-earmark-zip-fill' : 'bi-file-earmark-pdf-fill' }}"></i></div>
                <div class="min-w-0 flex-grow-1">
                  <div class="fw-semibold small text-truncate" title="{{ $certFileName }}">{{ $certFileName }}</div>
                  <div class="text-muted" style="font-size:.75rem;">{{ $certSizeLabel }}</div>
                </div>
              </div>
              <div class="d-flex gap-2 mt-2">
                <button type="button" class="btn btn-sm btn-outline-info flex-grow-1 btn-view-item"
                        data-file-url="{{ $certUrl }}" data-file-name="{{ $certFileName }}" data-file-size="{{ $certSizeLabel }}"
                        data-doc-name="EC Certificate" data-is-zip="{{ $isCertZip ? '1' : '0' }}">
                  <i class="bi bi-eye me-1"></i> View
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary btn-ec-show-reupload" title="Replace file" aria-label="Replace file"><i class="bi bi-arrow-repeat"></i></button>
                <button type="button" class="btn btn-sm btn-outline-danger btn-ec-show-remove" title="Remove file" aria-label="Remove file"><i class="bi bi-trash3"></i></button>
              </div>
            @else
              <div class="ecs-drop ec-show-dropzone text-center">
                <i class="fa fa-cloud-arrow-up text-primary fa-2x mb-2"></i>
                <div class="small fw-bold">Drag &amp; drop or click to upload the EC letter</div>
                <div class="text-muted" style="font-size:.75rem;">PDF, Word, image or ZIP</div>
                <button type="button" class="btn btn-sm btn-outline-primary mt-2 btn-ec-show-upload"><i class="bi bi-upload me-1"></i> Upload Certificate</button>
              </div>
            @endif
          </div>
        </div>

        {{-- Status & credentials --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head"><h6><i class="fa fa-tag me-2 text-warning"></i>Status</h6></div>
          <div class="ecs-card-body">
            <span class="ecs-pill {{ $stClass }}"><span class="ecs-dot"></span>{{ ucwords(str_replace('_', ' ', $certificate->status)) }}</span>
            @if($certificate->status_notes)
              <div class="ecs-note mt-2 small"><i class="fa fa-comment-dots text-warning me-1"></i>{{ $certificate->status_notes }}</div>
            @endif
            @if($cPariveshEmail || $cParivesh || $cEmail)
              <div class="mt-3 pt-3 border-top">
                <div class="ecs-k mb-2">Portal Credentials</div>
                @if($cPariveshEmail)
                  <div class="ecs-cred">
                    <span class="text-muted small"><i class="fa fa-envelope-open me-1"></i> Parivesh Email</span>
                    <span class="d-flex align-items-center gap-1 min-w-0">
                      <code class="fw-bold text-truncate" style="max-width: 150px;" title="{{ $cPariveshEmail }}">{{ $cPariveshEmail }}</code>
                      <button type="button" class="btn btn-sm btn-outline-secondary ecs-ic-btn" data-cred-action="copy" data-cred-type="ec_certificate" data-cred-id="{{ $certificate->id }}" data-cred-field="parivesh_email" title="Copy" aria-label="Copy Parivesh email"><i class="fa fa-copy"></i></button>
                    </span>
                  </div>
                @endif
                @if($cParivesh)
                  <div class="ecs-cred">
                    <span class="text-muted small"><i class="fa fa-key me-1"></i> Parivesh</span>
                    <span class="d-flex align-items-center gap-1">
                      <code class="fw-bold" id="ec_parivesh_pass">••••••••••</code>
                      <button type="button" class="btn btn-sm btn-outline-secondary ecs-ic-btn" data-cred-action="toggle" data-cred-type="ec_certificate" data-cred-id="{{ $certificate->id }}" data-cred-field="parivesh_password" data-cred-target="#ec_parivesh_pass" title="Show / hide" aria-label="Show or hide Parivesh password"><i class="fa fa-eye"></i></button>
                      <button type="button" class="btn btn-sm btn-outline-secondary ecs-ic-btn" data-cred-action="copy" data-cred-type="ec_certificate" data-cred-id="{{ $certificate->id }}" data-cred-field="parivesh_password" title="Copy" aria-label="Copy Parivesh password"><i class="fa fa-copy"></i></button>
                    </span>
                  </div>
                @endif
                @if($cEmail)
                  <div class="ecs-cred">
                    <span class="text-muted small"><i class="fa fa-lock me-1"></i> Email</span>
                    <span class="d-flex align-items-center gap-1">
                      <code class="fw-bold" id="ec_email_pass">••••••••••</code>
                      <button type="button" class="btn btn-sm btn-outline-secondary ecs-ic-btn" data-cred-action="toggle" data-cred-type="ec_certificate" data-cred-id="{{ $certificate->id }}" data-cred-field="email_password" data-cred-target="#ec_email_pass" title="Show / hide" aria-label="Show or hide email password"><i class="fa fa-eye"></i></button>
                      <button type="button" class="btn btn-sm btn-outline-secondary ecs-ic-btn" data-cred-action="copy" data-cred-type="ec_certificate" data-cred-id="{{ $certificate->id }}" data-cred-field="email_password" title="Copy" aria-label="Copy email password"><i class="fa fa-copy"></i></button>
                    </span>
                  </div>
                @endif
              </div>
            @endif
          </div>
        </div>

        {{-- Communication --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head"><h6><i class="fa fa-paper-plane me-2 text-info"></i>Applicant Communication</h6></div>
          <div class="ecs-card-body">
            @if($certificate->recipient_email || $certificate->recipient_phone || $certificate->communication_note)
              @if($certificate->recipient_email)<div class="small mb-1"><i class="fa fa-envelope text-muted me-2"></i>{{ $certificate->recipient_email }}</div>@endif
              @if($certificate->recipient_phone)<div class="small mb-1"><i class="fa fa-phone text-muted me-2"></i>{{ $certificate->recipient_phone }}</div>@endif
              @if($certificate->communication_note)<div class="ecs-note small mt-2">{{ $certificate->communication_note }}</div>@endif
            @else
              <div class="text-muted small">Not recorded.</div>
            @endif
          </div>
        </div>

        {{-- Team --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head"><h6><i class="fa fa-users me-2 text-primary"></i>Handling Team</h6></div>
          <div class="ecs-card-body">
            @forelse($handlers as $h)
              <div class="d-flex justify-content-between align-items-start gap-2 {{ !$loop->last ? 'mb-2 pb-2 border-bottom' : '' }}">
                <div class="min-w-0"><div class="fw-semibold small">{{ $h->name }}</div>@if($h->notes)<div class="text-muted" style="font-size:.75rem;">{{ $h->notes }}</div>@endif</div>
                <span class="ecs-pill ecs-pill-slate flex-shrink-0">{{ $h->role }}</span>
              </div>
            @empty
              <div class="text-muted small">No team members added.</div>
            @endforelse
          </div>
        </div>

        {{-- Billing --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head"><h6><i class="fa fa-receipt me-2 text-success"></i>Billing</h6></div>
          <div class="ecs-card-body">
            @if($certificate->isFree())
              <div class="ecs-free">
                <div class="fw-semibold"><i class="fa fa-gift me-1"></i>Fee waived (Free)</div>
                <div class="small mt-1">Quoted {{ (float) $certificate->waived_amount > 0 ? '₹ ' . inr((float) $certificate->waived_amount) : 'value not entered' }}{{ $certificate->waivedByUser ? ' · by ' . $certificate->waivedByUser->name : '' }}{{ $certificate->waived_at ? ' · ' . $certificate->waived_at->format('d M Y') : '' }}</div>
                @if($certificate->waiver_reason)<div class="small mt-1">{{ $certificate->waiver_reason }}</div>@endif
              </div>
            @else
              <div class="ecs-row"><span>Fee</span><strong>₹ {{ inr((float) $certificate->product_value) }}</strong></div>
              <div class="ecs-row"><span>Paid</span><strong class="text-success">₹ {{ inr((float) $certificate->paid_amount) }}</strong></div>
              <div class="ecs-row"><span>Pending</span><strong class="{{ (float) $certificate->pending_amount > 0 ? 'text-danger' : 'text-success' }}">₹ {{ inr((float) $certificate->pending_amount) }}</strong></div>
              <div class="ecs-row"><span>Status</span><span class="ecs-pill {{ $certificate->payment_status === 'paid' ? 'ecs-pill-green' : ($certificate->payment_status === 'partial' ? 'ecs-pill-amber' : 'ecs-pill-red') }}">{{ ucfirst($certificate->payment_status ?: 'pending') }}</span></div>
              @if($paymentNote)<div class="ecs-note small mt-2">{{ $paymentNote }}</div>@endif
            @endif
          </div>
        </div>

        {{-- Next stage --}}
        <div class="ecs-card mb-4">
          <div class="ecs-card-head"><h6><i class="fa fa-route me-2 text-primary"></i>Next Stage</h6></div>
          <div class="ecs-card-body d-grid gap-2">
            @if($linkedDgps)
              <a href="{{ $linkedDgps->isDraft() && \App\Http\Middleware\DraftAccess::canResume('dgps') ? route('dgps-survey.step', ['step' => 1, 'resume' => $linkedDgps->id]) : route('dgps-survey.show', $linkedDgps->id) }}" class="btn btn-outline-info btn-sm">
                <i class="fa fa-map-marker-alt me-1"></i> {{ $linkedDgps->isDraft() && \App\Http\Middleware\DraftAccess::canResume('dgps') ? 'Resume' : 'Open' }} DGPS Survey ({{ $linkedDgps->survey_no }})
              </a>
            @elseif(auth()->user()->can('ec_certificate.edit') || \App\Services\ApplicationEditAccess::workflowButton('ec_certificate', $certificate))
              <button type="button" class="btn btn-primary btn-sm btn-trigger-move-dgps-from-ec"
                      data-action="{{ route('ec-certificate.moveToDgps', $certificate->id) }}" data-ref="{{ $certificate->ec_ref_no }}">
                <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS Survey
              </button>
            @endif
            <a href="{{ $complianceUrl }}" class="btn btn-outline-success btn-sm"><i class="fa fa-clipboard-check me-1"></i> Start Compliance Filing</a>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

{{-- Dynamic Update EC Certificate Status Modal --}}
{{-- Dynamic Update EC Certificate Status Modal (UI/UX Pro Max Enhanced) --}}
<style>
  #modalUpdateCertStatus .modal-content {
    border-radius: 16px;
    border: none;
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalUpdateCertStatus .modal-header {
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalUpdateCertStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #10B981 50%, #059669 100%);
  }
  #modalUpdateCertStatus .status-icon-wrapper {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: rgba(15, 30, 77, 0.08);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #0F1E4D;
    font-size: 1.25rem;
    flex-shrink: 0;
  }
  #modalUpdateCertStatus .preset-status-btn {
    font-size: 0.76rem;
    font-weight: 500;
    padding: 0.32rem 0.65rem;
    border-radius: 8px;
    transition: all 0.15s ease-in-out;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #334155;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
  }
  #modalUpdateCertStatus .preset-status-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalUpdateCertStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalUpdateCertStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalUpdateCertStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    color: #475569;
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalUpdateCertStatus .quick-note-chip:hover {
    background: #e2e8f0;
    border-color: #94a3b8;
    color: #0F1E4D;
  }
  #modalUpdateCertStatus .form-control:focus {
    border-color: #0F1E4D;
    box-shadow: 0 0 0 3px rgba(15, 30, 77, 0.12);
  }
  #modalUpdateCertStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalUpdateCertStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }
</style>

<div class="modal fade" id="modalUpdateCertStatus" tabindex="-1" aria-labelledby="modalUpdateCertStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formCertShowUpdateStatus" action="{{ route('ec-certificate.status', $certificate->id) }}">
        @csrf
        
        {{-- Modal Header --}}
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-stamp"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalUpdateCertStatusLabel" style="color:#0F1E4D; font-size:1.15rem;">
                Update EC Certificate Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background:#f1f5f9; color:#0F1E4D; border:1px solid #e2e8f0; font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i>{{ $certificate->certificate_no }}
                </span>
                <span class="text-dark small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem;">
                  <i class="fa fa-building me-1 opacity-50"></i>{{ $certificate->customer?->company_name ?: ($certificate->customer?->customer_name ?: 'Applicant') }}
                </span>
              </div>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        {{-- Modal Body --}}
        <div class="modal-body p-4 pt-3">
          
          {{-- Live Status Badge Preview Card --}}
          <div class="p-3 mb-3 rounded-3 border" style="background:#f8fafc; border-color:#e2e8f0 !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-uppercase fw-bold text-muted" style="font-size:0.68rem; letter-spacing:0.05em;">
                <i class="fa fa-eye me-1 text-primary"></i>Live Badge Preview
              </span>
              <span class="text-muted" style="font-size:0.7rem;">Real-time dossier appearance</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span id="cert_show_live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                {{ ucwords(str_replace('_', ' ', $certificate->status)) }}
              </span>
              <span class="text-dark small ms-auto" id="cert_show_live_status_category_hint" style="font-size:0.72rem;">Current Status</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="cert_show_status_input" class="form-label fw-bold small text-dark mb-0">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0 text-muted" style="border-color:#cbd5e1;">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="cert_show_status_input" class="form-control border-start-0 ps-1"
                     list="cert_show_status_suggestions" value="{{ $certificate->status }}" placeholder="e.g. active, expired, dispatch pending..."
                     required autocomplete="off" style="border-color:#cbd5e1; font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 bg-white text-muted" type="button" id="cert_show_btn_clear_status" title="Clear input" style="border-color:#cbd5e1;">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="cert_show_status_suggestions">
              <option value="active">Active</option>
              <option value="expired">Expired</option>
              <option value="surrendered">Surrendered</option>
              <option value="revoked">Revoked</option>
              <option value="call not picked">Call Not Picked</option>
              <option value="dispatch pending">Dispatch Pending</option>
              <option value="client collected">Client Collected</option>
              <option value="renewal under process">Renewal Under Process</option>
              <option value="original copy pending">Original Copy Pending</option>
            </datalist>
          </div>

          {{-- Categorized Preset Pills --}}
          <div class="mb-3">
            {{-- Workflow Milestones --}}
            <div class="mb-2">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-diagram-project me-1 text-primary"></i>Statutory Certificate Stages
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="cert_show_group_workflow_presets">
                <button type="button" class="preset-status-btn" data-value="active">
                  <i class="fa fa-circle-check text-success"></i>Active
                </button>
                <button type="button" class="preset-status-btn" data-value="expired">
                  <i class="fa fa-calendar-xmark text-danger"></i>Expired
                </button>
                <button type="button" class="preset-status-btn" data-value="surrendered">
                  <i class="fa fa-hand-holding-hand text-warning"></i>Surrendered
                </button>
                <button type="button" class="preset-status-btn" data-value="revoked">
                  <i class="fa fa-ban text-danger"></i>Revoked
                </button>
              </div>
            </div>

            {{-- Operational Delays & Follow-ups --}}
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups & Handover
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="cert_show_group_operational_presets">
                <button type="button" class="preset-status-btn" data-value="call not picked">
                  <i class="fa fa-phone-slash text-danger"></i>Call Not Picked
                </button>
                <button type="button" class="preset-status-btn" data-value="dispatch pending">
                  <i class="fa fa-truck-fast text-info"></i>Dispatch Pending
                </button>
                <button type="button" class="preset-status-btn" data-value="client collected">
                  <i class="fa fa-handshake text-success"></i>Client Collected
                </button>
                <button type="button" class="preset-status-btn" data-value="renewal under process">
                  <i class="fa fa-arrows-rotate text-primary"></i>Renewal in Process
                </button>
                <button type="button" class="preset-status-btn" data-value="original copy pending">
                  <i class="fa fa-file-lines text-warning"></i>Original Pending
                </button>
              </div>
            </div>
          </div>

          {{-- Follow-up Remarks & Call Log --}}
          <div class="mb-2">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="cert_show_status_notes" class="form-label fw-bold small text-dark mb-0">
                Status Remarks & Handover Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="text-dark small" id="cert_show_notes_counter" style="font-size:0.72rem;">{{ strlen($certificate->status_notes ?? '') }} / 1000</span>
            </div>
            <textarea name="status_notes" id="cert_show_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter courier dispatch tracking, client signature handover, follow-up call notes..."
                      style="border-color:#cbd5e1; font-size:0.86rem; line-height:1.5;">{{ $certificate->status_notes }}</textarea>

            {{-- Quick Chip Inserts for Notes --}}
            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="text-dark small me-1" style="font-size:0.7rem;"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Original hardcopy EC certificate dispatched via registered post.">+ Dispatched</button>
              <button type="button" class="quick-note-chip" data-text="Certificate physically handed over to authorized applicant representative.">+ Handed Over</button>
              <button type="button" class="quick-note-chip" data-text="Called client to collect original clearance order; line busy.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="EC validity renewal application initiated with SEIAA.">+ Renewal Initiated</button>
            </div>
          </div>

        </div>

        {{-- Modal Footer --}}
        <div class="modal-footer border-0 pt-0 pb-4 px-4 bg-transparent d-flex justify-content-between align-items-center">
          <div class="text-dark small" style="font-size:0.72rem;">
            <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Ctrl</kbd> + <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Enter</kbd> to save
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" style="font-weight:500; font-size:0.85rem;">Cancel</button>
            <button type="submit" class="btn btn-save-status shadow-sm" id="cert_show_btn_submit_status">
              <i class="fa fa-floppy-disk me-1"></i> Update Status
            </button>
          </div>
        </div>

      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const modalCertShowStatus = document.getElementById('modalUpdateCertStatus');
  const formCertShowStatus = document.getElementById('formCertShowUpdateStatus');
  const inputStatus = document.getElementById('cert_show_status_input');
  const textareaNotes = document.getElementById('cert_show_status_notes');
  const liveBadge = document.getElementById('cert_show_live_status_badge');
  const liveCategoryHint = document.getElementById('cert_show_live_status_category_hint');
  const notesCounter = document.getElementById('cert_show_notes_counter');
  const btnClear = document.getElementById('cert_show_btn_clear_status');
  const btnSubmit = document.getElementById('cert_show_btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalUpdateCertStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalUpdateCertStatus .quick-note-chip');

  function renderCertShowLiveStatus(rawStatus) {
    if (!liveBadge) return;
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Active';
    
    liveBadge.textContent = formatted;

    if (['active', 'client collected', 'approved'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: Active';
    } 
    else if (['renewal under process', 'dispatch pending'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: In Progress';
    } 
    else if (['expired', 'surrendered', 'revoked', 'call not picked'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Alert: Status Flagged';
    } 
    else if (['original copy pending'].includes(s)) {
      liveBadge.style.background = '#fef3c7';
      liveBadge.style.color = '#92400e';
      liveBadge.style.border = '1px solid #fcd34d';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Action: Pending Step';
    } 
    else {
      liveBadge.style.background = '#fef3c7';
      liveBadge.style.color = '#92400e';
      liveBadge.style.border = '1px solid #fcd34d';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Custom Status';
    }

    presetButtons.forEach(btn => {
      if (btn.dataset.value.toLowerCase() === s) {
        btn.classList.add('active-preset');
      } else {
        btn.classList.remove('active-preset');
      }
    });
  }

  function updateCertShowNotesCounter() {
    if (textareaNotes && notesCounter) {
      notesCounter.textContent = textareaNotes.value.length + ' / 1000';
    }
  }

  if (inputStatus) {
    renderCertShowLiveStatus(inputStatus.value);
    inputStatus.addEventListener('input', function() {
      renderCertShowLiveStatus(this.value);
    });
  }

  if (modalCertShowStatus) {
    modalCertShowStatus.addEventListener('shown.bs.modal', function() {
      if (inputStatus) inputStatus.focus();
    });
  }

  if (btnClear && inputStatus) {
    btnClear.addEventListener('click', function() {
      inputStatus.value = '';
      inputStatus.focus();
      renderCertShowLiveStatus('');
    });
  }

  presetButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      if (inputStatus) {
        inputStatus.value = this.dataset.value;
        renderCertShowLiveStatus(this.dataset.value);
        inputStatus.focus();
      }
    });
  });

  noteChips.forEach(chip => {
    chip.addEventListener('click', function() {
      const textToAppend = this.dataset.text;
      if (textareaNotes) {
        if (textareaNotes.value.trim() === '') {
          textareaNotes.value = textToAppend;
        } else {
          textareaNotes.value = textareaNotes.value.trim() + ' ' + textToAppend;
        }
        updateCertShowNotesCounter();
        textareaNotes.focus();
      }
    });
  });

  if (textareaNotes) {
    textareaNotes.addEventListener('input', updateCertShowNotesCounter);
  }

  if (formCertShowStatus) {
    formCertShowStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        if (btnSubmit) btnSubmit.click();
      }
    });

    formCertShowStatus.addEventListener('submit', function() {
      if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
      }
    });
  }

  // EC Certificate Dossier Show: Upload, Drag & Drop, Re-upload, Remove, and View handlers
  function uploadEcShowCertFile(file) {
    if (!file) return;
    const card = document.getElementById('ec_show_cert_card');
    const certId = card ? card.dataset.certId : '{{ $certificate->id }}';

    const formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('certificate_id', certId);
    formData.append('document_type', 'certificate');
    formData.append('file', file);

    const btn = card ? card.querySelector('.btn-ec-show-upload, .btn-ec-show-reupload') : null;
    if (btn) {
      btn.disabled = true;
      btn.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i> Uploading...';
    }

    fetch('{{ route("ec-certificate.upload") }}', {
      method: 'POST',
      body: formData,
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    })
    .then(r => r.json())
    .then(res => {
      if (res.status === 1 || res.success) {
        window.location.reload();
      } else {
        GTMS.alert(res.message || 'Certificate upload failed');
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-upload me-1"></i> Upload Certificate';
        }
      }
    })
    .catch(err => {
      console.error(err);
      GTMS.alert('Network error while uploading certificate.');
      if (btn) {
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-upload me-1"></i> Upload Certificate';
      }
    });
  }

  // Drag & drop on dossier card & dropzone
  const certCard = document.getElementById('ec_show_cert_card');
  if (certCard) {
    certCard.addEventListener('dragover', function(e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.add('row-dragover');
    });
    certCard.addEventListener('dragleave', function(e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.remove('row-dragover');
    });
    certCard.addEventListener('drop', function(e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.remove('row-dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        uploadEcShowCertFile(e.dataTransfer.files[0]);
      }
    });

    // File input trigger
    const certInput = certCard.querySelector('.ec-show-file-input');
    certCard.addEventListener('click', function(e) {
      if (e.target.closest('.btn-ec-show-upload, .btn-ec-show-reupload, .ec-show-dropzone')) {
        if (certInput) certInput.click();
      }
    });

    if (certInput) {
      certInput.addEventListener('change', function() {
        if (this.files && this.files[0]) {
          uploadEcShowCertFile(this.files[0]);
        }
      });
    }

    // Remove handler
    const btnRemove = certCard.querySelector('.btn-ec-show-remove');
    if (btnRemove) {
      btnRemove.addEventListener('click', async function(e) {
        e.preventDefault();
        e.stopPropagation();
        if (!await GTMS.confirm('Are you sure you want to remove the certificate file?')) return;

        btnRemove.disabled = true;
        btnRemove.innerHTML = '<i class="spinner-border spinner-border-sm"></i>';

        const formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('certificate_id', '{{ $certificate->id }}');
        formData.append('document_type', 'certificate');

        fetch('{{ route("ec-certificate.remove") }}', {
          method: 'POST',
          body: formData,
          headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
          }
        })
        .then(r => r.json())
        .then(res => {
          if (res.status === 1 || res.success) {
            window.location.reload();
          } else {
            GTMS.alert(res.message || 'Failed to remove certificate file');
            btnRemove.disabled = false;
            btnRemove.innerHTML = '<i class="bi bi-trash3"></i>';
          }
        })
        .catch(err => {
          console.error(err);
          GTMS.alert('Network error while removing certificate file');
          btnRemove.disabled = false;
          btnRemove.innerHTML = '<i class="bi bi-trash3"></i>';
        });
      });
    }
  }

  // GtmsOpenWith viewer trigger
  document.addEventListener('click', function(e) {
    const viewBtn = e.target.closest('.btn-view-item');
    if (viewBtn && typeof window.GtmsOpenWith !== 'undefined') {
      e.preventDefault();
      window.GtmsOpenWith.open({
        url: viewBtn.dataset.fileUrl,
        name: viewBtn.dataset.fileName,
        size: viewBtn.dataset.fileSize,
        docName: viewBtn.dataset.docName,
        isZip: viewBtn.dataset.isZip === '1' || viewBtn.dataset.isZip === 1
      });
    }
  });

  // Move to DGPS Survey handler
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-trigger-move-dgps-from-ec');
    if (!btn) return;
    e.preventDefault();

    const actionUrl = btn.getAttribute('data-action') || '{{ route("ec-certificate.moveToDgps", $certificate->id) }}';
    const ecRef = btn.getAttribute('data-ref') || '{{ $certificate->ec_ref_no }}';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    const proceedWithMove = function() {
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Promoting...';

      fetch(actionUrl, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        }
      })
      .then(function(res) {
        if (!res.ok) {
          return res.json().then(function(j) { throw new Error(j.message || 'Promotion to DGPS Survey failed.'); });
        }
        return res.json();
      })
      .then(function(data) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        if (data.status === 1 || data.success) {
          if (data.stay_on_source) return GTMS.alert(data.message, 'success').then(() => location.reload());
          if (typeof Swal !== 'undefined') {
            const alertHtml = '' +
              '<div class="gtms-compact-gate-body text-start mt-1">' +
                '<div class="p-2 px-3 rounded mb-2" style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534; font-size:0.83rem; line-height:1.45;">' +
                  '<i class="bi bi-check-circle-fill text-success me-1"></i> ' +
                  (data.already_moved ? 'EC Certificate is already linked to <strong>DGPS Land Survey</strong>.' : 'EC Certificate concession successfully transitioned to <strong>DGPS Land Survey</strong> domain queue.') +
                '</div>' +
                '<div class="p-2 px-3 rounded mb-2" style="background:#f8fafc; border:1px solid #e2e8f0; font-size:0.8rem;">' +
                  '<div class="d-flex justify-content-between mb-1">' +
                    '<span class="text-muted">Universal Common ID:</span>' +
                    '<strong class="font-monospace text-primary">' + (data.common_id || '-') + '</strong>' +
                  '</div>' +
                  '<div class="d-flex justify-content-between mb-1">' +
                    '<span class="text-muted">DGPS Survey Request No:</span>' +
                    '<strong class="font-monospace text-success">' + (data.survey_no || 'DGPS Survey') + '</strong>' +
                  '</div>' +
                  '<div class="d-flex justify-content-between">' +
                    '<span class="text-muted">Verified Documents Cloned:</span>' +
                    '<strong class="text-dark">EC Certificate &amp; Concession Maps</strong>' +
                  '</div>' +
                '</div>' +
                '<div class="text-muted text-center" style="font-size:0.75rem;">' +
                  '<i class="bi bi-info-circle me-1"></i> You will remain on this EC Certificate Dossier. Page will reload to update status.' +
                '</div>' +
              '</div>';

            Swal.fire({
              icon: 'success',
              title: data.already_moved ? 'Linked to DGPS Survey' : 'Moved to DGPS Land Survey',
              html: alertHtml,
              showCancelButton: true,
              confirmButtonText: '<i class="bi bi-check2 me-1"></i> Stay on EC Certificate',
              cancelButtonText: '<i class="bi bi-box-arrow-up-right me-1"></i> Open DGPS Survey',
              confirmButtonColor: '#0F1E4D',
              cancelButtonColor: '#2563eb',
              allowOutsideClick: false,
              customClass: {
                popup: 'gtms-gate-swal-compact'
              }
            }).then(function(result) {
              if (result.isConfirmed) {
                window.location.reload();
              } else if (result.dismiss === Swal.DismissReason.cancel) {
                window.location.href = data.redirect || '{{ route("dgps-survey.index") }}';
              } else {
                window.location.reload();
              }
            });
          } else {
            GTMS.alert(data.message || 'Moved to DGPS Land Survey!', 'success').then(() => window.location.reload());
          }
        } else {
          GTMS.alert(data.message || 'Failed to move to DGPS Survey.');
        }
      })
      .catch(function(err) {
        btn.disabled = false;
        btn.innerHTML = origHtml;
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'warning',
            title: 'Action Notice',
            text: err.message,
            confirmButtonColor: '#0F1E4D'
          });
        } else {
          GTMS.alert(err.message);
        }
      });
    };

    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Move to DGPS Land Survey?',
        html: '<div class="text-start small p-2">' +
                '<p>Promote Concession under EC Certificate <strong>' + ecRef + '</strong> to the <strong>DGPS Department</strong> for geodetic boundary demarcation.</p>' +
                '<ul class="text-muted ps-3 mb-0">' +
                  '<li>Auto-creates DGPS Survey Dossier with sequential tracking code</li>' +
                  '<li>Carries over Applicant entity, concession extent & location</li>' +
                  '<li>Clones issued EC Certificate document & coordinates</li>' +
                '</ul>' +
              '</div>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#0F1E4D',
        cancelButtonColor: '#6c757d',
        confirmButtonText: '<i class="bi bi-rocket-takeoff me-1"></i> Proceed & Move to DGPS',
        cancelButtonText: 'Cancel'
      }).then(function(result) {
        if (result.isConfirmed) {
          proceedWithMove();
        }
      });
    }
  });
});
</script>
@endsection
