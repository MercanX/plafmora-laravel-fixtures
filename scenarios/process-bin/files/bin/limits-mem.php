<?php

// Memory limit trial: grows by 32 MiB every second, up to 1 GiB at most.
// The service limit (MemoryMax) must stop it before the cap; at the cap it
// exits by itself so that the trial can never use more.
require __DIR__.'/_common.php';

ini_set('memory_limit', '-1');
$blocks = [];
for ($i = 1; $i <= 32; $i++) {
    $blocks[] = str_repeat('x', 32 * 1024 * 1024);
    fx_out('allocated '.($i * 32).' MiB');
    sleep(1);
}
fx_out('reached the 1 GiB cap of the trial without being stopped');
exit(0);
