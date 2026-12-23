@extends('layouts.app')
@section('title', $project->project_code . ' — Environment Clearance')
@section('main_content')
<link href="{{ asset('css/style1.css') }}" rel="stylesheet">

<style>
.admin-tab {
  cursor: pointer;
  transition: all 0.2s ease;
}
.admin-tab:hover {
  transform: translateY(-1px);
}
.table-action-group {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  white-space: nowrap;
}
.btn-action-icon {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 0.88rem;
  transition: all 0.2s ease;
  border: 1px solid transparent;
  text-decoration: none;
  cursor: pointer;
  padding: 0;
}
.btn-action-icon:hover {
  transform: translateY(-1px);
}
.btn-action-icon.d-none, .table-action-group .d-none, .d-none {
  display: none !important;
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

/* TABLE ALIGNMENT & STRUCTURAL INTEGRITY */
.table-admin {
  width: 100% !important;
  border-collapse: collapse !important;
  table-layout: auto !important;
}
.table-admin thead tr,
.table-admin tbody tr {
  display: table-row !important;
}
.table-admin thead th,
.table-admin tbody td {
  display: table-cell !important;
  vertical-align: middle !important;
}
.table-admin thead th {
  background: #f8fafc !important;
  color: #475569 !important;
  font-size: 0.72rem !important;
  font-weight: 700 !important;
  text-transform: uppercase !important;
  letter-spacing: 0.04em !important;
  padding: 0.85rem 1rem !important;
  border-bottom: 2px solid #e2e8f0 !important;
  white-space: nowrap;
}
.table-admin tbody td {
  padding: 0.85rem 1rem !important;
  font-size: 0.84rem !important;
  border-bottom: 1px solid #f1f5f9 !important;
}
.table-admin tbody tr:hover td {
  background-color: #f8fafc !important;
}

/* Dark mode overrides for table-admin */
body[data-theme-version="dark"] .table-admin thead th {
  background: #1e222d !important;
  color: #94a3b8 !important;
  border-bottom-color: #334155 !important;
}
body[data-theme-version="dark"] .table-admin tbody td {
  border-bottom-color: #262b36 !important;
  color: #cbd5e1 !important;
}
body[data-theme-version="dark"] .table-admin tbody tr:hover td {
  background-color: #212631 !important;
}
body[data-theme-version="dark"] .table-admin .doc-name {
  color: #f1f5f9 !important;
}

/* DOSSIER BOOK DESIGN SYSTEM (UI/UX PRO MAX STANDARD) */
.card-panel {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
  padding: 1.5rem;
  margin-bottom: 1.5rem;
  transition: all 0.2s ease;
}
.card-panel:hover {
  box-shadow: 0 8px 24px -4px rgba(15, 23, 42, 0.08);
}
.chapter-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 1.25rem;
  padding-bottom: 0.85rem;
  border-bottom: 1px solid #f1f5f9;
  flex-wrap: wrap;
  gap: 0.75rem;
}
.chapter-title-group {
  display: flex;
  align-items: center;
  gap: 0.85rem;
}
.chapter-tag {
  background: #0F1E4D;
  color: #ffffff;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 0.25rem 0.65rem;
  border-radius: 6px;
}
.panel-title {
  font-size: 1.08rem;
  font-weight: 700;
  color: #0F1E4D;
  margin-bottom: 0.15rem;
  font-family: 'Sora', sans-serif;
}
.panel-sub {
  font-size: 0.78rem;
  color: #64748b;
}
.dossier-chip {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  background: #f8fafc;
  border: 1px solid #cbd5e1;
  color: #334155;
  font-size: 0.78rem;
  font-weight: 600;
  padding: 0.3rem 0.75rem;
  border-radius: 999px;
}
.data-cell {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 10px;
  padding: 0.85rem 1rem;
  height: 100%;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}
.data-cell-label {
  font-size: 0.72rem;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #64748b;
  margin-bottom: 0.35rem;
}
.data-cell-value {
  font-size: 0.95rem;
  font-weight: 700;
  color: #0F1E4D;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 0.5rem;
  word-break: break-word;
}
.data-cell-sub {
  font-size: 0.72rem;
  color: #94a3b8;
  margin-top: 0.35rem;
}
.btn-copy-chip {
  background: none;
  border: none;
  color: #94a3b8;
  padding: 0;
  cursor: pointer;
  font-size: 0.82rem;
  transition: color 0.15s ease;
}
.btn-copy-chip:hover {
  color: #0F1E4D;
}

@media screen {
  :is(.env-dossier-page, .env-dossier-modal, .gtms-gate-swal-compact) {
    --env-dossier-inset: clamp(.85rem, 2vw, 1.35rem);
    --env-dossier-gap: clamp(.65rem, 1.5vw, 1.1rem);
    --env-dossier-surface: #fff;
    --env-dossier-subtle: #f8fafc;
    --env-dossier-border: #e2e8f0;
    --env-dossier-text: #0f172a;
    --env-dossier-muted: #526278;
    --env-dossier-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
    --env-dossier-mint: #def5ee;
    --env-dossier-mint-ink: #0f6656;
    --env-dossier-lavender: #eae5ff;
    --env-dossier-lavender-ink: #4930a3;
    --env-dossier-focus: #7862cd;
    --env-dossier-hover: #f5f2ff;
  }
  body[data-theme-version="dark"] :is(.env-dossier-page, .env-dossier-modal, .gtms-gate-swal-compact) {
    --env-dossier-surface: #1a1d27;
    --env-dossier-subtle: #222634;
    --env-dossier-border: #34394b;
    --env-dossier-text: #f1f5f9;
    --env-dossier-muted: #a5b4cb;
    --env-dossier-mint: #20443c;
    --env-dossier-mint-ink: #99f6e4;
    --env-dossier-lavender: #392d55;
    --env-dossier-lavender-ink: #ddd6fe;
    --env-dossier-focus: #b7a6ff;
    --env-dossier-hover: #2b263b;
  }
  .env-dossier-page > .container-fluid { padding-inline: var(--env-dossier-inset); }
  .env-dossier-page .row.g-3 { --bs-gutter-x: var(--env-dossier-gap); --bs-gutter-y: var(--env-dossier-gap); }
  .env-dossier-page .row > * { min-width: 0; }
  .env-dossier-page :is(.page-titles, .env-dossier-summary, .card > .card-header, .admin-panel .panel-head, .gt-prev .gt-prev-head) {
    background: var(--env-dossier-wash), var(--env-dossier-surface) !important;
    border-color: var(--env-dossier-border) !important;
  }
  .env-dossier-page :is(.card-panel, .card > .card-header, .card > .card-body, .admin-panel .panel-head) {
    padding: var(--env-dossier-inset) !important;
  }
  .env-dossier-page :is(.card-panel, .admin-panel, .data-cell) {
    background: var(--env-dossier-surface);
    border-color: var(--env-dossier-border);
  }
  .env-dossier-page :is(.chapter-header, .admin-panel .panel-head) { gap: var(--env-dossier-gap); flex-wrap: wrap; }
  .env-dossier-page :is(.chapter-title-group, .env-summary-actions, .env-folder-actions) { flex-wrap: wrap; }
  .env-dossier-page :is(.panel-title, .data-cell-value, .env-project-code) { color: var(--env-dossier-text) !important; }
  .env-dossier-page :is(.panel-sub, .data-cell-label, .data-cell-sub) { color: var(--env-dossier-muted); }
  .env-dossier-page .chapter-tag {
    background: var(--env-dossier-lavender) !important;
    color: var(--env-dossier-lavender-ink);
  }
  .env-dossier-page .data-cell { padding: .75rem .9rem; background: var(--env-dossier-subtle); }
  .env-dossier-page .data-cell:hover { border-color: var(--env-dossier-focus); }
  .env-dossier-page .admin-tabs { gap: .55rem; }
  .env-dossier-page .admin-tab { background: var(--env-dossier-surface); color: var(--env-dossier-muted); border-color: var(--env-dossier-border); }
  .env-dossier-page .admin-tab.active {
    background: var(--env-dossier-lavender);
    color: var(--env-dossier-lavender-ink);
    border-color: var(--env-dossier-focus);
  }
  .env-dossier-page .admin-tab.active .cnt { color: var(--env-dossier-lavender-ink); }
  .env-dossier-page .table-admin thead th {
    background: var(--env-dossier-lavender) !important;
    color: var(--env-dossier-lavender-ink) !important;
    border-bottom-color: var(--env-dossier-border) !important;
  }
  .env-dossier-page .table-admin :is(th, td) { padding: .72rem clamp(.55rem, 1.2vw, .95rem) !important; }
  .env-dossier-page .table-admin tbody tr:hover:not(.row-dragover) td { background-color: var(--env-dossier-hover) !important; }
  .env-dossier-page .env-project-switcher { max-width: 100%; }
  .env-dossier-page .env-project-switcher select { min-width: 0; max-width: 100%; }
  .env-dossier-modal .modal-content { background: var(--env-dossier-surface) !important; color: var(--env-dossier-text); }
  .env-dossier-modal :is(.modal-header, .modal-footer) {
    background: var(--env-dossier-wash), var(--env-dossier-surface) !important;
    border-color: var(--env-dossier-border) !important;
    padding: var(--env-dossier-inset) !important;
    gap: var(--env-dossier-gap);
  }
  .env-dossier-modal .modal-title { color: var(--env-dossier-text) !important; }
  .env-dossier-modal .modal-body { padding: var(--env-dossier-inset) !important; }
  .env-dossier-modal .modal-footer > *, .env-dossier-modal .modal-header .btn-close { margin: 0; }
  .env-dossier-modal .modal-header .btn-close { flex-shrink: 0; }
  body[data-theme-version="dark"] .env-dossier-modal .btn-close { filter: invert(1); }
  #modalDocPreview .modal-header { flex-wrap: wrap; }
  #modalDocPreview #modalDocPreviewBody { padding: 0 !important; min-height: min(550px, 58vh); background: var(--env-dossier-subtle) !important; }
  #modalUpdateStatus.env-dossier-modal .status-icon-wrapper { background: var(--env-dossier-mint); color: var(--env-dossier-mint-ink); }
  #modalUpdateStatus.env-dossier-modal .preset-status-btn.active-preset { background: var(--env-dossier-lavender) !important; color: var(--env-dossier-lavender-ink) !important; border-color: var(--env-dossier-focus) !important; }
  #modalUpdateStatus.env-dossier-modal .preset-status-btn.active-preset i { color: var(--env-dossier-lavender-ink) !important; }
  body .swal2-popup.gtms-gate-swal-compact { background: var(--env-dossier-wash), var(--env-dossier-surface) !important; color: var(--env-dossier-text) !important; }
  :is(.env-dossier-page, .env-dossier-modal, .gtms-gate-swal-compact) :is(a, button, input, select, textarea):focus-visible {
    outline: 2px solid var(--env-dossier-focus);
    outline-offset: 2px;
  }
}

@media screen and (prefers-reduced-motion: no-preference) {
  .env-dossier-page :is(.card-panel, .data-cell, .card, .admin-tab),
  .env-dossier-modal .btn-close,
  :is(.env-dossier-page, .env-dossier-modal, .gtms-gate-swal-compact) :is(button, .btn, .btn-action-icon):not(.btn-close) { position: relative; }
  .env-dossier-page :is(.card-panel, .data-cell, .card, .admin-tab)::after,
  :is(.env-dossier-page, .env-dossier-modal, .gtms-gate-swal-compact) :is(button, .btn, .btn-action-icon):not(:disabled, .disabled, [aria-disabled="true"])::before {
    content: "";
    position: absolute;
    inset: 0;
    border-radius: inherit;
    pointer-events: none;
    background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
    opacity: .4;
  }
  .env-dossier-page :is(.card-panel, .card)::after { opacity: .18; }
  .env-dossier-page :is(.card-panel, .data-cell, .card, .admin-tab):hover::after,
  :is(.env-dossier-page, .env-dossier-modal, .gtms-gate-swal-compact) :is(button, .btn, .btn-action-icon):is(:hover, :focus-visible)::before {
    background-position: var(--hover-light-end);
    animation: hover-light-enter var(--hover-light-motion);
  }
}
</style>

