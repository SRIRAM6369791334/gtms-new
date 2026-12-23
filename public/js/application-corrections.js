(() => {
    const dialog = document.getElementById('correction-dialog');
    const panel = dialog.querySelector('.ca-content');
    const message = dialog.querySelector('.ca-message');
    let trigger, autosave, inflight, refreshOnClose = false, offset = 0;
    const now = () => Math.floor((Date.now() + offset) / 1000);

    function notify(text, error = false) {
        message.textContent = text;
        message.hidden = !text;
        message.classList.toggle('ca-warning', error);
    }

    async function request(url, body) {
        const response = await fetch(url, {
            method: body ? 'POST' : 'GET',
            headers: {Accept: 'application/json', 'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
            body: body ? JSON.stringify(body) : undefined, cache: 'no-store'
        });
        const data = await response.json().catch(() => null);
        if (!data || !response.ok) {
            const error = new Error(response.status >= 500 ? 'Unable to save or load the application. Try again.' :
                Object.values(data?.errors || {}).flat()[0] || data?.message || 'Session expired. Reload the page.');
            error.ended = [403,404].includes(response.status);
            error.locked = [403,404,409,419].includes(response.status);
            throw error;
        }
        offset = data.now * 1000 - Date.now();
        trigger.dataset.until = data.until || '';
        return data;
    }

    function fail(error) {
        notify(error.message, true);
        if (error.locked) {
            lock();
            if (trigger.dataset.manager === '0' && error.ended) {
                trigger.dataset.until = '';
                trigger.hidden = true;
            }
        }
    }

    function lock() {
        clearTimeout(autosave);
        const form = panel.querySelector('form');
        if (form) form.dataset.locked = '1';
        panel.querySelectorAll('form input,form textarea,form select,form button[type=submit],form [data-switch-time]').forEach(el => el.disabled = true);
    }

    function duration(sec) {
        if (sec <= 0) return 'Expired';
        if (sec < 60) return sec + 's left';
        if (sec < 3600) return Math.ceil(sec / 60) + ' min left';
        return Math.floor(sec / 3600) + 'h ' + Math.floor(sec % 3600 / 60) + 'm left';
    }

    function tick() {
        document.querySelectorAll('.ca-trigger[data-until]:not([data-until=""])').forEach(button => {
            const left = button.dataset.until - now();
            if (button.dataset.manager === '1') {
                button.querySelector('span').textContent = left > 0 ? 'Manage access' : 'Grant Edit Access';
            } else {
                button.hidden = left <= 0;
                button.querySelector('small').textContent = duration(left);
            }
        });
        const counter = panel.querySelector('[data-countdown]');
        if (!dialog.open || !counter) return;
        const left = trigger.dataset.until - now();
        counter.textContent = duration(left);
        if (left <= 0 && !inflight && !panel.querySelector('form[data-locked]')) {
            const form = panel.querySelector('form[data-edit]');
            if (form && !form.dataset.deadlineChecked && !document.hidden) {
                form.dataset.deadlineChecked = '1';
                checkAccess();
                return;
            }
            if (document.hidden) return;
            lock();
            notify('This access window has ended. Reopen the application if access was extended.', true);
        }
    }

    // An administrator can change the deadline while a correction is open.
    async function checkAccess() {
        const form = panel.querySelector('form[data-edit]:not([data-locked])');
        if (!dialog.open || !form || inflight || document.hidden) return;
        inflight = request(form.dataset.timing).then(data => {
            if (String(data.grant_id) !== form.dataset.grant) {
                lock();
                notify('Access changed. Reopen this form.', true);
            } else {
                delete form.dataset.deadlineChecked;
                panel.querySelector('[data-expires]').textContent = data.display;
            }
        }).catch(error => {
            if (error.locked) fail(error);
        }).finally(() => inflight = null);
        await inflight;
    }
    setInterval(checkAccess, 15000);
    document.addEventListener('visibilitychange', checkAccess);

    function render(data) {
        panel.innerHTML = data.html;
        if (trigger.dataset.manager === '1') {
            trigger.querySelector('span').textContent = data.until ? 'Manage access' : 'Grant Edit Access';
            const lookup = panel.querySelector('.ca-lookup');
            if (lookup) setupLookup(lookup);
        }
        tick();
    }

    async function load(page = 1) {
        const url = new URL(trigger.dataset.caUrl, location.href);
        url.searchParams.set('page', page);
        panel.textContent = 'Loading…';
        notify('');
        try { render(await request(url)); } catch (error) { panel.textContent = ''; fail(error); }
    }

    document.addEventListener('click', event => {
        const button = event.target.closest('.ca-trigger');
        if (!button || dialog.open) return;
        event.preventDefault();
        event.stopPropagation();
        if (button.dataset.manager === '0') {
            location.assign(button.dataset.caUrl);
            return;
        }
        trigger = button;
        dialog.querySelector('h2').textContent = button.dataset.manager === '1' ? 'Edit access' : 'Edit application';
        dialog.showModal();
        inflight = load().finally(() => inflight = null);
    }, true);

    function setupLookup(root) {
        const input = root.querySelector('#ca-user');
        const selected = input.form.elements.user_id;
        const enable = input.form.querySelector('[value="grant"]');
        const note = root.querySelector('[data-lookup-note]');
        const list = root.querySelector('[role=listbox]');
        const options = Array.from(list.children);
        let matches = [], active = null;

        function highlight(option) {
            active?.setAttribute('aria-selected', 'false');
            active = option;
            if (!option) return input.removeAttribute('aria-activedescendant');
            option.setAttribute('aria-selected', 'true');
            input.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({block:'nearest'});
        }

        function showList(show) {
            highlight(null);
            list.hidden = !show;
            input.setAttribute('aria-expanded', String(show));
            if (show) list.scrollTop = 0;
        }

        function choose(option) {
            const user = option.dataset;
            input.value = user.name + ' · ' + user.code;
            selected.value = user.id;
            note.textContent = user.email || 'No email on file';
            note.hidden = false;
            enable.disabled = false;
            showList(false);
        }

        function search() {
            const term = input.value.trim().toLowerCase();
            matches = options.filter(option => {
                const {code, name, email, id} = option.dataset;
                option.hidden = ![code, name, email, id].some(value => value.toLowerCase().includes(term));
                return !option.hidden;
            });
            showList(matches.length > 0);
            note.hidden = matches.length > 0;
            note.textContent = matches.length ? '' : note.dataset.empty;
        }

        input.addEventListener('input', () => {
            // Never reuse a previous account after the visible text changes.
            selected.value = '';
            enable.disabled = true;
            search();
        });
        input.addEventListener('focus', () => {
            if (selected.value) input.select();
            else search();
        });
        input.addEventListener('blur', () => {
            const term = input.value.trim().toLowerCase();
            if (term && !selected.value && !list.hidden) {
                const exact = matches.filter(({dataset}) =>
                    dataset.code.toLowerCase() === term || dataset.email.toLowerCase() === term);
                if (exact.length === 1) return choose(exact[0]);
            }
            showList(false);
        });
        list.addEventListener('mousedown', event => event.preventDefault());
        list.addEventListener('click', event => {
            const option = event.target.closest('[role=option]');
            if (option) choose(option);
        });
        input.addEventListener('keydown', event => {
            if (event.isComposing) return;
            if (event.key === 'Escape' && !list.hidden) {
                event.preventDefault();
                showList(false);
            } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (list.hidden) {
                    if (selected.value) {
                        matches = options;
                        options.forEach(option => option.hidden = false);
                        showList(true);
                    } else search();
                }
                if (!matches.length) return;
                const step = event.key === 'ArrowDown' ? 1 : -1;
                const next = active ? matches.indexOf(active) + step : (step === 1 ? 0 : -1);
                highlight(matches[(next + matches.length) % matches.length]);
            } else if (event.key === 'Enter') {
                event.preventDefault();
                if (!list.hidden && (active || matches.length === 1)) choose(active || matches[0]);
                else if (selected.value) input.form.querySelector('input[type=text][name=duration]:enabled, input[name=until]:enabled').focus();
                else if (!list.hidden && matches.length) highlight(matches[0]);
            }
        });
    }

    dialog.addEventListener('focusin', event => {
        if (event.target.name === 'duration') event.target.select();
    });

    dialog.addEventListener('click', event => {
        const toggle = event.target.closest('[data-switch-time]');
        if (!toggle) return;
        const duration = toggle.form.querySelector('input[type=text][name=duration]');
        const date = toggle.form.elements.until;
        const custom = date.disabled;
        duration.disabled = duration.closest('label').hidden = custom;
        date.disabled = date.closest('label').hidden = !custom;
        toggle.form.querySelector('input[value=custom]').disabled = !custom;
        toggle.textContent = custom ? 'Use duration' : 'Set end date & time';
        (custom ? date : duration).focus();
    });

    function changedFields(form) {
        const fields = {};
        for (const input of form.querySelectorAll('[data-original]')) {
            if (input.value !== input.dataset.original) fields[input.name] = input.value;
        }
        return fields;
    }

    // Serialize requests so a late draft cannot overwrite a successful submit.
    async function saveDraft(form) {
        while (inflight) await inflight;
        if (!dialog.open || !form?.isConnected || form.querySelector('button[type=submit]').disabled) return;
        const status = form.querySelector('[data-draft]');
        status.textContent = 'Saving draft…';
        inflight = request(trigger.dataset.caUrl, {action:'draft',grant_id:form.dataset.grant,
            version:form.dataset.version, base:form.dataset.base, fields:changedFields(form)})
            .then(data => {
                delete form.dataset.draftFailed;
                form.dataset.version = data.version;
                status.textContent = 'Draft saved. Submit to apply changes.';
            }).catch(error => {
                form.dataset.draftFailed = '1';
                status.textContent = 'Draft not saved.';
                fail(error);
            })
            .finally(() => inflight = null);
        await inflight;
    }

    dialog.addEventListener('input', event => {
        const form = event.target.closest('[data-edit]');
        if (!form) return;
        notify('');
        clearTimeout(autosave);
        autosave = setTimeout(() => { autosave = null; saveDraft(form); }, 750);
    });

    dialog.addEventListener('submit', async event => {
        event.preventDefault();
        const form = event.target;
        clearTimeout(autosave);
        autosave = null;
        while (inflight) await inflight;
        if (!form.isConnected || form.querySelector('button[type=submit]').disabled) return;
        const editing = form.hasAttribute('data-edit');
        const body = editing ? {action:'submit',grant_id:form.dataset.grant,version:form.dataset.version,
            base:form.dataset.base, fields:changedFields(form)} : {...Object.fromEntries(new FormData(form)), action:event.submitter?.value || form.querySelector('button[type=submit]').value};
        if (body.action === 'revoke') {
            if (!await GTMS.confirm('Any unsubmitted draft will be discarded.', {title: 'Revoke edit access?', confirmText: 'Revoke', danger: true}) || !dialog.open || !form.isConnected) {
                notify('');
                return;
            }
            delete body.duration;
            delete body.until;
        }
        notify('Saving…');
        form.inert = true;
        inflight = (async () => {
            try {
                const data = await request(trigger.dataset.caUrl, body);
                if (editing) {
                    refreshOnClose = true;
                    render(await request(trigger.dataset.caUrl));
                    notify('Correction submitted. You can make more changes until access ends.');
                } else {
                    render(data);
                    notify({grant:'Edit access enabled.',extend:'Access extended.',revoke:'Access revoked.'}[body.action]);
                }
                panel.scrollTop = 0;
            } catch (error) { form.inert = false; fail(error); }
        })().finally(() => inflight = null);
    });

    async function close() {
        if (autosave) {
            clearTimeout(autosave);
            autosave = null;
            await saveDraft(panel.querySelector('[data-edit]'));
        }
        while (inflight) await inflight;
        const form = panel.querySelector('[data-edit]');
        if (form?.dataset.draftFailed && !await GTMS.confirm('Draft could not be saved. Close and discard unsaved changes?', {confirmText: 'Discard changes'})) return;
        dialog.close();
        if (refreshOnClose) location.reload();
    }
    dialog.addEventListener('cancel', event => { event.preventDefault(); close(); });
    dialog.addEventListener('click', event => {
        if (event.target.closest('[data-ca-close]')) close();
        const page = event.target.closest('[data-ca-page]');
        if (page && !inflight) inflight = load(page.dataset.caPage).finally(() => inflight = null);
    });
    tick();
    setInterval(tick,1000);
})();
