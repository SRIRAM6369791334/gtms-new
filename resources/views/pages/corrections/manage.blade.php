@include('pages.corrections.summary')
@if($customer)
    <div class="ca-customer">
        <div><small>Customer ID</small><strong>{{ $customer->mimas_no ?: 'CUST-'.str_pad($customer->id, 4, '0', STR_PAD_LEFT) }}</strong></div>
        <div><strong>{{ $customer->customer_name ?: $customer->company_name }}</strong><small>{{ $customer->email ?: 'No email on file' }}</small></div>
    </div>
@endif
<p class="ca-muted">Created by {{ $creator ?? 'Unknown' }} · {{ config('app.timezone') }}</p>
<form class="ca-form" data-manage>
    @if($grant)
        <input type="hidden" name="grant_id" value="{{ $grant->id }}">
        <div class="ca-active">
            <strong>{{ $recipient?->name ?? 'User #'.$grant->user_id }} · {{ $recipient?->user_code ?: '#'.$grant->user_id }}</strong>
            @if($recipient?->email)<span>{{ $recipient->email }}</span>@endif
            <span>Access until {{ \Illuminate\Support\Carbon::parse($grant->expires_at)->format('d M Y, g:i A') }}</span>
            <b data-countdown></b>
        </div>
    @else
        <div class="ca-lookup">
            <label for="ca-user">Assign edit access to</label>
            <input id="ca-user" type="text" role="combobox" aria-autocomplete="list" aria-expanded="false"
                aria-controls="ca-users" autocomplete="off" spellcheck="false" required @disabled($users->isEmpty())
                placeholder="Search by user ID, name or email">
            <input type="hidden" name="user_id">
            <div id="ca-users" role="listbox" aria-label="Eligible users" hidden>
                @foreach($users as $user)
                    <div role="option" id="ca-user-{{ $user->id }}" aria-selected="false" data-id="{{ $user->id }}"
                        data-code="{{ $user->user_code ?: '#'.$user->id }}" data-name="{{ $user->name }}" data-email="{{ $user->email }}">
                        <span><strong>{{ $user->name }}</strong>{{ $user->id == $app->created_by ? ' (Creator)' : '' }}<small>{{ $user->email ?: 'No email on file' }}</small></span>
                        <b>{{ $user->user_code ?: '#'.$user->id }}</b>
                    </div>
                @endforeach
            </div>
            <small data-lookup-note role="status" hidden
                data-empty="No matching staff. Check the user ID, active status, {{ $module === 'nabet' ? '' : 'branch access, ' }}and {{ $label }} view permission."></small>
        </div>
        @if($users->isEmpty())
            <p class="ca-muted">No eligible staff. Check the user’s active status, {{ $module === 'nabet' ? '' : 'branch access, ' }}and {{ $label }} view permission.</p>
        @endif
    @endif
    <div class="ca-duration">
        <button type="button" data-switch-time>Set end date &amp; time</button>
        <label>{{ $grant ? 'Extend access by' : 'Permission duration' }}
            <input type="text" name="duration" value="1 hour" placeholder="e.g. 30 min or 1h 30m"
                list="ca-times" autocomplete="off" maxlength="32" required>
            <small>Type minutes or hours, e.g. 45, 30 min or 1h 30m.</small>
        </label>
        <datalist id="ca-times">
            @foreach(['15 minutes','30 minutes','1 hour','2 hours','24 hours'] as $duration)
                <option value="{{ $duration }}"></option>
            @endforeach
        </datalist>
        <label hidden>Access ends ({{ config('app.timezone') }})
            <input type="datetime-local" name="until" disabled required>
            <input type="hidden" name="duration" value="custom" disabled>
        </label>
    </div>
    <p class="ca-muted">This allows repeated edits to application details, a local copy of customer details and documents. Payments, invoices and application approval stay unchanged.</p>
    @if(\App\Services\ApplicationEditAccess::workflowStage($module, $app))
        <p class="ca-muted">Until access ends, this user can also {{ match ($module) {
            'ppt', 'nabet' => 'validate pending documents',
            'ec_certificate', 'dgps' => 'move this record to the next module when ready',
            default => 'validate pending documents and move this record to the next module when ready',
        } }}. Access does not carry over to the next application.</p>
    @endif
    <div class="ca-actions">
        @if($grant)
            <button class="ca-btn ca-primary" type="submit" value="extend">Extend Time</button>
            <button class="ca-btn ca-red" type="submit" value="revoke" formnovalidate>Revoke Access</button>
        @else
            <button class="ca-btn" type="button" data-ca-close>Cancel</button>
            <button class="ca-btn ca-primary" type="submit" value="grant" disabled>Enable Edit</button>
        @endif
    </div>
</form>
<details class="ca-history" @if($history->currentPage()>1) open @endif>
    <summary>Edit History</summary>
    @forelse($history as $entry)
        <article>
            <strong>{{ $entry->action }} · {{ $entry->recipient ?? 'User #'.$entry->user_id }}</strong>
            <small>{{ $entry->actor ?? 'System' }} · {{ $entry->created_at }}</small>
            @if(in_array($entry->action,['Granted','Extended']))<small>Access until {{ $entry->expires_at }}</small>@endif
            @foreach($entry->changes ? decrypt($entry->changes) : [] as $change)
                <div><b>{{ $change['label'] }}</b> · {{ $change['before'] ?? '—' }} → {{ $change['after'] ?? '—' }}</div>
            @endforeach
        </article>
    @empty
        <p class="ca-muted">No edit access has been granted.</p>
    @endforelse
    @if($history->previousPageUrl())<button type="button" class="ca-btn" data-ca-page="{{ $history->currentPage()-1 }}">Newer</button>@endif
    @if($history->hasMorePages())<button type="button" class="ca-btn" data-ca-page="{{ $history->currentPage()+1 }}">Older</button>@endif
</details>
