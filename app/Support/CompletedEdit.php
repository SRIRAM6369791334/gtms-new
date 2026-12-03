<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Auth;

/**
 * One rule for every module: a completed application is locked for staff and
 * only a Super Admin may open and edit it (the status stays as it is).
 */
class CompletedEdit
{
    public const LOCKED_MESSAGE = 'This application is completed and locked. Ask a Super Admin to make corrections.';

    /**
     * Only the top admin role may edit a completed application. The app treats
     * "Super Admin" and "Admin" as the same top level (see RolesController).
     */
    public static function allowed($user = null): bool
    {
        $user = $user ?: Auth::user();
        return (bool) ($user && ($user->hasRole('Super Admin') || $user->hasRole('Admin')));
    }

    /**
     * Stop (redirect, or JSON for ajax) when a completed record is touched by
     * anyone but a Super Admin. Returns normally when editing is allowed.
     */
    public static function guard(bool $isCompleted, string $backUrl, ?string $message = null): void
    {
        if (!$isCompleted || self::allowed()) {
            return;
        }
        $message = $message ?: self::LOCKED_MESSAGE;
        $request = request();
        if ($request->ajax() || $request->wantsJson()) {
            throw new HttpResponseException(response()->json(['status' => 0, 'success' => false, 'message' => $message], 403));
        }
        throw new HttpResponseException(redirect($backUrl)->with('error', $message));
    }

    /** True when the current user is a Super Admin editing a completed record. */
    public static function isOverride(bool $isCompleted): bool
    {
        return $isCompleted && self::allowed();
    }

    /** Activity-log line for a Super Admin correction of a completed record. */
    public static function audit($model, string $label, string $what = 'edited', ?string $type = null): void
    {
        ActivityLog::create([
            'loggable_type' => $type ?: get_class($model),
            'loggable_id'   => $model->getKey(),
            'user_id'       => Auth::id(),
            'action'        => 'super_admin_edit',
            'description'   => "Super Admin {$what} completed {$label} (status unchanged).",
            'ip_address'    => request()->ip(),
            'user_agent'    => substr((string) request()->userAgent(), 0, 255),
            'created_at'    => now(),
        ]);
    }
}
