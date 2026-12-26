<?php

namespace Fronx\TranslationMigrations\Tests;

use Fronx\TranslationMigrations\TranslationMigrations;
use Fronx\TranslationMigrations\TranslationMigrationsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    private string $translationMigrationsPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTranslationTables();

        $temporaryDirectory = sys_get_temp_dir();
        $uniqueDirectorySuffix = uniqid();
        $this->translationMigrationsPath = "{$temporaryDirectory}/translation-migrations-{$uniqueDirectorySuffix}";
        (new Filesystem)->ensureDirectoryExists($this->translationMigrationsPath);
        config()->set('translation-migrations.path', $this->translationMigrationsPath);
    }

    protected function tearDown(): void
    {
        TranslationMigrations::forgetTeamResolvers();
        (new Filesystem)->deleteDirectory($this->translationMigrationsPath);

        parent::tearDown();
    }

    protected function getPackageProviders($app): array
    {
        return [
            TranslationMigrationsServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('translation-migrations.teams', $this->usesTeams());
    }

    protected function usesTeams(): bool
    {
        return false;
    }

    /**
     * Add fixture translation migrations, such as add_form_translations, to the migrations folder.
     */
    protected function useTranslationMigrations(string ...$migrationNames): void
    {
        $filesystem = new Filesystem;
        $testsDirectory = __DIR__;

        foreach ($migrationNames as $migrationName) {
            foreach ($filesystem->glob("{$testsDirectory}/Fixtures/translations/*_{$migrationName}.php") as $fixtureMigration) {
                $fixtureFileName = basename($fixtureMigration);
                $filesystem->copy($fixtureMigration, "{$this->translationMigrationsPath}/{$fixtureFileName}");
            }
        }
    }

    protected function createLanguage(string $languageCode, int|string|null $teamId = null): string
    {
        $languageId = (string) Str::uuid7();

        DB::table('languages')->insert(['id' => $languageId, 'team_id' => $teamId, 'code' => $languageCode]);

        return $languageId;
    }

    /**
     * Rewrite a text the way the app's own screen would, so the migrations leave it alone.
     */
    protected function rewriteText(string $languageId, string $translationKey, string $rewrittenText): void
    {
        DB::table('translations')
            ->where('language_id', $languageId)
            ->where('key', $translationKey)
            ->update(['value' => $rewrittenText, 'is_overridden' => true]);
    }

    /**
     * @return array<string, string>
     */
    protected function textsOfLanguage(string $languageId): array
    {
        return DB::table('translations')
            ->where('language_id', $languageId)
            ->orderBy('key')
            ->pluck('value', 'key')
            ->all();
    }

    private function createTranslationTables(): void
    {
        Schema::create('languages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('team_id')->nullable();
            $table->string('code');
        });

        $packageDirectory = dirname(__DIR__);
        $migrationStubs = [
            "{$packageDirectory}/database/migrations/create_translations_table.php.stub",
            "{$packageDirectory}/database/migrations/create_translation_migrations_table.php.stub",
        ];

        foreach ($migrationStubs as $migrationStub) {
            (include $migrationStub)->up();
        }
    }
}
