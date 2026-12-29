<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('cache:prune-expired')
    ->dailyAt('04:00')
    ->timezone(config('app.display_timezone'));

Schedule::command('auth:clear-resets')
    ->dailyAt('04:00')
    ->timezone(config('app.display_timezone'));

Schedule::command('reports:send weekly')
    ->weeklyOn(1, '0:00')
    ->timezone(config('app.display_timezone'));

Schedule::command('reports:send monthly')
    ->monthlyOn(1, '0:00')
    ->timezone(config('app.display_timezone'));
