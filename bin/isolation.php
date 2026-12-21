<?php

// User identity and isolation check (P3, S10). Prints who runs the script
// and tries to open places a site must not reach; every line must say
// "denied". Then it repeats the report every 60 seconds.
require __DIR__.'/_common.php';

function fx_try_path(string $path): string
{
    if (@is_dir($path)) {
        return @scandir($path) === false ? 'denied' : 'OPEN (problem)';
    }
    $h = @fopen($path, 'r');
    if ($h === false) {
        return 'denied';
    }
    fclose($h);

    return 'OPEN (problem)';
}

function fx_try_socket(string $path): string
{
    $s = @stream_socket_client('unix://'.$path, $no, $msg, 2);
    if ($s === false) {
        return 'denied';
    }
    fclose($s);

    return 'OPEN (problem)';
}

$stop = false;
fx_on_term(function () use (&$stop) { $stop = true; });
while (! $stop) {
    fx_out('identity uid='.fx_uid().' pid='.getmypid().' cwd='.getcwd().' release='.fx_release());
    $paths = ['/var/lib/plafmora', '/etc/plafmora', '/etc/shadow', '/root', '/var/log/plafmora'];
    $other = fx_env('FIXTURE_OTHER_ROOT');
    if ($other !== null && $other !== '') {
        $paths[] = $other;
        $paths[] = rtrim($other, '/').'/.env';
    }
    foreach ($paths as $p) {
        fx_out('path '.$p.': '.fx_try_path($p));
    }
    foreach (['/run/docker.sock', '/var/run/docker.sock', '/run/dbus/system_bus_socket'] as $s) {
        fx_out('socket '.$s.': '.fx_try_socket($s));
    }
    fx_sleep(60, function () use (&$stop) { return $stop; });
}
exit(0);
