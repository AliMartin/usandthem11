# Security dependency update — 29 December 2026

Composer security blocking prevented updates because `drupal/core-recommended`
11.5.1 allows only `masterminds/html5 ~2.12.0`, while newly published advisories
cover that release. Drupal core 11.5.1 itself allows `^2.12.0`, including newer
compatible 2.x versions.

The project temporarily requires `drupal/core` directly instead of
`drupal/core-recommended`, following Drupal's documented procedure:
https://classic.drupal.org/docs/develop/using-composer/manage-dependencies

Explicit minimum requirements prevent selection of older library versions:

- `masterminds/html5 ^2.15.1` (locked to 2.15.1).
- `egulias/email-validator ^4.0.7` (locked to 4.0.7).

Core remains at 11.5.1. The minimal update removed the recommended metapackage
and the unused `ralouphie/getallheaders` dependency; other locked package
versions were retained. No security advisory exceptions or version aliases
were introduced, and security blocking remains enabled.

## Validation

- `composer audit --locked`: no known security advisories.
- Composer validation: valid; strict mode reports the existing exact-version
  warning for the separately managed Splide 4.1.4 library.
- Drupal cache rebuild succeeds; no database updates pending.
- Home, Durga, Gallery, Video, Contact and Shows return HTTP 200 with their
  expected content.
- A full `composer update -W --dry-run` resolves, but proposes additional
  dependency changes which were not applied in this security update.

## Ongoing updates

Direct core requirements permit a broader dependency range than
`core-recommended`. Use targeted updates with `--minimal-changes` to limit
unrelated changes, then audit and test before committing the lock file:

```sh
ddev composer update 'drupal/core*' masterminds/html5 egulias/email-validator -W --minimal-changes
ddev composer audit --locked
ddev drush updatedb -y
ddev drush cr
```

Review advisories for all dependencies; the targeted command above is not a
replacement for auditing or updating other affected packages.

Return to `drupal/core-recommended` when a stable Drupal 11 release allows the
patched library versions. Replace the root `drupal/core` requirement with
`drupal/core-recommended`, keeping the explicit security minimums, and resolve
and test that change locally. Do not restore the old restrictive metapackage
by adding advisory ignores or disguising library versions with aliases.

## Production deployment

After reviewing, committing and pushing `composer.json`, `composer.lock` and
this document, back up the production database and deploy using:

```sh
git pull
composer install --no-dev --prefer-dist --optimize-autoloader
vendor/bin/drush updatedb -y
vendor/bin/drush cr
composer audit --locked --no-dev
```

Database-update and cache commands must only follow a successful Composer
installation. No production files or database were changed during this work.
