<?php

// Plafmora acceptance fixture: what the pages, jobs and the scheduler show.
// RELEASE is a file in the repository root; scripts/make-branches.sh writes
// the scenario name into it, so every deployed release names itself.
// FIXTURE_SECRET is a made-up value used only to see that Plafmora hides it
// in process logs. No real password or key belongs here.
$release = @file_get_contents(base_path('RELEASE'));

return [
    'release' => $release === false ? 'unknown' : trim($release),
    'secret' => env('FIXTURE_SECRET'),

    // W7: when set to 1 the per-minute scheduled task runs 75 seconds, so the
    // next minute must be skipped.
    'slow_schedule' => env('FIXTURE_SLOW_SCHEDULE') === '1',

    // R7.M M4: when FIXTURE_CONFIG_CLOSURE is 1 this entry is a closure, which
    // config:cache cannot store. Off by default, so normal deploys work; the
    // trial sets it in ENV and then runs "--action cache".
    'closure' => env('FIXTURE_CONFIG_CLOSURE') === '1' ? fn () => 'not cacheable' : null,
];
