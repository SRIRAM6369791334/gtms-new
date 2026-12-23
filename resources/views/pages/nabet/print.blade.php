<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>NABET Accreditation Dossier Report &middot; {{ $application->application_no ?? '—' }}</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      --bg-page: #f8fafc;
      --bg-card: #ffffff;
      --bg-subtle: #f1f5f9;
      --bg-stripe: #f8fafc;
      --border-color: #cbd5e1;
      --border-light: #e2e8f0;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --text-sub: #475569;
      --tn-navy: #0F1E4D;
      --tn-blue: #1d4ed8;
      --tn-gold: #b45309;
      --tn-gold-bg: #fef3c7;
      --color-success: #15803d;
      --color-success-bg: #dcfce7;
      --color-danger: #b91c1c;
      --color-danger-bg: #fee2e2;
      --color-warning: #b45309;
      --color-warning-bg: #fef3c7;
      --color-info: #0284c7;
      --color-info-bg: #e0f2fe;
      --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    }

    [data-theme="dark"] {
      --bg-page: #0b0f19;
      --bg-card: #111827;
      --bg-subtle: #1f2937;
      --bg-stripe: #151e32;
      --border-color: #374151;
      --border-light: #2d3748;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --text-sub: #cbd5e1;
      --tn-navy: #3b82f6;
      --tn-blue: #60a5fa;
      --tn-gold: #f59e0b;
      --tn-gold-bg: rgba(245, 158, 11, 0.15);
      --color-success: #34d399;
      --color-success-bg: rgba(16, 185, 129, 0.15);
      --color-danger: #f87171;
      --color-danger-bg: rgba(239, 68, 68, 0.15);
      --color-warning: #fbbf24;
      --color-warning-bg: rgba(245, 158, 11, 0.15);
      --color-info: #38bdf8;
      --color-info-bg: rgba(56, 189, 248, 0.15);
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background-color: var(--bg-page);
      color: var(--text-main);
      font-family: var(--font-sans);
      font-size: 13px;
      line-height: 1.5;
      padding: 24px;
      transition: background-color 0.2s ease, color 0.2s ease;
    }

    .report-wrapper {
      max-width: 1080px;
      margin: 0 auto;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 10px;
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
      padding: 36px 42px;
      position: relative;
    }

    .top-action-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 20px;
      padding-bottom: 12px;
      border-bottom: 1px solid var(--border-light);
    }
    .action-group {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
    }
    .btn-action {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      font-size: 12px;
      font-weight: 600;
      border-radius: 6px;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.2s ease;
      border: 1px solid var(--border-color);
      background: var(--bg-card);
      color: var(--text-main);
    }
    .btn-action:hover { background: var(--bg-subtle); }
    .btn-primary-action {
      background: #0F1E4D;
      color: #ffffff !important;
      border-color: #0F1E4D;
    }
    .btn-primary-action:hover { background: #1b357d; }

    /* OFFICIAL MASTHEAD */
    .gov-masthead {
      border-bottom: 3px double var(--tn-navy);
      padding-bottom: 20px;
      margin-bottom: 24px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 20px;
    }
    .crest-col {
      display: flex;
      align-items: center;
      gap: 16px;
    }
    .state-crest-badge {
      width: 58px;
      height: 58px;
      border-radius: 50%;
      background: var(--tn-navy);
      color: #ffffff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 26px;
      box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
      flex-shrink: 0;
    }
    .masthead-titles h1 {
      font-size: 20px;
      font-weight: 800;
      letter-spacing: 0.04em;
      color: var(--tn-navy);
      text-transform: uppercase;
      line-height: 1.2;
    }
    .masthead-titles h2 {
      font-size: 13px;
      font-weight: 600;
      color: var(--text-sub);
      margin-top: 3px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
    }
    .masthead-titles .act-citation {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: 2px;
      font-style: italic;
    }

    .dossier-identifiers {
      text-align: right;
      display: flex;
      flex-direction: column;
      align-items: flex-end;
      gap: 4px;
      flex-shrink: 0;
    }
    .app-number-hero {
      font-family: var(--font-mono);
      font-size: 19px;
      font-weight: 800;
      color: var(--tn-navy);
      letter-spacing: -0.01em;
    }
    .common-id-chip {
      white-space: nowrap;
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-family: var(--font-mono);
      font-size: 11px;
      font-weight: 600;
      padding: 2px 8px;
      border-radius: 4px;
      background: var(--bg-subtle);
      border: 1px solid var(--border-color);
      color: var(--text-sub);
    }

    /* BADGES */
    .badge {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 4px;
      font-weight: 700;
      font-size: 11px;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      border: 1px solid transparent;
    }
    .badge-approved { background: var(--color-success-bg); color: var(--color-success); border-color: rgba(22, 101, 52, 0.2); }
    .badge-scrutiny { background: var(--color-warning-bg); color: var(--color-warning); border-color: rgba(180, 83, 9, 0.2); }
    .badge-validated { background: var(--color-info-bg); color: var(--color-info); border-color: rgba(2, 132, 199, 0.2); }
    .badge-revision { background: var(--color-danger-bg); color: var(--color-danger); border-color: rgba(185, 28, 28, 0.2); }
    .badge-pending { background: var(--bg-subtle); color: var(--text-muted); border-color: var(--border-light); }

    /* KPI METRIC RIBBON */
    .kpi-ribbon {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
      margin-bottom: 24px;
      background: var(--bg-subtle);
      padding: 12px;
      border-radius: 8px;
      border: 1px solid var(--border-color);
    }
    .kpi-box {
      background: var(--bg-card);
      border: 1px solid var(--border-light);
      border-radius: 6px;
      padding: 10px 14px;
    }
    .kpi-box .kpi-label {
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--text-muted);
      margin-bottom: 3px;
      display: flex;
      align-items: center;
      gap: 5px;
    }
    .kpi-box .kpi-value {
      font-size: 15px;
      font-weight: 800;
      color: var(--text-main);
    }
    .kpi-box .kpi-sub {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: 2px;
    }

    /* SECTIONS */
    .section {
      margin-bottom: 24px;
      page-break-inside: avoid;
    }
    .section-title-wrap {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 6px;
      border-bottom: 2px solid var(--border-color);
      padding-bottom: 6px;
      margin-bottom: 12px;
    }
    .section-title {
      font-size: 13.5px;
      font-weight: 800;
      color: var(--tn-navy);
      text-transform: uppercase;
      letter-spacing: 0.04em;
      display: flex;
      align-items: center;
      gap: 8px;
    }
    .section-subtitle {
      font-size: 11px;
      color: var(--text-muted);
      font-weight: 500;
    }

    /* DATA FIELD GRIDS */
    .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
    .grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
    .grid-item {
      background: var(--bg-card);
      border: 1px solid var(--border-light);
      border-radius: 6px;
      padding: 9px 12px;
      display: flex;
      flex-direction: column;
    }
    .grid-item.span-2 { grid-column: span 2; }
    .grid-item.span-3 { grid-column: span 3; }
    .grid-item.span-4 { grid-column: span 4; }
    .label {
      font-size: 10.5px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: var(--text-muted);
      margin-bottom: 3px;
    }
    .value {
      font-size: 13px;
      font-weight: 700;
      color: var(--text-main);
      word-break: break-word;
    }
    .value-sub {
      font-size: 11px;
      color: var(--text-muted);
      margin-top: 2px;
      font-weight: 400;
    }
    .font-mono { font-family: var(--font-mono); }

    .rich-scope-box {
      font-size: 12.5px;
      color: var(--text-main);
      line-height: 1.55;
      font-weight: 400;
    }
    .rich-scope-box ul, .rich-scope-box ol { margin-left: 20px; margin-top: 4px; margin-bottom: 4px; }
    .rich-scope-box p { margin-bottom: 4px; }

    /* TABLES */
    .table-responsive {
      overflow-x: auto;
      margin-top: 8px;
      border: 1px solid var(--border-color);
      border-radius: 6px;
    }
    table { width: 100%; border-collapse: collapse; font-size: 12px; }
    thead th {
      background: var(--bg-subtle);
      color: var(--text-sub);
      text-align: left;
      padding: 8px 10px;
      font-weight: 700;
      font-size: 11px;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      border-bottom: 1px solid var(--border-color);
    }
    tbody td {
      padding: 8px 10px;
      border-bottom: 1px solid var(--border-light);
      color: var(--text-main);
      vertical-align: top;
    }
    tbody tr:nth-child(even) td { background: var(--bg-stripe); }
    tbody tr:last-child td { border-bottom: none; }

    .file-ext-chip {
      display: inline-block;
      padding: 1px 5px;
      border-radius: 3px;
      font-family: var(--font-mono);
      font-size: 10px;
      font-weight: 700;
      background: var(--bg-subtle);
      border: 1px solid var(--border-color);
      color: var(--text-sub);
    }
    .file-ext-pdf { background: #fee2e2; color: #b91c1c; border-color: #fca5a5; }
    .file-ext-zip { background: #fef3c7; color: #b45309; border-color: #fde68a; }
    .file-ext-docx, .file-ext-doc { background: #dbeafe; color: #1d4ed8; border-color: #bfdbfe; }
    .file-ext-csv, .file-ext-xlsx, .file-ext-xls { background: #dcfce7; color: #15803d; border-color: #bbf7d0; }
    .file-ext-png, .file-ext-jpg, .file-ext-jpeg, .file-ext-webp { background: #e0e7ff; color: #4338ca; border-color: #c7d2fe; }

    .file-link { color: var(--tn-blue); text-decoration: none; font-weight: 600; }
    .file-link:hover { text-decoration: underline; }

    /* OFFICIAL SIGN-OFF BLOCK */
    .signoff-section {
      margin-top: 28px;
      padding-top: 16px;
      border-top: 2px dashed var(--border-color);
      page-break-inside: avoid;
    }
    .certification-declaration {
      background: var(--bg-subtle);
      border-left: 4px solid var(--tn-navy);
      padding: 12px 16px;
      font-size: 11.5px;
      color: var(--text-sub);
      border-radius: 0 6px 6px 0;
    }
    .dossier-footer {
      margin-top: 28px;
      padding-top: 14px;
      border-top: 1px solid var(--border-color);
      font-size: 11px;
      color: var(--text-muted);
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 8px;
    }
    .security-hash {
      font-family: var(--font-mono);
      font-size: 10px;
      color: var(--text-muted);
    }

    @media screen and (max-width: 820px) {
      body { padding: 10px; }
      .report-wrapper { padding: 18px 16px; }
      .gov-masthead { flex-direction: column; align-items: stretch; }
      .dossier-identifiers { align-items: flex-start; text-align: left; }
      .kpi-ribbon, .grid-3, .grid-4 { grid-template-columns: 1fr; }
      .grid-item.span-2, .grid-item.span-3, .grid-item.span-4 { grid-column: span 1; }
    }

    @media print {
      body { background: #ffffff !important; color: #000000 !important; padding: 0 !important; font-size: 11.5px !important; }
      .report-wrapper { border: none !important; box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
      .no-print, .top-action-bar { display: none !important; }
      .kpi-ribbon { background: #f8fafc !important; border: 1px solid #cbd5e1 !important; }
      .kpi-box, .grid-item { border: 1px solid #cbd5e1 !important; }
      thead th {
        background: #0F1E4D !important;
        color: #ffffff !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
      tbody tr:nth-child(even) td { background: #f8fafc !important; }
      .badge-approved { background: #dcfce7 !important; color: #15803d !important; }
      .badge-scrutiny { background: #fef3c7 !important; color: #b45309 !important; }
      .badge-validated { background: #e0f2fe !important; color: #0284c7 !important; }
      .badge-revision { background: #fee2e2 !important; color: #b91c1c !important; }
      .badge-pending { background: #f1f5f9 !important; color: #64748b !important; }
      a { color: #000000 !important; text-decoration: none !important; }
      .section, .signoff-section { page-break-inside: avoid; }
    }
  </style>
@include('layouts.partials.portal_gloss')
  @include('partials.sweetalert')
</head>
<body data-theme="light">
@php
  $appNo = $application->application_no ?? '—';
  $commonId = $application->common_id ?: ('GTMS-' . $appNo);
  $raList = $application->assessmentRecords->where('record_type', 'RA')->values();
  $saList = $application->assessmentRecords->where('record_type', 'SA')->values();
  $step4Categories = $dossierData['step4Categories'] ?? [];
  $step4Employees = $dossierData['step4Employees'] ?? [];
  $step4Unassigned = $dossierData['step4UnassignedCategories'] ?? [];
  $ncThreads = $dossierData['ncThreads'] ?? [];
  $repoCategories = $dossierData['repoCategories'] ?? [];
  $targetInvCatCode = strtoupper((string) ($application->category_code ?: 'EIA')) === 'AEA' ? 'B' : 'A';
  $invoiceDocCategories = collect($dossierData['invoiceDocCategories'] ?? [])
      ->filter(fn($c) => ($c['code'] ?? '') === $targetInvCatCode)
      ->values()
      ->all();
  $resultFiles = $dossierData['step7ResultsFiles'] ?? [];

  $appDocFilesCount = collect($step4Categories)->sum(fn($c) => count($c['files']));
  $appCatsPopulated = collect($step4Categories)->filter(fn($c) => count($c['files']) > 0)->count();
  $appPct = count($step4Categories) > 0 ? round(($appCatsPopulated / count($step4Categories)) * 100) : 0;

  $repoPopulated = collect($repoCategories)->sum(fn($c) => collect($c['folders'])->filter(fn($f) => count($f['files']) > 0)->count());
  $repoFilesCount = collect($repoCategories)->sum(fn($c) => collect($c['folders'])->sum(fn($f) => count($f['files'])));
  $invFoldersTotal = collect($invoiceDocCategories)->sum(fn($c) => count($c['folders']));
  $invPopulated = collect($invoiceDocCategories)->sum(fn($c) => collect($c['folders'])->filter(fn($f) => count($f['files']) > 0)->count());
  $invFilesCount = collect($invoiceDocCategories)->sum(fn($c) => collect($c['folders'])->sum(fn($f) => count($f['files'])) + count($c['extraFiles'] ?? []));
  $repoPct = round(($repoPopulated / 50) * 100);

  $ncOpen = $application->ncRecords->where('status', 'open')->count();
  $ncReplied = $application->ncRecords->where('status', 'reply_submitted')->count();
  $ncVerified = $application->ncRecords->where('status', 'verified')->count();

  $statusSlug = strtolower((string) ($application->status ?? 'draft'));
  $badgeClass = 'badge-pending';
  if ($statusSlug === 'accredited') $badgeClass = 'badge-approved';
  elseif ($statusSlug === 'under_assessment') $badgeClass = 'badge-validated';
  elseif ($statusSlug === 'nc_open') $badgeClass = 'badge-revision';

  $scrutinyBadge = function (string $st) {
      return match (strtolower($st)) {
          'verified' => ['badge-approved', 'VERIFIED'],
          'flagged'  => ['badge-revision', 'FLAGGED'],
          default    => ['badge-scrutiny', 'PENDING'],
      };
  };
@endphp

  <div class="report-wrapper">

    <!-- TOP ACTION UTILITY BAR (Hidden on Print) -->
    <div class="top-action-bar no-print">
      <div class="action-group">
        <a href="{{ route('nabet.show', ['id' => $application->id]) }}" class="btn-action">
          <i class="bi bi-arrow-left"></i> Return to Interactive Dossier
        </a>
        @can('nabet.edit')
          <a href="{{ route('nabet.index', ['id' => $application->id]) }}?step=1" class="btn-action">
            <i class="bi bi-pencil-square"></i> Edit in Wizard
          </a>
        @endcan
        <button type="button" class="btn-action" onclick="copyReportSummary()">
          <i class="bi bi-clipboard-check"></i> Copy Summary
        </button>
      </div>

      <div class="action-group">
        <button type="button" class="btn-action" id="themeToggleBtn" onclick="toggleReportTheme()">
          <i class="bi bi-moon-stars" id="themeIcon"></i> <span id="themeText">Dark View</span>
        </button>
        <button type="button" class="btn-action btn-primary-action" onclick="window.print()">
          <i class="bi bi-printer"></i> Print / Save Official PDF
        </button>
      </div>
    </div>

    <!-- OFFICIAL NABET ACCREDITATION MASTHEAD -->
    <div class="gov-masthead">
      <div class="crest-col">
        <div class="state-crest-badge">
          <i class="bi bi-award-fill"></i>
        </div>
        <div class="masthead-titles">
          <h1>GEO TECHNICAL MINING SOLUTIONS</h1>
          <h2>NABET ACCREDITATION APPLICATION DOSSIER &middot; OFFICIAL COMPLIANCE REPORT</h2>
          <div class="act-citation">(A NABET Accredited &amp; ISO Certified) &middot; No: 2/548/D, Thadangam, Thokkampatti (post), Dharmapuri-636705. Tamil Nadu &middot; GSTIN: 33AAQFG5164R1ZN</div>
        </div>
      </div>

      <div class="dossier-identifiers">
        <div class="app-number-hero">{{ $appNo }}</div>
        <div class="common-id-chip">
          <i class="bi bi-fingerprint"></i> Common ID: <strong>{{ $commonId }}</strong>
        </div>
        <span class="badge {{ $badgeClass }}">
          <i class="bi bi-check-circle-fill"></i> {{ strtoupper(str_replace('_', ' ', $statusSlug)) }}
        </span>
      </div>
    </div>

    <!-- EXECUTIVE KPI COMPLIANCE MATRIX -->
    <div class="kpi-ribbon">
      <div class="kpi-box">
        <div class="kpi-label"><i class="bi bi-clipboard2-pulse text-primary"></i> Assessment Track</div>
        <div class="kpi-value">{{ $application->selectedAssessment?->label ?: 'Unselected' }}</div>
        <div class="kpi-sub">{{ $raList->count() }} RA &middot; {{ $saList->count() }} SA Record(s)</div>
      </div>

      <div class="kpi-box">
        <div class="kpi-label"><i class="bi bi-folder-check text-success"></i> App Documents</div>
        <div class="kpi-value">{{ $appCatsPopulated }} / {{ count($step4Categories) }} <span style="font-size:12px; font-weight:600; color:var(--text-muted);">({{ $appPct }}%)</span></div>
        <div class="kpi-sub">{{ $appDocFilesCount }} Statutory File(s) Attached</div>
      </div>

      <div class="kpi-box">
        <div class="kpi-label"><i class="bi bi-archive text-info"></i> 50-Folder Vault</div>
        <div class="kpi-value">{{ $repoPopulated }} / 50 <span style="font-size:12px; font-weight:600; color:var(--text-muted);">({{ $repoPct }}%)</span></div>
        <div class="kpi-sub">{{ $repoFilesCount }} Repository Document(s)</div>
      </div>

      <div class="kpi-box">
        <div class="kpi-label"><i class="bi bi-exclamation-diamond text-warning"></i> NC &amp; Settlement</div>
        <div class="kpi-value">₹ {{ inr((float)($application->paid_amount ?? 0)) }} Paid</div>
        <div class="kpi-sub">{{ $ncOpen }} Open NC &middot; {{ $ncVerified }} Verified &middot; {{ ucfirst($application->payment_status ?: 'pending') }}</div>
      </div>
    </div>

    <!-- 1. ORGANIZATION & ACCREDITATION PROFILE -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-building-fill-gear text-primary"></i> 1. Organization &amp; NABET Accreditation Profile
        </div>
        <div class="section-subtitle">Consultancy Entity Credentials, Scheme Track &amp; Scope</div>
      </div>

      <div class="grid-3">
        <div class="grid-item span-2">
          <div class="label">Organization / Consultancy Name</div>
          <div class="value">{{ $application->organization_name ?: 'Not Specified' }}</div>
          <div class="value-sub">Registered NABET Applicant Organization</div>
        </div>

        <div class="grid-item">
          <div class="label">Accreditation Scheme Category</div>
          <div class="value">{{ $application->category_name ?: 'QCI–NABET EIA Consultant Organization' }}</div>
          <div class="value-sub font-mono">Scheme Code: {{ $application->category_code ?: 'EIA' }}</div>
        </div>

        <div class="grid-item">
          <div class="label">Accreditation / Reg. Reference</div>
          <div class="value font-mono">{{ $application->accreditation_ref ?: 'N/A' }}</div>
          <div class="value-sub">QCI–NABET File Reference</div>
        </div>

        <div class="grid-item">
          <div class="label">Headquarters / Location</div>
          <div class="value">{{ $application->headquarters_location ?: 'Not Specified' }}</div>
          <div class="value-sub">Primary Operational Office</div>
        </div>

        <div class="grid-item">
          <div class="label">Submission &amp; Workflow Stage</div>
          <div class="value">{{ $application->submitted_at ? $application->submitted_at->format('d M Y, h:i A') : 'Draft (In Progress)' }}</div>
          <div class="value-sub">Current Step: {{ $application->current_step ?: 1 }} of 9</div>
        </div>

        <div class="grid-item span-3">
          <div class="label">Organization Profile &amp; Accreditation Scope Details</div>
          <div class="rich-scope-box">
            @if(trim(strip_tags((string) $application->organization_details_html)) !== '')
              {!! $application->organization_details_html !!}
            @else
              <span style="color:var(--text-muted); font-style:italic;">No detailed organization scope recorded.</span>
            @endif
          </div>
        </div>
      </div>
    </div>

    <!-- 2. ASSESSMENT PROCESS RECORDS (RA & SA) -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-clipboard2-pulse-fill text-primary"></i> 2. Assessment Process Records (RA &amp; SA)
        </div>
        <div class="section-subtitle">({{ $raList->count() }} RA &middot; {{ $saList->count() }} SA Serial Entries)</div>
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th style="width: 6%; text-align:center;">#</th>
              <th style="width: 28%;">Assessment Type</th>
              <th style="width: 22%;">Serial Label</th>
              <th style="width: 20%;">Status</th>
              <th style="width: 24%; text-align:center;">Active Selection</th>
            </tr>
          </thead>
          <tbody>
            @forelse($application->assessmentRecords as $aIdx => $rec)
              <tr>
                <td style="text-align:center;">{{ $aIdx + 1 }}</td>
                <td>{{ $rec->record_type === 'SA' ? 'Surveillance Assessment (SA)' : 'Re-Accreditation (RA)' }}</td>
                <td><strong class="font-mono">{{ $rec->label }}</strong></td>
                <td><span class="badge badge-validated">{{ strtoupper($rec->status ?: 'active') }}</span></td>
                <td style="text-align:center;">
                  @if($application->selected_assessment_id === $rec->id)
                    <span class="badge badge-approved"><i class="bi bi-check-circle-fill"></i> ACTIVE SELECTED</span>
                  @else
                    <span style="color:var(--text-muted);">&mdash;</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="5" style="text-align:center; color:var(--text-muted); padding:16px;">No RA or SA assessment records added.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- 3. APPLICATION DOCUMENTS CHECKLIST (7 STATUTORY CATEGORIES) -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-folder-check text-primary"></i> 3. Application Documents Vault (7 Statutory Categories)
        </div>
        <div class="section-subtitle">({{ $appCatsPopulated }} of {{ count($step4Categories) }} Categories Populated &middot; {{ $appPct }}% Complete)</div>
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th style="width: 6%; text-align:center;">#</th>
              <th style="width: 30%;">Statutory Category</th>
              <th style="width: 48%;">Attached File(s) &amp; Metadata</th>
              <th style="width: 16%; text-align:center;">Scrutiny Status</th>
            </tr>
          </thead>
          <tbody>
            @if(count($step4Employees))
              @foreach($step4Employees as $empIdx => $emp)
                <tr>
                  <td colspan="4" style="background:#f1f5f9; font-weight:700; padding:7px 10px;">
                    Employee {{ $empIdx + 1 }}: {{ $emp['name'] }}@if(!empty($emp['designation'])) ({{ $emp['designation'] }})@endif
                  </td>
                </tr>
                @foreach(($emp['categories'] ?? []) as $cat)
                  @php $files = $cat['files'] ?? []; @endphp
                  <tr>
                    <td style="text-align:center; font-weight:700;">{{ $cat['num'] }}</td>
                    <td><strong>{{ $cat['title'] }}</strong></td>
                    <td>
                      @if(count($files))
                        @foreach($files as $f)
                          @php $ext = strtolower(pathinfo($f['name'] ?? '', PATHINFO_EXTENSION)); @endphp
                          <div style="margin-bottom:4px;">
                            <span class="file-ext-chip file-ext-{{ $ext }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                            <a href="{{ $f['view_url'] }}" target="_blank" class="file-link">{{ $f['title'] }}</a>
                            <span style="font-size:11px; color:var(--text-muted);">({{ $f['name'] }} &middot; {{ $f['size'] }})</span>
                          </div>
                        @endforeach
                      @else
                        <span style="color:var(--text-muted); font-style:italic; font-size:11px;"><i class="bi bi-dash-circle me-1"></i>Not Uploaded Yet</span>
                      @endif
                    </td>
                    <td style="text-align:center;">
                      @if(count($files))
                        @foreach($files as $f)
                          @php [$sbClass, $sbLabel] = $scrutinyBadge($f['scrutiny_status'] ?? 'pending'); @endphp
                          <div style="margin-bottom:3px;"><span class="badge {{ $sbClass }}">{{ $sbLabel }}</span></div>
                        @endforeach
                      @else
                        <span class="badge badge-pending">PENDING</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              @endforeach
              @php $unassignedPop = collect($step4Unassigned)->filter(fn($c) => count($c['files'] ?? []) > 0); @endphp
              @if($unassignedPop->isNotEmpty())
                <tr><td colspan="4" style="background:#f8fafc; font-weight:700; padding:7px 10px;">Earlier Uploads (Not Linked to an Employee)</td></tr>
                @foreach($unassignedPop as $cat)
                  @php $files = $cat['files'] ?? []; @endphp
                  <tr>
                    <td style="text-align:center; font-weight:700;">{{ $cat['num'] }}</td>
                    <td><strong>{{ $cat['title'] }}</strong></td>
                    <td>
                      @foreach($files as $f)
                        @php $ext = strtolower(pathinfo($f['name'] ?? '', PATHINFO_EXTENSION)); @endphp
                        <div style="margin-bottom:4px;">
                          <span class="file-ext-chip file-ext-{{ $ext }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                          <a href="{{ $f['view_url'] }}" target="_blank" class="file-link">{{ $f['title'] }}</a>
                          <span style="font-size:11px; color:var(--text-muted);">({{ $f['name'] }} &middot; {{ $f['size'] }})</span>
                        </div>
                      @endforeach
                    </td>
                    <td style="text-align:center;">
                      @foreach($files as $f)
                        @php [$sbClass, $sbLabel] = $scrutinyBadge($f['scrutiny_status'] ?? 'pending'); @endphp
                        <div style="margin-bottom:3px;"><span class="badge {{ $sbClass }}">{{ $sbLabel }}</span></div>
                      @endforeach
                    </td>
                  </tr>
                @endforeach
              @endif
            @else
              @foreach($step4Categories as $cat)
                @php $files = $cat['files'] ?? []; @endphp
                <tr>
                  <td style="text-align:center; font-weight:700;">{{ $cat['num'] }}</td>
                  <td><strong>{{ $cat['title'] }}</strong></td>
                  <td>
                    @if(count($files))
                      @foreach($files as $f)
                        @php $ext = strtolower(pathinfo($f['name'] ?? '', PATHINFO_EXTENSION)); @endphp
                        <div style="margin-bottom:4px;">
                          <span class="file-ext-chip file-ext-{{ $ext }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                          @if(!empty($f['employee_name']))<span class="badge badge-slate" style="margin-right:3px;">{{ $f['employee_name'] }}</span>@endif
                          <a href="{{ $f['view_url'] }}" target="_blank" class="file-link">{{ $f['title'] }}</a>
                          <span style="font-size:11px; color:var(--text-muted);">({{ $f['name'] }} &middot; {{ $f['size'] }})</span>
                        </div>
                      @endforeach
                    @else
                      <span style="color:var(--text-muted); font-style:italic; font-size:11px;"><i class="bi bi-dash-circle me-1"></i>Not Uploaded Yet</span>
                    @endif
                  </td>
                  <td style="text-align:center;">
                    @if(count($files))
                      @foreach($files as $f)
                        @php [$sbClass, $sbLabel] = $scrutinyBadge($f['scrutiny_status'] ?? 'pending'); @endphp
                        <div style="margin-bottom:3px;"><span class="badge {{ $sbClass }}">{{ $sbLabel }}</span></div>
                      @endforeach
                    @else
                      <span class="badge badge-pending">PENDING</span>
                    @endif
                  </td>
                </tr>
              @endforeach
            @endif
          </tbody>
        </table>
      </div>
    </div>

    <!-- 4. NON-CONFORMANCE (NC) & CORRECTIVE REPLIES TRACKER -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-exclamation-diamond-fill text-warning"></i> 4. Non-Conformance (NC) &amp; Corrective Replies
        </div>
        <div class="section-subtitle">({{ count($ncThreads) }} Thread(s): {{ $ncOpen }} Open &middot; {{ $ncReplied }} Reply Submitted &middot; {{ $ncVerified }} Verified)</div>
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th style="width: 12%;">NC Code</th>
              <th style="width: 30%;">Observation Title</th>
              <th style="width: 42%;">NC &amp; Reply Attachments</th>
              <th style="width: 16%; text-align:center;">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($ncThreads as $nc)
              @php
                $ncClass = match ($nc['status_key'] ?? 'open') {
                    'verified'        => 'badge-approved',
                    'reply_submitted' => 'badge-validated',
                    default           => 'badge-revision',
                };
              @endphp
              <tr>
                <td><strong class="font-mono">{{ $nc['code'] }}</strong></td>
                <td><strong>{{ $nc['title'] }}</strong></td>
                <td>
                  <div style="margin-bottom:3px;"><strong>NC Docs:</strong> {{ count($nc['ncFiles']) ? collect($nc['ncFiles'])->pluck('name')->implode(', ') : 'None' }}</div>
                  <div><strong>Replies:</strong> {{ count($nc['replyFiles']) ? collect($nc['replyFiles'])->pluck('name')->implode(', ') : 'None' }}</div>
                </td>
                <td style="text-align:center;"><span class="badge {{ $ncClass }}">{{ strtoupper($nc['status']) }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" style="text-align:center; color:var(--text-muted); padding:16px;">No Non-Conformance records raised.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- 5. ORGANIZATIONAL DOCUMENT REPOSITORY (50 GTMS-F FOLDERS) -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-archive-fill text-primary"></i> 5. Organizational Document Repository (50 GTMS-F Folders)
        </div>
        <div class="section-subtitle">({{ $repoPopulated }} of 50 Folders Populated &middot; {{ $repoFilesCount }} File(s) Stored)</div>
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th style="width: 28%;">Repository Category</th>
              <th style="width: 14%; text-align:center;">Folders Done</th>
              <th style="width: 58%;">Populated GTMS-F Folders &amp; Uploaded Attachments</th>
            </tr>
          </thead>
          <tbody>
            @foreach($repoCategories as $cat)
              @php $popFolders = collect($cat['folders'])->filter(fn($f) => count($f['files']) > 0); @endphp
              <tr>
                <td><strong>{{ $cat['title'] }}</strong></td>
                <td style="text-align:center;"><span class="badge {{ $popFolders->count() ? 'badge-approved' : 'badge-pending' }}">{{ $popFolders->count() }} / {{ count($cat['folders']) }}</span></td>
                <td>
                  @if($popFolders->count())
                    @foreach($popFolders as $pf)
                      <div style="margin-bottom:4px;">
                        <strong class="font-mono" style="color:var(--tn-navy);">{{ $pf['code'] }}</strong> ({{ $pf['name'] }}):
                        {{ collect($pf['files'])->pluck('name')->implode(', ') }}
                      </div>
                    @endforeach
                  @else
                    <span style="color:var(--text-muted); font-style:italic; font-size:11px;">No attachments uploaded in this category yet</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <!-- 6. INVOICE DOCUMENTS (STEP 7 — MATCHED TO STEP 1 CATEGORY) -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-receipt-cutoff text-primary"></i> 6. Invoice Documents ({{ $targetInvCatCode === 'B' ? 'AEA Invoice' : 'EIA Invoice' }})
        </div>
        <div class="section-subtitle">({{ $invPopulated }} of {{ $invFoldersTotal ?: 4 }} Folders Populated &middot; {{ $invFilesCount }} File(s) Stored)</div>
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th style="width: 28%;">Invoice Category</th>
              <th style="width: 14%; text-align:center;">Folders Done</th>
              <th style="width: 58%;">Invoice Document Items &amp; Uploaded Attachments</th>
            </tr>
          </thead>
          <tbody>
            @foreach($invoiceDocCategories as $cat)
              @php
                $popFolders = collect($cat['folders'])->filter(fn($f) => count($f['files']) > 0);
                $extraInvFiles = collect($cat['extraFiles'] ?? []);
              @endphp
              <tr>
                <td><strong>{{ $cat['title'] }}</strong></td>
                <td style="text-align:center;"><span class="badge {{ $popFolders->count() || $extraInvFiles->count() ? 'badge-approved' : 'badge-pending' }}">{{ $popFolders->count() }} / {{ count($cat['folders']) }}</span></td>
                <td>
                  @if($popFolders->count() || $extraInvFiles->count())
                    @foreach($popFolders as $pf)
                      <div style="margin-bottom:4px;">
                        <strong class="font-mono" style="color:var(--tn-navy);">{{ $pf['code'] }}</strong> ({{ $pf['name'] }}):
                        {{ collect($pf['files'])->pluck('name')->implode(', ') }}
                      </div>
                    @endforeach
                    @if($extraInvFiles->count())
                      <div style="margin-bottom:4px;">
                        <strong style="color:var(--tn-navy);">Additional Documents:</strong>
                        {{ $extraInvFiles->map(fn($f) => $f['title'] . ' (' . $f['name'] . ')')->implode(', ') }}
                      </div>
                    @endif
                  @else
                    <span style="color:var(--text-muted); font-style:italic; font-size:11px;">No attachments uploaded in this category yet</span>
                  @endif
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>

    <!-- 7. RESULTS / CERTIFICATES & STANDALONE FINANCIAL LEDGER -->
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-cash-stack text-success"></i> 7. Results, Certificates &amp; Financial Ledger
        </div>
        <div class="section-subtitle">Accreditation Certificates, Fee Summary &amp; Standalone NABET Invoices</div>
      </div>

      <div class="grid-4" style="margin-bottom: 12px;">
        <div class="grid-item">
          <div class="label">Applicable Fee</div>
          <div class="value font-mono">{{ $application->applicable_amount ? '₹ ' . inr((float)$application->applicable_amount) : '— (TBD)' }}</div>
          <div class="value-sub">NABET Scheme Schedule</div>
        </div>

        <div class="grid-item">
          <div class="label">Amount Paid</div>
          <div class="value font-mono" style="color:var(--color-success);">₹ {{ inr((float)($application->paid_amount ?? 0)) }}</div>
          <div class="value-sub">{{ $application->payment_mode ?: 'Online / NEFT / RTGS' }}</div>
        </div>

        <div class="grid-item">
          <div class="label">Transaction Reference</div>
          <div class="value font-mono">{{ $application->transaction_ref ?: 'Pending / N/A' }}</div>
          <div class="value-sub">{{ $application->transaction_date ? $application->transaction_date->format('d M Y') : 'No Txn Date Recorded' }}</div>
        </div>

        <div class="grid-item">
          <div class="label">Payment Status</div>
          <div class="value">
            @php $pSt = strtolower($application->payment_status ?: 'pending'); @endphp
            @if($pSt === 'paid')
              <span class="badge badge-approved"><i class="bi bi-check-circle-fill"></i> FULLY PAID</span>
            @elseif($pSt === 'partial')
              <span class="badge badge-scrutiny"><i class="bi bi-hourglass-split"></i> PARTIAL</span>
            @else
              <span class="badge badge-revision"><i class="bi bi-exclamation-circle-fill"></i> PENDING</span>
            @endif
          </div>
          <div class="value-sub">Standalone NABET Billing</div>
        </div>
      </div>

      @if($application->paymentRecords->count())
        <div class="table-responsive" style="margin-bottom: 12px;">
          <table>
            <thead>
              <tr>
                <th style="width: 5%; text-align:center;">#</th>
                <th style="width: 13%;">Date</th>
                <th style="width: 20%;">Payment Mode</th>
                <th style="width: 16%;">UTR / Reference</th>
                <th style="width: 10%; text-align:center;">Status</th>
                <th style="width: 13%; text-align:right;">Applicable (₹)</th>
                <th style="width: 13%; text-align:right;">Paid (₹)</th>
                <th style="width: 10%;">Remarks</th>
              </tr>
            </thead>
            <tbody>
              @foreach($application->paymentRecords as $prIdx => $pr)
                <tr>
                  <td style="text-align:center;">{{ $prIdx + 1 }}</td>
                  <td>{{ $pr->transaction_date ? $pr->transaction_date->format('d M Y') : '—' }}</td>
                  <td>{{ $pr->payment_mode ?: '—' }}</td>
                  <td class="font-mono">{{ $pr->transaction_ref ?: '—' }}</td>
                  <td style="text-align:center;">{{ strtoupper($pr->payment_status ?: 'pending') }}</td>
                  <td style="text-align:right;">{{ $pr->applicable_amount !== null ? '₹ ' . inr((float)$pr->applicable_amount) : '—' }}</td>
                  <td style="text-align:right; font-weight:700;">₹ {{ inr((float)$pr->amount) }}</td>
                  <td>{{ $pr->remarks ?: '—' }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif

      <div class="table-responsive" style="margin-bottom: 10px;">
        <table>
          <thead>
            <tr>
              <th style="width: 6%; text-align:center;">#</th>
              <th style="width: 34%;">Result / Certificate Title</th>
              <th style="width: 44%;">Uploaded File</th>
              <th style="width: 16%; text-align:center;">Scrutiny</th>
            </tr>
          </thead>
          <tbody>
            @forelse($resultFiles as $rIdx => $rf)
              @php
                $ext = strtolower(pathinfo($rf['name'] ?? '', PATHINFO_EXTENSION));
                [$sbClass, $sbLabel] = $scrutinyBadge($rf['scrutiny_status'] ?? 'pending');
              @endphp
              <tr>
                <td style="text-align:center;">{{ $rIdx + 1 }}</td>
                <td><strong>{{ $rf['title'] }}</strong></td>
                <td>
                  <span class="file-ext-chip file-ext-{{ $ext }}">{{ strtoupper($ext ?: 'FILE') }}</span>
                  <a href="{{ $rf['view_url'] }}" target="_blank" class="file-link">{{ $rf['name'] }}</a>
                  <span style="font-size:11px; color:var(--text-muted);">({{ $rf['size'] }})</span>
                </td>
                <td style="text-align:center;"><span class="badge {{ $sbClass }}">{{ $sbLabel }}</span></td>
              </tr>
            @empty
              <tr><td colspan="4" style="text-align:center; color:var(--text-muted); padding:14px;">No result sheets or accreditation certificates uploaded yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      @if(isset($invoices) && $invoices->count())
        <div class="table-responsive">
          <table>
            <thead>
              <tr>
                <th style="width: 22%;">NABET Invoice No</th>
                <th style="width: 16%;">Type &amp; Date</th>
                <th style="width: 18%; text-align:right;">Grand Total</th>
                <th style="width: 16%; text-align:right;">Paid</th>
                <th style="width: 16%; text-align:right;">Balance Due</th>
                <th style="width: 12%; text-align:center;">Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach($invoices as $inv)
                <tr>
                  <td><strong class="font-mono">{{ $inv->invoice_no }}</strong></td>
                  <td>{{ $inv->invoice_type === 'proforma_invoice' ? 'Proforma' : 'Tax Invoice' }} &middot; {{ $inv->invoice_date?->format('d M Y') }}</td>
                  <td style="text-align:right; font-weight:700;">₹ {{ inr((float)$inv->grand_total) }}</td>
                  <td style="text-align:right; color:var(--color-success); font-weight:600;">₹ {{ inr((float)$inv->paid_amount) }}</td>
                  <td style="text-align:right; color:var(--color-danger); font-weight:600;">₹ {{ inr((float)$inv->balance_due) }}</td>
                  <td style="text-align:center;"><span class="badge {{ $inv->status === 'paid' ? 'badge-approved' : ($inv->status === 'partial' ? 'badge-scrutiny' : 'badge-revision') }}">{{ strtoupper($inv->status) }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>

    <!-- 7. OFFICIAL SCRUTINY TIMELINE & ACTIVITY LOG -->
    @if($application->activityLogs && $application->activityLogs->isNotEmpty())
    <div class="section">
      <div class="section-title-wrap">
        <div class="section-title">
          <i class="bi bi-clock-history text-primary"></i> 7. Official Scrutiny Timeline &amp; Activity Log
        </div>
        <div class="section-subtitle">Chronological NABET Events &amp; Compliance Actions</div>
      </div>

      <div class="table-responsive">
        <table>
          <thead>
            <tr>
              <th style="width: 20%;">Timestamp</th>
              <th style="width: 24%;">Action Performed</th>
              <th style="width: 38%;">Description &amp; Scope</th>
              <th style="width: 18%;">Authority</th>
            </tr>
          </thead>
          <tbody>
            @foreach($application->activityLogs->take(12) as $log)
              <tr>
                <td class="font-mono" style="font-size:11.5px; color:var(--text-sub);">{{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : 'N/A' }}</td>
                <td><span class="badge badge-validated" style="font-size:10px;">{{ strtoupper(str_replace('_', ' ', $log->action)) }}</span></td>
                <td><strong>{{ $log->title }}</strong> @if($log->details) &mdash; {{ $log->details }} @endif</td>
                <td><strong style="font-size:11.5px;">{{ $log->user?->name ?? 'System Admin' }}</strong></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif

    <!-- 8. STATUTORY COMPLIANCE DECLARATION -->
    <div class="signoff-section">
      <div class="certification-declaration">
        <strong>NABET Accreditation Declaration:</strong> I hereby certify that the selected accreditation category, organization details, RA/SA assessment records, statutory application documents, NC replies, and organizational repository folders for NABET Application No: <strong>{{ $appNo }}</strong> (Common ID: <strong>{{ $commonId }}</strong>) have been reviewed for accuracy and completeness.
      </div>
    </div>

    <!-- REPORT FOOTER -->
    <div class="dossier-footer">
      <div>
        <strong>GTMS Enterprise Scrutiny System</strong> &middot; Generated on {{ date('d M Y, h:i:s A') }} &middot; Standalone NABET Accreditation Record
      </div>
      <div class="security-hash">
        DocHash: {{ strtoupper(substr(hash('sha256', ($application->application_no ?? '—') . ($application->created_at ?? now())), 0, 16)) }}
      </div>
    </div>

  </div>

  <script>
    function toggleReportTheme() {
      var body = document.body;
      var currentTheme = body.getAttribute('data-theme') || 'light';
      var newTheme = currentTheme === 'light' ? 'dark' : 'light';
      body.setAttribute('data-theme', newTheme);

      var icon = document.getElementById('themeIcon');
      var text = document.getElementById('themeText');
      if (newTheme === 'dark') {
        icon.className = 'bi bi-sun';
        text.textContent = 'Light View';
      } else {
        icon.className = 'bi bi-moon-stars';
        text.textContent = 'Dark View';
      }
    }

    window.addEventListener('DOMContentLoaded', function() {
      var params = new URLSearchParams(window.location.search);
      if (params.get('autoprint') === '1') {
        setTimeout(function() { window.print(); }, 400);
      }
    });

    function copyReportSummary() {
      var summary = "GTMS NABET ACCREDITATION APPLICATION REPORT\n" +
        "Application No: " + @json($appNo) + "\n" +
        "Common ID: " + @json($commonId) + "\n" +
        "Status: " + @json(strtoupper($statusSlug)) + "\n" +
        "Organization: " + @json($application->organization_name ?: 'N/A') + "\n" +
        "Category: " + @json(($application->category_name ?: 'QCI-NABET EIA') . ' (' . ($application->category_code ?: 'EIA') . ')') + "\n" +
        "Active Assessment: " + @json($application->selectedAssessment?->label ?: 'Unselected') + "\n" +
        "App Docs: {{ $appCatsPopulated }} / {{ count($step4Categories) }} Categories ({{ $appDocFilesCount }} Files)\n" +
        "Repository: {{ $repoPopulated }} / 50 Folders ({{ $repoFilesCount }} Files)\n" +
        "NC Summary: {{ $ncOpen }} Open / {{ $ncReplied }} Replied / {{ $ncVerified }} Verified\n" +
        "Payment: Paid ₹ {{ inr((float)($application->paid_amount ?? 0)) }} (" + @json(ucfirst($application->payment_status ?: 'pending')) + ")\n" +
        "Timestamp: " + new Date().toLocaleString();

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(summary).then(function() {
          GTMS.alert('NABET Dossier report summary copied to clipboard!', 'success');
        });
      } else {
        var temp = document.createElement('textarea');
        temp.value = summary;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        GTMS.alert('NABET Dossier report summary copied to clipboard!', 'success');
      }
    }
  </script>
</body>
</html>
