@extends('layouts.app')
@section('title', 'Drone Volumetric Survey Register')
@section('main_content')

<style>
/* ==========================================================================
   DRONE VOLUMETRIC SURVEY REGISTER — ENTERPRISE DESIGN SYSTEM
   Scoped CSS Variables for 100% Light & Dark Mode Harmonization
   ========================================================================== */
:root {
    --drone-surface: #FFFFFF;
    --drone-surface-subtle: #F8FAFC;
    --drone-border: #E2E8F0;
    --drone-border-subtle: #F1F5F9;
    --drone-text-primary: #0F172A;
    --drone-text-secondary: #475569;
    --drone-text-muted: #64748B;
    --drone-table-header-bg: #F8FAFC;
    --drone-row-hover: rgba(37, 99, 235, 0.03);
    --drone-primary: #0F1E4D;
    --drone-primary-hover: #1E3A8A;
    --drone-accent-blue: #2563EB;
    --drone-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --drone-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
}

body[data-theme-version="dark"] {
    --drone-surface: #121826;
    --drone-surface-subtle: #1A2234;
    --drone-border: #232F48;
    --drone-border-subtle: #1E293B;
    --drone-text-primary: #F8FAFC;
    --drone-text-secondary: #CBD5E1;
    --drone-text-muted: #8391A9;
    --drone-table-header-bg: #151D2E;
    --drone-row-hover: rgba(59, 130, 246, 0.08);
    --drone-primary: #3B82F6;
    --drone-primary-hover: #60A5FA;
    --drone-accent-blue: #60A5FA;
    --drone-shadow-card: 0 4px 14px 0 rgba(0, 0, 0, 0.35);
    --drone-shadow-hover: 0 10px 25px -5px rgba(0, 0, 0, 0.5);
}

.drone-directory-container {
    padding-bottom: 2.5rem;
}

/* ==========================================================================
   1. EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.drone-header-suite {
    background: var(--drone-surface);
    border: 1px solid var(--drone-border);
    border-radius: 16px;
    padding: 1.5rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: var(--drone-shadow-card);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.drone-header-suite > :first-child {
    flex: 1 1 420px;
    min-width: 0;
}

.drone-header-suite > :last-child {
    flex-shrink: 0;
}

@media (max-width: 575.98px) {
    .drone-header-suite { padding: 1.1rem 1rem; }
    .drone-header-suite > :last-child,
    .drone-header-suite .btn-drone-primary { width: 100%; justify-content: center; }
    .drone-heading { font-size: 1.2rem; flex-wrap: wrap; }
}

.drone-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--drone-text-muted);
    margin-bottom: 0.35rem;
}

.drone-breadcrumb a {
    color: var(--drone-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.drone-breadcrumb a:hover {
    color: var(--drone-accent-blue);
}

.drone-breadcrumb-divider {
    font-size: 0.75rem;
    opacity: 0.6;
}

.drone-title-group {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.drone-brand-icon {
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

body[data-theme-version="dark"] .drone-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.drone-heading {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--drone-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.2;
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}

.drone-badge-version {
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

body[data-theme-version="dark"] .drone-badge-version {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.drone-subtext {
    font-size: 0.875rem;
    color: var(--drone-text-secondary);
    margin: 0.25rem 0 0 0;
}

.btn-drone-primary {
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

.btn-drone-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-drone-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

body[data-theme-version="dark"] .btn-drone-primary:hover {
    background: linear-gradient(135deg, #2563EB 0%, #3B82F6 100%);
    box-shadow: 0 6px 20px rgba(59, 130, 246, 0.45);
}

/* ==========================================================================
   2. BENTO KPI METRIC CARDS
   ========================================================================== */
.drone-kpi-card {
    background: var(--drone-surface);
    border: 1px solid var(--drone-border);
    border-radius: 14px;
    padding: 1.25rem 1.35rem;
    box-shadow: var(--drone-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.drone-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--drone-shadow-hover);
    border-color: rgba(37, 99, 235, 0.3);
}

.drone-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent-gradient);
}

.drone-kpi-icon {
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

.drone-kpi-info {
    flex: 1;
    min-width: 0;
}

.drone-kpi-label {
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--drone-text-muted);
    margin-bottom: 0.25rem;
}

.drone-kpi-value {
    font-size: 1.625rem;
    font-weight: 800;
    color: var(--drone-text-primary);
    line-height: 1.2;
    margin: 0;
    letter-spacing: -0.02em;
    font-variant-numeric: tabular-nums;
}

.drone-kpi-sub {
    font-size: 0.75rem;
    color: var(--drone-text-secondary);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}

