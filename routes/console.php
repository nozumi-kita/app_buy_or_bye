<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('cache:prune-expired')
    ->dailyAt('04:00')
    ->timezone(config('app.display_timezone'));

Schedule::command('auth:clear-resets')
    ->dailyAt('04:00')
    ->timezone(config('app.display_timezone'));
