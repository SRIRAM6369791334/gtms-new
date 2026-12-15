<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Official Presentation Dossier Report &middot; {{ $ppt->application_no ?? '—' }}</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      --bg-page: #f8fafc;
      --bg-card: #ffffff;
      --bg-subtle: #f1f5f9;
      --border-color: #cbd5e1;
      --border-light: #e2e8f0;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --text-sub: #475569;
      --tn-navy: #0F1E4D;
      --tn-blue: #1d4ed8;
      --color-success: #15803d;
      --color-success-bg: #dcfce7;
      --color-danger: #b91c1c;
      --color-danger-bg: #fee2e2;
      --font-sans: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      --font-mono: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    }

    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      background: var(--bg-page);
      color: var(--text-main);
      font-family: var(--font-sans);
      font-size: 13px;
      line-height: 1.5;
      padding: 24px;
    }

    .report-sheet {
      max-width: 960px;
      margin: 0 auto;
      background: var(--bg-card);
      border: 1px solid var(--border-color);
      border-radius: 12px;
      padding: 32px 36px;
      box-shadow: 0 4px 12px rgba(15, 30, 77, 0.08);
    }

    .report-header {
      border-bottom: 2px solid var(--tn-navy);
      padding-bottom: 16px;
      margin-bottom: 24px;
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 16px;
    }

    .crest-tag {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: var(--tn-navy);
      margin-bottom: 4px;
    }

    .report-title {
      font-size: 22px;
      font-weight: 800;
      color: var(--tn-navy);
      line-height: 1.2;
    }

    .report-meta {
      font-size: 12px;
      color: var(--text-muted);
      margin-top: 4px;
    }

    .badge-status {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 20px;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      border: 1px solid transparent;
    }
    .badge-status.approved { background: #dcfce7; color: #166534; border-color: #86efac; }
    .badge-status.active { background: #dbeafe; color: #1e40af; border-color: #93c5fd; }
    .badge-status.pending { background: #fef3c7; color: #92400e; border-color: #fde68a; }

    .sec-block {
      margin-bottom: 24px;
      border: 1px solid var(--border-light);
      border-radius: 8px;
      overflow: hidden;
    }
    .sec-head {
      background: var(--bg-subtle);
      padding: 8px 14px;
      font-size: 12px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: var(--tn-navy);
      border-bottom: 1px solid var(--border-light);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .data-grid {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 12px;
      padding: 14px;
    }
    @media (max-width: 768px) {
      .data-grid { grid-template-columns: repeat(2, 1fr); }
    }

    .cell-label {
      font-size: 10.5px;
      text-transform: uppercase;
      font-weight: 700;
      color: var(--text-muted);
      letter-spacing: 0.04em;
    }
    .cell-val {
      font-size: 13px;
      font-weight: 600;
      color: var(--text-main);
      margin-top: 2px;
    }

    table.rep-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12px;
    }
    table.rep-table th {
      background: var(--bg-subtle);
      padding: 8px 12px;
      text-align: left;
      font-size: 11px;
      font-weight: 700;
      text-transform: uppercase;
      color: var(--text-muted);
      border-bottom: 1px solid var(--border-color);
    }
    table.rep-table td {
      padding: 8px 12px;
      border-bottom: 1px solid var(--border-light);
    }
    table.rep-table tr:last-child td {
      border-bottom: none;
    }

    .toolbar-print {
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-bottom: 16px;
      max-width: 960px;
      margin-left: auto;
      margin-right: auto;
    }
    .btn-print {
      background: var(--tn-navy);
      color: #fff;
      border: none;
      padding: 8px 16px;
      border-radius: 6px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .btn-print:hover { background: #1e3a8a; }

    @media print {
      body { background: #fff; padding: 0; }
      .report-sheet { border: none; box-shadow: none; padding: 0; }
      .toolbar-print { display: none !important; }
    }
  </style>
@include('layouts.partials.portal_gloss')
</head>
<body>

  <div class="toolbar-print">
    <button type="button" class="btn-print" onclick="window.print()">
      <i class="bi bi-printer"></i> Print Official Report (PDF)
    </button>
  </div>

  <div class="report-sheet">
    {{-- Header --}}
    <div class="report-header">
      <div>
        <div class="crest-tag"><i class="bi bi-shield-shaded"></i> State Environmental Appraisal Committee (SEAC) &middot; Tamil Nadu</div>
        <h1 class="report-title">Statutory Presentation Dossier Scrutiny Report</h1>
        <div class="report-meta">
          <strong>Application No:</strong> {{ $ppt->application_no }} &middot;
          <strong>Common ID:</strong> {{ $ppt->common_id ?: ('GTMS-PPT-' . str_pad($ppt->id, 4, '0', STR_PAD_LEFT)) }} &middot;
          <strong>Report Generated:</strong> {{ date('d M Y, h:i A') }}
        </div>
      </div>
      <div style="text-align:right;">
        @php
          $st = strtolower(trim($ppt->status ?? 'draft'));
          $statusBadge = match(true) {
            in_array($st, ['approved', 'completed']) => 'approved',
            in_array($st, ['agenda_scheduled', 'presented']) => 'active',
            default => 'pending'
          };
        @endphp
        <span class="badge-status {{ $statusBadge }}">{{ ucwords(str_replace('_', ' ', $ppt->status ?? 'Draft')) }}</span>
        <div style="font-size:11px; color:#64748b; margin-top:4px;">Stage: {{ ucwords(str_replace('_', ' ', $ppt->presentation_stage ?? 'ToR')) }}</div>
      </div>
    </div>

    {{-- Applicant Profile --}}
    <div class="sec-block">
      <div class="sec-head"><i class="bi bi-person-badge"></i> Chapter I: Statutory Applicant &amp; Entity Profile</div>
      <div class="data-grid">
        <div>
          <div class="cell-label">Client / Firm Name</div>
          <div class="cell-val">{{ $ppt->customer?->company_name ?: ($ppt->customer?->customer_name ?: 'N/A') }}</div>
        </div>
        <div>
          <div class="cell-label">Customer Unique ID</div>
          <div class="cell-val">{{ $ppt->customer?->mimas_no ?: 'N/A' }}</div>
        </div>
        <div>
          <div class="cell-label">Primary Phone</div>
          <div class="cell-val">{{ $ppt->rep_mobile ?: ($ppt->customer?->mobile_num ?: 'N/A') }}</div>
        </div>
        <div>
          <div class="cell-label">Presentation Project</div>
          <div class="cell-val">{{ $ppt->project_name ?: 'SEAC / SEIAA Presentation Dossier' }}</div>
        </div>
      </div>
    </div>

    {{-- Scope & Concession --}}
    <div class="sec-block">
      <div class="sec-head"><i class="bi bi-compass"></i> Chapter II: Presentation Scope &amp; Concession</div>
      <div class="data-grid">
        <div>
          <div class="cell-label">District Office</div>
          <div class="cell-val">{{ $ppt->district?->name ?? 'N/A' }}</div>
        </div>
        <div>
          <div class="cell-label">Mineral Commodity</div>
          <div class="cell-val">{{ $ppt->mineral?->name ?? 'Minor Mineral' }} {{ $ppt->other_mineral_name ? '(' . $ppt->other_mineral_name . ')' : '' }}</div>
        </div>
        <div>
          <div class="cell-label">Appraisal Gate</div>
          <div class="cell-val">{{ ucwords(str_replace('_', ' ', $ppt->presentation_stage ?? 'ToR Presentation')) }}</div>
        </div>
        <div>
          <div class="cell-label">Linked EC Clearance</div>
          <div class="cell-val">{{ $ppt->environmentProject?->project_code ?: 'Direct PPT Project' }}</div>
        </div>
      </div>
    </div>

    {{-- Technical Handling Team --}}
    @if($ppt->handlers->isNotEmpty())
      <div class="sec-block">
        <div class="sec-head"><i class="bi bi-people"></i> Chapter III: Technical Handling Personnel</div>
        <table class="rep-table">
          <thead>
            <tr>
              <th style="width:40px;">#</th>
              <th>Personnel Name</th>
              <th>Role / Designation</th>
              <th>Responsibilities / Notes</th>
            </tr>
          </thead>
          <tbody>
            @foreach($ppt->handlers as $idx => $handler)
              <tr>
                <td>{{ $idx + 1 }}</td>
                <td><strong>{{ $handler->name }}</strong></td>
                <td>{{ $handler->role ?: 'Handler' }}</td>
                <td>{{ $handler->notes ?: 'Full technical presentation & coordination duties' }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

    {{-- Financial & Billing --}}
    <div class="sec-block">
      <div class="sec-head"><i class="bi bi-receipt"></i> Chapter IV: Financial &amp; Billing Ledger</div>
      <div class="data-grid">
        <div>
          <div class="cell-label">Quoted Service Fee</div>
          <div class="cell-val">₹{{ inr($ppt->product_value) }}</div>
        </div>
        <div>
          <div class="cell-label">Amount Paid</div>
          <div class="cell-val">₹{{ inr($ppt->paid_amount) }}</div>
        </div>
        <div>
          <div class="cell-label">Pending Due</div>
          <div class="cell-val">₹{{ inr($ppt->pending_amount) }}</div>
        </div>
        <div>
          <div class="cell-label">Payment Status</div>
          <div class="cell-val">{{ $ppt->isFree() ? 'Free / Waived (' . ($ppt->waiver_reason ?: 'Complimentary') . ')' : ucfirst($ppt->payment_status ?: 'Pending') }}</div>
        </div>
      </div>
    </div>

    {{-- Document Matrix --}}
    <div class="sec-block">
      <div class="sec-head"><i class="bi bi-folder-check"></i> Chapter V: Statutory Presentation Document Verification Matrix</div>
      <table class="rep-table">
        <thead>
          <tr>
            <th style="width:50px;">Slot</th>
            <th>Folder / Document Name</th>
            <th style="width:120px;">Upload Status</th>
            <th style="width:180px;">Attached File</th>
            <th style="width:110px;">Date Uploaded</th>
          </tr>
        </thead>
        <tbody>
          @php
            $folderOrder = $pptFolders->pluck('sort_order', 'id');
            $reportDocs = $ppt->documents->sortBy(fn ($d) => [
              ($d->document_field_id || $d->document_name === optional($d->folder)->name) ? 0 : 1,
              $folderOrder[$d->folder_id] ?? 999,
              $d->id,
            ])->values();
          @endphp
          @if($reportDocs->isNotEmpty())
            @foreach($reportDocs as $idx => $doc)
              @php $isUp = filled($doc->file_path); @endphp
              <tr>
                <td><strong>{{ $idx + 1 }}</strong></td>
                <td>
                  <strong>{{ $doc->document_name }}</strong>
                  @if($doc->isMandatory())
                    <span style="font-size:10px; color:#b91c1c;">(Mandatory)</span>
                  @endif
                </td>
                <td>
                  @if($isUp)
                    <span style="color:#15803d; font-weight:700;"><i class="bi bi-check-circle-fill"></i> {{ $doc->status === 'validated' ? 'Validated' : 'Uploaded' }}</span>
                  @else
                    <span style="color:#64748b;">Pending</span>
                  @endif
                </td>
                <td>
                  @if($isUp)
                    <span style="font-family:var(--font-mono); font-size:11px;">{{ $doc->file_name ?: basename($doc->file_path) }}</span>
                  @else
                    <span style="color:#94a3b8;">—</span>
                  @endif
                </td>
                <td>
                  {{ $isUp && $doc->created_at ? $doc->created_at->format('d M Y') : '—' }}
                </td>
              </tr>
            @endforeach
          @else
            @foreach($pptFolders as $pf)
              @php
                $docsInFolder = $ppt->documents->where('folder_id', $pf->id)->whereNotNull('file_path');
                $firstDoc = $docsInFolder->first();
                $isUp = $docsInFolder->isNotEmpty();
              @endphp
              <tr>
                <td><strong>{{ $pf->id }}</strong></td>
                <td><strong>{{ $pf->name }}</strong></td>
                <td><span style="color:#64748b;">Pending</span></td>
                <td><span style="color:#94a3b8;">—</span></td>
                <td>—</td>
              </tr>
            @endforeach
          @endif
        </tbody>
      </table>
    </div>

    {{-- Signatures --}}
    <div style="display:flex; justify-content:space-between; margin-top:40px; padding-top:20px; border-top:1px dashed var(--border-color); font-size:11px; color:#64748b;">
      <div>
        <p>Verified By: ___________________________</p>
        <p style="margin-top:4px;">Technical Consultant / Scrutiny In-charge</p>
      </div>
      <div style="text-align:right;">
        <p>Authorized By: ___________________________</p>
        <p style="margin-top:4px;">Directorate of Geology &amp; Mining / SEAC</p>
      </div>
    </div>
  </div>

</body>
</html>
