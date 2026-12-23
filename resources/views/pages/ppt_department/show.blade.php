@extends('layouts.app')
@section('title', 'PPT Application Dossier — ' . ($ppt->application_no ?? '—'))
@section('main_content')
@include('layouts.partials.workspace_theme')

@php
  $docs = $ppt->documents ?? collect();
  $folderOrder = $pptFolders->pluck('sort_order', 'id');
  $orderedDocs = \App\Support\PptDocumentOrder::sort($docs, $pptFolders);
  $totalFolders = $orderedDocs->isNotEmpty() ? $orderedDocs->count() : count($pptFolders);
  $uploadedDocs = $orderedDocs->isNotEmpty()
      ? $orderedDocs->filter(fn ($d) => filled($d->file_path))
      : $docs->whereNotNull('file_path');
  $uploadedCount = $uploadedDocs->count();
  $pendingCount = max(0, $totalFolders - $uploadedCount);
  $allUploaded = ($totalFolders > 0 && $uploadedCount >= $totalFolders);
  // After final approval only the uploaded documents are listed (optional ones left empty are not "pending")
  $hiddenEmptyDocs = 0;
  if (in_array(strtolower(trim($ppt->status ?? '')), ['approved', 'completed'], true) && $orderedDocs->isNotEmpty()) {
      $hiddenEmptyDocs = $totalFolders - $uploadedCount;
      $orderedDocs = $orderedDocs->filter(fn ($d) => filled($d->file_path))->values();
      $totalFolders = $uploadedCount;
      $pendingCount = 0;
      $allUploaded = $uploadedCount > 0;
  }

  $commonId = $ppt->common_id ?? ('GTMS-PPT-' . date('Y') . '-' . str_pad($ppt->id, 4, '0', STR_PAD_LEFT));

  $st = strtolower(trim($ppt->status ?? 'draft'));
  $statusSlug = match(true) {
      in_array($st, ['approved', 'completed']) => 'approved',
      in_array($st, ['agenda_scheduled', 'presented', 'presentation review pending']) => 'validated',
      in_array($st, ['call not picked', 'client not responding', 'rejected']) => 'revision',
      default => 'under-scrutiny',
  };

  $isApproved = in_array($st, ['approved', 'completed'], true);
  // 6.2 is done only when the documents are really validated (status alone is not enough:
  // the wizard submit already sets "agenda_scheduled")
  $isValidated = $isApproved || $ppt->isValidationComplete();
  $missingMandatory = $isApproved ? collect() : $ppt->missingMandatoryDocuments();
  $uploadStageDone = $isApproved || ($uploadedCount > 0 && $missingMandatory->isEmpty());
  $isRevision = in_array($st, ['call not picked', 'client not responding', 'rejected'], true);
  $progressPercent = $isApproved ? 100 : ($isValidated ? 65 : ($uploadStageDone ? 35 : 15));

  $stageTitle = match($ppt->presentation_stage) {
      'tor_presentation' => 'Stage 1: ToR Presentation Gate',
      'b2_presentation'  => 'Category B2: SEAC EC Presentation Gate',
      default            => 'Stage 2: Final EC Presentation Gate',
  };

  $mineralDisplay = $ppt->mineral?->name ?? 'Not specified';
  if ($ppt->other_mineral_name) {
      $mineralDisplay .= ' (' . $ppt->other_mineral_name . ')';
  }

  $stageDuration = $ppt->updated_at
      ? $ppt->updated_at->diffForHumans(null, true)
      : ($ppt->created_at ? $ppt->created_at->diffForHumans(null, true) : 'Active');

  $pStatus = strtolower(trim($ppt->payment_status ?? 'pending'));
  $isFree = $ppt->isFree();
@endphp

<!-- DOSSIER BOOK DESIGN SYSTEM STYLES (UI/UX PRO MAX STANDARD) -->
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

  /* Book Shell Container */
  .dossier-book-shell {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: var(--dossier-text-body);
  }

  /* Executive Book Banner */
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

  .dossier-title-sub {
    font-size: 0.92rem;
    color: var(--dossier-text-muted);
    font-weight: 500;
  }

  /* Quick Action Icon Toolbar */
  .dossier-toolbar-actions {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    flex-wrap: wrap;
  }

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
  .btn-dossier-tool.active-primary .tool-label {
    color: #ffffff;
  }
  .btn-dossier-tool.active-primary:hover {
    background: #1e3a8a;
    border-color: #1e3a8a;
    color: #ffffff;
  }

  /* Back to list link */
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
  .dossier-back-link:hover {
    color: #0f1e4d;
  }
  .dossier-back-link:hover i {
    transform: translateX(-3px);
  }
  .dossier-back-link i {
    transition: transform 0.2s ease;
  }

  /* Meta Chip Items */
  .dossier-meta-bar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-top: 0.75rem;
    font-size: 0.8rem;
  }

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
  .status-stamp-pill.under-scrutiny {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #b45309;
  }
  .status-stamp-pill.validated {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e40af;
  }
  .status-stamp-pill.approved {
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #047857;
  }
  .status-stamp-pill.revision {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
  }
  .blip-pulse {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: currentColor;
    display: inline-block;
    animation: blipAnim 2s infinite ease-in-out;
  }
  @keyframes blipAnim {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.35; transform: scale(0.8); }
  }

  /* 1-Click Copy Interaction Buttons */
  .btn-copy-chip {
    width: 22px;
    height: 22px;
    border-radius: 5px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: transparent;
    border: 1px solid transparent;
    color: var(--dossier-text-dim);
    font-size: 0.75rem;
    cursor: pointer;
    padding: 0;
    margin-left: 0.35rem;
    transition: all 0.15s ease;
    vertical-align: middle;
  }
  .btn-copy-chip:hover {
    background: var(--dossier-chip-bg);
    border-color: var(--dossier-chip-border);
    color: var(--dossier-navy);
    transform: scale(1.1);
  }
  .btn-copy-chip.copied {
    color: #10b981 !important;
    border-color: #10b981 !important;
  }

  /* Password eye reveal & copy tools */
  .cred-tools-wrapper {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    margin-left: 6px;
    vertical-align: middle;
  }
  .btn-cred-tool {
    width: 26px;
    height: 26px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--dossier-action-btn-border);
    background: var(--dossier-action-btn-bg);
    color: var(--dossier-action-btn-color);
    font-size: 0.75rem;
    cursor: pointer;
    padding: 0;
    transition: all 0.15s ease;
  }
  .btn-cred-tool:hover {
    background: var(--dossier-navy-soft);
    color: var(--dossier-navy);
    border-color: var(--dossier-navy-border);
  }

  /* Process Flow Stepper (Stages 6.1 – 6.4) */
  .flow-stepper {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    position: relative;
    padding: 0.5rem 0;
    overflow-x: auto;
  }
  .flow-stepper::before {
    content: '';
    position: absolute;
    top: 24px;
    left: 5%;
    right: 5%;
    height: 3px;
    background: var(--dossier-card-border);
    z-index: 1;
  }
  .fstep {
    flex: 1;
    text-align: center;
    position: relative;
    z-index: 2;
    min-width: 110px;
  }
  .fstep .circ {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--dossier-card-bg);
    border: 2px solid var(--dossier-card-border);
    color: var(--dossier-text-muted);
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.9rem;
    transition: all 0.25s ease;
    box-shadow: 0 0 0 4px var(--dossier-card-bg);
  }
  .fstep.done .circ {
    background: #10b981;
    border-color: #10b981;
    color: #ffffff;
  }
  .fstep.active .circ {
    background: #f59e0b;
    border-color: #f59e0b;
    color: #ffffff;
    box-shadow: 0 0 0 4px rgba(245, 158, 11, 0.25);
  }
  .fstep .flabel {
    font-size: 0.78rem;
    font-weight: 700;
    margin-top: 0.5rem;
    color: var(--dossier-text-title);
  }
  .fstep .fsub {
    font-size: 0.7rem;
    color: var(--dossier-text-muted);
  }

  /* KPI Executive Metrics Cards */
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
    position: relative;
  }
  .dossier-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--dossier-card-hover);
    border-color: var(--dossier-navy-border);
  }
  .dossier-kpi-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    margin-bottom: 0.5rem;
  }
  .dossier-kpi-label {
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--dossier-text-muted);
    letter-spacing: 0.01em;
    line-height: 1.3;
    margin: 0;
  }
  .dossier-kpi-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.05rem;
    flex-shrink: 0;
    transition: transform 0.2s ease;
  }
  .dossier-kpi-card:hover .dossier-kpi-icon {
    transform: scale(1.08);
  }
  .dossier-kpi-icon.icon-teal {
    background: #e6fffa;
    color: #0d9488;
    border: 1px solid #b2f5ea;
  }
  .dossier-kpi-icon.icon-purple {
    background: #f3e8ff;
    color: #7c3aed;
    border: 1px solid #e9d5ff;
  }
  .dossier-kpi-icon.icon-green {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
  }
  .dossier-kpi-icon.icon-orange {
    background: #fff7ed;
    color: #ea580c;
    border: 1px solid #fed7aa;
  }
  .dossier-kpi-value {
    font-size: 1.55rem;
    font-weight: 800;
    color: var(--dossier-text-title);
    line-height: 1.15;
    font-variant-numeric: tabular-nums;
    letter-spacing: -0.02em;
    margin: 0.15rem 0 0.55rem 0;
  }
  .dossier-kpi-total {
    font-size: 1rem;
    font-weight: 500;
    color: var(--dossier-text-dim);
    margin-left: 2px;
  }
  .dossier-kpi-foot {
    display: flex;
    align-items: center;
    margin-top: auto;
  }
  .dossier-kpi-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.72rem;
    font-weight: 600;
    padding: 0.22rem 0.65rem;
    border-radius: 999px;
    line-height: 1.2;
  }
  .dossier-kpi-pill.pill-success {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
  }
  .dossier-kpi-pill.pill-warning {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  .dossier-kpi-pill.pill-neutral {
    background: var(--dossier-chip-bg);
    color: var(--dossier-text-muted);
    border: 1px solid var(--dossier-chip-border);
  }

  /* Book Chapters & Panel Styling */
  .card-panel {
    background: var(--dossier-card-bg);
    border: 1px solid var(--dossier-card-border);
    border-radius: 16px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--dossier-card-shadow);
    transition: box-shadow 0.2s ease, border-color 0.2s ease;
  }
  .card-panel:hover {
    box-shadow: var(--dossier-card-hover);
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
  .chapter-title-group {
    display: flex;
    align-items: center;
    gap: 0.65rem;
  }
  .chapter-tag {
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    background: var(--dossier-navy-soft);
    color: var(--dossier-navy);
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px solid var(--dossier-navy-border);
  }
  .panel-title {
    font-size: 1rem;
    font-weight: 700;
    color: var(--dossier-text-title);
    margin: 0;
    letter-spacing: -0.01em;
  }
  .panel-sub {
    font-size: 0.78rem;
    color: var(--dossier-text-muted);
    margin-top: 0.15rem;
    margin-bottom: 0;
  }

  /* Data Cells Grid */
  .data-cell {
    background: var(--dossier-table-stripe);
    border: 1px solid var(--dossier-table-border);
    border-radius: 10px;
    padding: 0.85rem 1rem;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: center;
  }
  .data-cell-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--dossier-text-muted);
    margin-bottom: 0.25rem;
  }
  .data-cell-value {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--dossier-text-title);
    display: flex;
    align-items: center;
    gap: 0.35rem;
    overflow-wrap: anywhere;
  }
  .data-cell-sub {
    font-size: 0.72rem;
    color: var(--dossier-text-dim);
    margin-top: 0.25rem;
  }

  /* Document Table & Filters */
  .doc-filters-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
  }
  .doc-filter-btn {
    border: 1px solid var(--dossier-card-border);
    background: var(--dossier-card-bg);
    color: var(--dossier-text-muted);
    padding: 0.35rem 0.85rem;
    border-radius: 999px;
    font-size: 0.76rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .doc-filter-btn:hover {
    background: var(--dossier-chip-bg);
    color: var(--dossier-text-title);
  }
  .doc-filter-btn.active {
    background: var(--dossier-navy-soft);
    border-color: var(--dossier-navy-border);
    color: var(--dossier-navy);
  }

  .doc-table {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
  }
  .doc-table thead th {
    background: var(--dossier-table-th);
    color: var(--dossier-text-muted);
    font-size: 0.74rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    padding: 0.75rem 0.85rem;
    border-bottom: 1px solid var(--dossier-card-border);
  }
  .doc-table tbody tr {
    transition: background 0.15s ease;
  }
  .doc-table tbody tr:hover {
    background: var(--dossier-table-hover);
  }
  .doc-table tbody td {
    padding: 0.75rem 0.85rem;
    border-bottom: 1px solid var(--dossier-table-border);
    color: var(--dossier-text-body);
  }

  .ppt-show-folder-row.row-dragover {
    background-color: #ecfdf5 !important;
    border-color: #10b981 !important;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
  }

  /* Icon Action Buttons for Document Rows */
  .btn-action-icon {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--dossier-action-btn-border);
    background: var(--dossier-action-btn-bg);
    color: var(--dossier-action-btn-color);
    font-size: 0.85rem;
    cursor: pointer;
    padding: 0;
    transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
    text-decoration: none;
    line-height: 1;
  }
  .btn-action-icon:hover {
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(0,0,0,0.12);
  }
  .btn-action-icon.btn-view:hover {
    background: #eff6ff;
    border-color: #3b82f6;
    color: #2563eb;
  }
  .btn-action-icon.btn-upload {
    background: #eff6ff;
    border-color: #bfdbfe;
    color: #1d4ed8;
  }
  .btn-action-icon.btn-upload:hover {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #ffffff;
  }
  .btn-action-icon.btn-remove:hover {
    background: #fef2f2;
    border-color: #fecaca;
    color: #dc2626;
  }
  .btn-action-icon.btn-valid {
    color: #16a34a;
    border-color: #bbf7d0;
    background: #f0fdf4;
  }
  .btn-action-icon.btn-valid:hover {
    background: #16a34a;
    border-color: #16a34a;
    color: #ffffff;
  }
  .btn-action-icon.btn-flag {
    color: #dc2626;
    border-color: #fecaca;
    background: #fef2f2;
  }
  .btn-action-icon.btn-flag:hover {
    background: #dc2626;
    border-color: #dc2626;
    color: #ffffff;
  }
  .btn-action-icon.btn-undo {
    color: #d97706;
    border-color: #fde68a;
    background: #fffbeb;
  }
  .btn-action-icon.btn-undo:hover {
    background: #d97706;
    border-color: #d97706;
    color: #ffffff;
  }
  .workflow-action-card {
    background: #ffffff;
    border: 1px solid var(--dossier-card-border);
    border-radius: 12px;
    padding: 1.1rem 1.25rem;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
  }

  /* Activity Timeline */
  .timeline {
    position: relative;
    padding-left: 1.5rem;
  }
  .timeline::before {
    content: '';
    position: absolute;
    left: 6px;
    top: 6px;
    bottom: 6px;
    width: 2px;
    background: var(--dossier-card-border);
  }
  .tl-item {
    position: relative;
    margin-bottom: 1.1rem;
  }
  .tl-item::before {
    content: '';
    position: absolute;
    left: -1.5rem;
    top: 5px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: var(--dossier-navy);
    border: 2px solid var(--dossier-card-bg);
  }
  .tl-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--dossier-text-title);
  }
  .tl-desc {
    font-size: 0.75rem;
    color: var(--dossier-text-muted);
    margin-top: 0.15rem;
  }
  .tl-meta {
    font-size: 0.7rem;
    color: var(--dossier-text-dim);
    margin-top: 0.2rem;
  }

  /* Print Optimization */
  @media print {
    .dossier-toolbar-actions,
    .btn-dossier-tool,
    .btn-action-icon,
    .btn-copy-chip,
    .nav-header,
    .header,
    .dlabnav,
    .footer {
      display: none !important;
    }
    .content-body {
      margin: 0 !important;
      padding: 0 !important;
    }
    .card-panel {
      box-shadow: none !important;
      border: 1px solid #ccc !important;
      break-inside: avoid;
    }
  }
