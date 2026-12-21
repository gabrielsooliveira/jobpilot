<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('jobpilot:daily-routine')
    ->dailyAt('08:00')
    ->withoutOverlapping()
    ->onOneServer();
