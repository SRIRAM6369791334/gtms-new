/**
 * GTMS large-file upload (all modules).
 *
 * A file over 20 MB in any upload (fetch, XMLHttpRequest / jQuery ajax, or a normal form submit)
 * is first sent in chunks to /api/upload/chunk with GtmsChunkUploader. The request then carries
 * "__chunked[<field>]" = upload token in place of the file, and the server middleware
 * MergeChunkedUploads hands it to the controller as a normal uploaded file.
 * So the PHP upload_max_filesize / post_max_size limits never apply. Maximum size: 50 GB.
 * Pages that already chunk their own uploads send small requests only and are not touched.
 */
(function () {
  'use strict';
  if (window.__gtmsLargeUpload) return;
  window.__gtmsLargeUpload = true;

  var THRESHOLD = 20 * 1024 * 1024;              // over this a file goes in chunks
  var MAX_SIZE = 50 * 1024 * 1024 * 1024;        // 50 GB, same as ChunkedUploadService::MAX_TOTAL_SIZE
  var CHUNK_API = '/api/upload/chunk';

  function fmt(bytes) {
    if (bytes >= 1073741824) return (bytes / 1073741824).toFixed(2) + ' GB';
    return (bytes / 1048576).toFixed(1) + ' MB';
  }

  function isOwnPost(method, url) {
    if (String(method || 'GET').toUpperCase() !== 'POST') return false;
    try {
      var u = new URL(url, location.href);
      return u.origin === location.origin && u.pathname.indexOf(CHUNK_API) !== 0;
    } catch (e) { return false; }
  }

  function moduleFor(url) {
    try {
      var seg = new URL(url, location.href).pathname.split('/').filter(Boolean)[0] || 'general';
      return seg.replace(/[^a-z0-9_-]/gi, '').toLowerCase() || 'general';
    } catch (e) { return 'general'; }
  }

  // "file" -> "__chunked[file]", "files[]" -> "__chunked[files][]", "docs[3]" -> "__chunked[docs][3]"
  function chunkedName(key) {
    var i = key.indexOf('[');
    return i === -1 ? '__chunked[' + key + ']' : '__chunked[' + key.slice(0, i) + ']' + key.slice(i);
  }

  function largeEntries(fd) {
    var out = [];
    if (!(fd instanceof FormData)) return out;
    fd.forEach(function (v, k) {
      if (v instanceof File && v.size > THRESHOLD) out.push([k, v]);
    });
    return out;
  }

  // ---- small progress box (used when the page has no progress of its own) ----
  var box;
  function showBox(text, pct) {
    if (!box) {
      box = document.createElement('div');
      box.setAttribute('role', 'status');
      box.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:2147483000;min-width:260px;max-width:360px;' +
        'background:#0f1e4d;color:#fff;border-radius:12px;padding:12px 14px;font:500 13px/1.4 system-ui,sans-serif;' +
        'box-shadow:0 10px 30px rgba(15,30,77,.35)';
      box.innerHTML = '<div class="gtms-lu-t"></div><div style="height:6px;background:rgba(255,255,255,.2);border-radius:4px;margin-top:8px;overflow:hidden">' +
        '<div class="gtms-lu-b" style="height:100%;width:0;background:#38bdf8;transition:width .2s"></div></div>';
      document.body.appendChild(box);
    }
    box.style.display = 'block';
    box.querySelector('.gtms-lu-t').textContent = text;
    box.querySelector('.gtms-lu-b').style.width = Math.max(0, Math.min(100, pct)) + '%';
  }
  function hideBox() { if (box) box.style.display = 'none'; }

  // hide the progress box when the upload is over
  function withBox(promise) {
    return promise.then(function (r) { setTimeout(hideBox, 400); return r; }, function (e) { hideBox(); throw e; });
  }

  function prepare(fd, url, onProgress) {
    var big = largeEntries(fd);
    if (!big.length) return null;
    var p = new Promise(function (resolve, reject) {
      var total = big.reduce(function (s, e) { return s + e[1].size; }, 0);
      var done = 0, tokens = new Map();
      if (typeof window.GtmsChunkUploader === 'undefined') {
        return reject(new Error('Large-file uploader is not loaded. Please reload the page (Ctrl+F5).'));
      }
      for (var i = 0; i < big.length; i++) {
        if (big[i][1].size > MAX_SIZE) {
          return reject(new Error('"' + big[i][1].name + '" is ' + fmt(big[i][1].size) + '. The maximum file size is 50 GB.'));
        }
      }
      var chain = Promise.resolve();
      big.forEach(function (entry, idx) {
        chain = chain.then(function () {
          var file = entry[1];
          var up = new window.GtmsChunkUploader({
            file: file,
            chunkSize: file.size > 1073741824 ? 25 * 1024 * 1024 : 10 * 1024 * 1024,
            targetModule: moduleFor(url),
            metadata: { field: entry[0] },
            onProgress: function (pr) {
              var n = big.length > 1 ? ' (' + (idx + 1) + '/' + big.length + ')' : '';
              var loaded = done + (pr.loaded || 0);
              showBox('Uploading ' + file.name + n + ' — ' + fmt(loaded) + ' / ' + fmt(total), loaded / total * 100);
              if (onProgress) onProgress(loaded, total);
            }
          });
          return up.start().then(function () {
            if (!up.uploadToken || up.status !== 'completed') {
              throw new Error('Upload of "' + file.name + '" did not finish. Please try again.');
            }
            done += file.size;
            tokens.set(file, up.uploadToken);
          });
        });
      });
      chain.then(function () {
        var out = new FormData();
        fd.forEach(function (v, k) {
          if (v instanceof File && tokens.has(v)) out.append(chunkedName(k), tokens.get(v));
          else out.append(k, v);
        });
        showBox('Saving…', 100);
        resolve(out);
      }, reject);
    });
    return withBox(p);
  }

  // ---- fetch ----
  var origFetch = window.fetch;
  if (origFetch) {
    window.fetch = function (input, init) {
      var url = typeof input === 'string' ? input : (input && input.url) || '';
      var method = (init && init.method) || (input && input.method) || 'GET';
      if (init && init.body instanceof FormData && isOwnPost(method, url)) {
        var p = prepare(init.body, url);
        if (p) {
          return p.then(function (fd) {
            var next = Object.assign({}, init, { body: fd });
            return origFetch.call(window, input, next);
          });
        }
      }
      return origFetch.apply(window, arguments);
    };
  }

  // ---- XMLHttpRequest (also jQuery $.ajax) ----
  var XHR = window.XMLHttpRequest && window.XMLHttpRequest.prototype;
  if (XHR) {
    var origOpen = XHR.open, origSend = XHR.send;
    XHR.open = function (method, url) {
      this.__gtmsMethod = method;
      this.__gtmsUrl = url;
      return origOpen.apply(this, arguments);
    };
    XHR.send = function (body) {
      var xhr = this;
      if (body instanceof FormData && isOwnPost(xhr.__gtmsMethod, xhr.__gtmsUrl)) {
        var p = prepare(body, xhr.__gtmsUrl, function (loaded, total) {
          // keep the page's own progress bar moving while the chunks go up
          try {
            xhr.upload.dispatchEvent(new ProgressEvent('progress', { lengthComputable: true, loaded: loaded, total: total }));
          } catch (e) {}
        });
        if (p) {
          p.then(function (fd) { origSend.call(xhr, fd); }, function (err) {
            // report as a failed request the way the page already handles errors
            var msg = (err && err.message) || 'Upload failed.';
            try {
              Object.defineProperty(xhr, 'readyState', { configurable: true, value: 4 });
              Object.defineProperty(xhr, 'status', { configurable: true, value: 422 });
              Object.defineProperty(xhr, 'responseText', { configurable: true, value: JSON.stringify({ status: 0, success: false, message: msg }) });
              Object.defineProperty(xhr, 'response', { configurable: true, value: xhr.responseType === 'json' ? { status: 0, success: false, message: msg } : JSON.stringify({ status: 0, success: false, message: msg }) });
              Object.defineProperty(xhr, 'getResponseHeader', { configurable: true, value: function (h) { return /content-type/i.test(h) ? 'application/json' : null; } });
            } catch (e) {}
            xhr.dispatchEvent(new Event('readystatechange'));
            xhr.dispatchEvent(new ProgressEvent('load'));
            xhr.dispatchEvent(new ProgressEvent('loadend'));
          });
          return;
        }
      }
      return origSend.apply(this, arguments);
    };
  }

  // ---- normal (non-ajax) form submit ----
  // Runs after the page's own submit handlers: a form they already send by ajax is left to the patches above.
  window.addEventListener('submit', function (e) {
    var form = e.target;
    if (e.defaultPrevented || !(form instanceof HTMLFormElement) || form.__gtmsChunkDone) return;
    if (!isOwnPost(form.getAttribute('method') || form.method, form.action)) return;
    var hasBig = Array.prototype.some.call(form.querySelectorAll('input[type=file]'), function (inp) {
      return !inp.disabled && inp.name && Array.prototype.some.call(inp.files || [], function (f) { return f.size > THRESHOLD; });
    });
    if (!hasBig) return;

    e.preventDefault();
    var submitter = e.submitter;
    var fd = new FormData(form);
    if (submitter && submitter.name) fd.append(submitter.name, submitter.value);
    Array.prototype.forEach.call(form.querySelectorAll('button[type=submit],input[type=submit]'), function (b) { b.disabled = true; });

    prepare(fd, form.action).then(function (out) {
      // post the same fields with tokens in place of the large files
      var clone = document.createElement('form');
      clone.method = 'POST';
      clone.action = form.action;
      clone.enctype = 'multipart/form-data';
      clone.style.display = 'none';
      clone.__gtmsChunkDone = true;
      var dt = new Map();
      out.forEach(function (v, k) {
        if (v instanceof File) {
          if (!dt.has(k)) dt.set(k, new DataTransfer());
          if (v.name || v.size) dt.get(k).items.add(v);
        } else {
          var h = document.createElement('input');
          h.type = 'hidden'; h.name = k; h.value = v;
          clone.appendChild(h);
        }
      });
      dt.forEach(function (d, k) {
        var f = document.createElement('input');
        f.type = 'file'; f.name = k; f.multiple = true; f.files = d.files;
        clone.appendChild(f);
      });
      document.body.appendChild(clone);
      HTMLFormElement.prototype.submit.call(clone);
    }, function (err) {
      Array.prototype.forEach.call(form.querySelectorAll('button[type=submit],input[type=submit]'), function (b) { b.disabled = false; });
      GTMS.alert((err && err.message) || 'Upload failed. Please try again.');
    });
  });

  window.GtmsLargeUpload = { threshold: THRESHOLD, maxSize: MAX_SIZE, prepare: prepare };
})();
