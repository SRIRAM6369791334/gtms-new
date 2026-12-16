/* ==========================================================================
   GTMS NABET INVOICES — 4-STEP CATEGORY WIZARD CONTROLLER
   Steps: 1 Category -> 2 Documents -> 3 Payment Summary -> 4 Final Preview
   ========================================================================== */
(function () {
    'use strict';

    const boot = window.NABET_INVOICE_BOOTSTRAP || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const saveStepUrl = boot.endpoints?.saveStep || '/nabet/invoices/save-step';
    const baseUrl = boot.endpoints?.baseUrl || '/nabet/invoices';

    const CATEGORY_LABELS = {
        annual: 'Annual Invoice',
        training_program: 'Training Program Invoice',
        other: 'Other'
    };

    const state = {
        currentStep: 1,
        invoiceId: boot.invoice?.id || null,
        invoiceNo: boot.invoice?.invoice_no || null,
        selectedCategory: CATEGORY_LABELS[boot.invoice?.invoice_category] ? boot.invoice.invoice_category : 'annual',
        documents: Array.isArray(boot.documents) ? boot.documents : []
    };

    const ALLOWED_EXTS = [
        'pdf','doc','docx','xls','xlsx','csv','txt','rtf','ppt','pptx',
        'png','jpg','jpeg','webp','gif','bmp','tif','tiff',
        'zip','rar','7z','kml','kmz','t02','gpx','geojson','dwg','dxf'
    ];
    const MAX_FILE_BYTES = 50 * 1024 * 1024 * 1024;
    const CHUNK_THRESHOLD_BYTES = 10 * 1024 * 1024;
    const CHUNK_SIZE_BYTES = 2 * 1024 * 1024;

    function esc(str) {
        return String(str || '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function notify(type, message) {
        if (window.toastr && typeof window.toastr[type] === 'function') {
            window.toastr[type](message);
        }
    }

    function showBanner(bannerId, type, message) {
        const el = document.getElementById(bannerId);
        if (!el) return;
        el.className = 'nabet-state-banner show nabet-state-' + type;
        const icon = el.querySelector('i');
        if (icon) {
            icon.className = type === 'loading'
                ? 'bi bi-arrow-repeat fs-5'
                : (type === 'success' ? 'bi bi-check-circle-fill fs-5' : 'bi bi-exclamation-triangle-fill fs-5');
        }
        const msg = el.querySelector('.nabet-state-msg');
        if (msg) msg.textContent = message;
        if (type !== 'loading') {
            clearTimeout(el._timer);
            el._timer = setTimeout(() => el.classList.remove('show'), 4000);
        }
    }

    async function apiJson(url, method, payload) {
        const res = await fetch(url, {
            method,
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: payload ? JSON.stringify(payload) : undefined
        });
        const data = await res.json().catch(() => ({ status: 0, message: 'Server error' }));
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(firstErr || data.message || 'Request failed');
        }
        return data;
    }

    async function apiForm(url, formData) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
            body: formData
        });
        const data = await res.json().catch(() => ({ status: 0, message: 'Upload error' }));
        if (!res.ok) {
            const firstErr = data.errors ? Object.values(data.errors)[0]?.[0] : null;
            throw new Error(firstErr || data.message || 'Upload failed');
        }
        return data;
    }

    function syncInvoiceUrl(invId, invNo) {
        state.invoiceId = invId;
        state.invoiceNo = invNo;
        const badge = document.getElementById('inv_wiz_no_badge');
        if (badge && invNo) badge.innerHTML = `<i class="bi bi-receipt-cutoff"></i> ${esc(invNo)}`;
        try {
            const nextPath = `/nabet/invoices/${invId}/edit?step=${state.currentStep}`;
            window.history.replaceState({}, '', nextPath);
        } catch (e) {}
    }

    function collectStep1Payload() {
        return {
            invoice_id: state.invoiceId,
            step: 1,
            invoice_category: state.selectedCategory,
            invoice_title: document.getElementById('inv_wiz_title')?.value.trim() || null,
            nabet_application_id: document.getElementById('inv_wiz_app_id')?.value || null,
            nabet_bank_account_id: document.getElementById('inv_wiz_bank_id')?.value || null,
            invoice_date: document.getElementById('inv_wiz_date')?.value || null,
            bill_to_name: document.getElementById('inv_wiz_bill_to_name')?.value.trim() || null,
            bill_to_gstin: document.getElementById('inv_wiz_gstin')?.value.trim().toUpperCase() || null,
            bill_to_address: document.getElementById('inv_wiz_address')?.value.trim() || null
        };
    }

    async function ensureInvoiceExists() {
        if (state.invoiceId) return state.invoiceId;
        const res = await apiJson(saveStepUrl, 'POST', collectStep1Payload());
        syncInvoiceUrl(res.invoice_id, res.invoice_no);
        return state.invoiceId;
    }

    function goToStep(stepNum) {
        const target = Math.min(4, Math.max(1, parseInt(stepNum, 10) || 1));
        state.currentStep = target;

        document.querySelectorAll('.nabet-step-pane').forEach(p => {
            p.classList.toggle('active', parseInt(p.dataset.step, 10) === target);
        });

        document.querySelectorAll('#nabet_inv_stepper .sp-step').forEach(s => {
            const idx = parseInt(s.dataset.stepTarget, 10);
            s.classList.remove('active', 'done');
            const circ = s.querySelector('.circ');
            if (idx < target) {
                s.classList.add('done');
                if (circ) circ.innerHTML = '<i class="bi bi-check-lg"></i>';
            } else if (idx === target) {
                s.classList.add('active');
                if (circ) circ.textContent = String(idx);
            } else {
                if (circ) circ.textContent = String(idx);
            }
        });

        const stripStep = document.getElementById('inv_strip_step_indicator');
        if (stripStep) stripStep.innerHTML = `<i class="bi bi-signpost-split"></i> Step ${target} of 4`;

        if (target === 4) renderStep4Preview();

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('step', String(target));
            window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function syncSelectedCategoryUI() {
        const label = CATEGORY_LABELS[state.selectedCategory] || 'Annual Invoice';
        const strip = document.getElementById('inv_strip_selected_category');
        const disp = document.getElementById('inv_step1_selected_display');
        if (strip) strip.textContent = label;
        if (disp) disp.textContent = label;
        document.querySelectorAll('.js-inv-selected-cat-text').forEach(el => { el.textContent = label; });
        document.querySelectorAll('#inv-step-1 .nabet-cat-card').forEach(c => {
            c.classList.toggle('selected', c.dataset.categoryCode === state.selectedCategory);
        });
    }

    function hydrateFormFromDB() {
        const inv = boot.invoice;
        if (!inv) return;
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };

        setVal('inv_wiz_title', inv.invoice_title);
        setVal('inv_wiz_app_id', inv.nabet_application_id || '');
        if (inv.nabet_bank_account_id) setVal('inv_wiz_bank_id', inv.nabet_bank_account_id);
        setVal('inv_wiz_date', inv.invoice_date);
        setVal('inv_wiz_bill_to_name', inv.bill_to_name);
        setVal('inv_wiz_gstin', inv.bill_to_gstin);
        setVal('inv_wiz_address', inv.bill_to_address);

        setVal('inv_wiz_gst_rate', String(parseInt(inv.gst_rate ?? 0, 10) || 0));
        const interChk = document.getElementById('inv_wiz_interstate');
        if (interChk) interChk.checked = Boolean(inv.is_interstate);

        setVal('inv_applicable_amount', inv.applicable_amount ?? '');
        setVal('inv_paid_amount', inv.paid_amount ?? '');
        setVal('inv_pay_mode', inv.payment_mode || 'Online Portal / NEFT / RTGS');
        const stCap = inv.payment_status
            ? (inv.payment_status.charAt(0).toUpperCase() + inv.payment_status.slice(1))
            : 'Pending';
        setVal('inv_pay_status_select', stCap);
        setVal('inv_pay_date', inv.transaction_date);
        setVal('inv_pay_txn_ref', inv.transaction_ref);
        setVal('inv_pay_remarks', inv.notes);

        const decl = document.getElementById('inv_declaration_check');
        const sub = document.getElementById('btn_inv_final_submit');
        if (decl && inv.declaration_accepted) {
            decl.checked = true;
            if (sub) sub.disabled = false;
        }
    }

    function collectLineItems() {
        const items = [];
        document.querySelectorAll('#inv_wiz_items_tbody .inv-wiz-item-row').forEach(tr => {
            const desc = tr.querySelector('.inv-item-desc')?.value.trim() || '';
            const sac = tr.querySelector('.inv-item-sac')?.value.trim() || '998349';
            const qty = parseFloat(tr.querySelector('.inv-item-qty')?.value) || 1;
            const price = parseFloat(tr.querySelector('.inv-item-price')?.value) || 0;
            if (desc) {
                items.push({ description: desc, sac_code: sac, quantity: qty, unit_price: price });
            }
        });
        return items;
    }

    function addLineItemRow(item = null) {
        const tbody = document.getElementById('inv_wiz_items_tbody');
        if (!tbody) return;
        const catLabel = CATEGORY_LABELS[state.selectedCategory] || 'NABET Invoice Service';
        const desc = item?.description ?? catLabel;
        const sac = item?.sac_code ?? '998349';
        const qty = item?.quantity ?? 1;
        const price = item?.unit_price ?? 0;
        const lineAmt = qty * price;
        const tr = document.createElement('tr');
        tr.className = 'inv-wiz-item-row';
        tr.innerHTML = `
          <td><input type="text" class="form-control form-control-sm inv-item-desc" value="${esc(desc)}" placeholder="Service / Fee Description"></td>
          <td><input type="text" class="form-control form-control-sm font-monospace inv-item-sac" value="${esc(sac)}"></td>
          <td><input type="number" class="form-control form-control-sm inv-item-qty text-end" value="${qty}" min="0.01" step="0.01"></td>
          <td><input type="number" class="form-control form-control-sm inv-item-price text-end" value="${price}" min="0" step="0.01"></td>
          <td class="text-end fw-bold inv-item-line-total pe-2">${Number(lineAmt).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</td>
          <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1 btn-rm-wiz-item"><i class="bi bi-x"></i></button></td>
        `;
        tbody.appendChild(tr);
    }

    async function persistStepAndAdvance(fromStep, nextStep) {
        try {
            if (fromStep === 1) {
                const res = await apiJson(saveStepUrl, 'POST', collectStep1Payload());
                syncInvoiceUrl(res.invoice_id, res.invoice_no);
                notify('success', 'Invoice category saved.');
            } else if (fromStep === 3) {
                const appAmtEl = document.getElementById('inv_applicable_amount');
                const paidAmtEl = document.getElementById('inv_paid_amount');
                const appErr = document.getElementById('inv_applicable_err');
                const paidErr = document.getElementById('inv_paid_err');
                appErr?.classList.add('d-none');
                paidErr?.classList.add('d-none');
                appAmtEl?.classList.remove('is-invalid');
                paidAmtEl?.classList.remove('is-invalid');

                const rawApp = appAmtEl?.value.trim() ?? '';
                const rawPaid = paidAmtEl?.value.trim() ?? '';
                const appAmt = rawApp === '' ? null : parseFloat(rawApp);
                const paidAmt = rawPaid === '' ? 0 : parseFloat(rawPaid);

                if (appAmt !== null && (isNaN(appAmt) || appAmt < 0)) {
                    appAmtEl?.classList.add('is-invalid');
                    if (appErr) { appErr.textContent = 'Applicable amount must be 0 or greater.'; appErr.classList.remove('d-none'); }
                    notify('error', 'Applicable amount must be 0 or greater.');
                    appAmtEl?.focus();
                    return;
                }
                if (isNaN(paidAmt) || paidAmt < 0) {
                    paidAmtEl?.classList.add('is-invalid');
                    if (paidErr) { paidErr.textContent = 'Paid amount must be 0 or greater.'; paidErr.classList.remove('d-none'); }
                    notify('error', 'Paid amount must be 0 or greater.');
                    paidAmtEl?.focus();
                    return;
                }
                if (appAmt !== null && appAmt > 0 && paidAmt > appAmt) {
                    paidAmtEl?.classList.add('is-invalid');
                    if (paidErr) { paidErr.textContent = 'Paid amount cannot exceed applicable amount.'; paidErr.classList.remove('d-none'); }
                    notify('error', 'Paid amount cannot exceed applicable amount.');
                    paidAmtEl?.focus();
                    return;
                }

                const invId = await ensureInvoiceExists();
                const rawSt = (document.getElementById('inv_pay_status_select')?.value || 'Pending').toLowerCase();
                const res = await apiJson(saveStepUrl, 'POST', {
                    invoice_id: invId,
                    step: 3,
                    applicable_amount: appAmt,
                    paid_amount: paidAmt,
                    gst_rate: parseFloat(document.getElementById('inv_wiz_gst_rate')?.value || 0) || 0,
                    is_interstate: document.getElementById('inv_wiz_interstate')?.checked ? 1 : 0,
                    items: collectLineItems(),
                    payment_mode: document.getElementById('inv_pay_mode')?.value || 'Online Portal / NEFT / RTGS',
                    payment_status: ['pending', 'partial', 'paid'].includes(rawSt) ? rawSt : 'pending',
                    transaction_date: document.getElementById('inv_pay_date')?.value || null,
                    transaction_ref: document.getElementById('inv_pay_txn_ref')?.value.trim() || null,
                    notes: document.getElementById('inv_pay_remarks')?.value.trim() || null
                });
                syncInvoiceUrl(res.invoice_id, res.invoice_no);
                notify('success', 'Payment & transaction details saved.');
            }
            goToStep(nextStep);
        } catch (err) {
            notify('error', err.message || 'Could not save step.');
        }
    }

    /* ======================================================================
       STEP 1 EVENTS
       ====================================================================== */
    function bindStep1() {
        document.querySelectorAll('#inv-step-1 .nabet-cat-card').forEach(card => {
            const selectFn = () => {
                state.selectedCategory = card.dataset.categoryCode;
                syncSelectedCategoryUI();
            };
            card.addEventListener('click', selectFn);
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectFn(); }
            });
        });

        document.getElementById('btn_inv_jump_step1')?.addEventListener('click', () => goToStep(1));

        document.getElementById('inv_wiz_app_id')?.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const titleEl = document.getElementById('inv_wiz_title');
            const nameEl = document.getElementById('inv_wiz_bill_to_name');
            const addrEl = document.getElementById('inv_wiz_address');
            if (opt?.dataset.org && nameEl && !nameEl.value.trim()) nameEl.value = opt.dataset.org;
            if (opt?.dataset.city && addrEl && !addrEl.value.trim()) addrEl.value = opt.dataset.city;
            if (opt?.dataset.appNo && titleEl && !titleEl.value.trim()) {
                titleEl.value = `${opt.dataset.category || 'NABET Application'} (${opt.dataset.appNo})`;
            }
        });
    }

    /* ======================================================================
       STEP 2: DOCUMENTS UPLOAD (ADD DOCUMENT + MULTI-UPLOAD)
       ====================================================================== */
    function validatePickedFiles(files, bannerId) {
        const valid = [];
        const rejected = [];
        Array.from(files || []).forEach(f => {
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            if (!ALLOWED_EXTS.includes(ext)) rejected.push(`${f.name} (unsupported .${ext})`);
            else if (f.size > MAX_FILE_BYTES) rejected.push(`${f.name} (>50 GB)`);
            else valid.push(f);
        });
        if (rejected.length) showBanner(bannerId, 'error', 'Rejected: ' + rejected.join(', '));
        return valid;
    }

    async function uploadSingleFileChunked(file, bannerId) {
        const initRes = await apiJson('/api/upload/chunk/init', 'POST', {
            file_name: file.name,
            file_size: file.size,
            mime_type: file.type || 'application/octet-stream',
            chunk_size: CHUNK_SIZE_BYTES,
            target_module: 'nabet_invoice'
        });
        const token = initRes.upload_token;
        const cSize = initRes.chunk_size || CHUNK_SIZE_BYTES;
        const total = Math.max(1, Math.ceil(file.size / cSize));

        for (let idx = 0; idx < total; idx++) {
            const slice = file.slice(idx * cSize, Math.min(file.size, (idx + 1) * cSize));
            const fd = new FormData();
            fd.append('upload_token', token);
            fd.append('chunk_index', String(idx));
            fd.append('chunk', slice, file.name);
            showBanner(bannerId, 'loading', `Uploading ${file.name} (${idx + 1}/${total} chunks)...`);
            await apiForm('/api/upload/chunk/upload', fd);
        }
        return token;
    }

    async function uploadInvoiceFiles(rawFiles, title = '') {
        const picked = validatePickedFiles(rawFiles, 'inv_step2_state_banner');
        if (!picked.length) return [];
        const invId = await ensureInvoiceExists();

        const fd = new FormData();
        if (title) fd.append('document_title', title);
        const smallFiles = [];
        const chunkTokens = [];
        for (const f of picked) {
            if (f.size > CHUNK_THRESHOLD_BYTES) {
                chunkTokens.push(await uploadSingleFileChunked(f, 'inv_step2_state_banner'));
            } else {
                smallFiles.push(f);
            }
        }
        smallFiles.forEach(f => fd.append('files[]', f));
        chunkTokens.forEach(tok => fd.append('upload_tokens[]', tok));

        showBanner('inv_step2_state_banner', 'loading', `Uploading ${picked.length} file(s)...`);
        const res = await apiForm(`${baseUrl}/${invId}/documents`, fd);
        showBanner('inv_step2_state_banner', 'success', `${res.documents.length} file(s) uploaded and saved.`);
        return res.documents || [];
    }

    function renderFileRowHTML(file) {
        return `
          <div class="nabet-file-row">
            <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
              <div class="nabet-file-icon"><i class="bi bi-file-earmark-check-fill"></i></div>
              <div class="nabet-file-info">
                <div class="nabet-file-title">${esc(file.title)}</div>
                <div class="nabet-file-meta">
                  <span><i class="bi bi-paperclip"></i> ${esc(file.name)}</span>
                  <span>&bull; ${esc(file.size)}</span>
                  <span>&bull; ${esc(file.date)}</span>
                </div>
              </div>
            </div>
            <div class="d-flex align-items-center gap-1 flex-shrink-0">
              <a href="${esc(file.view_url)}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-info py-0 px-2" title="View Document"><i class="bi bi-eye"></i></a>
              <a href="${esc(file.download_url)}" class="btn btn-sm btn-outline-primary py-0 px-2" title="Download Document"><i class="bi bi-download"></i></a>
              ${file.readonly ? '<span class="badge bg-light text-muted border ms-1" style="font-size:0.66rem;">From App Step 7</span>' : `<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-inv-replace-file" data-file-id="${esc(file.id)}" title="Replace / Re-upload"><i class="bi bi-arrow-repeat"></i></button>
              <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-inv-rm-file" data-file-id="${esc(file.id)}" title="Remove Document"><i class="bi bi-trash3"></i></button>`}
            </div>
          </div>
        `;
    }

    function renderStep2Documents() {
        const list = document.getElementById('inv_step2_documents_list');
        const badge = document.getElementById('inv_step2_doc_count_badge');
        if (badge) badge.textContent = `${state.documents.length} File${state.documents.length === 1 ? '' : 's'}`;
        if (!list) return;
        list.innerHTML = state.documents.length
            ? state.documents.map(f => renderFileRowHTML(f)).join('')
            : `<div class="nabet-empty-state">
                 <span><i class="bi bi-folder2-open me-2"></i>No invoice documents uploaded yet.</span>
                 <button type="button" class="btn btn-sm btn-navy" onclick="document.getElementById('inv_step2_file_input').click()">Upload First Document</button>
               </div>`;
    }

    function bindStep2() {
        document.getElementById('btn_inv_step2_upload_doc')?.addEventListener('click', () => document.getElementById('inv_step2_file_input')?.click());
        document.getElementById('btn_inv_step2_add_doc')?.addEventListener('click', () => {
            document.getElementById('nabet_inv_add_doc_title').value = '';
            document.getElementById('nabet_inv_add_doc_files').value = '';
            document.getElementById('nabet_inv_add_doc_error').classList.add('d-none');
            bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetInvAddDocModal')).show();
        });

        async function pushDirect(rawFiles) {
            try {
                const uploaded = await uploadInvoiceFiles(rawFiles);
                state.documents.push(...uploaded);
                renderStep2Documents();
            } catch (err) {
                showBanner('inv_step2_state_banner', 'error', err.message);
            }
        }

        document.getElementById('inv_step2_file_input')?.addEventListener('change', e => {
            if (!e.target.files.length) return;
            pushDirect(e.target.files);
            e.target.value = '';
        });

        const dz = document.getElementById('inv_step2_dropzone');
        if (dz) {
            ['dragenter', 'dragover'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.add('drag-over'); }));
            ['dragleave', 'drop'].forEach(ev => dz.addEventListener(ev, e => { e.preventDefault(); dz.classList.remove('drag-over'); }));
            dz.addEventListener('drop', e => { if (e.dataTransfer?.files?.length) pushDirect(e.dataTransfer.files); });
        }

        document.getElementById('nabet_inv_add_doc_form')?.addEventListener('submit', async e => {
            e.preventDefault();
            const title = document.getElementById('nabet_inv_add_doc_title').value.trim();
            const files = document.getElementById('nabet_inv_add_doc_files').files;
            const errEl = document.getElementById('nabet_inv_add_doc_error');

            if (!title) { errEl.textContent = 'Document Name / Title is required.'; errEl.classList.remove('d-none'); return; }
            if (!files.length) { errEl.textContent = 'Please select at least one file to upload.'; errEl.classList.remove('d-none'); return; }
            errEl.classList.add('d-none');

            try {
                const uploaded = await uploadInvoiceFiles(files, title);
                state.documents.push(...uploaded);
                renderStep2Documents();
                bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetInvAddDocModal')).hide();
            } catch (err) {
                errEl.textContent = err.message;
                errEl.classList.remove('d-none');
            }
        });

        document.getElementById('inv_step2_documents_list')?.addEventListener('click', async e => {
            const repBtn = e.target.closest('.btn-inv-replace-file');
            if (repBtn) {
                const fileId = repBtn.dataset.fileId;
                const picker = document.createElement('input');
                picker.type = 'file';
                picker.addEventListener('change', async () => {
                    const file = picker.files?.[0];
                    if (!file) return;
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!ALLOWED_EXTS.includes(ext)) { notify('error', `Unsupported file type .${ext}.`); return; }
                    if (file.size > MAX_FILE_BYTES) { notify('error', 'Replacement file must be 50 GB or less.'); return; }
                    const fd = new FormData();
                    fd.append('file', file);
                    try {
                        const res = await apiForm(`${baseUrl}/documents/${fileId}/replace`, fd);
                        const idx = state.documents.findIndex(x => String(x.id) === String(fileId));
                        if (idx >= 0) state.documents[idx] = res.document;
                        renderStep2Documents();
                        notify('success', `Replaced with "${res.document.name}".`);
                    } catch (err) { notify('error', err.message); }
                });
                picker.click();
                return;
            }

            const rmBtn = e.target.closest('.btn-inv-rm-file');
            if (rmBtn) {
                const fileId = rmBtn.dataset.fileId;
                try {
                    await apiJson(`${baseUrl}/documents/${fileId}`, 'DELETE');
                    state.documents = state.documents.filter(f => String(f.id) !== String(fileId));
                    renderStep2Documents();
                    notify('warning', 'Attachment deleted.');
                } catch (err) { notify('error', err.message); }
            }
        });

        renderStep2Documents();
    }

    /* ======================================================================
       STEP 3: PAYMENT SUMMARY (EXACT FEE LEDGER UI)
       ====================================================================== */
    function bindStep3() {
        const appInput = document.getElementById('inv_applicable_amount');
        const paidInput = document.getElementById('inv_paid_amount');
        const statusSel = document.getElementById('inv_pay_status_select');
        const pill = document.getElementById('inv_pay_status_pill');
        const statusText = document.getElementById('inv_disp_status_text');
        const statusSub = document.getElementById('inv_disp_status_sub');
        const dispApp = document.getElementById('inv_disp_applicable');
        const dispPaid = document.getElementById('inv_disp_paid');
        const balDisp = document.getElementById('inv_pay_balance_disp');

        const fmtInr = (val) => '₹ ' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const syncAmountsAndStatus = (autoStatus = false) => {
            const rawApp = appInput?.value.trim() ?? '';
            const appAmt = rawApp === '' ? null : Math.max(0, parseFloat(rawApp) || 0);
            const paidAmt = Math.max(0, parseFloat(paidInput?.value || 0) || 0);

            if (dispApp) dispApp.textContent = appAmt !== null ? fmtInr(appAmt) : '— (TBD)';
            if (dispPaid) dispPaid.textContent = fmtInr(paidAmt);

            if (balDisp) {
                if (appAmt !== null && appAmt > 0) {
                    const bal = Math.max(0, appAmt - paidAmt);
                    balDisp.innerHTML = paidAmt > appAmt
                        ? '<span class="text-danger fw-semibold">Paid amount exceeds Applicable Amount.</span>'
                        : `Balance Due: <strong class="${bal > 0 ? 'text-danger' : 'text-success'}">${fmtInr(bal)}</strong>`;
                } else {
                    balDisp.textContent = 'Enter Applicable Amount & Paid Amount below to track balance.';
                }
            }

            if (autoStatus && statusSel) {
                if (appAmt !== null && appAmt > 0 && paidAmt >= appAmt) {
                    statusSel.value = 'Paid';
                } else if (paidAmt > 0) {
                    statusSel.value = (appAmt === null || appAmt === 0) ? 'Paid' : 'Partial';
                } else {
                    statusSel.value = 'Pending';
                }
            }

            const v = statusSel?.value || 'Pending';
            if (statusText) statusText.textContent = v;
            if (statusSub) {
                statusSub.textContent = v === 'Paid'
                    ? 'Payment completed & settled'
                    : (v === 'Partial' ? 'Partial remittance recorded' : 'Awaiting payment confirmation');
            }
            if (!pill) return;
            if (v === 'Paid') {
                pill.style.background = '#ecfdf5'; pill.style.color = '#059669'; pill.style.borderColor = '#a7f3d0';
                pill.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Payment Completed';
            } else if (v === 'Partial') {
                pill.style.background = '#eff6ff'; pill.style.color = '#1d4ed8'; pill.style.borderColor = '#bfdbfe';
                pill.innerHTML = '<i class="bi bi-pie-chart-fill me-1"></i>Part Payment Recorded';
            } else {
                pill.style.background = '#fffbeb'; pill.style.color = '#d97706'; pill.style.borderColor = '#fde68a';
                pill.innerHTML = '<i class="bi bi-clock-history me-1"></i>Pending Payment';
            }
        };

        const gstSel = document.getElementById('inv_wiz_gst_rate');
        const interChk = document.getElementById('inv_wiz_interstate');
        const tbody = document.getElementById('inv_wiz_items_tbody');

        const initialItems = Array.isArray(boot.invoice?.items) && boot.invoice.items.length
            ? boot.invoice.items
            : [{ description: CATEGORY_LABELS[state.selectedCategory] || 'NABET Invoice Service', sac_code: '998349', quantity: 1, unit_price: 0 }];
        initialItems.forEach(it => addLineItemRow(it));

        const recalcLineAndTax = (syncApplicable = false) => {
            let sub = 0;
            document.querySelectorAll('#inv_wiz_items_tbody .inv-wiz-item-row').forEach(tr => {
                const q = parseFloat(tr.querySelector('.inv-item-qty')?.value) || 0;
                const p = parseFloat(tr.querySelector('.inv-item-price')?.value) || 0;
                const lt = q * p;
                sub += lt;
                const cell = tr.querySelector('.inv-item-line-total');
                if (cell) cell.textContent = lt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            });
            const rate = parseFloat(gstSel?.value || 0) || 0;
            const inter = Boolean(interChk?.checked);
            let tax = 0, grand = 0;

            if (sub > 0) {
                tax = Math.round(((sub * rate) / 100) * 100) / 100;
                grand = Math.round((sub + tax) * 100) / 100;
                if (syncApplicable && appInput) appInput.value = grand.toFixed(2);
            } else {
                const rawA = parseFloat(appInput?.value || 0) || 0;
                grand = rawA;
                if (rate > 0 && grand > 0) {
                    sub = Math.round((grand / (1 + rate / 100)) * 100) / 100;
                    tax = Math.round((grand - sub) * 100) / 100;
                } else {
                    sub = grand;
                    tax = 0;
                }
            }

            const cgst = inter ? 0 : Math.round((tax / 2) * 100) / 100;
            const sgst = inter ? 0 : Math.round((tax - cgst) * 100) / 100;

            document.getElementById('inv_tax_subtotal').textContent = fmtInr(sub);
            document.getElementById('inv_tax_half_rate').textContent = String(rate / 2);
            document.getElementById('inv_tax_half_rate2').textContent = String(rate / 2);
            document.getElementById('inv_tax_full_rate').textContent = String(rate);
            document.getElementById('inv_tax_cgst_wrap').classList.toggle('d-none', inter);
            document.getElementById('inv_tax_sgst_wrap').classList.toggle('d-none', inter);
            document.getElementById('inv_tax_igst_wrap').classList.toggle('d-none', !inter);
            document.getElementById('inv_tax_cgst').textContent = fmtInr(cgst);
            document.getElementById('inv_tax_sgst').textContent = fmtInr(sgst);
            document.getElementById('inv_tax_igst').textContent = fmtInr(tax);
            document.getElementById('inv_tax_grand').textContent = fmtInr(grand);
            syncAmountsAndStatus(syncApplicable);
        };

        document.getElementById('btn_inv_add_item_row')?.addEventListener('click', () => {
            addLineItemRow({ description: '', sac_code: '998349', quantity: 1, unit_price: 0 });
        });
        tbody?.addEventListener('input', () => recalcLineAndTax(true));
        tbody?.addEventListener('click', e => {
            const rm = e.target.closest('.btn-rm-wiz-item');
            if (!rm) return;
            if (tbody.querySelectorAll('.inv-wiz-item-row').length > 1) {
                rm.closest('tr')?.remove();
                recalcLineAndTax(true);
            }
        });
        gstSel?.addEventListener('change', () => recalcLineAndTax(true));
        interChk?.addEventListener('change', () => recalcLineAndTax(true));

        appInput?.addEventListener('input', () => recalcLineAndTax(false));
        paidInput?.addEventListener('input', () => syncAmountsAndStatus(true));
        statusSel?.addEventListener('change', () => syncAmountsAndStatus(false));
        recalcLineAndTax(false);
    }

    /* ======================================================================
       STEP 4: FINAL PREVIEW & SUBMIT
       ====================================================================== */
    function renderStep4Preview() {
        const catLabel = CATEGORY_LABELS[state.selectedCategory] || 'Annual Invoice';
        const title = document.getElementById('inv_wiz_title')?.value.trim() || '—';
        const billTo = document.getElementById('inv_wiz_bill_to_name')?.value.trim() || catLabel;
        const invDate = document.getElementById('inv_wiz_date')?.value || '—';

        const rawAppAmt = document.getElementById('inv_applicable_amount')?.value.trim() ?? '';
        const payApplicable = rawAppAmt !== '' ? '₹ ' + Number(rawAppAmt).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '— (TBD)';
        const payPaid = '₹ ' + Number(document.getElementById('inv_paid_amount')?.value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const payMode = document.getElementById('inv_pay_mode')?.value || '—';
        const payStatus = document.getElementById('inv_pay_status_select')?.value || 'Pending';
        const payRef = document.getElementById('inv_pay_txn_ref')?.value.trim() || 'Pending / Not entered';
        const payDate = document.getElementById('inv_pay_date')?.value || '—';
        const payRemarks = document.getElementById('inv_pay_remarks')?.value.trim() || '—';

        document.getElementById('inv_prev_kpi_cat').textContent = catLabel;
        document.getElementById('inv_prev_kpi_title').textContent = title !== '—' ? title : billTo;
        document.getElementById('inv_prev_kpi_docs').textContent = `${state.documents.length} File${state.documents.length === 1 ? '' : 's'}`;
        document.getElementById('inv_prev_kpi_no').textContent = state.invoiceNo || 'Draft';
        document.getElementById('inv_prev_kpi_pay').textContent = `${payStatus} (${payPaid})`;
        document.getElementById('inv_prev_kpi_app').textContent = `Applicable: ${payApplicable}`;

        const lineItems = collectLineItems();
        const gstRate = document.getElementById('inv_wiz_gst_rate')?.value || '0';
        const isInter = document.getElementById('inv_wiz_interstate')?.checked;
        const itemsHtml = lineItems.length
            ? `<div class="mb-2">${lineItems.map((it, i) => `<div class="small">${i + 1}. <strong>${esc(it.description)}</strong> (SAC: ${esc(it.sac_code)}) &mdash; ${it.quantity} &times; ₹${Number(it.unit_price).toLocaleString('en-IN', { minimumFractionDigits: 2 })} = <strong>₹${(it.quantity * it.unit_price).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong></div>`).join('')}</div>`
            : '';

        const sections = [
            {
                step: 1,
                icon: 'bi-tags-fill',
                title: '1. Invoice Category & Details',
                body: `<div class="small"><strong>Category:</strong> ${esc(catLabel)} &bull; <strong>Title / Subject:</strong> ${esc(title)} &bull; <strong>Organization / Bill To:</strong> ${esc(billTo)} &bull; <strong>Date:</strong> ${esc(invDate)}</div>`
            },
            {
                step: 2,
                icon: 'bi-paperclip',
                title: `2. Uploaded Invoice Documents (${state.documents.length})`,
                body: state.documents.length
                    ? `<ul class="mb-0 small">${state.documents.map(f => `<li><strong>${esc(f.title)}</strong> (${esc(f.name)} &bull; ${esc(f.size)})</li>`).join('')}</ul>`
                    : '<span class="text-muted small">No documents attached yet.</span>'
            },
            {
                step: 3,
                icon: 'bi-cash-coin',
                title: '3. Line Items, GST & Payment Summary',
                body: `${itemsHtml}<div class="small"><strong>GST:</strong> ${esc(gstRate)}% (${isInter ? 'IGST' : 'CGST+SGST'}) &bull; <strong>Applicable / Total:</strong> ${esc(payApplicable)} &bull; <strong>Paid:</strong> ${esc(payPaid)} &bull; <strong>Status:</strong> ${esc(payStatus)} &bull; <strong>Mode:</strong> ${esc(payMode)} &bull; <strong>Date:</strong> ${esc(payDate)} &bull; <strong>UTR Ref:</strong> ${esc(payRef)}</div><div class="small text-muted mt-1"><strong>Remarks:</strong> ${esc(payRemarks)}</div>`
            }
        ];

        const wrap = document.getElementById('inv_step4_preview_sections');
        if (wrap) {
            wrap.innerHTML = sections.map(sec => `
              <div class="nabet-preview-panel">
                <div class="nabet-preview-head">
                  <div class="d-flex align-items-center gap-2"><i class="bi ${sec.icon} text-primary"></i><h6 class="fw-bold text-dark mb-0">${sec.title}</h6></div>
                  <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3 btn-inv-preview-goto" data-goto="${sec.step}"><i class="bi bi-pencil-square me-1"></i>Edit Step ${sec.step}</button>
                </div>
                <div class="nabet-preview-body">${sec.body}</div>
              </div>
            `).join('');
        }
    }

    function bindSharedEvents() {
        document.querySelectorAll('#nabet_inv_stepper .sp-step').forEach(s => {
            s.addEventListener('click', () => goToStep(s.dataset.stepTarget));
        });
        document.querySelectorAll('.inv-next-btn').forEach(btn => {
            btn.addEventListener('click', () => persistStepAndAdvance(state.currentStep, parseInt(btn.dataset.next, 10)));
        });
        document.querySelectorAll('.inv-prev-btn').forEach(btn => {
            btn.addEventListener('click', () => goToStep(btn.dataset.prev));
        });
        document.getElementById('inv_step4_preview_sections')?.addEventListener('click', e => {
            const btn = e.target.closest('.btn-inv-preview-goto');
            if (btn) goToStep(btn.dataset.goto);
        });

        const declChk = document.getElementById('inv_declaration_check');
        const submitBtn = document.getElementById('btn_inv_final_submit');
        declChk?.addEventListener('change', () => { if (submitBtn) submitBtn.disabled = !declChk.checked; });

        submitBtn?.addEventListener('click', async () => {
            if (!declChk?.checked) {
                notify('error', 'Please accept the declaration checkbox before final submission.');
                return;
            }
            try {
                const invId = await ensureInvoiceExists();
                const res = await apiJson(saveStepUrl, 'POST', {
                    invoice_id: invId,
                    step: 4,
                    declaration_accepted: true
                });
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'success',
                        title: 'NABET Invoice Saved!',
                        text: `Invoice ${res.invoice_no} has been saved successfully.`,
                        confirmButtonColor: '#0F1E4D',
                        confirmButtonText: 'View Invoice'
                    }).then(() => {
                        window.location.href = res.show_url;
                    });
                } else {
                    window.location.href = res.show_url;
                }
            } catch (err) {
                notify('error', err.message || 'Could not submit invoice.');
            }
        });
    }

    // Refresh remittance bank select when Bank Account modal adds/updates accounts
    window.addEventListener('nabet:banks-updated', function (ev) {
        const sel = document.getElementById('inv_wiz_bank_id');
        if (!sel) return;
        const accounts = ev.detail?.accounts || [];
        const chosen = ev.detail?.preferredId || sel.value;
        sel.innerHTML = `<option value="">— Default / Optional —</option>` + accounts.map(a =>
            `<option value="${a.id}" ${String(chosen) === String(a.id) ? 'selected' : ''}>${esc(a.bank_name)} — ${esc(a.account_number)}${a.is_default ? ' (Default)' : ''}</option>`
        ).join('');
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('gtms-nabet-invoice-wizard')) return;
        hydrateFormFromDB();
        syncSelectedCategoryUI();
        bindStep1();
        bindStep2();
        bindStep3();
        bindSharedEvents();

        const params = new URLSearchParams(window.location.search);
        const initialStep = parseInt(params.get('step'), 10);
        if (initialStep >= 1 && initialStep <= 4) goToStep(initialStep);
    });
})();
