{{--
  Documents uploaded in the EARLIER stages (Lease -> Mining -> EC -> PPT -> EC Certificate -> DGPS -> Drone).
  View and download only. Nothing here can be uploaded, changed or deleted.

  Usage: @include('partials.previous_stage_documents', ['record' => $model])
         optional 'open' => true to show it expanded
--}}
@php
  $psSections = \App\Support\PreviousStageDocuments::for($record);
  $psTotal = collect($psSections)->sum(fn ($s) => $s['documents']->count());
  $psId = 'prevDocs' . class_basename($record) . $record->getKey();
  $psOpen = (bool) ($open ?? false);
  $psPreview = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'bmp', 'txt', 'mp4', 'webm'];
  $psSize = function ($b) {
      if (!$b) return '—';
      if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
      if ($b >= 1024) return round($b / 1024) . ' KB';
      return $b . ' B';
  };
  // A first-stage record (Lease) has nothing before it
  $psFirst = $record instanceof \App\Models\LeaseApplication;
@endphp

@if(!$psFirst)
<div class="gt-prev mb-3" id="{{ $psId }}">
  <button type="button" class="gt-prev-head" data-bs-toggle="collapse" data-bs-target="#{{ $psId }}_body"
          aria-expanded="{{ $psOpen ? 'true' : 'false' }}" aria-controls="{{ $psId }}_body">
    <span class="gt-prev-icon" aria-hidden="true"><i class="bi bi-folder2-open"></i></span>
    <span class="gt-prev-title">
      Previous Stage Documents
      <span class="gt-prev-sub">
        @if(!empty($psSections))
          {{ collect($psSections)->pluck('label')->unique()->implode(' · ') }} &bull; {{ $psTotal }} {{ $psTotal === 1 ? 'file' : 'files' }}
        @else
          No earlier stage is linked to this application
        @endif
      </span>
    </span>
    <span class="gt-prev-lock"><i class="bi bi-lock-fill me-1"></i>View &amp; download only</span>
    <i class="bi bi-chevron-down gt-prev-chev" aria-hidden="true"></i>
  </button>

  <div class="collapse {{ $psOpen ? 'show' : '' }}" id="{{ $psId }}_body">
    <div class="gt-prev-body">
      @forelse($psSections as $sec)
        <div class="gt-prev-sec">
          <div class="gt-prev-sec-head">
            <span class="gt-prev-stage">{{ $sec['label'] }}</span>
            @if($sec['url'])
              <a href="{{ $sec['url'] }}" target="_blank" rel="noopener" class="gt-prev-ref">{{ $sec['ref'] }} <i class="bi bi-box-arrow-up-right"></i></a>
            @else
              <span class="gt-prev-ref">{{ $sec['ref'] }}</span>
            @endif
            <span class="gt-prev-count">{{ $sec['documents']->count() }} {{ $sec['documents']->count() === 1 ? 'file' : 'files' }}</span>
          </div>

          @if($sec['documents']->isEmpty())
            <div class="gt-prev-empty">No documents were uploaded in this stage.</div>
          @else
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0 gt-prev-table">
                <thead>
                  <tr>
                    <th class="text-center" style="width:40px;">#</th>
                    <th>Document</th>
                    <th class="d-none d-md-table-cell">File</th>
                    <th class="d-none d-lg-table-cell">Size</th>
                    <th class="d-none d-lg-table-cell">Uploaded</th>
                    <th class="text-end" style="width:170px;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($sec['documents'] as $i => $doc)
                    <tr>
                      <td class="text-center text-muted fw-semibold">{{ $i + 1 }}</td>
                      <td>
                        <div class="fw-semibold gt-prev-name">{{ $doc->name }}</div>
                        @if($doc->folder)<div class="gt-prev-folder"><i class="bi bi-folder2 me-1"></i>{{ $doc->folder }}</div>@endif
                      </td>
                      <td class="d-none d-md-table-cell"><span class="gt-prev-file" title="{{ $doc->file_name }}">{{ $doc->file_name }}</span></td>
                      <td class="d-none d-lg-table-cell text-nowrap">{{ $psSize($doc->size) }}</td>
                      <td class="d-none d-lg-table-cell text-nowrap">{{ $doc->uploaded_at ? \Carbon\Carbon::parse($doc->uploaded_at)->format('d M Y') : '—' }}</td>
                      <td class="text-end text-nowrap">
                        @if($doc->exists)
                          @if(in_array($doc->ext, $psPreview, true))
                            <a href="{{ $doc->url }}" target="_blank" rel="noopener" class="btn btn-sm gt-prev-btn" title="View {{ $doc->name }}"><i class="bi bi-eye me-1"></i>View</a>
                          @endif
                          <a href="{{ $doc->url }}" download="{{ $doc->file_name }}" class="btn btn-sm gt-prev-btn ms-1" title="Download {{ $doc->name }}"><i class="bi bi-download me-1"></i>Download</a>
                        @else
                          <span class="badge bg-danger-subtle text-danger border border-danger-subtle"><i class="bi bi-exclamation-triangle me-1"></i>File missing</span>
                        @endif
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          @endif
        </div>
      @empty
        <div class="gt-prev-empty">This application was started on its own, so it has no earlier stage to show. Documents appear here when it is moved forward from the previous module.</div>
      @endforelse
    </div>
  </div>