<div class="content-body default-height env-dossier-page">
  <div class="container-fluid">
    {{-- Earlier pipeline stages: read-only view / download --}}
    @include('partials.previous_stage_documents', ['record' => $project, 'open' => true])


    {{-- Breadcrumb & Project Switcher --}}
    <div class="row page-titles align-items-center mb-3">
      <div class="col-md-6">
        <ol class="breadcrumb mb-0">
          <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
          <li class="breadcrumb-item"><a href="{{ route('eviron.index') }}">Environment Clearance</a></li>
          <li class="breadcrumb-item active"><a href="javascript:void(0)">{{ $project->project_code }}</a></li>
        </ol>
      </div>
      <div class="col-md-6 text-end">
        @if($allProjects->isNotEmpty())
        <div class="d-inline-flex flex-wrap align-items-center gap-2 env-project-switcher">
          <label class="small text-muted mb-0">Switch Project:</label>
          <select class="form-select form-select-sm w-auto" onchange="if(this.value) window.location.href='{{ route('eviron.index') }}/' + this.value;">
            @foreach($allProjects as $p)
              <option value="{{ $p->id }}" {{ $project->id === $p->id ? 'selected' : '' }}>
                {{ $p->project_code }} — {{ Str::limit($p->project_name, 25) }} ({{ $p->category_badge }})
              </option>
            @endforeach
          </select>
        </div>
        @endif
      </div>
    </div>

    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show py-2 mb-3" role="alert">
        <i class="fa fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif
    @if(session('info'))
      <div class="alert alert-info alert-dismissible fade show py-2 mb-3" role="alert">
        <i class="fa fa-info-circle me-2"></i>{{ session('info') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif
    @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show py-2 mb-3" role="alert">
        <i class="fa fa-circle-exclamation me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    @endif
    @if($project->revision_ppt_id)
      @include('partials.revision-panel', [
        'rpRecord' => $project,
        'rpModule' => 'environment',
        'rpHint'   => 'Edit the details or documents, then pass 6.2 Validate, 6.3 Approve and 6.4 Generate Reports again. After that choose Move to PPT.',
        'rpEditModal' => 'modalEditEnvDetails',
      ])
    @endif

    {{-- ================= PROJECT SUMMARY CARD ================= --}}
    <div class="card mb-4 border shadow-sm env-dossier-summary" style="border-radius:14px;">
      <div class="card-body p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
              <h4 class="mb-0 fw-bold env-project-code" style="font-family:'Sora',sans-serif;">
                {{ $project->project_code }}
              </h4>
              <span class="badge" style="background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;font-size:.82rem;">
                Category: {{ $project->category_badge }}
              </span>
              @php
                $st = strtolower(trim($project->status));
                $stStyle = match(true) {
                  in_array($st, ['approved', 'completed']) => 'background:#ecfdf5; color:#15803d; border:1px solid #86efac;',
                  in_array($st, ['validation', 'reported']) => 'background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;',
                  in_array($st, ['call not picked', 'client not responding', 'rejected']) => 'background:#fef2f2; color:#b91c1c; border:1px solid #fecaca;',
                  in_array($st, ['draft']) => 'background:#f8fafc; color:#64748b; border:1px solid #cbd5e1;',
                  in_array($st, ['archived']) => 'background:#f5f3ff; color:#7c3aed; border:1px solid #ddd6fe;',
                  default => 'background:#fefce8; color:#a16207; border:1px solid #fef08a;'
                };
              @endphp
              <span class="badge" style="{{ $stStyle }} font-size:.82rem;">
                {{ ucwords(str_replace('_', ' ', $project->status)) }}
              </span>
            </div>
            <div class="text-dark small">
              <strong>Applicant:</strong> {{ $project->customer?->company_name ?: ($project->customer?->customer_name ?: 'Applicant') }}
              &bull; <strong>Project:</strong> {{ $project->project_name }}
              &bull; <strong>District:</strong> {{ $project->district?->name ?? '—' }}
              @if($project->location) &bull; <strong>Location:</strong> {{ $project->location }} @endif
            </div>
            @if($project->sub_category_label)
            <div class="mt-2 text-primary small fw-semibold">
              <i class="fa fa-layer-group me-1"></i> {{ $project->sub_category_label }}
            </div>
            @endif
            @if($project->status_notes)
            <div class="mt-2 p-2 bg-light rounded text-dark small border">
              <i class="fa fa-comment-dots text-warning me-1"></i> <strong>Status Note:</strong> {{ $project->status_notes }}
            </div>
            @endif
          </div>

          {{-- Stage Action Buttons --}}
          <div class="d-flex gap-2 align-items-center env-summary-actions">
            @php
              $temporaryReview = \App\Services\ApplicationEditAccess::workflowButton('environment', $project);
              $canTransfer = auth()->user()->can('environment.b2.review') || $temporaryReview;
            @endphp
            @include('pages.corrections.button', ['module'=>'environment', 'record'=>$project])
            @if(\App\Support\CompletedEdit::allowed())
            <a href="{{ route('eviron.edit', $project) }}" class="btn btn-primary btn-sm">
              <i class="fa fa-pen-to-square me-1"></i> Edit Application
            </a>
            @endif
            @canany(['environment.b2.upload', 'environment.create', 'environment.edit', 'environment.b2.create'])
            @if(!\App\Services\ApplicationEditAccess::eligible('environment', $project) && !\App\Support\CompletedEdit::allowed())
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditEnvDetails">
              <i class="fa fa-pen-to-square me-1"></i> Edit Details
            </button>
            @endif
            @endcanany
            @if(!$project->isCompleted() || \App\Support\CompletedEdit::allowed())
            <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUpdateStatus">
              <i class="fa fa-pen me-1"></i> Update Status
            </button>
            @endif
            @if($project->category === 'B1')
              {{-- B1 Sequential Statutory Stage Buttons --}}
              @if($project->b1_stage === 'sc1_prep')
                @if($processStage > 4)
                  @if($canTransfer)
                    <button type="button" class="btn btn-primary btn-sm btn-open-move-ppt"
                      data-action="{{ route('eviron.submitSc1ToPpt', $project->id) }}"
                      data-gate-title="Stage 1: ToR Presentation Gate"
                      data-gate-desc="Promote Category B1 (Stage 1 TOR) to PPT Department for SEAC Terms of Reference Presentation Defense.">
                      <i class="fa fa-paper-plane me-1"></i> Submit TOR to PPT Department (Stage 1 Gate)
                    </button>
                  @endif
                @else
                  {{-- Locked until Process Flow stages 6.1 – 6.4 are complete --}}
                  <button type="button" class="btn btn-outline-secondary btn-sm btn-tor-locked"
                    data-current-stage="{{ ['', '6.1 Upload & Store Data', '6.2 Validate Data', '6.3 Approve Data', '6.4 Generate Reports'][$processStage] ?? '' }}"
                    title="Complete Process Flow stages 6.1 – 6.4 first">
                    <i class="fa fa-lock me-1"></i> Submit TOR to PPT Department (Stage 1 Gate)
                  </button>
                @endif
              @elseif($project->b1_stage === 'sc1_ppt_review')
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle p-2">
                  <i class="fa fa-spinner fa-spin me-1"></i> Awaiting PPT ToR Approval
                </span>
                @if($project->ppt_stage_1_id)
                  <a href="{{ route('ppt-department.show', $project->ppt_stage_1_id) }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-tv me-1"></i> View PPT Dossier
                  </a>
                @endif
              @elseif($project->b1_stage === 'sc2_prep')
                @if($canTransfer)
                  <button type="button" class="btn btn-primary btn-sm btn-open-move-ppt"
                    data-action="{{ route('eviron.submitSc2ToPpt', $project->id) }}"
                    data-gate-title="Stage 2: Final EC Presentation Gate"
                    data-gate-desc="Promote Category B1 (Stage 2 EIA) to PPT Department for Final SEAC / SEIAA EC Appraisal.">
                    <i class="fa fa-paper-plane me-1"></i> Submit EIA to PPT Department (Stage 2 Gate)
                  </button>
                @endif
              @elseif($project->b1_stage === 'sc2_ppt_review')
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle p-2">
                  <i class="fa fa-spinner fa-spin me-1"></i> Awaiting Final EC Approval
                </span>
                @if($project->ppt_stage_2_id)
                  <a href="{{ route('ppt-department.show', $project->ppt_stage_2_id) }}" class="btn btn-outline-primary btn-sm">
                    <i class="fa fa-tv me-1"></i> View Final EC Dossier
                  </a>
                @endif
              @elseif($project->b1_stage === 'completed' || $project->status === 'approved')
                @if($project->ecCertificates?->isNotEmpty())
                  <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-navy btn-sm" style="background:#0F1E4D; color:#fff;">
                    <i class="fa fa-certificate me-1"></i> View Issued EC Certificate ({{ $project->ecCertificates->first()->ec_ref_no }})
                  </a>
                @else
                  <a href="{{ route('ec-certificate.step', 1) }}?project_id={{ $project->id }}" class="btn btn-success btn-sm">
                    <i class="fa fa-certificate me-1"></i> Issue EC Certificate
                  </a>
                @endif
                @if($project->dgpsSurvey)
                  <a href="{{ route('dgps-survey.show', $project->dgpsSurvey->id) }}" class="btn btn-sm btn-outline-info ms-2" style="border-width:1.5px; font-weight:600;">
                    <i class="fa fa-map-marker-alt me-1"></i> DGPS Survey ({{ $project->dgpsSurvey->survey_no }}) ↗
                  </a>
                @else
                  {{-- DGPS starts from the EC Certificate (EC -> PPT -> EC Certificate -> DGPS) --}}
                  @if($temporaryReview && $project->ecCertificates->contains('status', 'active'))
                    <button type="button" class="btn btn-sm btn-outline-primary btn-trigger-move-dgps" data-action="{{ route('eviron.moveToDgps', $project->id) }}">
                      <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS Survey
                    </button>
                  @elseif($project->ecCertificates?->isNotEmpty())
                    <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-sm btn-outline-primary ms-2 shadow-sm" title="Move to DGPS from the EC Certificate">
                      <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS (via EC Certificate)
                    </a>
                  @endif
                @endif
              @endif
            @else
              {{-- Category B2 Statutory Action Buttons --}}
              @if($project->ecCertificates?->isNotEmpty())
                <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-navy btn-sm" style="background:#0F1E4D; color:#fff;">
                  <i class="fa fa-certificate me-1"></i> View Issued EC Certificate ({{ $project->ecCertificates->first()->ec_ref_no }})
                </a>
                @if($project->dgpsSurvey)
                  <a href="{{ route('dgps-survey.show', $project->dgpsSurvey->id) }}" class="btn btn-sm btn-outline-info ms-2" style="border-width:1.5px; font-weight:600;">
                    <i class="fa fa-map-marker-alt me-1"></i> DGPS Survey ({{ $project->dgpsSurvey->survey_no }}) ↗
                  </a>
                @else
                  {{-- DGPS starts from the EC Certificate (EC -> PPT -> EC Certificate -> DGPS) --}}
                  @if($temporaryReview && $project->ecCertificates->contains('status', 'active'))
                    <button type="button" class="btn btn-sm btn-outline-primary btn-trigger-move-dgps" data-action="{{ route('eviron.moveToDgps', $project->id) }}">
                      <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS Survey
                    </button>
                  @elseif($project->ecCertificates?->isNotEmpty())
                    <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-sm btn-outline-primary ms-2 shadow-sm" title="Move to DGPS from the EC Certificate">
                      <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS (via EC Certificate)
                    </a>
                  @endif
                @endif
              @elseif($project->ppt_stage_1_id && $project->status === 'approved')
                {{-- SEAC approved the B2 presentation --}}
                <a href="{{ route('ec-certificate.step', 1) }}?project_id={{ $project->id }}" class="btn btn-success btn-sm">
                  <i class="fa fa-certificate me-1"></i> Issue EC Certificate
                </a>
              @elseif($project->ppt_stage_1_id)
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle p-2">
                  <i class="fa fa-spinner fa-spin me-1"></i> Awaiting SEAC B2 Approval
                </span>
                <a href="{{ route('ppt-department.show', $project->ppt_stage_1_id) }}" class="btn btn-outline-primary btn-sm">
                  <i class="fa fa-tv me-1"></i> View PPT Dossier
                </a>
              @elseif($processStage > 4)
                {{-- Process Flow 6.1 – 6.4 complete: ready for the PPT Department --}}
                @if($canTransfer)
                  <button type="button" class="btn btn-primary btn-sm btn-open-move-ppt"
                    data-action="{{ route('eviron.submitB2ToPpt', $project->id) }}"
                    data-gate-title="Category B2: SEAC Presentation Gate"
                    data-gate-desc="Promote Category B2 Application to PPT Department for SEAC Presentation Defense.">
                    <i class="fa fa-paper-plane me-1"></i> Submit B2 to PPT Department (Presentation Gate)
                  </button>
                @endif
              @else
                {{-- Locked until Process Flow stages 6.1 – 6.4 are complete (same as B1 ToR) --}}
                <button type="button" class="btn btn-outline-secondary btn-sm btn-tor-locked"
                  data-current-stage="{{ ['', '6.1 Upload & Store Data', '6.2 Validate Data', '6.3 Approve Data', '6.4 Generate Reports'][$processStage] ?? '' }}"
                  title="Complete Process Flow stages 6.1 – 6.4 first">
                  <i class="fa fa-lock me-1"></i> Submit B2 to PPT Department (Presentation Gate)
                </button>
              @endif
            @endif
          </div>
        </div>
      </div>
    </div>

    {{-- ================= CATEGORY B1 STATUTORY LIFECYCLE STEPPER ================= --}}
    @if($project->category === 'B1')
    <div class="card mb-4 border-0 shadow-sm" style="border-radius:14px; border-left: 5px solid #2563eb !important;">
      <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <div>
          <span class="badge bg-primary me-2">Category B1 Statutory Lifecycle</span>
          <span class="small fw-bold text-navy">2-Stage Sequential Process Flow with PPT Department Approval Gates</span>
        </div>
        <span class="badge bg-light text-navy border">
          Current State: {{ strtoupper(str_replace('_', ' ', $project->b1_stage ?? 'sc1_prep')) }}
        </span>
      </div>
      <div class="card-body py-3">
        @php
          $b1Stage = $project->b1_stage ?? 'sc1_prep';
          $isStep1Done = in_array($b1Stage, ['sc1_ppt_review', 'sc2_prep', 'sc2_ppt_review', 'completed']);
          $isStep1Active = ($b1Stage === 'sc1_prep');

          $isStep2Done = in_array($b1Stage, ['sc2_prep', 'sc2_ppt_review', 'completed']);
          $isStep2Active = ($b1Stage === 'sc1_ppt_review');

          $isStep3Done = in_array($b1Stage, ['sc2_ppt_review', 'completed']);
          $isStep3Active = ($b1Stage === 'sc2_prep');

          $isStep4Done = ($b1Stage === 'completed');
          $isStep4Active = ($b1Stage === 'sc2_ppt_review');
        @endphp
        <div class="row g-2 align-items-center">
          {{-- Step 1 --}}
          <div class="col-md-3">
            <div class="p-3 rounded-3 border {{ $isStep1Active ? 'bg-primary text-white border-primary shadow-sm' : ($isStep1Done ? 'bg-light text-success border-success' : 'bg-light text-muted') }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isStep1Active ? 'bg-white text-primary' : ($isStep1Done ? 'bg-success text-white' : 'bg-secondary text-white') }} px-2 py-1">
                  @if($isStep1Done)<i class="fa fa-check"></i>@else 1 @endif
                </span>
                <span class="fw-bold small {{ $isStep1Active ? 'text-white' : ($isStep1Done ? 'text-success' : 'text-dark') }}">Stage 1: TOR Intake</span>
              </div>
              <div class="small {{ $isStep1Active ? 'text-white-50' : 'text-muted' }}" style="font-size:0.78rem;">
                ToR &amp; Mining Documents (5 Folders)
              </div>
            </div>
          </div>

          {{-- Step 2 --}}
          <div class="col-md-3">
            <div class="p-3 rounded-3 border {{ $isStep2Active ? 'bg-warning text-dark border-warning shadow-sm' : ($isStep2Done ? 'bg-light text-success border-success' : 'bg-light text-muted') }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isStep2Active ? 'bg-dark text-white' : ($isStep2Done ? 'bg-success text-white' : 'bg-secondary text-white') }} px-2 py-1">
                  @if($isStep2Done)<i class="fa fa-check"></i>@else 2 @endif
                </span>
                <span class="fw-bold small {{ $isStep2Active ? 'text-dark' : ($isStep2Done ? 'text-success' : 'text-dark') }}">PPT Stage 1 Gate</span>
              </div>
              <div class="small {{ $isStep2Active ? 'text-dark' : 'text-muted' }}" style="font-size:0.78rem;">
                ToR Presentation &amp; SEAC Review
              </div>
            </div>
          </div>

          {{-- Step 3 --}}
          <div class="col-md-3">
            <div class="p-3 rounded-3 border {{ $isStep3Active ? 'bg-primary text-white border-primary shadow-sm' : ($isStep3Done ? 'bg-light text-success border-success' : 'bg-light text-muted') }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isStep3Active ? 'bg-white text-primary' : ($isStep3Done ? 'bg-success text-white' : 'bg-secondary text-white') }} px-2 py-1">
                  @if($isStep3Done)<i class="fa fa-check"></i>@else 3 @endif
                </span>
                <span class="fw-bold small {{ $isStep3Active ? 'text-white' : ($isStep3Done ? 'text-success' : 'text-dark') }}">Stage 2: EIA Unlocked</span>
              </div>
              <div class="small {{ $isStep3Active ? 'text-white-50' : 'text-muted' }}" style="font-size:0.78rem;">
                EIA Study &amp; TNPCB Submission (6 Folders)
              </div>
            </div>
          </div>

          {{-- Step 4 --}}
          <div class="col-md-3">
            <div class="p-3 rounded-3 border {{ $isStep4Active ? 'bg-warning text-dark border-warning shadow-sm' : ($isStep4Done ? 'bg-light text-success border-success' : 'bg-light text-muted') }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isStep4Active ? 'bg-dark text-white' : ($isStep4Done ? 'bg-success text-white' : 'bg-secondary text-white') }} px-2 py-1">
                  @if($isStep4Done)<i class="fa fa-check"></i>@else 4 @endif
                </span>
                <span class="fw-bold small {{ $isStep4Active ? 'text-dark' : ($isStep4Done ? 'text-success' : 'text-dark') }}">PPT Stage 2 Gate &amp; EC</span>
              </div>
              <div class="small {{ $isStep4Active ? 'text-dark' : 'text-muted' }}" style="font-size:0.78rem;">
                Final EC Presentation &amp; Clearance
              </div>
            </div>
          </div>
        </div>

        @if($b1Stage === 'sc1_ppt_review' && $project->pptStage1)
          <div class="alert alert-warning py-2 px-3 mt-3 mb-0 d-flex align-items-center justify-content-between" role="alert">
            <div class="small">
              <i class="fa fa-info-circle me-1"></i>
              <strong>Stage 1 In Progress:</strong> This application is currently under review in the PPT Department (Dossier: <strong>{{ $project->pptStage1->application_no }}</strong>).
              Once PPT Department approves the ToR Presentation, EIA will automatically unlock here with 6 new document folders.
            </div>
            <a href="{{ route('ppt-department.show', $project->pptStage1->id) }}" class="btn btn-sm btn-navy text-nowrap ms-2" style="background:#0F1E4D; color:#fff;">
              <i class="fa fa-tv me-1"></i> Go to PPT Review
            </a>
          </div>
        @elseif($b1Stage === 'sc2_ppt_review' && $project->pptStage2)
          <div class="alert alert-warning py-2 px-3 mt-3 mb-0 d-flex align-items-center justify-content-between" role="alert">
            <div class="small">
              <i class="fa fa-info-circle me-1"></i>
              <strong>Stage 2 In Progress:</strong> Final EIA documentation has been submitted to the PPT Department (Dossier: <strong>{{ $project->pptStage2->application_no }}</strong>).
              Once PPT Department approves the Final EC Presentation, this Environment Clearance project will be fully marked as Approved!
            </div>
            <a href="{{ route('ppt-department.show', $project->pptStage2->id) }}" class="btn btn-sm btn-navy text-nowrap ms-2" style="background:#0F1E4D; color:#fff;">
              <i class="fa fa-tv me-1"></i> Go to PPT Review
            </a>
          </div>
        @elseif($b1Stage === 'completed')
          <div class="alert alert-success py-2 px-3 mt-3 mb-0 d-flex align-items-center justify-content-between" role="alert">
            <div class="small">
              <i class="fa fa-check-circle me-1"></i>
              <strong>Category B1 Lifecycle Complete!</strong> Both Stage 1 (ToR) and Stage 2 (Final EC) presentations have been approved by the PPT Department. The project is fully cleared for EC Certificate issuance.
            </div>
            @if(!$project->ecCertificates?->isNotEmpty())
              <a href="{{ route('ec-certificate.step', 1) }}?project_id={{ $project->id }}" class="btn btn-sm btn-success text-nowrap ms-2">
                <i class="fa fa-certificate me-1"></i> Issue EC Certificate
              </a>
            @endif
          </div>
        @endif
      </div>
    </div>
    @elseif($project->category === 'B2')
    {{-- ================= CATEGORY B2 STATUTORY LIFECYCLE STEPPER ================= --}}
    <div class="card mb-4 border-0 shadow-sm" style="border-radius:14px; border-left: 5px solid #059669 !important;">
      <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
        <div>
          <span class="badge bg-success me-2">Category B2 Statutory Lifecycle</span>
          <span class="small fw-bold text-navy">Direct Single-Stage Process Flow (B2 ➔ PPT Department ➔ EC Certificate)</span>
        </div>
        <span class="badge bg-light text-navy border">
          Current State: {{ $project->ecCertificates?->isNotEmpty() || ($project->ppt_stage_1_id && $project->status === 'approved') ? 'SEAC APPROVED & CLEARED' : ($project->ppt_stage_1_id ? 'PPT SEAC APPRAISAL' : 'B2 DOCUMENT INTAKE') }}
        </span>
      </div>
      <div class="card-body py-3">
        @php
          // Stage follows the PPT link, not the status word (6.1–6.4 also use validation / approved)
          $isB2CertIssued = $project->ecCertificates?->isNotEmpty();
          $isB2Draft = !$project->ppt_stage_1_id && !$isB2CertIssued;
          $isB2Approved = $isB2CertIssued || ($project->ppt_stage_1_id && $project->status === 'approved');
          $isB2Review = $project->ppt_stage_1_id && !$isB2Approved;
        @endphp
        <div class="row g-2 align-items-center">
          {{-- Step 1: B2 Intake & Environmental Documents --}}
          <div class="col-md-4">
            <div class="p-3 rounded-3 border {{ $isB2Draft ? 'bg-primary text-white border-primary shadow-sm' : 'bg-light text-success border-success' }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isB2Draft ? 'bg-white text-primary' : 'bg-success text-white' }} px-2 py-1">
                  @if(!$isB2Draft)<i class="fa fa-check"></i>@else 1 @endif
                </span>
                <span class="fw-bold small {{ $isB2Draft ? 'text-white' : 'text-success' }}">Stage 1: B2 Document Preparation</span>
              </div>
              <div class="small {{ $isB2Draft ? 'text-white-50' : 'text-muted' }}" style="font-size:0.78rem;">
                Environmental Concession (6 Folders)
              </div>
            </div>
          </div>

          {{-- Step 2: PPT Department Gate --}}
          <div class="col-md-4">
            <div class="p-3 rounded-3 border {{ $isB2Review ? 'bg-warning text-dark border-warning shadow-sm' : ($isB2Approved ? 'bg-light text-success border-success' : 'bg-light text-muted') }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isB2Review ? 'bg-dark text-white' : ($isB2Approved ? 'bg-success text-white' : 'bg-secondary text-white') }} px-2 py-1">
                  @if($isB2Approved)<i class="fa fa-check"></i>@else 2 @endif
                </span>
                <span class="fw-bold small {{ $isB2Review ? 'text-dark' : ($isB2Approved ? 'text-success' : 'text-dark') }}">Stage 2: PPT Department Gate</span>
              </div>
              <div class="small {{ $isB2Review ? 'text-dark' : 'text-muted' }}" style="font-size:0.78rem;">
                SEAC EC Defense Presentation
              </div>
            </div>
          </div>

          {{-- Step 3: EC Certificate Issuance --}}
          <div class="col-md-4">
            <div class="p-3 rounded-3 border {{ $isB2Approved ? ($isB2CertIssued ? 'bg-light text-success border-success' : 'bg-success text-white border-success shadow-sm') : 'bg-light text-muted' }}">
              <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge rounded-circle {{ $isB2Approved ? ($isB2CertIssued ? 'bg-success text-white' : 'bg-white text-success') : 'bg-secondary text-white' }} px-2 py-1">
                  @if($isB2CertIssued)<i class="fa fa-check"></i>@else 3 @endif
                </span>
                <span class="fw-bold small {{ $isB2Approved ? ($isB2CertIssued ? 'text-success' : 'text-white') : 'text-dark' }}">Stage 3: EC Certificate Issuance</span>
              </div>
              <div class="small {{ $isB2Approved ? ($isB2CertIssued ? 'text-muted' : 'text-white-50') : 'text-muted' }}" style="font-size:0.78rem;">
                SEIAA Clearance &amp; Compliance Handover
              </div>
            </div>
          </div>
        </div>

        @if($isB2Review && $project->pptStage1)
          <div class="alert alert-warning py-2 px-3 mt-3 mb-0 d-flex align-items-center justify-content-between" role="alert">
            <div class="small">
              <i class="fa fa-info-circle me-1"></i>
              <strong>PPT Appraisal In Progress:</strong> This Category B2 application is submitted for SEAC Defense in PPT Department (Dossier: <strong>{{ $project->pptStage1->application_no }}</strong>).
              Once approved by the committee, the project will automatically become cleared for EC Certificate Issuance.
            </div>
            <a href="{{ route('ppt-department.show', $project->pptStage1->id) }}" class="btn btn-sm btn-navy text-nowrap ms-2" style="background:#0F1E4D; color:#fff;">
              <i class="fa fa-tv me-1"></i> Go to PPT Review
            </a>
          </div>
        @elseif($isB2Approved)
          <div class="alert alert-success py-2 px-3 mt-3 mb-0 d-flex align-items-center justify-content-between" role="alert">
            <div class="small">
              <i class="fa fa-check-circle me-1"></i>
              <strong>Category B2 Appraisal Complete!</strong> SEAC EC Presentation has been approved by the PPT Department. The project is fully cleared for EC Certificate issuance.
            </div>
            @if(!$isB2CertIssued)
              <a href="{{ route('ec-certificate.step', 1) }}?project_id={{ $project->id }}" class="btn btn-sm btn-success text-nowrap ms-2">
                <i class="fa fa-certificate me-1"></i> Issue EC Certificate
              </a>
            @else
              <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-sm btn-navy text-nowrap ms-2" style="background:#0F1E4D; color:#fff;">
                <i class="fa fa-certificate me-1"></i> View Issued EC Certificate
              </a>
            @endif
          </div>
        @endif
      </div>
    </div>
    @endif

    {{-- ================= 6-STAGE PROCESS FLOW BAR ================= --}}
    <div class="card mb-4 border-0 shadow-sm" style="border-radius:14px;">
      <div class="card-header bg-white py-2 border-bottom">
        <span class="small fw-bold text-muted text-uppercase">Process Flow (Lifecycle Stages)</span>
      </div>
      <div class="card-body py-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
          @php
            $stages = [
              1 => ['code' => '6.1', 'name' => 'Upload & Store Data', 'icon' => 'fa-upload'],
              2 => ['code' => '6.2', 'name' => 'Validate Data', 'icon' => 'fa-check-double'],
              3 => ['code' => '6.3', 'name' => 'Approve Data', 'icon' => 'fa-circle-check'],
              4 => ['code' => '6.4', 'name' => 'Generate Reports', 'icon' => 'fa-chart-pie'],
            ];
          @endphp
          @foreach($stages as $stNum => $st)
            @php
              $isDone = $processStage > $stNum;
              $isCurrent = $processStage === $stNum;
            @endphp
            <div class="d-flex align-items-center gap-2 p-2 rounded {{ $isCurrent ? 'bg-navy text-white' : ($isDone ? 'bg-light text-success' : 'text-muted') }}" style="{{ $isCurrent ? 'background:#0F1E4D !important;' : '' }}">
              <span class="badge rounded-circle {{ $isCurrent ? 'bg-warning text-dark' : ($isDone ? 'bg-success text-white' : 'bg-secondary text-white') }} px-2 py-1">
                @if($isDone)<i class="fa fa-check"></i>@else{{ $st['code'] }}@endif
              </span>
              <span class="small fw-semibold">{{ $st['name'] }}</span>
            </div>
            @if($stNum < count($stages))
              <i class="fa fa-chevron-right text-dark small d-none d-lg-inline"></i>
            @endif
          @endforeach
        </div>

        {{-- Next stage action (Mining 6.1 – 6.4 parity) --}}
        @php
          $missingMand = $stageGate['missing_mandatory'] ?? collect();
          $next = match (true) {
            $processStage === 1 => ['to' => 'validation', 'label' => 'Send for Validation (6.2)', 'icon' => 'fa-check-double',
                                    'hint' => 'All mandatory documents uploaded? Send the data for validation.'],
            in_array($processStage, [2, 3], true) => ['to' => 'approved', 'label' => 'Approve Data (6.3)', 'icon' => 'fa-circle-check',
                                    'hint' => 'Review the documents below, then approve. Uploaded documents not reviewed yet are marked Validated.'],
            $processStage === 4 => ['to' => 'reported', 'label' => 'Generate Reports (6.4)', 'icon' => 'fa-chart-pie',
                                    'hint' => 'Data approved. Generate the reports to complete stages 6.1 – 6.4.'],
            default => null,
          };
          $blockers = [];
          if ($next && in_array($next['to'], ['validation', 'approved'], true)) {
            if (($stageGate['uploaded'] ?? 0) === 0) $blockers[] = 'Upload the project documents first.';
            if ($missingMand->isNotEmpty()) $blockers[] = $missingMand->count() . ' mandatory document(s) not uploaded.';
          }
          if ($next && $next['to'] === 'approved' && ($stageGate['flagged'] ?? 0) > 0) {
            $blockers[] = $stageGate['flagged'] . ' document(s) marked for revision.';
          }
        @endphp
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top" id="envStagePanel">
          <div class="small">
            @if(!$next)
              <div class="text-success fw-bold fs-6">
                <i class="fa fa-circle-check me-1"></i> Stages 6.1 – 6.4 Complete!
              </div>
              <div class="text-muted">All statutory process stages (Upload, Validate, Approve, Reports) have been finalized. You are ready to promote to PPT Department.</div>
            @else
              <div class="fw-semibold text-dark mb-1">
                @if($processStage === 1)
                  <i class="fa fa-upload text-primary me-1"></i> Stage 6.1 Upload &amp; Store Data &mdash; In Progress
                @elseif($processStage === 2)
                  <i class="fa fa-check-double text-info me-1"></i> Stage 6.2 Validate Data &mdash; Scrutiny In Progress
                @elseif($processStage === 3)
                  <i class="fa fa-circle-check text-warning me-1"></i> Stage 6.3 Approve Data &mdash; Validation Passed, Ready for Approval
                @elseif($processStage === 4)
                  <i class="fa fa-chart-pie text-success me-1"></i> Stage 6.4 Generate Reports &mdash; Ready for Official Dossier Archival
                @endif
              </div>
              <span class="text-muted">{{ $next['hint'] }}</span>

              @if($blockers)
                <div class="text-danger mt-1 fw-semibold"><i class="fa fa-triangle-exclamation me-1"></i>{{ implode(' ', $blockers) }}</div>
                @if($missingMand->isNotEmpty())
                  <div class="d-flex flex-wrap gap-1 mt-1">
                    @foreach($missingMand->take(8) as $mm)
                      <span class="badge bg-danger-subtle text-danger border border-danger-subtle fw-semibold">{{ $mm }}</span>
                    @endforeach
                    @if($missingMand->count() > 8)<span class="badge bg-light text-muted border">+{{ $missingMand->count() - 8 }} more</span>@endif
                  </div>
                @endif
              @elseif(($stageGate['unreviewed'] ?? 0) > 0 && $next['to'] === 'approved')
                <div class="text-muted mt-1">{{ $stageGate['unreviewed'] }} uploaded document(s) awaiting final validation.</div>
              @endif
            @endif
          </div>

          <div class="d-flex align-items-center gap-2 flex-wrap">
            @canany(['environment.create', 'environment.edit'])
              @if($processStage < 2)
                <!-- 1. Pass Validation (6.2) -->
                <form method="POST" action="{{ route('eviron.advanceStage', $project->id) }}" class="m-0 env-stage-form d-inline">
                  @csrf
                  <input type="hidden" name="to" value="validation">
                  <button type="submit" class="btn btn-sm btn-primary px-3 shadow-sm" {{ $blockers ? 'disabled' : '' }}>
                    <i class="fa fa-check-double me-1"></i> Pass Validation (6.2)
                  </button>
                </form>

                <!-- 2. Direct Approve (6.3) -->
                <form method="POST" action="{{ route('eviron.advanceStage', $project->id) }}" class="m-0 env-stage-form d-inline">
                  @csrf
                  <input type="hidden" name="to" value="approved">
                  <input type="hidden" name="override_mandatory" value="1">
                  <button type="submit" class="btn btn-sm btn-outline-success px-3 shadow-sm" title="Directly approve uploaded documents and advance to Stage 6.3">
                    <i class="fa fa-circle-check me-1"></i> Direct Approve (6.3)
                  </button>
                </form>

              @elseif(in_array($processStage, [2, 3], true))
                <!-- 1. Approve Data (6.3) -->
                <form method="POST" action="{{ route('eviron.advanceStage', $project->id) }}" class="m-0 env-stage-form d-inline">
                  @csrf
                  <input type="hidden" name="to" value="approved">
                  <button type="submit" class="btn btn-sm btn-success px-3 shadow-sm text-white" {{ $blockers ? 'disabled' : '' }}>
                    <i class="fa fa-circle-check me-1"></i> Approve Data (6.3)
                  </button>
                </form>

              @elseif($processStage === 4)
                <!-- 1. Generate Reports (6.4) -->
                <form method="POST" action="{{ route('eviron.advanceStage', $project->id) }}" class="m-0 env-stage-form d-inline">
                  @csrf
                  <input type="hidden" name="to" value="reported">
                  <button type="submit" class="btn btn-sm px-3 shadow-sm text-white" style="background:#4f46e5;">
                    <i class="fa fa-chart-pie me-1"></i> Complete &amp; Generate Reports (6.4)
                  </button>
                </form>
              @endif

              <!-- Submit to PPT Department shortcut directly in Process Flow bar -->
              @if($project->category === 'B1')
                @if($project->b1_stage === 'sc2_prep')
                  @if($canTransfer)
                    <button type="button" class="btn btn-sm text-white px-3 shadow-sm btn-open-move-ppt"
                      data-action="{{ route('eviron.submitSc2ToPpt', $project->id) }}"
                      data-gate-title="Stage 2: Final EC Presentation Gate"
                      data-gate-desc="Promote Category B1 (Stage 2 EIA) to PPT Department for Final SEAC / SEIAA EC Appraisal."
                      style="background:#0F1E4D;">
                      <i class="fa fa-paper-plane text-warning me-1"></i> Submit EIA to PPT (Stage 2 Gate)
                    </button>
                  @endif
                @elseif($project->b1_stage === 'sc1_prep')
                  @if($canTransfer)
                    <button type="button" class="btn btn-sm text-white px-3 shadow-sm btn-open-move-ppt"
                      data-action="{{ route('eviron.submitSc1ToPpt', $project->id) }}"
                      data-gate-title="Stage 1: ToR Presentation Gate"
                      data-gate-desc="Promote Category B1 (Stage 1 TOR) to PPT Department for SEAC Terms of Reference Presentation Defense."
                      style="background:#0F1E4D;">
                      <i class="fa fa-paper-plane text-warning me-1"></i> Submit TOR to PPT (Stage 1 Gate)
                    </button>
                  @endif
                @endif
              @elseif($project->category === 'B2' && $project->status === 'draft')
                @if($canTransfer)
                  <button type="button" class="btn btn-sm text-white px-3 shadow-sm btn-open-move-ppt"
                    data-action="{{ route('eviron.submitB2ToPpt', $project->id) }}"
                    data-gate-title="Category B2: SEAC Presentation Gate"
                    data-gate-desc="Promote Category B2 Application to PPT Department for SEAC Presentation Defense."
                    style="background:#0F1E4D;">
                    <i class="fa fa-paper-plane text-warning me-1"></i> Submit B2 to PPT Department
                  </button>
                @endif
              @endif

              {{-- Move to DGPS Survey in Process Flow bar --}}
              @if($project->status === 'approved' || $project->ecCertificates?->isNotEmpty())
                @if($project->dgpsSurvey)
                  <a href="{{ route('dgps-survey.show', $project->dgpsSurvey->id) }}" class="btn btn-sm btn-outline-info px-3 shadow-sm" title="View associated DGPS Land Survey">
                    <i class="fa fa-map-marker-alt me-1"></i> DGPS Survey ({{ $project->dgpsSurvey->survey_no }}) ↗
                  </a>
                @else
                  {{-- DGPS starts from the EC Certificate (EC -> PPT -> EC Certificate -> DGPS) --}}
                  @if($temporaryReview && $project->ecCertificates->contains('status', 'active'))
                    <button type="button" class="btn btn-sm btn-outline-primary btn-trigger-move-dgps" data-action="{{ route('eviron.moveToDgps', $project->id) }}">
                      <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS Survey
                    </button>
                  @elseif($project->ecCertificates?->isNotEmpty())
                    <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-sm btn-outline-primary ms-2 shadow-sm" title="Move to DGPS from the EC Certificate">
                      <i class="bi bi-rocket-takeoff me-1"></i> Move to DGPS (via EC Certificate)
                    </a>
                  @endif
                @endif
              @endif
            @endcanany
          </div>
        </div>
      </div>
    </div>

    {{-- ================= CHAPTER I: APPLICANT IDENTITY & LEGAL ENTITY DOSSIER ================= --}}
    <div class="card-panel">
      <div class="chapter-header">
        <div class="chapter-title-group">
          <span class="chapter-tag">Chapter I</span>
          <div>
            <h5 class="panel-title"><i class="fa fa-id-card text-primary me-2"></i>Statutory Applicant &amp; Legal Entity Profile</h5>
            <div class="panel-sub">Verified corporate credentials, tax identifiers, and official representation</div>
          </div>
        </div>
        <span class="dossier-chip">
          <i class="fa fa-database text-primary"></i> Project ID: #{{ $project->id }}
        </span>
      </div>

      <div class="row g-3">
        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Client / Firm Name</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->customer?->company_name ?: ($project->customer?->customer_name ?: 'Applicant') }}</span>
              <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->customer?->company_name ?: $project->customer?->customer_name }}" title="Copy Firm Name"><i class="fa fa-copy"></i></button>
            </div>
            <div class="data-cell-sub">Proprietor: {{ $project->customer?->customer_name ?: 'N/A' }}</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Customer Unique ID</div>
            <div class="data-cell-value">
              <span class="data-value-text font-monospace">{{ $project->customer?->mimas_no ?: 'N/A' }}</span>
              @if(!empty($project->customer?->mimas_no))
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->customer->mimas_no }}" title="Copy MIMAS ID"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">Mining Directorate Account</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Income Tax PAN</div>
            <div class="data-cell-value">
              <span class="data-value-text font-monospace">{{ $project->customer?->pan ?: 'N/A' }}</span>
              @if(!empty($project->customer?->pan))
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->customer->pan }}" title="Copy PAN"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">Tax Assessment Identifier</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">GSTIN (15 Digits)</div>
            <div class="data-cell-value">
              <span class="data-value-text font-monospace">{{ $project->customer?->gstin ?: 'Not Registered' }}</span>
              @if(!empty($project->customer?->gstin))
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->customer->gstin }}" title="Copy GSTIN"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">Indirect Tax Registration</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Primary Contact Mobile</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->contact_phone ?: ($project->customer?->mobile_num ?: 'N/A') }}</span>
              <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->contact_phone ?: $project->customer?->mobile_num }}" title="Copy Mobile"><i class="fa fa-copy"></i></button>
            </div>
            <div class="data-cell-sub">SMS &amp; Telephonic Alert Dispatch</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Official Email Address</div>
            <div class="data-cell-value">
              <span class="data-value-text text-truncate" style="max-width: 180px;">{{ $project->contact_email ?: ($project->customer?->email ?: 'N/A') }}</span>
              <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->contact_email ?: $project->customer?->email }}" title="Copy Email"><i class="fa fa-copy"></i></button>
            </div>
            <div class="data-cell-sub">Statutory Communication Channel</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Secondary Contact Person</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->secondary_contact_person ?: 'N/A' }}</span>
            </div>
            <div class="data-cell-sub">Phone: {{ $project->secondary_phone ?: 'N/A' }}</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Registered Office Address</div>
            <div class="data-cell-value">
              <span class="data-value-text text-truncate" style="max-width: 190px;" title="{{ $project->customer?->address ?: ($project->location ?: 'Quarry Site') }}">{{ $project->customer?->address ?: ($project->location ?: 'Quarry Site') }}</span>
            </div>
            <div class="data-cell-sub">Official Legal Domicile</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label"><i class="fa fa-envelope-open text-muted me-1"></i> Parivesh Portal Email</div>
            <div class="data-cell-value">
              @php $envPariveshEmail = $project->parivesh_email ?: $project->customer?->parivesh_email; @endphp
              <span class="data-value-text text-truncate" style="max-width: 180px;" title="{{ $envPariveshEmail ?: 'Not Configured' }}">{{ $envPariveshEmail ?: 'Not Configured' }}</span>
              @if($envPariveshEmail)
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $envPariveshEmail }}" title="Copy Parivesh Portal Email"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">Parivesh Login Email</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label"><i class="fa fa-key text-muted me-1"></i> Parivesh Password</div>
            <div class="data-cell-value">
              @php $hasParivesh = !empty($project->parivesh_password) || !empty($project->customer?->parivesh_password); @endphp
              <span class="data-value-text font-monospace" id="env_parivesh_pass">{{ $hasParivesh ? '••••••••••' : 'Not Configured' }}</span>
              @if($hasParivesh)
                <button type="button" class="btn-copy-chip" data-cred-action="toggle" data-cred-type="environment" data-cred-id="{{ $project->id }}" data-cred-field="parivesh_password" data-cred-target="#env_parivesh_pass" title="Show / Hide Parivesh Password"><i class="fa fa-eye"></i></button>
                <button type="button" class="btn-copy-chip" data-cred-action="copy" data-cred-type="environment" data-cred-id="{{ $project->id }}" data-cred-field="parivesh_password" title="Copy Parivesh Password"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">Parivesh Portal Credential</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label"><i class="fa fa-lock text-muted me-1"></i> Email Password</div>
            <div class="data-cell-value">
              @php $hasEmailPass = !empty($project->email_password) || !empty($project->customer?->email_password); @endphp
              <span class="data-value-text font-monospace" id="env_email_pass">{{ $hasEmailPass ? '••••••••••' : 'Not Configured' }}</span>
              @if($hasEmailPass)
                <button type="button" class="btn-copy-chip" data-cred-action="toggle" data-cred-type="environment" data-cred-id="{{ $project->id }}" data-cred-field="email_password" data-cred-target="#env_email_pass" title="Show / Hide Email Password"><i class="fa fa-eye"></i></button>
                <button type="button" class="btn-copy-chip" data-cred-action="copy" data-cred-type="environment" data-cred-id="{{ $project->id }}" data-cred-field="email_password" title="Copy Email Password"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">Correspondence Email Access</div>
          </div>
        </div>
      </div>
    </div>

    {{-- ================= CHAPTER II: REVENUE CADASTRAL & CONCESSION EXTENT ================= --}}
    <div class="card-panel">
      <div class="chapter-header">
        <div class="chapter-title-group">
          <span class="chapter-tag" style="background:#059669;">Chapter II</span>
          <div>
            <h5 class="panel-title"><i class="fa fa-compass text-success me-2"></i>Geo-Spatial Cadastral &amp; Concession Extent</h5>
            <div class="panel-sub">Revenue jurisdiction, survey field parcel boundaries, and statutory land extent</div>
          </div>
        </div>
        <span class="dossier-chip">
          <i class="fa fa-ruler-combined text-success"></i> Extent: {{ $project->area_extent_ha_display ? $project->area_extent_ha_display . ' Ha' : 'Not specified' }}
        </span>
      </div>

      <div class="row g-3">
        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">District Mining Office</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->district?->name ?: 'N/A' }}</span>
              <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->district?->name }}" title="Copy District"><i class="fa fa-copy"></i></button>
            </div>
            <div class="data-cell-sub">Deputy Director / AD Jurisdiction</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Taluk &amp; Revenue Village</div>
            @php
              $tvDisplay = trim(implode(', ', array_filter([$project->village_name, $project->taluk_name])));
              if ($tvDisplay === '') {
                  $tvDisplay = $project->location ?: 'Not specified';
              }
            @endphp
            <div class="data-cell-value">
              <span class="data-value-text">{{ $tvDisplay }}</span>
            </div>
            <div class="data-cell-sub">Taluk Jurisdiction: {{ $project->taluk_name ?: 'Not specified' }}</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Total Extent (Hectares)</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->area_extent_ha_display ? $project->area_extent_ha_display . ' Ha' : 'Not specified' }}</span>
              @if($project->area_extent_ha_display)
                <button type="button" class="btn-copy-chip btn-copy-val" data-copy-text="{{ $project->area_extent_ha_display }}" title="Copy Extent"><i class="fa fa-copy"></i></button>
              @endif
            </div>
            <div class="data-cell-sub">{{ $project->area_extent_acres_display ? '(' . $project->area_extent_acres_display . ' Acres)' : 'Metric Standard Extent' }}</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Survey Field Numbers (S.F. Nos)</div>
            <div class="data-cell-value">
              <span class="data-value-text text-truncate" style="max-width: 190px;" title="{{ $project->survey_numbers_list ?: 'Not specified' }}">{{ $project->survey_numbers_list ?: 'Not specified' }}</span>
            </div>
            <div class="data-cell-sub">Cadastral Parcels Linked</div>
          </div>
        </div>
      </div>
    </div>

    {{-- ================= CHAPTER III: MINERAL CONCESSION & STATUTORY APPROVALS ================= --}}
    <div class="card-panel">
      <div class="chapter-header">
        <div class="chapter-title-group">
          <span class="chapter-tag" style="background:#d97706;">Chapter III</span>
          <div>
            <h5 class="panel-title"><i class="fa fa-mountain text-warning me-2"></i>Mineral Concession, Applicable Rules &amp; Mining Approvals</h5>
            <div class="panel-sub">Concession classification, approved mining plan reference, and government order</div>
          </div>
        </div>
        <span class="dossier-chip">
          <i class="fa fa-hourglass-half text-warning"></i> Lease Tenure: {{ $project->lease_tenure_display ?: 'Not specified' }}
        </span>
      </div>

      <div class="row g-3">
        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Mineral Concession</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->primary_mineral_name }}</span>
            </div>
            <div class="data-cell-sub">Minor Mineral Concession Scope</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Approved Mining Plan No</div>
            <div class="data-cell-value">
              <span class="data-value-text font-monospace">{{ $project->approved_mining_plan_no ?: 'Not specified' }}</span>
            </div>
            <div class="data-cell-sub">Approval Date: {{ $project->approved_mining_plan_date ? \Carbon\Carbon::parse($project->approved_mining_plan_date)->format('d M Y') : '—' }}</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Government Order (G.O.) / Proceedings</div>
            <div class="data-cell-value">
              <span class="data-value-text font-monospace">{{ $project->go_number ?: 'Not specified' }}</span>
            </div>
            <div class="data-cell-sub">Order Date: {{ $project->go_date ? \Carbon\Carbon::parse($project->go_date)->format('d M Y') : '—' }}</div>
          </div>
        </div>

        <div class="col-md-3 col-sm-6">
          <div class="data-cell">
            <div class="data-cell-label">Statutory Concession Duration</div>
            <div class="data-cell-value">
              <span class="data-value-text">{{ $project->lease_tenure_display ? $project->lease_tenure_display . ' Concession' : 'Not specified' }}</span>
            </div>
            <div class="data-cell-sub">Tenure as per Mining Scheme / Permit</div>
          </div>
        </div>
      </div>
    </div>

    {{-- ================= CHAPTER IV: UPSTREAM CONCESSION PEDIGREE & STATUTORY LINKAGES ================= --}}
    <div class="card-panel">
      <div class="chapter-header">
        <div class="chapter-title-group">
          <span class="chapter-tag" style="background:#7c3aed;">Chapter IV</span>
          <div>
            <h5 class="panel-title"><i class="fa fa-diagram-project text-info me-2"></i>Upstream Concession Pedigree &amp; Departmental Linkages</h5>
            <div class="panel-sub">Traceability across Lease Application, Mining Plan, PPT Presentation, and EC Certificate</div>
          </div>
        </div>
      </div>

      <div class="row g-3">
        {{-- Lease Application Link --}}
        <div class="col-md-3 col-sm-6">
          <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="small fw-bold text-uppercase text-muted" style="font-size:0.7rem;">1. Lease Application</span>
                @if($project->leaseApplication)
                  <span class="badge bg-success-subtle text-success border border-success-subtle">Linked</span>
                @else
                  <span class="badge bg-secondary-subtle text-muted">Direct EC</span>
                @endif
              </div>
              <div class="fw-bold text-navy font-monospace mb-1">
                {{ $project->leaseApplication ? $project->leaseApplication->application_no : 'LA Reference N/A' }}
              </div>
              <div class="small text-muted" style="font-size:0.75rem;">
                {{ $project->leaseApplication ? 'Taluk: ' . ($project->leaseApplication->taluk ?: 'Demarcated') : 'Direct statutory intake' }}
              </div>
            </div>
            @if($project->leaseApplication)
              <div class="mt-2">
                <a href="{{ url('/viewapplication') }}?id={{ $project->leaseApplication->id }}" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size:0.75rem;">
                  <i class="fa fa-arrow-up-right-from-square me-1"></i> Open Lease Dossier
                </a>
              </div>
            @endif
          </div>
        </div>

        {{-- Mining Plan Link --}}
        <div class="col-md-3 col-sm-6">
          <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="small fw-bold text-uppercase text-muted" style="font-size:0.7rem;">2. Mining Plan</span>
                @if($project->miningApplication)
                  <span class="badge bg-success-subtle text-success border border-success-subtle">Linked</span>
                @else
                  <span class="badge bg-secondary-subtle text-muted">Direct EC</span>
                @endif
              </div>
              <div class="fw-bold text-navy font-monospace mb-1">
                {{ $project->miningApplication ? $project->miningApplication->application_no : 'MP Reference N/A' }}
              </div>
              <div class="small text-muted" style="font-size:0.75rem;">
                {{ $project->miningApplication ? 'Order: ' . ($project->miningApplication->approval_order_no ?: 'Approved') : 'Direct statutory intake' }}
              </div>
            </div>
            @if($project->miningApplication)
              <div class="mt-2">
                <a href="{{ route('process', ['id' => $project->miningApplication->id]) }}" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size:0.75rem;">
                  <i class="fa fa-arrow-up-right-from-square me-1"></i> Open Mining Plan
                </a>
              </div>
            @endif
          </div>
        </div>

        {{-- PPT Department Link --}}
        <div class="col-md-3 col-sm-6">
          <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="small fw-bold text-uppercase text-muted" style="font-size:0.7rem;">3. PPT Department</span>
                @if($project->pptStage1 || $project->pptStage2)
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Active</span>
                @else
                  <span class="badge bg-warning-subtle text-warning-emphasis">Pending Gate</span>
                @endif
              </div>
              <div class="fw-bold text-navy font-monospace mb-1">
                {{ $project->pptStage2?->application_no ?: ($project->pptStage1?->application_no ?: 'Not Promoted Yet') }}
              </div>
              <div class="small text-muted" style="font-size:0.75rem;">
                {{ $project->pptStage2 ? 'Stage 2 Final EC Gate' : ($project->pptStage1 ? 'Stage 1 ToR / B2 Gate' : 'Awaiting promotion') }}
              </div>
            </div>
            @if($project->pptStage2 || $project->pptStage1)
              <div class="mt-2">
                <a href="{{ route('ppt-department.show', $project->pptStage2?->id ?: $project->pptStage1->id) }}" class="btn btn-outline-primary btn-sm w-100 py-1" style="font-size:0.75rem;">
                  <i class="fa fa-tv me-1"></i> Open PPT Dossier
                </a>
              </div>
            @endif
          </div>
        </div>

        {{-- EC Certificate Link --}}
        <div class="col-md-3 col-sm-6">
          <div class="p-3 rounded-3 border h-100 d-flex flex-column justify-content-between">
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="small fw-bold text-uppercase text-muted" style="font-size:0.7rem;">4. EC Certificate</span>
                @if($project->ecCertificates?->isNotEmpty())
                  <span class="badge bg-success-subtle text-success border border-success-subtle">Issued</span>
                @else
                  <span class="badge bg-secondary-subtle text-muted">Not Issued</span>
                @endif
              </div>
              <div class="fw-bold text-navy font-monospace mb-1">
                {{ $project->ecCertificates?->isNotEmpty() ? $project->ecCertificates->first()->ec_ref_no : 'Pending Issuance' }}
              </div>
              <div class="small text-muted" style="font-size:0.75rem;">
                {{ $project->ecCertificates?->isNotEmpty() ? 'Parivesh: ' . ($project->ecCertificates->first()->parivesh_app_no ?: 'Verified') : 'Requires committee approval' }}
              </div>
            </div>
            @if($project->ecCertificates?->isNotEmpty())
              <div class="mt-2">
                <a href="{{ route('ec-certificate.show', $project->ecCertificates->first()->id) }}" class="btn btn-outline-success btn-sm w-100 py-1" style="font-size:0.75rem;">
                  <i class="fa fa-certificate me-1"></i> View EC Certificate
                </a>
              </div>
            @endif
          </div>
        </div>
      </div>
    </div>

    {{-- ================= HANDLING TEAM & FINANCIAL LEDGER CARDS ================= --}}
    <div class="row g-3 mb-4">
      {{-- Project Handling Team Card --}}
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius:12px;">
          <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-navy" style="color:#0F1E4D;">
              <i class="fa fa-users me-2 text-primary"></i> Project Handling Team
            </h6>
            <span class="badge bg-secondary-subtle text-secondary rounded-pill">
              {{ $project->handlers->count() }} members
            </span>
          </div>
          <div class="card-body p-3">
            @if($project->handlers->isNotEmpty())
              <div class="table-responsive">
                <table class="table table-sm table-bordered align-middle mb-0" style="font-size:0.85rem;">
                  <thead class="bg-light">
                    <tr>
                      <th style="width:35px;" class="text-center">#</th>
                      <th>Person Name</th>
                      <th>Role / Designation</th>
                      <th>Notes</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach($project->handlers as $idx => $handler)
                      <tr>
                        <td class="text-center fw-bold">{{ $idx + 1 }}</td>
                        <td class="fw-semibold text-navy">{{ $handler->name }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $handler->role }}</span></td>
                        <td class="text-dark small">{{ $handler->notes ?: '—' }}</td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
            @else
              <div class="text-center py-3 text-dark small">
                <i class="fa fa-user-clock fa-2x mb-2 text-secondary opacity-50"></i>
                <div>No handling team members assigned yet.</div>
              </div>
            @endif
          </div>
        </div>
      </div>

      {{-- Financial & Billing Ledger Card --}}
      <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100" style="border-radius:12px;">
          <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
            <h6 class="mb-0 fw-bold text-navy" style="color:#0F1E4D;">
              <i class="fa fa-receipt me-2 text-success"></i> Financial &amp; Billing Ledger
            </h6>
            @php
              $pStatus = $project->payment_status ?: 'pending';
              $badgeClass = match($pStatus) {
                'paid' => 'bg-success text-white',
                'partial' => 'bg-warning text-dark',
                'free' => 'text-white',
                default => 'bg-danger text-white',
              };
            @endphp
            <span class="badge {{ $badgeClass }} px-2 py-1 text-uppercase" style="font-size:0.75rem;{{ $pStatus === 'free' ? ' background:#7c3aed;' : '' }}">
              {{ $pStatus === 'free' ? 'Free (Fee Waived)' : ucfirst($pStatus) }}
            </span>
          </div>
          <div class="card-body p-3">
            <div class="row g-2 mb-3">
              <div class="col-4">
                <div class="p-2 rounded bg-light border text-center">
                  @if($pStatus === 'free')
                    <div class="text-dark small" style="font-size:11px;">Quoted (Waived)</div>
                    <div class="fw-bold text-muted"><s>₹ {{ inr((float)$project->waived_amount) }}</s></div>
                  @else
                    <div class="text-dark small" style="font-size:11px;">Quotation</div>
                    <div class="fw-bold text-navy">₹ {{ inr((float)$project->product_value) }}</div>
                  @endif
                </div>
              </div>
              <div class="col-4">
                <div class="p-2 rounded border text-center" style="background:#f0fdf4;">
                  <div class="text-success small" style="font-size:11px;">Paid</div>
                  <div class="fw-bold text-success">₹ {{ inr((float)$project->paid_amount) }}</div>
                </div>
              </div>
              <div class="col-4">
                <div class="p-2 rounded border text-center" style="background:#fff7ed;">
                  <div class="text-danger small" style="font-size:11px;">Pending</div>
                  <div class="fw-bold text-danger">₹ {{ inr((float)$project->pending_amount) }}</div>
                </div>
              </div>
            </div>
            @if($pStatus === 'free')
              <div class="p-2 mb-3 rounded small" style="background:#f5f3ff; border:1px solid #ddd6fe; color:#4c1d95;">
                <i class="fa fa-gift me-1"></i> <strong>Free of charge</strong> &mdash; fee waived. No amount is due or invoiced.
                @if($project->waiver_reason)<div class="mt-1"><strong>Reason:</strong> {{ $project->waiver_reason }}</div>@endif
                @if($project->waived_by || $project->waived_at)
                  <div class="text-muted mt-1" style="font-size:11px;">Waived{{ $project->waivedByUser ? ' by ' . $project->waivedByUser->name : '' }}{{ $project->waived_at ? ' on ' . $project->waived_at->format('d M Y, h:i A') : '' }}</div>
                @endif
              </div>
            @endif
            @if($project->payments->isNotEmpty())
              <small class="text-dark d-block mb-1">Payment Transactions ({{ $project->payments->count() }}):</small>
              <ul class="list-group list-group-flush small" style="font-size:0.8rem;">
                @foreach($project->payments as $pmt)
                  <li class="list-group-item px-0 py-1 d-flex justify-content-between align-items-center">
                    <span>{{ $pmt->created_at->format('d M Y') }} &bull; {{ $pmt->notes ?: 'Payment recorded' }}</span>
                    <span class="fw-bold text-success">₹ {{ inr((float)$pmt->paid_amount) }}</span>
                  </li>
                @endforeach
              </ul>
            @endif
          </div>
        </div>
      </div>
    </div>

    {{-- ================= DYNAMIC FOLDER TABS & CHECKLIST ================= --}}
    <main class="admin-content">

      {{-- Tab Buttons --}}
      <div class="admin-tabs mb-4">
        @php
          $folderPalettes = [
            'Documents'                  => ['#1d4ed8', '#eff6ff'],
            'Documents (ToR Letter)'     => ['#1d4ed8', '#eff6ff'],
            'Site Photographs'           => ['#059669', '#ecfdf5'],
            'Baseline Study'             => ['#059669', '#ecfdf5'],
            'Report'                     => ['#d97706', '#fef3c7'],
            'Draft (12 Chapters)'        => ['#7c3aed', '#f5f3ff'],
            'GIS & Maps'                 => ['#4f46e5', '#eef2ff'],
            'Signed Reports'             => ['#0284c7', '#e0f2fe'],
            'TNPCB Draft Submission'     => ['#b45309', '#fef3c7'],
            'Final EIA Report'           => ['#be185d', '#fce7f3'],
            'Uploading File'             => ['#0d9488', '#ccfbf1'],
            'PARIVESH Acknowledgements'  => ['#be185d', '#fce7f3'],
          ];
        @endphp
        @foreach($folders as $idx => $folder)
          @php
            $fPalette = $folderPalettes[$folder->name] ?? ['#0F1E4D', '#f1f5f9'];
            $uploadedCount = ($documentsByFolder[$folder->id] ?? collect())
                ->filter(fn ($doc) => !empty($doc->file_path))->count();
          @endphp
          <div class="admin-tab {{ $idx === 0 ? 'active' : '' }}" data-target="folder-tab-{{ $folder->id }}" style="--tab-color:{{ $fPalette[0] }}; --tab-tint:{{ $fPalette[1] }};">
            <span class="badge-num" style="background:{{ $fPalette[0] }}; color:#fff;">{{ $idx + 1 }}</span>
            {{ $folder->name }}
            <span class="cnt" title="Uploaded documents">{{ $uploadedCount }}</span>
          </div>
        @endforeach
      </div>

      {{-- Tab Panels --}}
      @foreach($folders as $idx => $folder)
        @php
          $fPalette = $folderPalettes[$folder->name] ?? ['#0F1E4D', '#f1f5f9'];
          $docs = $documentsByFolder[$folder->id] ?? collect();
          // Once Stage 6.3 is approved (processStage 4+) only uploaded documents are listed.
          // Not while B1 EIA is being prepared (sc2_prep): its checklist is new and still to be uploaded,
          // although the ToR stage before it counts as past the PPT gate.
          $hiddenEmpty = 0;
          if (($processStage ?? 0) >= 4 && $project->b1_stage !== 'sc2_prep') {
              $hiddenEmpty = $docs->filter(fn ($d) => empty($d->file_path))->count();
              $docs = $docs->filter(fn ($d) => !empty($d->file_path))->values();
          }
          $approvedCount = $docs->where('status', 'approved')->count();
        @endphp
        <div class="admin-panel tab-panel mb-4" id="folder-tab-{{ $folder->id }}" style="{{ $idx > 0 ? 'display:none;' : '' }}">
          <div class="panel-head d-flex justify-content-between align-items-center">
            <div>
              <h5 class="mb-0">{{ $idx + 1 }} &middot; {{ $folder->name }}</h5>
              <p class="sub mb-0">Checklist items for {{ $folder->name }}</p>
            </div>
            <div class="d-flex align-items-center gap-2 env-folder-actions">
              @canany(['environment.b2.upload', 'environment.create', 'environment.edit'])
              <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 btn-open-add-enviro-doc"
                      data-folder-id="{{ $folder->id }}"
                      data-folder-name="{{ $folder->name }}"
                      data-bs-toggle="modal" data-bs-target="#modalAddEnviroDoc">
                <i class="bi bi-plus-circle me-1"></i>Add Document
              </button>
              @endcanany
              <span class="panel-progress-chip fw-bold px-2.5 py-1 rounded-pill" style="font-size:0.82rem; background:{{ $fPalette[1] }}; color:{{ $fPalette[0] }}; border:1px solid {{ $fPalette[0] }}33;">
                <i class="fa fa-circle-check me-1"></i>{{ $approvedCount }} / {{ $docs->count() }} Approved
              </span>
            </div>
          </div>
          @if($hiddenEmpty > 0)
            <div class="small text-muted px-3 pt-2"><i class="bi bi-eye-slash me-1"></i>Approved: only uploaded documents are shown ({{ $hiddenEmpty }} not uploaded hidden).</div>
          @endif
          @if($folder->name === \App\Models\EnvironmentProject::REPORT_FOLDER && $project->showsReportApproval())
            @php $reportApproved = (bool) $project->report_approved_at; @endphp
            {{-- Report approval tick (B1 ToR only): copies every uploaded Report file to Signed Reports --}}
            <div class="mx-3 mt-3 p-2 px-3 rounded-3 d-flex align-items-start gap-2 env-report-approval"
                 style="border:1px solid {{ $reportApproved ? '#86efac' : '#fde68a' }}; background:{{ $reportApproved ? '#f0fdf4' : '#fffbeb' }};">
              <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" role="switch" id="envReportApproval" style="width:2.4em;height:1.25em;cursor:pointer;"
                       data-url="{{ route('eviron.report-approval', $project->id) }}" @checked($reportApproved)
                       data-report-tab="folder-tab-{{ $folder->id }}"
                       data-signed-tab="folder-tab-{{ optional($folders->firstWhere('name', \App\Models\EnvironmentProject::SIGNED_FOLDER))->id }}"
                       @cannot('environment.edit') @cannot('environment.create') @cannot('environment.b2.upload') disabled @endcannot @endcannot @endcannot>
              </div>
              <label for="envReportApproval" class="mb-0" style="cursor:pointer;">
                <div class="fw-bold" style="font-size:.85rem;color:#0F1E4D;">
                  @if($reportApproved)<i class="fa fa-check-circle text-success me-1"></i>Report Approved @else Report Approved? @endif
                </div>
                <div class="small text-muted" style="font-size:11.5px;">
                  @if($reportApproved)
                    Approved on {{ $project->report_approved_at->format('d M Y, h:i A') }}. The Report files were copied to <strong>Signed Reports</strong>. Tick again after re-uploading to copy new files (Signed Reports files are never overwritten).
                  @else
                    Tick once the Report is approved: every uploaded Report file is copied to the same document in <strong>Signed Reports</strong>, so you need not upload them again. Signed Reports documents that already have a file are kept.
                  @endif
                </div>
              </label>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-admin align-middle mb-0">
              <thead>
                <tr>
                  <th style="width:45px;" class="text-center">#</th>
                  <th style="min-width:240px;">Document Name</th>
                  <th style="width:130px;" class="text-center">Requirement</th>
                  <th style="width:120px;" class="text-center">Status</th>
                  <th style="min-width:180px;">Uploaded File</th>
                  <th style="width:160px;">Uploaded At</th>
                  <th class="text-end" style="width:120px;">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($docs as $dIdx => $doc)
                @php
                  // per-project choice (wizard / this page), else the master field's default
                  $isMandatory = !is_null($doc->is_mandatory) ? (bool) $doc->is_mandatory : ($doc->documentField ? (bool) $doc->documentField->required : false);
                  $hasFile = !empty($doc->file_path);
                  $isZip = $hasFile && (str_ends_with(strtolower($doc->file_path), '.zip') || str_ends_with(strtolower($doc->file_name ?? ''), '.zip'));
                  $fileUrl = $hasFile ? $doc->publicUrl() : '';
                  $fileSizeFormatted = $hasFile && $doc->file_size ? (is_numeric($doc->file_size) ? number_format($doc->file_size / 1024, 1) . ' KB' : $doc->file_size) : '';
                  $statusBadgeClass = match($doc->status) {
                    'approved'          => 'bg-success text-white',
                    'validated'         => 'bg-info text-white',
                    'uploaded'          => 'bg-primary text-white',
                    'revision_required' => 'bg-danger text-white',
                    default             => 'bg-secondary text-white',
                  };
                @endphp
                <tr class="enviro-doc-row"
                    data-has-file="{{ $hasFile ? '1' : '0' }}"
                    data-mandatory="{{ $isMandatory ? '1' : '0' }}"
                    data-doc-id="{{ $doc->id }}"
                    data-project-id="{{ $project->id }}"
                    data-doc-name="{{ $doc->document_name }}"
                    data-upload-url="{{ route('eviron.documents.upload', [$project->id, $doc->id]) }}"
                    data-remove-url="{{ route('eviron.documents.remove', [$project->id, $doc->id]) }}">
                  <td class="text-center text-dark small fw-bold">{{ $dIdx + 1 }}</td>
                  <td>
                    <span class="row-mod-dot" style="background:{{ $fPalette[0] }};"></span>
                    <span class="doc-name font-w600" style="color:#0F1E4D; font-size:0.86rem;">{{ $doc->document_name }}</span>
                    @if($doc->review_note)
                      <div class="doc-hint text-danger mt-1 small">
                        <i class="fa fa-info-circle me-1"></i> {{ $doc->review_note }}
                      </div>
                    @endif
                    <input type="file" class="row-file-input d-none"
                           data-doc-id="{{ $doc->id }}"
                           data-action="{{ route('eviron.documents.upload', [$project->id, $doc->id]) }}"
                           accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.webp,.tif,.tiff,.kml,.kmz,.t02,.gpx,.geojson,.osm,.xml,.zip,.rar,.7z,.dwg,.dxf">
                  </td>
                  <td class="text-center">
                    <select class="form-select form-select-sm doc-req-select py-0 px-2 fw-bold text-center mx-auto {{ $isMandatory ? 'border-danger-subtle text-danger bg-danger-subtle' : 'border-secondary-subtle text-muted bg-light' }}"
                            style="font-size:0.75rem; width:105px; border-radius:6px;"
                            data-doc-id="{{ $doc->id }}"
                            data-url="{{ route('eviron.documents.requirement', [$project->id, $doc->id]) }}"
                            data-prev="{{ $isMandatory ? 'mandatory' : 'optional' }}"
                            aria-label="Requirement for {{ $doc->document_name }}">
                      <option value="mandatory" {{ $isMandatory ? 'selected' : '' }}>Mandatory</option>
                      <option value="optional" {{ !$isMandatory ? 'selected' : '' }}>Optional</option>
                    </select>
                  </td>
                  <td class="text-center col-status-cell">
                    <span class="badge {{ $statusBadgeClass }} status-badge" style="font-size:0.75rem; font-weight:600; padding:0.35rem 0.65rem;">
                      {{ ucfirst(str_replace('_', ' ', $doc->status)) }}
                    </span>
                  </td>
                  <td class="col-file-cell">
                    <div class="file-cell-wrapper">
                      @if($hasFile)
                        <div class="d-flex align-items-center gap-1">
                          @if($isZip)
                            <span class="badge bg-warning text-dark d-inline-flex align-items-center gap-1 py-1 px-2 doc-file-badge">
                              <i class="fa fa-file-zipper"></i>
                              <span class="file-name-text">{{ Str::limit($doc->file_name ?: 'Archive.zip', 24) }}</span>
                              @if($fileSizeFormatted)<small class="opacity-75">({{ $fileSizeFormatted }})</small>@endif
                            </span>
                          @else
                            <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1 py-1 px-2 doc-file-badge">
                              <i class="fa fa-circle-check text-success"></i>
                              <span class="file-name-text">{{ Str::limit($doc->file_name ?: 'Document', 24) }}</span>
                              @if($fileSizeFormatted)<small class="text-muted">({{ $fileSizeFormatted }})</small>@endif
                            </span>
                          @endif
                          <a href="{{ route('eviron.documents.download', $doc->id) }}" class="btn-action-icon ms-1 btn-download-file" title="Download File" style="background:#f8fafc; color:#3b82f6; border-color:#cbd5e1; width:26px; height:26px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none;">
                            <i class="fa fa-download" style="font-size:0.75rem;"></i>
                          </a>
                        </div>
                      @else
                        <span class="text-dark small file-empty-placeholder">— Not uploaded —</span>
                        <span class="gtms-drop-hint">&middot; <i class="fa fa-hand-pointer"></i> drag &amp; drop a file here</span>
                      @endif
                    </div>
                  </td>
                  <td class="small text-muted col-uploaded-at">
                    {{ $doc->uploaded_at ? $doc->uploaded_at->format('d M Y, h:i A') : '—' }}
                  </td>
                  <td class="text-end">
                    <div class="table-action-group">
                      {{-- Unified View Button wired to GtmsOpenWith --}}
                      <a href="{{ $fileUrl ?: '#' }}"
                         class="btn-action-icon btn-view-item {{ $hasFile ? '' : 'd-none' }}"
                         style="{{ $hasFile ? '' : 'display:none !important;' }} background:#eff6ff; color:#0284c7; border-color:#bae6fd;"
                         data-file-url="{{ $fileUrl }}"
                         data-file-name="{{ $doc->file_name ?: $doc->document_name }}"
                         data-file-size="{{ $fileSizeFormatted }}"
                         data-doc-name="{{ $doc->document_name }}"
                         data-is-zip="{{ $isZip ? '1' : '0' }}"
                         title="View Document">
                        <i class="fa fa-eye"></i>
                      </a>

                      {{-- Direct In-Place Re-upload / Upload Button --}}
                      @canany(['environment.b2.upload', 'environment.create', 'environment.edit'])
                      <button type="button" class="btn-action-icon btn-upload-item"
                              style="background:#eff6ff; color:#1d4ed8; border-color:#bfdbfe;"
                              title="{{ $hasFile ? 'Re-upload File' : 'Upload File' }}">
                        <i class="fa {{ $hasFile ? 'fa-rotate' : 'fa-upload' }}"></i>
                      </button>
                      @endcanany

                      {{-- Direct In-Place Remove Button --}}
                      @canany(['environment.b2.upload', 'environment.create', 'environment.edit'])
                      <button type="button" class="btn-action-icon btn-remove-item {{ $hasFile ? '' : 'd-none' }}"
                              style="{{ $hasFile ? '' : 'display:none !important;' }} background:#fef2f2; color:#b91c1c; border-color:#fecaca;"
                              data-remove-url="{{ route('eviron.documents.remove', [$project->id, $doc->id]) }}"
                              data-doc-name="{{ $doc->document_name }}"
                              title="Remove File">
                        <i class="fa fa-trash"></i>
                      </button>
                      @endcanany

                      {{-- Review Button (triggers shared modal) --}}
                      @can('environment.b2.review')
                      <button type="button" class="btn-action-icon btn-review-doc {{ $hasFile ? '' : 'd-none' }}"
                              style="{{ $hasFile ? '' : 'display:none !important;' }} background:#ecfdf5; color:#15803d; border-color:#86efac;"
                              data-bs-toggle="modal" data-bs-target="#modalReviewDoc"
                              data-doc-name="{{ $doc->document_name }}"
                              data-review-note="{{ $doc->review_note }}"
                              data-action="{{ route('eviron.documents.review', [$project->id, $doc->id]) }}"
                              title="Review Document">
                        <i class="fa fa-check"></i>
                      </button>
                      @else
                        @include('pages.corrections.environment-validate', ['document' => $doc, 'unified' => true])
                      @endcan
                    </div>
                  </td>
                </tr>
                @empty
                <tr>
                  <td colspan="7" class="text-center py-4 text-muted">
                    No document checklist items found in this folder.
                  </td>
                </tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      @endforeach

    </main>

  </div>
