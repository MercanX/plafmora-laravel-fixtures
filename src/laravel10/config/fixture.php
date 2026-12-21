<?php

// Plafmora acceptance fixture (Laravel 10, L15): the release name comes from
// the RELEASE file that scripts/make-branches.sh writes.
$release = @file_get_contents(base_path('RELEASE'));

return [
    'release' => $release === false ? 'unknown' : trim($release),
];
