<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Move files out of their published paths without reading or copying their bytes.
 * Workers can only unlink the randomly named staged copy, never a reused upload URL.
 */
class PurgeStorage
{
    private array $moved = [];

    private ?string $journal = null;

    private function directory(): string
    {
        // Docker uploads are a separate bind mount. Nginx denies this subtree.
        return config('queue.purge_upload_mount')
            ? public_path('uploads/.gtms-purges')
            : storage_path('app/private/application-purges');
    }

    public function identity(string $path): ?string
    {
        if (! str_starts_with($path, 'uploads/') || str_contains($path, '..') ||
            str_contains($path, '//') || str_contains($path, '/.') || strpbrk($path, "\\:\0") !== false) {
            throw new RuntimeException('Invalid upload path.');
        }
        if (! is_readable(public_path('uploads'))) {
            throw new RuntimeException('Uploads volume unavailable.');
        }
        $file = public_path($path);
        clearstatcache(true, $file);
        if (is_link($file)) {
            throw new RuntimeException('Linked upload.');
        }
        if (! file_exists($file)) {
            return null;
        }

        return $this->fingerprint($file);
    }

    private function fingerprint(string $file): string
    {
        clearstatcache(true, $file);
        if (! is_file($file) || realpath($file) !== str_replace('/', DIRECTORY_SEPARATOR, $file)) {
            throw new RuntimeException('Unexpected file location.');
        }
        $stat = stat($file);

        return implode(':', [$stat['dev'], $stat['ino'], $stat['size'], $stat['mtime']]);
    }

    public function stage(array $files, string $purgeId): array
    {
        if (! $files) {
            return [];
        }
        $dir = $this->directory();
        File::ensureDirectoryExists($dir, 0700);
        if (realpath($dir) !== str_replace('/', DIRECTORY_SEPARATOR, $dir)) {
            throw new RuntimeException('Invalid staging directory.');
        }
        $device = stat($dir)['dev'];
        // A crash between an atomic rename and SQL commit must not lose the mapping.
        $mapping = [];
        foreach (array_filter($files) as $path => $identity) {
            $mapping[(string) Str::uuid()] = [$path, $identity];
        }
        if ($mapping) {
            $journals = storage_path('app/private/purge-journals');
            File::ensureDirectoryExists($journals, 0700);
            $this->journal = $journals.DIRECTORY_SEPARATOR.$purgeId.'.pending';
            $payload = Crypt::encryptString(json_encode([$purgeId, $mapping], JSON_THROW_ON_ERROR));
            if (file_put_contents($this->journal, $payload, LOCK_EX) !== strlen($payload)) {
                throw new RuntimeException('Unable to save staging journal.');
            }
        }
        $names = array_flip(array_map(fn ($entry) => $entry[0], $mapping));
        $entries = [];
        foreach ($files as $path => $identity) {
            abort_if($this->identity($path) !== $identity, 409, 'File changed. Review again.');
            if ($identity === null) {
                continue;
            }
            $from = public_path($path);
            $name = $names[$path];
            $to = $dir.DIRECTORY_SEPARATOR.$name;
            if (stat($from)['dev'] !== $device || file_exists($to) || ! rename($from, $to)) {
                throw new RuntimeException('File staging requires a writable directory on the uploads volume.');
            }
            $this->moved[$to] = $from;
            $entries[] = ['path' => $path, 'purge_id' => $purgeId, 'staged_name' => $name,
                'identity' => $this->fingerprint($to), 'available_at' => now(), 'created_at' => now()];
        }

        return $entries;
    }

    public function undo(): void
    {
        if (! $this->moved) {
            return;
        }
        $failed = false;
        $moves = $this->moved;
        $this->moved = [];
        foreach ($moves as $to => $from) {
            try {
                if (file_exists($from) || is_link($from) || ! rename($to, $from)) {
                    throw new RuntimeException("Manual recovery needed for $to to $from");
                }
            } catch (\Throwable $e) {
                $failed = true;
                report($e);
            }
        }
        if (! $failed) {
            $this->forgetJournal();
        }
    }

    public function forgetJournal(): void
    {
        $this->moved = [];
        if (! $this->journal) {
            return;
        }
        try {
            if (file_exists($this->journal)) {
                unlink($this->journal);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function recoverInterrupted(): void
    {
        foreach (glob(storage_path('app/private/purge-journals/*.pending')) ?: [] as $journal) {
            try {
                if (filemtime($journal) > now()->subMinutes(5)->getTimestamp()) {
                    continue;
                }
                [$id,$mapping] = json_decode(Crypt::decryptString(file_get_contents($journal)), true, 512, JSON_THROW_ON_ERROR);
                if (basename($journal) !== $id.'.pending') {
                    continue;
                }
                // Operation is inserted and locked before the first rename.
                DB::transaction(function () use ($id, $mapping, $journal) {
                    if (! DB::table('application_purges')->where('id', $id)->lockForUpdate()->first()) {
                        foreach ($mapping as $name => [$path,$identity]) {
                            $file = $this->directory().DIRECTORY_SEPARATOR.$name;
                            if (! file_exists($file)) {
                                continue;
                            }
                            $original = public_path($path);
                            if ($this->fingerprint($file) !== $identity || $this->identity($path) !== null ||
                                realpath(dirname($original)) !== str_replace('/', DIRECTORY_SEPARATOR, dirname($original)) ||
                                ! rename($file, $original)) {
                                throw new RuntimeException("Manual recovery required for purge $id");
                            }
                        }
                    }
                    unlink($journal);
                });
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    public function unlinkStaged(object $item): bool
    {
        if (! Str::isUuid($item->staged_name ?? '')) {
            return false;
        }
        $dir = $this->directory();
        if (! is_dir($dir) || ! is_readable($dir)) {
            throw new RuntimeException('Staging directory unavailable.');
        }
        $file = $dir.DIRECTORY_SEPARATOR.$item->staged_name;
        clearstatcache(true, $file);
        if (is_link($file)) {
            return false;
        }
        // A worker may have stopped after unlink but before committing its progress.
        if (! file_exists($file)) {
            return true;
        }
        if ($this->fingerprint($file) !== $item->identity) {
            return false;
        }
        if (! unlink($file)) {
            throw new RuntimeException('Unable to remove staged file.');
        }

        return true;
    }
}
