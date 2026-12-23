@extends('layouts.app')
@section('title', 'NABET Application Dossier #' . ($application->application_no ?? '—'))
@section('main_content')
@include('layouts.partials.workspace_theme')

@php
  $appId = $application->application_no;
  $commonId = $application->common_id ?: ('GTMS-' . $appId);
  $catTitle = $application->category_name ?: 'QCI–NABET EIA Consultant Organization';
  $catCode = $application->category_code ?: 'EIA';
  $orgName = $application->organization_name ?: 'Untitled Organization';
  $orgCity = $application->headquarters_location ?: 'Not specified';
  $orgRef = $application->accreditation_ref ?: 'N/A';

  $status = $application->status ?? 'draft';
  $isAccredited = ($status === 'accredited');
  $isNcOpen = ($status === 'nc_open');
  $isUnderAssess = ($status === 'under_assessment');

  $raList = $application->assessmentRecords->where('record_type', 'RA')->values();
  $saList = $application->assessmentRecords->where('record_type', 'SA')->values();
  $activeAssess = $application->selectedAssessment;

  $step4Cats = $dossierData['step4Categories'] ?? [];
  $step4Employees = $dossierData['step4Employees'] ?? [];
  $appDocs = $application->documents->where('section', \App\Models\Nabet\NabetDocument::SECTION_APPLICATION)->values();
  $appDocCatsPopulated = collect($step4Cats)->filter(fn($c) => count($c['files']) > 0)->count();
  $repoCategories = $dossierData['repoCategories'] ?? [];
  $repoFoldersPopulated = collect($repoCategories)->sum(fn($c) => collect($c['folders'])->filter(fn($f) => count($f['files']) > 0)->count());
  $targetInvCatCode = strtoupper((string) $catCode) === 'AEA' ? 'B' : 'A';
  $invoiceDocCategories = collect($dossierData['invoiceDocCategories'] ?? [])
      ->filter(fn($c) => ($c['code'] ?? '') === $targetInvCatCode)
      ->values()
      ->all();
  $invFoldersTotal = collect($invoiceDocCategories)->sum(fn($c) => count($c['folders']));
  $invFoldersPopulated = collect($invoiceDocCategories)->sum(fn($c) => collect($c['folders'])->filter(fn($f) => count($f['files']) > 0)->count());
  $invFilesCount = collect($invoiceDocCategories)->sum(fn($c) => collect($c['folders'])->sum(fn($f) => count($f['files'])) + count($c['extraFiles'] ?? []));
  $resultDocs = $application->documents->where('section', \App\Models\Nabet\NabetDocument::SECTION_RESULT)->values();

  $allFiles = $application->documents;
  $totalFiles = $allFiles->count();
  $verifiedFiles = $allFiles->where('scrutiny_status', 'verified')->count();
  $allVerified = ($totalFiles > 0 && $verifiedFiles >= $totalFiles);

  $ncOpen = $application->ncRecords->where('status', 'open')->count();
  $ncReplied = $application->ncRecords->where('status', 'reply_submitted')->count();
  $ncVerified = $application->ncRecords->where('status', 'verified')->count();
  $ncTotal = $application->ncRecords->count();

  $pStatus = strtolower($application->payment_status ?: 'pending');
  $stageDuration = $application->updated_at
      ? $application->updated_at->diffForHumans(null, true)
      : ($application->created_at ? $application->created_at->diffForHumans(null, true) : 'Active');

  $canEdit = auth()->user()?->can('nabet.edit') ?? false;
@endphp

