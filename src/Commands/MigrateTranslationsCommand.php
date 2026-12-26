<?php

namespace Fronx\TranslationMigrations\Commands;

use Fronx\TranslationMigrations\Commands\Concerns\DescribesTeamMigrations;
use Fronx\TranslationMigrations\TranslationMigrator;
use Illuminate\Console\Command;

class MigrateTranslationsCommand extends Command
{
    use DescribesTeamMigrations;

    protected $signature = 'translation:migrate {--team= : Only run the migrations of this team}';

    protected $description = 'Run the pending translation migrations of every team';

    public function handle(TranslationMigrator $translationMigrator): int
    {
        $appliedMigrationsByTeam = $translationMigrator->migrate($this->option('team'));

        if (collect($appliedMigrationsByTeam)->flatten()->isEmpty()) {
            $this->components->info('Nothing to migrate.');

            return self::SUCCESS;
        }

        $this->components->info('Running translation migrations.');

        foreach ($appliedMigrationsByTeam as $teamId => $appliedMigrations) {
            foreach ($appliedMigrations as $appliedMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $appliedMigration), '<fg=green;options=bold>DONE</>');
            }
        }

        return self::SUCCESS;
    }
}
