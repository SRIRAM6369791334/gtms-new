@php
  $totalSteps = $total ?? count($labels);
  $iconClass = $checkIcon ?? 'bi bi-check-lg';
@endphp
<div class="step-progress {{ $stepperClass ?? '' }}">
  @foreach($labels as $i => $label)
    @php
      $n = $i + 1;
      $isDone = $n < $step;
      $isActive = $n === $step;
      $directUrl = $stepUrls[$n] ?? null;
      $canSubmitForward = $n > $step && (!empty($formId) || !empty($forwardTriggerId));
    @endphp
    @if($isActive)
      <div class="sp-step active" aria-current="step">
        <div class="circ">{{ $n }}</div>
        <div class="sp-label">{{ $label }}</div>
      </div>
    @elseif($directUrl && ($isDone || (empty($formId) && empty($forwardTriggerId))))
      <a href="{{ $directUrl }}" class="sp-step {{ $isDone ? 'done' : '' }} sp-step-clickable text-decoration-none" aria-label="Go to step {{ $n }}: {{ $label }}">
        <div class="circ">@if($isDone)<i class="{{ $iconClass }}"></i>@else{{ $n }}@endif</div>
        <div class="sp-label">{{ $label }}</div>
      </a>
    @elseif($canSubmitForward)
      <button type="button"
              class="sp-step sp-step-btn sp-step-clickable"
              data-wizard-form="{{ $formId ?? '' }}"
              data-wizard-exit="{{ $exitInputId ?? '' }}"
              data-wizard-forward-trigger="{{ $forwardTriggerId ?? '' }}"
              data-target-step="{{ $n }}"
              data-target-url="{{ $directUrl ?? '' }}"
              aria-label="Validate and go to step {{ $n }}: {{ $label }}">
        <div class="circ">{{ $n }}</div>
        <div class="sp-label">{{ $label }}</div>
      </button>
    @else
      <div class="sp-step {{ $isDone ? 'done' : '' }}">
        <div class="circ">@if($isDone)<i class="{{ $iconClass }}"></i>@else{{ $n }}@endif</div>
        <div class="sp-label">{{ $label }}</div>
      </div>
    @endif
  @endforeach
</div>

@once
<script>
document.addEventListener('click', function (e) {
  const submitBtn = e.target.closest('form button[type="submit"], form input[type="submit"]');
  if (submitBtn && submitBtn.form && e.isTrusted) {
    const t = submitBtn.form.querySelector('input[name="target_step"]');
    if (t) t.value = '';
  }

  // Clear stale target_step when user directly clicks a Save/Continue button (button[type="button"])
  const directBtn = e.target.closest('#btn_save_step1, #btn_save_step2, #btn_save_step3, #btn_save_later_step1, #btn_save_later_step2, #btn_save_later_step3');
  if (directBtn && e.isTrusted) {
    const f = directBtn.closest('form');
    const t = f && f.querySelector('input[name="target_step"]');
    if (t) t.value = '';
  }

  const stepBtn = e.target.closest('.sp-step-btn[data-target-step]');
  if (!stepBtn) return;

  const targetStep = stepBtn.getAttribute('data-target-step');
  const formId = stepBtn.getAttribute('data-wizard-form');
  const exitId = stepBtn.getAttribute('data-wizard-exit');
  const forwardTriggerId = stepBtn.getAttribute('data-wizard-forward-trigger');
  const targetUrl = stepBtn.getAttribute('data-target-url');

  if (formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    if (exitId) {
      const exitInput = document.getElementById(exitId);
      if (exitInput) exitInput.value = '0';
    }

    let targetInput = form.querySelector('input[name="target_step"]');
    if (!targetInput) {
      targetInput = document.createElement('input');
      targetInput.type = 'hidden';
      targetInput.name = 'target_step';
      form.appendChild(targetInput);
    }
    targetInput.value = targetStep;

    if (forwardTriggerId) {
      const triggerEl = document.getElementById(forwardTriggerId);
      if (triggerEl) {
        triggerEl.click();
        return;
      }
    }

    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
    }
    return;
  }

  if (forwardTriggerId) {
    const triggerEl = document.getElementById(forwardTriggerId);
    if (triggerEl) {
      if (targetUrl) triggerEl.dataset.overrideHref = targetUrl;
      triggerEl.click();
    }
  }
});
</script>
@endonce
