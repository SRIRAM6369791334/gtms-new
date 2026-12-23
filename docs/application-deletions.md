# GTMS application deletion

Only Super Admin can permanently delete from Trash. The original status is shown for review. All linked downstream applications must still be in Trash with unchanged statuses. Resolve shared invoices, shared paths and inconsistent links before retrying. Permanent deletion cannot be reversed after SQL commit.

## Local Windows setup

Apply the application trash and document removal migrations before serving requests. With the local database queue, run the following from the project root after restarting Windows.

```powershell
.\scripts\start-application-deletions.ps1
```

This starts one hidden worker for `application-deletions` and the Laravel scheduler. The script detects processes it started for this checkout. If a scheduler is already managed separately, keep one scheduler only. Logs are in `storage/logs/application-deletions*.log` and `storage/logs/application-scheduler*.log`.

Keep the uploads and private staging directories on the same filesystem. The app needs permission to rename uploads and write under `storage/app/private`. Do not publish the private storage directory.

## Docker deployment

Rebuild the application image with the supplied Nginx and Supervisor configuration and deploy the matching Compose configuration. The app service starts one Redis deletion worker and the scheduler under Supervisor. The existing uploads worker keeps its own queues. Check the migration ran before allowing permanent deletion. Verify that both `/uploads/.gtms-purges/` and `/public/uploads/.gtms-purges/` deny downloads. The Docker-only `PURGE_UPLOAD_MOUNT` setting places staging inside the protected uploads mount to avoid copying large files across volumes.

## Operation and recovery

The request moves referenced files to private staging using a rename, writes the manifest, removes database records and dispatches after commit. Original upload URLs no longer point to the staged files. Previously downloaded or cached copies cannot be withdrawn. History shows one cleanup group per purge, including files already missing. The worker processes at most 10 staged files per job, with a minimum two-second pause between groups. Storage failures retry after 10, 30 and 90 seconds.

The scheduler runs `php artisan applications:cleanup-files` every minute. It requeues stale operations and reconciles encrypted journals older than five minutes after interrupted transactions. Keep the same application key, database and storage mounts during recovery. Never clear the manifest or staging folders to reset the queue.

If History reports failures, inspect the matching rows in `application_file_removals` by purge ID, including failure, attempts and staged name. Investigate changed identities, shared references and permissions before manual recovery. Older pending rows without a purge ID lack verified file identities and require manual review. A database rollback restores the source files. A committed purge requires a verified backup for recovery.

## Verification

Use an isolated SQLite database and temporary upload directory. The feature tests create their own fixtures. Never reset the configured local GTMS database for these tests.

```powershell
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:SESSION_DRIVER = 'array'
$env:CACHE_STORE = 'array'
vendor/bin/phpunit.bat --no-configuration --bootstrap vendor/autoload.php tests/Feature/ApplicationTrashTest.php
```
