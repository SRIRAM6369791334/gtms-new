@if($project && (int) $document->environment_project_id === (int) $project->id
    && \App\Services\ApplicationEditAccess::workflowButton('environment', $project)
    && \App\Services\ApplicationEditAccess::reviewable('environment', $document))
    <form method="POST" class="d-inline" action="{{ $unified ? route('eviron.documents.review', [$project->id, $document->id]) : route('environment-b2.documents.review', $document) }}">
        @csrf
        <input type="hidden" name="status" value="{{ $unified ? 'approved' : 'validated' }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Validate document" aria-label="Validate document">
            <i class="fa fa-check"></i>
        </button>
    </form>
@endif