</div>

{{-- ================= SHARED MODALS (OUTSIDE TABLE TO PREVENT BACKDROP FREEZE) ================= --}}

{{-- In-Modal PDF & Image Document Previewer --}}
<div class="modal fade env-dossier-modal" id="modalDocPreview" tabindex="-1" aria-labelledby="modalDocPreviewTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" style="max-width: 90vw;">
    <div class="modal-content border-0 shadow-lg" style="border-radius: 14px; overflow: hidden;">
      <div class="modal-header">
        <div class="d-flex align-items-center gap-2">
          <i class="fa fa-file-lines text-primary fs-5"></i>
          <div>
            <h6 class="modal-title fw-bold mb-0" id="modalDocPreviewTitle">Document Preview</h6>
            <small class="text-muted" id="modalDocPreviewSubtitle">Statutory Dossier In-Modal Viewer</small>
          </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <a href="#" id="modalDocDownloadBtn" class="btn btn-sm btn-outline-primary" download>
            <i class="fa fa-download me-1"></i> Download
          </a>
          <a href="#" id="modalDocNewTabBtn" class="btn btn-sm btn-outline-secondary" target="_blank" rel="noopener noreferrer">
            <i class="fa fa-external-link-alt me-1"></i> Open in New Tab
          </a>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      </div>
      <div class="modal-body text-center" style="max-height: 80vh; overflow: auto;" id="modalDocPreviewBody">
        <div class="p-5 text-muted">
          <i class="fa fa-spinner fa-spin fa-2x mb-2 text-primary"></i>
          <div>Loading preview...</div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Shared Upload Modal --}}
