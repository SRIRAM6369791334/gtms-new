{{--
  Shared document checklist (DB-backed rows, saved on choose) — used by
  EC Compliance and DGPS Survey wizards and dossier pages.
  Params:
    $ownerId, $ownerField   record id + its POST field for "Add Document" (e.g. compliance_id)
    $group, $groupField     section value + its POST field (e.g. folder_category / folder_id)
    $docs                   payload rows: id, name, mandatory, custom, uploaded, file_name, file_url, file_size, ext
    $urls                   ['upload' => , 'remove' => , 'req' => , 'custom' => ]  (all take doc_id)
    $chunkModule            target module for chunked uploads (> 20 MB)
    $editable               bool (default true)
--}}
@php
  $editable = $editable ?? true;
  $boxKey = 'dcl_' . preg_replace('/[^a-z0-9_]/i', '_', (string) $group);
  // $onlyUploaded (approved, Stage 6.3+): list only uploaded files, read-only
  $hiddenEmpty = 0;
  if (!empty($onlyUploaded)) {
      $all = array_values($docs);
      $docs = array_values(array_filter($all, fn ($d) => !empty($d['uploaded'])));
      $hiddenEmpty = count($all) - count($docs);
      $editable = false;
  }
@endphp
@if(!empty($onlyUploaded) && $hiddenEmpty > 0)
  <div class="small text-muted mb-1"><i class="bi bi-eye-slash me-1"></i>Approved: only uploaded documents are shown ({{ $hiddenEmpty }} not uploaded hidden).</div>
@endif
<div class="ecc-checklist" data-owner="{{ $ownerId }}" data-owner-field="{{ $ownerField }}" data-group="{{ $group }}" data-group-field="{{ $groupField }}"
     data-chunk-module="{{ $chunkModule }}" data-editable="{{ $editable ? 1 : 0 }}" data-urls='@json($urls)'>
  <script type="application/json" class="ecc-data">@json(array_values($docs))</script>
  <div class="ecc-summary small text-muted mb-2"></div>
  <div class="ecc-rows"></div>
  @if($editable && ($allowAdd ?? true))
    <div class="ecc-add mt-3 p-3 rounded-3">
      <div class="small fw-semibold mb-2"><i class="bi bi-plus-circle me-1"></i> Add Document</div>
      <div class="d-flex flex-wrap gap-2 align-items-start">
        <div class="flex-grow-1" style="min-width:220px;">
          <input type="text" class="form-control form-control-sm ecc-add-name" maxlength="255" placeholder="Document name" aria-label="New document name">
          <div class="invalid-feedback d-block ecc-add-err d-none"></div>
        </div>
        <div class="form-check mt-1">
          <input class="form-check-input ecc-add-mand" type="checkbox" id="{{ $boxKey }}_mand">
          <label class="form-check-label small" for="{{ $boxKey }}_mand">Mandatory</label>
        </div>
        <button type="button" class="btn btn-sm btn-outline-primary ecc-add-btn"><i class="bi bi-plus-lg me-1"></i>Add</button>
      </div>
    </div>
  @endif
</div>

