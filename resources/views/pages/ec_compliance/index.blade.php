@extends('layouts.app')
@section('title', 'EC Half-Yearly Compliance Register')
@section('main_content')

<style>
/* ==========================================================================
   EC HALF-YEARLY COMPLIANCE REGISTER — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --comp-surface: #FFFFFF;
    --comp-surface-subtle: #F8FAFC;
    --comp-border: #E2E8F0;
    --comp-border-subtle: #F1F5F9;
    --comp-text-primary: #0F172A;
    --comp-text-secondary: #475569;
    --comp-text-muted: #64748B;
    --comp-table-header-bg: #F8FAFC;
    --comp-row-hover: rgba(37, 99, 235, 0.03);
    --comp-primary: #0F1E4D;
    --comp-primary-hover: #1E3A8A;
    --comp-accent-blue: #2563EB;
    --comp-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --comp-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
}

body[data-theme-version="dark"] {
    --comp-surface: #121826;
    --comp-surface-subtle: #1A2234;
    --comp-border: #232F48;
    --comp-border-subtle: #1E293B;
    --comp-text-primary: #F8FAFC;
    --comp-text-secondary: #CBD5E1;
    --comp-text-muted: #8391A9;
    --comp-table-header-bg: #151D2E;
    --comp-row-hover: rgba(59, 130, 246, 0.08);
    --comp-primary: #3B82F6;
    --comp-primary-hover: #60A5FA;
    --comp-accent-blue: #60A5FA;
    --comp-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --comp-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
}

.comp-directory-container {
    padding-bottom: 2.5rem;
}

/* ==========================================================================
   1. EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.comp-header-suite {
    background: var(--comp-surface);
    border: 1px solid var(--comp-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--comp-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.comp-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.comp-header-suite > :last-child {
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .comp-header-suite { padding: 1.1rem 1rem; }
    .comp-header-suite > :last-child,
    .comp-header-suite .btn-comp-primary { width: 100%; justify-content: center; }
    .comp-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.comp-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--comp-text-muted);
    margin-bottom: 0.35rem;
}

.comp-breadcrumb a {
    color: var(--comp-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.comp-breadcrumb a:hover {
    color: var(--comp-accent-blue);
}

.comp-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.comp-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.comp-brand-icon {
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

body[data-theme-version="dark"] .comp-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.comp-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--comp-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.comp-badge-version {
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

body[data-theme-version="dark"] .comp-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.comp-subtext {
    font-size: 0.875rem;
    color: var(--comp-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-comp-primary {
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

.btn-comp-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-comp-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-comp-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.comp-kpi-card {
    background: var(--comp-surface);
    border: 1px solid var(--comp-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--comp-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.comp-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--comp-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.comp-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.comp-kpi-icon {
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

.comp-kpi-info {
    flex: 1;
    min-width: 0;
}

.comp-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--comp-text-muted);
    margin-bottom: 0.25rem;
}

.comp-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--comp-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.comp-kpi-sub {
    font-size: 0.75rem;
    color: var(--comp-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.comp-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .comp-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.comp-kpi-lab {
    --kpi-accent-gradient: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.1);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .comp-kpi-lab {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

.comp-kpi-uploaded {
    --kpi-accent-gradient: linear-gradient(90deg, #7C3AED 0%, #A78BFA 100%);
    --kpi-bg: rgba(124, 58, 237, 0.1);
    --kpi-color: #7C3AED;
}
body[data-theme-version="dark"] .comp-kpi-uploaded {
    --kpi-bg: rgba(167, 139, 250, 0.15);
    --kpi-color: #C4B5FD;
}

.comp-kpi-complete {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .comp-kpi-complete {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.comp-directory-card {
    background: var(--comp-surface);
    border: 1px solid var(--comp-border);
    border-radius: 16px;
    box-shadow: var(--comp-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.comp-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--comp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--comp-surface-subtle);
}

.comp-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--comp-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.comp-quick-tabs {
    display: inline-flex;
    background: var(--comp-surface);
    border: 1px solid var(--comp-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.comp-tab-pill {
    background: transparent;
    border: none;
    color: var(--comp-text-secondary);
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

.comp-tab-pill:hover {
    color: var(--comp-text-primary);
    background: var(--comp-surface-subtle);
}

.comp-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .comp-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.comp-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.comp-tab-pill.active .comp-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .comp-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .comp-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .comp-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.comp-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--comp-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--comp-surface);
}

.comp-toolbar > * {
    min-width: 0;
}

.comp-search-wrap {
    position: relative;
    flex: 2 1 220px;
    min-width: 200px;
}

.comp-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--comp-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.comp-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--comp-border);
    background: var(--comp-surface-subtle);
    color: var(--comp-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.comp-search-input:focus {
    outline: none;
    background: var(--comp-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.comp-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--comp-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.comp-search-clear:hover {
    color: var(--comp-text-primary);
}

.comp-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--comp-border);
    background: var(--comp-surface-subtle);
    color: var(--comp-text-primary);
    cursor: pointer;
    min-width: 120px;
    max-width: 185px;
    flex: 1 1 125px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.comp-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-comp-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--comp-border);
    background: var(--comp-surface-subtle);
    color: var(--comp-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-comp-reset:hover {
    background: var(--comp-border);
    color: var(--comp-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.comp-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#compTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#compTable thead th {
    background: var(--comp-table-header-bg) !important;
    color: var(--comp-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--comp-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#compTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--comp-border-subtle) !important;
    color: var(--comp-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#compTable thead th:first-child,
#compTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#compTable thead th:last-child,
#compTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#compTable th:nth-child(3),
#compTable td:nth-child(3) {
    min-width: 200px;
}

#compTable tbody tr {
    transition: all 0.15s ease;
}

#compTable tbody tr:hover {
    background-color: var(--comp-row-hover) !important;
}

#compTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#compTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

/* Reference & Linked Domain Chips */
.comp-ref-link {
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

.comp-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .comp-ref-link {
    color: #60A5FA !important;
}

.comp-project-title {
    font-weight: 500;
    color: var(--comp-text-secondary);
    font-size: 0.78rem;
    margin-top: 0.2rem;
    line-height: 1.3;
}

.comp-domain-link {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.7rem;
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

.comp-domain-link:hover {
    background: #2563EB;
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .comp-domain-link {
    background: rgba(96, 165, 250, 0.12);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.comp-district-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.7rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--comp-surface-subtle);
    border: 1px solid var(--comp-border);
    color: var(--comp-text-secondary);
    white-space: nowrap;
}

/* Client Identity Cell */
.comp-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.comp-avatar {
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

body[data-theme-version="dark"] .comp-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.comp-client-info {
    min-width: 0;
}

.comp-client-name {
    font-weight: 700;
    color: var(--comp-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.comp-client-meta {
    font-size: 0.75rem;
    color: var(--comp-text-muted);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.comp-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--comp-surface-subtle);
    border: 1px solid var(--comp-border);
    color: var(--comp-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Period, Ack & Payment Badges */
.comp-period-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.26rem 0.6rem;
    border-radius: 7px;
    background: var(--comp-surface-subtle);
    border: 1px solid var(--comp-border);
    color: var(--comp-text-primary);
    white-space: nowrap;
}

.comp-lab-sub {
    font-size: 0.72rem;
    color: var(--comp-text-muted);
    margin-top: 0.22rem;
}

.comp-ack-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.24rem 0.55rem;
    border-radius: 6px;
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    white-space: nowrap;
}

.comp-ack-pending {
    font-size: 0.73rem;
    font-weight: 600;
    padding: 0.22rem 0.55rem;
    border-radius: 6px;
    background: var(--comp-surface-subtle);
    color: var(--comp-text-muted);
    border: 1px solid var(--comp-border);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

body[data-theme-version="dark"] .comp-ack-pill {
    background: rgba(16, 185, 129, 0.16);
    color: #34D399;
    border-color: rgba(16, 185, 129, 0.32);
}

.comp-pay-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.73rem;
    font-weight: 700;
    padding: 0.22rem 0.58rem;
    border-radius: 6px;
    white-space: nowrap;
}

.comp-pay-paid {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.comp-pay-partial {
    background: rgba(245, 158, 11, 0.12);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.comp-pay-pending {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.25);
}

body[data-theme-version="dark"] .comp-pay-paid { background: rgba(16, 185, 129, 0.18); color: #34D399; }
body[data-theme-version="dark"] .comp-pay-partial { background: rgba(245, 158, 11, 0.18); color: #FBBF24; }
body[data-theme-version="dark"] .comp-pay-pending { background: rgba(239, 68, 68, 0.18); color: #F87171; }

/* Status Badges with Pulse Halos */
.comp-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.42rem;
    font-size: 0.74rem;
    font-weight: 700;
    padding: 0.32rem 0.72rem;
    border-radius: 9999px;
    letter-spacing: 0.015em;
    white-space: nowrap;
    cursor: pointer;
    transition: all 0.15s ease;
}

.comp-status-badge:hover {
    filter: brightness(0.96);
    transform: translateY(-1px);
}

.comp-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes comp-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes comp-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes comp-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.comp-status-completed {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.comp-status-completed .comp-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: comp-pulse-green 2s infinite;
}

.comp-status-progress {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.comp-status-progress .comp-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: comp-pulse-blue 2s infinite;
}

.comp-status-danger {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.26);
}
.comp-status-danger .comp-status-dot {
    background: #EF4444;
}

.comp-status-archived {
    background: rgba(124, 58, 237, 0.1);
    color: #7C3AED;
    border: 1px solid rgba(124, 58, 237, 0.25);
}
.comp-status-archived .comp-status-dot {
    background: #8B5CF6;
}

.comp-status-draft {
    background: rgba(100, 116, 139, 0.1);
    color: #475569;
    border: 1px solid rgba(100, 116, 139, 0.25);
}
.comp-status-draft .comp-status-dot {
    background: #64748B;
}

.comp-status-warn {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.comp-status-warn .comp-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: comp-pulse-amber 2s infinite;
}

body[data-theme-version="dark"] .comp-status-completed { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .comp-status-progress { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .comp-status-danger { background: rgba(239, 68, 68, 0.16); color: #F87171; }
body[data-theme-version="dark"] .comp-status-archived { background: rgba(139, 92, 246, 0.16); color: #C4B5FD; }
body[data-theme-version="dark"] .comp-status-draft { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; }
body[data-theme-version="dark"] .comp-status-warn { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }

.comp-status-notes {
    color: var(--comp-text-muted);
    font-size: 0.72rem;
    max-width: 145px;
    margin-top: 0.25rem;
}

/* Action Buttons Dock */
.comp-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-comp-dock {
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

.btn-comp-dock:hover {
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

.btn-dock-resume-edit {
    background: rgba(16, 185, 129, 0.09);
    color: #059669 !important;
    border-color: rgba(16, 185, 129, 0.25);
}
.btn-dock-resume-edit:hover {
    background: #059669;
    color: #FFFFFF !important;
    border-color: #059669;
    box-shadow: 0 4px 10px rgba(5, 150, 105, 0.3);
}
body[data-theme-version="dark"] .btn-dock-resume-edit {
    background: rgba(16, 185, 129, 0.16);
    color: #6EE7B7 !important;
    border-color: rgba(16, 185, 129, 0.35);
}

.btn-dock-status {
    background: rgba(217, 119, 6, 0.09);
    color: #D97706 !important;
    border-color: rgba(217, 119, 6, 0.24);
}
.btn-dock-status:hover {
    background: #D97706;
    color: #FFFFFF !important;
    border-color: #D97706;
    box-shadow: 0 4px 10px rgba(217, 119, 6, 0.3);
}
body[data-theme-version="dark"] .btn-dock-status {
    background: rgba(245, 158, 11, 0.15);
    color: #FBBF24 !important;
    border-color: rgba(245, 158, 11, 0.32);
}

/* ==========================================================================
   5. CUSTOM DATATABLES FOOTER DOCK & PAGINATION
   ========================================================================== */
.comp-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--comp-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--comp-surface-subtle);
}

.comp-dt-info {
    font-size: 0.8125rem;
    color: var(--comp-text-muted);
    font-weight: 500;
}

.comp-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.comp-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--comp-border);
    background: var(--comp-surface);
    color: var(--comp-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.comp-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--comp-surface-subtle);
    color: var(--comp-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.comp-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .comp-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.comp-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .comp-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
body[data-theme-version="dark"] .content-body .card {
    background-color: var(--comp-surface) !important;
    border-color: var(--comp-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--comp-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--comp-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--comp-text-secondary) !important;
}
</style>

@php
  $distinctPeriods = $compliances->pluck('compliance_period')->filter()->unique()->sort()->values();
@endphp

<div class="content-body default-height">
@if(auth()->user()?->hasRole('Super Admin'))
<!-- <div class="d-flex justify-content-end align-items-center gap-3 mx-4 my-2"><strong>Active applications</strong>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('trash.index',['module'=>'ec_compliance']) }}">Trash</a></div> -->
@endif

  <div class="container-fluid comp-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="comp-header-suite">
      <div>
        <div class="comp-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="comp-breadcrumb-divider">/</span>
          <a href="{{ route('eviron.index') }}">Environment Clearance</a>
          <span class="comp-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">Half Yearly Compliance</span>
        </div>
        <div class="comp-title-group">
          <div class="comp-brand-icon">
            <i class="fa fa-clipboard-check"></i>
          </div>
          <div>
            <h1 class="comp-heading">
              Environmental Clearance — Half Yearly Compliance
              <span class="comp-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="comp-subtext">Half-yearly statutory environmental monitoring, NABL laboratory sampling, MoEFCC Parivesh acknowledgements, and payment tracking.</p>
          </div>
        </div>
      </div>
      <div>
        @canany(['ec_compliance.create', 'environment.view'])
        <a href="{{ route('ec-compliance.step', ['step' => 1, 'new' => 1]) }}" class="btn-comp-primary">
          <i class="fa fa-plus"></i>
          <span>New Compliance Filing</span>
        </a>
        @endcanany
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
    <div class="row mb-4 comp-kpi-grid">
      <div class="col-xl-3 col-md-6">
        <div class="comp-kpi-card dossier-kpi-card comp-kpi-total">
          <div class="comp-kpi-icon">
            <i class="fa fa-file-invoice"></i>
          </div>
          <div class="comp-kpi-info">
            <div class="comp-kpi-label">Total Filings</div>
            <h3 class="comp-kpi-value">{{ number_format($totalCount) }}</h3>
            <div class="comp-kpi-sub">
              <i class="fa fa-layer-group text-primary" style="font-size:0.7rem;"></i>
              <span>Registered Compliance Cycles</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="comp-kpi-card dossier-kpi-card comp-kpi-lab">
          <div class="comp-kpi-icon">
            <i class="fa fa-flask"></i>
          </div>
          <div class="comp-kpi-info">
            <div class="comp-kpi-label">Lab / Site Study Stage</div>
            <h3 class="comp-kpi-value">{{ number_format($labStageCount) }}</h3>
            <div class="comp-kpi-sub">
              <i class="fa fa-vial text-warning" style="font-size:0.7rem;"></i>
              <span>NABL Sampling &amp; Docs</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="comp-kpi-card dossier-kpi-card comp-kpi-uploaded">
          <div class="comp-kpi-icon">
            <i class="fa fa-cloud-upload-alt"></i>
          </div>
          <div class="comp-kpi-info">
            <div class="comp-kpi-label">Parivesh Uploaded</div>
            <h3 class="comp-kpi-value">{{ number_format($uploadedCount) }}</h3>
            <div class="comp-kpi-sub">
              <i class="fa fa-upload text-primary" style="font-size:0.7rem;"></i>
              <span>Portal Submissions Filed</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="comp-kpi-card dossier-kpi-card comp-kpi-complete">
          <div class="comp-kpi-icon">
            <i class="fa fa-check-circle"></i>
          </div>
          <div class="comp-kpi-info">
            <div class="comp-kpi-label">Completed &amp; Acknowledged</div>
            <h3 class="comp-kpi-value">{{ number_format($completeCount) }}</h3>
            <div class="comp-kpi-sub">
              <i class="fa fa-circle-check text-success" style="font-size:0.7rem;"></i>
              <span>Statutory Compliance Verified</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="comp-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="comp-directory-header">
        <h3 class="comp-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          Half Yearly Compliance Filings Register
        </h3>

        <div class="comp-quick-tabs">
          <button type="button" class="comp-tab-pill {{ !request('status') ? 'active' : '' }}" data-filter="all">
            All <span class="comp-tab-count">{{ $totalCount }}</span>
          </button>
          <button type="button" class="comp-tab-pill {{ request('status') === 'lab' ? 'active' : '' }}" data-filter="lab">
            Lab / Study <span class="comp-tab-count">{{ $labStageCount }}</span>
          </button>
          <button type="button" class="comp-tab-pill {{ request('status') === 'uploaded' ? 'active' : '' }}" data-filter="uploaded">
            Parivesh Uploaded <span class="comp-tab-count">{{ $uploadedCount }}</span>
          </button>
          <button type="button" class="comp-tab-pill {{ request('status') === 'completed' ? 'active' : '' }}" data-filter="completed">
            Completed <span class="comp-tab-count">{{ $completeCount }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="comp-toolbar">
        <div class="comp-search-wrap">
          <i class="fa fa-search comp-search-icon"></i>
          <input type="text" id="comp_table_search" class="comp-search-input"
                 value="{{ request('search') }}"
                 placeholder="Search compliance no, client, project, Parivesh ack, MIMAS...">
          <button type="button" id="comp_search_clear" class="comp-search-clear" title="Clear Search"
                  style="{{ request('search') ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_district" class="comp-filter-select" aria-label="Filter by District">
          <option value="">All Districts</option>
          @if(isset($districts))
            @foreach($districts as $dist)
              <option value="{{ $dist->name }}">{{ $dist->name }}</option>
            @endforeach
          @endif
        </select>

        <select id="filter_period" class="comp-filter-select" aria-label="Filter by Compliance Period">
          <option value="">All Periods</option>
          @foreach($distinctPeriods as $period)
            <option value="{{ $period }}">{{ $period }}</option>
          @endforeach
        </select>

        <select id="filter_status" class="comp-filter-select" aria-label="Filter by Stage Status">
          <option value="">All Stages</option>
          <option value="Draft">Draft</option>
          <option value="Documents Collected">Documents Collected</option>
          <option value="Lab Analysed">Lab Analysed</option>
          <option value="Report Prepared">Report Prepared</option>
          <option value="Uploaded To Parivesh" {{ request('status') === 'uploaded' ? 'selected' : '' }}>Uploaded To Parivesh</option>
          <option value="Completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
          <option value="Call Not Picked">Call Not Picked</option>
          <option value="Client Not Responding">Client Not Responding</option>
        </select>

        <select id="filter_payment" class="comp-filter-select" aria-label="Filter by Payment Status">
          <option value="">All Payments</option>
          <option value="Paid">Paid</option>
          <option value="Partial">Partial</option>
          <option value="Pending">Pending</option>
        </select>

        <button type="button" id="btn_reset_filters" class="btn-comp-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="comp_page_length" class="comp-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="comp-table-wrap">
        <table id="compTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>Compliance No.</th>
              <th>Client / Entity</th>
              <th>Compliance Period</th>
              <th style="white-space: nowrap;">Due Date</th>
              <th>MoEFCC Parivesh Ack</th>
              <th>Stage Status</th>
              <th>Payment</th>
              <th class="text-end" style="min-width: 135px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($compliances as $comp)
            @php
              $clientName = $comp->customer?->company_name ?: ($comp->customer?->customer_name ?: 'Applicant');
              $initials = strtoupper(substr($clientName, 0, 2));
              $primaryPhone = $comp->primary_phone ?: $comp->customer?->mobile_num;
              $st = strtolower(trim($comp->status));
              $statusBadgeClass = match(true) {
                in_array($st, ['completed', 'approved', 'active']) => 'comp-status-completed',
                in_array($st, ['uploaded_to_parivesh', 'report_prepared', 'lab_analysed', 'documents_collected']) => 'comp-status-progress',
                in_array($st, ['call not picked', 'client not responding', 'rejected']) => 'comp-status-danger',
                in_array($st, ['archived']) => 'comp-status-archived',
                in_array($st, ['draft']) => 'comp-status-draft',
                default => 'comp-status-warn',
              };
              $pStatus = $comp->payment_status ?: 'pending';
              $payBadgeClass = match($pStatus) {
                'paid'    => 'comp-pay-paid',
                'partial' => 'comp-pay-partial',
                default   => 'comp-pay-pending',
              };
            @endphp
            <tr id="comp_row_{{ $comp->id }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('ec-compliance.show', $comp->id) }}" class="comp-ref-link" title="View Compliance Dossier">
                    <i class="fa fa-clipboard-check text-primary" style="font-size:0.8rem;"></i>
                    <span>{{ $comp->compliance_no }}</span>
                  </a>
                </div>
                @if($comp->project_name)
                  <div class="comp-project-title" title="{{ $comp->project_name }}">{{ Str::limit($comp->project_name, 34) }}</div>
                @endif
                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                  @if($comp->environment_project_id && $comp->environmentProject)
                    <a href="{{ route('eviron.show', $comp->environment_project_id) }}" class="comp-domain-link" title="Linked EC Project {{ $comp->environmentProject->project_code }}">
                      <i class="fa fa-leaf me-1"></i>{{ $comp->environmentProject->project_code }}
                    </a>
                  @elseif($comp->ec_certificate_id && $comp->ecCertificate)
                    <a href="{{ route('ec-certificate.show', $comp->ec_certificate_id) }}" class="comp-domain-link" title="Linked EC Certificate {{ $comp->ecCertificate->ec_ref_no }}">
                      <i class="fa fa-certificate me-1"></i>{{ $comp->ecCertificate->ec_ref_no }}
                    </a>
                  @endif
                  @if($comp->district?->name)
                    <span class="comp-district-pill">
                      <i class="fa fa-location-dot text-danger" style="font-size:0.7rem;"></i>{{ $comp->district->name }}
                    </span>
                  @endif
                </div>
              </td>
              <td>
                <div class="comp-client-group">
                  <div class="comp-avatar">{{ $initials }}</div>
                  <div class="comp-client-info">
                    <div class="comp-client-name" title="{{ $clientName }}">{{ $clientName }}</div>
                    <div class="comp-client-meta">
                      @if($primaryPhone)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $primaryPhone }}</span>
                      @endif
                      @if($comp->customer?->mimas_no)
                        <span class="comp-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-fingerprint text-primary me-1"></i>{{ $comp->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <span class="comp-period-badge">
                  <i class="fa fa-calendar-check text-primary" style="font-size:0.7rem;"></i>
                  {{ $comp->compliance_period ?: '—' }}
                </span>
                @if($comp->nabl_lab_name)
                  <div class="comp-lab-sub text-truncate" style="max-width:160px;" title="{{ $comp->nabl_lab_name }}">
                    <i class="fa fa-flask me-1"></i>{{ $comp->nabl_lab_name }}
                  </div>
                @endif
              </td>
              <td class="text-nowrap small" style="color: var(--comp-text-secondary);">
                <i class="bi bi-calendar-event me-1 text-muted"></i>{{ $comp->submission_due_date ? $comp->submission_due_date->format('d M Y') : '—' }}
              </td>
              <td>
                @if($comp->parivesh_acknowledgement_no)
                  <span class="comp-ack-pill">
                    <i class="bi bi-check2"></i>{{ $comp->parivesh_acknowledgement_no }}
                  </span>
                @else
                  <span class="comp-ack-pending">Pending Upload</span>
                @endif
              </td>
              <td>
                @if($comp->isDraft())
                  <span class="comp-status-badge {{ $statusBadgeClass }}"><span class="comp-status-dot"></span><span>Draft</span></span>
                @else
                <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-start btn-update-status"
                        data-bs-toggle="modal"
                        data-bs-target="#modalCompIndexUpdateStatus"
                        data-action="{{ route('ec-compliance.status', $comp->id) }}"
                        data-code="{{ $comp->compliance_no }}"
                        data-client="{{ $clientName }}"
                        data-status="{{ $comp->status }}"
                        data-notes="{{ $comp->status_notes ?? '' }}"
                        title="Click to update status">
                  <span class="comp-status-badge {{ $statusBadgeClass }}">
                    <span class="comp-status-dot"></span>
                    <span>{{ ucwords(str_replace('_', ' ', $comp->status)) }}</span>
                    <i class="fa fa-pen opacity-50" style="font-size:0.65rem;"></i>
                  </span>
                </button>
                @endif
                @if($comp->status_notes)
                  <div class="comp-status-notes text-truncate" title="{{ $comp->status_notes }}">
                    <i class="fa fa-comment-dots text-warning me-1"></i>{{ $comp->status_notes }}
                  </div>
                @endif
              </td>
              <td>
                <span class="comp-pay-badge {{ $payBadgeClass }}">{{ ucfirst($pStatus) }}</span>
                @if($comp->pending_amount > 0)
                  <div class="small text-danger fw-semibold mt-1" style="font-size:0.72rem;">₹{{ inr($comp->pending_amount) }} due</div>
                @endif
              </td>
              <td class="text-end" style="min-width: 135px; white-space: nowrap;">
                <div class="comp-action-dock">
                  @if($comp->isDraft() && \App\Http\Middleware\DraftAccess::canResume('ec_compliance'))
                  <a href="{{ route('ec-compliance.step', ['step' => 1, 'resume' => $comp->id]) }}"
                     class="btn btn-sm btn-outline-primary px-3"
                     title="Resume this draft filing" aria-label="Resume draft {{ $comp->compliance_no }}">
                    <i class="fa fa-play me-1"></i> Resume
                  </a>
                  @else
                  <a href="{{ route('ec-compliance.show', $comp->id) }}"
                     class="btn-comp-dock btn-dock-dossier"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="View Compliance Dossier"
                     aria-label="View Compliance Dossier">
                    <i class="bi bi-eye"></i>
                  </a>

                  @if(! $comp->isDraft() && auth()->user()->can('ec_compliance.create') && (!\App\Services\ApplicationEditAccess::eligible('ec_compliance', $comp) || \App\Support\CompletedEdit::allowed()))
                  <a href="{{ route('ec-compliance.step', ['step' => 1, 'resume' => $comp->id]) }}"
                     class="btn-comp-dock btn-dock-resume-edit"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="Edit / Resume Filing"
                     aria-label="Edit / Resume Filing">
                    <i class="bi bi-pencil"></i>
                  </a>
                  @endif

                  <button type="button"
                          class="btn-comp-dock btn-dock-status btn-update-status"
                          data-bs-toggle="modal"
                          data-bs-target="#modalCompIndexUpdateStatus"
                          data-action="{{ route('ec-compliance.status', $comp->id) }}"
                          data-code="{{ $comp->compliance_no }}"
                          data-client="{{ $clientName }}"
                          data-status="{{ $comp->status }}"
                          data-notes="{{ $comp->status_notes ?? '' }}"
                          title="Change Status"
                          aria-label="Change Status">
                    <i class="bi bi-tag"></i>
                  </button>
                  @endif
                </div>
                @include('pages.corrections.button', ['module'=>'ec_compliance', 'record'=>$comp])
                @if(auth()->user()?->hasRole('Super Admin'))
                <a class="btn btn-sm btn-outline-danger" href="{{ route('trash.preview',['ec_compliance',$comp->id,'trash']) }}" onclick="event.stopPropagation()">Delete</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="comp_dt_footer_container"></div>
    </div>

  </div>
</div>

{{-- Dynamic Shared Index Update Status Modal --}}
<style>
  #modalCompIndexUpdateStatus .modal-content {
    background: var(--comp-surface);
    color: var(--comp-text-primary);
    border-radius: 16px;
    border: 1px solid var(--comp-border);
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalCompIndexUpdateStatus .modal-header {
    background: var(--comp-surface);
    border-bottom: 1px solid var(--comp-border);
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalCompIndexUpdateStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #059669 50%, #10B981 100%);
  }
  #modalCompIndexUpdateStatus .status-icon-wrapper {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: rgba(37, 99, 235, 0.1);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #2563EB;
    font-size: 1.25rem;
    flex-shrink: 0;
  }
  #modalCompIndexUpdateStatus .preset-status-btn {
    font-size: 0.76rem;
    font-weight: 500;
    padding: 0.32rem 0.65rem;
    border-radius: 8px;
    transition: all 0.15s ease-in-out;
    border: 1px solid var(--comp-border);
    background: var(--comp-surface);
    color: var(--comp-text-secondary);
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
  }
  #modalCompIndexUpdateStatus .preset-status-btn:hover {
    background: var(--comp-surface-subtle);
    border-color: #94a3b8;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalCompIndexUpdateStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalCompIndexUpdateStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalCompIndexUpdateStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed var(--comp-border);
    background: var(--comp-surface-subtle);
    color: var(--comp-text-secondary);
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalCompIndexUpdateStatus .quick-note-chip:hover {
    background: var(--comp-border);
    color: var(--comp-text-primary);
  }
  #modalCompIndexUpdateStatus .form-control:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  #modalCompIndexUpdateStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalCompIndexUpdateStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }

  @media screen {
    :is(.comp-directory-container, #modalCompIndexUpdateStatus) {
      --comp-inset: clamp(.85rem, 2vw, 1.35rem);
      --comp-gap: clamp(.65rem, 1.5vw, 1.1rem);
      --comp-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
      --comp-mint: #def5ee;
      --comp-mint-ink: #0f6656;
      --comp-lavender: #eae5ff;
      --comp-lavender-ink: #4930a3;
      --comp-focus: #7862cd;
      --comp-row-hover: rgb(167 139 250 / .12);
    }
    body[data-theme-version="dark"] :is(.comp-directory-container, #modalCompIndexUpdateStatus) {
      --comp-mint: #20443c;
      --comp-mint-ink: #99f6e4;
      --comp-lavender: #392d55;
      --comp-lavender-ink: #ddd6fe;
      --comp-focus: #b7a6ff;
    }
    .comp-directory-container { padding-inline: var(--comp-inset); }
    .comp-directory-container :is(.comp-header-suite, .comp-directory-header) { background: var(--comp-wash), var(--comp-surface); }
    .comp-directory-container :is(.comp-header-suite, .comp-directory-header, .comp-toolbar, .comp-dt-footer) { padding: var(--comp-inset); gap: var(--comp-gap); }
    .comp-directory-container .comp-header-suite .comp-brand-icon {
      background: var(--comp-lavender);
      color: var(--comp-lavender-ink);
      box-shadow: var(--comp-shadow-card);
    }
    .comp-directory-container :is(.comp-quick-tabs, .comp-dt-paginate) { flex-wrap: wrap; }
    .comp-directory-container .comp-kpi-grid { --bs-gutter-x: var(--comp-gap); --bs-gutter-y: var(--comp-gap); }
    .comp-directory-container .comp-kpi-card {
      padding: var(--comp-inset);
      background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--comp-surface);
    }
    .comp-directory-container .comp-kpi-grid > :nth-child(even) .comp-kpi-card {
      background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--comp-surface);
    }
    .comp-directory-container .comp-kpi-card:hover { border-color: var(--comp-focus); }
    .comp-directory-container .comp-header-suite .btn-comp-primary,
    #modalCompIndexUpdateStatus .btn-save-status { min-height: 42px; background: linear-gradient(125deg, #17366b, #4930a3); }
    .comp-directory-container .comp-toolbar { align-items: center; background: var(--comp-surface-subtle); }
    .comp-directory-container :is(.comp-search-input, .comp-filter-select, .btn-comp-reset) {
      min-height: 40px;
      background-color: var(--comp-surface);
    }
    .comp-directory-container .btn-comp-reset:hover { background: var(--comp-mint); color: var(--comp-mint-ink); }
    .comp-directory-container :is(.comp-quick-tabs .comp-tab-pill.active, .comp-dt-paginate .paginate_button.current),
    #modalCompIndexUpdateStatus .preset-status-btn.active-preset {
      background: var(--comp-lavender) !important;
      color: var(--comp-lavender-ink) !important;
      border-color: var(--comp-focus) !important;
      box-shadow: none !important;
    }
    .comp-directory-container .comp-tab-pill.active .comp-tab-count { background: var(--comp-surface); color: var(--comp-lavender-ink); }
    .comp-directory-container #compTable thead th { background: var(--comp-lavender) !important; color: var(--comp-lavender-ink) !important; }
    .comp-directory-container #compTable :is(th, td) { padding-block: .75rem !important; }
    .comp-directory-container #compTable tbody tr:hover td:first-child { box-shadow: inset 3px 0 0 var(--comp-focus); }
    .comp-directory-container .comp-action-dock { gap: .35rem; }
    :is(.comp-directory-container, #modalCompIndexUpdateStatus) :is(a, button, input, select, textarea):focus-visible {
      outline: 2px solid var(--comp-focus);
      outline-offset: 2px;
    }
    #modalCompIndexUpdateStatus :is(.modal-header, .modal-footer) {
      background: var(--comp-wash), var(--comp-surface) !important;
      border-color: var(--comp-border) !important;
      padding: var(--comp-inset) !important;
      gap: var(--comp-gap);
    }
    #modalCompIndexUpdateStatus .modal-header::before { background: linear-gradient(90deg, #2dd4bf, #a78bfa); }
    #modalCompIndexUpdateStatus .modal-body { padding: var(--comp-inset) !important; }
    #modalCompIndexUpdateStatus .modal-title { color: var(--comp-text-primary) !important; }
    #modalCompIndexUpdateStatus .status-icon-wrapper { background: var(--comp-mint); color: var(--comp-mint-ink); }
    #modalCompIndexUpdateStatus .preset-status-btn.active-preset i { color: var(--comp-lavender-ink) !important; }
    #modalCompIndexUpdateStatus .modal-footer > *, #modalCompIndexUpdateStatus .modal-header .btn-close { margin: 0; }
    #modalCompIndexUpdateStatus .modal-header .btn-close { flex-shrink: 0; }
    #modalCompIndexUpdateStatus .input-group > * { min-height: 40px; }
    #modalCompIndexUpdateStatus .form-control { background: var(--comp-surface-subtle); color: var(--comp-text-primary); }
    body[data-theme-version="dark"] #modalCompIndexUpdateStatus .btn-close { filter: invert(1); }
    @media (max-width: 575.98px) {
      .comp-directory-container .comp-toolbar .comp-search-wrap { flex-basis: 100%; min-width: 0; }
      .comp-directory-container .comp-toolbar .comp-filter-select { max-width: none; }
    }
  }

  @media screen and (prefers-reduced-motion: no-preference) {
    #modalCompIndexUpdateStatus .modal-header .btn-close,
    :is(.comp-directory-container, #modalCompIndexUpdateStatus) :is(button, .btn, .btn-comp-dock, .btn-comp-primary):not(.comp-search-clear, .btn-close) {
      position: relative;
    }
    .comp-directory-container .comp-kpi-card::after,
    :is(.comp-directory-container, #modalCompIndexUpdateStatus) :is(button, .btn, .btn-comp-dock, .btn-comp-primary):not(:disabled, .disabled, [aria-disabled="true"])::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: inherit;
      pointer-events: none;
      background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
      opacity: .4;
    }
    .comp-directory-container .comp-kpi-card:hover::after,
    :is(.comp-directory-container, #modalCompIndexUpdateStatus) :is(button, .btn, .btn-comp-dock, .btn-comp-primary):is(:hover, :focus-visible)::before {
      background-position: var(--hover-light-end);
      animation: hover-light-enter var(--hover-light-motion);
    }
  }
</style>

<div class="modal fade" id="modalCompIndexUpdateStatus" tabindex="-1" aria-labelledby="modalCompIndexUpdateStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formCompIndexUpdateStatus" action="">
        @csrf

        {{-- Modal Header --}}
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-clipboard-check"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalCompIndexUpdateStatusLabel" style="color: var(--comp-text-primary); font-size:1.15rem;">
                Update EC Compliance Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background: var(--comp-surface-subtle); color: var(--comp-text-primary); border:1px solid var(--comp-border); font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i><span id="modal_comp_code_text">--</span>
                </span>
                <span class="small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem; color: var(--comp-text-secondary);" id="modal_comp_client_text">
                  <i class="fa fa-building me-1 opacity-50"></i><span>--</span>
                </span>
              </div>
            </div>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        {{-- Modal Body --}}
        <div class="modal-body p-4 pt-3">

          {{-- Live Status Badge Preview Card --}}
          <div class="p-3 mb-3 rounded-3 border" style="background: var(--comp-surface-subtle); border-color: var(--comp-border) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-uppercase fw-bold text-muted" style="font-size:0.68rem; letter-spacing:0.05em;">
                <i class="fa fa-eye me-1 text-primary"></i>Live Badge Preview
              </span>
              <span class="text-muted" style="font-size:0.7rem;">Real-time table appearance</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span id="comp_live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                Draft
              </span>
              <span class="small ms-auto" id="comp_live_status_category_hint" style="font-size:0.72rem; color: var(--comp-text-secondary);">Standard Stage</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="comp_index_status_input" class="form-label fw-bold small mb-0" style="color: var(--comp-text-primary);">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text border-end-0 text-muted" style="background: var(--comp-surface-subtle); border-color: var(--comp-border);">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="comp_index_status_input" class="form-control border-start-0 ps-1"
                     list="comp_index_status_suggestions" placeholder="e.g. documents_collected, completed, call not picked..."
                     required autocomplete="off" style="border-color: var(--comp-border); font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 text-muted" type="button" id="comp_btn_clear_status" title="Clear input" style="background: var(--comp-surface-subtle); border-color: var(--comp-border);">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="comp_index_status_suggestions">
              <option value="documents_collected">Documents Collected</option>
              <option value="lab_analysed">Lab Analysed (NABL)</option>
              <option value="report_prepared">Report Prepared</option>
              <option value="uploaded_to_parivesh">Uploaded to Parivesh</option>
              <option value="completed">Completed</option>
              <option value="call not picked">Call Not Picked</option>
              <option value="client not responding">Client Not Responding</option>
              <option value="site sampling pending">Site Sampling Pending</option>
              <option value="client review pending">Client Review Pending</option>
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
              <div class="d-flex flex-wrap gap-1" id="comp_group_workflow_presets">
                <button type="button" class="preset-status-btn" data-value="documents_collected">
                  <i class="fa fa-folder-open text-info"></i>Docs Collected
                </button>
                <button type="button" class="preset-status-btn" data-value="lab_analysed">
                  <i class="fa fa-vial-virus text-primary"></i>Lab Analysed
                </button>
                <button type="button" class="preset-status-btn" data-value="report_prepared">
                  <i class="fa fa-file-waveform text-info"></i>Report Prepared
                </button>
                <button type="button" class="preset-status-btn" data-value="uploaded_to_parivesh">
                  <i class="fa fa-cloud-arrow-up text-primary"></i>Parivesh Uploaded
                </button>
                <button type="button" class="preset-status-btn" data-value="completed">
                  <i class="fa fa-circle-check text-success"></i>Completed
                </button>
                <button type="button" class="preset-status-btn" data-value="archived">
                  <i class="fa fa-box-archive text-muted"></i>Archived
                </button>
              </div>
            </div>

            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups &amp; Delays
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="comp_group_operational_presets">
                <button type="button" class="preset-status-btn" data-value="call not picked">
                  <i class="fa fa-phone-slash text-danger"></i>Call Not Picked
                </button>
                <button type="button" class="preset-status-btn" data-value="client not responding">
                  <i class="fa fa-user-clock text-warning"></i>Client Not Responding
                </button>
                <button type="button" class="preset-status-btn" data-value="site sampling pending">
                  <i class="fa fa-droplet text-info"></i>Sampling Pending
                </button>
                <button type="button" class="preset-status-btn" data-value="client review pending">
                  <i class="fa fa-user-check text-warning"></i>Client Review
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
              <label for="comp_index_status_notes" class="form-label fw-bold small mb-0" style="color: var(--comp-text-primary);">
                Status Remarks &amp; Follow-up Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="small" id="comp_notes_counter" style="font-size:0.72rem; color: var(--comp-text-muted);">0 / 1000</span>
            </div>
            <textarea name="status_notes" id="comp_index_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter follow-up remarks, NABL lab sampling status, monitoring schedule, client logs..."
                      style="border-color: var(--comp-border); font-size:0.86rem; line-height:1.5;"></textarea>

            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="small me-1" style="font-size:0.7rem; color: var(--comp-text-muted);"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Called applicant; line was busy. Scheduled follow-up.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="Air & water environmental sampling scheduled for next week.">+ Sampling Scheduled</button>
              <button type="button" class="quick-note-chip" data-text="Awaiting certified NABL laboratory test results.">+ Lab Results Awaited</button>
              <button type="button" class="quick-note-chip" data-text="Parivesh half-yearly compliance filing confirmed.">+ Parivesh Filed</button>
            </div>
          </div>

        </div>

        {{-- Modal Footer --}}
        <div class="modal-footer border-0 pt-0 pb-4 px-4 bg-transparent d-flex justify-content-between align-items-center">
          <div class="small" style="font-size:0.72rem; color: var(--comp-text-muted);">
            <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Ctrl</kbd> + <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Enter</kbd> to save
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" style="font-weight:500; font-size:0.85rem;">Cancel</button>
            <button type="submit" class="btn btn-save-status shadow-sm" id="comp_btn_submit_status">
              <i class="fa fa-floppy-disk me-1"></i> Update Status
            </button>
          </div>
        </div>

      </form>
    </div>
  </div>
</div>

@endsection

@section('scripts')
@php
  $canCreateComp = auth()->user()?->canAny(['ec_compliance.create', 'environment.view']) ?? false;
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--comp-surface-subtle);border:1px solid var(--comp-border);"><i class="fas fa-clipboard-check fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--comp-text-primary);">No EC Half-Yearly Compliance Filings Found</h5><p class="small mb-3" style="color:var(--comp-text-muted);">Start by creating a new compliance filing cycle.</p>';
  if ($canCreateComp) {
      $emptyTableHtml .= '<a href="' . e(route('ec-compliance.step', ['step' => 1, 'new' => 1])) . '" class="btn-comp-primary"><i class="fa fa-plus"></i><span>Start New Compliance Filing</span></a>';
  }
  $emptyTableHtml .= '</div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#compTable')) {
    $('#compTable').DataTable().destroy();
  }

  function initCompTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#compTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var compTable = $('#compTable').DataTable({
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
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching EC compliance records found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ compliance filings',
      infoEmpty: 'Showing 0 to 0 of 0 compliance filings',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initCompTooltips();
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

    var html = '<div class="comp-dt-footer">';
    html += '<div class="comp-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--comp-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--comp-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> compliance filings';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 compliance filings';
    }
    html += '</div>';

    html += '<div class="comp-dt-paginate">';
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

    $('#comp_dt_footer_container').html(html);

    $('#comp_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  renderCustomFooter(compTable);
  initCompTooltips();

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#comp_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#comp_search_clear').show();
    } else {
      $('#comp_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      compTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#comp_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#comp_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('ec-compliance.index'));
      return;
    }
    compTable.search('').draw('full-reset');
    $('#comp_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#comp_table_search').focus();
    }
  });

  // District Filter (Column 1: Compliance No. & District)
  $('#filter_district').on('change', function() {
    var val = $(this).val();
    compTable.column(1).search(val ? val : '', true, false).draw('full-reset');
  });

  // Compliance Period Filter (Column 3: Compliance Period)
  $('#filter_period').on('change', function() {
    var val = $(this).val();
    compTable.column(3).search(val ? val : '', true, false).draw('full-reset');
  });

  // Stage Status Filter (Column 6: Stage Status)
  $('#filter_status').on('change', function() {
    var val = $(this).val();
    compTable.column(6).search(val ? val : '', true, false).draw('full-reset');
    syncTabState(val);
  });

  // Payment Filter (Column 7: Payment)
  $('#filter_payment').on('change', function() {
    var val = $(this).val();
    compTable.column(7).search(val ? val : '', true, false).draw('full-reset');
  });

  // Page Length Select
  $('#comp_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    compTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.comp-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('ec-compliance.index'));
      return;
    }

    $('.comp-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'lab') {
      $('#filter_status').val('');
      compTable.column(6).search('Draft|Documents Collected|Lab Analysed', true, false).draw('full-reset');
    } else if (filter === 'uploaded') {
      $('#filter_status').val('Uploaded To Parivesh');
      compTable.column(6).search('Uploaded To Parivesh', true, false).draw('full-reset');
    } else if (filter === 'completed') {
      $('#filter_status').val('Completed');
      compTable.column(6).search('Completed', true, false).draw('full-reset');
    } else {
      $('#filter_status').val('');
      compTable.column(6).search('').draw('full-reset');
    }
  });

  function syncTabState(statusVal) {
    $('.comp-tab-pill').removeClass('active');
    if (!statusVal) {
      $('.comp-tab-pill[data-filter="all"]').addClass('active');
    } else if (['Draft', 'Documents Collected', 'Lab Analysed'].includes(statusVal)) {
      $('.comp-tab-pill[data-filter="lab"]').addClass('active');
    } else if (statusVal === 'Uploaded To Parivesh') {
      $('.comp-tab-pill[data-filter="uploaded"]').addClass('active');
    } else if (statusVal === 'Completed') {
      $('.comp-tab-pill[data-filter="completed"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('ec-compliance.index'));
      return;
    }

    $('#comp_table_search').val('');
    $('#comp_search_clear').hide();
    $('#filter_district').val('');
    $('#filter_period').val('');
    $('#filter_status').val('');
    $('#filter_payment').val('');
    $('#comp_page_length').val('10');

    $('.comp-tab-pill').removeClass('active');
    $('.comp-tab-pill[data-filter="all"]').addClass('active');

    compTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});

