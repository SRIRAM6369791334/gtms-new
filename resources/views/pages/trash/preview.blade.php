@extends('layouts.app')
@section('title','Review applications')
@push('styles')
<link rel="stylesheet" href="/css/application-trash.css?v=1">
@endpush
@section('main_content')
@php
    $purging = $action === 'purge';
    $restoring = $action === 'restore';
    $label = ['trash'=>'Move to Trash','restore'=>'Restore group','purge'=>'Permanently delete'][$action];
    $files = $impact['files'] ?? [];
    $records = $impact['records'] ?? [];
    $reference = $rows[$module.':'.$id]['reference'];
@endphp
<div class="content-body default-height">
<div class="container-fluid tr-page tr-review">
    <a class="tr-back" href="{{ route('trash.index',['module'=>$module]) }}">
        <i class="tr-icon" style="--ico:url(/icons/feather/arrow-left.svg)"></i>Back to Trash
    </a>
    <header class="tr-header">
        <div>
            <h1>{{ $replacement ? 'Delete the previous mining plan?' : $label }}</h1>
            <p>{{ $restoring ? 'Restore the applications that were moved to Trash together.' : 'Review the applications linked to '.$reference.' before you continue.' }}</p>
        </div>
    </header>
    @if($replacement)
        <div class="tr-note tr-good">
            <strong>New mining plan {{ $replacement->application_no }} saved.</strong>
            Your lease and new plan will stay active. Keep {{ $reference }} in Trash or permanently delete the previous group.
        </div>
    @endif
    <div class="tr-split">
        <section class="tr-panel">
            <div class="tr-pad">
                <h2>{{ count($rows) }} {{ Str::plural('application', count($rows)) }} affected</h2>
                <p>Selected record · {{ $reference }}</p>
            </div>
            <ol class="tr-chain">
                @foreach($rows as $row)
                    <li>
                        <span class="tr-symbol"><i class="tr-icon" style="--ico:url(/icons/feather/file-text.svg)"></i></span>
                        <div><strong>{{ $row['reference'] }}</strong><small>{{ $types[$row['module']][1] }}</small></div>
                        <span class="tr-badge">{{ Str::headline($row['status'] ?: 'Unspecified') }}</span>
                    </li>
                @endforeach
            </ol>
            @if(isset($impact['files']))
                <div class="tr-pad tr-impact">
                    <h2>Accounts &amp; documents</h2>
                    <dl>
                        <div><dt>Payment records</dt><dd>{{ count($records['application_payments'] ?? []) + count($records['nabet_payment_records'] ?? []) }}</dd></div>
                        <div><dt>Receipts</dt><dd>{{ count($records['payment_receipts'] ?? []) }}</dd></div>
                        <div><dt>Invoices</dt><dd>{{ count($records['issued_invoices'] ?? []) + count($records['nabet_invoices'] ?? []) }}</dd></div>
                    </dl>
                    <strong>{{ count($files) }} distinct {{ Str::plural('file', count($files)) }}</strong>
                    <p>{{ count(array_filter($files)) }} to remove in the background · {{ count(array_filter($files, 'is_null')) }} already missing</p>
                    @if($records)
                        <details>
                            <summary>View linked records</summary>
                            @foreach($records as $table=>$ids)
                                <div>{{ Str::headline($table) }} <strong>{{ count($ids) }}</strong></div>
                            @endforeach
                        </details>
                    @endif
                </div>
            @endif
        </section>
        <section class="tr-panel tr-pad">
            @if($blocks)
                <div class="tr-note tr-caution" role="alert">
                    <strong>Action blocked. No changes have been made.</strong>
                    <ul>@foreach($blocks as $block)<li>{{ $block }}</li>@endforeach</ul>
                </div>
                <a class="tr-btn" href="{{ $backUrl }}">{{ $replacement ? 'Continue to new plan' : 'Go back' }}</a>
            @else
                <h2>Confirm action</h2>
                <div class="tr-note {{ $purging ? 'tr-danger' : ($restoring ? 'tr-good' : 'tr-caution') }}">
                    @if($purging)
                        <strong>This cannot be undone.</strong>
                        The listed applications, linked payments and invoices will be deleted permanently. Track document removal in History.
                    @elseif($restoring)
                        The listed applications will return with their original statuses. Existing payments and documents will be kept.
                    @else
                        The listed applications will be hidden from the pipeline. You can restore this group from Trash. Documents and payments will be kept.
                    @endif
                </div>
                @foreach($errors->all() as $error)<div class="tr-note tr-danger" role="alert">{{ $error }}</div>@endforeach
                <form class="tr-confirm" method="post" action="{{ route('trash.submit',[$module,$id,$action]) }}">
                    @csrf
                    @unless($restoring) @method('DELETE') @endunless
                    <input type="hidden" name="token" value="{{ $token }}">
                    @if($purging)
                        <label>Type record ID <strong>{{ $id }}</strong> to confirm
                            <input class="tr-field" name="reference" required autocomplete="off" inputmode="numeric" pattern="{{ $id }}">
                        </label>
                    @endif
                    <label>Reason
                        <textarea class="tr-field" name="reason" maxlength="1000" rows="3" placeholder="Explain why this action is needed" required>{{ old('reason') }}</textarea>
                    </label>
                    <label class="tr-check"><input type="checkbox" name="confirm" required> I have reviewed all affected records.</label>
                    <div class="tr-actions">
                        <a class="tr-btn" href="{{ $backUrl }}">{{ $replacement ? 'Keep in Trash' : 'Cancel' }}</a>
                        <button class="tr-btn {{ $purging ? 'tr-destructive' : 'tr-primary' }}">{{ $label }}</button>
                    </div>
                </form>
            @endif
        </section>
    </div>
</div>
</div>
@endsection
