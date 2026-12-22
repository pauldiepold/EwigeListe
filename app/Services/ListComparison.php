<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Collection;

/**
 * Vergleicht ein Profil mit den übrigen Profilen seiner Liste. Jede Person zählt gleich viel: Über alle
 * Spiele gemittelt wäre der Punkteschnitt immer 0, weil sich die Punkte eines Spiels aufheben.
 *
 * @phpstan-type Distribution array{own: float, values: list<float>, rank: int}
 */
class ListComparison
{
    /** Wie bei den Rekorden zur Gewinnrate (`Group::RECORD_DEFINITIONS`): mehr als so viele Spiele bzw. Soli. */
    private const ABOVE_GAMES = 50;

    private const ABOVE_SOLI = 10;

    private const MINIMUM_PROFILES = 3;

    /**
     * `null`, wenn das Profil zu wenige Spiele hat oder in der Liste zu wenige vergleichbar sind.
     *
     * @return array{
     *     size: int,
     *     aboveGames: int,
     *     aboveSoli: int,
     *     ranks: array{points: int, games: int, winrate: int},
     *     averages: array{games: ?float, normalGames: ?float, againstSolo: ?float, soli: ?float},
     *     distributions: array{winrate: ?Distribution, pointsPerGame: ?Distribution, gamesPerSolo: ?Distribution, games: ?Distribution}
     * }|null
     */
    public function forProfile(Profile $profile): ?array
    {
        if ($profile->games <= self::ABOVE_GAMES) {
            return null;
        }

        $profiles = Profile::where('group_id', $profile->group_id)->where('games', '>', self::ABOVE_GAMES)->get();

        if ($profiles->count() < self::MINIMUM_PROFILES) {
            return null;
        }

        $withSoli = $profiles->where('soli', '>', self::ABOVE_SOLI);
        $againstSoloWinrates = $profiles
            ->map(fn (Profile $other): ?array => $other->againstSolo())
            ->where('total', '>', self::ABOVE_SOLI)
            ->pluck('winrate');

        return [
            'size' => $profiles->count(),
            'aboveGames' => self::ABOVE_GAMES,
            'aboveSoli' => self::ABOVE_SOLI,
            'ranks' => [
                'points' => $this->rank($profiles, $profile, 'points'),
                'games' => $this->rank($profiles, $profile, 'games'),
                'winrate' => $this->rank($profiles, $profile, 'winrate'),
            ],
            'averages' => [
                'games' => $this->average($profiles->pluck('winrate')),
                'normalGames' => $this->average($profiles->pluck('normalGameWinrate')),
                'againstSolo' => $this->average($againstSoloWinrates),
                'soli' => $this->average($withSoli->pluck('soloWinrate')),
            ],
            'distributions' => [
                'winrate' => $this->distribution($profiles, $profile, 'winrate'),
                'pointsPerGame' => $this->distribution($profiles, $profile, 'pointsPerGame'),
                'gamesPerSolo' => $this->distribution($withSoli, $profile, 'soloRate', lowestFirst: true),
                'games' => $this->distribution($profiles, $profile, 'games'),
            ],
        ];
    }

    /**
     * Gleiche Werte teilen sich einen Platz.
     *
     * @param  Collection<int, Profile>  $profiles
     */
    private function rank(Collection $profiles, Profile $profile, string $column, bool $lowestFirst = false): int
    {
        $own = (float) $profile->{$column};

        return 1 + $profiles
            ->filter(fn (Profile $other): bool => $lowestFirst
                ? (float) $other->{$column} < $own
                : (float) $other->{$column} > $own)
            ->count();
    }

    /**
     * @param  Collection<int, float|string|null>  $winrates
     */
    private function average(Collection $winrates): ?float
    {
        $winrates = $winrates->whereNotNull();

        return $winrates->isEmpty() ? null : round((float) $winrates->avg(), 1);
    }

    /**
     * @param  Collection<int, Profile>  $profiles
     * @return ?Distribution
     */
    private function distribution(Collection $profiles, Profile $profile, string $column, bool $lowestFirst = false): ?array
    {
        $profiles = $profiles->whereNotNull($column);

        if ($profiles->doesntContain('id', $profile->id)) {
            return null;
        }

        return [
            'own' => (float) $profile->{$column},
            'values' => $profiles->map(fn (Profile $other): float => (float) $other->{$column})->sort()->values()->all(),
            'rank' => $this->rank($profiles, $profile, $column, $lowestFirst),
        ];
    }
}