<div class="modal fade env-dossier-modal" id="modalUploadDoc" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="formUploadDoc" method="POST" enctype="multipart/form-data" action="">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="upload_modal_title">Upload Document</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold">Select File (PDF, DOCX, JPG, PNG, max 50 GB) *</label>
          <input type="file" name="file" class="form-control" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.webp,.tif,.tiff,.kml,.kmz,.t02,.gpx,.geojson,.osm,.xml,.zip,.rar,.7z,.dwg,.dxf">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-navy btn-sm" style="background:#0F1E4D; color:#fff;">Upload File</button>
      </div>
    </form>
  </div>
</div>

{{-- Shared Review Modal --}}
<div class="modal fade env-dossier-modal" id="modalReviewDoc" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="formReviewDoc" method="POST" action="">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="review_modal_title">Review Document</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold">Review Decision *</label>
          <select class="form-select" name="status" required>
            <option value="approved">Approve Document</option>
            <option value="revision_required">Request Revision / Reject</option>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Review Remarks (Optional)</label>
          <textarea class="form-control" name="review_note" id="review_modal_note" rows="3" placeholder="Add remarks or reasons if requesting revision"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-navy btn-sm" style="background:#0F1E4D; color:#fff;">Save Review</button>
      </div>
    </form>
  </div>