</div>

@once
<style>
  .gt-prev { border: 1.5px solid #e2e8f0; border-radius: 12px; background: #fff; overflow: hidden; }
  .gt-prev-head { width: 100%; display: flex; align-items: center; gap: 12px; padding: 10px 14px; background: #f8fafc; border: 0; text-align: left; cursor: pointer; }
  .gt-prev-head:hover { background: #f1f5f9; }
  .gt-prev-icon { width: 34px; height: 34px; border-radius: 9px; background: #e0e7ff; color: #1e40af; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
  .gt-prev-title { flex: 1; min-width: 0; font-weight: 700; font-size: .9rem; color: #0F1E4D; line-height: 1.25; }
  .gt-prev-sub { display: block; font-weight: 500; font-size: .74rem; color: #64748b; }
  .gt-prev-lock { font-size: .7rem; font-weight: 600; color: #475569; background: #e2e8f0; border-radius: 20px; padding: 3px 9px; white-space: nowrap; }
  .gt-prev-chev { color: #64748b; transition: transform .2s ease; }
  .gt-prev-head[aria-expanded="true"] .gt-prev-chev { transform: rotate(180deg); }
  .gt-prev-body { padding: 4px 14px 14px; border-top: 1.5px solid #e2e8f0; }
  .gt-prev-sec { border: 1px solid #e2e8f0; border-radius: 10px; margin-top: 10px; overflow: hidden; }
  .gt-prev-sec-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 8px 12px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
  .gt-prev-stage { font-weight: 700; font-size: .82rem; color: #0F1E4D; }
  .gt-prev-ref { font-family: monospace; font-size: .78rem; color: #1d4ed8; text-decoration: none; }
  .gt-prev-count { margin-left: auto; font-size: .72rem; font-weight: 600; color: #475569; background: #e2e8f0; border-radius: 20px; padding: 2px 9px; }
  .gt-prev-empty { padding: 12px; font-size: .8rem; color: #64748b; font-style: italic; }
  .gt-prev-table { font-size: .8rem; }
  .gt-prev-table thead th { font-size: .7rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #fff; border-bottom: 1px solid #e2e8f0; padding: 6px 10px; }
  .gt-prev-table td { padding: 6px 10px; border-color: #f1f5f9; }
  .gt-prev-name { color: #1e293b; }
  .gt-prev-folder { font-size: .72rem; color: #94a3b8; }
  .gt-prev-file { font-family: monospace; font-size: .74rem; color: #475569; display: inline-block; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
  .gt-prev-btn { border: 1px solid #cbd5e1; background: #fff; color: #0F1E4D; font-size: .74rem; padding: 3px 9px; border-radius: 7px; }
  .gt-prev-btn:hover { background: #0F1E4D; color: #fff; border-color: #0F1E4D; }
  @media (max-width: 575px) { .gt-prev-lock { display: none; } }

  body[data-theme-version="dark"] .gt-prev { background: #1a1b1d; border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-prev-head, body[data-theme-version="dark"] .gt-prev-sec-head { background: #212327; border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-prev-head:hover { background: #25282c; }
  body[data-theme-version="dark"] .gt-prev-title, body[data-theme-version="dark"] .gt-prev-stage, body[data-theme-version="dark"] .gt-prev-name { color: #f1f5f9; }
  body[data-theme-version="dark"] .gt-prev-sub, body[data-theme-version="dark"] .gt-prev-empty, body[data-theme-version="dark"] .gt-prev-file { color: #94a3b8; }
  body[data-theme-version="dark"] .gt-prev-icon { background: rgba(37,99,235,.18); color: #93c5fd; }
  body[data-theme-version="dark"] .gt-prev-lock, body[data-theme-version="dark"] .gt-prev-count { background: #2a2d33; color: #cbd5e1; }
  body[data-theme-version="dark"] .gt-prev-body, body[data-theme-version="dark"] .gt-prev-sec { border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-prev-table thead th { background: #1a1b1d; color: #94a3b8; border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-prev-table td { border-color: #25282a; color: #e2e8f0; background: transparent; }
  body[data-theme-version="dark"] .gt-prev-ref { color: #93c5fd; }
  body[data-theme-version="dark"] .gt-prev-btn { background: #161717; border-color: #3b4252; color: #e2e8f0; }
  body[data-theme-version="dark"] .gt-prev-btn:hover { background: #2563eb; border-color: #2563eb; color: #fff; }
</style>
@endonce
@endif
