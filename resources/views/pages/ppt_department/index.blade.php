@extends('layouts.app')
@section('title', 'PPT Department — Online Domain Applications')
@section('main_content')

<style>
/* ==========================================================================
   PPT DEPARTMENT REGISTER — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --ppt-surface: #FFFFFF;
    --ppt-surface-subtle: #F8FAFC;
    --ppt-border: #E2E8F0;
    --ppt-border-subtle: #F1F5F9;
    --ppt-text-primary: #0F172A;
    --ppt-text-secondary: #475569;
    --ppt-text-muted: #64748B;
    --ppt-table-header-bg: #F8FAFC;
    --ppt-row-hover: rgba(37, 99, 235, 0.03);
    --ppt-primary: #0F1E4D;
    --ppt-primary-hover: #1E3A8A;
    --ppt-accent-blue: #2563EB;
    --ppt-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --ppt-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
}

body[data-theme-version="dark"] {
    --ppt-surface: #121826;
    --ppt-surface-subtle: #1A2234;
    --ppt-border: #232F48;
    --ppt-border-subtle: #1E293B;
    --ppt-text-primary: #F8FAFC;
    --ppt-text-secondary: #CBD5E1;
    --ppt-text-muted: #8391A9;
    --ppt-table-header-bg: #151D2E;
    --ppt-row-hover: rgba(59, 130, 246, 0.08);
    --ppt-primary: #3B82F6;
    --ppt-primary-hover: #60A5FA;
    --ppt-accent-blue: #60A5FA;
    --ppt-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --ppt-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
}

.ppt-directory-container {
    padding-bottom: 2.5rem;
}

/* ==========================================================================
   1. EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.ppt-header-suite {
    background: var(--ppt-surface);
    border: 1px solid var(--ppt-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--ppt-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.ppt-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.ppt-header-suite > :last-child {
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .ppt-header-suite { padding: 1.1rem 1rem; }
    .ppt-header-suite > :last-child,
    .ppt-header-suite .btn-ppt-primary { width: 100%; justify-content: center; }
    .ppt-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.ppt-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ppt-text-muted);
    margin-bottom: 0.35rem;
}

.ppt-breadcrumb a {
    color: var(--ppt-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.ppt-breadcrumb a:hover {
    color: var(--ppt-accent-blue);
}

.ppt-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.ppt-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.ppt-brand-icon {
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

body[data-theme-version="dark"] .ppt-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.ppt-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--ppt-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.ppt-badge-version {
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

body[data-theme-version="dark"] .ppt-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.ppt-subtext {
    font-size: 0.875rem;
    color: var(--ppt-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-ppt-primary {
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

.btn-ppt-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-ppt-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-ppt-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.ppt-kpi-card {
    background: var(--ppt-surface);
    border: 1px solid var(--ppt-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--ppt-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.ppt-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--ppt-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.ppt-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.ppt-kpi-icon {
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

.ppt-kpi-info {
    flex: 1;
    min-width: 0;
}

.ppt-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--ppt-text-muted);
    margin-bottom: 0.25rem;
}

.ppt-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--ppt-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.ppt-kpi-sub {
    font-size: 0.75rem;
    color: var(--ppt-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.ppt-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .ppt-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.ppt-kpi-validation {
    --kpi-accent-gradient: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.1);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .ppt-kpi-validation {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

.ppt-kpi-approved {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .ppt-kpi-approved {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

.ppt-kpi-archived {
    --kpi-accent-gradient: linear-gradient(90deg, #7C3AED 0%, #A78BFA 100%);
    --kpi-bg: rgba(124, 58, 237, 0.1);
    --kpi-color: #7C3AED;
}
body[data-theme-version="dark"] .ppt-kpi-archived {
    --kpi-bg: rgba(167, 139, 250, 0.15);
    --kpi-color: #C4B5FD;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.ppt-directory-card {
    background: var(--ppt-surface);
    border: 1px solid var(--ppt-border);
    border-radius: 16px;
    box-shadow: var(--ppt-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.ppt-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--ppt-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--ppt-surface-subtle);
}

.ppt-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--ppt-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.ppt-quick-tabs {
    display: inline-flex;
    background: var(--ppt-surface);
    border: 1px solid var(--ppt-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.ppt-tab-pill {
    background: transparent;
    border: none;
    color: var(--ppt-text-secondary);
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

.ppt-tab-pill:hover {
    color: var(--ppt-text-primary);
    background: var(--ppt-surface-subtle);
}

.ppt-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .ppt-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.ppt-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.ppt-tab-pill.active .ppt-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .ppt-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .ppt-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .ppt-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.ppt-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--ppt-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--ppt-surface);
}

.ppt-toolbar > * {
    min-width: 0;
}

.ppt-search-wrap {
    position: relative;
    flex: 2 1 220px;
    min-width: 200px;
}

.ppt-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ppt-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.ppt-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--ppt-border);
    background: var(--ppt-surface-subtle);
    color: var(--ppt-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.ppt-search-input:focus {
    outline: none;
    background: var(--ppt-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.ppt-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--ppt-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.ppt-search-clear:hover {
    color: var(--ppt-text-primary);
}

.ppt-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--ppt-border);
    background: var(--ppt-surface-subtle);
    color: var(--ppt-text-primary);
    cursor: pointer;
    min-width: 120px;
    max-width: 185px;
    flex: 1 1 125px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.ppt-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-ppt-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--ppt-border);
    background: var(--ppt-surface-subtle);
    color: var(--ppt-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-ppt-reset:hover {
    background: var(--ppt-border);
    color: var(--ppt-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.ppt-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#pptTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#pptTable thead th {
    background: var(--ppt-table-header-bg) !important;
    color: var(--ppt-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--ppt-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#pptTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--ppt-border-subtle) !important;
    color: var(--ppt-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#pptTable thead th:first-child,
#pptTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#pptTable thead th:last-child,
#pptTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#pptTable th:nth-child(3),
#pptTable td:nth-child(3) {
    min-width: 200px;
}

#pptTable tbody tr {
    transition: all 0.15s ease;
}

#pptTable tbody tr:hover {
    background-color: var(--ppt-row-hover) !important;
}

#pptTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#pptTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

/* Reference & Chips */
.ppt-ref-link {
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

.ppt-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .ppt-ref-link {
    color: #60A5FA !important;
}

.ppt-stage-chip {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.2);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

body[data-theme-version="dark"] .ppt-stage-chip {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.ppt-domain-link {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
    text-decoration: none;
    transition: all 0.15s ease;
    white-space: nowrap;
}

.ppt-domain-link:hover {
    background: #059669;
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .ppt-domain-link {
    background: rgba(16, 185, 129, 0.16);
    color: #6EE7B7;
    border-color: rgba(16, 185, 129, 0.32);
}

.ppt-id-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--ppt-surface-subtle);
    border: 1px solid var(--ppt-border);
    color: var(--ppt-text-muted);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.ppt-project-title {
    font-weight: 500;
    color: var(--ppt-text-secondary);
    font-size: 0.78rem;
    margin-top: 0.22rem;
    line-height: 1.3;
}

/* Client Identity Cell */
.ppt-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.ppt-avatar {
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

body[data-theme-version="dark"] .ppt-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.ppt-client-info {
    min-width: 0;
}

.ppt-client-name {
    font-weight: 700;
    color: var(--ppt-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.ppt-client-meta {
    font-size: 0.75rem;
    color: var(--ppt-text-muted);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.ppt-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--ppt-surface-subtle);
    border: 1px solid var(--ppt-border);
    color: var(--ppt-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Location, Mineral & Vault */
.ppt-district-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.28rem 0.6rem;
    border-radius: 7px;
    background: var(--ppt-surface-subtle);
    border: 1px solid var(--ppt-border);
    color: var(--ppt-text-secondary);
    white-space: nowrap;
}

.ppt-sub-location {
    font-size: 0.72rem;
    color: var(--ppt-text-muted);
    margin-top: 0.2rem;
}

.ppt-mineral-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.75rem;
    font-weight: 700;
    padding: 0.26rem 0.6rem;
    border-radius: 7px;
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.2);
    white-space: nowrap;
}

body[data-theme-version="dark"] .ppt-mineral-badge {
    background: rgba(96, 165, 250, 0.14);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.ppt-vault-pill {
    display: inline-flex;
    flex-direction: column;
    gap: 0.28rem;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.35rem 0.7rem;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.15s ease;
    border: 1px solid var(--ppt-border);
    min-width: 112px;
}

.ppt-vault-pill.has-docs {
    background: rgba(16, 185, 129, 0.08);
    color: #059669;
    border-color: rgba(16, 185, 129, 0.25);
}

.ppt-vault-pill.no-docs {
    background: var(--ppt-surface-subtle);
    color: var(--ppt-text-muted);
}

.ppt-vault-pill:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    border-color: #2563EB;
    color: #2563EB;
}

body[data-theme-version="dark"] .ppt-vault-pill.has-docs {
    background: rgba(16, 185, 129, 0.15);
    color: #34D399;
    border-color: rgba(16, 185, 129, 0.3);
}

.ppt-vault-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.45rem;
    white-space: nowrap;
}

.ppt-vault-bar {
    width: 100%;
    height: 4px;
    background: rgba(148, 163, 184, 0.25);
    border-radius: 999px;
    overflow: hidden;
}

.ppt-vault-fill {
    height: 100%;
    border-radius: 999px;
    background: #059669;
    transition: width 0.25s ease;
}

.ppt-vault-pill.no-docs .ppt-vault-fill {
    background: #64748B;
}

/* Payment Badges */
.ppt-pay-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.73rem;
    font-weight: 700;
    padding: 0.22rem 0.58rem;
    border-radius: 6px;
    white-space: nowrap;
}

.ppt-pay-paid {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.ppt-pay-partial {
    background: rgba(245, 158, 11, 0.12);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.ppt-pay-pending {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.25);
}

body[data-theme-version="dark"] .ppt-pay-paid { background: rgba(16, 185, 129, 0.18); color: #34D399; }
body[data-theme-version="dark"] .ppt-pay-partial { background: rgba(245, 158, 11, 0.18); color: #FBBF24; }
body[data-theme-version="dark"] .ppt-pay-pending { background: rgba(239, 68, 68, 0.18); color: #F87171; }

/* Status Badges with Pulse Halos */
.ppt-status-badge {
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

.ppt-status-badge:hover {
    filter: brightness(0.96);
    transform: translateY(-1px);
}

.ppt-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes ppt-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes ppt-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes ppt-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.ppt-status-approved {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.ppt-status-approved .ppt-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: ppt-pulse-green 2s infinite;
}

.ppt-status-agenda {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.ppt-status-agenda .ppt-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: ppt-pulse-blue 2s infinite;
}

.ppt-status-danger {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.26);
}
.ppt-status-danger .ppt-status-dot {
    background: #EF4444;
}

.ppt-status-archived {
    background: rgba(124, 58, 237, 0.1);
    color: #7C3AED;
    border: 1px solid rgba(124, 58, 237, 0.25);
}
.ppt-status-archived .ppt-status-dot {
    background: #8B5CF6;
}

.ppt-status-draft {
    background: rgba(100, 116, 139, 0.1);
    color: #475569;
    border: 1px solid rgba(100, 116, 139, 0.25);
}
.ppt-status-draft .ppt-status-dot {
    background: #64748B;
}

.ppt-status-warn {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.ppt-status-warn .ppt-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: ppt-pulse-amber 2s infinite;
}

body[data-theme-version="dark"] .ppt-status-approved { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .ppt-status-agenda { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .ppt-status-danger { background: rgba(239, 68, 68, 0.16); color: #F87171; }
body[data-theme-version="dark"] .ppt-status-archived { background: rgba(139, 92, 246, 0.16); color: #C4B5FD; }
body[data-theme-version="dark"] .ppt-status-draft { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; }
body[data-theme-version="dark"] .ppt-status-warn { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }

.ppt-status-notes {
    color: var(--ppt-text-muted);
    font-size: 0.72rem;
    max-width: 145px;
    margin-top: 0.25rem;
}

/* Action Buttons Dock */
.ppt-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-ppt-dock {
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

.btn-ppt-dock:hover {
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
.ppt-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--ppt-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--ppt-surface-subtle);
}

.ppt-dt-info {
    font-size: 0.8125rem;
    color: var(--ppt-text-muted);
    font-weight: 500;
}

.ppt-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.ppt-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--ppt-border);
    background: var(--ppt-surface);
    color: var(--ppt-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.ppt-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--ppt-surface-subtle);
    color: var(--ppt-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.ppt-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .ppt-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.ppt-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .ppt-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
body[data-theme-version="dark"] .content-body .card {
    background-color: var(--ppt-surface) !important;
    border-color: var(--ppt-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--ppt-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--ppt-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--ppt-text-secondary) !important;
}
</style>

<div class="content-body default-height">
@if(auth()->user()?->hasRole('Super Admin'))
<!-- <div class="d-flex justify-content-end align-items-center gap-3 mx-4 my-2"><strong>Active applications</strong>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('trash.index',['module'=>'ppt']) }}">Trash</a></div> -->
@endif

  <div class="container-fluid ppt-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="ppt-header-suite">
      <div>
        <div class="ppt-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="ppt-breadcrumb-divider">/</span>
          <span>PPT Department</span>
          <span class="ppt-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">Online Domain Applications</span>
        </div>
        <div class="ppt-title-group">
          <div class="ppt-brand-icon">
            <i class="fas fa-landmark"></i>
          </div>
          <div>
            <h1 class="ppt-heading">
              PPT Department — Online Domain
              <span class="ppt-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="ppt-subtext">SEAC presentation scheduling, ToR/Final EC presentation gates, dossier verification, and statutory tracking.</p>
          </div>
        </div>
      </div>
      <div>
        @can('ppt.create')
        <a href="{{ route('ppt-department.step', ['step' => 1, 'new' => 1]) }}" class="btn-ppt-primary">
          <i class="fa fa-plus"></i>
          <span>New PPT Application</span>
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
    <div class="row mb-4 ppt-kpi-grid">
      <div class="col-xl-3 col-md-6">
        <div class="ppt-kpi-card dossier-kpi-card ppt-kpi-total">
          <div class="ppt-kpi-icon">
            <i class="fa fa-folder-open"></i>
          </div>
          <div class="ppt-kpi-info">
            <div class="ppt-kpi-label">Total Applications</div>
            <h3 class="ppt-kpi-value">{{ number_format($totalCount) }}</h3>
            <div class="ppt-kpi-sub">
              <i class="fa fa-layer-group text-primary" style="font-size:0.7rem;"></i>
              <span>Registered PPT Dossiers</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="ppt-kpi-card dossier-kpi-card ppt-kpi-validation">
          <div class="ppt-kpi-icon">
            <i class="fa fa-hourglass-half"></i>
          </div>
          <div class="ppt-kpi-info">
            <div class="ppt-kpi-label">Under Validation</div>
            <h3 class="ppt-kpi-value">{{ number_format($validationCount) }}</h3>
            <div class="ppt-kpi-sub">
              <i class="fa fa-clock text-warning" style="font-size:0.7rem;"></i>
              <span>Draft &amp; Agenda Scheduled</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="ppt-kpi-card dossier-kpi-card ppt-kpi-approved">
          <div class="ppt-kpi-icon">
            <i class="fa fa-check-circle"></i>
          </div>
          <div class="ppt-kpi-info">
            <div class="ppt-kpi-label">Approved &amp; Presented</div>
            <h3 class="ppt-kpi-value">{{ number_format($approvedCount) }}</h3>
            <div class="ppt-kpi-sub">
              <i class="fa fa-person-chalkboard text-success" style="font-size:0.7rem;"></i>
              <span>SEAC Committee Cleared</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="ppt-kpi-card dossier-kpi-card ppt-kpi-archived">
          <div class="ppt-kpi-icon">
            <i class="fa fa-archive"></i>
          </div>
          <div class="ppt-kpi-info">
            <div class="ppt-kpi-label">Archived</div>
            <h3 class="ppt-kpi-value">{{ number_format($archivedCount) }}</h3>
            <div class="ppt-kpi-sub">
              <i class="fa fa-box-archive text-primary" style="font-size:0.7rem;"></i>
              <span>Historical Presentation Records</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="ppt-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="ppt-directory-header">
        <h3 class="ppt-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          PPT Department Applications Register
        </h3>

        <div class="ppt-quick-tabs">
          <button type="button" class="ppt-tab-pill {{ !request('status') ? 'active' : '' }}" data-filter="all">
            All <span class="ppt-tab-count">{{ $totalCount }}</span>
          </button>
          <button type="button" class="ppt-tab-pill {{ request('status') === 'validation' ? 'active' : '' }}" data-filter="validation">
            Under Validation <span class="ppt-tab-count">{{ $validationCount }}</span>
          </button>
          <button type="button" class="ppt-tab-pill {{ request('status') === 'approved' ? 'active' : '' }}" data-filter="approved">
            Approved &amp; Presented <span class="ppt-tab-count">{{ $approvedCount }}</span>
          </button>
          <button type="button" class="ppt-tab-pill {{ request('status') === 'archived' ? 'active' : '' }}" data-filter="archived">
            Archived <span class="ppt-tab-count">{{ $archivedCount }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="ppt-toolbar">
        <div class="ppt-search-wrap">
          <i class="fa fa-search ppt-search-icon"></i>
          <input type="text" id="ppt_table_search" class="ppt-search-input"
                 value="{{ request('search') }}"
                 placeholder="Search application no, client, project, district, mineral, MIMAS...">
          <button type="button" id="ppt_search_clear" class="ppt-search-clear" title="Clear Search"
                  style="{{ request('search') ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_district" class="ppt-filter-select" aria-label="Filter by District">
          <option value="">All Districts</option>
          @if(isset($districts))
            @foreach($districts as $dist)
              <option value="{{ $dist->name }}">{{ $dist->name }}</option>
            @endforeach
          @endif
        </select>

        <select id="filter_mineral" class="ppt-filter-select" aria-label="Filter by Mineral">
          <option value="">All Minerals</option>
          @if(isset($minerals))
            @foreach($minerals as $min)
              <option value="{{ $min->name }}">{{ $min->name }}</option>
            @endforeach
          @endif
        </select>

        <select id="filter_status" class="ppt-filter-select" aria-label="Filter by Status">
          <option value="">All Statuses</option>
          <option value="Draft">Draft</option>
          <option value="Agenda Scheduled">Agenda Scheduled</option>
          <option value="Presented">Presented</option>
          <option value="Approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Approved</option>
          <option value="Rejected">Rejected</option>
          <option value="Archived" {{ request('status') === 'archived' ? 'selected' : '' }}>Archived</option>
          <option value="Call Not Picked">Call Not Picked</option>
          <option value="Client Not Responding">Client Not Responding</option>
        </select>

        <select id="filter_payment" class="ppt-filter-select" aria-label="Filter by Payment Status">
          <option value="">All Payments</option>
          <option value="Paid">Paid</option>
          <option value="Partial">Partial</option>
          <option value="Pending">Pending</option>
        </select>

        <button type="button" id="btn_reset_filters" class="btn-ppt-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="ppt_page_length" class="ppt-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="ppt-table-wrap">
        <table id="pptTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>Application No.</th>
              <th>Client / Entity</th>
              <th>District &amp; Location</th>
              <th>Mineral</th>
              <th>Documents</th>
              <th>Status</th>
              <th>Payment</th>
              <th class="text-end" style="min-width: 135px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($applications as $app)
            @php
              $clientName = $app->customer?->company_name ?: ($app->customer?->customer_name ?: 'Applicant');
              $initials = strtoupper(substr($clientName, 0, 2));
              $primaryPhone = $app->rep_mobile ?: $app->customer?->mobile_num;
              $docCount = $app->documents ? $app->documents->count() : 0;
              $pct = min(100, round(($docCount / 11) * 100));
              $st = strtolower(trim($app->status));
              $statusBadgeClass = match(true) {
                in_array($st, ['approved', 'presented', 'completed', 'active']) => 'ppt-status-approved',
                in_array($st, ['agenda_scheduled']) => 'ppt-status-agenda',
                in_array($st, ['call not picked', 'client not responding', 'rejected']) => 'ppt-status-danger',
                in_array($st, ['archived']) => 'ppt-status-archived',
                in_array($st, ['draft']) => 'ppt-status-draft',
                default => 'ppt-status-warn',
              };
              $pStatus = $app->payment_status ?: 'pending';
              $payBadgeClass = match($pStatus) {
                'paid'    => 'ppt-pay-paid',
                'partial' => 'ppt-pay-partial',
                default   => 'ppt-pay-pending',
              };
              $stageLabel = null;
              if ($app->presentation_stage) {
                $stageLabel = match($app->presentation_stage) {
                  'tor_presentation'      => 'Stage 1: ToR Gate',
                  'b2_presentation'       => 'Category B2 Gate',
                  'final_ec_presentation' => 'Stage 2: Final EC Gate',
                  default                 => ucwords(str_replace('_', ' ', $app->presentation_stage))
                };
              }
            @endphp
            <tr id="ppt_row_{{ $app->id }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('ppt-department.show', $app->id) }}" class="ppt-ref-link" title="View Dossier">
                    <i class="fas fa-landmark text-primary" style="font-size:0.8rem;"></i>
                    <span>{{ $app->application_no }}</span>
                  </a>
                </div>
                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                  @if($stageLabel)
                    <span class="ppt-stage-chip">{{ $stageLabel }}</span>
                  @endif
                  @if($app->environment_project_id)
                    <a href="{{ route('eviron.show', $app->environment_project_id) }}" class="ppt-domain-link" title="Linked EC Dossier">
                      <i class="fa fa-leaf me-1"></i>EC Project
                    </a>
                  @endif
                  @if($app->common_id)
                    <span class="ppt-id-chip" title="Universal Common ID">
                      <i class="fa fa-fingerprint me-1 opacity-75"></i>{{ $app->common_id }}
                    </span>
                  @endif
                </div>
                @if($app->project_name)
                  <div class="ppt-project-title" title="{{ $app->project_name }}">{{ Str::limit($app->project_name, 34) }}</div>
                @endif
              </td>
              <td>
                <div class="ppt-client-group">
                  <div class="ppt-avatar">{{ $initials }}</div>
                  <div class="ppt-client-info">
                    <div class="ppt-client-name" title="{{ $clientName }}">{{ $clientName }}</div>
                    <div class="ppt-client-meta">
                      @if($primaryPhone)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $primaryPhone }}</span>
                      @endif
                      @if($app->customer?->mimas_no)
                        <span class="ppt-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-fingerprint text-primary me-1"></i>{{ $app->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div>
                  <span class="ppt-district-pill">
                    <i class="fa fa-location-dot text-danger" style="font-size:0.75rem;"></i>
                    {{ $app->district?->name ?: 'N/A' }}
                  </span>
                </div>
                <div class="ppt-sub-location">{{ $app->taluk_village ?: '—' }}</div>
              </td>
              <td>
                <span class="ppt-mineral-badge">
                  <i class="fa fa-gem text-info me-1" style="font-size:0.75rem;"></i>
                  {{ $app->mineral?->name ?: 'General' }}
                </span>
              </td>
              <td>
                <a href="{{ route('ppt-department.show', $app->id) }}" class="ppt-vault-pill {{ $docCount > 0 ? 'has-docs' : 'no-docs' }}" title="Inspect Presentation Documents">
                  <div class="ppt-vault-top">
                    <span><i class="fa fa-folder-open me-1"></i>{{ $docCount }} / 11 files</span>
                    <span>{{ $pct }}%</span>
                  </div>
                  <div class="ppt-vault-bar">
                    <div class="ppt-vault-fill" style="width:{{ $pct }}%;"></div>
                  </div>
                </a>
              </td>
              <td>
                <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-start btn-update-status"
                        data-bs-toggle="modal"
                        data-bs-target="#modalPptIndexUpdateStatus"
                        data-action="{{ route('ppt-department.status', $app->id) }}"
                        data-code="{{ $app->application_no }}"
                        data-client="{{ $clientName }}"
                        data-status="{{ $app->status }}"
                        data-notes="{{ $app->status_notes ?? '' }}"
                        title="Click to update status">
                  <span class="ppt-status-badge {{ $statusBadgeClass }}">
                    <span class="ppt-status-dot"></span>
                    <span>{{ ucwords(str_replace('_', ' ', $app->status)) }}</span>
                    <i class="fa fa-pen opacity-50" style="font-size:0.65rem;"></i>
                  </span>
                </button>
                @if($app->status_notes)
                  <div class="ppt-status-notes text-truncate" title="{{ $app->status_notes }}">
                    <i class="fa fa-comment-dots text-warning me-1"></i>{{ $app->status_notes }}
                  </div>
                @endif
              </td>
              <td>
                <span class="ppt-pay-badge {{ $payBadgeClass }}">{{ ucfirst($pStatus) }}</span>
                @if($app->pending_amount > 0)
                  <div class="small text-danger fw-semibold mt-1" style="font-size:0.72rem;">₹{{ inr($app->pending_amount) }} due</div>
                @endif
              </td>
              <td class="text-end" style="min-width: 135px; white-space: nowrap;">
                <div class="ppt-action-dock">
                  <a href="{{ route('ppt-department.show', $app->id) }}"
                     class="btn-ppt-dock btn-dock-dossier"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="View Dossier"
                     aria-label="View Dossier">
                    <i class="bi bi-eye"></i>
                  </a>

                  @if(\App\Http\Middleware\DraftAccess::canResume('ppt') && (!\App\Services\ApplicationEditAccess::eligible('ppt', $app) || \App\Support\CompletedEdit::allowed()))
                  <a href="{{ route('ppt-department.step', ['step' => 1, 'resume' => $app->id]) }}"
                     class="btn-ppt-dock btn-dock-resume-edit"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="Resume / Edit Application"
                     aria-label="Resume / Edit Application">
                    <i class="bi bi-pencil"></i>
                  </a>
                  @endif

                  <button type="button"
                          class="btn-ppt-dock btn-dock-status btn-update-status"
                          data-bs-toggle="modal"
                          data-bs-target="#modalPptIndexUpdateStatus"
                          data-action="{{ route('ppt-department.status', $app->id) }}"
                          data-code="{{ $app->application_no }}"
                          data-client="{{ $clientName }}"
                          data-status="{{ $app->status }}"
                          data-notes="{{ $app->status_notes ?? '' }}"
                          title="Change Status"
                          aria-label="Change Status">
                    <i class="bi bi-tag"></i>
                  </button>
                </div>
                @include('pages.corrections.button', ['module'=>'ppt', 'record'=>$app])
                @if(auth()->user()?->hasRole('Super Admin'))
                <a class="btn btn-sm btn-outline-danger" href="{{ route('trash.preview',['ppt',$app->id,'trash']) }}" onclick="event.stopPropagation()">Delete</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="ppt_dt_footer_container"></div>
    </div>

  </div>
</div>

{{-- Dynamic Shared Index Update Status Modal --}}
<style>
  #modalPptIndexUpdateStatus .modal-content {
    background: var(--ppt-surface);
    color: var(--ppt-text-primary);
    border-radius: 16px;
    border: 1px solid var(--ppt-border);
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalPptIndexUpdateStatus .modal-header {
    background: var(--ppt-surface);
    border-bottom: 1px solid var(--ppt-border);
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalPptIndexUpdateStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #3B82F6 50%, #8B5CF6 100%);
  }
  #modalPptIndexUpdateStatus .status-icon-wrapper {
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
  #modalPptIndexUpdateStatus .preset-status-btn {
    font-size: 0.76rem;
    font-weight: 500;
    padding: 0.32rem 0.65rem;
    border-radius: 8px;
    transition: all 0.15s ease-in-out;
    border: 1px solid var(--ppt-border);
    background: var(--ppt-surface);
    color: var(--ppt-text-secondary);
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
  }
  #modalPptIndexUpdateStatus .preset-status-btn:hover {
    background: var(--ppt-surface-subtle);
    border-color: #94a3b8;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalPptIndexUpdateStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalPptIndexUpdateStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalPptIndexUpdateStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed var(--ppt-border);
    background: var(--ppt-surface-subtle);
    color: var(--ppt-text-secondary);
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalPptIndexUpdateStatus .quick-note-chip:hover {
    background: var(--ppt-border);
    color: var(--ppt-text-primary);
  }
  #modalPptIndexUpdateStatus .form-control:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  #modalPptIndexUpdateStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalPptIndexUpdateStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }

  @media screen {
    :is(.ppt-directory-container, #modalPptIndexUpdateStatus) {
      --ppt-inset: clamp(.85rem, 2vw, 1.35rem);
      --ppt-gap: clamp(.65rem, 1.5vw, 1.1rem);
      --ppt-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
      --ppt-mint: #def5ee;
      --ppt-mint-ink: #0f6656;
      --ppt-lavender: #eae5ff;
      --ppt-lavender-ink: #4930a3;
      --ppt-focus: #7862cd;
      --ppt-row-hover: rgb(167 139 250 / .12);
    }
    body[data-theme-version="dark"] :is(.ppt-directory-container, #modalPptIndexUpdateStatus) {
      --ppt-mint: #20443c;
      --ppt-mint-ink: #99f6e4;
      --ppt-lavender: #392d55;
      --ppt-lavender-ink: #ddd6fe;
      --ppt-focus: #b7a6ff;
    }
    .ppt-directory-container { padding-inline: var(--ppt-inset); }
    .ppt-directory-container :is(.ppt-header-suite, .ppt-directory-header) { background: var(--ppt-wash), var(--ppt-surface); }
    .ppt-directory-container :is(.ppt-header-suite, .ppt-directory-header, .ppt-toolbar, .ppt-dt-footer) { padding: var(--ppt-inset); gap: var(--ppt-gap); }
    .ppt-directory-container .ppt-header-suite .ppt-brand-icon {
      background: var(--ppt-lavender);
      color: var(--ppt-lavender-ink);
      box-shadow: var(--ppt-shadow-card);
    }
    .ppt-directory-container :is(.ppt-quick-tabs, .ppt-dt-paginate) { flex-wrap: wrap; }
    .ppt-directory-container .ppt-kpi-grid { --bs-gutter-x: var(--ppt-gap); --bs-gutter-y: var(--ppt-gap); }
    .ppt-directory-container .ppt-kpi-card {
      padding: var(--ppt-inset);
      background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--ppt-surface);
    }
    .ppt-directory-container .ppt-kpi-grid > :nth-child(even) .ppt-kpi-card {
      background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--ppt-surface);
    }
    .ppt-directory-container .ppt-kpi-card:hover { border-color: var(--ppt-focus); }
    .ppt-directory-container .ppt-header-suite .btn-ppt-primary,
    #modalPptIndexUpdateStatus .btn-save-status { min-height: 42px; background: linear-gradient(125deg, #17366b, #4930a3); }
    .ppt-directory-container .ppt-toolbar { align-items: center; background: var(--ppt-surface-subtle); }
    .ppt-directory-container :is(.ppt-search-input, .ppt-filter-select, .btn-ppt-reset) {
      min-height: 40px;
      background-color: var(--ppt-surface);
    }
    .ppt-directory-container .btn-ppt-reset:hover { background: var(--ppt-mint); color: var(--ppt-mint-ink); }
    .ppt-directory-container :is(.ppt-quick-tabs .ppt-tab-pill.active, .ppt-dt-paginate .paginate_button.current),
    #modalPptIndexUpdateStatus .preset-status-btn.active-preset {
      background: var(--ppt-lavender) !important;
      color: var(--ppt-lavender-ink) !important;
      border-color: var(--ppt-focus) !important;
      box-shadow: none !important;
    }
    .ppt-directory-container .ppt-tab-pill.active .ppt-tab-count { background: var(--ppt-surface); color: var(--ppt-lavender-ink); }
    .ppt-directory-container #pptTable thead th { background: var(--ppt-lavender) !important; color: var(--ppt-lavender-ink) !important; }
    .ppt-directory-container #pptTable :is(th, td) { padding-block: .75rem !important; }
    .ppt-directory-container #pptTable tbody tr:hover td:first-child { box-shadow: inset 3px 0 0 var(--ppt-focus); }
    .ppt-directory-container .ppt-action-dock { gap: .35rem; }
    :is(.ppt-directory-container, #modalPptIndexUpdateStatus) :is(a, button, input, select, textarea):focus-visible {
      outline: 2px solid var(--ppt-focus);
      outline-offset: 2px;
    }
    #modalPptIndexUpdateStatus :is(.modal-header, .modal-footer) {
      background: var(--ppt-wash), var(--ppt-surface) !important;
      border-color: var(--ppt-border) !important;
      padding: var(--ppt-inset) !important;
      gap: var(--ppt-gap);
    }
    #modalPptIndexUpdateStatus .modal-header::before { background: linear-gradient(90deg, #2dd4bf, #a78bfa); }
    #modalPptIndexUpdateStatus .modal-body { padding: var(--ppt-inset) !important; }
    #modalPptIndexUpdateStatus .modal-title { color: var(--ppt-text-primary) !important; }
    #modalPptIndexUpdateStatus .status-icon-wrapper { background: var(--ppt-mint); color: var(--ppt-mint-ink); }
    #modalPptIndexUpdateStatus .preset-status-btn.active-preset i { color: var(--ppt-lavender-ink) !important; }
    #modalPptIndexUpdateStatus .modal-footer > *, #modalPptIndexUpdateStatus .modal-header .btn-close { margin: 0; }
    #modalPptIndexUpdateStatus .modal-header .btn-close { flex-shrink: 0; }
    #modalPptIndexUpdateStatus .input-group > * { min-height: 40px; }
    #modalPptIndexUpdateStatus .form-control { background: var(--ppt-surface-subtle); color: var(--ppt-text-primary); }
    body[data-theme-version="dark"] #modalPptIndexUpdateStatus .btn-close { filter: invert(1); }
    @media (max-width: 575.98px) {
      .ppt-directory-container .ppt-toolbar .ppt-search-wrap { flex-basis: 100%; min-width: 0; }
      .ppt-directory-container .ppt-toolbar .ppt-filter-select { max-width: none; }
    }
  }

  @media screen and (prefers-reduced-motion: no-preference) {
    #modalPptIndexUpdateStatus .modal-header .btn-close,
    :is(.ppt-directory-container, #modalPptIndexUpdateStatus) :is(button, .btn, .btn-ppt-dock, .btn-ppt-primary):not(.ppt-search-clear, .btn-close) {
      position: relative;
    }
    .ppt-directory-container .ppt-kpi-card::after,
    :is(.ppt-directory-container, #modalPptIndexUpdateStatus) :is(button, .btn, .btn-ppt-dock, .btn-ppt-primary):not(:disabled, .disabled, [aria-disabled="true"])::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: inherit;
      pointer-events: none;
      background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
      opacity: .4;
    }
    .ppt-directory-container .ppt-kpi-card:hover::after,
    :is(.ppt-directory-container, #modalPptIndexUpdateStatus) :is(button, .btn, .btn-ppt-dock, .btn-ppt-primary):is(:hover, :focus-visible)::before {
      background-position: var(--hover-light-end);
      animation: hover-light-enter var(--hover-light-motion);
    }
  }
</style>

<div class="modal fade" id="modalPptIndexUpdateStatus" tabindex="-1" aria-labelledby="modalPptIndexUpdateStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formPptIndexUpdateStatus" action="">
        @csrf

        {{-- Modal Header --}}
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-person-chalkboard"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalPptIndexUpdateStatusLabel" style="color: var(--ppt-text-primary); font-size:1.15rem;">
                Update PPT Application Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background: var(--ppt-surface-subtle); color: var(--ppt-text-primary); border:1px solid var(--ppt-border); font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i><span id="modal_ppt_code_text">--</span>
                </span>
                <span class="small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem; color: var(--ppt-text-secondary);" id="modal_ppt_client_text">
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
          <div class="p-3 mb-3 rounded-3 border" style="background: var(--ppt-surface-subtle); border-color: var(--ppt-border) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-uppercase fw-bold text-muted" style="font-size:0.68rem; letter-spacing:0.05em;">
                <i class="fa fa-eye me-1 text-primary"></i>Live Badge Preview
              </span>
              <span class="text-muted" style="font-size:0.7rem;">Real-time table appearance</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span id="ppt_live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                Draft
              </span>
              <span class="small ms-auto" id="ppt_live_status_category_hint" style="font-size:0.72rem; color: var(--ppt-text-secondary);">Standard Stage</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="ppt_index_status_input" class="form-label fw-bold small mb-0" style="color: var(--ppt-text-primary);">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text border-end-0 text-muted" style="background: var(--ppt-surface-subtle); border-color: var(--ppt-border);">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="ppt_index_status_input" class="form-control border-start-0 ps-1"
                     list="ppt_index_status_suggestions" placeholder="e.g. presented, agenda_scheduled, call not picked..."
                     required autocomplete="off" style="border-color: var(--ppt-border); font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 text-muted" type="button" id="ppt_btn_clear_status" title="Clear input" style="background: var(--ppt-surface-subtle); border-color: var(--ppt-border);">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="ppt_index_status_suggestions">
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
              <div class="d-flex flex-wrap gap-1" id="ppt_group_workflow_presets">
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
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups &amp; Delays
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="ppt_group_operational_presets">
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
              <label for="ppt_index_status_notes" class="form-label fw-bold small mb-0" style="color: var(--ppt-text-primary);">
                Status Remarks &amp; Follow-up Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="small" id="ppt_notes_counter" style="font-size:0.72rem; color: var(--ppt-text-muted);">0 / 1000</span>
            </div>
            <textarea name="status_notes" id="ppt_index_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter follow-up remarks, meeting outcomes, presentation revisions, client call details..."
                      style="border-color: var(--ppt-border); font-size:0.86rem; line-height:1.5;"></textarea>

            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="small me-1" style="font-size:0.7rem; color: var(--ppt-text-muted);"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Called applicant; line was busy. Follow-up scheduled.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="SEAC committee requested presentation slide revisions.">+ Slide Revisions</button>
              <button type="button" class="quick-note-chip" data-text="Presentation meeting rescheduled to next agenda cycle.">+ Meeting Rescheduled</button>
              <button type="button" class="quick-note-chip" data-text="Client confirmed presentation attendance and draft slides.">+ Slides Confirmed</button>
            </div>
          </div>

        </div>

        {{-- Modal Footer --}}
        <div class="modal-footer border-0 pt-0 pb-4 px-4 bg-transparent d-flex justify-content-between align-items-center">
          <div class="small" style="font-size:0.72rem; color: var(--ppt-text-muted);">
            <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Ctrl</kbd> + <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Enter</kbd> to save
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" style="font-weight:500; font-size:0.85rem;">Cancel</button>
            <button type="submit" class="btn btn-save-status shadow-sm" id="ppt_btn_submit_status">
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
  $canCreatePpt = auth()->user()?->can('ppt.create') ?? false;
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--ppt-surface-subtle);border:1px solid var(--ppt-border);"><i class="fa fa-folder-open fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--ppt-text-primary);">No PPT Department Applications Found</h5><p class="small mb-3" style="color:var(--ppt-text-muted);">Start by creating a new PPT Department application.</p>';
  if ($canCreatePpt) {
      $emptyTableHtml .= '<a href="' . e(route('ppt-department.step', ['step' => 1, 'new' => 1])) . '" class="btn-ppt-primary"><i class="fa fa-plus"></i><span>Start New Application</span></a>';
  }
  $emptyTableHtml .= '</div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#pptTable')) {
    $('#pptTable').DataTable().destroy();
  }

  function initPptTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#pptTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var pptTable = $('#pptTable').DataTable({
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
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching PPT Department records found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ applications',
      infoEmpty: 'Showing 0 to 0 of 0 applications',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initPptTooltips();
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

    var html = '<div class="ppt-dt-footer">';
    html += '<div class="ppt-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--ppt-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--ppt-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> applications';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 applications';
    }
    html += '</div>';

    html += '<div class="ppt-dt-paginate">';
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

    $('#ppt_dt_footer_container').html(html);

    $('#ppt_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  renderCustomFooter(pptTable);
  initPptTooltips();

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#ppt_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#ppt_search_clear').show();
    } else {
      $('#ppt_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      pptTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#ppt_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#ppt_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('ppt-department.index'));
      return;
    }
    pptTable.search('').draw('full-reset');
    $('#ppt_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#ppt_table_search').focus();
    }
  });

  // District Filter (Column 3: District & Location)
  $('#filter_district').on('change', function() {
    var val = $(this).val();
    pptTable.column(3).search(val ? val : '', true, false).draw('full-reset');
  });

  // Mineral Filter (Column 4: Mineral)
  $('#filter_mineral').on('change', function() {
    var val = $(this).val();
    pptTable.column(4).search(val ? val : '', true, false).draw('full-reset');
  });

  // Status Filter (Column 6: Status)
  $('#filter_status').on('change', function() {
    var val = $(this).val();
    pptTable.column(6).search(val ? val : '', true, false).draw('full-reset');
    syncTabState(val);
  });

  // Payment Filter (Column 7: Payment)
  $('#filter_payment').on('change', function() {
    var val = $(this).val();
    pptTable.column(7).search(val ? val : '', true, false).draw('full-reset');
  });

  // Page Length Select
  $('#ppt_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    pptTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.ppt-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('ppt-department.index'));
      return;
    }

    $('.ppt-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'validation') {
      $('#filter_status').val('');
      pptTable.column(6).search('Draft|Agenda Scheduled', true, false).draw('full-reset');
    } else if (filter === 'approved') {
      $('#filter_status').val('Approved');
      pptTable.column(6).search('Presented|Approved', true, false).draw('full-reset');
    } else if (filter === 'archived') {
      $('#filter_status').val('Archived');
      pptTable.column(6).search('Archived', true, false).draw('full-reset');
    } else {
      $('#filter_status').val('');
      pptTable.column(6).search('').draw('full-reset');
    }
  });

  function syncTabState(statusVal) {
    $('.ppt-tab-pill').removeClass('active');
    if (!statusVal) {
      $('.ppt-tab-pill[data-filter="all"]').addClass('active');
    } else if (['Draft', 'Agenda Scheduled'].includes(statusVal)) {
      $('.ppt-tab-pill[data-filter="validation"]').addClass('active');
    } else if (['Presented', 'Approved'].includes(statusVal)) {
      $('.ppt-tab-pill[data-filter="approved"]').addClass('active');
    } else if (statusVal === 'Archived') {
      $('.ppt-tab-pill[data-filter="archived"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('ppt-department.index'));
      return;
    }

    $('#ppt_table_search').val('');
    $('#ppt_search_clear').hide();
    $('#filter_district').val('');
    $('#filter_mineral').val('');
    $('#filter_status').val('');
    $('#filter_payment').val('');
    $('#ppt_page_length').val('10');

    $('.ppt-tab-pill').removeClass('active');
    $('.ppt-tab-pill[data-filter="all"]').addClass('active');

    pptTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});

