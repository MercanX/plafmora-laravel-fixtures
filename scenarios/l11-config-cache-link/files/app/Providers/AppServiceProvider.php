<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    // B2 M4: the cached configuration must be a symbolic link when Plafmora
    // reads it. The link in Git alone is not enough: "config:cache" first
    // runs "config:clear", which deletes the link, and then writes a plain
    // file. So during "view:cache" (the last cache step, after config:cache)
    // the project moves the file to fixture-config-cache.php in the release
    // root and puts a link to it in its place. Laravel still reads it.
    public function boot(): void
    {
        if (! in_array('view:cache', $_SERVER['argv'] ?? [], true)) {
            return;
        }
        $file = $this->app->getCachedConfigPath();
        $target = $this->app->basePath('fixture-config-cache.php');
        if (is_file($file) && ! is_link($file) && @rename($file, $target)) {
            if (! @symlink('../../fixture-config-cache.php', $file)) {
                @rename($target, $file);
            }
        }
    }
}
