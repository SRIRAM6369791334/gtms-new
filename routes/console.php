<?php

use App\Jobs\RemoveApplicationFiles;
use App\Services\PurgeStorage;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('applications:cleanup-files', function () {
    app(PurgeStorage::class)->recoverInterrupted();
    RemoveApplicationFiles::recover();
})->purpose('Requeue stalled document removals');

Schedule::command('applications:cleanup-files')->everyMinute()->withoutOverlapping();
