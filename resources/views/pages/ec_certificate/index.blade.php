@extends('layouts.app')
@section('title', 'Environmental Clearance Certificates')
@section('main_content')

<style>
/* ==========================================================================
   EC CERTIFICATES REGISTER — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --ec-surface: #FFFFFF;
    --ec-surface-subtle: #F8FAFC;
    --ec-border: #E2E8F0;
    --ec-border-subtle: #F1F5F9;
    --ec-text-primary: #0F172A;
    --ec-text-secondary: #475569;
    --ec-text-muted: #64748B;
    --ec-table-header-bg: #F8FAFC;
    --ec-row-hover: rgba(37, 99, 235, 0.03);
    --ec-primary: #0F1E4D;
    --ec-primary-hover: #1E3A8A;
    --ec-accent-blue: #2563EB;
    --ec-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --ec-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
}

body[data-theme-version="dark"] {
    --ec-surface: #121826;
    --ec-surface-subtle: #1A2234;
    --ec-border: #232F48;
    --ec-border-subtle: #1E293B;
    --ec-text-primary: #F8FAFC;
    --ec-text-secondary: #CBD5E1;
    --ec-text-muted: #8391A9;
    --ec-table-header-bg: #151D2E;
    --ec-row-hover: rgba(59, 130, 246, 0.08);
    --ec-primary: #3B82F6;
    --ec-primary-hover: #60A5FA;
    --ec-accent-blue: #60A5FA;
    --ec-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --ec-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
}

.ec-directory-container {
    padding-bottom: 2.5rem;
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

/* ==========================================================================
   1. EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.ec-header-suite {
    background: var(--ec-surface);
    border: 1px solid var(--ec-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--ec-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.ec-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.ec-header-suite > :last-child {
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .ec-header-suite { padding: 1.1rem 1rem; }
    .ec-header-suite > :last-child,
    .ec-header-suite .btn-ec-primary { width: 100%; justify-content: center; }
    .ec-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.ec-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--ec-text-muted);
    margin-bottom: 0.35rem;
}

.ec-breadcrumb a {
    color: var(--ec-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.ec-breadcrumb a:hover {
    color: var(--ec-accent-blue);
}

.ec-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.ec-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.ec-brand-icon {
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

body[data-theme-version="dark"] .ec-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.ec-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--ec-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.ec-badge-version {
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

body[data-theme-version="dark"] .ec-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.ec-subtext {
    font-size: 0.875rem;
    color: var(--ec-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-ec-primary {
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

.btn-ec-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-ec-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-ec-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.ec-kpi-card {
    background: var(--ec-surface);
    border: 1px solid var(--ec-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--ec-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.ec-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--ec-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.ec-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.ec-kpi-icon {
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

.ec-kpi-info {
    flex: 1;
    min-width: 0;
}

.ec-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--ec-text-muted);
    margin-bottom: 0.25rem;
}

.ec-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--ec-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.ec-kpi-sub {
    font-size: 0.75rem;
    color: var(--ec-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.ec-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .ec-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.ec-kpi-active {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .ec-kpi-active {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

.ec-kpi-pdf {
    --kpi-accent-gradient: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.1);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .ec-kpi-pdf {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

.ec-kpi-sync {
    --kpi-accent-gradient: linear-gradient(90deg, #7C3AED 0%, #A78BFA 100%);
    --kpi-bg: rgba(124, 58, 237, 0.1);
    --kpi-color: #7C3AED;
}
body[data-theme-version="dark"] .ec-kpi-sync {
    --kpi-bg: rgba(167, 139, 250, 0.15);
    --kpi-color: #C4B5FD;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.ec-directory-card {
    background: var(--ec-surface);
    border: 1px solid var(--ec-border);
    border-radius: 16px;
    box-shadow: var(--ec-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.ec-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--ec-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--ec-surface-subtle);
}

.ec-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--ec-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.ec-quick-tabs {
    display: inline-flex;
    background: var(--ec-surface);
    border: 1px solid var(--ec-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.ec-tab-pill {
    background: transparent;
    border: none;
    color: var(--ec-text-secondary);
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

.ec-tab-pill:hover {
    color: var(--ec-text-primary);
    background: var(--ec-surface-subtle);
}

.ec-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .ec-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.ec-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.ec-tab-pill.active .ec-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .ec-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .ec-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .ec-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.ec-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--ec-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--ec-surface);
}

.ec-toolbar > * {
    min-width: 0;
}

.ec-search-wrap {
    position: relative;
    flex: 2 1 240px;
    min-width: 210px;
}

.ec-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--ec-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.ec-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--ec-border);
    background: var(--ec-surface-subtle);
    color: var(--ec-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.ec-search-input:focus {
    outline: none;
    background: var(--ec-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.ec-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--ec-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.ec-search-clear:hover {
    color: var(--ec-text-primary);
}

.ec-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--ec-border);
    background: var(--ec-surface-subtle);
    color: var(--ec-text-primary);
    cursor: pointer;
    min-width: 125px;
    max-width: 190px;
    flex: 1 1 130px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.ec-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-ec-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--ec-border);
    background: var(--ec-surface-subtle);
    color: var(--ec-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-ec-reset:hover {
    background: var(--ec-border);
    color: var(--ec-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.ec-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#ecTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#ecTable thead th {
    background: var(--ec-table-header-bg) !important;
    color: var(--ec-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--ec-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#ecTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--ec-border-subtle) !important;
    color: var(--ec-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#ecTable thead th:first-child,
#ecTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#ecTable thead th:last-child,
#ecTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#ecTable th:nth-child(3),
#ecTable td:nth-child(3) {
    min-width: 205px;
}

#ecTable tbody tr {
    transition: all 0.15s ease;
}

#ecTable tbody tr:hover {
    background-color: var(--ec-row-hover) !important;
}

#ecTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#ecTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

/* Reference & Chips */
.ec-ref-link {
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

.ec-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .ec-ref-link {
    color: #60A5FA !important;
}

.ec-comm-chip {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--ec-surface-subtle);
    border: 1px solid var(--ec-border);
    color: var(--ec-text-secondary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.ec-pdf-chip {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

body[data-theme-version="dark"] .ec-pdf-chip {
    background: rgba(16, 185, 129, 0.16);
    color: #6EE7B7;
    border-color: rgba(16, 185, 129, 0.32);
}

/* Client Identity Cell */
.ec-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.ec-avatar {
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

body[data-theme-version="dark"] .ec-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.ec-client-info {
    min-width: 0;
}

.ec-client-name {
    font-weight: 700;
    color: var(--ec-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.ec-client-meta {
    font-size: 0.75rem;
    color: var(--ec-text-muted);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.ec-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--ec-surface-subtle);
    border: 1px solid var(--ec-border);
    color: var(--ec-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Project & Location */
.ec-project-title {
    font-weight: 600;
    color: var(--ec-text-primary);
    font-size: 0.84375rem;
    line-height: 1.35;
}

.ec-domain-link {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.71875rem;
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

.ec-domain-link:hover {
    background: #2563EB;
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .ec-domain-link {
    background: rgba(96, 165, 250, 0.12);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.ec-district-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.72rem;
    font-weight: 600;
    padding: 0.14rem 0.5rem;
    border-radius: 6px;
    background: var(--ec-surface-subtle);
    border: 1px solid var(--ec-border);
    color: var(--ec-text-secondary);
    white-space: nowrap;
}

.ec-parivesh-pill {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.24rem 0.55rem;
    border-radius: 6px;
    background: rgba(37, 99, 235, 0.08);
    color: #1D4ED8;
    border: 1px solid rgba(37, 99, 235, 0.2);
    display: inline-block;
    white-space: nowrap;
}

body[data-theme-version="dark"] .ec-parivesh-pill {
    background: rgba(59, 130, 246, 0.15);
    color: #93C5FD;
    border-color: rgba(59, 130, 246, 0.3);
}

/* Status Badges with Pulse Halos */
.ec-status-badge {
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

.ec-status-badge:hover {
    filter: brightness(0.96);
    transform: translateY(-1px);
}

.ec-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes ec-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes ec-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes ec-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.ec-status-active {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.ec-status-active .ec-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: ec-pulse-green 2s infinite;
}

.ec-status-progress {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.ec-status-progress .ec-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: ec-pulse-blue 2s infinite;
}

.ec-status-danger {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.26);
}
.ec-status-danger .ec-status-dot {
    background: #EF4444;
}

.ec-status-surrendered {
    background: rgba(124, 58, 237, 0.1);
    color: #7C3AED;
    border: 1px solid rgba(124, 58, 237, 0.25);
}
.ec-status-surrendered .ec-status-dot {
    background: #8B5CF6;
}

.ec-status-warn {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.ec-status-warn .ec-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: ec-pulse-amber 2s infinite;
}

body[data-theme-version="dark"] .ec-status-active { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .ec-status-progress { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .ec-status-danger { background: rgba(239, 68, 68, 0.16); color: #F87171; }
body[data-theme-version="dark"] .ec-status-surrendered { background: rgba(139, 92, 246, 0.16); color: #C4B5FD; }
body[data-theme-version="dark"] .ec-status-warn { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }

.ec-status-notes {
    color: var(--ec-text-muted);
    font-size: 0.72rem;
    max-width: 145px;
    margin-top: 0.25rem;
}

/* Action Buttons Dock */
.ec-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-ec-dock {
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

.btn-ec-dock:hover {
    transform: translateY(-2px);
}

.btn-dock-view-cert {
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB !important;
    border-color: rgba(37, 99, 235, 0.22);
}
.btn-dock-view-cert:hover {
    background: #2563EB;
    color: #FFFFFF !important;
    border-color: #2563EB;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
}
body[data-theme-version="dark"] .btn-dock-view-cert {
    background: rgba(59, 130, 246, 0.15);
    color: #93C5FD !important;
    border-color: rgba(59, 130, 246, 0.32);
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

.btn-dock-pdf {
    background: rgba(16, 185, 129, 0.09);
    color: #059669 !important;
    border-color: rgba(16, 185, 129, 0.25);
}
.btn-dock-pdf:hover {
    background: #059669;
    color: #FFFFFF !important;
    border-color: #059669;
    box-shadow: 0 4px 10px rgba(5, 150, 105, 0.3);
}
body[data-theme-version="dark"] .btn-dock-pdf {
    background: rgba(16, 185, 129, 0.16);
    color: #6EE7B7 !important;
    border-color: rgba(16, 185, 129, 0.35);
}

.btn-dock-folders {
    background: rgba(124, 58, 237, 0.08);
    color: #7C3AED !important;
    border-color: rgba(124, 58, 237, 0.25);
}
.btn-dock-folders:hover {
    background: #7C3AED;
    color: #FFFFFF !important;
    border-color: #7C3AED;
    box-shadow: 0 4px 10px rgba(124, 58, 237, 0.3);
}
body[data-theme-version="dark"] .btn-dock-folders {
    background: rgba(139, 92, 246, 0.16);
    color: #C4B5FD !important;
    border-color: rgba(139, 92, 246, 0.35);
}

/* ==========================================================================
   5. CUSTOM DATATABLES FOOTER DOCK & PAGINATION
   ========================================================================== */
.ec-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--ec-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--ec-surface-subtle);
}

.ec-dt-info {
    font-size: 0.8125rem;
    color: var(--ec-text-muted);
    font-weight: 500;
}

.ec-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.ec-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--ec-border);
    background: var(--ec-surface);
    color: var(--ec-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.ec-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--ec-surface-subtle);
    color: var(--ec-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.ec-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .ec-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.ec-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .ec-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
body[data-theme-version="dark"] .content-body .card {
    background-color: var(--ec-surface) !important;
    border-color: var(--ec-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--ec-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--ec-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--ec-text-secondary) !important;
}
</style>

<div class="content-body default-height">
@if(auth()->user()?->hasRole('Super Admin'))
<!-- <div class="d-flex justify-content-end align-items-center gap-3 mx-4 my-2"><strong>Active applications</strong>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('trash.index',['module'=>'ec_certificate']) }}">Trash</a></div> -->
@endif

  <div class="container-fluid ec-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="ec-header-suite">
      <div>
        <div class="ec-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="ec-breadcrumb-divider">/</span>
          <a href="{{ route('eviron.index') }}">Environment Clearance</a>
          <span class="ec-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">EC Certificates</span>
        </div>
        <div class="ec-title-group">
          <div class="ec-brand-icon">
            <i class="fa fa-certificate"></i>
          </div>
          <div>
            <h1 class="ec-heading">
              Environmental Clearance Certificates Register
              <span class="ec-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="ec-subtext">Record of statutory EC grants, validity periods, Parivesh proposal links, and attached digital certificates.</p>
          </div>
        </div>
      </div>
      <div>
        @can('ec_certificate.create')
        <a href="{{ route('ec-certificate.step', ['step' => 1, 'new' => 1]) }}" class="btn-ec-primary">
          <i class="fa fa-plus"></i>
          <span>Issue EC Certificate</span>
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
    <div class="row mb-4 ec-kpi-grid">
      <div class="col-xl-3 col-md-6">
        <div class="ec-kpi-card dossier-kpi-card ec-kpi-total">
          <div class="ec-kpi-icon">
            <i class="fa fa-folder-check"></i>
          </div>
          <div class="ec-kpi-info">
            <div class="ec-kpi-label">Approved Projects</div>
            <h3 class="ec-kpi-value">{{ $kpis['approved'] ?? 0 }}</h3>
            <div class="ec-kpi-sub">
              <i class="fa fa-check text-primary" style="font-size:0.7rem;"></i>
              <span>Ready for Certificate</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="ec-kpi-card dossier-kpi-card ec-kpi-active">
          <div class="ec-kpi-icon">
            <i class="fa fa-award"></i>
          </div>
          <div class="ec-kpi-info">
            <div class="ec-kpi-label">Certificates Issued</div>
            <h3 class="ec-kpi-value">{{ $kpis['issued'] ?? 0 }}</h3>
            <div class="ec-kpi-sub">
              <i class="fa fa-certificate text-success" style="font-size:0.7rem;"></i>
              <span>Active SEIAA Grants</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="ec-kpi-card dossier-kpi-card ec-kpi-pdf">
          <div class="ec-kpi-icon">
            <i class="fa fa-file-pdf"></i>
          </div>
          <div class="ec-kpi-info">
            <div class="ec-kpi-label">Ready to Download</div>
            <h3 class="ec-kpi-value">{{ $kpis['ready_download'] ?? 0 }}</h3>
            <div class="ec-kpi-sub">
              <i class="fa fa-download text-warning" style="font-size:0.7rem;"></i>
              <span>Signed PDFs Attached</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="ec-kpi-card dossier-kpi-card ec-kpi-sync">
          <div class="ec-kpi-icon">
            <i class="fa fa-network-wired"></i>
          </div>
          <div class="ec-kpi-info">
            <div class="ec-kpi-label">Parivesh Synced</div>
            <h3 class="ec-kpi-value">{{ $kpis['communicated'] ?? 0 }}</h3>
            <div class="ec-kpi-sub">
              <i class="fa fa-link text-primary" style="font-size:0.7rem;"></i>
              <span>Proposal Linked</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="ec-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="ec-directory-header">
        <h3 class="ec-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          Registered EC Certificates Directory
        </h3>

        <div class="ec-quick-tabs">
          <button type="button" class="ec-tab-pill {{ !request('status') ? 'active' : '' }}" data-filter="all">
            All <span class="ec-tab-count">{{ $kpis['total_certs'] ?? $certificates->count() }}</span>
          </button>
          <button type="button" class="ec-tab-pill {{ request('status') === 'active' ? 'active' : '' }}" data-filter="active">
            Active Grants <span class="ec-tab-count">{{ $kpis['issued'] ?? 0 }}</span>
          </button>
          <button type="button" class="ec-tab-pill" data-filter="pdf">
            PDF Attached <span class="ec-tab-count">{{ $kpis['ready_download'] ?? 0 }}</span>
          </button>
          <button type="button" class="ec-tab-pill" data-filter="flagged">
            Flagged / Expired <span class="ec-tab-count">{{ $kpis['expired_count'] ?? 0 }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="ec-toolbar">
        <div class="ec-search-wrap">
          <i class="fa fa-search ec-search-icon"></i>
          <input type="text" id="ec_table_search" class="ec-search-input"
                 value="{{ request('search') }}"
                 placeholder="Search EC ref no, applicant, Parivesh no, project, MIMAS...">
          <button type="button" id="ec_search_clear" class="ec-search-clear" title="Clear Search"
                  style="{{ request('search') ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_district" class="ec-filter-select" aria-label="Filter by District">
          <option value="">All Districts</option>
          @if(isset($districts))
            @foreach($districts as $dist)
              <option value="{{ $dist->name }}">{{ $dist->name }}</option>
            @endforeach
          @endif
        </select>

        <select id="filter_comm_type" class="ec-filter-select" aria-label="Filter by Communication Type">
          <option value="">All Types</option>
          <option value="Grant">Grant</option>
          <option value="Amendment">Amendment</option>
          <option value="Transfer">Transfer</option>
          <option value="Extension">Extension</option>
          <option value="Renewal">Renewal</option>
        </select>

        <select id="filter_status" class="ec-filter-select" aria-label="Filter by Status">
          <option value="">All Statuses</option>
          <option value="Active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
          <option value="Expired">Expired</option>
          <option value="Surrendered">Surrendered</option>
          <option value="Revoked">Revoked</option>
          <option value="Dispatch Pending">Dispatch Pending</option>
          <option value="Client Collected">Client Collected</option>
          <option value="Call Not Picked">Call Not Picked</option>
        </select>

        <button type="button" id="btn_reset_filters" class="btn-ec-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="ec_page_length" class="ec-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="ec-table-wrap">
        <table id="ecTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>EC Reference No.</th>
              <th>Applicant / Proponent</th>
              <th>Project &amp; Location</th>
              <th>Parivesh Reference</th>
              <th style="white-space: nowrap;">Issue Date</th>
              <th>Validity &amp; Expiry</th>
              <th>Status</th>
              <th class="text-end" style="min-width: 150px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($certificates as $cert)
            @php
              $applicantDisplay = $cert->applicant_name ?: ($cert->customer?->company_name ?: ($cert->customer?->customer_name ?: 'Applicant'));
              $initials = strtoupper(substr($applicantDisplay, 0, 2));
              $contactPhone = $cert->customer?->mobile_num ?: $cert->environmentProject?->contact_phone;
              $districtName = $cert->environmentProject?->district?->name;
              $st = strtolower(trim($cert->status));
              $statusBadgeClass = match(true) {
                in_array($st, ['active', 'client collected', 'approved']) => 'ec-status-active',
                in_array($st, ['renewal under process', 'dispatch pending']) => 'ec-status-progress',
                in_array($st, ['call not picked', 'revoked', 'expired']) => 'ec-status-danger',
                in_array($st, ['surrendered']) => 'ec-status-surrendered',
                default => 'ec-status-warn',
              };
              $hasPdfFile = $cert->certificate_file && file_exists(public_path($cert->certificate_file));
            @endphp
            <tr id="ec_row_{{ $cert->id }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('ec-certificate.show', $cert->id) }}" class="ec-ref-link" title="View Certificate Details">
                    <i class="fa fa-certificate text-primary" style="font-size:0.8rem;"></i>
                    <span>{{ $cert->ec_ref_no }}</span>
                  </a>
                </div>
                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                  @if($cert->communication_type)
                    <span class="ec-comm-chip">{{ $cert->communication_type }}</span>
                  @endif
                  @if($cert->certificate_file)
                    <span class="ec-pdf-chip"><i class="fa fa-file-pdf me-1"></i>PDF Ready</span>
                  @endif
                </div>
              </td>
              <td>
                <div class="ec-client-group">
                  <div class="ec-avatar">{{ $initials }}</div>
                  <div class="ec-client-info">
                    <div class="ec-client-name" title="{{ $applicantDisplay }}">{{ $applicantDisplay }}</div>
                    <div class="ec-client-meta">
                      @if($contactPhone)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $contactPhone }}</span>
                      @endif
                      @if($cert->customer?->mimas_no)
                        <span class="ec-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-fingerprint text-primary me-1"></i>{{ $cert->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div class="ec-project-title" title="{{ $cert->environmentProject?->project_name ?: 'EC Project' }}">
                  {{ Str::limit($cert->environmentProject?->project_name ?: 'EC Project', 34) }}
                </div>
                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                  @if($cert->environment_project_id && $cert->environmentProject)
                    <a href="{{ route('eviron.show', $cert->environment_project_id) }}" class="ec-domain-link" title="Open Environment Project {{ $cert->environmentProject->project_code }}">
                      <i class="fa fa-leaf me-1"></i>{{ $cert->environmentProject->project_code }}
                    </a>
                  @endif
                  @if($districtName)
                    <span class="ec-district-pill">
                      <i class="fa fa-location-dot text-danger" style="font-size:0.7rem;"></i>{{ $districtName }}
                    </span>
                  @endif
                </div>
              </td>
              <td>
                <span class="ec-parivesh-pill">
                  {{ $cert->parivesh_app_no ?: '—' }}
                </span>
              </td>
              <td class="text-nowrap small" style="color: var(--ec-text-secondary);">
                <i class="fa fa-calendar-alt me-1 text-muted"></i>{{ $cert->issue_date ? $cert->issue_date->format('d M Y') : '—' }}
              </td>
              <td>
                <div class="small fw-semibold" style="color: var(--ec-text-primary);">{{ $cert->validity_years ?? 5 }} Years</div>
                <div class="small" style="color: var(--ec-text-muted); font-size:0.75rem;">
                  Exp: {{ $cert->expiry_date ? $cert->expiry_date->format('d M Y') : '—' }}
                </div>
              </td>
              <td>
                <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-start btn-update-status"
                        data-bs-toggle="modal"
                        data-bs-target="#modalCertIndexUpdateStatus"
                        data-action="{{ route('ec-certificate.status', $cert->id) }}"
                        data-code="{{ $cert->ec_ref_no }}"
                        data-client="{{ $applicantDisplay }}"
                        data-status="{{ $cert->status }}"
                        data-notes="{{ $cert->status_notes ?? '' }}"
                        title="Click to update status">
                  <span class="ec-status-badge {{ $statusBadgeClass }}">
                    <span class="ec-status-dot"></span>
                    <span>{{ ucwords(str_replace('_', ' ', $cert->status)) }}</span>
                    <i class="fa fa-pen opacity-50" style="font-size:0.65rem;"></i>
                  </span>
                </button>
                @if($cert->status_notes)
                  <div class="ec-status-notes text-truncate" title="{{ $cert->status_notes }}">
                    <i class="fa fa-comment-dots text-warning me-1"></i>{{ $cert->status_notes }}
                  </div>
                @endif
              </td>
              <td class="text-end" style="min-width: 150px; white-space: nowrap;">
                <div class="ec-action-dock">
                  @if($cert->isDraft() && !\App\Http\Middleware\DraftAccess::canResume('ec_certificate'))
                    <a href="{{ route('ec-certificate.show', $cert->id) }}" class="btn-ec-dock btn-dock-view-cert" title="View draft" aria-label="View draft"><i class="fa fa-eye"></i></a>
                  @elseif($cert->isDraft())
                  <a href="{{ route('ec-certificate.step', ['step' => $cert->current_step ?: 1, 'resume' => $cert->id]) }}"
                     class="btn btn-sm btn-outline-primary px-3"
                     title="Resume this draft certificate" aria-label="Resume draft {{ $cert->ec_ref_no }}">
                    <i class="fa fa-play me-1"></i> Resume
                  </a>
                  @else
                  <a href="{{ route('ec-certificate.show', $cert->id) }}"
                     class="btn-ec-dock btn-dock-view-cert"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="View Certificate Details"
                     aria-label="View Certificate Details">
                    <i class="fa fa-eye"></i>
                  </a>

                  <button type="button"
                          class="btn-ec-dock btn-dock-status btn-update-status"
                          data-bs-toggle="modal"
                          data-bs-target="#modalCertIndexUpdateStatus"
                          data-action="{{ route('ec-certificate.status', $cert->id) }}"
                          data-code="{{ $cert->ec_ref_no }}"
                          data-client="{{ $applicantDisplay }}"
                          data-status="{{ $cert->status }}"
                          data-notes="{{ $cert->status_notes ?? '' }}"
                          title="Change Status"
                          aria-label="Change Status">
                    <i class="fa fa-pen"></i>
                  </button>

                  @if($hasPdfFile)
                    <a href="{{ asset($cert->certificate_file) }}"
                       target="_blank"
                       class="btn-ec-dock btn-dock-pdf"
                       data-bs-toggle="tooltip"
                       data-bs-placement="top"
                       title="Download Official PDF"
                       aria-label="Download Official PDF">
                      <i class="fa fa-download"></i>
                    </a>
                  @endif

                  @if($cert->environment_project_id)
                    <a href="{{ route('eviron.show', $cert->environment_project_id) }}"
                       class="btn-ec-dock btn-dock-folders"
                       data-bs-toggle="tooltip"
                       data-bs-placement="top"
                       title="Open Project Folders"
                       aria-label="Open Project Folders">
                      <i class="fa fa-folder-open"></i>
                    </a>
                  @endif

                  @php
                    $certDgps = $cert->dgpsSurvey ?: $cert->environmentProject?->dgpsSurvey;
                  @endphp
                  @if($certDgps)
                    <a href="{{ route('dgps-survey.show', $certDgps->id) }}"
                       class="btn-ec-dock"
                       style="background: rgba(14, 165, 233, 0.12); color: #0284c7; border: 1px solid rgba(14, 165, 233, 0.3);"
                       data-bs-toggle="tooltip"
                       data-bs-placement="top"
                       title="View DGPS Survey ({{ $certDgps->survey_no }})"
                       aria-label="View DGPS Survey">
                      <i class="fa fa-map-marker-alt"></i>
                    </a>
                  @elseif(auth()->user()->can('ec_certificate.edit') || \App\Services\ApplicationEditAccess::workflowButton('ec_certificate', $cert))
                    <button type="button"
                       class="btn-ec-dock btn-trigger-move-dgps-from-ec"
                       data-action="{{ route('ec-certificate.moveToDgps', $cert->id) }}"
                       data-ref="{{ $cert->ec_ref_no }}"
                       style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3);"
                       data-bs-toggle="tooltip"
                       data-bs-placement="top"
                       title="Move to DGPS Survey"
                       aria-label="Move to DGPS Survey">
                      <i class="fa fa-satellite-dish"></i>
                    </button>
                  @endif
                  @endif
                </div>
                @include('pages.corrections.button', ['module'=>'ec_certificate', 'record'=>$cert])
                @if(auth()->user()?->hasRole('Super Admin'))
                <a class="btn btn-sm btn-outline-danger" href="{{ route('trash.preview',['ec_certificate',$cert->id,'trash']) }}" onclick="event.stopPropagation()">Delete</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="ec_dt_footer_container"></div>
    </div>

  </div>
</div>

{{-- Dynamic Shared Index Update Status Modal --}}
<style>
  #modalCertIndexUpdateStatus .modal-content {
    background: var(--ec-surface);
    color: var(--ec-text-primary);
    border-radius: 16px;
    border: 1px solid var(--ec-border);
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalCertIndexUpdateStatus .modal-header {
    background: var(--ec-surface);
    border-bottom: 1px solid var(--ec-border);
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalCertIndexUpdateStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #10B981 50%, #059669 100%);
  }
  #modalCertIndexUpdateStatus .status-icon-wrapper {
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
  #modalCertIndexUpdateStatus .preset-status-btn {
    font-size: 0.76rem;
    font-weight: 500;
    padding: 0.32rem 0.65rem;
    border-radius: 8px;
    transition: all 0.15s ease-in-out;
    border: 1px solid var(--ec-border);
    background: var(--ec-surface);
    color: var(--ec-text-secondary);
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
  }
  #modalCertIndexUpdateStatus .preset-status-btn:hover {
    background: var(--ec-surface-subtle);
    border-color: #94a3b8;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalCertIndexUpdateStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalCertIndexUpdateStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalCertIndexUpdateStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed var(--ec-border);
    background: var(--ec-surface-subtle);
    color: var(--ec-text-secondary);
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalCertIndexUpdateStatus .quick-note-chip:hover {
    background: var(--ec-border);
    color: var(--ec-text-primary);
  }
  #modalCertIndexUpdateStatus .form-control:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  #modalCertIndexUpdateStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalCertIndexUpdateStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }

  @media screen {
    :is(.ec-directory-container, #modalCertIndexUpdateStatus, .gtms-gate-swal-compact) {
      --ec-inset: clamp(.85rem, 2vw, 1.35rem);
      --ec-gap: clamp(.65rem, 1.5vw, 1.1rem);
      --ec-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
      --ec-mint: #def5ee;
      --ec-mint-ink: #0f6656;
      --ec-lavender: #eae5ff;
      --ec-lavender-ink: #4930a3;
      --ec-focus: #7862cd;
      --ec-row-hover: rgb(167 139 250 / .12);
    }
    body[data-theme-version="dark"] :is(.ec-directory-container, #modalCertIndexUpdateStatus, .gtms-gate-swal-compact) {
      --ec-mint: #20443c;
      --ec-mint-ink: #99f6e4;
      --ec-lavender: #392d55;
      --ec-lavender-ink: #ddd6fe;
      --ec-focus: #b7a6ff;
    }
    .ec-directory-container { padding-inline: var(--ec-inset); }
    .ec-directory-container :is(.ec-header-suite, .ec-directory-header) { background: var(--ec-wash), var(--ec-surface); }
    .ec-directory-container :is(.ec-header-suite, .ec-directory-header, .ec-toolbar, .ec-dt-footer) { padding: var(--ec-inset); gap: var(--ec-gap); }
    .ec-directory-container .ec-header-suite .ec-brand-icon {
      background: var(--ec-lavender);
      color: var(--ec-lavender-ink);
      box-shadow: var(--ec-shadow-card);
    }
    .ec-directory-container :is(.ec-quick-tabs, .ec-dt-paginate) { flex-wrap: wrap; }
    .ec-directory-container .ec-kpi-grid { --bs-gutter-x: var(--ec-gap); --bs-gutter-y: var(--ec-gap); }
    .ec-directory-container .ec-kpi-card {
      padding: var(--ec-inset);
      background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--ec-surface);
    }
    .ec-directory-container .ec-kpi-grid > :nth-child(even) .ec-kpi-card {
      background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--ec-surface);
    }
    .ec-directory-container .ec-kpi-card:hover { border-color: var(--ec-focus); }
    .ec-directory-container .ec-header-suite .btn-ec-primary,
    #modalCertIndexUpdateStatus .btn-save-status { min-height: 42px; background: linear-gradient(125deg, #17366b, #4930a3); }
    .ec-directory-container .ec-toolbar { background: var(--ec-surface-subtle); }
    .ec-directory-container :is(.ec-search-input, .ec-filter-select, .btn-ec-reset) {
      min-height: 40px;
      background-color: var(--ec-surface);
    }
    .ec-directory-container .btn-ec-reset:hover { background: var(--ec-mint); color: var(--ec-mint-ink); }
    .ec-directory-container :is(.ec-quick-tabs .ec-tab-pill.active, .ec-dt-paginate .paginate_button.current),
    #modalCertIndexUpdateStatus .preset-status-btn.active-preset {
      background: var(--ec-lavender) !important;
      color: var(--ec-lavender-ink) !important;
      border-color: var(--ec-focus) !important;
      box-shadow: none !important;
    }
    .ec-directory-container .ec-tab-pill.active .ec-tab-count { background: var(--ec-surface); color: var(--ec-lavender-ink); }
    .ec-directory-container #ecTable thead th { background: var(--ec-lavender) !important; color: var(--ec-lavender-ink) !important; }
    .ec-directory-container #ecTable :is(th, td) { padding-block: .75rem !important; }
    .ec-directory-container #ecTable tbody tr:hover td:first-child { box-shadow: inset 3px 0 0 var(--ec-focus); }
    .ec-directory-container .ec-action-dock { gap: .35rem; }
    :is(.ec-directory-container, #modalCertIndexUpdateStatus, .gtms-gate-swal-compact) :is(a, button, input, select, textarea):focus-visible {
      outline: 2px solid var(--ec-focus);
      outline-offset: 2px;
    }
    #modalCertIndexUpdateStatus :is(.modal-header, .modal-footer) {
      background: var(--ec-wash), var(--ec-surface) !important;
      border-color: var(--ec-border) !important;
      padding: var(--ec-inset) !important;
      gap: var(--ec-gap);
    }
    #modalCertIndexUpdateStatus .modal-header::before { background: linear-gradient(90deg, #2dd4bf, #a78bfa); }
    #modalCertIndexUpdateStatus .modal-body { padding: var(--ec-inset) !important; }
    #modalCertIndexUpdateStatus .modal-title { color: var(--ec-text-primary) !important; }
    #modalCertIndexUpdateStatus .status-icon-wrapper { background: var(--ec-mint); color: var(--ec-mint-ink); }
    #modalCertIndexUpdateStatus .preset-status-btn.active-preset i { color: var(--ec-lavender-ink) !important; }
    #modalCertIndexUpdateStatus .modal-footer > *, #modalCertIndexUpdateStatus .modal-header .btn-close { margin: 0; }
    #modalCertIndexUpdateStatus .modal-header .btn-close { flex-shrink: 0; }
    #modalCertIndexUpdateStatus .input-group > * { min-height: 40px; }
    #modalCertIndexUpdateStatus .form-control { background: var(--ec-surface-subtle); color: var(--ec-text-primary); }
    body[data-theme-version="dark"] #modalCertIndexUpdateStatus .btn-close { filter: invert(1); }
    body .swal2-popup.gtms-gate-swal-compact {
      background: var(--ec-wash), var(--ec-surface) !important;
      color: var(--ec-text-primary) !important;
    }
    @media (max-width: 575.98px) {
      .ec-directory-container .ec-toolbar .ec-search-wrap { flex-basis: 100%; min-width: 0; }
      .ec-directory-container .ec-toolbar .ec-filter-select { max-width: none; }
    }
  }

  @media screen and (prefers-reduced-motion: no-preference) {
    #modalCertIndexUpdateStatus .modal-header .btn-close,
    :is(.ec-directory-container, #modalCertIndexUpdateStatus, .gtms-gate-swal-compact) :is(button, .btn, .btn-ec-dock, .btn-ec-primary):not(.ec-search-clear, .btn-close) {
      position: relative;
    }
    .ec-directory-container .ec-kpi-card::after,
    :is(.ec-directory-container, #modalCertIndexUpdateStatus, .gtms-gate-swal-compact) :is(button, .btn, .btn-ec-dock, .btn-ec-primary):not(:disabled, .disabled, [aria-disabled="true"])::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: inherit;
      pointer-events: none;
      background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
      opacity: .4;
    }
    .ec-directory-container .ec-kpi-card:hover::after,
    :is(.ec-directory-container, #modalCertIndexUpdateStatus, .gtms-gate-swal-compact) :is(button, .btn, .btn-ec-dock, .btn-ec-primary):is(:hover, :focus-visible)::before {
      background-position: var(--hover-light-end);
      animation: hover-light-enter var(--hover-light-motion);
    }
  }
</style>

<div class="modal fade" id="modalCertIndexUpdateStatus" tabindex="-1" aria-labelledby="modalCertIndexUpdateStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formCertIndexUpdateStatus" action="">
        @csrf

        {{-- Modal Header --}}
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-stamp"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalCertIndexUpdateStatusLabel" style="color: var(--ec-text-primary); font-size:1.15rem;">
                Update EC Certificate Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background: var(--ec-surface-subtle); color: var(--ec-text-primary); border:1px solid var(--ec-border); font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i><span id="modal_cert_code_text">--</span>
                </span>
                <span class="small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem; color: var(--ec-text-secondary);" id="modal_cert_client_text">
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
          <div class="p-3 mb-3 rounded-3 border" style="background: var(--ec-surface-subtle); border-color: var(--ec-border) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-uppercase fw-bold text-muted" style="font-size:0.68rem; letter-spacing:0.05em;">
                <i class="fa fa-eye me-1 text-primary"></i>Live Badge Preview
              </span>
              <span class="text-muted" style="font-size:0.7rem;">Real-time table appearance</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span id="cert_live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                Active
              </span>
              <span class="small ms-auto" id="cert_live_status_category_hint" style="font-size:0.72rem; color: var(--ec-text-secondary);">Milestone: Active</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="cert_index_status_input" class="form-label fw-bold small mb-0" style="color: var(--ec-text-primary);">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text border-end-0 text-muted" style="background: var(--ec-surface-subtle); border-color: var(--ec-border);">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="cert_index_status_input" class="form-control border-start-0 ps-1"
                     list="cert_index_status_suggestions" placeholder="e.g. active, expired, dispatch pending..."
                     required autocomplete="off" style="border-color: var(--ec-border); font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 text-muted" type="button" id="cert_btn_clear_status" title="Clear input" style="background: var(--ec-surface-subtle); border-color: var(--ec-border);">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="cert_index_status_suggestions">
              <option value="active">Active</option>
              <option value="expired">Expired</option>
              <option value="surrendered">Surrendered</option>
              <option value="revoked">Revoked</option>
              <option value="call not picked">Call Not Picked</option>
              <option value="dispatch pending">Dispatch Pending</option>
              <option value="client collected">Client Collected</option>
              <option value="renewal under process">Renewal Under Process</option>
              <option value="original copy pending">Original Copy Pending</option>
            </datalist>
          </div>

          {{-- Categorized Preset Pills --}}
          <div class="mb-3">
            <div class="mb-2">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-diagram-project me-1 text-primary"></i>Statutory Certificate Stages
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="cert_group_workflow_presets">
                <button type="button" class="preset-status-btn" data-value="active">
                  <i class="fa fa-circle-check text-success"></i>Active
                </button>
                <button type="button" class="preset-status-btn" data-value="expired">
                  <i class="fa fa-calendar-xmark text-danger"></i>Expired
                </button>
                <button type="button" class="preset-status-btn" data-value="surrendered">
                  <i class="fa fa-hand-holding-hand text-warning"></i>Surrendered
                </button>
                <button type="button" class="preset-status-btn" data-value="revoked">
                  <i class="fa fa-ban text-danger"></i>Revoked
                </button>
              </div>
            </div>

            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups &amp; Handover
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="cert_group_operational_presets">
                <button type="button" class="preset-status-btn" data-value="call not picked">
                  <i class="fa fa-phone-slash text-danger"></i>Call Not Picked
                </button>
                <button type="button" class="preset-status-btn" data-value="dispatch pending">
                  <i class="fa fa-truck-fast text-info"></i>Dispatch Pending
                </button>
                <button type="button" class="preset-status-btn" data-value="client collected">
                  <i class="fa fa-handshake text-success"></i>Client Collected
                </button>
                <button type="button" class="preset-status-btn" data-value="renewal under process">
                  <i class="fa fa-arrows-rotate text-primary"></i>Renewal in Process
                </button>
                <button type="button" class="preset-status-btn" data-value="original copy pending">
                  <i class="fa fa-file-lines text-warning"></i>Original Pending
                </button>
              </div>
            </div>
          </div>

          {{-- Follow-up Remarks & Call Log --}}
          <div class="mb-2">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="cert_index_status_notes" class="form-label fw-bold small mb-0" style="color: var(--ec-text-primary);">
                Status Remarks &amp; Handover Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="small" id="cert_notes_counter" style="font-size:0.72rem; color: var(--ec-text-muted);">0 / 1000</span>
            </div>
            <textarea name="status_notes" id="cert_index_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter courier dispatch tracking, client signature handover, follow-up call notes..."
                      style="border-color: var(--ec-border); font-size:0.86rem; line-height:1.5;"></textarea>

            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="small me-1" style="font-size:0.7rem; color: var(--ec-text-muted);"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Original hardcopy EC certificate dispatched via registered post.">+ Dispatched</button>
              <button type="button" class="quick-note-chip" data-text="Certificate physically handed over to authorized applicant representative.">+ Handed Over</button>
              <button type="button" class="quick-note-chip" data-text="Called client to collect original clearance order; line busy.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="EC validity renewal application initiated with SEIAA.">+ Renewal Initiated</button>
            </div>
          </div>

        </div>

        {{-- Modal Footer --}}
        <div class="modal-footer border-0 pt-0 pb-4 px-4 bg-transparent d-flex justify-content-between align-items-center">
          <div class="small" style="font-size:0.72rem; color: var(--ec-text-muted);">
            <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Ctrl</kbd> + <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Enter</kbd> to save
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" style="font-weight:500; font-size:0.85rem;">Cancel</button>
            <button type="submit" class="btn btn-save-status shadow-sm" id="cert_btn_submit_status">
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
  $canIssueEc = auth()->user()?->can('ec_certificate.create') ?? false;
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--ec-surface-subtle);border:1px solid var(--ec-border);"><i class="fa fa-certificate fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--ec-text-primary);">No EC Certificates Recorded Yet</h5><p class="small mb-3" style="color:var(--ec-text-muted);">Issue the first certificate using the step-by-step wizard.</p>';
  if ($canIssueEc) {
      $emptyTableHtml .= '<a href="' . e(route('ec-certificate.step', 1)) . '" class="btn-ec-primary"><i class="fa fa-plus"></i><span>Issue EC Certificate</span></a>';
  }
  $emptyTableHtml .= '</div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#ecTable')) {
    $('#ecTable').DataTable().destroy();
  }

  function initEcTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#ecTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var ecTable = $('#ecTable').DataTable({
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
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching EC certificate records found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ certificates',
      infoEmpty: 'Showing 0 to 0 of 0 certificates',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initEcTooltips();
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

    var html = '<div class="ec-dt-footer">';
    html += '<div class="ec-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--ec-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--ec-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> certificates';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 certificates';
    }
    html += '</div>';

    html += '<div class="ec-dt-paginate">';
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

    $('#ec_dt_footer_container').html(html);

    $('#ec_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  renderCustomFooter(ecTable);
  initEcTooltips();

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#ec_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#ec_search_clear').show();
    } else {
      $('#ec_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      ecTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#ec_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#ec_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('ec-certificate.index'));
      return;
    }
    ecTable.search('').draw('full-reset');
    $('#ec_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#ec_table_search').focus();
    }
  });

  // District Filter (Column 3: Project & Location)
  $('#filter_district').on('change', function() {
    var val = $(this).val();
    ecTable.column(3).search(val ? val : '', true, false).draw('full-reset');
  });

  // Communication Type Filter (Column 1: EC Reference No.)
  $('#filter_comm_type').on('change', function() {
    var val = $(this).val();
    ecTable.column(1).search(val ? val : '', true, false).draw('full-reset');
    syncTabState();
  });

  // Status Filter (Column 7: Status)
  $('#filter_status').on('change', function() {
    var val = $(this).val();
    ecTable.column(7).search(val ? val : '', true, false).draw('full-reset');
    syncTabState();
  });

  // Page Length Select
  $('#ec_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    ecTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.ec-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('ec-certificate.index'));
      return;
    }

    $('.ec-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'active') {
      $('#filter_status').val('Active');
      ecTable.column(7).search('Active', true, false).draw('full-reset');
    } else if (filter === 'pdf') {
      $('#filter_comm_type').val('');
      ecTable.column(1).search('PDF Ready', true, false).draw('full-reset');
    } else if (filter === 'flagged') {
      $('#filter_status').val('');
      ecTable.column(7).search('Expired|Revoked|Surrendered|Call Not Picked', true, false).draw('full-reset');
    } else {
      $('#filter_comm_type').val('');
      $('#filter_status').val('');
      ecTable.column(1).search('').column(7).search('').draw('full-reset');
    }
  });

  function syncTabState() {
    var commVal = $('#filter_comm_type').val();
    var statusVal = $('#filter_status').val();
    $('.ec-tab-pill').removeClass('active');

    if (!commVal && !statusVal) {
      $('.ec-tab-pill[data-filter="all"]').addClass('active');
    } else if (statusVal === 'Active' && !commVal) {
      $('.ec-tab-pill[data-filter="active"]').addClass('active');
    } else if (['Expired', 'Revoked', 'Surrendered'].includes(statusVal) && !commVal) {
      $('.ec-tab-pill[data-filter="flagged"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('ec-certificate.index'));
      return;
    }

    $('#ec_table_search').val('');
    $('#ec_search_clear').hide();
    $('#filter_district').val('');
    $('#filter_comm_type').val('');
    $('#filter_status').val('');
    $('#ec_page_length').val('10');

    $('.ec-tab-pill').removeClass('active');
    $('.ec-tab-pill[data-filter="all"]').addClass('active');

    ecTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});

