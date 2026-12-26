<?php

namespace Fronx\TranslationMigrations;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TranslationMigrator
{
    /** @var array<string, Migration> */
    private static array $loadedMigrationsByFile = [];

    /**
     * Run the pending translation migrations of every team, or of one team.
     *
     * @return array<int|string, list<string>> the migrations applied, keyed by team, or by '' without teams
     */
    public function migrate(int|string|null $onlyTeamId = null): array
    {
        $migrationFiles = $this->migrationFiles();
        $batch = $this->nextBatch();

        return DB::transaction(fn () => $this->forEachTeam(
            $onlyTeamId,
            fn (int|string|null $teamId) => $this->migrateTeam($teamId, $migrationFiles, $batch),
        ));
    }

    /**
     * Roll back the last batch of translation migrations of every team, or of one team.
     *
     * @return array<int|string, list<string>> the migrations rolled back, keyed by team, or by '' without teams
     */
    public function rollback(int|string|null $onlyTeamId = null): array
    {
        $migrationFiles = $this->migrationFiles();

        return DB::transaction(fn () => $this->forEachTeam(
            $onlyTeamId,
            fn (int|string|null $teamId) => $this->rollbackTeam($teamId, $migrationFiles),
        ));
    }

    /**
     * Give a language added after its team ran migrations the texts of those migrations, in the order they ran.
     *
     * @return array<int|string, list<string>> the migrations replayed, keyed by team, or by '' without teams
     */
    public function migrateLanguage(string $languageCode, int|string|null $onlyTeamId = null): array
    {
        $migrationFiles = $this->migrationFiles();

        return DB::transaction(fn () => $this->forEachTeam(
            $onlyTeamId,
            fn (int|string|null $teamId) => $this->migrateTeamLanguage($teamId, $languageCode, $migrationFiles),
        ));
    }

    /**
     * @return array<int|string, array{ran: list<string>, pending: list<string>}> keyed by team, or by '' without teams
     */
    public function status(): array
    {
        $migrationNames = array_keys($this->migrationFiles());
        $teamIds = TranslationMigrations::teamsAreEnabled() ? TranslationMigrations::teams() : [null];
        $statusByTeam = [];

        foreach ($teamIds as $teamId) {
            $ranMigrations = $this->ranMigrations($teamId);

            $statusByTeam[(string) $teamId] = [
                'ran' => $ranMigrations,
                'pending' => array_values(array_diff($migrationNames, $ranMigrations)),
            ];
        }

        return $statusByTeam;
    }

    /**
     * @template TResult
     *
     * @param  Closure(int|string|null): TResult  $runForTeam
     * @return array<int|string, TResult>
     */
    private function forEachTeam(int|string|null $onlyTeamId, Closure $runForTeam): array
    {
        if (! TranslationMigrations::teamsAreEnabled()) {
            return ['' => $runForTeam(null)];
        }

        $teamIds = $onlyTeamId === null ? TranslationMigrations::teams() : [$onlyTeamId];
        $resultsByTeam = [];

        foreach ($teamIds as $teamId) {
            $resultsByTeam[(string) $teamId] = TranslationMigrations::runInTeam($teamId, fn () => $runForTeam($teamId));
        }

        return $resultsByTeam;
    }

    /**
     * @param  array<string, string>  $migrationFiles
     * @return list<string>
     */
    private function migrateTeam(int|string|null $teamId, array $migrationFiles, int $batch): array
    {
        $pendingMigrationFiles = array_diff_key($migrationFiles, array_flip($this->ranMigrations($teamId)));

        foreach ($pendingMigrationFiles as $migrationName => $migrationFile) {
            $this->loadMigration($migrationFile)->forTeam($teamId)->up();

            $this->migrationRecords()->insert([
                TranslationMigrations::teamForeignKey() => $teamId,
                'migration' => $migrationName,
                'batch' => $batch,
                'ran_at' => now(),
            ]);
        }

        return array_keys($pendingMigrationFiles);
    }

    /**
     * @param  array<string, string>  $migrationFiles
     * @return list<string>
     */
    private function rollbackTeam(int|string|null $teamId, array $migrationFiles): array
    {
        $lastBatch = $this->teamMigrationRecords($teamId)->max('batch');

        if ($lastBatch === null) {
            return [];
        }

        $lastBatchMigrations = $this->teamMigrationRecords($teamId)
            ->where('batch', $lastBatch)
            ->orderByDesc('migration')
            ->pluck('migration')
            ->intersect(array_keys($migrationFiles))
            ->values()
            ->all();

        foreach ($lastBatchMigrations as $migrationName) {
            $this->loadMigration($migrationFiles[$migrationName])->forTeam($teamId)->down();

            $this->teamMigrationRecords($teamId)->where('migration', $migrationName)->delete();
        }

        return $lastBatchMigrations;
    }

    /**
     * @param  array<string, string>  $migrationFiles
     * @return list<string>
     */
    private function migrateTeamLanguage(int|string|null $teamId, string $languageCode, array $migrationFiles): array
    {
        $ranMigrationFiles = array_intersect_key($migrationFiles, array_flip($this->ranMigrations($teamId)));

        foreach ($ranMigrationFiles as $migrationFile) {
            $this->loadMigration($migrationFile)->forTeam($teamId)->onlyForLanguage($languageCode)->up();
        }

        return array_keys($ranMigrationFiles);
    }

    /**
     * @return array<string, string> the migration files, keyed by name, in the order they run
     */
    private function migrationFiles(): array
    {
        $migrationsPath = config('translation-migrations.path');
        $migrationFiles = glob("{$migrationsPath}/*.php") ?: [];
        sort($migrationFiles);

        return collect($migrationFiles)
            ->mapWithKeys(fn (string $migrationFile) => [pathinfo($migrationFile, PATHINFO_FILENAME) => $migrationFile])
            ->all();
    }

    /**
     * Load each migration file once, since PHP never frees a file it compiled, and give every run its own copy.
     */
    private function loadMigration(string $migrationFile): Migration
    {
        return clone (self::$loadedMigrationsByFile[$migrationFile] ??= require $migrationFile);
    }

    /**
     * @return list<string>
     */
    private function ranMigrations(int|string|null $teamId): array
    {
        return $this->teamMigrationRecords($teamId)->orderBy('migration')->pluck('migration')->all();
    }

    private function teamMigrationRecords(int|string|null $teamId): Builder
    {
        return $teamId === null
            ? $this->migrationRecords()->whereNull(TranslationMigrations::teamForeignKey())
            : $this->migrationRecords()->where(TranslationMigrations::teamForeignKey(), $teamId);
    }

    private function migrationRecords(): Builder
    {
        return DB::table(config('translation-migrations.migrations_table'));
    }

    private function nextBatch(): int
    {
        return (int) $this->migrationRecords()->max('batch') + 1;
    }
}
