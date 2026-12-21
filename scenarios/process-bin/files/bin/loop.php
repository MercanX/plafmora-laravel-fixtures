<?php

// Continuous process (P1, P4, P6, P8, P10, PL19): one line every 5 seconds.
// With FIXTURE_PRINT_SECRET=1 it also prints FIXTURE_SECRET (a made-up
// value) on stdout and stderr, to see that Plafmora hides it (P2, B3).
// SIGTERM ends it cleanly when pcntl is present.
require __DIR__.'/_common.php';

$stop = false;
$graceful = fx_on_term(function () use (&$stop) { $stop = true; });
fx_out('loop started pid='.getmypid().' uid='.fx_uid().' release='.fx_release().' cwd='.getcwd().' php='.PHP_VERSION.' sigterm='.($graceful ? 'graceful' : 'default'));
while (! $stop) {
    fx_out('loop alive release='.fx_release());
    if (fx_env('FIXTURE_PRINT_SECRET') === '1') {
        fx_out('secret on stdout: '.fx_env('FIXTURE_SECRET'));
        fx_err('secret on stderr: '.fx_env('FIXTURE_SECRET'));
    }
    fx_sleep(5, function () use (&$stop) { return $stop; });
}
fx_out('loop got SIGTERM, exiting cleanly');
exit(0);
