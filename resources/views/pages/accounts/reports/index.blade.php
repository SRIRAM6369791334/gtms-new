@extends('layouts.app')

@section('title', 'Financial Reports & Transaction Reconciliation • GTMS Accounts')

@push('styles')
@include('pages.accounts.partials.theme')
<style>
    .report-table thead th {
        background-color: #F8FAFC;
        color: #334155;
        font-weight: 600;
        font-size: 0.82rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--ct-border);
        padding: 12px 14px;
    }
    .report-table tbody td {
        padding: 12px 14px;
        vertical-align: middle;
        font-size: 0.88rem;
    }
    .badge-mode {
        font-size: 0.75rem;
        padding: 4px 8px;
        border-radius: 6px;
        font-weight: 600;
    }
    .badge-cash { background-color: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
    .badge-neft { background-color: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
    .badge-cheque { background-color: #fefce8; color: #a16207; border: 1px solid #fef08a; }
    .badge-upi { background-color: #f0fdf4; color: #15803d; border: 1px solid #bbf7d0; }
    .badge-other { background-color: #faf5ff; color: #7e22ce; border: 1px solid #e9d5ff; }

    .reports-page {
        --report-gap: clamp(.85rem, 1.7vw, 1.25rem);
        --report-inset: clamp(.85rem, 2vw, 1.35rem);
    }
    .reports-page .report-layout { container-type: inline-size; padding-inline: var(--report-inset); }
    .reports-page.accounts-dashboard .accounts-heading {
        gap: .85rem;
        margin: 0 0 var(--report-gap) !important;
        padding: var(--report-inset);
        border: 1px solid var(--accounts-edge);
        border-radius: 16px;
        background: var(--proforma-gradient), var(--accounts-surface);
    }
    .reports-page .accounts-heading > div { flex: 1 1 24rem; min-width: 0; width: auto; padding: 0; margin: 0 !important; }
    .reports-page .accounts-heading h4 { display: flex; align-items: center; gap: .65rem; }
    .reports-page .accounts-heading h4 i { margin-inline-end: 0 !important; }
    .reports-page .welcome-text > span { display: block; margin-top: .35rem; }
    .reports-page .report-actions { gap: .55rem !important; }
    .reports-page .accounts-heading .report-actions .btn {
        display: inline-flex;
        align-items: center;
        min-height: 42px;
        border-radius: 9px;
    }
    .reports-page .report-metrics {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: var(--report-gap);
        margin: 0 0 var(--report-gap) !important;
    }
    .reports-page .report-metrics > div { width: auto; min-width: 0; padding: 0; margin: 0; }
    @container (min-width: 32rem) { .reports-page .report-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @container (min-width: 62rem) { .reports-page .report-metrics { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    @container (max-width: 48rem) { .reports-page .report-actions { justify-content: flex-start !important; } }
    .reports-page .card-kpi { --metric-tone: 13 148 136; --report-icon-bg: var(--proforma-mint); --report-icon-ink: var(--proforma-mint-ink); }
    .reports-page .card-kpi.accounts-tone-green { --metric-tone: 16 185 129; }
    .reports-page .card-kpi.accounts-tone-violet { --metric-tone: 124 58 237; --report-icon-bg: var(--proforma-lavender); --report-icon-ink: var(--proforma-lavender-ink); }
    .reports-page .card-kpi.accounts-tone-red { --metric-tone: 220 38 38; --report-icon-bg: #ffe4ed; --report-icon-ink: #9d174d; }
    .reports-page.accounts-dashboard .card-kpi .card-body { padding: var(--report-inset) !important; }
    .reports-page .card-kpi .card-body > div { gap: .55rem; }
    .reports-page .card-kpi .financial-number { overflow-wrap: anywhere; font-size: clamp(1.12rem, 1.5vw, 1.45rem) !important; }
    .reports-page.accounts-dashboard .card-kpi .rounded-circle:has(> i) { background: var(--report-icon-bg) !important; }
    .reports-page.accounts-dashboard .card-kpi .rounded-circle > i { color: var(--report-icon-ink) !important; }
    .reports-page :is(.report-efficiency, .gviz-root, .accounts-filters) { margin-bottom: var(--report-gap) !important; }
    .reports-page :is(.report-efficiency, .accounts-filters) > .card-body { padding: var(--report-inset) !important; }
    .reports-page .report-efficiency .report-legend { display: flex; flex-wrap: wrap; gap: .35rem .75rem; }
    .reports-page .report-efficiency .report-legend > span { margin-inline-end: 0 !important; }
    .reports-page .gviz-root .gviz-head,
    .reports-page :is(.accounts-filters, .report-register) .card-header { background: var(--proforma-gradient), var(--accounts-surface) !important; }
    .reports-page .gviz-root :is(.gviz-head, .gviz-grid) { padding-inline: var(--report-inset); }
    .reports-page .gviz-root .gviz-grid { gap: var(--report-gap); }
    .reports-page .gviz-root .gviz-breakdown { margin: var(--report-gap) var(--report-inset) var(--report-inset); }
    .reports-page .gviz-root .gviz-panel { padding: var(--report-inset); }
    .reports-page .gviz-root .gviz-tile { background: var(--proforma-gradient), var(--gv-surface); }
    .reports-page .gviz-root .gviz-seg button.active { background: var(--proforma-lavender); color: var(--proforma-lavender-ink); }
    .reports-page .gviz-root .gviz-scope { max-width: 100%; white-space: normal; overflow-wrap: anywhere; }
    .reports-page .report-filters { --bs-gutter-x: .85rem; --bs-gutter-y: .85rem; }
    .reports-page .report-filters .form-label { margin-bottom: .4rem; }
    .reports-page .report-filters :is(.form-control, .form-select, .select2-selection--single, .btn) { min-height: 42px; }
    .reports-page .report-filters > div { min-width: 0; }
    .reports-page .report-register .card-header { gap: .65rem; }
    .reports-page .report-register .card-footer { flex-wrap: wrap; gap: .65rem; }
    .reports-page .report-register .pagination { flex-wrap: wrap; margin-bottom: 0; }
    .reports-page .report-table { min-width: 54rem; }
    .reports-page .report-table th { line-height: 1.35; background: var(--accounts-row); }
    .reports-page .report-table :is(th, td) { padding: .7rem clamp(.55rem, .95vw, .85rem); }
    .reports-page .account-mobile-card { padding: .85rem; background: var(--proforma-gradient), var(--accounts-row); }
    .reports-page.accounts-dashboard :is(button, a.btn, a.page-link, .chip-remove-btn) {
        transition: translate .22s ease, box-shadow .22s ease, background-color .18s ease, border-color .18s ease;
    }
    .reports-page.accounts-dashboard .btn:hover { transform: none; }
    .reports-page :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card) {
        position: relative;
        isolation: isolate;
        transition: translate .2s ease, box-shadow .2s ease, border-color .2s ease;
    }
    .reports-page :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card)::before {
        content: '';
        position: absolute;
        z-index: -1;
        inset: 0;
        border-radius: inherit;
        background:
            var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat,
            radial-gradient(ellipse at top right, rgb(var(--metric-tone, 124 58 237) / .24), transparent 76%);
        opacity: 0;
        pointer-events: none;
    }
    @media (hover: hover) {
        .reports-page.accounts-dashboard :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card):hover {
            transform: none;
            border-color: rgb(var(--metric-tone, 124 58 237) / .4) !important;
            box-shadow: 0 12px 25px -10px rgb(var(--metric-tone, 124 58 237) / .4) !important;
        }
        .reports-page :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card):hover::before { opacity: 1; }
    }
    @media (hover: hover) and (prefers-reduced-motion: no-preference) {
        .reports-page :is(.card-kpi, .gviz-tile, .account-mobile-card):hover { translate: 0 -3px; }
        .reports-page :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card)::before { transition: opacity .2s ease; }
        .reports-page :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card):hover::before { --hover-light-from: var(--hover-light-start), center; background-position: var(--hover-light-end), center; animation: hover-light-enter var(--hover-light-motion); }
    }
    @media (prefers-reduced-motion: reduce) {
        .reports-page :is(.card-kpi, .report-efficiency, .gviz-tile, .gviz-panel, .accounts-filters, .account-mobile-card, button, a.btn, a.page-link) { transition: none !important; }
    }
    #detailedChartModal {
        --chart-inset: clamp(.85rem, 2vw, 1.35rem);
        --chart-gradient: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
    }
    #detailedChartModal .modal-content { max-height: calc(100dvh - 2 * var(--bs-modal-margin, .5rem)); border-radius: 16px !important; }
    #detailedChartModal :is(.modal-header, .modal-body) { padding: var(--chart-inset) !important; background: var(--chart-gradient), var(--paper-raised, #fff) !important; }
    #detailedChartModal .modal-title { color: var(--navy-950) !important; }
    #detailedChartModal .modal-title i { padding: .45rem; border-radius: 7px; background: #def5ee; color: #0f6656 !important; }
    #detailedChartModal #modal_chart_subtitle { color: var(--ink-500) !important; }
    #detailedChartModal .btn-close { flex-shrink: 0; filter: none; }
    body[data-theme-version="dark"] #detailedChartModal .btn-close { filter: invert(1); }
    #detailedChartModal .modal-body { overflow: auto; }
    #detailedChartModal .modal-footer { gap: .6rem; padding: .75rem var(--chart-inset) !important; }
    #detailedChartModal #modal_chart_table { min-width: 33rem; }
</style>
@endpush

@section('main_content')

@include('pages.accounts.partials.dashboard_theme')
@include('pages.accounts.quotations.button_effects')
@include('pages.accounts.partials.receipt_popup_theme')

<div class="content-body accounts-dashboard account-button-effects reports-page">
    <div class="container-fluid report-layout">
        <!-- Page Title & Top Actions -->
        <div class="row page-titles mb-4 accounts-heading">
            <div class="col-sm-6 p-md-0 d-flex align-items-center">
                <div class="welcome-text">
                    <h4 class="mb-0 fw-bold text-dark">
                        <i class="fas fa-chart-line text-primary me-2"></i>Financial Reports &amp; Reconciliation
                    </h4>
                    <span class="text-dark small">Centralized financial dashboard, multi-parametric statutory filtering &amp; audit-ready CSV exports.</span>
                </div>
            </div>
            <div class="col-sm-6 p-md-0 justify-content-sm-end d-flex report-actions">
                <button type="button" class="btn btn-success shadow-sm" data-bs-toggle="modal" data-bs-target="#reportsExportModal">
                    <i class="fas fa-file-export me-1"></i> Export Report
                </button>
                @can('account.create')
                <a href="{{ route('accounts.payments.create') }}" class="btn btn-navy shadow-sm">
                    <i class="fas fa-cash-register me-1"></i> Collect Payment
                </a>
                @endcan
                <a href="{{ route('accounts.ledger.index') }}" class="btn btn-outline-primary shadow-sm">
                    <i class="fas fa-book-open me-1"></i> Customer Ledger
                </a>
            </div>
        </div>

        <!-- KPI Summary Cards Grid -->
        <div class="row report-metrics mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="card card-kpi border-0 shadow-sm h-100">
                    <div class="card-body p-4 text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-white-50 text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Collected (All-Time)</div>
                                <div class="fs-4 fw-bold mt-1 text-white financial-number">&#8377; {{ inr($kpis['total_collected']) }}</div>
                                <div class="small text-white-50 mt-1">Total verified revenue</div>
                            </div>
                            <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background: rgba(255,255,255,0.12); width: 50px; height: 50px;">
                                <i class="fas fa-coins fs-4 text-white"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="card card-kpi accounts-tone-green border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Month-to-Date (MTD)</div>
                                <div class="fs-4 fw-bold mt-1 text-success financial-number">&#8377; {{ inr($kpis['mtd_collected']) }}</div>
                                <div class="small text-muted mt-1">Collections for {{ date('F Y') }}</div>
                            </div>
                            <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background: #ecfdf5; width: 50px; height: 50px;">
                                <i class="fas fa-calendar-check fs-4 text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="card card-kpi accounts-tone-red border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Outstanding Receivables</div>
                                <div class="fs-4 fw-bold mt-1 text-danger financial-number">&#8377; {{ inr($kpis['total_outstanding']) }}</div>
                                <div class="small text-muted mt-1">Pending statutory dues</div>
                            </div>
                            <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background: #fef2f2; width: 50px; height: 50px;">
                                <i class="fas fa-hand-holding-usd fs-4 text-danger"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="card card-kpi accounts-tone-violet border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <div class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem; letter-spacing: 0.5px;">Quotations Pipeline</div>
                                <div class="fs-4 fw-bold mt-1 text-primary financial-number">&#8377; {{ inr($kpis['quotations_value']) }}</div>
                                <div class="small text-muted mt-1">{{ $kpis['quotations_count'] }} {{ \Illuminate\Support\Str::plural('quotation', $kpis['quotations_count']) }}@if(!empty($kpis['quotations_by_status'])) · {{ collect($kpis['quotations_by_status'])->map(fn ($c, $s) => $c . ' ' . str_replace('_', ' ', $s))->implode(', ') }}@endif</div>
                            </div>
                            <div class="rounded-circle p-3 d-flex align-items-center justify-content-center" style="background: #eff6ff; width: 50px; height: 50px;">
                                <i class="fas fa-file-invoice fs-4 text-primary"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Realization & Collection Efficiency Progress (P3.2) -->
        <div class="card report-efficiency border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-body p-3">
                @php
                    $totalDemand = (float) $kpis['total_collected'] + (float) $kpis['total_outstanding'];
                    $realizationPct = $totalDemand > 0 ? min(100, round(($kpis['total_collected'] / $totalDemand) * 100, 1)) : 100;
                @endphp
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-2 gap-2">
                    <div>
                        <span class="fw-bold text-dark small text-uppercase" style="letter-spacing: 0.5px;">
                            <i class="fas fa-chart-pie text-primary me-1"></i> Revenue Realization &amp; Collection Efficiency
                        </span>
                        <span class="badge bg-success-subtle text-success ms-2">{{ $realizationPct }}% Realized</span>
                    </div>
                    <div class="small fw-semibold report-legend">
                        <span class="text-success me-3"><i class="fas fa-circle fa-xs me-1"></i> Collected: ₹ {{ inr($kpis['total_collected']) }}</span>
                        <span class="text-danger"><i class="fas fa-circle fa-xs me-1"></i> Outstanding: ₹ {{ inr($kpis['total_outstanding']) }}</span>
                    </div>
                </div>
                <div class="progress" style="height: 10px; border-radius: 6px; background-color: #FEE2E2;">
                    <div class="progress-bar bg-success progress-bar-striped progress-bar-animated" role="progressbar"
                         style="width: {{ $realizationPct }}%; border-radius: 6px;" aria-valuenow="{{ $realizationPct }}" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
            </div>
        </div>

        <!-- Visual Analytics: trend + highlights + ranked breakdown -->
        @php
            $sc = $analytics['scope'];
            $breakdowns = [
                'district' => ['District', 'fa-map-marker-alt', $analytics['district']['table'], 'district_name'],
                'user'     => ['Collector', 'fa-user-check', $analytics['user']['table'], 'staff_name'],
                'module'   => ['Module', 'fa-layer-group', $analytics['module']['table'], 'module_name'],
                'mode'     => ['Payment mode', 'fa-credit-card', $analytics['mode']['table'], 'mode_name'],
            ];
            $topOf = fn ($rows, $nameKey) => $rows ? $rows[0][$nameKey] : '—';
            $weekRows = collect($analytics['week']['table']);
            $bestWeek = $weekRows->sortByDesc('amount')->first();
            $avgTicket = $sc['count'] > 0 ? $sc['total'] / $sc['count'] : 0;
        @endphp
        <section class="card border-0 shadow-sm mb-4 gviz-root" aria-labelledby="gviz_title">
            <div class="gviz-head">
                <div class="min-w-0">
                    <h5 class="gviz-title mb-1" id="gviz_title">Collection Analytics</h5>
                    <div class="gviz-sub">Receipts and amounts paid in applications · follows the filters below</div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="gviz-scope {{ $sc['filtered'] ? 'is-filtered' : '' }}" title="Receipts these charts use">
                        <i class="fas {{ $sc['filtered'] ? 'fa-filter' : 'fa-globe-asia' }} me-1"></i>{{ $sc['label'] }}
                    </span>
                    @if($sc['filtered'])
                        <a href="{{ route('accounts.reports.index') }}" class="gviz-link">Clear filters</a>
                    @endif
                </div>
            </div>

            <div class="gviz-grid">
                {{-- Trend --}}
                <div class="gviz-panel gviz-trend">
                    <div class="gviz-panel-head">
                        <div>
                            <div class="gviz-panel-title">Collections trend</div>
                            <div class="gviz-panel-sub" id="gviz_trend_sub">Last 8 weeks, Monday to Sunday</div>
                        </div>
                        <div class="gviz-seg" role="tablist" aria-label="Trend period">
                            <button type="button" class="active" data-trend="week" role="tab" aria-selected="true">Weekly</button>
                            <button type="button" data-trend="yoy" role="tab" aria-selected="false">Monthly · {{ $analytics['yoy']['prev_year'] }} vs {{ $analytics['yoy']['curr_year'] }}</button>
                        </div>
                    </div>
                    <div id="gviz_trend_chart" class="gviz-chart"></div>
                    <div class="gviz-panel-foot">
                        <button type="button" class="gviz-link btn-view-more-chart" data-chart="week" id="gviz_trend_more">
                            <i class="fas fa-table me-1"></i>View data table
                        </button>
                    </div>
                </div>

                {{-- Highlights --}}
                <div class="gviz-tiles">
                    <div class="gviz-tile">
                        <div class="gviz-tile-k">Collected</div>
                        <div class="gviz-tile-v">₹ {{ inr($sc['total']) }}</div>
                        <div class="gviz-tile-s">{{ $sc['count'] }} {{ \Illuminate\Support\Str::plural('payment', $sc['count']) }}</div>
                    </div>
                    <div class="gviz-tile">
                        <div class="gviz-tile-k">Average payment</div>
                        <div class="gviz-tile-v">₹ {{ inr($avgTicket) }}</div>
                        <div class="gviz-tile-s">Best week: {{ $bestWeek && $bestWeek['amount'] > 0 ? $bestWeek['label'] : '—' }}</div>
                    </div>
                    <div class="gviz-tile">
                        <div class="gviz-tile-k">Top district</div>
                        <div class="gviz-tile-v gviz-tile-name">{{ $topOf($analytics['district']['table'], 'district_name') }}</div>
                        <div class="gviz-tile-s">{{ $analytics['district']['table'] ? $analytics['district']['table'][0]['share_pct'] . '% of collections' : 'No data' }}</div>
                    </div>
                    <div class="gviz-tile">
                        <div class="gviz-tile-k">Top module</div>
                        <div class="gviz-tile-v gviz-tile-name">{{ $topOf($analytics['module']['table'], 'module_name') }}</div>
                        <div class="gviz-tile-s">{{ $analytics['module']['table'] ? $analytics['module']['table'][0]['share_pct'] . '% of collections' : 'No data' }}</div>
                    </div>
                </div>
            </div>

            {{-- Ranked breakdown --}}
            <div class="gviz-panel gviz-breakdown">
                <div class="gviz-panel-head">
                    <div>
                        <div class="gviz-panel-title">Breakdown</div>
                        <div class="gviz-panel-sub">Ranked by amount collected</div>
                    </div>
                    <div class="gviz-seg" role="tablist" aria-label="Breakdown by">
                        @foreach($breakdowns as $key => [$label, $icon])
                            <button type="button" class="{{ $loop->first ? 'active' : '' }}" data-breakdown="{{ $key }}" role="tab" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                                <i class="fas {{ $icon }} me-1"></i>{{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>

                @foreach($breakdowns as $key => [$label, $icon, $rows, $nameKey])
                    <div class="gviz-rank {{ $loop->first ? '' : 'd-none' }}" data-breakdown-panel="{{ $key }}">
                        @if(empty($rows))
                            <div class="gviz-empty"><i class="fas fa-chart-bar"></i><div>No collections in this scope</div><small>Change the filters below or record a payment.</small></div>
                        @else
                            <div class="gviz-rank-head" aria-hidden="true">
                                <span>{{ $label }}</span><span></span><span class="text-end">Amount</span><span class="text-end">Payments</span><span class="text-end">Share</span>
                            </div>
                            @php $max = max(array_column($rows, 'amount')) ?: 1; @endphp
                            @foreach($rows as $r)
                                <div class="gviz-rank-row" title="{{ $r[$nameKey] }}: ₹ {{ inr($r['amount']) }} from {{ $r['count'] }} {{ \Illuminate\Support\Str::plural('payment', $r['count']) }}, average ₹ {{ inr($r['avg_ticket']) }}">
                                    <span class="gviz-rank-name">{{ $r[$nameKey] }}</span>
                                    <span class="gviz-rank-track"><span class="gviz-rank-bar" style="width: {{ max(2, round($r['amount'] / $max * 100, 1)) }}%"></span></span>
                                    <span class="gviz-num text-end fw-semibold">₹ {{ inr($r['amount']) }}</span>
                                    <span class="gviz-num text-end">{{ $r['count'] }}</span>
                                    <span class="gviz-num text-end">{{ $r['share_pct'] }}%</span>
                                </div>
                            @endforeach
                            <div class="gviz-panel-foot">
                                <button type="button" class="gviz-link btn-view-more-chart" data-chart="{{ $key }}">
                                    <i class="fas fa-expand me-1"></i>Chart &amp; details
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Multi-Parametric Filter Card -->
        <div class="card accounts-filters border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark mb-0">
                    <i class="fas fa-sliders-h text-primary me-2"></i>Multi-Parametric Transaction Filters
                </h6>
                <div class="d-flex gap-2">
                    <div class="d-md-none">
                        <button class="btn btn-xs btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#reportsFilterCollapse" aria-expanded="false">
                            <i class="fas fa-filter me-1"></i> Filters
                        </button>
                    </div>
                    @if(request()->hasAny(['from_date', 'to_date', 'start_date', 'end_date', 'customer_id', 'application_type', 'payment_mode', 'search', 'q']))
                        <a href="{{ route('accounts.reports.index') }}" class="btn btn-xs btn-outline-secondary">
                            <i class="fas fa-times me-1"></i> Clear Filters
                        </a>
                    @endif
                </div>
            </div>
            <div class="collapse d-md-block" id="reportsFilterCollapse">
                <div class="card-body p-4">
                    <form action="{{ route('accounts.reports.index') }}" method="GET" class="row report-filters">
                        <input type="hidden" name="page" value="1">
                        <!-- Date Range -->
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-bold text-muted">From Date</label>
                            <input type="date" name="from_date" class="form-control form-control-sm" value="{{ request('from_date', request('start_date')) }}">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-bold text-muted">To Date</label>
                            <input type="date" name="to_date" class="form-control form-control-sm" value="{{ request('to_date', request('end_date')) }}">
                        </div>

                        <!-- Customer Dropdown -->
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-bold text-muted">Customer / Entity</label>
                            <select name="customer_id" id="reports_customer_id" class="form-select form-select-sm select2-customer">
                                <option value="">All Customers</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" {{ request('customer_id') == $c->id ? 'selected' : '' }}>
                                        {{ $c->company_name ? $c->company_name . ' (' . $c->customer_name . ')' : $c->customer_name }}{{ $c->mimas_no ? ' · ' . $c->mimas_no : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Application Type -->
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-bold text-muted">Statutory Module</label>
                            <select name="application_type" class="form-select form-select-sm">
                                <option value="">All Modules</option>
                                <option value="lease" {{ request('application_type') === 'lease' ? 'selected' : '' }}>Lease Applications</option>
                                <option value="mining" {{ request('application_type') === 'mining' ? 'selected' : '' }}>Mining Plans</option>
                                <option value="environment" {{ request('application_type') === 'environment' ? 'selected' : '' }}>Environmental Clearance</option>
                                <option value="ppt" {{ request('application_type') === 'ppt' ? 'selected' : '' }}>PPT Department</option>
                                <option value="dgps" {{ request('application_type') === 'dgps' ? 'selected' : '' }}>DGPS Survey</option>
                                <option value="drone" {{ request('application_type') === 'drone' ? 'selected' : '' }}>Drone Survey</option>
                                <option value="ec_certificate" {{ request('application_type') === 'ec_certificate' ? 'selected' : '' }}>EC Certificates</option>
                                <option value="ec_compliance" {{ request('application_type') === 'ec_compliance' ? 'selected' : '' }}>EC Compliance</option>
                            </select>
                        </div>

                        <!-- Payment Mode -->
                        <div class="col-md-3 col-sm-6">
                            <label class="form-label small fw-bold text-muted">Payment Mode</label>
                            <select name="payment_mode" class="form-select form-select-sm">
                                <option value="">All Payment Modes</option>
                                <option value="Cash" {{ request('payment_mode') === 'Cash' ? 'selected' : '' }}>Cash</option>
                                <option value="Cheque" {{ request('payment_mode') === 'Cheque' ? 'selected' : '' }}>Cheque</option>
                                <option value="NEFT/RTGS" {{ request('payment_mode') === 'NEFT/RTGS' ? 'selected' : '' }}>NEFT / RTGS</option>
                                <option value="UPI/GPay" {{ request('payment_mode') === 'UPI/GPay' ? 'selected' : '' }}>UPI / GPay</option>
                                <option value="Other" {{ request('payment_mode') === 'Other' ? 'selected' : '' }}>Other</option>
                                <option value="{{ \App\Services\ApplicationCollections::DIRECT_MODE }}" {{ request('payment_mode') === \App\Services\ApplicationCollections::DIRECT_MODE ? 'selected' : '' }}>Recorded in application (no receipt)</option>
                            </select>
                        </div>

                        <!-- Keyword Search -->
                        <div class="col-md-6 col-sm-6">
                            <label class="form-label small fw-bold text-muted">Keyword Search</label>
                            <input type="text" name="search" class="form-control form-control-sm" placeholder="Search by receipt no, UTR, cheque ref, bank name, or customer name..." value="{{ request('search', request('q')) }}">
                        </div>

                        <!-- Filter Actions -->
                        <div class="col-md-3 col-sm-12 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-sm btn-navy flex-grow-1">
                                <i class="fas fa-filter me-1"></i> Apply Filters
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#reportsExportModal" title="Export Filtered Report">
                                <i class="fas fa-file-export"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Active Filter Chips (P0.5) -->
        @include('pages.accounts.partials.filter_chips', ['route' => 'accounts.reports.index', 'customers' => $customers])

        <!-- Filtered Transactions Table -->
        <div class="card report-register border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
            <div class="card-header bg-white py-3 px-4 d-flex justify-content-between align-items-center border-bottom">
                <h5 class="fw-bold text-dark mb-0">
                    <i class="fas fa-receipt text-primary me-2"></i>Payment Collection Audit Trail
                </h5>
                <span class="badge bg-light text-dark border px-3 py-2">
                    Showing {{ $receipts->firstItem() ?? 0 }} to {{ $receipts->lastItem() ?? 0 }} of {{ $receipts->total() }} Records
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive d-none d-md-block">
                    <table class="table table-hover table-sticky report-table mb-0 align-middle">
                        <thead>
                            <tr>
                                <th style="width: 140px;">Receipt No</th>
                                <th style="width: 105px;">Date</th>
                                <th>Customer &amp; Company</th>
                                <th>Module &amp; Reference</th>
                                <th>Payment Mode &amp; Ref</th>
                                <th class="text-end" style="width: 130px;">Amount Paid</th>
                                <th class="text-end" style="width: 130px;">Balance Due</th>
                                <th>Recorded By</th>
                                <th class="text-center" style="width: 120px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($receipts as $receipt)
                                @php
                                    $modeClass = match(strtolower($receipt->payment_mode ?? '')) {
                                        'cash' => 'badge-cash',
                                        'neft/rtgs', 'neft', 'rtgs' => 'badge-neft',
                                        'cheque' => 'badge-cheque',
                                        'upi/gpay', 'upi' => 'badge-upi',
                                        default => 'badge-other',
                                    };
                                @endphp
                                <tr>
                                    <td>
                                        <a href="{{ route('accounts.receipts.show', $receipt->id) }}" class="font-monospace fw-bold text-primary text-decoration-none">
                                            {{ $receipt->receipt_number }}
                                        </a>
                                    </td>
                                    <td class="text-muted fw-semibold">
                                        {{ $receipt->transaction_date ? $receipt->transaction_date->format('d-M-Y') : ($receipt->created_at ? $receipt->created_at->format('d-M-Y') : '—') }}
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark">
                                            @if($receipt->customer)
                                                <a href="{{ route('accounts.ledger.show', $receipt->customer->slug ?: $receipt->customer->id) }}" class="text-dark text-decoration-none">
                                                    {{ $receipt->customer->company_name ?: $receipt->customer->customer_name }}
                                                </a>
                                            @else
                                                <span class="text-muted">N/A</span>
                                            @endif
                                        </div>
                                        @if($receipt->customer?->customer_name && $receipt->customer?->company_name)
                                            <div class="small text-muted">{{ $receipt->customer->customer_name }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border mb-1">
                                            {{ $receipt->application_type ? ucfirst(str_replace('_', ' ', $receipt->application_type)) : 'General' }}
                                        </span>
                                        <div class="small font-monospace text-muted">{{ $receipt->application_reference }}</div>
                                    </td>
                                    <td>
                                        <span class="badge-mode {{ $modeClass }} mb-1 d-inline-block">
                                            {{ $receipt->payment_mode ?? 'Direct' }}
                                        </span>
                                        @if($receipt->reference_number)
                                            <div class="small font-monospace text-muted">Ref: {{ $receipt->reference_number }}</div>
                                        @endif
                                        @if($receipt->bank_name || $receipt->bankAccount)
                                            <div class="small text-muted">{{ $receipt->bank_name ?: $receipt->bankAccount->bank_name }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-bold text-success fs-6 financial-number">
                                        &#8377; {{ inr((float) $receipt->amount_paid) }}
                                    </td>
                                    <td class="text-end fw-semibold financial-number {{ $receipt->balance_due > 0 ? 'text-danger' : 'text-muted' }}">
                                        {{ $receipt->balance_due > 0 ? '₹ ' . inr((float) $receipt->balance_due) : 'Settled' }}
                                    </td>
                                    <td>
                                        <div class="small fw-semibold text-dark">{{ $receipt->creator?->name ?? 'System' }}</div>
                                        @if($receipt->branch)
                                            <div class="small text-muted">{{ $receipt->branch->name ?? $receipt->branch->branch_name }}</div>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm" role="group">
                                            <a href="{{ route('accounts.receipts.print', $receipt->id) }}" target="_blank" class="btn btn-outline-secondary" title="Print Receipt">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="{{ route('accounts.receipts.show', $receipt->id) }}" class="btn btn-outline-primary" title="View Details">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="p-0">
                                        @include('pages.accounts.partials.empty_state', [
                                            'icon' => 'fas fa-receipt',
                                            'title' => 'No Financial Transactions Found',
                                            'desc' => 'No payment receipts match your current filter criteria.',
                                            'resetRoute' => route('accounts.reports.index')
                                        ])
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Responsive Mobile Card View (< 768px) --}}
                <div class="d-md-none p-3">
                    @forelse($receipts as $receipt)
                        <div class="account-mobile-card">
                            <div class="account-mobile-card-header">
                                <div>
                                    <a href="{{ route('accounts.receipts.show', $receipt->id) }}" class="fw-bold text-primary text-decoration-none">
                                        {{ $receipt->receipt_number }}
                                    </a>
                                    <div class="text-muted" style="font-size:0.75rem;">
                                        {{ $receipt->transaction_date ? $receipt->transaction_date->format('d-M-Y') : ($receipt->created_at ? $receipt->created_at->format('d-M-Y') : '—') }} &bull; {{ $receipt->creator?->name ?? 'System' }}
                                    </div>
                                </div>
                                <span class="badge bg-light text-dark border">{{ $receipt->payment_mode ?? 'Direct' }}</span>
                            </div>
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label">Customer:</span>
                                <span class="account-mobile-card-value text-truncate" style="max-width:210px;">{{ $receipt->customer ? ($receipt->customer->company_name ?: $receipt->customer->customer_name) : 'N/A' }}</span>
                            </div>
                            @if($receipt->application_type)
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label">Module:</span>
                                <span class="account-mobile-card-value text-truncate" style="max-width:210px;">{{ ucfirst(str_replace('_', ' ', $receipt->application_type)) }}</span>
                            </div>
                            @endif
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label">Amount Paid:</span>
                                <span class="account-mobile-card-value text-success financial-number fs-6">₹ {{ inr((float) $receipt->amount_paid) }}</span>
                            </div>
                            @if($receipt->balance_due > 0)
                            <div class="account-mobile-card-row">
                                <span class="account-mobile-card-label">Balance Due:</span>
                                <span class="account-mobile-card-value text-danger financial-number small">₹ {{ inr((float) $receipt->balance_due) }}</span>
                            </div>
                            @endif
                            <div class="account-mobile-card-actions">
                                <a href="{{ route('accounts.receipts.show', $receipt->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye me-1"></i> View
                                </a>
                                <a href="{{ route('accounts.receipts.print', $receipt->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-print me-1"></i> Print
                                </a>
                            </div>
                        </div>
                    @empty
                        @include('pages.accounts.partials.empty_state', [
                            'icon' => 'fas fa-receipt',
                            'title' => 'No Financial Transactions Found',
                            'desc' => 'No payment receipts match your current filter criteria.',
                            'resetRoute' => route('accounts.reports.index')
                        ])
                    @endforelse
                </div>
            </div>
            @if($receipts->hasPages())
                <div class="card-footer bg-white py-3 px-4 border-top d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Page {{ $receipts->currentPage() }} of {{ $receipts->lastPage() }}
                    </div>
                    <div>
                        {{ $receipts->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Detailed Chart Deep-Dive Modal (P3.5) --}}
<div class="modal fade" id="detailedChartModal" tabindex="-1" aria-labelledby="detailedChartModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0F1E4D 0%, #1A327E 100%);">
                <div>
                    <h5 class="modal-title fw-bold text-white mb-0" id="detailedChartModalLabel">
                        <i class="fas fa-chart-line text-warning me-2"></i><span id="modal_chart_title">Executive Analytics Deep-Dive</span>
                    </h5>
                    <div class="text-white-50 small mt-1" id="modal_chart_subtitle">Detailed comparative breakdown &amp; metrics</div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                {{-- Metric Controls Bar --}}
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 pb-3 border-bottom gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="small fw-semibold text-muted text-uppercase" style="letter-spacing: 0.5px;">Display Metric:</span>
                        <div class="btn-group btn-group-sm" role="group" aria-label="Metric Switcher">
                            <button type="button" class="btn btn-navy active btn-metric-switch" data-metric="amount">
                                <i class="fas fa-rupee-sign me-1"></i> Revenue Amount (₹)
                            </button>
                            <button type="button" class="btn btn-outline-navy btn-metric-switch" data-metric="count">
                                <i class="fas fa-list-ol me-1"></i> Receipt Count (#)
                            </button>
                        </div>
                    </div>
                    <div id="modal_chart_stat_badge">
                        <span class="badge bg-light text-dark border px-3 py-2 fw-semibold">Loading...</span>
                    </div>
                </div>

                {{-- Standalone Large Interactive Chart --}}
                <div id="modal_chart_render" style="min-height: 360px;"></div>

                {{-- Itemized Tabular Breakdown --}}
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h6 class="fw-bold text-dark mb-0">
                            <i class="fas fa-table text-primary me-2"></i>Itemized Tabular Breakdown &amp; Performance Metrics
                        </h6>
                        <span class="badge bg-light text-dark border" id="modal_chart_table_count">0 Rows</span>
                    </div>
                    <div class="table-responsive" style="max-height: 320px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 0.85rem;" id="modal_chart_table">
                            <thead class="table-light sticky-top" style="font-size: 0.76rem; text-transform: uppercase;">
                                <tr id="modal_chart_table_thead"></tr>
                            </thead>
                            <tbody id="modal_chart_table_tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-0 py-3 px-4 d-flex justify-content-between align-items-center">
                <div class="small text-muted" id="modal_chart_footer_count">
                    GTMS Financial Intelligence Engine
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-success btn-sm" id="btn_modal_export_csv">
                        <i class="fas fa-file-csv me-1"></i> Export Data (CSV)
                    </button>
                    <button type="button" class="btn btn-light btn-sm fw-semibold" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

@include('pages.accounts.partials.export_modal', [
    'id' => 'reportsExportModal',
    'title' => 'Financial Reports & Reconciliation',
    'tableSelector' => 'table.report-table',
    'filename' => 'GTMS_Financial_Report_' . date('Ymd'),
    'serverCsvUrl' => route('accounts.reports.export-csv', request()->all())
])
@include('pages.accounts.partials.live_search_highlight', [
    'input' => 'input[name=search]',
    'rows'  => 'table.report-table > tbody > tr, .account-mobile-card',
])
@include('pages.accounts.partials.date_picker')
@endsection

@push('styles')
<style>
  .gviz-root { --gviz-series-1:#2a78d6; --gv-surface:#ffffff; --gv-soft:#f7f9fc; --gv-line:#e6ebf2; --gv-text:#0f172a; --gv-muted:#64748b; --gv-track:#edf2f8; border-radius:14px; overflow:hidden; }
  #detailedChartModal { --gviz-series-1:#2a78d6; }
  body[data-theme-version="dark"] .gviz-root { --gviz-series-1:#3987e5; --gv-surface:#202020; --gv-soft:#2b2b2b; --gv-line:#363636; --gv-text:#e2e8f0; --gv-muted:#a3a3a3; --gv-track:#333333; }
  body[data-theme-version="dark"] #detailedChartModal { --gviz-series-1:#3987e5; }
  .gviz-root { background:var(--gv-surface); color:var(--gv-text); }
  .gviz-root .min-w-0 { min-width:0; }
  .gviz-head { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; padding:18px 22px; border-bottom:1px solid var(--gv-line); }
  .gviz-title { font-weight:700; font-size:1.05rem; color:var(--gv-text); }
  .gviz-sub, .gviz-panel-sub { color:var(--gv-muted); font-size:.8rem; }
  .gviz-scope { display:inline-flex; align-items:center; padding:5px 10px; border-radius:999px; background:var(--gv-soft); border:1px solid var(--gv-line); font-size:.76rem; font-weight:600; color:var(--gv-text); max-width:420px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .gviz-scope.is-filtered { background:#fff7ed; border-color:#fed7aa; color:#9a3412; }
  body[data-theme-version="dark"] .gviz-scope.is-filtered { background:rgba(234,88,12,.12); border-color:rgba(234,88,12,.35); color:#fdba74; }
  .gviz-link { background:none; border:0; padding:0; color:var(--gviz-series-1); font-size:.8rem; font-weight:600; text-decoration:none; cursor:pointer; }
  .gviz-link:hover { text-decoration:underline; }
  .gviz-grid { display:grid; grid-template-columns:minmax(0,2.2fr) minmax(0,1fr); gap:16px; padding:18px 22px 0; }
  .gviz-panel { background:var(--gv-surface); border:1px solid var(--gv-line); border-radius:12px; padding:16px 18px; min-width:0; }
  .gviz-panel-head { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; margin-bottom:8px; }
  .gviz-panel-title { font-weight:700; font-size:.92rem; color:var(--gv-text); }
  .gviz-panel-foot { display:flex; justify-content:flex-end; padding-top:8px; }
  .gviz-chart { min-height:270px; }
  .gviz-seg { display:inline-flex; flex-wrap:wrap; gap:2px; background:var(--gv-soft); border:1px solid var(--gv-line); border-radius:9px; padding:3px; }
  .gviz-seg button { border:0; background:transparent; color:var(--gv-muted); font-size:.76rem; font-weight:600; padding:5px 10px; border-radius:7px; white-space:nowrap; cursor:pointer; }
  .gviz-seg button:hover { color:var(--gv-text); }
  .gviz-seg button.active { background:var(--gv-surface); color:var(--gv-text); box-shadow:0 1px 2px rgba(15,23,42,.12); }
  .gviz-tiles { display:grid; grid-template-columns:1fr 1fr; gap:12px; align-content:start; }
  .gviz-tile { background:var(--gv-soft); border:1px solid var(--gv-line); border-radius:12px; padding:14px; min-width:0; }
  .gviz-tile-k { color:var(--gv-muted); font-size:.72rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; }
  .gviz-tile-v { font-size:1.15rem; font-weight:700; color:var(--gv-text); margin-top:4px; font-variant-numeric:tabular-nums; overflow-wrap:anywhere; }
  .gviz-tile-name { font-size:.98rem; line-height:1.3; }
  .gviz-tile-s { color:var(--gv-muted); font-size:.74rem; margin-top:4px; }
  .gviz-breakdown { margin:16px 22px 22px; }
  .gviz-rank-head, .gviz-rank-row { display:grid; grid-template-columns:minmax(120px,1.3fr) minmax(80px,2fr) 130px 80px 70px; gap:14px; align-items:center; }
  .gviz-rank-head { color:var(--gv-muted); font-size:.7rem; font-weight:600; text-transform:uppercase; letter-spacing:.04em; padding:6px 0; border-bottom:1px solid var(--gv-line); }
  .gviz-rank-row { padding:10px 0; border-bottom:1px solid var(--gv-line); font-size:.86rem; }
  .gviz-rank-row:last-of-type { border-bottom:0; }
  .gviz-rank-name { font-weight:600; color:var(--gv-text); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
  .gviz-rank-track { display:block; height:10px; background:var(--gv-track); border-radius:4px; overflow:hidden; }
  .gviz-rank-bar { display:block; height:100%; background:var(--gviz-series-1); border-radius:0 4px 4px 0; }
  .gviz-num { font-variant-numeric:tabular-nums; color:var(--gv-text); }
  .gviz-empty { min-height:180px; display:flex; flex-direction:column; align-items:center; justify-content:center; gap:4px; color:var(--gv-muted, #64748b); text-align:center; }
  .gviz-empty i { font-size:1.5rem; opacity:.45; margin-bottom:4px; }
  .gviz-tip { padding:8px 10px; min-width:180px; font-size:12px; }
  .gviz-tip-title { font-weight:700; margin-bottom:6px; }
  .gviz-tip-row { display:flex; align-items:center; gap:6px; line-height:1.6; }
  .gviz-dot { width:8px; height:8px; border-radius:2px; flex:0 0 8px; }
  .gviz-tip-k { color:#64748b; }
  .gviz-tip-v { margin-left:auto; font-weight:600; font-variant-numeric:tabular-nums; }
  body[data-theme-version="dark"] .gviz-tip-k { color:#94a3b8; }
  @media (max-width: 1199px) { .gviz-grid { grid-template-columns:1fr; } .gviz-tiles { grid-template-columns:repeat(4, minmax(0,1fr)); } }
  @media (max-width: 767px) {
    .gviz-head, .gviz-grid { padding-left:16px; padding-right:16px; }
    .gviz-breakdown { margin:16px; }
    .gviz-tiles { grid-template-columns:1fr 1fr; }
    .gviz-rank-head { display:none; }
    .gviz-rank-row { grid-template-columns:1fr auto; gap:6px 12px; }
    .gviz-rank-track { grid-column:1 / -1; grid-row:2; }
    .gviz-rank-row > span:nth-child(4), .gviz-rank-row > span:nth-child(5) { display:none; }
  }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="{{ asset('vendor/apexchart/apexchart.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && jQuery.fn.select2 && $('#reports_customer_id').length) {
            $('#reports_customer_id').select2({
                placeholder: 'All Customers',
                allowClear: true,
                width: '100%'
            });
        }

        // Global Analytics Data injected from FinancialReportController
        const analyticsData = @json($analytics);
        const summaryCharts = {};

        function formatInr(val) {
            return Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function formatCompactInr(val) {
            const num = Number(val || 0);
            if (num >= 10000000) return '₹ ' + (num / 10000000).toFixed(2) + ' Cr';
            if (num >= 100000) return '₹ ' + (num / 100000).toFixed(2) + ' L';
            if (num >= 1000) return '₹ ' + (num / 1000).toFixed(1) + ' k';
            return '₹ ' + num.toFixed(0);
        }

        // ---------------------------------------------------------------
        // Chart system (dataviz): one hue for single-series magnitude,
        // validated blue/orange pair for the 2-series year comparison,
        // light + dark steps, recessive grid, rich tooltips, empty states.
        // ---------------------------------------------------------------
        const CATEGORY_KEYS = ['district', 'user', 'module', 'mode'];
        function vizTheme() {
            const dark = document.body.getAttribute('data-theme-version') === 'dark';
            return dark ? {
                mode: 'dark', series1: '#3987e5', series2: '#d95926', surface: '#202020',
                text: '#E2E8F0', muted: '#94A3B8', grid: '#2F3446'
            } : {
                mode: 'light', series1: '#2a78d6', series2: '#eb6834', surface: '#FFFFFF',
                text: '#0F172A', muted: '#64748B', grid: '#EEF2F7'
            };
        }
        function seriesFor(key, metric) {
            const d = analyticsData[key];
            const amt = metric !== 'count';
            if (key === 'yoy') {
                return amt
                    ? [{ name: String(d.prev_year), data: d.prev_series }, { name: String(d.curr_year), data: d.curr_series }]
                    : [{ name: String(d.prev_year), data: d.table.map(r => r.prev_count) }, { name: String(d.curr_year), data: d.table.map(r => r.curr_count) }];
            }
            const names = { week: 'Collected', district: 'Collected', user: 'Collected', module: 'Collected', mode: 'Collected' };
            return [{ name: amt ? names[key] : 'Payments', data: amt ? d.amounts : d.counts }];
        }
        function categoriesFor(key) {
            return key === 'yoy' ? analyticsData.yoy.months : analyticsData[key].labels;
        }
        function hasData(key) {
            const s = seriesFor(key, 'amount');
            return s.some(x => x.data.some(v => Number(v) > 0));
        }
        function tooltipHtml(key, idx, seriesIdx, metric) {
            const t = vizTheme();
            const d = analyticsData[key];
            let title = '', lines = [];
            if (key === 'yoy') {
                const r = d.table[idx];
                title = r.month_name;
                lines.push([String(d.prev_year), '₹ ' + formatInr(r.previous) + ' · ' + r.prev_count + ' payments', t.series2]);
                lines.push([String(d.curr_year), '₹ ' + formatInr(r.current) + ' · ' + r.curr_count + ' payments', t.series1]);
                lines.push(['Change', r.growth_pct === null ? 'No ' + d.prev_year + ' figure' : (r.growth_pct >= 0 ? '+' : '') + r.growth_pct + '%', null]);
            } else {
                const r = d.table[idx];
                title = key === 'week' ? r.range : (r.district_name || r.staff_name || r.module_name || r.mode_name);
                lines.push(['Collected', '₹ ' + formatInr(r.amount), t.series1]);
                lines.push(['Payments', String(r.count), null]);
                if (r.share_pct !== undefined) lines.push(['Share', r.share_pct + '%', null]);
                if (r.count > 0) lines.push(['Avg. payment', '₹ ' + formatInr(r.avg_ticket), null]);
            }
            return '<div class="gviz-tip"><div class="gviz-tip-title">' + title + '</div>' +
                lines.map(l => '<div class="gviz-tip-row">' + (l[2] ? '<span class="gviz-dot" style="background:' + l[2] + '"></span>' : '<span class="gviz-dot"></span>') +
                    '<span class="gviz-tip-k">' + l[0] + '</span><span class="gviz-tip-v">' + l[1] + '</span></div>').join('') + '</div>';
        }
        function buildChartOptions(key, metric, height) {
            const t = vizTheme();
            const amt = metric !== 'count';
            const horizontal = CATEGORY_KEYS.includes(key);
            const cats = categoriesFor(key);
            const fmtVal = v => amt ? formatCompactInr(v) : String(Math.round(v));
            const h = horizontal ? Math.max(170, cats.length * 44 + 70) : height;
            return {
                chart: {
                    type: 'bar', height: Math.max(h, horizontal ? 0 : height), fontFamily: 'inherit', foreColor: t.muted,
                    background: 'transparent', toolbar: { show: false }, animations: { enabled: true, speed: 250 }
                },
                theme: { mode: t.mode },
                series: seriesFor(key, metric),
                colors: key === 'yoy' ? [t.series2, t.series1] : [t.series1],
                fill: { opacity: 1 },
                plotOptions: {
                    bar: {
                        horizontal: horizontal, borderRadius: 4, borderRadiusApplication: 'end',
                        columnWidth: key === 'yoy' ? '62%' : '46%', barHeight: cats.length <= 2 ? '42%' : '62%',
                        dataLabels: { position: horizontal ? 'top' : 'top' }
                    }
                },
                stroke: { show: true, width: 2, colors: [t.surface] },
                dataLabels: {
                    enabled: horizontal,
                    formatter: v => Number(v) > 0 ? fmtVal(v) : '',
                    offsetX: 28,
                    style: { fontSize: '11px', fontWeight: 600, colors: [t.text] }
                },
                grid: {
                    borderColor: t.grid, strokeDashArray: 0,
                    xaxis: { lines: { show: horizontal } }, yaxis: { lines: { show: !horizontal } },
                    padding: { right: horizontal ? 56 : 8, left: 4 }
                },
                legend: { show: key === 'yoy', position: 'top', horizontalAlign: 'right', fontSize: '12px', labels: { colors: t.text }, markers: { radius: 3 } },
                xaxis: {
                    categories: cats,
                    axisBorder: { show: false }, axisTicks: { show: false },
                    labels: {
                        style: { colors: t.muted, fontSize: '11px' },
                        formatter: v => horizontal ? fmtVal(v) : v,
                        hideOverlappingLabels: true, rotate: 0, trim: true
                    },
                    tickAmount: horizontal ? 4 : undefined
                },
                yaxis: {
                    labels: {
                        style: { colors: horizontal ? t.text : t.muted, fontSize: horizontal ? '12px' : '11px' },
                        formatter: v => horizontal ? v : fmtVal(v),
                        maxWidth: 160
                    },
                    tickAmount: horizontal ? undefined : 4, min: horizontal ? undefined : 0, forceNiceScale: true
                },
                tooltip: {
                    shared: false, intersect: true, theme: t.mode,
                    custom: ({ dataPointIndex, seriesIndex }) => tooltipHtml(key, dataPointIndex, seriesIndex, metric)
                },
                states: { hover: { filter: { type: 'darken', value: 0.88 } }, active: { filter: { type: 'none' } } },
                noData: { text: 'No collections in this scope', style: { color: t.muted, fontSize: '13px' } }
            };
        }
        function renderEmpty(el) {
            el.innerHTML = '<div class="gviz-empty"><i class="fas fa-chart-bar"></i><div>No collections in this scope</div><small>Change the filters below or record a payment.</small></div>';
        }

        let trendKey = 'week';
        function renderSummaryCharts() {
            const el = document.getElementById('gviz_trend_chart');
            if (!el) return;
            if (summaryCharts.trend) { summaryCharts.trend.destroy(); summaryCharts.trend = null; }
            el.innerHTML = '';
            if (!hasData(trendKey)) { renderEmpty(el); return; }
            summaryCharts.trend = new ApexCharts(el, buildChartOptions(trendKey, 'amount', 280));
            summaryCharts.trend.render();
        }
        document.querySelectorAll('[data-trend]').forEach(btn => btn.addEventListener('click', function () {
            document.querySelectorAll('[data-trend]').forEach(b => { b.classList.toggle('active', b === this); b.setAttribute('aria-selected', b === this ? 'true' : 'false'); });
            trendKey = this.dataset.trend;
            document.getElementById('gviz_trend_sub').textContent = trendKey === 'week'
                ? 'Last 8 weeks, Monday to Sunday'
                : 'Month by month, ' + analyticsData.yoy.prev_year + ' compared with ' + analyticsData.yoy.curr_year;
            document.getElementById('gviz_trend_more').dataset.chart = trendKey;
            renderSummaryCharts();
        }));
        document.querySelectorAll('[data-breakdown]').forEach(btn => btn.addEventListener('click', function () {
            document.querySelectorAll('[data-breakdown]').forEach(b => { b.classList.toggle('active', b === this); b.setAttribute('aria-selected', b === this ? 'true' : 'false'); });
            document.querySelectorAll('[data-breakdown-panel]').forEach(p => p.classList.toggle('d-none', p.dataset.breakdownPanel !== this.dataset.breakdown));
        }));
        // re-draw in the right steps when the theme is toggled
        new MutationObserver(() => renderSummaryCharts()).observe(document.body, { attributes: true, attributeFilter: ['data-theme-version'] });

        // =========================================================================
        // VIEW MORE MODAL LOGIC (Deep-Dive Standalone Charts & Tables)
        // =========================================================================
        let modalChartInstance = null;
        let activeChartKey = 'week';
        let activeMetric = 'amount';
        let modalBootstrap = null;

        function getModalBootstrap() {
            if (!modalBootstrap) {
                const modalEl = document.getElementById('detailedChartModal');
                if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    modalBootstrap = new bootstrap.Modal(modalEl);
                }
            }
            return modalBootstrap;
        }

        function setupViewMoreHandlers() {
            document.querySelectorAll('.btn-view-more-chart').forEach(btn => {
                btn.addEventListener('click', function () {
                    activeChartKey = this.dataset.chart || 'week';
                    activeMetric = 'amount';
                    openDetailedChartModal(activeChartKey, activeMetric);
                });
            });

            // Metric Switcher buttons inside modal
            document.querySelectorAll('.btn-metric-switch').forEach(btn => {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('.btn-metric-switch').forEach(b => {
                        b.classList.remove('btn-navy', 'active');
                        b.classList.add('btn-outline-navy');
                    });
                    this.classList.remove('btn-outline-navy');
                    this.classList.add('btn-navy', 'active');

                    activeMetric = this.getAttribute('data-metric') || 'amount';
                    renderModalContent(activeChartKey, activeMetric);
                });
            });

            // CSV Export inside modal
            const exportCsvBtn = document.getElementById('btn_modal_export_csv');
            if (exportCsvBtn) {
                exportCsvBtn.addEventListener('click', function () {
                    exportModalTableToCsv(activeChartKey);
                });
            }
        }

        function openDetailedChartModal(chartKey, metric) {
            const bsModal = getModalBootstrap();
            if (bsModal) {
                bsModal.show();
            } else if (window.jQuery && typeof jQuery.fn.modal === 'function') {
                $('#detailedChartModal').modal('show');
            } else {
                return;
            }

            // Reset metric buttons to 'amount'
            document.querySelectorAll('.btn-metric-switch').forEach(b => {
                if (b.getAttribute('data-metric') === 'amount') {
                    b.classList.remove('btn-outline-navy');
                    b.classList.add('btn-navy', 'active');
                } else {
                    b.classList.remove('btn-navy', 'active');
                    b.classList.add('btn-outline-navy');
                }
            });

            // Allow modal transition to finish before rendering ApexChart
            setTimeout(() => {
                renderModalContent(chartKey, metric);
            }, 300);
        }

        function renderModalContent(chartKey, metric) {
            const chartTitles = {
                week: { title: 'Weekly Revenue Intake Velocity', sub: 'Last active weeks intake trend, receipt counts, and ticket averages' },
                yoy: { title: 'Year-on-Year Growth Analysis (' + analyticsData.yoy.prev_year + ' vs ' + analyticsData.yoy.curr_year + ')', sub: 'Monthly comparative revenue intake and growth metrics' },
                district: { title: 'Territory / District Revenue Analytics', sub: 'Concession revenue distribution across mining districts' },
                user: { title: 'Staff & Collector Performance Ranking', sub: 'Money receipts and revenue logged per staff member' },
                module: { title: 'Statutory Service Department Breakdown', sub: 'Revenue performance across statutory mining modules' },
                mode: { title: 'Payment Instrument Distribution', sub: 'Collections breakdown across Cash, NEFT/RTGS, UPI, and Cheque' }
            };

            const meta = chartTitles[chartKey] || { title: 'Analytics', sub: 'Overview' };
            document.getElementById('modal_chart_title').textContent = meta.title;
            document.getElementById('modal_chart_subtitle').textContent = meta.sub;

            // Destroy prior modal chart instance
            if (modalChartInstance) {
                modalChartInstance.destroy();
                modalChartInstance = null;
            }

            const container = document.getElementById('modal_chart_render');
            container.innerHTML = '';

            // Build Options based on chartKey and metric
            let modalOpts = getModalChartOptions(chartKey, metric);
            modalChartInstance = new ApexCharts(container, modalOpts);
            modalChartInstance.render();

            // Populate Table Breakdown
            populateModalTable(chartKey);
        }

        function getModalChartOptions(chartKey, metric) {
            const d = analyticsData[chartKey];
            const total = chartKey === 'yoy' ? d.curr_total : d.amounts.reduce((x, y) => x + y, 0);
            const label = { week: '8-week total', yoy: d.curr_year + ' total', district: 'Total', user: 'Total', module: 'Total', mode: 'Total' }[chartKey];
            document.getElementById('modal_chart_stat_badge').innerHTML =
                '<span class="badge bg-light text-dark border px-3 py-2 fw-semibold">' + label + ': ₹ ' + formatInr(total) + '</span>';
            return buildChartOptions(chartKey, metric, 360);
        }

        function populateModalTable(chartKey) {
            const thead = document.getElementById('modal_chart_table_thead');
            const tbody = document.getElementById('modal_chart_table_tbody');
            thead.innerHTML = '';
            tbody.innerHTML = '';

            let rows = [];
            let headers = [];

            if (chartKey === 'week') {
                headers = ['Week Label', 'Date Period', 'Total Revenue (₹)', 'Receipt Count', 'Avg. per Receipt (₹)'];
                rows = analyticsData.week.table.map(r => [
                    `<span class="fw-bold text-primary font-monospace">${r.label}</span>`,
                    `<span class="text-muted">${r.range}</span>`,
                    `<span class="fw-bold text-dark font-monospace">₹ ${formatInr(r.amount)}</span>`,
                    `<span class="badge bg-light text-dark border">${r.count}</span>`,
                    `<span class="text-muted font-monospace">₹ ${formatInr(r.avg_ticket)}</span>`
                ]);
            } else if (chartKey === 'yoy') {
                headers = ['Month', `${analyticsData.yoy.prev_year} Intake`, `${analyticsData.yoy.curr_year} Intake`, 'Net Difference', 'Growth %', `${analyticsData.yoy.curr_year} Receipts`];
                rows = analyticsData.yoy.table.map(r => {
                    const isPositive = r.diff >= 0;
                    return [
                        `<span class="fw-bold text-dark">${r.month_name}</span>`,
                        `<span class="text-muted font-monospace">₹ ${formatInr(r.previous)}</span>`,
                        `<span class="fw-bold text-dark font-monospace">₹ ${formatInr(r.current)}</span>`,
                        `<span class="font-monospace fw-semibold ${isPositive ? 'text-success' : 'text-danger'}">${isPositive ? '+' : ''}₹ ${formatInr(r.diff)}</span>`,
                        r.growth_pct === null
                            ? `<span class="text-muted small">—</span>`
                            : `<span class="badge ${isPositive ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger'}"><i class="fas ${isPositive ? 'fa-arrow-up' : 'fa-arrow-down'} me-1"></i>${isPositive ? '+' : ''}${r.growth_pct}%</span>`,
                        `<span class="badge bg-light text-dark border">${r.curr_count}</span>`
                    ];
                });
            } else if (chartKey === 'district') {
                headers = ['Territory / District', 'Total Revenue (₹)', 'Receipt Count', 'Revenue Share (%)', 'Avg. Ticket (₹)'];
                rows = analyticsData.district.table.map(r => [
                    `<span class="fw-bold text-dark"><i class="fas fa-map-marker-alt text-danger me-1"></i>${r.district_name}</span>`,
                    `<span class="fw-bold text-dark font-monospace">₹ ${formatInr(r.amount)}</span>`,
                    `<span class="badge bg-light text-dark border">${r.count}</span>`,
                    `<div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                            <div class="progress-bar" style="width: ${r.share_pct}%; background-color: var(--gviz-series-1);"></div>
                        </div>
                        <span class="small font-monospace fw-semibold">${r.share_pct}%</span>
                    </div>`,
                    `<span class="text-muted font-monospace">₹ ${formatInr(r.avg_ticket)}</span>`
                ]);
            } else if (chartKey === 'user') {
                headers = ['Staff / Collector', 'Staff Code', 'Total Collected (₹)', 'Receipt Count', 'Contribution (%)', 'Avg. Ticket (₹)'];
                rows = analyticsData.user.table.map(r => [
                    `<span class="fw-bold text-dark"><i class="fas fa-user-circle text-primary me-1"></i>${r.staff_name}</span>`,
                    `<span class="font-monospace text-dark small">${r.staff_code}</span>`,
                    `<span class="fw-bold text-success font-monospace">₹ ${formatInr(r.amount)}</span>`,
                    `<span class="badge bg-light text-dark border">${r.count}</span>`,
                    `<div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                            <div class="progress-bar" style="width: ${r.share_pct}%; background-color: var(--gviz-series-1);"></div>
                        </div>
                        <span class="small font-monospace fw-semibold">${r.share_pct}%</span>
                    </div>`,
                    `<span class="text-muted font-monospace">₹ ${formatInr(r.avg_ticket)}</span>`
                ]);
            } else if (chartKey === 'module') {
                headers = ['Statutory Module', 'Type Code', 'Total Revenue (₹)', 'Applications / Receipts', 'Share (%)', 'Avg. Ticket (₹)'];
                rows = analyticsData.module.table.map(r => [
                    `<span class="fw-bold text-dark">${r.module_name}</span>`,
                    `<span class="badge bg-light text-primary border font-monospace">${r.module_type}</span>`,
                    `<span class="fw-bold text-dark font-monospace">₹ ${formatInr(r.amount)}</span>`,
                    `<span class="badge bg-light text-dark border">${r.count}</span>`,
                    `<div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                            <div class="progress-bar" style="width: ${r.share_pct}%; background-color: var(--gviz-series-1);"></div>
                        </div>
                        <span class="small font-monospace fw-semibold">${r.share_pct}%</span>
                    </div>`,
                    `<span class="text-muted font-monospace">₹ ${formatInr(r.avg_ticket)}</span>`
                ]);
            } else if (chartKey === 'mode') {
                headers = ['Payment Instrument', 'Total Collected (₹)', 'Receipts Count', 'Share (%)', 'Avg. per Transaction (₹)'];
                rows = analyticsData.mode.table.map(r => [
                    `<span class="fw-bold text-dark">${r.mode_name}</span>`,
                    `<span class="fw-bold text-dark font-monospace">₹ ${formatInr(r.amount)}</span>`,
                    `<span class="badge bg-light text-dark border">${r.count}</span>`,
                    `<div class="d-flex align-items-center gap-2">
                        <div class="progress flex-grow-1" style="height: 6px; width: 70px;">
                            <div class="progress-bar" style="width: ${r.share_pct}%; background-color: var(--gviz-series-1);"></div>
                        </div>
                        <span class="small font-monospace fw-semibold">${r.share_pct}%</span>
                    </div>`,
                    `<span class="text-muted font-monospace">₹ ${formatInr(r.avg_ticket)}</span>`
                ]);
            }

            // Render Header
            let thHtml = '';
            headers.forEach(h => {
                thHtml += `<th>${h}</th>`;
            });
            thead.innerHTML = thHtml;

            // Render Rows
            let tbHtml = '';
            rows.forEach(r => {
                tbHtml += '<tr>';
                r.forEach(c => {
                    tbHtml += `<td>${c}</td>`;
                });
                tbHtml += '</tr>';
            });
            tbody.innerHTML = tbHtml || `<tr><td colspan="${headers.length}" class="text-center text-muted py-3">No records found.</td></tr>`;
            document.getElementById('modal_chart_table_count').textContent = rows.length + ' Rows';
            document.getElementById('modal_chart_footer_count').textContent = 'Showing ' + rows.length + ' itemized entries for ' + chartKey.toUpperCase();
        }

        function exportModalTableToCsv(chartKey) {
            const table = document.getElementById('modal_chart_table');
            if (!table) return;

            let csv = [];
            const rows = table.querySelectorAll('tr');

            for (let i = 0; i < rows.length; i++) {
                let row = [], cols = rows[i].querySelectorAll('td, th');
                for (let j = 0; j < cols.length; j++) {
                    let cleanText = cols[j].innerText.replace(/(\r\n|\n|\r)/gm, '').replace(/₹/g, '').trim();
                    cleanText = cleanText.replace(/"/g, '""');
                    row.push('"' + cleanText + '"');
                }
                csv.push(row.join(','));
            }

            const csvString = '\uFEFF' + csv.join('\n');
            const blob = new Blob([csvString], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const url = URL.createObjectURL(blob);
            link.setAttribute('href', url);
            link.setAttribute('download', `GTMS_${chartKey.toUpperCase()}_Analytics_${new Date().toISOString().slice(0,10)}.csv`);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // =========================================================================
        // EXPANDED STUDIO TOGGLE
        // =========================================================================
        function setupStudioViewToggle() {
            const toggleBtn = document.getElementById('btn_toggle_analytics_view');
            const textEl = document.getElementById('btn_toggle_analytics_text');
            if (!toggleBtn || !textEl) return;

            let isExpanded = false;

            toggleBtn.addEventListener('click', function () {
                isExpanded = !isExpanded;
                const chartCards = document.querySelectorAll('#chart_summary_week, #chart_summary_yoy, #chart_summary_district, #chart_summary_user, #chart_summary_module, #chart_summary_mode');

                if (isExpanded) {
                    textEl.textContent = 'Compact View';
                    toggleBtn.classList.remove('btn-outline-secondary');
                    toggleBtn.classList.add('btn-navy');

                    // Resize charts for studio view
                    Object.entries(summaryCharts).forEach(([k, chart]) => {
                        if (chart && !CATEGORY_KEYS.includes(k)) chart.updateOptions({ chart: { height: 350 } });
                    });
                } else {
                    textEl.textContent = 'Expanded Studio';
                    toggleBtn.classList.remove('btn-navy');
                    toggleBtn.classList.add('btn-outline-secondary');

                    // Reset chart heights
                    Object.entries(summaryCharts).forEach(([k, chart]) => {
                        if (chart && !CATEGORY_KEYS.includes(k)) chart.updateOptions({ chart: { height: 250 } });
                    });
                }
            });
        }

        // =========================================================================
        // INITIALIZE CHARTS ON LOAD
        // =========================================================================
        let initRetries = 0;
        function initChartsWhenReady() {
            if (typeof ApexCharts === 'undefined') {
                initRetries++;
                if (initRetries < 30) {
                    setTimeout(initChartsWhenReady, 100);
                } else {
                    console.warn('ApexCharts library could not be loaded.');
                }
                return;
            }
            renderSummaryCharts();
            setupViewMoreHandlers();
            setupStudioViewToggle();
        }

        initChartsWhenReady();
    });
</script>
@endpush

@push('scripts')
@include('pages.accounts.partials.receipt_group_print_modal')
@endpush