</div>

{{-- Shared Add Custom Document Modal --}}
<div class="modal fade env-dossier-modal" id="modalAddEnviroDoc" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form class="modal-content" id="formAddEnviroDoc" method="POST" enctype="multipart/form-data" action="{{ route('eviron.documents.add', $project->id) }}">
      @csrf
      <input type="hidden" name="folder_id" id="add_doc_folder_id" value="">
      <div class="modal-header">
        <h5 class="modal-title fw-bold" id="add_doc_modal_title"><i class="bi bi-plus-circle me-2 text-primary"></i>Add Document</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label fw-semibold">Target Folder</label>
          <input type="text" id="add_doc_folder_name_display" class="form-control" readonly style="background:#f8fafc;">
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Document Title / Name *</label>
          <input type="text" name="document_name" class="form-control" placeholder="e.g. Additional Site Photograph, Revised Map" required>
        </div>
        <div class="mb-3">
          <label class="form-label fw-semibold">Select File (PDF, DOCX, JPG, PNG, KML, max 50 GB) *</label>
          <input type="file" name="file" class="form-control" required accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.csv,.jpg,.jpeg,.png,.webp,.tif,.tiff,.kml,.kmz,.t02,.gpx,.geojson,.osm,.xml,.zip,.rar,.7z,.dwg,.dxf">
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-navy btn-sm" style="background:#0F1E4D; color:#fff;">Attach &amp; Add Document</button>
      </div>
    </form>
  </div>
