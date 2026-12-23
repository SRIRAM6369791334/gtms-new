@once
    @push('styles')
        <link rel="stylesheet" href="/css/application-corrections.css?v=6">
    @endpush
    @push('scripts')
        <dialog id="correction-dialog" aria-labelledby="correction-title">
            <header>
                <h2 id="correction-title"></h2>
                <button type="button" class="ca-close" aria-label="Close" data-ca-close>&times;</button>
            </header>
            <div class="ca-content"></div>
            <div class="ca-message" role="status" aria-live="polite" hidden></div>
        </dialog>
        <script src="/js/application-corrections.js?v=6" defer></script>
    @endpush
@endonce
@if($access = \App\Services\ApplicationEditAccess::button($module,$record))
    <button type="button" class="ca-trigger" data-ca-url="{{ $access['url'] }}" data-until="{{ $access['until'] }}"
        data-manager="{{ (int)$access['admin'] }}" aria-haspopup="dialog">
        <i class="bi {{ $access['admin'] ? 'bi-unlock' : 'bi-pencil-square' }}" aria-hidden="true"></i>
        <span>{{ $access['label'] }}</span><small></small>
    </button>
@endif
