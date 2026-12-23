@php
    $cleared = $progress->removed + $progress->missing;
    $remaining = max(0, $progress->total - $cleared - $progress->failed);
    $state = $remaining ? ($progress->removed ? 'Processing' : 'Queued') : ($progress->failed ? 'Needs review' : 'Complete');
    $percent = $progress->total ? (int) floor(100 * $cleared / $progress->total) : 100;
@endphp
<div class="tr-progress {{ $progress->failed ? 'tr-failed' : ($remaining ? '' : 'tr-done') }}" @if($remaining) data-running @endif>
    <div><strong>{{ $state }}</strong>@if($progress->total)<span>{{ $percent }}%</span>@endif</div>
    <small>Permanent delete · Group {{ substr($progress->id,0,8) }}</small>
    @if($progress->total)
        <progress aria-label="Files cleared" value="{{ $cleared }}" max="{{ $progress->total }}"></progress>
        <small>{{ $progress->removed }} removed · {{ $remaining }} pending · {{ $progress->failed }} failed</small>
        @if($progress->missing)<small>{{ $progress->missing }} already missing</small>@endif
        @if($progress->failed)<strong>Check storage and shared files.</strong>@endif
    @else
        <small>No files to remove</small>
    @endif
</div>
