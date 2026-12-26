<?php

namespace Fronx\TranslationMigrations;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class Migration
{
    private const int TRANSLATIONS_PER_INSERT_QUERY = 500;

    private int|string|null $teamId = null;

    private ?string $onlyLanguageCode = null;

    abstract public function up(): void;

    abstract public function down(): void;

    /**
     * Write the texts of this team, the one the migrator is running.
     */
    public function forTeam(int|string|null $teamId): static
    {
        $this->teamId = $teamId;

        return $this;
    }

    /**
     * Write the texts of one language only, to give a language added later what its team already received.
     */
    public function onlyForLanguage(?string $languageCode): static
    {
        $this->onlyLanguageCode = $languageCode;

        return $this;
    }

    /**
     * Add texts to the languages of the team that have these codes, leaving untouched a text already there.
     *
     * @param  array<string, array<string, string>>  $textsByLanguageCode  such as ['en' => ['form.save' => 'Save']]
     */
    protected function addMany(array $textsByLanguageCode): void
    {
        $addedAt = now();
        $addedTranslations = [];

        foreach ($this->languageIdsByCode(array_keys($textsByLanguageCode)) as $languageCode => $languageId) {
            foreach ($textsByLanguageCode[$languageCode] as $translationKey => $text) {
                $addedTranslations[] = [
                    'id' => (string) Str::uuid7(),
                    ...$this->teamColumn(),
                    'language_id' => $languageId,
                    'key' => (string) $translationKey,
                    'value' => $text,
                    'is_overridden' => false,
                    'created_at' => $addedAt,
                    'updated_at' => $addedAt,
                ];
            }
        }

        foreach (array_chunk($addedTranslations, self::TRANSLATIONS_PER_INSERT_QUERY) as $addedTranslationsChunk) {
            $this->translations()->insertOrIgnore($addedTranslationsChunk);
        }
    }

    /**
     * Correct texts the team received, in its languages that have these codes, except the texts the team rewrote.
     *
     * @param  array<string, array<string, string>>  $textsByLanguageCode  such as ['en' => ['form.save' => 'Save changes']]
     */
    protected function updateMany(array $textsByLanguageCode): void
    {
        $updatedAt = now();

        foreach ($this->languageIdsByCode(array_keys($textsByLanguageCode)) as $languageCode => $languageId) {
            foreach ($textsByLanguageCode[$languageCode] as $translationKey => $text) {
                $this->translations()
                    ->where('language_id', $languageId)
                    ->where('key', (string) $translationKey)
                    ->where('is_overridden', false)
                    ->update(['value' => $text, 'updated_at' => $updatedAt]);
            }
        }
    }

    /**
     * Remove keys from every language of the team, with the texts the team rewrote.
     *
     * @param  list<string>  $translationKeys
     */
    protected function removeMany(array $translationKeys): void
    {
        $this->translations()
            ->whereIn('language_id', $this->languageIdsByCode())
            ->whereIn('key', $translationKeys)
            ->delete();
    }

    /**
     * @param  list<string>|null  $languageCodes  every language of the team when null
     * @return array<string, int|string>
     */
    private function languageIdsByCode(?array $languageCodes = null): array
    {
        return DB::table(config('translation-migrations.languages_table'))
            ->when(TranslationMigrations::teamsAreEnabled(), fn (Builder $teamLanguages) => $teamLanguages->where(TranslationMigrations::teamForeignKey(), $this->teamId))
            ->when($languageCodes !== null, fn (Builder $teamLanguages) => $teamLanguages->whereIn('code', $languageCodes))
            ->when($this->onlyLanguageCode !== null, fn (Builder $teamLanguages) => $teamLanguages->where('code', $this->onlyLanguageCode))
            ->pluck('id', 'code')
            ->all();
    }

    /**
     * @return array<string, int|string|null>
     */
    private function teamColumn(): array
    {
        return TranslationMigrations::teamsAreEnabled() ? [TranslationMigrations::teamForeignKey() => $this->teamId] : [];
    }

    private function translations(): Builder
    {
        return DB::table(config('translation-migrations.translations_table'));
    }
}
