<?php

// Child-spawning process: starts two child PHP processes and keeps them.
// After "process stop" no child may stay (ps -u <site user>).
require __DIR__.'/_common.php';

if (($argv[1] ?? '') === '--child') {
    fx_out('child pid='.getmypid().' parent='.(function_exists('posix_getppid') ? posix_getppid() : '?'));
    while (true) {
        sleep(5);
    }
}
$stop = false;
fx_on_term(function () use (&$stop) { $stop = true; });
$children = [];
for ($i = 0; $i < 2; $i++) {
    $p = proc_open([PHP_BINARY, __FILE__, '--child'], [1 => STDOUT, 2 => STDERR], $pipes);
    if (! is_resource($p)) {
        fx_err('could not start child '.$i);
        exit(1);
    }
    $children[] = $p;
    fx_out('started child pid='.proc_get_status($p)['pid']);
}
while (! $stop) {
    $alive = 0;
    foreach ($children as $p) {
        $alive += proc_get_status($p)['running'] ? 1 : 0;
    }
    fx_out('spawn parent alive, children running='.$alive);
    fx_sleep(10, function () use (&$stop) { return $stop; });
}
fx_out('spawn parent got SIGTERM, leaving the children to the service manager');
exit(0);