</div>

{{-- Dynamic Update Project Status Modal (UI/UX Pro Max Enhanced) --}}
<style>
  #modalUpdateStatus .modal-content {
    border-radius: 16px;
    border: none;
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalUpdateStatus .modal-header {
    background: #ffffff;
    border-bottom: 1px solid #f1f5f9;
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalUpdateStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #3B82F6 50%, #10B981 100%);
  }
  #modalUpdateStatus .status-icon-wrapper {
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
  #modalUpdateStatus .preset-status-btn {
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
  #modalUpdateStatus .preset-status-btn:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalUpdateStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalUpdateStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalUpdateStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed #cbd5e1;
    background: #f8fafc;
    color: #475569;
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalUpdateStatus .quick-note-chip:hover {
    background: #e2e8f0;
    border-color: #94a3b8;
    color: #0F1E4D;
  }
  #modalUpdateStatus .form-control:focus {
    border-color: #0F1E4D;
    box-shadow: 0 0 0 3px rgba(15, 30, 77, 0.12);
  }
  #modalUpdateStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalUpdateStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }
</style>

{{-- Edit project details (also used during a PPT revision) --}}
@php
  $envDistricts = \App\Models\District::where('status', 1)->orderBy('name')->get(['id', 'name']);
  $envMinerals  = \App\Models\Mineral::where('status', 1)->orderBy('name')->get(['id', 'name']);
