<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    // B2 M2: writes one extra line to stdout while "migrate:status" runs.
    // Plafmora must refuse to read such a status (migrate_unread), never
    // take it for "nothing pending".
    public function boot(): void
    {
        if (in_array('migrate:status', $_SERVER['argv'] ?? [], true) && defined('STDOUT')) {
            fwrite(STDOUT, 'fixture: an unexpected line in the status output'.PHP_EOL);
        }
    }
}
