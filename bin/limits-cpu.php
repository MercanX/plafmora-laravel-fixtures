<?php

// CPU limit trial: a busy loop for 120 seconds, then exit. With a CPU limit
// (process set --cpu 50) top shows about the limit.
require __DIR__.'/_common.php';

$end = time() + 120;
$n = 0;
fx_out('busy loop for 120 s');
while (time() < $end) {
    $n++;
    if ($n % 50000000 === 0) {
        fx_out('still busy');
    }
}
fx_out('busy loop done');
exit(0);
