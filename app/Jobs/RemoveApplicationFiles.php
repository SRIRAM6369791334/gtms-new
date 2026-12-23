<?php

namespace App\Jobs;

use App\Services\ApplicationPurge;
use App\Services\PurgeStorage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Throwable;

class RemoveApplicationFiles implements ShouldQueue
{
    use Queueable;

    public const QUEUE = 'application-deletions';

    public const SIZE = 10;

    public int $tries = 4;

    public int $timeout = 90;

    public array $backoff = [10, 30, 90];

    public function __construct(public string $purgeId)
    {
        $this->onQueue(self::QUEUE);
    }

    // A committed manifest is the source of truth, including when the broker is offline.
    public static function enqueue(string $id, int $delay = 0): void
    {
        try {
            $claimed = DB::table('application_purges')->where('id', $id)
                ->whereNotNull('next_run_at')->whereNull('dispatched_at')
                ->update(['dispatched_at' => now()->addSeconds($delay)]);
            if (! $claimed) {
                return;
            }
            $job = (new self($id))->delay($delay);
            if (! in_array(config('queue.connections.'.config('queue.default').'.driver'), ['database', 'redis'], true)) {
                $job->onConnection('database');
            }
            Bus::dispatch($job);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public static function recover(): void
    {
        $due = DB::table('application_purges')->where('next_run_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('dispatched_at')->orWhere('dispatched_at', '<', now()->subMinutes(5)))
            ->orderBy('next_run_at')->limit(50)->pluck('id');
        foreach ($due as $id) {
            DB::table('application_purges')->where('id', $id)->where('dispatched_at', '<', now()->subMinutes(5))
                ->update(['dispatched_at' => null]);
            self::enqueue($id);
        }
    }

    public function handle(PurgeStorage $storage, ApplicationPurge $purge): void
    {
        $id = $this->purgeId;
        $delay = DB::transaction(function () use ($id, $storage, $purge) {
            $operation = DB::table('application_purges')->where('id', $id);
            $progress = $operation->lockForUpdate()->first();
            if (! $progress || ! $progress->next_run_at || $progress->next_run_at > now()->toDateTimeString()) {
                return null;
            }

            $pending = DB::table('application_file_removals')->where('purge_id', $id);
            $files = (clone $pending)->where('available_at', '<=', now())->orderBy('id')
                ->limit(self::SIZE)->lockForUpdate()->get();
            $references = $purge->sharedPaths($files->pluck('path')->all());
            $done = [];
            $failed = 0;
            foreach ($files as $file) {
                $attempt = $file->attempts + 1;
                $retry = null;
                try {
                    if (isset($references[$file->path])) {
                        $reason = 'Another record now references this path';
                    } elseif (! $storage->unlinkStaged($file)) {
                        $reason = 'Staged file identity changed';
                    } else {
                        $done[] = $file->id;

                        continue;
                    }
                } catch (Throwable $e) {
                    report($e);
                    $reason = 'Storage error';
                    if ($attempt <= 3) {
                        $retry = now()->addSeconds($this->backoff[$attempt - 1]);
                    }
                }
                if (! $retry) {
                    $failed++;
                }
                (clone $pending)->where('id', $file->id)->update([
                    'attempts' => $attempt, 'failure' => $reason, 'available_at' => $retry,
                ]);
            }
            if ($done) {
                (clone $pending)->whereIn('id', $done)->delete();
            }
            $next = $pending->min('available_at');
            $delay = $next ? max(2, Carbon::parse($next)->getTimestamp() - now()->getTimestamp()) : null;
            $operation->update([
                'removed' => $progress->removed + count($done), 'failed' => $progress->failed + $failed,
                'next_run_at' => $delay ? now()->addSeconds($delay) : null,
                'dispatched_at' => null, 'updated_at' => now(),
            ]);

            return $delay;
        });
        if ($delay !== null) {
            self::enqueue($id, $delay);
        }
    }
}