</style>

<div class="content-body gtms-workspace default-height dossier-book-shell">
  <div class="container-fluid">
    <div class="content">
      {{-- Earlier pipeline stages: read-only view / download --}}
      @include('partials.previous_stage_documents', ['record' => $ppt])


      {{-- Flash Feedback Alerts --}}
      @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-3 shadow-sm rounded-3" role="alert">
          <i class="bi bi-check-circle-fill fs-5 text-success"></i>
          <div class="fw-medium">{{ session('success') }}</div>
          <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
      @endif

      @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-3 shadow-sm rounded-3" role="alert">
          <i class="bi bi-x-circle-fill fs-5 text-danger"></i>
          <div class="fw-medium">{{ session('error') }}</div>
          <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
      @endif

      {{-- Linked Environment Clearance Project Banner --}}
      @if($ppt->environmentProject)
        <div class="alert alert-primary d-flex justify-content-between align-items-center mb-3 shadow-sm rounded-3" style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af;">
          <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle p-2 d-flex align-items-center justify-content-center" style="background:#dbeafe; width:42px; height:42px;">
              <i class="fa fa-leaf text-primary fs-5"></i>
            </div>
            <div>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge bg-primary">Linked EC Project</span>
                <span class="badge {{ $ppt->presentation_stage === 'tor_presentation' ? 'bg-info text-white' : ($ppt->presentation_stage === 'b2_presentation' ? 'bg-warning text-dark' : 'bg-success text-white') }}">
                  {{ $stageTitle }}
                </span>
                <strong class="text-dark">{{ $ppt->environmentProject->project_code }}</strong>
              </div>
              <div class="small mt-1" style="color:#1e3a8a;">
                Project: <b>{{ $ppt->environmentProject->project_name }}</b> &middot;
                Category: <b>{{ $ppt->environmentProject->category_badge }}</b>
                @if($ppt->environmentProject->category === 'B1')
                  &middot; Sub Category: <b>{{ $ppt->environmentProject->sub_category }}</b>
                  &middot; Stage: <b>{{ strtoupper(str_replace('_', ' ', $ppt->environmentProject->b1_stage)) }}</b>
                @else
                  &middot; Status: <b>{{ strtoupper(str_replace('_', ' ', $ppt->environmentProject->status)) }}</b>
                @endif
              </div>
            </div>
          </div>
          <div class="d-flex align-items-center gap-2">
            <a href="{{ route('eviron.show', $ppt->environmentProject->id) }}" class="btn btn-outline-primary btn-sm px-3 shadow-sm">
              <i class="fa fa-folder-open me-1"></i> Open EC Dossier
            </a>
            @if($isApproved)
              <span class="badge bg-success py-2 px-3">
                <i class="fa fa-check-circle me-1"></i> Gate Cleared
              </span>
            @elseif($isValidated)
              <form method="POST" action="{{ route('ppt-department.approveStage', $ppt->id) }}" data-confirm="Approve this presentation and advance the linked Environment Clearance project?" class="m-0">
                @csrf
                <button type="submit" class="btn btn-success btn-sm px-3 shadow-sm">
                  <i class="fa fa-check-circle me-1"></i>
                  @if($ppt->presentation_stage === 'tor_presentation')
                    Approve ToR
                  @elseif($ppt->presentation_stage === 'b2_presentation')
                    Approve B2 &amp; Clear EC
                  @else
                    Approve Final EC
                  @endif
                </button>
              </form>
            @else
              <span class="badge bg-warning text-dark py-2 px-3">
                <i class="fa fa-clock me-1"></i> Awaiting Validation (6.2)
              </span>
            @endif
          </div>
        </div>
      @endif

      <!-- EXECUTIVE BOOK MASTHEAD (COVER & SUMMARY) -->
      <div class="dossier-book-masthead">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
          <div>
            <a href="{{ route('ppt-department.index') }}" class="dossier-back-link">
              <i class="bi bi-arrow-left"></i> Back to PPT Applications
            </a>
            <div class="dossier-badge-crest mb-2">
              <i class="bi bi-shield-shaded"></i> State Environmental Appraisal Committee (SEAC) &middot; PPT Presentation Dossier
            </div>
            <div class="dossier-title-main">
              <span>Presentation Dossier #{{ $ppt->application_no ?? '—' }}</span>
              <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $ppt->application_no }}" data-copy-label="Application Number" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Copy Application Number">
                <i class="bi bi-clipboard"></i>
              </button>
              <span class="dossier-title-sub ms-1">&mdash; {{ $ppt->customer?->company_name ?: ($ppt->customer?->customer_name ?: 'Applicant Firm') }}</span>
              @if(!empty($ppt->customer?->company_name) || !empty($ppt->customer?->customer_name))
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $ppt->customer?->company_name ?: $ppt->customer?->customer_name }}" data-copy-label="Firm Name" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Copy Firm Name">
                  <i class="bi bi-clipboard"></i>
                </button>
              @endif
            </div>

            <!-- Meta Data Chips with 1-Click Copy -->
            <div class="dossier-meta-bar">
              <span class="status-stamp-pill {{ $statusSlug }}">
                <span class="blip-pulse"></span>
                {{ ucwords(str_replace('_', ' ', $ppt->status ?? 'Draft')) }}
              </span>

              <span class="dossier-chip">
                <i class="bi bi-fingerprint text-warning"></i>
                <span>Common ID: <b>{{ $commonId }}</b></span>
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $commonId }}" data-copy-label="Common ID" data-bs-toggle="tooltip" data-bs-placement="bottom" title="Copy Common ID">
                  <i class="bi bi-clipboard"></i>
                </button>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-geo-alt text-primary"></i>
                <span>{{ $ppt->district?->name ?? 'District N/A' }}</span>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-gem text-info"></i>
                <span>{{ $mineralDisplay }}</span>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-diagram-3 text-success"></i>
                <span>{{ $stageTitle }}</span>
              </span>

              <span class="dossier-chip">
                <i class="bi bi-calendar3 text-secondary"></i>
                <span>Filed {{ $ppt->created_at ? $ppt->created_at->format('d M Y') : date('d M Y') }}</span>
              </span>
            </div>

            @if($ppt->status_notes)
              <div class="mt-2 text-dark small">
                <i class="fa fa-comment-dots text-warning me-1"></i><strong>Latest Note:</strong> {{ $ppt->status_notes }}
              </div>
            @endif
          </div>

          <!-- Quick Action Icon Toolbar -->
          <div class="dossier-toolbar-actions">
            @can('ppt.edit')
              @if(!$isValidated)
                <form action="{{ route('ppt-department.validate', $ppt->id) }}" method="POST" class="d-inline m-0">
                  @csrf
                  <input type="hidden" name="action" value="pass">
                  <button type="submit" class="btn-dossier-tool" title="Pass Validation (Stage 6.2)">
                    <i class="bi bi-shield-check text-primary"></i>
                    <span class="tool-label">Validate (6.2)</span>
                  </button>
                </form>
              @endif
              @if(!$isApproved && $isValidated)
                <form action="{{ route('ppt-department.approveStage', $ppt->id) }}" method="POST" class="d-inline m-0" data-confirm="Approve this PPT presentation dossier (Stage 6.3)?">
                  @csrf
                  <button type="submit" class="btn-dossier-tool active-primary" style="background:#ecfdf5; border-color:#a7f3d0; color:#065f46;" title="Approve Presentation Application (Stage 6.3)">
                    <i class="bi bi-check-circle-fill text-success"></i>
                    <span class="tool-label" style="color:#065f46;">Approve (6.3)</span>
                  </button>
                </form>
              @endif
            @endcan

            <button type="button" class="btn-dossier-tool" data-bs-toggle="modal" data-bs-target="#modalUpdatePptStatus" title="Update Application Status">
              <i class="bi bi-tag text-primary"></i>
              <span class="tool-label">Status</span>
            </button>

            <a href="{{ route('ppt-department.report', $ppt->id) }}" target="_blank" class="btn-dossier-tool" title="Download Official PDF Report">
              <i class="bi bi-file-earmark-pdf text-danger"></i>
              <span class="tool-label">PDF Report</span>
            </a>

            <button type="button" onclick="window.print()" class="btn-dossier-tool" title="Print Official Dossier">
              <i class="bi bi-printer text-secondary"></i>
              <span class="tool-label">Print</span>
            </button>

            <button type="button" id="btn_copy_dossier_summary" class="btn-dossier-tool" title="Copy Complete Executive Summary">
              <i class="bi bi-clipboard-check text-success"></i>
              <span class="tool-label">Copy Summary</span>
            </button>

            <a href="{{ route('ppt-department.show', $ppt->id) }}" class="btn-dossier-tool" title="Refresh &amp; Sync Dossier">
              <i class="bi bi-arrow-clockwise text-primary"></i>
              <span class="tool-label">Refresh</span>
            </a>

            @include('pages.corrections.button', ['module'=>'ppt', 'record'=>$ppt])
            @if(\App\Http\Middleware\DraftAccess::canResume('ppt') && (!\App\Services\ApplicationEditAccess::eligible('ppt', $ppt) || \App\Support\CompletedEdit::allowed()))
            <a href="{{ route('ppt-department.step', ['step' => 1, 'resume' => $ppt->id]) }}" class="btn-dossier-tool active-primary" title="Edit Application in Wizard">
              <i class="bi bi-pencil-square"></i>
              <span class="tool-label">Edit{{ $isApproved ? ' (Super Admin)' : '' }}</span>
            </a>
            @endif
          </div>
        </div>
      </div>

      <!-- EXECUTIVE KPI METRICS ROW -->
      <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Statutory PPT Documents</span>
              <div class="dossier-kpi-icon icon-teal"><i class="fa fa-folder-open"></i></div>
            </div>
            <div class="dossier-kpi-value">
              {{ $uploadedCount }} <span class="dossier-kpi-total">/ {{ $totalFolders }}</span>
            </div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill {{ $allUploaded ? 'pill-success' : 'pill-warning' }}">
                <i class="bi {{ $allUploaded ? 'bi-check-circle-fill' : 'bi-clock-fill' }}"></i>
                {{ $allUploaded ? 'All Uploaded' : ($totalFolders - $uploadedCount) . ' Folders Pending' }}
              </span>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Portal Credentials</span>
              <div class="dossier-kpi-icon icon-purple"><i class="fa fa-key"></i></div>
            </div>
            <div class="dossier-kpi-value">
              {{ ($ppt->parivesh_password || $ppt->email_password) ? 'Configured' : 'Pending' }}
            </div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill {{ ($ppt->parivesh_password && $ppt->email_password) ? 'pill-success' : 'pill-neutral' }}">
                <i class="bi {{ ($ppt->parivesh_password && $ppt->email_password) ? 'bi-shield-check' : 'bi-shield-exclamation' }}"></i>
                {{ ($ppt->parivesh_password ? 'Parivesh' : '') . ($ppt->parivesh_password && $ppt->email_password ? ' & ' : '') . ($ppt->email_password ? 'Email' : (!($ppt->parivesh_password) ? 'No Credentials' : '')) }}
              </span>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Technical Handling Team</span>
              <div class="dossier-kpi-icon icon-green"><i class="fa fa-users"></i></div>
            </div>
            <div class="dossier-kpi-value">
              {{ $ppt->handlers->count() }} <span class="dossier-kpi-total">Assigned</span>
            </div>
            <div class="dossier-kpi-foot">
              <span class="dossier-kpi-pill {{ $ppt->handlers->isNotEmpty() ? 'pill-success' : 'pill-warning' }}">
                <i class="bi {{ $ppt->handlers->isNotEmpty() ? 'bi-person-check-fill' : 'bi-person-x-fill' }}"></i>
                {{ $ppt->handlers->first()?->name ?? 'Team Not Assigned' }}
              </span>
            </div>
          </div>
        </div>

        <div class="col-6 col-lg-3">
          <div class="dossier-kpi-card h-100">
            <div class="dossier-kpi-head">
              <span class="dossier-kpi-label">Financial &amp; Billing Ledger</span>
              <div class="dossier-kpi-icon icon-orange"><i class="fa fa-receipt"></i></div>
            </div>
            <div class="dossier-kpi-value">
              ₹{{ inr($ppt->product_value) }}
            </div>
            <div class="dossier-kpi-foot">
              @if($isFree)
                <span class="dossier-kpi-pill pill-success">
                  <i class="bi bi-gift-fill"></i> Free / Waived
                </span>
              @elseif($ppt->pending_amount <= 0 && $ppt->paid_amount > 0)
                <span class="dossier-kpi-pill pill-success">
                  <i class="bi bi-check-circle-fill"></i> Fully Settled
                </span>
              @else
                <span class="dossier-kpi-pill {{ $ppt->pending_amount > 0 ? 'pill-warning' : 'pill-neutral' }}">
                  <i class="bi bi-clock-fill"></i> ₹{{ inr($ppt->pending_amount) }} Pending
                </span>
              @endif
            </div>
          </div>
        </div>
      </div>

      <!-- STATUTORY PROCESS FLOW STEPPER (STAGES 6.1 – 6.4) -->
      <div class="card-panel" id="section_scrutiny_lifecycle">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Stages 6.1 – 6.4</span>
            <div>
              <h5 class="panel-title">Statutory Scrutiny &amp; Verification Lifecycle</h5>
              <div class="panel-sub">Sequential departmental progress from data ingest to official archival</div>
            </div>
          </div>
          <div class="progress-thin flex-grow-1 mx-4 d-none d-md-block" style="max-width:180px;">
            <div class="progress" style="height: 6px; border-radius: 999px; background: #e2e8f0;">
              <div class="progress-bar bg-success" role="progressbar" style="width: {{ $progressPercent }}%;"></div>
            </div>
          </div>
        </div>

        <div class="flow-stepper mt-3">
          <!-- Step 1: Upload & Store -->
          <div class="fstep {{ $uploadStageDone ? 'done' : 'active' }}">
            <div class="circ">@if($uploadStageDone)<i class="bi bi-check-lg"></i>@else 1 @endif</div>
            <div class="flabel">6.1 Upload &amp; Store</div>
            <div class="fsub">{{ $uploadStageDone ? 'Completed' : ($uploadedCount > 0 ? 'Mandatory Pending' : 'Pending Upload') }}</div>
          </div>

          <!-- Step 2: Validate Data -->
          <div class="fstep {{ $isValidated ? 'done' : ($isRevision ? 'active' : 'active') }}">
            <div class="circ">
              @if($isValidated) <i class="bi bi-check-lg"></i> @else 2 @endif
            </div>
            <div class="flabel">6.2 Validate Data</div>
            <div class="fsub">
              @if($isRevision)
                <span class="text-danger fw-bold">Revision Required</span>
              @elseif($isValidated)
                Completed
              @else
                In Scrutiny
              @endif
            </div>
          </div>

          <!-- Step 3: Approve Data -->
          <div class="fstep {{ $isApproved ? 'done' : ($isValidated ? 'active' : '') }}" id="step_6_3_approve">
            <div class="circ">
              @if($isApproved) <i class="bi bi-check-lg"></i> @else 3 @endif
            </div>
            <div class="flabel">6.3 Approve Data</div>
            <div class="fsub">
              @if($isApproved)
                Approved
              @elseif($isValidated)
                Ready for Approval
              @else
                Pending
              @endif
            </div>
          </div>

          <!-- Step 4: Generate Reports -->
          <div class="fstep {{ $isApproved ? 'done' : 'active' }}">
            <a href="{{ route('ppt-department.report', $ppt->id) }}" target="_blank" style="text-decoration:none; color:inherit;">
              <div class="circ">
                @if($isApproved) <i class="bi bi-check-lg"></i> @else 4 @endif
              </div>
              <div class="flabel">6.4 Generate Reports</div>
              <div class="fsub">{{ $isApproved ? 'Ready to Download' : 'Ready to Download' }}</div>
            </a>
          </div>
        </div>

        <!-- Dynamic Context Alert -->
        @if($isApproved)
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#e6f4ea; border:1px solid #b7e1cd; color:#137333; font-size:.82rem;">
            <i class="bi bi-check-circle-fill fs-6 text-success"></i>
            <div><strong>Presentation Dossier Approved &amp; Verified!</strong> Official compliance report is ready for export and archival.</div>
          </div>
        @elseif($isValidated)
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; font-size:.82rem;">
            <i class="bi bi-shield-check fs-6 text-primary"></i>
            <div><strong>Presentation Data &amp; Agenda Validated!</strong> Scrutiny is passed. Authorized officer can approve this presentation dossier.</div>
          </div>
        @elseif($isRevision)
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#fef2f2; border:1px solid #fecaca; color:#991b1b; font-size:.82rem;">
            <i class="bi bi-exclamation-triangle-fill fs-6 text-danger"></i>
            <div><strong>Follow-up Required:</strong> {{ $ppt->status_notes ?: 'Presentation follow-up or slide revision required.' }}</div>
          </div>
        @else
          <div class="alert d-flex align-items-center gap-2 mt-3 mb-0 rounded-3" style="background:#fffbeb; border:1px solid #fde68a; color:#b45309; font-size:.82rem;">
            <i class="bi bi-info-circle fs-6"></i>
            <div>Application is currently <b>Under Scrutiny</b>. Review attached documents and complete the presentation dossier.</div>
          </div>
        @endif
        @if(!$isApproved && $missingMandatory->isNotEmpty())
          <div class="alert alert-danger small mt-2 mb-0 rounded-3" role="alert">
            <i class="bi bi-exclamation-octagon me-1"></i>
            <strong>{{ $missingMandatory->count() }} mandatory document(s) not uploaded</strong> — Validate (6.2) and Approve (6.3) stay locked until they are uploaded, or marked Optional in the Documents step:
            <div class="mt-1">{{ $missingMandatory->pluck('document_name')->implode(', ') }}</div>
          </div>
        @elseif(!$isApproved && !$isValidated)
          <div class="small text-muted mt-2">Validate (6.2) marks the uploaded documents as validated. Approve (6.3) unlocks after that.</div>
        @endif

        <!-- WORKFLOW ACTION PANEL (Process Flow 6.2, 6.3 & 6.4) -->
        <div class="workflow-action-card d-flex justify-content-between align-items-center flex-wrap gap-3 mt-3">
          <div>
            <div class="fw-bold text-dark fs-6 d-flex align-items-center gap-2">
              @if($isApproved)
                <i class="bi bi-patch-check-fill text-success fs-5"></i>
                <span>Application Completed &amp; Approved (Stage 6.3)</span>
              @elseif($isValidated)
                <i class="bi bi-shield-check text-primary fs-5"></i>
                <span>Validation Passed &mdash; Ready for Final SEAC/SEIAA Approval</span>
              @else
                <i class="bi bi-clipboard2-check text-warning fs-5"></i>
                <span>Ready to Scrutinise &amp; Move Forward?</span>
              @endif
            </div>
            <div class="small text-muted mt-1">
              @if($isApproved)
                All statutory presentation lifecycle stages are completed. You can export or print the official compliance dossier report.
              @elseif($isValidated)
                Presentation files and agendas have been verified. Click <strong>Approve Presentation (6.3)</strong> to record final committee approval and advance linked environment projects.
              @else
                Validating checks attached presentation slides, KML maps, and agenda dates. Click <strong>Pass Validation (6.2)</strong> or approve directly once scrutinized.
              @endif
            </div>
          </div>

          <div class="d-flex gap-2 align-items-center flex-wrap">
            @can('ppt.edit')
              @if(!$isApproved && !$isValidated)
                <!-- 1. Pass Validation Button (Stage 6.2) -->
                <form action="{{ route('ppt-department.validate', $ppt->id) }}" method="POST" class="d-inline">
                  @csrf
                  <input type="hidden" name="action" value="pass">
                  <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-shield-check"></i> Pass Validation (6.2)
                  </button>
                </form>

                <!-- 2. Review & Correct / Flag Revision -->
                <button type="button" class="btn btn-outline-danger btn-sm px-3 d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalUpdatePptStatus">
                  <i class="bi bi-arrow-counterclockwise"></i> Review &amp; Correct
                </button>

              @elseif($isValidated && !$isApproved)
                <!-- 1. Approve Presentation Button (Stage 6.3) -->
                <form action="{{ route('ppt-department.approveStage', $ppt->id) }}" method="POST" class="d-inline" data-confirm="Approve this PPT presentation dossier (Stage 6.3)?">
                  @csrf
                  <button type="submit" class="btn btn-success btn-sm px-3 shadow-sm d-inline-flex align-items-center gap-1">
                    <i class="bi bi-check-circle-fill"></i> Approve Presentation (6.3)
                  </button>
                </form>

                <!-- 2. Request Revision / Reschedule -->
                <button type="button" class="btn btn-outline-danger btn-sm px-3 d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalUpdatePptStatus">
                  <i class="bi bi-arrow-counterclockwise"></i> Request Revision / Reschedule
                </button>
              @elseif($isApproved)
                <!-- 1. Download Report (Stage 6.4) -->
                <a href="{{ route('ppt-department.report', $ppt->id) }}" target="_blank" class="btn btn-success btn-sm px-3 shadow-sm d-inline-flex align-items-center gap-1">
                  <i class="bi bi-file-earmark-pdf"></i> Download Official Report (6.4)
                </a>

                @if($ppt->environment_project_id)
                  <a href="{{ route('eviron.show', $ppt->environment_project_id) }}" class="btn btn-outline-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                    <i class="fa fa-leaf"></i> Open EC Project
                  </a>
                @endif
              @endif
            @endcan

            <!-- Report Preview Link (Always available) -->
            @if(!$isApproved)
              <a href="{{ route('ppt-department.report', $ppt->id) }}" target="_blank" class="btn btn-outline-secondary btn-sm px-3 d-inline-flex align-items-center gap-1" title="Preview Dossier Report">
                <i class="bi bi-file-earmark-text"></i> Preview Report (6.4)
              </a>
            @endif
          </div>
        </div>
      </div>

      <!-- CHAPTER I: APPLICANT IDENTITY & LEGAL ENTITY DOSSIER -->
      <div class="card-panel">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Chapter I</span>
            <div>
              <h5 class="panel-title"><i class="fa fa-id-card text-primary me-2"></i>Statutory Applicant &amp; Legal Entity Profile</h5>
              <div class="panel-sub">Verified corporate credentials, portal logins, and official representation</div>
            </div>
          </div>
          <span class="dossier-chip">
            <i class="fa fa-database text-primary"></i> Application ID: #{{ $ppt->id }}
          </span>
        </div>

        <div class="row g-3">
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Client / Firm Name</div>
              <div class="data-cell-value">
                <span>{{ $ppt->customer?->company_name ?: ($ppt->customer?->customer_name ?: 'N/A') }}</span>
                @php $firmName = $ppt->customer?->company_name ?: $ppt->customer?->customer_name; @endphp
                @if(!empty($firmName))
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $firmName }}" data-copy-label="Client / Firm" data-bs-toggle="tooltip" title="Copy Firm Name"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">Proprietor: {{ $ppt->customer?->customer_name ?: 'N/A' }}</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Customer Unique ID</div>
              <div class="data-cell-value">
                <span>{{ $ppt->customer?->mimas_no ?: 'N/A' }}</span>
                @if(!empty($ppt->customer?->mimas_no))
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $ppt->customer->mimas_no }}" data-copy-label="Customer Unique ID" data-bs-toggle="tooltip" title="Copy Customer Unique ID"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">Mining Directorate Account</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Primary Communication</div>
              <div class="data-cell-value">
                <span>{{ $ppt->rep_mobile ?: ($ppt->customer?->mobile_num ?: 'N/A') }}</span>
                @php $mob = $ppt->rep_mobile ?: ($ppt->customer?->mobile_num ?: ''); @endphp
                @if(!empty($mob))
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $mob }}" data-copy-label="Primary Mobile" data-bs-toggle="tooltip" title="Copy Mobile"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">{{ $ppt->company_rep_attending ?: ($ppt->customer?->customer_name ?: 'Authorized Representative') }}</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Site / Secondary Phone</div>
              <div class="data-cell-value">
                <span>{{ $ppt->rep_secondary_mobile ?: ($ppt->customer?->secondary_mobile_num ?: 'Optional / N/A') }}</span>
                @php $secMob = $ppt->rep_secondary_mobile ?: ($ppt->customer?->secondary_mobile_num ?: ''); @endphp
                @if(!empty($secMob))
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $secMob }}" data-copy-label="Secondary Mobile" data-bs-toggle="tooltip" title="Copy Secondary Mobile"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">Presentation Contact</div>
            </div>
          </div>

          {{-- Parivesh Portal Email --}}
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Parivesh Portal Email</div>
              <div class="data-cell-value">
                @php $pptPariveshEmail = $ppt->parivesh_email ?: ($ppt->environmentProject?->parivesh_email ?: $ppt->customer?->parivesh_email); @endphp
                @if(!empty($pptPariveshEmail))
                  <span class="text-truncate" style="max-width: 170px;" title="{{ $pptPariveshEmail }}">{{ $pptPariveshEmail }}</span>
                  <span class="cred-tools-wrapper">
                    <button type="button" class="btn-cred-tool btn-copy-val" data-copy-text="{{ $pptPariveshEmail }}" data-copy-label="Parivesh Portal Email" title="Copy Parivesh Email">
                      <i class="bi bi-clipboard"></i>
                    </button>
                  </span>
                @else
                  <span class="text-muted fw-normal">Not Provided</span>
                @endif
              </div>
              <div class="data-cell-sub">MoEFCC Parivesh Login Email</div>
            </div>
          </div>

          {{-- Parivesh Portal Password --}}
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Parivesh Portal Password</div>
              <div class="data-cell-value">
                @if(!empty($ppt->parivesh_password))
                  <span id="parivesh_pass_masked" class="font-monospace">••••••••</span>
                  <span id="parivesh_pass_plain" class="font-monospace d-none text-primary">{{ $ppt->parivesh_password }}</span>
                  <span class="cred-tools-wrapper">
                    <button type="button" class="btn-cred-tool btn-toggle-cred" data-target="parivesh" title="Show / Hide Password">
                      <i class="fa fa-eye"></i>
                    </button>
                    <button type="button" class="btn-cred-tool btn-copy-val" data-copy-text="{{ $ppt->parivesh_password }}" data-copy-label="Parivesh Password" title="Copy Password">
                      <i class="bi bi-clipboard"></i>
                    </button>
                  </span>
                @else
                  <span class="text-muted fw-normal">Not Provided</span>
                @endif
              </div>
              <div class="data-cell-sub">MoEFCC Parivesh Access</div>
            </div>
          </div>

          {{-- Portal / Email Password --}}
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Portal / Email Password</div>
              <div class="data-cell-value">
                @if(!empty($ppt->email_password))
                  <span id="email_pass_masked" class="font-monospace">••••••••</span>
                  <span id="email_pass_plain" class="font-monospace d-none text-primary">{{ $ppt->email_password }}</span>
                  <span class="cred-tools-wrapper">
                    <button type="button" class="btn-cred-tool btn-toggle-cred" data-target="email" title="Show / Hide Password">
                      <i class="fa fa-eye"></i>
                    </button>
                    <button type="button" class="btn-cred-tool btn-copy-val" data-copy-text="{{ $ppt->email_password }}" data-copy-label="Email Password" title="Copy Password">
                      <i class="bi bi-clipboard"></i>
                    </button>
                  </span>
                @else
                  <span class="text-muted fw-normal">Not Provided</span>
                @endif
              </div>
              <div class="data-cell-sub">Official Mailbox Access</div>
            </div>
          </div>

          <div class="col-md-6 col-sm-12">
            <div class="data-cell">
              <div class="data-cell-label">Presentation Project / Quarry Name</div>
              <div class="data-cell-value">
                <span>{{ $ppt->project_name ?: 'SEAC / SEIAA Presentation Dossier' }}</span>
                @if($ppt->project_name)
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $ppt->project_name }}" data-copy-label="Project Name" data-bs-toggle="tooltip" title="Copy Project Name"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">Project Concession Identity</div>
            </div>
          </div>
        </div>
      </div>

      <!-- CHAPTER II: PRESENTATION SCOPE & GEO-SPATIAL CONCESSION -->
      <div class="card-panel">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Chapter II</span>
            <div>
              <h5 class="panel-title"><i class="bi bi-compass text-success me-2"></i>Presentation Scope &amp; Geo-Spatial Concession</h5>
              <div class="panel-sub">Committee appraisal jurisdiction, mineral commodity, and statutory classification</div>
            </div>
          </div>
          <span class="dossier-chip">
            <i class="bi bi-building text-success"></i> District: {{ $ppt->district?->name ?? 'N/A' }}
          </span>
        </div>

        <div class="row g-3">
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">District Mining Office</div>
              <div class="data-cell-value">
                <span>{{ $ppt->district?->name ?? 'N/A' }}</span>
                @if($ppt->district?->name)
                  <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $ppt->district->name }}" data-copy-label="District" data-bs-toggle="tooltip" title="Copy District"><i class="bi bi-clipboard"></i></button>
                @endif
              </div>
              <div class="data-cell-sub">
                @if($ppt->landParcels->count() > 1)
                  @foreach($ppt->landParcels as $lp){{ $lp->district?->name }}{{ $lp->village ? ' · ' . $lp->village : '' }}{{ $lp->survey_number ? ' · S.F.No ' . $lp->survey_number : '' }}@if(!$loop->last)<br>@endif @endforeach
                @else
                  Regional Jurisdiction
                @endif
              </div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Presentation Appraisal Gate</div>
              <div class="data-cell-value">
                <span>{{ $stageTitle }}</span>
              </div>
              <div class="data-cell-sub">SEAC Committee Clearance</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Mineral Commodity</div>
              <div class="data-cell-value">
                <span>{{ $mineralDisplay }}</span>
              </div>
              <div class="data-cell-sub">Statutory Mineral Type</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Linked EC Clearance Code</div>
              <div class="data-cell-value">
                @if($ppt->environmentProject)
                  <a href="{{ route('eviron.show', $ppt->environmentProject->id) }}" class="text-decoration-none fw-bold text-primary">
                    {{ $ppt->environmentProject->project_code }} <i class="bi bi-box-arrow-up-right ms-1" style="font-size:0.75rem;"></i>
                  </a>
                @else
                  <span class="text-muted fw-normal">Direct PPT Project</span>
                @endif
              </div>
              <div class="data-cell-sub">Environment Clearance Project</div>
            </div>
          </div>
        </div>
      </div>

      <!-- CHAPTER III: PRESENTATION TECHNICAL HANDLING TEAM -->
      <div class="card-panel">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Chapter III</span>
            <div>
              <h5 class="panel-title"><i class="bi bi-people text-info me-2"></i>Presentation Technical Handling Team</h5>
              <div class="panel-sub">Designated consultants, technical presenters, and liaison officers</div>
            </div>
          </div>
          <span class="dossier-chip">
            <i class="bi bi-person-check text-info"></i> {{ $ppt->handlers->count() }} Members
          </span>
        </div>

        @if($ppt->handlers->isNotEmpty())
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:0.88rem;">
              <thead class="table-light">
                <tr>
                  <th style="width:50px;" class="text-center">#</th>
                  <th>Person Name</th>
                  <th>Role / Designation</th>
                  <th>Assigned Responsibilities &amp; Notes</th>
                </tr>
              </thead>
              <tbody>
                @foreach($ppt->handlers as $idx => $handler)
                  <tr>
                    <td class="text-center fw-bold text-muted">{{ $idx + 1 }}</td>
                    <td>
                      <div class="fw-bold text-dark">{{ $handler->name }}</div>
                    </td>
                    <td>
                      <span class="badge bg-light text-primary border px-2 py-1" style="font-size:0.76rem;">{{ $handler->role ?: 'Handler' }}</span>
                    </td>
                    <td>
                      <span class="text-muted">{{ $handler->notes ?: 'Full technical presentation & coordination duties' }}</span>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="p-3 text-center text-muted bg-light rounded-3">
            <i class="bi bi-person-x fs-4 d-block mb-1"></i>
            No technical handling personnel explicitly assigned yet.
          </div>
        @endif
      </div>

      <!-- CHAPTER IV: FINANCIAL & BILLING LEDGER AUDIT -->
      <div class="card-panel">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Chapter IV</span>
            <div>
              <h5 class="panel-title"><i class="bi bi-receipt text-warning me-2"></i>Financial &amp; Billing Ledger Audit</h5>
              <div class="panel-sub">Statutory service charges, fee waivers, payments, and accounts settlement</div>
            </div>
          </div>
          <span class="dossier-chip">
            @if($isFree)
              <span class="badge bg-success-subtle text-success border border-success-subtle">Fee Waived / Free</span>
            @elseif($ppt->pending_amount <= 0 && $ppt->paid_amount > 0)
              <span class="badge bg-success">Fully Paid</span>
            @else
              <span class="badge bg-warning text-dark">{{ ucfirst($pStatus) }}</span>
            @endif
          </span>
        </div>

        <div class="row g-3">
          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Quoted Service Value</div>
              <div class="data-cell-value">
                <span>₹{{ inr($ppt->product_value) }}</span>
              </div>
              <div class="data-cell-sub">Agreed PPT Consultancy Fee</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Amount Paid</div>
              <div class="data-cell-value text-success">
                <span>₹{{ inr($ppt->paid_amount) }}</span>
              </div>
              <div class="data-cell-sub">Accounts Realized</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Pending Balance</div>
              <div class="data-cell-value {{ $ppt->pending_amount > 0 ? 'text-danger' : 'text-success' }}">
                <span>₹{{ inr($ppt->pending_amount) }}</span>
              </div>
              <div class="data-cell-sub">Due Balance</div>
            </div>
          </div>

          <div class="col-md-3 col-sm-6">
            <div class="data-cell">
              <div class="data-cell-label">Billing Status / Mode</div>
              <div class="data-cell-value">
                @if($isFree)
                  <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Fee Waived / Free</span>
                @else
                  <span class="badge {{ $ppt->pending_amount <= 0 && $ppt->paid_amount > 0 ? 'bg-success' : 'bg-warning text-dark' }} px-2 py-1">
                    {{ ucfirst($pStatus) }}
                  </span>
                @endif
              </div>
              <div class="data-cell-sub">Settlement Classification</div>
            </div>
          </div>

          @if($isFree || $ppt->waiver_reason)
            <div class="col-12">
              <div class="data-cell py-2 px-3 bg-light border-warning-subtle">
                <div class="d-flex align-items-center gap-2">
                  <i class="bi bi-gift-fill text-warning"></i>
                  <span class="text-dark small"><strong>Fee Waiver Justification / Reference:</strong></span>
                  <span class="fw-medium small text-dark">{{ $ppt->waiver_reason ?: 'Management Approved Exemption / Complimentary Project' }}</span>
                </div>
              </div>
            </div>
          @endif
        </div>
      </div>

      <!-- CHAPTER V: STATUTORY PRESENTATION FOLDERS & DOCUMENT MATRIX -->
      <div class="card-panel" id="chapter-documents">
        <div class="chapter-header">
          <div class="chapter-title-group">
            <span class="chapter-tag">Chapter V</span>
            <div>
              <h5 class="panel-title"><i class="fa fa-folder-open text-primary me-2"></i>Statutory PPT Documents</h5>
              <div class="panel-sub">SEAC / SEIAA compliance checklist, presentation slides, KML maps, and verified annexures</div>
            </div>
          </div>
          <span class="dossier-chip">
            <i class="bi bi-file-earmark-check text-primary"></i> {{ $uploadedCount }} / {{ $totalFolders }} Attached
          </span>
        </div>

        {{-- Filter & Search Bar --}}
        <div class="doc-filters-bar">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="doc-filter-btn active" data-filter="all">
              All Documents ({{ $totalFolders }})
            </button>
            <button type="button" class="doc-filter-btn" data-filter="uploaded">
              Uploaded ({{ $uploadedCount }})
            </button>
            @if($hiddenEmptyDocs === 0)
            <button type="button" class="doc-filter-btn" data-filter="pending">
              Pending Upload ({{ $pendingCount }})
            </button>
            @endif
          </div>
          <div class="d-flex align-items-center gap-2">
            <div class="input-group input-group-sm" style="width:260px;">
              <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
              <input type="text" id="ppt_doc_search" class="form-control border-start-0" placeholder="Search folder or file name...">
            </div>
          </div>
        </div>

        @php
          $canManagePptDocs = !$isApproved && (auth()->user()?->can('ppt.create') || auth()->user()?->can('ppt.edit'));
          $acceptExts = '.pdf,.png,.jpg,.jpeg,.webp,.svg,.gif,.bmp,.tif,.tiff,.zip,.rar,.7z,.tar,.gz,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt,.csv,.rtf,.kml,.kmz,.t02,.gpx,.geojson,.osm,.xml,.dwg,.dxf,.shp,.las,.laz,.ply,.obs,.rnx,.dat,.xyz,.mp4,.webm,.mkv,.avi,.mov';
        @endphp

        @if($hiddenEmptyDocs > 0)
          <div class="small text-muted px-3 pb-2"><i class="bi bi-eye-slash me-1"></i>Approved: only uploaded documents are shown ({{ $hiddenEmptyDocs }} not uploaded hidden).</div>
        @endif
        <div class="table-responsive">
          <table class="doc-table">
            <thead>
              <tr>
                <th style="width:60px;" class="text-center">Slot</th>
                <th>Statutory Folder &amp; Document Description</th>
                <th style="width:130px;">Requirement</th>
                <th style="width:165px;">Status &amp; Verification</th>
                <th style="width:130px;">File Details</th>
                <th style="width:120px;">Upload Date</th>
                <th style="width:155px;" class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="ppt_docs_tbody">
              @foreach($orderedDocs as $docIdx => $doc)
                @php
                  $hasUploaded = filled($doc->file_path);
                  $isMandatoryDoc = $doc->isMandatory();
                  $isCustomDoc = $doc->isCustomSlot();
                  $fId = $doc->folder_id;
                  $matchedFolder = $isCustomDoc ? \App\Support\PptDocumentOrder::matchFolder((string) $doc->document_name, $pptFolders) : null;
                  $rawFolderLabel = $matchedFolder?->name ?: ($doc->folder?->name ?: 'Other documents');
                  $folderLabel = ($ppt->usesEnvironmentalClearanceSlot() && strcasecmp($rawFolderLabel, 'Terms of Reference') === 0)
                      ? \App\Models\PptDocument::B2_FINAL_DOC_NAME
                      : $rawFolderLabel;
                @endphp
                {{-- approved (Stage 6.3+): only uploaded documents are listed --}}
                @if($isApproved && !$hasUploaded)
                  @continue
                @endif
                <tr class="ppt-show-folder-row doc-row-item {{ $hasUploaded ? 'is-uploaded' : 'is-pending' }}"
                    data-folder-id="{{ $fId }}"
                    data-ppt-id="{{ $ppt->id }}"
                    data-doc-id="{{ $doc->id }}"
                    data-doc-name="{{ $doc->document_name }}"
                    data-upload-url="{{ route('ppt-department.documents.upload', [$ppt->id, $doc->id]) }}"
                    data-status="{{ $hasUploaded ? 'uploaded' : 'pending' }}">

                  {{-- Slot Number --}}
                  <td class="text-center fw-bold text-muted align-middle">
                    <span class="badge bg-light text-dark border px-2 py-1">{{ $docIdx + 1 }}</span>
                  </td>

                  {{-- Folder & Doc Name --}}
                  <td class="align-middle">
                    <div class="d-flex align-items-center gap-2">
                      <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 {{ $hasUploaded ? 'text-success bg-success-subtle' : ($isMandatoryDoc ? 'text-danger bg-danger-subtle' : 'text-primary bg-primary-subtle') }}" style="width:34px; height:34px;">
                        <i class="fa {{ $hasUploaded ? 'fa-folder-open' : 'fa-folder' }} small"></i>
                      </div>
                      <div>
                        <div class="fw-bold text-dark doc-name-text">
                          {{ $doc->document_name }}
                          @if($isCustomDoc)
                            <span class="badge bg-info-subtle text-info border border-info-subtle ms-1" style="font-size:10px;">Custom</span>
                          @endif
                        </div>
                        <div class="small text-muted">
                          {{ $folderLabel }}
                          @if($hasUploaded && $doc->file_name)
                            &middot; <span class="text-dark">{{ $doc->file_name }}</span>
                          @endif
                        </div>
                      </div>
                    </div>
                  </td>

                  {{-- Requirement (Mandatory / Optional) --}}
                  <td class="align-middle">
                    @if($canManagePptDocs)
                      <select class="form-select form-select-sm ppt-show-req-select {{ $isMandatoryDoc ? 'border-danger text-danger fw-semibold' : 'text-muted' }}"
                              data-doc-id="{{ $doc->id }}"
                              data-url="{{ route('ppt-department.documents.requirement', [$ppt->id, $doc->id]) }}"
                              data-prev="{{ $isMandatoryDoc ? 'mandatory' : 'optional' }}"
                              aria-label="Requirement for {{ $doc->document_name }}"
                              style="font-size:0.76rem; min-width:110px;">
                        <option value="mandatory" @selected($isMandatoryDoc)>Mandatory</option>
                        <option value="optional" @selected(!$isMandatoryDoc)>Optional</option>
                      </select>
                    @else
                      @if($isMandatoryDoc)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Mandatory</span>
                      @else
                        <span class="badge bg-light text-muted border">Optional</span>
                      @endif
                    @endif
                  </td>

                  {{-- Status --}}
                  <td class="align-middle" id="doc-status-cell-{{ $doc->id }}">
                    @if($hasUploaded)
                      @if($doc->status === 'validated')
                        <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 fw-semibold">
                          <i class="bi bi-shield-check me-1"></i> Validated
                        </span>
                      @elseif($doc->status === 'revision_required')
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-1 px-2 fw-semibold">
                          <i class="bi bi-exclamation-triangle-fill me-1"></i> Revision Needed
                        </span>
                      @else
                        <span class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 fw-semibold">
                          <i class="bi bi-check-circle-fill me-1"></i> Uploaded
                        </span>
                      @endif
                    @else
                      <span class="badge {{ $isMandatoryDoc ? 'bg-danger-subtle text-danger border border-danger-subtle' : 'bg-light text-muted border' }} py-1 px-2 fw-semibold">
                        <i class="bi bi-dash-circle me-1"></i> {{ $isMandatoryDoc ? 'Mandatory Pending' : 'Pending Upload' }}
                      </span>
                    @endif
                  </td>

                  {{-- File Details --}}
                  <td class="align-middle">
                    @if($hasUploaded)
                      @php
                        $lowerPath = strtolower($doc->file_path ?? '');
                        $isDocZip = str_ends_with($lowerPath, '.zip') || str_ends_with($lowerPath, '.rar') || str_ends_with($lowerPath, '.7z');
                        $formattedSize = $doc->file_size ? ($doc->file_size >= 1048576 ? round($doc->file_size / 1048576, 2) . ' MB' : round($doc->file_size / 1024) . ' KB') : '—';
                        $ext = strtoupper(pathinfo((string) $doc->file_path, PATHINFO_EXTENSION));
                      @endphp
                      <div class="d-flex align-items-center gap-1">
                        <span class="badge bg-dark-subtle text-dark border py-0 px-1" style="font-size:10px;">{{ $ext ?: 'FILE' }}</span>
                        <span class="small text-muted">{{ $formattedSize }}</span>
                      </div>
                    @else
                      <span class="small text-muted">— Not uploaded</span>
                      @if($canManagePptDocs) <span class="gtms-drop-hint">&middot; <i class="fa fa-hand-pointer"></i> drag &amp; drop a file here</span> @endif
                    @endif
                  </td>

                  {{-- Upload Date --}}
                  <td class="align-middle small text-muted">
                    @if($hasUploaded && $doc->created_at)
                      {{ $doc->created_at->format('d M Y') }}
                    @else
                      —
                    @endif
                  </td>

                  {{-- Actions --}}
                  <td class="text-end align-middle">
                    <div class="d-flex align-items-center justify-content-end gap-1">
                      @if($hasUploaded)
                        @php $docUrl = $doc->publicUrl(); @endphp
                        <a href="{{ $docUrl }}"
                           target="_blank"
                           class="btn-action-icon btn-view btn-doc-view"
                           data-bs-toggle="tooltip"
                           title="{{ $isDocZip ? 'Inspect / View ZIP Archive' : 'View Document in New Tab' }}"
                           data-file-url="{{ $docUrl }}"
                           data-file-name="{{ $doc->file_name ?: $doc->document_name }}"
                           data-file-size="{{ $formattedSize ?? '' }}"
                           data-doc-name="{{ $doc->document_name }}"
                           data-is-zip="{{ $isDocZip ? '1' : '0' }}">
                          <i class="bi {{ $isDocZip ? 'bi-file-earmark-zip text-warning' : 'bi-eye' }}"></i>
                        </a>

                        <a href="{{ $docUrl }}" download class="btn-action-icon btn-view" data-bs-toggle="tooltip" title="Download Document">
                          <i class="bi bi-download"></i>
                        </a>

                        @if($canManagePptDocs)
                          <label class="btn-action-icon btn-upload mb-0 cursor-pointer" data-bs-toggle="tooltip" title="Replace / Re-upload File">
                            <i class="bi bi-arrow-repeat"></i>
                            <input type="file"
                                   class="d-none ppt-show-file-input"
                                   data-ppt-id="{{ $ppt->id }}"
                                   data-folder-id="{{ $fId }}"
                                   data-doc-id="{{ $doc->id }}"
                                   data-doc-name="{{ $doc->document_name }}"
                                   data-upload-url="{{ route('ppt-department.documents.upload', [$ppt->id, $doc->id]) }}"
                                   accept="{{ $acceptExts }}">
                          </label>
                        @endif

                        @can('ppt.edit')
                          @if($doc->status === 'validated')
                            <button type="button" class="btn-action-icon btn-undo btn-ppt-doc-status"
                                    data-doc-id="{{ $doc->id }}"
                                    data-status="uploaded"
                                    data-bs-toggle="tooltip"
                                    title="Undo Validation">
                              <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                          @else
                            <button type="button" class="btn-action-icon btn-valid btn-ppt-doc-status"
                                    data-doc-id="{{ $doc->id }}"
                                    data-status="validated"
                                    data-bs-toggle="tooltip"
                                    title="Mark Valid (Stage 6.2)">
                              <i class="bi bi-check2"></i>
                            </button>
                            <button type="button" class="btn-action-icon btn-flag btn-ppt-doc-status"
                                    data-doc-id="{{ $doc->id }}"
                                    data-status="revision_required"
                                    data-bs-toggle="tooltip"
                                    title="Flag for Revision">
                              <i class="bi bi-flag"></i>
                            </button>
                          @endif
                        @else
                          @if(\App\Services\ApplicationEditAccess::workflowButton('ppt', $ppt) && \App\Services\ApplicationEditAccess::reviewable('ppt', $doc))
                            <button type="button" class="btn-action-icon btn-valid btn-ppt-doc-status" data-doc-id="{{ $doc->id }}" data-status="validated" title="Mark as Valid" aria-label="Validate document"><i class="bi bi-check2"></i></button>
                          @endif
                        @endcan

                        @if($canManagePptDocs)
                          <button type="button" class="btn-action-icon btn-remove btn-ppt-show-remove"
                                  data-doc-id="{{ $doc->id }}"
                                  data-folder-id="{{ $fId }}"
                                  data-doc-name="{{ $doc->document_name }}"
                                  data-remove-url="{{ route('ppt-department.documents.remove', [$ppt->id, $doc->id]) }}"
                                  data-bs-toggle="tooltip"
                                  title="{{ $isCustomDoc ? 'Remove Document' : 'Remove File' }}">
                            <i class="bi bi-trash3 text-danger"></i>
                          </button>
                        @endif
                      @else
                        @if($canManagePptDocs)
                          <label class="btn-action-icon btn-upload mb-0 cursor-pointer" data-bs-toggle="tooltip" title="Upload File (or Drag &amp; Drop here)">
                            <i class="bi bi-upload"></i>
                            <input type="file"
                                   class="d-none ppt-show-file-input"
                                   data-ppt-id="{{ $ppt->id }}"
                                   data-folder-id="{{ $fId }}"
                                   data-doc-id="{{ $doc->id }}"
                                   data-doc-name="{{ $doc->document_name }}"
                                   data-upload-url="{{ route('ppt-department.documents.upload', [$ppt->id, $doc->id]) }}"
                                   accept="{{ $acceptExts }}">
                          </label>
                          @if($isCustomDoc)
                            <button type="button" class="btn-action-icon btn-remove btn-ppt-show-remove"
                                    data-doc-id="{{ $doc->id }}"
                                    data-folder-id="{{ $fId }}"
                                    data-doc-name="{{ $doc->document_name }}"
                                    data-remove-url="{{ route('ppt-department.documents.remove', [$ppt->id, $doc->id]) }}"
                                    data-bs-toggle="tooltip"
                                    title="Remove Custom Document">
                              <i class="bi bi-trash3 text-danger"></i>
                            </button>
                          @endif
                        @endif
                      @endif
                    </div>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        @if($canManagePptDocs && $pptFolders->isNotEmpty())
          <div class="mt-3 p-3 rounded-3 border bg-light" id="ppt_show_add_doc_box">
            <div class="fw-bold small mb-2" style="color:#0F1E4D;">
              <i class="bi bi-plus-circle-fill me-1 text-primary"></i> Add Document
            </div>
            <div class="row g-2 align-items-center">
              <div class="col-md-3">
                <select class="form-select form-select-sm" id="ppt_show_add_folder" aria-label="Document slot folder">
                  @php $pptUsesEcSlot = $ppt->usesEnvironmentalClearanceSlot(); @endphp
                  @foreach($pptFolders as $pf)
                    @php
                      $pfLabel = ($pptUsesEcSlot && strcasecmp(trim((string) $pf->name), 'Terms of Reference') === 0)
                          ? \App\Models\PptDocument::B2_FINAL_DOC_NAME
                          : $pf->name;
                    @endphp
                    <option value="{{ $pf->id }}">{{ $pfLabel }}</option>
                  @endforeach
                </select>
              </div>
              <div class="col-md-4">
                <input type="text" class="form-control form-control-sm" id="ppt_show_add_name" maxlength="255" placeholder="Enter new document name..." aria-label="Document name">
              </div>
              <div class="col-md-3">
                <input type="file" class="form-control form-control-sm" id="ppt_show_add_file" accept="{{ $acceptExts }}" aria-label="Choose file (optional)">
              </div>
              <div class="col-md-2 d-grid">
                <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btn_ppt_show_add_doc" data-custom-url="{{ route('ppt-department.documents.custom', $ppt->id) }}">
                  <i class="bi bi-plus-lg me-1"></i> Add Document
                </button>
              </div>
            </div>
            <div class="text-danger small mt-1 d-none" id="ppt_show_add_err"></div>
          </div>
        @endif
      </div>

      {{-- CHAPTER VI: ACTIVITY TIMELINE & AUDIT TRAIL --}}
      @if(isset($activityLogs) && $activityLogs->isNotEmpty())
        <div class="card-panel">
          <div class="chapter-header">
            <div class="chapter-title-group">
              <span class="chapter-tag">Chapter VI</span>
              <div>
                <h5 class="panel-title"><i class="bi bi-clock-history text-secondary me-2"></i>Dossier Audit Trail &amp; Activity Log</h5>
                <div class="panel-sub">Chronological history of statutory transitions, updates, and user actions</div>
              </div>
            </div>
            <span class="dossier-chip">
              <i class="bi bi-activity text-secondary"></i> {{ $activityLogs->count() }} Entries
            </span>
          </div>

          <div class="timeline mt-3">
            @foreach($activityLogs as $log)
              <div class="tl-item">
                <div class="tl-title">{{ ucwords(str_replace('_', ' ', $log->action ?? 'Action')) }}</div>
                <div class="tl-desc">{{ $log->description }}</div>
                <div class="tl-meta">
                  <i class="bi bi-person me-1"></i>{{ $log->user?->name ?: 'System' }} &middot;
                  <i class="bi bi-clock me-1"></i>{{ $log->created_at ? $log->created_at->format('d M Y, h:i A') : '—' }}
                </div>
              </div>
            @endforeach
          </div>
        </div>
      @endif

    </div>
  </div>
