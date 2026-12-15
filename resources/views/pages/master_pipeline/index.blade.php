@extends('layouts.master')

@section('title', 'Universal Master Projects Pipeline • GTMS')

@section('main_content')
@include('layouts.partials.workspace_theme')

<style>
/* ==========================================================================
   UNIVERSAL MASTER PROJECTS PIPELINE — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --mp-surface: #FFFFFF;
    --mp-surface-subtle: #F8FAFC;
    --mp-border: #E2E8F0;
    --mp-border-subtle: #F1F5F9;
    --mp-text-primary: #0F172A;
    --mp-text-secondary: #475569;
    --mp-text-muted: #64748B;
    --mp-table-header-bg: #F8FAFC;
    --mp-row-hover: rgba(37, 99, 235, 0.03);
    --mp-primary: #0F1E4D;
    --mp-primary-hover: #1E3A8A;
    --mp-accent-blue: #2563EB;
    --mp-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --mp-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
    --mp-returned-bg: rgba(239, 68, 68, 0.04);
    --mp-returned-hover: rgba(239, 68, 68, 0.08);
}

body[data-theme-version="dark"] {
    --mp-surface: #121826;
    --mp-surface-subtle: #1A2234;
    --mp-border: #232F48;
    --mp-border-subtle: #1E293B;
    --mp-text-primary: #F8FAFC;
    --mp-text-secondary: #CBD5E1;
    --mp-text-muted: #8391A9;
    --mp-table-header-bg: #151D2E;
    --mp-row-hover: rgba(59, 130, 246, 0.08);
    --mp-primary: #3B82F6;
    --mp-primary-hover: #60A5FA;
    --mp-accent-blue: #60A5FA;
    --mp-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --mp-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
    --mp-returned-bg: rgba(239, 68, 68, 0.09);
    --mp-returned-hover: rgba(239, 68, 68, 0.14);
}

.mp-directory-container {
    padding-bottom: 2.5rem;
}

/* ==========================================================================
   1. EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.mp-header-suite {
    background: var(--mp-surface);
    border: 1px solid var(--mp-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--mp-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.mp-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.mp-header-actions {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .mp-header-suite { padding: 1.1rem 1rem; }
    .mp-header-actions { width: 100%; }
    .mp-header-actions .btn-mp-primary,
    .mp-header-actions .btn-mp-slate { width: 100%; justify-content: center; }
    .mp-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.mp-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--mp-text-muted);
    margin-bottom: 0.35rem;
}

.mp-breadcrumb a {
    color: var(--mp-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.mp-breadcrumb a:hover {
    color: var(--mp-accent-blue);
}

.mp-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.mp-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mp-brand-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0F1E4D 0%, #1E40AF 100%);
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    box-shadow: 0 6px 16px rgba(15, 30, 77, 0.25);
    flex-shrink: 0;
}

body[data-theme-version="dark"] .mp-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.mp-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--mp-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.mp-badge-version {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.2);
}

body[data-theme-version="dark"] .mp-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.mp-subtext {
    font-size: 0.875rem;
    color: var(--mp-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-mp-slate {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: var(--mp-surface-subtle);
    color: var(--mp-text-secondary) !important;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 0.68rem 1.15rem;
    border-radius: 10px;
    border: 1px solid var(--mp-border);
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
}

.btn-mp-slate:hover {
    background: var(--mp-border);
    color: var(--mp-text-primary) !important;
    transform: translateY(-1px);
}

.btn-mp-primary {
    display: inline-flex;
    align-items: center;
    gap: 0.55rem;
    background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);
    color: #FFFFFF !important;
    font-size: 0.875rem;
    font-weight: 600;
    padding: 0.72rem 1.35rem;
    border-radius: 10px;
    border: none;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.22);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
}

.btn-mp-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-mp-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-mp-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.mp-kpi-card {
    background: var(--mp-surface);
    border: 1px solid var(--mp-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--mp-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mp-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--mp-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.mp-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.mp-kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
    background: var(--kpi-bg);
    color: var(--kpi-color);
}

.mp-kpi-info {
    flex: 1;
    min-width: 0;
}

.mp-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--mp-text-muted);
    margin-bottom: 0.25rem;
}

.mp-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--mp-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.mp-kpi-sub {
    font-size: 0.75rem;
    color: var(--mp-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.mp-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #0F1E4D 0%, #2563EB 100%);
    --kpi-bg: rgba(15, 30, 77, 0.1);
    --kpi-color: #0F1E4D;
}
body[data-theme-version="dark"] .mp-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.mp-kpi-progress {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .mp-kpi-progress {
    --kpi-bg: rgba(59, 130, 246, 0.15);
    --kpi-color: #60A5FA;
}

.mp-kpi-returned {
    --kpi-accent-gradient: linear-gradient(90deg, #DC2626 0%, #F87171 100%);
    --kpi-bg: rgba(239, 68, 68, 0.1);
    --kpi-color: #DC2626;
}
body[data-theme-version="dark"] .mp-kpi-returned {
    --kpi-bg: rgba(239, 68, 68, 0.18);
    --kpi-color: #F87171;
}

.mp-kpi-completed {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .mp-kpi-completed {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.mp-directory-card {
    background: var(--mp-surface);
    border: 1px solid var(--mp-border);
    border-radius: 16px;
    box-shadow: var(--mp-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.mp-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--mp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--mp-surface-subtle);
}

.mp-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--mp-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.mp-quick-tabs {
    display: inline-flex;
    background: var(--mp-surface);
    border: 1px solid var(--mp-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.mp-tab-pill {
    background: transparent;
    border: none;
    color: var(--mp-text-secondary);
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.45rem 0.85rem;
    border-radius: 7px;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    text-decoration: none;
}

.mp-tab-pill:hover {
    color: var(--mp-text-primary);
    background: var(--mp-surface-subtle);
}

.mp-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .mp-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.mp-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.mp-tab-pill.active .mp-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .mp-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .mp-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .mp-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.mp-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--mp-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--mp-surface);
}

.mp-toolbar > * {
    min-width: 0;
}

.mp-search-wrap {
    position: relative;
    flex: 2 1 240px;
    min-width: 210px;
}

.mp-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--mp-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.mp-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--mp-border);
    background: var(--mp-surface-subtle);
    color: var(--mp-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.mp-search-input:focus {
    outline: none;
    background: var(--mp-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.mp-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--mp-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.mp-search-clear:hover {
    color: var(--mp-text-primary);
}

.mp-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--mp-border);
    background: var(--mp-surface-subtle);
    color: var(--mp-text-primary);
    cursor: pointer;
    min-width: 125px;
    max-width: 200px;
    flex: 1 1 135px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.mp-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-mp-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--mp-border);
    background: var(--mp-surface-subtle);
    color: var(--mp-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-mp-reset:hover {
    background: var(--mp-border);
    color: var(--mp-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.mp-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#mpTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#mpTable thead th {
    background: var(--mp-table-header-bg) !important;
    color: var(--mp-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--mp-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#mpTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--mp-border-subtle) !important;
    color: var(--mp-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#mpTable thead th:first-child,
#mpTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#mpTable thead th:last-child,
#mpTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#mpTable th:nth-child(3),
#mpTable td:nth-child(3) {
    min-width: 195px;
}

#mpTable tbody tr {
    transition: all 0.15s ease;
}

#mpTable tbody tr:hover {
    background-color: var(--mp-row-hover) !important;
}

#mpTable tbody tr.tr-returned {
    background-color: var(--mp-returned-bg) !important;
}

#mpTable tbody tr.tr-returned:hover {
    background-color: var(--mp-returned-hover) !important;
}

#mpTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#mpTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

#mpTable tbody tr.tr-returned td:first-child {
    box-shadow: inset 3px 0 0 #EF4444;
}

/* Reference & Chips */
.mp-ref-link {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    font-size: 0.86rem;
    font-weight: 700;
    color: #2563EB !important;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    transition: color 0.15s ease;
    white-space: nowrap;
}

