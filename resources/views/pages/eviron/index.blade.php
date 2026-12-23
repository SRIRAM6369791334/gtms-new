@extends('layouts.app')
@section('title', 'Environment Clearance — Applications Directory')
@section('main_content')

<style>
/* ==========================================================================
   ENVIRONMENT CLEARANCE DIRECTORY — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --env-surface: #FFFFFF;
    --env-surface-subtle: #F8FAFC;
    --env-border: #E2E8F0;
    --env-border-subtle: #F1F5F9;
    --env-text-primary: #0F172A;
    --env-text-secondary: #475569;
    --env-text-muted: #64748B;
    --env-table-header-bg: #F8FAFC;
    --env-row-hover: rgba(37, 99, 235, 0.03);
    --env-primary: #0F1E4D;
    --env-primary-hover: #1E3A8A;
    --env-accent-blue: #2563EB;
    --env-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --env-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
}

body[data-theme-version="dark"] {
    --env-surface: #121826;
    --env-surface-subtle: #1A2234;
    --env-border: #232F48;
    --env-border-subtle: #1E293B;
    --env-text-primary: #F8FAFC;
    --env-text-secondary: #CBD5E1;
    --env-text-muted: #8391A9;
    --env-table-header-bg: #151D2E;
    --env-row-hover: rgba(59, 130, 246, 0.08);
    --env-primary: #3B82F6;
    --env-primary-hover: #60A5FA;
    --env-accent-blue: #60A5FA;
    --env-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --env-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
}

.env-directory-container {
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
.env-header-suite {
    background: var(--env-surface);
    border: 1px solid var(--env-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--env-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.env-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.env-header-suite > :last-child {
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .env-header-suite { padding: 1.1rem 1rem; }
    .env-header-suite > :last-child,
    .env-header-suite .btn-env-primary { width: 100%; justify-content: center; }
    .env-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.env-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--env-text-muted);
    margin-bottom: 0.35rem;
}

.env-breadcrumb a {
    color: var(--env-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.env-breadcrumb a:hover {
    color: var(--env-accent-blue);
}

.env-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.env-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.env-brand-icon {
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

body[data-theme-version="dark"] .env-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.env-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--env-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.env-badge-version {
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

body[data-theme-version="dark"] .env-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.env-subtext {
    font-size: 0.875rem;
    color: var(--env-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-env-primary {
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

.btn-env-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-env-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-env-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.env-kpi-card {
    background: var(--env-surface);
    border: 1px solid var(--env-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--env-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.env-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--env-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.env-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.env-kpi-icon {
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

.env-kpi-info {
    flex: 1;
    min-width: 0;
}

.env-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--env-text-muted);
    margin-bottom: 0.25rem;
}

.env-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--env-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.env-kpi-sub {
    font-size: 0.75rem;
    color: var(--env-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.env-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .env-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.env-kpi-scrutiny {
    --kpi-accent-gradient: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.1);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .env-kpi-scrutiny {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

.env-kpi-approved {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .env-kpi-approved {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

.env-kpi-ec {
    --kpi-accent-gradient: linear-gradient(90deg, #7C3AED 0%, #A78BFA 100%);
    --kpi-bg: rgba(124, 58, 237, 0.1);
    --kpi-color: #7C3AED;
}
body[data-theme-version="dark"] .env-kpi-ec {
    --kpi-bg: rgba(167, 139, 250, 0.15);
    --kpi-color: #C4B5FD;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.env-directory-card {
    background: var(--env-surface);
    border: 1px solid var(--env-border);
    border-radius: 16px;
    box-shadow: var(--env-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.env-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--env-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--env-surface-subtle);
}

.env-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--env-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.env-quick-tabs {
    display: inline-flex;
    background: var(--env-surface);
    border: 1px solid var(--env-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.env-tab-pill {
    background: transparent;
    border: none;
    color: var(--env-text-secondary);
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

.env-tab-pill:hover {
    color: var(--env-text-primary);
    background: var(--env-surface-subtle);
}

.env-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .env-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.env-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.env-tab-pill.active .env-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .env-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .env-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .env-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.env-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--env-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--env-surface);
}

.env-toolbar > * {
    min-width: 0;
}

.env-search-wrap {
    position: relative;
    flex: 2 1 240px;
    min-width: 210px;
}

.env-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--env-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.env-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--env-border);
    background: var(--env-surface-subtle);
    color: var(--env-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.env-search-input:focus {
    outline: none;
    background: var(--env-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.env-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--env-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.env-search-clear:hover {
    color: var(--env-text-primary);
}

.env-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--env-border);
    background: var(--env-surface-subtle);
    color: var(--env-text-primary);
    cursor: pointer;
    min-width: 125px;
    max-width: 190px;
    flex: 1 1 130px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.env-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-env-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--env-border);
    background: var(--env-surface-subtle);
    color: var(--env-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-env-reset:hover {
    background: var(--env-border);
    color: var(--env-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.env-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#envTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#envTable thead th {
    background: var(--env-table-header-bg) !important;
    color: var(--env-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--env-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#envTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--env-border-subtle) !important;
    color: var(--env-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#envTable thead th:first-child,
#envTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#envTable thead th:last-child,
#envTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#envTable th:nth-child(3),
#envTable td:nth-child(3) {
    min-width: 210px;
}

#envTable tbody tr {
    transition: all 0.15s ease;
}

#envTable tbody tr:hover {
    background-color: var(--env-row-hover) !important;
}

#envTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#envTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

/* Reference & Linked Domain Chips */
.env-ref-link {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    font-size: 0.875rem;
    font-weight: 700;
    color: #2563EB !important;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    transition: color 0.15s ease;
    white-space: nowrap;
}

.env-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .env-ref-link {
    color: #60A5FA !important;
}

