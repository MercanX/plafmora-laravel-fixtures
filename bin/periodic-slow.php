<?php

// Periodic process that runs 70 seconds (P11): with --every 1 the next run
// must be skipped, never started on top of this one.
require __DIR__.'/_common.php';

$stop = false;
fx_on_term(function () use (&$stop) { $stop = true; });
fx_out('slow periodic start pid='.getmypid().' release='.fx_release());
fx_sleep(70, function () use (&$stop) { return $stop; });
fx_out($stop ? 'slow periodic stopped by signal' : 'slow periodic end after 70 s');
exit(0);
