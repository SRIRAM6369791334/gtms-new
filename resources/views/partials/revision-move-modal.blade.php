{{--
  Revision move popup (PPT revision loop).
  Params:
    $rmId       unique id for the modal
    $rmUrl      POST endpoint (PptRevisionController)
    $rmTitle    heading
    $rmIntro    one line under the heading
    $rmOptions  [ ['value' => 'mining', 'label' => 'Move to Mining', 'desc' => '...', 'icon' => 'bi-hammer'], ... ]
    $rmContinue optional label for a "continue here" option that only closes the popup
    $rmHidden   optional [name => value] extra hidden fields
  Open from JS:  GtmsRevisionMove.open('<id>', { context: 'SEAC Agenda uploaded' })
--}}
@php
  $rmContinue = $rmContinue ?? null;
  $rmHidden = $rmHidden ?? [];
  $rmFirst = $rmContinue ? 'continue' : ($rmOptions[0]['value'] ?? '');
@endphp
<div class="modal fade gtms-rm" id="{{ $rmId }}" tabindex="-1" aria-labelledby="{{ $rmId }}_title" aria-hidden="true" data-url="{{ $rmUrl }}">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content gtms-rm-form" novalidate>
      @foreach($rmHidden as $hn => $hv)<input type="hidden" name="{{ $hn }}" value="{{ $hv }}">@endforeach
      <div class="modal-header">
        <div>
          <h5 class="modal-title mb-0" id="{{ $rmId }}_title">{{ $rmTitle }}</h5>
          <div class="small text-muted gtms-rm-context">{{ $rmIntro }}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <fieldset>
          <legend class="visually-hidden">Next step</legend>
          <div class="d-grid gap-2">
            @if($rmContinue)
              <label class="gtms-rm-opt">
                <input type="radio" name="target" value="continue" class="form-check-input" @checked($rmFirst === 'continue')>
                <span class="gtms-rm-ico"><i class="bi bi-arrow-right-circle"></i></span>
                <span><span class="d-block fw-semibold">{{ $rmContinue }}</span><span class="d-block small text-muted">No changes needed. Stay in this application and continue.</span></span>
              </label>
            @endif
            @foreach($rmOptions as $o)
              <label class="gtms-rm-opt">
                <input type="radio" name="target" value="{{ $o['value'] }}" class="form-check-input" @checked($rmFirst === $o['value'])>
                <span class="gtms-rm-ico"><i class="bi {{ $o['icon'] }}"></i></span>
                <span><span class="d-block fw-semibold">{{ $o['label'] }}</span><span class="d-block small text-muted">{{ $o['desc'] }}</span></span>
              </label>
            @endforeach
          </div>
          <div class="invalid-feedback d-block gtms-rm-err-target" role="alert"></div>
        </fieldset>
        <div class="gtms-rm-reason mt-3 {{ $rmFirst === 'continue' ? 'd-none' : '' }}">
          <label class="form-label fw-semibold small mb-1" for="{{ $rmId }}_reason">Reason <span class="text-danger">*</span></label>
          <textarea class="form-control" id="{{ $rmId }}_reason" name="reason" rows="3" maxlength="2000" placeholder="e.g. SEAC asked to correct the production quantity in the mining plan"></textarea>
          <div class="invalid-feedback gtms-rm-err-reason"></div>
          <div class="form-text">Shown in the project timeline.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary gtms-rm-submit" style="background:#0F1E4D;border-color:#0F1E4D;">
          <span class="gtms-rm-submit-label">{{ $rmFirst === 'continue' ? 'Continue' : 'Move' }}</span>
        </button>
      </div>
    </form>
  </div>
</div>

