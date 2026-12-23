<?php

namespace App\Services;

use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MiningReplacement
{
    // All three creation paths and a concurrent Restore serialize on the same lease.
    public function create(array $attributes): MiningApplication
    {
        $leaseId = $attributes['lease_application_id'] ?? null;
        if (!$leaseId || !empty($attributes['parent_plan_id'])) {
            return $this->insertWithAvailableNumber($attributes);
        }

        return DB::transaction(function () use ($attributes, $leaseId) {
            $lease = LeaseApplication::lockForUpdate()->findOrFail($leaseId);
            if ($lease->customer_id && ($attributes['customer_id'] ?? null) != $lease->customer_id) {
                throw ValidationException::withMessages(['lease_application_id'=>'The customer must match the selected lease.']);
            }
            $active = $this->active($leaseId);
            if ($active) {
                throw ValidationException::withMessages(['lease_application_id'=>"This lease already has an active mining plan ($active->application_no)."]);
            }

            $previous = $this->previous($leaseId);
            $new = $this->insertWithAvailableNumber($attributes);
            if ($previous && $lease->master_project_id) {
                // Remove only pointers to the old trashed chain. Keep its source IDs for the purge preview.
                $master = DB::table('master_projects')->where('id',$lease->master_project_id)
                    ->where('lease_application_id',$leaseId)->lockForUpdate()->first();
                if ($master && (!$master->mining_application_id || $master->mining_application_id == $previous->record_id)) {
                    $links = ['mining_application_id'=>$new->id, 'current_stage'=>'mining', 'pipeline_status'=>'in_progress', 'current_stage_record_id'=>$new->id, 'completed_at'=>null];
                    $old = DB::table('application_trash_events')->where('batch',$previous->batch)->where('in_trash',true)->get();
                    foreach (['environment'=>'environment_project_id','ppt'=>'ppt_application_id','dgps'=>'dgps_survey_id','drone'=>'drone_survey_id'] as $type=>$field) {
                        if ($master->$field && $old->where('module',$type)->contains('record_id',$master->$field)) {
                            $links[$field] = null;
                        }
                    }
                    DB::table('master_projects')->where('id',$master->id)->update($links);
                }
            }
            return $new;
        }, 3);
    }

    private function insertWithAvailableNumber(array $attributes): MiningApplication
    {
        $preferred = $attributes['application_no'] ?? '';
        if (!preg_match('/^(MP-\d{4}-)(\d{4,})$/D', $preferred, $parts)) {
            return MiningApplication::create($attributes);
        }

        $sequence = (int) $parts[2];
        // The unique index spans every branch and includes records in Trash.
        // Read numbers only, in batches so long occupied runs don't cost a query per row.
        while (true) {
            $candidates = [];
            for ($i = 0; $i < 64; $i++) {
                $candidates[] = $parts[1] . str_pad((string) $sequence++, 4, '0', STR_PAD_LEFT);
            }
            $taken = DB::table('mining_applications')->useWritePdo()
                ->whereIn('application_no', $candidates)->pluck('application_no')->all();

            foreach (array_diff($candidates, $taken) as $number) {
                $attributes['application_no'] = $number;
                try {
                    return MiningApplication::create($attributes);
                } catch (UniqueConstraintViolationException $e) {
                    // Another request may have claimed this number after the lookup.
                    // Never retry an unrelated constraint (e.g. an invoice created on save).
                    $detail = $e->errorInfo[2] ?? '';
                    if (!str_contains($detail, 'mining_applications_application_no_unique')
                        && !str_contains($detail, 'UNIQUE constraint failed: mining_applications.application_no')) {
                        throw $e;
                    }
                }
            }
        }
    }

    public function active(int $leaseId): ?object
    {
        return DB::table('mining_applications')->where('lease_application_id', $leaseId)
            ->whereNull('parent_plan_id')->whereNull('deleted_at')->lockForUpdate()->first();
    }

    private function previous(int $leaseId): ?object
    {
        return DB::table('application_trash_events as event')
            ->join('mining_applications as prior','prior.id','=','event.record_id')
            ->where('event.module','mining')->where('event.in_trash',true)
            ->where('prior.lease_application_id',$leaseId)->whereNull('prior.parent_plan_id')
            ->whereNotNull('prior.deleted_at')->orderByDesc('event.id')
            ->first(['event.record_id','event.batch','event.reference']);
    }

    public function review(MiningApplication $new): ?array
    {
        if (!$new->wasRecentlyCreated || !$new->lease_application_id || $new->parent_plan_id || !auth()->user()?->hasRole('Super Admin')) return null;

        $old = $this->previous($new->lease_application_id);
        if (!$old) return null;
        return [
            'old'=>$old->reference, 'new'=>$new->application_no,
            'url'=>route('trash.preview',['mining',$old->record_id,'purge','replacement'=>$new->id]),
        ];
    }
}
