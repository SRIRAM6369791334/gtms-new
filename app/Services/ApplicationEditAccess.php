<?php

namespace App\Services;

use App\Models\User;
use App\Support\CompletedEdit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ApplicationEditAccess
{
    public const STAGES = ['status', 'survey_status', 'stage', 'b1_stage', 'revision_ppt_id', 'revision_target', 'revision_resume_step', 'submitted_at', 'branch_id'];

    public static function eligible(string $module, Model $app): bool
    {
        if ($app->trashed()) {
            return false;
        }

        return match ($module) {
            'environment' => ! $app->is_intake_draft && ! $app->revision_ppt_id,
            'mining' => ! $app->revision_ppt_id && ($app->isCompleted() || ! in_array($app->status, [null, 'draft', 'revision_required'], true)),
            // After a revision the PPT wizard must still resume at the requested step.
            'ppt' => $app->isCompleted() || (! $app->revision_target && ! $app->revision_resume_step
                && filled($app->status) && ! in_array($app->status, ['draft', 'revision_required'], true)),
            'dgps','drone' => filled($app->survey_status) && $app->survey_status !== 'draft',
            'nabet' => (bool) $app->submitted_at && $app->status !== 'draft',
            default => filled($app->status) && ! in_array($app->status, ['draft', 'revision_required'], true),
        };
    }

    // Temporary grants never unlock a full intake wizard (including its payment steps).
    public static function guardIntake(string $module, ?Model $app, string $back): void
    {
        if ($app && self::eligible($module, $app)) {
            CompletedEdit::guard(true, $back, 'This application has been submitted. Use Edit on the application after a Super Admin grants access.');
        }
    }

    public static function stage(Model $app): string
    {
        return hash('sha256', json_encode(array_map(fn ($field) => $app->getRawOriginal($field), self::STAGES), JSON_THROW_ON_ERROR));
    }

    public static function manager(): bool
    {
        return (int) auth()->user()?->status === 1 && auth()->user()->hasRole('Super Admin');
    }

    public static function permission(string $module): string
    {
        return ($module === 'lease' ? 'application' : $module).'.view';
    }

    private static function branch(string $module, Model $app): ?int
    {
        if ($module === 'ec_certificate') {
            return $app->environmentProject?->branch_id ?? $app->leaseApplication?->branch_id ?? $app->customer?->branch_id;
        }

        return $app->branch_id;
    }

    private static function matches(User $user, string $module, ?int $branch): bool
    {
        return (int) $user->status === 1 && ! $user->hasRole(['Super Admin', 'Admin'])
            && ($module === 'nabet' || ! $user->branch_id || (int) $user->branch_id === $branch)
            && $user->can(self::permission($module));
    }

    public static function candidates(string $module, Model $app)
    {
        $branch = self::branch($module, $app);

        return User::where('status', 1)->with(['roles.permissions', 'permissions'])
            ->orderBy('name')->get(['id', 'name', 'user_code', 'email', 'branch_id', 'status', 'role_id'])
            ->filter(fn ($user) => self::matches($user, $module, $branch));
    }

    private static function open(string $module)
    {
        return DB::table('application_edit_grants')->where('module', $module)
            ->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    // One query for the user's grants for a whole directory, including pagination redraws.
    public static function button(string $module, Model $app): ?array
    {
        if (! self::eligible($module, $app)) {
            return null;
        }
        $admin = self::manager();
        $key = 'edit_access.'.$module.'.'.auth()->id();
        $cache = request()->attributes;
        if (! $cache->has($key)) {
            $cache->set($key, self::open($module)->when(! $admin, fn ($q) => $q->where('user_id', auth()->id()))
                ->get(['id', 'application_id', 'expires_at', 'stage_key'])->keyBy('application_id'));
        }
        $grant = $cache->get($key)->get($app->id);
        if ($grant && $grant->stage_key !== self::stage($app)) {
            $grant = null;
        }
        if (! $admin && (! $grant || ! self::matches(auth()->user(), $module, self::branch($module, $app)))) {
            return null;
        }

        return ['url' => $admin ? route('corrections.manage', [$module, $app->id]) : route('corrections.wizard', [$module, $app->id, 1, 'grant' => $grant->id]),
            'label' => $admin ? ($grant ? 'Manage access' : 'Grant Edit Access') : 'Edit',
            'until' => $grant ? Carbon::parse($grant->expires_at)->timestamp : null, 'admin' => $admin];
    }

    // Only existing post-approval checks and forward transfers are delegated.
    // The application itself is never reopened for approval or rejection.
    public static function workflowStage(string $module, Model $app): bool
    {
        return self::eligible($module, $app) && match ($module) {
            'lease' => $app->status === 'approved',
            'mining' => (string) $app->stage === '6.4' && $app->status === 'approved',
            'environment' => in_array($app->status, ['reported', 'archived'], true)
                || $app->ppt_stage_1_id || $app->ppt_stage_2_id
                || in_array($app->b1_stage, ['sc1_ppt_review', 'sc2_prep', 'sc2_ppt_review', 'completed'], true)
                || $app->ecCertificates()->where('status', 'active')->exists(),
            'ppt' => $app->isCompleted(),
            'ec_certificate' => $app->status === 'active',
            'dgps', 'nabet' => true,
            default => false,
        };
    }

    // Display only. POST requests independently lock and check the current grant.
    public static function workflowButton(string $module, Model $app): bool
    {
        return ! self::manager() && self::button($module, $app) !== null && self::workflowStage($module, $app);
    }

    public static function reviewable(string $module, Model $document): bool
    {
        if (blank($document->file_path) || (array_key_exists('is_current', $document->getAttributes()) && ! $document->is_current)) {
            return false;
        }

        return $module === 'nabet'
            ? $document->section !== 'invoice_doc' && $document->scrutiny_status === 'pending'
            : $document->status === 'uploaded';
    }

    public static function record(string $module, int $id): Model
    {
        abort_unless(isset(ApplicationTrash::TYPES[$module]), 404);
        $class = ApplicationTrash::TYPES[$module][0];
        $app = $class::lockForUpdate()->findOrFail($id);
        abort_unless(self::eligible($module, $app), 409, 'This application is not available for corrections.');

        return $app;
    }

    public static function current(string $module, Model $app): ?object
    {
        return self::open($module)->where('application_id', $app->id)->lockForUpdate()->first();
    }

    public static function authorizeUser(string $module, Model $app): object
    {
        $grant = self::current($module, $app);
        abort_unless($grant && (int) $grant->user_id === (int) auth()->id()
            && $grant->stage_key === self::stage($app)
            && self::matches(auth()->user(), $module, self::branch($module, $app)), 403, 'Edit access has ended or is unavailable.');

        return $grant;
    }

    public static function log(object $grant, string $action, array $changes = []): void
    {
        DB::table('application_edit_history')->insert([
            'grant_id' => $grant->id, 'actor_id' => auth()->id(), 'action' => $action,
            'expires_at' => $grant->expires_at, 'changes' => $changes ? encrypt($changes) : null, 'created_at' => now(),
        ]);
    }

    public static function revoke(object $grant, string $reason): void
    {
        $changed = DB::table('application_edit_grants')->where('id', $grant->id)->whereNull('revoked_at')
            ->update(['revoked_by' => auth()->id(), 'revoked_at' => now(), 'updated_at' => now(), 'draft' => null, 'draft_base' => null]);
        if ($changed) {
            self::log($grant, $reason);
        }
    }

    public static function invalidate(string $module, Model $app): void
    {
        if ($grant = self::current($module, $app)) {
            self::revoke($grant, $app->trashed() ? 'Moved to Trash' : 'Stage changed');
        }
    }

    private static function durationMinutes(string $duration): int
    {
        // Bare numbers retain the original API's meaning (minutes).
        $minutes = 0;
        if (preg_match('/^(\d{1,6})\s*(?:m|min|mins|minutes?)?$/iD', $duration, $parts)) {
            $minutes = (int) $parts[1];
        } elseif (preg_match('/^(\d{1,5})\s*(?:h|hr|hrs|hours?)(?:\s*(\d{1,2})\s*(?:m|min|mins|minutes?))?$/iD', $duration, $parts)) {
            $extra = (int) ($parts[2] ?? 0);
            if ($extra < 60) {
                $minutes = (int) $parts[1] * 60 + $extra;
            }
        }
        if ($minutes < 1) {
            throw ValidationException::withMessages(['duration' => 'Enter a positive duration such as 30 min, 1 hour or 1h 30m.']);
        }

        return $minutes;
    }

    public static function set(string $module, Model $app, array $data): void
    {
        $grant = self::current($module, $app);
        $action = $data['action'];
        if ($action === 'grant') {
            abort_if($grant, 409, 'An active grant already exists. Reopen this window to manage it.');
            $target = User::lockForUpdate()->findOrFail($data['user_id']);
            abort_unless(self::matches($target, $module, self::branch($module, $app)), 403, 'The user needs active access to this module and branch.');
        } else {
            abort_unless($grant && $grant->id == $data['grant_id'], 409, 'This grant is no longer active.');
            if ($action === 'revoke') {
                self::revoke($grant, 'Revoked');

                return;
            }
            abort_unless($grant->stage_key === self::stage($app), 409, 'Application stage changed. Revoke this grant first.');
        }

        $expiry = $data['duration'] === 'custom'
            ? Carbon::createFromFormat('Y-m-d\TH:i', $data['until'])->startOfMinute()
            : ($grant ? Carbon::parse($grant->expires_at) : now())->addMinutes(self::durationMinutes($data['duration']));
        if ($expiry->lte($grant ? Carbon::parse($grant->expires_at) : now())) {
            throw ValidationException::withMessages(['until' => 'Choose a later expiry time.']);
        }
        $row = ['expires_at' => $expiry->toDateTimeString(), 'updated_at' => now()];
        if ($grant) {
            DB::table('application_edit_grants')->where('id', $grant->id)->update($row);
            $grant->expires_at = $row['expires_at'];
            self::log($grant, 'Extended');
        } else {
            $id = DB::table('application_edit_grants')->insertGetId($row + [
                'module' => $module, 'application_id' => $app->id, 'user_id' => $target->id, 'granted_by' => auth()->id(),
                'stage_key' => self::stage($app), 'created_at' => now(),
            ]);
            self::log((object) ($row + ['id' => $id]), 'Granted');
        }
    }
}
