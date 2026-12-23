@extends('layouts.app')
@section('title', 'DGPS Land Survey Register')
@section('main_content')

<style>
/* ==========================================================================
   DGPS LAND SURVEY REGISTER — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --dgps-surface: #FFFFFF;
    --dgps-surface-subtle: #F8FAFC;
    --dgps-border: #E2E8F0;
    --dgps-border-subtle: #F1F5F9;
    --dgps-text-primary: #0F172A;
    --dgps-text-secondary: #475569;
    --dgps-text-muted: #64748B;
    --dgps-table-header-bg: #F8FAFC;
    --dgps-row-hover: rgba(37, 99, 235, 0.03);
    --dgps-primary: #0F1E4D;
    --dgps-primary-hover: #1E3A8A;
    --dgps-accent-blue: #2563EB;
    --dgps-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --dgps-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
}

body[data-theme-version="dark"] {
    --dgps-surface: #121826;
    --dgps-surface-subtle: #1A2234;
    --dgps-border: #232F48;
    --dgps-border-subtle: #1E293B;
    --dgps-text-primary: #F8FAFC;
    --dgps-text-secondary: #CBD5E1;
    --dgps-text-muted: #8391A9;
    --dgps-table-header-bg: #151D2E;
    --dgps-row-hover: rgba(59, 130, 246, 0.08);
    --dgps-primary: #3B82F6;
    --dgps-primary-hover: #60A5FA;
    --dgps-accent-blue: #60A5FA;
    --dgps-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --dgps-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
}

.dgps-directory-container {
    padding-bottom: 2.5rem;
}

/* ==========================================================================
   1. EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.dgps-header-suite {
    background: var(--dgps-surface);
    border: 1px solid var(--dgps-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--dgps-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.dgps-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.dgps-header-suite > :last-child {
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .dgps-header-suite { padding: 1.1rem 1rem; }
    .dgps-header-suite > :last-child,
    .dgps-header-suite .btn-dgps-primary { width: 100%; justify-content: center; }
    .dgps-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.dgps-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--dgps-text-muted);
    margin-bottom: 0.35rem;
}

.dgps-breadcrumb a {
    color: var(--dgps-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.dgps-breadcrumb a:hover {
    color: var(--dgps-accent-blue);
}

.dgps-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.dgps-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.dgps-brand-icon {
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

body[data-theme-version="dark"] .dgps-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.dgps-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--dgps-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.dgps-badge-version {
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

body[data-theme-version="dark"] .dgps-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.dgps-subtext {
    font-size: 0.875rem;
    color: var(--dgps-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-dgps-primary {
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

.btn-dgps-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-dgps-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-dgps-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.dgps-kpi-card {
    background: var(--dgps-surface);
    border: 1px solid var(--dgps-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--dgps-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.dgps-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--dgps-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.dgps-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.dgps-kpi-icon {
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

.dgps-kpi-info {
    flex: 1;
    min-width: 0;
}

.dgps-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--dgps-text-muted);
    margin-bottom: 0.25rem;
}

.dgps-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--dgps-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.dgps-kpi-sub {
    font-size: 0.75rem;
    color: var(--dgps-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.dgps-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .dgps-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.dgps-kpi-field {
    --kpi-accent-gradient: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.1);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .dgps-kpi-field {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

.dgps-kpi-ready {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .dgps-kpi-ready {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

.dgps-kpi-uploaded {
    --kpi-accent-gradient: linear-gradient(90deg, #7C3AED 0%, #A78BFA 100%);
    --kpi-bg: rgba(124, 58, 237, 0.1);
    --kpi-color: #7C3AED;
}
body[data-theme-version="dark"] .dgps-kpi-uploaded {
    --kpi-bg: rgba(167, 139, 250, 0.15);
    --kpi-color: #C4B5FD;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.dgps-directory-card {
    background: var(--dgps-surface);
    border: 1px solid var(--dgps-border);
    border-radius: 16px;
    box-shadow: var(--dgps-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.dgps-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--dgps-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--dgps-surface-subtle);
}

.dgps-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--dgps-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.dgps-quick-tabs {
    display: inline-flex;
    background: var(--dgps-surface);
    border: 1px solid var(--dgps-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.dgps-tab-pill {
    background: transparent;
    border: none;
    color: var(--dgps-text-secondary);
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

.dgps-tab-pill:hover {
    color: var(--dgps-text-primary);
    background: var(--dgps-surface-subtle);
}

.dgps-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .dgps-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.dgps-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.dgps-tab-pill.active .dgps-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .dgps-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .dgps-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .dgps-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.dgps-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--dgps-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--dgps-surface);
}

.dgps-toolbar > * {
    min-width: 0;
}

.dgps-search-wrap {
    position: relative;
    flex: 2 1 220px;
    min-width: 200px;
}

.dgps-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--dgps-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.dgps-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--dgps-border);
    background: var(--dgps-surface-subtle);
    color: var(--dgps-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.dgps-search-input:focus {
    outline: none;
    background: var(--dgps-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.dgps-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--dgps-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.dgps-search-clear:hover {
    color: var(--dgps-text-primary);
}

.dgps-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--dgps-border);
    background: var(--dgps-surface-subtle);
    color: var(--dgps-text-primary);
    cursor: pointer;
    min-width: 120px;
    max-width: 185px;
    flex: 1 1 125px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.dgps-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-dgps-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--dgps-border);
    background: var(--dgps-surface-subtle);
    color: var(--dgps-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-dgps-reset:hover {
    background: var(--dgps-border);
    color: var(--dgps-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.dgps-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#dgpsTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#dgpsTable thead th {
    background: var(--dgps-table-header-bg) !important;
    color: var(--dgps-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--dgps-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#dgpsTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--dgps-border-subtle) !important;
    color: var(--dgps-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#dgpsTable thead th:first-child,
#dgpsTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#dgpsTable thead th:last-child,
#dgpsTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#dgpsTable th:nth-child(3),
#dgpsTable td:nth-child(3) {
    min-width: 200px;
}

#dgpsTable tbody tr {
    transition: all 0.15s ease;
    cursor: pointer;
}

#dgpsTable tbody tr:hover {
    background-color: var(--dgps-row-hover) !important;
}

#dgpsTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#dgpsTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

/* Reference & Linked Domain Chips */
.dgps-ref-link {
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

.dgps-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .dgps-ref-link {
    color: #60A5FA !important;
}

.dgps-domain-link {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.2);
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.dgps-domain-link:hover {
    background: #2563EB;
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .dgps-domain-link {
    background: rgba(96, 165, 250, 0.12);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.dgps-id-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--dgps-surface-subtle);
    border: 1px solid var(--dgps-border);
    color: var(--dgps-text-muted);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.dgps-date-sub {
    font-size: 0.72rem;
    color: var(--dgps-text-muted);
    margin-top: 0.2rem;
}

/* Client Identity Cell */
.dgps-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.dgps-avatar {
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

body[data-theme-version="dark"] .dgps-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.dgps-client-info {
    min-width: 0;
}

.dgps-client-name {
    font-weight: 700;
    color: var(--dgps-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.dgps-client-meta {
    font-size: 0.75rem;
    color: var(--dgps-text-muted);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.dgps-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--dgps-surface-subtle);
    border: 1px solid var(--dgps-border);
    color: var(--dgps-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Location, Extent & Payment */
.dgps-location-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.78rem;
    font-weight: 600;
    padding: 0.26rem 0.6rem;
    border-radius: 7px;
    background: var(--dgps-surface-subtle);
    border: 1px solid var(--dgps-border);
    color: var(--dgps-text-primary);
}

.dgps-instrument-sub {
    font-size: 0.72rem;
    color: var(--dgps-text-muted);
    margin-top: 0.2rem;
}

.dgps-extent-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.76rem;
    font-weight: 700;
    padding: 0.26rem 0.6rem;
    border-radius: 7px;
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.2);
    white-space: nowrap;
}

body[data-theme-version="dark"] .dgps-extent-badge {
    background: rgba(96, 165, 250, 0.14);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.dgps-files-sub {
    font-size: 0.72rem;
    color: var(--dgps-text-muted);
    margin-top: 0.2rem;
}

.dgps-pay-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.73rem;
    font-weight: 700;
    padding: 0.22rem 0.58rem;
    border-radius: 6px;
    white-space: nowrap;
}

.dgps-pay-paid {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.dgps-pay-partial {
    background: rgba(245, 158, 11, 0.12);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.dgps-pay-pending {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.25);
}

body[data-theme-version="dark"] .dgps-pay-paid { background: rgba(16, 185, 129, 0.18); color: #34D399; }
body[data-theme-version="dark"] .dgps-pay-partial { background: rgba(245, 158, 11, 0.18); color: #FBBF24; }
body[data-theme-version="dark"] .dgps-pay-pending { background: rgba(239, 68, 68, 0.18); color: #F87171; }

/* Status Badges with Pulse Halos */
.dgps-status-badge {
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

.dgps-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes dgps-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes dgps-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes dgps-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.dgps-status-completed {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.dgps-status-completed .dgps-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: dgps-pulse-green 2s infinite;
}

.dgps-status-progress {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.dgps-status-progress .dgps-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: dgps-pulse-amber 2s infinite;
}

.dgps-status-scheduled {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.dgps-status-scheduled .dgps-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: dgps-pulse-blue 2s infinite;
}

.dgps-status-pending {
    background: rgba(100, 116, 139, 0.1);
    color: #475569;
    border: 1px solid rgba(100, 116, 139, 0.25);
}
.dgps-status-pending .dgps-status-dot {
    background: #64748B;
}

body[data-theme-version="dark"] .dgps-status-completed { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .dgps-status-progress { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }
body[data-theme-version="dark"] .dgps-status-scheduled { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .dgps-status-pending { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; }

/* Action Buttons Dock */
.dgps-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-dgps-dock {
    width: 34px;
    height: 34px;
    min-width: 34px;
    min-height: 34px;
    padding: 0;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.85rem;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.18s cubic-bezier(0.16, 1, 0.3, 1);
    border: 1px solid transparent;
    flex-shrink: 0;
}

.btn-dgps-dock:hover {
    transform: translateY(-2px);
}

.btn-dock-dossier {
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB !important;
    border-color: rgba(37, 99, 235, 0.22);
}
.btn-dock-dossier:hover {
    background: #2563EB;
    color: #FFFFFF !important;
    border-color: #2563EB;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
}
body[data-theme-version="dark"] .btn-dock-dossier {
    background: rgba(59, 130, 246, 0.15);
    color: #93C5FD !important;
    border-color: rgba(59, 130, 246, 0.32);
}

.btn-dock-edit-survey {
    background: rgba(217, 119, 6, 0.09);
    color: #D97706 !important;
    border-color: rgba(217, 119, 6, 0.24);
}
.btn-dock-edit-survey:hover {
    background: #D97706;
    color: #FFFFFF !important;
    border-color: #D97706;
    box-shadow: 0 4px 10px rgba(217, 119, 6, 0.3);
}
body[data-theme-version="dark"] .btn-dock-edit-survey {
    background: rgba(245, 158, 11, 0.15);
    color: #FBBF24 !important;
    border-color: rgba(245, 158, 11, 0.32);
}

/* ==========================================================================
   5. CUSTOM DATATABLES FOOTER DOCK & PAGINATION
   ========================================================================== */
.dgps-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--dgps-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--dgps-surface-subtle);
}

.dgps-dt-info {
    font-size: 0.8125rem;
    color: var(--dgps-text-muted);
    font-weight: 500;
}

.dgps-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.dgps-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--dgps-border);
    background: var(--dgps-surface);
    color: var(--dgps-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.dgps-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--dgps-surface-subtle);
    color: var(--dgps-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.dgps-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .dgps-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.dgps-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .dgps-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
body[data-theme-version="dark"] .content-body .card {
    background-color: var(--dgps-surface) !important;
    border-color: var(--dgps-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--dgps-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--dgps-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--dgps-text-secondary) !important;
}

@media screen {
    .dgps-directory-container {
        --dgps-inset: clamp(.85rem, 2vw, 1.35rem);
        --dgps-gap: clamp(.65rem, 1.5vw, 1.1rem);
        --dgps-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
        --dgps-mint: #def5ee;
        --dgps-mint-ink: #0f6656;
        --dgps-lavender: #eae5ff;
        --dgps-lavender-ink: #4930a3;
        --dgps-focus: #7862cd;
        --dgps-row-hover: rgb(167 139 250 / .12);
        padding-inline: var(--dgps-inset);
    }
    body[data-theme-version="dark"] .dgps-directory-container {
        --dgps-mint: #20443c;
        --dgps-mint-ink: #99f6e4;
        --dgps-lavender: #392d55;
        --dgps-lavender-ink: #ddd6fe;
        --dgps-focus: #b7a6ff;
    }
    .dgps-directory-container :is(.dgps-header-suite, .dgps-directory-header) { background: var(--dgps-wash), var(--dgps-surface); }
    .dgps-directory-container :is(.dgps-header-suite, .dgps-directory-header, .dgps-toolbar, .dgps-dt-footer) {
        padding: var(--dgps-inset);
        gap: var(--dgps-gap);
    }
    .dgps-directory-container .dgps-header-suite .dgps-brand-icon {
        background: var(--dgps-lavender);
        color: var(--dgps-lavender-ink);
        box-shadow: var(--dgps-shadow-card);
    }
    .dgps-directory-container :is(.dgps-quick-tabs, .dgps-dt-paginate, .dgps-heading) { flex-wrap: wrap; }
    .dgps-directory-container .dgps-kpi-grid { --bs-gutter-x: var(--dgps-gap); --bs-gutter-y: var(--dgps-gap); }
    .dgps-directory-container .dgps-kpi-card {
        padding: var(--dgps-inset);
        background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--dgps-surface);
    }
    .dgps-directory-container .dgps-kpi-grid > :nth-child(even) .dgps-kpi-card {
        background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--dgps-surface);
    }
    .dgps-directory-container .dgps-kpi-card:hover { border-color: var(--dgps-focus); }
    .dgps-directory-container .dgps-header-suite .btn-dgps-primary {
        min-height: 42px;
        background: linear-gradient(125deg, #17366b, #4930a3);
    }
    .dgps-directory-container .dgps-toolbar { align-items: center; background: var(--dgps-surface-subtle); }
    .dgps-directory-container :is(.dgps-search-input, .dgps-filter-select, .btn-dgps-reset) {
        min-height: 40px;
        background-color: var(--dgps-surface);
    }
    .dgps-directory-container .btn-dgps-reset:hover { background: var(--dgps-mint); color: var(--dgps-mint-ink); }
    .dgps-directory-container :is(.dgps-quick-tabs .dgps-tab-pill.active, .dgps-dt-paginate .paginate_button.current) {
        background: var(--dgps-lavender) !important;
        color: var(--dgps-lavender-ink) !important;
        border-color: var(--dgps-focus) !important;
        box-shadow: none;
    }
    .dgps-directory-container .dgps-tab-pill.active .dgps-tab-count { background: var(--dgps-surface); color: var(--dgps-lavender-ink); }
    .dgps-directory-container #dgpsTable thead th { background: var(--dgps-lavender) !important; color: var(--dgps-lavender-ink) !important; }
    .dgps-directory-container #dgpsTable :is(th, td) { padding-block: .75rem !important; }
    .dgps-directory-container #dgpsTable tbody tr:hover td:first-child { box-shadow: inset 3px 0 0 var(--dgps-focus); }
    .dgps-directory-container .dgps-action-dock { gap: .35rem; }
    .dgps-directory-container :is(a, button, input, select):focus-visible {
        outline: 2px solid var(--dgps-focus);
        outline-offset: 2px;
    }
    @media (max-width: 575.98px) {
        .dgps-directory-container .dgps-toolbar .dgps-search-wrap { flex-basis: 100%; min-width: 0; }
        .dgps-directory-container .dgps-toolbar .dgps-filter-select { max-width: none; }
    }
}

@media screen and (prefers-reduced-motion: no-preference) {
    .dgps-directory-container :is(button, .btn, .btn-dgps-dock, .btn-dgps-primary):not(.dgps-search-clear, .btn-close) {
        position: relative;
    }
    .dgps-directory-container .dgps-kpi-card::after,
    .dgps-directory-container :is(button, .btn, .btn-dgps-dock, .btn-dgps-primary):not(:disabled, .disabled, [aria-disabled="true"])::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
        opacity: .4;
    }
    .dgps-directory-container .dgps-kpi-card:hover::after,
    .dgps-directory-container :is(button, .btn, .btn-dgps-dock, .btn-dgps-primary):is(:hover, :focus-visible)::before {
        background-position: var(--hover-light-end);
        animation: hover-light-enter var(--hover-light-motion);
    }
}
</style>

@php
  $distinctLocations = $surveys->pluck('location')->filter()->unique()->sort()->values();
@endphp

<div class="content-body default-height">
@if(auth()->user()?->hasRole('Super Admin'))
<!-- <div class="d-flex justify-content-end align-items-center gap-3 mx-4 my-2"><strong>Active applications</strong>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('trash.index',['module'=>'dgps']) }}">Trash</a></div> -->
@endif

  <div class="container-fluid dgps-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="dgps-header-suite">
      <div>
        <div class="dgps-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="dgps-breadcrumb-divider">/</span>
          <span>DGPS Department</span>
          <span class="dgps-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">DGPS Survey</span>
        </div>
        <div class="dgps-title-group">
          <div class="dgps-brand-icon">
            <i class="fa fa-map-marker-alt"></i>
          </div>
          <div>
            <h1 class="dgps-heading">
              DGPS Department — Land Survey
              <span class="dgps-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="dgps-subtext">Boundary demarcation, DGPS rover observations, GTM AutoCAD mapping, and deliverable verification.</p>
          </div>
        </div>
      </div>
      <div>
        @can('dgps.create')
        <a href="{{ route('dgps-survey.step', ['step' => 1, 'new' => 1]) }}" class="btn-dgps-primary">
          <i class="fa fa-plus"></i>
          <span>New DGPS Survey</span>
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

    @if(session('info'))
      <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert" style="background: rgba(37, 99, 235, 0.1); border-left: 4px solid #2563EB !important; color: #1E40AF;">
        <i class="bi bi-info-circle-fill me-2 text-primary fs-5 align-middle"></i>
        <span class="align-middle fw-medium">{{ session('info') }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    @if(session('error') || $errors->any())
      <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert" style="background: rgba(220, 38, 38, 0.08); border-left: 4px solid #DC2626 !important; color: #991B1B;">
        <i class="bi bi-exclamation-triangle-fill me-2 text-danger fs-5 align-middle"></i>
        <span class="align-middle fw-medium">{{ session('error') ?: $errors->first() }}</span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    @endif

    {{-- 2. 4 Bento KPI Metric Cards --}}
    <div class="row mb-4 dgps-kpi-grid">
      <div class="col-xl-3 col-md-6">
        <div class="dgps-kpi-card dossier-kpi-card dgps-kpi-total">
          <div class="dgps-kpi-icon">
            <i class="fa fa-map-marker-alt"></i>
          </div>
          <div class="dgps-kpi-info">
            <div class="dgps-kpi-label">Total Surveys</div>
            <h3 class="dgps-kpi-value">{{ number_format($totalRequests) }}</h3>
            <div class="dgps-kpi-sub">
              <i class="fa fa-layer-group text-primary" style="font-size:0.7rem;"></i>
              <span>Registered DGPS Requests</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="dgps-kpi-card dossier-kpi-card dgps-kpi-field">
          <div class="dgps-kpi-icon">
            <i class="fa fa-satellite"></i>
          </div>
          <div class="dgps-kpi-info">
            <div class="dgps-kpi-label">Field Survey Active</div>
            <h3 class="dgps-kpi-value">{{ number_format($fieldSurveyCount) }}</h3>
            <div class="dgps-kpi-sub">
              <i class="fa fa-compass text-warning" style="font-size:0.7rem;"></i>
              <span>On-Site Demarcation</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="dgps-kpi-card dossier-kpi-card dgps-kpi-ready">
          <div class="dgps-kpi-icon">
            <i class="fa fa-file-alt"></i>
          </div>
          <div class="dgps-kpi-info">
            <div class="dgps-kpi-label">Reports Ready</div>
            <h3 class="dgps-kpi-value">{{ number_format($reportsReadyCount) }}</h3>
            <div class="dgps-kpi-sub">
              <i class="fa fa-check-circle text-success" style="font-size:0.7rem;"></i>
              <span>Completed Field Surveys</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="dgps-kpi-card dossier-kpi-card dgps-kpi-uploaded">
          <div class="dgps-kpi-icon">
            <i class="fa fa-cloud-upload-alt"></i>
          </div>
          <div class="dgps-kpi-info">
            <div class="dgps-kpi-label">GTM Uploaded</div>
            <h3 class="dgps-kpi-value">{{ number_format($gtmUploadedCount) }}</h3>
            <div class="dgps-kpi-sub">
              <i class="fa fa-certificate text-primary" style="font-size:0.7rem;"></i>
              <span>Verified Deliverables</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="dgps-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="dgps-directory-header">
        <h3 class="dgps-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          DGPS Survey Requests Register
        </h3>

        <div class="dgps-quick-tabs">
          <button type="button" class="dgps-tab-pill {{ !request('status') ? 'active' : '' }}" data-filter="all">
            All <span class="dgps-tab-count">{{ $totalRequests }}</span>
          </button>
          <button type="button" class="dgps-tab-pill {{ request('status') === 'field' ? 'active' : '' }}" data-filter="field">
            Field Survey <span class="dgps-tab-count">{{ $fieldSurveyCount }}</span>
          </button>
          <button type="button" class="dgps-tab-pill {{ request('status') === 'completed' ? 'active' : '' }}" data-filter="completed">
            Completed <span class="dgps-tab-count">{{ $reportsReadyCount }}</span>
          </button>
          <button type="button" class="dgps-tab-pill {{ request('status') === 'uploaded' ? 'active' : '' }}" data-filter="uploaded">
            GTM Uploaded <span class="dgps-tab-count">{{ $gtmUploadedCount }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="dgps-toolbar">
        <div class="dgps-search-wrap">
          <i class="fa fa-search dgps-search-icon"></i>
          <input type="text" id="dgps_table_search" class="dgps-search-input"
                 value="{{ request('search') }}"
                 placeholder="Search survey no, client, location, lease no, MIMAS...">
          <button type="button" id="dgps_search_clear" class="dgps-search-clear" title="Clear Search"
                  style="{{ request('search') ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_location" class="dgps-filter-select" aria-label="Filter by Location">
          <option value="">All Locations</option>
          @foreach($distinctLocations as $loc)
            <option value="{{ $loc }}">{{ $loc }}</option>
          @endforeach
        </select>

        <select id="filter_survey_status" class="dgps-filter-select" aria-label="Filter by Survey Status">
          <option value="">All Survey Statuses</option>
          <option value="Scheduled">Scheduled</option>
          <option value="In Progress" {{ request('status') === 'field' ? 'selected' : '' }}>In Progress</option>
          <option value="Completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
        </select>

        <select id="filter_report_status" class="dgps-filter-select" aria-label="Filter by Report Status">
          <option value="">All Report Statuses</option>
          <option value="Pending">Pending</option>
          <option value="Generated">Generated</option>
          <option value="Verified" {{ request('status') === 'uploaded' ? 'selected' : '' }}>Verified</option>
        </select>

        <select id="filter_payment" class="dgps-filter-select" aria-label="Filter by Payment Status">
          <option value="">All Payments</option>
          <option value="Paid">Paid</option>
          <option value="Partial">Partial</option>
          <option value="Pending">Pending</option>
        </select>

        <button type="button" id="btn_reset_filters" class="btn-dgps-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="dgps_page_length" class="dgps-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="dgps-table-wrap">
        <table id="dgpsTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>Survey No.</th>
              <th>Client / Entity</th>
              <th>Location / Village</th>
              <th>Extent</th>
              <th>Survey Status</th>
              <th>Report Status</th>
              <th>Payment</th>
              <th class="text-end" style="min-width: 115px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($surveys as $survey)
            @php
              $clientName = $survey->customer?->company_name ?: ($survey->customer?->customer_name ?: 'Applicant');
              $initials = strtoupper(substr($clientName, 0, 2));
              $extentHa = $survey->surveyed_area_ha ?: ($survey->lease_area_ha ?: ($survey->area_hectares ?? null));
              $surveyBadgeClass = match($survey->survey_status) {
                'completed'   => 'dgps-status-completed',
                'in_progress' => 'dgps-status-progress',
                default       => 'dgps-status-scheduled',
              };
              $reportBadgeClass = match($survey->report_status) {
                'verified'  => 'dgps-status-completed',
                'generated' => 'dgps-status-scheduled',
                default     => 'dgps-status-pending',
              };
              $pStatus = $survey->payment_status ?: 'pending';
              $payBadgeClass = match($pStatus) {
                'paid'    => 'dgps-pay-paid',
                'partial' => 'dgps-pay-partial',
                default   => 'dgps-pay-pending',
              };
            @endphp
            <tr id="dgps_row_{{ $survey->id }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('dgps-survey.show', $survey->id) }}" class="dgps-ref-link" title="View Dossier">
                    <i class="fa fa-satellite-dish text-primary" style="font-size:0.8rem;"></i>
                    <span>{{ $survey->survey_no }}</span>
                  </a>
                </div>
                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                  @if($survey->leaseApplication)
                    <a href="{{ route('viewapplication', ['id' => $survey->lease_application_id]) }}" class="dgps-domain-link" title="Linked Lease {{ $survey->leaseApplication->application_no }}">
                      <i class="fa fa-link me-1"></i>Lease #{{ $survey->leaseApplication->application_no }}
                    </a>
                  @elseif($survey->miningApplication)
                    <a href="{{ route('projectfolder', ['id' => $survey->mining_application_id]) }}" class="dgps-domain-link" title="Linked Mining {{ $survey->miningApplication->application_no }}">
                      <i class="fa fa-mountain me-1"></i>Mining #{{ $survey->miningApplication->application_no }}
                    </a>
                  @elseif($survey->environmentProject)
                    <a href="{{ route('eviron.show', $survey->environment_project_id) }}" class="dgps-domain-link" title="Linked EC {{ $survey->environmentProject->project_code }}" style="background: rgba(16, 185, 129, 0.1); color: #059669; border-color: rgba(16, 185, 129, 0.25);">
                      <i class="fa fa-leaf me-1"></i>EC #{{ $survey->environmentProject->project_code }}
                    </a>
                  @elseif($survey->ecCertificate)
                    <a href="{{ route('ec-certificate.show', $survey->ec_certificate_id) }}" class="dgps-domain-link" title="Linked EC Certificate {{ $survey->ecCertificate->ec_ref_no }}" style="background: rgba(37, 99, 235, 0.1); color: #2563eb; border-color: rgba(37, 99, 235, 0.25);">
                      <i class="fa fa-certificate me-1"></i>EC #{{ $survey->ecCertificate->ec_ref_no }}
                    </a>
                  @endif
                  @if($survey->common_id)
                    <span class="dgps-id-chip" title="Universal Common ID">
                      <i class="fa fa-fingerprint me-1 opacity-75"></i>{{ $survey->common_id }}
                    </span>
                  @endif
                </div>
                @if($survey->survey_date)
                  <div class="dgps-date-sub">
                    <i class="fa fa-calendar-alt me-1"></i>{{ $survey->survey_date->format('d M Y') }}
                  </div>
                @endif
              </td>
              <td>
                <div class="dgps-client-group">
                  <div class="dgps-avatar">{{ $initials }}</div>
                  <div class="dgps-client-info">
                    <div class="dgps-client-name" title="{{ $clientName }}">{{ $clientName }}</div>
                    <div class="dgps-client-meta">
                      @if($survey->customer?->mobile_num)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $survey->customer->mobile_num }}</span>
                      @endif
                      @if($survey->customer?->mimas_no)
                        <span class="dgps-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-fingerprint text-primary me-1"></i>{{ $survey->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div>
                  <span class="dgps-location-pill">
                    <i class="fa fa-location-dot text-danger" style="font-size:0.72rem;"></i>
                    {{ $survey->location ?: '—' }}
                  </span>
                </div>
                @if($survey->instrument_model)
                  <div class="dgps-instrument-sub">
                    <i class="fa fa-crosshairs me-1"></i>{{ $survey->instrument_model }}
                  </div>
                @endif
              </td>
              <td>
                <span class="dgps-extent-badge">
                  {{ $extentHa ? (is_numeric($extentHa) ? number_format((float)$extentHa, 2) . ' Ha' : $extentHa . ' Ha') : '—' }}
                </span>
                <div class="dgps-files-sub">
                  <i class="fa fa-paperclip me-1"></i>{{ $survey->documents->count() }} files
                </div>
              </td>
              <td>
                <span class="dgps-status-badge {{ $surveyBadgeClass }}">
                  <span class="dgps-status-dot"></span>
                  <span>{{ ucwords(str_replace('_', ' ', $survey->survey_status ?: 'scheduled')) }}</span>
                </span>
              </td>
              <td>
                <span class="dgps-status-badge {{ $reportBadgeClass }}">
                  <span class="dgps-status-dot"></span>
                  <span>{{ ucwords(str_replace('_', ' ', $survey->report_status ?: 'pending')) }}</span>
                </span>
              </td>
              <td>
                <span class="dgps-pay-badge {{ $payBadgeClass }}">{{ ucfirst($pStatus) }}</span>
                @if((float)($survey->pending_amount ?? 0) > 0)
                  <div class="small text-danger fw-semibold mt-1" style="font-size:0.72rem;">₹{{ inr((float)$survey->pending_amount) }} due</div>
                @endif
              </td>
              <td class="text-end" style="min-width: 115px; white-space: nowrap;">
                <div class="dgps-action-dock">
                  @if($survey->isDraft() && \App\Http\Middleware\DraftAccess::canResume('dgps'))
                  <a href="{{ route('dgps-survey.step', ['step' => 1, 'resume' => $survey->id]) }}"
                     class="btn btn-sm btn-outline-primary px-3"
                     title="Resume this draft survey" aria-label="Resume draft {{ $survey->survey_no }}">
                    <i class="fa fa-play me-1"></i> Resume
                  </a>
                  @else
                  <a href="{{ route('dgps-survey.show', $survey->id) }}"
                     class="btn-dgps-dock btn-dock-dossier"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="View Dossier"
                     aria-label="View Dossier">
                    <i class="bi bi-eye"></i>
                  </a>
                  @if(! $survey->isDraft() && auth()->user()->can('dgps.create') && (!\App\Services\ApplicationEditAccess::eligible('dgps', $survey) || \App\Support\CompletedEdit::allowed()))
                  <a href="{{ route('dgps-survey.step', ['step' => 1, 'resume' => $survey->id]) }}"
                     class="btn-dgps-dock btn-dock-edit-survey"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="Resume / Edit Survey"
                     aria-label="Resume / Edit Survey">
                    <i class="bi bi-pencil"></i>
                  </a>
                  @endif
                  @endif
                </div>
                @include('pages.corrections.button', ['module'=>'dgps', 'record'=>$survey])
                @if(auth()->user()?->hasRole('Super Admin'))
                <a class="btn btn-sm btn-outline-danger" href="{{ route('trash.preview',['dgps',$survey->id,'trash']) }}" onclick="event.stopPropagation()">Delete</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="dgps_dt_footer_container"></div>
    </div>

  </div>
</div>

@endsection

@section('scripts')
@php
  $canCreateDgps = auth()->user()?->can('dgps.create') ?? false;
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--dgps-surface-subtle);border:1px solid var(--dgps-border);"><i class="fa fa-map-marker-alt fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--dgps-text-primary);">No DGPS Survey Records Found</h5><p class="small mb-3" style="color:var(--dgps-text-muted);">Start by creating a new DGPS land survey request.</p>';
  if ($canCreateDgps) {
      $emptyTableHtml .= '<a href="' . e(route('dgps-survey.step', ['step' => 1, 'new' => 1])) . '" class="btn-dgps-primary"><i class="fa fa-plus"></i><span>Start New Survey</span></a>';
  }
  $emptyTableHtml .= '</div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#dgpsTable')) {
    $('#dgpsTable').DataTable().destroy();
  }

  function initDgpsTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#dgpsTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var dgpsTable = $('#dgpsTable').DataTable({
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
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching DGPS survey records found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ surveys',
      infoEmpty: 'Showing 0 to 0 of 0 surveys',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initDgpsTooltips();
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

    var html = '<div class="dgps-dt-footer">';
    html += '<div class="dgps-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--dgps-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--dgps-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> surveys';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 surveys';
    }
    html += '</div>';

    html += '<div class="dgps-dt-paginate">';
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

    $('#dgps_dt_footer_container').html(html);

    $('#dgps_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  renderCustomFooter(dgpsTable);
  initDgpsTooltips();

  // Row click opens the Survey Dossier (unless clicking on specific links/buttons)
  $('#dgpsTable tbody').on('click', 'tr', function(e) {
    if ($(e.target).closest('a, button, input, select, textarea').length) {
      return;
    }
    var link = $(this).find('a.dgps-ref-link, a.btn-dock-dossier').attr('href');
    if (link) {
      window.location.href = link;
    }
  });

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#dgps_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#dgps_search_clear').show();
    } else {
      $('#dgps_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      dgpsTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#dgps_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#dgps_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('dgps-survey.index'));
      return;
    }
    dgpsTable.search('').draw('full-reset');
    $('#dgps_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#dgps_table_search').focus();
    }
  });

  // Location Filter (Column 3: Location / Village)
  $('#filter_location').on('change', function() {
    var val = $(this).val();
    dgpsTable.column(3).search(val ? val : '', true, false).draw('full-reset');
  });

  // Survey Status Filter (Column 5: Survey Status)
  $('#filter_survey_status').on('change', function() {
    var val = $(this).val();
    dgpsTable.column(5).search(val ? val : '', true, false).draw('full-reset');
    syncTabState();
  });

  // Report Status Filter (Column 6: Report Status)
  $('#filter_report_status').on('change', function() {
    var val = $(this).val();
    dgpsTable.column(6).search(val ? val : '', true, false).draw('full-reset');
    syncTabState();
  });

  // Payment Filter (Column 7: Payment)
  $('#filter_payment').on('change', function() {
    var val = $(this).val();
    dgpsTable.column(7).search(val ? val : '', true, false).draw('full-reset');
  });

  // Page Length Select
  $('#dgps_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    dgpsTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.dgps-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('dgps-survey.index'));
      return;
    }

    $('.dgps-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'field') {
      $('#filter_survey_status').val('In Progress');
      dgpsTable.column(5).search('In Progress', true, false).draw('full-reset');
    } else if (filter === 'completed') {
      $('#filter_survey_status').val('Completed');
      dgpsTable.column(5).search('Completed', true, false).draw('full-reset');
    } else if (filter === 'uploaded') {
      $('#filter_report_status').val('Verified');
      dgpsTable.column(6).search('Verified', true, false).draw('full-reset');
    } else {
      $('#filter_survey_status').val('');
      $('#filter_report_status').val('');
      dgpsTable.column(5).search('').column(6).search('').draw('full-reset');
    }
  });

  function syncTabState() {
    var sVal = $('#filter_survey_status').val();
    var rVal = $('#filter_report_status').val();
    $('.dgps-tab-pill').removeClass('active');

    if (!sVal && !rVal) {
      $('.dgps-tab-pill[data-filter="all"]').addClass('active');
    } else if (sVal === 'In Progress' && !rVal) {
      $('.dgps-tab-pill[data-filter="field"]').addClass('active');
    } else if (sVal === 'Completed' && !rVal) {
      $('.dgps-tab-pill[data-filter="completed"]').addClass('active');
    } else if (rVal === 'Verified' && !sVal) {
      $('.dgps-tab-pill[data-filter="uploaded"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('dgps-survey.index'));
      return;
    }

    $('#dgps_table_search').val('');
    $('#dgps_search_clear').hide();
    $('#filter_location').val('');
    $('#filter_survey_status').val('');
    $('#filter_report_status').val('');
    $('#filter_payment').val('');
    $('#dgps_page_length').val('10');

    $('.dgps-tab-pill').removeClass('active');
    $('.dgps-tab-pill[data-filter="all"]').addClass('active');

    dgpsTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});
</script>
@endsection
