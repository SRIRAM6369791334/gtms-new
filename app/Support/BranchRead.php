<?php

namespace App\Support;

use App\Models\Scopes\BranchScope;
use App\Models\{Customer, DgpsSurvey, DroneSurvey, EcCompliance, EnvironmentProject, LeaseApplication, MasterProject, MiningApplication, PptApplication, User};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

final class BranchRead
{
    private const VIEW = [
        Customer::class => 'customer.view',
        LeaseApplication::class => 'application.view',
        MiningApplication::class => 'mining.view',
        EnvironmentProject::class => 'environment.view',
        PptApplication::class => 'ppt.view',
        DgpsSurvey::class => 'dgps.view',
        DroneSurvey::class => 'drone.view',
        EcCompliance::class => 'ec_compliance.view',
    ];

    // Only application browsing pages. Wizard, credential and write routes
    // must continue using the normal branch scope.
    private const PAGES = [
        'dashboard', 'customers.index', 'customers.show',
        'customer-tracking.index', 'customer-tracking.search', 'customer-tracking.show',
        'master-pipeline.index', 'master-pipeline.timeline',
        'application.index', 'viewapplication', 'application.report',
        'miningplan.index', 'projectfolder', 'document', 'mining.documents', 'process',
        'eviron.index', 'eviron.show', 'environstage1', 'environstage2',
        'environment-b2.index', 'environment-b2.show',
        'ppt-department.index', 'ppt-department.show', 'ppt-department.report',
        'dgps-survey.index', 'dgps-survey.show', 'drone-survey.index', 'drone-survey.show',
        'ec-certificate.index', 'ec-certificate.show', 'ec-compliance.index', 'ec-compliance.show',
    ];

    public static function allowsRelatedRead(Model $model, User $user): bool
    {
        $request = request();
        if (!$request->isMethod('GET') && !$request->isMethod('HEAD')) {
            return false;
        }
        $page = $request->route()?->getName();
        if (!in_array($page, self::PAGES, true)) {
            return false;
        }
        if ($model instanceof MasterProject) {
            // Pipeline routes already enforce the department view permissions.
            return in_array($page, ['master-pipeline.index', 'master-pipeline.timeline'], true);
        }

        // These controllers explicitly load the main record via query().
        // Their ordinary queries check ownership before opening an edit
        // wizard or creating missing document slots during a detail request.
        $guarded = match ($page) {
            'eviron.show' => EnvironmentProject::class,
            'ppt-department.show' => PptApplication::class,
            'dgps-survey.show' => DgpsSurvey::class,
            'drone-survey.show' => DroneSurvey::class,
            'ec-compliance.show' => EcCompliance::class,
            default => null,
        };
        $permission = self::VIEW[$model::class] ?? null;
        return $model::class !== $guarded && $permission !== null && $user->can($permission);
    }

    /** Global read access for a specific module's permission. */
    public static function query(string $model, string $permission): Builder
    {
        abort_unless(Auth::user()?->can($permission), 403);
        return $model::withoutGlobalScope(BranchScope::class);
    }
}
