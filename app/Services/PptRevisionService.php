<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\EnvironmentProject;
use App\Models\MasterProject;
use App\Models\MiningApplication;
use App\Models\PipelineMovement;
use App\Models\PptApplication;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * PPT revision loop.
 *
 * After the SEAC / SEIAA Agenda is uploaded, PPT can send the application back
 * to Mining or EC (Environment) for corrections. The SAME records are reopened
 * (no new applications). From Mining the user moves on to PPT or EC; from EC the
 * user moves back to PPT, where the same PPT record continues at the same step.
 * Every move needs a reason and is written to the master pipeline timeline.
 */
class PptRevisionService
{
    public const TARGETS = ['mining', 'environment'];

    /** Environment project and mining plan behind a PPT application. */
    public function chainFor(PptApplication $ppt): array
    {
        $env = $ppt->environmentProject;
        $mining = $env?->miningApplication;
        return [$env, $mining];
    }

    /** Can this PPT application be sent back to Mining / EC at all? */
    public function availableTargets(PptApplication $ppt): array
    {
        [$env, $mining] = $this->chainFor($ppt);
        $out = [];
        if ($mining) $out[] = 'mining';
        if ($env) $out[] = 'environment';
        return $out;
    }

    /**
     * PPT -> Mining / EC.
     * Returns the URL where the reopened record is edited.
     */
    public function sendBack(PptApplication $ppt, string $target, string $reason, int $resumeStep, User $officer): array
    {
        $reason = trim($reason);
        if (!in_array($target, self::TARGETS, true)) {
            throw new InvalidArgumentException('Choose Mining or EC.');
        }
        if ($ppt->isWithRevision()) {
            throw new InvalidArgumentException("{$ppt->application_no} is already with {$ppt->revisionTargetLabel()} for revision.");
        }
        [$env, $mining] = $this->chainFor($ppt);
        $record = $target === 'mining' ? $mining : $env;
        if (!$record) {
            throw new InvalidArgumentException($target === 'mining'
                ? 'No Mining Plan is linked to this PPT application.'
                : 'No Environment Clearance (EC) project is linked to this PPT application.');
        }

        return DB::transaction(function () use ($ppt, $target, $reason, $resumeStep, $officer, $record, $env) {
            $ppt->update([
                'revision_target'      => $target,
                'revision_reason'      => $reason,
                'revision_resume_step' => $resumeStep,
                'revision_count'       => (int) $ppt->revision_count + 1,
                'revision_sent_at'     => now(),
            ]);
            $record->update([
                'revision_ppt_id'    => $ppt->id,
                'revision_reason'    => $reason,
                'revision_opened_at' => now(),
            ]);
            $target === 'mining' ? $this->reopenMining($record) : $this->reopenEnvironment($record);

            $label = $target === 'mining' ? 'Mining Plan' : 'Environment Clearance (EC)';
            $code = $target === 'mining' ? $record->application_no : $record->project_code;
            $this->log(PptApplication::class, $ppt->id, 'revision_sent',
                "Revision #{$ppt->revision_count}: sent to {$label} {$code}. Reason: {$reason}", $officer);
            $this->log($target === 'mining' ? 'mining_application' : EnvironmentProject::class, $record->id, 'revision_opened',
                "Reopened for revision by PPT {$ppt->application_no}. Reason: {$reason}", $officer);

            $this->movement($this->masterFor($ppt, $env, $record), 'ppt', $target, 'Returned_For_Correction', $reason, $officer, 'returned_for_correction', [
                'ppt_application_id' => $ppt->id,
                'revision_no'        => $ppt->revision_count,
            ]);

            return [
                'url'     => $target === 'mining'
                    ? route('newapplication', ['resume' => $record->id, 'step' => 1])
                    : route('eviron.show', $record->id),
                'message' => "{$ppt->application_no} sent to {$label} {$code} for revision.",
                'target'  => $target === 'mining' ? 'Mining Plan' : 'EC',
            ];
        });
    }

    /**
     * Mining -> PPT, or Mining -> EC (the EC project then moves on to PPT).
     */
    public function moveFromMining(MiningApplication $mining, string $to, string $notes, User $officer): array
    {
        $notes = trim($notes);
        $ppt = $mining->revisionPpt;
        if (!$ppt) {
            throw new InvalidArgumentException('This Mining Plan has no open PPT revision.');
        }
        if (!in_array($to, ['ppt', 'environment'], true)) {
            throw new InvalidArgumentException('Choose PPT or EC.');
        }
        $env = $ppt->environmentProject;
        if ($to === 'environment' && !$env) {
            throw new InvalidArgumentException('No Environment Clearance (EC) project is linked to this application.');
        }
        $mining->loadMissing('documents');
        if ((string) $mining->stage !== '6.4' || !$mining->isReadyForApproval()) {
            throw new InvalidArgumentException("The edited Mining Plan {$mining->application_no} must pass the stages again: 6.2 Validate, 6.3 Approve and 6.4 Reports (now at {$mining->stage}).");
        }

        return DB::transaction(function () use ($mining, $to, $notes, $officer, $ppt, $env) {
            $mining->update(['revision_ppt_id' => null, 'revision_reason' => null, 'revision_opened_at' => null]);
            $master = $this->masterFor($ppt, $env, $mining);

            if ($to === 'environment') {
                $env->update(['revision_ppt_id' => $ppt->id, 'revision_reason' => $notes, 'revision_opened_at' => now()]);
                $this->reopenEnvironment($env);
                $ppt->update(['revision_target' => 'environment']);
                $this->log('mining_application', $mining->id, 'revision_moved_to_ec', "Revision done; moved to EC {$env->project_code}. Notes: {$notes}", $officer);
                $this->log(EnvironmentProject::class, $env->id, 'revision_opened', "Reopened for revision from Mining {$mining->application_no} (PPT {$ppt->application_no}). Notes: {$notes}", $officer);
                $this->log(PptApplication::class, $ppt->id, 'revision_progress', "Mining {$mining->application_no} revised and moved to EC {$env->project_code}.", $officer);
                $this->movement($master, 'mining', 'environment', 'Revision_Transfer', $notes, $officer, 'returned_for_correction', ['ppt_application_id' => $ppt->id]);
                return ['url' => route('eviron.show', $env->id), 'message' => "Mining Plan revised and moved to EC {$env->project_code}.", 'target' => 'EC'];
            }

            return $this->backToPpt($ppt, $master, 'mining', $notes, $officer, "Mining {$mining->application_no}");
        });
    }