.env-id-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--env-surface-subtle);
    border: 1px solid var(--env-border);
    color: var(--env-text-muted);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.env-domain-link {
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

.env-domain-link:hover {
    background: #2563EB;
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .env-domain-link {
    background: rgba(96, 165, 250, 0.12);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

/* Client Identity Cell */
.env-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.env-avatar {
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

body[data-theme-version="dark"] .env-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.env-client-info {
    min-width: 0;
}

.env-client-name {
    font-weight: 700;
    color: var(--env-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.env-client-meta {
    font-size: 0.75rem;
    color: var(--env-text-muted);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.env-alt-badge {
    font-size: 0.65rem;
    font-weight: 700;
    padding: 0.1rem 0.35rem;
    border-radius: 4px;
    background: rgba(99, 102, 241, 0.12);
    color: #4F46E5;
    border: 1px solid rgba(99, 102, 241, 0.2);
}

body[data-theme-version="dark"] .env-alt-badge {
    background: rgba(129, 140, 248, 0.15);
    color: #A5B4FC;
    border-color: rgba(129, 140, 248, 0.3);
}

.env-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--env-surface-subtle);
    border: 1px solid var(--env-border);
    color: var(--env-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Project Title & Location */
.env-project-title {
    font-weight: 600;
    color: var(--env-text-primary);
    font-size: 0.84375rem;
    line-height: 1.35;
}

.env-project-loc {
    font-size: 0.75rem;
    color: var(--env-text-muted);
    margin-top: 0.18rem;
}

/* District & Category Chips */
.env-district-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.3rem 0.65rem;
    border-radius: 7px;
    background: var(--env-surface-subtle);
    border: 1px solid var(--env-border);
    color: var(--env-text-secondary);
    white-space: nowrap;
}

.env-cat-group {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    flex-wrap: nowrap;
}

.env-cat-badge {
    display: inline-flex;
    align-items: center;
    font-size: 0.72rem;
    font-weight: 700;
    padding: 0.24rem 0.55rem;
    border-radius: 6px;
    white-space: nowrap;
}

.env-cat-b1 {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.22);
}

.env-cat-sub {
    background: rgba(124, 58, 237, 0.1);
    color: #7C3AED;
    border: 1px solid rgba(124, 58, 237, 0.22);
}

.env-cat-b2 {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
}

body[data-theme-version="dark"] .env-cat-b1 {
    background: rgba(59, 130, 246, 0.18);
    color: #93C5FD;
    border-color: rgba(59, 130, 246, 0.32);
}

body[data-theme-version="dark"] .env-cat-sub {
    background: rgba(167, 139, 250, 0.18);
    color: #C4B5FD;
    border-color: rgba(167, 139, 250, 0.32);
}

body[data-theme-version="dark"] .env-cat-b2 {
    background: rgba(16, 185, 129, 0.18);
    color: #6EE7B7;
    border-color: rgba(16, 185, 129, 0.32);
}

/* Document Vault Progress Pill */
.env-vault-pill {
    display: inline-flex;
    flex-direction: column;
    gap: 0.28rem;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 0.35rem 0.7rem;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.15s ease;
    border: 1px solid var(--env-border);
    min-width: 118px;
}

.env-vault-pill.has-docs {
    background: rgba(16, 185, 129, 0.08);
    color: #059669;
    border-color: rgba(16, 185, 129, 0.25);
}

.env-vault-pill.no-docs {
    background: var(--env-surface-subtle);
    color: var(--env-text-muted);
}

.env-vault-pill:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
    border-color: #2563EB;
    color: #2563EB;
}

body[data-theme-version="dark"] .env-vault-pill.has-docs {
    background: rgba(16, 185, 129, 0.15);
    color: #34D399;
    border-color: rgba(16, 185, 129, 0.3);
}

.env-vault-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.45rem;
    white-space: nowrap;
}

.env-vault-bar {
    width: 100%;
    height: 4px;
    background: rgba(148, 163, 184, 0.25);
    border-radius: 999px;
    overflow: hidden;
}

.env-vault-fill {
    height: 100%;
    border-radius: 999px;
    background: #059669;
    transition: width 0.25s ease;
}

.env-vault-pill.no-docs .env-vault-fill {
    background: #64748B;
}

/* Status Badges with Pulse Halos */
.env-status-badge {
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

.env-status-badge:hover {
    filter: brightness(0.96);
    transform: translateY(-1px);
}

.env-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes env-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes env-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes env-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.env-status-approved {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.env-status-approved .env-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: env-pulse-green 2s infinite;
}

.env-status-validation {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.env-status-validation .env-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: env-pulse-blue 2s infinite;
}

.env-status-danger {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.26);
}
.env-status-danger .env-status-dot {
    background: #EF4444;
}

.env-status-draft {
    background: rgba(100, 116, 139, 0.1);
    color: #475569;
    border: 1px solid rgba(100, 116, 139, 0.25);
}
.env-status-draft .env-status-dot {
    background: #64748B;
}

.env-status-archived {
    background: rgba(124, 58, 237, 0.1);
    color: #7C3AED;
    border: 1px solid rgba(124, 58, 237, 0.25);
}
.env-status-archived .env-status-dot {
    background: #8B5CF6;
}

.env-status-warn {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.env-status-warn .env-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: env-pulse-amber 2s infinite;
}

body[data-theme-version="dark"] .env-status-approved { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .env-status-validation { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .env-status-danger { background: rgba(239, 68, 68, 0.16); color: #F87171; }
body[data-theme-version="dark"] .env-status-draft { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; }
body[data-theme-version="dark"] .env-status-archived { background: rgba(139, 92, 246, 0.16); color: #C4B5FD; }
body[data-theme-version="dark"] .env-status-warn { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }

.env-status-notes {
    color: var(--env-text-muted);
    font-size: 0.72rem;
    max-width: 145px;
    margin-top: 0.25rem;
}

/* Action Buttons Dock */
.env-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-env-dock {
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

.btn-env-dock:hover {
    transform: translateY(-2px);
}

.btn-dock-folders {
    background: rgba(37, 99, 235, 0.08);
    color: #2563EB !important;
    border-color: rgba(37, 99, 235, 0.22);
}
.btn-dock-folders:hover {
    background: #2563EB;
    color: #FFFFFF !important;
    border-color: #2563EB;
    box-shadow: 0 4px 10px rgba(37, 99, 235, 0.3);
}
body[data-theme-version="dark"] .btn-dock-folders {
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

.btn-dock-ec-view {
    background: rgba(124, 58, 237, 0.08);
    color: #7C3AED !important;
    border-color: rgba(124, 58, 237, 0.25);
}
.btn-dock-ec-view:hover {
    background: #7C3AED;
    color: #FFFFFF !important;
    border-color: #7C3AED;
    box-shadow: 0 4px 10px rgba(124, 58, 237, 0.3);
}
body[data-theme-version="dark"] .btn-dock-ec-view {
    background: rgba(139, 92, 246, 0.16);
    color: #C4B5FD !important;
    border-color: rgba(139, 92, 246, 0.35);
}

.btn-dock-ec-issue {
    background: rgba(16, 185, 129, 0.09);
    color: #059669 !important;
    border-color: rgba(16, 185, 129, 0.25);
}
.btn-dock-ec-issue:hover {
    background: #059669;
    color: #FFFFFF !important;
    border-color: #059669;
    box-shadow: 0 4px 10px rgba(5, 150, 105, 0.3);
}
body[data-theme-version="dark"] .btn-dock-ec-issue {
    background: rgba(16, 185, 129, 0.16);
    color: #6EE7B7 !important;
    border-color: rgba(16, 185, 129, 0.35);
}

/* ==========================================================================
   5. CUSTOM DATATABLES FOOTER DOCK & PAGINATION
   ========================================================================== */
.env-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--env-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--env-surface-subtle);
}

.env-dt-info {
    font-size: 0.8125rem;
    color: var(--env-text-muted);
    font-weight: 500;
}

.env-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.env-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--env-border);
    background: var(--env-surface);
    color: var(--env-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.env-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--env-surface-subtle);
    color: var(--env-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.env-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .env-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.env-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .env-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. RECENT ACTIVITY CARD & UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
.env-activity-card {
    background: var(--env-surface);
    border: 1px solid var(--env-border);
    border-radius: 16px;
    box-shadow: var(--env-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.env-activity-header {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid var(--env-border);
    background: var(--env-surface-subtle);
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.env-activity-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.85rem 1.5rem;
    border-bottom: 1px solid var(--env-border-subtle);
    background: var(--env-surface);
}

.env-activity-item:last-child {
    border-bottom: none;
}

.env-activity-dot {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 0.72rem;
    flex-shrink: 0;
}

body[data-theme-version="dark"] .content-body .card {
    background-color: var(--env-surface) !important;
    border-color: var(--env-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--env-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--env-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--env-text-secondary) !important;
}

/* Draft moved from Mining Plan: category not chosen yet */
.env-cat-badge.env-cat-pending { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
.btn-env-resume {
    display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px;
    border-radius: 7px; font-size: .78rem; font-weight: 700; text-decoration: none;
    background: #fef3c7; color: #b45309 !important; border: 1px solid #fcd34d;
}
.btn-env-resume:hover { background: #f59e0b; color: #fff !important; border-color: #f59e0b; }
body[data-theme-version="dark"] .env-cat-badge.env-cat-pending,
body[data-theme-version="dark"] .btn-env-resume { background: rgba(245,158,11,.15); color: #fcd34d !important; border-color: rgba(245,158,11,.4); }
</style>

<div class="content-body default-height">
@if(auth()->user()?->hasRole('Super Admin'))
<!-- <div class="d-flex justify-content-end align-items-center gap-3 mx-4 my-2"><strong>Active applications</strong>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('trash.index',['module'=>'environment']) }}">Trash</a></div> -->
@endif

  <div class="container-fluid env-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="env-header-suite">
      <div>
        <div class="env-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="env-breadcrumb-divider">/</span>
          <span>Environment Department</span>
          <span class="env-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">Environment Clearance</span>
        </div>
        <div class="env-title-group">
          <div class="env-brand-icon">
            <i class="fa fa-leaf"></i>
          </div>
          <div>
            <h1 class="env-heading">
              Environment Clearance Applications
              <span class="env-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="env-subtext">Master register of B1 (TOR &amp; EIA) and B2 environmental clearances, folder dossiers, and SEIAA EC grant tracking.</p>
          </div>
        </div>
      </div>
      <div>
        @canany(['environment.b2.create', 'environment.create'])
        <a href="{{ route('eviron.create') }}" class="btn-env-primary">
          <i class="fa fa-plus"></i>
          <span>New Application</span>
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
    <div class="row mb-4 env-kpi-grid">
      <div class="col-xl-3 col-md-6">
        <div class="env-kpi-card dossier-kpi-card env-kpi-total">
          <div class="env-kpi-icon">
            <i class="fa fa-folder-open"></i>
          </div>
          <div class="env-kpi-info">
            <div class="env-kpi-label">Total Applications</div>
            <h3 class="env-kpi-value">{{ $kpis['total'] }}</h3>
            <div class="env-kpi-sub">
              <i class="fa fa-layer-group text-primary" style="font-size:0.7rem;"></i>
              <span>B1: {{ $kpis['b1_count'] }} &bull; B2: {{ $kpis['b2_count'] }} Filings</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="env-kpi-card dossier-kpi-card env-kpi-scrutiny">
          <div class="env-kpi-icon">
            <i class="fa fa-hourglass-half"></i>
          </div>
          <div class="env-kpi-info">
            <div class="env-kpi-label">In Progress / Validation</div>
            <h3 class="env-kpi-value">{{ $kpis['in_progress'] }}</h3>
            <div class="env-kpi-sub">
              <i class="fa fa-clock text-warning" style="font-size:0.7rem;"></i>
              <span>Draft &amp; Validation Stage</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="env-kpi-card dossier-kpi-card env-kpi-approved">
          <div class="env-kpi-icon">
            <i class="fa fa-check-circle"></i>
          </div>
          <div class="env-kpi-info">
            <div class="env-kpi-label">Approved Projects</div>
            <h3 class="env-kpi-value">{{ $kpis['approved'] }}</h3>
            <div class="env-kpi-sub">
              <i class="fa fa-circle-check text-success" style="font-size:0.7rem;"></i>
              <span>{{ $kpis['doc_approved'] }} Documents Approved</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="env-kpi-card dossier-kpi-card env-kpi-ec">
          <div class="env-kpi-icon">
            <i class="fa fa-certificate"></i>
          </div>
          <div class="env-kpi-info">
            <div class="env-kpi-label">EC Certificates</div>
            <h3 class="env-kpi-value">{{ $kpis['ec_issued'] }}</h3>
            <div class="env-kpi-sub">
              <i class="fa fa-award text-primary" style="font-size:0.7rem;"></i>
              <span>Statutory Grants Issued</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="env-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="env-directory-header">
        <h3 class="env-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          Registered Environment Clearance Dossiers
        </h3>

        <div class="env-quick-tabs">
          <button type="button" class="env-tab-pill {{ !request('category') ? 'active' : '' }}" data-filter="all">
            All <span class="env-tab-count">{{ $kpis['total'] }}</span>
          </button>
          <button type="button" class="env-tab-pill {{ request('category') === 'B1' ? 'active' : '' }}" data-filter="B1">
            B1 (TOR / EIA) <span class="env-tab-count">{{ $kpis['b1_count'] }}</span>
          </button>
          <button type="button" class="env-tab-pill {{ request('category') === 'B2' ? 'active' : '' }}" data-filter="B2">
            B2 <span class="env-tab-count">{{ $kpis['b2_count'] }}</span>
          </button>
          <button type="button" class="env-tab-pill" data-filter="approved">
            Approved <span class="env-tab-count">{{ $kpis['approved'] }}</span>
          </button>
          <button type="button" class="env-tab-pill" data-filter="in_progress">
            In Progress <span class="env-tab-count">{{ $kpis['in_progress'] }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="env-toolbar">
        <div class="env-search-wrap">
          <i class="fa fa-search env-search-icon"></i>
          <input type="text" id="env_table_search" class="env-search-input"
                 value="{{ request('search') }}"
                 placeholder="Search project code, client, MIMAS no, district, status...">
          <button type="button" id="env_search_clear" class="env-search-clear" title="Clear Search"
                  style="{{ request('search') ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_district" class="env-filter-select" aria-label="Filter by District">
          <option value="">All Districts</option>
          @if(isset($districts))
            @foreach($districts as $dist)
              <option value="{{ $dist->name }}">{{ $dist->name }}</option>
            @endforeach
          @endif
        </select>

        <select id="filter_category" class="env-filter-select" aria-label="Filter by Category">
          <option value="">All Categories</option>
          <option value="B1" {{ request('category') === 'B1' ? 'selected' : '' }}>B1</option>
          <option value="B2" {{ request('category') === 'B2' ? 'selected' : '' }}>B2</option>
          <option value="TOR">TOR</option>
          <option value="EIA">EIA</option>
        </select>

        <select id="filter_status" class="env-filter-select" aria-label="Filter by Status">
          <option value="">All Statuses</option>
          <option value="Approved">Approved</option>
          <option value="Validation">Validation</option>
          <option value="Draft">Draft</option>
          <option value="Reported">Reported</option>
          <option value="Completed">Completed</option>
          <option value="Call Not Picked">Call Not Picked</option>
          <option value="Client Not Responding">Client Not Responding</option>
          <option value="Documents Pending">Documents Pending</option>
        </select>

        <button type="button" id="btn_reset_filters" class="btn-env-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="env_page_length" class="env-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="env-table-wrap">
        <table id="envTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>Project Code</th>
              <th>Client / Applicant</th>
              <th>Project &amp; Location</th>
              <th>District</th>
              <th>Category</th>
              <th>Documents</th>
              <th>Status</th>
              <th style="white-space: nowrap;">Created</th>
              <th class="text-end" style="min-width: 130px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($allProjects as $proj)
            @php
              $clientName = $proj->customer?->company_name ?: ($proj->customer?->customer_name ?: 'Applicant');
              $initials = strtoupper(substr($clientName, 0, 2));
              $totalDocs = $proj->documents->count();
              $uploadedDocs = $proj->documents->whereNotNull('file_path')->count();
              $pct = $totalDocs > 0 ? round(($uploadedDocs / $totalDocs) * 100) : 0;
              $st = strtolower(trim($proj->status));
              $statusBadgeClass = match(true) {
                in_array($st, ['approved', 'completed']) => 'env-status-approved',
                in_array($st, ['validation', 'reported']) => 'env-status-validation',
                in_array($st, ['call not picked', 'client not responding', 'rejected']) => 'env-status-danger',
                in_array($st, ['draft']) => 'env-status-draft',
                in_array($st, ['archived']) => 'env-status-archived',
                default => 'env-status-warn',
              };
            @endphp
            <tr id="env_row_{{ $proj->id }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('eviron.show', $proj->id) }}" class="env-ref-link" title="Open Project Folders">
                    <i class="fa fa-leaf text-success" style="font-size:0.8rem;"></i>
                    <span>{{ $proj->project_code }}</span>
                  </a>
                </div>
                @if($proj->common_id)
                  <div class="mt-1">
                    <span class="env-id-chip" title="Universal Common ID">
                      <i class="fa fa-fingerprint me-1 opacity-75"></i>{{ $proj->common_id }}
                    </span>
                  </div>
                @endif
                @if($proj->miningApplication)
                  <div class="mt-1">
                    <a href="{{ route('projectfolder', ['id' => $proj->mining_application_id]) }}" class="env-domain-link" title="Linked Mining Plan {{ $proj->miningApplication->application_no }}">
                      <i class="fa fa-mountain me-1"></i>Mining #{{ $proj->miningApplication->application_no }}
                    </a>
                  </div>
                @elseif($proj->leaseApplication)
                  <div class="mt-1">
                    <a href="{{ route('viewapplication', ['id' => $proj->lease_application_id]) }}" class="env-domain-link" title="Linked Lease Application {{ $proj->leaseApplication->application_no }}">
                      <i class="fa fa-link me-1"></i>Lease #{{ $proj->leaseApplication->application_no }}
                    </a>
                  </div>
                @endif
              </td>
              <td>
                <div class="env-client-group">
                  <div class="env-avatar">{{ $initials }}</div>
                  <div class="env-client-info">
                    <div class="env-client-name" title="{{ $clientName }}">{{ $clientName }}</div>
                    <div class="env-client-meta">
                      @if($proj->contact_phone)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $proj->contact_phone }}</span>
                      @endif
                      @if($proj->secondary_phone)
                        <span class="env-alt-badge">Alt</span>
                        <span>{{ $proj->secondary_phone }}</span>
                      @endif
                      @if(!empty($proj->customer?->mimas_no))
                        <span class="env-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-id-badge text-primary me-1"></i>{{ $proj->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div class="env-project-title" title="{{ $proj->project_name }}">{{ Str::limit($proj->project_name, 38) }}</div>
                @if($proj->location)
                  <div class="env-project-loc">{{ Str::limit($proj->location, 32) }}</div>
                @endif
              </td>
              <td>
                <span class="env-district-pill">
                  <i class="fa fa-location-dot text-danger" style="font-size:0.75rem;"></i>
                  {{ $proj->district?->name ?? '—' }}
                </span>
              </td>
              <td>
                <div class="env-cat-group">
                  @if(!$proj->category)
                    <span class="env-cat-badge env-cat-pending" title="Choose B1 / B2 when resuming this draft">Pending</span>
                  @elseif($proj->category === 'B1')
                    <span class="env-cat-badge env-cat-b1">B1</span>
                    @if($proj->sub_category)
                      <span class="env-cat-badge env-cat-sub">{{ $proj->sub_category }}</span>
                    @endif
                  @else
                    <span class="env-cat-badge env-cat-b2">B2</span>
                  @endif
                </div>
              </td>
              <td>
                <a href="{{ route('eviron.show', $proj->id) }}" class="env-vault-pill {{ $uploadedDocs > 0 ? 'has-docs' : 'no-docs' }}" title="Open Project Folders">
                  <div class="env-vault-top">
                    <span><i class="fa fa-folder-open me-1"></i>{{ $uploadedDocs }} / {{ $totalDocs }}</span>
                    <span>{{ $pct }}%</span>
                  </div>
                  <div class="env-vault-bar">
                    <div class="env-vault-fill" style="width:{{ $pct }}%;"></div>
                  </div>
                </a>
              </td>
              <td>
                <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-start btn-update-status"
                        data-bs-toggle="modal"
                        data-bs-target="#modalIndexUpdateStatus"
                        data-action="{{ route('eviron.status', $proj->id) }}"
                        data-code="{{ $proj->project_code }}"
                        data-client="{{ $clientName }}"
                        data-status="{{ $proj->status }}"
                        data-notes="{{ $proj->status_notes ?? '' }}"
                        title="Click to update status">
                  <span class="env-status-badge {{ $statusBadgeClass }}">
                    <span class="env-status-dot"></span>
                    <span>{{ ucwords(str_replace('_', ' ', $proj->status)) }}</span>
                    <i class="fa fa-pen opacity-50" style="font-size:0.65rem;"></i>
                  </span>
                </button>
                @if($proj->status_notes)
                  <div class="env-status-notes text-truncate" title="{{ $proj->status_notes }}">
                    <i class="fa fa-comment-dots text-warning me-1"></i>{{ $proj->status_notes }}
                  </div>
                @endif
              </td>
              <td class="text-nowrap small" style="color: var(--env-text-secondary);">
                <i class="fa fa-calendar-alt me-1 text-muted"></i>{{ $proj->created_at->format('d M Y') }}
              </td>
              <td class="text-end" style="min-width: 130px; white-space: nowrap;">
                <div class="env-action-dock">
                  @if($proj->is_intake_draft)
                  @canany(['environment.create', 'environment.b2.create'])
                  <a href="{{ route('eviron.create', ['resume' => $proj->id]) }}"
                     class="btn-env-resume"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="Resume draft — choose B1 / B2 and complete the application"
                     aria-label="Resume Environment Clearance draft">
                    <i class="fa fa-play" style="font-size:8px;"></i>
                    <span>Resume</span>
                  </a>
                  @endcanany
                  @else
                  <a href="{{ route('eviron.show', $proj->id) }}"
                     class="btn-env-dock btn-dock-folders"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="Open Project Folders"
                     aria-label="Open Project Folders">
                    <i class="fa fa-folder-open"></i>
                  </a>
                  @endif

                  <!-- <button type="button"
                          class="btn-env-dock btn-dock-status btn-update-status"
                          data-bs-toggle="modal"
                          data-bs-target="#modalIndexUpdateStatus"
                          data-action="{{ route('eviron.status', $proj->id) }}"
                          data-code="{{ $proj->project_code }}"
                          data-client="{{ $clientName }}"
                          data-status="{{ $proj->status }}"
                          data-notes="{{ $proj->status_notes ?? '' }}"
                          title="Update Project Status"
                          aria-label="Update Project Status">
                    <i class="fa fa-pen"></i>
                  </button> -->

                  @if($proj->ecCertificates?->isNotEmpty())
                    <a href="{{ route('ec-certificate.show', $proj->ecCertificates->first()->id) }}"
                       class="btn-env-dock btn-dock-ec-view"
                       data-bs-toggle="tooltip"
                       data-bs-placement="top"
                       title="View EC Certificate"
                       aria-label="View EC Certificate">
                      <i class="fa fa-certificate"></i>
                    </a>
                  @elseif($proj->status === 'approved')
                    <a href="{{ route('ec-certificate.step', 1) }}?project_id={{ $proj->id }}"
                       class="btn-env-dock btn-dock-ec-issue"
                       data-bs-toggle="tooltip"
                       data-bs-placement="top"
                       title="Issue EC Certificate"
                       aria-label="Issue EC Certificate">
                      <i class="fa fa-plus-circle"></i>
                    </a>
                  @endif

                  @if($proj->status === 'approved' || $proj->ecCertificates?->isNotEmpty())
                    @if($proj->dgpsSurvey)
                      <a href="{{ route('dgps-survey.show', $proj->dgpsSurvey->id) }}"
                         class="btn-env-dock btn-dock-dgps-view"
                         style="background: rgba(14, 165, 233, 0.12); color: #0284c7; border: 1px solid rgba(14, 165, 233, 0.3);"
                         data-bs-toggle="tooltip"
                         data-bs-placement="top"
                         title="View DGPS Survey ({{ $proj->dgpsSurvey->survey_no }})"
                         aria-label="View DGPS Survey">
                        <i class="fa fa-map-marker-alt"></i>
                      </a>
                    @else
                      @if($proj->ecCertificates?->isNotEmpty())
                        <a href="{{ route('ec-certificate.show', $proj->ecCertificates->first()->id) }}" class="btn-env-dock btn-dock-dgps-move"
                           style="background: rgba(37, 99, 235, 0.12); color: #2563eb; border: 1px solid rgba(37, 99, 235, 0.3);"
                           data-bs-toggle="tooltip" data-bs-placement="top" title="Move to DGPS from the EC Certificate" aria-label="Open EC Certificate to move to DGPS">
                          <i class="fa fa-satellite-dish"></i>
                        </a>
                      @endif
                    @endif
                  @endif
                </div>
                @include('pages.corrections.button', ['module'=>'environment', 'record'=>$proj])
                @if(auth()->user()?->hasRole('Super Admin'))
                <a class="btn btn-sm btn-outline-danger" href="{{ route('trash.preview',['environment',$proj->id,'trash']) }}" onclick="event.stopPropagation()">Delete</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="env_dt_footer_container"></div>
    </div>

    {{-- 4. Recent Lifecycle Activity Card --}}
    @if($recentActivities->isNotEmpty())
    <!-- <div class="env-activity-card">
      <div class="env-activity-header">
        <h6 class="mb-0 fw-bold" style="color: var(--env-text-primary);">
          <i class="fa fa-clock-rotate-left me-2 text-primary"></i>Recent Lifecycle Activity
        </h6>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">Latest {{ $recentActivities->count() }} events</span>
      </div>
      <div>
        @foreach($recentActivities as $act)
        <div class="env-activity-item">
          <div class="d-flex align-items-center gap-3 min-width-0">
            <span class="env-activity-dot">
              <i class="fa fa-circle-dot"></i>
            </span>
            <span class="small fw-semibold" style="color: var(--env-text-primary);">{{ $act->description ?? $act->action }}</span>
          </div>
          <span class="small text-nowrap" style="color: var(--env-text-muted); font-size:0.75rem;">{{ $act->created_at?->diffForHumans() }}</span>
        </div>
        @endforeach
      </div>
    </div> -->
    @endif

  </div>
</div>

{{-- Dynamic Shared Index Update Status Modal --}}
<style>
  #modalIndexUpdateStatus .modal-content {
    background: var(--env-surface);
    color: var(--env-text-primary);
    border-radius: 16px;
    border: 1px solid var(--env-border);
    box-shadow: 0 25px 50px -12px rgba(15, 30, 77, 0.25);
    overflow: hidden;
  }
  #modalIndexUpdateStatus .modal-header {
    background: var(--env-surface);
    border-bottom: 1px solid var(--env-border);
    padding: 1.25rem 1.5rem 1rem;
    position: relative;
  }
  #modalIndexUpdateStatus .modal-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #0F1E4D 0%, #3B82F6 50%, #10B981 100%);
  }
  #modalIndexUpdateStatus .status-icon-wrapper {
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
  #modalIndexUpdateStatus .preset-status-btn {
    font-size: 0.76rem;
    font-weight: 500;
    padding: 0.32rem 0.65rem;
    border-radius: 8px;
    transition: all 0.15s ease-in-out;
    border: 1px solid var(--env-border);
    background: var(--env-surface);
    color: var(--env-text-secondary);
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    cursor: pointer;
  }
  #modalIndexUpdateStatus .preset-status-btn:hover {
    background: var(--env-surface-subtle);
    border-color: #94a3b8;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
  }
  #modalIndexUpdateStatus .preset-status-btn.active-preset {
    background: #0F1E4D !important;
    color: #ffffff !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25) !important;
  }
  #modalIndexUpdateStatus .preset-status-btn.active-preset i {
    color: #ffffff !important;
  }
  #modalIndexUpdateStatus .quick-note-chip {
    font-size: 0.72rem;
    padding: 0.2rem 0.55rem;
    border-radius: 6px;
    border: 1px dashed var(--env-border);
    background: var(--env-surface-subtle);
    color: var(--env-text-secondary);
    cursor: pointer;
    transition: all 0.12s ease;
  }
  #modalIndexUpdateStatus .quick-note-chip:hover {
    background: var(--env-border);
    color: var(--env-text-primary);
  }
  #modalIndexUpdateStatus .form-control:focus {
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
  }
  #modalIndexUpdateStatus .btn-save-status {
    background: linear-gradient(135deg, #0F1E4D 0%, #1e3a8a 100%);
    border: none;
    color: #ffffff;
    font-weight: 600;
    padding: 0.5rem 1.4rem;
    border-radius: 8px;
    transition: all 0.2s ease;
  }
  #modalIndexUpdateStatus .btn-save-status:hover {
    background: linear-gradient(135deg, #162a6b 0%, #2563eb 100%);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.2);
  }

  @media screen {
    :is(.env-directory-container, #modalIndexUpdateStatus, .gtms-gate-swal-compact) {
      --env-inset: clamp(.85rem, 2vw, 1.35rem);
      --env-gap: clamp(.65rem, 1.5vw, 1.1rem);
      --env-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
      --env-mint: #def5ee;
      --env-mint-ink: #0f6656;
      --env-lavender: #eae5ff;
      --env-lavender-ink: #4930a3;
      --env-focus: #7862cd;
      --env-row-hover: rgb(167 139 250 / .12);
    }
    body[data-theme-version="dark"] :is(.env-directory-container, #modalIndexUpdateStatus, .gtms-gate-swal-compact) {
      --env-mint: #20443c;
      --env-mint-ink: #99f6e4;
      --env-lavender: #392d55;
      --env-lavender-ink: #ddd6fe;
      --env-focus: #b7a6ff;
    }
    .env-directory-container { padding-inline: var(--env-inset); }
    .env-directory-container :is(.env-header-suite, .env-directory-header) {
      background: var(--env-wash), var(--env-surface);
    }
    .env-directory-container :is(.env-header-suite, .env-directory-header, .env-toolbar, .env-dt-footer) {
      padding: var(--env-inset);
      gap: var(--env-gap);
    }
    .env-directory-container .env-brand-icon {
      background: var(--env-lavender);
      color: var(--env-lavender-ink);
      box-shadow: var(--env-shadow-card);
    }
    .env-directory-container :is(.env-quick-tabs, .env-dt-paginate) { flex-wrap: wrap; }
    .env-directory-container .env-kpi-grid {
      --bs-gutter-x: var(--env-gap);
      --bs-gutter-y: var(--env-gap);
    }
    .env-directory-container .env-kpi-card {
      padding: var(--env-inset);
      background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--env-surface);
    }
    .env-directory-container .env-kpi-grid > :nth-child(even) .env-kpi-card {
      background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--env-surface);
    }
    .env-directory-container .env-kpi-card:hover { border-color: var(--env-focus); }
    .env-directory-container .env-header-suite .btn-env-primary,
    #modalIndexUpdateStatus .btn-save-status {
      min-height: 42px;
      background: linear-gradient(125deg, #17366b, #4930a3);
    }
    .env-directory-container .env-toolbar { background: var(--env-surface-subtle); }
    .env-directory-container :is(.env-search-input, .env-filter-select, .btn-env-reset) {
      min-height: 40px;
      background-color: var(--env-surface);
    }
    .env-directory-container .btn-env-reset:hover { background: var(--env-mint); color: var(--env-mint-ink); }
    .env-directory-container :is(.env-quick-tabs .env-tab-pill.active, .env-dt-paginate .paginate_button.current),
    #modalIndexUpdateStatus .preset-status-btn.active-preset {
      background: var(--env-lavender) !important;
      color: var(--env-lavender-ink) !important;
      border-color: var(--env-focus) !important;
      box-shadow: none !important;
    }
    .env-directory-container .env-tab-pill.active .env-tab-count {
      background: var(--env-surface);
      color: var(--env-lavender-ink);
    }
    .env-directory-container #envTable thead th {
      background: var(--env-lavender) !important;
      color: var(--env-lavender-ink) !important;
    }
    .env-directory-container #envTable :is(th, td) { padding-block: .75rem !important; }
    .env-directory-container #envTable tbody tr:hover td:first-child { box-shadow: inset 3px 0 0 var(--env-focus); }
    .env-directory-container .env-action-dock { gap: .35rem; }
    :is(.env-directory-container, #modalIndexUpdateStatus, .gtms-gate-swal-compact) :is(a, button, input, select, textarea):focus-visible {
      outline: 2px solid var(--env-focus);
      outline-offset: 2px;
    }
    #modalIndexUpdateStatus :is(.modal-header, .modal-footer) {
      background: var(--env-wash), var(--env-surface) !important;
      border-color: var(--env-border) !important;
      padding: var(--env-inset) !important;
      gap: var(--env-gap);
    }
    #modalIndexUpdateStatus .modal-header::before { background: linear-gradient(90deg, #2dd4bf, #a78bfa); }
    #modalIndexUpdateStatus .modal-body { padding: var(--env-inset) !important; }
    #modalIndexUpdateStatus .modal-title { color: var(--env-text-primary) !important; }
    #modalIndexUpdateStatus .status-icon-wrapper { background: var(--env-mint); color: var(--env-mint-ink); }
    #modalIndexUpdateStatus .preset-status-btn.active-preset i { color: var(--env-lavender-ink) !important; }
    #modalIndexUpdateStatus .modal-footer > *, #modalIndexUpdateStatus .modal-header .btn-close { margin: 0; }
    #modalIndexUpdateStatus .modal-header .btn-close { flex-shrink: 0; }
    #modalIndexUpdateStatus textarea.form-control { background: var(--env-surface-subtle); color: var(--env-text-primary); }
    body[data-theme-version="dark"] #modalIndexUpdateStatus .btn-close { filter: invert(1); }
    body .swal2-popup.gtms-gate-swal-compact {
      background: var(--env-wash), var(--env-surface) !important;
      color: var(--env-text-primary) !important;
    }
    @media (max-width: 575.98px) {
      .env-directory-container .env-toolbar .env-search-wrap { flex-basis: 100%; min-width: 0; }
      .env-directory-container .env-toolbar .env-filter-select { max-width: none; }
    }
  }

  @media screen and (prefers-reduced-motion: no-preference) {
    #modalIndexUpdateStatus .modal-header .btn-close,
    :is(.env-directory-container, #modalIndexUpdateStatus, .gtms-gate-swal-compact) :is(button, .btn, .btn-env-dock, .btn-env-primary, .btn-env-resume):not(.env-search-clear, .btn-close) {
      position: relative;
    }
    .env-directory-container .env-kpi-card::after,
    :is(.env-directory-container, #modalIndexUpdateStatus, .gtms-gate-swal-compact) :is(button, .btn, .btn-env-dock, .btn-env-primary, .btn-env-resume):not(:disabled, .disabled, [aria-disabled="true"])::before {
      content: "";
      position: absolute;
      inset: 0;
      border-radius: inherit;
      pointer-events: none;
      background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
      opacity: .4;
    }
    .env-directory-container .env-kpi-card:hover::after,
    :is(.env-directory-container, #modalIndexUpdateStatus, .gtms-gate-swal-compact) :is(button, .btn, .btn-env-dock, .btn-env-primary, .btn-env-resume):is(:hover, :focus-visible)::before {
      background-position: var(--hover-light-end);
      animation: hover-light-enter var(--hover-light-motion);
    }
  }