@endphp
<div class="modal fade env-dossier-modal" id="modalEditEnvDetails" tabindex="-1" aria-labelledby="modalEditEnvDetailsLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form class="modal-content" id="formEditEnvDetails" action="{{ route('eviron.updateDetails', $project->id) }}" method="POST" novalidate>
      @csrf
      <div class="modal-header">
        <h5 class="modal-title" id="modalEditEnvDetailsLabel"><i class="fa fa-pen-to-square me-2"></i>Edit Project Details · {{ $project->project_code }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3">
          @php
            $ef = [
              ['project_name', 'Project Name', 'text', true, $project->project_name, 'col-md-8'],
              ['location', 'Site Location Notes', 'text', false, $project->location, 'col-md-6'],
              ['taluk', 'Taluk', 'text', false, $project->taluk_name, 'col-md-6'],
              ['village', 'Revenue Village', 'text', false, $project->village_name, 'col-md-6'],
              ['survey_numbers', 'Survey Field Numbers (S.F. Nos)', 'text', false, $project->survey_numbers_list, 'col-md-6'],
              ['area_extent_ha', 'Extent (Hectares)', 'text', false, $project->area_extent_ha_display, 'col-md-6'],
              ['contact_name', 'Contact Person', 'text', true, $project->contact_name, 'col-md-6'],
              ['contact_phone', 'Contact Phone', 'tel', true, $project->contact_phone, 'col-md-6'],
              ['secondary_contact_person', 'Secondary Contact', 'text', false, $project->secondary_contact_person, 'col-md-6'],
              ['secondary_phone', 'Secondary Phone', 'tel', false, $project->secondary_phone, 'col-md-6'],
              ['contact_email', 'Contact Email', 'email', false, $project->contact_email, 'col-md-6'],
            ];
            $edMinId = $project->mineral_id ?? $project->miningApplication?->mineral_id ?? $project->leaseApplication?->mineral_id;
            $edTenVal = $project->lease_tenure_value ?? $project->miningApplication?->validity_years ?? $project->leaseApplication?->lease_period_years;
            $edTenUnit = $project->lease_tenure_unit ?: ($project->miningApplication?->validity_unit ?: 'years');
          @endphp
          @foreach($ef as [$n, $l, $t, $req, $v, $col])
            @if($n === 'location')
              <div class="col-md-4">
                <label class="form-label fw-semibold small" for="ed_district">District <span class="text-danger">*</span></label>
                <select class="form-select" name="district_id" id="ed_district">
                  @foreach($envDistricts as $d)<option value="{{ $d->id }}" @selected((int) $project->district_id === $d->id)>{{ $d->name }}</option>@endforeach
                </select>
                <div class="invalid-feedback" data-err="district_id"></div>
              </div>
            @endif
            <div class="{{ $col }}">
              <label class="form-label fw-semibold small" for="ed_{{ $n }}">{{ $l }} @if($req)<span class="text-danger">*</span>@endif</label>
              <input type="{{ $t }}" class="form-control" name="{{ $n }}" id="ed_{{ $n }}" value="{{ $v }}" maxlength="{{ $t === 'tel' ? 10 : (in_array($n, ['survey_numbers', 'location'], true) ? 1000 : ($n === 'area_extent_ha' ? 50 : 255)) }}" @if($t === 'tel') inputmode="numeric" @endif>
              <div class="invalid-feedback" data-err="{{ $n }}"></div>
            </div>
          @endforeach
          @if($project->customer)
            <div class="col-md-6">
              <label class="form-label fw-semibold small" for="ed_pan">Customer PAN</label>
              <input type="text" class="form-control text-uppercase font-monospace" name="pan" id="ed_pan" value="{{ $project->customer->pan }}" maxlength="10" placeholder="e.g. ABCDE1234F" autocomplete="off">
              <div class="invalid-feedback" data-err="pan"></div>
            </div>
            <div class="col-md-6">
              <label class="form-label fw-semibold small" for="ed_gstin">Customer GSTIN</label>
              <input type="text" class="form-control text-uppercase font-monospace" name="gstin" id="ed_gstin" value="{{ $project->customer->gstin }}" maxlength="15" placeholder="e.g. 33ABCDE1234F1Z5" autocomplete="off">
              <div class="invalid-feedback" data-err="gstin"></div>
              <div class="form-text small">PAN and GSTIN belong to the customer, so this updates the customer's record too.</div>
            </div>
          @endif
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_mineral_id">Mineral Name</label>
            <select class="form-select" name="mineral_id" id="ed_mineral_id">
              <option value="">-- Select Mineral --</option>
              @foreach($envMinerals as $m)
                <option value="{{ $m->id }}" @selected((int) $edMinId === $m->id)>{{ $m->name }}</option>
              @endforeach
            </select>
            <div class="invalid-feedback" data-err="mineral_id"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_other_mineral_name">Specify Other Mineral (if "Others")</label>
            <input type="text" class="form-control" name="other_mineral_name" id="ed_other_mineral_name" value="{{ $project->other_mineral_name }}" maxlength="255">
            <div class="invalid-feedback" data-err="other_mineral_name"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_lease_tenure_value">Lease / Permit Period</label>
            <div class="input-group">
              <input type="number" min="1" max="36500" class="form-control" name="lease_tenure_value" id="ed_lease_tenure_value" value="{{ $edTenVal }}" placeholder="e.g. 5 or 50">
              <select class="form-select" name="lease_tenure_unit" id="ed_lease_tenure_unit" style="max-width:120px;">
                <option value="years" @selected($edTenUnit === 'years')>Years</option>
                <option value="months" @selected($edTenUnit === 'months')>Months</option>
                <option value="days" @selected($edTenUnit === 'days')>Days</option>
              </select>
            </div>
            <div class="invalid-feedback" data-err="lease_tenure_value"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_approved_mining_plan_no">Approved Mining Plan No.</label>
            <input type="text" class="form-control font-monospace" name="approved_mining_plan_no" id="ed_approved_mining_plan_no" value="{{ $project->approved_mining_plan_no }}" maxlength="100">
            <div class="invalid-feedback" data-err="approved_mining_plan_no"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_go_number">G.O. / Proceedings No.</label>
            <input type="text" class="form-control font-monospace" name="go_number" id="ed_go_number" value="{{ $project->go_number }}" maxlength="100">
            <div class="invalid-feedback" data-err="go_number"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_pe_mail">Parivesh Portal Email</label>
            <input type="email" class="form-control" name="parivesh_email" id="ed_pe_mail" value="{{ $project->parivesh_email ?: $project->customer?->parivesh_email }}" maxlength="255" placeholder="e.g. parivesh@example.com">
            <div class="invalid-feedback" data-err="parivesh_email"></div>
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_pp">Parivesh Password</label>
            <input type="password" class="form-control" name="parivesh_password" id="ed_pp" autocomplete="new-password" placeholder="Leave empty to keep the saved password">
          </div>
          <div class="col-md-6">
            <label class="form-label fw-semibold small" for="ed_ep">Email Password</label>
            <input type="password" class="form-control" name="email_password" id="ed_ep" autocomplete="new-password" placeholder="Leave empty to keep the saved password">
          </div>
        </div>
        <div class="small text-muted mt-3"><i class="fa fa-info-circle me-1"></i>Documents are edited in the folder tabs on this page.</div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary" style="background:#0F1E4D;border-color:#0F1E4D;"><i class="fa fa-save me-1"></i>Save Details</button>
      </div>
    </form>
  </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
  const f = document.getElementById('formEditEnvDetails');
  if (!f) return;
  f.addEventListener('submit', async function (e) {
    e.preventDefault();
    f.querySelectorAll('.is-invalid').forEach((x) => x.classList.remove('is-invalid'));
    f.querySelectorAll('[data-err]').forEach((x) => (x.textContent = ''));
    const btn = f.querySelector('button[type=submit]'); btn.disabled = true;
    try {
      const r = await fetch(f.action, { method: 'POST', body: new FormData(f), headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
      const j = await r.json().catch(() => ({}));
      if (r.status === 422 && j.errors) {
        Object.entries(j.errors).forEach(([k, v]) => {
          const box = f.querySelector('[data-err="' + k + '"]'); const inp = f.querySelector('[name="' + k + '"]');
          if (box) { box.textContent = v[0]; box.style.display = 'block'; }
          if (inp) inp.classList.add('is-invalid');
        });
        btn.disabled = false; return;
      }
      if (!r.ok || !j.status) throw new Error(j.message || 'Could not save.');
      if (window.GTMS && GTMS.toast) GTMS.toast('success', j.message);
      window.location.reload();
    } catch (err) { btn.disabled = false; if (window.GTMS && GTMS.toast) GTMS.toast('error', err.message); }
  });
});
</script>

<div class="modal fade env-dossier-modal" id="modalUpdateStatus" tabindex="-1" aria-labelledby="modalUpdateStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formShowUpdateStatus" action="{{ route('eviron.status', $project->id) }}">
        @csrf
        
        {{-- Modal Header --}}
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-pen-to-square"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalUpdateStatusLabel" style="color:#0F1E4D; font-size:1.15rem;">
                Update Project Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background:#f1f5f9; color:#0F1E4D; border:1px solid #e2e8f0; font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i>{{ $project->project_code }}
                </span>
                <span class="text-dark small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem;">
                  <i class="fa fa-building me-1 opacity-50"></i>{{ $project->customer?->company_name ?: ($project->customer?->customer_name ?: 'Applicant') }}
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
              <span id="show_live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                {{ ucwords(str_replace('_', ' ', $project->status)) }}
              </span>
              <span class="text-dark small ms-auto" id="show_live_status_category_hint" style="font-size:0.72rem;">Current Status</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="show_status_input" class="form-label fw-bold small text-dark mb-0">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0 text-muted" style="border-color:#cbd5e1;">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="show_status_input" class="form-control border-start-0 ps-1"
                     list="show_status_suggestions" value="{{ $project->status }}" placeholder="e.g. call not picked, validation, approved..."
                     required autocomplete="off" style="border-color:#cbd5e1; font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 bg-white text-muted" type="button" id="show_btn_clear_status" title="Clear input" style="border-color:#cbd5e1;">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="show_status_suggestions">
              <option value="draft">Draft</option>
              <option value="validation">Validation</option>
              <option value="approved">Approved</option>
              <option value="reported">Reported</option>
              <option value="call not picked">Call Not Picked</option>
              <option value="client not responding">Client Not Responding</option>
              <option value="site inspection pending">Site Inspection Pending</option>
              <option value="documents pending">Documents Pending</option>
              <option value="waiting for patta">Waiting for Patta</option>
              <option value="archived">Archived</option>
            </datalist>
          </div>

          {{-- Categorized Preset Pills --}}
          <div class="mb-3">
            {{-- Workflow Milestones --}}
            <div class="mb-2">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-diagram-project me-1 text-primary"></i>Standard Workflow Stages
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="show_group_workflow_presets">
                <button type="button" class="preset-status-btn" data-value="draft">
                  <i class="fa fa-file-pen text-secondary"></i>Draft
                </button>
                <button type="button" class="preset-status-btn" data-value="validation">
                  <i class="fa fa-magnifying-glass text-info"></i>Validation
                </button>
                <button type="button" class="preset-status-btn" data-value="approved">
                  <i class="fa fa-circle-check text-success"></i>Approved
                </button>
                <button type="button" class="preset-status-btn" data-value="reported">
                  <i class="fa fa-file-invoice text-primary"></i>Reported
                </button>
                <button type="button" class="preset-status-btn" data-value="archived">
                  <i class="fa fa-box-archive text-muted"></i>Archived
                </button>
              </div>
            </div>

            {{-- Operational Delays & Follow-ups --}}
            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups & Delays
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="show_group_operational_presets">
                <button type="button" class="preset-status-btn" data-value="call not picked">
                  <i class="fa fa-phone-slash text-danger"></i>Call Not Picked
                </button>
                <button type="button" class="preset-status-btn" data-value="client not responding">
                  <i class="fa fa-user-clock text-warning"></i>Client Not Responding
                </button>
                <button type="button" class="preset-status-btn" data-value="site inspection pending">
                  <i class="fa fa-map-location-dot text-primary"></i>Site Inspection Pending
                </button>
                <button type="button" class="preset-status-btn" data-value="documents pending">
                  <i class="fa fa-folder-open text-warning"></i>Documents Pending
                </button>
                <button type="button" class="preset-status-btn" data-value="waiting for patta">
                  <i class="fa fa-file-signature text-secondary"></i>Waiting for Patta
                </button>
              </div>
            </div>
          </div>

          {{-- Follow-up Remarks & Call Log --}}
          <div class="mb-2">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="show_status_notes" class="form-label fw-bold small text-dark mb-0">
                Status Remarks & Follow-up Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="text-dark small" id="show_notes_counter" style="font-size:0.72rem;">{{ strlen($project->status_notes ?? '') }} / 1000</span>
            </div>
            <textarea name="status_notes" id="show_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter follow-up remarks, client call logs, reason for delay, next follow-up date..."
                      style="border-color:#cbd5e1; font-size:0.86rem; line-height:1.5;">{{ $project->status_notes }}</textarea>

            {{-- Quick Chip Inserts for Notes --}}
            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="text-dark small me-1" style="font-size:0.7rem;"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Called applicant; line was busy. Scheduled follow-up.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="Client requested 2 working days to submit pending documents.">+ Need 2 Days</button>
              <button type="button" class="quick-note-chip" data-text="Site inspection postponed due to weather conditions.">+ Inspection Postponed</button>
              <button type="button" class="quick-note-chip" data-text="Parivesh government portal under scheduled maintenance.">+ Portal Down</button>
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
            <button type="submit" class="btn btn-save-status shadow-sm" id="show_btn_submit_status">
              <i class="fa fa-floppy-disk me-1"></i> Update Status
            </button>
          </div>
        </div>

      </form>
    </div>
  </div>
</div>

{{-- Modal for Promote to PPT Department --}}
<div class="modal fade env-dossier-modal" id="modalMoveToPpt" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow" style="border-radius:14px; overflow:hidden;">
      <form id="formMoveToPpt" action="" method="POST">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title mb-0" style="font-size:1.05rem;">
            <i class="fa fa-rocket me-2 text-warning"></i> Promote to PPT Department
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body p-4">
          <div class="p-3 mb-3 rounded" style="background:#f8fafc; border:1px solid #e2e8f0;">
            <div class="d-flex justify-content-between mb-1">
              <span class="text-dark small">Project Code:</span>
              <strong class="font-monospace text-primary">{{ $project->project_code ?? ('EC-' . $project->id) }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span class="text-dark small">Applicant / Firm:</span>
              <strong class="text-dark">{{ $project->customer?->company_name ?: ($project->customer?->customer_name ?: 'Applicant') }}</strong>
            </div>
            <div class="d-flex justify-content-between mb-1">
              <span class="text-dark small">Target Gate:</span>
              <strong id="modal_ppt_gate_title" class="text-success">Presentation Gate</strong>
            </div>
            <div class="d-flex justify-content-between">
              <span class="text-dark small">Quarry Location:</span>
              <strong class="text-dark">{{ $project->district?->name ?? 'N/A' }} {{ $project->location ? '— ' . $project->location : '' }}</strong>
            </div>
          </div>
          <p class="small text-muted mb-2" id="modal_ppt_gate_desc">
            Promoting this project to the <b>PPT Department</b> will:
          </p>
          <ul class="small text-muted mb-0 ps-3">
            <li class="mb-1">Generate an official PPT record (<b>PPT-YYYY-XXXX</b>) in the PPT Department master register.</li>
            <li class="mb-1">Propagate lead technical handlers for SEAC committee presentation defense.</li>
            <li class="mb-1">Unlock all 11 statutory folders (PPTX slides, KML, demand notes, SEAC agendas, minutes).</li>
            <li>Initiate scheduled presentation review workflow in the PPT portal.</li>
          </ul>
        </div>
        <div class="modal-footer" style="background:#f8fafc; border-top:1px solid #e2e8f0;">
          <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" id="btnSubmitMovePpt" class="btn btn-sm px-3 text-white" style="background:#0F1E4D;">
            <i class="fa fa-rocket me-1 text-warning"></i> Proceed &amp; Promote to PPT
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const modalShowStatus = document.getElementById('modalUpdateStatus');
  const formShowStatus = document.getElementById('formShowUpdateStatus');
  const inputStatus = document.getElementById('show_status_input');
  const textareaNotes = document.getElementById('show_status_notes');
  const liveBadge = document.getElementById('show_live_status_badge');
  const liveCategoryHint = document.getElementById('show_live_status_category_hint');
  const notesCounter = document.getElementById('show_notes_counter');
  const btnClear = document.getElementById('show_btn_clear_status');
  const btnSubmit = document.getElementById('show_btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalUpdateStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalUpdateStatus .quick-note-chip');

  function renderShowLiveStatus(rawStatus) {
    if (!liveBadge) return;
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Draft';
    
    liveBadge.textContent = formatted;

    if (['approved', 'completed', 'active', 'verified', 'passed'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: Approved';
    } 
    else if (['validation', 'uploaded', 'presented', 'agenda_scheduled', 'uploaded_to_parivesh'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Milestone: In Progress';
    } 
    else if (['call not picked', 'client not responding', 'rejected', 'revision_required', 'expired', 'surrendered', 'revoked'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      if (liveCategoryHint) liveCategoryHint.textContent = 'Alert: Follow-up Required';
    } 
    else if (['site inspection pending', 'documents pending', 'waiting for patta'].includes(s)) {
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

  function updateShowNotesCounter() {
    if (textareaNotes && notesCounter) {
      notesCounter.textContent = textareaNotes.value.length + ' / 1000';
    }
  }

  if (inputStatus) {
    renderShowLiveStatus(inputStatus.value);
    inputStatus.addEventListener('input', function() {
      renderShowLiveStatus(this.value);
    });
  }

  if (modalShowStatus) {
    modalShowStatus.addEventListener('shown.bs.modal', function() {
      if (inputStatus) inputStatus.focus();
    });
  }

  if (btnClear && inputStatus) {
    btnClear.addEventListener('click', function() {
      inputStatus.value = '';
      inputStatus.focus();
      renderShowLiveStatus('');
    });
  }

  presetButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      if (inputStatus) {
        inputStatus.value = this.dataset.value;
        renderShowLiveStatus(this.dataset.value);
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
        updateShowNotesCounter();
        textareaNotes.focus();
      }
    });
  });

  if (textareaNotes) {
    textareaNotes.addEventListener('input', updateShowNotesCounter);
  }

  if (formShowStatus) {
    formShowStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        if (btnSubmit) btnSubmit.click();
      }
    });

    formShowStatus.addEventListener('submit', function() {
      if (btnSubmit) {
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
      }
    });
  }
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Dynamic In-Modal Document Preview Binding
  document.querySelectorAll('.btn-preview-doc').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      const fileUrl = this.dataset.fileUrl;
      const fileName = this.dataset.fileName || 'Document Preview';
      const fileExt = (this.dataset.fileExt || '').toLowerCase();

      const titleEl = document.getElementById('modalDocPreviewTitle');
      const subtitleEl = document.getElementById('modalDocPreviewSubtitle');
      const downloadBtn = document.getElementById('modalDocDownloadBtn');
      const newTabBtn = document.getElementById('modalDocNewTabBtn');
      const bodyEl = document.getElementById('modalDocPreviewBody');

      if (titleEl) titleEl.textContent = fileName;
      if (subtitleEl) subtitleEl.textContent = 'Document Format: ' + (fileExt.toUpperCase() || 'FILE');
      if (downloadBtn) {
        downloadBtn.href = fileUrl;
        downloadBtn.setAttribute('download', fileName);
      }
      if (newTabBtn) newTabBtn.href = fileUrl;

      if (bodyEl) {
        if (fileExt === 'pdf') {
          bodyEl.innerHTML = '<iframe src="' + fileUrl + '#toolbar=1" style="width:100%; height:75vh; border:none;" title="PDF Preview"></iframe>';
        } else if (['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'].includes(fileExt)) {
          bodyEl.innerHTML = '<div class="p-4 d-flex align-items-center justify-content-center" style="min-height:60vh;"><img src="' + fileUrl + '" class="img-fluid rounded shadow" style="max-height:75vh; max-width:100%; object-fit:contain;" alt="' + fileName + '"></div>';
        } else {
          bodyEl.innerHTML = '<div class="p-5 text-center">' +
            '<i class="fa fa-file-circle-check fa-4x text-primary mb-3"></i>' +
            '<h5 class="fw-bold" style="color:#0F1E4D;">' + fileName + '</h5>' +
            '<p class="text-dark small">Direct in-browser preview is not supported for .' + fileExt.toUpperCase() + ' files.</p>' +
            '<a href="' + fileUrl + '" class="btn btn-primary px-4 py-2 mt-2" download>' +
            '<i class="fa fa-download me-1"></i> Download Now</a>' +
            '</div>';
        }
      }

      const modalEl = document.getElementById('modalDocPreview');
      if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
      }
    });
  });

  // Copy button helper for cadastral / applicant data
  document.querySelectorAll('.btn-copy-val').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      const textToCopy = this.dataset.copyText;
      if (textToCopy && navigator.clipboard) {
        navigator.clipboard.writeText(textToCopy).then(() => {
          const origIcon = this.innerHTML;
          this.innerHTML = '<i class="fa fa-check text-success"></i>';
          setTimeout(() => { this.innerHTML = origIcon; }, 1500);
        });
      }
    });
  });

  // Dynamic Folder Tabs Switcher
  const tabs = document.querySelectorAll('.admin-tab');
  const panels = document.querySelectorAll('.tab-panel');

  function updateFolderUploadCount(row, hasFile) {
    row.dataset.hasFile = hasFile ? '1' : '0';
    const panel = row.closest('.tab-panel');
    const counter = document.querySelector('.admin-tab[data-target="' + panel.id + '"] .cnt');
    if (counter) {
      counter.textContent = panel.querySelectorAll('.enviro-doc-row[data-has-file="1"]').length;
    }
  }
  // the upload / remove handlers live in another <script> block: share the function with them
  window.updateFolderUploadCount = updateFolderUploadCount;

  tabs.forEach(tab => {
    tab.addEventListener('click', function() {
      tabs.forEach(t => t.classList.remove('active'));
      panels.forEach(p => p.style.display = 'none');

      this.classList.add('active');
      const targetId = this.dataset.target;
      const targetPanel = document.getElementById(targetId);
      if (targetPanel) {
        targetPanel.style.display = 'block';
      }
    });
  });

  // Dynamic Shared Upload Modal Binding
  const modalUpload = document.getElementById('modalUploadDoc');
  if (modalUpload) {
    modalUpload.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        document.getElementById('formUploadDoc').action = btn.dataset.action;
        document.getElementById('upload_modal_title').textContent = 'Upload: ' + (btn.dataset.docName || 'Document');
      }
    });
  }

  // Dynamic Add Custom Document Modal Binding
  const modalAddEnviro = document.getElementById('modalAddEnviroDoc');
  if (modalAddEnviro) {
    modalAddEnviro.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        document.getElementById('add_doc_folder_id').value = btn.dataset.folderId || '';
        document.getElementById('add_doc_folder_name_display').value = btn.dataset.folderName || '';
        document.getElementById('add_doc_modal_title').innerHTML = '<i class="bi bi-plus-circle me-2 text-primary"></i>Add Document to ' + (btn.dataset.folderName || 'Folder');
      }
    });
  }

  // Dynamic Shared Review Modal Binding
  const modalReview = document.getElementById('modalReviewDoc');
  if (modalReview) {
    modalReview.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        document.getElementById('formReviewDoc').action = btn.dataset.action;
        document.getElementById('review_modal_title').textContent = 'Review: ' + (btn.dataset.docName || 'Document');
        document.getElementById('review_modal_note').value = btn.dataset.reviewNote || '';
      }
    });
  }

  // Dynamic Document Requirement (Mandatory / Optional) Toggle
  // Saved per project (same endpoint as the create wizard); reverts if the save fails
  function paintReqSelect(sel, isMandatory) {
    const row = sel.closest('tr');
    if (row) row.setAttribute('data-mandatory', isMandatory ? '1' : '0');
    sel.className = 'form-select form-select-sm doc-req-select py-0 px-2 fw-bold text-center mx-auto ' +
      (isMandatory ? 'border-danger-subtle text-danger bg-danger-subtle' : 'border-secondary-subtle text-muted bg-light');
  }
  document.querySelectorAll('.doc-req-select').forEach(function(sel) {
    sel.addEventListener('change', function() {
      const val = this.value, prev = this.dataset.prev || (val === 'mandatory' ? 'optional' : 'mandatory');
      const url = this.dataset.url;
      paintReqSelect(this, val === 'mandatory');
      if (!url) return;
      const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
      const fd = new FormData();
      fd.append('requirement', val);
      this.disabled = true;
      fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd })
        .then((r) => r.json().then((j) => { if (!r.ok || !j.status) throw new Error(j.message || 'Could not update.'); return j; }))
        .then((j) => {
          this.dataset.prev = val;
          if (window.GTMS && GTMS.toast) GTMS.toast('success', j.message);
          else if (window.toastr) toastr.success(j.message);
        })
        .catch((err) => {
          this.value = prev;
          paintReqSelect(this, prev === 'mandatory');
          if (window.GTMS && GTMS.toast) GTMS.toast('error', err.message);
          else if (window.toastr) toastr.error(err.message);
        })
        .finally(() => { this.disabled = false; });
    });
  });

  // Process Flow next-stage button: confirm, then submit once
  $(document).on('submit', '.env-stage-form', function(e) {
    const form = this;
    if (form.dataset.confirmed === '1') return;
    e.preventDefault();
    const label = $(form).find('button[type="submit"]').text().trim();
    const ask = GTMS.confirm('Move this project to "' + label + '"?', { title: 'Next Process Flow stage', confirmText: 'Yes, continue' });
    ask.then(function(ok) {
      if (!ok) return;
      form.dataset.confirmed = '1';
      $(form).find('button[type="submit"]').prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i> Saving...');
      form.submit();
    });
  });

  // TOR gate locked: explain what is still pending (no submission happens)
  $(document).on('click', '.btn-tor-locked', function(e) {
    e.preventDefault();
    const cur = $(this).data('current-stage') || '';
    const msg = 'Complete all four Process Flow stages (6.1 Upload & Store Data, 6.2 Validate Data, 6.3 Approve Data, 6.4 Generate Reports) before submitting to the PPT Department.' + (cur ? ' Current stage: ' + cur + '.' : '');
    if (typeof Swal !== 'undefined') {
      Swal.fire({ icon: 'warning', title: 'Stages 6.1 – 6.4 Required', text: msg, confirmButtonText: 'Understood', confirmButtonColor: '#0F1E4D' });
    } else {
      GTMS.alert(msg);
    }
  });

  // Handle Promote to PPT Modal Opening
  $(document).on('click', '.btn-open-move-ppt', function(e) {
    e.preventDefault();
    const actionUrl = $(this).data('action');
    const gateTitle = $(this).data('gate-title') || 'Presentation Gate';
    const gateDesc = $(this).data('gate-desc') || 'Promote this project to PPT Department.';

    $('#formMoveToPpt').attr('action', actionUrl);
    $('#modal_ppt_gate_title').text(gateTitle);
    $('#modal_ppt_gate_desc').html(gateDesc);

    const modalEl = document.getElementById('modalMoveToPpt');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
      bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
  });

  // Handle Promote to PPT Submission via AJAX
  $(document).on('submit', '#formMoveToPpt', function(e) {
    e.preventDefault();
    const $form = $(this);
    const $btn = $('#btnSubmitMovePpt');
    const origHtml = $btn.html();
    $btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span> Promoting...');

    const actionUrl = $form.attr('action');
    const formData = $form.serialize();

    $.ajax({
      url: actionUrl,
      type: 'POST',
      data: formData,
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      success: function(resp) {
        $btn.prop('disabled', false).html(origHtml);
        const modalEl = document.getElementById('modalMoveToPpt');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
          bootstrap.Modal.getInstance(modalEl)?.hide();
        }

        if (resp.stay_on_source) return GTMS.alert(resp.message, 'success').then(() => location.reload());
        const alertHtml = '' +
          '<div class="text-start mt-2" style="font-size:0.85rem;">' +
            '<div class="p-2 px-3 rounded mb-2" style="background:#f0fdf4; border:1px solid #bbf7d0; color:#166534;">' +
              '<i class="fa fa-check-circle text-success me-1"></i> ' +
              'Project successfully promoted to PPT Department for committee presentation defense.' +
            '</div>' +
            '<div class="p-2 px-3 rounded mb-2" style="background:#f8fafc; border:1px solid #e2e8f0;">' +
              '<div class="d-flex justify-content-between mb-1">' +
                '<span class="text-muted">PPT Application No:</span>' +
                '<strong class="font-monospace text-primary">' + (resp.ppt_app_no || '') + '</strong>' +
              '</div>' +
              '<div class="d-flex justify-content-between mb-1">' +
                '<span class="text-muted">Target Gate:</span>' +
                '<strong class="text-dark">' + (resp.stage_label || 'Presentation Gate') + '</strong>' +
              '</div>' +
              '<div class="d-flex justify-content-between">' +
                '<span class="text-muted">Statutory Folders:</span>' +
                '<strong class="text-success">11 Folders Ready</strong>' +
              '</div>' +
            '</div>' +
          '</div>';

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Promoted to PPT Department!',
            html: alertHtml,
            showCancelButton: true,
            confirmButtonColor: '#0F1E4D',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa fa-external-link-alt me-1"></i> Open PPT Application',
            cancelButtonText: '<i class="fa fa-sync-alt me-1"></i> Stay on EC Dossier',
            allowOutsideClick: false,
          }).then((result) => {
            if (result.isConfirmed) {
              window.location.href = '{{ route('ppt-department.index') }}';
            } else {
              window.location.reload();
            }
          });
        } else {
          GTMS.alert('Promoted to PPT Department: ' + (resp.ppt_app_no || ''), 'success').then(() => window.location.reload());
        }
      },
      error: function(xhr) {
        $btn.prop('disabled', false).html(origHtml);
        const modalEl = document.getElementById('modalMoveToPpt');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
          bootstrap.Modal.getInstance(modalEl)?.hide();
        }

        let errorMsg = 'Failed to promote application to PPT Department.';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          errorMsg = xhr.responseJSON.message;
        }

        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Promotion Failed',
            text: errorMsg,
            confirmButtonColor: '#0F1E4D'
          });
        } else {
          GTMS.alert(errorMsg);
        }
      }
    });
  });
});
</script>

