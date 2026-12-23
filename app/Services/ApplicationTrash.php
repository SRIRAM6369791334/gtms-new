<?php

namespace App\Services;

use App\Jobs\RemoveApplicationFiles;
use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCertificate;
use App\Models\EcCompliance;
use App\Models\EnvironmentProject;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\Nabet\NabetApplication;
use App\Models\PptApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ApplicationTrash
{
    public const TYPES = [
        'lease' => [LeaseApplication::class, 'Lease', 'application_no'],
        'mining' => [MiningApplication::class, 'Mining', 'application_no'],
        'environment' => [EnvironmentProject::class, 'Environment', 'project_code'],
        'ppt' => [PptApplication::class, 'PPT', 'application_no'],
        'ec_certificate' => [EcCertificate::class, 'EC Certificate', 'ec_ref_no'],
        'ec_compliance' => [EcCompliance::class, 'EC Compliance', 'compliance_no'],
        'dgps' => [DgpsSurvey::class, 'DGPS', 'survey_no'],
        'drone' => [DroneSurvey::class, 'Drone', 'survey_no'],
        'nabet' => [NabetApplication::class, 'NABET', 'application_no'],
    ];

    // Follow source IDs only, never infer ownership from customer or stage order.
    private const CHILDREN = [
        'lease' => ['lease_application_id' => ['mining', 'environment', 'ec_certificate', 'dgps', 'drone']],
        'mining' => ['parent_plan_id' => ['mining'], 'mining_application_id' => ['environment', 'dgps', 'drone']],
        'environment' => ['environment_project_id' => ['ppt', 'ec_certificate', 'ec_compliance', 'dgps', 'drone']],
        'ec_certificate' => ['ec_certificate_id' => ['ec_compliance', 'dgps', 'drone']],
        'dgps' => ['dgps_survey_id' => ['drone']],
    ];

    private const PIPELINE = [
        'lease' => 'lease_application_id', 'mining' => 'mining_application_id', 'environment' => 'environment_project_id',
        'ppt' => 'ppt_application_id', 'dgps' => 'dgps_survey_id', 'drone' => 'drone_survey_id',
    ];

    // A master may record a forward transfer without the target storing a direct parent ID.
    private function forwarded(string $key, $model, array &$blocks): array
    {
        if (! isset(self::PIPELINE[$key])) {
            return [];
        }
        $children = [];
        $stages = ['dgps' => 'survey_dgps', 'drone' => 'survey_drone'];
        $aliases = array_flip($stages);
        $masters = DB::table('master_projects')->where(self::PIPELINE[$key], $model->id)->lockForUpdate()->get();
        foreach ($masters as $master) {
            $targets = DB::table('pipeline_movements')->where('master_project_id', $master->id)
                ->where('action_type', 'Forward_Transfer')->whereIn('from_department', [$key, $stages[$key] ?? $key])
                ->orderBy('id')->lockForUpdate()->pluck('to_department');
            foreach ($targets as $stage) {
                $child = $aliases[$stage] ?? $stage;
                if (! isset(self::PIPELINE[$child]) || $child === $key || $child === 'lease') {
                    continue;
                }
                $id = $master->{self::PIPELINE[$child]};
                if (! $id) {
                    continue;
                }
                $class = self::TYPES[$child][0];
                $target = $class::withTrashed()->lockForUpdate()->findOrFail($id);
                // Never traverse a transfer back to a record already identified as the source.
                if ($model->{self::PIPELINE[$child]} == $id) {
                    continue;
                }
                $parent = $target->{self::PIPELINE[$key]};
                if (($parent && $parent != $model->id) || ($target->master_project_id && $target->master_project_id != $master->id)
                    || ($target->customer_id && $model->customer_id && $target->customer_id != $model->customer_id)) {
                    $blocks[] = "Conflicting project link for $child #$id.";

                    continue;
                }
                $children[] = [$child, $id];
            }
        }

        return $children;
    }

    public function authorize(): void
    {
        abort_unless(auth()->user()?->hasRole('Super Admin'), 403);
    }

    public function events()
    {
        return DB::table('application_trash_events');
    }

    private function activeEvent($type, $id)
    {
        return $this->events()->where(['module' => $type, 'record_id' => $id, 'in_trash' => true])->first();
    }

    // Look across the whole deletion group, even when Restore was opened on a child.
    public function replacements(array $batches): array
    {
        if (!$batches) return [];
        return DB::table('application_trash_events as event')
            ->join('mining_applications as old', 'old.id', '=', 'event.record_id')
            ->join('mining_applications as current_plan', 'current_plan.lease_application_id', '=', 'old.lease_application_id')
            ->whereIn('event.batch',$batches)->where('event.module','mining')->where('event.in_trash',true)
            ->whereNull('old.parent_plan_id')->whereNotNull('old.deleted_at')
            ->whereNull('current_plan.parent_plan_id')->whereNull('current_plan.deleted_at')
            ->whereColumn('current_plan.id','<>','old.id')
            ->pluck('current_plan.application_no','event.batch')->all();
    }

    public function plan(string $type, int $id, string $action): array
    {
        $this->authorize();
        abort_unless(isset(self::TYPES[$type]) && in_array($action, ['trash', 'restore', 'purge'], true), 404);
        $root = $this->activeEvent($type, $id);
        abort_if(($action === 'trash') === (bool) $root, 409, 'Application state changed. Refresh the list.');
        $queue = [[$type, $id]];
        if ($action === 'restore') {
            $queue = [];
            foreach ($this->events()->where('batch', $root->batch)->where('in_trash', true)->orderBy('id')->get() as $entry) {
                $queue[] = [$entry->module, $entry->record_id];
            }
        }
        // Replacing the master link can detach transfers that had no direct parent ID.
        // Only the original mining root owns the entire batch, never one of its children.
        if ($action === 'purge' && $type === 'mining') {
            $batch = $this->events()->where('batch', $root->batch)->orderBy('id')->get();
            if ($batch->first()->id === $root->id) {
                foreach ($batch->where('in_trash', true) as $entry) {
                    $queue[] = [$entry->module, $entry->record_id];
                }
            }
        }
        $rows = $seen = $blocks = [];
        $owner = null;
        while ($queue) {
            [$key,$pk] = array_shift($queue);
            $code = "$key:$pk";
            if (isset($seen[$code])) {
                continue;
            }
            $seen[$code] = true;
            [$class,$label,$field] = self::TYPES[$key];
            $model = $class::withTrashed()->lockForUpdate()->findOrFail($pk);
            $owner ??= $model->customer_id;
            if ($owner && $model->customer_id && $owner != $model->customer_id) {
                $blocks[] = "Customer mismatch for $label #$pk. Review this link first.";
            }
            $entry = $this->activeEvent($key, $pk);
            $status = $model->getRawOriginal(in_array($key, ['dgps', 'drone']) ? 'survey_status' : 'status');
            $ref = $model->$field ?: "$label #$pk";
            if ($action === 'purge') {
                if (! $model->trashed() || ! $entry || $entry->status !== $status) {
                    $blocks[] = "$label $ref must be in Trash with its original status unchanged.";
                }
            } elseif ($action === 'restore') {
                abort_unless($model->trashed() && $entry?->batch === $root->batch, 409);
                if ($key === 'mining' && $model->lease_application_id && ! $model->parent_plan_id) {
                    $lease = LeaseApplication::withTrashed()->lockForUpdate()->find($model->lease_application_id);
                    $active = app(MiningReplacement::class)->active($model->lease_application_id);
                    if ($active) {
                        $number = $active->application_no ?: '#'.$active->id;
                        $blocks[] = "Mining plan $number is active for this lease. The previous group cannot be restored.";
                    }
                    if (! $lease || ($lease->trashed() && ! isset($seen["lease:$lease->id"]))) {
                        $blocks[] = 'Restore the original lease before restoring its mining plan.';
                    }
                }
            } elseif ($model->trashed()) {
                abort_if($code === "$type:$id", 409);
                // Traverse previously trashed intermediates without changing their batch.
            } else {
                abort_if($entry !== null, 409);
            }
            if ($action !== 'trash' || ! $model->trashed()) {
                $rows[$code] = ['module' => $key, 'record_id' => (int) $pk, 'reference' => $ref, 'status' => $status,
                    'batch' => $entry?->batch, 'version' => $model->getRawOriginal('updated_at')];
            }
            if ($action === 'restore') {
                continue;
            }
            foreach ($this->forwarded($key, $model, $blocks) as $pair) {
                $queue[] = $pair;
            }
            foreach (self::CHILDREN[$key] ?? [] as $column => $children) {
                foreach ($children as $child) {
                    $childClass = self::TYPES[$child][0];
                    $table = (new $childClass)->getTable();
                    foreach (DB::table($table)->where($column, $pk)->orderBy('id')->lockForUpdate()->pluck('id') as $childId) {
                        $queue[] = [$child, $childId];
                    }
                }
            }
        }
        $impact = [];
        if ($action === 'purge' && ! $blocks) {
            $impact = app(ApplicationPurge::class)->inspect($rows, $blocks);
        }
        $token = hash('sha256', json_encode([$action, $rows, $impact, $blocks], JSON_THROW_ON_ERROR));

        return compact('rows', 'blocks', 'impact', 'token');
    }

    public function apply(string $type, int $id, string $action, array $input): void
    {
        $storage = app(PurgeStorage::class);
        $purgeId = $action === 'purge' ? (string) Str::uuid() : null;
        try {
            DB::transaction(function () use ($type, $id, $action, $input, $purgeId, $storage) {
                $plan = $this->plan($type, $id, $action);
                abort_if($plan['blocks'] || ! hash_equals($plan['token'], $input['token']), 409, 'Impact changed. Please preview again.');
                $batch = (string) Str::uuid();
                if ($action === 'purge') {
                    app(ApplicationPurge::class)->remove($plan['impact']);
                }
                foreach ($plan['rows'] as $row) {
                    $class = self::TYPES[$row['module']][0];
                    $model = $class::withTrashed()->findOrFail($row['record_id']);
                    $event = $row;
                    unset($event['version']);
                    $event['batch'] ??= $batch;
                    $event['purge_id'] = $purgeId;
                    if ($action !== 'trash') {
                        $updated = $this->events()->where(['module' => $row['module'], 'record_id' => $row['record_id'],
                            'batch' => $event['batch'], 'in_trash' => true])->update(['in_trash' => false]);
                        abort_unless($updated === 1, 409);
                    }
                    $this->events()->insert($event + ['action' => $action, 'actor_id' => auth()->id(),
                        'in_trash' => $action === 'trash', 'reason' => $input['reason'], 'created_at' => now()]);
                    if ($action !== 'purge') {
                        abort_unless($action === 'trash' ? $model->delete() : $model->restoreQuietly(), 409);
                    }
                }
                if ($action === 'purge') {
                    foreach (array_reverse($plan['rows']) as $row) {
                        $class = self::TYPES[$row['module']][0];
                        abort_unless($class::onlyTrashed()->findOrFail($row['record_id'])->forceDelete(), 409);
                    }

                    $files = $plan['impact']['files'];
                    DB::afterRollBack(fn () => $storage->undo());
                    $available = count(array_filter($files));
                    DB::table('application_purges')->insert([
                        'id' => $purgeId, 'total' => count($files), 'missing' => count($files) - $available,
                        'next_run_at' => $available ? now() : null, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                    $entries = $storage->stage($files, $purgeId);
                    DB::afterCommit(fn () => $storage->forgetJournal());
                    foreach (array_chunk($entries, 100) as $chunk) {
                        DB::table('application_file_removals')->insert($chunk);
                    }
                    if ($entries) {
                        DB::afterCommit(fn () => RemoveApplicationFiles::enqueue($purgeId));
                    }
                }
            }, $purgeId ? 1 : 3);
        } catch (\Throwable $error) {
            $storage->undo();
            throw $error;
        }
    }
}
