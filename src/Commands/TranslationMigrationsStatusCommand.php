<?php

namespace Fronx\TranslationMigrations\Commands;

use Fronx\TranslationMigrations\Commands\Concerns\DescribesTeamMigrations;
use Fronx\TranslationMigrations\TranslationMigrator;
use Illuminate\Console\Command;

class TranslationMigrationsStatusCommand extends Command
{
    use DescribesTeamMigrations;

    protected $signature = 'translation:migrate:status';

    protected $description = 'Show which translation migrations ran and which are pending, for every team';

    public function handle(TranslationMigrator $translationMigrator): int
    {
        $statusByTeam = $translationMigrator->status();

        if (collect($statusByTeam)->flatten()->isEmpty()) {
            $this->components->info('No translation migrations found.');

            return self::SUCCESS;
        }

        foreach ($statusByTeam as $teamId => $teamStatus) {
            foreach ($teamStatus['ran'] as $ranMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $ranMigration), '<fg=green;options=bold>Ran</>');
            }

            foreach ($teamStatus['pending'] as $pendingMigration) {
                $this->components->twoColumnDetail($this->teamMigrationLabel($teamId, $pendingMigration), '<fg=yellow;options=bold>Pending</>');
            }
        }

        return self::SUCCESS;
    }
}
