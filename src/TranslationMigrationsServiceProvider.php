<?php

namespace Fronx\TranslationMigrations;

use Fronx\TranslationMigrations\Commands\MakeTranslationMigrationCommand;
use Fronx\TranslationMigrations\Commands\MigrateTranslationsCommand;
use Fronx\TranslationMigrations\Commands\RollbackTranslationsCommand;
use Fronx\TranslationMigrations\Commands\TranslationMigrationsStatusCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class TranslationMigrationsServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-translation-migrations')
            ->hasConfigFile()
            ->hasMigrations(['create_translations_table', 'create_translation_migrations_table'])
            ->hasCommands([
                MakeTranslationMigrationCommand::class,
                MigrateTranslationsCommand::class,
                TranslationMigrationsStatusCommand::class,
                RollbackTranslationsCommand::class,
            ]);
    }
}
