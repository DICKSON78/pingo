<?php

use App\Jobs\SendScheduledMessages;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(SendScheduledMessages::class)->everyMinute();

// Housekeeping, so the database does not grow without limit.
Schedule::command('model:prune')->daily();
Schedule::command('queue:prune-failed', ['--hours' => 168])->daily();
Schedule::command('queue:prune-batches', ['--hours' => 48])->daily();
Schedule::command('sanctum:prune-expired', ['--hours' => 24])->daily();
Schedule::command('auth:clear-resets')->daily();

// Delivery reports, unconfirmed sends and voice call-out billing.
Schedule::command('provider:retry-events')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('messages:reconcile-unconfirmed')->hourly()->withoutOverlapping();
Schedule::command('voice:settle-callouts')->everyTenMinutes()->withoutOverlapping();
