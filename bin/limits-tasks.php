<?php

// Task limit trial: starts sleeping child processes one by one, 200 at most.
// The service limit (TasksMax) must refuse new ones first; then the script
// ends its children and exits.
require __DIR__.'/_common.php';

$kids = [];
for ($i = 1; $i <= 200; $i++) {
    $p = @proc_open([PHP_BINARY, '-r', 'sleep(60);'], [], $pipes);
    if (! is_resource($p)) {
        fx_out('child '.$i.' refused: task limit reached as expected');
        break;
    }
    $kids[] = $p;
    if ($i % 10 === 0) {
        fx_out($i.' children running');
    }
    usleep(100000);
}
foreach ($kids as $p) {
    proc_terminate($p);
}
fx_out('ended '.count($kids).' children');
exit(0);