<style>
  :root, body:not([data-theme-version="dark"]) {
    --dossier-bg: #f8fafc;
    --dossier-card-bg: #ffffff;
    --dossier-card-header: #f8fafc;
    --dossier-card-border: #e2e8f0;
    --dossier-card-shadow: 0 1px 3px rgba(15, 23, 42, 0.05), 0 1px 2px rgba(15, 23, 42, 0.02);
    --dossier-card-hover: 0 8px 24px -4px rgba(15, 23, 42, 0.08);

    --dossier-text-title: #0f172a;
    --dossier-text-body: #1e293b;
    --dossier-text-muted: #64748b;
    --dossier-text-dim: #94a3b8;

    --dossier-navy: #0f1e4d;
    --dossier-navy-soft: #eff6ff;
    --dossier-navy-border: #bfdbfe;

    --dossier-table-th: #f8fafc;
    --dossier-table-stripe: #fcfdfe;
    --dossier-table-border: #edf2f7;
    --dossier-table-hover: #f1f5f9;

    --dossier-chip-bg: #f1f5f9;
    --dossier-chip-border: #cbd5e1;
    --dossier-chip-text: #334155;

    --dossier-action-btn-bg: #ffffff;
    --dossier-action-btn-border: #cbd5e1;
    --dossier-action-btn-color: #334155;
    --dossier-action-btn-hover: #f1f5f9;
  }

  body[data-theme-version="dark"],
  [data-theme-version="dark"] {
    --dossier-bg: #121316;
    --dossier-card-bg: #1a1c23;
    --dossier-card-header: #21242d;
    --dossier-card-border: #2c303c;
    --dossier-card-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
    --dossier-card-hover: 0 10px 30px rgba(0, 0, 0, 0.6);

    --dossier-text-title: #f8fafc;
    --dossier-text-body: #e2e8f0;
    --dossier-text-muted: #94a3b8;
    --dossier-text-dim: #64748b;

    --dossier-navy: #60a5fa;
    --dossier-navy-soft: rgba(59, 130, 246, 0.15);
    --dossier-navy-border: rgba(59, 130, 246, 0.35);

    --dossier-table-th: #21242d;
    --dossier-table-stripe: #1d2028;
    --dossier-table-border: #2b2f3a;
    --dossier-table-hover: #262934;

    --dossier-chip-bg: #222631;
    --dossier-chip-border: #373d4d;
    --dossier-chip-text: #e2e8f0;

    --dossier-action-btn-bg: #222631;
    --dossier-action-btn-border: #373d4d;
    --dossier-action-btn-color: #e2e8f0;
    --dossier-action-btn-hover: #2c313f;
  }

  .dossier-book-shell {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: var(--dossier-text-body);
  }
  .dossier-book-masthead {
    background: var(--dossier-card-bg);
    border: 1px solid var(--dossier-card-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    box-shadow: var(--dossier-card-shadow);
    margin-bottom: 1.5rem;
    position: relative;
    overflow: hidden;
  }
  .dossier-back-link {
    display: flex;
    width: fit-content;
    align-items: center;
    gap: 6px;
    font-size: 0.8rem;
    font-weight: 600;
    color: #64748b;
    text-decoration: none;
    margin-bottom: 10px;
    transition: color 0.15s ease, transform 0.2s ease;
  }
  .dossier-back-link:hover { color: #0f1e4d; }
  .dossier-back-link:hover i { transform: translateX(-3px); }
  .dossier-back-link i { transition: transform 0.2s ease; }
  body[data-theme-version="dark"] .dossier-back-link:hover { color: #93c5fd; }

  .dossier-badge-crest {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.25rem 0.65rem;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    background: var(--dossier-navy-soft);
    color: var(--dossier-navy);
    border: 1px solid var(--dossier-navy-border);
  }
  .dossier-title-main {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--dossier-text-title);
    letter-spacing: -0.02em;
    margin-bottom: 0.25rem;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
  }
  .dossier-title-sub { font-size: 0.92rem; color: var(--dossier-text-muted); font-weight: 500; }

  .dossier-toolbar-actions { display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; }
  .btn-dossier-tool {
    min-width: 40px;
    height: 40px;
    padding: 0 12px;
    gap: 6px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--dossier-action-btn-border);
    background: var(--dossier-action-btn-bg);
    color: var(--dossier-action-btn-color);
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
  }
  .btn-dossier-tool:hover {
    background: var(--dossier-action-btn-hover);
    color: var(--dossier-navy);
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
  }
  .btn-dossier-tool .tool-label {
    font-size: 0.8rem;
    font-weight: 600;
    line-height: 1;
    color: var(--dossier-text-title);
    white-space: nowrap;
  }
  .btn-dossier-tool.active-primary {
    background: #0f1e4d;
    border-color: #0f1e4d;
    color: #ffffff;
  }
  .btn-dossier-tool.active-primary .tool-label { color: #ffffff; }
  .btn-dossier-tool.active-primary:hover { background: #1e3a8a; border-color: #1e3a8a; color: #ffffff; }

  /* Separated Employee Vault Cards in Chapter IV */
  .dossier-emp-card {
    background: var(--dossier-card-bg);
    border: 1px solid var(--dossier-card-border);
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(15, 30, 77, 0.05);
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
  }
  .dossier-emp-card:hover {
    border-color: var(--dossier-navy-border);
    box-shadow: 0 6px 18px rgba(15, 30, 77, 0.08);
  }
  .dossier-emp-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 0.95rem 1.2rem;
    background: linear-gradient(125deg, rgba(45, 212, 191, 0.11), rgba(167, 139, 250, 0.15));
    border-bottom: 1px solid var(--dossier-table-border);
  }
  .dossier-emp-avatar {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.85rem;
    background: linear-gradient(135deg, #0f1e4d, #4f46e5);
    color: #ffffff;
    flex-shrink: 0;
  }
  .dossier-emp-card .doc-table thead th {
    background: var(--dossier-table-th);
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.7rem 1.15rem;
  }
  .dossier-emp-card .doc-table tbody td {
    padding: 0.9rem 1.15rem;
    vertical-align: top;
  }
  .dossier-emp-card .doc-table tbody tr:last-child td {
    border-bottom: none;
  }
  .dossier-file-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    padding: 6px 8px;
    border-radius: 8px;
    background: var(--dossier-table-stripe);
    border: 1px solid var(--dossier-table-border);
  }
  .dossier-file-main {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    min-width: 0;
    flex: 1 1 220px;
  }
  .dossier-file-title {
    font-weight: 600;
    font-size: 0.84rem;
    line-height: 1.35;
    color: var(--dossier-text-title);
    overflow-wrap: anywhere;
  }
  .dossier-file-meta {
    font-size: 0.72rem;
    color: var(--dossier-text-muted);
    line-height: 1.35;
    margin-top: 2px;
    overflow-wrap: anywhere;
  }
  .dossier-file-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
    flex-shrink: 0;
  }
  .emp-filter-pills {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 6px;
    margin-bottom: 12px;
  }
  .emp-filter-btn {
    border: 1px solid var(--dossier-chip-border);
    background: var(--dossier-chip-bg);
    color: var(--dossier-chip-text);
    border-radius: 999px;
    padding: 4px 12px;
    font-size: 0.78rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .emp-filter-btn.active {
    background: #0f1e4d;
    border-color: #0f1e4d;
    color: #ffffff;
  }
  body[data-theme-version="dark"] .emp-filter-btn.active {
    background: #3b82f6;
    border-color: #3b82f6;
  }

  .dossier-meta-bar { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.75rem; font-size: 0.8rem; }
  .dossier-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.22rem 0.65rem;
    background: var(--dossier-chip-bg);
    border: 1px solid var(--dossier-chip-border);
    color: var(--dossier-chip-text);
    border-radius: 8px;
    font-size: 0.78rem;
    font-weight: 500;
  }
  .status-stamp-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.25rem 0.75rem;
    border-radius: 999px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }
  .status-stamp-pill.under-scrutiny { background: #fffbeb; border: 1px solid #fde68a; color: #b45309; }
  .status-stamp-pill.validated { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
  .status-stamp-pill.approved { background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857; }
  .status-stamp-pill.revision { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
  .blip-pulse { width: 8px; height: 8px; border-radius: 50%; background: currentColor; display: inline-block; animation: blipAnim 2s infinite ease-in-out; }
  @keyframes blipAnim { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: 0.35; transform: scale(0.8); } }

  .btn-copy-chip {
    width: 22px; height: 22px; border-radius: 5px;
    display: inline-flex; align-items: center; justify-content: center;
    background: transparent; border: 1px solid transparent; color: var(--dossier-text-dim);
    font-size: 0.75rem; cursor: pointer; padding: 0; margin-left: 0.25rem; transition: all 0.15s ease;
  }
  .btn-copy-chip:hover { background: var(--dossier-chip-bg); border-color: var(--dossier-chip-border); color: var(--dossier-navy); transform: scale(1.1); }
  .btn-copy-chip.copied { color: #10b981 !important; border-color: #10b981 !important; }

  /* KPI Cards */
  .dossier-kpi-card {
    background: var(--dossier-card-bg);
    border: 1px solid var(--dossier-card-border);
    border-radius: 14px;
    padding: 1.15rem 1.25rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 126px;
    box-shadow: var(--dossier-card-shadow);
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
  }
  .dossier-kpi-card:hover { transform: translateY(-2px); box-shadow: var(--dossier-card-hover); border-color: var(--dossier-navy-border); }
  .dossier-kpi-head { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.5rem; }
  .dossier-kpi-label { font-size: 0.78rem; font-weight: 600; color: var(--dossier-text-muted); margin: 0; }
  .dossier-kpi-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; }
  .dossier-kpi-icon.icon-teal { background: #e6fffa; color: #0d9488; border: 1px solid #b2f5ea; }
  .dossier-kpi-icon.icon-purple { background: #f3e8ff; color: #7c3aed; border: 1px solid #e9d5ff; }
  .dossier-kpi-icon.icon-green { background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; }
  .dossier-kpi-icon.icon-orange { background: #fff7ed; color: #ea580c; border: 1px solid #fed7aa; }
  .dossier-kpi-value { font-size: 1.55rem; font-weight: 800; color: var(--dossier-text-title); line-height: 1.15; margin: 0.15rem 0 0.55rem 0; }
  .dossier-kpi-total { font-size: 1rem; font-weight: 500; color: var(--dossier-text-dim); margin-left: 2px; }
  .dossier-kpi-foot { display: flex; align-items: center; margin-top: auto; }
  .dossier-kpi-pill { display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.72rem; font-weight: 600; padding: 0.22rem 0.65rem; border-radius: 999px; }
  .dossier-kpi-pill.pill-success { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
  .dossier-kpi-pill.pill-warning { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
  .dossier-kpi-pill.pill-neutral { background: var(--dossier-chip-bg); color: var(--dossier-text-muted); border: 1px solid var(--dossier-chip-border); }

  /* Card Panels & Chapter Headers */
  .card-panel {
    background: var(--dossier-card-bg);
    border: 1px solid var(--dossier-card-border);
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--dossier-card-shadow);
  }
  .chapter-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    margin-bottom: 1.25rem;
    padding-bottom: 0.85rem;
    border-bottom: 1px solid var(--dossier-card-border);
    flex-wrap: wrap;
  }
  .chapter-title-group { display: flex; align-items: center; gap: 0.65rem; }
  .chapter-tag {
    font-size: 0.7rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase;
    background: var(--dossier-navy-soft); color: var(--dossier-navy);
    padding: 0.2rem 0.55rem; border-radius: 6px; border: 1px solid var(--dossier-navy-border);
  }
  .panel-title { font-size: 1rem; font-weight: 700; color: var(--dossier-text-title); margin: 0; }
  .panel-sub { font-size: 0.78rem; color: var(--dossier-text-muted); margin-top: 0.15rem; margin-bottom: 0; }

  .data-cell {
    background: var(--dossier-table-stripe);
    border: 1px solid var(--dossier-table-border);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.18s ease;
  }
  .data-cell:hover { background: var(--dossier-table-hover); border-color: var(--dossier-chip-border); }
  .data-cell-label { font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--dossier-text-muted); margin-bottom: 0.35rem; }
  .data-cell-value { font-size: 0.92rem; font-weight: 700; color: var(--dossier-text-title); word-break: break-word; display: flex; align-items: center; gap: 0.25rem; }
  .data-cell-sub { font-size: 0.75rem; color: var(--dossier-text-muted); margin-top: 0.25rem; }

  /* Stepper */
  .flow-stepper { display: flex; align-items: flex-start; justify-content: space-between; position: relative; padding: 0.5rem 0; overflow-x: auto; }
  .flow-stepper::before { content: ''; position: absolute; top: 24px; left: 5%; right: 5%; height: 3px; background: var(--dossier-card-border); z-index: 1; }
  .fstep { flex: 1; text-align: center; position: relative; z-index: 2; min-width: 110px; }
  .fstep .circ {
    width: 40px; height: 40px; border-radius: 50%; background: var(--dossier-card-bg);
    border: 2px solid var(--dossier-card-border); color: var(--dossier-text-muted); font-weight: 700;
    display: inline-flex; align-items: center; justify-content: center; font-size: 0.9rem;
    box-shadow: 0 0 0 4px var(--dossier-card-bg);
  }
  .fstep.done .circ { background: #10b981; border-color: #10b981; color: #ffffff; }
  .fstep.active .circ { background: #f59e0b; border-color: #f59e0b; color: #ffffff; box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.25); }
  .fstep .flabel { font-size: 0.78rem; font-weight: 700; margin-top: 0.5rem; color: var(--dossier-text-title); }
  .fstep .fsub { font-size: 0.7rem; color: var(--dossier-text-muted); }

  /* Filter Tabs & Doc Table */
  .doc-filter-pills { display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap; margin-bottom: 1rem; }
  .doc-filter-btn {
    border: 1px solid var(--dossier-card-border); background: var(--dossier-card-bg); color: var(--dossier-text-muted);
    border-radius: 20px; padding: 0.25rem 0.75rem; font-size: 0.75rem; font-weight: 600; cursor: pointer;
  }
  .doc-filter-btn:hover { background: var(--dossier-table-hover); color: var(--dossier-text-title); }
  .doc-filter-btn.active { background: var(--dossier-navy-soft); border-color: var(--dossier-navy-border); color: var(--dossier-navy); }

  .doc-table thead th {
    background: var(--dossier-table-th); color: var(--dossier-text-muted); font-size: 0.74rem; font-weight: 700;
    text-transform: uppercase; letter-spacing: 0.04em; padding: 0.75rem 0.85rem; border-bottom: 1px solid var(--dossier-card-border);
  }
  .doc-table tbody td { padding: 0.75rem 0.85rem; border-bottom: 1px solid var(--dossier-table-border); color: var(--dossier-text-body); }
  .doc-table tbody tr:hover { background: var(--dossier-table-hover); }

  .btn-action-icon {
    width: 32px; height: 32px; border-radius: 8px;
    display: inline-flex; align-items: center; justify-content: center;
    border: 1px solid var(--dossier-action-btn-border); background: var(--dossier-action-btn-bg); color: var(--dossier-action-btn-color);
    font-size: 0.85rem; cursor: pointer; padding: 0; transition: all 0.18s ease; text-decoration: none;
  }
  .btn-action-icon:hover { transform: translateY(-1px); box-shadow: 0 3px 8px rgba(0,0,0,0.12); }
  .btn-action-icon.btn-view:hover { background: #eff6ff; border-color: #3b82f6; color: #2563eb; }
  .btn-action-icon.btn-valid:hover { background: #ecfdf5; border-color: #10b981; color: #059669; }
  .btn-action-icon.btn-flag:hover { background: #fef2f2; border-color: #ef4444; color: #dc2626; }
  .btn-action-icon.btn-undo:hover { background: #f8fafc; border-color: #94a3b8; color: #475569; }
  .btn-action-icon.btn-upload { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
  .btn-action-icon.btn-upload:hover { background: #1d4ed8; border-color: #1d4ed8; color: #ffffff; }

  /* Repository Category & Tiles */
  .nabet-info-cat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 0.65rem; margin-bottom: 1rem; }
  .nabet-info-cat-card {
    border: 1px solid var(--dossier-card-border); border-radius: 10px; background: var(--dossier-card-bg);
    text-align: left; overflow: hidden; cursor: pointer; transition: all 0.18s ease; padding: 0;
  }
  .nabet-info-cat-card.active { border-color: #0F1E4D; box-shadow: 0 0 0 2px rgba(15,30,77,0.16); }
  .nabet-info-cat-bar { padding: 0.4rem 0.65rem; color: #fff; font-size: 0.7rem; font-weight: 700; display: flex; justify-content: space-between; }
  .nabet-info-cat-body { padding: 0.55rem 0.65rem; }
  .nabet-folder-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 0.65rem; }
  .nabet-folder-tile {
    display: flex; align-items: flex-start; gap: 0.65rem; padding: 0.7rem 0.8rem; border-radius: 10px;
    border: 1px solid var(--dossier-table-border); background: var(--dossier-table-stripe); cursor: pointer; transition: all 0.15s ease;
  }
  .nabet-folder-tile:hover { border-color: var(--dossier-navy-border); background: var(--dossier-table-hover); transform: translateY(-1px); }
  .nabet-folder-tile.has-files { border-color: #bbf7d0; background: rgba(236, 253, 245, 0.55); }
  .nabet-folder-ico { font-size: 1.25rem; color: var(--dossier-navy); }
  .nabet-folder-tile.has-files .nabet-folder-ico { color: #059669; }
  .nabet-folder-code { font-family: monospace; font-size: 0.72rem; font-weight: 700; color: var(--dossier-text-muted); }
  .nabet-folder-name { font-size: 0.8rem; font-weight: 600; color: var(--dossier-text-title); line-height: 1.3; margin-top: 2px; }

  /* Timeline */
  .timeline { position: relative; padding-left: 1.5rem; }
  .timeline::before { content: ''; position: absolute; left: 6px; top: 6px; bottom: 6px; width: 2px; background: var(--dossier-card-border); }
  .tl-item { position: relative; margin-bottom: 1.1rem; }
  .tl-item::before { content: ''; position: absolute; left: -1.5rem; top: 5px; width: 10px; height: 10px; border-radius: 50%; background: var(--dossier-navy); border: 2px solid var(--dossier-card-bg); }
  .tl-title { font-size: 0.82rem; font-weight: 700; color: var(--dossier-text-title); }
  .tl-desc { font-size: 0.75rem; color: var(--dossier-text-muted); margin-top: 0.15rem; }
  .tl-meta { font-size: 0.7rem; color: var(--dossier-text-dim); margin-top: 0.2rem; }

  @media (max-width: 575.98px) {
    .btn-dossier-tool { padding: 0; width: 42px; height: 42px; }
    .btn-dossier-tool .tool-label { display: none; }
  }
</style>

<div class="content-body gtms-workspace default-height dossier-book-shell" id="gtms-nabet-dossier">
  <div class="container-fluid">
    <div class="content">

      <!-- EXECUTIVE BOOK MASTHEAD -->
      <div class="dossier-book-masthead">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
          <div>
            <a href="{{ route('nabet.directory') }}" class="dossier-back-link">
              <i class="bi bi-arrow-left"></i> Back to NABET Applications
            </a>
            <div class="dossier-badge-crest mb-2">
              <i class="bi bi-award-fill"></i> QCI&ndash;NABET Accreditation &bull; Standalone GTMS Dossier
            </div>
            <div class="dossier-title-main">
              <span>NABET Dossier #{{ $appId }}</span>
              <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $appId }}" data-copy-label="Application Number" data-bs-toggle="tooltip" title="Copy Application Number">
                <i class="bi bi-clipboard"></i>
              </button>
              <span class="dossier-title-sub ms-1">&mdash; {{ $orgName }}</span>
              @if($application->organization_name)
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $orgName }}" data-copy-label="Organization Name" data-bs-toggle="tooltip" title="Copy Organization Name">
                  <i class="bi bi-clipboard"></i>
                </button>
              @endif
            </div>

            <div class="dossier-meta-bar">
              @php
                $pillClass = $isAccredited ? 'approved' : ($isNcOpen ? 'revision' : ($isUnderAssess ? 'validated' : 'under-scrutiny'));
              @endphp
              <span class="status-stamp-pill {{ $pillClass }}">
                <span class="blip-pulse"></span>
                {{ ucfirst(str_replace('_', ' ', $status)) }}
              </span>

              <span class="dossier-chip">
                <i class="bi bi-fingerprint text-warning"></i>
                <span>Common ID: <b>{{ $commonId }}</b></span>
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $commonId }}" data-copy-label="Common ID" data-bs-toggle="tooltip" title="Copy Common ID">
                  <i class="bi bi-clipboard"></i>
                </button>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-diagram-3 text-primary"></i>
                <span>{{ $catCode }} &bull; {{ $catTitle }}</span>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-geo-alt text-danger"></i>
                <span>{{ $orgCity }}</span>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-calendar3 text-secondary"></i>
                <span>Filed {{ $application->created_at ? $application->created_at->format('d M Y') : date('d M Y') }}</span>
              </span>
            </div>
          </div>

          <!-- Quick Action Icon Toolbar (Single Clean Header Bar matching ViewApplication) -->
          <div class="dossier-toolbar-actions">
            @include('pages.corrections.button', ['module'=>'nabet','record'=>$application])
            <a href="{{ route('nabet.print', ['id' => $application->id]) }}" target="_blank" class="btn-dossier-tool" data-bs-toggle="tooltip" title="Open Official Dossier Report">
              <i class="bi bi-file-earmark-pdf text-danger"></i>
              <span class="tool-label">PDF</span>
            </a>

            <button type="button" id="btn_print_official_report" class="btn-dossier-tool" data-bs-toggle="tooltip" title="Print Official Dossier Report (Ctrl+P)">
              <i class="bi bi-printer text-secondary"></i>
              <span class="tool-label">Print</span>
            </button>

            <button type="button" id="btn_copy_dossier_summary" class="btn-dossier-tool" data-bs-toggle="tooltip" title="Copy Complete Executive Summary">
              <i class="bi bi-clipboard-check text-success"></i>
              <span class="tool-label">Copy Summary</span>
            </button>

            <a href="{{ route('nabet.show', ['id' => $application->id]) }}" class="btn-dossier-tool" data-bs-toggle="tooltip" title="Refresh &amp; Sync Dossier">
              <i class="bi bi-arrow-clockwise text-primary"></i>
              <span class="tool-label">Refresh</span>
            </a>

            @can('nabet.invoice.create')
              <a href="{{ route('nabet.invoices.create', ['application' => $application->id]) }}" class="btn-dossier-tool" data-bs-toggle="tooltip" title="Create Standalone NABET Invoice">
                <i class="bi bi-receipt-cutoff text-success"></i>
                <span class="tool-label">Invoice</span>
              </a>
            @endcan

            @if(!$application->submitted_at || \App\Support\CompletedEdit::allowed())
            @canany(['nabet.edit', 'nabet.create', 'nabet.manage'])
              <a href="{{ route('nabet.index', ['id' => $application->id]) }}?step=1" class="btn-dossier-tool" data-bs-toggle="tooltip" title="Edit Application in 10-Step Wizard">
                <i class="bi bi-pencil-square text-primary"></i>
                <span class="tool-label">Edit</span>
              </a>
            @endcanany

            @endif
            @can('nabet.create')
              <a href="{{ route('nabet.index') }}" class="btn-dossier-tool active-primary" data-bs-toggle="tooltip" title="New NABET Application">
                <i class="bi bi-plus-lg"></i>
                <span class="tool-label">New</span>
              </a>
            @endcan
          </div>
        </div>
      </div>

      <!-- EXECUTIVE KPI METRICS ROW -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Application Documents</span>
              <div class="dossier-kpi-icon icon-teal"><i class="fa fa-folder"></i></div>
            </div>
            <div class="dossier-kpi-value">{{ $appDocCatsPopulated }} <span class="dossier-kpi-total">/ 7</span></div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill {{ $appDocCatsPopulated >= 7 ? 'pill-success' : 'pill-warning' }}">
                <i class="bi {{ $appDocCatsPopulated >= 7 ? 'bi-check-circle-fill' : 'bi-clock-fill' }}"></i>
                {{ $appDocCatsPopulated >= 7 ? 'All Categories' : (7 - $appDocCatsPopulated) . ' Categories Pending' }}
              </span>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">50-Folder Repository</span>
              <div class="dossier-kpi-icon icon-purple"><i class="bi bi-archive"></i></div>
            </div>
            <div class="dossier-kpi-value">{{ $repoFoldersPopulated }} <span class="dossier-kpi-total">/ 50</span></div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill {{ $repoFoldersPopulated >= 50 ? 'pill-success' : 'pill-neutral' }}">
                <i class="bi bi-folder2-open"></i> GTMS-F Controlled Vault
              </span>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Verified Files</span>
              <div class="dossier-kpi-icon icon-green"><i class="bi bi-shield-check"></i></div>
            </div>
            <div class="dossier-kpi-value" id="kpi-validated-count">{{ $verifiedFiles }} <span class="dossier-kpi-total">/ {{ $totalFiles }}</span></div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill {{ $allVerified ? 'pill-success' : 'pill-warning' }}" id="kpi-validated-sub">
                <i class="bi {{ $allVerified ? 'bi-check-circle-fill' : 'bi-clock-fill' }}"></i>
                <span id="kpi-validated-text">{{ $allVerified ? 'All Verified' : ($totalFiles > 0 ? ($totalFiles - $verifiedFiles) . ' Awaiting Scrutiny' : 'No Files Uploaded') }}</span>
              </span>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Active Assessment</span>
              <div class="dossier-kpi-icon icon-orange"><i class="bi bi-clipboard2-pulse"></i></div>
            </div>
            <div class="dossier-kpi-value">{{ $activeAssess ? $activeAssess->label : 'Unselected' }}</div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill pill-neutral">
                <i class="bi bi-stopwatch"></i> {{ $raList->count() }} RA &middot; {{ $saList->count() }} SA &middot; {{ $stageDuration }}
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- CHAPTER I: ORGANIZATION & ACCREDITATION IDENTITY -->
      <div class="card-panel">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Chapter I</span>
            <div>
              <h5 class="panel-title"><i class="fa fa-id-card text-primary me-2"></i>Organization &amp; NABET Accreditation Profile</h5>
              <div class="panel-sub">Registered entity metadata, scheme track, and scope overview</div>
            </div>
          </div>
          <span class="dossier-chip"><i class="fa fa-database text-primary"></i> Application ID: #{{ $application->id }}</span>
        </div>

        <div class="row g-3 mb-3">
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Organization / Firm Name</div>
              <div class="data-cell-value">
                <span class="data-value-text">{{ $orgName }}</span>
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $orgName }}" data-copy-label="Organization Name" data-bs-toggle="tooltip" title="Copy Organization Name"><i class="bi bi-clipboard"></i></button>
              </div>
              <div class="data-cell-sub">NABET Applicant Entity</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Accreditation Category</div>
              <div class="data-cell-value">
                <span class="data-value-text">{{ $catTitle }}</span>
              </div>
              <div class="data-cell-sub font-monospace">Scheme Code: {{ $catCode }}</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Accreditation Reference</div>
              <div class="data-cell-value font-monospace">
                <span class="data-value-text">{{ $orgRef }}</span>
                @if($application->accreditation_ref)
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $orgRef }}" data-copy-label="Accreditation Ref" data-bs-toggle="tooltip" title="Copy Accreditation Ref"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">Common ID: {{ $commonId }}</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Headquarters / Location</div>
              <div class="data-cell-value">
                <span class="data-value-text">{{ $orgCity }}</span>
                @if($application->headquarters_location)
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $orgCity }}" data-copy-label="Location" data-bs-toggle="tooltip" title="Copy Location"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">Primary Operational Office</div>
            </div>
          </div>
        </div>

        <div class="data-cell">
          <div class="data-cell-label"><i class="bi bi-file-richtext me-1"></i> Organization Details &amp; Accreditation Scope</div>
          <div class="small" style="color:var(--dossier-text-body);">
            @if(trim(strip_tags((string) $application->organization_details_html)) !== '')
              {!! $application->organization_details_html !!}
            @else
              <span class="text-muted fst-italic">No detailed organization scope entered yet.</span>
            @endif
          </div>
        </div>
      </div>

      <!-- CHAPTER II & III: ASSESSMENT PROCESS & BILLING LEDGER ROW -->
      <div class="row g-3 mb-4">
        <div class="col-lg-7">
          <div class="card-panel h-100 mb-0">
            <div class="chapter-header">
              <div class="chapter-title-group">
                <span class="chapter-tag">Chapter II</span>
                <div>
                  <h5 class="panel-title"><i class="bi bi-clipboard2-pulse text-primary me-2"></i>Assessment Process (RA &amp; SA)</h5>
                  <div class="panel-sub">Re-Accreditation &amp; Surveillance Assessment serial logs</div>
                </div>
              </div>
              <span class="dossier-chip">{{ $raList->count() + $saList->count() }} Record(s)</span>
            </div>

            <div class="row g-3">
              <div class="col-md-6">
                <div class="border rounded-3 overflow-hidden" style="border-color:var(--dossier-card-border) !important;">
                  <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center" style="background:var(--dossier-table-th);">
                    <span class="fw-bold text-primary small">RA Records</span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">{{ $raList->count() }}</span>
                  </div>
                  <table class="table table-sm mb-0 small">
                    <tbody>
                      @forelse($raList as $r)
                        <tr>
                          <td class="ps-3 fw-bold font-monospace">{{ $r->label }}</td>
                          <td class="text-end pe-3">
                            @if($activeAssess && $activeAssess->id === $r->id)
                              <span class="badge bg-success-subtle text-success border">Active</span>
                            @else
                              <span class="badge bg-secondary-subtle text-secondary border">{{ ucfirst($r->status) }}</span>
                            @endif
                          </td>
                        </tr>
                      @empty
                        <tr><td colspan="2" class="text-center text-muted py-3">No RA records yet.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </div>

              <div class="col-md-6">
                <div class="border rounded-3 overflow-hidden" style="border-color:var(--dossier-card-border) !important;">
                  <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center" style="background:var(--dossier-table-th);">
                    <span class="fw-bold text-success small">SA Records</span>
                    <span class="badge bg-success-subtle text-success rounded-pill">{{ $saList->count() }}</span>
                  </div>
                  <table class="table table-sm mb-0 small">
                    <tbody>
                      @forelse($saList as $r)
                        <tr>
                          <td class="ps-3 fw-bold font-monospace">{{ $r->label }}</td>
                          <td class="text-end pe-3">
                            @if($activeAssess && $activeAssess->id === $r->id)
                              <span class="badge bg-success-subtle text-success border">Active</span>
                            @else
                              <span class="badge bg-secondary-subtle text-secondary border">{{ ucfirst($r->status) }}</span>
                            @endif
                          </td>
                        </tr>
                      @empty
                        <tr><td colspan="2" class="text-center text-muted py-3">No SA records yet.</td></tr>
                      @endforelse
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="col-lg-5">
          <div class="card-panel h-100 mb-0">
            <div class="chapter-header">
              <div class="chapter-title-group">
                <span class="chapter-tag">Chapter III</span>
                <div>
                  <h5 class="panel-title"><i class="bi bi-cash-stack text-success me-2"></i>Financial &amp; NABET Ledger</h5>
                  <div class="panel-sub">Standalone fee settlement &amp; transaction log</div>
                </div>
              </div>
              @if($pStatus === 'paid')
                <span class="badge bg-success-subtle text-success border px-2 py-1">Fully Paid</span>
              @elseif($pStatus === 'partial')
                <span class="badge bg-warning-subtle text-warning border px-2 py-1">Partial</span>
              @else
                <span class="badge bg-danger-subtle text-danger border px-2 py-1">Pending</span>
              @endif
            </div>

            <div class="row g-2 text-center mb-3">
              <div class="col-6">
                <div class="p-2 border rounded" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                  <span class="text-muted d-block small">Applicable</span>
                  <b class="d-block mt-1" style="color:var(--dossier-navy);">{{ $application->applicable_amount ? '₹ ' . inr((float)$application->applicable_amount) : '— (TBD)' }}</b>
                </div>
              </div>
              <div class="col-6">
                <div class="p-2 border rounded" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                  <span class="text-success d-block small">Paid Amount</span>
                  <b class="text-success d-block mt-1">₹ {{ inr((float)($application->paid_amount ?? 0)) }}</b>
                </div>
              </div>
            </div>

            <div class="small border-top pt-2 d-flex flex-column gap-1">
              <div class="d-flex justify-content-between"><span class="text-muted">Payment Mode:</span><strong>{{ $application->payment_mode ?: '—' }}</strong></div>
              <div class="d-flex justify-content-between"><span class="text-muted">Txn / UTR Ref:</span><strong class="font-monospace">{{ $application->transaction_ref ?: '—' }}</strong></div>
              @if($application->paymentRecords->count())
                <div class="mt-2 pt-2 border-top">
                  <div class="fw-bold text-muted mb-1" style="font-size:0.72rem; text-transform:uppercase;">Payment Transaction Records ({{ $application->paymentRecords->count() }})</div>
                  <div class="d-flex flex-column gap-2">
                    @foreach($application->paymentRecords as $prIdx => $pr)
                      @php $prSt = strtolower($pr->payment_status ?: 'pending'); @endphp
                      <div class="p-2 rounded border" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                          <span class="fw-semibold">#{{ $prIdx + 1 }} &bull; {{ $pr->payment_mode }}</span>
                          <span class="badge {{ $prSt === 'paid' ? 'bg-success-subtle text-success' : ($prSt === 'partial' ? 'bg-info-subtle text-primary' : 'bg-warning-subtle text-warning') }} border">{{ strtoupper($prSt) }}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center" style="font-size:0.75rem;">
                          <span class="text-muted">Applicable: <strong class="text-dark">{{ $pr->applicable_amount !== null ? '₹ ' . inr((float)$pr->applicable_amount) : '—' }}</strong></span>
                          <span class="text-muted">Paid: <strong class="text-success">₹ {{ inr((float)$pr->amount) }}</strong></span>
                        </div>
                        <div class="text-muted mt-1" style="font-size:0.71rem;">
                          @if($pr->transaction_date)<span>Date: {{ $pr->transaction_date->format('d M Y') }}</span>@endif
                          @if($pr->transaction_ref)<span> &bull; Ref: <span class="font-monospace">{{ $pr->transaction_ref }}</span></span>@endif
                          @if($pr->remarks)<div class="mt-1">{{ $pr->remarks }}</div>@endif
                        </div>
                      </div>
                    @endforeach
                  </div>
                </div>
              @endif
              @if(isset($invoices) && $invoices->count())
                <div class="mt-2 pt-2 border-top">
                  <div class="fw-bold text-muted mb-1" style="font-size:0.72rem; text-transform:uppercase;">Standalone NABET Invoices ({{ $invoices->count() }})</div>
                  @foreach($invoices->take(3) as $inv)
                    <div class="d-flex justify-content-between align-items-center py-1">
                      <a href="{{ route('nabet.invoices.show', $inv->id) }}" class="font-monospace fw-bold text-decoration-none">{{ $inv->invoice_no }}</a>
                      <span>₹ {{ inr((float)$inv->grand_total) }} <span class="badge bg-light text-dark border">{{ strtoupper($inv->status) }}</span></span>
                    </div>
                  @endforeach
                </div>
              @endif
            </div>
          </div>
        </div>
      </div>

      <!-- ACCREDITATION PROCESS FLOW STEPPER -->
      <div class="card-panel">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Workflow Progress</span>
            <div>
              <h5 class="panel-title">NABET Accreditation Milestone Stepper</h5>
              <div class="panel-sub">Sequential progress from Category Setup through Certificates &amp; Official Report</div>
            </div>
          </div>
        </div>

        <div class="flow-stepper mt-2">
          <div class="fstep done">
            <div class="circ"><i class="bi bi-check-lg"></i></div>
            <div class="flabel">1. Category &amp; Org</div>
            <div class="fsub">{{ $catCode }} Profile</div>
          </div>
          <div class="fstep {{ $appDocCatsPopulated > 0 ? 'done' : 'active' }}">
            <div class="circ">{!! $appDocCatsPopulated > 0 ? '<i class="bi bi-check-lg"></i>' : '2' !!}</div>
            <div class="flabel">2. App Docs (7)</div>
            <div class="fsub">{{ $appDocCatsPopulated }}/7 Categories</div>
          </div>
          <div class="fstep {{ ($ncTotal > 0 && $ncOpen === 0) ? 'done' : ($ncOpen > 0 ? 'active' : '') }}">
            <div class="circ">{!! ($ncTotal > 0 && $ncOpen === 0) ? '<i class="bi bi-check-lg"></i>' : '3' !!}</div>
            <div class="flabel">3. NC &amp; Replies</div>
            <div class="fsub">{{ $ncVerified }}/{{ $ncTotal }} Verified</div>
          </div>
          <div class="fstep {{ $repoFoldersPopulated > 0 ? 'done' : '' }}">
            <div class="circ">{!! $repoFoldersPopulated > 0 ? '<i class="bi bi-check-lg"></i>' : '4' !!}</div>
            <div class="flabel">4. 50-Folder Vault</div>
            <div class="fsub">{{ $repoFoldersPopulated }}/50 Populated</div>
          </div>
          <div class="fstep {{ $isAccredited ? 'done' : '' }}">
            <a href="{{ route('nabet.print', ['id' => $application->id]) }}" target="_blank" style="text-decoration:none; color:inherit;">
              <div class="circ">{!! $isAccredited ? '<i class="bi bi-check-lg"></i>' : '5' !!}</div>
              <div class="flabel">5. Report &amp; Certs</div>
              <div class="fsub">{{ $resultDocs->count() }} Cert(s) &bull; Open PDF</div>
            </a>
          </div>
        </div>

        @if($isAccredited)
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#e6f4ea; border:1px solid #b7e1cd; color:#137333; font-size:.82rem;">
            <i class="bi bi-check-circle-fill fs-6 text-success"></i>
            <div><strong>Application Accredited!</strong> Official compliance dossier report is ready for print and archival.</div>
          </div>
        @elseif($isNcOpen)
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:.82rem;">
            <i class="bi bi-exclamation-triangle-fill fs-6 text-danger"></i>
            <div><strong>Open Non-Conformances ({{ $ncOpen }}):</strong> Corrective replies and verification are pending on NC threads.</div>
          </div>
        @else
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#fffbeb; border:1px solid #fde68a; color:#b45309; font-size:.82rem;">
            <i class="bi bi-info-circle fs-6"></i>
            <div>Inspect uploaded statutory documents below, mark scrutiny verification or flag items with revision notes, or download the official dossier report.</div>
          </div>
        @endif
      </div>

      <!-- MAIN 8 + 4 CONTENT ROW (EXACT VIEWAPPLICATION LAYOUT) -->
      <div class="row g-3">
        <!-- LEFT 8 COLS: CHECKLIST TABLE, NC TRACKER, 50-FOLDER REPOSITORY -->
        <div class="col-lg-8">

          <!-- CHAPTER IV: APPLICATION DOCUMENTS CHECKLIST & SCRUTINY -->
          <div class="card-panel" id="chapter-4">
            <div class="chapter-header">
              <div class="chapter-title-group">
                <span class="chapter-tag">Chapter IV</span>
                <div>
                  <h5 class="panel-title">Application Documents &amp; Scrutiny Vault (7 Categories)</h5>
                  <div class="panel-sub mb-0">
                    @if(count($step4Employees))
                      {{ count($step4Employees) }} Employee{{ count($step4Employees) === 1 ? '' : 's' }} &bull; {{ $appDocs->count() }} attached file(s)
                    @else
                      {{ $appDocCatsPopulated }} of 7 categories populated &bull; {{ $appDocs->count() }} attached file(s)
                    @endif
                  </div>
                </div>
              </div>
            </div>

            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
              <div class="doc-filter-pills mb-0">
                <button type="button" class="doc-filter-btn active" data-doc-filter="all">All Categories {{ count($step4Employees) ? '' : '(7)' }}</button>
                <button type="button" class="doc-filter-btn" data-doc-filter="uploaded">Populated {{ count($step4Employees) ? '' : '(' . $appDocCatsPopulated . ')' }}</button>
                <button type="button" class="doc-filter-btn" data-doc-filter="pending">Missing {{ count($step4Employees) ? '' : '(' . (7 - $appDocCatsPopulated) . ')' }}</button>
              </div>
              @if(count($step4Employees))
                <div class="emp-filter-pills mb-0" id="dossier_emp_filter_pills">
                  <button type="button" class="emp-filter-btn active" data-emp-filter="all">All Employees ({{ count($step4Employees) }})</button>
                  @foreach($step4Employees as $emp)
                    <button type="button" class="emp-filter-btn" data-emp-filter="{{ $emp['id'] }}">
                      <i class="bi bi-person-fill me-1"></i>{{ $emp['name'] }}
                    </button>
                  @endforeach
                </div>
              @endif
            </div>

            <div id="dossier_step4_container" class="d-flex flex-column gap-4">
              {{-- Rendered cleanly by JS with separate cards per Employee --}}
            </div>
          </div>

          <!-- CHAPTER V: NC & NC REPLIES -->
          <div class="card-panel" id="chapter-5">
            <div class="chapter-header">
              <div class="chapter-title-group">
                <span class="chapter-tag">Chapter V</span>
                <div>
                  <h5 class="panel-title">Non-Conformities (NC) &amp; Corrective Replies</h5>
                  <div class="panel-sub mb-0">{{ $ncOpen }} Open &bull; {{ $ncReplied }} Reply Submitted &bull; {{ $ncVerified }} Verified</div>
                </div>
              </div>
            </div>
            <div id="dossier_nc_list"></div>
          </div>

          <!-- CHAPTER VI: 50-FOLDER ORGANIZATIONAL REPOSITORY -->
          <div class="card-panel" id="chapter-6">
            <div class="chapter-header">
              <div class="chapter-title-group">
                <span class="chapter-tag">Chapter VI</span>
                <div>
                  <h5 class="panel-title">Organizational Document Repository (50 GTMS-F Folders)</h5>
                  <div class="panel-sub mb-0">Filter by Category ribbon or search folder code / title to inspect or upload attachments</div>
                </div>
              </div>
              <span class="dossier-chip">{{ $repoFoldersPopulated }} / 50 Populated</span>
            </div>

            <div class="nabet-info-cat-grid" id="dossier_info_cat_cards"></div>

            <div class="input-group mb-3">
              <span class="input-group-text" style="background:var(--dossier-table-th); border-color:var(--dossier-card-border);"><i class="bi bi-search text-muted"></i></span>
              <input type="text" class="form-control" id="dossier_repo_search" placeholder="Search folder code (e.g. GTMS-F-11) or folder name..." style="background:var(--dossier-card-bg); color:var(--dossier-text-body); border-color:var(--dossier-card-border);">
            </div>

            <div class="accordion" id="dossierRepoAccordion"></div>
          </div>

          <!-- CHAPTER VII: INVOICE DOCUMENTS (STEP 7 — MATCHED TO STEP 1 CATEGORY) -->
          <div class="card-panel" id="chapter-7">
            <div class="chapter-header">
              <div class="chapter-title-group">
                <span class="chapter-tag">Chapter VII</span>
                <div>
                  <h5 class="panel-title">Invoice Documents ({{ strtoupper($catCode) === 'AEA' ? 'AEA Invoice' : 'EIA Invoice' }})</h5>
                  <div class="panel-sub mb-0">Application Fees, Desktop Assessment Fee, Office Assessment Fee, Other &amp; Additional Documents</div>
                </div>
              </div>
              <span class="dossier-chip">{{ $invFoldersPopulated }} / {{ $invFoldersTotal ?: 4 }} Folders &bull; {{ $invFilesCount }} File(s)</span>
            </div>

            <div class="accordion" id="dossierInvoiceDocsAccordion"></div>
          </div>
        </div>

        <!-- RIGHT 4 COLS SIDEBAR: VAULT SUMMARY, CERTIFICATES, AUDIT TIMELINE -->
        <div class="col-lg-4">
          <!-- Category Vault Summary -->
          <div class="card-panel">
            <div class="panel-title mb-1"><i class="fa fa-folder-open text-primary me-2"></i>50-Folder Vault Summary</div>
            <div class="panel-sub mb-3">Populated GTMS-F folders grouped by category</div>

            @foreach($repoCategories as $cat)
              @php
                $totCat = count($cat['folders']);
                $popCat = collect($cat['folders'])->filter(fn($f) => count($f['files']) > 0)->count();
              @endphp
              <div class="p-2 border rounded mb-2 d-flex align-items-center gap-3 repo-side-jump" data-cat-jump="{{ $cat['id'] }}" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important; cursor:pointer;">
                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width:36px; height:36px; background:{{ $cat['color'] }}22; color:{{ $cat['color'] }}; font-weight:800;">
                  {{ $cat['code'] }}
                </div>
                <div class="flex-grow-1 min-w-0">
                  <div class="fw-semibold small text-truncate" style="color:var(--dossier-text-title);">{{ $cat['title'] }}</div>
                  <div class="text-muted small" style="font-size:0.72rem;">{{ $popCat }} / {{ $totCat }} populated</div>
                </div>
                <span class="badge {{ $popCat > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }}" style="font-size:0.7rem;">
                  {{ $popCat > 0 ? $popCat . ' Active' : 'Pending' }}
                </span>
              </div>
            @endforeach
          </div>

          <!-- Results & Certificates Card -->
          <div class="card-panel">
            <div class="chapter-header mb-3 pb-2">
              <div class="chapter-title-group">
                <div>
                  <h5 class="panel-title"><i class="bi bi-patch-check-fill text-success me-2"></i>Results &amp; Certificates</h5>
                  <div class="panel-sub mb-0">{{ $resultDocs->count() }} official file(s) attached</div>
                </div>
              </div>
            </div>

            @forelse($resultDocs as $rd)
              @php
                $rdExt = strtolower(pathinfo($rd->file_name ?? '', PATHINFO_EXTENSION));
                $rdZip = in_array($rdExt, ['zip', 'rar', '7z', 'tar', 'gz']);
              @endphp
              <div class="p-2 border rounded mb-2 d-flex align-items-center justify-content-between gap-2" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                <div class="min-w-0">
                  <div class="fw-bold small text-truncate" style="color:var(--dossier-text-title);">{{ $rd->document_title }}</div>
                  <div class="text-muted text-truncate" style="font-size:0.72rem;">{{ $rd->file_name }}</div>
                </div>
                <div class="d-flex gap-1 flex-shrink-0">
                  <a href="{{ route('nabet.api.documents.download', ['document' => $rd->id]) }}?inline=1"
                     target="_blank"
                     class="btn-action-icon btn-view btn-doc-view"
                     data-is-zip="{{ $rdZip ? '1' : '0' }}"
                     data-file-path="{{ route('nabet.api.documents.download', ['document' => $rd->id]) }}"
                     data-file-name="{{ $rd->file_name }}"
                     data-doc-name="{{ $rd->document_title }}"
                     data-bs-toggle="tooltip" title="View"><i class="bi bi-eye"></i></a>
                  <a href="{{ route('nabet.api.documents.download', ['document' => $rd->id]) }}" class="btn-action-icon" data-bs-toggle="tooltip" title="Download"><i class="bi bi-download"></i></a>
                </div>
              </div>
            @empty
              <div class="text-muted small fst-italic text-center py-2">No result or certificate files uploaded yet.</div>
            @endforelse
          </div>

          <!-- Audit Trail & Chronology -->
          <div class="card-panel">
            <div class="chapter-header mb-3 pb-2">
              <div class="chapter-title-group">
                <div>
                  <h5 class="panel-title"><i class="bi bi-clock-history text-primary me-2"></i>Audit Trail &amp; Chronology</h5>
                  <div class="panel-sub mb-0">Automatic scrutiny &amp; dossier event log</div>
                </div>
              </div>
            </div>

            <div class="timeline">
              @forelse($application->activityLogs->take(10) as $log)
                <div class="tl-item">
                  <div class="tl-title">{{ $log->title }}</div>
                  <div class="tl-desc">{{ $log->details }}</div>
                  <div class="tl-meta">
                    {{ $log->created_at ? $log->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : 'Recently' }}
                    &middot; {{ $log->user?->name ?? 'System' }}
                  </div>
                </div>
              @empty
                <div class="tl-item">
                  <div class="tl-title">Application Initialized</div>
                  <div class="tl-desc">NABET application dossier created.</div>
                  <div class="tl-meta">{{ $application->created_at ? $application->created_at->timezone('Asia/Kolkata')->format('d M Y, h:i A') : 'Recently' }} &middot; System</div>
                </div>
              @endforelse
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Flag Document Modal (Exact ViewApplication Parity) -->
<div class="modal fade" id="flagDocModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content" style="background:var(--dossier-card-bg); color:var(--dossier-text-body); border:1px solid var(--dossier-card-border);">
      <div class="modal-header border-bottom" style="border-color:var(--dossier-card-border) !important;">
        <h5 class="modal-title text-danger"><i class="bi bi-flag-fill me-1"></i> Flag Document for Revision</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p class="small text-muted mb-2">Specify why this document requires correction or re-upload:</p>
        <div class="fw-bold mb-2" id="flagDocModalTitle" style="color:var(--dossier-text-title);">Document Name</div>
        <input type="hidden" id="flagDocId" value="">
        <div class="mb-3">
          <label class="form-label small fw-bold">Correction Note / Reason <span class="text-danger">*</span></label>
          <textarea id="flagDocNote" class="form-control" rows="3" maxlength="500" placeholder="e.g. Incomplete scan, missing seal/signature, illegible document..." style="background:var(--dossier-table-stripe); color:var(--dossier-text-body); border-color:var(--dossier-card-border);"></textarea>
          <div class="text-danger small mt-1 d-none" id="flagDocErr">Please enter a correction note.</div>
        </div>
      </div>
      <div class="modal-footer border-top" style="border-color:var(--dossier-card-border) !important;">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-danger btn-sm" id="btnSubmitFlagDoc">Confirm &amp; Flag</button>
      </div>
    </div>
  </div>
</div>

<!-- ZIP Archive Download Modal (Exact ViewApplication Parity) -->
<div class="modal fade" id="modalZipFilePreview" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 480px;">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden; background:var(--dossier-card-bg); color:var(--dossier-text-body);">
      <div class="modal-header border-0 pb-0" style="background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%); color: #fff; padding: 1.5rem 1.5rem 1.25rem;">
        <div class="d-flex align-items-center gap-3">
          <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background: rgba(255, 255, 255, 0.15);">
            <i class="bi bi-file-earmark-zip text-warning" style="font-size: 1.75rem;"></i>
          </div>
          <div>
            <h5 class="modal-title fw-bold text-white mb-0" style="font-size: 1.1rem;">Compressed Archive</h5>
            <small class="text-white-50" style="font-size: 0.78rem;">NABET Dossier Attachment</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-4">
        <div class="p-3 rounded-3 mb-3" style="background: var(--dossier-table-stripe); border: 1px solid var(--dossier-card-border);">
          <div class="d-flex align-items-start gap-2 mb-2">
            <i class="bi bi-info-circle-fill text-primary mt-1"></i>
            <div style="font-size: 0.82rem; line-height: 1.45;">
              Web browsers cannot preview compressed archives directly. Download this package to extract and inspect its enclosed documents.
            </div>
          </div>
          <hr style="margin: 0.75rem 0; opacity: 0.15;">
          <div class="d-flex flex-column gap-1" style="font-size: 0.8rem;">
            <div class="d-flex justify-content-between"><span class="text-muted">Document Slot:</span><span class="fw-semibold text-end" id="zipModalDocName">—</span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Archive File:</span><span class="fw-bold font-monospace text-truncate ms-2" id="zipModalFileName" style="max-width: 250px;">archive.zip</span></div>
            <div class="d-flex justify-content-between"><span class="text-muted">Package Size:</span><span class="badge bg-light text-dark border" id="zipModalFileSize">—</span></div>
          </div>
        </div>
        <div class="d-flex flex-column gap-2">
          <a href="#" id="zipModalDownloadBtn" download class="btn btn-navy w-100 py-2 d-flex align-items-center justify-content-center gap-2 shadow-sm" style="font-weight: 600;">
            <i class="bi bi-cloud-arrow-down-fill fs-5"></i> Download Archive
          </a>
          <button type="button" class="btn btn-outline-secondary w-100 py-2" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

<input type="file" id="dossier_replace_input" class="d-none">
<input type="file" id="dossier_quick_upload_input" class="d-none" multiple>
@include('pages.nabet.partials.modals')
@endsection

@push('scripts')
<script>
(function () {
    const data = @json($dossierData);
    const appDbId = @json($application->id);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const baseApi = data.endpoints.baseApi;
    const canEdit = @json($canEdit);
    const temporaryReview = {{ \App\Services\ApplicationEditAccess::workflowButton('nabet', $application) ? 'true' : 'false' }};
    const printReportUrl = @json(route('nabet.print', ['id' => $application->id]));

    const appDocs = data.step4Categories || [];
    const appEmployees = data.step4Employees || [];
    const appUnassigned = data.step4UnassignedCategories || [];
    const ncThreads = data.ncThreads || [];
    const repoCats = data.repoCategories || [];
    const targetInvCode = String(@json($catCode)).toUpperCase() === 'AEA' ? 'B' : 'A';
    const invDocCats = (data.invoiceDocCategories || []).filter(c => c.code === targetInvCode);

    const esc = s => String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');

    function initTooltips() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
            if (window.bootstrap?.Tooltip) {
                bootstrap.Tooltip.getOrCreateInstance(el, { trigger: 'hover', delay: { show: 120, hide: 40 } });
            }
        });
    }
    initTooltips();

    // 1-Click Copy Chips
    function copyTextWithToast(text, label, btnEl) {
        if (!text) return;
        const done = () => {
            if (btnEl) {
                const ico = btnEl.querySelector('i');
                const orig = ico?.className || '';
                if (ico) ico.className = 'bi bi-check2 text-success';
                btnEl.classList.add('copied');
                setTimeout(() => { if (ico) ico.className = orig; btnEl.classList.remove('copied'); }, 1500);
            }
            if (window.toastr) window.toastr.success(`Copied ${label} to clipboard!`);
        };
        if (navigator.clipboard?.writeText) {
            navigator.clipboard.writeText(text).then(done).catch(() => {});
        } else {
            const tmp = document.createElement('input');
            document.body.appendChild(tmp);
            tmp.value = text; tmp.select();
            document.execCommand('copy');
            tmp.remove();
            done();
        }
    }

    document.addEventListener('click', e => {
        const btn = e.target.closest('.btn-copy-val');
        if (!btn) return;
        e.preventDefault();
        copyTextWithToast(btn.dataset.copyText || '', btn.dataset.copyLabel || 'Text', btn);
    });

    document.getElementById('btn_copy_dossier_summary')?.addEventListener('click', () => {
        const summary = [
            '====================================================',
            'GTMS NABET ACCREDITATION DOSSIER — EXECUTIVE SUMMARY',
            '====================================================',
            'Application No: ' + @json($appId),
            'Common ID: ' + @json($commonId),
            'Status: ' + @json(ucfirst(str_replace('_', ' ', $status))),
            'Organization: ' + @json($orgName),
            'Category: ' + @json($catTitle . ' (' . $catCode . ')'),
            'Accreditation Ref: ' + @json($orgRef),
            'Headquarters: ' + @json($orgCity),
            'Active Assessment: ' + @json($activeAssess ? $activeAssess->label : 'Unselected'),
            'App Documents: {{ $appDocCatsPopulated }} / 7 Categories',
            'Repository Vault: {{ $repoFoldersPopulated }} / 50 Folders',
            'NC Summary: {{ $ncOpen }} Open / {{ $ncReplied }} Replied / {{ $ncVerified }} Verified',
            'Payment: Paid ₹ {{ inr((float)($application->paid_amount ?? 0)) }} ({{ ucfirst($pStatus) }})',
            '===================================================='
        ].join('\n');
        copyTextWithToast(summary, 'Complete Dossier Summary', null);
    });

    // Official Report Print via hidden iframe + Ctrl+P intercept (ViewApplication parity)
    let isPrinting = false;
    function triggerOfficialReportPrint() {
        if (isPrinting) return;
        isPrinting = true;
        const btn = document.getElementById('btn_print_official_report');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        let iframe = document.getElementById('reportPrintFrame');
        if (!iframe) {
            iframe = document.createElement('iframe');
            iframe.id = 'reportPrintFrame';
            iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';
            document.body.appendChild(iframe);
        }
        const reset = () => { if (btn) btn.innerHTML = origHtml; isPrinting = false; };
        const timer = setTimeout(reset, 10000);
        iframe.onload = () => {
            setTimeout(() => {
                clearTimeout(timer);
                reset();
                try { iframe.contentWindow.focus(); iframe.contentWindow.print(); }
                catch (err) { window.open(printReportUrl + '?autoprint=1', '_blank'); }
            }, 400);
        };
        iframe.onerror = () => { clearTimeout(timer); reset(); window.open(printReportUrl + '?autoprint=1', '_blank'); };
        iframe.src = printReportUrl;
    }

    document.getElementById('btn_print_official_report')?.addEventListener('click', e => {
        e.preventDefault();
        triggerOfficialReportPrint();
    });
    document.addEventListener('keydown', e => {
        if ((e.ctrlKey || e.metaKey) && (e.key === 'p' || e.keyCode === 80)) {
            e.preventDefault();
            triggerOfficialReportPrint();
        }
    });

    // ZIP Archive modal intercept
    document.addEventListener('click', e => {
        const a = e.target.closest('.btn-doc-view');
        if (!a) return;
        const isZip = a.dataset.isZip === '1' || /\.(zip|rar|7z|tar|gz)(\?.*)?$/i.test(a.dataset.fileName || a.href || '');
        if (!isZip) return;
        e.preventDefault();
        document.getElementById('zipModalDocName').textContent = a.dataset.docName || 'NABET Attachment';
        document.getElementById('zipModalFileName').textContent = a.dataset.fileName || 'archive.zip';
        document.getElementById('zipModalFileSize').textContent = a.dataset.fileSize || 'ZIP Archive';
        const dl = document.getElementById('zipModalDownloadBtn');
        dl.href = a.dataset.filePath || a.href;
        dl.setAttribute('download', a.dataset.fileName || 'archive.zip');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalZipFilePreview')).show();
    });

    // Helper: Update Verified KPI counter live
    function refreshVerifiedKpi() {
        const all = [];
        appDocs.forEach(c => all.push(...c.files));
        ncThreads.forEach(t => { all.push(...t.ncFiles, ...t.replyFiles); });
        repoCats.forEach(cat => cat.folders.forEach(f => all.push(...f.files)));
        (data.step7ResultsFiles || []).forEach(f => all.push(f));

        const tot = all.length;
        const ver = all.filter(f => f.scrutiny_status === 'verified').length;
        const kpiVal = document.getElementById('kpi-validated-count');
        const kpiSub = document.getElementById('kpi-validated-sub');
        const kpiTxt = document.getElementById('kpi-validated-text');
        if (kpiVal) kpiVal.innerHTML = `${ver} <span class="dossier-kpi-total">/ ${tot}</span>`;
        if (kpiSub && kpiTxt) {
            const ok = tot > 0 && ver >= tot;
            kpiSub.className = `dossier-kpi-pill ${ok ? 'pill-success' : 'pill-warning'}`;
            const ico = kpiSub.querySelector('i');
            if (ico) ico.className = `bi ${ok ? 'bi-check-circle-fill' : 'bi-clock-fill'}`;
            kpiTxt.textContent = ok ? 'All Verified' : (tot > 0 ? `${tot - ver} Awaiting Scrutiny` : 'No Files Uploaded');
        }
    }

    function fileIconClass(fileName) {
        const ext = (fileName || '').split('.').pop().toLowerCase();
        if (['zip','rar','7z','tar','gz'].includes(ext)) return 'bi-file-earmark-zip text-warning';
        if (['png','jpg','jpeg','webp','gif','bmp'].includes(ext)) return 'bi-file-earmark-image text-primary';
        if (['kml','kmz','t02','gpx'].includes(ext)) return 'bi-geo-alt-fill text-success';
        if (['doc','docx'].includes(ext)) return 'bi-file-earmark-word text-primary';
        if (['xls','xlsx','csv'].includes(ext)) return 'bi-file-earmark-excel text-success';
        if (['ppt','pptx'].includes(ext)) return 'bi-file-earmark-ppt text-danger';
        return 'bi-file-earmark-pdf text-danger';
    }

    function scrutinyBadge(st) {
        if (st === 'verified') return '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle-fill me-1"></i>Verified</span>';
        if (st === 'flagged') return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-exclamation-triangle-fill me-1"></i>Revision Needed</span>';
        return '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-clock me-1"></i>Uploaded</span>';
    }

    let docFilter = 'all';
    let empFilter = 'all';
    const collapsedDossierEmps = {};

    function empInitials(name) {
        const parts = String(name || 'EM').trim().split(/\s+/);
        return ((parts[0]?.[0] || '') + (parts[1]?.[0] || parts[0]?.[1] || '')).toUpperCase() || 'EM';
    }

    function renderDocTableHTML(rowsHtml) {
        return `
          <div class="table-responsive">
            <table class="table doc-table mb-0">
              <thead>
                <tr>
                  <th style="width:58px;">#</th>
                  <th>Document Category &amp; Uploaded Attachments</th>
                  <th style="width:92px;">Status</th>
                  <th class="text-end" style="width:120px;">Scrutiny</th>
                </tr>
              </thead>
              <tbody>${rowsHtml}</tbody>
            </table>
          </div>`;
    }
    function renderCategoryRows(cats, empId) {
        const filteredCats = cats.filter(c => {
            if (docFilter === 'uploaded') return c.files.length > 0;
            if (docFilter === 'pending') return c.files.length === 0;
            return true;
        });

        return filteredCats.map(c => {
            const hasFiles = c.files.length > 0;
            const filesHtml = hasFiles ? c.files.map(f => {
                const ext = (f.name || '').split('.').pop().toLowerCase();
                const isZip = ['zip','rar','7z','tar','gz'].includes(ext);
                const noteHtml = f.scrutiny_remarks
                    ? `<div class="small text-danger mt-1"><i class="bi bi-chat-left-dots-fill me-1"></i>Note: ${esc(f.scrutiny_remarks)}</div>`
                    : '';
                const actionHtml = `
                  <div class="d-inline-flex align-items-center gap-1 justify-content-end">
                    <a href="${esc(f.view_url)}" target="_blank" class="btn-action-icon btn-view btn-doc-view"
                       data-is-zip="${isZip ? '1' : '0'}" data-file-path="${esc(f.download_url)}"
                       data-file-name="${esc(f.name)}" data-file-size="${esc(f.size)}" data-doc-name="${esc(f.title)}"
                       data-bs-toggle="tooltip" title="${isZip ? 'Download ZIP Archive' : 'View Document'}">
                      <i class="bi ${isZip ? 'bi-file-earmark-zip text-warning' : 'bi-eye'}"></i>
                    </a>
                    <a href="${esc(f.download_url)}" class="btn-action-icon" data-bs-toggle="tooltip" title="Download"><i class="bi bi-download"></i></a>
                    ${canEdit ? `
                      <button type="button" class="btn-action-icon btn-dossier-replace" data-file-drop-trigger data-fid="${f.id}" data-bs-toggle="tooltip" title="Replace / Re-upload"><i class="bi bi-arrow-repeat"></i></button>
                      ${f.scrutiny_status !== 'verified'
                        ? `<button type="button" class="btn-action-icon btn-valid btn-dossier-scrutiny" data-fid="${f.id}" data-st="verified" data-bs-toggle="tooltip" title="Mark Verified"><i class="bi bi-check2"></i></button>
                           <button type="button" class="btn-action-icon btn-flag btn-dossier-flag-modal" data-fid="${f.id}" data-doc-name="${esc(f.title)}" data-bs-toggle="tooltip" title="Flag for Revision"><i class="bi bi-flag"></i></button>`
                        : `<button type="button" class="btn-action-icon btn-undo btn-dossier-scrutiny" data-fid="${f.id}" data-st="pending" data-bs-toggle="tooltip" title="Undo Verification"><i class="bi bi-arrow-counterclockwise"></i></button>`
                      }
                    ` : temporaryReview && f.scrutiny_status === 'pending' && f.section !== 'invoice_doc'
                      ? `<button type="button" class="btn-action-icon btn-valid btn-dossier-scrutiny" data-fid="${f.id}" data-st="verified" title="Mark Verified"><i class="bi bi-check2"></i></button>` : ''}
                  </div>`;

                return `
                  <div class="dossier-file-row">
                    <div class="dossier-file-main">
                      <i class="bi ${fileIconClass(f.name)} fs-6 flex-shrink-0 mt-1"></i>
                      <div class="min-w-0 flex-grow-1">
                        <div class="dossier-file-title">${esc(f.title)}</div>
                        <div class="dossier-file-meta"><i class="bi bi-paperclip me-1"></i>${esc(f.name)} &middot; ${esc(f.size)} &middot; ${esc(f.date)}</div>
                        ${noteHtml}
                      </div>
                    </div>
                    <div class="dossier-file-actions">
                      ${scrutinyBadge(f.scrutiny_status)}
                      ${actionHtml}
                    </div>
                  </div>`;
            }).join('') : `<div class="small text-warning-emphasis fst-italic py-1"><i class="bi bi-dash-circle me-1"></i>Not uploaded yet ${canEdit ? (window.GTMS_DROP_HINT || '') : ''}</div>`;

            const allVerified = hasFiles && c.files.every(f => f.scrutiny_status === 'verified');
            const empAttr = empId ? `data-emp-id="${empId}"` : '';
            const catUploadBtn = (!hasFiles && canEdit)
                ? `<button type="button" class="btn-action-icon btn-upload btn-dossier-quick-upload" data-file-drop-trigger data-section="application_doc" data-cat-key="${c.key}" ${empAttr} data-bs-toggle="tooltip" title="Upload File to ${esc(c.title)}"><i class="bi bi-cloud-arrow-up"></i></button>`
                : (hasFiles
                    ? (allVerified
                        ? `<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-patch-check-fill me-1"></i>Verified</span>`
                        : `<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-check2 me-1"></i>Uploaded</span>`)
                    : '');

            return `
              <tr>
                <td class="fw-bold text-muted">${c.num}</td>
                <td>
                  <div class="fw-bold mb-2" style="color:var(--dossier-text-title);">${esc(c.title)}</div>
                  <div class="d-flex flex-column gap-2">${filesHtml}</div>
                </td>
                <td>
                  <span class="badge ${hasFiles ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border'}">
                    ${c.files.length} file${c.files.length === 1 ? '' : 's'}
                  </span>
                </td>
                <td class="text-end">${catUploadBtn}</td>
              </tr>`;
        }).join('');
    }

    function renderAppDocs() {
        const container = document.getElementById('dossier_step4_container');
        if (!container) return;

        let html = '';
        if (appEmployees.length > 0) {
            const visibleEmps = empFilter === 'all'
                ? appEmployees
                : appEmployees.filter(e => String(e.id) === String(empFilter));

            visibleEmps.forEach((emp, idx) => {
                const cats = emp.categories || [];
                const rowsHtml = renderCategoryRows(cats, emp.id);
                const filled = cats.filter(c => (c.files || []).length > 0).length;
                const allFilesEmp = cats.flatMap(c => c.files || []);
                const verifiedCnt = allFilesEmp.filter(f => f.scrutiny_status === 'verified').length;
                const isCollapsed = Boolean(collapsedDossierEmps[emp.id]);
                const origIdx = appEmployees.findIndex(e => String(e.id) === String(emp.id));

                const statusPill = allFilesEmp.length === 0
                    ? `<span class="badge bg-secondary-subtle text-secondary border rounded-pill">No files yet</span>`
                    : (verifiedCnt >= allFilesEmp.length
                        ? `<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill"><i class="bi bi-patch-check-fill me-1"></i>All Verified</span>`
                        : `<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill"><i class="bi bi-clock me-1"></i>${verifiedCnt}/${allFilesEmp.length} Verified</span>`);

                html += `
                  <div class="dossier-emp-card" data-dossier-emp="${emp.id}">
                    <div class="dossier-emp-head">
                      <div class="d-flex align-items-center gap-2 min-w-0">
                        <div class="dossier-emp-avatar">${esc(empInitials(emp.name))}</div>
                        <div class="min-w-0">
                          <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="badge bg-dark rounded-pill" style="font-size:0.7rem;">Employee ${origIdx + 1}</span>
                            <span class="fw-bold text-truncate" style="color:var(--dossier-text-title); font-size:0.98rem;">${esc(emp.name)}</span>
                            ${emp.designation ? `<span class="badge bg-light text-dark border fw-normal">${esc(emp.designation)}</span>` : ''}
                          </div>
                          <div class="small text-muted" style="font-size:0.75rem;">
                            ${filled} of ${cats.length} categories populated &bull; ${allFilesEmp.length} attached file${allFilesEmp.length === 1 ? '' : 's'}
                          </div>
                        </div>
                      </div>
                      <div class="d-flex align-items-center gap-2 flex-wrap">
                        ${statusPill}
                        <button type="button" class="btn btn-sm btn-outline-secondary py-1 px-2 btn-dossier-emp-toggle" data-emp-id="${emp.id}">
                          <i class="bi ${isCollapsed ? 'bi-chevron-down' : 'bi-chevron-up'} me-1"></i>${isCollapsed ? 'Expand' : 'Collapse'}
                        </button>
                      </div>
                    </div>
                    <div class="${isCollapsed ? 'd-none' : ''}">
                      ${rowsHtml ? renderDocTableHTML(rowsHtml) : '<div class="p-3 text-center text-muted small">No categories match the current filter for this employee.</div>'}
                    </div>
                  </div>`;
            });

            const unassignedPopulated = appUnassigned.filter(c => (c.files || []).length > 0);
            if (empFilter === 'all' && unassignedPopulated.length > 0) {
                const uRows = renderCategoryRows(unassignedPopulated, null);
                if (uRows) {
                    html += `
                      <div class="dossier-emp-card">
                        <div class="dossier-emp-head">
                          <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-secondary rounded-pill"><i class="bi bi-archive me-1"></i>General</span>
                            <span class="fw-bold" style="color:var(--dossier-text-title);">Earlier Uploads (Not Linked to an Employee)</span>
                          </div>
                        </div>
                        ${renderDocTableHTML(uRows)}
                      </div>`;
                }
            }
        } else {
            const rowsHtml = renderCategoryRows(appDocs, null);
            html = `<div class="dossier-emp-card">${rowsHtml ? renderDocTableHTML(rowsHtml) : '<div class="p-4 text-center text-muted">No categories match the current filter.</div>'}</div>`;
        }

        container.innerHTML = html || `<div class="p-4 text-center text-muted border rounded-3">No documents match the current filter.</div>`;
        initTooltips();
    }
    renderAppDocs();

    document.getElementById('dossier_emp_filter_pills')?.addEventListener('click', e => {
        const btn = e.target.closest('[data-emp-filter]');
        if (!btn) return;
        document.querySelectorAll('[data-emp-filter]').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        empFilter = btn.dataset.empFilter;
        renderAppDocs();
    });

    document.getElementById('dossier_step4_container')?.addEventListener('click', e => {
        const tgl = e.target.closest('.btn-dossier-emp-toggle');
        if (!tgl) return;
        const eid = tgl.dataset.empId;
        collapsedDossierEmps[eid] = !collapsedDossierEmps[eid];
        renderAppDocs();
    });

    document.querySelectorAll('[data-doc-filter]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-doc-filter]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            docFilter = btn.dataset.docFilter;
            renderAppDocs();
        });
    });

    function updateAppDocFileEverywhere(fid, newDoc) {
        const swapIn = list => (list || []).forEach(c => (c.files || []).forEach((f, idx) => {
            if (String(f.id) === String(fid)) c.files[idx] = newDoc;
        }));
        swapIn(appDocs);
        appEmployees.forEach(emp => swapIn(emp.categories));
        swapIn(appUnassigned);
    }

    // Quick In-Place Upload on Application Docs or Repo Folder
    let uploadTarget = null;
    document.addEventListener('click', e => {
        const upBtn = e.target.closest('.btn-dossier-quick-upload');
        if (!upBtn) return;
        uploadTarget = {
            section: upBtn.dataset.section || 'application_doc',
            categoryKey: upBtn.dataset.catKey || null,
            employeeId: upBtn.dataset.empId || null,
            repoFolderId: upBtn.dataset.repoFolderId || null,
        };
        document.getElementById('dossier_quick_upload_input')?.click();
    });

    document.getElementById('dossier_quick_upload_input')?.addEventListener('change', async e => {
        const picked = Array.from(e.target.files || []);
        e.target.value = '';
        if (!picked.length || !uploadTarget) return;

        const fd = new FormData();
        fd.append('section', uploadTarget.section);
        if (uploadTarget.categoryKey) fd.append('category_key', uploadTarget.categoryKey);
        if (uploadTarget.employeeId) fd.append('nabet_employee_id', uploadTarget.employeeId);
        if (uploadTarget.repoFolderId) fd.append('repository_folder_id', uploadTarget.repoFolderId);
        picked.forEach(f => fd.append('files[]', f));

        try {
            const r = await fetch(`${baseApi}/applications/${appDbId}/documents`, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                body: fd
            });
            const res = await r.json();
            if (!r.ok || res.status !== 1) throw new Error(res.message || 'Upload failed.');
            if (uploadTarget.section === 'application_doc') {
                appDocs.find(c => c.key === uploadTarget.categoryKey)?.files.push(...res.documents);
                if (uploadTarget.employeeId) {
                    const emp = appEmployees.find(x => String(x.id) === String(uploadTarget.employeeId));
                    (emp?.categories || []).find(c => c.key === uploadTarget.categoryKey)?.files.push(...res.documents);
                } else {
                    appUnassigned.find(c => c.key === uploadTarget.categoryKey)?.files.push(...res.documents);
                }
                renderAppDocs();
            } else if (uploadTarget.section === 'repository') {
                repoCats.forEach(cat => cat.folders.forEach(f => {
                    if (String(f.id) === String(uploadTarget.repoFolderId)) f.files.push(...res.documents);
                }));
                renderRepoCards();
                renderRepo(document.getElementById('dossier_repo_search')?.value || '');
            } else if (uploadTarget.section === 'invoice_doc') {
                invDocCats.forEach(cat => cat.folders.forEach(f => {
                    if (String(f.id) === String(uploadTarget.repoFolderId)) f.files.push(...res.documents);
                }));
                renderDossierInvoiceDocs();
            }
            refreshVerifiedKpi();
            if (window.toastr) window.toastr.success(`${res.documents.length} file(s) uploaded.`);
        } catch (err) {
            if (window.toastr) window.toastr.error(err.message);
        }
    });

    // Replace In-Place
    let replaceTargetId = null;
    document.getElementById('dossier_replace_input')?.addEventListener('change', e => {
        const file = e.target.files?.[0];
        e.target.value = '';
        if (!file || !replaceTargetId) return;
        const fd = new FormData();
        fd.append('file', file);
        fetch(`${baseApi}/documents/${replaceTargetId}/replace`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            body: fd
        }).then(r => r.json()).then(res => {
            if (res.status === 1 && res.document) {
                updateAppDocFileEverywhere(replaceTargetId, res.document);
                renderAppDocs();
                refreshVerifiedKpi();
                if (window.toastr) window.toastr.success('Document replaced successfully.');
            } else if (window.toastr) window.toastr.error(res.message || 'Replace failed.');
        });
    });

    // Flag Document Modal Submission (with Review Note)
    document.addEventListener('click', e => {
        const flagBtn = e.target.closest('.btn-dossier-flag-modal');
        if (flagBtn) {
            document.getElementById('flagDocId').value = flagBtn.dataset.fid;
            document.getElementById('flagDocModalTitle').textContent = flagBtn.dataset.docName || 'NABET Document';
            document.getElementById('flagDocNote').value = '';
            document.getElementById('flagDocErr').classList.add('d-none');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('flagDocModal')).show();
            return;
        }
        const scr = e.target.closest('.btn-dossier-scrutiny');
        if (scr) {
            submitScrutiny(scr.dataset.fid, scr.dataset.st, '');
            return;
        }
        const rep = e.target.closest('.btn-dossier-replace');
        if (rep) {
            replaceTargetId = rep.dataset.fid;
            document.getElementById('dossier_replace_input')?.click();
        }
    });

    document.getElementById('btnSubmitFlagDoc')?.addEventListener('click', () => {
        const fid = document.getElementById('flagDocId').value;
        const note = document.getElementById('flagDocNote').value.trim();
        const err = document.getElementById('flagDocErr');
        if (!note) { err.classList.remove('d-none'); return; }
        err.classList.add('d-none');
        submitScrutiny(fid, 'flagged', note, () => {
            bootstrap.Modal.getOrCreateInstance(document.getElementById('flagDocModal')).hide();
        });
    });

    function submitScrutiny(fid, st, remarks, cb) {
        fetch(`${baseApi}/documents/${fid}/scrutiny`, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ scrutiny_status: st, scrutiny_remarks: remarks || null })
        }).then(r => r.json()).then(res => {
            if (res.status === 1 && res.document) {
                updateAppDocFileEverywhere(fid, res.document);
                renderAppDocs();
                refreshVerifiedKpi();
                if (window.toastr) window.toastr.success(`Document marked as ${st}.`);
                if (cb) cb();
            } else if (window.toastr) window.toastr.error(res.message || 'Scrutiny update failed.');
        });
    }

    // Chapter V: Render NC Threads (with inline status selector when canEdit)
    function renderNcThreads() {
        const el = document.getElementById('dossier_nc_list');
        if (!el) return;
        el.innerHTML = ncThreads.length ? ncThreads.map(t => {
            const cls = t.status_key === 'verified' ? 'bg-success-subtle text-success border-success-subtle' : (t.status_key === 'reply_submitted' ? 'bg-info-subtle text-info border-info-subtle' : 'bg-danger-subtle text-danger border-danger-subtle');
            const stCtrl = canEdit
                ? `<select class="form-select form-select-sm nc-status-select" data-nc-id="${t.id}" style="width:auto;">
                     <option value="open" ${t.status_key === 'open' ? 'selected' : ''}>Open</option>
                     <option value="reply_submitted" ${t.status_key === 'reply_submitted' ? 'selected' : ''}>Reply Submitted</option>
                     <option value="verified" ${t.status_key === 'verified' ? 'selected' : ''}>Verified</option>
                   </select>`
                : `<span class="badge ${cls} border">${esc(t.status)}</span>`;

            const renderFiles = list => list.length ? list.map(f => {
                const isZip = /\.(zip|rar|7z|tar|gz)$/i.test(f.name || '');
                return `<div class="d-flex justify-content-between align-items-center p-2 border rounded mb-1" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                  <span class="small text-truncate me-2"><i class="bi ${fileIconClass(f.name)} me-1"></i>${esc(f.name)}</span>
                  <div class="d-flex gap-1 flex-shrink-0">
                    <a href="${esc(f.view_url)}" target="_blank" class="btn-action-icon btn-view btn-doc-view" data-is-zip="${isZip ? '1' : '0'}" data-file-path="${esc(f.download_url)}" data-file-name="${esc(f.name)}" data-doc-name="${esc(f.title)}" title="View"><i class="bi bi-eye"></i></a>
                    <a href="${esc(f.download_url)}" class="btn-action-icon" title="Download"><i class="bi bi-download"></i></a>
                  </div>
                </div>`;
            }).join('') : '<div class="small text-muted fst-italic">No attachments uploaded.</div>';

            return `
              <div class="border rounded-3 mb-3 overflow-hidden" style="border-color:var(--dossier-card-border) !important;">
                <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="background:var(--dossier-table-th);">
                  <div class="d-flex align-items-center gap-2"><span class="badge bg-dark font-monospace">${esc(t.code)}</span><span class="fw-bold">${esc(t.title)}</span></div>
                  ${stCtrl}
                </div>
                <div class="p-3 row g-3">
                  <div class="col-md-6"><div class="small fw-bold text-danger mb-2">NC Documents (${t.ncFiles.length})</div>${renderFiles(t.ncFiles)}</div>
                  <div class="col-md-6"><div class="small fw-bold text-success mb-2">NC Reply Documents (${t.replyFiles.length})</div>${renderFiles(t.replyFiles)}</div>
                </div>
              </div>`;
        }).join('') : '<div class="text-muted small fst-italic text-center py-3">No Non-Conformity (NC) records logged for this application.</div>';
    }
    renderNcThreads();

    document.getElementById('dossier_nc_list')?.addEventListener('change', async e => {
        const sel = e.target.closest('.nc-status-select');
        if (!sel) return;
        const r = await fetch(`${baseApi}/ncs/${sel.dataset.ncId}/status`, {
            method: 'PATCH',
            headers: { 'X-CSRF-TOKEN': csrf, 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ status: sel.value })
        });
        const res = await r.json();
        if (res.status === 1 && window.toastr) window.toastr.success(`NC status updated to ${res.nc.status}`);
    });

    // Chapter VI: 50-Folder Repository
    let activeDossierCat = 'all';
    function renderRepoCards() {
        const grid = document.getElementById('dossier_info_cat_cards');
        if (!grid) return;
        grid.innerHTML = repoCats.map(cat => {
            const populated = cat.folders.filter(f => f.files.length > 0).length;
            const isAct = activeDossierCat === cat.id;
            return `
              <button type="button" class="nabet-info-cat-card ${isAct ? 'active' : ''}" data-cat-filter="${cat.id}">
                <div class="nabet-info-cat-bar" style="background:${cat.color};">
                  <span>Category ${cat.code}</span>
                  <span>${cat.folders.length} Folders</span>
                </div>
                <div class="nabet-info-cat-body">
                  <div class="fw-bold" style="font-size:0.78rem; color:var(--dossier-text-title); line-height:1.25;">${esc(cat.title.replace(/^[A-E]\.\s*/, ''))}</div>
                  <div class="small text-muted mt-1" style="font-size:0.7rem;">${populated} populated</div>
                </div>
              </button>`;
        }).join('');
    }

    document.getElementById('dossier_info_cat_cards')?.addEventListener('click', e => {
        const card = e.target.closest('.nabet-info-cat-card');
        if (!card) return;
        activeDossierCat = (activeDossierCat === card.dataset.catFilter) ? 'all' : card.dataset.catFilter;
        renderRepoCards();
        renderRepo(document.getElementById('dossier_repo_search')?.value || '');
    });

    document.querySelectorAll('.repo-side-jump').forEach(row => {
        row.addEventListener('click', () => {
            activeDossierCat = row.dataset.catJump;
            renderRepoCards();
            renderRepo(document.getElementById('dossier_repo_search')?.value || '');
            document.getElementById('chapter-6')?.scrollIntoView({ behavior: 'smooth' });
        });
    });

    function renderRepo(q) {
        const query = (q || '').trim().toLowerCase();
        const catsToShow = activeDossierCat === 'all' ? repoCats : repoCats.filter(c => c.id === activeDossierCat);
        document.getElementById('dossierRepoAccordion').innerHTML = catsToShow.map((cat, idx) => {
            const list = query ? cat.folders.filter(f => f.code.toLowerCase().includes(query) || f.name.toLowerCase().includes(query) || f.serial.includes(query)) : cat.folders;
            const open = idx === 0 || Boolean(query) || activeDossierCat !== 'all';
            return `
              <div class="accordion-item" style="background:var(--dossier-card-bg); border-color:var(--dossier-card-border);">
                <h2 class="accordion-header">
                  <button class="accordion-button ${open ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#d_${cat.id}" style="background:var(--dossier-table-th); color:var(--dossier-text-title);">
                    <span class="me-2 rounded-circle d-inline-block" style="width:10px;height:10px;background:${cat.color};"></span>
                    <span class="me-auto fw-bold">${esc(cat.title)}</span>
                    <span class="badge bg-light text-dark border rounded-pill ms-2" style="margin-right: 15px;">${cat.folders.length} Folders</span>
                  </button>
                </h2>
                <div id="d_${cat.id}" class="accordion-collapse collapse ${open ? 'show' : ''}">
                  <div class="accordion-body">
                    <div class="nabet-folder-grid">
                      ${list.map(f => `
                        <div class="nabet-folder-tile ${f.files.length ? 'has-files' : ''}" role="button" data-f-uid="${f.uid}">
                          <div class="nabet-folder-ico"><i class="bi ${f.files.length ? 'bi-folder-check' : 'bi-folder2'}"></i></div>
                          <div class="min-w-0 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-1">
                              <span class="nabet-folder-code">${f.serial} &bull; ${esc(f.code)}</span>
                              <span class="badge ${f.files.length ? 'bg-success text-white' : 'bg-light text-dark border'} rounded-pill" style="font-size:0.68rem;">${f.files.length}</span>
                            </div>
                            <div class="nabet-folder-name">${esc(f.name)}</div>
                          </div>
                        </div>`).join('')}
                    </div>
                  </div>
                </div>
              </div>`;
        }).join('');
    }

    document.getElementById('dossierRepoAccordion')?.addEventListener('click', e => {
        const tile = e.target.closest('.nabet-folder-tile');
        if (!tile) return;
        let foundCat = null, foundFolder = null;
        for (const c of repoCats) {
            const f = c.folders.find(x => x.uid === tile.dataset.fUid);
            if (f) { foundCat = c; foundFolder = f; break; }
        }
        if (!foundFolder) return;
        document.getElementById('modal_folder_code').textContent = `${foundFolder.serial} • ${foundFolder.code}`;
        document.getElementById('modal_folder_category').textContent = foundCat.title;
        document.getElementById('modal_folder_name').textContent = foundFolder.name;
        document.getElementById('modal_folder_footer_count').textContent = `${foundFolder.files.length} file${foundFolder.files.length === 1 ? '' : 's'} in folder`;

        document.getElementById('btn_folder_add_doc')?.classList.add('d-none');
        document.getElementById('btn_folder_upload_doc')?.classList.add('d-none');
        document.getElementById('folder_modal_dropzone')?.classList.add('d-none');

        const uploadBtnHtml = canEdit
            ? `<button type="button" class="btn btn-sm btn-outline-primary btn-dossier-quick-upload" data-file-drop-trigger data-section="repository" data-repo-folder-id="${foundFolder.id}"><i class="bi bi-cloud-arrow-up me-1"></i>Upload File</button>`
            : '';

        document.getElementById('folder_modal_attachments_list').innerHTML = (foundFolder.files.length
            ? foundFolder.files.map(f => {
                const isZip = /\.(zip|rar|7z|tar|gz)$/i.test(f.name || '');
                return `
                  <div class="d-flex justify-content-between align-items-center p-2 border rounded mb-2" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                    <div class="min-w-0 me-2">
                      <div class="fw-bold small"><i class="bi ${fileIconClass(f.name)} me-1"></i>${esc(f.title)}</div>
                      <div class="small text-muted" style="font-size:0.72rem;">${esc(f.name)} &bull; ${esc(f.size)}</div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                      <a href="${esc(f.view_url)}" target="_blank" class="btn-action-icon btn-view btn-doc-view" data-is-zip="${isZip ? '1' : '0'}" data-file-path="${esc(f.download_url)}" data-file-name="${esc(f.name)}" data-doc-name="${esc(f.title)}"><i class="bi bi-eye"></i></a>
                      <a href="${esc(f.download_url)}" class="btn-action-icon"><i class="bi bi-download"></i></a>
                    </div>
                  </div>`;
            }).join('')
            : `<div class="p-3 text-center text-muted small border rounded">No attachments uploaded in <strong>${esc(foundFolder.code)}</strong> yet.</div>`)
            + (uploadBtnHtml ? `<div class="mt-2 text-end">${uploadBtnHtml}</div>` : '');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetFolderModal')).show();
    });

    document.getElementById('dossier_repo_search')?.addEventListener('input', e => renderRepo(e.target.value));
    renderRepoCards();
    renderRepo('');

    // Chapter VII: EIA & AEA Invoice Documents
    function renderDossierInvoiceDocs() {
        const acc = document.getElementById('dossierInvoiceDocsAccordion');
        if (!acc) return;
        acc.innerHTML = invDocCats.map((cat) => {
            const extraFiles = cat.extraFiles || [];
            const extraHtml = extraFiles.length
                ? `<div class="mt-3 pt-2 border-top" style="border-color:var(--dossier-table-border) !important;">
                     <div class="small fw-bold mb-2" style="color:var(--dossier-text-title);">Additional Uploaded Documents (${extraFiles.length})</div>
                     ${extraFiles.map(f => {
                         const isZip = /\.(zip|rar|7z|tar|gz)$/i.test(f.name || '');
                         return `<div class="d-flex justify-content-between align-items-center p-2 border rounded mb-1" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                           <div class="min-w-0 me-2">
                             <div class="fw-bold small"><i class="bi ${fileIconClass(f.name)} me-1"></i>${esc(f.title)}</div>
                             <div class="small text-muted" style="font-size:0.72rem;">${esc(f.name)} &bull; ${esc(f.size)}</div>
                           </div>
                           <div class="d-flex gap-1 flex-shrink-0">
                             <a href="${esc(f.view_url)}" target="_blank" class="btn-action-icon btn-view btn-doc-view" data-is-zip="${isZip ? '1' : '0'}" data-file-path="${esc(f.download_url)}" data-file-name="${esc(f.name)}" data-doc-name="${esc(f.title)}"><i class="bi bi-eye"></i></a>
                             <a href="${esc(f.download_url)}" class="btn-action-icon"><i class="bi bi-download"></i></a>
                           </div>
                         </div>`;
                     }).join('')}
                   </div>`
                : '';

            return `
              <div class="accordion-item" style="background:var(--dossier-card-bg); border-color:var(--dossier-card-border);">
                <h2 class="accordion-header">
                  <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#dinv_${cat.id}" style="background:var(--dossier-table-th); color:var(--dossier-text-title);">
                    <span class="me-2 rounded-circle d-inline-block" style="width:10px;height:10px;background:${cat.color};"></span>
                    <span class="me-auto fw-bold">${esc(cat.title)}</span>
                    <span class="badge bg-light text-dark border rounded-pill ms-2" style="margin-right: 15px;">${cat.folders.length} Folders</span>
                  </button>
                </h2>
                <div id="dinv_${cat.id}" class="accordion-collapse collapse show">
                  <div class="accordion-body">
                    <div class="nabet-folder-grid">
                      ${cat.folders.map((f, fIdx) => `
                        <div class="nabet-folder-tile ${f.files.length ? 'has-files' : ''}" role="button" data-inv-f-uid="${f.uid}">
                          <div class="nabet-folder-ico"><i class="bi ${f.files.length ? 'bi-folder-check' : 'bi-folder2'}"></i></div>
                          <div class="min-w-0 flex-grow-1">
                            <div class="d-flex justify-content-between align-items-center gap-1">
                              <span class="nabet-folder-code">${fIdx + 1}. ${esc(f.code)}</span>
                              <span class="badge ${f.files.length ? 'bg-success text-white' : 'bg-light text-dark border'} rounded-pill" style="font-size:0.68rem;">${f.files.length}</span>
                            </div>
                            <div class="nabet-folder-name">${esc(f.name)}</div>
                          </div>
                        </div>`).join('')}
                    </div>
                    ${extraHtml}
                  </div>
                </div>
              </div>`;
        }).join('');
    }

    document.getElementById('dossierInvoiceDocsAccordion')?.addEventListener('click', e => {
        const tile = e.target.closest('.nabet-folder-tile');
        if (!tile) return;
        let foundCat = null, foundFolder = null;
        for (const c of invDocCats) {
            const f = c.folders.find(x => x.uid === tile.dataset.invFUid);
            if (f) { foundCat = c; foundFolder = f; break; }
        }
        if (!foundFolder) return;
        document.getElementById('modal_folder_code').textContent = `${foundFolder.serial} • ${foundFolder.code}`;
        document.getElementById('modal_folder_category').textContent = foundCat.title;
        document.getElementById('modal_folder_name').textContent = foundFolder.name;
        document.getElementById('modal_folder_footer_count').textContent = `${foundFolder.files.length} file${foundFolder.files.length === 1 ? '' : 's'} in folder`;

        document.getElementById('btn_folder_add_doc')?.classList.add('d-none');
        document.getElementById('btn_folder_upload_doc')?.classList.add('d-none');
        document.getElementById('folder_modal_dropzone')?.classList.add('d-none');

        const uploadBtnHtml = canEdit
            ? `<button type="button" class="btn btn-sm btn-outline-primary btn-dossier-quick-upload" data-file-drop-trigger data-section="invoice_doc" data-repo-folder-id="${foundFolder.id}"><i class="bi bi-cloud-arrow-up me-1"></i>Upload File</button>`
            : '';

        document.getElementById('folder_modal_attachments_list').innerHTML = (foundFolder.files.length
            ? foundFolder.files.map(f => {
                const isZip = /\.(zip|rar|7z|tar|gz)$/i.test(f.name || '');
                return `
                  <div class="d-flex justify-content-between align-items-center p-2 border rounded mb-2" style="background:var(--dossier-table-stripe); border-color:var(--dossier-table-border) !important;">
                    <div class="min-w-0 me-2">
                      <div class="fw-bold small"><i class="bi ${fileIconClass(f.name)} me-1"></i>${esc(f.title)}</div>
                      <div class="small text-muted" style="font-size:0.72rem;">${esc(f.name)} &bull; ${esc(f.size)}</div>
                    </div>
                    <div class="d-flex gap-1 flex-shrink-0">
                      <a href="${esc(f.view_url)}" target="_blank" class="btn-action-icon btn-view btn-doc-view" data-is-zip="${isZip ? '1' : '0'}" data-file-path="${esc(f.download_url)}" data-file-name="${esc(f.name)}" data-doc-name="${esc(f.title)}"><i class="bi bi-eye"></i></a>
                      <a href="${esc(f.download_url)}" class="btn-action-icon"><i class="bi bi-download"></i></a>
                    </div>
                  </div>`;
            }).join('')
            : `<div class="p-3 text-center text-muted small border rounded">No attachments uploaded in <strong>${esc(foundFolder.code)}</strong> yet.</div>`)
            + (uploadBtnHtml ? `<div class="mt-2 text-end">${uploadBtnHtml}</div>` : '');

        bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetFolderModal')).show();
    });

    renderDossierInvoiceDocs();
})();
</script>
@endpush