// ==========================================================================
// 6. INDEX UPDATE STATUS MODAL INTERACTIONS
// ==========================================================================
document.addEventListener('DOMContentLoaded', function() {
  const modalPptIndexStatus = document.getElementById('modalPptIndexUpdateStatus');
  const formPptIndexStatus = document.getElementById('formPptIndexUpdateStatus');
  const inputStatus = document.getElementById('ppt_index_status_input');
  const textareaNotes = document.getElementById('ppt_index_status_notes');
  const liveBadge = document.getElementById('ppt_live_status_badge');
  const liveCategoryHint = document.getElementById('ppt_live_status_category_hint');
  const notesCounter = document.getElementById('ppt_notes_counter');
  const btnClear = document.getElementById('ppt_btn_clear_status');
  const btnSubmit = document.getElementById('ppt_btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalPptIndexUpdateStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalPptIndexUpdateStatus .quick-note-chip');

  function renderLiveStatus(rawStatus) {
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Draft';

    liveBadge.textContent = formatted;

    if (['approved', 'completed', 'active'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      liveCategoryHint.textContent = 'Milestone: Approved';
    } else if (['agenda_scheduled', 'presented'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      liveCategoryHint.textContent = 'Milestone: Active Stage';
    } else if (['rejected', 'call not picked', 'client not responding'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      liveCategoryHint.textContent = 'Alert: Action Required';
    } else if (['presentation review pending', 'rescheduled', 'payment pending'].includes(s)) {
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

  if (modalPptIndexStatus) {
    modalPptIndexStatus.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        formPptIndexStatus.action = btn.dataset.action || '';
        document.getElementById('modal_ppt_code_text').textContent = btn.dataset.code || '--';
        document.getElementById('modal_ppt_client_text').textContent = btn.dataset.client || '--';
        inputStatus.value = btn.dataset.status || '';
        textareaNotes.value = btn.dataset.notes || '';
        renderLiveStatus(inputStatus.value);
        updateNotesCounter();
      }
    });

    modalPptIndexStatus.addEventListener('shown.bs.modal', function() {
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

  if (formPptIndexStatus) {
    formPptIndexStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        btnSubmit.click();
      }
    });

    formPptIndexStatus.addEventListener('submit', function() {
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
    });
  }
});
</script>
@endsection
