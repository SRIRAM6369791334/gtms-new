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
        documents: Array.isArray(boot.documents) ? boot.documents : [],
        paymentRecords: Array.isArray(boot.paymentRecords) ? boot.paymentRecords : []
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
                const recErr = document.getElementById('inv_pay_rec_err');
                recErr?.classList.add('d-none');

                const cards = collectInvPaymentCards();
                let totalApp = 0;
                let hasAnyApp = false;
                let totalPaid = 0;

                for (let idx = 0; idx < cards.length; idx++) {
                    const c = cards[idx];
                    const cardEl = document.querySelectorAll('#inv_payment_cards_container .nabet-pay-card')[idx];
                    const appEl = cardEl?.querySelector('.pay-card-applicable');
                    const paidEl = cardEl?.querySelector('.pay-card-paid');
                    appEl?.classList.remove('is-invalid');
                    paidEl?.classList.remove('is-invalid');

                    if (c.applicable_amount !== null && (isNaN(c.applicable_amount) || c.applicable_amount < 0)) {
                        appEl?.classList.add('is-invalid');
                        if (recErr) { recErr.textContent = `Payment Record #${idx + 1}: Applicable amount must be 0 or greater.`; recErr.classList.remove('d-none'); }
                        notify('error', `Payment Record #${idx + 1}: Applicable amount must be 0 or greater.`);
                        appEl?.focus();
                        return;
                    }
                    if (isNaN(c.amount) || c.amount < 0) {
                        paidEl?.classList.add('is-invalid');
                        if (recErr) { recErr.textContent = `Payment Record #${idx + 1}: Paid amount must be 0 or greater.`; recErr.classList.remove('d-none'); }
                        notify('error', `Payment Record #${idx + 1}: Paid amount must be 0 or greater.`);
                        paidEl?.focus();
                        return;
                    }
                    if (c.applicable_amount !== null && c.applicable_amount > 0 && c.amount > c.applicable_amount + 0.01) {
                        paidEl?.classList.add('is-invalid');
                        if (recErr) { recErr.textContent = `Payment Record #${idx + 1}: Amount Paid cannot exceed Applicable Amount.`; recErr.classList.remove('d-none'); }
                        notify('error', `Payment Record #${idx + 1}: Amount Paid cannot exceed Applicable Amount.`);
                        paidEl?.focus();
                        return;
                    }
                    if (c.applicable_amount !== null) {
                        hasAnyApp = true;
                        totalApp += c.applicable_amount;
                    }
                    totalPaid += c.amount;
                }

                if (hasAnyApp && totalApp > 0 && totalPaid > totalApp + 0.01) {
                    if (recErr) { recErr.textContent = 'Total Amount Paid cannot exceed Total Applicable Amount.'; recErr.classList.remove('d-none'); }
                    notify('error', 'Total Amount Paid cannot exceed Total Applicable Amount.');
                    return;
                }

                let aggStatus = 'pending';
                if (cards.length === 1) {
                    aggStatus = cards[0].payment_status;
                } else if (totalPaid > 0) {
                    aggStatus = (hasAnyApp && totalApp > 0 && totalPaid < totalApp) ? 'partial' : 'paid';
                }
                const lastCard = cards[cards.length - 1] || {};

                const invId = await ensureInvoiceExists();
                const res = await apiJson(saveStepUrl, 'POST', {
                    invoice_id: invId,
                    step: 3,
                    applicable_amount: hasAnyApp ? Math.round(totalApp * 100) / 100 : null,
                    paid_amount: Math.round(totalPaid * 100) / 100,
                    gst_rate: parseFloat(document.getElementById('inv_wiz_gst_rate')?.value || 0) || 0,
                    is_interstate: document.getElementById('inv_wiz_interstate')?.checked ? 1 : 0,
                    items: collectLineItems(),
                    payment_mode: lastCard.payment_mode || 'Online Portal / NEFT / RTGS',
                    payment_status: aggStatus,
                    transaction_date: lastCard.transaction_date || null,
                    transaction_ref: lastCard.transaction_ref || null,
                    notes: lastCard.remarks || null,
                    payment_records: cards
                });
                if (Array.isArray(res.payment_records)) {
                    state.paymentRecords = res.payment_records;
                    syncInvPaymentCardIdsFromState();
                }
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
       STEP 3: PAYMENT SUMMARY (CLONEABLE 7-FIELD PAYMENT RECORD CARDS)
       ====================================================================== */
    function collectInvPaymentCards() {
        const container = document.getElementById('inv_payment_cards_container');
        if (!container) return [];
        const cards = [];
        container.querySelectorAll('.nabet-pay-card').forEach(cardEl => {
            const rawApp = cardEl.querySelector('.pay-card-applicable')?.value.trim() ?? '';
            const rawPaid = cardEl.querySelector('.pay-card-paid')?.value.trim() ?? '';
            const st = (cardEl.querySelector('.pay-card-status')?.value || 'Pending').toLowerCase();
            cards.push({
                id: cardEl.dataset.payId ? parseInt(cardEl.dataset.payId, 10) : null,
                applicable_amount: rawApp === '' ? null : parseFloat(rawApp),
                amount: rawPaid === '' ? 0 : parseFloat(rawPaid),
                payment_status: ['pending', 'partial', 'paid'].includes(st) ? st : 'pending',
                payment_mode: cardEl.querySelector('.pay-card-mode')?.value || 'Online Portal / NEFT / RTGS',
                transaction_date: cardEl.querySelector('.pay-card-date')?.value || null,
                transaction_ref: cardEl.querySelector('.pay-card-ref')?.value.trim() || null,
                remarks: cardEl.querySelector('.pay-card-remarks')?.value.trim() || null,
            });
        });
        return cards;
    }

    function syncInvPaymentCardIdsFromState() {
        const container = document.getElementById('inv_payment_cards_container');
        if (!container) return;
        const cardEls = container.querySelectorAll('.nabet-pay-card');
        cardEls.forEach((el, idx) => {
            if (state.paymentRecords[idx]?.id) {
                el.dataset.payId = String(state.paymentRecords[idx].id);
            }
        });
    }

    function bindStep3() {
        const container = document.getElementById('inv_payment_cards_container');
        const pill = document.getElementById('inv_pay_status_pill');
        const statusText = document.getElementById('inv_disp_status_text');
        const statusSub = document.getElementById('inv_disp_status_sub');
        const dispApp = document.getElementById('inv_disp_applicable');
        const dispPaid = document.getElementById('inv_disp_paid');
        const balDisp = document.getElementById('inv_pay_balance_disp');
        const recCount = document.getElementById('inv_pay_records_count');
        const recErr = document.getElementById('inv_pay_rec_err');
        const addPayBtn = document.getElementById('btn_inv_add_payment');

        const fmtInr = (val) => '₹ ' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        const capStatus = (s) => {
            const v = String(s || 'pending').toLowerCase();
            if (v === 'paid') return 'Paid';
            if (v === 'partial') return 'Partial';
            return 'Pending';
        };

        const createCardEl = (rec = {}, idx = 0) => {
            const card = document.createElement('div');
            card.className = 'nabet-pay-card p-3 rounded-3 border bg-white';
            if (rec.id) card.dataset.payId = String(rec.id);

            const appVal = rec.applicable_amount !== null && rec.applicable_amount !== undefined && rec.applicable_amount !== ''
                ? Number(rec.applicable_amount).toFixed(2)
                : '';
            const paidVal = rec.amount !== null && rec.amount !== undefined && rec.amount !== ''
                ? Number(rec.amount).toFixed(2)
                : '';
            const stVal = capStatus(rec.payment_status);
            const modeVal = rec.payment_mode || 'Online Portal / NEFT / RTGS';
            const dateVal = rec.transaction_date || '';
            const refVal = rec.transaction_ref || '';
            const remVal = rec.remarks || '';

            card.innerHTML = `
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                  <span class="badge bg-primary-subtle text-primary border border-primary-subtle pay-card-num">Payment Record #${idx + 1}</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-rm-pay-card" title="Remove Payment Record">
                  <i class="bi bi-trash3 me-1"></i>Remove
                </button>
              </div>
              <div class="row g-3">
                <div class="col-md-4">
                  <label class="lz-label">Applicable Amount (₹)</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light fw-bold">₹</span>
                    <input type="number" step="0.01" min="0" max="999999999" class="form-control lz-input fw-bold text-end pay-card-applicable" value="${esc(appVal)}" placeholder="0.00">
                  </div>
                </div>
                <div class="col-md-4">
                  <label class="lz-label">Amount Paid (₹)</label>
                  <div class="input-group">
                    <span class="input-group-text bg-light fw-bold text-success">₹</span>
                    <input type="number" step="0.01" min="0" max="999999999" class="form-control lz-input fw-bold text-end pay-card-paid" value="${esc(paidVal)}" placeholder="0.00">
                  </div>
                </div>
                <div class="col-md-4">
                  <label class="lz-label">Payment Status</label>
                  <select class="form-select lz-input pay-card-status">
                    <option value="Pending" ${stVal === 'Pending' ? 'selected' : ''}>Pending Payment</option>
                    <option value="Partial" ${stVal === 'Partial' ? 'selected' : ''}>Part Payment Recorded</option>
                    <option value="Paid" ${stVal === 'Paid' ? 'selected' : ''}>Payment Completed</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="lz-label">Payment Mode</label>
                  <select class="form-select lz-input pay-card-mode">
                    <option value="Online Portal / NEFT / RTGS" ${modeVal === 'Online Portal / NEFT / RTGS' ? 'selected' : ''}>Online Portal / NEFT / RTGS</option>
                    <option value="Bank Challan / DD" ${modeVal === 'Bank Challan / DD' ? 'selected' : ''}>Bank Challan / DD</option>
                    <option value="UPI / Corporate Transfer" ${modeVal === 'UPI / Corporate Transfer' ? 'selected' : ''}>UPI / Corporate Transfer</option>
                    <option value="Cheque / DD" ${modeVal === 'Cheque / DD' ? 'selected' : ''}>Cheque / DD</option>
                  </select>
                </div>
                <div class="col-md-4">
                  <label class="lz-label">Transaction Date</label>
                  <input type="date" class="form-control lz-input pay-card-date" value="${esc(dateVal)}">
                </div>
                <div class="col-md-4">
                  <label class="lz-label">Transaction / UTR Reference Number</label>
                  <input type="text" class="form-control lz-input font-monospace pay-card-ref" maxlength="120" value="${esc(refVal)}" placeholder="Enter transaction / UTR reference">
                </div>
                <div class="col-12">
                  <label class="lz-label">Payment Remarks</label>
                  <input type="text" class="form-control lz-input pay-card-remarks" maxlength="1500" value="${esc(remVal)}" placeholder="Optional payment note or receipt reference">
                </div>
              </div>
            `;
            return card;
        };

        const refreshCardMeta = () => {
            if (!container) return;
            const cards = container.querySelectorAll('.nabet-pay-card');
            if (recCount) recCount.textContent = `${cards.length} Record${cards.length === 1 ? '' : 's'}`;
            cards.forEach((c, idx) => {
                const badge = c.querySelector('.pay-card-num');
                if (badge) badge.textContent = `Payment Record #${idx + 1}`;
                const rm = c.querySelector('.btn-rm-pay-card');
                if (rm) rm.classList.toggle('d-none', cards.length <= 1);
            });
        };

        const syncAmountsAndStatus = (changedCard = null, autoCardStatus = false) => {
            if (changedCard && autoCardStatus) {
                const rawA = changedCard.querySelector('.pay-card-applicable')?.value.trim() ?? '';
                const cApp = rawA === '' ? null : Math.max(0, parseFloat(rawA) || 0);
                const cPaid = Math.max(0, parseFloat(changedCard.querySelector('.pay-card-paid')?.value || 0) || 0);
                const stEl = changedCard.querySelector('.pay-card-status');
                if (stEl) {
                    if (cApp !== null && cApp > 0 && cPaid >= cApp) stEl.value = 'Paid';
                    else if (cPaid > 0) stEl.value = (cApp === null || cApp === 0) ? 'Paid' : 'Partial';
                    else stEl.value = 'Pending';
                }
            }

            const cards = collectInvPaymentCards();
            let hasAnyApp = false;
            let totalApp = 0;
            let totalPaid = 0;
            cards.forEach(c => {
                if (c.applicable_amount !== null && !isNaN(c.applicable_amount)) {
                    hasAnyApp = true;
                    totalApp += Math.max(0, c.applicable_amount);
                }
                totalPaid += Math.max(0, c.amount || 0);
            });

            if (dispApp) dispApp.textContent = hasAnyApp ? fmtInr(totalApp) : '— (TBD)';
            if (dispPaid) dispPaid.textContent = fmtInr(totalPaid);

            if (balDisp) {
                if (hasAnyApp && totalApp > 0) {
                    const bal = Math.max(0, totalApp - totalPaid);
                    balDisp.innerHTML = totalPaid > totalApp + 0.01
                        ? '<span class="text-danger fw-semibold">Paid amount exceeds Applicable Amount.</span>'
                        : `Balance Due: <strong class="${bal > 0 ? 'text-danger' : 'text-success'}">${fmtInr(bal)}</strong>`;
                } else {
                    balDisp.textContent = 'Enter Applicable Amount & Amount Paid below to track balance.';
                }
            }

            let overall = 'Pending';
            if (cards.length === 1) {
                overall = capStatus(cards[0].payment_status);
            } else if (totalPaid > 0) {
                overall = (hasAnyApp && totalApp > 0 && totalPaid < totalApp) ? 'Partial' : 'Paid';
            }

            if (statusText) statusText.textContent = overall;
            if (statusSub) {
                statusSub.textContent = overall === 'Paid'
                    ? 'Payment completed & settled'
                    : (overall === 'Partial' ? 'Partial remittance recorded' : 'Awaiting payment confirmation');
            }
            if (!pill) return;
            if (overall === 'Paid') {
                pill.style.background = '#ecfdf5'; pill.style.color = '#059669'; pill.style.borderColor = '#a7f3d0';
                pill.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i>Payment Completed';
            } else if (overall === 'Partial') {
                pill.style.background = '#eff6ff'; pill.style.color = '#1d4ed8'; pill.style.borderColor = '#bfdbfe';
                pill.innerHTML = '<i class="bi bi-pie-chart-fill me-1"></i>Part Payment Recorded';
            } else {
                pill.style.background = '#fffbeb'; pill.style.color = '#d97706'; pill.style.borderColor = '#fde68a';
                pill.innerHTML = '<i class="bi bi-clock-history me-1"></i>Pending Payment';
            }
        };

        // Initial cards from saved paymentRecords or invoice scalar fields
        if (container) {
            container.innerHTML = '';
            const inv = boot.invoice;
            const initialList = state.paymentRecords.length
                ? state.paymentRecords
                : [{
                    id: null,
                    applicable_amount: inv?.applicable_amount ?? '',
                    amount: inv?.paid_amount > 0 ? inv.paid_amount : '',
                    payment_status: inv?.payment_status ?? 'pending',
                    payment_mode: inv?.payment_mode || 'Online Portal / NEFT / RTGS',
                    transaction_date: inv?.transaction_date || '',
                    transaction_ref: inv?.transaction_ref || '',
                    remarks: inv?.notes || '',
                }];
            initialList.forEach((rec, idx) => container.appendChild(createCardEl(rec, idx)));
            refreshCardMeta();
        }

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

            const allCardEls = container ? container.querySelectorAll('.nabet-pay-card') : [];
            if (sub > 0) {
                tax = Math.round(((sub * rate) / 100) * 100) / 100;
                grand = Math.round((sub + tax) * 100) / 100;
                if (syncApplicable && allCardEls.length === 1) {
                    const firstApp = allCardEls[0].querySelector('.pay-card-applicable');
                    if (firstApp) firstApp.value = grand.toFixed(2);
                }
            } else {
                const rawSum = collectInvPaymentCards().reduce((s, c) => s + (c.applicable_amount !== null ? Math.max(0, c.applicable_amount) : 0), 0);
                grand = rawSum;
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
            syncAmountsAndStatus(allCardEls.length === 1 && syncApplicable ? allCardEls[0] : null, syncApplicable);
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

        addPayBtn?.addEventListener('click', () => {
            if (!container) return;
            recErr?.classList.add('d-none');
            const idx = container.querySelectorAll('.nabet-pay-card').length;
            const card = createCardEl({
                id: null,
                applicable_amount: '',
                amount: '',
                payment_status: 'pending',
                payment_mode: 'Online Portal / NEFT / RTGS',
                transaction_date: '',
                transaction_ref: '',
                remarks: '',
            }, idx);
            container.appendChild(card);
            refreshCardMeta();
            recalcLineAndTax(false);
            card.querySelector('.pay-card-applicable')?.focus();
        });

        container?.addEventListener('click', e => {
            const rm = e.target.closest('.btn-rm-pay-card');
            if (!rm) return;
            const allCards = container.querySelectorAll('.nabet-pay-card');
            if (allCards.length <= 1) return;
            rm.closest('.nabet-pay-card')?.remove();
            refreshCardMeta();
            recalcLineAndTax(false);
        });

        container?.addEventListener('input', e => {
            const cardEl = e.target.closest('.nabet-pay-card');
            if (!cardEl) return;
            const isAmt = e.target.classList.contains('pay-card-applicable') || e.target.classList.contains('pay-card-paid');
            syncAmountsAndStatus(cardEl, isAmt);
            if (isAmt) recalcLineAndTax(false);
        });

        container?.addEventListener('change', e => {
            if (e.target.classList.contains('pay-card-status')) {
                syncAmountsAndStatus(null, false);
            }
        });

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

        const payCards = collectInvPaymentCards();
        const hasAnyCardApp = payCards.some(c => c.applicable_amount !== null && !isNaN(c.applicable_amount));
        const sumCardApp = payCards.reduce((s, c) => s + (c.applicable_amount !== null ? Math.max(0, c.applicable_amount) : 0), 0);
        const sumCardPaid = payCards.reduce((s, c) => s + Math.max(0, c.amount || 0), 0);
        const payApplicable = hasAnyCardApp ? '₹ ' + Number(sumCardApp).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) : '— (TBD)';
        const payPaid = '₹ ' + Number(sumCardPaid).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        let payStatus = 'Pending';
        if (payCards.length === 1) {
            const st = String(payCards[0].payment_status || 'pending').toLowerCase();
            payStatus = st === 'paid' ? 'Paid' : (st === 'partial' ? 'Partial' : 'Pending');
        } else if (sumCardPaid > 0) {
            payStatus = (hasAnyCardApp && sumCardApp > 0 && sumCardPaid < sumCardApp) ? 'Partial' : 'Paid';
        }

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

        const payRecsHtml = payCards.length
            ? `<div class="mt-2">${payCards.map((r, idx) => `<div class="small text-muted">${idx + 1}. ${r.applicable_amount !== null ? `Applicable: <strong>₹${Number(r.applicable_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong> &bull; ` : ''}Paid: <strong class="text-success">₹${Number(r.amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong> &bull; <span class="text-uppercase">${esc(r.payment_status)}</span> &bull; ${esc(r.payment_mode)} &bull; ${esc(r.transaction_date || '—')} ${r.transaction_ref ? '(' + esc(r.transaction_ref) + ')' : ''}${r.remarks ? ' — ' + esc(r.remarks) : ''}</div>`).join('')}</div>`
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
                title: `3. Line Items, GST & Payment Summary (${payCards.length} Record${payCards.length === 1 ? '' : 's'})`,
                body: `${itemsHtml}<div class="small"><strong>GST:</strong> ${esc(gstRate)}% (${isInter ? 'IGST' : 'CGST+SGST'}) &bull; <strong>Total Applicable:</strong> ${esc(payApplicable)} &bull; <strong>Total Paid:</strong> ${esc(payPaid)} &bull; <strong>Status:</strong> ${esc(payStatus)}</div>${payRecsHtml}`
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
