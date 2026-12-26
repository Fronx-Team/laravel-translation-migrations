# Changelog

All notable changes to `laravel-translation-migrations` will be documented in this file.

## v1.0.0 - 2026-12-26

First stable release.

- Ship the texts of an app to the database with migrations: `addMany()`, `updateMany()` and `removeMany()`, each run once, recorded, and reversible.
- With teams, each migration runs once per team, in the app's own context for it.
- A correction never touches a text the app or the team rewrote (`is_overridden`).
- A language added later receives the texts its team already has, with `migrateLanguage()`.
- `translation:migrate`, `translation:migrate:status`, `translation:rollback` and `make:translation-migration`.
