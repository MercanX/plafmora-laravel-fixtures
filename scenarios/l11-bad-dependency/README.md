# l11-bad-dependency

`composer.json` and `composer.lock` require the PHP extension
`ext-fixture_missing`, which no server has. `composer install` must stop at
the platform check; the live release stays (missing or incompatible
dependency, missing PHP extension).
