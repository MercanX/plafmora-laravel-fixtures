<?php

// Process that ignores SIGTERM (needs pcntl): the service manager must kill
// it after the stop timeout (TimeoutStopSec). Without pcntl it ends at once.
require __DIR__.'/_common.php';

if (function_exists('pcntl_signal')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGTERM, function () { fx_out('SIGTERM received and ignored on purpose'); });
}
fx_out('sigterm-ignore started pid='.getmypid());
while (true) {
    sleep(5);
    fx_out('sigterm-ignore still running');
}
