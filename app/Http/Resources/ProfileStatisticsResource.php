<?php

namespace App\Http\Resources;

use App\Models\Group;
use App\Models\Profile;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Gespeicherte Kennzahlen eines Profils als Zahlen; Formatierung und Darstellung liegen im Frontend.
 *
 * @mixin Profile
 *
 * @phpstan-type Row array{label: string, value: string}
 * @phpstan-type Balance array{total: int, won: int, lost: int, winrate: ?float}
 * @phpstan-type Record array{value: int, period: ?string}
 */
class ProfileStatisticsResource extends JsonResource
{
    public const MINIMUM_GAMES = 10;

    private const OPPORTUNITY_COSTS_ABOVE_GAMES = 150;

    private const MINUTES_PER_GAME = 8;

    private const HOURLY_WAGE = 11.5;

    public static $wrap = null;

    /**
     * @return array{joinedLabel: string, statistics: ?array<string, mixed>, opportunityCosts: ?list<Row>}
     */
    public function toArray(Request $request): array
    {
        return [
            'joinedLabel' => $this->joinedLabel(),
            'statistics' => $this->games >= self::MINIMUM_GAMES ? $this->statistics() : null,
            'opportunityCosts' => $this->games > self::OPPORTUNITY_COSTS_ABOVE_GAMES ? $this->opportunityCosts() : null,
        ];
    }

    private function joinedLabel(): string
    {
        $prefix = (int) $this->group_id === Group::EWIGE_LISTE_ID ? 'Registriert seit dem' : 'Der Liste beigetreten am';

        return $prefix.' '.$this->created_at->format('d.m.Y');
    }

    /**
     * @return array{
     *     points: array{total: int, thisMonth: int, perGame: ?float, perWin: ?float, perLoss: ?float},
     *     games: array{total: int, thisMonth: int, perDay: ?float, won: int, lost: int, winrate: ?float},
     *     normalGames: Balance,
     *     againstSolo: ?Balance,
     *     soli: array{total: int, won: int, lost: int, winrate: ?float, gamesPerSolo: ?int, points: int, pointsPerSolo: ?float},
     *     records: array<string, Record>,
     *     gamesCreated: array{total: int, rate: ?float}
     * }
     */
    private function statistics(): array
    {
        return [
            'points' => [
                'total' => (int) $this->points,
                'thisMonth' => (int) $this->pointsThisMonth,
                'perGame' => $this->decimal($this->pointsPerGame),
                'perWin' => $this->decimal($this->pointsPerWin),
                'perLoss' => $this->decimal($this->pointsPerLose),
            ],
            'games' => [
                'total' => (int) $this->games,
                'thisMonth' => (int) $this->gamesThisMonth,
                'perDay' => $this->decimal($this->gamesPerDay),
                'won' => (int) $this->gamesWon,
                'lost' => (int) $this->gamesLost,
                'winrate' => $this->decimal($this->winrate),
            ],
            'normalGames' => [
                'total' => (int) $this->normalGames,
                'won' => (int) $this->normalGamesWon,
                'lost' => (int) $this->normalGamesLost,
                'winrate' => $this->decimal($this->normalGameWinrate),
            ],
            'againstSolo' => $this->againstSolo(),
            'soli' => [
                'total' => (int) $this->soli,
                'won' => (int) $this->soliWon,
                'lost' => (int) $this->soliLost,
                'winrate' => $this->decimal($this->soloWinrate),
                'gamesPerSolo' => $this->soloRate === null ? null : (int) $this->soloRate,
                'points' => (int) $this->soloPoints,
                'pointsPerSolo' => $this->decimal($this->pointsPerSolo),
            ],
            'records' => [
                'mostGamesDay' => $this->record($this->mostGamesDay, $this->onDay($this->mostGamesDayDate)),
                'mostGamesMonth' => $this->record(
                    $this->mostGamesMonth,
                    $this->mostGamesMonthDate ? "im {$this->mostGamesMonthDate->isoFormat('MMMM YYYY')}" : null,
                ),
                'highestPoints' => $this->record($this->highestPoints, $this->onDay($this->highestPointsDate)),
                'lowestPoints' => $this->record($this->lowestPoints, $this->onDay($this->lowestPointsDate)),
                'winStreak' => $this->record($this->winStreak, $this->streakPeriod($this->winStreakStart, $this->winStreakEnd)),
                'loseStreak' => $this->record($this->loseStreak, $this->streakPeriod($this->loseStreakStart, $this->loseStreakEnd)),
            ],
            'gamesCreated' => [
                'total' => (int) $this->gamesCreated,
                'rate' => $this->decimal($this->gamesCreateRate),
            ],
        ];
    }

    /**
     * Was weder Normalspiel noch eigenes Solo ist, war ein Spiel gegen ein fremdes Solo. Fehlspiele
     * zählen zu den Normalspielen.
     *
     * @return ?Balance
     */
    private function againstSolo(): ?array
    {
        if ($this->normalGames === null) {
            return null;
        }

        $total = $this->games - $this->normalGames - $this->soli;
        $won = $this->gamesWon - $this->normalGamesWon - $this->soliWon;

        return [
            'total' => $total,
            'won' => $won,
            'lost' => $this->gamesLost - $this->normalGamesLost - $this->soliLost,
            'winrate' => $total === 0 ? null : round($won / $total * 100, 1),
        ];
    }

    /**
     * @return list<Row>
     */
    private function opportunityCosts(): array
    {
        $minutes = $this->games * self::MINUTES_PER_GAME;
        $days = intdiv($minutes, 60 * 24);
        $hours = intdiv($minutes, 60) % 24;

        return [
            $this->row('Zeit', ($days > 0 ? "{$days}d " : '')."{$hours}h ".($minutes % 60).'min'),
            $this->row('Entgangenes Hiwi-Gehalt', number_format($minutes / 60 * self::HOURLY_WAGE, 2, ',', '.').' €'),
            $this->row('ECTS', number_format($minutes / 60 / 30, 1, ',', '.')),
            $this->row('Vorlesungsdoppelstunden', number_format($minutes / 90, 0, ',', '.')),
        ];
    }

    /**
     * @return Row
     */
    private function row(string $label, string $value): array
    {
        return ['label' => $label, 'value' => $value];
    }

    /**
     * Ein Rekord von 0 stammt aus dem Startwert der Berechnung und hat kein sinnvolles Datum.
     *
     * @return Record
     */
    private function record(?int $value, ?string $period): array
    {
        $value = (int) $value;

        return ['value' => $value, 'period' => $value === 0 ? null : $period];
    }

    /**
     * Die Casts des Profils liefern Dezimalzahlen als String.
     */
    private function decimal(?string $value): ?float
    {
        return $value === null ? null : (float) $value;
    }

    private function onDay(?Carbon $date): ?string
    {
        return $date ? "am {$date->format('j.n.Y')}" : null;
    }

    private function streakPeriod(?Carbon $start, ?Carbon $end): ?string
    {
        if ($start === null || $end === null) {
            return null;
        }

        if ($start->isSameDay($end)) {
            return $this->onDay($start);
        }

        $startFormat = $start->isSameYear($end) ? 'j.n.' : 'j.n.Y';

        return "{$start->format($startFormat)} – {$end->format('j.n.Y')}";
    }
}
