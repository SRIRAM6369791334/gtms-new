@extends('layouts.app')
@section('title', 'Drone Volumetric Survey Dossier — ' . $survey->survey_no)
@section('main_content')
@include('layouts.partials.workspace_theme')

@php
  $docRows = collect($docGroups)->flatMap(fn ($g) => $g['docs']);
  $totalDocsCount = $docRows->where('uploaded', true)->count();

  // Status mapping
  $status = $survey->survey_status ?: 'scheduled';
  $pStatus = $survey->payment_status ?: 'pending';
  $productVal = (float)($survey->product_value ?? 0);
  $paidAmt = (float)($survey->paid_amount ?? 0);
  $pendingAmt = (float)($survey->pending_amount ?? max(0, $productVal - $paidAmt));
  $volCbm = $survey->extracted_volume_cbm !== null && $survey->extracted_volume_cbm !== '' ? (float)$survey->extracted_volume_cbm : null;
  $leaseArea = $survey->lease_area;
  $leaseAreaDisplay = !empty($leaseArea) ? (is_numeric($leaseArea) ? number_format((float)$leaseArea, 2) . ' Ha' : $leaseArea . ' Ha') : '—';

  $pilotName = $survey->drone_pilot_name ?: ($survey->handlers->firstWhere('role', 'DGCA Certified Drone Pilot')?->name ?: ($survey->handlers->first()?->name ?: '—'));
  $pilotRpc = $survey->pilot_rpc_no ?: '—';
  $droneModel = $survey->drone_model ?: '—';
  $droneUin = $survey->drone_uin_no ?: '—';
  $altitude = $survey->altitude_meters !== null && $survey->altitude_meters !== '' ? (is_numeric($survey->altitude_meters) ? number_format((float)$survey->altitude_meters, 0) : $survey->altitude_meters) : null;
  $gsd = $survey->gsd_cm_px !== null && $survey->gsd_cm_px !== '' ? (is_numeric($survey->gsd_cm_px) ? number_format((float)$survey->gsd_cm_px, 1) : $survey->gsd_cm_px) : null;
  $processingEngine = $survey->deliverable_files_path ?: '—';

  $customer = $survey->customer;
  $applicantName = $customer?->company_name ?: ($customer?->customer_name ?: ($survey->applicant_name ?: '—'));
  $mimasNo = $customer?->mimas_no ?: '—';
  $primaryPhone = $customer?->mobile_num ?: ($survey->primary_phone ?: '—');
  $secondaryPhone = $customer?->secondary_mobile_num ?: ($survey->secondary_phone ?: '—');
  $location = $survey->location && $survey->location !== 'Quarry Site' ? $survey->location : ($customer?->address ?: ($customer?->district?->name ?: '—'));
  $districtName = $customer?->district?->name ?: ($survey->leaseApplication?->district?->name ?? '—');

  $uploadedCatalogCount = $totalDocsCount;
  $expectedDocsCount = $docRows->count();
  $completionPct = $expectedDocsCount ? round(($uploadedCatalogCount / $expectedDocsCount) * 100) : 0;
@endphp

