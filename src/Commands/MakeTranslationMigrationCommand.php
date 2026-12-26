<?php

namespace Fronx\TranslationMigrations\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakeTranslationMigrationCommand extends Command
{
    protected $signature = 'make:translation-migration
        {name : The name of the translation migration, such as add_form_translations}';

    protected $description = 'Create a new translation migration file';

    public function handle(Filesystem $filesystem): int
    {
        $migrationsPath = config('translation-migrations.path');
        $migrationTimestamp = now()->format('Y_m_d_His');
        $migrationName = Str::snake($this->argument('name'));
        $migrationPath = "{$migrationsPath}/{$migrationTimestamp}_{$migrationName}.php";
        $packageDirectory = dirname(__DIR__, 2);

        $filesystem->ensureDirectoryExists($migrationsPath);
        $filesystem->copy("{$packageDirectory}/stubs/translation-migration.stub", $migrationPath);

        $this->components->info("Translation migration [{$migrationPath}] created successfully.");

        return self::SUCCESS;
    }
}
