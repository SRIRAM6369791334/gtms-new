@extends('layouts.master')

@section('title', '360° Master Project Timeline • ' . $master->master_application_id . ' • GTMS')

@section('main_content')

<style>
/* ==========================================================================
   MASTER PIPELINE 360° TIMELINE — ENTERPRISE SAAS DESIGN SYSTEM
   Scoped CSS Custom Properties for Full Light & Dark Mode Support
   ========================================================================== */
:root {
    --mpt-surface: #FFFFFF;
    --mpt-surface-subtle: #F8FAFC;
    --mpt-surface-hover: #F1F5F9;
    --mpt-border: #E2E8F0;
    --mpt-border-subtle: #F1F5F9;
    --mpt-text-primary: #0F172A;
    --mpt-text-secondary: #475569;
    --mpt-text-muted: #64748B;
    --mpt-primary: #0F1E4D;
    --mpt-primary-hover: #1E3A8A;
    --mpt-accent: #2563EB;
    --mpt-shadow-card: 0 4px 14px 0 rgba(15, 23, 42, 0.05);
    --mpt-shadow-hover: 0 10px 25px -5px rgba(15, 23, 42, 0.08);
    --mpt-table-head: #F8FAFC;
    --mpt-row-hover: rgba(37, 99, 235, 0.03);
    --mpt-return-row-bg: rgba(220, 38, 38, 0.04);
    --mpt-return-row-hover: rgba(220, 38, 38, 0.07);
    --mpt-step-completed-bg: rgba(16, 185, 129, 0.06);
    --mpt-step-active-bg: rgba(37, 99, 235, 0.06);
    --mpt-step-returned-bg: rgba(220, 38, 38, 0.06);
    --mpt-step-upcoming-bg: #F8FAFC;
}

body[data-theme-version="dark"] {
    --mpt-surface: #121826;
    --mpt-surface-subtle: #1A2234;
    --mpt-surface-hover: #212B42;
    --mpt-border: #232F48;
    --mpt-border-subtle: #1E293B;
    --mpt-text-primary: #F8FAFC;
    --mpt-text-secondary: #CBD5E1;
    --mpt-text-muted: #8391A9;
    --mpt-primary: #3B82F6;
    --mpt-primary-hover: #60A5FA;
    --mpt-accent: #60A5FA;
    --mpt-shadow-card: 0 4px 16px 0 rgba(0, 0, 0, 0.35);
    --mpt-shadow-hover: 0 12px 26px -5px rgba(0, 0, 0, 0.5);
    --mpt-table-head: #151D2E;
    --mpt-row-hover: rgba(59, 130, 246, 0.08);
    --mpt-return-row-bg: rgba(239, 68, 68, 0.09);
    --mpt-return-row-hover: rgba(239, 68, 68, 0.14);
    --mpt-step-completed-bg: rgba(16, 185, 129, 0.10);
    --mpt-step-active-bg: rgba(59, 130, 246, 0.12);
    --mpt-step-returned-bg: rgba(239, 68, 68, 0.12);
    --mpt-step-upcoming-bg: #171F30;
}

.mpt-container {
    padding-bottom: 2.75rem;
}

/* ==========================================================================
   1. ALERTS & EXECUTIVE COCKPIT HEADER SUITE
   ========================================================================== */
.mpt-flash {
    border-radius: 14px;
    border-width: 1px;
    border-style: solid;
    padding: 0.95rem 1.25rem;
    box-shadow: var(--mpt-shadow-card);
}

.mpt-header-suite {
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    border-radius: 16px;
    box-shadow: var(--mpt-shadow-card);
    margin-bottom: 1.5rem;
    overflow: hidden;
}

.mpt-header-top {
    padding: 1.5rem 1.75rem;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 1.25rem;
}

.mpt-header-main {
    flex: 1 1 460px;
    min-width: 0;
}

.mpt-breadcrumb {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    font-size: 0.8125rem;
    font-weight: 500;
    color: var(--mpt-text-muted);
    margin-bottom: 0.65rem;
}

.mpt-breadcrumb a {
    color: var(--mpt-text-muted);
    text-decoration: none;
    transition: color 0.15s ease;
}

.mpt-breadcrumb a:hover {
    color: var(--mpt-accent);
}

.mpt-breadcrumb-current {
    color: var(--mpt-text-primary);
    font-weight: 700;
}

.mpt-title-row {
    display: flex;
    align-items: flex-start;
    gap: 1rem;
}

.mpt-brand-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    background: linear-gradient(135deg, #0F1E4D 0%, #1E40AF 100%);
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.4rem;
    box-shadow: 0 6px 16px rgba(15, 30, 77, 0.25);
    flex-shrink: 0;
}

body[data-theme-version="dark"] .mpt-brand-icon {
    background: linear-gradient(135deg, #1E3A8A 0%, #3B82F6 100%);
    box-shadow: 0 6px 16px rgba(59, 130, 246, 0.3);
}

.mpt-eyebrow-strip {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 0.4rem;
}

.mpt-pill-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.6875rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    padding: 0.24rem 0.65rem;
    border-radius: 6px;
    background: rgba(15, 30, 77, 0.08);
    color: #0F1E4D;
    border: 1px solid rgba(15, 30, 77, 0.16);
}

body[data-theme-version="dark"] .mpt-pill-eyebrow {
    background: rgba(96, 165, 250, 0.15);
    color: #93C5FD;
    border-color: rgba(96, 165, 250, 0.3);
}

.mpt-pill-branch {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    font-size: 0.72rem;
    font-weight: 600;
    padding: 0.24rem 0.65rem;
    border-radius: 6px;
    background: var(--mpt-surface-subtle);
    color: var(--mpt-text-secondary);
    border: 1px solid var(--mpt-border);
}

.mpt-hero-title {
    font-size: 1.5rem;
    font-weight: 800;
    color: var(--mpt-text-primary);
    margin: 0;
    letter-spacing: -0.02em;
    line-height: 1.25;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.65rem;
}

.mpt-master-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 1.15rem;
    font-weight: 800;
    padding: 0.22rem 0.7rem;
    border-radius: 8px;
    background: rgba(37, 99, 235, 0.09);
    color: var(--mpt-accent);
    border: 1px solid rgba(37, 99, 235, 0.22);
    letter-spacing: -0.01em;
}

.mpt-meta-bar {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.65rem 1.25rem;
    margin-top: 0.55rem;
    font-size: 0.84rem;
    color: var(--mpt-text-secondary);
}

.mpt-meta-item {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.mpt-meta-item i {
    color: var(--mpt-accent);
    font-size: 0.85rem;
}

.mpt-header-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.6rem;
    flex-shrink: 0;
}

.mpt-telemetry-strip {
    background: var(--mpt-surface-subtle);
    border-top: 1px solid var(--mpt-border);
    padding: 1rem 1.75rem;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 1rem;
}

.mpt-telemetry-cell {
    min-width: 0;
    padding-right: 0.75rem;
    border-right: 1px solid var(--mpt-border);
}

.mpt-telemetry-cell:last-child {
    border-right: none;
    padding-right: 0;
}

.mpt-telemetry-label {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--mpt-text-muted);
    margin-bottom: 0.2rem;
}

.mpt-telemetry-value {
    font-size: 0.875rem;
    font-weight: 700;
    color: var(--mpt-text-primary);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

@media (max-width: 991.98px) {
    .mpt-telemetry-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .mpt-telemetry-cell:nth-child(2n) {
        border-right: none;
    }
}

@media (max-width: 575.98px) {
    .mpt-header-top { padding: 1.15rem 1rem; }
    .mpt-telemetry-strip { padding: 0.9rem 1rem; grid-template-columns: 1fr; }
    .mpt-telemetry-cell { border-right: none; padding-right: 0; }
    .mpt-header-actions { width: 100%; }
    .mpt-header-actions .btn-mpt-slate,
    .mpt-header-actions .btn-mpt-primary,
    .mpt-header-actions .btn-mpt-danger-outline,
    .mpt-header-actions .btn-mpt-success { width: 100%; justify-content: center; }
}

/* ==========================================================================
   2. BUTTON SYSTEM
   ========================================================================== */
.btn-mpt-slate {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: var(--mpt-surface-subtle);
    color: var(--mpt-text-secondary) !important;
    font-size: 0.84rem;
    font-weight: 600;
    padding: 0.62rem 1.05rem;
    border-radius: 10px;
    border: 1px solid var(--mpt-border);
    text-decoration: none;
    transition: all 0.2s ease;
    white-space: nowrap;
    cursor: pointer;
}

.btn-mpt-slate:hover {
    background: var(--mpt-surface-hover);
    color: var(--mpt-text-primary) !important;
    transform: translateY(-1px);
}

.btn-mpt-primary {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);
    color: #FFFFFF !important;
    font-size: 0.85rem;
    font-weight: 600;
    padding: 0.66rem 1.2rem;
    border-radius: 10px;
    border: none;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(15, 30, 77, 0.22);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
    cursor: pointer;
}

.btn-mpt-primary:hover {
    background: linear-gradient(135deg, #1E3A8A 0%, #2563EB 100%);
    box-shadow: 0 6px 18px rgba(37, 99, 235, 0.35);
    transform: translateY(-1px);
    color: #FFFFFF !important;
}

body[data-theme-version="dark"] .btn-mpt-primary {
    background: linear-gradient(135deg, #1D4ED8 0%, #2563EB 100%);
    box-shadow: 0 4px 14px rgba(37, 99, 235, 0.3);
}

.btn-mpt-danger-outline {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(220, 38, 38, 0.06);
    color: #DC2626 !important;
    font-size: 0.84rem;
    font-weight: 600;
    padding: 0.62rem 1.05rem;
    border-radius: 10px;
    border: 1px solid rgba(220, 38, 38, 0.28);
    transition: all 0.2s ease;
    white-space: nowrap;
    cursor: pointer;
}

.btn-mpt-danger-outline:hover {
    background: #DC2626;
    color: #FFFFFF !important;
    border-color: #DC2626;
    transform: translateY(-1px);
}

body[data-theme-version="dark"] .btn-mpt-danger-outline {
    background: rgba(239, 68, 68, 0.12);
    color: #FCA5A5 !important;
    border-color: rgba(239, 68, 68, 0.35);
}

body[data-theme-version="dark"] .btn-mpt-danger-outline:hover {
    background: #DC2626;
    color: #FFFFFF !important;
}

.btn-mpt-success {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
    background: rgba(5, 150, 105, 0.08);
    color: #059669 !important;
    font-size: 0.84rem;
    font-weight: 600;
    padding: 0.62rem 1.05rem;
    border-radius: 10px;
    border: 1px solid rgba(5, 150, 105, 0.28);
    transition: all 0.2s ease;
    white-space: nowrap;
    cursor: pointer;
}

.btn-mpt-success.is-urgent,
.btn-mpt-success:hover {
    background: linear-gradient(135deg, #059669 0%, #10B981 100%);
    color: #FFFFFF !important;
    border-color: #059669;
    box-shadow: 0 4px 12px rgba(5, 150, 105, 0.28);
    transform: translateY(-1px);
}

body[data-theme-version="dark"] .btn-mpt-success {
    background: rgba(52, 211, 153, 0.12);
    color: #6EE7B7 !important;
    border-color: rgba(52, 211, 153, 0.32);
}

body[data-theme-version="dark"] .btn-mpt-success.is-urgent,
body[data-theme-version="dark"] .btn-mpt-success:hover {
    color: #FFFFFF !important;
}

/* ==========================================================================
   3. BENTO KPI METRIC CARDS
   ========================================================================== */
.mpt-kpi-card {
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    border-radius: 14px;
    padding: 1.2rem 1.3rem;
    box-shadow: var(--mpt-shadow-card);
    position: relative;
    overflow: hidden;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    align-items: center;
    gap: 1rem;
}

.mpt-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--mpt-shadow-hover);
    border-color: rgba(37, 99, 235, 0.32);
}

.mpt-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background: var(--kpi-accent);
}

.mpt-kpi-icon {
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

.mpt-kpi-info {
    flex: 1;
    min-width: 0;
}

.mpt-kpi-label {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--mpt-text-muted);
    margin-bottom: 0.2rem;
}

.mpt-kpi-value {
    font-size: 1.28rem;
    font-weight: 800;
    color: var(--mpt-text-primary);
    line-height: 1.25;
    margin: 0;
    letter-spacing: -0.015em;
    font-variant-numeric: tabular-nums;
}