<!-- DOSSIER DESIGN SYSTEM STYLES (PRECISE SPACING, HARMONIZED PADDING & ALIGNMENT TOKENS) -->
<style>
  :root, body:not([data-theme-version="dark"]) {
    --ds-bg: #f8fafc;
    --ds-card-bg: #ffffff;
    --ds-card-header: #f8fafc;
    --ds-card-border: #e2e8f0;
    --ds-card-shadow: 0 1px 3px rgba(15, 23, 42, 0.05), 0 1px 2px rgba(15, 23, 42, 0.02);
    --ds-text-title: #0F1E4D;
    --ds-text-body: #1e293b;
    --ds-text-muted: #64748b;
    --ds-navy: #0F1E4D;
    --ds-navy-soft: #eff6ff;
    --ds-navy-border: #bfdbfe;
    --ds-tile-bg: #f8fafc;
    --ds-tile-border: #e2e8f0;
    --ds-table-hover: #f1f5f9;
  }

  body[data-theme-version="dark"],
  [data-theme-version="dark"] {
    --ds-bg: #121316;
    --ds-card-bg: #1a1c23;
    --ds-card-header: #21242d;
    --ds-card-border: #2c303c;
    --ds-card-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
    --ds-text-title: #f8fafc;
    --ds-text-body: #e2e8f0;
    --ds-text-muted: #94a3b8;
    --ds-navy: #60a5fa;
    --ds-navy-soft: rgba(59, 130, 246, 0.15);
    --ds-navy-border: rgba(59, 130, 246, 0.35);
    --ds-tile-bg: #21242d;
    --ds-tile-border: #2e3444;
    --ds-table-hover: #262934;
  }

  #gtms-drone-dossier-page {
    background-color: var(--ds-bg);
    min-height: 100vh;
  }

  #drone_deliverables {
    scroll-margin-top: 90px;
    transition: box-shadow 0.25s ease, border-color 0.25s ease;
  }
  #drone_deliverables.is-highlighted {
    border-color: #2563eb !important;
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.16) !important;
  }

  /* Universal Dossier Card with Exact Synchronized Padding */
  #gtms-drone-dossier-page .dossier-card {
    background: var(--ds-card-bg);
    border: 1px solid var(--ds-card-border);
    border-radius: 12px;
    box-shadow: var(--ds-card-shadow);
    margin-bottom: 1.25rem;
    height: auto !important;
    overflow: hidden;
  }

  #gtms-drone-dossier-page .dossier-card-header {
    background: var(--ds-card-header);
    border-bottom: 1px solid var(--ds-card-border);
    padding: 0.95rem 1.25rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  #gtms-drone-dossier-page .dossier-card-body {
    padding: 1.25rem;
  }

  /* Breadcrumb Navigation */
  #gtms-drone-dossier-page .breadcrumb-nav {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8rem;
    color: var(--ds-text-muted);
    margin-bottom: 0.5rem;
  }
  #gtms-drone-dossier-page .breadcrumb-nav a {
    color: var(--ds-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
  }
  #gtms-drone-dossier-page .breadcrumb-nav a:hover {
    color: #2563eb;
  }

  /* Header Title & Subtitle */
  #gtms-drone-dossier-page .dossier-title {
    font-size: 1.45rem;
    font-weight: 800;
    color: var(--ds-text-title);
    letter-spacing: -0.02em;
    line-height: 1.25;
    margin-bottom: 0.25rem;
  }

  #gtms-drone-dossier-page .dossier-subtitle {
    font-size: 0.84rem;
    color: var(--ds-text-muted);
    margin-bottom: 0;
    line-height: 1.4;
  }

  /* Disciplined Meta Badges (28px height, uniform padding and baseline) */
  #gtms-drone-dossier-page .meta-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    height: 28px;
    padding: 0 0.65rem;
    font-size: 0.76rem;
    font-weight: 600;
    border-radius: 6px;
    line-height: 1;
    white-space: nowrap;
  }

  /* Action Buttons (36px height) */
  #gtms-drone-dossier-page .dossier-btn {
    height: 36px;
    padding: 0 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.82rem;
    font-weight: 600;
    border-radius: 7px;
    white-space: nowrap;
    text-decoration: none;
    transition: all 0.15s ease;
  }
  #gtms-drone-dossier-page .dossier-btn:hover {
    transform: translateY(-1px);
  }

  /* Bento KPI Metric Cards (Uniform 120px height, 20px padding) */
  #gtms-drone-dossier-page .bento-kpi-card {
    background: var(--ds-card-bg);
    border: 1px solid var(--ds-card-border);
    border-radius: 12px;
    padding: 1.15rem 1.25rem;
    box-shadow: var(--ds-card-shadow);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    height: 100%;
    min-height: 118px;
    position: relative;
    overflow: hidden;
  }
  #gtms-drone-dossier-page .bento-kpi-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
  }
  #gtms-drone-dossier-page .kpi-blue::before { background: #2563eb; }
  #gtms-drone-dossier-page .kpi-emerald::before { background: #059669; }
  #gtms-drone-dossier-page .kpi-orange::before { background: #ea580c; }
  #gtms-drone-dossier-page .kpi-purple::before { background: #7c3aed; }

  #gtms-drone-dossier-page .kpi-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
  }
  #gtms-drone-dossier-page .kpi-blue .kpi-icon-box { background: rgba(37, 99, 235, 0.1); color: #2563eb; }
  #gtms-drone-dossier-page .kpi-emerald .kpi-icon-box { background: rgba(5, 150, 105, 0.1); color: #059669; }
  #gtms-drone-dossier-page .kpi-orange .kpi-icon-box { background: rgba(234, 88, 12, 0.1); color: #ea580c; }
  #gtms-drone-dossier-page .kpi-purple .kpi-icon-box { background: rgba(124, 58, 237, 0.1); color: #7c3aed; }

  #gtms-drone-dossier-page .kpi-label {
    font-size: 0.7rem;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--ds-text-muted);
  }
  #gtms-drone-dossier-page .kpi-val {
    font-size: 1.25rem;
    font-weight: 800;
    color: var(--ds-text-title);
    line-height: 1.25;
    margin-top: 0.35rem;
    margin-bottom: 0.25rem;
  }
  #gtms-drone-dossier-page .kpi-sub {
    font-size: 0.76rem;
    color: var(--ds-text-muted);
  }

  /* Exact Mathematical 4-Column CSS Grid (Eliminates Row negative margins) */
  #gtms-drone-dossier-page .specs-grid-4 {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
  }
  @media (max-width: 991px) {
    #gtms-drone-dossier-page .specs-grid-4 { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 575px) {
    #gtms-drone-dossier-page .specs-grid-4 { grid-template-columns: 1fr; }
  }

  /* Data Tiles (Strict height & vertical center alignment) */
  #gtms-drone-dossier-page .data-tile {
    background: var(--ds-tile-bg);
    border: 1px solid var(--ds-tile-border);
    border-radius: 8px;
    padding: 0.7rem 0.85rem;
    min-height: 72px;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  #gtms-drone-dossier-page .tile-label {
    font-size: 0.67rem;
    text-transform: uppercase;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: var(--ds-text-muted);
    margin-bottom: 0.2rem;
    display: block;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  #gtms-drone-dossier-page .tile-val {
    font-size: 0.88rem;
    font-weight: 700;
    color: var(--ds-text-title);
    line-height: 1.3;
    margin: 0;
  }

  /* Folder Containers */
  #gtms-drone-dossier-page .folder-card {
    background: var(--ds-card-bg);
    border: 1px solid var(--ds-card-border);
    border-radius: 9px;
    overflow: hidden;
    margin-bottom: 1.25rem;
  }
  #gtms-drone-dossier-page .folder-header {
    padding: 0.75rem 1.15rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    border-bottom: 1px solid var(--ds-card-border);
  }
  #gtms-drone-dossier-page .folder-blue {
    background: #eff6ff;
    border-bottom-color: #bfdbfe;
  }
  #gtms-drone-dossier-page .folder-emerald {
    background: #f0fdf4;
    border-bottom-color: #bbf7d0;
  }

  /* Deliverable List Rows (Strict 54px min-height, balanced paddings) */
  #gtms-drone-dossier-page .deliverable-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.75rem 1.15rem;
    min-height: 54px;
    border-bottom: 1px solid #f1f5f9;
    gap: 1rem;
    transition: background 0.15s ease;
  }
  #gtms-drone-dossier-page .deliverable-row:last-child {
    border-bottom: none;
  }
  #gtms-drone-dossier-page .deliverable-row:hover {
    background: var(--ds-table-hover);
  }
  #gtms-drone-dossier-page .deliverable-row.row-dragover {
    background: #e0f2fe !important;
    outline: 2px dashed #0284c7 !important;
    outline-offset: -2px;
  }

  /* Category Code Pills */
  #gtms-drone-dossier-page .pill-req { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
  #gtms-drone-dossier-page .pill-mp  { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
  #gtms-drone-dossier-page .pill-ec  { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
  #gtms-drone-dossier-page .pill-log { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
  #gtms-drone-dossier-page .pill-gcp { background: #ecfeff; color: #0e7490; border: 1px solid #a5f3fc; }
  #gtms-drone-dossier-page .pill-ort { background: #f0f9ff; color: #0369a1; border: 1px solid #bae6fd; }
  #gtms-drone-dossier-page .pill-dsm { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
  #gtms-drone-dossier-page .pill-pts { background: #eef2ff; color: #4338ca; border: 1px solid #c7d2fe; }
  #gtms-drone-dossier-page .pill-vol { background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }

  #gtms-drone-dossier-page .doc-code-pill {
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    padding: 0.18rem 0.5rem;
    border-radius: 4px;
    display: inline-block;
    line-height: 1.1;
  }

  /* Unified Deliverable Action Buttons & Badges (30px height) */
  #gtms-drone-dossier-page .item-action-btn,
  #gtms-drone-dossier-page .item-status-pill {
    height: 30px;
    padding: 0 0.75rem;
    font-size: 0.76rem;
    font-weight: 600;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    white-space: nowrap;
    text-decoration: none;
  }

  /* Crew Avatar & Role Badge */
  #gtms-drone-dossier-page .crew-avatar {
    width: 38px;
    height: 38px;
    min-width: 38px;
    border-radius: 50%;
    background: var(--ds-navy-soft);
    color: #2563eb;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    border: 1px solid var(--ds-navy-border);
    flex-shrink: 0;
  }

  /* Downstream Pipeline Banner */
  #gtms-drone-dossier-page .downstream-banner {
    border-radius: 12px;
    background: linear-gradient(135deg, rgba(249, 115, 22, 0.05) 0%, rgba(245, 158, 11, 0.09) 100%);
    border: 1px solid rgba(249, 115, 22, 0.2);
    border-left: 4px solid #ea580c;
    padding: 1.15rem 1.25rem;
  }

  @page { size: A4; margin: 10mm; }
  @media print {
    * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    html, body, #main-wrapper { height: auto !important; overflow: visible !important; background: #fff !important; }
    /* app shell: the logo block, top bar, sidebar and footer are not part of the dossier */
    .nav-header, .header, .dlabnav, .deznav, .footer, #preloader, .dossier-btn, .breadcrumb-nav, .gt-prev-btn { display: none !important; }
    /* the sidebar's left offset must not push the dossier to the right */
    .content-body { margin: 0 !important; padding: 0 !important; min-height: 0 !important; }
    #gtms-drone-dossier-page { background: #fff !important; min-height: auto; padding: 0 !important; }
    #gtms-drone-dossier-page .container-fluid { max-width: 100% !important; padding: 0 !important; }
    .dossier-card { border: 1px solid #ccc !important; box-shadow: none !important; }
    .dossier-card, .data-tile, .folder-card, .gt-prev-wrap, tr { break-inside: avoid; page-break-inside: avoid; }
    .specs-grid-4 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
  }
</style>

<div id="gtms-drone-dossier-page" class="content-body gtms-workspace default-height">
  <div class="container-fluid px-3 px-md-4 pt-2 pb-5">
    {{-- Earlier pipeline stages: read-only view / download --}}
    @include('partials.previous_stage_documents', ['record' => $survey])


    {{-- Breadcrumb Navigation --}}
    <div class="breadcrumb-nav">
      <a href="{{ route('dashboard') }}"><i class="bi bi-house-door me-1"></i>Home</a>
      <span>&bull;</span>
      <a href="{{ route('drone-survey.index') }}">Drone Department</a>
      <span>&bull;</span>
      <span class="text-primary fw-semibold">Photogrammetry Dossier #{{ $survey->survey_no }}</span>
    </div>

    {{-- Executive Header Bar --}}
    <div class="gtms-workspace-heading d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
      <div>
        <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
          {{-- Survey No Badge --}}
          <span class="meta-badge" style="background:#0F1E4D; color:#ffffff;">
            <i class="bi bi-airplane-engines-fill"></i>
            <span class="font-monospace fw-bold">{{ $survey->survey_no }}</span>
          </span>

          {{-- Status Badge --}}
          @php
            $statusStyle = match($status) {
              'completed', 'report_signed' => 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;',
              'deliverables_ready'         => 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;',
              'processing'                 => 'background:#fffbeb; color:#b45309; border:1px solid #fde68a;',
              default                      => 'background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;'
            };
          @endphp
          <span class="meta-badge" style="{{ $statusStyle }}">
            <i class="bi bi-patch-check-fill"></i>
            <span>{{ ucwords(str_replace('_', ' ', $status)) }}</span>
          </span>

          {{-- Airspace Compliance Badge --}}
          <span class="meta-badge" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">
            <i class="bi bi-shield-check"></i>
            <span>DGCA DigitalSky Green Zone</span>
          </span>

          {{-- Flight Date Badge --}}
          <span class="meta-badge" style="background:#f8fafc; color:#334155; border:1px solid #e2e8f0;">
            <i class="bi bi-calendar3"></i>
            <span>Flight: {{ $survey->flight_date ? \Carbon\Carbon::parse($survey->flight_date)->format('d M Y') : date('d M Y') }}</span>
          </span>
        </div>

        <h3 class="dossier-title">Drone Volumetric Survey &amp; Photogrammetry Dossier</h3>
        <p class="dossier-subtitle">High-resolution UAV terrain modeling, DSM cut/fill volumetric computation, and statutory compliance repository.</p>
      </div>

      {{-- Action Buttons Toolbar --}}
      @php
        $docsEditable = $canEditDocs && !in_array($survey->survey_status, ['report_signed', 'completed', 'verified'], true);
      @endphp
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <a href="{{ route('drone-survey.index') }}" class="dossier-btn btn btn-outline-secondary">
          <i class="bi bi-arrow-left"></i>
          <span>Register</span>
        </a>
        <button type="button" onclick="window.print()" class="dossier-btn btn btn-outline-secondary">
          <i class="bi bi-printer"></i>
          <span>Print Dossier</span>
        </button>
        @if($docsEditable)
          <form method="POST" action="{{ route('drone-survey.complete', $survey->id) }}" id="droneCompleteForm" class="d-inline m-0">
            @csrf
            <button type="submit" id="btnCompleteDeliverables" class="dossier-btn border-0"
                    style="background:#059669; color:#ffffff;"
                    title="Verify mandatory deliverables and mark survey as Completed">
              <i class="bi bi-check2-circle"></i>
              <span>Complete Deliverables</span>
            </button>
          </form>
        @elseif(in_array($survey->survey_status, ['report_signed', 'completed', 'verified'], true))
          <span class="dossier-btn" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;">
            <i class="bi bi-lock-fill"></i>
            <span>Completed &amp; Locked</span>
          </span>
        @endif
        @include('pages.corrections.button', ['module'=>'drone', 'record'=>$survey])
        @if(\App\Http\Middleware\DraftAccess::canResume('drone') && (!\App\Services\ApplicationEditAccess::eligible('drone', $survey) || \App\Support\CompletedEdit::allowed()))
        <a href="{{ route('drone-survey.step', ['step' => 1, 'resume' => $survey->id]) }}" class="dossier-btn" style="background:#0F1E4D; color:#ffffff; border:1px solid #0F1E4D;">
          <i class="bi bi-pencil-square"></i>
          <span>Edit Survey{{ $survey->isCompleted() ? ' (Super Admin)' : '' }}</span>
        </a>
        @endif
      </div>
    </div>

    {{-- Top 4-Bento KPI Metric Cards --}}
    <div class="row g-3 mb-4">
      {{-- Card 1: Applicant & Concession --}}
      <div class="col-sm-6 col-lg-3">
        <div class="bento-kpi-card kpi-blue">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="kpi-label">Applicant Concession</span>
            <div class="kpi-icon-box">
              <i class="bi bi-building"></i>
            </div>
          </div>
          <div class="kpi-val text-truncate" title="{{ $applicantName }}">
            {{ $applicantName }}
          </div>
          <div class="kpi-sub d-flex align-items-center gap-1 text-truncate">
            <i class="bi bi-fingerprint text-primary"></i>
            <span>{{ $mimasNo }} &bull; {{ $districtName }}</span>
          </div>
        </div>
      </div>

      {{-- Card 2: Extracted Volumetric Earthwork --}}
      <div class="col-sm-6 col-lg-3">
        <div class="bento-kpi-card kpi-emerald">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="kpi-label">Volumetric Excavation</span>
            <div class="kpi-icon-box">
              <i class="bi bi-box-seam"></i>
            </div>
          </div>
          <div class="kpi-val text-success">
            @if($volCbm !== null)
              {{ number_format($volCbm, 2) }} CBM
            @else
              —
            @endif
          </div>
          <div class="kpi-sub d-flex align-items-center gap-1 text-truncate">
            <i class="bi bi-pin-map-fill text-success"></i>
            <span>Lease Area: {{ $leaseAreaDisplay }} &bull; 3D DSM</span>
          </div>
        </div>
      </div>

      {{-- Card 3: DGCA UAV Hardware & Ground Resolution --}}
      <div class="col-sm-6 col-lg-3">
        <div class="bento-kpi-card kpi-orange">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="kpi-label">UAV Flight Platform</span>
            <div class="kpi-icon-box">
              <i class="bi bi-airplane-engines"></i>
            </div>
          </div>
          <div class="kpi-val text-truncate" title="{{ $droneModel }}">
            {{ $droneModel }}
          </div>
          <div class="kpi-sub d-flex align-items-center gap-1 text-truncate">
            <i class="bi bi-arrow-up-right text-warning"></i>
            <span>{{ $altitude ? $altitude . 'm AGL' : '—' }} &bull; {{ $gsd ? $gsd . ' cm/px GSD' : '—' }}</span>
          </div>
        </div>
      </div>

      {{-- Card 4: Financial Settlement Ledger --}}
      <div class="col-sm-6 col-lg-3">
        <div class="bento-kpi-card kpi-purple">
          <div class="d-flex align-items-center justify-content-between mb-1">
            <span class="kpi-label">Commercial Settlement</span>
            <div class="kpi-icon-box">
              <i class="bi bi-cash-stack"></i>
            </div>
          </div>
          <div class="kpi-val">@if($survey->isFree())<span style="color:#7c3aed;"><i class="fa fa-gift me-1"></i>Free</span>@else₹ {{ inr($productVal) }}@endif</div>
          <div class="kpi-sub d-flex align-items-center gap-1">
            @if($survey->isFree())
              <span class="text-muted" title="{{ $survey->waiver_reason }}">Fee waived (quoted ₹ {{ inr((float) $survey->waived_amount) }}){{ $survey->waivedByUser ? ' by ' . $survey->waivedByUser->name : '' }}</span>
            @elseif($pendingAmt <= 0)
              <span class="text-success fw-bold"><i class="bi bi-shield-check me-1"></i>Fully Settled (₹0 Due)</span>
            @else
              <span class="text-danger fw-bold"><i class="bi bi-exclamation-circle me-1"></i>₹ {{ inr($pendingAmt) }} Balance Due</span>
            @endif
          </div>
        </div>
      </div>
    </div>

    {{-- Main Content Grid: 2 Columns (col-lg-8 / col-lg-4) --}}
    <div class="row g-4 mb-4">

      {{-- PRIMARY COLUMN (LEFT, col-lg-8) --}}
      <div class="col-lg-8">

        {{-- SECTION 1: DGCA FLIGHT OPERATIONS & HARDWARE SPECS (Step 2) --}}
        <div class="dossier-card">
          <div class="dossier-card-header">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-send-fill text-primary fs-5"></i>
              <h5 class="mb-0 fw-bold" style="color:var(--ds-text-title); font-size:1rem;">DGCA Flight Mission Logistics &amp; Aerial Platform Specs</h5>
            </div>
            <span class="badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:0.75rem;">
              <i class="bi bi-award me-1"></i>DGCA Compliant RPIC
            </span>
          </div>
          <div class="dossier-card-body">
            <div class="specs-grid-4 mb-3">
              <div class="data-tile" style="border-left: 3px solid #3b82f6;">
                <span class="tile-label">Flight Date</span>
                <div class="tile-val text-dark">
                  {{ $survey->flight_date ? \Carbon\Carbon::parse($survey->flight_date)->format('d M Y') : '—' }}
                </div>
              </div>
              <div class="data-tile" style="border-left: 3px solid #0F1E4D;">
                <span class="tile-label">Drone Model</span>
                <div class="tile-val font-monospace text-primary text-truncate" title="{{ $droneModel }}">
                  {{ $droneModel }}
                </div>
              </div>
              <div class="data-tile" style="border-left: 3px solid #0284c7;">
                <span class="tile-label">Drone UIN No.</span>
                <div class="tile-val font-monospace text-truncate" title="{{ $droneUin }}">
                  {{ $droneUin }}
                </div>
              </div>
              <div class="data-tile" style="border-left: 3px solid #d97706;">
                <span class="tile-label">Remote Pilot</span>
                <div class="tile-val text-truncate" title="{{ $pilotName }}">
                  {{ $pilotName }}
                </div>
              </div>

              <div class="data-tile" style="border-left: 3px solid #7c3aed;">
                <span class="tile-label">Pilot RPC License</span>
                <div class="tile-val font-monospace text-truncate" title="{{ $pilotRpc }}">
                  {{ $pilotRpc }}
                </div>
              </div>
              <div class="data-tile" style="border-left: 3px solid #06b6d4;">
                <span class="tile-label">Altitude (AGL)</span>
                <div class="tile-val text-dark">
                  {{ $altitude ? $altitude . 'm Above Ground' : '—' }}
                </div>
              </div>
              <div class="data-tile" style="border-left: 3px solid #0d9488;">
                <span class="tile-label">Resolution (GSD)</span>
                <div class="tile-val text-dark">
                  {{ $gsd ? $gsd . ' cm / pixel' : '—' }}
                </div>
              </div>
              <div class="data-tile" style="border-left: 3px solid #10b981;">
                <span class="tile-label">Airspace Clearance</span>
                <div class="tile-val text-success" style="font-size:0.8rem;">
                  <i class="bi bi-check-circle-fill me-1"></i>DigitalSky Green Zone
                </div>
              </div>
            </div>

            @if($survey->flights->count() > 1)
              <div class="table-responsive mb-3">
                <table class="table table-sm align-middle mb-0" id="drone_flights_table">
                  <thead><tr><th class="text-center" style="width:44px;">#</th><th>Flight Date</th><th>Pilot</th><th>RPC No.</th><th>Drone UIN</th><th>Model</th><th>Altitude</th><th>GSD</th></tr></thead>
                  <tbody>
                    @foreach($survey->flights as $fl)
                      <tr>
                        <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                        <td>{{ $fl->flight_date?->format('d M Y') ?: '—' }}</td>
                        <td>{{ $fl->drone_pilot_name ?: '—' }}</td>
                        <td class="font-monospace">{{ $fl->pilot_rpc_no ?: '—' }}</td>
                        <td class="font-monospace">{{ $fl->drone_uin_no ?: '—' }}</td>
                        <td>{{ $fl->drone_model ?: '—' }}</td>
                        <td>{{ $fl->altitude_meters !== null ? rtrim(rtrim(inr((float) $fl->altitude_meters), '0'), '.') . ' m' : '—' }}</td>
                        <td>{{ $fl->gsd_cm_px !== null ? rtrim(rtrim(number_format((float) $fl->gsd_cm_px, 2), '0'), '.') . ' cm/px' : '—' }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @endif

            {{-- Mission Flight Overlap Standard Callout --}}
            <div class="p-3 rounded-3 d-flex align-items-start gap-2" style="background: rgba(37, 99, 235, 0.05); border: 1px solid rgba(37, 99, 235, 0.2); border-left: 3px solid #2563eb;">
              <i class="bi bi-info-circle-fill text-primary fs-5 flex-shrink-0 mt-1"></i>
              <div class="small" style="color: var(--ds-text-body); font-size: 0.82rem; line-height: 1.5;">
                <strong>Mission Flight Overlap Protocol:</strong> Flight path executed with 75% forward and 70% lateral photographic overlap. RTK GNSS base station corrections applied for sub-centimeter georeferencing and dense point cloud bundle adjustment.
              </div>
            </div>
          </div>
        </div>

        {{-- SECTION 2: VOLUMETRIC EXCAVATION & EARTHWORK COMPUTATION (Step 3) --}}
        <div class="dossier-card">
          <div class="dossier-card-header">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-calculator-fill text-success fs-5"></i>
              <h5 class="mb-0 fw-bold" style="color:var(--ds-text-title); font-size:1rem;">Volumetric Earthwork &amp; Stockpile Extraction</h5>
            </div>
            <span class="badge" style="background:#ecfdf5; color:#047857; border:1px solid #a7f3d0; font-size:0.75rem;">
              <i class="bi bi-layers-fill me-1"></i>DSM Differencing
            </span>
          </div>
          <div class="dossier-card-body">
            <div class="specs-grid-4">
              <div class="data-tile" style="border-left: 3px solid #059669;">
                <span class="tile-label">Extracted Volume</span>
                <div class="tile-val text-success fw-bold" style="font-size:1.15rem;">
                  {{ $volCbm !== null ? number_format($volCbm, 2) . ' CBM' : '—' }}
                </div>
                <small class="text-muted" style="font-size:0.72rem;">Cut / fill calculated</small>
              </div>
              <div class="data-tile" style="border-left: 3px solid #2563eb;">
                <span class="tile-label">Processing Engine</span>
                <div class="tile-val font-monospace text-truncate text-primary" title="{{ $processingEngine }}">
                  {{ $processingEngine }}
                </div>
                <small class="text-muted" style="font-size:0.72rem;">Photogrammetry suite</small>
              </div>
              <div class="data-tile" style="border-left: 3px solid #0891b2;">
                <span class="tile-label">Computation Method</span>
                <div class="tile-val text-dark">
                  3D DSM Differencing
                </div>
                <small class="text-muted" style="font-size:0.72rem;">Triangulated surface mesh</small>
              </div>
              <div class="data-tile" style="border-left: 3px solid #7c3aed;">
                <span class="tile-label">Statutory Regulation</span>
                <div class="tile-val text-truncate" title="TNMMCR 1959 Rule 36">
                  TNMMCR 1959 R.36
                </div>
                <small class="text-muted" style="font-size:0.72rem;">Mines &amp; Minerals Rules</small>
              </div>
            </div>
            @foreach ([
                ['extractions', 'Extracted Material', 'Extracted', $survey->extractions],
                ['dumped', 'Dumped Mineral', 'Dumped', $survey->dumpedMinerals],
            ] as [$key, $heading, $kind, $materials])
            @if($materials->isNotEmpty())
              <div class="table-responsive mt-3">
                <h6 class="fw-bold">{{ $heading }}</h6>
                <table class="table table-sm align-middle mb-0" id="drone_{{ $key }}_table">
                  <thead><tr><th class="text-center" style="width:44px;">#</th><th>Mineral</th><th class="text-end">{{ $kind }} Volume (m³)</th><th class="text-end">Bulk Density</th><th class="text-end">{{ $kind }} Volume (MT)</th></tr></thead>
                  <tbody>
                    @foreach($materials as $ex)
                      <tr>
                        <td class="text-center fw-bold text-muted">{{ $loop->iteration }}</td>
                        <td>{{ $ex->mineral_name ?: '—' }}</td>
                        <td class="text-end font-monospace">{{ $ex->volume_cbm !== null ? rtrim(rtrim(number_format((float) $ex->volume_cbm, 3), '0'), '.') : '—' }}</td>
                        <td class="text-end font-monospace">{{ $ex->bulk_density !== null ? rtrim(rtrim(number_format((float) $ex->bulk_density, 4), '0'), '.') : '—' }}</td>
                        <td class="text-end font-monospace fw-bold">{{ $ex->volume_mt !== null ? rtrim(rtrim(number_format((float) $ex->volume_mt, 3), '0'), '.') : '—' }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                  @if($materials->count() > 1)
                    <tfoot><tr class="fw-bold"><td></td><td class="text-end">Total</td><td class="text-end font-monospace">{{ rtrim(rtrim(number_format((float) $materials->sum('volume_cbm'), 3), '0'), '.') }}</td><td></td><td class="text-end font-monospace">{{ rtrim(rtrim(number_format((float) $materials->sum('volume_mt'), 3), '0'), '.') }}</td></tr></tfoot>
                  @endif
                </table>
              </div>
            @endif
            @endforeach
          </div>
        </div>

        {{-- SECTION 3: deliverables — checklist from the document master (module "drone") --}}
        <div class="dossier-card" id="drone_deliverables">
          <div class="dossier-card-header flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-folder-check text-primary fs-5"></i>
              <div>
                <h5 class="mb-0 fw-bold" style="color:var(--ds-text-title); font-size:1rem;">Photogrammetry Deliverables &amp; Requisition Documents</h5>
                <span class="text-muted" style="font-size:0.74rem;">Upload, replace, or verify survey deliverables folder-wise</span>
              </div>
            </div>
            <div class="text-end">
              <span class="fw-bold" id="drone_deliverables_count_text" style="color:var(--ds-text-body); font-size:0.8rem;">@if(in_array($survey->survey_status, ['report_signed', 'completed', 'verified'], true)){{ $uploadedCatalogCount }} uploaded @else{{ $uploadedCatalogCount }} / {{ $expectedDocsCount }} uploaded ({{ $completionPct }}%)@endif</span>
              <div class="progress mt-1 ms-auto" style="height: 7px; width: 145px; border-radius: 999px;">
                <div class="progress-bar bg-success" id="drone_deliverables_progress_bar" role="progressbar" style="width: {{ $completionPct }}%;"></div>
              </div>
            </div>
          </div>
          <div class="dossier-card-body">
            @foreach($docGroups as $g)
              @php
                $gTotal = count($g['docs']);
                $gUploaded = collect($g['docs'])->where('uploaded', true)->count();
              @endphp
              <div class="folder-card {{ $loop->last ? 'mb-0' : '' }} {{ (in_array($survey->survey_status, ['report_signed', 'completed', 'verified'], true) && $gUploaded === 0) ? 'd-print-none' : '' }}">
                <div class="folder-header {{ $gUploaded > 0 && $gUploaded === $gTotal ? 'folder-emerald' : 'folder-blue' }}">
                  <div class="fw-bold small text-uppercase d-flex align-items-center gap-2" style="color:#0F1E4D;">
                    <i class="bi bi-folder2-open"></i>
                    <span>{{ $g['folder']->name }}</span>
                  </div>
                  <span class="badge folder-live-badge {{ $gUploaded > 0 && $gUploaded === $gTotal ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-white text-primary border' }}">
                    {{ $gUploaded }}{{ in_array($survey->survey_status, ['report_signed', 'completed', 'verified'], true) ? '' : ' / ' . $gTotal }} uploaded
                  </span>
                </div>
                <div class="p-3">
                  @include('partials.doc-checklist', [
                    'ownerId' => $survey->id, 'ownerField' => 'survey_id', 'group' => $g['folder']->id, 'groupField' => 'folder_id',
                    'docs' => $g['docs'], 'chunkModule' => 'drone', 'editable' => $canEditDocs, 'allowAdd' => $g['folder']->id > 0,
                    'onlyUploaded' => in_array($survey->survey_status, ['report_signed', 'completed', 'verified'], true),
                    'urls' => [
                      'upload' => route('drone-survey.upload'),
                      'remove' => route('drone-survey.remove'),
                      'req'    => route('drone-survey.documents.requirement'),
                      'custom' => route('drone-survey.documents.custom'),
                    ],
                  ])
                </div>
              </div>
            @endforeach
          </div>
        </div>

      </div>

      {{-- SIDEBAR COLUMN (RIGHT, col-lg-4) --}}
      <div class="col-lg-4">

        {{-- CARD 1: QUARRY CONCESSION & APPLICANT PROFILE (Step 1) --}}
        <div class="dossier-card">
          <div class="dossier-card-header">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-person-badge-fill text-primary"></i>
              <h6 class="mb-0 fw-bold" style="color:var(--ds-text-title); font-size:0.92rem;">Applicant &amp; Quarry Concession</h6>
            </div>
            <span class="badge" style="background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; font-size:10px;">Step 1</span>
          </div>
          <div class="dossier-card-body">
            <div class="p-3 rounded-3 mb-3" style="background:var(--ds-tile-bg); border:1px solid var(--ds-tile-border);">
              <small class="tile-label">Client / Applicant Entity</small>
              <div class="fw-bold text-truncate" style="color:var(--ds-text-title); font-size:0.95rem;" title="{{ $applicantName }}">{{ $applicantName }}</div>
              <small class="text-muted d-block mt-1"><i class="bi bi-person me-1"></i>{{ $customer?->customer_name ?: 'Applicant Representative' }}</small>
            </div>

            <div class="row g-2 mb-3">
              <div class="col-6">
                <div class="data-tile" style="border-left:3px solid #2563eb; padding: 0.65rem 0.75rem;">
                  <span class="tile-label">Customer / MIMAS</span>
                  <div class="tile-val font-monospace text-primary text-truncate" title="{{ $mimasNo }}" style="font-size:0.82rem;">{{ $mimasNo }}</div>
                </div>
              </div>
              <div class="col-6">
                <div class="data-tile" style="border-left:3px solid #059669; padding: 0.65rem 0.75rem;">
                  <span class="tile-label">Lease Extent</span>
                  <div class="tile-val" style="color:var(--ds-text-title); font-size:0.82rem;">{{ $leaseAreaDisplay }}</div>
                </div>
              </div>
            </div>

            <div class="d-flex flex-column gap-1">
              <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="font-size:0.83rem;">
                <span class="text-muted" style="min-width: 120px; flex-shrink: 0;"><i class="bi bi-telephone me-1 text-primary"></i>Primary Phone:</span>
                @if($primaryPhone !== '—')
                  <a href="tel:{{ $primaryPhone }}" class="fw-semibold text-primary text-decoration-none text-end text-truncate ms-2">{{ $primaryPhone }}</a>
                @else
                  <span class="fw-semibold text-muted text-end text-truncate ms-2">—</span>
                @endif
              </div>
              <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="font-size:0.83rem;">
                <span class="text-muted" style="min-width: 120px; flex-shrink: 0;"><i class="bi bi-telephone-plus me-1 text-secondary"></i>Secondary Phone:</span>
                <span class="fw-semibold text-end text-truncate ms-2" style="color:var(--ds-text-body);">{{ $secondaryPhone }}</span>
              </div>
              <div class="d-flex align-items-center justify-content-between py-2 border-bottom" style="font-size:0.83rem;">
                <span class="text-muted" style="min-width: 120px; flex-shrink: 0;"><i class="bi bi-geo-alt me-1 text-danger"></i>Quarry Location:</span>
                <span class="fw-semibold text-end text-truncate ms-2" style="color:var(--ds-text-body);" title="{{ $location }}">{{ $location }}</span>
              </div>
              <div class="d-flex align-items-center justify-content-between py-2" style="font-size:0.83rem;">
                <span class="text-muted" style="min-width: 120px; flex-shrink: 0;"><i class="bi bi-link-45deg me-1 text-info"></i>Linked Records:</span>
                @php $lnk = 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe; text-decoration:none;'; @endphp
                <span class="d-flex flex-wrap gap-1 justify-content-end">
                  @if($survey->leaseApplication)
                    <a href="{{ route('viewapplication', ['id' => $survey->lease_application_id]) }}" class="badge" style="{{ $lnk }}">Lease {{ $survey->leaseApplication->application_no ?: '#' . $survey->lease_application_id }}</a>
                  @elseif($survey->lease_application_no)
                    <span class="badge" style="{{ $lnk }}">Lease {{ $survey->lease_application_no }}</span>
                  @endif
                  @if($survey->miningApplication)
                    <a href="{{ route('process', ['id' => $survey->mining_application_id]) }}" class="badge" style="{{ $lnk }}">Mining {{ $survey->miningApplication->application_no ?: '#' . $survey->mining_application_id }}</a>
                  @elseif($survey->mining_application_no)
                    <span class="badge" style="{{ $lnk }}">Mining {{ $survey->mining_application_no }}</span>
                  @endif
                  @if($survey->dgpsSurvey)
                    <a href="{{ route('dgps-survey.show', $survey->dgps_survey_id) }}" class="badge" style="{{ $lnk }}">DGPS {{ $survey->dgpsSurvey->survey_no }}</a>
                  @elseif($survey->dgps_survey_no)
                    <span class="badge" style="{{ $lnk }}">DGPS {{ $survey->dgps_survey_no }}</span>
                  @endif
                  @if(!$survey->leaseApplication && !$survey->lease_application_no && !$survey->miningApplication && !$survey->mining_application_no && !$survey->dgpsSurvey && !$survey->dgps_survey_no)
                    <span class="badge" style="background:#f8fafc; color:#64748b; border:1px solid #e2e8f0;">Standalone Mission</span>
                  @endif
                </span>
              </div>
            </div>
          </div>
        </div>

        {{-- CARD 2: ASSIGNED FLIGHT CREW & TECHNICAL TEAM (Step 4) --}}
        <div class="dossier-card">
          <div class="dossier-card-header">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-people-fill text-warning"></i>
              <h6 class="mb-0 fw-bold" style="color:var(--ds-text-title); font-size:0.92rem;">Flight Crew &amp; Handling Team</h6>
            </div>
            <span class="badge" style="background:#fffbeb; color:#b45309; border:1px solid #fde68a; font-size:10px;">{{ $survey->handlers->count() }} Members</span>
          </div>
          <div class="dossier-card-body">
            @forelse($survey->handlers as $h)
              @php
                $roleBadgeStyle = stripos($h->role, 'pilot') !== false
                  ? 'background:#fff7ed; color:#c2410c; border:1px solid #fed7aa;'
                  : 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;';
              @endphp
              <div class="d-flex align-items-start gap-3 py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                <div class="crew-avatar">
                  <i class="bi bi-person-fill"></i>
                </div>
                <div class="flex-grow-1">
                  <div class="d-flex align-items-center justify-content-between gap-1 flex-wrap">
                    <strong style="color:var(--ds-text-title); font-size:0.88rem;">{{ $h->name }}</strong>
                    <span class="badge" style="{{ $roleBadgeStyle }} font-size:10px;">
                      {{ $h->role }}
                    </span>
                  </div>
                  @if($h->notes)
                    <div class="text-muted mt-1" style="font-size:0.76rem; line-height:1.45;">{{ $h->notes }}</div>
                  @endif
                </div>
              </div>
            @empty
              <div class="text-muted small py-2">No specific personnel logged. Default flight protocol assigned to DGCA Certified Remote Pilot.</div>
            @endforelse
          </div>
        </div>

        {{-- CARD 3: COMMERCIAL LEDGER & STATUTORY FEE SCHEDULE (Step 5) --}}
        <div class="dossier-card">
          <div class="dossier-card-header">
            <div class="d-flex align-items-center gap-2">
              <i class="bi bi-receipt-cutoff text-success"></i>
              <h6 class="mb-0 fw-bold" style="color:var(--ds-text-title); font-size:0.92rem;">Commercial Ledger &amp; Billing</h6>
            </div>
            @php
              $pBadgeStyle = match($pStatus) {
                'paid'    => 'background:#ecfdf5; color:#047857; border:1px solid #a7f3d0;',
                'partial' => 'background:#fffbeb; color:#b45309; border:1px solid #fde68a;',
                default   => 'background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;'
              };
            @endphp
            <span class="badge" style="{{ $pBadgeStyle }} font-size:10px;">{{ ucfirst($pStatus) }}</span>
          </div>
          <div class="dossier-card-body">
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="font-size:0.84rem;">
              <span class="text-muted">Quoted Volumetric Fee:</span>
              <strong style="color:var(--ds-text-title); font-size:0.92rem;">₹ {{ inr($productVal) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="font-size:0.84rem;">
              <span class="text-muted">Paid Advance Remittance:</span>
              <strong class="text-success" style="font-size:0.92rem;">₹ {{ inr($paidAmt) }}</strong>
            </div>
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom" style="font-size:0.84rem;">
              <span class="text-muted">Outstanding Balance Due:</span>
              <strong class="{{ $pendingAmt > 0 ? 'text-danger' : 'text-success' }}" style="font-size:0.92rem;">₹ {{ inr($pendingAmt) }}</strong>
            </div>

            @php
              $paymentRecord = $survey->payments->first();
              $paymentNotes = $paymentRecord?->notes ?: ($survey->payment_notes ?: '—');
            @endphp
            <div class="mt-3 p-3 rounded-3" style="background:var(--ds-tile-bg); border:1px solid var(--ds-tile-border);">
              <span class="tile-label mb-1"><i class="bi bi-receipt me-1 text-primary"></i>Payment Notes / Reference:</span>
              <div class="small" style="color:var(--ds-text-body); font-size:0.78rem; line-height:1.4;">{{ $paymentNotes }}</div>
            </div>
          </div>
        </div>

        {{-- CARD 4: DOWNSTREAM STATUTORY WORKFLOW PIPELINE --}}
        <div class="downstream-banner mb-4">
          <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-arrow-right-circle-fill text-warning fs-5"></i>
            <h6 class="fw-bold mb-0" style="color:var(--ds-text-title); font-size:0.88rem;">Downstream Statutory Stages</h6>
          </div>
          <p class="small text-muted mb-3" style="font-size:0.78rem; line-height:1.45;">
            Photogrammetric terrain models and volumetric reports feed directly into mining plan preparation, progressive mine closure plans (PMCP), and State Environmental Impact Assessment (SEIAA).
          </p>
          <div class="d-flex flex-column gap-2">
            <a href="{{ Route::has('miningplan.index') ? route('miningplan.index') : '#' }}" class="btn btn-sm d-flex align-items-center justify-content-between py-2 px-3 border" style="background:var(--ds-card-bg); border-color:var(--ds-card-border) !important; font-size:0.78rem; border-radius:7px; color:var(--ds-text-body); text-decoration:none;">
              <span><i class="bi bi-file-earmark-ruled me-1 text-primary"></i>Preparation of Mining Plan</span>
              <i class="bi bi-chevron-right text-muted"></i>
            </a>
            <a href="{{ Route::has('dgps-survey.index') ? route('dgps-survey.index') : '#' }}" class="btn btn-sm d-flex align-items-center justify-content-between py-2 px-3 border" style="background:var(--ds-card-bg); border-color:var(--ds-card-border) !important; font-size:0.78rem; border-radius:7px; color:var(--ds-text-body); text-decoration:none;">
              <span><i class="bi bi-broadcast me-1 text-info"></i>DGPS Boundary Pillar Demarcation</span>
              <i class="bi bi-chevron-right text-muted"></i>
            </a>
            <a href="{{ Route::has('ec-compliance.index') ? route('ec-compliance.index') : (Route::has('environment-clearance.index') ? route('environment-clearance.index') : '#') }}" class="btn btn-sm d-flex align-items-center justify-content-between py-2 px-3 border" style="background:var(--ds-card-bg); border-color:var(--ds-card-border) !important; font-size:0.78rem; border-radius:7px; color:var(--ds-text-body); text-decoration:none;">
              <span><i class="bi bi-shield-check me-1 text-success"></i>State EC Clearance Submission</span>
              <i class="bi bi-chevron-right text-muted"></i>
            </a>
          </div>
        </div>

      </div>

    </div>

  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  const delivSection = document.getElementById('drone_deliverables');
  const completeForm = document.getElementById('droneCompleteForm');

  function syncDeliverablesTotals() {
    if (!delivSection) return { total: 0, uploaded: 0, missingMandRow: null };
    let total = 0;
    let uploaded = 0;
    let missingMandRow = null;
    delivSection.querySelectorAll('.folder-card').forEach(function (card) {
      const rows = card.querySelectorAll('.ecc-row');
      const done = card.querySelectorAll('.ecc-row.is-done').length;
      const count = rows.length;
      total += count;
      uploaded += done;
      if (!missingMandRow) {
        rows.forEach(function (r) {
          const sel = r.querySelector('.ecc-req');
          const isMand = sel ? sel.value === '1' : false;
          if (!missingMandRow && isMand && !r.classList.contains('is-done')) {
            missingMandRow = r;
          }
        });
      }
      const badge = card.querySelector('.folder-live-badge');
      if (badge) {
        badge.textContent = done + ' / ' + count + ' uploaded';
      }
      const header = card.querySelector('.folder-header');
      if (header) {
        header.classList.toggle('folder-emerald', count > 0 && done === count);
        header.classList.toggle('folder-blue', !(count > 0 && done === count));
      }
    });
    const pct = total > 0 ? Math.round((uploaded / total) * 100) : 0;
    const countText = document.getElementById('drone_deliverables_count_text');
    const progBar = document.getElementById('drone_deliverables_progress_bar');
    if (countText) countText.textContent = uploaded + ' / ' + total + ' uploaded (' + pct + '%)';
    if (progBar) progBar.style.width = pct + '%';
    return { total, uploaded, missingMandRow };
  }

  if (delivSection) {
    delivSection.addEventListener('ecc:change', syncDeliverablesTotals);
  }

  if (completeForm && delivSection) {
    completeForm.addEventListener('submit', function (e) {
      if (completeForm.dataset.confirmed === '1') return;
      const stats = syncDeliverablesTotals();
      if (stats.missingMandRow || stats.uploaded === 0) {
        e.preventDefault();
        const msg = stats.missingMandRow
          ? 'Upload all Mandatory deliverable(s) first, or change unneeded rows to Optional.'
          : 'Upload at least one deliverable file before marking the survey Completed.';
        if (window.GTMS && GTMS.toast) {
          GTMS.toast('error', msg);
        } else {
          GTMS.alert(msg);
        }
        const scrollTarget = stats.missingMandRow || delivSection.querySelector('.ecc-row:not(.is-done)') || delivSection;
        scrollTarget.scrollIntoView({ behavior: 'smooth', block: 'center' });
        delivSection.classList.add('is-highlighted');
        setTimeout(function () { delivSection.classList.remove('is-highlighted'); }, 1800);
        return;
      }

      if (window.GTMS && GTMS.confirm) {
        e.preventDefault();
        GTMS.confirm(
          'Mark Drone Survey ' + @js($survey->survey_no) + ' as Completed? Uploaded deliverables will be locked and empty optional items hidden.',
          { title: 'Complete Deliverables?', confirmText: 'Yes, Mark Completed' }
        ).then(function (ok) {
          if (ok) {
            completeForm.dataset.confirmed = '1';
            completeForm.submit();
          }
        });
      }
    });
  }
});
</script>
@endpush
@endsection
