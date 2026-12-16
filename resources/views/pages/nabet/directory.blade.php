@extends('layouts.app')
@section('title', 'NABET Accreditation Directory | GTMS')

@push('styles')
<link href="/css/gtms-lease.css?v=3" rel="stylesheet">
<link href="/css/nabet-ui.css?v=5" rel="stylesheet">
@include('pages.nabet.partials.register-theme')
@endpush

@section('main_content')
<div class="content-body default-height nabet-register-shell">
  <div class="container-fluid">
    <div id="gtms-nabet-directory" class="lz-page nabet-page nabet-register-page" style="max-width: 100%;">

      {{-- 1. EXECUTIVE COCKPIT HEADER SUITE (Matches PPT & Lease Register Standard) --}}
      <div class="nabet-cockpit-header flex-md-nowrap">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="nabet-brand-squircle"><i class="bi bi-award-fill"></i></div>
          <div class="min-w-0">
            <ul class="nabet-breadcrumb mb-1">
              <li><a href="{{ url('/dashboard') }}"><i class="bi bi-house-door me-1"></i>Dashboard</a></li>
              <li><i class="bi bi-chevron-right" style="font-size:0.65rem;"></i></li>
              <li class="fw-semibold text-dark">NABET Accreditation</li>
            </ul>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <h4 class="fw-bold text-dark mb-0">NABET Accreditation Register</h4>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size:0.68rem;">QCI–NABET v3 &bull; AEA</span>
            </div>
            <div class="small text-dark mt-1">Manage EIA Consultant Organization &amp; AEA Category accreditation applications, RA/SA assessments, NC threads, and 50-folder organizational repositories.</div>
          </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
          <a href="{{ route('nabet.invoices.index') }}" class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold">
            <i class="bi bi-receipt-cutoff me-1"></i>NABET Invoices
          </a>
          <a href="{{ route('nabet.index') }}" class="btn btn-navy px-4 py-2">
            <i class="bi bi-plus-circle-fill me-1"></i>New NABET Application
          </a>
        </div>
      </div>

      {{-- 2. 4-BENTO KPI METRIC CARDS (Lease Register Accent Bar Parity) --}}
      <div class="row mb-4 nabet-register-kpis">
        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#0F1E4D;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem; letter-spacing:0.05em;">Total Applications</span>
              <h2 class="fw-bold mb-0 mt-1 text-dark" id="dir_kpi_total">{{ $kpis['total'] ?? 0 }}</h2>
              <span class="nabet-kpi-pill nabet-kpi-pill-navy"><i class="bi bi-layers-fill"></i> {{ $kpis['eia_count'] ?? 0 }} EIA &bull; {{ $kpis['aea_count'] ?? 0 }} AEA</span>
            </div>
            <div class="nabet-kpi-icon bg-primary-subtle text-primary"><i class="bi bi-award-fill"></i></div>
          </div>
        </div>

        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#6d28d9;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem; letter-spacing:0.05em;">Under Assessment</span>
              <h2 class="fw-bold mb-0 mt-1 text-dark" id="dir_kpi_assess">{{ $kpis['under_assessment'] ?? 0 }}</h2>
              <span class="nabet-kpi-pill nabet-kpi-pill-purple"><i class="bi bi-clipboard2-pulse"></i> Active RA / SA</span>
            </div>
            <div class="nabet-kpi-icon" style="background:#f5f3ff; color:#6d28d9;"><i class="bi bi-clipboard2-check-fill"></i></div>
          </div>
        </div>

        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#d97706;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem; letter-spacing:0.05em;">Open NCs Pending</span>
              <h2 class="fw-bold mb-0 mt-1 text-dark" id="dir_kpi_nc">{{ $kpis['nc_open'] ?? 0 }}</h2>
              <span class="nabet-kpi-pill nabet-kpi-pill-amber"><i class="bi bi-exclamation-triangle-fill"></i> Awaiting Reply</span>
            </div>
            <div class="nabet-kpi-icon bg-warning-subtle text-warning"><i class="bi bi-exclamation-diamond-fill"></i></div>
          </div>
        </div>

        <div class="col-sm-6 col-lg-3">
          <div class="nabet-kpi-card d-flex align-items-center justify-content-between" style="--kpi-accent:#15803d;">
            <div>
              <span class="text-dark text-uppercase fw-bold" style="font-size:0.69rem; letter-spacing:0.05em;">Accredited / Certified</span>
              <h2 class="fw-bold mb-0 mt-1 text-dark" id="dir_kpi_certified">{{ $kpis['accredited'] ?? 0 }}</h2>
              <span class="nabet-kpi-pill nabet-kpi-pill-green"><i class="bi bi-patch-check-fill"></i> Certificates Issued</span>
            </div>
            <div class="nabet-kpi-icon bg-success-subtle text-success"><i class="bi bi-patch-check-fill"></i></div>
          </div>
        </div>
      </div>

      {{-- 3. ENTERPRISE REGISTER CARD WITH QUICK CHIPS, SEARCH & ACTION DOCK --}}
      <div class="nabet-register-card">
        <div class="nabet-filter-bar">
          <div class="nabet-chip-bar mb-3">
            <button type="button" class="nabet-filter-chip active" data-quick="all"><i class="bi bi-grid-fill"></i> All Applications ({{ $kpis['total'] ?? 0 }})</button>
            <button type="button" class="nabet-filter-chip" data-quick="EIA"><i class="bi bi-buildings"></i> QCI–NABET EIA ({{ $kpis['eia_count'] ?? 0 }})</button>
            <button type="button" class="nabet-filter-chip" data-quick="AEA"><i class="bi bi-patch-check"></i> AEA Category ({{ $kpis['aea_count'] ?? 0 }})</button>
            <button type="button" class="nabet-filter-chip" data-quick="NC Open"><i class="bi bi-exclamation-circle"></i> NC Open</button>
            <button type="button" class="nabet-filter-chip" data-quick="Accredited"><i class="bi bi-award"></i> Accredited ({{ $kpis['accredited'] ?? 0 }})</button>
          </div>
          <div class="row align-items-center nabet-filter-row">
            <div class="col-md-4">
              <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-search text-dark"></i></span>
                <input type="text" class="form-control lz-input" id="dir_search_input" placeholder="Search App No, Organization, Ref...">
              </div>
            </div>
            <div class="col-md-3">
              <select class="form-select" id="dir_filter_category">
                <option value="all" selected>All Categories</option>
                <option value="EIA">QCI–NABET EIA Consultant</option>
                <option value="AEA">AEA Category</option>
              </select>
            </div>
            <div class="col-md-3">
              <select class="form-select" id="dir_filter_status">
                <option value="all" selected>All Workflow Statuses</option>
                <option value="Accredited">Accredited</option>
                <option value="NC Open">NC Open</option>
                <option value="Under Assessment">Under Assessment</option>
                <option value="Draft">Draft</option>
              </select>
            </div>
            <div class="col-md-2">
              <button type="button" class="btn btn-outline-secondary btn-sm w-100 py-2 fw-semibold" id="btn_dir_reset_filters">
                <i class="bi bi-arrow-counterclockwise me-1"></i>Reset
              </button>
            </div>
          </div>
        </div>

        <div class="table-responsive">
          <table class="table nabet-register-table mb-0">
            <thead>
              <tr>
                <th class="nabet-sort-th sorted" data-sort="id">Application ID <i class="bi bi-arrow-down-up"></i></th>
                <th class="nabet-sort-th" data-sort="org">Organization &amp; Ref <i class="bi bi-arrow-down-up"></i></th>
                <th class="nabet-sort-th" data-sort="catCode">Category <i class="bi bi-arrow-down-up"></i></th>
                <th>Assessment</th>
                <th class="nabet-sort-th" data-sort="repoDone">Repo &amp; Docs <i class="bi bi-arrow-down-up"></i></th>
                <th>NC Status</th>
                <th class="nabet-sort-th" data-sort="payment">Payment <i class="bi bi-arrow-down-up"></i></th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody id="nabet_directory_tbody">
              {{-- Rendered by client-side UI script below --}}
            </tbody>
          </table>
        </div>

        <div class="nabet-register-footer border-top d-flex align-items-center justify-content-between flex-wrap gap-2 small text-dark">
          <div class="d-flex align-items-center gap-2 flex-wrap">
            <span id="dir_showing_count">Showing 4 NABET applications</span>
            <select class="form-select form-select-sm" id="dir_page_size" style="width:auto; font-size:0.76rem;">
              <option value="2">2 / page</option>
              <option value="5" selected>5 / page</option>
              <option value="10">10 / page</option>
            </select>
          </div>
          <ul class="pagination pagination-sm mb-0" id="dir_pagination"></ul>
        </div>
      </div>

    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const records = @json($records ?? []);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const showUrlBase = @json(url('/nabet/view'));
    const wizardUrlBase = @json(url('/nabet-infographic'));
    const deleteApiBase = @json(url('/nabet/api/applications'));

    function statusBadge(st) {
        if (st === 'Accredited') return '<span class="nabet-nc-status nabet-nc-status-verified"><i class="bi bi-patch-check-fill"></i> Accredited</span>';
        if (st === 'NC Open') return '<span class="nabet-nc-status nabet-nc-status-open"><i class="bi bi-exclamation-circle-fill"></i> NC Open</span>';
        if (st === 'Under Assessment') return '<span class="nabet-nc-status nabet-nc-status-reply"><i class="bi bi-hourglass-split"></i> Under Assessment</span>';
        return '<span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1">Draft</span>';
    }

    function payBadge(p) {
        if (p === 'Paid') return '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Paid</span>';
        if (p === 'Partial') return '<span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-1">Partial</span>';
        return '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">Pending</span>';
    }

    let sortKey = 'id';
    let sortDir = 1;
    let currentPage = 1;

    function render() {
        const q = (document.getElementById('dir_search_input').value || '').trim().toLowerCase();
        const cat = document.getElementById('dir_filter_category').value;
        const st = document.getElementById('dir_filter_status').value;
        const pageSize = parseInt(document.getElementById('dir_page_size')?.value || '5', 10);

        const filtered = records.filter(r => {
            if (r.archived) return false;
            if (cat !== 'all' && r.catCode !== cat) return false;
            if (st !== 'all' && r.status !== st) return false;
            return !q || [r.id, r.appNo, r.commonId, r.org, r.ref, r.city]
                .some(value => String(value ?? '').toLowerCase().includes(q));
        }).sort((a, b) => {
            const va = a[sortKey], vb = b[sortKey];
            if (typeof va === 'number') return (va - vb) * sortDir;
            return String(va).localeCompare(String(vb)) * sortDir;
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;
        const slice = filtered.slice((currentPage - 1) * pageSize, currentPage * pageSize);

        const tbody = document.getElementById('nabet_directory_tbody');
        const activeTotal = records.filter(r => !r.archived).length;
        document.getElementById('dir_kpi_total').textContent = String(activeTotal);
        document.getElementById('dir_showing_count').textContent = `Showing ${slice.length} of ${filtered.length} applications (Page ${currentPage}/${totalPages})`;

        const pagEl = document.getElementById('dir_pagination');
        if (pagEl) {
            let pagHtml = `<li class="page-item ${currentPage <= 1 ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0)" data-pg="${currentPage - 1}">&laquo;</a></li>`;
            for (let p = 1; p <= totalPages; p++) {
                pagHtml += `<li class="page-item ${p === currentPage ? 'active' : ''}"><a class="page-link" href="javascript:void(0)" data-pg="${p}">${p}</a></li>`;
            }
            pagHtml += `<li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}"><a class="page-link" href="javascript:void(0)" data-pg="${currentPage + 1}">&raquo;</a></li>`;
            pagEl.innerHTML = pagHtml;
        }

        if (!slice.length) {
            tbody.innerHTML = `<tr><td colspan="8" class="text-center py-5">
                <div class="text-dark mb-2"><i class="bi bi-inbox fs-3 d-block mb-1"></i>No NABET applications match the current search or filters.</div>
                <button type="button" class="btn btn-sm btn-outline-primary" onclick="document.getElementById('btn_dir_reset_filters').click()"><i class="bi bi-arrow-counterclockwise me-1"></i>Reset All Filters</button>
            </td></tr>`;
            return;
        }

        tbody.innerHTML = slice.map(r => {
            const repoPct = Math.round((r.repoDone / 50) * 100);
            const showUrl = `${showUrlBase}/${encodeURIComponent(r.id)}`;
            const editUrl = `${wizardUrlBase}/${encodeURIComponent(r.id)}`;
            const isDraft = r.status === 'Draft';
            return `
              <tr>
                <td>
                  <a href="${showUrl}" class="fw-bold text-primary text-decoration-none font-monospace">${r.appNo || r.id}</a>
                  <div class="mt-1"><span class="badge bg-light text-dark border font-monospace" style="font-size:0.66rem;">${r.commonId}</span></div>
                  <div class="mt-1">${statusBadge(r.status)}</div>
                </td>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <div class="nabet-avatar-sq">${r.initials}</div>
                    <div class="min-w-0">
                      <div class="fw-bold text-dark text-truncate" style="max-width:170px;" title="${r.org}">${r.org}</div>
                      <div class="small text-muted" style="font-size:0.71rem;"><i class="bi bi-geo-alt me-1"></i>${r.city}</div>
                    </div>
                  </div>
                </td>
                <td>
                  <span class="badge ${r.catCode === 'EIA' ? 'bg-primary-subtle text-primary border-primary-subtle' : 'bg-success-subtle text-success border-success-subtle'} border rounded-pill px-2 py-1" style="white-space:nowrap;">
                    ${r.catCode === 'EIA' ? 'QCI–NABET EIA' : 'AEA Category'}
                  </span>
                </td>
                <td style="white-space:nowrap;">
                  <div class="fw-bold text-dark">${r.assessment}</div>
                  <div class="small text-muted" style="font-size:0.71rem;">${r.raSaMeta}</div>
                </td>
                <td style="min-width:115px;">
                  <div class="d-flex justify-content-between small mb-1" style="font-size:0.72rem;">
                    <span class="fw-semibold text-dark">${r.repoDone}/50 Folders</span>
                    <span class="text-dark">${repoPct}%</span>
                  </div>
                  <div class="progress" style="height:6px;">
                    <div class="progress-bar ${repoPct === 100 ? 'bg-success' : 'bg-primary'}" style="width:${repoPct}%;"></div>
                  </div>
                  <div class="small text-dark mt-1" style="font-size:0.7rem;">App Docs: ${r.appDocsDone}/7 Categories</div>
                </td>
                <td>
                  <div class="d-flex flex-column gap-1" style="font-size:0.72rem;">
                    <span class="text-danger fw-semibold">Open: ${r.ncOpen}</span>
                    <span class="text-warning fw-semibold">Replied: ${r.ncReply}</span>
                    <span class="text-success fw-semibold">Verified: ${r.ncVerified}</span>
                  </div>
                </td>
                <td>
                  ${payBadge(r.payment)}
                  ${r.applicableAmount > 0 ? `<div class="small fw-semibold text-dark mt-1" style="font-size:0.71rem;">₹ ${Number(r.paidAmount || 0).toLocaleString('en-IN')} / ₹ ${Number(r.applicableAmount).toLocaleString('en-IN')}</div>` : ''}
                  ${r.invoiceNo
                    ? `<div class="mt-1"><a href="${r.invoiceUrl}" class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace text-decoration-none" style="font-size:0.68rem;"><i class="bi bi-receipt me-1"></i>${r.invoiceNo}</a></div>`
                    : `<div class="mt-1"><a href="${r.createInvoiceUrl}" class="small text-primary fw-semibold text-decoration-none" style="font-size:0.7rem;"><i class="bi bi-plus-circle me-1"></i>Generate Invoice</a></div>`}
                  <div class="small text-muted mt-1" style="font-size:0.68rem;">${r.updated}</div>
                </td>
                <td class="text-end">
                  <div class="table-action-group">
                    <a href="${showUrl}" class="btn-action-icon btn-action-view" title="View Full NABET Dossier"><i class="bi bi-eye"></i></a>
                    <a href="${r.invoiceUrl || r.createInvoiceUrl}" class="btn-action-icon" style="background:#ecfdf5; border-color:#a7f3d0; color:#047857;" title="${r.invoiceNo ? 'View / Print Invoice ' + r.invoiceNo : 'Generate Invoice'}"><i class="bi bi-receipt"></i></a>
                    <a href="${editUrl}?step=${isDraft ? (r.currentStep || 1) : 1}" class="btn-action-icon btn-action-edit" title="${isDraft ? 'Resume Draft in Wizard' : 'Edit in 10-Step Wizard'}"><i class="bi ${isDraft ? 'bi-play-fill' : 'bi-pencil'}"></i></a>
                    <a href="${editUrl}?step=6" class="btn-action-icon" style="background:#eef2ff; border-color:#c7d2fe; color:#4338ca;" title="Open 50-Folder Repository"><i class="bi bi-folder2-open"></i></a>
                    <a href="${showUrl}/print" target="_blank" class="btn-action-icon" style="background:#f1f5f9; border-color:#cbd5e1; color:#334155;" title="Print Dossier"><i class="bi bi-printer"></i></a>
                    <button type="button" class="btn-action-icon btn-dir-archive" data-app-id="${r.id}" data-app-no="${r.appNo || r.id}" style="background:#fef2f2; border-color:#fecaca; color:#dc2626;" title="Archive Application"><i class="bi bi-trash3"></i></button>
                  </div>
                </td>
              </tr>
            `;
        }).join('');
    }

    document.querySelectorAll('.nabet-sort-th').forEach(th => {
        th.addEventListener('click', () => {
            const k = th.dataset.sort;
            if (sortKey === k) sortDir *= -1;
            else { sortKey = k; sortDir = 1; }
            document.querySelectorAll('.nabet-sort-th').forEach(el => el.classList.remove('sorted'));
            th.classList.add('sorted');
            render();
        });
    });

    function renderFirstPage() {
        currentPage = 1;
        render();
    }

    document.getElementById('dir_page_size')?.addEventListener('change', renderFirstPage);
    document.getElementById('dir_pagination')?.addEventListener('click', e => {
        const a = e.target.closest('a[data-pg]');
        if (!a || a.closest('.disabled')) return;
        currentPage = parseInt(a.dataset.pg, 10) || 1;
        render();
    });

    document.getElementById('nabet_directory_tbody')?.addEventListener('click', e => {
        const btn = e.target.closest('.btn-dir-archive');
        if (!btn) return;
        const id = btn.dataset.appId;
        const appNo = btn.dataset.appNo || id;
        const doArchive = () => {
            fetch(`${deleteApiBase}/${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' }
            }).then(r => r.json()).then(res => {
                if (res.status === 1) {
                    const rec = records.find(r => String(r.id) === String(id));
                    if (rec) rec.archived = true;
                    render();
                    if (window.toastr) window.toastr.success(`${appNo} archived.`);
                }
            });
        };
        if (window.Swal) {
            window.Swal.fire({
                icon: 'warning',
                title: `Archive ${appNo}?`,
                text: 'This application will be soft-deleted from the active NABET register.',
                showCancelButton: true,
                customClass: { popup: 'nabet-register-confirm' },
                confirmButtonColor: '#dc2626',
                confirmButtonText: 'Yes, Archive'
            }).then(res => { if (res.isConfirmed) doArchive(); });
        } else if (confirm(`Archive ${appNo}?`)) {
            doArchive();
        }
    });

    document.querySelectorAll('.nabet-filter-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.nabet-filter-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            const v = chip.dataset.quick;
            if (v === 'all' || v === 'EIA' || v === 'AEA') {
                document.getElementById('dir_filter_category').value = v;
            }
            if (v === 'all' || v === 'NC Open' || v === 'Accredited') {
                document.getElementById('dir_filter_status').value = v;
            }
            renderFirstPage();
        });
    });

    document.getElementById('dir_search_input')?.addEventListener('input', renderFirstPage);
    document.getElementById('dir_filter_category')?.addEventListener('change', renderFirstPage);
    document.getElementById('dir_filter_status')?.addEventListener('change', renderFirstPage);
    document.getElementById('btn_dir_reset_filters')?.addEventListener('click', () => {
        document.getElementById('dir_search_input').value = '';
        document.getElementById('dir_filter_category').value = 'all';
        document.getElementById('dir_filter_status').value = 'all';
        document.querySelectorAll('.nabet-filter-chip').forEach((c, i) => c.classList.toggle('active', i === 0));
        renderFirstPage();
    });

    render();
})();
</script>
@endpush