.mp-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .mp-ref-link {
    color: #60A5FA !important;
}

.mp-branch-chip {
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--mp-surface-subtle);
    border: 1px solid var(--mp-border);
    color: var(--mp-text-secondary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.mp-date-sub {
    font-size: 0.72rem;
    color: var(--mp-text-muted);
    margin-top: 0.2rem;
}

/* Client Identity Cell */
.mp-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.mp-avatar {
    width: 40px;
    height: 40px;
    border-radius: 11px;
    background: linear-gradient(135deg, #0F1E4D 0%, #2563EB 100%);
    color: #FFFFFF;
    font-size: 0.8125rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    letter-spacing: 0.05em;
    box-shadow: 0 3px 8px rgba(15, 30, 77, 0.15);
}

body[data-theme-version="dark"] .mp-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.mp-client-info {
    min-width: 0;
}

.mp-client-name {
    font-weight: 700;
    color: var(--mp-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.mp-company-sub {
    font-size: 0.75rem;
    color: var(--mp-text-secondary);
    margin-top: 0.1rem;
    word-break: break-word;
}

.mp-client-meta {
    font-size: 0.73rem;
    color: var(--mp-text-muted);
    margin-top: 0.18rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.mp-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--mp-surface-subtle);
    border: 1px solid var(--mp-border);
    color: var(--mp-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Concession Parcel */
.mp-parcel-village {
    font-weight: 700;
    color: var(--mp-text-primary);
    font-size: 0.84375rem;
    line-height: 1.3;
}

.mp-extent-chip {
    display: inline-flex;
    align-items: center;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.14rem 0.45rem;
    border-radius: 5px;
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.2);
    white-space: nowrap;
}

body[data-theme-version="dark"] .mp-extent-chip {
    background: rgba(96, 165, 250, 0.14);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.mp-mineral-chip {
    display: inline-flex;
    align-items: center;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.14rem 0.45rem;
    border-radius: 5px;
    background: var(--mp-surface-subtle);
    color: var(--mp-text-secondary);
    border: 1px solid var(--mp-border);
    white-space: nowrap;
}

.mp-sf-sub {
    font-size: 0.72rem;
    color: var(--mp-text-muted);
    margin-top: 0.2rem;
}

/* Departmental Linkage Micro-Pills */
.pill-dept {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    padding: 2px 7px;
    border-radius: 5px;
    font-size: 0.69rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    text-decoration: none;
    white-space: nowrap;
    transition: all 0.15s ease;
}
.pill-dept-la { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
.pill-dept-la:hover { background: #2563EB; color: #ffffff !important; border-color: #2563EB; }
.pill-dept-dgps { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
.pill-dept-dgps:hover { background: #059669; color: #ffffff !important; border-color: #059669; }
.pill-dept-drone { background: #ecfeff; color: #0e7490; border: 1px solid #a5f3fc; }
.pill-dept-drone:hover { background: #0891B2; color: #ffffff !important; border-color: #0891B2; }
.pill-dept-mining { background: #fffbeb; color: #b45309; border: 1px solid #fde68a; }
.pill-dept-mining:hover { background: #D97706; color: #ffffff !important; border-color: #D97706; }
.pill-dept-env { background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; }
.pill-dept-env:hover { background: #0F766E; color: #ffffff !important; border-color: #0F766E; }
.pill-dept-ppt { background: #f5f3ff; color: #6d28d9; border: 1px solid #ddd6fe; }
.pill-dept-ppt:hover { background: #7C3AED; color: #ffffff !important; border-color: #7C3AED; }

body[data-theme-version="dark"] .pill-dept-la { background: rgba(37, 99, 235, 0.18); color: #93C5FD; border-color: rgba(59, 130, 246, 0.35); }
body[data-theme-version="dark"] .pill-dept-dgps { background: rgba(16, 185, 129, 0.18); color: #6EE7B7; border-color: rgba(16, 185, 129, 0.35); }
body[data-theme-version="dark"] .pill-dept-drone { background: rgba(6, 182, 212, 0.18); color: #67E8F9; border-color: rgba(6, 182, 212, 0.35); }
body[data-theme-version="dark"] .pill-dept-mining { background: rgba(245, 158, 11, 0.18); color: #FCD34D; border-color: rgba(245, 158, 11, 0.35); }
body[data-theme-version="dark"] .pill-dept-env { background: rgba(20, 184, 166, 0.18); color: #5EEAD4; border-color: rgba(20, 184, 166, 0.35); }
body[data-theme-version="dark"] .pill-dept-ppt { background: rgba(139, 92, 246, 0.18); color: #C4B5FD; border-color: rgba(139, 92, 246, 0.35); }

/* Stage & Status Badges */
.mp-stage-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    padding: 0.28rem 0.65rem;
    border-radius: 9999px;
    font-size: 0.74rem;
    font-weight: 600;
    background: var(--mp-surface-subtle);
    border: 1px solid var(--mp-border);
    color: var(--mp-text-primary);
    white-space: nowrap;
}

.mp-stage-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    flex-shrink: 0;
}

.mp-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.32rem 0.72rem;
    border-radius: 9999px;
    letter-spacing: 0.015em;
    white-space: nowrap;
}

.mp-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes mp-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes mp-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes mp-pulse-red {
    0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(239, 68, 68, 0); }
    100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
}

@keyframes mp-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.mp-status-completed {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.mp-status-completed .mp-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: mp-pulse-green 2s infinite;
}

.mp-status-progress {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.mp-status-progress .mp-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: mp-pulse-blue 2s infinite;
}

.mp-status-returned {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.28);
}
.mp-status-returned .mp-status-dot {
    background: #EF4444;
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.25);
    animation: mp-pulse-red 2s infinite;
}

.mp-status-scrutiny {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.mp-status-scrutiny .mp-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: mp-pulse-amber 2s infinite;
}

.mp-status-neutral {
    background: rgba(100, 116, 139, 0.1);
    color: #475569;
    border: 1px solid rgba(100, 116, 139, 0.25);
}
.mp-status-neutral .mp-status-dot {
    background: #64748B;
}

body[data-theme-version="dark"] .mp-status-completed { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .mp-status-progress { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .mp-status-returned { background: rgba(239, 68, 68, 0.18); color: #F87171; }
body[data-theme-version="dark"] .mp-status-scrutiny { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }
body[data-theme-version="dark"] .mp-status-neutral { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; }

/* Action Dock */
.mp-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-mp-timeline {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.76rem;
    font-weight: 700;
    padding: 0.42rem 0.85rem;
    border-radius: 8px;
    background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);
    color: #FFFFFF !important;
    border: none;
    text-decoration: none;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.18);
    transition: all 0.18s ease;
    white-space: nowrap;
}

.btn-mp-timeline:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-mp-timeline {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
}

/* ==========================================================================
   5. CUSTOM DATATABLES FOOTER DOCK & PAGINATION
   ========================================================================== */
.mp-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--mp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--mp-surface-subtle);
}

.mp-dt-info {
    font-size: 0.8125rem;
    color: var(--mp-text-muted);
    font-weight: 500;
}

.mp-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.mp-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--mp-border);
    background: var(--mp-surface);
    color: var(--mp-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.mp-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--mp-surface-subtle);
    color: var(--mp-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.mp-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .mp-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.mp-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .mp-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
body[data-theme-version="dark"] .content-body .card {
    background-color: var(--mp-surface) !important;
    border-color: var(--mp-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--mp-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--mp-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--mp-text-secondary) !important;
}
</style>

<div class="content-body gtms-workspace default-height">
  <div class="container-fluid mp-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="mp-header-suite">
      <div>
        <div class="mp-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="mp-breadcrumb-divider">/</span>
          <span>Master Workflow</span>
          <span class="mp-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">Universal Master Projects Pipeline</span>
        </div>
        <div class="mp-title-group">
          <div class="mp-brand-icon">
            <i class="bi bi-diagram-3-fill"></i>
          </div>
          <div>
            <h1 class="mp-heading">
              Universal Master Projects Pipeline
              <span class="mp-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="mp-subtext">Single-pane-of-glass coordination across Lease, Survey (DGPS &amp; Drone), Mining Plan, Environmental Clearance (SEIAA), and PPT departments.</p>
          </div>
        </div>
      </div>
      <div class="mp-header-actions">
        <a href="{{ route('master-pipeline.index') }}" class="btn-mp-slate">
          <i class="bi bi-arrow-clockwise"></i>
          <span>Refresh Pipeline</span>
        </a>
        @can('application.create')
        <a href="{{ route('step1') }}" class="btn-mp-primary">
          <i class="fa fa-plus"></i>
          <span>New Lease Application</span>
        </a>
        @endcan
      </div>
    </div>

    {{-- Feedback Alerts --}}
    @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert" style="background: rgba(16, 185, 129, 0.1); border-left: 4px solid #10B981 !important; color: #065F46;">
        <i class="bi bi-check-circle-fill me-2 text-success fs-5 align-middle"></i>
        <span class="align-middle fw-medium">{{ session('success') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if(session('alert') || session('warning'))
      <div class="alert alert-warning alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert" style="background: rgba(245, 158, 11, 0.1); border-left: 4px solid #F59E0B !important; color: #92400E;">
        <i class="bi bi-exclamation-triangle-fill me-2 text-warning fs-5 align-middle"></i>
        <span class="align-middle fw-medium">{{ session('alert') ?? session('warning') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if(session('error') || $errors->any())
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert" style="background: rgba(220, 38, 38, 0.08); border-left: 4px solid #DC2626 !important; color: #991B1B;">
        <i class="bi bi-x-octagon-fill me-2 text-danger fs-5 align-middle"></i>
        <span class="align-middle fw-medium">{{ session('error') ?: $errors->first() }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    {{-- 2. 4 Bento KPI Metric Cards --}}
    <div class="row g-3 mb-4">
      <div class="col-xl-3 col-md-6">
        <div class="mp-kpi-card dossier-kpi-card mp-kpi-total">
          <div class="mp-kpi-icon">
            <i class="bi bi-folder2-open"></i>
          </div>
          <div class="mp-kpi-info">
            <div class="mp-kpi-label">Total Projects</div>
            <h3 class="mp-kpi-value">{{ number_format($kpis['total_projects']) }}</h3>
            <div class="mp-kpi-sub">
              <i class="bi bi-collection text-primary" style="font-size:0.75rem;"></i>
              <span>All Registered Master Files</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="mp-kpi-card dossier-kpi-card mp-kpi-progress">
          <div class="mp-kpi-icon">
            <i class="bi bi-clock-history"></i>
          </div>
          <div class="mp-kpi-info">
            <div class="mp-kpi-label">In Progress</div>
            <h3 class="mp-kpi-value">{{ number_format($kpis['in_progress']) }}</h3>
            <div class="mp-kpi-sub">
              <i class="bi bi-arrow-repeat text-primary" style="font-size:0.75rem;"></i>
              <span>Advancing Through Stages</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="mp-kpi-card dossier-kpi-card mp-kpi-returned">
          <div class="mp-kpi-icon">
            <i class="bi bi-arrow-counterclockwise"></i>
          </div>
          <div class="mp-kpi-info">
            <div class="mp-kpi-label">Returned For Correction</div>
            <h3 class="mp-kpi-value">{{ number_format($kpis['returned_for_correction']) }}</h3>
            <div class="mp-kpi-sub">
              <i class="bi bi-exclamation-circle-fill text-danger" style="font-size:0.75rem;"></i>
              <span>Action Required Upstream</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="mp-kpi-card dossier-kpi-card mp-kpi-completed">
          <div class="mp-kpi-icon">
            <i class="bi bi-check2-circle"></i>
          </div>
          <div class="mp-kpi-info">
            <div class="mp-kpi-label">Completed</div>
            <h3 class="mp-kpi-value">{{ number_format($kpis['completed']) }}</h3>
            <div class="mp-kpi-sub">
              <i class="bi bi-patch-check-fill text-success" style="font-size:0.75rem;"></i>
              <span>Statutory Clearances Granted</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="mp-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="mp-directory-header">
        <h3 class="mp-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          Registered Master Projects Directory
        </h3>

        <div class="mp-quick-tabs">
          <button type="button" class="mp-tab-pill {{ !$status ? 'active' : '' }}" data-filter="all">
            All <span class="mp-tab-count">{{ $kpis['total_projects'] }}</span>
          </button>
          <button type="button" class="mp-tab-pill {{ $status === 'in_progress' ? 'active' : '' }}" data-filter="in_progress">
            In Progress <span class="mp-tab-count">{{ $kpis['in_progress'] }}</span>
          </button>
          <button type="button" class="mp-tab-pill {{ $status === 'returned_for_correction' ? 'active' : '' }}" data-filter="returned_for_correction">
            Returned <span class="mp-tab-count">{{ $kpis['returned_for_correction'] }}</span>
          </button>
          <button type="button" class="mp-tab-pill {{ $status === 'completed' ? 'active' : '' }}" data-filter="completed">
            Completed <span class="mp-tab-count">{{ $kpis['completed'] }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="mp-toolbar">
        <div class="mp-search-wrap">
          <i class="fa fa-search mp-search-icon"></i>
          <input type="text" id="mp_table_search" class="mp-search-input"
                 value="{{ $search }}"
                 placeholder="Search Master ID, client, village, survey no, mineral, MIMAS...">
          <button type="button" id="mp_search_clear" class="mp-search-clear" title="Clear Search"
                  style="{{ $search ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_branch" class="mp-filter-select" aria-label="Filter by Branch">
          <option value="">All Branches</option>
          @foreach($branches as $b)
            <option value="{{ $b->branch_name }}" {{ (string)$branchId === (string)$b->id ? 'selected' : '' }}>
              {{ $b->branch_name }}
            </option>
          @endforeach
        </select>

        <select id="filter_stage" class="mp-filter-select" aria-label="Filter by Current Stage">
          <option value="">All Stages</option>
          @foreach($stages as $key => $lbl)
            <option value="{{ $key }}" {{ $stage === $key ? 'selected' : '' }}>{{ $lbl }}</option>
          @endforeach
        </select>

        <select id="filter_status" class="mp-filter-select" aria-label="Filter by Pipeline Status">
          <option value="">All Statuses</option>
          @foreach($statuses as $key => $lbl)
            <option value="{{ $key }}" {{ $status === $key ? 'selected' : '' }}>{{ $lbl }}</option>
          @endforeach
        </select>

        <button type="button" id="btn_reset_filters" class="btn-mp-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="mp_page_length" class="mp-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="mp-table-wrap">
        <table id="mpTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>Master Project ID</th>
              <th>Client / Company</th>
              <th>Concession Parcel</th>
              <th>Departments</th>
              <th>Current Stage</th>
              <th>Pipeline Status</th>
              <th>Last Movement</th>
              <th class="text-end" style="min-width: 115px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($projects as $p)
            @php
              $customerName = $p->customer?->customer_name ?: ($p->customer?->company_name ?: 'N/A');
              $initials = strtoupper(substr($customerName, 0, 2));
              $stageDots = [
                'lease'       => '#2563EB',
                'survey_dgps' => '#059669',
                'survey_drone'=> '#0891B2',
                'mining'      => '#D97706',
                'environment' => '#0F766E',
                'ppt'         => '#7C3AED',
                'completed'   => '#16A34A',
              ];
              $dotColor = $stageDots[$p->current_stage] ?? '#64748B';
              $badge = $p->status_badge;
              $statusBadgeClass = match($p->pipeline_status) {
                'completed'               => 'mp-status-completed',
                'in_progress'             => 'mp-status-progress',
                'returned_for_correction' => 'mp-status-returned',
                'under_scrutiny'          => 'mp-status-scrutiny',
                default                   => 'mp-status-neutral',
              };
            @endphp
            <tr id="mp_row_{{ $p->id }}" class="{{ $p->isReturnedForCorrection() ? 'tr-returned' : '' }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('master-pipeline.timeline', $p->id) }}" class="mp-ref-link" title="Open 360° Pipeline Timeline">
                    <i class="bi bi-diagram-3 text-primary" style="font-size:0.85rem;"></i>
                    <span>{{ $p->master_application_id }}</span>
                  </a>
                </div>
                @if($p->branch?->branch_name)
                  <div class="mt-1">
                    <span class="mp-branch-chip">
                      <i class="fa fa-code-branch me-1 opacity-75"></i>{{ $p->branch->branch_name }}
                    </span>
                  </div>
                @endif
                <div class="mp-date-sub">
                  <i class="bi bi-calendar3 me-1"></i>{{ $p->created_at ? $p->created_at->format('d M Y') : 'N/A' }}
                </div>
              </td>
              <td>
                <div class="mp-client-group">
                  <div class="mp-avatar">{{ $initials }}</div>
                  <div class="mp-client-info">
                    <div class="mp-client-name" title="{{ $customerName }}">{{ $customerName }}</div>
                    @if($p->customer?->company_name && $p->customer?->company_name !== $customerName)
                      <div class="mp-company-sub" title="{{ $p->customer->company_name }}">{{ $p->customer->company_name }}</div>
                    @endif
                    <div class="mp-client-meta">
                      @if($p->customer?->mobile_num)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $p->customer->mobile_num }}</span>
                      @endif
                      @if($p->customer?->mimas_no)
                        <span class="mp-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-fingerprint text-primary me-1"></i>{{ $p->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div class="mp-parcel-village" title="{{ $p->village ?? '—' }}">
                  {{ $p->village ?? '—' }}@if($p->taluk), <span class="fw-normal text-muted">{{ $p->taluk }}</span>@endif
                </div>
                <div class="d-flex flex-wrap gap-1 mt-1">
                  @if($p->area_extent_ha)
                    <span class="mp-extent-chip">{{ $p->area_extent_ha }} Ha</span>
                  @endif
                  @if($p->mineral_name)
                    <span class="mp-mineral-chip">{{ $p->mineral_name }}</span>
                  @endif
                </div>
                @if($p->survey_numbers)
                  <div class="mp-sf-sub text-truncate" style="max-width:170px;" title="S.F. Nos: {{ $p->survey_numbers }}">
                    <i class="bi bi-geo-alt-fill me-1"></i>S.F.: {{ $p->survey_numbers }}
                  </div>
                @endif
              </td>
              <td>
                <div class="d-flex flex-wrap gap-1" style="max-width: 175px;">
                  @if($p->leaseApplication)
                    <a href="{{ route('viewapplication', ['id' => $p->lease_application_id]) }}" class="pill-dept pill-dept-la" title="Lease: {{ $p->leaseApplication->application_no ?? 'LA-'.$p->leaseApplication->id }}">
                      LA-{{ $p->leaseApplication->id }}
                    </a>
                  @endif

                  @if($p->dgpsSurvey)
                    <a href="{{ route('dgps-survey.show', $p->dgps_survey_id) }}" class="pill-dept pill-dept-dgps" title="DGPS: {{ $p->dgpsSurvey->survey_no ?? 'DGPS-'.$p->dgpsSurvey->id }}">
                      DGPS-{{ $p->dgpsSurvey->id }}
                    </a>
                  @endif

                  @if($p->droneSurvey)
                    <a href="{{ route('drone-survey.show', $p->drone_survey_id) }}" class="pill-dept pill-dept-drone" title="Drone: {{ $p->droneSurvey->survey_no ?? 'DRN-'.$p->droneSurvey->id }}">
                      DRN-{{ $p->droneSurvey->id }}
                    </a>
                  @endif

                  @if($p->miningApplication)
                    <a href="{{ route('projectfolder', ['id' => $p->mining_application_id]) }}" class="pill-dept pill-dept-mining" title="Mining: {{ $p->miningApplication->application_no ?? 'MP-'.$p->miningApplication->id }}">
                      MP-{{ $p->miningApplication->id }}
                    </a>
                  @endif

                  @if($p->environmentProject)
                    <a href="{{ route('eviron.show', $p->environment_project_id) }}" class="pill-dept pill-dept-env" title="Environment: {{ $p->environmentProject->project_code ?? 'ENV-'.$p->environmentProject->id }}">
                      ENV-{{ $p->environmentProject->id }}
                    </a>
                  @endif

                  @if($p->pptApplication)
                    <a href="{{ route('ppt-department.show', $p->ppt_application_id) }}" class="pill-dept pill-dept-ppt" title="PPT: {{ $p->pptApplication->application_no ?? 'PPT-'.$p->pptApplication->id }}">
                      PPT-{{ $p->pptApplication->id }}
                    </a>
                  @endif

                  @if(!$p->lease_application_id && !$p->dgps_survey_id && !$p->drone_survey_id && !$p->mining_application_id && !$p->environment_project_id && !$p->ppt_application_id)
                    <span class="small text-muted" style="font-size:0.72rem;">None linked</span>
                  @endif
                </div>
              </td>
              <td>
                <span class="mp-stage-pill">
                  <span class="mp-stage-dot" style="background-color: {{ $dotColor }};"></span>
                  <span>{{ $p->stage_label }}</span>
                </span>
                <span class="d-none">stage_key:{{ $p->current_stage }}</span>
              </td>
              <td>
                <span class="mp-status-badge {{ $statusBadgeClass }}">
                  <span class="mp-status-dot"></span>
                  <i class="bi {{ $badge['icon'] }}" style="font-size:0.72rem;"></i>
                  <span>{{ $badge['label'] }}</span>
                </span>
                <span class="d-none">status_key:{{ $p->pipeline_status }}</span>
              </td>
              <td>
                @if($p->latestMovement)
                  <div class="small fw-bold text-truncate" style="color: var(--mp-text-primary); font-size:0.78rem; max-width:135px;" title="{{ $p->latestMovement->action_label }}">
                    {{ $p->latestMovement->action_label }}
                  </div>
                  <div class="small" style="color: var(--mp-text-muted); font-size:0.72rem;">
                    <i class="bi bi-clock me-1"></i>{{ $p->latestMovement->created_at->diffForHumans() }}
                  </div>
                @else
                  <span class="small" style="color: var(--mp-text-muted); font-size:0.74rem;">Initial</span>
                @endif
              </td>
              <td class="text-end" style="min-width: 115px; white-space: nowrap;">
                <div class="mp-action-dock">
                  <a href="{{ route('master-pipeline.timeline', $p->id) }}"
                     class="btn-mp-timeline"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="View 360° Master Timeline">
                    <i class="bi bi-compass"></i>
                    <span>Timeline</span>
                    <i class="bi bi-chevron-right" style="font-size:0.65rem;"></i>
                  </a>
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="mp_dt_footer_container"></div>
    </div>

  </div>
</div>

@endsection

@section('scripts')
@php
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--mp-surface-subtle);border:1px solid var(--mp-border);"><i class="bi bi-folder-x fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--mp-text-primary);">No Master Projects Found</h5><p class="small mb-0" style="color:var(--mp-text-muted);">Try adjusting your keyword search, stage, or branch filter criteria.</p></div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#mpTable')) {
    $('#mpTable').DataTable().destroy();
  }

  function initMpTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#mpTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var mpTable = $('#mpTable').DataTable({
    paging: true,
    pageLength: 10,
    searching: true,
    ordering: true,
    order: [[0, 'asc']],
    info: true,
    responsive: false,
    autoWidth: false,
    dom: 't',
    columnDefs: [
      { orderable: false, targets: [8] }
    ],
    language: {
      emptyTable: @json($emptyTableHtml),
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching master projects found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ projects',
      infoEmpty: 'Showing 0 to 0 of 0 projects',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initMpTooltips();
    }
  });

  // ==========================================================================
  // 2. CUSTOM FOOTER DOCK RENDERING
  // ==========================================================================
  function renderCustomFooter(api) {
    var info = api.page.info();
    if (!info) return;

    var totalPages = info.pages || 1;
    var currentPage = info.page;

    var html = '<div class="mp-dt-footer">';
    html += '<div class="mp-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--mp-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--mp-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> projects';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 projects';
    }
    html += '</div>';

    html += '<div class="mp-dt-paginate">';
    var prevDisabled = currentPage === 0 ? ' disabled' : '';
    html += '<button type="button" class="paginate_button prev' + prevDisabled + '" data-page="' + (currentPage - 1) + '"' + (currentPage === 0 ? ' disabled' : '') + '><i class="fa fa-angle-left"></i></button>';

    for (var i = 0; i < totalPages; i++) {
      if (totalPages > 7) {
        if (i !== 0 && i !== totalPages - 1 && Math.abs(i - currentPage) > 2) {
          if (Math.abs(i - currentPage) === 3) {
            html += '<span class="px-1 text-muted">...</span>';
          }
          continue;
        }
      }
      var activeClass = i === currentPage ? ' current' : '';
      html += '<button type="button" class="paginate_button' + activeClass + '" data-page="' + i + '">' + (i + 1) + '</button>';
    }

    var nextDisabled = (currentPage >= totalPages - 1 || totalPages === 0) ? ' disabled' : '';
    html += '<button type="button" class="paginate_button next' + nextDisabled + '" data-page="' + (currentPage + 1) + '"' + (currentPage >= totalPages - 1 ? ' disabled' : '') + '><i class="fa fa-angle-right"></i></button>';
    html += '</div></div>';

    $('#mp_dt_footer_container').html(html);

    $('#mp_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  renderCustomFooter(mpTable);
  initMpTooltips();

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ ($search !== '' || $branchId || $stage || $status) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#mp_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#mp_search_clear').show();
    } else {
      $('#mp_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      mpTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#mp_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#mp_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('master-pipeline.index'));
      return;
    }
    mpTable.search('').draw('full-reset');
    $('#mp_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#mp_table_search').focus();
    }
  });

  // Branch Filter (Column 1: Master Project ID & Branch)
  $('#filter_branch').on('change', function() {
    var val = $(this).val();
    mpTable.column(1).search(val ? val : '', true, false).draw('full-reset');
  });

  // Current Stage Filter (Column 5: Current Stage)
  $('#filter_stage').on('change', function() {
    var val = $(this).val();
    mpTable.column(5).search(val ? 'stage_key:' + val : '', true, false).draw('full-reset');
  });

  // Pipeline Status Filter (Column 6: Pipeline Status)
  $('#filter_status').on('change', function() {
    var val = $(this).val();
    mpTable.column(6).search(val ? 'status_key:' + val : '', true, false).draw('full-reset');
    syncTabState(val);
  });

  // Page Length Select
  $('#mp_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    mpTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.mp-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('master-pipeline.index'));
      return;
    }

    $('.mp-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'all') {
      $('#filter_status').val('');
      mpTable.column(6).search('').draw('full-reset');
    } else {
      $('#filter_status').val(filter);
      mpTable.column(6).search('status_key:' + filter, true, false).draw('full-reset');
    }
  });

  function syncTabState(statusVal) {
    $('.mp-tab-pill').removeClass('active');
    if (!statusVal) {
      $('.mp-tab-pill[data-filter="all"]').addClass('active');
    } else if (['in_progress', 'returned_for_correction', 'completed'].includes(statusVal)) {
      $('.mp-tab-pill[data-filter="' + statusVal + '"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('master-pipeline.index'));
      return;
    }

    $('#mp_table_search').val('');
    $('#mp_search_clear').hide();
    $('#filter_branch').val('');
    $('#filter_stage').val('');
    $('#filter_status').val('');
    $('#mp_page_length').val('10');

    $('.mp-tab-pill').removeClass('active');
    $('.mp-tab-pill[data-filter="all"]').addClass('active');

    mpTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});
</script>
@endsection
