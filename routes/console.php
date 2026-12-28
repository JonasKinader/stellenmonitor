<?php

use Illuminate\Support\Facades\Schedule;

foreach (config('jobsearch.times') as $time) {
    Schedule::command('jobs:fetch-all')
        ->dailyAt($time)
        ->timezone('Europe/Berlin')
        ->withoutOverlapping();
}
