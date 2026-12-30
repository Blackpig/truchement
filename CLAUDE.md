# Truchement

Translatable fields for Filament v5, at any depth: flat columns, repeaters, nested repeaters and builders, with no dependency on spatie/laravel-translatable or lara-zeus.

- Packagist: `blackpig-creatif/truchement`
- Namespace: `BlackpigCreatif\Truchement\`
- Repo: `github.com/Blackpig/truchement` (private until first release)

## Start here

Read `PLANNING.md` in full before doing anything. It holds the locked design decisions, scope and architecture.

Tests that touch JSON querying must run against MySQL, not SQLite.

## Tests

- MySQL only, against a local `truchement_testing` database (root, no password, as Herd ships). Create it once: `mysql -uroot -e 'create database truchement_testing'`.
- The fixture migrations are registered on the migrator in `tests/TestCase.php`, not with Testbench's `loadMigrationsFrom()`, which deadlocks with `RefreshDatabase` on MySQL.
- `spatie/laravel-translatable` is a dev dependency only, to prove byte compatibility.
- CI uses the MySQL service from the maison package template.