</style>

<div class="modal fade" id="modalIndexUpdateStatus" tabindex="-1" aria-labelledby="modalIndexUpdateStatusLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <form method="POST" id="formIndexUpdateStatus" action="">
        @csrf

        {{-- Modal Header --}}
        <div class="modal-header align-items-start">
          <div class="d-flex align-items-center gap-3">
            <div class="status-icon-wrapper">
              <i class="fa fa-pen-to-square"></i>
            </div>
            <div>
              <h5 class="modal-title fw-bold mb-1" id="modalIndexUpdateStatusLabel" style="color: var(--env-text-primary); font-size:1.15rem;">
                Update Project Status
              </h5>
              <div class="d-flex align-items-center gap-2 flex-wrap">
                <span class="badge font-monospace px-2 py-1" style="background: var(--env-surface-subtle); color: var(--env-text-primary); border:1px solid var(--env-border); font-size:0.75rem;">
                  <i class="fa fa-hashtag me-1 opacity-50"></i><span id="modal_project_code_text">--</span>
                </span>
                <span class="small fw-medium text-truncate" style="max-width:260px; font-size:0.75rem; color: var(--env-text-secondary);" id="modal_client_text">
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
          <div class="p-3 mb-3 rounded-3 border" style="background: var(--env-surface-subtle); border-color: var(--env-border) !important;">
            <div class="d-flex align-items-center justify-content-between mb-2">
              <span class="text-uppercase fw-bold text-muted" style="font-size:0.68rem; letter-spacing:0.05em;">
                <i class="fa fa-eye me-1 text-primary"></i>Live Badge Preview
              </span>
              <span class="text-muted" style="font-size:0.7rem;">Real-time table appearance</span>
            </div>
            <div class="d-flex align-items-center gap-2">
              <span id="live_status_badge" class="badge px-3 py-2 fw-bold shadow-sm" style="font-size:0.85rem; border-radius:8px;">
                Draft
              </span>
              <span class="small ms-auto" id="live_status_category_hint" style="font-size:0.72rem; color: var(--env-text-secondary);">Standard Stage</span>
            </div>
          </div>

          {{-- Status Input & Suggestions --}}
          <div class="mb-3">
            <div class="d-flex align-items-center justify-content-between mb-1">
              <label for="index_status_input" class="form-label fw-bold small mb-0" style="color: var(--env-text-primary);">
                Status Value <span class="text-danger">*</span>
              </label>
              <span class="text-muted" style="font-size:0.72rem;">Type custom or click below</span>
            </div>
            <div class="input-group">
              <span class="input-group-text border-end-0 text-muted" style="background: var(--env-surface-subtle); border-color: var(--env-border);">
                <i class="fa fa-tag"></i>
              </span>
              <input type="text" name="status" id="index_status_input" class="form-control border-start-0 ps-1"
                     list="index_status_suggestions" placeholder="e.g. call not picked, validation, approved..."
                     required autocomplete="off" style="border-color: var(--env-border); font-weight:500;">
              <button class="btn btn-outline-secondary border-start-0 text-muted" type="button" id="btn_clear_status" title="Clear input" style="background: var(--env-surface-subtle); border-color: var(--env-border);">
                <i class="fa fa-xmark"></i>
              </button>
            </div>
            <datalist id="index_status_suggestions">
              <option value="draft">Draft</option>
              <option value="validation">Validation</option>
              <option value="approved">Approved</option>
              <option value="reported">Reported</option>
              <option value="completed">Completed</option>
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
            <div class="mb-2">
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-diagram-project me-1 text-primary"></i>Standard Workflow Stages
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="group_workflow_presets">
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

            <div>
              <div class="d-flex align-items-center justify-content-between mb-1">
                <span class="fw-semibold text-muted" style="font-size:0.72rem; text-transform:uppercase; letter-spacing:0.04em;">
                  <i class="fa fa-phone-slash me-1 text-danger"></i>Operational Follow-ups &amp; Delays
                </span>
              </div>
              <div class="d-flex flex-wrap gap-1" id="group_operational_presets">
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
              <label for="index_status_notes" class="form-label fw-bold small mb-0" style="color: var(--env-text-primary);">
                Status Remarks &amp; Follow-up Notes <span class="text-muted fw-normal">(Optional)</span>
              </label>
              <span class="small" id="notes_counter" style="font-size:0.72rem; color: var(--env-text-muted);">0 / 1000</span>
            </div>
            <textarea name="status_notes" id="index_status_notes" class="form-control" rows="3" maxlength="1000"
                      placeholder="Enter follow-up remarks, client call logs, reason for delay, next follow-up date..."
                      style="border-color: var(--env-border); font-size:0.86rem; line-height:1.5;"></textarea>

            <div class="mt-2 d-flex flex-wrap align-items-center gap-1">
              <span class="small me-1" style="font-size:0.7rem; color: var(--env-text-muted);"><i class="fa fa-bolt me-1 text-warning"></i>Quick log:</span>
              <button type="button" class="quick-note-chip" data-text="Called applicant; line was busy. Scheduled follow-up.">+ Call Busy</button>
              <button type="button" class="quick-note-chip" data-text="Client requested 2 working days to submit pending documents.">+ Need 2 Days</button>
              <button type="button" class="quick-note-chip" data-text="Site inspection postponed due to weather conditions.">+ Inspection Postponed</button>
              <button type="button" class="quick-note-chip" data-text="Parivesh government portal under scheduled maintenance.">+ Portal Down</button>
            </div>
          </div>

        </div>

        {{-- Modal Footer --}}
        <div class="modal-footer border-0 pt-0 pb-4 px-4 bg-transparent d-flex justify-content-between align-items-center">
          <div class="small" style="font-size:0.72rem; color: var(--env-text-muted);">
            <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Ctrl</kbd> + <kbd style="background:#e2e8f0; color:#475569; padding:2px 5px; border-radius:4px; font-size:0.68rem;">Enter</kbd> to save
          </div>
          <div class="d-flex gap-2">
            <button type="button" class="btn btn-light border px-3" data-bs-dismiss="modal" style="font-weight:500; font-size:0.85rem;">Cancel</button>
            <button type="submit" class="btn btn-save-status shadow-sm" id="btn_submit_status">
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
  $canCreateEnv = auth()->user()?->canAny(['environment.b2.create', 'environment.create']) ?? false;
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--env-surface-subtle);border:1px solid var(--env-border);"><i class="fa fa-leaf fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--env-text-primary);">No Environment Clearance Applications Found</h5><p class="small mb-3" style="color:var(--env-text-muted);">Start by creating a new Environment Clearance project.</p>';
  if ($canCreateEnv) {
      $emptyTableHtml .= '<a href="' . e(route('eviron.create')) . '" class="btn-env-primary"><i class="fa fa-plus"></i><span>New Application</span></a>';
  }
  $emptyTableHtml .= '</div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#envTable')) {
    $('#envTable').DataTable().destroy();
  }

  function initEnvTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#envTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var envTable = $('#envTable').DataTable({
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
      { orderable: false, targets: [9] }
    ],
    language: {
      emptyTable: @json($emptyTableHtml),
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching environment clearance records found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ applications',
      infoEmpty: 'Showing 0 to 0 of 0 applications',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initEnvTooltips();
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

    var html = '<div class="env-dt-footer">';
    html += '<div class="env-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--env-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--env-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> applications';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 applications';
    }
    html += '</div>';

    html += '<div class="env-dt-paginate">';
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

    $('#env_dt_footer_container').html(html);

    $('#env_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  // Initial render in case drawCallback ran before DOM container check
  renderCustomFooter(envTable);
  initEnvTooltips();

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ request()->hasAny(['category', 'search']) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#env_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#env_search_clear').show();
    } else {
      $('#env_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      envTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#env_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#env_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('eviron.index'));
      return;
    }
    envTable.search('').draw('full-reset');
    $('#env_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#env_table_search').focus();
    }
  });

  // District Filter (Column 4: District)
  $('#filter_district').on('change', function() {
    var val = $(this).val();
    envTable.column(4).search(val ? val : '', true, false).draw('full-reset');
  });

  // Category Filter (Column 5: Category)
  $('#filter_category').on('change', function() {
    var val = $(this).val();
    envTable.column(5).search(val ? val : '', true, false).draw('full-reset');
    syncTabState();
  });

  // Status Filter (Column 7: Status)
  $('#filter_status').on('change', function() {
    var val = $(this).val();
    envTable.column(7).search(val ? val : '', true, false).draw('full-reset');
    syncTabState();
  });

  // Page Length Select
  $('#env_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    envTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.env-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('eviron.index'));
      return;
    }

    $('.env-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'B1') {
      $('#filter_category').val('B1');
      envTable.column(5).search('B1', true, false).draw('full-reset');
    } else if (filter === 'B2') {
      $('#filter_category').val('B2');
      envTable.column(5).search('B2', true, false).draw('full-reset');
    } else if (filter === 'approved') {
      $('#filter_status').val('Approved');
      envTable.column(7).search('Approved', true, false).draw('full-reset');
    } else if (filter === 'in_progress') {
      $('#filter_status').val('');
      envTable.column(7).search('Draft|Validation', true, false).draw('full-reset');
    } else {
      $('#filter_category').val('');
      $('#filter_status').val('');
      envTable.column(5).search('').column(7).search('').draw('full-reset');
    }
  });

  function syncTabState() {
    var catVal = $('#filter_category').val();
    var statusVal = $('#filter_status').val();
    $('.env-tab-pill').removeClass('active');

    if (!catVal && !statusVal) {
      $('.env-tab-pill[data-filter="all"]').addClass('active');
    } else if (catVal === 'B1' && !statusVal) {
      $('.env-tab-pill[data-filter="B1"]').addClass('active');
    } else if (catVal === 'B2' && !statusVal) {
      $('.env-tab-pill[data-filter="B2"]').addClass('active');
    } else if (statusVal === 'Approved' && !catVal) {
      $('.env-tab-pill[data-filter="approved"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('eviron.index'));
      return;
    }

    $('#env_table_search').val('');
    $('#env_search_clear').hide();
    $('#filter_district').val('');
    $('#filter_category').val('');
    $('#filter_status').val('');
    $('#env_page_length').val('10');

    $('.env-tab-pill').removeClass('active');
    $('.env-tab-pill[data-filter="all"]').addClass('active');

    envTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});

