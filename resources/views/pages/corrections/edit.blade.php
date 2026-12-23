@include('pages.corrections.summary')
<div class="ca-timer">
    <span>Access until <span data-expires>{{ \Illuminate\Support\Carbon::parse($grant->expires_at)->format('d M Y, g:i A') }}</span> ({{ config('app.timezone') }})</span>
    <b data-countdown></b>
</div>
<p class="ca-muted">Submit as many corrections as needed before access ends. Only this application's details will change.</p>
@if($stale)
    <p class="ca-warning">This record changed since your last draft. Review the current values before submitting.</p>
@endif
<form class="ca-form" data-edit data-timing="{{ route('corrections.timing',[$module,$app->id]) }}" data-base="{{ $base }}" data-version="{{ $grant->version }}" data-grant="{{ $grant->id }}">
    <div class="ca-grid">
        @foreach($form->fields as $key=>$field)
            @php($value = array_key_exists($key,$draft) ? $draft[$key] : $field['value'])
            <label @class(['ca-wide'=>$field['type']==='textarea'])>{{ $field['label'] }}
                @if($field['type']==='textarea')
                    <textarea rows="2" name="{{ $key }}" data-original="{{ $field['value'] }}" maxlength="{{ $field['max'] }}">{{ $value }}</textarea>
                @else
                    <input name="{{ $key }}" data-original="{{ $field['value'] }}" type="{{ $field['type'] }}" maxlength="{{ $field['max'] }}" value="{{ $value }}">
                @endif
            </label>
        @endforeach
    </div>
    <small data-draft>{{ $draft ? 'Draft restored. Submit to apply these changes.' : 'Drafts save automatically. Submit to apply your changes.' }}</small>
    <div class="ca-actions">
        <button class="ca-btn" type="button" data-ca-close>Close</button>
        <button class="ca-btn ca-primary" type="submit">Submit Correction</button>
    </div>
</form>
