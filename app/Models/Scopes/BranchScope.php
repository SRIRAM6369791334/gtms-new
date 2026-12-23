<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;
use App\Support\BranchRead;
use App\Models\User;

class BranchScope implements Scope
{
    // A wizard may also select one authorised draft outside the normal branch.
    private static function restrictedBranch(User $user): ?int
    {
        if (empty($user->branch_id) || $user->role_id === 1 || $user->hasRole(['Admin', 'Super Admin'])) {
            return null;
        }

        return (int) $user->branch_id;
    }

    public static function matchesBranch(Model $record, User $user): bool
    {
        $branch = self::restrictedBranch($user);

        return $branch === null || (int) $record->branch_id === $branch;
    }

    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::hasUser()) {
            return;
        }

        $user = Auth::user();
        $branch = self::restrictedBranch($user);
        if ($branch !== null && ! BranchRead::allowsRelatedRead($model, $user)) {
            $selected = request()->attributes->get('wizard_record_ids', [])[$model::class] ?? null;
            if (! $selected) {
                $builder->where($model->qualifyColumn('branch_id'), $branch);

                return;
            }
            $builder->where(function ($query) use ($model, $branch, $selected) {
                $query->where($model->qualifyColumn('branch_id'), $branch)
                    ->orWhere($model->getQualifiedKeyName(), $selected);
            });
        }
    }
}
