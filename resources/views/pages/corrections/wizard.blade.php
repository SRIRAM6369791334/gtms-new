<section id="ca-wizard" class="ca-wizard" aria-label="Temporary edit access"
    data-module="{{ $context['module'] }}" data-step="{{ $context['step'] }}" data-total="{{ $context['total'] }}"
    data-return="{{ $context['return'] }}" data-steps="{{ json_encode($context['urls']) }}"
    data-removable="{{ json_encode($context['form']->documents->removable) }}"
    @if($context['module']==='lease' && $context['step']===5)
        data-checklist="{{ json_encode($context['form']->documents->checklist) }}"
    @endif
    data-save="{{ route('corrections.save',[$context['module'],$context['record']->id]) }}"
    data-until="{{ \Illuminate\Support\Carbon::parse($context['grant']->expires_at)->timestamp }}" data-now="{{ now()->timestamp }}">
    <div class="ca-bar">
        <div><strong>Edit · {{ $context['reference'] }}</strong>
            <small>Step {{ $context['step'] }} of {{ $context['total'] }} · <span data-left></span></small>
        </div>
        <!-- @if($context['module'] !== 'lease' || ($context['step'] !== 5 && $context['form']->documents->removable))
            <button type="button" class="btn btn-outline-primary btn-sm" data-files>Application documents</button>
        @endif -->
        <!-- <div class="ca-bar-actions">
            <button type="button" class="btn btn-outline-secondary btn-sm" data-more>More details</button>
            @if($context['module']!=='lease' || $context['step']!==5)
                <button type="button" class="btn btn-outline-primary btn-sm" data-files>Documents</button>
            @endif
            <button type="button" class="btn btn-primary btn-sm" data-save-here>Save changes</button>
        </div> -->
    </div>
    <div class="ca-feedback" role="status" aria-live="polite" hidden></div>
    <div class="ca-extra" hidden>
        @include('pages.corrections.edit', $context)
    </div>
</section>
