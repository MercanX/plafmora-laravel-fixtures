<?php

// ENV and log masking trial (P2, B3): prints FIXTURE_SECRET (a made-up value
// of 8+ characters) on stdout and stderr every 5 seconds. In the process log
// and the journal the value must be hidden.
require __DIR__.'/_common.php';

$stop = false;
fx_on_term(function () use (&$stop) { $stop = true; });
while (! $stop) {
    $v = fx_env('FIXTURE_SECRET');
    fx_out('stdout FIXTURE_SECRET='.($v ?? '(not set)'));
    fx_err('stderr FIXTURE_SECRET='.($v ?? '(not set)'));
    fx_sleep(5, function () use (&$stop) { return $stop; });
}
exit(0);
