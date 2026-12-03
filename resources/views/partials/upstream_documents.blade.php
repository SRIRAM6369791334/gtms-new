{{--
  Read-only documents of the earlier pipeline stages (Lease → Mining → EC → PPT
  → EC Certificate → DGPS). View and download only: no upload, edit or delete.

  Usage: @include('partials.upstream_documents', ['record' => $model])
--}}
@php
  $upSections = \App\Support\UpstreamDocuments::for($record);
  $upMasterId = \App\Support\UpstreamDocuments::masterProjectId($record);
  $upTotal = collect($upSections)->sum(fn ($s) => $s['documents']->count());
  $upId = 'upstreamDocs' . class_basename($record) . $record->getKey();
  $upPreviewable = ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'svg', 'bmp', 'txt', 'mp4', 'webm'];
  $upSize = function ($b) {
      if (!$b) return '—';
      if ($b >= 1048576) return round($b / 1048576, 1) . ' MB';
      if ($b >= 1024) return round($b / 1024) . ' KB';
      return $b . ' B';
  };
@endphp

@if(!empty($upSections))
<div class="gt-updocs mb-3" id="{{ $upId }}">
  <button type="button" class="gt-updocs-head" data-bs-toggle="collapse" data-bs-target="#{{ $upId }}_body"
          aria-expanded="false" aria-controls="{{ $upId }}_body">
    <span class="gt-updocs-icon" aria-hidden="true"><i class="bi bi-folder2-open"></i></span>
    <span class="gt-updocs-title">
      Previous Stage Documents
      <span class="gt-updocs-sub">
        {{ collect($upSections)->pluck('label')->unique()->implode(' · ') }}
        &bull; {{ $upTotal }} {{ $upTotal === 1 ? 'file' : 'files' }} &bull; View &amp; download only
      </span>
    </span>
    <span class="gt-updocs-lock"><i class="bi bi-lock-fill me-1"></i>Read-only</span>
    <i class="bi bi-chevron-down gt-updocs-chev" aria-hidden="true"></i>
  </button>

  <div class="collapse" id="{{ $upId }}_body">
    <div class="gt-updocs-body">
      @if($upMasterId && Route::has('master-pipeline.timeline'))
        <div class="gt-updocs-tl">
          <a href="{{ route('master-pipeline.timeline', $upMasterId) }}" target="_blank" rel="noopener">
            <i class="bi bi-diagram-3 me-1"></i>Open full project timeline
          </a>
        </div>
      @endif

      @foreach($upSections as $sec)
        <div class="gt-updocs-sec">
          <div class="gt-updocs-sec-head">
            <span class="gt-updocs-stage">{{ $sec['label'] }}</span>
            @if($sec['url'])
              <a href="{{ $sec['url'] }}" target="_blank" rel="noopener" class="gt-updocs-ref">{{ $sec['ref'] }} <i class="bi bi-box-arrow-up-right"></i></a>
            @else
              <span class="gt-updocs-ref">{{ $sec['ref'] }}</span>
            @endif
            <span class="gt-updocs-count">{{ $sec['documents']->count() }} {{ $sec['documents']->count() === 1 ? 'file' : 'files' }}</span>
          </div>

          @if($sec['documents']->isEmpty())
            <div class="gt-updocs-empty">No documents uploaded in this stage.</div>
          @else
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0 gt-updocs-table">
                <thead>
                  <tr>
                    <th style="width:40px;" class="text-center">#</th>
                    <th>Document</th>
                    <th class="d-none d-md-table-cell">File</th>
                    <th class="d-none d-lg-table-cell">Size</th>
                    <th class="d-none d-lg-table-cell">Uploaded</th>
                    <th class="text-end" style="width:150px;">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($sec['documents'] as $i => $doc)
                    <tr>
                      <td class="text-center text-muted fw-semibold">{{ $i + 1 }}</td>
                      <td>
                        <div class="fw-semibold gt-updocs-name">{{ $doc->name }}</div>
                        @if($doc->folder)<div class="gt-updocs-folder"><i class="bi bi-folder2 me-1"></i>{{ $doc->folder }}</div>@endif
                      </td>
                      <td class="d-none d-md-table-cell"><span class="gt-updocs-file" title="{{ $doc->file_name }}">{{ $doc->file_name }}</span></td>
                      <td class="d-none d-lg-table-cell text-nowrap">{{ $upSize($doc->size) }}</td>
                      <td class="d-none d-lg-table-cell text-nowrap">{{ $doc->uploaded_at ? \Carbon\Carbon::parse($doc->uploaded_at)->format('d M Y') : '—' }}</td>
                      <td class="text-end text-nowrap">
                        @if($doc->exists)
                          @if(in_array($doc->ext, $upPreviewable, true))
                            <a href="{{ $doc->url }}" target="_blank" rel="noopener" class="btn btn-sm gt-updocs-btn" title="View {{ $doc->name }}"><i class="bi bi-eye me-1"></i>View</a>
                          @endif
                          <a href="{{ $doc->url }}" download="{{ $doc->file_name }}" class="btn btn-sm gt-updocs-btn gt-updocs-btn-dl" title="Download {{ $doc->name }}"><i class="bi bi-download me-1"></i>Download</a>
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
      @endforeach
    </div>
  </div>