@once
<style>
.ecc-row { display:flex; align-items:center; gap:12px; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; margin-bottom:8px; background:#fff; }
.ecc-row.is-done { border-color:#bbf7d0; background:#f0fdf4; }
.ecc-row.is-missing { border-color:#fecaca; }
.ecc-row .ecc-ic { width:34px; height:34px; flex:0 0 34px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; background:#eef2ff; color:#4338ca; }
.ecc-row.is-done .ecc-ic { background:#dcfce7; color:#15803d; }
.ecc-row .ecc-main { flex:1 1 auto; min-width:0; }
.ecc-row .ecc-name { font-weight:600; font-size:.88rem; }
.ecc-row .ecc-meta { font-size:.76rem; color:#64748b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.ecc-row .ecc-req { width:auto; font-size:.72rem; padding:1px 22px 1px 6px; height:auto; }
.ecc-row .ecc-acts { display:flex; gap:6px; flex:0 0 auto; }
.ecc-row .progress { height:5px; margin-top:4px; }
.ecc-add { background:#f8fafc; border:1px dashed #cbd5e1; }
body[data-theme-version="dark"] .ecc-row { background:#0f172a; border-color:#334155; }
body[data-theme-version="dark"] .ecc-row.is-done { background:rgba(22,163,74,.12); border-color:rgba(22,163,74,.4); }
body[data-theme-version="dark"] .ecc-add { background:#0f172a; border-color:#334155; }
@media (max-width: 576px) { .ecc-row { flex-wrap:wrap; } .ecc-row .ecc-acts { width:100%; justify-content:flex-end; } }
</style>
<script src="/js/gtms-chunk-uploader.js?v=1"></script>
<script>
(function () {
  const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const toast = (i, t) => { if (window.GTMS && GTMS.toast) GTMS.toast(i, t); };
  const icon = (d) => !d.uploaded ? 'bi-file-earmark-arrow-up' : (['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'].includes(d.ext) ? 'bi-image' : (d.ext === 'pdf' ? 'bi-file-earmark-pdf' : 'bi-file-earmark-check'));

  async function post(url, fd) {
    fd.append('_token', CSRF);
    const r = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: fd });
    const j = await r.json().catch(() => ({}));
    if (!r.ok || !j.status) throw new Error((j.errors && Object.values(j.errors)[0]?.[0]) || j.message || 'Something went wrong. Please try again.');
    return j;
  }

  function rowHtml(d, editable) {
    const req = editable
      ? `<select class="form-select form-select-sm ecc-req" aria-label="Requirement for ${esc(d.name)}"><option value="1" ${d.mandatory ? 'selected' : ''}>Mandatory</option><option value="0" ${d.mandatory ? '' : 'selected'}>Optional</option></select>`
      : `<span class="badge ${d.mandatory ? 'bg-danger-subtle text-danger-emphasis' : 'bg-light text-muted border'}">${d.mandatory ? 'Mandatory' : 'Optional'}</span>`;
    const meta = d.uploaded ? `${esc(d.file_name)} · ${esc(d.file_size || '')}` : (d.mandatory ? '<span class="text-danger">Not uploaded — required</span>' : 'Not uploaded')
      + (!d.uploaded && editable ? ' ' + (window.GTMS_DROP_HINT || '') : '');
    return `<div class="ecc-row ${d.uploaded ? 'is-done' : ''}" data-id="${d.id}">
      <div class="ecc-ic"><i class="bi ${icon(d)}"></i></div>
      <div class="ecc-main">
        <div class="d-flex align-items-center gap-2 flex-wrap"><span class="ecc-name">${esc(d.name)}</span>${req}${d.custom ? '<span class="badge bg-info-subtle text-info-emphasis">Added</span>' : ''}</div>
        <div class="ecc-meta">${meta}</div>
        <div class="progress d-none"><div class="progress-bar" style="width:0%"></div></div>
        <div class="text-danger small ecc-err d-none"></div>
      </div>
      <div class="ecc-acts">
        ${d.uploaded ? `<a href="${esc(d.file_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info" aria-label="View ${esc(d.name)}"><i class="bi bi-eye"></i></a>` : ''}
        ${editable ? `<button type="button" class="btn btn-sm ${d.uploaded ? 'btn-outline-secondary' : 'btn-outline-primary'} ecc-pick"><i class="bi ${d.uploaded ? 'bi-arrow-repeat' : 'bi-upload'} me-1"></i>${d.uploaded ? 'Replace' : 'Upload'}</button>
        ${(d.uploaded || d.custom) ? `<button type="button" class="btn btn-sm btn-outline-danger ecc-del" aria-label="Remove ${esc(d.name)}"><i class="bi bi-trash"></i></button>` : ''}
        <input type="file" class="d-none ecc-file">` : ''}
      </div>
    </div>`;
  }

  function init(box) {
    const editable = box.dataset.editable === '1';
    const URLS = JSON.parse(box.dataset.urls || '{}');
    let docs = JSON.parse(box.querySelector('.ecc-data').textContent || '[]');
    const rows = box.querySelector('.ecc-rows');
    const render = () => {
      rows.innerHTML = docs.length ? docs.map((d) => rowHtml(d, editable)).join('') : '<div class="text-muted small p-2">No documents in this section.</div>';
      const up = docs.filter((d) => d.uploaded).length, mand = docs.filter((d) => d.mandatory && !d.uploaded).length;
      box.querySelector('.ecc-summary').innerHTML = `${up} of ${docs.length} uploaded` + (mand ? ` · <span class="text-danger fw-semibold">${mand} mandatory pending</span>` : ' · <span class="text-success fw-semibold">all mandatory done</span>');
      box.dispatchEvent(new CustomEvent('ecc:change', { bubbles: true, detail: { missing: mand } }));
    };
    const setDoc = (d) => { const i = docs.findIndex((x) => x.id === d.id); if (i >= 0) docs[i] = d; else docs.push(d); render(); };
    const rowOf = (el) => el.closest('.ecc-row');
    const docOf = (row) => docs.find((x) => x.id === Number(row.dataset.id));
    const showErr = (row, msg) => { const e = row.querySelector('.ecc-err'); e.textContent = msg; e.classList.remove('d-none'); };

    rows.addEventListener('click', async (e) => {
      const row = rowOf(e.target); if (!row) return;
      if (e.target.closest('.ecc-pick')) { row.querySelector('.ecc-file').click(); return; }
      if (e.target.closest('.ecc-del')) {
        const d = docOf(row);
        const msg = d.custom ? `Remove "${d.name}" from the list?` : `Remove the file of "${d.name}"?`;
        const ok = await ((window.GTMS && GTMS.confirm) ? GTMS.confirm(msg, { title: 'Remove?', confirmText: 'Yes, remove', danger: true }) : Promise.resolve(window.confirm(msg)));
        if (!ok) return;
        try {
          const fd = new FormData(); fd.append('doc_id', d.id);
          const j = await post(URLS.remove, fd);
          if (j.removed) { docs = docs.filter((x) => x.id !== d.id); render(); } else setDoc(j.doc);
          toast('success', j.message);
        } catch (err) { showErr(row, err.message); }
      }
    });
    rows.addEventListener('change', async (e) => {
      const row = rowOf(e.target); if (!row) return;
      const d = docOf(row);
      if (e.target.classList.contains('ecc-req')) {
        try {
          const fd = new FormData(); fd.append('doc_id', d.id); fd.append('is_mandatory', e.target.value);
          const j = await post(URLS.req, fd); setDoc(j.doc); toast('success', j.message);
        } catch (err) { showErr(row, err.message); e.target.value = d.mandatory ? '1' : '0'; }
        return;
      }
      if (e.target.classList.contains('ecc-file')) {
        const file = e.target.files && e.target.files[0]; e.target.value = '';
        if (!file) return;
        const prog = row.querySelector('.progress'), bar = prog.querySelector('.progress-bar');
        prog.classList.remove('d-none'); row.querySelectorAll('button').forEach((b) => (b.disabled = true));
        try {
          let j;
          if (file.size > 20 * 1024 * 1024 && typeof GtmsChunkUploader !== 'undefined') {
            const up = new GtmsChunkUploader({ file, chunkSize: 10 * 1024 * 1024, targetModule: box.dataset.chunkModule, referenceId: Number(box.dataset.owner), csrfToken: CSRF,
              onProgress: (p) => { bar.style.width = (p.percent || 0) + '%'; } });
            await up.start();
            const fd = new FormData(); fd.append('doc_id', d.id); fd.append('upload_token', up.uploadToken);
            j = await post(URLS.upload, fd);
          } else {
            j = await new Promise((resolve, reject) => {
              const fd = new FormData(); fd.append('doc_id', d.id); fd.append('file', file); fd.append('_token', CSRF);
              const x = new XMLHttpRequest(); x.open('POST', URLS.upload, true);
              x.setRequestHeader('Accept', 'application/json'); x.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
              x.upload.onprogress = (ev) => { if (ev.lengthComputable) bar.style.width = Math.round(ev.loaded / ev.total * 100) + '%'; };
              x.onload = () => {
                let r;
                try { r = JSON.parse(x.responseText.trim()); } catch { /* Non-JSON server response */ }
                if (x.status >= 200 && x.status < 300 && r?.status && r.doc) {
                  resolve(r);
                  return;
                }
                const messages = {
                  401: 'Sign in again, then retry the upload.',
                  403: 'You do not have permission to upload this document.',
                  413: 'The file exceeds the server upload limit.',
                  419: 'Your session expired. Refresh the page and sign in again.',
                  429: 'Too many requests. Wait a minute and try again.'
                };
                const redirected = x.responseURL && new URL(x.responseURL).pathname !== new URL(URLS.upload, location.href).pathname;
                const message = (r?.errors && Object.values(r.errors)[0]?.[0])
                  || (x.status < 500 && r?.message)
                  || messages[x.status]
                  || (redirected ? 'Upload redirected. Refresh the page and check your login.'
                    : 'Unexpected server response. Refresh the page to check whether the file was saved.');
                reject(new Error(message + ' (HTTP ' + x.status + ')'));
              };
              x.onerror = () => reject(new Error('Network error. Please try again.'));
              x.send(fd);
            });
          }
          setDoc(j.doc); toast('success', j.message);
        } catch (err) { render(); const r2 = rows.querySelector(`.ecc-row[data-id="${d.id}"]`); if (r2) showErr(r2, err.message); }
      }
    });

    const addBtn = box.querySelector('.ecc-add-btn');
    addBtn?.addEventListener('click', async () => {
      const inp = box.querySelector('.ecc-add-name'), err = box.querySelector('.ecc-add-err');
      err.classList.add('d-none'); inp.classList.remove('is-invalid');
      if (inp.value.trim().length < 2) { inp.classList.add('is-invalid'); err.textContent = 'Enter the document name.'; err.classList.remove('d-none'); inp.focus(); return; }
      addBtn.disabled = true;
      try {
        const fd = new FormData(); fd.append(box.dataset.ownerField, box.dataset.owner); fd.append(box.dataset.groupField, box.dataset.group);
        fd.append('document_name', inp.value.trim()); fd.append('is_mandatory', box.querySelector('.ecc-add-mand').checked ? '1' : '0');
        const j = await post(URLS.custom, fd); setDoc(j.doc); inp.value = ''; box.querySelector('.ecc-add-mand').checked = false; toast('success', j.message);
      } catch (e2) { inp.classList.add('is-invalid'); err.textContent = e2.message; err.classList.remove('d-none'); }
      finally { addBtn.disabled = false; }
    });
    box.querySelector('.ecc-add-name')?.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); addBtn.click(); } });
    render();
  }
  const boot = () => document.querySelectorAll('.ecc-checklist:not([data-ready])').forEach((b) => { b.dataset.ready = '1'; init(b); });
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
</script>
@endonce