/* KPI Accent Themes */
.drone-kpi-total {
    --kpi-accent-gradient: linear-gradient(90deg, #2563EB 0%, #60A5FA 100%);
    --kpi-bg: rgba(37, 99, 235, 0.1);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .drone-kpi-total {
    --kpi-bg: rgba(96, 165, 250, 0.15);
    --kpi-color: #93C5FD;
}

.drone-kpi-acq {
    --kpi-accent-gradient: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.1);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .drone-kpi-acq {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

.drone-kpi-ready {
    --kpi-accent-gradient: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.1);
    --kpi-color: #059669;
}
body[data-theme-version="dark"] .drone-kpi-ready {
    --kpi-bg: rgba(52, 211, 153, 0.15);
    --kpi-color: #6EE7B7;
}

.drone-kpi-uploaded {
    --kpi-accent-gradient: linear-gradient(90deg, #7C3AED 0%, #A78BFA 100%);
    --kpi-bg: rgba(124, 58, 237, 0.1);
    --kpi-color: #7C3AED;
}
body[data-theme-version="dark"] .drone-kpi-uploaded {
    --kpi-bg: rgba(167, 139, 250, 0.15);
    --kpi-color: #C4B5FD;
}

/* ==========================================================================
   3. SAAS DIRECTORY PANEL & TOOLBAR
   ========================================================================== */
.drone-directory-card {
    background: var(--drone-surface);
    border: 1px solid var(--drone-border);
    border-radius: 16px;
    box-shadow: var(--drone-shadow-card);
    overflow: hidden;
    margin-top: 1.5rem;
}

.drone-directory-header {
    padding: 1.25rem 1.5rem;
    border-bottom: 1px solid var(--drone-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--drone-surface-subtle);
}

.drone-directory-title {
    font-size: 1.0625rem;
    font-weight: 700;
    color: var(--drone-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.65rem;
}

/* Segmented Quick Filter Tabs */
.drone-quick-tabs {
    display: inline-flex;
    background: var(--drone-surface);
    border: 1px solid var(--drone-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.drone-tab-pill {
    background: transparent;
    border: none;
    color: var(--drone-text-secondary);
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

.drone-tab-pill:hover {
    color: var(--drone-text-primary);
    background: var(--drone-surface-subtle);
}

.drone-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .drone-tab-pill.active {
    background: #2563EB;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.drone-tab-count {
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.15rem 0.45rem;
    border-radius: 9999px;
    background: rgba(0, 0, 0, 0.08);
}

.drone-tab-pill.active .drone-tab-count {
    background: rgba(255, 255, 255, 0.25);
    color: #FFFFFF;
}

body[data-theme-version="dark"] .drone-tab-count {
    background: rgba(255, 255, 255, 0.1);
}

@media (max-width: 767.98px) {
    .drone-quick-tabs { flex-wrap: wrap; row-gap: 6px; max-width: 100%; }
    .drone-directory-header { flex-wrap: wrap; gap: 10px; }
}

/* Toolbar Controls */
.drone-toolbar {
    padding: 1.15rem 1.5rem;
    border-bottom: 1px solid var(--drone-border);
    display: flex;
    align-items: center;
    gap: 0.75rem;
    flex-wrap: wrap;
    background: var(--drone-surface);
}

.drone-toolbar > * {
    min-width: 0;
}

.drone-search-wrap {
    position: relative;
    flex: 2 1 220px;
    min-width: 200px;
}

.drone-search-icon {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--drone-text-muted);
    font-size: 0.875rem;
    pointer-events: none;
}

.drone-search-input {
    width: 100%;
    padding: 0.55rem 2.25rem 0.55rem 2.35rem;
    font-size: 0.875rem;
    border-radius: 9px;
    border: 1px solid var(--drone-border);
    background: var(--drone-surface-subtle);
    color: var(--drone-text-primary);
    transition: all 0.15s ease;
    min-height: 40px;
}

.drone-search-input:focus {
    outline: none;
    background: var(--drone-surface);
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.drone-search-clear {
    position: absolute;
    right: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--drone-text-muted);
    cursor: pointer;
    padding: 0.2rem;
    display: none;
    font-size: 0.8rem;
}

.drone-search-clear:hover {
    color: var(--drone-text-primary);
}

.drone-filter-select {
    font-size: 0.8125rem;
    font-weight: 500;
    padding: 0.55rem 2rem 0.55rem 0.85rem;
    border-radius: 9px;
    border: 1px solid var(--drone-border);
    background: var(--drone-surface-subtle);
    color: var(--drone-text-primary);
    cursor: pointer;
    min-width: 120px;
    max-width: 185px;
    flex: 1 1 125px;
    min-height: 40px;
    transition: all 0.15s ease;
}

.drone-filter-select:focus {
    outline: none;
    border-color: #2563EB;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}

.btn-drone-reset {
    font-size: 0.8125rem;
    font-weight: 600;
    padding: 0.55rem 0.95rem;
    border-radius: 9px;
    border: 1px solid var(--drone-border);
    background: var(--drone-surface-subtle);
    color: var(--drone-text-secondary);
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transition: all 0.15s ease;
    flex: 0 0 auto;
    min-height: 40px;
}

.btn-drone-reset:hover {
    background: var(--drone-border);
    color: var(--drone-text-primary);
}

/* ==========================================================================
   4. DATA TABLE & ROW ERGONOMICS
   ========================================================================== */
.drone-table-wrap {
    padding: 0;
    overflow-x: auto;
}

#droneTable {
    margin: 0 !important;
    width: 100% !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

#droneTable thead th {
    background: var(--drone-table-header-bg) !important;
    color: var(--drone-text-muted) !important;
    font-size: 0.75rem !important;
    font-weight: 700 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.05em !important;
    padding: 0.85rem 0.75rem !important;
    border-bottom: 1px solid var(--drone-border) !important;
    border-top: none !important;
    white-space: nowrap;
}

#droneTable tbody td {
    padding: 0.95rem 0.75rem !important;
    vertical-align: middle !important;
    border-bottom: 1px solid var(--drone-border-subtle) !important;
    color: var(--drone-text-secondary) !important;
    font-size: 0.84375rem !important;
    background: transparent !important;
}

#droneTable thead th:first-child,
#droneTable tbody td:first-child {
    padding-left: 1.5rem !important;
}

#droneTable thead th:last-child,
#droneTable tbody td:last-child {
    padding-right: 1.5rem !important;
}

#droneTable th:nth-child(3),
#droneTable td:nth-child(3) {
    min-width: 200px;
}

#droneTable tbody tr {
    transition: all 0.15s ease;
}

#droneTable tbody tr:hover {
    background-color: var(--drone-row-hover) !important;
}

#droneTable tbody tr td:first-child {
    box-shadow: inset 3px 0 0 transparent;
    transition: box-shadow 0.15s ease;
}

#droneTable tbody tr:hover td:first-child {
    box-shadow: inset 3px 0 0 #3B82F6;
}

