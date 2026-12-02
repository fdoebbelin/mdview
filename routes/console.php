<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduler – run "php artisan schedule:run" every minute via cron, or call
| GET /cron/{MDVIEW_CRON_TOKEN} on hosts that only offer URL cron jobs.
*/

// Safety net for repositories without hook/webhook (and for missed pushes)
Schedule::command('docs:sync --stale --trigger=schedule')
    ->everyFifteenMinutes()
    ->withoutOverlapping(30);

// Old sync logs
Schedule::command('model:prune')->daily();
