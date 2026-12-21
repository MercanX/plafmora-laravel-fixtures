<?php

// Home page of the Process Manager fixture: names the live release.
$release = @file_get_contents(dirname(__DIR__).'/RELEASE');
header('Content-Type: text/plain; charset=utf-8');
echo 'Plafmora process fixture'.PHP_EOL;
echo 'Release: '.($release === false ? 'unknown' : trim($release)).PHP_EOL;
echo 'PHP: '.PHP_VERSION.PHP_EOL;