    /** EC -> PPT. */
    public function moveFromEnvironment(EnvironmentProject $env, string $notes, User $officer): array
    {
        $notes = trim($notes);
        $ppt = $env->revisionPpt;
        if (!$ppt) {
            throw new InvalidArgumentException('This EC project has no open PPT revision.');
        }
        if (\App\Http\Controllers\EnverionsoneController::processStageFor($env->status) < 5) {
            throw new InvalidArgumentException("The edited EC {$env->project_code} must pass the stages again: 6.2 Validate, 6.3 Approve and 6.4 Generate Reports.");
        }
        return DB::transaction(function () use ($env, $notes, $officer, $ppt) {
            $env->update(['revision_ppt_id' => null, 'revision_reason' => null, 'revision_opened_at' => null]);
            $this->log(EnvironmentProject::class, $env->id, 'revision_moved_to_ppt', "Revision done; moved back to PPT {$ppt->application_no}. Notes: {$notes}", $officer);
            return $this->backToPpt($ppt, $this->masterFor($ppt, $env, $env), 'environment', $notes, $officer, "EC {$env->project_code}");
        });
    }

    private function backToPpt(PptApplication $ppt, ?MasterProject $master, string $from, string $notes, User $officer, string $fromLabel): array
    {
        $step = max(1, min(7, (int) ($ppt->revision_resume_step ?: 4)));
        $ppt->update(['revision_target' => null, 'revision_reason' => null]);
        $this->log(PptApplication::class, $ppt->id, 'revision_returned', "Revision #{$ppt->revision_count} completed by {$fromLabel}; back with PPT. Notes: {$notes}", $officer);
        $this->movement($master, $from, 'ppt', 'Resubmitted_Fix', $notes, $officer, 'in_progress', ['ppt_application_id' => $ppt->id]);
        return [
            'url'     => route('ppt-department.step', ['step' => $step, 'resume' => $ppt->id]),
            'message' => "Moved back to PPT {$ppt->application_no}. Continue from step {$step}.",
            'target'  => 'PPT',
        ];
    }

    /** A reopened Mining Plan goes through 6.2 - 6.4 again (files are kept, they need validating again). */
    private function reopenMining(MiningApplication $m): void
    {
        $m->update(['stage' => '6.2', 'status' => 'scrutiny']);
        \App\Models\MiningDocument::where('mining_application_id', $m->id)
            ->whereIn('status', ['validated', 'approved'])
            ->update(['status' => 'uploaded']);
    }

    /** A reopened EC project goes through 6.2 - 6.4 again. */
    private function reopenEnvironment(EnvironmentProject $e): void
    {
        $e->update(['status' => 'validation']);
        \App\Models\EnvironmentDocument::where('environment_project_id', $e->id)
            ->whereIn('status', ['validated', 'approved'])
            ->update(['status' => 'uploaded']);
    }

    private function masterFor(PptApplication $ppt, ?EnvironmentProject $env, $record): ?MasterProject
    {
        $id = $ppt->master_project_id ?: ($env?->master_project_id ?: ($record->master_project_id ?? null));
        return $id ? MasterProject::find($id) : null;
    }

    private function movement(?MasterProject $master, string $from, string $to, string $type, string $reason, User $officer, string $pipelineStatus, array $meta): void
    {
        if (!$master) {
            return;
        }
        $master->current_stage = $to;
        $master->pipeline_status = $pipelineStatus;
        $master->save();
        PipelineMovement::create([
            'master_project_id' => $master->id,
            'from_department'   => $from,
            'to_department'     => $to,
            'action_type'       => $type,
            'priority'          => 'normal',
            'mistake_category'  => $type === 'Returned_For_Correction' ? 'SEAC / SEIAA revision' : null,
            'reason'            => $reason,
            'officer_id'        => $officer->id,
            'officer_name'      => $officer->name,
            'metadata'          => $meta + ['source' => 'ppt_revision_loop', 'at' => now()->toIso8601String()],
        ]);
    }

    private function log(string $type, int $id, string $action, string $description, User $officer): void
    {
        ActivityLog::create([
            'loggable_type' => $type,
            'loggable_id'   => $id,
            'action'        => $action,
            'description'   => $description,
            'user_id'       => $officer->id,
            'created_at'    => now(),
        ]);
    }
}