</div>

{{-- Dynamic Update PPT Status Modal (UI/UX Pro Max Standard) --}}
<style>
  #modalUpdatePptStatus .modal-content {
    border-radius: 16px;
    border: none;
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalUpdatePptStatus .modal-header {
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalUpdatePptStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #3B82F6 50%, #8B5CF6 100%);
  }
  #modalUpdatePptStatus .status-icon-wrapper {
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
  #modalUpdatePptStatus .preset-status-btn {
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
  #modalUpdatePptStatus .preset-status-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalUpdatePptStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalUpdatePptStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalUpdatePptStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    color: #475569;
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalUpdatePptStatus .quick-note-chip:hover {
    background: #e2e8f0;
    border-color: #94a3b8;
    color: #0F1E4D;
  }
  #modalUpdatePptStatus .form-control:focus {
    border-color: #0F1E4D;
    box-shadow: 0 0 0 3px rgba(15, 30, 77, 0.12);
  }
  #modalUpdatePptStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalUpdatePptStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }
</style>

<div class="modal fade" id="modalUpdatePptStatus" tabindex="-1" aria-labelledby="modalUpdatePptStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formPptShowUpdateStatus" action="{{ route('ppt-department.status', $ppt->id) }}">
        @csrf
        
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-person-chalkboard"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalUpdatePptStatusLabel" style="color:#0F1E4D; font-size:1.15rem;">
                Update PPT Application Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background:#f1f5f9; color:#0F1E4D; border:1px solid #e2e8f0; font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i>{{ $ppt->application_no }}
                </span>
                <span class="text-dark small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem;">
                  <i class="fa fa-building me-1 opacity-50"></i>{{ $ppt->customer?->company_name ?: ($ppt->customer?->customer_name ?: 'Applicant') }}
                </span>
              </div>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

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
              <span id="ppt_show_live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                {{ ucwords(str_replace('_', ' ', $ppt->status ?? 'Draft')) }}
              </span>
              <span class="text-dark small ms-auto" id="ppt_show_live_status_category_hint" style="font-size:0.72rem;">Current Status</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="ppt_show_status_input" class="form-label fw-bold small text-dark mb-0">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0 text-muted" style="border-color:#cbd5e1;">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="ppt_show_status_input" class="form-control border-start-0 ps-1"
                     list="ppt_show_status_suggestions" value="{{ $ppt->status }}" placeholder="e.g. presented, agenda_scheduled, call not picked..."
                     required autocomplete="off" style="border-color:#cbd5e1; font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 bg-white text-muted" type="button" id="ppt_show_btn_clear_status" title="Clear input" style="border-color:#cbd5e1;">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="ppt_show_status_suggestions">
              <option value="draft">Draft</option>
              <option value="agenda_scheduled">Agenda Scheduled</option>
              <option value="presented">Presented</option>
              <option value="approved">Approved</option>
              <option value="rejected">Rejected</option>
              <option value="call not picked">Call Not Picked</option>
              <option value="client not responding">Client Not Responding</option>
              <option value="presentation review pending">Presentation Review Pending</option>
              <option value="rescheduled">Rescheduled</option>
              <option value="payment pending">Payment Pending</option>
              <option value="archived">Archived</option>
            </datalist>
          </div>

          {{-- Categorized Preset Pills --}}
          <div class="mb-3">
            <div class="mb-2">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-diagram-project me-1 text-primary"></i>Standard Workflow Stages
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="ppt_show_group_workflow_presets">
                <button type="button" class="preset-status-btn" data-value="draft">
                  <i class="fa fa-file-pen text-secondary"></i>Draft
                </button>
                <button type="button" class="preset-status-btn" data-value="agenda_scheduled">
                  <i class="fa fa-calendar-check text-info"></i>Agenda Scheduled
                </button>
                <button type="button" class="preset-status-btn" data-value="presented">
                  <i class="fa fa-person-chalkboard text-primary"></i>Presented
                </button>
                <button type="button" class="preset-status-btn" data-value="approved">
                  <i class="fa fa-circle-check text-success"></i>Approved
                </button>
                <button type="button" class="preset-status-btn" data-value="rejected">
                  <i class="fa fa-circle-xmark text-danger"></i>Rejected
                </button>
                <button type="button" class="preset-status-btn" data-value="archived">
                  <i class="fa fa-box-archive text-muted"></i>Archived
                </button>
              </div>
            </div>

            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups & Delays
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="ppt_show_group_operational_presets">
                <button type="button" class="preset-status-btn" data-value="call not picked">
                  <i class="fa fa-phone-slash text-danger"></i>Call Not Picked
                </button>
                <button type="button" class="preset-status-btn" data-value="client not responding">
                  <i class="fa fa-user-clock text-warning"></i>Client Not Responding
                </button>
                <button type="button" class="preset-status-btn" data-value="presentation review pending">
                  <i class="fa fa-magnifying-glass-chart text-info"></i>Review Pending
                </button>
                <button type="button" class="preset-status-btn" data-value="rescheduled">
                  <i class="fa fa-arrows-rotate text-warning"></i>Rescheduled
                </button>
                <button type="button" class="preset-status-btn" data-value="payment pending">
                  <i class="fa fa-receipt text-secondary"></i>Payment Pending
                </button>
              </div>
            </div>
          </div>

          {{-- Follow-up Remarks & Call Log --}}
          <div class="mb-2">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="ppt_show_status_notes" class="form-label fw-bold small text-dark mb-0">
                Status Remarks &amp; Follow-up Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="text-dark small" id="ppt_show_notes_counter" style="font-size:0.72rem;">{{ strlen($ppt->status_notes ?? '') }} / 1000</span>
            </div>
            <textarea name="status_notes" id="ppt_show_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter follow-up remarks, meeting outcomes, presentation revisions, client call details..."
                      style="border-color:#cbd5e1; font-size:0.86rem; line-height:1.5;">{{ $ppt->status_notes }}</textarea>

            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="text-dark small me-1" style="font-size:0.7rem;"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Called applicant; line was busy. Follow-up scheduled.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="SEAC committee requested presentation slide revisions.">+ Slide Revisions</button>
              <button type="button" class="quick-note-chip" data-text="Presentation meeting rescheduled to next agenda cycle.">+ Meeting Rescheduled</button>
              <button type="button" class="quick-note-chip" data-text="Client confirmed presentation attendance and draft slides.">+ Slides Confirmed</button>
            </div>
          </div>
        </div>

        <div class="modal-footer border-0 pt-0 pb-4 px-4 bg-transparent d-flex justify-content-between align-items-center">
          <div class="text-dark small" style="font-size:0.72rem;">
            <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Ctrl</kbd> + <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Enter</kbd> to save
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" style="font-weight:500; font-size:0.85rem;">Cancel</button>
            <button type="submit" class="btn btn-save-status shadow-sm" id="ppt_show_btn_submit_status">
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
  const toast = (icon, text) => { if (window.GTMS && GTMS.toast) GTMS.toast(icon, text); };

  // Initialize tooltips
  if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
      try { new bootstrap.Tooltip(el); } catch (e) {}
    });
  }

  // 1-Click Copy Interaction on any .btn-copy-val
  document.querySelectorAll('.btn-copy-val').forEach(btn => {
    btn.addEventListener('click', async function(e) {
      e.preventDefault();
      const text = this.dataset.copyText;
      const label = this.dataset.copyLabel || 'Text';
      if (!text) { toast('info', 'Nothing to copy'); return; }

      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(text);
        } else {
          const ta = document.createElement('textarea');
          ta.value = text;
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.focus();
          ta.select();
          document.execCommand('copy');
          document.body.removeChild(ta);
        }
        this.classList.add('copied');
        const origHtml = this.innerHTML;
        this.innerHTML = '<i class="bi bi-check-lg text-success"></i>';
        toast('success', label + ' copied to clipboard!');
        setTimeout(() => {
          this.innerHTML = origHtml;
          this.classList.remove('copied');
        }, 1500);
      } catch (err) {
        toast('danger', 'Failed to copy');
      }
    });
  });

  // Password reveal toggle
  document.querySelectorAll('.btn-toggle-cred').forEach(btn => {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      const target = this.dataset.target;
      const masked = document.getElementById(target + '_pass_masked');
      const plain = document.getElementById(target + '_pass_plain');
      if (!masked || !plain) return;

      const isHidden = plain.classList.contains('d-none');
      if (isHidden) {
        masked.classList.add('d-none');
        plain.classList.remove('d-none');
        this.innerHTML = '<i class="fa fa-eye-slash"></i>';
      } else {
        plain.classList.add('d-none');
        masked.classList.remove('d-none');
        this.innerHTML = '<i class="fa fa-eye"></i>';
      }
    });
  });

  // Copy Complete Executive Summary
  const btnCopySummary = document.getElementById('btn_copy_dossier_summary');
  if (btnCopySummary) {
    btnCopySummary.addEventListener('click', async function() {
      const summaryText = [
        "==================================================",
        "GTMS STATUTORY PRESENTATION DOSSIER SUMMARY",
        "==================================================",
        "Application No    : {{ $ppt->application_no }}",
        "Common ID         : {{ $commonId }}",
        "Current Status    : {{ ucwords(str_replace('_', ' ', $ppt->status ?? 'Draft')) }}",
        "Client / Firm     : {{ $ppt->customer?->company_name ?: ($ppt->customer?->customer_name ?: 'N/A') }}",
        "Customer Unique ID: {{ $ppt->customer?->mimas_no ?: 'N/A' }}",
        "Project Name      : {{ $ppt->project_name ?: 'SEAC / SEIAA Presentation Dossier' }}",
        "District          : {{ $ppt->district?->name ?? 'N/A' }}",
        "Mineral           : {{ $mineralDisplay }}",
        "Stage             : {{ $stageTitle }}",
        "Documents Uploaded: {{ $uploadedCount }} / {{ $totalFolders }}",
        "Billing / Fee     : {{ $isFree ? 'Free / Waived (' . ($ppt->waiver_reason ?: 'Complimentary') . ')' : '₹' . inr($ppt->product_value) . ' (Paid: ₹' . inr($ppt->paid_amount) . ', Due: ₹' . inr($ppt->pending_amount) . ')' }}",
        "Team Lead / Handler: {{ $ppt->handlers->first()?->name ?? 'None' }}",
        "=================================================="
      ].join("\n");

      try {
        if (navigator.clipboard && window.isSecureContext) {
          await navigator.clipboard.writeText(summaryText);
        } else {
          const ta = document.createElement('textarea');
          ta.value = summaryText;
          ta.style.position = 'fixed';
          ta.style.opacity = '0';
          document.body.appendChild(ta);
          ta.focus();
          ta.select();
          document.execCommand('copy');
          document.body.removeChild(ta);
        }
        toast('success', 'Complete Dossier Summary copied to clipboard!');
      } catch (err) {
        toast('danger', 'Failed to copy summary');
      }
    });
  }

  // Document Filtering by Status (All / Uploaded / Pending)
  const filterBtns = document.querySelectorAll('.doc-filter-btn');
  const searchInput = document.getElementById('ppt_doc_search');
  const docRows = document.querySelectorAll('#ppt_docs_tbody .doc-row-item');

  function filterDocs() {
    const activeFilter = document.querySelector('.doc-filter-btn.active')?.dataset.filter || 'all';
    const query = (searchInput?.value || '').toLowerCase().trim();

    docRows.forEach(row => {
      const rowStatus = row.dataset.status;
      const rowName = (row.querySelector('.doc-name-text')?.textContent || '').toLowerCase();

      let matchesFilter = true;
      if (activeFilter === 'uploaded' && rowStatus !== 'uploaded') matchesFilter = false;
      if (activeFilter === 'pending' && rowStatus !== 'pending') matchesFilter = false;

      let matchesSearch = true;
      if (query && !rowName.includes(query)) matchesSearch = false;

      row.style.display = (matchesFilter && matchesSearch) ? '' : 'none';
    });
  }

  filterBtns.forEach(btn => {
    btn.addEventListener('click', function() {
      filterBtns.forEach(b => b.classList.remove('active'));
      this.classList.add('active');
      filterDocs();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', filterDocs);
  }

  // Upload file helper function
  function uploadPptShowFile(fileInputOrRow, file) {
    if (!file) return;

    let folderId = null;
    let pptId = '{{ $ppt->id }}';
    let docId = null;
    let docName = null;
    let row = null;
    let labelOrBtn = null;
    let uploadUrl = null;

    if (fileInputOrRow.tagName === 'INPUT') {
      const input = fileInputOrRow;
      folderId = input.dataset.folderId;
      pptId = input.dataset.pptId || pptId;
      docId = input.dataset.docId || null;
      docName = input.dataset.docName || ('Folder ' + folderId);
      uploadUrl = input.dataset.uploadUrl || null;
      row = input.closest('.ppt-show-folder-row');
      labelOrBtn = input.closest('label');
    } else {
      row = fileInputOrRow;
      folderId = row.dataset.folderId;
      pptId = row.dataset.pptId || pptId;
      docId = row.dataset.docId || null;
      docName = row.dataset.docName || ('Folder ' + folderId);
      uploadUrl = row.dataset.uploadUrl || null;
      labelOrBtn = row.querySelector('.btn-upload');
    }
    if (!uploadUrl && row?.dataset.uploadUrl) {
      uploadUrl = row.dataset.uploadUrl;
    }

    const formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('ppt_id', pptId);
    formData.append('application_id', pptId);
    formData.append('folder_id', folderId);
    formData.append('field_id', folderId);
    if (docId) formData.append('doc_id', docId);
    formData.append('doc_name', docName);
    formData.append('file', file);

    const origHtml = labelOrBtn ? labelOrBtn.innerHTML : '';
    if (labelOrBtn) {
      labelOrBtn.style.pointerEvents = 'none';
      labelOrBtn.innerHTML = '<i class="spinner-border spinner-border-sm text-primary"></i>';
    }

    toast('info', 'Uploading ' + file.name + '...');

    fetch(uploadUrl || '{{ route("ppt-department.upload") }}', {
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
        toast('success', (res.message || 'File uploaded successfully!'));
        setTimeout(() => window.location.reload(), 600);
      } else {
        GTMS.alert((res.errors && Object.values(res.errors)[0]?.[0]) || res.message || 'File upload failed');
        if (labelOrBtn) {
          labelOrBtn.style.pointerEvents = '';
          labelOrBtn.innerHTML = origHtml;
        }
      }
    })
    .catch(err => {
      console.error(err);
      GTMS.alert('Network error while uploading file.');
      if (labelOrBtn) {
        labelOrBtn.style.pointerEvents = '';
        labelOrBtn.innerHTML = origHtml;
      }
    });
  }

  // Handle native file input change directly
  document.addEventListener('change', function(e) {
    if (e.target.classList.contains('ppt-show-file-input')) {
      const input = e.target;
      if (input.files && input.files[0]) {
        uploadPptShowFile(input, input.files[0]);
      }
    }
    if (e.target.classList.contains('ppt-show-req-select')) {
      const sel = e.target;
      const prev = sel.dataset.prev || 'optional';
      const reqVal = sel.value;
      sel.disabled = true;
      const fd = new FormData();
      fd.append('_token', '{{ csrf_token() }}');
      fd.append('requirement', reqVal);
      fetch(sel.dataset.url, {
        method: 'POST',
        body: fd,
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(r => r.json())
      .then(res => {
        if (res.status === 1 || res.success) {
          toast('success', res.message || 'Requirement updated');
          setTimeout(() => window.location.reload(), 350);
        } else {
          sel.value = prev;
          sel.disabled = false;
          GTMS.alert(res.message || 'Failed to update requirement');
        }
      })
      .catch(() => {
        sel.value = prev;
        sel.disabled = false;
        GTMS.alert('Network error while updating requirement.');
      });
    }
  });

  // Add Document button handler
  const btnAddPptDoc = document.getElementById('btn_ppt_show_add_doc');
  if (btnAddPptDoc) {
    const addFolderEl = document.getElementById('ppt_show_add_folder');
    const addNameEl = document.getElementById('ppt_show_add_name');
    const addFileEl = document.getElementById('ppt_show_add_file');
    const addErrEl = document.getElementById('ppt_show_add_err');

    const submitAddDoc = async () => {
      addErrEl.classList.add('d-none');
      addNameEl.classList.remove('is-invalid');
      const name = (addNameEl.value || '').trim();
      if (name.length < 2) {
        addErrEl.textContent = 'Enter a document name (at least 2 characters).';
        addErrEl.classList.remove('d-none');
        addNameEl.classList.add('is-invalid');
        addNameEl.focus();
        return;
      }
      btnAddPptDoc.disabled = true;
      const origBtnHtml = btnAddPptDoc.innerHTML;
      btnAddPptDoc.innerHTML = '<i class="spinner-border spinner-border-sm me-1"></i> Adding...';
      try {
        const fd = new FormData();
        fd.append('_token', '{{ csrf_token() }}');
        fd.append('folder_id', addFolderEl.value);
        fd.append('document_name', name);
        const r = await fetch(btnAddPptDoc.dataset.customUrl, {
          method: 'POST',
          body: fd,
          headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        });
        const res = await r.json().catch(() => ({}));
        if (!r.ok || !res.status) {
          throw new Error((res.errors && Object.values(res.errors)[0]?.[0]) || res.message || 'Could not add document.');
        }
        const pickedFile = addFileEl.files && addFileEl.files[0];
        if (pickedFile && res.doc_id) {
          const upFd = new FormData();
          upFd.append('_token', '{{ csrf_token() }}');
          upFd.append('file', pickedFile);
          const upRes = await fetch('/ppt-department/{{ $ppt->id }}/documents/' + res.doc_id + '/upload', {
            method: 'POST',
            body: upFd,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
          });
          const upJson = await upRes.json().catch(() => ({}));
          if (!upRes.ok || !upJson.status) {
            throw new Error((upJson.errors && Object.values(upJson.errors)[0]?.[0]) || upJson.message || 'Document added, but file upload failed.');
          }
        }
        toast('success', res.message || 'Document added.');
        setTimeout(() => window.location.reload(), 400);
      } catch (err) {
        addErrEl.textContent = err.message || 'Failed to add document.';
        addErrEl.classList.remove('d-none');
        btnAddPptDoc.disabled = false;
        btnAddPptDoc.innerHTML = origBtnHtml;
      }
    };

    btnAddPptDoc.addEventListener('click', submitAddDoc);
    addNameEl?.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        submitAddDoc();
      }
    });
  }

  // Drag and Drop support on rows
  document.querySelectorAll('.ppt-show-folder-row').forEach(row => {
    row.addEventListener('dragover', function(e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.add('row-dragover');
    });
    row.addEventListener('dragleave', function(e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.remove('row-dragover');
    });
    row.addEventListener('drop', function(e) {
      e.preventDefault();
      e.stopPropagation();
      this.classList.remove('row-dragover');
      if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
        uploadPptShowFile(this, e.dataTransfer.files[0]);
      }
    });
  });

  // Remove file handler
  document.addEventListener('click', async function(e) {
    const btn = e.target.closest('.btn-ppt-show-remove');
    if (btn) {
      const docId = btn.dataset.docId;
      const folderId = btn.dataset.folderId;
      const docName = btn.dataset.docName || 'this file';
      const removeUrl = btn.dataset.removeUrl || '{{ route("ppt-department.remove") }}';
      if (!await GTMS.confirm(`Are you sure you want to remove "${docName}"?`)) return;

      btn.disabled = true;
      btn.innerHTML = '<i class="spinner-border spinner-border-sm text-danger"></i>';

      const formData = new FormData();
      formData.append('_token', '{{ csrf_token() }}');
      formData.append('ppt_id', '{{ $ppt->id }}');
      formData.append('doc_id', docId);
      formData.append('folder_key', folderId);

      fetch(removeUrl, {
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
          toast('success', res.message || 'Document removed successfully');
          setTimeout(() => window.location.reload(), 500);
        } else {
          GTMS.alert(res.message || 'Failed to remove file');
          btn.disabled = false;
          btn.innerHTML = '<i class="bi bi-trash3 text-danger"></i>';
        }
      })
      .catch(err => {
        console.error(err);
        GTMS.alert('Network error while removing file');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-trash3 text-danger"></i>';
      });
    }
  });

  // Individual Document Status Action Handler (Mark Valid / Flag / Undo)
  document.addEventListener('click', async function(e) {
    const btn = e.target.closest('.btn-ppt-doc-status');
    if (!btn) return;
    const docId = btn.dataset.docId;
    const newStatus = btn.dataset.status;
    if (!docId || !newStatus) return;

    let note = '';
    if (newStatus === 'revision_required') {
      const inputReason = await GTMS.prompt('Please enter the reason for revision requirement / scrutiny note:');
      if (inputReason === null) {
        return;
      }
      note = inputReason.trim();
    }

    btn.disabled = true;
    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="spinner-border spinner-border-sm"></i>';

    const formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('status', newStatus);
    if (note) {
      formData.append('note', note);
      formData.append('review_note', note);
    }

    fetch('/ppt-department/documents/' + docId + '/status', {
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
        toast('success', res.message || 'Document status updated');
        setTimeout(() => window.location.reload(), 350);
      } else {
        GTMS.alert(res.message || 'Failed to update document status');
        btn.disabled = false;
        btn.innerHTML = origHtml;
      }
    })
    .catch(err => {
      console.error(err);
      GTMS.alert('Network error while updating document status');
      btn.disabled = false;
      btn.innerHTML = origHtml;
    });
  });

  // Status modal handlers
  const modalPptShowStatus = document.getElementById('modalUpdatePptStatus');
  const formPptShowStatus = document.getElementById('formPptShowUpdateStatus');
  const inputStatus = document.getElementById('ppt_show_status_input');
  const textareaNotes = document.getElementById('ppt_show_status_notes');
  const liveBadge = document.getElementById('ppt_show_live_status_badge');
  const liveCategoryHint = document.getElementById('ppt_show_live_status_category_hint');
  const notesCounter = document.getElementById('ppt_show_notes_counter');
  const btnClear = document.getElementById('ppt_show_btn_clear_status');
  const btnSubmit = document.getElementById('ppt_show_btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalUpdatePptStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalUpdatePptStatus .quick-note-chip');

  function renderPptShowLiveStatus(rawStatus) {
    if (!liveBadge) return;
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Draft';
    
    liveBadge.textContent = formatted;

    if (['approved', 'completed', 'active'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: Approved';
    } 
    else if (['agenda_scheduled', 'presented'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: Active Stage';
    } 
    else if (['rejected', 'call not picked', 'client not responding'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Alert: Action Required';
    } 
    else if (['presentation review pending', 'rescheduled', 'payment pending'].includes(s)) {
      liveBadge.style.background = '#fef3c7';
      liveBadge.style.color = '#92400e';
      liveBadge.style.border = '1px solid #fcd34d';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Action: Pending Step';
    } 
    else if (['draft', 'archived'].includes(s)) {
      liveBadge.style.background = '#f1f5f9';
      liveBadge.style.color = '#475569';
      liveBadge.style.border = '1px solid #cbd5e1';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: Standard';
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

  function updatePptShowNotesCounter() {
    if (textareaNotes && notesCounter) {
      notesCounter.textContent = textareaNotes.value.length + ' / 1000';
    }
  }

  if (inputStatus) {
    renderPptShowLiveStatus(inputStatus.value);
    inputStatus.addEventListener('input', function() {
      renderPptShowLiveStatus(this.value);
    });
  }

  if (modalPptShowStatus) {
    modalPptShowStatus.addEventListener('shown.bs.modal', function() {
      if (inputStatus) inputStatus.focus();
    });
  }

  if (btnClear && inputStatus) {
    btnClear.addEventListener('click', function() {
      inputStatus.value = '';
      inputStatus.focus();
      renderPptShowLiveStatus('');
    });
  }

  presetButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      if (inputStatus) {
        inputStatus.value = this.dataset.value;
        renderPptShowLiveStatus(this.dataset.value);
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
        updatePptShowNotesCounter();
        textareaNotes.focus();
      }
    });
  });

  if (textareaNotes) {
    textareaNotes.addEventListener('input', updatePptShowNotesCounter);
  }

  if (formPptShowStatus) {
    formPptShowStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        if (btnSubmit) btnSubmit.click();
      }
    });
  }
});
</script>
@endsection
