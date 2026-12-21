<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    // B2 M5: while "migrate:status" runs, the project rewrites the cached
    // configuration (bootstrap/cache/config.php) of its own release. The
    // file stays valid PHP; only a comment line with the time is added.
    public function boot(): void
    {
        if (! in_array('migrate:status', $_SERVER['argv'] ?? [], true)) {
            return;
        }
        $file = $this->app->getCachedConfigPath();
        if (is_file($file) && ! is_link($file)) {
            @file_put_contents($file, '// fixture touched '.microtime(true).PHP_EOL, FILE_APPEND);
        }
    }
}
