<?php

use Fronx\TranslationMigrations\TranslationMigrations;
use Fronx\TranslationMigrations\TranslationMigrator;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    TranslationMigrations::resolveTeamsUsing(fn () => [1, 2]);

    $this->useTranslationMigrations('add_form_translations');
});

it('runs the migrations once for each team, in its own languages', function () {
    $firstTeamEnglishId = $this->createLanguage('en', 1);
    $secondTeamEnglishId = $this->createLanguage('en', 2);

    expect(app(TranslationMigrator::class)->migrate())->toBe([
        1 => ['2026_01_01_000000_add_form_translations'],
        2 => ['2026_01_01_000000_add_form_translations'],
    ])->and($this->textsOfLanguage($firstTeamEnglishId))->toBe(['form.cancel' => 'Cancel', 'form.save' => 'Save'])
        ->and($this->textsOfLanguage($secondTeamEnglishId))->toBe(['form.cancel' => 'Cancel', 'form.save' => 'Save'])
        ->and(DB::table('translations')->where('language_id', $secondTeamEnglishId)->pluck('team_id')->unique()->all())->toBe(['2']);
});

it('migrates only the given team', function () {
    $translationMigrator = app(TranslationMigrator::class);

    expect($translationMigrator->migrate(2))->toBe([2 => ['2026_01_01_000000_add_form_translations']])
        ->and($translationMigrator->status())->toBe([
            1 => ['ran' => [], 'pending' => ['2026_01_01_000000_add_form_translations']],
            2 => ['ran' => ['2026_01_01_000000_add_form_translations'], 'pending' => []],
        ]);
});

it('runs each team inside the context the app provides', function () {
    $teamsRunInContext = [];

    TranslationMigrations::runInTeamUsing(function (int|string $teamId, Closure $runAsTeam) use (&$teamsRunInContext) {
        $teamsRunInContext[] = $teamId;

        return $runAsTeam();
    });

    app(TranslationMigrator::class)->migrate();

    expect($teamsRunInContext)->toBe([1, 2]);
});

it('asks the app for its teams when none are registered', function () {
    TranslationMigrations::forgetTeamResolvers();

    app(TranslationMigrator::class)->migrate();
})->throws(LogicException::class, 'resolveTeamsUsing');

it('rolls back the texts of the given team only', function () {
    $firstTeamEnglishId = $this->createLanguage('en', 1);
    $secondTeamEnglishId = $this->createLanguage('en', 2);
    $translationMigrator = app(TranslationMigrator::class);
    $translationMigrator->migrate();

    $translationMigrator->rollback(1);

    expect($this->textsOfLanguage($firstTeamEnglishId))->toBe([])
        ->and($this->textsOfLanguage($secondTeamEnglishId))->toBe(['form.cancel' => 'Cancel', 'form.save' => 'Save']);
});

it('gives a language added later the texts of its own team only', function () {
    $this->createLanguage('en', 1);
    $this->createLanguage('en', 2);
    $translationMigrator = app(TranslationMigrator::class);
    $translationMigrator->migrate();

    $firstTeamFrenchId = $this->createLanguage('fr', 1);
    $secondTeamFrenchId = $this->createLanguage('fr', 2);

    expect($translationMigrator->migrateLanguage('fr', 1))->toBe([1 => ['2026_01_01_000000_add_form_translations']])
        ->and($this->textsOfLanguage($firstTeamFrenchId))->toBe(['form.cancel' => 'Annuler', 'form.save' => 'Enregistrer'])
        ->and($this->textsOfLanguage($secondTeamFrenchId))->toBe([]);
});

it('migrates one team from the console', function () {
    $this->artisan('translation:migrate', ['--team' => 2])
        ->expectsOutputToContain('[2] 2026_01_01_000000_add_form_translations')
        ->assertSuccessful();
});
