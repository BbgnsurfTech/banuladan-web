<?php

use App\Support\Backup;
use App\Support\Upkeep;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('family:backup', function () {
    $this->info('Saved as '.Backup::path(Backup::make('manual')));
})->purpose('Copy the whole record to a private file');

Artisan::command('family:restore {file : A backup file} {--yes : Do not ask}', function () {
    if (! $this->option('yes') && ! $this->confirm('Everything recorded now is replaced by this backup. It is copied first. Continue?')) {
        return 1;
    }
    try {
        Backup::restore($this->argument('file'));
    } catch (RuntimeException $e) {
        $this->error($e->getMessage());

        return 1;
    }
    $this->info('The record is back as it was in this backup. Everyone has to sign in again.');
})->purpose('Put the record back from a backup');

// One line in cPanel, Cron Jobs, runs this. Every five minutes is the most that shared hosting allows.
Schedule::call(function () {
    Cache::forever('upkeep.cron', now()->toIso8601String());
    Upkeep::run();
})->everyFiveMinutes()->name('upkeep');
