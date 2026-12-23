/**
 * GTMS drag & drop for every file upload (same behaviour as the EC documents).
 *
 * Drop a file on any block that holds exactly one upload (a document row, a card, a modal,
 * a form) and the file goes into that upload, then the page's own handler uploads it exactly
 * as if the file had been picked with the button.
 *
 * An "upload" is either
 *  - an <input type="file">: the files are put into it and its "change" event fires, or
 *  - a button marked data-file-drop-trigger that opens a hidden / newly created file picker:
 *    the button is clicked and the picker it opens receives the files instead of opening.
 *
 *  - The drop zone is the closest ancestor of the drop point that contains one upload
 *    (never past .content-body or a modal). Two uploads in the same block = no drop there.
 *  - More than one file on an upload without "multiple": nothing is uploaded, a SweetAlert says why.
 *  - A file the input's "accept" list does not allow: nothing is uploaded, a SweetAlert says why.
 *  - Pages that already handle drop themselves (they call preventDefault) are left alone,
 *    except that the "one file only" rule is applied to them too.
 *  - Opt out with data-no-file-drop on any element.
 */
(function () {
    'use strict';
    if (window.__gtmsFileDrop) return;
    window.__gtmsFileDrop = true;

    var HOVER = 'gtms-file-dragover';
    var TRIGGER = '[data-file-drop-trigger]';
    var css = document.createElement('style');
    css.textContent =
        '.' + HOVER + '{outline:2px dashed #2563eb !important;outline-offset:-2px;background-color:#eff6ff !important;box-shadow:0 0 0 3px rgba(37,99,235,.12) !important;}' +
        'tr.' + HOVER + ' > td{background-color:#eff6ff !important;}' +
        '.gtms-drop-hint{color:#64748b;font-size:10.5px;font-weight:400;font-style:normal;white-space:nowrap;}';
    document.head.appendChild(css);

    // The "drag & drop a file here" hint shown next to "Not uploaded" (same as the EC documents)
    window.GTMS_DROP_HINT = window.GTMS_DROP_HINT || '<span class="gtms-drop-hint">&middot; <i class="fa fa-hand-pointer"></i> drag &amp; drop a file here</span>';

    function hasFiles(e) {
        var dt = e.dataTransfer;
        return !!dt && Array.prototype.indexOf.call(dt.types || [], 'Files') !== -1;
    }

    function usable(el) {
        if (el.disabled || el.closest('[data-no-file-drop]') || el.closest('fieldset[disabled]')) return false;
        // SweetAlert keeps a hidden file input in every popup; only count it when the popup asks for a file
        if (el.classList.contains('swal2-file') && getComputedStyle(el).display === 'none') return false;
        return true;
    }

    /** Uploads inside el: file inputs and drop-trigger buttons (a trigger's own input is not counted twice). */
    function uploadsIn(el) {
        var inputs = Array.prototype.filter.call(el.querySelectorAll('input[type="file"]'), usable);
        var triggers = Array.prototype.filter.call(el.querySelectorAll(TRIGGER), function (t) {
            return usable(t) && !t.querySelector('input[type="file"]');
        });
        if (el.matches && el.matches(TRIGGER) && usable(el)) triggers.push(el);
        return inputs.map(function (i) { return { input: i }; })
            .concat(triggers.map(function (t) { return { trigger: t }; }));
    }

    /** { zone, input | trigger } for the drop point, or null. */
    function findZone(target) {
        var el = target && target.nodeType === 1 ? target : (target && target.parentElement);
        if (!el || el.closest('[data-no-file-drop]')) return null;
        for (; el && el !== document.body && el !== document.documentElement; el = el.parentElement) {
            if (el.matches('.content-body')) return null;
            var ups = uploadsIn(el);
            if (ups.length === 1) { ups[0].zone = el; return ups[0]; }
            if (ups.length > 1) return null; // two uploads here: the drop point is ambiguous
            if (el.matches('.modal')) return null;
        }
        return null;
    }

    function alertBox(title, text) {
        if (window.Swal) {
            Swal.fire({ icon: 'warning', title: title, text: text, confirmButtonText: 'OK', confirmButtonColor: '#0F1E4D' });
        } else {
            GTMS.alert(title + ': ' + text);
        }
    }

    function accepts(input, file) {
        var accept = (input.getAttribute('accept') || '').trim();
        if (!accept) return true;
        var name = (file.name || '').toLowerCase();
        var type = (file.type || '').toLowerCase();
        return accept.split(',').some(function (tok) {
            tok = tok.trim().toLowerCase();
            if (!tok) return false;
            if (tok.charAt(0) === '.') return name.slice(-tok.length) === tok;
            if (tok.slice(-2) === '/*') return type.indexOf(tok.slice(0, -1)) === 0;
            return type === tok;
        });
    }

    function tooMany(n) {
        alertBox('Only one file allowed',
            'You dropped ' + n + ' files. Each document takes one file, so nothing was uploaded. Drop one file at a time.');
    }

    /** Put the files into the input and fire its events; false when refused (an alert was shown). */
    function fillInput(input, files) {
        if (files.length > 1 && !input.multiple) { tooMany(files.length); return false; }
        var bad = Array.prototype.filter.call(files, function (f) { return !accepts(input, f); });
        if (bad.length) {
            alertBox('File type not allowed',
                bad.map(function (f) { return f.name; }).join(', ') + ' cannot be uploaded here. Allowed: ' + input.getAttribute('accept'));
            return false;
        }
        try {
            var dt = new DataTransfer();
            Array.prototype.forEach.call(files, function (f) { dt.items.add(f); });
            input.files = dt.files;
        } catch (err) {
            alertBox('Upload not supported', 'This browser cannot drop files here. Use the upload button instead.');
            return false;
        }
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        return true;
    }

    // A trigger button opens its picker with input.click(): while a drop is being delivered,
    // that click hands the dropped files to the picker instead of opening the file dialog.
    var pendingFiles = null;
    var nativeClick = HTMLInputElement.prototype.click;
    HTMLInputElement.prototype.click = function () {
        if (pendingFiles && this.type === 'file') {
            var files = pendingFiles;
            pendingFiles = null;
            fillInput(this, files);
            return;
        }
        return nativeClick.apply(this, arguments);
    };

    function deliverToTrigger(trigger, files) {
        pendingFiles = files;
        try { trigger.click(); } finally {
            if (pendingFiles) { // the button opened no picker right away
                pendingFiles = null;
            }
        }
    }

    var current = null;
    function setHover(zone) {
        if (current && current !== zone) current.classList.remove(HOVER);
        current = zone || null;
        if (current) current.classList.add(HOVER);
    }

    // Capture phase: the "one file only" rule, before any page handler sees the drop
    window.addEventListener('drop', function (e) {
        if (!hasFiles(e)) return;
        var files = e.dataTransfer.files;
        var hit = findZone(e.target);
        if (!hit || !hit.input || !files || files.length < 2 || hit.input.multiple) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        setHover(null);
        tooMany(files.length);
    }, true);

    ['dragenter', 'dragover'].forEach(function (type) {
        window.addEventListener(type, function (e) {
            if (!hasFiles(e)) return;
            if (e.defaultPrevented) { setHover(null); return; } // the page shows its own drop zone
            e.preventDefault(); // never let the browser open the file instead
            var hit = findZone(e.target);
            setHover(hit ? hit.zone : null);
            e.dataTransfer.dropEffect = hit ? 'copy' : 'none';
        });
    });

    window.addEventListener('dragleave', function (e) {
        if (current && (!e.relatedTarget || !current.contains(e.relatedTarget))) setHover(null);
    });
    window.addEventListener('dragend', function () { setHover(null); });

    window.addEventListener('drop', function (e) {
        setHover(null);
        if (!hasFiles(e) || e.defaultPrevented) return; // handled by the page itself
        e.preventDefault();
        var hit = findZone(e.target);
        var files = e.dataTransfer.files;
        if (!hit || !files || !files.length) return;
        if (hit.input) fillInput(hit.input, files);
        else deliverToTrigger(hit.trigger, files);
    });
})();
