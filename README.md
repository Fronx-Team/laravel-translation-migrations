# Laravel Translation Migrations

[![Latest Version on Packagist](https://img.shields.io/packagist/v/fronx/laravel-translation-migrations.svg?style=flat-square)](https://packagist.org/packages/fronx/laravel-translation-migrations)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/Fronx-Team/laravel-translation-migrations/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/Fronx-Team/laravel-translation-migrations/actions?query=workflow%3Arun-tests+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/fronx/laravel-translation-migrations.svg?style=flat-square)](https://packagist.org/packages/fronx/laravel-translation-migrations)

Versioned, reversible migrations for the texts of a Laravel app stored in the database.

They work like database migrations, for translations: each one runs once, is recorded, and can be rolled back. With teams, each migration runs once **per team**, so a new release can give its new texts to every existing team, without reseeding and without touching the texts a team rewrote.

```php
use Fronx\TranslationMigrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $this->addMany([
            'en' => [
                'form.save' => 'Save',
                'form.cancel' => 'Cancel',
            ],
            'fr' => [
                'form.save' => 'Enregistrer',
                'form.cancel' => 'Annuler',
            ],
        ]);
    }

    public function down(): void
    {
        $this->removeMany(['form.save', 'form.cancel']);
    }
};
```

The package writes the texts. Reading them, for example with a translation loader that merges them over Laravel's language files, is up to your app.

## Installation

Install the package with Composer:

```bash
composer require fronx/laravel-translation-migrations
```

Your app owns the languages table. The package reads its `id` and `code` columns, and its team column when teams are enabled, and the translations table points to it with a UUID foreign key. Create it before the translations table.

Publish and run the package's migrations. They create the table of the translations, and the table that records which translation migrations ran:

```bash
php artisan vendor:publish --tag="translation-migrations-migrations"
php artisan migrate
```

A translation has a `key`, a `value`, and an `is_overridden` flag that your app sets when someone rewrites a text, so that the migrations leave it alone.

Publish the config file if you need to change its defaults:

```bash
php artisan vendor:publish --tag="translation-migrations-config"
```

```php
return [
    'path' => database_path('translations'),

    'migrations_table' => 'translation_migrations',

    'translations_table' => 'translations',

    'languages_table' => 'languages',

    'teams' => false,

    'team_foreign_key' => 'team_id',
];
```

- `path`: the folder of the translation migrations.
- `migrations_table`: the table that records the migrations that ran.
- `translations_table`: the table of the translations.
- `languages_table`: your app's table of languages.
- `teams`: whether each team has its own languages and translations.
- `team_foreign_key`: the column of the team, in the three tables.

## Writing translation migrations

Create a translation migration with:

```bash
php artisan make:translation-migration add_form_translations
```

A migration has three helpers. Texts are grouped by language code, as your languages table stores it, and a language the app or the team does not have is skipped:

- `addMany([...])` adds texts. A text already there, shipped or rewritten, is left untouched.
- `updateMany([...])` corrects texts already shipped, except the ones the app rewrote (`is_overridden`). Use it in a later migration to fix a typo in every team at once.
- `removeMany([...])` removes keys from every language, including the texts the app rewrote. Use it in `down()`, or in `up()` to retire a key the code no longer uses.

## Languages added later

A language added after its team ran the migrations does not have their texts yet. Give it the texts of every migration its team already ran, replayed in order, so that later corrections and removals apply too:

```php
use Fronx\TranslationMigrations\TranslationMigrator;

app(TranslationMigrator::class)->migrateLanguage($language->code, $language->team_id);
```

The migrations still pending are left to the next `translation:migrate`, which will reach the new language as well.

## Teams

When each team has its own languages (`teams` set to `true`), tell the package which teams exist, in a service provider:

```php
use App\Models\Tenant;
use Fronx\TranslationMigrations\TranslationMigrations;

TranslationMigrations::resolveTeamsUsing(fn () => Tenant::pluck('id'));
```

If your app needs its own context for a team, such as an initialized tenant, or something to do once a team's texts changed, such as forgetting a cache, wrap the run with `runInTeamUsing()`:

```php
TranslationMigrations::runInTeamUsing(
    fn (string $tenantId, Closure $runAsTeam) => tenancy()->run(Tenant::find($tenantId), $runAsTeam),
);
```

To record the migrations of a new team right away, migrate it when it is created, for example from a listener. It receives the texts of its languages as they are added, with `migrateLanguage()`:

```php
use Fronx\TranslationMigrations\TranslationMigrator;

app(TranslationMigrator::class)->migrate($tenant->id);
```

Without teams, every migration runs once for the whole app.

## Commands

```bash
php artisan translation:migrate            # run the pending migrations of every team
php artisan translation:migrate --team=42  # only for one team
php artisan translation:migrate:status     # what ran and what is pending, per team
php artisan translation:rollback           # roll back the last batch of every team
php artisan translation:rollback --team=42 # only for one team
php artisan make:translation-migration add_form_translations
```

Migrations, rollbacks and languages added later run in a database transaction.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
