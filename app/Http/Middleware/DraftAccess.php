<?php

namespace App\Http\Middleware;

use App\Models\Customer;
use App\Models\DgpsSurvey;
use App\Models\EnvironmentProject;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\Scopes\BranchScope;
use App\Services\ApplicationTrash;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

final class DraftAccess
{
    private const SESSION_KEYS = [
        'ppt' => 'ppt_wizard_id', 'ec_certificate' => 'ec_wizard_id',
        'dgps' => 'dgps_wizard_id', 'drone' => 'drone_wizard_id',
        'ec_compliance' => 'ec_compliance_id',
    ];

    public static function canCreate(string $module): bool
    {
        return auth()->user()->canAny(match ($module) {
            'lease' => ['application.create'],
            'environment' => ['environment.create', 'environment.b2.create'],
            default => [$module.'.create'],
        });
    }

    public static function canResume(string $module): bool
    {
        $prefix = $module === 'lease' ? 'application' : $module;

        return self::canCreate($module) || auth()->user()->can($prefix.'.edit');
    }

    public static function isDraft(string $module, Model $record): bool
    {
        return match ($module) {
            'environment' => $record->is_intake_draft,
            'dgps', 'drone' => $record->survey_status === 'draft',
            default => $record->status === 'draft',
        };
    }

    private function requestedId(Request $request, string $module)
    {
        if ($module === 'lease') {
            return match ($request->route()->getName()) {
                'application.resume' => $request->route('id'),
                'step5' => $request->query('id') ?: session('lease_draft.application_id'),
                default => session('lease_draft.application_id'),
            };
        }
        if ($module === 'mining') {
            return $request->isMethod('GET')
                ? $request->input('resume') : $request->input('mining_app_id');
        }
        if ($module === 'environment') {
            return $request->isMethod('GET')
                ? $request->query('resume') : $request->input('resume_id');
        }
        if ($request->boolean('new')) {
            abort_if($request->filled('resume'), 422, 'Choose either a new application or an existing draft.');
            return null;
        }
        if ($request->filled('resume')) {
            return $request->input('resume');
        }
        if ($module === 'ec_certificate' && $request->filled('project_id')) {
            return null;
        }

        return session(self::SESSION_KEYS[$module]);
    }

    private function documentOwnerId(Request $request, string $module)
    {
        $id = match ($module) {
            'mining' => $request->input('mining_application_id') ?: $request->input('application_id'),
            'environment' => $request->route('id') ?: ($request->input('project_id') ?: $request->input('environment_project_id')),
            'ppt' => $request->route('id') ?: ($request->input('application_id') ?: $request->input('ppt_id')),
            'ec_compliance' => $request->input('compliance_id'),
            default => $request->input('survey_id'),
        };
        $doc = $request->routeIs('mining.document.requirement') ? $request->route('id')
            : ($request->route('document') ?: ($request->input('doc_id') ?: $request->input('document_id')));
        abort_if(is_array($doc) || is_array($id), 422);
        if ($doc && ctype_digit((string) $doc)) {
            $class = ApplicationTrash::TYPES[$module][0];
            $relation = (new $class)->documents();
            $owner = $relation->getRelated()->newQuery()->whereKey($doc)->value($relation->getForeignKeyName());
            if ($owner) {
                abort_if($id && (int) $owner !== (int) $id, 403);

                return $owner;
            }
        }

        return $id;
    }

    public function handle(Request $request, Closure $next, string $module, string $mode = 'wizard')
    {
        // Document routes retain their own permission middleware, including B2 upload.
        $document = $mode === 'document';
        $hasAccess = self::canResume($module);
        if ($document && ! $hasAccess) {
            return $next($request);
        }
        abort_unless($hasAccess, 403);
        $id = $document ? $this->documentOwnerId($request, $module) : $this->requestedId($request, $module);
        if (blank($id) || $id === '0' || $id === 0) {
            abort_unless($document || self::canCreate($module), 403);

            return $next($request);
        }

        abort_unless(is_scalar($id) && ctype_digit((string) $id) && (int) $id > 0, 404);
        $class = ApplicationTrash::TYPES[$module][0];
        // Resolve the selected ID before a wizard can fall back to a different session draft.
        $record = $class::withoutGlobalScope(BranchScope::class)->findOrFail($id);
        if (! self::isDraft($module, $record)) {
            if ($request->routeIs('eviron.draft-documents')) {
                abort_unless($request->user()->can('environment.view'), 403);
            }
            abort_unless(($document || self::canCreate($module)) && ($module === 'ec_certificate'
                || BranchScope::matchesBranch($record, $request->user())), 403);

            return $next($request);
        }

        // The exception lasts for one wizard request. No other branch records are unlocked.
        $ids = [$class => $record->getKey()];
        if (! $document && $record->customer_id) {
            $ids[Customer::class] = $record->customer_id;
        }
        // Survey and certificate step 1 validate the same parent IDs on POST.
        // Mining also writes to its parent Lease, so only expose that link on GET.
        if (! $document && ($request->isMethod('GET') || in_array($module, ['ec_certificate', 'dgps', 'drone', 'ec_compliance'], true))) {
            foreach ([LeaseApplication::class => 'lease_application_id', MiningApplication::class => 'mining_application_id',
                EnvironmentProject::class => 'environment_project_id', DgpsSurvey::class => 'dgps_survey_id'] as $related => $key) {
                if ($class !== $related && $record->$key) {
                    $ids[$related] = $record->$key;
                }
            }
        }
        $request->attributes->set('wizard_record_ids', $ids);

        return $next($request);
    }
}
