<?php

namespace App\Support;

use App\Models\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

final class BranchRead
{
    /** Global read access for a specific module's permission. */
    public static function query(string $model, string $permission): Builder
    {
        abort_unless(Auth::user()?->can($permission), 403);
        return $model::withoutGlobalScope(BranchScope::class);
    }
}
