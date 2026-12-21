# l11-config-cache-moves

With one pending migration. During every `migrate:status` the project appends a comment line to `bootstrap/cache/config.php`. `--migrate CODE` must be refused with `migrate_target_moved` (B2 M5). If `bootstrap/cache/config.php` is not writable by the site user, nothing is changed and the scenario shows no effect: write that down.
