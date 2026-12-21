<?php

// Shared helpers of the acceptance scripts. Nothing here is a secret.

// fx_release returns the RELEASE marker of the release the script runs from.
function fx_release(): string
{
    $v = @file_get_contents(dirname(__DIR__).'/RELEASE');

    return $v === false ? 'unknown' : trim($v);
}

// fx_env reads a setting from the process environment, or from the release's
// .env file when the variable is not in the environment.
function fx_env(string $key): ?string
{
    $v = getenv($key);
    if ($v !== false) {
        return $v;
    }
    $file = dirname(__DIR__).'/.env';
    if (! is_readable($file)) {
        return null;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES) as $line) {
        if (strncmp($line, $key.'=', strlen($key) + 1) === 0) {
            return trim(substr($line, strlen($key) + 1), "\"'");
        }
    }

    return null;
}

function fx_out(string $msg): void
{
    fwrite(STDOUT, date('c').' '.$msg.PHP_EOL);
}

function fx_err(string $msg): void
{
    fwrite(STDERR, date('c').' '.$msg.PHP_EOL);
}

// fx_uid reads the real and effective user id without posix or shell_exec.
function fx_uid(): string
{
    foreach (@file('/proc/self/status', FILE_IGNORE_NEW_LINES) ?: [] as $line) {
        if (strncmp($line, 'Uid:', 4) === 0) {
            return trim(substr($line, 4));
        }
    }

    return 'unknown';
}

// fx_on_term installs a SIGTERM/SIGINT handler when pcntl is there. It
// returns false without pcntl: the script then ends the default way.
function fx_on_term(callable $handler): bool
{
    if (! function_exists('pcntl_async_signals')) {
        return false;
    }
    pcntl_async_signals(true);
    pcntl_signal(SIGTERM, $handler);
    pcntl_signal(SIGINT, $handler);

    return true;
}

// fx_sleep sleeps in one-second steps so that a signal ends the wait soon.
function fx_sleep(int $seconds, callable $stop): void
{
    for ($i = 0; $i < $seconds && ! $stop(); $i++) {
        sleep(1);
    }
}
