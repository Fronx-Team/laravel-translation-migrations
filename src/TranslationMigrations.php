<?php

namespace Fronx\TranslationMigrations;

use Closure;
use LogicException;

class TranslationMigrations
{
    /** @var (Closure(): iterable<int|string>)|null */
    private static ?Closure $teamsResolver = null;

    /** @var (Closure(int|string, Closure(): mixed): mixed)|null */
    private static ?Closure $teamContextRunner = null;

    /**
     * Tell the package which teams the translation migrations run for.
     *
     * @param  Closure(): iterable<int|string>  $teamsResolver
     */
    public static function resolveTeamsUsing(Closure $teamsResolver): void
    {
        self::$teamsResolver = $teamsResolver;
    }

    /**
     * Run the migrations of each team inside the app's own context for it, such as an initialized tenant.
     *
     * @param  Closure(int|string, Closure(): mixed): mixed  $teamContextRunner
     */
    public static function runInTeamUsing(Closure $teamContextRunner): void
    {
        self::$teamContextRunner = $teamContextRunner;
    }

    /**
     * @return list<int|string>
     */
    public static function teams(): array
    {
        if (self::$teamsResolver === null) {
            throw new LogicException('Translation teams are enabled: register the teams with TranslationMigrations::resolveTeamsUsing() in a service provider.');
        }

        return collect((self::$teamsResolver)())->values()->all();
    }

    /**
     * Run a callback as the given team, inside the app's context runner when it registered one.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $runAsTeam
     * @return TResult
     */
    public static function runInTeam(int|string $teamId, Closure $runAsTeam): mixed
    {
        if (self::$teamContextRunner === null) {
            return $runAsTeam();
        }

        return (self::$teamContextRunner)($teamId, $runAsTeam);
    }

    public static function teamsAreEnabled(): bool
    {
        return (bool) config('translation-migrations.teams');
    }

    public static function teamForeignKey(): string
    {
        return config('translation-migrations.team_foreign_key');
    }

    public static function forgetTeamResolvers(): void
    {
        self::$teamsResolver = null;
        self::$teamContextRunner = null;
    }
}
