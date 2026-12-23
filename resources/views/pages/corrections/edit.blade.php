@include('pages.corrections.summary')
<div class="ca-timer">
    <span>Access until <span data-expires>{{ \Illuminate\Support\Carbon::parse($grant->expires_at)->format('d M Y, g:i A') }}</span> ({{ config('app.timezone') }})</span>
    <b data-countdown></b>
</div>
<p class="ca-muted">Only this application changes. Shared customer records, payments, invoices and approval status stay unchanged.</p>
@if($stale)
    <p class="ca-warning">This record changed since your last draft. Review the current values before submitting.</p>
@endif
<form class="ca-form" data-edit data-timing="{{ route('corrections.timing',[$module,$app->id]) }}" data-base="{{ $base }}" data-version="{{ $grant->version }}" data-grant="{{ $grant->id }}" autocomplete="off">
    @foreach($form->groups as $group=>$keys)
        <details class="ca-section" data-group="{{ $group }}" @if($loop->first || array_intersect($keys,array_keys($draft))) open @endif>
            <summary>{{ $group }}</summary>
            <div class="ca-grid">
                @foreach($keys as $key)
                    @php
                        $field=$form->fields[$key];
                        $value=array_key_exists($key,$draft) ? $draft[$key] : $field['value'];
                        $type=$field['type'];
                    @endphp
                    <label @class(['ca-wide'=>in_array($type,['textarea','html','multiple'])])>{{ $field['label'] }}
                        @if($type==='html')
                            <div class="ca-rich" role="textbox" aria-label="{{ $field['label'] }}" aria-multiline="true" contenteditable="true">{!! \App\Support\HtmlSanitizer::clean($value) !!}</div>
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}" data-original="{{ $field['value'] }}" data-column="{{ $field['column'] }}">
                        @elseif($type==='textarea')
                            <textarea rows="3" name="{{ $key }}" data-original="{{ $field['value'] }}" data-column="{{ $field['column'] }}" maxlength="{{ $field['max'] }}">{{ $value }}</textarea>
                        @elseif(in_array($type,['select','multiple']))
                            <select name="{{ $key }}" data-original="{{ $field['value'] }}" data-column="{{ $field['column'] }}" @if($type==='multiple') multiple size="5" @endif>
                                @if($type==='select')<option value="">Choose {{ $field['label'] }}</option>@endif
                                @foreach(explode(',',(string)$value) as $current)
                                    @if($current!=='' && !isset($field['options'][$current]))
                                        <option value="{{ $current }}" selected>Current · {{ $current }}</option>
                                    @endif
                                @endforeach
                                @foreach($field['options'] as $id=>$text)
                                    <option value="{{ $id }}" @selected(in_array((string)$id,explode(',',(string)$value),true))>{{ $text }}</option>
                                @endforeach
                            </select>
                            @if($type==='multiple')<small>Hold Ctrl or Command to choose more than one mineral.</small>@endif
                        @else
                            <input name="{{ $key }}" data-original="{{ $field['value'] }}" data-column="{{ $field['column'] }}" type="{{ $type }}" maxlength="{{ $field['max'] }}" value="{{ $value }}"
                                @if($type==='password') autocomplete="new-password" placeholder="Leave blank to keep unchanged" @endif>
                        @endif
                    </label>
                @endforeach
            </div>
        </details>
    @endforeach
    @php
        $leaseChecklist = $module === 'lease' && ($step ?? null) === 5;
        $slots = $leaseChecklist ? array_diff_key($form->documents->slots, array_flip($form->documents->checklist)) : $form->documents->slots;
    @endphp
    <details class="ca-section" data-documents>
        <summary>{{ $leaseChecklist ? 'Other attachments' : 'Documents' }} ({{ count($slots) }})</summary>
        <p class="ca-muted">Upload or replace files. Replacements need document review. Up to 20 files and 32 MB per submission.</p>
        @foreach($slots as $key=>$slot)
            <div class="ca-doc">
                <span><small>{{ $slot['folder'] }}</small>{{ $slot['label'] }}<small>{{ $slot['name'] ?: 'No file uploaded' }}</small></span>
                <input type="file" accept="{{ \App\Services\CorrectionDocuments::accept() }}" data-slot="{{ $key }}" aria-label="{{ $slot['name'] ? 'Replace' : 'Upload' }} {{ $slot['label'] }}">
                @if(in_array($key, $form->documents->removable, true))
                    <button type="button" class="btn btn-sm btn-outline-danger" data-remove-slot="{{ $key }}"
                        aria-label="Remove your upload for {{ $slot['label'] }}">Remove</button>
                @endif
            </div>
        @endforeach
        @if(!$leaseChecklist && $form->documents->folders)
            <div class="ca-grid ca-new-doc">
                <label>New document title<input name="document_title" maxlength="255"></label>
                <label>Folder<select name="folder">
                    @foreach($form->documents->folders as $id=>$folder)
                        <option value="{{ $id }}">{{ $folder }}</option>
                    @endforeach
                </select></label>
                <label class="ca-wide">Add document<input type="file" accept="{{ \App\Services\CorrectionDocuments::accept() }}" data-slot="new"></label>
            </div>
        @endif
    </details>
    <div class="ca-save">
        <small data-draft>{{ $draft ? 'Draft restored.' : 'Text changes save as a draft.' }} Files and new passwords are saved only on Submit.</small>
        <div class="ca-actions">
            <button class="ca-btn" type="button" data-ca-close>Close</button>
            <button class="ca-btn ca-primary" type="submit">Submit Correction</button>
        </div>
    </div>
</form>