<style>
.enviro-doc-row.row-dragover {
  background-color: #f0fdf4 !important;
  outline: 2px dashed #16a34a !important;
  outline-offset: -2px;
}
</style>
<script>
// Step 5 Interactive AJAX Upload, Drag & Drop, and Removal for Environmental B1 Dossier
document.addEventListener('DOMContentLoaded', function() {
  const CSRF_TOKEN = '{{ csrf_token() }}';

  document.querySelectorAll('.enviro-doc-row').forEach(function(row) {
    const fileInput = row.querySelector('.row-file-input');
    const uploadBtn = row.querySelector('.btn-upload-item');
    const removeBtn = row.querySelector('.btn-remove-item');

    if (uploadBtn && fileInput) {
      uploadBtn.addEventListener('click', function(e) {
        e.preventDefault();
        fileInput.click();
      });
    }

    if (fileInput) {
      fileInput.addEventListener('change', function() {
        if (this.files && this.files.length > 0) {
          uploadEnviroRowFile(row, this.files[0]);
        }
      });
    }

    // Drag and Drop
    ['dragenter', 'dragover'].forEach(function(eventName) {
      row.addEventListener(eventName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        row.classList.add('row-dragover');
      }, false);
    });

    ['dragleave', 'dragend', 'drop'].forEach(function(eventName) {
      row.addEventListener(eventName, function(e) {
        e.preventDefault();
        e.stopPropagation();
        row.classList.remove('row-dragover');
      }, false);
    });

    row.addEventListener('drop', function(e) {
      const dt = e.dataTransfer;
      if (!dt || !dt.files || dt.files.length === 0) return;
      if (dt.files.length > 1) {
        const title = 'Only one file allowed';
        const text = 'You dropped ' + dt.files.length + ' files. Each document takes one file, so nothing was uploaded. Drop one file at a time.';
        if (window.Swal) Swal.fire({ icon: 'warning', title: title, text: text, confirmButtonText: 'OK', confirmButtonColor: '#0F1E4D' });
        else GTMS.alert(title + ': ' + text);
        return;
      }
      uploadEnviroRowFile(row, dt.files[0]);
    });

    if (removeBtn) {
      removeBtn.addEventListener('click', function(e) {
        e.preventDefault();
        removeEnviroRowDocument(row);
      });
    }
  });

  function uploadEnviroRowFile(row, file) {
    const uploadUrl = row.getAttribute('data-upload-url');
    const docName = row.getAttribute('data-doc-name') || 'Document';
    const uploadBtn = row.querySelector('.btn-upload-item');
    const origBtnHtml = uploadBtn ? uploadBtn.innerHTML : '';

    if (uploadBtn) {
      uploadBtn.disabled = true;
      uploadBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
    }

    const formData = new FormData();
    formData.append('_token', CSRF_TOKEN);
    formData.append('file', file);
    formData.append('document_name', docName);

    fetch(uploadUrl, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: formData
    })
    .then(function(res) {
      if (!res.ok) {
        return res.json().then(function(j) { throw new Error(j.message || ('Upload failed with status ' + res.status)); });
      }
      return res.json();
    })
    .then(function(data) {
      if (uploadBtn) {
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = '<i class="fa fa-rotate"></i>';
        uploadBtn.title = 'Re-upload File';
      }

      if (data.status === 1 || data.success) {
        if (window.updateFolderUploadCount) window.updateFolderUploadCount(row, true);
        const isZip = data.is_zip || (data.file_name && data.file_name.toLowerCase().endsWith('.zip'));
        const fileCell = row.querySelector('.col-file-cell .file-cell-wrapper');
        const sizeStr = data.file_size ? '(' + data.file_size + ')' : '';

        if (fileCell) {
          const badgeHtml = isZip
            ? '<span class="badge bg-warning text-dark d-inline-flex align-items-center gap-1 py-1 px-2 doc-file-badge"><i class="fa fa-file-zipper"></i> <span class="file-name-text">' + (data.file_name || 'Archive.zip') + '</span> <small class="opacity-75">' + sizeStr + '</small></span>'
            : '<span class="badge bg-success-subtle text-success border border-success-subtle d-inline-flex align-items-center gap-1 py-1 px-2 doc-file-badge"><i class="fa fa-circle-check text-success"></i> <span class="file-name-text">' + (data.file_name || 'Document') + '</span> <small class="text-muted">' + sizeStr + '</small></span>';
          const downloadBtnHtml = data.doc_id ? '<a href="/eviron/documents/' + data.doc_id + '/download" class="btn-action-icon ms-1 btn-download-file" title="Download File" style="background:#f8fafc; color:#3b82f6; border-color:#cbd5e1; width:26px; height:26px; display:inline-flex; align-items:center; justify-content:center; text-decoration:none;"><i class="fa fa-download" style="font-size:0.75rem;"></i></a>' : '';
          fileCell.innerHTML = '<div class="d-flex align-items-center gap-1">' + badgeHtml + downloadBtnHtml + '</div>';
        }

        // Status badge
        const statusBadge = row.querySelector('.col-status-cell .status-badge');
        if (statusBadge) {
          statusBadge.className = 'badge bg-primary text-white status-badge';
          statusBadge.textContent = 'Uploaded';
        }

        // Uploaded at
        const uploadedAtCell = row.querySelector('.col-uploaded-at');
        if (uploadedAtCell) {
          uploadedAtCell.textContent = 'Just now';
        }

        // View button
        const viewBtn = row.querySelector('.btn-view-item');
        if (viewBtn) {
          viewBtn.classList.remove('d-none');
          viewBtn.style.removeProperty('display');
          viewBtn.href = data.file_url || '#';
          viewBtn.setAttribute('data-file-url', data.file_url || '');
          viewBtn.setAttribute('data-file-name', data.file_name || '');
          viewBtn.setAttribute('data-file-size', data.file_size || '');
          viewBtn.setAttribute('data-doc-name', docName);
          viewBtn.setAttribute('data-is-zip', isZip ? '1' : '0');
        }

        // Remove button
        const removeBtn = row.querySelector('.btn-remove-item');
        if (removeBtn) {
          removeBtn.classList.remove('d-none');
          removeBtn.style.removeProperty('display');
        }

        // Review button
        const reviewBtn = row.querySelector('.btn-review-doc');
        if (reviewBtn) {
          reviewBtn.classList.remove('d-none');
          reviewBtn.style.removeProperty('display');
        }

        if (window.toastr) {
          toastr.success('Document "' + (data.file_name || docName) + '" uploaded successfully!');
        }
      } else {
        GTMS.alert(data.message || 'Upload failed.');
      }
    })
    .catch(function(err) {
      if (uploadBtn) {
        uploadBtn.disabled = false;
        uploadBtn.innerHTML = origBtnHtml;
      }
      GTMS.alert('Upload error: ' + err.message);
    });
  }

  async function removeEnviroRowDocument(row) {
    if (!await GTMS.confirm('Are you sure you want to remove this attached document?')) {
      return;
    }

    const removeUrl = row.getAttribute('data-remove-url');
    const docName = row.getAttribute('data-doc-name') || 'Document';
    const removeBtn = row.querySelector('.btn-remove-item');
    const origBtnHtml = removeBtn ? removeBtn.innerHTML : '';

    if (removeBtn) {
      removeBtn.disabled = true;
      removeBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>';
    }

    const formData = new FormData();
    formData.append('_token', CSRF_TOKEN);

    fetch(removeUrl, {
      method: 'POST',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      },
      body: formData
    })
    .then(function(res) {
      if (!res.ok) {
        return res.json().then(function(j) { throw new Error(j.message || ('Remove failed with status ' + res.status)); });
      }
      return res.json();
    })
    .then(function(data) {
      if (removeBtn) {
        removeBtn.disabled = false;
        removeBtn.innerHTML = origBtnHtml;
        removeBtn.classList.add('d-none');
        removeBtn.style.setProperty('display', 'none', 'important');
      }

      if (data.status === 1 || data.success) {
        if (window.updateFolderUploadCount) window.updateFolderUploadCount(row, false);
        const fileInput = row.querySelector('.row-file-input');
        if (fileInput) fileInput.value = '';

        const fileCell = row.querySelector('.col-file-cell .file-cell-wrapper');
        if (fileCell) {
          fileCell.innerHTML = '<span class="text-dark small file-empty-placeholder">— Not uploaded —</span> ' + (window.GTMS_DROP_HINT || '');
        }

        const statusBadge = row.querySelector('.col-status-cell .status-badge');
        if (statusBadge) {
          statusBadge.className = 'badge bg-secondary text-white status-badge';
          statusBadge.textContent = 'Pending';
        }

        const uploadedAtCell = row.querySelector('.col-uploaded-at');
        if (uploadedAtCell) {
          uploadedAtCell.textContent = '—';
        }

        const uploadBtn = row.querySelector('.btn-upload-item');
        if (uploadBtn) {
          uploadBtn.innerHTML = '<i class="fa fa-upload"></i>';
          uploadBtn.title = 'Upload File';
        }

        const viewBtn = row.querySelector('.btn-view-item');
        if (viewBtn) {
          viewBtn.classList.add('d-none');
          viewBtn.style.setProperty('display', 'none', 'important');
        }
        const reviewBtn = row.querySelector('.btn-review-doc');
        if (reviewBtn) {
          reviewBtn.classList.add('d-none');
          reviewBtn.style.setProperty('display', 'none', 'important');
        }

        if (window.toastr) {
          toastr.success('Document "' + docName + '" removed successfully.');
        }
      } else {
        GTMS.alert(data.message || 'Remove failed.');
      }
    })
    .catch(function(err) {
      if (removeBtn) {
        removeBtn.disabled = false;
        removeBtn.innerHTML = origBtnHtml;
      }
      GTMS.alert('Remove error: ' + err.message);
    });
  }

  // Move to DGPS Survey handler
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-trigger-move-dgps');
    if (!btn) return;
    e.preventDefault();

    const actionUrl = btn.getAttribute('data-action') || '{{ route("eviron.moveToDgps", $project->id) }}';
    const projCode = btn.getAttribute('data-code') || '{{ $project->project_code }}';

    const proceedWithMove = function() {
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Promoting...';

      fetch(actionUrl, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': CSRF_TOKEN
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
                  (data.already_moved ? 'Environment Project is already linked to <strong>DGPS Land Survey</strong>.' : 'Environment Clearance successfully transitioned to <strong>DGPS Land Survey</strong> domain queue.') +
                '</div>' +
                '<div class="p-2 px-3 rounded mb-2" style="background:#f8fafc; border:1px solid #e2e8f0; font-size:0.8rem;">' +
                  '<div class="d-flex justify-content-between mb-1">' +
                    '<span class="text-muted">Universal Common ID:</span>' +
                    '<strong class="font-monospace text-primary">' + (data.common_id || '{{ $project->common_id ?: "GTMS-2026-XXXX" }}') + '</strong>' +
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
                  '<i class="bi bi-info-circle me-1"></i> You will remain on this Environment Clearance Dossier. Page will reload to update status.' +
                '</div>' +
              '</div>';

            Swal.fire({
              icon: 'success',
              title: data.already_moved ? 'Linked to DGPS Survey' : 'Moved to DGPS Land Survey',
              html: alertHtml,
              showCancelButton: true,
              confirmButtonText: '<i class="bi bi-check2 me-1"></i> Stay on EC Dossier',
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
                '<p>Promote Environment Project <strong>' + projCode + '</strong> and issued EC statutory deliverables to the <strong>DGPS Department</strong> for geodetic boundary demarcation.</p>' +
                '<ul class="text-muted ps-3 mb-0">' +
                  '<li>Auto-creates DGPS Survey Dossier with sequential tracking code</li>' +
                  '<li>Carries over Applicant entity, concession extent & location</li>' +
                  '<li>Clones issued EC Certificate & coordinates</li>' +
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
<script>
// Report approval tick (B1 ToR / B2): copies the Report files to Signed Reports, then reloads
document.addEventListener('change', async function (e) {
  const box = e.target.closest('#envReportApproval');
  if (!box) return;
  const approved = box.checked;
  box.disabled = true;
  try {
    const res = await fetch(box.dataset.url, {
      method: 'POST',
      headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ approved: approved }),
    });
    const data = await res.json().catch(function () { return {}; });
    if (!res.ok || !data.status) throw new Error((data.errors && Object.values(data.errors)[0] && Object.values(data.errors)[0][0]) || data.message || 'Could not save the approval.');
    try {
      sessionStorage.setItem('gtmsEnvReportApproval', data.message || 'Saved.');
      // after the reload, open Signed Reports (approved) or Report (approval removed)
      sessionStorage.setItem('gtmsEnvReportTab', approved ? box.dataset.signedTab : box.dataset.reportTab);
    } catch (er) {}
    const u = new URL(window.location.href);
    window.location.href = u.toString();
  } catch (err) {
    box.checked = !approved;
    box.disabled = false;
    if (window.GTMS && GTMS.toast) GTMS.toast('error', err.message); else GTMS.alert(err.message);
  }
});
(function () {
  let msg = null, tab = null;
  try {
    msg = sessionStorage.getItem('gtmsEnvReportApproval'); sessionStorage.removeItem('gtmsEnvReportApproval');
    tab = sessionStorage.getItem('gtmsEnvReportTab'); sessionStorage.removeItem('gtmsEnvReportTab');
  } catch (e) {}
  if (!msg) return;
  const show = function () {
    const t = tab && document.querySelector('.admin-tab[data-target="' + tab + '"]');
    if (t) { t.click(); t.scrollIntoView({ block: 'nearest' }); }
    if (window.GTMS && GTMS.toast) GTMS.toast('success', msg); else if (window.toastr) toastr.success(msg);
  };
  // after every other script has bound the tab clicks
  if (document.readyState === 'complete') setTimeout(show, 0); else window.addEventListener('load', function () { setTimeout(show, 0); });
})();
</script>
@endsection
