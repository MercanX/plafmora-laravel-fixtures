<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// The scheduler of the acceptance fixture: one row and one line every minute.
// With FIXTURE_SLOW_SCHEDULE=1 the task runs 75 seconds (W7). There is no
// withoutOverlapping() on purpose: Plafmora itself must not start a second run.
Schedule::call(function () {
    if (config('fixture.slow_schedule')) {
        echo 'fixture scheduler slow tick starts (75 s)'.PHP_EOL;
        sleep(75);
    }
    DB::table('fixture_events')->insert([
        'source' => 'scheduler',
        'release' => config('fixture.release'),
        'created_at' => now(),
    ]);
    echo 'fixture scheduler tick in release '.config('fixture.release').PHP_EOL;
})->everyMinute()->name('fixture-tick');
