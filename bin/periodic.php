<?php

// Periodic process (P11): one line per run, then exit 0.
require __DIR__.'/_common.php';

fx_out('periodic run pid='.getmypid().' release='.fx_release());
exit(0);
