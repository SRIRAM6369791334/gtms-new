@extends('layouts.app')
@section('title','Recycle Bin')
@push('styles')
<link rel="stylesheet" href="/css/application-trash.css?v=1">
@endpush
@section('main_content')
@php
    $filtered = request()->anyFilled(['q', 'module', 'status', 'date']);
    $reset = route('trash.index', $history ? ['history' => 1] : []);
@endphp
<div class="content-body default-height">
<div class="container-fluid tr-page">
    <header class="tr-header">
        <span class="tr-symbol"><i class="tr-icon" style="--ico:url(/icons/feather/archive.svg)"></i></span>
        <div>
            <h1>Recycle Bin</h1>
            <p>Restore linked applications and track permanent deletions.</p>
        </div>
    </header>
    @if(session('trash_message'))<div class="tr-note tr-good" role="status">{{ session('trash_message') }}</div>@endif
    @if($pending || $review)
        <div class="tr-note tr-caution">
            @if($pending){{ $pending }} {{ Str::plural('file', $pending) }} awaiting background removal. @endif
            @if($review)Automatic removal stopped for {{ $review }} {{ Str::plural('file', $review) }}. Manual review required. @endif
            @unless($history)<a href="{{ route('trash.index',['history'=>1]) }}">View history</a>@endunless
        </div>
    @endif
    <section class="tr-panel">
        <nav class="tr-tabs" aria-label="Application records">
            <a href="{{ request()->fullUrlWithQuery(['history'=>0,'page'=>1]) }}" @unless($history) aria-current="page" @endunless>
                <i class="tr-icon" style="--ico:url(/icons/feather/trash-2.svg)"></i>Trash <span>{{ $trashCount }}</span>
            </a>
            <a href="{{ request()->fullUrlWithQuery(['history'=>1,'page'=>1]) }}" @if($history) aria-current="page" @endif>
                <i class="tr-icon" style="--ico:url(/icons/feather/clock.svg)"></i>History
            </a>
        </nav>
        <form class="tr-filter" method="get" action="{{ route('trash.index') }}">
            <input type="hidden" name="history" value="{{ (int)$history }}">
            <label>Application number
                <span class="tr-search"><i class="tr-icon" style="--ico:url(/icons/feather/search.svg)"></i>
                    <input class="tr-field" type="search" name="q" maxlength="100" placeholder="Search by number" value="{{ request('q') }}">
                </span>
            </label>
            <label>Module
                <select class="tr-field" name="module"><option value="">All modules</option>
                    @foreach($types as $k=>$t)<option value="{{ $k }}" @selected(request('module')===$k)>{{ $t[1] }}</option>@endforeach
                </select>
            </label>
            <label>Original status
                <select class="tr-field" name="status"><option value="">All statuses</option>
                    @foreach($statuses as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ Str::headline($status) }}</option>@endforeach
                </select>
            </label>
            <label>{{ $history ? 'Action date' : 'Deleted on' }}
                <input class="tr-field" type="date" name="date" value="{{ request('date') }}">
            </label>
            <div class="tr-actions">
                <button class="tr-btn tr-primary"><i class="tr-icon" style="--ico:url(/icons/feather/filter.svg)"></i>Filter</button>
                @if($filtered)<a class="tr-btn" href="{{ $reset }}">Reset</a>@endif
            </div>
        </form>
        @if($events->count())
        <table class="tr-list">
            <thead><tr><th>Application</th><th>Original status</th><th>{{ $history ? 'Action date' : 'Deleted on' }}</th><th>Reason</th><th>{{ $history ? 'Activity' : 'Actions' }}</th></tr></thead>
            <tbody>
            @foreach($events as $event)
                @php
                    $date = \Illuminate\Support\Carbon::parse($event->created_at);
                    $replacement = $replacements[$event->batch] ?? null;
                @endphp
                <tr>
                    <td>
                        <strong>{{ $event->reference }}</strong>
                        <small>{{ $types[$event->module][1] }}
                            @if(!$history && ($sizes[$event->batch] ?? 0) > 1) · Group of {{ $sizes[$event->batch] }} @endif
                        </small>
                    </td>
                    <td><span class="tr-badge">{{ Str::headline($event->status ?: 'Unspecified') }}</span></td>
                    <td>{{ $date->format('d M Y') }}<small>{{ $date->format('g:i A') }} · User #{{ $event->actor_id }}</small></td>
                    <td class="tr-reason">{{ $event->reason }}</td>
                    <td>
                    @if($history)
                        @if($event->purge_id && $purges->has($event->purge_id))
                            <div data-purge="{{ $event->purge_id }}">@include('pages.trash.progress', ['progress'=>$purges[$event->purge_id]])</div>
                        @else
                            <strong>{{ $event->action === 'restore' ? 'Restored' : 'Moved to Trash' }}</strong>
                            <small>Group {{ substr($event->batch,0,8) }}</small>
                        @endif
                    @else
                        @if($replacement)<div class="tr-replaced">Restore blocked · {{ $replacement }} is active</div>@endif
                        <div class="tr-actions">
                            @unless($replacement)
                                <a class="tr-btn tr-return" href="{{ route('trash.preview',[$event->module,$event->record_id,'restore']) }}">
                                    <i class="tr-icon" style="--ico:url(/icons/feather/rotate-ccw.svg)"></i>Restore group
                                </a>
                            @endunless
                            <a class="tr-btn tr-delete" href="{{ route('trash.preview',[$event->module,$event->record_id,'purge']) }}">
                                <i class="tr-icon" style="--ico:url(/icons/feather/trash-2.svg)"></i>Permanent delete
                            </a>
                        </div>
                    @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <footer class="tr-footer">
            <span>Showing {{ $events->firstItem() }}–{{ $events->lastItem() }} of {{ $events->total() }}</span>
            @if($events->hasPages()){{ $events->links() }}@endif
        </footer>
        @else
        <div class="tr-empty">
            <svg width="168" height="122" viewBox="0 0 168 122" fill="none" aria-hidden="true">
                <circle cx="84" cy="60" r="54" fill="#eaf2ff"/>
                <path d="M21 46h8m-4-4v8m113-19h10m-5-5v10M37 24h6m-3-3v6" stroke="#90b6fc" stroke-width="2.4" stroke-linecap="round"/>
                <ellipse cx="84" cy="105" rx="60" ry="6" fill="#c4d8fd" opacity=".5"/>
                <path d="M34 75l17-32h65l17 32v21H34z" fill="#94b9fd" stroke="#5989df" stroke-width="2" stroke-linejoin="round"/>
                <rect x="46" y="29" width="54" height="63" rx="5" transform="rotate(-10 46 29)" fill="white" stroke="#9abdf7" stroke-width="2"/>
                <g transform="rotate(8 86 52)">
                    <rect x="60" y="17" width="54" height="70" rx="5" fill="#fff" stroke="#6394e9" stroke-width="2"/>
                    <path d="M71 32h18" stroke="#5487ed" stroke-width="5" stroke-linecap="round"/>
                    <path d="M71 44h32M71 52h32M71 60h20" stroke="#c1d8ff" stroke-width="3" stroke-linecap="round"/>
                </g>
                <path d="M34 73h30l6 10h28l6-10h29v23q0 6-6 6H40q-6 0-6-6z" fill="#538bf3" stroke="#366bce" stroke-width="2" stroke-linejoin="round"/>
                <circle cx="127" cy="89" r="17" fill="#0f9c83" stroke="white" stroke-width="4"/>
                <path d="m120 89 5 5 9-10" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <h2>{{ $filtered ? 'No matching applications' : ($history ? 'No activity yet' : 'Trash is empty') }}</h2>
            <p>No applications found. {{ $filtered ? 'Try another number or clear the filters.' : ($history ? 'Deletes and restores will appear here.' : 'Recycle Bin will appear here.') }}</p>
            <a class="tr-btn" href="{{ $filtered ? $reset : route('trash.index', ['history'=>(int)!$history]) }}">
                {{ $filtered ? 'Clear filters' : ($history ? 'Back to Trash' : 'View history') }}
            </a>
        </div>
        @endif
    </section>
@if($history && $purges->whereNotNull('next_run_at')->isNotEmpty())
<p class="small text-muted">Progress refreshes every 10 seconds while this page is visible.</p>
<script>
const refreshPurges = setInterval(async () => {
    if (document.hidden) return;
    const groups = [...document.querySelectorAll('[data-purge]')].filter(group => group.querySelector('[data-running]'));
    if (!groups.length) return clearInterval(refreshPurges);
    const url = new URL(@json(route('trash.progress')));
    for (const id of new Set(groups.map(group => group.dataset.purge))) {
        url.searchParams.append('ids[]', id);
    }
    try {
        const response = await fetch(url, {headers:{Accept:'application/json'}});
        if (!response.ok) return;
        const results = await response.json();
        for (const group of groups) {
            const html = results[group.dataset.purge];
            if (html) group.innerHTML = html;
        }
        if (!document.querySelector('[data-purge] [data-running]')) {
            clearInterval(refreshPurges);
            location.reload();
        }
    } catch {
        // Leave the last confirmed counts in place until the next refresh.
    }
}, 10000);
</script>
@endif
</div>
</div>
@endsection