@once
<style>
  .gtms-rm-opt { display:flex; align-items:flex-start; gap:10px; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; cursor:pointer; background:#fff; }
  .gtms-rm-opt:has(input:checked) { border-color:#0F1E4D; background:#f1f5ff; box-shadow:0 0 0 1px #0F1E4D inset; }
  .gtms-rm-opt .form-check-input { margin-top:.35rem; flex:0 0 auto; }
  .gtms-rm-ico { width:30px; height:30px; flex:0 0 30px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; background:#eef2ff; color:#3730a3; }
  body[data-theme-version="dark"] .gtms-rm-opt { background:#202020; border-color:#363636; }
  body[data-theme-version="dark"] .gtms-rm-opt:has(input:checked) { background:#1b2236; border-color:#3987e5; box-shadow:0 0 0 1px #3987e5 inset; }
  body[data-theme-version="dark"] .gtms-rm-ico { background:#262b3d; color:#a5b4fc; }
</style>
<script>
window.GtmsRevisionMove = (function () {
  function setErr(form, key, msg) {
    const el = form.querySelector('.gtms-rm-err-' + key); if (el) el.textContent = msg || '';
    if (key === 'reason') form.querySelector('[name="reason"]').classList.toggle('is-invalid', !!msg);
  }
  function bind(modal) {
    if (modal.dataset.bound) return; modal.dataset.bound = '1';
    const form = modal.querySelector('.gtms-rm-form'), reasonBox = modal.querySelector('.gtms-rm-reason');
    const label = modal.querySelector('.gtms-rm-submit-label'), btn = modal.querySelector('.gtms-rm-submit');
    const sync = () => {
      const v = (form.querySelector('[name="target"]:checked') || {}).value;
      reasonBox.classList.toggle('d-none', v === 'continue');
      label.textContent = v === 'continue' ? 'Continue' : 'Move';
    };
    form.addEventListener('change', (e) => { if (e.target.name === 'target') { setErr(form, 'target', ''); sync(); } });
    form.addEventListener('submit', async (e) => {
      e.preventDefault(); setErr(form, 'target', ''); setErr(form, 'reason', '');
      const choice = form.querySelector('[name="target"]:checked');
      if (!choice) { setErr(form, 'target', 'Choose what to do next.'); return; }
      if (choice.value === 'continue') { bootstrap.Modal.getOrCreateInstance(modal).hide(); return; }
      const reason = form.querySelector('[name="reason"]').value.trim();
      if (reason.length < 5) { setErr(form, 'reason', reason ? 'Describe the reason (at least 5 characters).' : 'Enter the reason for this move.'); form.querySelector('[name="reason"]').focus(); return; }
      btn.disabled = true; label.textContent = 'Moving…';
      try {
        const fd = new FormData(form);
        const r = await fetch(modal.dataset.url, { method: 'POST', body: fd, headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || !j.status) {
          const errs = j.errors || {};
          if (errs.reason) setErr(form, 'reason', errs.reason[0]);
          if (errs.target || (!errs.reason)) setErr(form, 'target', (errs.target && errs.target[0]) || j.message || 'Could not move the application.');
          btn.disabled = false; sync(); return;
        }
        bootstrap.Modal.getOrCreateInstance(modal).hide();
        // Ask: go to the next department now, or stay on this page
        if (window.Swal) {
          const res = await Swal.fire({
            icon: 'success',
            title: 'Moved' + (j.target ? ' to ' + j.target : ''),
            text: j.message,
            showCancelButton: true,
            confirmButtonText: 'Go to ' + (j.target || 'next page'),
            cancelButtonText: 'Stay here',
            reverseButtons: true,
            confirmButtonColor: '#0F1E4D',
          });
          if (res.isConfirmed) { window.location.href = j.redirect; } else { window.location.reload(); }
        } else if (window.confirm(j.message + '\n\nGo to ' + (j.target || 'the next page') + ' now?')) {
          window.location.href = j.redirect;
        } else {
          window.location.reload();
        }
      } catch (err) { setErr(form, 'target', 'Network error. Please try again.'); btn.disabled = false; sync(); }
    });
    sync();
  }
  return {
    open(id, opts) {
      const modal = document.getElementById(id); if (!modal) return;
      bind(modal);
      if (opts && opts.context) modal.querySelector('.gtms-rm-context').textContent = opts.context;
      bootstrap.Modal.getOrCreateInstance(modal).show();
    },
  };
})();
</script>
@endonce
