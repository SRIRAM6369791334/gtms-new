@extends('layouts.app')
@section('title', 'NABET Accreditation Workflow | GTMS')

@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="/css/nabet-ui.css?v=7" rel="stylesheet">
@endpush

@section('main_content')
@include('layouts.partials.workspace_theme')
<div class="content-body gtms-workspace default-height">
  <div class="container-fluid">
    <div id="gtms-nabet-page" class="lz-page nabet-page">

      {{-- Top Breadcrumb & Module Title Bar --}}
      <div class="nabet-top-bar">
        <div>
          <ul class="nabet-breadcrumb">
            <li><a href="{{ url('/dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li><a href="{{ route('nabet.directory') }}">NABET Accreditation</a></li>
            <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
            <li class="fw-semibold text-dark">10-Step Application Wizard</li>
          </ul>
          <h4 class="fw-bold text-dark mb-0 mt-1">GTMS NABET Infographic Module</h4>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end ms-auto">
          <a href="{{ route('nabet.directory') }}" class="btn btn-outline-secondary btn-sm px-3 fw-semibold">
            <i class="bi bi-list-ul me-1"></i>Directory
          </a>
          <a href="{{ $application ? route('nabet.show', ['id' => $application->id]) : '#' }}" id="btn_top_view_dossier" class="btn btn-outline-primary btn-sm px-3 fw-semibold {{ $application ? '' : 'd-none' }}">
            <i class="bi bi-journal-bookmark me-1"></i>View Dossier
          </a>
          <span class="nabet-ui-badge" id="nabet_app_no_badge"><i class="bi bi-award"></i> {{ $application ? $application->application_no : 'New Application Draft' }}</span>
        </div>
      </div>

      {{-- Persistent Selected Category Strip (Visible across all 10 steps) --}}
      <div class="nabet-category-strip" id="nabet_category_strip">
        <div class="nabet-cat-strip-left">
          <div class="nabet-cat-strip-icon"><i class="bi bi-award-fill"></i></div>
          <div class="min-w-0">
            <div class="nabet-cat-strip-eyebrow">Active Accreditation Category</div>
            <div class="nabet-cat-strip-name text-truncate" id="strip_selected_category">QCI–NABET EIA Consultant Organization</div>
          </div>
        </div>
        <div class="nabet-cat-strip-right">
          <span class="nabet-step-pill" id="strip_step_indicator"><i class="bi bi-signpost-split"></i> Step 1 of 10</span>
          <button type="button" class="nabet-change-cat-btn" id="btn_jump_step1">
            <i class="bi bi-arrow-left-right me-1"></i>Change Category
          </button>
        </div>
      </div>

      {{-- 10-Step Progress Indicator (Native GTMS Stepper Standard) --}}
      <div class="step-progress nabet-stepper" id="nabet_stepper" role="tablist" aria-label="NABET 10-step workflow">
        <div class="sp-step active" data-step-target="1"><div class="circ">1</div><div class="sp-label">Category</div></div>
        <div class="sp-step" data-step-target="2"><div class="circ">2</div><div class="sp-label">Organization</div></div>
        <div class="sp-step" data-step-target="3"><div class="circ">3</div><div class="sp-label">Assessment</div></div>
        <div class="sp-step" data-step-target="4"><div class="circ">4</div><div class="sp-label">Documents</div></div>
        <div class="sp-step" data-step-target="5"><div class="circ">5</div><div class="sp-label">NC &amp; Replies</div></div>
        <div class="sp-step" data-step-target="6"><div class="circ">6</div><div class="sp-label">Repository</div></div>
        <div class="sp-step" data-step-target="7"><div class="circ">7</div><div class="sp-label">Invoice Docs</div></div>
        <div class="sp-step" data-step-target="8"><div class="circ">8</div><div class="sp-label">Payment</div></div>
        <div class="sp-step" data-step-target="9"><div class="circ">9</div><div class="sp-label">Certificates</div></div>
        <div class="sp-step" data-step-target="10"><div class="circ">10</div><div class="sp-label">Preview</div></div>
      </div>

      {{-- ALL 10 STEPS --}}
      @include('pages.nabet.partials.step1_category')
      @include('pages.nabet.partials.step2_organization')
      @include('pages.nabet.partials.step3_assessment')
      @include('pages.nabet.partials.step4_documents')
      @include('pages.nabet.partials.step5_nc_replies')
      @include('pages.nabet.partials.step6_repository')
      @include('pages.nabet.partials.step7_invoice_docs')
      @include('pages.nabet.partials.step8_payment')
      @include('pages.nabet.partials.step7_results')
      @include('pages.nabet.partials.step9_preview')

    </div>
  </div>
</div>

{{-- Reusable Modals --}}
@include('pages.nabet.partials.modals')
@endsection

@push('scripts')
<script>window.NABET_BOOTSTRAP = @json($bootstrap ?? null);</script>
<script src="/js/nabet-ui.js?v=17"></script>
@endpush
