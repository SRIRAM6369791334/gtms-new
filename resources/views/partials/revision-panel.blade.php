{{--
  Open-revision banner for Mining / EC (PPT revision loop).
  Params:
    $rpRecord   MiningApplication | EnvironmentProject with revision_ppt_id set
    $rpModule   'mining' | 'environment'
    $rpButtons  bool  show the move buttons (false = info only, e.g. inside the edit wizard)
    $rpHint     optional extra line
--}}
@php
  $rpPpt = $rpRecord->revisionPpt;
  $rpButtons = $rpButtons ?? true;
  $rpEnv = $rpPpt?->environmentProject;
  $rpOpts = [['value' => 'ppt', 'label' => 'Move to PPT', 'desc' => 'Send the corrected application back to PPT ' . ($rpPpt?->application_no ?? '') . '. It continues from where it stopped.', 'icon' => 'bi-easel']];
  if ($rpModule === 'mining' && $rpEnv) {
    $rpOpts[] = ['value' => 'environment', 'label' => 'Move to EC', 'desc' => 'EC ' . $rpEnv->project_code . ' (' . ($rpEnv->category ?? 'EC') . ') also needs this change. Reopen it, then it moves to PPT.', 'icon' => 'bi-tree'];
  }
  $rpUrl = $rpModule === 'mining' ? route('mining.application.revisionMove', $rpRecord->id) : route('eviron.revisionMove', $rpRecord->id);
@endphp
@if($rpPpt)
  <div class="alert alert-warning border-warning-subtle d-flex flex-wrap gap-3 align-items-start mb-3" role="status" id="revisionPanel">
    <i class="bi bi-arrow-repeat fs-4 text-warning-emphasis"></i>
    <div class="flex-grow-1" style="min-width:220px;">
      <div class="fw-semibold">Revision requested by PPT {{ $rpPpt->application_no }}{{ $rpPpt->revision_count ? ' (revision #' . $rpPpt->revision_count . ')' : '' }}</div>
      <div class="small mt-1"><span class="text-muted">Reason:</span> {{ $rpRecord->revision_reason }}</div>
      <div class="small text-muted">Opened {{ optional($rpRecord->revision_opened_at)->format('d M Y, h:i A') }}</div>
      @if(!empty($rpHint))<div class="small mt-1">{{ $rpHint }}</div>@endif
    </div>
    @if($rpButtons)
      <div class="d-flex flex-wrap gap-2 align-self-center">
        @if(!empty($rpEditUrl))
          <a href="{{ $rpEditUrl }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil-square me-1"></i>Edit details</a>
        @elseif(!empty($rpEditModal))
          <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#{{ $rpEditModal }}"><i class="bi bi-pencil-square me-1"></i>Edit details</button>
        @endif
        <button type="button" class="btn btn-sm btn-primary" style="background:#0F1E4D;border-color:#0F1E4D;" onclick="GtmsRevisionMove.open('revisionMoveModal')">
          <i class="bi bi-send me-1"></i>{{ count($rpOpts) > 1 ? 'Move to PPT / EC' : 'Move to PPT' }}
        </button>
      </div>
    @endif
  </div>
  @if($rpButtons)
    @include('partials.revision-move-modal', [
      'rmId' => 'revisionMoveModal',
      'rmUrl' => $rpUrl,
      'rmTitle' => 'Revision done — where next?',
      'rmIntro' => 'Requested by PPT ' . $rpPpt->application_no . ': ' . \Illuminate\Support\Str::limit((string) $rpRecord->revision_reason, 90),
      'rmOptions' => $rpOpts,
    ])
  @endif
@endif
