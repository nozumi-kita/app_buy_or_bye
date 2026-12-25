<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('cache:prune-expired')
    ->dailyAt('04:00')
    ->timezone(config('app.display_timezone'));
