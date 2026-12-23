// Loaded only on a server-authorized copy of the module's normal edit wizard.
(() => {
    'use strict';
    let navigate;
    function stop(e) { e.preventDefault(); e.stopImmediatePropagation(); }
    // Native submit handlers can also create customers, collect payment or change stage.
    document.addEventListener('submit', e => {
        if (e.target.id==='form_add_lease_custom_doc' || !e.target.closest('.content-body, #ca-wizard')) return;
        stop(e);
        if (navigate) navigate('next');
    }, true);

    document.addEventListener('DOMContentLoaded', () => {
        const bar = document.querySelector('#ca-wizard');
        if (!bar) return;
        const {module, save, return: directory} = bar.dataset;
        const step = Number(bar.dataset.step), total = Number(bar.dataset.total);
        const urls = JSON.parse(bar.dataset.steps);
        const form = bar.querySelector('[data-edit]');
        const extra = bar.querySelector('.ca-extra');
        const notice = bar.querySelector('[role=status]');
        const page = document.querySelector('.content-body');
        const progress = page.querySelector('.step-progress');
        (progress || page.firstElementChild || page).before(bar);
        const docSection = form.querySelector('[data-documents]');
        const controls = Array.from(form.querySelectorAll('[data-original]'));
        const fields = new Map(controls.map(input => [input.name,input]));
        const assigned = new Map();
        const native = el => el && !bar.contains(el);
        const checklist = bar.dataset.checklist ? JSON.parse(bar.dataset.checklist) : null;
        const fileInputs = () => Array.from(document.querySelectorAll('input[type=file][data-slot]'));
        const paymentStep = module==='nabet' ? [7,8].includes(step) : step === (module==='environment'?5:total-1);
        const until = bar.querySelector('[data-left]');
        const delta = Date.now() - Number(bar.dataset.now)*1000;
        let deadline = Number(bar.dataset.until), stopped = false, busy = false, pending, autosave;
        let version = form.dataset.version, draftDirty=false;
        function message(s, error=false) {
            notice.hidden = !s;
            notice.textContent = s;
            notice.classList.toggle('is-error',error);
            if (error) bar.scrollIntoView({block:'center'});
        }
        function lock(reason) {
            stopped = true;
            clearTimeout(autosave);
            message(reason,true);
            page.querySelectorAll('input,textarea,select,button').forEach(el=>el.disabled=true);
            page.querySelectorAll('[contenteditable]').forEach(el=>el.contentEditable='false');
            until.textContent='Access ended';
        }
        async function send(url, body) {
            const response=await fetch(url,{method:body?'POST':'GET',cache:'no-store',body,
                headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}});
            const data=await response.json().catch(()=>null);
            if (!response.ok || !data) {
                const text = Object.values(data?.errors||{}).flat()[0] || data?.message || 'Could not save. Check file size or reopen the application.';
                if ([403,404,409,419].includes(response.status)) lock(text);
                throw new Error(text);
            }
            if (data.grant_id && String(data.grant_id)!==form.dataset.grant) {
                lock('Permission changed. Reopen the application.'); throw new Error('Permission changed.');
            }
            if (data.until) deadline=data.until;
            return data;
        }
        let checking=false;
        async function timing() {
            if (stopped || checking || busy) return;
            checking=true;
            try { await send(form.dataset.timing); }
            catch (e) { if (remaining()<=0) lock('Access expired.'); }
            finally { checking=false; }
        }
        const remaining=()=>Math.ceil(deadline-(Date.now()-delta)/1000);
        function clock() {
            if (stopped) return;
            const seconds=remaining();
            until.textContent = seconds>0 ? Math.floor(seconds/60)+'m '+seconds%60+'s remaining' : 'Checking access…';
            if (seconds<=0) timing();
        }
        clock(); setInterval(clock,1000);
        setInterval(()=>{if(!document.hidden) timing();},15000);
        document.addEventListener('visibilitychange',()=>{if (!document.hidden) timing();});

        function reveal(documents) {
            extra.hidden=false;
            form.querySelectorAll('[data-group]').forEach(section=>section.hidden=documents);
            docSection.hidden=!documents && !checklist;
            docSection.open=documents;
            extra.scrollIntoView({block:'start'});
        }
        bar.querySelector('[data-more]')?.addEventListener('click',()=>{
            if (!extra.hidden && !docSection.open) extra.hidden=true;
            else reveal(false);
        });
        bar.querySelector('[data-files]')?.addEventListener('click',()=>reveal(true));
        form.querySelector('[data-ca-close]').onclick=()=>{extra.hidden=true;};
        // Keep the selected native group when opening the grant-scoped upload form.
        function openAddDocument(source) {
            const box=source.closest('.env-add-doc,.ecc-checklist,.btn-open-mining-add-doc');
            const folder=form.elements.folder;
            const id=module==='ec_certificate'?'documents':box?.dataset.folderId || box?.dataset.group;
            if (!folder || !id || !Array.from(folder.options).some(option=>option.value===id)) {
                message('This folder is unavailable. Reopen the application and choose an active folder.',true);
                return;
            }
            const input=form.querySelector('[data-slot="new"]');
            if (input.files.length && folder.value!==id) {
                message('Save or clear the selected file before changing folders.',true);
                return;
            }
            folder.value=id;
            const title=box?.querySelector('.ecc-add-name,.env-add-name,.add-name');
            if (title) form.elements.document_title.value=title.value;
            const file=box?.querySelector('.env-add-file,.add-file');
            if (file?.files.length) input.files=file.files;
            reveal(true);
            form.elements.document_title.focus();
            input.closest('.ca-new-doc').scrollIntoView({block:'center'});
        }
        if (!checklist) {
            document.addEventListener('keydown',event=>{
                if (event.key==='Enter' && event.target.matches('.ecc-add-name,.env-add-name,.env-add-doc .add-name')) {
                    stop(event);
                    openAddDocument(event.target);
                }
            },true);
        }
        // Use the standard lease checklist. Its normal upload endpoints write to
        // the shared intake session, so only the grant-scoped save runs here.
        let uploadsInProgress=0;
        const uploadErrors=new Set();
        // Serialize uploads and text drafts so each request uses the latest version.
        function enqueue(task) {
            const current=(pending || Promise.resolve()).then(async()=>{
                if (!stopped) await task();
            }).catch(error=>message(error.message,true)).finally(()=>{
                if (pending===current) pending=null;
            });
            pending=current;
            return current;
        }
        function markUploaded(row,doc) {
            row.classList.add('up');
            row.querySelector('.ci-meta').textContent=doc.name+' - '+Math.ceil(doc.size/1024)+' KB';
            row.querySelector('.ci-icon').innerHTML='<i class="bi bi-check-lg text-success"></i>';
            const button=row.querySelector('.btn-upload-item');
            button.title='Change / Re-upload file';
            button.innerHTML='<i class="bi bi-arrow-repeat"></i>';
            let badge=row.querySelector('.badge-status');
            if (!badge) {
                badge=document.createElement('span');
                badge.className='badge-status uploaded';
                button.before(badge);
            }
            badge.textContent='Uploaded';
            let view=row.querySelector('.btn-view-item');
            if (!view) {
                view=document.createElement('a');
                view.className='btn btn-sm btn-outline-info py-0 px-2 btn-view-item';
                view.target='_blank';
                view.rel='noopener noreferrer';
                view.innerHTML='<i class="bi bi-eye"></i>';
                button.before(view);
            }
            view.title='View Document';
            view.href=doc.url;
            view.dataset.fileName=doc.name;
            view.dataset.fileSize=Math.ceil(doc.size/1024)+' KB';
            view.dataset.isZip=doc.name.endsWith('.zip')?'1':'0';
            const count=page.querySelectorAll('.checklist-row.up').length;
            const total=page.querySelectorAll('.checklist-row').length;
            page.querySelector('#counter_text').textContent=count+' / '+total;
            const progress=page.querySelector('#doc_progress_bar');
            const percent=Math.round(100*count/total);
            progress.style.width=percent+'%';
            progress.setAttribute('aria-valuenow',percent);
            const alert=page.querySelector('#upload_success_alert');
            alert.classList.toggle('d-none',count<total);
            alert.classList.toggle('d-flex',count===total);
        }
        const removable=new Set(JSON.parse(bar.dataset.removable || '[]'));
        async function removeUpload(slot,label) {
            if (busy || stopped || uploadsInProgress || !removable.has(slot)) return;
            if (fileInputs().some(input=>input.files.length) || controls.some(input=>input.type==='password' && input.value)) {
                message('Save or clear pending files and passwords before removing an upload.',true);
                return;
            }
            const confirmed = await GTMS.confirm(
                'Remove your upload for ' + (label || 'this document') + '? If you replaced a file, its previous version will be restored.',
                {title: 'Remove document?', confirmText: 'Yes, remove', danger: true}
            );
            // Access can expire while the confirmation is open.
            if (!confirmed || stopped || busy || uploadsInProgress || !removable.has(slot)) return;
            busy=true;
            page.inert=true;
            clearTimeout(autosave);
            try {
                if (pending) await pending;
                if (stopped) return;
                if (draftDirty) {
                    const draft=await send(save,payload(true));
                    version=draft.version;
                    draftDirty=false;
                }
                const body=new FormData();
                body.append('action','remove');
                body.append('fields_json','{}');
                body.append('slot',slot);
                body.append('grant_id',form.dataset.grant);
                body.append('version',version);
                body.append('base',form.dataset.base);
                await send(save,body);
                location.reload();
            } catch(error) {
                busy=false;
                page.inert=false;
                message(error.message,true);
            }
        }
        // Native rows can be re-rendered by the module after a tab change.
        // Their regular delete handlers must never run during a temporary edit.
        const nativeRemove={
            mining:'.checklist-row .btn-remove-item',
            environment:'.env-doc-remove', ppt:'.doc-remove',
            ec_certificate:'.ecc-del,#ec_file_remove', ec_compliance:'.ecc-del',
            dgps:'.ecc-del', drone:'.ecc-del', nabet:'.btn-nabet-rm-file',
        }[module];
        function nativeSlot(button) {
            if (button.id==='ec_file_remove') return 'certificate_file';
            if (button.dataset.ctx==='invoice_doc') return null;
            const row=button.closest('.checklist-row,.env-doc-row,.ecc-row');
            return 'doc_'+(button.dataset.fileId || row?.dataset.docId || row?.dataset.id);
        }
        if (nativeRemove) {
            function restrict(button) {
                const allowed=removable.has(nativeSlot(button));
                button.hidden=!allowed;
                if (!allowed) button.style.setProperty('display','none','important');
                else button.title='Remove your upload';
            }
            page.querySelectorAll(nativeRemove).forEach(restrict);
            new MutationObserver(records=>{
                for (const record of records) for (const el of record.addedNodes) {
                    if (el.nodeType!==1) continue;
                    if (el.matches(nativeRemove)) restrict(el);
                    el.querySelectorAll(nativeRemove).forEach(restrict);
                }
            }).observe(page,{childList:true,subtree:true});
        }
        if (checklist) {
            window.addEventListener('beforeunload',event=>{
                if (uploadsInProgress) { event.preventDefault(); event.returnValue=''; }
            });
            page.querySelectorAll('.checklist-row').forEach(row=>{
                const input=row.querySelector('.row-file-input');
                const slot=checklist[row.dataset.docItem];
                const upload=row.querySelector('.btn-upload-item');
                row.querySelector('.btn-remove-item')?.remove();
                const requirement=row.querySelector('.doc-req-select');
                if(requirement) requirement.disabled=true;
                if(!input || !slot || !upload) return;
                input.dataset.slot=slot;
                const remove=document.createElement('button');
                remove.type='button';
                remove.className='btn btn-sm btn-outline-danger py-0 px-2';
                remove.textContent='Remove';
                remove.hidden=!removable.has(slot);
                remove.title='Remove your upload and restore the previous file, if available';
                upload.after(remove);
                remove.addEventListener('click',()=>{
                    if (!upload.disabled) removeUpload(input.dataset.slot,row.querySelector('.ci-name')?.textContent.trim());
                });
                upload.addEventListener('click',()=>input.click());
                const meta=row.querySelector('.ci-meta');
                meta.setAttribute('aria-live','polite');
                input.addEventListener('change',()=>{
                    const file=input.files[0];
                    if (!file || stopped || busy || upload.disabled) return;
                    input.value='';
                    upload.disabled=true;
                    remove.disabled=true;
                    uploadsInProgress++;
                    meta.textContent=file.name+' - Queued';
                    enqueue(async()=>{
                        try {
                            if (file.size>33554432) throw new Error('Choose a file up to 32 MB.');
                            meta.textContent=file.name+' - Uploading...';
                            const body=new FormData();
                            body.append('grant_id',form.dataset.grant);
                            body.append('version',version);
                            body.append('base',form.dataset.base);
                            body.append('action','upload');
                            body.append('fields_json','{}');
                            body.append('uploads['+input.dataset.slot+']',file);
                            const data=await send(save,body);
                            version=data.version;
                            form.dataset.base=data.base;
                            input.dataset.slot=data.document.slot;
                            uploadErrors.delete(row);
                            meta.classList.remove('text-danger');
                            markUploaded(row,data.document);
                            removable.add(input.dataset.slot);
                            remove.hidden=false;
                        } catch(error) {
                            uploadErrors.add(row);
                            meta.classList.add('text-danger');
                            meta.textContent='Upload failed. '+error.message+' Select the file again.';
                        } finally {
                            upload.disabled=remove.disabled=stopped;
                        }
                    }).finally(()=>uploadsInProgress--);
                });
                row.addEventListener('dragover',e=>e.preventDefault());
                row.addEventListener('drop',e=>{
                    e.preventDefault();
                    if (stopped || busy || upload.disabled || e.dataTransfer.files.length!==1) return;
                    input.files=e.dataTransfer.files;
                    input.dispatchEvent(new Event('change'));
                });
            });
            const modal=document.getElementById('modalAddCustomLeaseDoc');
            const add=modal.querySelector('form');
            const file=modal.querySelector('input[type=file]');
            const name=modal.querySelector('#lease_custom_selected_filename');
            modal.querySelector('#lease_custom_doc_status').disabled=true;
            page.querySelectorAll('.btn-open-lease-add-doc').forEach(button=>{
                button.addEventListener('click',()=>{
                    add.reset();
                    name.classList.add('d-none');
                    modal.querySelector('#lease_custom_folder_id').value=button.dataset.folderId;
                    modal.querySelector('#lease_custom_folder_name').value=button.dataset.folderName;
                    bootstrap.Modal.getOrCreateInstance(modal).show();
                });
            });
            file.addEventListener('change',()=>{
                name.classList.remove('d-none');
                name.textContent=file.files[0]?.name||'';
            });
            add.addEventListener('submit',e=>{
                stop(e);
                file.dataset.slot='new';
                bootstrap.Modal.getOrCreateInstance(modal).hide();
                navigate(step).finally(()=>{delete file.dataset.slot;});
            });
        }
        // Original wizard input names are mapped to keys generated from the locked record.
        const aliases = {client_name:'customer_customer_name',company_name:'customer_company_name', mobile_num:'customer_mobile_num',
            secondary_mobile_num:'customer_secondary_mobile_num',email:'customer_email',pan:'customer_pan',aadhaar_no:'customer_aadhaar_no',
            gstin:'customer_gstin',address:'customer_address',area:'area_extent_ha',mimas_no:'customer_mimas_no',
            primary_phone:module==='ppt'?'customer_mobile_num':'primary_phone',secondary_phone:module==='ppt'?'customer_secondary_mobile_num':'secondary_phone'};
        const mimas={mimas_email:'email',mimas_user_id:'user_id',mimas_password:'password',mimas_contact:'contact_number'};
        const nabet={nabet_org_name:'organization_name',nabet_org_reg:'accreditation_ref',nabet_org_city:'headquarters_location',nabet_org_editor:'organization_details_html'};
        const uniqueGroups=prefix=>Array.from(form.querySelectorAll('[data-group]')).filter(d=>d.dataset.group.startsWith(prefix));
        function rowField(prefix,index,column) {
            const section=uniqueGroups(prefix)[index];
            return section && Array.from(section.querySelectorAll('[data-column]')).find(input=>input.dataset.column===column)?.name;
        }
        function keyFor(el) {
            const name=el.name||'';
            if (el.id in nabet) return nabet[el.id];
            if (name in mimas) return rowField('MIMAS',0,mimas[name]) || rowField('Add MIMAS',0,mimas[name]);
            const nested=name.match(/^(handlers|parcels|flights|extractions|dumped)\[(\d+)\]\[(\w+)\]$/);
            if (nested) {
                let [,type,i,col]=nested;
                i=Number(i);
                if (type==='flights' && i===0) return col;
                if (type==='flights') i--;
                if (col==='person_name') col='name';
                if (type==='extractions'||type==='dumped') {
                    const material=type==='dumped'?'dumped':'extracted';
                    const row=uniqueGroups('Material ').filter(item=>item.querySelector('[data-column=material_type]')?.value===material)[i];
                    return row?.querySelector('[data-column="'+col+'"]')?.name;
                }
                return rowField({handlers:'Handler ',parcels:'Land parcel ',flights:'Flight '}[type],i,col)
                    || (type==='parcels' && i===0 ? col:null);
            }
            if (name==='mineral_ids[]') return 'mineral_ids';
            if (name==='secondary_contact_person' && (module==='mining'||(module==='lease'&&step===1))) return 'customer_secondary_contact_person';
            return aliases[name]||name;
        }
        function bind() {
            page.querySelectorAll('input,select,textarea,#nabet_org_editor').forEach(el=>{
                if (!native(el) || el.type==='file' || el.type==='hidden') return;
                const key=keyFor(el), field=fields.get(key);
                if (!field) return;
                if (!assigned.has(field)) assigned.set(field,[]);
                assigned.get(field).push(el);
                if (changed.has(field)) return;
                if (el.type==='checkbox' && field.multiple) el.checked=Array.from(field.selectedOptions,o=>o.value).includes(el.value);
                if (el.type==='radio' && field.value) el.checked=el.value===field.value;
                if (el.tagName==='SELECT' && !el.multiple && Array.from(el.options).some(o=>o.value===field.value)) el.value=field.value;
                if (el.type!=='radio' && el.type!=='checkbox' && !el.isContentEditable && !el.multiple && el.type!=='password' && !el.name?.endsWith('password')) {
                    if ((field.value || field.dataset.original) && el.tagName!=='SELECT' && !el.closest('.note-editor')) el.value=field.value;
                }
                if (el.name?.endsWith('password')) { el.value='';el.placeholder='Leave blank to keep unchanged'; }
                if (!el.readOnly && !el.disabled) field.closest('label').dataset.bound='1';
            });
        }
        const changed=new Set();
        function sync(el) {
            if (!native(el)) return;
            const field=fields.get(keyFor(el));
            if (!field) return;
            if (el.type==='checkbox' && field.multiple) {
                const ids=assigned.get(field).filter(c=>c.checked).map(c=>c.value);
                Array.from(field.options).forEach(o=>o.selected=ids.includes(o.value));
            } else if (el.isContentEditable) field.value=el.innerHTML;
            else if (el.value!=='__UNCHANGED__') {
                if (el.name==='category_id' && el.value==='other') return;
                field.value=el.value;
            }
            changed.add(field);
        }
        function capture(e) {
            if (busy || stopped) return;
            const el=e.target;
            if (el.matches('.note-editable')) {
                const field=fields.get('site_details');
                if (field) {field.value=el.innerHTML;changed.add(field);}
            } else if (el.matches('.ca-rich')) el.nextElementSibling.value=el.innerHTML;
            else if (native(el)) sync(el);
            if (el.type==='file' || el.type==='password') return;
            draftDirty=true;
            clearTimeout(autosave);
            autosave=setTimeout(()=>saveDraft(),950);
        }
        function values(draft) {
            const data={};
            for(const input of controls) {
                if (draft && input.type==='password') continue;
                const value=input.multiple?Array.from(input.selectedOptions,o=>o.value).join(','):input.value;
                if(input.multiple && value.split(',').sort().join(',')===input.dataset.original.split(',').sort().join(',')) continue;
                if(value!==input.dataset.original.replace(/\r\n/g,'\n')) data[input.name]=value;
            }
            return data;
        }
        function payload(draft) {
            const body=new FormData();
            body.append('grant_id',form.dataset.grant);
            body.append('version',version);
            body.append('base',form.dataset.base);
            body.append('action',draft?'draft':'submit');
            body.append('fields_json',JSON.stringify(values(draft)));
            if (!draft) {
                let size=0, count=0;
                for (const input of fileInputs()) {
                    const file=input.files[0];
                    if(!file)continue;
                    size+=file.size; count++;
                    body.append('uploads['+input.dataset.slot+']',file);
                    if(input.dataset.slot==='new') {
                        body.append('new_document[title]',checklist?document.getElementById('lease_custom_doc_name').value:form.elements.document_title.value);
                        body.append('new_document[folder]',checklist?document.getElementById('lease_custom_folder_id').value:form.elements.folder.value);
                    }
                }
                if(size>33554432||count>20)throw new Error('Submit up to 20 files and 32 MB at a time.');
            }
            return body;
        }
        async function saveDraft() {
            if (busy || stopped) return;
            await enqueue(async()=>{
                const body=payload(true);
                const data=await send(save,body);
                version=data.version;
                if (body.get('fields_json')===JSON.stringify(values(true))) draftDirty=false;
                form.querySelector('[data-draft]').textContent='Draft saved. Files and passwords are applied only on save.';
            });
        }
        navigate=async target=>{
            if (busy || stopped) return;
            busy=true;
            clearTimeout(autosave);
            try {
                if (pending) await pending;
                if (stopped) return;
                if (uploadErrors.size) throw new Error('Upload failed. Check the highlighted file and select it again.');
                const exit=target==='exit';
                const next=target==='next'?step+1:Number(target);
                const files=fileInputs().some(i=>i.files.length);
                if (exit && (files || controls.some(input=>input.type==='password' && input.value))) {
                    throw new Error('Use Save changes before leaving. Drafts cannot store files or passwords.');
                }
                if (exit || files || Object.keys(values(false)).length) {
                    message('Saving changes…');
                    page.inert=true;
                    const data=await send(save,payload(exit));
                    version=data.version;
                } else await send(form.dataset.timing);
                location.assign(exit || next>total ? directory : urls[next]||urls[step]);
            } catch(e) { busy=false;page.inert=false;message(e.message,true); }
        };
        const stepNodes=Array.from(page.querySelectorAll('.step-progress .sp-step'));
        const protect = 'input[name=customer_id],select[name=customer_id],select[name=environment_project_id],select[name=lease_application_id],select[name=mining_application_id],select[name=ec_certificate_id],select[name=dgps_survey_id],#btn_lookup_mimas,[name=application_no],[name=survey_no],[name=category],[name=sub_category],[name=payment_status],[name=paid_amount],[name=product_value],[name=waiver_reason],[name=payment_notes],[name=payment_remark]';
        function ready() {
            bind();
            page.querySelectorAll(protect).forEach(el=>{if(native(el))el.disabled=true;});
            if(paymentStep) {
                const text=document.createElement('div');text.className='ca-lock-note';
                text.textContent='Payment and invoice records are read-only. Continue to review or save the application.';
                bar.append(text);
                const section=module==='mining'?page.querySelector('#pane_7'):module==='environment'?page.querySelector('#pane_step_5'):module==='nabet'?page.querySelector('#nabet-step-'+step):page;
                section?.querySelectorAll('input,select,textarea,button').forEach(el=>{
                    if(native(el)&&!el.matches('[type=submit],.sp-step,.nabet-next-btn,.nabet-prev-btn,#btn_next,#btnSubmitEviron,.btn-save-draft,[onclick*="goToStep"]'))el.disabled=true;
                });
            }
            page.querySelectorAll('input[type=file]').forEach(el=>{if(native(el) && !el.dataset.slot && !el.matches('.env-add-file,.add-file'))el.disabled=true;});
        }
        page.addEventListener('input',capture);
        page.addEventListener('change',capture);
        setTimeout(ready,0);
        document.addEventListener('click',e=>{
            const button=e.target.closest('button,a,.sp-step,[data-category-code]');
            if (!button || (!page.contains(button) && !bar.contains(button))) return;
            if (button.matches('[data-remove-slot]') || (nativeRemove && button.matches(nativeRemove))) {
                stop(e);
                const slot=button.dataset.removeSlot || nativeSlot(button);
                const label=form.querySelector('[data-remove-slot="'+CSS.escape(slot)+'"]')?.closest('.ca-doc')?.querySelector('span small:last-child')?.textContent;
                removeUpload(slot,label);
                return;
            }
            if (bar.contains(button)) {
                if(button.matches('[data-save-here],[type=submit]')) {stop(e);navigate(step);}
                return;
            }
            if (checklist && button.matches('.btn-upload-item,.btn-open-lease-add-doc,#btn_submit_lease_custom_doc')) return;
            if (!checklist && button.matches('.btn-open-mining-add-doc,.env-add-btn,.env-add-doc .add-btn,.ecc-add-btn')) {
                stop(e);
                openAddDocument(button);
                return;
            }
            const node=button.closest('.sp-step');
            let target;
            if(node && stepNodes.includes(node)) target=stepNodes.indexOf(node)+1;
            else if(button.matches('#btnNext,#btn_next,#btn_ppt_next,#btn_save_step1,#btn_save_step2,#btn_save_step3,#btn_submit_step6,#btn_submit_step7,#btn_continue_mimas,#btnSubmit,#btnSubmitEviron,#btn_modal_confirm_submit,#btn_final_submit,#btn_nabet_final_submit,[id^=btn_step][id$=_next],.nabet-next-btn')) target='next';
            else if(button.matches('#btnPrev,.nabet-prev-btn,[onclick^="goToStep"]')) target=step-1;
            else if(button.matches('.s5-btn-draft,[id^=btn_save_later],#btn_save_draft_exit,#btn_save_exit,#btn_ppt_save_exit,#btnSaveDraft,.btn-save-draft')) target='exit';
            else if(button.matches('[data-category-code]') && module==='nabet') fields.get('category_code').value=button.dataset.categoryCode;
            else if(button.matches('a[href]')) {
                const path=new URL(button.href,location.href).pathname;
                const found=path.match(/\/step\/?(\d+)$/);
                if(found)target=Number(found[1]);
            }
            if(target) {stop(e);navigate(target);return;}
            if(button.matches('#btn_open_submit_modal')) return;
            if(button.matches('[type=submit]')) {stop(e);navigate('next');return;}
            if(button.matches('[id*="upload" i],[class*="upload-btn"],[class*="remove-doc"],#btn_select_files,[id*="add_doc"],[id*="custom_doc"]')) {
                stop(e);reveal(true);
            }
        },true);
    });
})();
