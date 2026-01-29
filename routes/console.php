<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Console\Commands\SyncDataVariations;
use App\Console\Commands\SyncCableVariations;
use App\Console\Commands\RefreshEbillsToken;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(RefreshEbillsToken::class)->daily()->sendOutputTo(storage_path('logs/refresh-ebills-token.log'));
Schedule::command(SyncDataVariations::class)->daily()->sendOutputTo(storage_path('logs/sync-data.log'));
Schedule::command(SyncCableVariations::class)->daily()->sendOutputTo(storage_path('logs/sync-cable.log'));
Schedule::command('queue:work --queue=emails --daemon --sleep=3 --tries=3 --timeout=60 --stop-when-empty')->everyMinute();
