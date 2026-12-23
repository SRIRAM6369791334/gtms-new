// Shared by the application layout and standalone invoice / report pages.
(() => {
    const ui = window.GTMS = window.GTMS || {};
    const destructive = /\b(delete|remove|clear|discard|purge|cancel|reject|revoke|drop|replace|replaced)\b/i;

    function open(options) {
        // A modal <dialog> makes everything outside it inert, including body-level popups.
        const target = document.querySelector('dialog[open]') || document.body;
        if (!window.Swal) {
            // A missing vendor asset must never imply consent.
            const notice = document.createElement('div');
            notice.setAttribute('role', 'alert');
            notice.className = 'alert alert-danger';
            notice.textContent = options.showCancelButton
                ? 'Confirmation unavailable. Reload the page and try again.'
                : options.text;
            target.prepend(notice);
            notice.scrollIntoView({block: 'nearest'});
            return Promise.resolve({isConfirmed: false});
        }
        return Swal.fire({
            target,
            heightAuto: false,
            keydownListenerCapture: true,
            reverseButtons: true,
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#204fc1',
            cancelButtonColor: '#475569',
            customClass: {popup: 'gt-swal'},
            ...options
        });
    }

    ui.confirm = async (message, opts = {}) => {
        const danger = opts.danger ?? destructive.test(message);
        const result = await open({
            titleText: opts.title || (danger ? 'Are you sure?' : 'Please confirm'),
            text: String(message),
            icon: danger ? 'warning' : 'question',
            showCancelButton: true,
            focusCancel: danger,
            confirmButtonText: opts.confirmText || (danger ? 'Yes, continue' : 'Confirm'),
            cancelButtonText: opts.cancelText || 'Cancel',
            confirmButtonColor: danger ? '#c52636' : '#204fc1',
            customClass: {popup: danger ? 'gt-swal gt-swal-danger' : 'gt-swal'}
        });
        return result.isConfirmed === true;
    };

    ui.alert = (message, icon = 'error') => open({
        icon,
        text: String(message),
        confirmButtonText: 'OK'
    });

    ui.prompt = async (label, value = '') => {
        const result = await open({
            titleText: label,
            input: 'text',
            inputValue: value,
            showCancelButton: true,
            confirmButtonText: 'Continue'
        });
        return result.isConfirmed ? result.value : null;
    };
})();