// ==========================================================================
// 6. INDEX UPDATE STATUS MODAL INTERACTIONS
// ==========================================================================
document.addEventListener('DOMContentLoaded', function() {
  const modalCertIndexStatus = document.getElementById('modalCertIndexUpdateStatus');
  const formCertIndexStatus = document.getElementById('formCertIndexUpdateStatus');
  const inputStatus = document.getElementById('cert_index_status_input');
  const textareaNotes = document.getElementById('cert_index_status_notes');
  const liveBadge = document.getElementById('cert_live_status_badge');
  const liveCategoryHint = document.getElementById('cert_live_status_category_hint');
  const notesCounter = document.getElementById('cert_notes_counter');
  const btnClear = document.getElementById('cert_btn_clear_status');
  const btnSubmit = document.getElementById('cert_btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalCertIndexUpdateStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalCertIndexUpdateStatus .quick-note-chip');

  function renderLiveStatus(rawStatus) {
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Active';

    liveBadge.textContent = formatted;

    if (['active', 'client collected', 'approved'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      liveCategoryHint.textContent = 'Milestone: Active';
    } else if (['renewal under process', 'dispatch pending'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      liveCategoryHint.textContent = 'Milestone: In Progress';
    } else if (['expired', 'surrendered', 'revoked', 'call not picked'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      liveCategoryHint.textContent = 'Alert: Status Flagged';
    } else if (['original copy pending'].includes(s)) {
      liveBadge.style.background = '#fef3c7';
      liveBadge.style.color = '#92400e';
      liveBadge.style.border = '1px solid #fcd34d';
      liveCategoryHint.textContent = 'Action: Pending Step';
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

  if (modalCertIndexStatus) {
    modalCertIndexStatus.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        formCertIndexStatus.action = btn.dataset.action || '';
        document.getElementById('modal_cert_code_text').textContent = btn.dataset.code || '--';
        document.getElementById('modal_cert_client_text').textContent = btn.dataset.client || '--';
        inputStatus.value = btn.dataset.status || '';
        textareaNotes.value = btn.dataset.notes || '';
        renderLiveStatus(inputStatus.value);
        updateNotesCounter();
      }
    });

    modalCertIndexStatus.addEventListener('shown.bs.modal', function() {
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

  if (formCertIndexStatus) {
    formCertIndexStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        btnSubmit.click();
      }
    });

    formCertIndexStatus.addEventListener('submit', function() {
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
    });
  }

  // Move to DGPS Survey handler from table row
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-trigger-move-dgps-from-ec');
    if (!btn) return;
    e.preventDefault();

    const actionUrl = btn.getAttribute('data-action');
    const ecRef = btn.getAttribute('data-ref') || 'Certificate';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';

    const proceedWithMove = function() {
      const origHtml = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';

      fetch(actionUrl, {
        method: 'POST',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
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
                  (data.already_moved ? 'EC Certificate is already linked to <strong>DGPS Land Survey</strong>.' : 'EC Certificate concession successfully transitioned to <strong>DGPS Land Survey</strong> domain queue.') +
                '</div>' +
                '<div class="p-2 px-3 rounded mb-2" style="background:#f8fafc; border:1px solid #e2e8f0; font-size:0.8rem;">' +
                  '<div class="d-flex justify-content-between mb-1">' +
                    '<span class="text-muted">Universal Common ID:</span>' +
                    '<strong class="font-monospace text-primary">' + (data.common_id || '-') + '</strong>' +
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
                  '<i class="bi bi-info-circle me-1"></i> You will remain on this EC Certificate Register. Page will reload to update status.' +
                '</div>' +
              '</div>';

            Swal.fire({
              icon: 'success',
              title: data.already_moved ? 'Linked to DGPS Survey' : 'Moved to DGPS Land Survey',
              html: alertHtml,
              showCancelButton: true,
              confirmButtonText: '<i class="bi bi-check2 me-1"></i> Stay on Register',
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
                '<p>Promote Concession under EC Certificate <strong>' + ecRef + '</strong> to the <strong>DGPS Department</strong> for geodetic boundary demarcation.</p>' +
                '<ul class="text-muted ps-3 mb-0">' +
                  '<li>Auto-creates DGPS Survey Dossier with sequential tracking code</li>' +
                  '<li>Carries over Applicant entity, concession extent & location</li>' +
                  '<li>Clones issued EC Certificate document & coordinates</li>' +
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
@endsection
