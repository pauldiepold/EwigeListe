<?php

namespace App\Services;

use App\Models\Badge;
use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\Group;
use App\Models\Player;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Punktestand einer Liste im laufenden Monat. Solange im neuen Monat noch
 * niemand gespielt hat, gilt der letzte Monat mit Spielen.
 */
class MonthStandings
{
    private const TOP_PLACES = 3;

    /**
     * `standings` enthält die ersten drei nach Punkten und den Betrachter, falls er dahinter liegt.
     *
     * @return ?array{
     *     year: int,
     *     month: int,
     *     gamesCount: int,
     *     roundsCount: int,
     *     standings: list<array{rank: int, playerId: int, firstName: string, avatarPath: ?string, path: ?string, points: int, isOwn: bool}>,
     *     mostGames: array{value: int, holders: list<array{firstName: string, path: ?string}>},
     *     previousWinner: ?array{month: int, firstName: string, path: ?string, points: int}
     * }
     */
    public function forGroup(Group $group, User $viewer): ?array
    {
        $latestGameAt = $this->gamesOf($group)->max('created_at');

        if ($latestGameAt === null) {
            return null;
        }

        $month = CarbonImmutable::parse($latestGameAt)->startOfMonth();
        $counts = $this->inMonth($this->gamesOf($group), $month)
            ->toBase()
            ->selectRaw('COUNT(*) AS games, COUNT(DISTINCT round_id) AS rounds')
            ->first();
        $results = $this->resultsByPlayer($group, $month);
        $players = Player::with('user')
            ->withExists(['profiles as is_member' => fn (Builder $query) => $query->where('group_id', $group->id)])
            ->findMany($results->pluck('player_id'))
            ->keyBy('id');

        return [
            'year' => $month->year,
            'month' => $month->month,
            'gamesCount' => (int) $counts->games,
            'roundsCount' => (int) $counts->rounds,
            'standings' => $this->standings($results, $players, $group, $viewer),
            'mostGames' => $this->mostGames($results, $players, $group, $viewer),
            'previousWinner' => $this->winnerOf($group, $month->subMonth(), $viewer),
        ];
    }

    /**
     * @return Builder<Game>
     */
    private function gamesOf(Group $group): Builder
    {
        return Game::query()->whereHas(
            'round.groups',
            fn (Builder $query) => $query->where('groups.id', $group->id),
        );
    }

    /**
     * @param  Builder<Game>  $games
     * @return Builder<Game>
     */
    private function inMonth(Builder $games, CarbonImmutable $month): Builder
    {
        return $games
            ->where('games.created_at', '>=', $month)
            ->where('games.created_at', '<', $month->addMonth());
    }

    /**
     * @return Collection<int, object{player_id: int, points: int, games: int}>
     */
    private function resultsByPlayer(Group $group, CarbonImmutable $month): Collection
    {
        return GamePlayer::query()
            ->whereIn('game_id', $this->inMonth($this->gamesOf($group), $month)->select('games.id'))
            ->toBase()
            ->selectRaw('player_id, SUM(points) AS points, COUNT(*) AS games')
            ->groupBy('player_id')
            ->orderByDesc('points')
            ->orderBy('player_id')
            ->get()
            ->map(fn (object $row): object => (object) [
                'player_id' => (int) $row->player_id,
                'points' => (int) $row->points,
                'games' => (int) $row->games,
            ]);
    }

    /**
     * @param  Collection<int, object{player_id: int, points: int, games: int}>  $results
     * @param  EloquentCollection<int, Player>  $players
     * @return list<array{rank: int, playerId: int, firstName: string, avatarPath: ?string, path: ?string, points: int, isOwn: bool}>
     */
    private function standings(Collection $results, EloquentCollection $players, Group $group, User $viewer): array
    {
        return $results
            ->filter(fn (object $result, int $index): bool => $index < self::TOP_PLACES || $result->player_id === $viewer->player_id)
            ->map(fn (object $result): array => [
                'rank' => $results->where('points', '>', $result->points)->count() + 1,
                'playerId' => $result->player_id,
                'firstName' => $players[$result->player_id]->first_name,
                'avatarPath' => $players[$result->player_id]->avatar_path,
                'path' => $this->profilePath($players[$result->player_id], $group, $viewer),
                'points' => $result->points,
                'isOwn' => $result->player_id === $viewer->player_id,
            ])
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, object{player_id: int, points: int, games: int}>  $results
     * @param  EloquentCollection<int, Player>  $players
     * @return array{value: int, holders: list<array{firstName: string, path: ?string}>}
     */
    private function mostGames(Collection $results, EloquentCollection $players, Group $group, User $viewer): array
    {
        $highest = (int) $results->max('games');

        return [
            'value' => $highest,
            'holders' => $results
                ->where('games', $highest)
                ->map(fn (object $result): array => [
                    'firstName' => $players[$result->player_id]->first_name,
                    'path' => $this->profilePath($players[$result->player_id], $group, $viewer),
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * Wer die Liste verlassen hat, hat dort kein Profil mehr.
     */
    private function profilePath(Player $player, Group $group, User $viewer): ?string
    {
        return $player->pathFor($viewer, $player->is_member ? $group : null);
    }

    /**
     * Wer das Punkte-Abzeichen des Monats hat; `null`, wenn es niemand gewonnen hat.
     *
     * @return ?array{month: int, firstName: string, path: ?string, points: int}
     */
    private function winnerOf(Group $group, CarbonImmutable $month, User $viewer): ?array
    {
        /** @var ?Badge $badge */
        $badge = $group->badges()
            ->with('player')
            ->where('type', 'points')
            ->where('year', $month->year)
            ->where('month', $month->month)
            ->first();

        if ($badge === null) {
            return null;
        }

        return [
            'month' => $month->month,
            'firstName' => $badge->player->first_name,
            'path' => $badge->playerPathFor($viewer),
            'points' => (int) $badge->value,
        ];
    }
}
