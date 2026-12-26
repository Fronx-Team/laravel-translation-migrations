<?php

namespace Fronx\TranslationMigrations\Commands;

use Fronx\TranslationMigrations\Commands\Concerns\DescribesTeamMigrations;
use Fronx\TranslationMigrations\TranslationMigrator;
use Illuminate\Console\Command;

class RollbackTranslationsCommand extends Command
{
    use DescribesTeamMigrations;

    protected $signature = 'translation:rollback {--team= : Only roll back the migrations of this team}';

    protected $description = 'Roll back the last batch of translation migrations of every team';

    public function handle(TranslationMigrator $translationMigrator): int
    {
        $rolledBackMigrationsByTeam = $translationMigrator->rollback($this->option('team'));

        if (collect($rolledBackMigrationsByTeam)->flatten()->isEmpty()) {
            $this->components->info('Nothing to roll back.');

            return self::SUCCESS;
        }

        $this->components->info('Rolling back translation migrations.');

        foreach ($rolledBackMigrationsByTeam as $teamId => $rolledBackMigrations) {
            foreach ($rolledBackMigrations as $rolledBackMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $rolledBackMigration), '<fg=green;options=bold>DONE</>');
            }
        }

        return self::SUCCESS;
    }
}