</div>

@once
<style>
  .gt-updocs { border: 1.5px solid #e2e8f0; border-radius: 12px; background: #ffffff; overflow: hidden; }
  .gt-updocs-head { width: 100%; display: flex; align-items: center; gap: 12px; padding: 10px 14px; background: #f8fafc; border: 0; text-align: left; cursor: pointer; }
  .gt-updocs-head:hover { background: #f1f5f9; }
  .gt-updocs-icon { width: 34px; height: 34px; border-radius: 9px; background: #e0e7ff; color: #1e40af; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
  .gt-updocs-title { flex: 1; font-weight: 700; font-size: 0.9rem; color: #0F1E4D; line-height: 1.25; min-width: 0; }
  .gt-updocs-sub { display: block; font-weight: 500; font-size: 0.74rem; color: #64748b; }
  .gt-updocs-lock { font-size: 0.7rem; font-weight: 600; color: #475569; background: #e2e8f0; border-radius: 20px; padding: 3px 9px; white-space: nowrap; }
  .gt-updocs-chev { color: #64748b; transition: transform .2s ease; }
  .gt-updocs-head[aria-expanded="true"] .gt-updocs-chev { transform: rotate(180deg); }
  .gt-updocs-body { padding: 10px 14px 14px; border-top: 1.5px solid #e2e8f0; }
  .gt-updocs-tl { text-align: right; font-size: 0.78rem; margin-bottom: 6px; }
  .gt-updocs-tl a { color: #1d4ed8; text-decoration: none; font-weight: 600; }
  .gt-updocs-sec { border: 1px solid #e2e8f0; border-radius: 10px; margin-top: 10px; overflow: hidden; }
  .gt-updocs-sec-head { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 8px 12px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
  .gt-updocs-stage { font-weight: 700; font-size: 0.82rem; color: #0F1E4D; }
  .gt-updocs-ref { font-family: monospace; font-size: 0.78rem; color: #1d4ed8; text-decoration: none; }
  .gt-updocs-count { margin-left: auto; font-size: 0.72rem; font-weight: 600; color: #475569; background: #e2e8f0; border-radius: 20px; padding: 2px 9px; }
  .gt-updocs-empty { padding: 10px 12px; font-size: 0.8rem; color: #64748b; font-style: italic; }
  .gt-updocs-table { font-size: 0.8rem; }
  .gt-updocs-table thead th { font-size: 0.7rem; text-transform: uppercase; letter-spacing: .04em; color: #64748b; background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 6px 10px; }
  .gt-updocs-table td { padding: 6px 10px; border-color: #f1f5f9; }
  .gt-updocs-name { color: #1e293b; }
  .gt-updocs-folder { font-size: 0.72rem; color: #94a3b8; }
  .gt-updocs-file { font-family: monospace; font-size: 0.74rem; color: #475569; display: inline-block; max-width: 260px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; vertical-align: bottom; }
  .gt-updocs-btn { border: 1px solid #cbd5e1; background: #ffffff; color: #0F1E4D; font-size: 0.74rem; padding: 3px 9px; border-radius: 7px; }
  .gt-updocs-btn:hover { background: #0F1E4D; color: #ffffff; border-color: #0F1E4D; }
  .gt-updocs-btn-dl { margin-left: 4px; }

  body[data-theme-version="dark"] .gt-updocs { background: #1a1b1d; border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-updocs-head,
  body[data-theme-version="dark"] .gt-updocs-sec-head { background: #212327; border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-updocs-head:hover { background: #25282c; }
  body[data-theme-version="dark"] .gt-updocs-title,
  body[data-theme-version="dark"] .gt-updocs-stage,
  body[data-theme-version="dark"] .gt-updocs-name { color: #f1f5f9; }
  body[data-theme-version="dark"] .gt-updocs-sub,
  body[data-theme-version="dark"] .gt-updocs-empty,
  body[data-theme-version="dark"] .gt-updocs-file { color: #94a3b8; }
  body[data-theme-version="dark"] .gt-updocs-icon { background: rgba(37,99,235,.18); color: #93c5fd; }
  body[data-theme-version="dark"] .gt-updocs-lock,
  body[data-theme-version="dark"] .gt-updocs-count { background: #2a2d33; color: #cbd5e1; }
  body[data-theme-version="dark"] .gt-updocs-body,
  body[data-theme-version="dark"] .gt-updocs-sec { border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-updocs-table thead th { background: #1a1b1d; color: #94a3b8; border-color: #2e3440; }
  body[data-theme-version="dark"] .gt-updocs-table td { border-color: #25282a; color: #e2e8f0; background: transparent; }
  body[data-theme-version="dark"] .gt-updocs-ref,
  body[data-theme-version="dark"] .gt-updocs-tl a { color: #93c5fd; }
  body[data-theme-version="dark"] .gt-updocs-btn { background: #161717; border-color: #3b4252; color: #e2e8f0; }
  body[data-theme-version="dark"] .gt-updocs-btn:hover { background: #2563eb; border-color: #2563eb; color: #ffffff; }
</style>
@endonce
@endif