/* Reference & Linked Domain Chips */
.drone-ref-link {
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

.drone-ref-link:hover {
    color: #1D4ED8 !important;
    text-decoration: underline;
}

body[data-theme-version="dark"] .drone-ref-link {
    color: #60A5FA !important;
}

.drone-domain-link {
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

.drone-domain-link:hover {
    background: #2563EB;
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .drone-domain-link {
    background: rgba(96, 165, 250, 0.12);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.drone-id-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 600;
    padding: 0.12rem 0.45rem;
    border-radius: 5px;
    background: var(--drone-surface-subtle);
    border: 1px solid var(--drone-border);
    color: var(--drone-text-muted);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

.drone-date-sub {
    font-size: 0.72rem;
    color: var(--drone-text-muted);
    margin-top: 0.2rem;
}

/* Client Identity Cell */
.drone-client-group {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
}

.drone-avatar {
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

body[data-theme-version="dark"] .drone-avatar {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
}

.drone-client-info {
    min-width: 0;
}

.drone-client-name {
    font-weight: 700;
    color: var(--drone-text-primary);
    font-size: 0.875rem;
    line-height: 1.3;
    word-break: break-word;
}

.drone-client-meta {
    font-size: 0.75rem;
    color: var(--drone-text-muted);
    margin-top: 0.2rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
    flex-wrap: wrap;
}

.drone-mimas-chip {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.6875rem;
    font-weight: 700;
    padding: 0.1rem 0.4rem;
    border-radius: 5px;
    background: var(--drone-surface-subtle);
    border: 1px solid var(--drone-border);
    color: var(--drone-text-primary);
    display: inline-flex;
    align-items: center;
    white-space: nowrap;
}

/* Location, Extent & Payment */
.drone-location-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.78rem;
    font-weight: 600;
    padding: 0.26rem 0.6rem;
    border-radius: 7px;
    background: var(--drone-surface-subtle);
    border: 1px solid var(--drone-border);
    color: var(--drone-text-primary);
}

.drone-pilot-sub {
    font-size: 0.72rem;
    color: var(--drone-text-muted);
    margin-top: 0.2rem;
}

.drone-extent-badge {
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

body[data-theme-version="dark"] .drone-extent-badge {
    background: rgba(96, 165, 250, 0.14);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.drone-volume-sub {
    font-size: 0.72rem;
    color: var(--drone-text-muted);
    margin-top: 0.2rem;
    white-space: nowrap;
}

.drone-files-sub {
    font-size: 0.72rem;
    color: var(--drone-text-muted);
    margin-top: 0.22rem;
}

.drone-pay-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    font-size: 0.73rem;
    font-weight: 700;
    padding: 0.22rem 0.58rem;
    border-radius: 6px;
    white-space: nowrap;
}

.drone-pay-paid {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.drone-pay-partial {
    background: rgba(245, 158, 11, 0.12);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.drone-pay-pending {
    background: rgba(239, 68, 68, 0.1);
    color: #DC2626;
    border: 1px solid rgba(239, 68, 68, 0.25);
}

body[data-theme-version="dark"] .drone-pay-paid { background: rgba(16, 185, 129, 0.18); color: #34D399; }
body[data-theme-version="dark"] .drone-pay-partial { background: rgba(245, 158, 11, 0.18); color: #FBBF24; }
body[data-theme-version="dark"] .drone-pay-pending { background: rgba(239, 68, 68, 0.18); color: #F87171; }

/* Status Badges with Pulse Halos */
.drone-status-badge {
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

.drone-status-dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
    position: relative;
}

@keyframes drone-pulse-green {
    0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
}

@keyframes drone-pulse-blue {
    0% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(37, 99, 235, 0); }
    100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0); }
}

@keyframes drone-pulse-amber {
    0% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.5); }
    70% { box-shadow: 0 0 0 5px rgba(245, 158, 11, 0); }
    100% { box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
}

.drone-status-completed {
    background: rgba(16, 185, 129, 0.1);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
}
.drone-status-completed .drone-status-dot {
    background: #10B981;
    box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
    animation: drone-pulse-green 2s infinite;
}

.drone-status-progress {
    background: rgba(245, 158, 11, 0.1);
    color: #D97706;
    border: 1px solid rgba(245, 158, 11, 0.28);
}
.drone-status-progress .drone-status-dot {
    background: #F59E0B;
    box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.25);
    animation: drone-pulse-amber 2s infinite;
}

.drone-status-scheduled {
    background: rgba(37, 99, 235, 0.1);
    color: #2563EB;
    border: 1px solid rgba(37, 99, 235, 0.26);
}
.drone-status-scheduled .drone-status-dot {
    background: #3B82F6;
    box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.25);
    animation: drone-pulse-blue 2s infinite;
}

.drone-status-pending {
    background: rgba(100, 116, 139, 0.1);
    color: #475569;
    border: 1px solid rgba(100, 116, 139, 0.25);
}
.drone-status-pending .drone-status-dot {
    background: #64748B;
}

body[data-theme-version="dark"] .drone-status-completed { background: rgba(16, 185, 129, 0.16); color: #34D399; }
body[data-theme-version="dark"] .drone-status-progress { background: rgba(245, 158, 11, 0.16); color: #FBBF24; }
body[data-theme-version="dark"] .drone-status-scheduled { background: rgba(59, 130, 246, 0.16); color: #93C5FD; }
body[data-theme-version="dark"] .drone-status-pending { background: rgba(148, 163, 184, 0.16); color: #CBD5E1; }

/* Action Buttons Dock */
.drone-action-dock {
    display: inline-flex;
    align-items: center;
    justify-content: flex-end;
    gap: 0.35rem;
    white-space: nowrap;
}

.btn-drone-dock {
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

.btn-drone-dock:hover {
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
.drone-dt-footer {
    padding: 1.1rem 1.5rem;
    border-top: 1px solid var(--drone-border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    background: var(--drone-surface-subtle);
}

.drone-dt-info {
    font-size: 0.8125rem;
    color: var(--drone-text-muted);
    font-weight: 500;
}

.drone-dt-paginate {
    display: flex;
    align-items: center;
    gap: 6px;
}

.drone-dt-paginate .paginate_button {
    min-width: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: 8px;
    border: 1px solid var(--drone-border);
    background: var(--drone-surface);
    color: var(--drone-text-secondary) !important;
    font-size: 0.8125rem;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.15s ease;
    text-decoration: none;
}

.drone-dt-paginate .paginate_button:hover:not(.disabled):not(.current) {
    background: var(--drone-surface-subtle);
    color: var(--drone-text-primary) !important;
    border-color: #2563EB;
    transform: translateY(-1px);
}

.drone-dt-paginate .paginate_button.current {
    background: #0F1E4D !important;
    color: #FFFFFF !important;
    border-color: #0F1E4D !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.25);
}

body[data-theme-version="dark"] .drone-dt-paginate .paginate_button.current {
    background: #2563EB !important;
    color: #FFFFFF !important;
    border-color: #2563EB !important;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
}

.drone-dt-paginate .paginate_button.disabled {
    opacity: 0.45;
    cursor: not-allowed !important;
}

@media (max-width: 575.98px) {
    .drone-dt-footer { flex-direction: column; align-items: center; }
}

/* ==========================================================================
   6. UNIVERSAL DARK MODE OVERRIDES
   ========================================================================== */
body[data-theme-version="dark"] .content-body .card {
    background-color: var(--drone-surface) !important;
    border-color: var(--drone-border) !important;
}

body[data-theme-version="dark"] .content-body .bg-white {
    background-color: var(--drone-surface) !important;
}

body[data-theme-version="dark"] .content-body .text-dark {
    color: var(--drone-text-primary) !important;
}

body[data-theme-version="dark"] .content-body .text-secondary {
    color: var(--drone-text-secondary) !important;
}

@media screen {
    .drone-directory-container {
        --drone-inset: clamp(.85rem, 2vw, 1.35rem);
        --drone-gap: clamp(.65rem, 1.5vw, 1.1rem);
        --drone-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
        --drone-mint: #def5ee;
        --drone-mint-ink: #0f6656;
        --drone-lavender: #eae5ff;
        --drone-lavender-ink: #4930a3;
        --drone-focus: #7862cd;
        --drone-row-hover: rgb(167 139 250 / .12);
        padding-inline: var(--drone-inset);
    }
    body[data-theme-version="dark"] .drone-directory-container {
        --drone-mint: #20443c;
        --drone-mint-ink: #99f6e4;
        --drone-lavender: #392d55;
        --drone-lavender-ink: #ddd6fe;
        --drone-focus: #b7a6ff;
    }
    .drone-directory-container :is(.drone-header-suite, .drone-directory-header) { background: var(--drone-wash), var(--drone-surface); }
    .drone-directory-container :is(.drone-header-suite, .drone-directory-header, .drone-toolbar, .drone-dt-footer) {
        padding: var(--drone-inset);
        gap: var(--drone-gap);
    }
    .drone-directory-container .drone-header-suite .drone-brand-icon {
        background: var(--drone-lavender);
        color: var(--drone-lavender-ink);
        box-shadow: var(--drone-shadow-card);
    }
    .drone-directory-container :is(.drone-quick-tabs, .drone-dt-paginate, .drone-heading) { flex-wrap: wrap; }
    .drone-directory-container .drone-kpi-grid { --bs-gutter-x: var(--drone-gap); --bs-gutter-y: var(--drone-gap); }
    .drone-directory-container .drone-kpi-card {
        padding: var(--drone-inset);
        background: radial-gradient(ellipse at top right, rgb(45 212 191 / .16), transparent 70%), var(--drone-surface);
    }
    .drone-directory-container .drone-kpi-grid > :nth-child(even) .drone-kpi-card {
        background: radial-gradient(ellipse at top right, rgb(167 139 250 / .19), transparent 70%), var(--drone-surface);
    }
    .drone-directory-container .drone-kpi-card:hover { border-color: var(--drone-focus); }
    .drone-directory-container .drone-header-suite .btn-drone-primary {
        min-height: 42px;
        background: linear-gradient(125deg, #17366b, #4930a3);
    }
    .drone-directory-container .drone-toolbar { align-items: center; background: var(--drone-surface-subtle); }
    .drone-directory-container :is(.drone-search-input, .drone-filter-select, .btn-drone-reset) {
        min-height: 40px;
        background-color: var(--drone-surface);
    }
    .drone-directory-container .btn-drone-reset:hover { background: var(--drone-mint); color: var(--drone-mint-ink); }
    .drone-directory-container :is(.drone-quick-tabs .drone-tab-pill.active, .drone-dt-paginate .paginate_button.current) {
        background: var(--drone-lavender) !important;
        color: var(--drone-lavender-ink) !important;
        border-color: var(--drone-focus) !important;
        box-shadow: none;
    }
    .drone-directory-container .drone-tab-pill.active .drone-tab-count { background: var(--drone-surface); color: var(--drone-lavender-ink); }
    .drone-directory-container #droneTable thead th { background: var(--drone-lavender) !important; color: var(--drone-lavender-ink) !important; }
    .drone-directory-container #droneTable :is(th, td) { padding-block: .75rem !important; }
    .drone-directory-container #droneTable tbody tr:hover td:first-child { box-shadow: inset 3px 0 0 var(--drone-focus); }
    .drone-directory-container .drone-action-dock { gap: .35rem; }
    .drone-directory-container :is(a, button, input, select):focus-visible {
        outline: 2px solid var(--drone-focus);
        outline-offset: 2px;
    }
    @media (max-width: 575.98px) {
        .drone-directory-container .drone-toolbar .drone-search-wrap { flex-basis: 100%; min-width: 0; }
        .drone-directory-container .drone-toolbar .drone-filter-select { max-width: none; }
    }
}

@media screen and (prefers-reduced-motion: no-preference) {
    .drone-directory-container :is(button, .btn, .btn-drone-dock, .btn-drone-primary):not(.drone-search-clear, .btn-close) {
        position: relative;
    }
    .drone-directory-container .drone-kpi-card::after,
    .drone-directory-container :is(button, .btn, .btn-drone-dock, .btn-drone-primary):not(:disabled, .disabled, [aria-disabled="true"])::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
        opacity: .4;
    }
    .drone-directory-container .drone-kpi-card:hover::after,
    .drone-directory-container :is(button, .btn, .btn-drone-dock, .btn-drone-primary):is(:hover, :focus-visible)::before {
        background-position: var(--hover-light-end);
        animation: hover-light-enter var(--hover-light-motion);
    }
}
</style>

@php
  $distinctLocations = $surveys->map(function ($s) {
      return $s->location ?: ($s->leaseApplication?->district?->name ?? ($s->customer?->district?->name ?? null));
  })->filter()->unique()->sort()->values();
@endphp

<div class="content-body default-height">
@if(auth()->user()?->hasRole('Super Admin'))
<!-- <div class="d-flex justify-content-end align-items-center gap-3 mx-4 my-2"><strong>Active applications</strong>
<a class="btn btn-sm btn-outline-secondary" href="{{ route('trash.index',['module'=>'drone']) }}">Trash</a></div> -->
@endif

  <div class="container-fluid drone-directory-container">

    {{-- 1. Executive Cockpit Header Suite --}}
    <div class="drone-header-suite">
      <div>
        <div class="drone-breadcrumb">
          <a href="{{ route('dashboard') }}"><i class="fa fa-home me-1"></i> Dashboard</a>
          <span class="drone-breadcrumb-divider">/</span>
          <span>Drone Department</span>
          <span class="drone-breadcrumb-divider">/</span>
          <span class="text-primary fw-semibold">Drone Survey</span>
        </div>
        <div class="drone-title-group">
          <div class="drone-brand-icon">
            <i class="fa fa-paper-plane"></i>
          </div>
          <div>
            <h1 class="drone-heading">
              Drone Department — Volumetric Survey
              <span class="drone-badge-version">v2.4 Enterprise</span>
            </h1>
            <p class="drone-subtext">UAV flight missions, photogrammetry processing, orthomosaic/DEM volumetric extraction, and GTMS deliverables.</p>
          </div>
        </div>
      </div>
      <div>
        @can('drone.create')
        <a href="{{ route('drone-survey.step', ['step' => 1, 'new' => 1]) }}" class="btn-drone-primary">
          <i class="fa fa-plus"></i>
          <span>New Drone Survey</span>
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
    <div class="row mb-4 drone-kpi-grid">
      <div class="col-xl-3 col-md-6">
        <div class="drone-kpi-card dossier-kpi-card drone-kpi-total">
          <div class="drone-kpi-icon">
            <i class="fa fa-paper-plane"></i>
          </div>
          <div class="drone-kpi-info">
            <div class="drone-kpi-label">Survey Requests</div>
            <h3 class="drone-kpi-value">{{ number_format($totalRequests) }}</h3>
            <div class="drone-kpi-sub">
              <i class="fa fa-layer-group text-primary" style="font-size:0.7rem;"></i>
              <span>Registered UAV Missions</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="drone-kpi-card dossier-kpi-card drone-kpi-acq">
          <div class="drone-kpi-icon">
            <i class="fa fa-video"></i>
          </div>
          <div class="drone-kpi-info">
            <div class="drone-kpi-label">Data Acquisition</div>
            <h3 class="drone-kpi-value">{{ number_format($dataAcquisitionCount) }}</h3>
            <div class="drone-kpi-sub">
              <i class="fa fa-plane-departure text-warning" style="font-size:0.7rem;"></i>
              <span>Flight &amp; Processing Stage</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="drone-kpi-card dossier-kpi-card drone-kpi-ready">
          <div class="drone-kpi-icon">
            <i class="fa fa-map"></i>
          </div>
          <div class="drone-kpi-info">
            <div class="drone-kpi-label">Deliverables Ready</div>
            <h3 class="drone-kpi-value">{{ number_format($deliverablesReadyCount) }}</h3>
            <div class="drone-kpi-sub">
              <i class="fa fa-check-circle text-success" style="font-size:0.7rem;"></i>
              <span>Ortho &amp; DEM Generated</span>
            </div>
          </div>
        </div>
      </div>

      <div class="col-xl-3 col-md-6">
        <div class="drone-kpi-card dossier-kpi-card drone-kpi-uploaded">
          <div class="drone-kpi-icon">
            <i class="fa fa-cloud-upload-alt"></i>
          </div>
          <div class="drone-kpi-info">
            <div class="drone-kpi-label">GTMS Uploaded</div>
            <h3 class="drone-kpi-value">{{ number_format($gtmsUploadedCount) }}</h3>
            <div class="drone-kpi-sub">
              <i class="fa fa-certificate text-primary" style="font-size:0.7rem;"></i>
              <span>Verified &amp; Completed</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- 3. SaaS Directory Table Panel --}}
    <div class="drone-directory-card">
      {{-- Directory Header with Quick Filter Tabs --}}
      <div class="drone-directory-header">
        <h3 class="drone-directory-title">
          <i class="fa fa-list-check text-primary"></i>
          Drone Survey Requests Register
        </h3>

        <div class="drone-quick-tabs">
          <button type="button" class="drone-tab-pill {{ !request('status') ? 'active' : '' }}" data-filter="all">
            All <span class="drone-tab-count">{{ $totalRequests }}</span>
          </button>
          <button type="button" class="drone-tab-pill {{ in_array(request('status'), ['acquisition', 'flying', 'processing']) ? 'active' : '' }}" data-filter="acquisition">
            Data Acquisition <span class="drone-tab-count">{{ $dataAcquisitionCount }}</span>
          </button>
          <button type="button" class="drone-tab-pill {{ request('status') === 'deliverables_ready' ? 'active' : '' }}" data-filter="deliverables_ready">
            Deliverables Ready <span class="drone-tab-count">{{ $deliverablesReadyCount }}</span>
          </button>
          <button type="button" class="drone-tab-pill {{ in_array(request('status'), ['completed', 'uploaded']) ? 'active' : '' }}" data-filter="completed">
            GTMS Uploaded <span class="drone-tab-count">{{ $gtmsUploadedCount }}</span>
          </button>
        </div>
      </div>

      {{-- Multi-Filter Toolbar --}}
      <div class="drone-toolbar">
        <div class="drone-search-wrap">
          <i class="fa fa-search drone-search-icon"></i>
          <input type="text" id="drone_table_search" class="drone-search-input"
                 value="{{ request('search') }}"
                 placeholder="Search Unique ID, client, pilot, drone model, location, MIMAS...">
          <button type="button" id="drone_search_clear" class="drone-search-clear" title="Clear Search"
                  style="{{ request('search') ? 'display:block;' : '' }}">
            <i class="fa fa-times-circle"></i>
          </button>
        </div>

        <select id="filter_location" class="drone-filter-select" aria-label="Filter by Location">
          <option value="">All Locations</option>
          @foreach($distinctLocations as $loc)
            <option value="{{ $loc }}">{{ $loc }}</option>
          @endforeach
        </select>

        <select id="filter_survey_status" class="drone-filter-select" aria-label="Filter by Survey Status">
          <option value="">All Survey Statuses</option>
          <option value="Scheduled" {{ request('status') === 'scheduled' ? 'selected' : '' }}>Scheduled</option>
          <option value="Flying">Flying</option>
          <option value="Data Acquisition">Data Acquisition</option>
          <option value="Processing">Processing</option>
          <option value="Deliverables Ready" {{ request('status') === 'deliverables_ready' ? 'selected' : '' }}>Deliverables Ready</option>
          <option value="Completed" {{ request('status') === 'completed' ? 'selected' : '' }}>Completed</option>
          <option value="Gtms Uploaded" {{ request('status') === 'uploaded' ? 'selected' : '' }}>Gtms Uploaded</option>
        </select>

        <select id="filter_deliverables" class="drone-filter-select" aria-label="Filter by Deliverables">
          <option value="">All Deliverables</option>
          <option value="Pending">Pending</option>
          <option value="In progress">In progress</option>
          <option value="Ready">Ready</option>
          <option value="Completed">Completed</option>
        </select>

        <select id="filter_payment" class="drone-filter-select" aria-label="Filter by Payment Status">
          <option value="">All Payments</option>
          <option value="Paid">Paid</option>
          <option value="Partial">Partial</option>
          <option value="Pending">Pending</option>
        </select>

        <button type="button" id="btn_reset_filters" class="btn-drone-reset" title="Reset All Filters">
          <i class="fa fa-rotate-left"></i>
          <span>Reset</span>
        </button>

        <div class="ms-auto d-flex align-items-center">
          <select id="drone_page_length" class="drone-filter-select" style="min-width: 108px; max-width: 125px;" aria-label="Rows per page">
            <option value="10" selected>10 / page</option>
            <option value="25">25 / page</option>
            <option value="50">50 / page</option>
            <option value="100">100 / page</option>
          </select>
        </div>
      </div>

      {{-- Data Table --}}
      <div class="drone-table-wrap">
        <table id="droneTable" class="display" style="width:100%">
          <thead>
            <tr>
              <th style="width: 44px;">#</th>
              <th>Unique ID</th>
              <th>Client / Entity</th>
              <th>Location</th>
              <th>Lease Area</th>
              <th>Survey Status</th>
              <th>Deliverables</th>
              <th>Payment</th>
              <th style="white-space: nowrap;">Updated</th>
              <th class="text-end" style="min-width: 115px; white-space: nowrap;">Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($surveys as $survey)
            @php
              $rawStatus = strtolower($survey->survey_status ?? 'scheduled');
              $surveyBadgeClass = match($rawStatus) {
                'completed', 'gtms_uploaded', 'deliverables_ready' => 'drone-status-completed',
                'processing', 'data_processing', 'flying', 'data_acquisition' => 'drone-status-progress',
                default => 'drone-status-scheduled',
              };

              $deliverableLabel = match($rawStatus) {
                'completed', 'gtms_uploaded' => 'Completed',
                'deliverables_ready' => 'Ready',
                'processing', 'data_processing', 'flying', 'data_acquisition' => 'In progress',
                default => 'Pending',
              };

              $deliverableBadgeClass = match($deliverableLabel) {
                'Completed', 'Ready' => 'drone-status-completed',
                'In progress' => 'drone-status-progress',
                default => 'drone-status-pending',
              };

              $pStatus = $survey->payment_status ?: 'pending';
              $payBadgeClass = match($pStatus) {
                'paid'    => 'drone-pay-paid',
                'partial' => 'drone-pay-partial',
                default   => 'drone-pay-pending',
              };

              $clientName = $survey->customer?->company_name ?: ($survey->customer?->customer_name ?: 'Applicant');
              $initials = strtoupper(substr($clientName, 0, 2));
              $location = $survey->location ?: ($survey->leaseApplication?->district?->name ?? ($survey->customer?->district?->name ?? '—'));
            @endphp
            <tr id="drone_row_{{ $survey->id }}">
              <td class="text-muted fw-semibold">{{ $loop->iteration }}</td>
              <td>
                <div>
                  <a href="{{ route('drone-survey.show', $survey->id) }}" class="drone-ref-link" title="View Dossier">
                    <i class="fa fa-paper-plane text-primary" style="font-size:0.8rem;"></i>
                    <span>{{ $survey->survey_no }}</span>
                  </a>
                </div>
                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                  @if($survey->leaseApplication)
                    <a href="{{ route('viewapplication', ['id' => $survey->lease_application_id]) }}" class="drone-domain-link" title="Linked Lease {{ $survey->leaseApplication->application_no }}">
                      <i class="fa fa-link me-1"></i>Lease #{{ $survey->leaseApplication->application_no }}
                    </a>
                  @elseif($survey->lease_application_no)
                    <span class="drone-domain-link" title="Lease {{ $survey->lease_application_no }}">
                      <i class="fa fa-link me-1"></i>Lease #{{ $survey->lease_application_no }}
                    </span>
                  @elseif($survey->miningApplication)
                    <a href="{{ route('projectfolder', ['id' => $survey->mining_application_id]) }}" class="drone-domain-link" title="Linked Mining {{ $survey->miningApplication->application_no }}">
                      <i class="fa fa-mountain me-1"></i>Mining #{{ $survey->miningApplication->application_no }}
                    </a>
                  @elseif($survey->mining_application_no)
                    <span class="drone-domain-link" title="Mining {{ $survey->mining_application_no }}">
                      <i class="fa fa-mountain me-1"></i>Mining #{{ $survey->mining_application_no }}
                    </span>
                  @endif
                  @if($survey->common_id)
                    <span class="drone-id-chip" title="Universal Common ID">
                      <i class="fa fa-fingerprint me-1 opacity-75"></i>{{ $survey->common_id }}
                    </span>
                  @endif
                </div>
                @if($survey->flight_date)
                  <div class="drone-date-sub">
                    <i class="fa fa-calendar-alt me-1"></i>{{ $survey->flight_date->format('d M Y') }}
                  </div>
                @endif
              </td>
              <td>
                <div class="drone-client-group">
                  <div class="drone-avatar">{{ $initials }}</div>
                  <div class="drone-client-info">
                    <div class="drone-client-name" title="{{ $clientName }}">{{ $clientName }}</div>
                    <div class="drone-client-meta">
                      @if($survey->customer?->mobile_num)
                        <span><i class="fa fa-phone text-primary me-1" style="font-size:0.7rem;"></i>{{ $survey->customer->mobile_num }}</span>
                      @endif
                      @if($survey->customer?->mimas_no)
                        <span class="drone-mimas-chip" title="MIMAS ID">
                          <i class="fa fa-fingerprint text-primary me-1"></i>{{ $survey->customer->mimas_no }}
                        </span>
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td>
                <div>
                  <span class="drone-location-pill">
                    <i class="fa fa-location-dot text-danger" style="font-size:0.72rem;"></i>
                    {{ $location }}
                  </span>
                </div>
                @if($survey->drone_pilot_name || $survey->drone_model)
                  <div class="drone-pilot-sub">
                    <i class="fa fa-user-astronaut me-1"></i>{{ trim(($survey->drone_pilot_name ?? '') . ($survey->drone_pilot_name && $survey->drone_model ? ' · ' : '') . ($survey->drone_model ?? '')) }}
                  </div>
                @endif
              </td>
              <td>
                <span class="drone-extent-badge">
                  {{ $survey->lease_area ? (is_numeric($survey->lease_area) ? number_format((float)$survey->lease_area, 2) . ' Ha' : $survey->lease_area . ' Ha') : '—' }}
                </span>
                @if((float)($survey->extracted_volume_cbm ?? 0) > 0)
                  <div class="drone-volume-sub">
                    <i class="fa fa-cube me-1 text-warning"></i>{{ number_format((float)$survey->extracted_volume_cbm, 1) }} CBM
                  </div>
                @endif
              </td>
              <td>
                <span class="drone-status-badge {{ $surveyBadgeClass }}">
                  <span class="drone-status-dot"></span>
                  <span>{{ ucwords(str_replace('_', ' ', $survey->survey_status ?: 'scheduled')) }}</span>
                </span>
              </td>
              <td>
                <span class="drone-status-badge {{ $deliverableBadgeClass }}">
                  <span class="drone-status-dot"></span>
                  <span>{{ $deliverableLabel }}</span>
                </span>
                <div class="drone-files-sub">
                  <i class="fa fa-paperclip me-1"></i>{{ $survey->documents->count() }} files
                </div>
              </td>
              <td>
                <span class="drone-pay-badge {{ $payBadgeClass }}">{{ ucfirst($pStatus) }}</span>
                @if((float)($survey->pending_amount ?? 0) > 0)
                  <div class="small text-danger fw-semibold mt-1" style="font-size:0.72rem;">₹{{ inr((float)$survey->pending_amount) }} due</div>
                @endif
              </td>
              <td class="text-nowrap small" style="color: var(--drone-text-secondary);">
                <i class="fa fa-calendar-alt me-1 text-muted"></i>{{ $survey->updated_at ? $survey->updated_at->format('d M Y') : '—' }}
              </td>
              <td class="text-end" style="min-width: 115px; white-space: nowrap;">
                <div class="drone-action-dock">
                  @if($survey->isDraft() && \App\Http\Middleware\DraftAccess::canResume('drone'))
                  <a href="{{ route('drone-survey.step', ['step' => 1, 'resume' => $survey->id]) }}"
                     class="btn btn-sm btn-outline-primary px-3"
                     title="Resume this draft survey" aria-label="Resume draft {{ $survey->survey_no }}">
                    <i class="fa fa-play me-1"></i> Resume
                  </a>
                  @else
                  @can('drone.view')
                  <a href="{{ route('drone-survey.show', $survey->id) }}"
                     class="btn-drone-dock btn-dock-dossier"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="View Dossier"
                     aria-label="View Dossier">
                    <i class="bi bi-eye"></i>
                  </a>
                  @endcan
                  @if(! $survey->isDraft() && auth()->user()->can('drone.create') && (auth()->user()->can('drone.edit') && (!\App\Services\ApplicationEditAccess::eligible('drone', $survey) || \App\Support\CompletedEdit::allowed())))
                  <a href="{{ route('drone-survey.step', ['step' => 1, 'resume' => $survey->id]) }}"
                     class="btn-drone-dock btn-dock-edit-survey"
                     data-bs-toggle="tooltip"
                     data-bs-placement="top"
                     title="Resume / Edit Survey"
                     aria-label="Resume / Edit Survey">
                    <i class="bi bi-pencil"></i>
                  </a>
                  @endif
                  @endif
                </div>
                @include('pages.corrections.button', ['module'=>'drone', 'record'=>$survey])
                @if(auth()->user()?->hasRole('Super Admin'))
                <a class="btn btn-sm btn-outline-danger" href="{{ route('trash.preview',['drone',$survey->id,'trash']) }}" onclick="event.stopPropagation()">Delete</a>
                @endif
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      {{-- Custom DataTables Footer Dock --}}
      <div id="drone_dt_footer_container"></div>
    </div>

  </div>
</div>

@endsection

@section('scripts')
@php
  $canCreateDrone = auth()->user()?->can('drone.create') ?? false;
  $emptyTableHtml = '<div class="text-center py-5"><div class="mb-3"><span class="d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px;border-radius:50%;background:var(--drone-surface-subtle);border:1px solid var(--drone-border);"><i class="fa fa-paper-plane fa-2x text-muted opacity-50"></i></span></div><h5 class="fw-bold mb-1" style="color:var(--drone-text-primary);">No Drone Survey Records Found</h5><p class="small mb-3" style="color:var(--drone-text-muted);">Register the first UAV volumetric survey mission.</p>';
  if ($canCreateDrone) {
      $emptyTableHtml .= '<a href="' . e(route('drone-survey.step', ['step' => 1, 'new' => 1])) . '" class="btn-drone-primary"><i class="fa fa-plus"></i><span>Register First Survey</span></a>';
  }
  $emptyTableHtml .= '</div>';
@endphp
<script>
$(document).ready(function() {
  // ==========================================================================
  // 1. SAFE DATATABLE INITIALIZATION
  // ==========================================================================
  if ($.fn.DataTable.isDataTable('#droneTable')) {
    $('#droneTable').DataTable().destroy();
  }

  function initDroneTooltips() {
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
      var tooltipTriggerList = [].slice.call(document.querySelectorAll('#droneTable [data-bs-toggle="tooltip"]'));
      tooltipTriggerList.forEach(function(el) {
        var existing = bootstrap.Tooltip.getInstance(el);
        if (existing) { existing.dispose(); }
        new bootstrap.Tooltip(el);
      });
    }
  }

  var droneTable = $('#droneTable').DataTable({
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
      zeroRecords: '<div class="text-center py-5"><i class="fa fa-search fa-2x text-muted opacity-50 mb-2 d-block"></i><span class="text-muted fw-semibold">No matching drone survey records found</span></div>',
      info: 'Showing _START_ to _END_ of _TOTAL_ surveys',
      infoEmpty: 'Showing 0 to 0 of 0 surveys',
      infoFiltered: '(filtered from _MAX_ total)'
    },
    drawCallback: function() {
      renderCustomFooter(this.api());
      initDroneTooltips();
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

    var html = '<div class="drone-dt-footer">';
    html += '<div class="drone-dt-info">';
    if (info.recordsDisplay > 0) {
      html += 'Showing <span class="fw-bold" style="color:var(--drone-text-primary);">' + (info.start + 1) + '</span> to <span class="fw-bold" style="color:var(--drone-text-primary);">' + info.end + '</span> of <span class="fw-bold text-primary">' + info.recordsDisplay + '</span> surveys';
      if (info.recordsDisplay !== info.recordsTotal) {
        html += ' <span class="text-muted">(filtered from ' + info.recordsTotal + ' total)</span>';
      }
    } else {
      html += 'Showing 0 to 0 of 0 surveys';
    }
    html += '</div>';

    html += '<div class="drone-dt-paginate">';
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

    $('#drone_dt_footer_container').html(html);

    $('#drone_dt_footer_container .paginate_button:not(.disabled)').off('click').on('click', function(e) {
      e.preventDefault();
      var targetPage = parseInt($(this).data('page'), 10);
      if (!isNaN(targetPage)) {
        api.page(targetPage).draw('page');
      }
    });
  }

  renderCustomFooter(droneTable);
  initDroneTooltips();

  // ==========================================================================
  // 3. TOOLBAR CONTROLS & INSTANT SEARCH
  // ==========================================================================
  var hasServerQuery = {{ request()->hasAny(['search', 'status']) ? 'true' : 'false' }};
  var searchTimer = null;

  $('#drone_table_search').on('keyup input', function() {
    var query = $(this).val();
    if (query.length > 0) {
      $('#drone_search_clear').show();
    } else {
      $('#drone_search_clear').hide();
    }
    clearTimeout(searchTimer);
    searchTimer = setTimeout(function() {
      droneTable.search(query).draw('full-reset');
    }, 150);
  });

  $('#drone_search_clear').on('click', function() {
    clearTimeout(searchTimer);
    $('#drone_table_search').val('');
    $(this).hide();
    if (hasServerQuery) {
      window.location.href = @json(route('drone-survey.index'));
      return;
    }
    droneTable.search('').draw('full-reset');
    $('#drone_table_search').focus();
  });

  // Keyboard shortcut (Ctrl + K or /) to focus search
  $(document).on('keydown', function(e) {
    if ((e.ctrlKey && e.key === 'k') || (e.key === '/' && !$(e.target).is('input, textarea, select'))) {
      e.preventDefault();
      $('#drone_table_search').focus();
    }
  });

  // Location Filter (Column 3: Location)
  $('#filter_location').on('change', function() {
    var val = $(this).val();
    droneTable.column(3).search(val ? val : '', true, false).draw('full-reset');
  });

  // Survey Status Filter (Column 5: Survey Status)
  $('#filter_survey_status').on('change', function() {
    var val = $(this).val();
    droneTable.column(5).search(val ? val : '', true, false).draw('full-reset');
    syncTabState(val);
  });

  // Deliverables Filter (Column 6: Deliverables)
  $('#filter_deliverables').on('change', function() {
    var val = $(this).val();
    droneTable.column(6).search(val ? val : '', true, false).draw('full-reset');
  });

  // Payment Filter (Column 7: Payment)
  $('#filter_payment').on('change', function() {
    var val = $(this).val();
    droneTable.column(7).search(val ? val : '', true, false).draw('full-reset');
  });

  // Page Length Select
  $('#drone_page_length').on('change', function() {
    var len = parseInt($(this).val(), 10);
    droneTable.page.len(len).draw('full-reset');
  });

  // ==========================================================================
  // 4. SEGMENTED QUICK FILTER TABS
  // ==========================================================================
  $('.drone-tab-pill').on('click', function(e) {
    e.preventDefault();
    var filter = $(this).data('filter');

    if (hasServerQuery && filter === 'all') {
      window.location.href = @json(route('drone-survey.index'));
      return;
    }

    $('.drone-tab-pill').removeClass('active');
    $(this).addClass('active');

    if (filter === 'acquisition') {
      $('#filter_survey_status').val('');
      droneTable.column(5).search('Scheduled|Flying|Data Acquisition|Processing|Data Processing', true, false).draw('full-reset');
    } else if (filter === 'deliverables_ready') {
      $('#filter_survey_status').val('Deliverables Ready');
      droneTable.column(5).search('Deliverables Ready', true, false).draw('full-reset');
    } else if (filter === 'completed') {
      $('#filter_survey_status').val('Completed');
      droneTable.column(5).search('Completed|Gtms Uploaded', true, false).draw('full-reset');
    } else {
      $('#filter_survey_status').val('');
      droneTable.column(5).search('').draw('full-reset');
    }
  });

  function syncTabState(statusVal) {
    $('.drone-tab-pill').removeClass('active');
    if (!statusVal) {
      $('.drone-tab-pill[data-filter="all"]').addClass('active');
    } else if (['Scheduled', 'Flying', 'Data Acquisition', 'Processing'].includes(statusVal)) {
      $('.drone-tab-pill[data-filter="acquisition"]').addClass('active');
    } else if (statusVal === 'Deliverables Ready') {
      $('.drone-tab-pill[data-filter="deliverables_ready"]').addClass('active');
    } else if (['Completed', 'Gtms Uploaded'].includes(statusVal)) {
      $('.drone-tab-pill[data-filter="completed"]').addClass('active');
    }
  }

  // ==========================================================================
  // 5. RESET ALL FILTERS
  // ==========================================================================
  $('#btn_reset_filters').on('click', function() {
    clearTimeout(searchTimer);
    if (hasServerQuery) {
      window.location.href = @json(route('drone-survey.index'));
      return;
    }

    $('#drone_table_search').val('');
    $('#drone_search_clear').hide();
    $('#filter_location').val('');
    $('#filter_survey_status').val('');
    $('#filter_deliverables').val('');
    $('#filter_payment').val('');
    $('#drone_page_length').val('10');

    $('.drone-tab-pill').removeClass('active');
    $('.drone-tab-pill[data-filter="all"]').addClass('active');

    droneTable.search('').columns().search('').page.len(10).draw('full-reset');
  });
});
</script>
@endsection