.mpt-kpi-sub {
    font-size: 0.76rem;
    color: var(--mpt-text-secondary);
    margin-top: 0.2rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.mpt-kpi-stage {
    --kpi-accent: linear-gradient(90deg, #0F1E4D 0%, #2563EB 100%);
    --kpi-bg: rgba(37, 99, 235, 0.10);
    --kpi-color: #2563EB;
}
body[data-theme-version="dark"] .mpt-kpi-stage {
    --kpi-bg: rgba(96, 165, 250, 0.16);
    --kpi-color: #93C5FD;
}

.mpt-kpi-status-progress {
    --kpi-accent: linear-gradient(90deg, #2563EB 0%, #38BDF8 100%);
    --kpi-bg: rgba(37, 99, 235, 0.10);
    --kpi-color: #2563EB;
}
.mpt-kpi-status-returned {
    --kpi-accent: linear-gradient(90deg, #DC2626 0%, #F87171 100%);
    --kpi-bg: rgba(220, 38, 38, 0.11);
    --kpi-color: #DC2626;
}
.mpt-kpi-status-completed {
    --kpi-accent: linear-gradient(90deg, #059669 0%, #34D399 100%);
    --kpi-bg: rgba(5, 150, 105, 0.11);
    --kpi-color: #059669;
}

.mpt-kpi-duration {
    --kpi-accent: linear-gradient(90deg, #0891B2 0%, #22D3EE 100%);
    --kpi-bg: rgba(8, 145, 178, 0.10);
    --kpi-color: #0891B2;
}
body[data-theme-version="dark"] .mpt-kpi-duration {
    --kpi-bg: rgba(34, 211, 238, 0.15);
    --kpi-color: #67E8F9;
}

.mpt-kpi-audit {
    --kpi-accent: linear-gradient(90deg, #D97706 0%, #FBBF24 100%);
    --kpi-bg: rgba(217, 119, 6, 0.10);
    --kpi-color: #D97706;
}
body[data-theme-version="dark"] .mpt-kpi-audit {
    --kpi-bg: rgba(251, 191, 36, 0.15);
    --kpi-color: #FCD34D;
}

/* ==========================================================================
   4. PROMINENT RETURNED FOR CORRECTION BANNER
   ========================================================================== */
.mpt-return-banner {
    border-radius: 16px;
    background: linear-gradient(135deg, #7F1D1D 0%, #991B1B 52%, #DC2626 100%);
    color: #FFFFFF;
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-left: 6px solid #FCA5A5;
    box-shadow: 0 12px 28px -6px rgba(153, 27, 27, 0.35);
    padding: 1.4rem 1.65rem;
    margin-bottom: 1.5rem;
}

.mpt-return-emblem {
    width: 54px;
    height: 54px;
    min-width: 54px;
    border-radius: 14px;
    background: rgba(255, 255, 255, 0.96);
    color: #DC2626;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.55rem;
    box-shadow: 0 6px 14px rgba(0, 0, 0, 0.22);
}

.mpt-return-well {
    background: rgba(0, 0, 0, 0.24);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 12px;
    padding: 0.9rem 1.1rem;
    font-size: 0.9rem;
}

/* ==========================================================================
   5. ENTERPRISE SECTION CARDS & HEADERS
   ========================================================================== */
.mpt-card {
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    border-radius: 16px;
    box-shadow: var(--mpt-shadow-card);
    overflow: hidden;
    margin-bottom: 1.5rem;
}

.mpt-card-header {
    background: var(--mpt-surface-subtle);
    border-bottom: 1px solid var(--mpt-border);
    padding: 1.15rem 1.5rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.85rem;
}

.mpt-card-title {
    font-size: 1.02rem;
    font-weight: 700;
    color: var(--mpt-text-primary);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.6rem;
}

.mpt-card-subtitle {
    font-size: 0.8125rem;
    color: var(--mpt-text-muted);
    margin-top: 0.15rem;
}

.mpt-count-badge {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    background: var(--mpt-surface);
    color: var(--mpt-text-primary);
    border: 1px solid var(--mpt-border);
    border-radius: 8px;
    padding: 0.35rem 0.8rem;
    font-size: 0.78rem;
    font-weight: 700;
}

/* ==========================================================================
   6. 7-STAGE STATUTORY PIPELINE STEPPER
   ========================================================================== */
.mpt-stepper-grid-7 {
    display: grid;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 0.75rem;
}
.mpt-step-card.step-ready { border-color: #f59e0b !important; background: #fffbeb; }
body[data-theme-version="dark"] .mpt-step-card.step-ready { background: rgba(245, 158, 11, .08); }

@media (max-width: 1400px) {
    .mpt-stepper-grid-7 {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}

@media (max-width: 991px) {
    .mpt-stepper-grid-7 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575px) {
    .mpt-stepper-grid-7 {
        grid-template-columns: 1fr;
    }
}

.mpt-legend-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}

.mpt-step-card {
    border-radius: 14px;
    padding: 1rem 0.75rem;
    background: var(--mpt-surface);
    border: 1.5px solid var(--mpt-border);
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    text-align: center;
    position: relative;
}

.mpt-step-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--mpt-shadow-hover);
}

.mpt-step-card.step-completed {
    border-color: #10B981;
    background: var(--mpt-step-completed-bg);
}

.mpt-step-card.step-active {
    border-color: #2563EB;
    background: var(--mpt-step-active-bg);
    box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
}

.mpt-step-card.step-returned {
    border-color: #DC2626;
    background: var(--mpt-step-returned-bg);
    box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.14);
    animation: mptPulseReturn 2.2s infinite;
}

@keyframes mptPulseReturn {
    0%, 100% { box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.16); }
    50% { box-shadow: 0 0 0 6px rgba(220, 38, 38, 0.05); }
}

.mpt-step-card.step-bypassed {
    border-style: dashed;
    border-color: var(--mpt-border);
    background: var(--mpt-surface-subtle);
    opacity: 0.9;
}

.mpt-step-card.step-upcoming {
    border-style: dashed;
    background: var(--mpt-step-upcoming-bg);
}

.mpt-step-bubble {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    margin: 0.35rem auto 0.65rem;
    color: #FFFFFF;
}

.step-completed .mpt-step-bubble { background: linear-gradient(135deg, #059669 0%, #10B981 100%); }
.step-active .mpt-step-bubble { background: linear-gradient(135deg, #0F1E4D 0%, #2563EB 100%); }
.step-returned .mpt-step-bubble { background: linear-gradient(135deg, #991B1B 0%, #DC2626 100%); }
.step-bypassed .mpt-step-bubble { background: #64748B; opacity: 0.65; }
.step-upcoming .mpt-step-bubble { background: #64748B; opacity: 0.75; }

.mpt-step-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--mpt-text-primary);
    margin-bottom: 0.25rem;
    min-height: 34px;
    display: flex;
    align-items: center;
    justify-content: center;
    line-height: 1.2;
}

.mpt-step-desc {
    font-size: 0.7rem;
    color: var(--mpt-text-muted);
    min-height: 28px;
    margin-bottom: 0.5rem;
    line-height: 1.25;
}

.mpt-step-appbox {
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    border-radius: 8px;
    padding: 0.35rem 0.5rem;
    font-size: 0.72rem;
    color: var(--mpt-text-secondary);
    margin-bottom: 0.45rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
}

.mpt-step-appbox strong {
    color: var(--mpt-text-primary);
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
}

.mpt-dept-code-chip {
    background: var(--mpt-surface);
    color: var(--mpt-text-secondary);
    border: 1px solid var(--mpt-border);
    font-size: 0.66rem;
    font-weight: 700;
    padding: 0.18rem 0.45rem;
    border-radius: 5px;
    letter-spacing: 0.04em;
}

/* ==========================================================================
   7. CONTROL HUB & GUARANTEE ITEMS & VAULT CARDS
   ========================================================================== */
.mpt-control-hub {
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    border-radius: 16px;
    box-shadow: var(--mpt-shadow-card);
    padding: 1.1rem 1.45rem;
    margin-bottom: 1.5rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
}

.mpt-guarantee-item {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.85rem;
    padding: 0.85rem 1rem;
    border-radius: 12px;
    background: var(--mpt-surface-subtle);
    border: 1px solid var(--mpt-border);
}

.mpt-guarantee-item + .mpt-guarantee-item {
    margin-top: 0.65rem;
}

.mpt-vault-card {
    border-radius: 14px;
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    padding: 1.1rem 1.15rem;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.mpt-vault-card:hover {
    transform: translateY(-2px);
    box-shadow: var(--mpt-shadow-hover);
}

.mpt-vault-card.is-unlinked {
    border-style: dashed;
    background: var(--mpt-surface-subtle);
}

.vault-accent-LA      { border-left: 4px solid #1E40AF !important; }
.vault-accent-MP      { border-left: 4px solid #B45309 !important; }
.vault-accent-ENV     { border-left: 4px solid #0F766E !important; }
.vault-accent-PPT     { border-left: 4px solid #6D28D9 !important; }
.vault-accent-EC-CERT { border-left: 4px solid #059669 !important; }
.vault-accent-DGPS    { border-left: 4px solid #047857 !important; }
.vault-accent-DRN     { border-left: 4px solid #0891B2 !important; }

.mpt-vault-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.24rem 0.6rem;
    border-radius: 6px;
    font-size: 0.69rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
}

.pill-LA      { background: rgba(30, 64, 175, 0.10); color: #1E40AF; border: 1px solid rgba(30, 64, 175, 0.22); }
.pill-MP      { background: rgba(180, 83, 9, 0.10); color: #B45309; border: 1px solid rgba(180, 83, 9, 0.22); }
.pill-ENV     { background: rgba(15, 118, 110, 0.10); color: #0F766E; border: 1px solid rgba(15, 118, 110, 0.22); }
.pill-PPT     { background: rgba(109, 40, 217, 0.10); color: #6D28D9; border: 1px solid rgba(109, 40, 217, 0.22); }
.pill-EC-CERT { background: rgba(5, 150, 105, 0.10); color: #059669; border: 1px solid rgba(5, 150, 105, 0.22); }
.pill-DGPS    { background: rgba(4, 120, 87, 0.10); color: #047857; border: 1px solid rgba(4, 120, 87, 0.22); }
.pill-DRN     { background: rgba(8, 145, 178, 0.10); color: #0891B2; border: 1px solid rgba(8, 145, 178, 0.22); }

body[data-theme-version="dark"] .pill-LA      { color: #93C5FD; border-color: rgba(147, 197, 253, 0.28); }
body[data-theme-version="dark"] .pill-MP      { color: #FCD34D; border-color: rgba(252, 211, 77, 0.28); }
body[data-theme-version="dark"] .pill-ENV     { color: #5EEAD4; border-color: rgba(94, 234, 212, 0.28); }
body[data-theme-version="dark"] .pill-PPT     { color: #C4B5FD; border-color: rgba(196, 181, 253, 0.28); }
body[data-theme-version="dark"] .pill-EC-CERT { color: #6EE7B7; border-color: rgba(110, 231, 183, 0.28); }
body[data-theme-version="dark"] .pill-DGPS    { color: #6EE7B7; border-color: rgba(110, 231, 183, 0.28); }
body[data-theme-version="dark"] .pill-DRN     { color: #67E8F9; border-color: rgba(103, 232, 249, 0.28); }

.mpt-vault-meta {
    background: var(--mpt-surface-subtle);
    border: 1px solid var(--mpt-border);
    border-radius: 10px;
    padding: 0.65rem 0.8rem;
    font-size: 0.76rem;
    margin-bottom: 0.75rem;
}

/* ==========================================================================
   7.5. APPLICATION DOCUMENTS VAULT (DEPARTMENT-WISE)
   ========================================================================== */
.mpt-doc-panel {
    background: var(--mpt-surface);
    border: 1px solid var(--mpt-border);
    border-radius: 14px;
    margin-bottom: 1.25rem;
    overflow: hidden;
    transition: all 0.2s ease;
}

.mpt-doc-panel:hover {
    box-shadow: var(--mpt-shadow-card);
}

.mpt-doc-panel-header {
    padding: 0.95rem 1.35rem;
    background: var(--mpt-surface-subtle);
    border-bottom: 1px solid var(--mpt-border);
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.mpt-doc-row {
    transition: background 0.15s ease;
}

.mpt-doc-row:hover {
    background: var(--mpt-row-hover);
}

.mpt-doc-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.15rem;
    flex-shrink: 0;
}

.mpt-doc-icon-pdf   { background: rgba(220, 38, 38, 0.10); color: #DC2626; border: 1px solid rgba(220, 38, 38, 0.2); }
.mpt-doc-icon-img   { background: rgba(2, 132, 199, 0.10); color: #0284C7; border: 1px solid rgba(2, 132, 199, 0.2); }
.mpt-doc-icon-zip   { background: rgba(217, 119, 6, 0.10); color: #D97706; border: 1px solid rgba(217, 119, 6, 0.2); }
.mpt-doc-icon-cad   { background: rgba(16, 185, 129, 0.10); color: #10B981; border: 1px solid rgba(16, 185, 129, 0.2); }
.mpt-doc-icon-video { background: rgba(124, 58, 237, 0.10); color: #7C3AED; border: 1px solid rgba(124, 58, 237, 0.2); }
.mpt-doc-icon-doc   { background: rgba(59, 130, 246, 0.10); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.2); }

body[data-theme-version="dark"] .mpt-doc-icon-pdf   { color: #F87171; border-color: rgba(248, 113, 113, 0.3); }
body[data-theme-version="dark"] .mpt-doc-icon-img   { color: #38BDF8; border-color: rgba(56, 189, 248, 0.3); }
body[data-theme-version="dark"] .mpt-doc-icon-zip   { color: #FBBF24; border-color: rgba(251, 191, 36, 0.3); }
body[data-theme-version="dark"] .mpt-doc-icon-cad   { color: #34D399; border-color: rgba(52, 211, 153, 0.3); }
body[data-theme-version="dark"] .mpt-doc-icon-video { color: #A78BFA; border-color: rgba(167, 139, 250, 0.3); }
body[data-theme-version="dark"] .mpt-doc-icon-doc   { color: #60A5FA; border-color: rgba(96, 165, 250, 0.3); }

.mpt-filename-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.76rem;
    color: var(--mpt-text-secondary);
    background: var(--mpt-surface-subtle);
    padding: 0.2rem 0.45rem;
    border-radius: 5px;
    border: 1px solid var(--mpt-border);
    display: inline-block;
    max-width: 260px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    vertical-align: middle;
}

.mpt-empty-docs-box {
    padding: 2.25rem 1.5rem;
    text-align: center;
    background: var(--mpt-surface-subtle);
    border: 1.5px dashed var(--mpt-border);
    border-radius: 12px;
}

/* ==========================================================================
   8. TABLES, TOOLBAR & INSTANT FILTER PILLS
   ========================================================================== */
.mpt-toolbar {
    padding: 0.95rem 1.5rem;
    border-bottom: 1px solid var(--mpt-border);
    background: var(--mpt-surface);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.85rem;
}

.mpt-quick-tabs {
    display: inline-flex;
    background: var(--mpt-surface-subtle);
    border: 1px solid var(--mpt-border);
    padding: 3px;
    border-radius: 10px;
    gap: 3px;
    flex-wrap: wrap;
}

.mpt-tab-pill {
    background: transparent;
    border: none;
    color: var(--mpt-text-secondary);
    font-size: 0.79rem;
    font-weight: 600;
    padding: 0.42rem 0.8rem;
    border-radius: 7px;
    cursor: pointer;
    transition: all 0.15s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}

.mpt-tab-pill:hover {
    color: var(--mpt-text-primary);
    background: var(--mpt-surface-hover);
}

.mpt-tab-pill.active {
    background: #0F1E4D;
    color: #FFFFFF !important;
    box-shadow: 0 2px 6px rgba(15, 30, 77, 0.2);
}

body[data-theme-version="dark"] .mpt-tab-pill.active {
    background: #2563EB;
}

.mpt-tab-count {
    font-size: 0.68rem;
    font-weight: 700;
    padding: 0.1rem 0.42rem;
    border-radius: 999px;
    background: rgba(15, 23, 42, 0.08);
}

.mpt-tab-pill.active .mpt-tab-count {
    background: rgba(255, 255, 255, 0.24);
    color: #FFFFFF;
}

.mpt-search-box {
    position: relative;
    min-width: 240px;
    flex: 0 1 320px;
}

.mpt-search-box i {
    position: absolute;
    left: 0.85rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--mpt-text-muted);
    font-size: 0.85rem;
    pointer-events: none;
}

.mpt-search-input {
    width: 100%;
    padding: 0.48rem 0.85rem 0.48rem 2.25rem;
    border-radius: 9px;
    border: 1px solid var(--mpt-border);
    background: var(--mpt-surface-subtle);
    color: var(--mpt-text-primary);
    font-size: 0.83rem;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.mpt-search-input:focus {
    border-color: var(--mpt-accent);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
    background: var(--mpt-surface);
}

.mpt-table {
    width: 100%;
    margin-bottom: 0;
    color: var(--mpt-text-primary);
}

.mpt-table th {
    background: var(--mpt-table-head);
    border-bottom: 1px solid var(--mpt-border);
    padding: 0.85rem 1rem;
    font-size: 0.71rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    color: var(--mpt-text-muted);
    font-weight: 700;
    white-space: nowrap;
}

.mpt-table td {
    padding: 0.95rem 1rem;
    border-bottom: 1px solid var(--mpt-border-subtle);
    vertical-align: middle;
    color: var(--mpt-text-primary);
}

.mpt-table tbody tr {
    transition: background-color 0.15s ease;
}

.mpt-table tbody tr:hover {
    background-color: var(--mpt-row-hover);
}

.mpt-table tbody tr.audit-row-return td {
    background-color: var(--mpt-return-row-bg);
}

.mpt-table tbody tr.audit-row-return:hover td {
    background-color: var(--mpt-return-row-hover);
}

.mpt-dept-vector-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.22rem 0.55rem;
    border-radius: 6px;
    background: var(--mpt-surface-subtle);
    border: 1px solid var(--mpt-border);
    color: var(--mpt-text-primary);
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
}

.mpt-badge-slate {
    background: var(--mpt-surface-subtle);
    color: var(--mpt-text-secondary);
    border: 1px solid var(--mpt-border);
    font-weight: 600;
}

/* ==========================================================================
   9. DARK-MODE MODAL & TEXT HARMONIZATION
   ========================================================================== */
.mpt-modal-content {
    border-radius: 18px;
    overflow: hidden;
    border: 1px solid var(--mpt-border);
    background: var(--mpt-surface);
    color: var(--mpt-text-primary);
}

.mpt-modal-footer {
    background: var(--mpt-surface-subtle);
    border-top: 1px solid var(--mpt-border);
}

.mpt-modal-content .form-label {
    color: var(--mpt-text-primary);
}

.mpt-modal-content .form-control,
.mpt-modal-content .form-select {
    background-color: var(--mpt-surface-subtle);
    border-color: var(--mpt-border);
    color: var(--mpt-text-primary);
    border-radius: 9px;
}

.mpt-modal-content .form-control:focus,
.mpt-modal-content .form-select:focus {
    background-color: var(--mpt-surface);
    border-color: var(--mpt-accent);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.14);
}

@media screen {
    :is(.mpt-container, .mpt-timeline-modal) {
        --mpt-inset: clamp(.85rem, 2vw, 1.35rem);
        --mpt-gap: clamp(.65rem, 1.5vw, 1rem);
        --mpt-wash: linear-gradient(125deg, rgb(45 212 191 / .13), rgb(167 139 250 / .16));
        --mpt-mint: #def5ee;
        --mpt-mint-ink: #0f6656;
        --mpt-lavender: #eae5ff;
        --mpt-lavender-ink: #4930a3;
        --mpt-focus: #7862cd;
        --mpt-row-hover: rgb(167 139 250 / .1);
    }

    body[data-theme-version="dark"] :is(.mpt-container, .mpt-timeline-modal) {
        --mpt-mint: #20443c;
        --mpt-mint-ink: #99f6e4;
        --mpt-lavender: #392d55;
        --mpt-lavender-ink: #ddd6fe;
        --mpt-focus: #b7a6ff;
    }

    .mpt-container { padding-inline: var(--mpt-inset); }
    .mpt-container :is(.mpt-header-suite, .mpt-card-header, .mpt-doc-panel-header) {
        background: var(--mpt-wash), var(--mpt-surface);
    }
    .mpt-container :is(.mpt-header-top, .mpt-telemetry-strip, .mpt-card-header, .mpt-doc-panel-header, .mpt-vault-body) {
        padding: var(--mpt-inset);
    }
    .mpt-container :is(.mpt-header-top, .mpt-card-header, .mpt-doc-panel-header) { gap: var(--mpt-gap); }
    .mpt-container .mpt-brand-icon {
        background: var(--mpt-lavender);
        color: var(--mpt-lavender-ink);
        box-shadow: var(--mpt-shadow-card);
    }
    .mpt-container :is(.mpt-kpi-card, .mpt-vault-card) {
        background: radial-gradient(ellipse at top right, rgb(45 212 191 / .15), transparent 65%), var(--mpt-surface);
        padding: var(--mpt-inset);
    }
    .mpt-container .mpt-vault-card.is-unlinked {
        background: var(--mpt-surface-subtle);
    }
    .mpt-container :is(.mpt-kpi-card, .mpt-vault-card, .mpt-step-card, .mpt-doc-panel):hover {
        border-color: var(--mpt-focus);
        box-shadow: var(--mpt-shadow-hover);
    }
    .mpt-container #vault { scroll-margin-block-start: 7rem; }
    #documentsVaultCard .mpt-toolbar {
        padding: var(--mpt-inset);
        gap: var(--mpt-gap);
        background: var(--mpt-surface-subtle);
    }
    #documentsVaultCard :is(.mpt-tab-pill.active, #docVisibilityToggle .btn.active) {
        background: var(--mpt-lavender);
        color: var(--mpt-lavender-ink) !important;
        border-color: var(--mpt-focus);
        box-shadow: none;
    }
    #documentsVaultCard .mpt-tab-pill.active .mpt-tab-count {
        background: var(--mpt-surface);
        color: var(--mpt-lavender-ink);
    }
    #documentsVaultCard .mpt-search-box { min-width: 0; }
    #documentsVaultCard .mpt-search-input {
        min-height: 40px;
        background: var(--mpt-surface);
    }
    #documentsVaultCard .mpt-table th {
        background: var(--mpt-lavender);
        color: var(--mpt-lavender-ink);
    }
    #documentsVaultCard .mpt-table td { padding-block: .65rem; }
    #documentsVaultCard .mpt-doc-panel:last-child { margin-bottom: 0; }
    #documentsVaultCard .mpt-doc-actions .btn {
        display: inline-grid;
        place-items: center;
        min-width: 36px;
        min-height: 36px;
        background: var(--mpt-surface);
        color: var(--mpt-lavender-ink);
        border-color: var(--mpt-border);
    }
    #documentsVaultCard .mpt-doc-actions .btn:hover { background: var(--mpt-lavender); }
    #docPreviewLightboxModal :is(.modal-header, .modal-footer) {
        background: var(--mpt-wash), var(--mpt-surface) !important;
        border-color: var(--mpt-border) !important;
        padding: var(--mpt-inset) !important;
        gap: var(--mpt-gap);
    }
    #docPreviewLightboxModal .modal-title { color: var(--mpt-text-primary) !important; }
    body[data-theme-version="dark"] #docPreviewLightboxModal .btn-close { filter: invert(1); }
    :is(.mpt-container, .mpt-timeline-modal) :is(button, a, input):focus-visible {
        outline: 2px solid var(--mpt-focus);
        outline-offset: 2px;
    }

    @media (max-width: 575.98px) {
        #documentsVaultCard .mpt-doc-controls { width: 100%; }
        #documentsVaultCard .mpt-search-box { flex-basis: 100%; }
    }
}

@media screen and (prefers-reduced-motion: no-preference) {
    .mpt-container :is(.mpt-kpi-card, .mpt-vault-card, .mpt-step-card, .mpt-doc-panel),
    :is(.mpt-container, .mpt-timeline-modal) :is(.btn, .btn-close, .btn-mpt-slate, .btn-mpt-primary, .btn-mpt-success, .btn-mpt-danger-outline, .mpt-tab-pill) {
        position: relative;
    }

    .mpt-container :is(.mpt-kpi-card, .mpt-vault-card, .mpt-step-card, .mpt-doc-panel)::after,
    :is(.mpt-container, .mpt-timeline-modal) :is(.btn, .btn-close, .btn-mpt-slate, .btn-mpt-primary, .btn-mpt-success, .btn-mpt-danger-outline, .mpt-tab-pill):not(:disabled, .disabled, [aria-disabled="true"])::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: inherit;
        pointer-events: none;
        background: var(--hover-light-gradient) var(--hover-light-start) / var(--hover-light-width) 100% no-repeat;
        opacity: .4;
    }

    .mpt-container :is(.mpt-kpi-card, .mpt-vault-card, .mpt-step-card, .mpt-doc-panel):is(:hover, :focus-within)::after,
    :is(.mpt-container, .mpt-timeline-modal) :is(.btn, .btn-close, .btn-mpt-slate, .btn-mpt-primary, .btn-mpt-success, .btn-mpt-danger-outline, .mpt-tab-pill):is(:hover, :focus-visible)::before {
        background-position: var(--hover-light-end);
        animation: hover-light-enter var(--hover-light-motion);
    }
}
</style>

@php
    $statusBadge = $master->status_badge;
    $stageLabel  = $master->stage_label;
    $isReturned  = $master->isReturnedForCorrection();
    $latestReturn = $isReturned ? $master->movements->first(fn($m) => $m->isReturn()) : null;

    $stageRanks = [
        'lease'          => 1,
        'mining'         => 2,
        'mining_plan'    => 2,
        'environment'    => 3,
        'ec'             => 3,
        'ppt'            => 4,
        'ec_certificate' => 5,
        'ec_cert'        => 5,
        'survey_dgps'    => 6,
        'dgps'           => 6,
        'survey_drone'   => 7,
        'drone'          => 7,
        'survey'         => 6,
        'completed'      => 8,
    ];
    $activeRank = $stageRanks[$master->current_stage] ?? 1;

    $ecCertModel = $departments['ec_certificate']['model'] ?? null;
    $ecCertNo    = $departments['ec_certificate']['no'] ?? null;
    if ($ecCertNo === 'Pending' || $ecCertNo === 'Not Initiated') {
        $ecCertNo = null;
    }

    $pipelineNodes = [
        [
            'key'         => 'lease',
            'rank'        => 1,
            'title'       => 'Lease Application',
            'dept_code'   => 'LA',
            'app_number'  => $master->leaseApplication?->application_no ?? ($master->lease_application_id ? 'LA-' . $master->lease_application_id : null),
            'has_model'   => !is_null($master->leaseApplication),
            'url'         => $master->lease_application_id ? route('viewapplication', ['id' => $master->lease_application_id]) : null,
            'icon'        => 'bi-file-earmark-text-fill',
            'description' => 'Concession & parcellation',
        ],
        [
            'key'         => 'mining',
            'rank'        => 2,
            'title'       => 'Mining Plan',
            'dept_code'   => 'MP',
            'app_number'  => $master->miningApplication?->application_no ?? $master->miningApplication?->application_number ?? ($master->mining_application_id ? 'MP-' . $master->mining_application_id : null),
            'has_model'   => !is_null($master->miningApplication),
            'url'         => $master->mining_application_id ? route('projectfolder', ['id' => $master->mining_application_id]) : null,
            'icon'        => 'bi-hammer',
            'description' => 'RQP scheme & production plan',
        ],
        [
            'key'         => 'environment',
            'rank'        => 3,
            'title'       => 'Environmental Clearance',
            'dept_code'   => 'ENV',
            'app_number'  => $master->environmentProject?->project_code ?? ($master->environment_project_id ? 'ENV-' . $master->environment_project_id : null),
            'has_model'   => !is_null($master->environmentProject),
            'url'         => $master->environment_project_id ? route('eviron.show', $master->environment_project_id) : null,
            'icon'        => 'bi-tree-fill',
            'description' => 'SEIAA / DEIAA baseline reports',
        ],
        [
            'key'         => 'ppt',
            'rank'        => 4,
            'title'       => 'PPT Presentation',
            'dept_code'   => 'PPT',
            'app_number'  => $master->pptApplication?->application_no ?? ($master->ppt_application_id ? 'PPT-' . $master->ppt_application_id : null),
            'has_model'   => !is_null($master->pptApplication),
            'url'         => $master->ppt_application_id ? route('ppt-department.show', $master->ppt_application_id) : null,
            'icon'        => 'bi-easel-fill',
            'description' => 'SEAC technical presentation',
        ],
        [
            'key'         => 'ec_certificate',
            'rank'        => 5,
            'title'       => 'EC Certificate',
            'dept_code'   => 'EC-CERT',
            'app_number'  => $ecCertModel?->ec_ref_no ?? $ecCertModel?->parivesh_app_no ?? $ecCertNo,
            'has_model'   => !is_null($ecCertModel),
            'url'         => $ecCertModel ? route('ec-certificate.show', $ecCertModel->id) : route('ec-certificate.index'),
            'icon'        => 'bi-patch-check-fill',
            'description' => 'SEIAA clearance certificate',
        ],
        [
            'key'         => 'ec_compliance',
            'rank'        => 5.5,
            'title'       => 'EC Compliance',
            'dept_code'   => 'HYC',
            'app_number'  => $ecCompliance?->compliance_no,
            'has_model'   => !is_null($ecCompliance),
            'url'         => $ecCompliance ? route('ec-compliance.show', $ecCompliance->id) : ($ecCertModel ? route('ec-compliance.step', ['step' => 1, 'new' => 1, 'ec_id' => $ecCertModel->id]) : null),
            'icon'        => 'bi-clipboard2-check-fill',
            'description' => 'Half-yearly EC compliance',
        ],
        [
            'key'         => 'survey_dgps',
            'rank'        => 6,
            'title'       => 'DGPS Land Survey',
            'dept_code'   => 'DGPS',
            'app_number'  => $master->dgpsSurvey?->survey_no ?? $master->dgpsSurvey?->application_number ?? ($master->dgps_survey_id ? 'DGPS-' . $master->dgps_survey_id : null),
            'has_model'   => !is_null($master->dgpsSurvey),
            'url'         => $master->dgps_survey_id ? route('dgps-survey.show', $master->dgps_survey_id) : null,
            'icon'        => 'bi-geo-alt-fill',
            'description' => 'Boundary & demarcation',
        ],
        [
            'key'         => 'survey_drone',
            'rank'        => 7,
            'title'       => 'Drone Survey',
            'dept_code'   => 'DRN',
            'app_number'  => $master->droneSurvey?->survey_no ?? $master->droneSurvey?->application_number ?? ($master->drone_survey_id ? 'DRN-' . $master->drone_survey_id : null),
            'has_model'   => !is_null($master->droneSurvey),
            'url'         => $master->drone_survey_id ? route('drone-survey.show', $master->drone_survey_id) : null,
            'icon'        => 'bi-camera-video-fill',
            'description' => 'Photogrammetry & volumetric',
        ],
    ];

    // Real state of each department record (same rules as Customer 360):
    // completed / in_progress / ready / null (no record yet)
    $envP = $master->environmentProject;
    $recordState = [
        'lease'          => $master->leaseApplication ? ($master->leaseApplication->status === 'approved' ? 'completed' : 'in_progress') : null,
        'mining'         => $master->miningApplication ? ($master->miningApplication->status === 'approved' ? 'completed' : 'in_progress') : null,
        'environment'    => $envP ? (($envP->status === 'approved' || $ecCertModel) ? 'completed' : 'in_progress') : null,
        'ppt'            => $master->pptApplication ? (in_array(strtolower((string) $master->pptApplication->status), ['approved', 'completed'], true) ? 'completed' : 'in_progress') : ($envP ? 'ready' : null),
        'ec_certificate' => $ecCertModel ? 'completed' : ($envP && $envP->status === 'approved' ? 'ready' : null),
        'ec_compliance'  => $ecCompliance ? (in_array(strtolower((string) $ecCompliance->status), ['completed', 'uploaded_to_parivesh'], true) ? 'completed' : 'in_progress') : ($ecCertModel ? 'ready' : null),
        // DGPS is done once it is completed or has been handed over to a Drone survey
        'survey_dgps'    => $master->dgpsSurvey ? ((in_array(strtolower((string) $master->dgpsSurvey->survey_status), ['completed', 'verified'], true) || $master->droneSurvey) ? 'completed' : 'in_progress') : null,
        'survey_drone'   => $master->droneSurvey ? (in_array(strtolower((string) $master->droneSurvey->survey_status), ['completed', 'verified', 'deliverables_ready', 'report_signed'], true) ? 'completed' : 'in_progress') : null,
    ];

    $pipelineNodes = array_values(array_filter($pipelineNodes, fn ($node) => !in_array($node['key'], $hiddenStages, true)));
    $movements = $timelineData['movements'];
    $movementDepts = $movements->pluck('from_department')
        ->merge($movements->pluck('to_department'))
        ->filter()
        ->unique()
        ->toArray();
    $totalMovements = $movements->count();
    $returnedCount = $movements->filter(fn($m) => $m->isReturn())->count();
    $resubmittedCount = $movements->filter(fn($m) => $m->isResubmission())->count();
    $forwardedCount = $movements->filter(fn($m) => $m->isForward())->count();

    $kpiStatusTheme = match (true) {
        $isReturned => 'mpt-kpi-status-returned',
        $master->pipeline_status === 'completed' => 'mpt-kpi-status-completed',
        default => 'mpt-kpi-status-progress',
    };
@endphp

<div class="content-body">
    <div class="container-fluid mpt-container">

        {{-- Flash Notification Alerts --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center mb-4 mpt-flash" role="alert" style="border-color: #bbf7d0; background-color: #f0fdf4; color: #166534;">
                <i class="bi bi-check-circle-fill fs-4 me-3 text-success"></i>
                <div class="flex-grow-1">
                    <strong>Success!</strong> {{ session('success') }}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('alert') || session('warning'))
            <div class="alert alert-warning alert-dismissible fade show d-flex align-items-center mb-4 mpt-flash" role="alert" style="border-color: #fed7aa; background-color: #fffbeb; color: #9a3412;">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3 text-warning"></i>
                <div class="flex-grow-1">
                    <strong>Attention Required:</strong> {{ session('alert') ?? session('warning') }}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center mb-4 mpt-flash" role="alert" style="border-color: #fecaca; background-color: #fef2f2; color: #991b1b;">
                <i class="bi bi-x-octagon-fill fs-4 me-3 text-danger"></i>
                <div class="flex-grow-1">
                    <strong>Action Failed:</strong> {{ session('error') }}
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- 1. EXECUTIVE COCKPIT HEADER SUITE --}}
        <div class="mpt-header-suite">
            <div class="mpt-header-top">
                <div class="mpt-header-main">
                    <nav class="mpt-breadcrumb" aria-label="breadcrumb">
                        <a href="{{ route('dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a>
                        <span class="opacity-50">/</span>
                        <a href="{{ route('master-pipeline.index') }}"><i class="bi bi-diagram-3 me-1"></i>Master Pipeline</a>
                        <span class="opacity-50">/</span>
                        <span class="mpt-breadcrumb-current">{{ $master->master_application_id }}</span>
                    </nav>

                    <div class="mpt-title-row">
                        <div class="mpt-brand-icon">
                            <i class="bi bi-diagram-3-fill"></i>
                        </div>
                        <div class="flex-grow-1" style="min-width: 0;">
                            <div class="mpt-eyebrow-strip">
                                <span class="mpt-pill-eyebrow">
                                    <i class="bi bi-award-fill text-warning"></i> UNIVERSAL MASTER PROJECT
                                </span>
                                <span class="mpt-pill-branch">
                                    <i class="bi bi-geo-alt"></i> {{ $master->branch?->branch_name ?? 'Statewide / HQ' }}
                                </span>
                                <span class="badge {{ $statusBadge['class'] }} px-2.5 py-1 fw-bold" style="font-size: 0.72rem; border-radius: 6px;">
                                    <i class="bi {{ $statusBadge['icon'] }} me-1"></i> {{ $statusBadge['label'] }}
                                </span>
                            </div>

                            <h1 class="mpt-hero-title">
                                <span>360° Master Project Timeline</span>
                                <span class="mpt-master-code">{{ $master->master_application_id }}</span>
                            </h1>

                            <div class="mpt-meta-bar">
                                <span class="mpt-meta-item">
                                    <i class="bi bi-person-fill text-primary"></i>
                                    @if($customer)
                                        <a href="{{ route('customer-tracking.show', $customer->slug ?? $customer->id) }}" target="_blank" class="fw-bold text-decoration-none" style="color: var(--mpt-text-primary);" title="Open Customer 360 Tracking Portal">
                                            {{ $customer->customer_name }}
                                            <i class="bi bi-box-arrow-up-right ms-1 text-primary" style="font-size: 0.7rem;"></i>
                                        </a>
                                    @else
                                        <strong style="color: var(--mpt-text-primary);">{{ $master->customer?->customer_name ?? 'N/A' }}</strong>
                                    @endif
                                </span>
                                @if($customer?->company_name)
                                    <span class="mpt-meta-item">
                                        <i class="bi bi-building"></i>
                                        <span>{{ $customer->company_name }}</span>
                                    </span>
                                @endif
                                @if($customer?->mobile_num)
                                    <span class="mpt-meta-item">
                                        <i class="bi bi-telephone-fill"></i>
                                        <span>{{ $customer->mobile_num }}</span>
                                    </span>
                                @endif
                                <span class="mpt-meta-item">
                                    <i class="bi bi-calendar3"></i>
                                    <span>Initiated: {{ $master->created_at ? $master->created_at->format('d M Y') : 'N/A' }}</span>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mpt-header-actions">
                    <!-- <a href="{{ route('master-pipeline.index') }}" class="btn-mpt-slate">
                        <i class="bi bi-arrow-left"></i> Back to Directory
                    </a> -->

                    @if($customer)
                        <a href="{{ route('customer-tracking.show', $customer->slug ?? $customer->id) }}" target="_blank" class="btn-mpt-slate" title="Open Customer 360 Tracking Dossier">
                            <i class="bi bi-radar text-primary"></i> Customer 360 &nearr;
                        </a>
                        <div class="dropdown d-none">
                            <button type="button" class="btn-mpt-success dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Generate Invoices for this Project">
                                <i class="bi bi-receipt"></i> Invoicing <i class="bi bi-chevron-down ms-1" style="font-size: 0.68rem;"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size: 0.82rem; border-radius: 12px; min-width: 240px; padding: 8px;">
                                <li>
                                    <h6 class="dropdown-header text-uppercase fs-11 fw-bold text-muted px-2 py-1 mb-1">
                                        Financial Invoicing &bull; {{ $customer->company_name ?: $customer->customer_name }}
                                    </h6>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2 px-2.5 rounded-2 d-flex align-items-center gap-2" href="{{ route('customer-tracking.proforma-invoice', $customer->slug ?? $customer->id) }}?apps={{ $master->lease_application_id ? 'lease_' . $master->lease_application_id : '' }}" target="_blank">
                                        <i class="bi bi-file-earmark-text text-warning fs-5"></i>
                                        <div>
                                            <div class="fw-bold text-dark">Proforma Invoice (PI)</div>
                                            <small class="text-muted">Quotation &amp; estimate before payment</small>
                                        </div>
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <a class="dropdown-item py-2 px-2.5 rounded-2 d-flex align-items-center gap-2" href="{{ route('customer-tracking.tax-invoice', $customer->slug ?? $customer->id) }}?apps={{ $master->lease_application_id ? 'lease_' . $master->lease_application_id : '' }}" target="_blank">
                                        <i class="bi bi-receipt text-success fs-5"></i>
                                        <div>
                                            <div class="fw-bold text-dark">Official Tax Invoice (TI)</div>
                                            <small class="text-muted">Formal GST bill with seal &amp; signature</small>
                                        </div>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    @endif

                    <!-- <button type="button" class="btn-mpt-danger-outline" data-bs-toggle="modal" data-bs-target="#returnForCorrectionModal">
                        <i class="bi bi-arrow-counterclockwise"></i> Return
                    </button>
                    <button type="button" class="btn-mpt-primary" data-bs-toggle="modal" data-bs-target="#forwardStageModal">
                        <i class="bi bi-arrow-right-circle-fill"></i> Forward Stage
                    </button> -->
                </div>
            </div>

            <div class="mpt-telemetry-strip">
                <div class="mpt-telemetry-cell">
                    <div class="mpt-telemetry-label">Concession Location</div>
                    <div class="mpt-telemetry-value" title="{{ $master->village ?? '—' }}, {{ $master->taluk ?? '—' }}">
                        {{ $master->village ?? '—' }}, {{ $master->taluk ?? '—' }}
                    </div>
                </div>
                <div class="mpt-telemetry-cell">
                    <div class="mpt-telemetry-label">District Jurisdiction</div>
                    <div class="mpt-telemetry-value">{{ $master->district?->name ?? '—' }}</div>
                </div>
                <div class="mpt-telemetry-cell">
                    <div class="mpt-telemetry-label">Quarry Extent & Mineral</div>
                    <div class="mpt-telemetry-value">
                        {{ $master->area_extent_ha ? $master->area_extent_ha . ' Ha' : 'N/A' }} &bull; {{ $master->mineral_name ?? 'Granite' }}
                    </div>
                </div>
                <div class="mpt-telemetry-cell">
                    <div class="mpt-telemetry-label">Survey Numbers</div>
                    <div class="mpt-telemetry-value" title="{{ $master->survey_numbers ?: '—' }}">
                        {{ $master->survey_numbers ?: '—' }}
                    </div>
                </div>
                <div class="mpt-telemetry-cell">
                    <div class="mpt-telemetry-label">Customer 360 & Billing</div>
                    <div class="mpt-telemetry-value d-flex align-items-center gap-1.5 flex-wrap">
                        @if($customer)
                            <a href="{{ route('customer-tracking.show', $customer->slug ?? $customer->id) }}" target="_blank" class="badge bg-primary-subtle text-primary border border-primary-subtle text-decoration-none" style="font-size: 0.68rem; font-weight: 600;" title="Open Customer 360 Tracking">
                                <i class="bi bi-radar me-0.5"></i> 360 Dossier
                            </a>
                            <a href="{{ route('customer-tracking.proforma-invoice', $customer->slug ?? $customer->id) }}?apps={{ $master->lease_application_id ? 'lease_' . $master->lease_application_id : '' }}" target="_blank" class="badge bg-warning-subtle text-dark border border-warning-subtle text-decoration-none" style="font-size: 0.68rem; font-weight: 600;" title="Proforma Invoice">
                                <i class="bi bi-file-earmark-text me-0.5"></i> PI
                            </a>
                            <a href="{{ route('customer-tracking.tax-invoice', $customer->slug ?? $customer->id) }}?apps={{ $master->lease_application_id ? 'lease_' . $master->lease_application_id : '' }}" target="_blank" class="badge bg-success-subtle text-success border border-success-subtle text-decoration-none" style="font-size: 0.68rem; font-weight: 600;" title="Tax Invoice">
                                <i class="bi bi-receipt me-0.5"></i> TI
                            </a>
                        @else
                            <span class="text-muted" style="font-size: 0.72rem;">Unlinked</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. BENTO SUMMARY KPI STRIP --}}
        <div class="row g-3 mb-4">
            <div class="col-xl-3 col-sm-6">
                <div class="mpt-kpi-card mpt-kpi-stage">
                    <div class="mpt-kpi-icon">
                        <i class="bi bi-layers-fill"></i>
                    </div>
                    <div class="mpt-kpi-info">
                        <div class="mpt-kpi-label">Active Stage</div>
                        <div class="mpt-kpi-value">{{ $stageLabel }}</div>
                        <div class="mpt-kpi-sub">Step {{ min($activeRank, 7) }} of 7 &bull; Statutory Desk</div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="mpt-kpi-card {{ $kpiStatusTheme }}">
                    <div class="mpt-kpi-icon">
                        <i class="bi {{ $statusBadge['icon'] }}"></i>
                    </div>
                    <div class="mpt-kpi-info">
                        <div class="mpt-kpi-label">Pipeline Status</div>
                        <div class="mpt-kpi-value">{{ $statusBadge['label'] }}</div>
                        <div class="mpt-kpi-sub">
                            @if($isReturned)
                                Correction action required upstream
                            @elseif($master->pipeline_status === 'completed')
                                All statutory stages cleared
                            @else
                                Active inter-departmental tracking
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="mpt-kpi-card mpt-kpi-duration">
                    <div class="mpt-kpi-icon">
                        <i class="bi bi-stopwatch-fill"></i>
                    </div>
                    <div class="mpt-kpi-info">
                        <div class="mpt-kpi-label">Lifecycle Duration</div>
                        <div class="mpt-kpi-value">{{ $timelineData['total_duration_human'] }}</div>
                        <div class="mpt-kpi-sub">
                            @if(!empty($timelineData['bottlenecks']['slowest_department']))
                                Bottleneck: {{ strtoupper(str_replace('_', ' ', $timelineData['bottlenecks']['slowest_department'])) }}
                            @else
                                Cumulative time across stages
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-sm-6">
                <div class="mpt-kpi-card mpt-kpi-audit">
                    <div class="mpt-kpi-icon">
                        <i class="bi bi-arrow-left-right"></i>
                    </div>
                    <div class="mpt-kpi-info">
                        <div class="mpt-kpi-label">Audit Movements</div>
                        <div class="mpt-kpi-value">{{ $totalMovements }} {{ \Illuminate\Support\Str::plural('Movement', $totalMovements) }}</div>
                        <div class="mpt-kpi-sub">
                            {{ $returnedCount }} return {{ \Illuminate\Support\Str::plural('cycle', $returnedCount) }} &bull; {{ $resubmittedCount }} resubmitted
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 3. PROMINENT RETURNED FOR CORRECTION ALERT BANNER --}}
        @if($isReturned)
            <div class="mpt-return-banner">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-start gap-3 flex-grow-1" style="min-width: 0;">
                        <div class="mpt-return-emblem">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        <div class="flex-grow-1" style="min-width: 0;">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                <h5 class="fw-bold mb-0 text-white" style="letter-spacing: -0.01em;">FILE RETURNED FOR CORRECTION</h5>
                                @if($latestReturn)
                                    <span class="badge bg-white text-danger fw-bold text-uppercase px-2.5 py-1" style="font-size: 0.72rem;">
                                        Priority: {{ $latestReturn->priority }}
                                    </span>
                                    @if($latestReturn->mistake_category)
                                        <span class="badge bg-white text-dark px-2.5 py-1" style="font-size: 0.72rem;">
                                            Category: {{ $latestReturn->mistake_category }}
                                        </span>
                                    @endif
                                @endif
                            </div>

                            <div class="text-white-50 small mb-2.5">
                                Returned from <strong class="text-white text-uppercase">{{ $latestReturn?->from_department ?? 'Downstream' }}</strong>
                                to <strong class="text-white text-uppercase">{{ $latestReturn?->to_department ?? $master->current_stage }}</strong>
                                on {{ $latestReturn?->created_at?->format('d M Y, h:i A') }}
                                by <strong class="text-white">{{ $latestReturn?->officer_name ?: 'Scrutiny Officer' }}</strong>
                            </div>

                            <div class="mpt-return-well text-white">
                                <div><strong>Mistake / Reason:</strong> {{ $latestReturn?->reason ?? 'Corrections required in document / survey data.' }}</div>
                                @if($latestReturn?->rectification_notes)
                                    <div class="mt-2 pt-2 border-top border-white border-opacity-25 small text-white-50">
                                        <strong class="text-white">Required Fix / Instructions:</strong> {{ $latestReturn->rectification_notes }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="text-md-end flex-shrink-0">
                        <button type="button" class="btn btn-light text-danger fw-bold d-inline-flex align-items-center gap-2 shadow px-4 py-2.5" style="border-radius: 10px; font-size: 0.9rem;" data-bs-toggle="modal" data-bs-target="#resubmitFixModal">
                            <i class="bi bi-arrow-clockwise fs-5"></i> Resubmit Fixed File
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- 4. 7-STAGE STATUTORY CLEARANCE PIPELINE STEPPER --}}
        <div class="mpt-card">
            <div class="mpt-card-header">
                <div>
                    <h5 class="mpt-card-title">
                        <i class="bi bi-signpost-split-fill text-primary"></i>
                        <span>8-Stage Statutory Clearance Pipeline</span>
                    </h5>
                    <div class="mpt-card-subtitle">Sequential progression across regulatory departments with bidirectional state handling</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-3" style="font-size: 0.78rem;">
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="mpt-legend-dot" style="background-color: #10B981;"></span>
                        <span style="color: var(--mpt-text-secondary); font-weight: 600;">Completed</span>
                    </div>
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="mpt-legend-dot" style="background-color: #2563EB;"></span>
                        <span style="color: var(--mpt-text-secondary); font-weight: 600;">In Progress / Active</span>
                    </div>
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="mpt-legend-dot" style="background-color: #F59E0B;"></span>
                        <span style="color: var(--mpt-text-secondary); font-weight: 600;">Ready</span>
                    </div>
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="mpt-legend-dot" style="background-color: #DC2626;"></span>
                        <span style="color: var(--mpt-text-secondary); font-weight: 600;">Returned for Fix</span>
                    </div>
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="mpt-legend-dot" style="background-color: #64748B;"></span>
                        <span style="color: var(--mpt-text-secondary); font-weight: 600;">Bypassed</span>
                    </div>
                    <div class="d-inline-flex align-items-center gap-1.5">
                        <span class="mpt-legend-dot" style="background-color: #CBD5E1;"></span>
                        <span style="color: var(--mpt-text-secondary); font-weight: 600;">Upcoming</span>
                    </div>
                </div>
            </div>

            <div class="card-body p-4">
                <div class="mpt-stepper-grid-7">
                    @foreach($pipelineNodes as $node)
                        @php
                            $isNodeActive   = ($activeRank === $node['rank']);
                            $isNodeReturned = $isNodeActive && $isReturned;
                            $isPastRank     = ($activeRank > $node['rank']) || ($master->pipeline_status === 'completed');

                            $deptVisited = in_array($node['key'], $movementDepts, true)
                                || ($node['key'] === 'survey_dgps' && in_array('survey_dgps', $movementDepts, true))
                                || ($node['key'] === 'survey_drone' && in_array('survey_drone', $movementDepts, true))
                                || ($node['key'] === 'ec_certificate' && in_array('ec_certificate', $movementDepts, true));

                            $hasRecord = !empty($node['has_model']) || !empty($node['app_number']);
                            $rState = $recordState[$node['key']] ?? null;

                            if ($isNodeReturned) {
                                $cardClass      = 'step-returned';
                                $badgeClass     = 'bg-danger text-white';
                                $stepBadgeClass = 'bg-danger text-white';
                                $statusText     = 'Returned For Fix';
                                $statusIcon     = 'bi-exclamation-triangle-fill';
                            } elseif ($rState === 'completed') {
                                $cardClass      = 'step-completed';
                                $badgeClass     = 'bg-success text-white';
                                $stepBadgeClass = 'bg-success text-white';
                                $statusText     = 'Completed';
                                $statusIcon     = 'bi-check-circle-fill';
                            } elseif ($rState === 'in_progress') {
                                $cardClass      = 'step-active';
                                $badgeClass     = 'bg-primary text-white';
                                $stepBadgeClass = 'bg-primary text-white';
                                $statusText     = 'In Progress';
                                $statusIcon     = 'bi-play-circle-fill';
                            } elseif ($rState === 'ready') {
                                $cardClass      = 'step-ready';
                                $badgeClass     = 'bg-warning text-dark';
                                $stepBadgeClass = 'bg-warning text-dark';
                                $statusText     = 'Ready';
                                $statusIcon     = 'bi-arrow-right-circle-fill';
                            } elseif ($isNodeActive) {
                                $cardClass      = 'step-active';
                                $badgeClass     = 'bg-primary text-white';
                                $stepBadgeClass = 'bg-primary text-white';
                                $statusText     = 'Active Stage';
                                $statusIcon     = 'bi-play-circle-fill';
                            } elseif ($isPastRank) {
                                if ($hasRecord || $deptVisited) {
                                    $cardClass      = 'step-completed';
                                    $badgeClass     = 'bg-success text-white';
                                    $stepBadgeClass = 'bg-success text-white';
                                    $statusText     = 'Completed';
                                    $statusIcon     = 'bi-check-circle-fill';
                                } else {
                                    $cardClass      = 'step-bypassed';
                                    $badgeClass     = 'mpt-badge-slate';
                                    $stepBadgeClass = 'mpt-badge-slate';
                                    $statusText     = 'Bypassed';
                                    $statusIcon     = 'bi-dash-circle';
                                }
                            } else {
                                $cardClass      = 'step-upcoming';
                                $badgeClass     = 'mpt-badge-slate';
                                $stepBadgeClass = 'mpt-badge-slate';
                                $statusText     = 'Upcoming';
                                $statusIcon     = 'bi-clock';
                            }
                        @endphp

                        <div class="mpt-stepper-col">
                            <div class="mpt-step-card {{ $cardClass }}">
                                <div>
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge {{ $stepBadgeClass }}" style="font-size: 0.67rem; font-weight: 700; letter-spacing: 0.04em;">
                                            STEP {{ $loop->iteration }}
                                        </span>
                                        <span class="mpt-dept-code-chip">{{ $node['dept_code'] }}</span>
                                    </div>

                                    <div class="mpt-step-bubble">
                                        <i class="bi {{ $node['icon'] }}"></i>
                                    </div>

                                    <h6 class="mpt-step-title">{{ $node['title'] }}</h6>
                                    <div class="mpt-step-desc">{{ $node['description'] }}</div>
                                </div>

                                <div>
                                    <div class="mpt-step-appbox text-truncate">
                                        <span>App #:</span>
                                        @if($node['app_number'] && $node['url'])
                                            <a href="{{ $node['url'] }}" class="text-decoration-none fw-bold text-truncate" style="color: var(--mpt-accent);" title="Open {{ $node['title'] }} Dossier">
                                                {{ $node['app_number'] }}
                                            </a>
                                        @elseif($node['app_number'])
                                            <strong class="text-truncate">{{ $node['app_number'] }}</strong>
                                        @elseif($statusText === 'Bypassed')
                                            <span class="text-muted fst-italic" style="font-size: 0.74rem;">Bypassed</span>
                                        @else
                                            <span class="text-muted fst-italic" style="font-size: 0.74rem;">Pending</span>
                                        @endif
                                    </div>

                                    <span class="badge {{ $badgeClass }} px-2 py-1.5 w-100 d-inline-flex align-items-center justify-content-center gap-1 text-truncate" style="font-size: 0.72rem; border-radius: 7px;">
                                        <i class="bi {{ $statusIcon }}"></i> {{ $statusText }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 5. WORKFLOW ACTION CONTROLS BAR --}}
        <div class="mpt-control-hub">
            <div class="d-flex align-items-center gap-3">
                <div class="p-2.5 rounded-3 d-flex align-items-center justify-content-center" style="background: rgba(37, 99, 235, 0.09); border: 1px solid rgba(37, 99, 235, 0.2); color: var(--mpt-accent); font-size: 1.2rem; width: 44px; height: 44px;">
                    <i class="bi bi-sliders"></i>
                </div>
                <div>
                    <h6 class="fw-bold mb-0" style="color: var(--mpt-text-primary);">Stage Transition &amp; Scrutiny Controls</h6>
                    <span class="small" style="color: var(--mpt-text-muted);">Execute bidirectional movements with immutable audit verification</span>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn-mpt-danger-outline" data-bs-toggle="modal" data-bs-target="#returnForCorrectionModal">
                    <i class="bi bi-arrow-counterclockwise"></i> Return for Correction
                </button>

                <button type="button" class="btn-mpt-success {{ $isReturned ? 'is-urgent' : '' }}" data-bs-toggle="modal" data-bs-target="#resubmitFixModal">
                    <i class="bi bi-arrow-repeat"></i> Resubmit Fixed File
                </button>

                <button type="button" class="btn-mpt-primary" data-bs-toggle="modal" data-bs-target="#forwardStageModal">
                    <i class="bi bi-arrow-right-circle-fill"></i> Forward to Next Department
                </button>
            </div>
        </div>

        {{-- 6. OPERATIONAL BOTTLENECK ANALYSIS & COMPARTMENTALIZATION GUARANTEE --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="mpt-card h-100 mb-0">
                    <div class="mpt-card-header">
                        <div>
                            <h5 class="mpt-card-title">
                                <i class="bi bi-stopwatch-fill text-primary"></i>
                                <span>Operational Bottleneck &amp; Department Durations</span>
                            </h5>
                            <div class="mpt-card-subtitle">Cumulative processing time spent per departmental stage</div>
                        </div>
                        <span class="mpt-count-badge">
                            Total Lifecycle: {{ $timelineData['total_duration_human'] }}
                        </span>
                    </div>

                    <div class="card-body p-0">
                        @if(empty($timelineData['department_metrics']))
                            <div class="text-center py-5 px-4" style="color: var(--mpt-text-muted);">
                                <i class="bi bi-clock-history fs-2 d-block mb-2 opacity-75"></i>
                                <p class="small mb-0">No movements recorded yet. Processing time will appear as files transition.</p>
                            </div>
                        @else
                            <div class="table-responsive">
                                <table class="mpt-table align-middle" style="font-size: 0.83rem;">
                                    <thead>
                                        <tr>
                                            <th class="ps-4">Department Stage</th>
                                            <th>Time Spent</th>
                                            <th>Workload Share</th>
                                            <th>Scrutiny Cycles</th>
                                            <th class="pe-4">Bottleneck Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($timelineData['department_metrics'] as $deptKey => $metric)
                                            @php
                                                $isSlowest  = ($timelineData['bottlenecks']['slowest_department'] === $deptKey);
                                                $hasReturns = ($metric['returns_count'] > 0);
                                            @endphp
                                            <tr>
                                                <td class="ps-4">
                                                    <div class="fw-bold" style="color: var(--mpt-text-primary);">{{ $metric['label'] }}</div>
                                                    <div class="small" style="color: var(--mpt-text-muted); font-size: 0.72rem;">Stage: {{ $deptKey }}</div>
                                                </td>
                                                <td class="text-nowrap">
                                                    <span class="fw-bold">{{ $metric['hours'] }} hrs</span>
                                                    <span class="small" style="color: var(--mpt-text-muted);">({{ $metric['days'] }} days)</span>
                                                </td>
                                                <td style="min-width: 120px;">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <div class="progress flex-grow-1" style="height: 6px; border-radius: 3px; background-color: var(--mpt-surface-subtle);">
                                                            <div class="progress-bar {{ $isSlowest ? 'bg-warning' : 'bg-primary' }}" role="progressbar" style="width: {{ $metric['percentage'] }}%;"></div>
                                                        </div>
                                                        <span class="fw-semibold" style="color: var(--mpt-text-muted); font-size: 0.72rem;">{{ $metric['percentage'] }}%</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    @if($hasReturns)
                                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                                            <i class="bi bi-arrow-return-left me-1"></i>{{ $metric['returns_count'] }} correction(s)
                                                        </span>
                                                    @else
                                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">
                                                            Zero corrections
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="pe-4">
                                                    @if($hasReturns && $isSlowest)
                                                        <span class="badge bg-danger text-white"><i class="bi bi-exclamation-octagon-fill me-1"></i>Critical Bottleneck</span>
                                                    @elseif($isSlowest)
                                                        <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-bottom me-1"></i>Slowest Stage</span>
                                                    @elseif($hasReturns)
                                                        <span class="badge bg-danger-subtle text-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>Correction Cycle</span>
                                                    @else
                                                        <span class="badge mpt-badge-slate"><i class="bi bi-check me-1 text-success"></i>Normal Pace</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="mpt-card h-100 mb-0">
                    <div class="mpt-card-header">
                        <div>
                            <h5 class="mpt-card-title">
                                <i class="bi bi-shield-check text-success"></i>
                                <span>Zero Cross-Contamination Guarantee</span>
                            </h5>
                            <div class="mpt-card-subtitle">Strict departmental compartmentalization verified</div>
                        </div>
                    </div>
                    <div class="card-body p-3">
                        <div class="mpt-guarantee-item">
                            <div>
                                <div class="d-flex align-items-center gap-1.5 fw-bold small" style="color: var(--mpt-text-primary);">
                                    <i class="bi bi-123 text-primary"></i>
                                    <span>Distinct Application Numbers</span>
                                </div>
                                <div class="small mt-1" style="color: var(--mpt-text-muted); font-size: 0.77rem;">
                                    Dedicated numbering series per desk (<code>LA-</code>, <code>MP-</code>, <code>DGPS-</code>, <code>ENV-</code>, <code>PPT-</code>).
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Guaranteed</span>
                        </div>

                        <div class="mpt-guarantee-item">
                            <div>
                                <div class="d-flex align-items-center gap-1.5 fw-bold small" style="color: var(--mpt-text-primary);">
                                    <i class="bi bi-folder2 text-info"></i>
                                    <span>Independent Document Vaults</span>
                                </div>
                                <div class="small mt-1" style="color: var(--mpt-text-muted); font-size: 0.77rem;">
                                    Dedicated document tables &amp; disk folders; cloned on promotion with zero shared pointers.
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Guaranteed</span>
                        </div>

                        <div class="mpt-guarantee-item">
                            <div>
                                <div class="d-flex align-items-center gap-1.5 fw-bold small" style="color: var(--mpt-text-primary);">
                                    <i class="bi bi-cash-stack text-warning"></i>
                                    <span>Segregated Financial Ledgers</span>
                                </div>
                                <div class="small mt-1" style="color: var(--mpt-text-muted); font-size: 0.77rem;">
                                    Separate accounting line items, fees, and receipt allocations per department.
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Guaranteed</span>
                        </div>

                        <div class="mpt-guarantee-item">
                            <div>
                                <div class="d-flex align-items-center gap-1.5 fw-bold small" style="color: var(--mpt-text-primary);">
                                    <i class="bi bi-clock-history text-secondary"></i>
                                    <span>Immutable Audit Trail</span>
                                </div>
                                <div class="small mt-1" style="color: var(--mpt-text-muted); font-size: 0.77rem;">
                                    All forward transitions and return reasons permanently logged with officer timestamps.
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success border border-success-subtle flex-shrink-0">Guaranteed</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- 7. DEPARTMENTAL SUB-RECORDS & VAULT STATUS GRID --}}
        <div class="mpt-card">
            <div class="mpt-card-header">
                <div>
                    <h5 class="mpt-card-title">
                        <i class="bi bi-grid-3x3-gap-fill text-primary"></i>
                        <span>Departmental Sub-Records &amp; Vault Status</span>
                    </h5>
                    <div class="mpt-card-subtitle">Direct single-pane-of-glass access to linked departmental records</div>
                </div>
                <span class="mpt-count-badge">
                    <i class="bi bi-shield-lock text-success"></i> 7 Compartmentalized Desks
                </span>
            </div>

            <div class="card-body mpt-vault-body">
                <div class="row g-3">
                    @foreach($departments as $deptKey => $dept)
                        @php
                            $hasModel = !is_null($dept['model']);
                            $code     = $dept['code'];
                        @endphp
                        <div class="col-xl-4 col-md-6">
                            <div class="mpt-vault-card vault-accent-{{ $code }} {{ !$hasModel ? 'is-unlinked' : '' }}">
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <span class="mpt-vault-pill pill-{{ $code }}">
                                            {{ $code }} DEPARTMENT
                                        </span>
                                        <span class="badge {{ $hasModel ? 'bg-success-subtle text-success border border-success-subtle' : 'mpt-badge-slate' }}" style="font-size: 0.72rem;">
                                            {{ $hasModel ? 'Linked' : 'Pending' }}
                                        </span>
                                    </div>

                                    <h6 class="fw-bold mb-1" style="color: var(--mpt-text-primary); font-size: 0.96rem;">{{ $dept['name'] }}</h6>
                                    <div class="small mb-2.5" style="color: var(--mpt-text-secondary); font-size: 0.78rem;">
                                        Application No:
                                        <strong style="color: var(--mpt-text-primary); font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;">
                                            {{ $dept['no'] }}
                                        </strong>
                                    </div>

                                    <div class="mpt-vault-meta">
                                        <div class="d-flex justify-content-between mb-1">
                                            <span style="color: var(--mpt-text-muted);">Record Status:</span>
                                            <span class="fw-semibold" style="color: var(--mpt-text-primary);">{{ ucfirst(str_replace('_', ' ', (string) $dept['status'])) }}</span>
                                        </div>
                                        <div class="d-flex justify-content-between">
                                            <span style="color: var(--mpt-text-muted);">Vault Type:</span>
                                            <span class="fw-semibold" style="color: var(--mpt-text-primary);">Dedicated Module Table</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between pt-1">
                                    <span style="color: var(--mpt-text-muted); font-size: 0.72rem;">
                                        <i class="bi bi-shield-check text-success me-1"></i>Isolated Vault
                                    </span>
                                    @if($hasModel && !empty($dept['url']))
                                        <a href="{{ $dept['url'] }}" class="btn-mpt-slate py-1 px-2.5" style="font-size: 0.75rem; border-radius: 7px;">
                                            <span>Open Dossier</span> <i class="bi bi-box-arrow-up-right"></i>
                                        </a>
                                    @elseif($hasModel)
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.7rem;">
                                            <i class="bi bi-shield-check"></i> Isolated
                                        </span>
                                    @else
                                        <span style="color: var(--mpt-text-muted); font-size: 0.72rem;">
                                            <i class="bi bi-hourglass-split me-1"></i>Awaiting Forward
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- 7.5. APPLICATION DOCUMENTS VAULT (DEPARTMENT-WISE) --}}
        @php
            $departmentDocs = $departmentDocuments ?? [];
            $uploadedCount  = $totalUploadedCount ?? 0;
            $slotsCount     = $totalConfiguredSlots ?? 0;
        @endphp
        <div class="mpt-card mb-4" id="documentsVaultCard">
            <div class="mpt-card-header" id="vault">
                <div>
                    <h5 class="mpt-card-title">
                        <i class="bi bi-folder2-open text-primary"></i>
                        <span>Application Documents Vault (Department-Wise)</span>
                    </h5>
                    <div class="mpt-card-subtitle">All customer-uploaded files, statutory enclosures, technical drawings, and clearances organized across 7 departments</div>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="mpt-count-badge bg-success-subtle text-success border border-success-subtle">
                        <i class="bi bi-file-earmark-check me-1"></i> <span id="vaultUploadedCount">{{ $uploadedCount }}</span> Uploaded Document(s)
                    </span>
                    <span class="mpt-count-badge">
                        <i class="bi bi-folder-check me-1"></i> {{ $slotsCount }} Statutory Slots
                    </span>
                </div>
            </div>

            <div class="mpt-toolbar">
                <div class="mpt-quick-tabs" id="docDeptFilterTabs" role="tablist">
                    <button type="button" class="mpt-tab-pill active" data-doc-dept-filter="all">
                        All Departments <span class="mpt-tab-count">{{ $uploadedCount }}</span>
                    </button>
                    @foreach($departmentDocs as $dKey => $dInfo)
                        <button type="button" class="mpt-tab-pill" data-doc-dept-filter="{{ $dKey }}">
                            {{ $dInfo['code'] }} <span class="mpt-tab-count">{{ $dInfo['uploaded_count'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="d-flex align-items-center gap-2 flex-grow-1 justify-content-md-end flex-wrap mpt-doc-controls">
                    <div class="btn-group btn-group-sm" role="group" id="docVisibilityToggle">
                        <button type="button" class="btn btn-outline-primary active py-1 px-2.5" id="btnShowUploadedOnly" data-doc-view="uploaded" style="font-size: 0.78rem;">
                            <i class="bi bi-cloud-check me-1"></i> Uploaded ({{ $uploadedCount }})
                        </button>
                        <button type="button" class="btn btn-outline-secondary py-1 px-2.5" id="btnShowAllSlots" data-doc-view="all" style="font-size: 0.78rem;">
                            <i class="bi bi-list-check me-1"></i> All Slots ({{ $slotsCount }})
                        </button>
                    </div>

                    <div class="mpt-search-box">
                        <i class="bi bi-search"></i>
                        <input type="search" id="docSearchInput" class="mpt-search-input" placeholder="Search by title, filename, category..." aria-label="Search documents">
                    </div>
                </div>
            </div>

            <div class="card-body mpt-vault-body">
                <div id="noDocMatches" class="text-center py-5 d-none" style="color: var(--mpt-text-muted);">
                    <i class="bi bi-search fs-2 d-block mb-2 opacity-60"></i>
                    <p class="fw-bold mb-1" style="color: var(--mpt-text-primary);">No documents match your filter or search query</p>
                    <small>Try typing a different keyword or click "All Departments".</small>
                </div>

                @foreach($departmentDocs as $dKey => $dInfo)
                    <div class="mpt-doc-panel" data-doc-dept="{{ $dKey }}" data-has-uploaded="{{ $dInfo['uploaded_count'] > 0 ? 'true' : 'false' }}">
                        <div class="mpt-doc-panel-header">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="mpt-vault-pill pill-{{ $dInfo['code'] }}">
                                    {{ $dInfo['code'] }} DEPARTMENT
                                </span>
                                <h6 class="fw-bold mb-0" style="color: var(--mpt-text-primary); font-size: 0.95rem;">
                                    {{ $dInfo['name'] }}
                                </h6>
                                <span class="small font-monospace px-2 py-0.5 rounded" style="background: var(--mpt-surface); border: 1px solid var(--mpt-border); font-size: 0.75rem; color: var(--mpt-text-secondary);">
                                    App #: {{ $dInfo['app_no'] }}
                                </span>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge {{ $dInfo['uploaded_count'] > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'mpt-badge-slate' }}" style="font-size: 0.74rem;">
                                    <span class="dept-uploaded-num">{{ $dInfo['uploaded_count'] }}</span> of {{ $dInfo['total_slots'] }} Uploaded
                                </span>
                                @if($dInfo['dossier_url'])
                                    <a href="{{ $dInfo['dossier_url'] }}" class="btn-mpt-slate py-1 px-2.5" style="font-size: 0.74rem; border-radius: 7px;" title="Open {{ $dInfo['name'] }} Department Dossier">
                                        <span>Open Folder</span> <i class="bi bi-box-arrow-up-right"></i>
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="mpt-doc-panel-body p-0">
                            @if($dInfo['total_slots'] === 0)
                                <div class="mpt-empty-docs-box m-3">
                                    <i class="bi bi-inbox text-muted fs-3 mb-2 d-block opacity-60"></i>
                                    <div class="fw-semibold text-secondary mb-1">{{ $dInfo['name'] }} has not started yet</div>
                                    <small class="text-muted">Its document checklist appears here once the {{ $dInfo['name'] }} record is created.</small>
                                </div>
                            @else
                                <div class="table-responsive">
                                    <table class="mpt-table align-middle mb-0" style="font-size: 0.82rem;">
                                        <thead>
                                            <tr>
                                                <th class="ps-4" style="min-width: 230px;">Document Title</th>
                                                <th style="min-width: 200px;">File Name &amp; Ext</th>
                                                <th>Category / Folder</th>
                                                <th>Size</th>
                                                <th>Uploaded Date</th>
                                                <th>Status</th>
                                                <th class="pe-4 text-end" style="min-width: 120px;">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($dInfo['all_documents'] as $doc)
                                                @php
                                                    $isUploaded = $doc->is_uploaded;
                                                    $ext = strtolower($doc->file_type ?? '');
                                                    
                                                    // Determine file icon & color class
                                                    if (in_array($ext, ['pdf'])) {
                                                        $iconClass = 'bi-file-earmark-pdf-fill';
                                                        $iconWrap  = 'mpt-doc-icon-pdf';
                                                        $typeBadge = 'PDF';
                                                    } elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) {
                                                        $iconClass = 'bi-file-earmark-image-fill';
                                                        $iconWrap  = 'mpt-doc-icon-img';
                                                        $typeBadge = strtoupper($ext);
                                                    } elseif (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'])) {
                                                        $iconClass = 'bi-file-earmark-zip-fill';
                                                        $iconWrap  = 'mpt-doc-icon-zip';
                                                        $typeBadge = 'ZIP';
                                                    } elseif (in_array($ext, ['kml', 'kmz', 'shp', 'dwg', 'dxf'])) {
                                                        $iconClass = 'bi-geo-alt-fill';
                                                        $iconWrap  = 'mpt-doc-icon-cad';
                                                        $typeBadge = strtoupper($ext);
                                                    } elseif (in_array($ext, ['mp4', 'mov', 'avi', 'mkv'])) {
                                                        $iconClass = 'bi-file-earmark-play-fill';
                                                        $iconWrap  = 'mpt-doc-icon-video';
                                                        $typeBadge = 'VIDEO';
                                                    } else {
                                                        $iconClass = 'bi-file-earmark-text-fill';
                                                        $iconWrap  = 'mpt-doc-icon-doc';
                                                        $typeBadge = $ext ? strtoupper($ext) : 'FILE';
                                                    }

                                                    // Format human file size
                                                    $sizeStr = '—';
                                                    if ($doc->file_size && $doc->file_size > 0) {
                                                        $bytes = (int) $doc->file_size;
                                                        $units = ['B', 'KB', 'MB', 'GB'];
                                                        $uIndex = (int) floor(log($bytes, 1024));
                                                        $sizeStr = round($bytes / pow(1024, $uIndex), 2) . ' ' . ($units[$uIndex] ?? 'B');
                                                    }
                                                @endphp
                                                <tr class="mpt-doc-row {{ !$isUploaded ? 'mpt-doc-slot-pending d-none' : 'mpt-doc-slot-uploaded' }}" 
                                                    data-is-uploaded="{{ $isUploaded ? 'true' : 'false' }}"
                                                    data-doc-title="{{ strtolower($doc->document_name) }}"
                                                    data-file-name="{{ strtolower($doc->file_name) }}"
                                                    data-folder-name="{{ strtolower($doc->folder_name) }}"
                                                    data-ext="{{ $ext }}">
                                                    <td class="ps-4">
                                                        <div class="d-flex align-items-center gap-2.5">
                                                            <div class="mpt-doc-icon {{ $iconWrap }}">
                                                                <i class="bi {{ $iconClass }}"></i>
                                                            </div>
                                                            <div>
                                                                <div class="fw-bold" style="color: var(--mpt-text-primary);">
                                                                    {{ $doc->document_name }}
                                                                </div>
                                                                <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.65rem;">
                                                                    {{ $typeBadge }}
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td>
                                                        @if($isUploaded)
                                                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                                <span class="mpt-filename-code" title="{{ $doc->file_name }}">
                                                                    {{ $doc->file_name }}
                                                                </span>
                                                                @if(!empty($doc->file_path) && isset($doc->file_exists) && !$doc->file_exists)
                                                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle py-0 px-1" style="font-size: 0.65rem;" title="File path recorded in database but physical file is missing from server storage">
                                                                        <i class="bi bi-exclamation-triangle me-0.5"></i>Missing on Disk
                                                                    </span>
                                                                @endif
                                                            </div>
                                                        @else
                                                            <span class="text-muted fst-italic" style="font-size: 0.74rem;">
                                                                <i class="bi bi-clock me-1"></i> Awaiting Upload
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <span class="badge bg-light text-dark border" style="font-size: 0.72rem; font-weight: 600;">
                                                            <i class="bi bi-folder2 me-1 text-primary"></i>{{ $doc->folder_name }}
                                                        </span>
                                                    </td>
                                                    <td class="text-nowrap" style="color: var(--mpt-text-secondary); font-size: 0.76rem;">
                                                        {{ $sizeStr }}
                                                    </td>
                                                    <td class="text-nowrap" style="color: var(--mpt-text-muted); font-size: 0.74rem;">
                                                        @if($doc->uploaded_at)
                                                            {{ \Carbon\Carbon::parse($doc->uploaded_at)->format('d M Y, h:i A') }}
                                                        @else
                                                            —
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if(!$isUploaded)
                                                            <span class="badge bg-light text-muted border" style="font-size: 0.68rem;">Not Submitted</span>
                                                        @elseif($doc->status === 'validated' || $doc->status === 'verified' || $doc->status === 'approved')
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1" style="font-size: 0.68rem;">
                                                                <i class="bi bi-check-circle-fill me-1"></i>{{ ucfirst($doc->status) }}
                                                            </span>
                                                        @elseif($doc->status === 'rejected')
                                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1" style="font-size: 0.68rem;">
                                                                <i class="bi bi-x-circle-fill me-1"></i>Rejected
                                                            </span>
                                                        @else
                                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1" style="font-size: 0.68rem;">
                                                                <i class="bi bi-hourglass-split me-1"></i>{{ ucfirst($doc->status ?: 'Uploaded') }}
                                                            </span>
                                                        @endif
                                                    </td>
                                                    <td class="pe-4 text-end">
                                                        @if($isUploaded && !empty($doc->file_path))
                                                            @php
                                                                $fileUrl = asset($doc->file_path);
                                                                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);
                                                                $fileExists = $doc->file_exists ?? (!empty($doc->file_path) && @file_exists(public_path($doc->file_path)));
                                                            @endphp
                                                            @if($fileExists)
                                                                <div class="d-inline-flex align-items-center gap-2 mpt-doc-actions">
                                                                    @if($isImage)
                                                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 btn-preview-image"
                                                                                data-img-url="{{ $fileUrl }}"
                                                                                data-doc-name="{{ $doc->document_name }}"
                                                                                data-file-name="{{ $doc->file_name }}"
                                                                                title="Preview Image">
                                                                            <i class="bi bi-eye"></i>
                                                                        </button>
                                                                    @else
                                                                        <a href="{{ $fileUrl }}" target="_blank" class="btn btn-sm btn-outline-primary py-1 px-2" title="View Document in New Tab">
                                                                            <i class="bi bi-box-arrow-up-right"></i>
                                                                        </a>
                                                                    @endif

                                                                    <a href="{{ $fileUrl }}" download="{{ $doc->file_name }}" class="btn btn-sm btn-outline-secondary py-1 px-2" title="Download Document">
                                                                        <i class="bi bi-download"></i>
                                                                    </a>
                                                                </div>
                                                            @else
                                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle py-1 px-2" style="font-size: 0.68rem;" title="Physical file not found on server disk">
                                                                    <i class="bi bi-file-earmark-x me-1"></i>Unavailable
                                                                </span>
                                                            @endif
                                                        @else
                                                            <span class="text-muted" style="font-size: 0.72rem;">—</span>
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- 8. IMMUTABLE CHRONOLOGICAL AUDIT TRAIL CARD --}}
        <div class="mpt-card mb-0">
            <div class="mpt-card-header">
                <div>
                    <h5 class="mpt-card-title">
                        <i class="bi bi-clock-history text-primary"></i>
                        <span>Immutable Chronological Audit Trail</span>
                    </h5>
                    <div class="mpt-card-subtitle">Every forward transition, return for correction, and resubmission permanently recorded</div>
                </div>
                <span class="mpt-count-badge">
                    {{ $totalMovements }} Movement(s)
                </span>
            </div>

            <div class="mpt-toolbar">
                <div class="mpt-quick-tabs" id="auditFilterTabs" role="tablist">
                    <button type="button" class="mpt-tab-pill active" data-audit-filter="all">
                        All <span class="mpt-tab-count">{{ $totalMovements }}</span>
                    </button>
                    <button type="button" class="mpt-tab-pill" data-audit-filter="forward">
                        Forwarded <span class="mpt-tab-count">{{ $forwardedCount }}</span>
                    </button>
                    <button type="button" class="mpt-tab-pill" data-audit-filter="return">
                        Returned <span class="mpt-tab-count">{{ $returnedCount }}</span>
                    </button>
                    <button type="button" class="mpt-tab-pill" data-audit-filter="resubmit">
                        Resubmitted <span class="mpt-tab-count">{{ $resubmittedCount }}</span>
                    </button>
                </div>

                <div class="mpt-search-box">
                    <i class="bi bi-search"></i>
                    <input type="search" id="auditSearchInput" class="mpt-search-input" placeholder="Filter by department, category, reason, officer..." aria-label="Search audit trail">
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="mpt-table align-middle" id="auditTrailTable">
                        <thead>
                            <tr>
                                <th class="ps-4">Timestamp</th>
                                <th>Movement Vector</th>
                                <th>Action Type</th>
                                <th>Priority</th>
                                <th>Category / Reason / Rectification Notes</th>
                                <th class="pe-4">Officer Name &amp; ID</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($movements as $movement)
                                @php
                                    $rowActionType = $movement->isReturn()
                                        ? 'return'
                                        : ($movement->isResubmission() ? 'resubmit' : 'forward');
                                @endphp
                                <tr class="{{ $movement->isReturn() ? 'audit-row-return' : '' }} audit-movement-row"
                                    data-action-type="{{ $rowActionType }}">
                                    <td class="ps-4 text-nowrap">
                                        <div class="fw-bold">{{ $movement->created_at ? $movement->created_at->format('d M Y') : 'N/A' }}</div>
                                        <div style="color: var(--mpt-text-muted); font-size: 0.72rem;">
                                            {{ $movement->created_at ? $movement->created_at->format('h:i:s A') : '' }}
                                            ({{ $movement->created_at?->diffForHumans() }})
                                        </div>
                                    </td>

                                    <td>
                                        <div class="d-flex align-items-center gap-1.5 fw-semibold">
                                            <span class="mpt-dept-vector-chip">{{ $movement->from_department ?: 'System' }}</span>
                                            <i class="bi {{ $movement->isReturn() ? 'bi-arrow-left text-danger' : 'bi-arrow-right text-primary' }}"></i>
                                            <span class="mpt-dept-vector-chip">{{ $movement->to_department }}</span>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="badge {{ $movement->action_badge_class }} px-2 py-1" style="font-size: 0.72rem;">
                                            {{ $movement->action_label }}
                                        </span>
                                    </td>

                                    <td>
                                        <span class="badge {{ $movement->priority_badge_class }} text-uppercase px-2 py-1" style="font-size: 0.7rem;">
                                            {{ $movement->priority }}
                                        </span>
                                    </td>

                                    <td>
                                        @if($movement->mistake_category)
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle me-1" style="font-size: 0.7rem;">
                                                {{ $movement->mistake_category }}
                                            </span>
                                        @endif
                                        <span>{{ $movement->reason }}</span>
                                        @if($movement->rectification_notes)
                                            <div class="small mt-1" style="color: var(--mpt-text-secondary); font-size: 0.75rem;">
                                                <i class="bi bi-info-circle me-1 text-primary"></i><strong>Fix Notes:</strong> {{ $movement->rectification_notes }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="pe-4 text-nowrap">
                                        <div class="fw-semibold">{{ $movement->officer_name ?: 'System' }}</div>
                                        <div style="color: var(--mpt-text-muted); font-size: 0.72rem;">User ID: #{{ $movement->officer_id ?? 'N/A' }}</div>
                                    </td>
                                </tr>
                            @empty
                                <tr id="auditEmptyInitialRow">
                                    <td colspan="6" class="text-center py-5" style="color: var(--mpt-text-muted);">
                                        No movements recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                            <tr id="auditNoFilterMatches" style="display: none;">
                                <td colspan="6" class="text-center py-4" style="color: var(--mpt-text-muted);">
                                    No audit movements match your current filter criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

{{-- MODAL: FORWARD STAGE --}}
<div class="modal fade mpt-timeline-modal" id="forwardStageModal" tabindex="-1" aria-labelledby="forwardStageModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg mpt-modal-content">
            <form action="{{ route('master-pipeline.forward', $master->id) }}" method="POST">
                @csrf
                <div class="modal-header text-white" style="background: linear-gradient(135deg, #0F1E4D 0%, #1E3A8A 100%);">
                    <h5 class="modal-title fw-bold text-white" id="forwardStageModalLabel">
                        <i class="bi bi-arrow-right-circle-fill me-2"></i>Forward Project to Next Department
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-info d-flex align-items-center mb-3 py-2 px-3" style="border-radius: 9px; font-size: 0.82rem;">
                        <i class="bi bi-info-circle-fill fs-5 me-2"></i>
                        <div>Current Active Stage: <strong class="text-uppercase">{{ $master->current_stage }}</strong></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Target Department <span class="text-danger">*</span></label>
                        <select name="to_department" class="form-select form-control" required>
                            <option value="">Select Target Department...</option>
                            <option value="mining">Mining Plan Preparation</option>
                            <option value="environment">Environmental Clearance (EC)</option>
                            <option value="ppt">SEAC PPT Presentation</option>
                            <option value="ec_certificate">EC Certificate Clearance</option>
                            <option value="survey_dgps">DGPS Land Survey</option>
                            <option value="survey_drone">Drone Photogrammetry Survey</option>
                            <option value="completed">Clearance Completed</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Priority</label>
                        <select name="priority" class="form-select form-control">
                            <option value="normal" selected>Normal</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-bold small">Forwarding Remarks</label>
                        <textarea name="reason" rows="3" class="form-control" placeholder="Enter remarks or instructions for the receiving department..."></textarea>
                    </div>
                </div>
                <div class="modal-footer mpt-modal-footer">
                    <button type="button" class="btn-mpt-slate py-1.5 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn-mpt-primary py-1.5 px-3">
                        <i class="bi bi-check2-circle"></i> Forward Stage
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: RETURN FOR CORRECTION --}}
<div class="modal fade mpt-timeline-modal" id="returnForCorrectionModal" tabindex="-1" aria-labelledby="returnForCorrectionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg mpt-modal-content">
            <form action="{{ route('master-pipeline.return', $master->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title fw-bold text-white" id="returnForCorrectionModalLabel">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i>Return File for Upstream Correction
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger d-flex align-items-center mb-3 py-2 px-3" style="border-radius: 9px; font-size: 0.82rem;">
                        <i class="bi bi-shield-exclamation fs-5 me-2"></i>
                        <div>Returning a file will revert the active stage and dispatch urgent in-app notification alerts to upstream officers.</div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold small">From Department (Scrutinizing Department) <span class="text-danger">*</span></label>
                            <select name="from_department" class="form-select form-control" required>
                                <option value="{{ $master->current_stage }}" selected>Current: {{ strtoupper(str_replace('_', ' ', $master->current_stage)) }}</option>
                                <option value="survey_drone">Drone Survey</option>
                                <option value="survey_dgps">DGPS Survey</option>
                                <option value="ec_certificate">EC Certificate Department</option>
                                <option value="ppt">PPT Department</option>
                                <option value="environment">Environmental Clearance</option>
                                <option value="mining">Mining Department</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Return To (Upstream Department) <span class="text-danger">*</span></label>
                            <select name="to_department" class="form-select form-control" required>
                                <option value="">Select Upstream Department...</option>
                                <option value="lease">Lease Application Department</option>
                                <option value="mining">Mining Plan Department</option>
                                <option value="environment">Environmental Clearance Department</option>
                                <option value="ppt">PPT Department</option>
                                <option value="ec_certificate">EC Certificate Department</option>
                                <option value="survey_dgps">DGPS Survey Department</option>
                                <option value="survey_drone">Drone Survey Department</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Mistake Category</label>
                            <select name="mistake_category" class="form-select form-control">
                                <option value="">Select Category...</option>
                                <option value="Boundary Discrepancy">Boundary Discrepancy</option>
                                <option value="Survey Number Mismatch">Survey Number Mismatch</option>
                                <option value="Missing KML / Shapefile">Missing KML / Shapefile</option>
                                <option value="Inadequate Baseline Data">Inadequate Baseline Data</option>
                                <option value="Calculation Error in Production">Calculation Error in Production</option>
                                <option value="Affidavit Incomplete">Affidavit Incomplete</option>
                                <option value="Document Illegible">Document Illegible</option>
                                <option value="Other Technical Defect">Other Technical Defect</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold small">Priority Level <span class="text-danger">*</span></label>
                            <div class="d-flex gap-3 pt-2">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="priority" id="priorityNormal" value="normal">
                                    <label class="form-check-label small" for="priorityNormal">Normal</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="priority" id="priorityHigh" value="high" checked>
                                    <label class="form-check-label small" for="priorityHigh">High</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="priority" id="priorityUrgent" value="urgent">
                                    <label class="form-check-label text-danger fw-bold small" for="priorityUrgent">Urgent</label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">Mandatory Mistake Reason / Scrutiny Remark <span class="text-danger">* (min 5 chars)</span></label>
                            <textarea name="reason" rows="3" class="form-control" placeholder="Specify precisely what mistake was detected and why the file is being returned..." required minlength="5"></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold small">Rectification Instructions for Upstream Team</label>
                            <textarea name="rectification_notes" rows="2" class="form-control" placeholder="Provide step-by-step guidance on how the defect must be corrected..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer mpt-modal-footer">
                    <button type="button" class="btn-mpt-slate py-1.5 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger fw-semibold px-3 py-1.5" style="border-radius: 9px;">
                        <i class="bi bi-send-exclamation-fill me-1"></i> Return File with Alert
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: RESUBMIT FIX --}}
<div class="modal fade mpt-timeline-modal" id="resubmitFixModal" tabindex="-1" aria-labelledby="resubmitFixModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg mpt-modal-content">
            <form action="{{ route('master-pipeline.resubmit', $master->id) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title fw-bold text-white" id="resubmitFixModalLabel">
                        <i class="bi bi-arrow-repeat me-2"></i>Resubmit Rectified File for Scrutiny
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold small">From Department (Rectifying Department) <span class="text-danger">*</span></label>
                        <select name="from_department" class="form-select form-control" required>
                            <option value="{{ $master->current_stage }}" selected>{{ strtoupper(str_replace('_', ' ', $master->current_stage)) }} Department</option>
                            <option value="lease">Lease Application</option>
                            <option value="mining">Mining Plan</option>
                            <option value="environment">Environmental Clearance</option>
                            <option value="ppt">PPT Department</option>
                            <option value="ec_certificate">EC Certificate</option>
                            <option value="survey_dgps">DGPS Survey</option>
                            <option value="survey_drone">Drone Survey</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">To Department (Scrutiny Department) <span class="text-danger">*</span></label>
                        <select name="to_department" class="form-select form-control" required>
                            <option value="">Select Scrutiny Department...</option>
                            <option value="mining">Mining Plan</option>
                            <option value="environment">Environmental Clearance</option>
                            <option value="ppt">PPT Department</option>
                            <option value="ec_certificate">EC Certificate</option>
                            <option value="survey_dgps">DGPS Survey</option>
                            <option value="survey_drone">Drone Survey</option>
                        </select>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-bold small">Rectification Notes / Fix Description <span class="text-danger">*</span></label>
                        <textarea name="rectification_notes" rows="4" class="form-control" placeholder="Describe the corrections made and documents uploaded to resolve the previous issue..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer mpt-modal-footer">
                    <button type="button" class="btn-mpt-slate py-1.5 px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success fw-semibold px-3 py-1.5" style="border-radius: 9px;">
                        <i class="bi bi-check2-circle me-1"></i> Resubmit Rectified File
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL: DOCUMENT IMAGE PREVIEW LIGHTBOX --}}
<div class="modal fade mpt-timeline-modal" id="docPreviewLightboxModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content mpt-modal-content border-0 shadow-lg">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold" id="docPreviewLightboxTitle" style="color: var(--mpt-text-primary);">Document Preview</h6>
                    <small class="text-muted" id="docPreviewLightboxSubtitle"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 text-center" style="background: rgba(0,0,0,0.03);">
                <img id="docPreviewLightboxImg" src="" alt="Document Preview" class="img-fluid rounded shadow-sm" style="max-height: 70vh; object-fit: contain;">
            </div>
            <div class="modal-footer mpt-modal-footer">
                <a href="#" id="docPreviewLightboxDownload" download class="btn-mpt-primary py-1.5 px-3">
                    <i class="bi bi-download me-1"></i> Download File
                </a>
                <button type="button" class="btn-mpt-slate py-1.5 px-3" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Audit Trail Filtering
    const filterButtons = document.querySelectorAll('#auditFilterTabs [data-audit-filter]');
    const searchInput = document.getElementById('auditSearchInput');
    const movementRows = document.querySelectorAll('#auditTrailTable tbody tr.audit-movement-row');
    const noMatchesRow = document.getElementById('auditNoFilterMatches');

    if (movementRows.length) {
        let activeType = 'all';

        function applyAuditFilters() {
            const query = (searchInput?.value || '').trim().toLowerCase();
            let visibleCount = 0;

            movementRows.forEach(function (row) {
                const matchesType = activeType === 'all' || row.dataset.actionType === activeType;
                const matchesText = !query || row.textContent.toLowerCase().includes(query);
                const show = matchesType && matchesText;
                row.style.display = show ? '' : 'none';
                if (show) visibleCount++;
            });

            if (noMatchesRow) {
                noMatchesRow.style.display = visibleCount === 0 ? '' : 'none';
            }
        }

        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                filterButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                activeType = btn.dataset.auditFilter || 'all';
                applyAuditFilters();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', applyAuditFilters);
        }
    }

    // ==========================================
    // Documents Vault Interactive Filtering
    // ==========================================
    const docDeptTabs = document.querySelectorAll('#docDeptFilterTabs [data-doc-dept-filter]');
    const docSearchInput = document.getElementById('docSearchInput');
    const docPanels = document.querySelectorAll('.mpt-doc-panel');
    const noDocMatches = document.getElementById('noDocMatches');
    const btnShowUploadedOnly = document.getElementById('btnShowUploadedOnly');
    const btnShowAllSlots = document.getElementById('btnShowAllSlots');

    let activeDeptFilter = 'all';
    let currentViewMode = 'uploaded'; // 'uploaded' or 'all'

    function filterDocuments() {
        const query = (docSearchInput?.value || '').trim().toLowerCase();
        let totalVisiblePanels = 0;

        docPanels.forEach(function (panel) {
            const panelDept = panel.dataset.docDept;
            const matchesDept = (activeDeptFilter === 'all' || panelDept === activeDeptFilter);
            
            if (!matchesDept) {
                panel.style.display = 'none';
                return;
            }

            const rows = panel.querySelectorAll('.mpt-doc-row');
            let panelVisibleRows = 0;

            rows.forEach(function (row) {
                const isUploaded = (row.dataset.isUploaded === 'true');
                const title = row.dataset.docTitle || '';
                const fileName = row.dataset.fileName || '';
                const folder = row.dataset.folderName || '';
                const ext = row.dataset.ext || '';

                // View mode filter: uploaded only or all
                const matchesView = (currentViewMode === 'all') || isUploaded;

                // Search query filter
                const matchesSearch = !query || 
                    title.includes(query) || 
                    fileName.includes(query) || 
                    folder.includes(query) || 
                    ext.includes(query);

                const showRow = matchesView && matchesSearch;
                row.classList.toggle('d-none', !showRow);
                if (showRow) {
                    panelVisibleRows++;
                }
            });

            // Show panel if matching department and has visible rows or is in 'all slots' mode without search query
            const showPanel = matchesDept && (panelVisibleRows > 0 || (currentViewMode === 'all' && !query));
            
            panel.style.display = showPanel ? '' : 'none';
            if (showPanel) {
                totalVisiblePanels++;
            }
        });

        if (noDocMatches) {
            noDocMatches.classList.toggle('d-none', totalVisiblePanels > 0);
        }
    }

    docDeptTabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            docDeptTabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            activeDeptFilter = tab.dataset.docDeptFilter || 'all';
            filterDocuments();
        });
    });

    if (btnShowUploadedOnly && btnShowAllSlots) {
        btnShowUploadedOnly.addEventListener('click', function () {
            btnShowUploadedOnly.classList.add('active', 'btn-outline-primary');
            btnShowUploadedOnly.classList.remove('btn-outline-secondary');
            btnShowAllSlots.classList.remove('active', 'btn-outline-primary');
            btnShowAllSlots.classList.add('btn-outline-secondary');
            currentViewMode = 'uploaded';
            filterDocuments();
        });

        btnShowAllSlots.addEventListener('click', function () {
            btnShowAllSlots.classList.add('active', 'btn-outline-primary');
            btnShowAllSlots.classList.remove('btn-outline-secondary');
            btnShowUploadedOnly.classList.remove('active', 'btn-outline-primary');
            btnShowUploadedOnly.classList.add('btn-outline-secondary');
            currentViewMode = 'all';
            filterDocuments();
        });
    }

    if (docSearchInput) {
        docSearchInput.addEventListener('input', filterDocuments);
    }

    // Image preview lightbox handling
    const lightboxModalEl = document.getElementById('docPreviewLightboxModal');
    const lightboxImg = document.getElementById('docPreviewLightboxImg');
    const lightboxTitle = document.getElementById('docPreviewLightboxTitle');
    const lightboxSubtitle = document.getElementById('docPreviewLightboxSubtitle');
    const lightboxDownload = document.getElementById('docPreviewLightboxDownload');

    document.querySelectorAll('.btn-preview-image').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const url = btn.dataset.imgUrl;
            const docName = btn.dataset.docName;
            const fileName = btn.dataset.fileName;

            if (lightboxImg) lightboxImg.src = url;
            if (lightboxTitle) lightboxTitle.textContent = docName;
            if (lightboxSubtitle) lightboxSubtitle.textContent = fileName;
            if (lightboxDownload) {
                lightboxDownload.href = url;
                lightboxDownload.setAttribute('download', fileName);
            }

            if (lightboxModalEl && window.bootstrap && window.bootstrap.Modal) {
                const modal = bootstrap.Modal.getOrCreateInstance(lightboxModalEl);
                modal.show();
            }
        });
    });
});
</script>
@endpush
