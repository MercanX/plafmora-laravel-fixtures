# l11-config-cache-link

With one pending migration. `bootstrap/cache/config.php` is a symbolic link
in the repository (to `fixture-config-cache.php` in the project root, not in
Git). Laravel's `config:cache` deletes that link and writes a plain file, so
`AppServiceProvider` puts the link back during `view:cache`, the last cache
step before the migration check. Expected (B2 M4): no approval code is
given and nothing is applied (`migrate_target_unknown`); `--skip-migrations`
still deploys.

If a code is still given, check in the deploy log that `view:cache` ran
before the migration check, and whether the file was a link at that time
(`ls -l <release>/bootstrap/cache/config.php`). If the cache directory is not
writable by the site user, the provider changes nothing.
