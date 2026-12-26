<?php

use Fronx\TranslationMigrations\Migration;

it('migrates, shows the status and rolls back from the console', function () {
    $this->createLanguage('en');
    $this->useTranslationMigrations('add_form_translations');

    $this->artisan('translation:migrate')
        ->expectsOutputToContain('2026_01_01_000000_add_form_translations')
        ->assertSuccessful();

    $this->artisan('translation:migrate')->expectsOutputToContain('Nothing to migrate.')->assertSuccessful();

    $this->artisan('translation:migrate:status')->expectsOutputToContain('Ran')->assertSuccessful();

    $this->artisan('translation:rollback')
        ->expectsOutputToContain('2026_01_01_000000_add_form_translations')
        ->assertSuccessful();

    $this->artisan('translation:rollback')->expectsOutputToContain('Nothing to roll back.')->assertSuccessful();
});

it('creates a translation migration', function () {
    $this->artisan('make:translation-migration', ['name' => 'AddReportTranslations'])->assertSuccessful();

    $migrationsPath = config('translation-migrations.path');
    $createdMigration = collect(glob("{$migrationsPath}/*_add_report_translations.php"))->sole();

    expect(require $createdMigration)->toBeInstanceOf(Migration::class);
});
