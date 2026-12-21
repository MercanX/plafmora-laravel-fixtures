<?php

// Controlled failure (P7): writes a line and exits with code 1 at once.
require __DIR__.'/_common.php';

fx_err('fail.php exits with code 1 on purpose release='.fx_release());
exit(1);
