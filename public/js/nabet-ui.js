/* ==========================================================================
   GTMS NABET ACCREDITATION MODULE — LIVE 9-STEP WIZARD CONTROLLER
   100% Standalone Backend Integration (/nabet/api/*)
   ========================================================================== */
(function () {
    'use strict';

    const boot = window.NABET_BOOTSTRAP || {};
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const baseApi = boot.endpoints?.baseApi || '/nabet/api';
    const saveStepUrl = boot.endpoints?.saveStep || '/nabet/api/applications/save-step';

    const state = {
        currentStep: 1,
        applicationId: boot.application?.id || null,
        applicationNo: boot.application?.application_no || null,
        selectedCategory: boot.application?.category_name || 'QCI–NABET EIA Consultant Organization',
        selectedCategoryCode: boot.application?.category_code || 'EIA',
        selectedAssessmentId: boot.application?.selected_assessment_id || null,
        raRecords: Array.isArray(boot.raRecords) ? boot.raRecords : [],
        saRecords: Array.isArray(boot.saRecords) ? boot.saRecords : [],
        activeAssessTrack: 'RA',
        step4Categories: Array.isArray(boot.step4Categories) ? boot.step4Categories : [],
        step4Employees: Array.isArray(boot.step4Employees) ? boot.step4Employees : [],
        step4UnassignedCategories: Array.isArray(boot.step4UnassignedCategories) ? boot.step4UnassignedCategories : [],
        collapsedEmployees: {},
        ncFilter: 'all',
        ncThreads: Array.isArray(boot.ncThreads) ? boot.ncThreads : [],
        repoCategories: Array.isArray(boot.repoCategories) ? boot.repoCategories : [],
        invoiceDocCategories: Array.isArray(boot.invoiceDocCategories) ? boot.invoiceDocCategories : [],
        activeRepoFolderUid: null,
        step7ResultsFiles: Array.isArray(boot.step7ResultsFiles) ? boot.step7ResultsFiles : [],
        paymentRecords: Array.isArray(boot.paymentRecords) ? boot.paymentRecords : []
    };

    const ALLOWED_EXTS = [
        'pdf','doc','docx','xls','xlsx','csv','txt','rtf','ppt','pptx',
        'png','jpg','jpeg','webp','gif','bmp','tif','tiff',
        'zip','rar','7z','kml','kmz','t02','gpx','geojson','dwg','dxf'
    ];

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

    const MAX_NABET_FILE_BYTES = 50 * 1024 * 1024 * 1024; // 50 GB (large files go in chunks)
    const CHUNK_THRESHOLD_BYTES = 10 * 1024 * 1024;
    const CHUNK_SIZE_BYTES = 2 * 1024 * 1024;

    function validatePickedFiles(files, bannerId) {
        const valid = [];
        const rejected = [];
        Array.from(files || []).forEach(f => {
            const ext = (f.name.split('.').pop() || '').toLowerCase();
            if (!ALLOWED_EXTS.includes(ext)) rejected.push(`${f.name} (unsupported .${ext})`);
            else if (f.size > MAX_NABET_FILE_BYTES) rejected.push(`${f.name} (>50 GB)`);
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
            target_module: 'nabet'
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

    async function apiJson(url, method, payload) {
        if (method !== 'GET' && document.getElementById('ca-wizard')) throw new Error('Use Save changes in the edit toolbar.');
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
        if (document.getElementById('ca-wizard')) throw new Error('Use Documents in the edit toolbar.');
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

    function syncApplicationUrl(appId, appNo, showUrl) {
        state.applicationId = appId;
        state.applicationNo = appNo;
        const badge = document.getElementById('nabet_app_no_badge');
        if (badge && appNo) badge.innerHTML = `<i class="bi bi-award"></i> ${esc(appNo)}`;
        const viewBtn = document.getElementById('btn_top_view_dossier');
        if (viewBtn && showUrl) {
            viewBtn.href = showUrl;
            viewBtn.classList.remove('d-none');
        }
        try {
            const nextPath = `/nabet-infographic/${appId}?step=${state.currentStep}`;
            if (!document.getElementById('ca-wizard')) window.history.replaceState({}, '', nextPath);
        } catch (e) {}
    }

    async function ensureApplicationExists() {
        if (state.applicationId) return state.applicationId;
        const data = await apiJson(saveStepUrl, 'POST', {
            step: 1,
            category_code: state.selectedCategoryCode
        });
        syncApplicationUrl(data.application_id, data.application_no, data.show_url);
        return state.applicationId;
    }

    function findRepoFolder(uid) {
        for (const cat of state.repoCategories) {
            const found = cat.folders.find(f => String(f.uid) === String(uid));
            if (found) return { cat, folder: found, group: 'repo' };
        }
        for (const cat of state.invoiceDocCategories) {
            const found = cat.folders.find(f => String(f.uid) === String(uid));
            if (found) return { cat, folder: found, group: 'invoice_doc' };
        }
        return null;
    }

    /* ======================================================================
       NAVIGATION & STEPPER
       ====================================================================== */
    function goToStep(stepNum) {
        const target = Math.min(10, Math.max(1, parseInt(stepNum, 10) || 1));
        state.currentStep = target;

        document.querySelectorAll('.nabet-step-pane').forEach(p => {
            p.classList.toggle('active', parseInt(p.dataset.step, 10) === target);
        });

        document.querySelectorAll('#nabet_stepper .sp-step').forEach(s => {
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

        const stripStep = document.getElementById('strip_step_indicator');
        if (stripStep) stripStep.innerHTML = `<i class="bi bi-signpost-split"></i> Step ${target} of 10`;

        if (target === 10) renderStep9Preview();

        try {
            const url = new URL(window.location.href);
            url.searchParams.set('step', String(target));
            if (!document.getElementById('ca-wizard')) window.history.replaceState({}, '', url.toString());
        } catch (e) {}

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    async function persistCurrentStepBeforeNext(fromStep, nextStep) {
        try {
            if (fromStep === 1) {
                const res = await apiJson(saveStepUrl, 'POST', {
                    application_id: state.applicationId,
                    step: 1,
                    category_code: state.selectedCategoryCode
                });
                syncApplicationUrl(res.application_id, res.application_no, res.show_url);
                notify('success', 'Step 1 category saved.');
            } else if (fromStep === 2) {
                const orgNameEl = document.getElementById('nabet_org_name');
                const editorEl = document.getElementById('nabet_org_editor');
                const editorErr = document.getElementById('nabet_org_editor_err');
                const orgName = orgNameEl?.value.trim() || '';
                const editorText = (editorEl?.innerText || '').trim();

                orgNameEl?.classList.remove('is-invalid');
                if (editorErr) editorErr.classList.add('d-none');

                if (orgName.length < 2) {
                    orgNameEl?.classList.add('is-invalid');
                    notify('error', 'Organization Name is required (minimum 2 characters).');
                    orgNameEl?.focus();
                    return;
                }
                if (!editorText) {
                    if (editorErr) { editorErr.classList.remove('d-none'); editorErr.classList.add('d-block'); }
                    notify('error', 'Organization Details & Accreditation Profile content is required.');
                    editorEl?.focus();
                    return;
                }
                const res = await apiJson(saveStepUrl, 'POST', {
                    application_id: state.applicationId,
                    step: 2,
                    organization_name: orgName,
                    accreditation_ref: document.getElementById('nabet_org_reg')?.value.trim() || null,
                    headquarters_location: document.getElementById('nabet_org_city')?.value.trim() || null,
                    organization_details_html: editorEl?.innerHTML || ''
                });
                syncApplicationUrl(res.application_id, res.application_no, res.show_url);
                notify('success', 'Organization details saved.');
            } else if (fromStep === 3) {
                const track = state.activeAssessTrack === 'SA' ? 'SA' : 'RA';
                const trackList = track === 'SA' ? state.saRecords : state.raRecords;
                const errId = track === 'SA' ? 'sa_input_error' : 'ra_input_error';
                const errEl = document.getElementById(errId);
                if (errEl) errEl.classList.add('d-none');

                if (!trackList.length) {
                    const msg = `Add at least one ${track} record (or switch to ${track === 'RA' ? 'SA' : 'RA'} Records) before continuing.`;
                    if (errEl) {
                        errEl.textContent = msg;
                        errEl.classList.remove('d-none');
                    }
                    notify('error', msg);
                    document.getElementById(track === 'SA' ? 'input_sa_number' : 'input_ra_number')?.focus();
                    return;
                }

                const activeInTrack = trackList.find(r => String(r.id) === String(state.selectedAssessmentId));
                if (!activeInTrack) {
                    const pick = trackList[0];
                    await apiJson(`${baseApi}/assessments/${pick.id}/select`, 'POST');
                    state.selectedAssessmentId = pick.id;
                    renderAssessmentTables();
                }
            } else if (fromStep === 8) {
                const recErr = document.getElementById('nabet_pay_rec_err');
                if (recErr) recErr.classList.add('d-none');

                const cards = collectPaymentCards();
                let totalApp = 0;
                let hasAnyApp = false;
                let totalPaid = 0;

                for (let idx = 0; idx < cards.length; idx++) {
                    const c = cards[idx];
                    const cardEl = document.querySelectorAll('#nabet_payment_cards_container .nabet-pay-card')[idx];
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

                const res = await apiJson(saveStepUrl, 'POST', {
                    application_id: state.applicationId,
                    step: 8,
                    applicable_amount: hasAnyApp ? Math.round(totalApp * 100) / 100 : null,
                    paid_amount: Math.round(totalPaid * 100) / 100,
                    payment_mode: lastCard.payment_mode || 'Online Portal / NEFT / RTGS',
                    payment_status: aggStatus,
                    transaction_date: lastCard.transaction_date || null,
                    transaction_ref: lastCard.transaction_ref || null,
                    payment_remarks: lastCard.remarks || null,
                    payment_records: cards
                });
                if (Array.isArray(res.payment_records)) {
                    state.paymentRecords = res.payment_records;
                    syncPaymentCardIdsFromState();
                }
                syncApplicationUrl(res.application_id, res.application_no, res.show_url);
                notify('success', 'Payment details saved.');
            }
            goToStep(nextStep);
        } catch (err) {
            notify('error', err.message || 'Could not save step.');
        }
    }

    /* ======================================================================
       STEP 1 & STEP 2 HYDRATION
       ====================================================================== */
    function syncSelectedCategoryUI() {
        document.getElementById('strip_selected_category').textContent = state.selectedCategory;
        document.getElementById('step1_selected_display').textContent = state.selectedCategory;
        document.getElementById('step1_selected_code').textContent = 'Scheme: ' + state.selectedCategoryCode;
        document.querySelectorAll('.js-selected-category-text').forEach(el => {
            el.textContent = state.selectedCategory;
        });
        document.querySelectorAll('.nabet-cat-card').forEach(c => {
            c.classList.toggle('selected', c.dataset.categoryCode === state.selectedCategoryCode);
        });
        if (typeof renderStep7InvoiceDocs === 'function') {
            activeStep7InvCat = 'all';
            renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
        }
    }

    function hydrateFormFieldsFromDB() {
        const app = boot.application;
        if (!app) {
            // Clear default demo text when creating a brand new application
            const orgNameEl = document.getElementById('nabet_org_name');
            const orgRegEl = document.getElementById('nabet_org_reg');
            const orgCityEl = document.getElementById('nabet_org_city');
            const editorEl = document.getElementById('nabet_org_editor');
            if (orgNameEl) orgNameEl.value = '';
            if (orgRegEl) orgRegEl.value = '';
            if (orgCityEl) orgCityEl.value = '';
            if (editorEl) editorEl.innerHTML = '';
            return;
        }
        const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val ?? ''; };
        setVal('nabet_org_name', app.organization_name);
        setVal('nabet_org_reg', app.accreditation_ref);
        setVal('nabet_org_city', app.headquarters_location);
        const editorEl = document.getElementById('nabet_org_editor');
        if (editorEl) editorEl.innerHTML = app.organization_details_html || '';

        const decl = document.getElementById('nabet_declaration_check');
        const sub = document.getElementById('btn_nabet_final_submit');
        if (decl && app.declaration_accepted) {
            decl.checked = true;
            if (sub) sub.disabled = false;
        }
    }

    function bindStep1() {
        document.querySelectorAll('.nabet-cat-card').forEach(card => {
            const selectFn = () => {
                state.selectedCategory = card.dataset.category;
                state.selectedCategoryCode = card.dataset.categoryCode;
                syncSelectedCategoryUI();
            };
            card.addEventListener('click', selectFn);
            card.addEventListener('keydown', e => {
                if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); selectFn(); }
            });
        });
        document.getElementById('btn_jump_step1')?.addEventListener('click', () => goToStep(1));
    }

    function updateEditorStats() {
        const editor = document.getElementById('nabet_org_editor');
        const stats = document.getElementById('nabet_editor_stats');
        if (!editor || !stats) return;
        const text = (editor.innerText || '').trim();
        const words = text ? text.split(/\s+/).length : 0;
        stats.textContent = `Words: ${words} • Characters: ${text.length}`;
    }

    function bindStep2() {
        const editor = document.getElementById('nabet_org_editor');
        if (!editor) return;
        document.querySelectorAll('.nabet-tb-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                editor.focus();
                document.execCommand(btn.dataset.cmd, false, btn.dataset.val || null);
                updateEditorStats();
            });
        });
        document.getElementById('nabet_org_name')?.addEventListener('input', function () {
            if (this.value.trim().length >= 2) this.classList.remove('is-invalid');
        });
        editor.addEventListener('input', () => {
            updateEditorStats();
            if ((editor.innerText || '').trim()) {
                const err = document.getElementById('nabet_org_editor_err');
                if (err) { err.classList.add('d-none'); err.classList.remove('d-block'); }
            }
        });
        updateEditorStats();
    }

    /* ======================================================================
       STEP 3: ASSESSMENT PROCESS (RA & SA LIVE CRUD)
       ====================================================================== */
    function renderAssessmentTables() {
        const renderList = (type, list, tbodyId, badgeId) => {
            const tbody = document.getElementById(tbodyId);
            const badge = document.getElementById(badgeId);
            if (badge) badge.textContent = `${list.length} Record${list.length === 1 ? '' : 's'}`;
            if (!tbody) return;

            if (!list.length) {
                tbody.innerHTML = `<tr><td colspan="4" class="text-center text-muted py-3 small">No ${type} records added yet.</td></tr>`;
                return;
            }

            tbody.innerHTML = list.map(rec => {
                const isSel = String(state.selectedAssessmentId) === String(rec.id);
                return `
                  <tr class="nabet-record-row ${isSel ? 'selected-record' : ''}" data-rec-type="${type}" data-rec-id="${rec.id}">
                    <td><input type="radio" name="nabet_active_assessment" class="form-check-input" ${isSel ? 'checked' : ''}></td>
                    <td>
                      <span class="fw-bold text-dark font-monospace">${type}-${rec.number}</span>
                      <div class="small text-muted" style="font-size:0.72rem;">Serial Entry #${rec.number}</div>
                    </td>
                    <td><span class="badge ${isSel ? 'bg-primary text-white' : 'bg-light text-dark border'} rounded-pill">${isSel ? 'Selected' : esc(rec.status)}</span></td>
                    <td class="text-end">
                      <div class="d-inline-flex gap-1">
                        <button type="button" class="btn btn-sm btn-outline-warning py-0 px-2 btn-edit-assess" data-type="${type}" data-id="${rec.id}" title="Edit"><i class="bi bi-pencil"></i></button>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-del-assess" data-type="${type}" data-id="${rec.id}" title="Remove"><i class="bi bi-trash3"></i></button>
                      </div>
                    </td>
                  </tr>
                `;
            }).join('');
        };

        renderList('RA', state.raRecords, 'ra_records_tbody', 'ra_count_badge');
        renderList('SA', state.saRecords, 'sa_records_tbody', 'sa_count_badge');

        const trackList = state.activeAssessTrack === 'SA' ? state.saRecords : state.raRecords;
        const activeRec = trackList.find(r => String(r.id) === String(state.selectedAssessmentId));
        const lbl = document.getElementById('nabet_selected_assessment_label');
        const bdg = document.getElementById('nabet_selected_assessment_badge');
        if (lbl && bdg) {
            if (activeRec) {
                lbl.textContent = `${activeRec.type} Record #${activeRec.number} (Serial: ${activeRec.number})`;
                bdg.textContent = `Type: ${activeRec.type}`;
                bdg.className = `badge ${activeRec.type === 'SA' ? 'bg-success' : 'bg-primary'} text-white rounded-pill px-3 py-1`;
            } else {
                lbl.textContent = `No ${state.activeAssessTrack} assessment record selected yet`;
                bdg.textContent = `${state.activeAssessTrack} Needed`;
                bdg.className = 'badge bg-secondary text-white rounded-pill px-3 py-1';
            }
        }
    }

    function syncAssessmentTrackUI(track) {
        const chosen = track === 'SA' ? 'SA' : 'RA';
        state.activeAssessTrack = chosen;

        document.querySelectorAll('#nabet_assess_track_selector .nabet-track-option').forEach(opt => {
            const isActive = opt.dataset.track === chosen;
            opt.classList.toggle('active', isActive);
            opt.classList.toggle('border-primary', isActive && chosen === 'RA');
            opt.classList.toggle('border-success', isActive && chosen === 'SA');
            const radio = opt.querySelector('input[type="radio"]');
            if (radio) radio.checked = isActive;
        });

        document.getElementById('nabet_panel_ra')?.classList.toggle('d-none', chosen !== 'RA');
        document.getElementById('nabet_panel_sa')?.classList.toggle('d-none', chosen !== 'SA');
        renderAssessmentTables();
    }

    function bindStep3() {
        const all = [...state.raRecords, ...state.saRecords];
        const currentSelected = all.find(r => String(r.id) === String(state.selectedAssessmentId));
        if (currentSelected) {
            state.activeAssessTrack = currentSelected.type === 'SA' ? 'SA' : 'RA';
        } else if (state.saRecords.length > 0 && state.raRecords.length === 0) {
            state.activeAssessTrack = 'SA';
        } else {
            state.activeAssessTrack = 'RA';
        }

        document.querySelectorAll('input[name="nabet_assess_track"]').forEach(radio => {
            radio.addEventListener('change', async () => {
                const nextTrack = radio.value === 'SA' ? 'SA' : 'RA';
                syncAssessmentTrackUI(nextTrack);
                const list = nextTrack === 'SA' ? state.saRecords : state.raRecords;
                if (list.length > 0 && !list.some(r => String(r.id) === String(state.selectedAssessmentId))) {
                    try {
                        await apiJson(`${baseApi}/assessments/${list[0].id}/select`, 'POST');
                        state.selectedAssessmentId = list[0].id;
                        renderAssessmentTables();
                    } catch (err) {}
                }
            });
        });
        const addRecord = async (type, inputId, errId) => {
            const input = document.getElementById(inputId);
            const err = document.getElementById(errId);
            const val = parseInt(input.value, 10);
            if (!val || val < 1 || val > 9999) {
                err.textContent = `Please enter a valid ${type} serial number between 1 and 9999.`;
                err.classList.remove('d-none');
                return;
            }
            err.classList.add('d-none');
            try {
                const appId = await ensureApplicationExists();
                const res = await apiJson(`${baseApi}/applications/${appId}/assessments`, 'POST', {
                    record_type: type,
                    serial_number: val
                });
                const list = type === 'RA' ? state.raRecords : state.saRecords;
                list.push(res.record);
                list.sort((a, b) => a.number - b.number);
                state.selectedAssessmentId = res.record.id;
                input.value = '';
                renderAssessmentTables();
                notify('success', `${res.record.label} saved.`);
            } catch (e) {
                err.textContent = e.message;
                err.classList.remove('d-none');
            }
        };

        document.getElementById('btn_add_ra_record')?.addEventListener('click', () => addRecord('RA', 'input_ra_number', 'ra_input_error'));
        document.getElementById('btn_add_sa_record')?.addEventListener('click', () => addRecord('SA', 'input_sa_number', 'sa_input_error'));

        document.getElementById('nabet-step-3')?.addEventListener('click', async e => {
            const editBtn = e.target.closest('.btn-edit-assess');
            if (editBtn) {
                e.stopPropagation();
                const type = editBtn.dataset.type;
                const list = type === 'RA' ? state.raRecords : state.saRecords;
                const rec = list.find(r => String(r.id) === String(editBtn.dataset.id));
                if (!rec) return;
                const nextVal = await GTMS.prompt(`Edit ${type} Serial Number (1 - 9999):`, String(rec.number));
                if (nextVal === null) return;
                const parsed = parseInt(nextVal, 10);
                if (!parsed || parsed < 1 || parsed > 9999) {
                    notify('error', `Please enter a valid ${type} serial number between 1 and 9999.`);
                    return;
                }
                try {
                    const res = await apiJson(`${baseApi}/assessments/${rec.id}`, 'PUT', { serial_number: parsed });
                    rec.number = res.record.number;
                    rec.label = res.record.label;
                    list.sort((a, b) => a.number - b.number);
                    renderAssessmentTables();
                    notify('success', `Updated to ${rec.label}.`);
                } catch (err) { notify('error', err.message); }
                return;
            }

            const delBtn = e.target.closest('.btn-del-assess');
            if (delBtn) {
                e.stopPropagation();
                try {
                    const res = await apiJson(`${baseApi}/assessments/${delBtn.dataset.id}`, 'DELETE');
                    state.raRecords = state.raRecords.filter(r => String(r.id) !== String(delBtn.dataset.id));
                    state.saRecords = state.saRecords.filter(r => String(r.id) !== String(delBtn.dataset.id));
                    state.selectedAssessmentId = res.selected_id || null;
                    renderAssessmentTables();
                    notify('info', 'Assessment record removed.');
                } catch (err) { notify('error', err.message); }
                return;
            }

            const row = e.target.closest('.nabet-record-row');
            if (row) {
                try {
                    await apiJson(`${baseApi}/assessments/${row.dataset.recId}/select`, 'POST');
                    state.selectedAssessmentId = row.dataset.recId;
                    syncAssessmentTrackUI(row.dataset.recType || state.activeAssessTrack);
                } catch (err) { notify('error', err.message); }
            }
        });

        syncAssessmentTrackUI(state.activeAssessTrack);
    }

    /* ======================================================================
       SHARED ATTACHMENT ROW RENDERER
       ====================================================================== */
    function renderFileRowHTML(file, ctx, key) {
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
              <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2 btn-nabet-replace-file" data-file-drop-trigger
                      data-ctx="${ctx}" data-key="${esc(key)}" data-file-id="${esc(file.id)}" title="Replace / Re-upload"><i class="bi bi-arrow-repeat"></i></button>
              <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-nabet-rm-file"
                      data-ctx="${ctx}" data-key="${esc(key)}" data-file-id="${esc(file.id)}" title="Remove Document"><i class="bi bi-trash3"></i></button>
            </div>
          </div>
        `;
    }

    async function uploadRealFiles({ section, categoryKey, repoFolderId, ncRecordId, employeeId, title, files, bannerId }) {
        const picked = validatePickedFiles(files, bannerId);
        if (!picked.length) return [];
        const appId = await ensureApplicationExists();
        const fd = new FormData();
        fd.append('section', section);
        if (categoryKey) fd.append('category_key', categoryKey);
        if (repoFolderId) fd.append('repository_folder_id', String(repoFolderId));
        if (ncRecordId) fd.append('nc_record_id', String(ncRecordId));
        if (employeeId) fd.append('nabet_employee_id', String(employeeId));
        if (title) fd.append('document_title', title);

        const smallFiles = [];
        const chunkTokens = [];
        for (const f of picked) {
            if (f.size > CHUNK_THRESHOLD_BYTES) {
                chunkTokens.push(await uploadSingleFileChunked(f, bannerId));
            } else {
                smallFiles.push(f);
            }
        }
        smallFiles.forEach(f => fd.append('files[]', f));
        chunkTokens.forEach(tok => fd.append('upload_tokens[]', tok));

        showBanner(bannerId, 'loading', `Uploading ${picked.length} file(s)...`);
        const res = await apiForm(`${baseApi}/applications/${appId}/documents`, fd);
        showBanner(bannerId, 'success', `${res.documents.length} file(s) uploaded and saved.`);
        return res.documents || [];
    }

    /* ======================================================================
       STEP 4: APPLICATION DOCUMENTS (MULTI-EMPLOYEE 4.1–4.7)
       ====================================================================== */
    function rebuildStep4Summary() {
        const map = {};
        state.step4Categories.forEach(c => { map[c.key] = []; });
        state.step4Employees.forEach(emp => {
            (emp.categories || []).forEach(c => {
                if (!map[c.key]) map[c.key] = [];
                map[c.key].push(...(c.files || []));
            });
        });
        state.step4UnassignedCategories.forEach(c => {
            if (!map[c.key]) map[c.key] = [];
            map[c.key].push(...(c.files || []));
        });
        state.step4Categories.forEach(c => { c.files = map[c.key] || []; });
    }

    function syncStep4DropzoneEmpSelect() {
        const sel = document.getElementById('step4_dz_target_emp');
        if (!sel) return;
        const prev = sel.value;
        if (!state.step4Employees.length) {
            sel.innerHTML = '<option value="">-- Add an employee first --</option>';
            return;
        }
        sel.innerHTML = state.step4Employees.map((emp, idx) =>
            `<option value="${emp.id}">${idx + 1}. ${esc(emp.name)}${emp.designation ? ' (' + esc(emp.designation) + ')' : ''}</option>`
        ).join('');
        if (prev && state.step4Employees.some(e => String(e.id) === String(prev))) {
            sel.value = prev;
        }
    }

    function renderCategoryCardsHTML(categories, empId) {
        const empAttr = empId ? `data-emp-id="${empId}"` : '';
        return (categories || []).map(cat => {
            const files = cat.files || [];
            const filesHTML = files.length
                ? files.map(f => renderFileRowHTML(f, 'step4', cat.key)).join('')
                : `<div class="nabet-empty-state">
                     <span><i class="bi bi-cloud-upload me-2"></i>No documents uploaded yet for <strong>${esc(cat.title)}</strong>. ${window.GTMS_DROP_HINT || ''}</span>
                     <button type="button" class="btn btn-sm btn-outline-primary btn-step4-quick-upload" data-key="${cat.key}" ${empAttr}>Upload First File</button>
                   </div>`;

            return `
              <div class="nabet-doc-cat-card">
                <div class="nabet-doc-cat-head">
                  <div class="nabet-doc-cat-title-wrap">
                    <span class="nabet-doc-num">${cat.num}</span>
                    <div>
                      <div class="nabet-doc-cat-title">${esc(cat.title)}</div>
                      <div class="small text-muted" style="font-size:0.73rem;">${files.length} attachment${files.length === 1 ? '' : 's'} uploaded</div>
                    </div>
                  </div>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <button type="button" class="btn btn-sm btn-outline-primary fw-semibold btn-step4-add-doc" data-key="${cat.key}" data-title="${esc(cat.title)}" ${empAttr}>
                      <i class="bi bi-plus-circle me-1"></i>Add Document
                    </button>
                    <button type="button" class="btn btn-sm btn-navy fw-semibold btn-step4-quick-upload" data-key="${cat.key}" ${empAttr}>
                      <i class="bi bi-upload me-1"></i>Upload Document
                    </button>
                    <input type="file" class="d-none step4-file-input" data-key="${cat.key}" ${empAttr} multiple>
                  </div>
                </div>
                <div class="nabet-attachment-list">${filesHTML}</div>
              </div>
            `;
        }).join('');
    }

    function renderStep4() {
        const empWrap = document.getElementById('step4_employees_container');
        const unWrap = document.getElementById('step4_unassigned_container');
        if (!empWrap) return;

        rebuildStep4Summary();
        syncStep4DropzoneEmpSelect();

        const empCount = state.step4Employees.length;
        let totalSlots = 0;
        let filledSlots = 0;

        if (!empCount) {
            empWrap.innerHTML = `
              <div class="nabet-empty-state p-4 rounded-3 border" style="background:#f8fafc;">
                <span><i class="bi bi-people text-primary me-2"></i>No employees added yet. Enter an employee name above and click <strong>+ Add Employee</strong> to create their 4.1 – 4.7 document checklist.</span>
              </div>
            `;
        } else {
            empWrap.innerHTML = state.step4Employees.map((emp, idx) => {
                const cats = emp.categories || [];
                const empFilled = cats.filter(c => (c.files || []).length > 0).length;
                const empFiles = cats.reduce((s, c) => s + (c.files || []).length, 0);
                totalSlots += cats.length;
                filledSlots += empFilled;
                const isCollapsed = Boolean(state.collapsedEmployees[emp.id]);

                return `
                  <div class="rounded-4 border overflow-hidden shadow-sm bg-white" data-emp-card="${emp.id}">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-3 py-2.5 border-bottom"
                         style="background: linear-gradient(125deg, rgba(45,212,191,.11), rgba(167,139,250,.15));">
                      <div class="d-flex align-items-center gap-2 min-w-0">
                        <span class="badge bg-navy text-white rounded-pill px-2.5 py-1 fw-bold" style="background:#0F1E4D;">Employee ${idx + 1}</span>
                        <div class="min-w-0">
                          <div class="fw-bold text-dark text-truncate" style="font-size:0.98rem;">
                            <i class="bi bi-person-badge me-1 text-primary"></i>${esc(emp.name)}
                            ${emp.designation ? `<span class="badge bg-light text-dark border ms-1 fw-normal">${esc(emp.designation)}</span>` : ''}
                          </div>
                          <div class="small text-muted" style="font-size:0.74rem;">
                            ${empFilled} / ${cats.length} categories populated &bull; ${empFiles} file${empFiles === 1 ? '' : 's'}
                          </div>
                        </div>
                      </div>
                      <div class="d-flex align-items-center gap-1 flex-wrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary btn-emp-toggle" data-emp-id="${emp.id}" title="${isCollapsed ? 'Expand' : 'Collapse'}">
                          <i class="bi ${isCollapsed ? 'bi-chevron-down' : 'bi-chevron-up'} me-1"></i>${isCollapsed ? 'Show Categories' : 'Hide Categories'}
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-warning btn-emp-edit" data-emp-id="${emp.id}" title="Edit Employee Name">
                          <i class="bi bi-pencil"></i>
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-emp-delete" data-emp-id="${emp.id}" title="Remove Employee">
                          <i class="bi bi-trash3"></i>
                        </button>
                      </div>
                    </div>
                    <div class="p-3 ${isCollapsed ? 'd-none' : ''}">
                      ${renderCategoryCardsHTML(cats, emp.id)}
                    </div>
                  </div>
                `;
            }).join('');
        }

        if (unWrap) {
            const legacyCount = state.step4UnassignedCategories.reduce((s, c) => s + (c.files || []).length, 0);
            if (legacyCount > 0) {
                const populatedCats = state.step4UnassignedCategories.filter(c => (c.files || []).length > 0);
                unWrap.innerHTML = `
                  <div class="rounded-4 border overflow-hidden bg-white">
                    <div class="px-3 py-2 border-bottom bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
                      <div class="fw-bold text-dark small"><i class="bi bi-archive me-1 text-secondary"></i>Earlier Uploads (Not Linked to an Employee) &bull; ${legacyCount} file${legacyCount === 1 ? '' : 's'}</div>
                      <span class="small text-muted">Existing attachments uploaded before multi-employee setup</span>
                    </div>
                    <div class="p-3">
                      ${populatedCats.map(cat => `
                        <div class="nabet-doc-cat-card">
                          <div class="nabet-doc-cat-head">
                            <div class="nabet-doc-cat-title-wrap">
                              <span class="nabet-doc-num">${cat.num}</span>
                              <div class="nabet-doc-cat-title">${esc(cat.title)}</div>
                            </div>
                          </div>
                          <div class="nabet-attachment-list">${cat.files.map(f => renderFileRowHTML(f, 'step4', cat.key)).join('')}</div>
                        </div>
                      `).join('')}
                    </div>
                  </div>
                `;
            } else {
                unWrap.innerHTML = '';
            }
        }

        const pct = totalSlots ? Math.round((filledSlots / totalSlots) * 100) : 0;
        const progText = document.getElementById('step4_progress_text');
        const progBar = document.getElementById('step4_progress_bar');
        if (progText) {
            progText.textContent = empCount
                ? `${empCount} Employee${empCount === 1 ? '' : 's'} • ${filledSlots} / ${totalSlots} categories populated`
                : '0 Employees • 0 categories populated';
        }
        if (progBar) progBar.style.width = pct + '%';
    }

    function bindStep4() {
        const step4Pane = document.getElementById('nabet-step-4');
        const empWrap = document.getElementById('step4_employees_container');
        if (!step4Pane || !empWrap) return;

        async function pushStep4Files(empId, catKey, rawFiles) {
            const emp = state.step4Employees.find(e => String(e.id) === String(empId));
            if (!emp) {
                showBanner('step4_state_banner', 'error', 'Please add and select an employee first.');
                return;
            }
            const cat = (emp.categories || []).find(c => c.key === catKey);
            if (!cat) return;
            try {
                const uploaded = await uploadRealFiles({
                    section: 'application_doc',
                    categoryKey: catKey,
                    employeeId: emp.id,
                    files: rawFiles,
                    bannerId: 'step4_state_banner'
                });
                cat.files.push(...uploaded);
                renderStep4();
            } catch (err) {
                showBanner('step4_state_banner', 'error', err.message);
            }
        }

        async function handleAddEmployee() {
            const nameInput = document.getElementById('step4_new_emp_name');
            const roleInput = document.getElementById('step4_new_emp_role');
            const btn = document.getElementById('btn_step4_add_employee');
            const name = (nameInput?.value || '').trim();
            const designation = (roleInput?.value || '').trim();

            if (!name) {
                showBanner('step4_state_banner', 'error', 'Please enter the Employee Name before clicking + Add Employee.');
                nameInput?.focus();
                return;
            }

            try {
                if (btn) btn.disabled = true;
                const appId = await ensureApplicationExists();
                const res = await apiJson(`${baseApi}/applications/${appId}/employees`, 'POST', {
                    employee_name: name,
                    designation: designation || null
                });
                state.step4Employees.push(res.employee);
                if (nameInput) nameInput.value = '';
                if (roleInput) roleInput.value = '';
                renderStep4();
                const dzEmp = document.getElementById('step4_dz_target_emp');
                if (dzEmp && res.employee?.id) dzEmp.value = String(res.employee.id);
                showBanner('step4_state_banner', 'success', `Employee "${res.employee.name}" added with 4.1 – 4.7 document categories.`);
            } catch (err) {
                showBanner('step4_state_banner', 'error', err.message);
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        document.getElementById('btn_step4_add_employee')?.addEventListener('click', handleAddEmployee);
        ['step4_new_emp_name', 'step4_new_emp_role'].forEach(id => {
            document.getElementById(id)?.addEventListener('keydown', e => {
                if (e.key === 'Enter') { e.preventDefault(); handleAddEmployee(); }
            });
        });

        step4Pane.addEventListener('click', async e => {
            const toggleBtn = e.target.closest('.btn-emp-toggle');
            if (toggleBtn) {
                const eid = toggleBtn.dataset.empId;
                state.collapsedEmployees[eid] = !state.collapsedEmployees[eid];
                renderStep4();
                return;
            }

            const editEmpBtn = e.target.closest('.btn-emp-edit');
            if (editEmpBtn) {
                const emp = state.step4Employees.find(x => String(x.id) === String(editEmpBtn.dataset.empId));
                if (!emp) return;
                const nextName = await GTMS.prompt('Edit Employee Name:', emp.name);
                if (nextName === null || !nextName.trim()) return;
                const nextRole = await GTMS.prompt('Edit Designation / Role (optional):', emp.designation || '');
                if (nextRole === null) return;
                try {
                    const res = await apiJson(`${baseApi}/employees/${emp.id}`, 'PUT', {
                        employee_name: nextName.trim(),
                        designation: nextRole.trim()
                    });
                    emp.name = res.employee.name;
                    emp.designation = res.employee.designation;
                    (emp.categories || []).forEach(c => (c.files || []).forEach(f => { f.employee_name = emp.name; }));
                    renderStep4();
                    notify('success', `Updated employee "${emp.name}".`);
                } catch (err) {
                    showBanner('step4_state_banner', 'error', err.message);
                }
                return;
            }

            const delEmpBtn = e.target.closest('.btn-emp-delete');
            if (delEmpBtn) {
                const emp = state.step4Employees.find(x => String(x.id) === String(delEmpBtn.dataset.empId));
                if (!emp) return;
                const fileCount = (emp.categories || []).reduce((s, c) => s + (c.files || []).length, 0);
                const msg = fileCount > 0
                    ? `Remove "${emp.name}" and delete their ${fileCount} uploaded document(s)?`
                    : `Remove "${emp.name}"?`;
                if (!await GTMS.confirm(msg)) return;
                try {
                    await apiJson(`${baseApi}/employees/${emp.id}`, 'DELETE');
                    state.step4Employees = state.step4Employees.filter(x => String(x.id) !== String(emp.id));
                    renderStep4();
                    notify('warning', `Employee "${emp.name}" removed.`);
                } catch (err) {
                    showBanner('step4_state_banner', 'error', err.message);
                }
                return;
            }

            const addBtn = e.target.closest('.btn-step4-add-doc');
            if (addBtn) {
                const emp = state.step4Employees.find(x => String(x.id) === String(addBtn.dataset.empId));
                const lbl = emp ? `${emp.name} — ${addBtn.dataset.title}` : addBtn.dataset.title;
                openAddDocModal('step4', addBtn.dataset.key, lbl, addBtn.dataset.empId || '');
                return;
            }

            const upBtn = e.target.closest('.btn-step4-quick-upload');
            if (upBtn) {
                const selector = upBtn.dataset.empId
                    ? `.step4-file-input[data-key="${upBtn.dataset.key}"][data-emp-id="${upBtn.dataset.empId}"]`
                    : `.step4-file-input[data-key="${upBtn.dataset.key}"]`;
                empWrap.querySelector(selector)?.click();
            }
        });

        empWrap.addEventListener('change', e => {
            const input = e.target.closest('.step4-file-input');
            if (!input || !input.files.length) return;
            pushStep4Files(input.dataset.empId, input.dataset.key, input.files);
            input.value = '';
        });

        const dz4 = document.getElementById('step4_dropzone');
        const dz4Input = document.getElementById('step4_dz_input');
        const getDzEmp = () => document.getElementById('step4_dz_target_emp')?.value || '';
        document.getElementById('btn_step4_dz_browse')?.addEventListener('click', () => {
            if (!getDzEmp()) {
                showBanner('step4_state_banner', 'error', 'Please add/select an employee first.');
                document.getElementById('step4_new_emp_name')?.focus();
                return;
            }
            dz4Input?.click();
        });
        dz4?.addEventListener('click', () => {
            if (!getDzEmp()) {
                showBanner('step4_state_banner', 'error', 'Please add/select an employee first.');
                document.getElementById('step4_new_emp_name')?.focus();
                return;
            }
            dz4Input?.click();
        });
        dz4Input?.addEventListener('change', () => {
            if (!dz4Input.files.length) return;
            pushStep4Files(getDzEmp(), document.getElementById('step4_dz_target_cat')?.value || 'resume_ih', dz4Input.files);
            dz4Input.value = '';
        });
        if (dz4) {
            ['dragenter', 'dragover'].forEach(ev => dz4.addEventListener(ev, e => { e.preventDefault(); dz4.classList.add('drag-over'); }));
            ['dragleave', 'drop'].forEach(ev => dz4.addEventListener(ev, e => { e.preventDefault(); dz4.classList.remove('drag-over'); }));
            dz4.addEventListener('drop', e => {
                if (e.dataTransfer?.files?.length) pushStep4Files(getDzEmp(), document.getElementById('step4_dz_target_cat')?.value || 'resume_ih', e.dataTransfer.files);
            });
        }
        renderStep4();
    }

    /* ======================================================================
       STEP 5: NC & NC REPLIES (LIVE CRUD)
       ====================================================================== */
    function renderStep5() {
        const wrap = document.getElementById('step5_nc_threads_container');
        if (!wrap) return;

        const counts = { Open: 0, 'Reply Submitted': 0, Verified: 0 };
        state.ncThreads.forEach(t => { if (counts[t.status] !== undefined) counts[t.status]++; });
        document.getElementById('nc_stat_open').textContent = counts.Open;
        document.getElementById('nc_stat_reply').textContent = counts['Reply Submitted'];
        document.getElementById('nc_stat_verified').textContent = counts.Verified;

        const filtered = state.ncFilter === 'all' ? state.ncThreads : state.ncThreads.filter(t => t.status === state.ncFilter);
        if (!filtered.length) {
            wrap.innerHTML = `<div class="nabet-empty-state"><span>No NC records logged yet. Use <strong>Add NC Document</strong> above to create one.</span></div>`;
            return;
        }

        wrap.innerHTML = filtered.map(nc => {
            const statusClass = nc.status === 'Verified' ? 'nabet-nc-status-verified' : (nc.status === 'Reply Submitted' ? 'nabet-nc-status-reply' : 'nabet-nc-status-open');
            const ncFilesHTML = nc.ncFiles.length ? nc.ncFiles.map(f => renderFileRowHTML(f, 'nc_doc', nc.id)).join('') : `<div class="nabet-empty-state"><span>No NC document attached yet.</span></div>`;
            const replyFilesHTML = nc.replyFiles.length ? nc.replyFiles.map(f => renderFileRowHTML(f, 'nc_reply', nc.id)).join('') : `<div class="nabet-empty-state"><span>No NC Reply uploaded yet.</span></div>`;

            return `
              <div class="nabet-nc-pair-card">
                <div class="nabet-nc-pair-head">
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-dark font-monospace">${esc(nc.code)}</span>
                    <span class="fw-bold text-dark">${esc(nc.title)}</span>
                  </div>
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="nabet-nc-status ${statusClass}">${esc(nc.status)}</span>
                    <select class="form-select form-select-sm nc-status-select" data-nc-id="${nc.id}" style="width:auto;">
                      <option value="open" ${nc.status_key === 'open' ? 'selected' : ''}>Open</option>
                      <option value="reply_submitted" ${nc.status_key === 'reply_submitted' ? 'selected' : ''}>Reply Submitted</option>
                      <option value="verified" ${nc.status_key === 'verified' ? 'selected' : ''}>Verified</option>
                    </select>
                  </div>
                </div>
                <div class="p-3">
                  <div class="row g-3">
                    <div class="col-lg-6">
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-danger text-uppercase"><i class="bi bi-file-earmark-exclamation me-1"></i>NC Documents (${nc.ncFiles.length})</span>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 btn-add-nc-attachment" data-ctx="nc_doc" data-nc-id="${nc.id}" data-title="${esc(nc.code)} – NC Document"><i class="bi bi-plus-circle me-1"></i>Add</button>
                      </div>
                      ${ncFilesHTML}
                    </div>
                    <div class="col-lg-6">
                      <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-success text-uppercase"><i class="bi bi-reply-fill me-1"></i>NC Reply Documents (${nc.replyFiles.length})</span>
                        <button type="button" class="btn btn-sm btn-outline-success py-0 px-2 btn-add-nc-attachment" data-ctx="nc_reply" data-nc-id="${nc.id}" data-title="${esc(nc.code)} – NC Reply Document"><i class="bi bi-plus-circle me-1"></i>Add Reply</button>
                      </div>
                      ${replyFilesHTML}
                    </div>
                  </div>
                </div>
              </div>
            `;
        }).join('');
    }

    function openNcModal(mode) {
        if (mode === 'reply' && !state.ncThreads.length) {
            notify('warning', 'Please create an NC record first before attaching a reply.');
            return;
        }
        document.getElementById('nabet_nc_mode').value = mode;
        document.getElementById('nabet_nc_title').value = '';
        document.getElementById('nabet_nc_files').value = '';
        const parentWrap = document.getElementById('nabet_nc_parent_wrap');
        const parentSel = document.getElementById('nabet_nc_parent_select');
        if (mode === 'reply') {
            document.getElementById('nabet_nc_modal_title').textContent = 'Add NC Reply Document';
            parentWrap.classList.remove('d-none');
            parentSel.innerHTML = state.ncThreads.map(t => `<option value="${t.id}">${esc(t.code)} – ${esc(t.title)}</option>`).join('');
        } else {
            document.getElementById('nabet_nc_modal_title').textContent = 'Add New NC Record';
            parentWrap.classList.add('d-none');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetNcModal')).show();
    }

    function bindStep5() {
        document.getElementById('btn_open_new_nc_modal')?.addEventListener('click', () => openNcModal('nc'));
        document.getElementById('btn_quick_nc_upload')?.addEventListener('click', () => openNcModal('nc'));
        document.getElementById('btn_open_nc_reply_modal')?.addEventListener('click', () => openNcModal('reply'));
        document.getElementById('btn_quick_reply_upload')?.addEventListener('click', () => openNcModal('reply'));

        document.querySelectorAll('.nc-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.nc-filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                state.ncFilter = btn.dataset.filter;
                renderStep5();
            });
        });

        document.getElementById('step5_nc_threads_container')?.addEventListener('change', async e => {
            const sel = e.target.closest('.nc-status-select');
            if (!sel) return;
            try {
                const res = await apiJson(`${baseApi}/ncs/${sel.dataset.ncId}/status`, 'PATCH', { status: sel.value });
                const idx = state.ncThreads.findIndex(t => String(t.id) === String(sel.dataset.ncId));
                if (idx >= 0) state.ncThreads[idx] = res.nc;
                renderStep5();
                showBanner('step5_state_banner', 'success', `${res.nc.code} status updated to "${res.nc.status}".`);
            } catch (err) { showBanner('step5_state_banner', 'error', err.message); }
        });

        document.getElementById('step5_nc_threads_container')?.addEventListener('click', e => {
            const btn = e.target.closest('.btn-add-nc-attachment');
            if (btn) openAddDocModal(btn.dataset.ctx, btn.dataset.ncId, btn.dataset.title);
        });

        document.getElementById('nabet_nc_form')?.addEventListener('submit', async e => {
            e.preventDefault();
            const mode = document.getElementById('nabet_nc_mode').value;
            const title = document.getElementById('nabet_nc_title').value.trim();
            const files = document.getElementById('nabet_nc_files').files;
            const errEl = document.getElementById('nabet_nc_error');
            if (errEl) errEl.classList.add('d-none');

            const showNcErr = msg => {
                if (errEl) { errEl.textContent = msg; errEl.classList.remove('d-none'); }
                notify('error', msg);
            };

            if (!title) { showNcErr('Document / Observation Title is required.'); return; }
            if (files.length) {
                const invalid = Array.from(files).filter(f => !ALLOWED_EXTS.includes((f.name.split('.').pop() || '').toLowerCase()) || f.size > MAX_NABET_FILE_BYTES);
                if (invalid.length) {
                    showNcErr(`Invalid file(s): ${invalid.map(f => f.name).join(', ')} (unsupported format or > 50 GB).`);
                    return;
                }
            }

            try {
                const appId = await ensureApplicationExists();
                if (mode === 'reply') {
                    const parentId = document.getElementById('nabet_nc_parent_select').value;
                    if (!parentId) { showNcErr('Please select the linked NC Record.'); return; }
                    if (!files.length) { showNcErr('Please select at least one reply file.'); return; }
                    const uploaded = await uploadRealFiles({
                        section: 'nc_reply',
                        ncRecordId: parentId,
                        title,
                        files,
                        bannerId: 'step5_state_banner'
                    });
                    const thread = state.ncThreads.find(t => String(t.id) === String(parentId));
                    if (thread) {
                        thread.replyFiles.push(...uploaded);
                        if (thread.status_key === 'open') { thread.status_key = 'reply_submitted'; thread.status = 'Reply Submitted'; }
                    }
                } else {
                    const fd = new FormData();
                    fd.append('title', title);
                    const largeTokens = [];
                    for (const f of Array.from(files || [])) {
                        if (f.size > CHUNK_THRESHOLD_BYTES) largeTokens.push(await uploadSingleFileChunked(f, 'step5_state_banner'));
                        else fd.append('files[]', f);
                    }
                    if (largeTokens.length) {
                        showNcErr('For NC initial creation with files > 10 MB, create the NC first and attach large files via Add Document.');
                        return;
                    }
                    const res = await apiForm(`${baseApi}/applications/${appId}/ncs`, fd);
                    state.ncThreads.unshift(res.nc);
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetNcModal')).hide();
                renderStep5();
                showBanner('step5_state_banner', 'success', mode === 'reply' ? 'NC Reply saved.' : 'NC record created.');
            } catch (err) { showNcErr(err.message); }
        });

        renderStep5();
    }

    /* ======================================================================
       STEP 6: ORGANIZATIONAL DOCUMENT REPOSITORY (50 LIVE DB FOLDERS)
       ====================================================================== */
    let activeStep6Cat = 'all';

    function renderStep6CatCards() {
        const grid = document.getElementById('step6_info_cat_cards');
        if (!grid) return;
        grid.innerHTML = state.repoCategories.map(cat => {
            const populated = cat.folders.filter(f => f.files.length > 0).length;
            const totalFiles = cat.folders.reduce((s, f) => s + f.files.length, 0);
            const isAct = activeStep6Cat === cat.id;
            return `
              <button type="button" class="nabet-info-cat-card ${isAct ? 'active' : ''}" data-s6-cat="${cat.id}">
                <div class="nabet-info-cat-bar" style="background:${cat.color};">
                  <span>Category ${cat.code}</span>
                  <span>${cat.folders.length} Folders</span>
                </div>
                <div class="nabet-info-cat-body">
                  <div class="fw-bold text-dark" style="font-size:0.78rem; line-height:1.25;">${esc(cat.title.replace(/^[A-E]\.\s*/, ''))}</div>
                  <div class="small text-muted mt-1" style="font-size:0.7rem;">${populated} populated &bull; ${totalFiles} file${totalFiles === 1 ? '' : 's'}</div>
                </div>
              </button>
            `;
        }).join('');
    }

    function renderStep6(query) {
        const acc = document.getElementById('nabetRepoAccordion');
        if (!acc) return;
        const q = (query || '').trim().toLowerCase();
        renderStep6CatCards();

        let populatedTotal = 0;
        state.repoCategories.forEach(c => c.folders.forEach(f => { if (f.files.length) populatedTotal++; }));
        document.getElementById('repo_populated_count').textContent = String(populatedTotal);

        const catsToShow = activeStep6Cat === 'all' ? state.repoCategories : state.repoCategories.filter(c => c.id === activeStep6Cat);
        acc.innerHTML = catsToShow.map((cat, idx) => {
            const visibleFolders = q
                ? cat.folders.filter(f => f.code.toLowerCase().includes(q) || f.name.toLowerCase().includes(q) || f.serial.includes(q))
                : cat.folders;
            const isOpen = idx === 0 || Boolean(q) || activeStep6Cat !== 'all';
            const catFileCount = cat.folders.reduce((sum, f) => sum + f.files.length, 0);

            const tilesHTML = visibleFolders.length
                ? `<div class="nabet-folder-grid">
                    ${visibleFolders.map(f => `
                      <button type="button" class="nabet-folder-tile ${f.files.length ? 'has-files' : ''}" data-folder-uid="${f.uid}">
                        <div class="nabet-folder-ico"><i class="bi ${f.files.length ? 'bi-folder-check' : 'bi-folder2'}"></i></div>
                        <div class="min-w-0 flex-grow-1">
                          <div class="d-flex align-items-center justify-content-between gap-1">
                            <span class="nabet-folder-code">${f.serial} &bull; ${esc(f.code)}</span>
                            <span class="badge ${f.files.length ? 'bg-success text-white' : 'bg-light text-dark border'} rounded-pill" style="font-size:0.68rem;">${f.files.length}</span>
                          </div>
                          <div class="nabet-folder-name">${esc(f.name)}</div>
                        </div>
                      </button>
                    `).join('')}
                   </div>`
                : `<div class="text-muted small py-2">No matching folders in this category.</div>`;

            return `
              <div class="accordion-item">
                <h2 class="accordion-header" id="heading_${cat.id}">
                  <button class="accordion-button ${isOpen ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_${cat.id}" aria-expanded="${isOpen ? 'true' : 'false'}">
                    <span class="nabet-cat-dot" style="background:${cat.color};"></span>
                    <span class="me-auto">${esc(cat.title)}</span>
                    <span class="badge bg-light text-dark border rounded-pill me-2">${cat.folders.length} Folders</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">${catFileCount} File${catFileCount === 1 ? '' : 's'}</span>
                  </button>
                </h2>
                <div id="collapse_${cat.id}" class="accordion-collapse collapse ${isOpen ? 'show' : ''}">
                  <div class="accordion-body">${tilesHTML}</div>
                </div>
              </div>
            `;
        }).join('');
    }

    function openRepoFolderModal(uid) {
        const found = findRepoFolder(uid);
        if (!found) return;
        state.activeRepoFolderUid = uid;
        document.getElementById('modal_folder_code').textContent = `${found.folder.serial} • ${found.folder.code}`;
        document.getElementById('modal_folder_category').textContent = found.cat.title;
        document.getElementById('modal_folder_name').textContent = found.folder.name;
        renderRepoFolderModalList();
        bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetFolderModal')).show();
    }

    function renderRepoFolderModalList() {
        const found = findRepoFolder(state.activeRepoFolderUid);
        if (!found) return;
        const listEl = document.getElementById('folder_modal_attachments_list');
        const countEl = document.getElementById('modal_folder_footer_count');
        const files = found.folder.files;
        countEl.textContent = `${files.length} file${files.length === 1 ? '' : 's'} in ${found.folder.code}`;
        listEl.innerHTML = files.length
            ? files.map(f => renderFileRowHTML(f, 'repo', found.folder.uid)).join('')
            : `<div class="nabet-empty-state">
                 <span><i class="bi bi-folder2-open me-2"></i>No attachments uploaded yet in <strong>${esc(found.folder.code)}</strong>.</span>
                 <button type="button" class="btn btn-sm btn-navy" onclick="document.getElementById('folder_modal_file_input').click()">Upload First File</button>
               </div>`;
    }

    function bindStep6() {
        document.getElementById('step6_info_cat_cards')?.addEventListener('click', e => {
            const card = e.target.closest('.nabet-info-cat-card');
            if (!card) return;
            activeStep6Cat = (activeStep6Cat === card.dataset.s6Cat) ? 'all' : card.dataset.s6Cat;
            renderStep6(document.getElementById('repo_folder_search')?.value || '');
        });

        document.getElementById('nabetRepoAccordion')?.addEventListener('click', e => {
            const tile = e.target.closest('.nabet-folder-tile');
            if (tile) openRepoFolderModal(tile.dataset.folderUid);
        });

        document.getElementById('repo_folder_search')?.addEventListener('input', e => renderStep6(e.target.value));
        document.getElementById('btn_repo_expand_all')?.addEventListener('click', () => {
            document.querySelectorAll('#nabetRepoAccordion .accordion-collapse').forEach(el => bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).show());
        });
        document.getElementById('btn_repo_collapse_all')?.addEventListener('click', () => {
            document.querySelectorAll('#nabetRepoAccordion .accordion-collapse').forEach(el => bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide());
        });

        document.getElementById('btn_folder_upload_doc')?.addEventListener('click', () => document.getElementById('folder_modal_file_input')?.click());
        document.getElementById('btn_folder_add_doc')?.addEventListener('click', () => {
            const found = findRepoFolder(state.activeRepoFolderUid);
            if (found) openAddDocModal(found.group === 'invoice_doc' ? 'invoice_repo' : 'repo', found.folder.uid, `${found.folder.code} – ${found.folder.name}`);
        });

        async function pushFolderFiles(rawFiles) {
            const found = findRepoFolder(state.activeRepoFolderUid);
            if (!found) return;
            const isInv = found.group === 'invoice_doc';
            try {
                const uploaded = await uploadRealFiles({
                    section: isInv ? 'invoice_doc' : 'repository',
                    repoFolderId: found.folder.id,
                    files: rawFiles,
                    bannerId: 'folder_modal_state_banner'
                });
                found.folder.files.push(...uploaded);
                renderRepoFolderModalList();
                if (isInv) renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                else renderStep6(document.getElementById('repo_folder_search')?.value || '');
            } catch (err) {
                showBanner('folder_modal_state_banner', 'error', err.message);
            }
        }

        document.getElementById('folder_modal_file_input')?.addEventListener('change', e => {
            if (!e.target.files.length) return;
            pushFolderFiles(e.target.files);
            e.target.value = '';
        });

        const dzFolder = document.getElementById('folder_modal_dropzone');
        if (dzFolder) {
            ['dragenter', 'dragover'].forEach(ev => dzFolder.addEventListener(ev, e => { e.preventDefault(); dzFolder.classList.add('drag-over'); }));
            ['dragleave', 'drop'].forEach(ev => dzFolder.addEventListener(ev, e => { e.preventDefault(); dzFolder.classList.remove('drag-over'); }));
            dzFolder.addEventListener('drop', e => { if (e.dataTransfer?.files?.length) pushFolderFiles(e.dataTransfer.files); });
        }

        renderStep6('');
    }

    /* ======================================================================
       STEP 7: INVOICE DOCUMENTS REPOSITORY (CLONED FROM STEP 6: A. EIA & B. AEA)
       ====================================================================== */
    let activeStep7InvCat = 'all';

    function getVisibleInvoiceDocCategories() {
        const wantCode = String(state.selectedCategoryCode || 'EIA').toUpperCase() === 'AEA' ? 'B' : 'A';
        return state.invoiceDocCategories.filter(c => c.code === wantCode);
    }

    function renderStep7InvCatCards() {
        const grid = document.getElementById('step7_info_cat_cards');
        if (!grid) return;
        const cats = getVisibleInvoiceDocCategories();
        grid.innerHTML = cats.map(cat => {
            const populated = cat.folders.filter(f => f.files.length > 0).length;
            const folderFiles = cat.folders.reduce((s, f) => s + f.files.length, 0);
            const extraFiles = (cat.extraFiles || []).length;
            const totalFiles = folderFiles + extraFiles;
            const isAct = activeStep7InvCat === cat.id;
            return `
              <button type="button" class="nabet-info-cat-card ${isAct ? 'active' : ''}" data-s7inv-cat="${cat.id}">
                <div class="nabet-info-cat-bar" style="background:${cat.color};">
                  <span>Category ${esc(cat.code)}</span>
                  <span>${cat.folders.length} Folders</span>
                </div>
                <div class="nabet-info-cat-body">
                  <div class="fw-bold text-dark" style="font-size:0.84rem; line-height:1.25;">${esc(cat.title)}</div>
                  <div class="small text-muted mt-1" style="font-size:0.72rem;">${populated} / ${cat.folders.length} populated &bull; ${totalFiles} file${totalFiles === 1 ? '' : 's'}</div>
                </div>
              </button>
            `;
        }).join('');
    }

    function renderStep7InvoiceDocs(query) {
        const acc = document.getElementById('nabetInvoiceDocsAccordion');
        if (!acc) return;
        const q = (query || '').trim().toLowerCase();
        renderStep7InvCatCards();

        const visibleCats = getVisibleInvoiceDocCategories();
        let populatedTotal = 0;
        let foldersTotal = 0;
        visibleCats.forEach(c => c.folders.forEach(f => {
            foldersTotal++;
            if (f.files.length) populatedTotal++;
        }));
        const cntEl = document.getElementById('inv_doc_populated_count');
        const totEl = document.getElementById('inv_doc_total_count');
        if (cntEl) cntEl.textContent = String(populatedTotal);
        if (totEl) totEl.textContent = String(foldersTotal);

        const catsToShow = activeStep7InvCat === 'all'
            ? visibleCats
            : visibleCats.filter(c => c.id === activeStep7InvCat);

        acc.innerHTML = catsToShow.map((cat) => {
            const visibleFolders = q
                ? cat.folders.filter(f => f.code.toLowerCase().includes(q) || f.name.toLowerCase().includes(q) || f.serial.includes(q))
                : cat.folders;
            const extraFiles = (cat.extraFiles || []).filter(f => !q || (f.title || '').toLowerCase().includes(q) || (f.name || '').toLowerCase().includes(q));
            const isOpen = true;
            const catFileCount = cat.folders.reduce((sum, f) => sum + f.files.length, 0) + (cat.extraFiles || []).length;

            const tilesHTML = visibleFolders.length
                ? `<div class="nabet-folder-grid">
                    ${visibleFolders.map((f, fIdx) => `
                      <button type="button" class="nabet-folder-tile ${f.files.length ? 'has-files' : ''}" data-folder-uid="${f.uid}">
                        <div class="nabet-folder-ico"><i class="bi ${f.files.length ? 'bi-folder-check' : 'bi-folder2'}"></i></div>
                        <div class="min-w-0 flex-grow-1">
                          <div class="d-flex align-items-center justify-content-between gap-1">
                            <span class="nabet-folder-code">${fIdx + 1}. ${esc(f.code)}</span>
                            <span class="badge ${f.files.length ? 'bg-success text-white' : 'bg-light text-dark border'} rounded-pill" style="font-size:0.68rem;">${f.files.length}</span>
                          </div>
                          <div class="nabet-folder-name">${esc(f.name)}</div>
                        </div>
                      </button>
                    `).join('')}
                   </div>`
                : `<div class="text-muted small py-2">No matching invoice document categories.</div>`;

            const extraHTML = extraFiles.length
                ? `<div class="mt-3 pt-3 border-top">
                     <div class="small fw-bold text-dark mb-2"><i class="bi bi-file-earmark-plus text-primary me-1"></i>Additional Documents in ${esc(cat.title)} (${extraFiles.length})</div>
                     <div class="nabet-attachment-list">${extraFiles.map(f => renderFileRowHTML(f, 'invoice_cat', cat.code)).join('')}</div>
                   </div>`
                : '';

            return `
              <div class="accordion-item">
                <h2 class="accordion-header" id="heading_${cat.id}">
                  <button class="accordion-button ${isOpen ? '' : 'collapsed'}" type="button" data-bs-toggle="collapse" data-bs-target="#collapse_${cat.id}" aria-expanded="${isOpen ? 'true' : 'false'}">
                    <span class="nabet-cat-dot" style="background:${cat.color};"></span>
                    <span class="me-auto">${esc(cat.title)}</span>
                    <span class="badge bg-light text-dark border rounded-pill me-2">${cat.folders.length} Documents</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">${catFileCount} File${catFileCount === 1 ? '' : 's'}</span>
                  </button>
                </h2>
                <div id="collapse_${cat.id}" class="accordion-collapse collapse ${isOpen ? 'show' : ''}">
                  <div class="accordion-body">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 pb-2 border-bottom">
                      <span class="small text-muted">Click any item (1 – 4) to upload or manage files, or add another document directly under <strong>${esc(cat.title)}</strong>.</span>
                      <button type="button" class="btn btn-sm btn-outline-primary fw-semibold btn-s7-cat-add-doc" data-cat-code="${esc(cat.code)}" data-cat-title="${esc(cat.title)}">
                        <i class="bi bi-plus-circle me-1"></i>Add Document
                      </button>
                    </div>
                    ${tilesHTML}
                    ${extraHTML}
                  </div>
                </div>
              </div>
            `;
        }).join('');
    }

    function bindStep7InvoiceDocs() {
        document.getElementById('step7_info_cat_cards')?.addEventListener('click', e => {
            const card = e.target.closest('.nabet-info-cat-card');
            if (!card) return;
            activeStep7InvCat = (activeStep7InvCat === card.dataset.s7invCat) ? 'all' : card.dataset.s7invCat;
            renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
        });

        document.getElementById('nabetInvoiceDocsAccordion')?.addEventListener('click', e => {
            const addBtn = e.target.closest('.btn-s7-cat-add-doc');
            if (addBtn) {
                openAddDocModal('invoice_cat', addBtn.dataset.catCode, addBtn.dataset.catTitle);
                return;
            }
            const tile = e.target.closest('.nabet-folder-tile');
            if (tile) openRepoFolderModal(tile.dataset.folderUid);
        });

        document.getElementById('inv_doc_folder_search')?.addEventListener('input', e => renderStep7InvoiceDocs(e.target.value));
        document.getElementById('btn_inv_doc_expand_all')?.addEventListener('click', () => {
            document.querySelectorAll('#nabetInvoiceDocsAccordion .accordion-collapse').forEach(el => bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).show());
        });
        document.getElementById('btn_inv_doc_collapse_all')?.addEventListener('click', () => {
            document.querySelectorAll('#nabetInvoiceDocsAccordion .accordion-collapse').forEach(el => bootstrap.Collapse.getOrCreateInstance(el, { toggle: false }).hide());
        });

        renderStep7InvoiceDocs('');
    }

    /* ======================================================================
       STEP 7: RESULTS & CERTIFICATES (LIVE UPLOAD)
       ====================================================================== */
    function renderStep7() {
        const list = document.getElementById('step7_documents_list');
        const badge = document.getElementById('step7_doc_count_badge');
        if (badge) badge.textContent = `${state.step7ResultsFiles.length} File${state.step7ResultsFiles.length === 1 ? '' : 's'}`;
        if (!list) return;
        list.innerHTML = state.step7ResultsFiles.length
            ? state.step7ResultsFiles.map(f => renderFileRowHTML(f, 'step7', 'results')).join('')
            : `<div class="nabet-empty-state">
                 <span><i class="bi bi-award me-2"></i>No result sheets or accreditation certificates uploaded yet.</span>
                 <button type="button" class="btn btn-sm btn-navy" onclick="document.getElementById('step7_file_input').click()">Upload Certificate</button>
               </div>`;
    }

    function bindStep7() {
        document.getElementById('btn_step7_upload_doc')?.addEventListener('click', () => document.getElementById('step7_file_input')?.click());
        document.getElementById('btn_step7_add_doc')?.addEventListener('click', () => openAddDocModal('step7', 'results', 'Results & Certificates'));

        async function pushStep7(rawFiles) {
            try {
                const uploaded = await uploadRealFiles({
                    section: 'result_certificate',
                    files: rawFiles,
                    bannerId: 'step7_state_banner'
                });
                state.step7ResultsFiles.push(...uploaded);
                renderStep7();
            } catch (err) { showBanner('step7_state_banner', 'error', err.message); }
        }

        document.getElementById('step7_file_input')?.addEventListener('change', e => {
            if (!e.target.files.length) return;
            pushStep7(e.target.files);
            e.target.value = '';
        });

        const dz7 = document.getElementById('step7_dropzone');
        if (dz7) {
            ['dragenter', 'dragover'].forEach(ev => dz7.addEventListener(ev, e => { e.preventDefault(); dz7.classList.add('drag-over'); }));
            ['dragleave', 'drop'].forEach(ev => dz7.addEventListener(ev, e => { e.preventDefault(); dz7.classList.remove('drag-over'); }));
            dz7.addEventListener('drop', e => { if (e.dataTransfer?.files?.length) pushStep7(e.dataTransfer.files); });
        }
        renderStep7();
    }

    /* ======================================================================
       STEP 8: PAYMENT UI (CLONEABLE 7-FIELD PAYMENT RECORD CARDS)
       ====================================================================== */
    function collectPaymentCards() {
        const container = document.getElementById('nabet_payment_cards_container');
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

    function syncPaymentCardIdsFromState() {
        const container = document.getElementById('nabet_payment_cards_container');
        if (!container) return;
        const cardEls = container.querySelectorAll('.nabet-pay-card');
        cardEls.forEach((el, idx) => {
            if (state.paymentRecords[idx]?.id) {
                el.dataset.payId = String(state.paymentRecords[idx].id);
            }
        });
    }

    function bindStep8() {
        const container = document.getElementById('nabet_payment_cards_container');
        const pill = document.getElementById('nabet_pay_status_pill');
        const statusText = document.getElementById('nabet_disp_status_text');
        const statusSub = document.getElementById('nabet_disp_status_sub');
        const dispApp = document.getElementById('nabet_disp_applicable');
        const dispPaid = document.getElementById('nabet_disp_paid');
        const balDisp = document.getElementById('nabet_pay_balance_disp');
        const recCount = document.getElementById('nabet_pay_records_count');
        const recErr = document.getElementById('nabet_pay_rec_err');
        const addBtn = document.getElementById('btn_nabet_add_payment');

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
                  <input type="text" class="form-control lz-input pay-card-remarks" maxlength="1000" value="${esc(remVal)}" placeholder="Optional billing notes or receipt reference">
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

            const cards = collectPaymentCards();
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

        // Render initial cards from DB records or fallback application fields
        if (container) {
            container.innerHTML = '';
            const app = boot.application;
            const initialList = state.paymentRecords.length
                ? state.paymentRecords
                : [{
                    id: null,
                    applicable_amount: app?.applicable_amount ?? '',
                    amount: app?.paid_amount > 0 ? app.paid_amount : '',
                    payment_status: app?.payment_status ?? 'pending',
                    payment_mode: app?.payment_mode || 'Online Portal / NEFT / RTGS',
                    transaction_date: app?.transaction_date || '',
                    transaction_ref: app?.transaction_ref || '',
                    remarks: app?.payment_remarks || '',
                }];
            initialList.forEach((rec, idx) => container.appendChild(createCardEl(rec, idx)));
            refreshCardMeta();
        }

        addBtn?.addEventListener('click', () => {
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
            syncAmountsAndStatus(null, false);
            card.querySelector('.pay-card-applicable')?.focus();
        });

        container?.addEventListener('click', e => {
            const rm = e.target.closest('.btn-rm-pay-card');
            if (!rm) return;
            const allCards = container.querySelectorAll('.nabet-pay-card');
            if (allCards.length <= 1) return;
            rm.closest('.nabet-pay-card')?.remove();
            refreshCardMeta();
            syncAmountsAndStatus(null, false);
        });

        container?.addEventListener('input', e => {
            const cardEl = e.target.closest('.nabet-pay-card');
            if (!cardEl) return;
            const isAmt = e.target.classList.contains('pay-card-applicable') || e.target.classList.contains('pay-card-paid');
            syncAmountsAndStatus(cardEl, isAmt);
        });

        container?.addEventListener('change', e => {
            if (e.target.classList.contains('pay-card-status')) {
                syncAmountsAndStatus(null, false);
            }
        });

        syncAmountsAndStatus(null, false);
    }

    /* ======================================================================
       STEP 9: FINAL PREVIEW
       ====================================================================== */
    function renderStep9Preview() {
        const orgName = document.getElementById('nabet_org_name')?.value || 'Not specified';
        const orgReg = document.getElementById('nabet_org_reg')?.value || '—';
        const orgCity = document.getElementById('nabet_org_city')?.value || '—';
        const orgHtml = document.getElementById('nabet_org_editor')?.innerHTML || '<em>No details entered</em>';

        const allAssess = [...state.raRecords, ...state.saRecords];
        const activeRec = allAssess.find(r => String(r.id) === String(state.selectedAssessmentId));
        const activeAssessText = activeRec ? activeRec.label : 'None selected';

        const step4Count = state.step4Categories.reduce((s, c) => s + c.files.length, 0);
        let repoFoldersUsed = 0, repoFilesTotal = 0;
        state.repoCategories.forEach(c => c.folders.forEach(f => {
            if (f.files.length) repoFoldersUsed++;
            repoFilesTotal += f.files.length;
        }));
        let invFoldersUsed = 0, invFilesTotal = 0, invFoldersTotal = 0;
        const visibleInvCats = getVisibleInvoiceDocCategories();
        visibleInvCats.forEach(c => {
            c.folders.forEach(f => {
                invFoldersTotal++;
                if (f.files.length) invFoldersUsed++;
                invFilesTotal += f.files.length;
            });
            invFilesTotal += (c.extraFiles || []).length;
        });
        const totalDocs = step4Count + repoFilesTotal + invFilesTotal + state.step7ResultsFiles.length;

        const payCards = collectPaymentCards();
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

        document.getElementById('prev_kpi_category').textContent = state.selectedCategory;
        document.getElementById('prev_kpi_org').textContent = orgName;
        document.getElementById('prev_kpi_assess').textContent = `RA: ${state.raRecords.length} • SA: ${state.saRecords.length}`;
        document.getElementById('prev_kpi_active_assess').textContent = `Active: ${activeAssessText}`;
        document.getElementById('prev_kpi_docs').textContent = `${totalDocs} Files Attached`;
        document.getElementById('prev_kpi_repo_folders').textContent = `${repoFoldersUsed} / 50 Repo • ${invFoldersUsed} / ${invFoldersTotal || 4} Inv`;
        document.getElementById('prev_kpi_payment').textContent = `${payStatus} (${payPaid})`;
        document.getElementById('prev_kpi_nc').textContent = `${state.ncThreads.length} NC Threads`;

        const missingItems = [];
        const emptyS4 = state.step4Categories.filter(c => c.files.length === 0).length;
        if (emptyS4 > 0) missingItems.push(`${emptyS4} of 7 Application Document categories have no files yet`);
        const openNcs = state.ncThreads.filter(t => t.status === 'Open').length;
        if (openNcs > 0) missingItems.push(`${openNcs} NC record(s) still marked Open`);
        if (repoFoldersUsed < 50) missingItems.push(`${50 - repoFoldersUsed} Organizational Repository folders are currently empty`);

        const missAlert = document.getElementById('step9_missing_alert');
        const missText = document.getElementById('step9_missing_text');
        if (missAlert && missText) {
            if (missingItems.length) {
                missAlert.classList.remove('d-none'); missAlert.classList.add('d-flex');
                missText.innerHTML = `<strong>Readiness Notice:</strong> ${missingItems.join(' &bull; ')}.`;
            } else {
                missAlert.classList.add('d-none'); missAlert.classList.remove('d-flex');
            }
        }

        const step4Body = state.step4Employees.length
            ? `<div class="d-flex flex-column gap-2 small">${state.step4Employees.map(emp => {
                const cats = emp.categories || [];
                const filled = cats.filter(c => (c.files || []).length > 0).length;
                const totalF = cats.reduce((s, c) => s + (c.files || []).length, 0);
                return `<div class="p-2 rounded-2 border">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <strong><i class="bi bi-person-badge me-1 text-primary"></i>${esc(emp.name)}</strong>
                    <span class="badge ${filled ? 'bg-success' : 'bg-secondary'} rounded-pill">${filled}/${cats.length} cats (${totalF} files)</span>
                  </div>
                  <div class="d-flex flex-wrap gap-1">${cats.map(c => `<span class="badge ${(c.files || []).length ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-light text-muted border'}">${c.num}: ${(c.files || []).length}</span>`).join('')}</div>
                </div>`;
              }).join('')}</div>`
            : `<div class="row g-2 small">${state.step4Categories.map(c => `<div class="col-md-6"><div class="d-flex justify-content-between p-2 rounded-2 border"><span><strong>${c.num}</strong> ${esc(c.title)}</span><span class="badge ${c.files.length ? 'bg-success' : 'bg-secondary'} rounded-pill">${c.files.length}</span></div></div>`).join('')}</div>`;

        const payRecsHtml = payCards.length
            ? `<div class="mt-2">${payCards.map((r, idx) => `<div class="small text-muted">${idx + 1}. ${r.applicable_amount !== null ? `Applicable: <strong>₹${Number(r.applicable_amount).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong> &bull; ` : ''}Paid: <strong class="text-success">₹${Number(r.amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong> &bull; <span class="text-uppercase">${esc(r.payment_status)}</span> &bull; ${esc(r.payment_mode)} &bull; ${esc(r.transaction_date || '—')} ${r.transaction_ref ? '(' + esc(r.transaction_ref) + ')' : ''}${r.remarks ? ' — ' + esc(r.remarks) : ''}</div>`).join('')}</div>`
            : '';

        const sections = [
            { step: 1, icon: 'bi-award-fill', title: '1. Category Selection', body: `<strong>Selected Scheme:</strong> ${esc(state.selectedCategory)} <span class="badge bg-primary-subtle text-primary border ms-2">${esc(state.selectedCategoryCode)}</span>` },
            { step: 2, icon: 'bi-building-fill-gear', title: '2. Organization Details', body: `<div class="row g-2 mb-2 small"><div class="col-md-5"><strong>${esc(orgName)}</strong></div><div class="col-md-4 font-monospace">${esc(orgReg)}</div><div class="col-md-3">${esc(orgCity)}</div></div><div class="p-3 rounded-3 border bg-light small">${orgHtml}</div>` },
            { step: 3, icon: 'bi-clipboard2-pulse-fill', title: '3. Assessment Process (RA & SA)', body: `<div class="small"><strong>RA (${state.raRecords.length}):</strong> ${state.raRecords.map(r => `<span class="badge bg-primary-subtle text-primary border me-1">${esc(r.label)}</span>`).join('') || 'None'} &nbsp;|&nbsp; <strong>SA (${state.saRecords.length}):</strong> ${state.saRecords.map(r => `<span class="badge bg-success-subtle text-success border me-1">${esc(r.label)}</span>`).join('') || 'None'} &nbsp;|&nbsp; <strong>Active:</strong> <span class="badge bg-dark">${esc(activeAssessText)}</span></div>` },
            { step: 4, icon: 'bi-folder-symlink-fill', title: `4. Application Documents (${state.step4Employees.length} Employee${state.step4Employees.length === 1 ? '' : 's'})`, body: step4Body },
            { step: 5, icon: 'bi-exclamation-diamond-fill', title: '5. NC & NC Replies', body: state.ncThreads.length ? `<div class="d-flex flex-column gap-2 small">${state.ncThreads.map(t => `<div class="d-flex justify-content-between p-2 rounded-2 border"><span><span class="badge bg-dark me-1">${esc(t.code)}</span>${esc(t.title)}</span><span class="badge bg-secondary">${esc(t.status)}</span></div>`).join('')}</div>` : '<span class="text-muted small">No NC records added.</span>' },
            { step: 6, icon: 'bi-archive-fill', title: '6. Organizational Document Repository (50 Folders)', body: `<div class="row g-2 small">${state.repoCategories.map(cat => { const fc = cat.folders.reduce((s, f) => s + f.files.length, 0); return `<div class="col-md-6"><div class="d-flex justify-content-between p-2 rounded-2 border"><span><strong>${esc(cat.title)}</strong> (${cat.folders.length})</span><span class="badge ${fc ? 'bg-primary' : 'bg-light text-dark border'} rounded-pill">${fc} files</span></div></div>`; }).join('')}</div>` },
            { step: 7, icon: 'bi-receipt-cutoff', title: '7. Invoice Documents', body: `<div class="row g-2 small">${visibleInvCats.map(cat => { const fc = cat.folders.reduce((s, f) => s + f.files.length, 0) + (cat.extraFiles || []).length; return `<div class="col-md-6"><div class="d-flex justify-content-between p-2 rounded-2 border"><span><strong>${esc(cat.title)}</strong> (${cat.folders.length})</span><span class="badge ${fc ? 'bg-primary' : 'bg-light text-dark border'} rounded-pill">${fc} files</span></div></div>`; }).join('')}</div>` },
            { step: 8, icon: 'bi-cash-coin', title: `8. Payment Details (${payCards.length} Record${payCards.length === 1 ? '' : 's'})`, body: `<div class="small"><strong>Total Applicable:</strong> ${esc(payApplicable)} &bull; <strong>Total Paid:</strong> ${esc(payPaid)} &bull; <strong>Status:</strong> ${esc(payStatus)}</div>${payRecsHtml}` },
            { step: 9, icon: 'bi-patch-check-fill', title: '9. Results & Certificates', body: state.step7ResultsFiles.length ? `<ul class="mb-0 small">${state.step7ResultsFiles.map(f => `<li><strong>${esc(f.title)}</strong> (${esc(f.name)})</li>`).join('')}</ul>` : '<span class="text-muted small">No result/certificate files uploaded.</span>' }
        ];

        const wrap = document.getElementById('step9_preview_sections');
        if (wrap) {
            wrap.innerHTML = sections.map(sec => `
              <div class="nabet-preview-panel">
                <div class="nabet-preview-head">
                  <div class="d-flex align-items-center gap-2"><i class="bi ${sec.icon} text-primary"></i><h6 class="fw-bold text-dark mb-0">${sec.title}</h6></div>
                  <button type="button" class="btn btn-sm btn-outline-primary py-1 px-3 btn-preview-goto" data-goto="${sec.step}"><i class="bi bi-pencil-square me-1"></i>Edit Step ${sec.step}</button>
                </div>
                <div class="nabet-preview-body">${sec.body}</div>
              </div>
            `).join('');
        }
    }

    /* ======================================================================
       SHARED MODALS & LIVE DOCUMENT ACTIONS
       ====================================================================== */
    function openAddDocModal(ctx, key, targetLabel, employeeId = '') {
        document.getElementById('nabet_add_doc_context').value = ctx;
        document.getElementById('nabet_add_doc_key').value = key;
        const empEl = document.getElementById('nabet_add_doc_employee_id');
        if (empEl) empEl.value = employeeId || '';
        document.getElementById('nabet_add_doc_target_label').textContent = targetLabel;
        document.getElementById('nabet_add_doc_title').value = '';
        document.getElementById('nabet_add_doc_files').value = '';
        document.getElementById('nabet_add_doc_error').classList.add('d-none');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetAddDocModal')).show();
    }

    function bindSharedEvents() {
        document.querySelectorAll('#nabet_stepper .sp-step').forEach(s => {
            s.addEventListener('click', () => {
                const target = parseInt(s.dataset.stepTarget, 10);
                if (!target || target === state.currentStep) return;
                if (target > state.currentStep) {
                    persistCurrentStepBeforeNext(state.currentStep, target);
                } else {
                    goToStep(target);
                }
            });
        });
        document.querySelectorAll('.nabet-next-btn').forEach(btn => {
            btn.addEventListener('click', () => persistCurrentStepBeforeNext(state.currentStep, parseInt(btn.dataset.next, 10)));
        });
        document.querySelectorAll('.nabet-prev-btn').forEach(btn => {
            btn.addEventListener('click', () => goToStep(btn.dataset.prev));
        });
        document.getElementById('step9_preview_sections')?.addEventListener('click', e => {
            const btn = e.target.closest('.btn-preview-goto');
            if (btn) goToStep(btn.dataset.goto);
        });

        const declChk = document.getElementById('nabet_declaration_check');
        const submitBtn = document.getElementById('btn_nabet_final_submit');
        declChk?.addEventListener('change', () => { if (submitBtn) submitBtn.disabled = !declChk.checked; });

        submitBtn?.addEventListener('click', async () => {
            if (!declChk?.checked) {
                notify('error', 'Please accept the declaration checkbox before final submission.');
                return;
            }
            const orgName = document.getElementById('nabet_org_name')?.value.trim() || '';
            if (orgName.length < 2) {
                notify('error', 'Organization Name (Step 2) is required before final submission.');
                goToStep(2);
                document.getElementById('nabet_org_name')?.focus();
                return;
            }
            try {
                const appId = await ensureApplicationExists();
                const res = await apiJson(saveStepUrl, 'POST', {
                    application_id: appId,
                    step: 10,
                    declaration_accepted: true
                });
                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'success',
                        title: 'Application Submitted!',
                        text: `NABET Application ${res.application_no} has been saved successfully.`,
                        confirmButtonColor: '#0F1E4D',
                        confirmButtonText: 'Open Application Dossier'
                    }).then(() => {
                        window.location.href = res.show_url;
                    });
                } else {
                    window.location.href = res.show_url;
                }
            } catch (err) { notify('error', err.message); }
        });

        document.getElementById('nabet_add_doc_form')?.addEventListener('submit', async e => {
            e.preventDefault();
            const ctx = document.getElementById('nabet_add_doc_context').value;
            const key = document.getElementById('nabet_add_doc_key').value;
            const empId = document.getElementById('nabet_add_doc_employee_id')?.value || '';
            const title = document.getElementById('nabet_add_doc_title').value.trim();
            const files = document.getElementById('nabet_add_doc_files').files;
            const errEl = document.getElementById('nabet_add_doc_error');

            if (!title) { errEl.textContent = 'Document Name / Title is required.'; errEl.classList.remove('d-none'); return; }
            if (!files.length) { errEl.textContent = 'Please select at least one file to upload.'; errEl.classList.remove('d-none'); return; }
            errEl.classList.add('d-none');

            try {
                if (ctx === 'step4') {
                    const uploaded = await uploadRealFiles({ section: 'application_doc', categoryKey: key, employeeId: empId || null, title, files, bannerId: 'step4_state_banner' });
                    if (empId) {
                        const emp = state.step4Employees.find(x => String(x.id) === String(empId));
                        (emp?.categories || []).find(c => c.key === key)?.files.push(...uploaded);
                    } else {
                        state.step4UnassignedCategories.find(c => c.key === key)?.files.push(...uploaded);
                    }
                    renderStep4();
                } else if (ctx === 'nc_doc' || ctx === 'nc_reply') {
                    const uploaded = await uploadRealFiles({ section: ctx, ncRecordId: key, title, files, bannerId: 'step5_state_banner' });
                    const t = state.ncThreads.find(x => String(x.id) === String(key));
                    if (t) {
                        if (ctx === 'nc_doc') t.ncFiles.push(...uploaded);
                        else { t.replyFiles.push(...uploaded); if (t.status_key === 'open') { t.status_key = 'reply_submitted'; t.status = 'Reply Submitted'; } }
                    }
                    renderStep5();
                } else if (ctx === 'repo' || ctx === 'invoice_repo') {
                    const found = findRepoFolder(key);
                    if (found) {
                        const isInv = found.group === 'invoice_doc';
                        const uploaded = await uploadRealFiles({
                            section: isInv ? 'invoice_doc' : 'repository',
                            repoFolderId: found.folder.id,
                            title,
                            files,
                            bannerId: 'folder_modal_state_banner'
                        });
                        found.folder.files.push(...uploaded);
                        renderRepoFolderModalList();
                        if (isInv) renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                        else renderStep6(document.getElementById('repo_folder_search')?.value || '');
                    }
                } else if (ctx === 'invoice_cat') {
                    const cat = state.invoiceDocCategories.find(c => c.code === key);
                    if (cat) {
                        const uploaded = await uploadRealFiles({
                            section: 'invoice_doc',
                            categoryKey: key,
                            title,
                            files,
                            bannerId: 'step7_inv_state_banner'
                        });
                        cat.extraFiles = cat.extraFiles || [];
                        cat.extraFiles.push(...uploaded);
                        renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                    }
                } else if (ctx === 'step7') {
                    const uploaded = await uploadRealFiles({ section: 'result_certificate', title, files, bannerId: 'step7_state_banner' });
                    state.step7ResultsFiles.push(...uploaded);
                    renderStep7();
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('nabetAddDocModal')).hide();
            } catch (err) {
                errEl.textContent = err.message;
                errEl.classList.remove('d-none');
            }
        });

        // Delegated Replace & Delete actions
        document.body.addEventListener('click', async e => {
            const repBtn = e.target.closest('.btn-nabet-replace-file');
            if (repBtn) {
                const { ctx, key, fileId } = repBtn.dataset;
                const picker = document.createElement('input');
                picker.type = 'file';
                picker.addEventListener('change', async () => {
                    const file = picker.files?.[0];
                    if (!file) return;
                    const ext = (file.name.split('.').pop() || '').toLowerCase();
                    if (!ALLOWED_EXTS.includes(ext)) {
                        notify('error', `Unsupported file type .${ext}.`);
                        return;
                    }
                    if (file.size > MAX_NABET_FILE_BYTES) {
                        notify('error', 'Replacement file must be 50 GB or less.');
                        return;
                    }
                    const fd = new FormData();
                    fd.append('file', file);
                    try {
                        const res = await apiForm(`${baseApi}/documents/${fileId}/replace`, fd);
                        const swap = list => { const i = list.findIndex(x => String(x.id) === String(fileId)); if (i >= 0) list[i] = res.document; };
                        if (ctx === 'step4') {
                            state.step4Employees.forEach(emp => swap((emp.categories || []).find(c => c.key === key)?.files || []));
                            swap(state.step4UnassignedCategories.find(c => c.key === key)?.files || []);
                            renderStep4();
                        }
                        else if (ctx === 'nc_doc' || ctx === 'nc_reply') { const t = state.ncThreads.find(x => String(x.id) === String(key)); if (t) swap(ctx === 'nc_doc' ? t.ncFiles : t.replyFiles); renderStep5(); }
                        else if (ctx === 'repo' || ctx === 'invoice_repo') {
                            const f = findRepoFolder(key);
                            if (f) swap(f.folder.files);
                            renderRepoFolderModalList();
                            if (f?.group === 'invoice_doc') renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                            else renderStep6(document.getElementById('repo_folder_search')?.value || '');
                        }
                        else if (ctx === 'invoice_cat') {
                            const cat = state.invoiceDocCategories.find(c => c.code === key);
                            if (cat) swap(cat.extraFiles || []);
                            renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                        }
                        else if (ctx === 'step7') { swap(state.step7ResultsFiles); renderStep7(); }
                        notify('success', `Replaced with "${res.document.name}".`);
                    } catch (err) { notify('error', err.message); }
                });
                picker.click();
                return;
            }

            const rmBtn = e.target.closest('.btn-nabet-rm-file');
            if (rmBtn) {
                const { ctx, key, fileId } = rmBtn.dataset;
                try {
                    await apiJson(`${baseApi}/documents/${fileId}`, 'DELETE');
                    if (ctx === 'step4') {
                        state.step4Employees.forEach(emp => {
                            const c = (emp.categories || []).find(x => x.key === key);
                            if (c) c.files = c.files.filter(f => String(f.id) !== String(fileId));
                        });
                        const uc = state.step4UnassignedCategories.find(x => x.key === key);
                        if (uc) uc.files = uc.files.filter(f => String(f.id) !== String(fileId));
                        renderStep4();
                    }
                    else if (ctx === 'nc_doc' || ctx === 'nc_reply') { const t = state.ncThreads.find(x => String(x.id) === String(key)); if (t) { if (ctx === 'nc_doc') t.ncFiles = t.ncFiles.filter(f => String(f.id) !== String(fileId)); else t.replyFiles = t.replyFiles.filter(f => String(f.id) !== String(fileId)); } renderStep5(); }
                    else if (ctx === 'repo' || ctx === 'invoice_repo') {
                        const f = findRepoFolder(key);
                        if (f) f.folder.files = f.folder.files.filter(x => String(x.id) !== String(fileId));
                        renderRepoFolderModalList();
                        if (f?.group === 'invoice_doc') renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                        else renderStep6(document.getElementById('repo_folder_search')?.value || '');
                    }
                    else if (ctx === 'invoice_cat') {
                        const cat = state.invoiceDocCategories.find(c => c.code === key);
                        if (cat) cat.extraFiles = (cat.extraFiles || []).filter(x => String(x.id) !== String(fileId));
                        renderStep7InvoiceDocs(document.getElementById('inv_doc_folder_search')?.value || '');
                    }
                    else if (ctx === 'step7') { state.step7ResultsFiles = state.step7ResultsFiles.filter(f => String(f.id) !== String(fileId)); renderStep7(); }
                    notify('warning', 'Attachment deleted.');
                } catch (err) { notify('error', err.message); }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('gtms-nabet-page')) return;
        hydrateFormFieldsFromDB();
        syncSelectedCategoryUI();
        bindStep1();
        bindStep2();
        bindStep3();
        bindStep4();
        bindStep5();
        bindStep6();
        bindStep7InvoiceDocs();
        bindStep7();
        bindStep8();
        bindSharedEvents();

        const params = new URLSearchParams(window.location.search);
        const initialStep = parseInt(document.getElementById('ca-wizard')?.dataset.step || params.get('step'), 10);
        if (initialStep >= 1 && initialStep <= 10) goToStep(initialStep);
    });
})();
