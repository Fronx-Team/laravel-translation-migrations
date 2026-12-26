<?php

use Fronx\TranslationMigrations\TranslationMigrator;
use Illuminate\Support\Facades\DB;

it('adds the texts to the languages the app has, and skips the others', function () {
    $englishId = $this->createLanguage('en');
    $this->useTranslationMigrations('add_form_translations');

    app(TranslationMigrator::class)->migrate();

    expect($this->textsOfLanguage($englishId))->toBe(['form.cancel' => 'Cancel', 'form.save' => 'Save'])
        ->and(DB::table('translations')->count())->toBe(2);
});

it('runs each migration only once', function () {
    $this->createLanguage('en');
    $this->useTranslationMigrations('add_form_translations', 'rename_save_button');
    $translationMigrator = app(TranslationMigrator::class);

    expect($translationMigrator->migrate())->toBe([
        '' => ['2026_01_01_000000_add_form_translations', '2026_01_02_000000_rename_save_button'],
    ])->and($translationMigrator->migrate())->toBe(['' => []]);
});

it('leaves untouched a text the app already has', function () {
    $englishId = $this->createLanguage('en');
    DB::table('translations')->insert([
        'id' => 'b7c0f1e2-0000-7000-8000-000000000001',
        'language_id' => $englishId,
        'key' => 'form.save',
        'value' => 'Store',
        'is_overridden' => true,
    ]);
    $this->useTranslationMigrations('add_form_translations');

    app(TranslationMigrator::class)->migrate();

    expect($this->textsOfLanguage($englishId))->toBe(['form.cancel' => 'Cancel', 'form.save' => 'Store']);
});

it('corrects the shipped texts, but not the texts the app rewrote', function () {
    $englishId = $this->createLanguage('en');
    $frenchId = $this->createLanguage('fr');
    $translationMigrator = app(TranslationMigrator::class);

    $this->useTranslationMigrations('add_form_translations');
    $translationMigrator->migrate();
    $this->rewriteText($frenchId, 'form.save', 'Sauvegarder');

    $this->useTranslationMigrations('rename_save_button');
    $translationMigrator->migrate();

    expect($this->textsOfLanguage($englishId)['form.save'])->toBe('Save changes')
        ->and($this->textsOfLanguage($frenchId)['form.save'])->toBe('Sauvegarder');
});

it('removes keys from every language, with the texts the app rewrote', function () {
    $englishId = $this->createLanguage('en');
    $frenchId = $this->createLanguage('fr');
    $translationMigrator = app(TranslationMigrator::class);

    $this->useTranslationMigrations('add_form_translations');
    $translationMigrator->migrate();
    $this->rewriteText($frenchId, 'form.cancel', 'Abandonner');

    $this->useTranslationMigrations('remove_cancel_button');
    $translationMigrator->migrate();

    expect($this->textsOfLanguage($englishId))->toBe(['form.save' => 'Save'])
        ->and($this->textsOfLanguage($frenchId))->toBe(['form.save' => 'Enregistrer']);
});

it('rolls back only the last batch', function () {
    $englishId = $this->createLanguage('en');
    $translationMigrator = app(TranslationMigrator::class);

    $this->useTranslationMigrations('add_form_translations');
    $translationMigrator->migrate();

    $this->useTranslationMigrations('rename_save_button');
    $translationMigrator->migrate();

    expect($translationMigrator->rollback())->toBe(['' => ['2026_01_02_000000_rename_save_button']])
        ->and($this->textsOfLanguage($englishId))->toBe(['form.cancel' => 'Cancel', 'form.save' => 'Save'])
        ->and($translationMigrator->status())->toBe([
            '' => [
                'ran' => ['2026_01_01_000000_add_form_translations'],
                'pending' => ['2026_01_02_000000_rename_save_button'],
            ],
        ]);
});

it('gives a language added later the texts of the migrations already run, in the order they ran', function () {
    $englishId = $this->createLanguage('en');
    $this->useTranslationMigrations('add_form_translations', 'rename_save_button', 'remove_cancel_button');
    $translationMigrator = app(TranslationMigrator::class);
    $translationMigrator->migrate();
    $this->rewriteText($englishId, 'form.save', 'Store');

    $frenchId = $this->createLanguage('fr');

    expect($translationMigrator->migrateLanguage('fr'))->toBe([
        '' => [
            '2026_01_01_000000_add_form_translations',
            '2026_01_02_000000_rename_save_button',
            '2026_01_03_000000_remove_cancel_button',
        ],
    ])->and($this->textsOfLanguage($frenchId))->toBe(['form.save' => 'Enregistrer les modifications'])
        ->and($this->textsOfLanguage($englishId))->toBe(['form.save' => 'Store']);
});

it('leaves the pending migrations to the next migrate when it gives a language its texts', function () {
    $this->createLanguage('en');
    $translationMigrator = app(TranslationMigrator::class);

    $this->useTranslationMigrations('add_form_translations');
    $translationMigrator->migrate();
    $this->useTranslationMigrations('rename_save_button');

    $frenchId = $this->createLanguage('fr');

    expect($translationMigrator->migrateLanguage('fr'))->toBe(['' => ['2026_01_01_000000_add_form_translations']])
        ->and($this->textsOfLanguage($frenchId)['form.save'])->toBe('Enregistrer');
});