// ==========================================================================
// 6. INDEX UPDATE STATUS MODAL INTERACTIONS
// ==========================================================================
document.addEventListener('DOMContentLoaded', function() {
  const modalCompIndexStatus = document.getElementById('modalCompIndexUpdateStatus');
  const formCompIndexStatus = document.getElementById('formCompIndexUpdateStatus');
  const inputStatus = document.getElementById('comp_index_status_input');
  const textareaNotes = document.getElementById('comp_index_status_notes');
  const liveBadge = document.getElementById('comp_live_status_badge');
  const liveCategoryHint = document.getElementById('comp_live_status_category_hint');
  const notesCounter = document.getElementById('comp_notes_counter');
  const btnClear = document.getElementById('comp_btn_clear_status');
  const btnSubmit = document.getElementById('comp_btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalCompIndexUpdateStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalCompIndexUpdateStatus .quick-note-chip');

  function renderLiveStatus(rawStatus) {
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Draft';

    liveBadge.textContent = formatted;

    if (['completed', 'approved', 'active'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      liveCategoryHint.textContent = 'Milestone: Completed';
    } else if (['documents_collected', 'lab_analysed', 'report_prepared', 'uploaded_to_parivesh'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      liveCategoryHint.textContent = 'Milestone: Active Stage';
    } else if (['call not picked', 'client not responding'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      liveCategoryHint.textContent = 'Alert: Follow-up Required';
    } else if (['site sampling pending', 'client review pending', 'payment pending'].includes(s)) {
      liveBadge.style.background = '#fef3c7';
      liveBadge.style.color = '#92400e';
      liveBadge.style.border = '1px solid #fcd34d';
      liveCategoryHint.textContent = 'Action: Pending Step';
    } else if (['draft', 'archived'].includes(s)) {
      liveBadge.style.background = '#f1f5f9';
      liveBadge.style.color = '#475569';
      liveBadge.style.border = '1px solid #cbd5e1';
      liveCategoryHint.textContent = 'Milestone: Standard';
    } else {
      liveBadge.style.background = '#fef3c7';
      liveBadge.style.color = '#92400e';
      liveBadge.style.border = '1px solid #fcd34d';
      liveCategoryHint.textContent = 'Custom Status';
    }

    presetButtons.forEach(btn => {
      if (btn.dataset.value.toLowerCase() === s) {
        btn.classList.add('active-preset');
      } else {
        btn.classList.remove('active-preset');
      }
    });
  }

  function updateNotesCounter() {
    if (textareaNotes && notesCounter) {
      notesCounter.textContent = textareaNotes.value.length + ' / 1000';
    }
  }

  if (modalCompIndexStatus) {
    modalCompIndexStatus.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        formCompIndexStatus.action = btn.dataset.action || '';
        document.getElementById('modal_comp_code_text').textContent = btn.dataset.code || '--';
        document.getElementById('modal_comp_client_text').textContent = btn.dataset.client || '--';
        inputStatus.value = btn.dataset.status || '';
        textareaNotes.value = btn.dataset.notes || '';
        renderLiveStatus(inputStatus.value);
        updateNotesCounter();
      }
    });

    modalCompIndexStatus.addEventListener('shown.bs.modal', function() {
      inputStatus.focus();
    });
  }

  if (inputStatus) {
    inputStatus.addEventListener('input', function() {
      renderLiveStatus(this.value);
    });
  }

  if (btnClear && inputStatus) {
    btnClear.addEventListener('click', function() {
      inputStatus.value = '';
      inputStatus.focus();
      renderLiveStatus('');
    });
  }

  presetButtons.forEach(btn => {
    btn.addEventListener('click', function() {
      inputStatus.value = this.dataset.value;
      renderLiveStatus(this.dataset.value);
      inputStatus.focus();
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
        updateNotesCounter();
        textareaNotes.focus();
      }
    });
  });

  if (textareaNotes) {
    textareaNotes.addEventListener('input', updateNotesCounter);
  }

  if (formCompIndexStatus) {
    formCompIndexStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        btnSubmit.click();
      }
    });

    formCompIndexStatus.addEventListener('submit', function() {
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
    });
  }
});
</script>
@endsection