// ==========================================================================
// 6. INDEX UPDATE STATUS MODAL INTERACTIONS
// ==========================================================================
document.addEventListener('DOMContentLoaded', function() {
  const modalIndexStatus = document.getElementById('modalIndexUpdateStatus');
  const formIndexStatus = document.getElementById('formIndexUpdateStatus');
  const inputStatus = document.getElementById('index_status_input');
  const textareaNotes = document.getElementById('index_status_notes');
  const liveBadge = document.getElementById('live_status_badge');
  const liveCategoryHint = document.getElementById('live_status_category_hint');
  const notesCounter = document.getElementById('notes_counter');
  const btnClear = document.getElementById('btn_clear_status');
  const btnSubmit = document.getElementById('btn_submit_status');
  const presetButtons = document.querySelectorAll('#modalIndexUpdateStatus .preset-status-btn');
  const noteChips = document.querySelectorAll('#modalIndexUpdateStatus .quick-note-chip');

  function renderLiveStatus(rawStatus) {
    const s = (rawStatus || '').trim().toLowerCase();
    const formatted = s ? s.split(' ').map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ') : 'Draft';

    liveBadge.textContent = formatted;

    if (['approved', 'completed', 'active', 'verified', 'passed'].includes(s)) {
      liveBadge.style.background = '#dcfce7';
      liveBadge.style.color = '#166534';
      liveBadge.style.border = '1px solid #86efac';
      liveCategoryHint.textContent = 'Milestone: Approved';
    } else if (['validation', 'uploaded', 'presented', 'agenda_scheduled', 'uploaded_to_parivesh', 'reported'].includes(s)) {
      liveBadge.style.background = '#dbeafe';
      liveBadge.style.color = '#1e40af';
      liveBadge.style.border = '1px solid #93c5fd';
      liveCategoryHint.textContent = 'Milestone: In Progress';
    } else if (['call not picked', 'client not responding', 'rejected', 'revision_required', 'expired', 'surrendered', 'revoked'].includes(s)) {
      liveBadge.style.background = '#fee2e2';
      liveBadge.style.color = '#991b1b';
      liveBadge.style.border = '1px solid #fca5a5';
      liveCategoryHint.textContent = 'Alert: Follow-up Required';
    } else if (['site inspection pending', 'documents pending', 'waiting for patta'].includes(s)) {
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

  if (modalIndexStatus) {
    modalIndexStatus.addEventListener('show.bs.modal', function(e) {
      const btn = e.relatedTarget;
      if (btn) {
        formIndexStatus.action = btn.dataset.action || '';
        document.getElementById('modal_project_code_text').textContent = btn.dataset.code || '--';
        document.getElementById('modal_client_text').textContent = btn.dataset.client || '--';
        inputStatus.value = btn.dataset.status || '';
        textareaNotes.value = btn.dataset.notes || '';
        renderLiveStatus(inputStatus.value);
        updateNotesCounter();
      }
    });

    modalIndexStatus.addEventListener('shown.bs.modal', function() {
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

  if (formIndexStatus) {
    formIndexStatus.addEventListener('keydown', function(e) {
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
        e.preventDefault();
        btnSubmit.click();
      }
    });

    formIndexStatus.addEventListener('submit', function() {
      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fa fa-spinner fa-spin me-1"></i> Saving...';
    });
  }

  // Move to DGPS Survey handler from table row
  document.addEventListener('click', function(e) {
    const btn = e.target.closest('.btn-trigger-move-dgps');
    if (!btn) return;
    e.preventDefault();

    const actionUrl = btn.getAttribute('data-action');
    const projCode = btn.getAttribute('data-code') || 'Project';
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
                  '<i class="bi bi-info-circle me-1"></i> You will remain on this Environment Register. Page will reload to update status.' +
                '</div>' +
              '</div>';

            Swal.fire({
              icon: 'success',
              title: data.already_moved ? 'Linked to DGPS Survey' : 'Moved to DGPS Land Survey',
              html: alertHtml,
              showCancelButton: true,
              confirmButtonText: '<i class="bi bi-check2 me-1"></i> Stay on Environment Register',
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
            alert(data.message || 'Moved to DGPS Land Survey!');
            window.location.reload();
          }
        } else {
          alert(data.message || 'Failed to move to DGPS Survey.');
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
          alert(err.message);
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
    } else {
      if (confirm('Promote project ' + projCode + ' to DGPS Survey?')) {
        proceedWithMove();
      }
    }
  });
});
</script>
@endsection
