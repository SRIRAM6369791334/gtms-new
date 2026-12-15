@include('layouts.partials.workspace_theme')
@push('styles')
<style>
    .master-directory .page-titles {
        margin: 0 0 var(--workspace-gap);
    }
    .master-directory .card {
        border: 1px solid var(--workspace-line);
        border-radius: 1rem;
        background-color: var(--workspace-surface);
    }
    .master-directory .card-header {
        flex-wrap: wrap;
        gap: var(--workspace-gap);
        padding: var(--workspace-inset);
        background: var(--workspace-wash);
        border-radius: 1rem 1rem 0 0;
    }
    .master-directory .card-body { padding: var(--workspace-inset); }
    .master-directory table.display { width: 100%; }
    .master-directory table.display thead th {
        background-color: rgb(167 139 250 / .16);
        padding-block: .9rem;
        white-space: nowrap;
    }
    .master-directory table.display tbody td {
        padding: .8rem 1rem;
        vertical-align: middle;
        border-bottom: 1px solid var(--workspace-line);
    }
    .master-directory table.display tbody tr:hover > td {
        background-color: rgb(45 212 191 / .09);
    }
    .master-directory .table-action-group {
        display: flex;
        align-items: center;
        gap: .5rem;
    }
    .master-directory .btn-action-icon {
        display: inline-grid;
        place-items: center;
        width: 2.375rem;
        height: 2.375rem;
        border-radius: .65rem;
    }
    .master-directory :is(.dataTables_filter, .dataTables_length, .dt-search, .dt-length) {
        margin-bottom: var(--workspace-gap);
    }
    .master-directory :is(input[type="search"], select),
    .gtms-workspace-modal form :is(input.form-control, select) {
        min-height: 2.75rem;
        padding-inline: .875rem;
        border: 1px solid var(--workspace-line);
        border-radius: .625rem;
        background-color: var(--workspace-surface);
    }
    .master-directory select, .gtms-workspace-modal form select { padding-right: 2rem; }
    .master-directory .dataTables_paginate { padding-top: var(--workspace-gap); }
    .gtms-workspace-modal .modal-sm { --bs-modal-width: 26rem; }
    .gtms-workspace-modal form .row { --bs-gutter-x: var(--workspace-gap); }
    .gtms-workspace-modal .modal-body form > button[type="submit"] {
        display: block;
        margin-inline-start: auto;
    }
</style>
@endpush
