<?php

namespace App\Services;

use App\Models\Game;
use App\Models\GamePlayer;
use App\Models\Player;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

/**
 * Mit wem und gegen wen die Punkte eines Profils zustande kommen und wie viele Runden es gewonnen hat.
 *
 * @phpstan-type PersonBalance array{id: int, name: string, path: string, games: int, plus: float, minus: float}
 */
class TableStatistics
{
    /** Erst ab so vielen gemeinsamen bzw. gegeneinander gespielten Spielen erscheint eine Person. */
    private const MINIMUM_GAMES = 30;

    /**
     * `minus` ist immer positiv. `otherPointFlows` fasst alle zusammen, die nicht einzeln erscheinen, damit
     * die Salden zusammen den Punktestand ergeben.
     *
     * @return array{
     *     minimumGames: int,
     *     rounds: array{total: int, won: int},
     *     duos: list<PersonBalance>,
     *     pointFlows: list<PersonBalance>,
     *     otherPointFlows: array{plus: float, minus: float}|null
     * }
     */
    public function forProfile(Profile $profile): array
    {
        $duos = $this->duos($profile);
        $pointFlows = $this->pointFlows($profile);
        $players = Player::whereIn('id', $duos->concat($pointFlows)->where('games', '>=', self::MINIMUM_GAMES)->pluck('player_id')->unique())
            ->where('hide', false)
            ->withExists(['profiles as is_member' => fn (EloquentBuilder $query) => $query->where('group_id', $profile->group_id)])
            ->get()
            ->keyBy('id');

        [$namedFlows, $otherFlows] = $pointFlows->partition(
            fn (object $row): bool => $this->isNamed($row, $players)
        );

        return [
            'minimumGames' => self::MINIMUM_GAMES,
            'rounds' => $this->rounds($profile),
            'duos' => $this->balances($duos->filter(fn (object $row): bool => $this->isNamed($row, $players)), $players, $profile),
            'pointFlows' => $this->balances($namedFlows, $players, $profile),
            'otherPointFlows' => $otherFlows->isEmpty() ? null : [
                'plus' => (float) $otherFlows->sum('plus'),
                'minus' => (float) $otherFlows->sum('minus'),
            ],
        ];
    }

    /**
     * Punkte aus Normalspielen auf derselben Seite. Gegen ein Solo oder nach einem Fehlspiel stehen immer
     * drei zusammen, das sagt wenig über ein Duo.
     *
     * @return Collection<int, object>
     */
    private function duos(Profile $profile): Collection
    {
        return $this->gamesWithOthers($profile)
            ->whereColumn('others.won', 'own.won')
            ->where('games.solo', false)
            ->where('games.misplay', false)
            ->selectRaw('SUM(CASE WHEN own.won = 1 THEN own.points ELSE 0 END) AS plus')
            ->selectRaw('SUM(CASE WHEN own.won = 0 THEN -own.points ELSE 0 END) AS minus')
            ->get();
    }

    /**
     * Die eigenen Punkte verteilen sich gleichmäßig auf alle auf der Gegenseite: zwei im Normalspiel, drei
     * beim eigenen Solo oder eigenen Fehlspiel, sonst eine Person.
     *
     * @return Collection<int, object>
     */
    private function pointFlows(Profile $profile): Collection
    {
        $share = 'own.points * 1.0 / CASE
            WHEN own.soloist = 1 OR own.misplayed = 1 THEN 3
            WHEN games.solo = 1 OR games.misplay = 1 THEN 1
            ELSE 2 END';

        return $this->gamesWithOthers($profile)
            ->whereColumn('others.won', '<>', 'own.won')
            ->selectRaw("SUM(CASE WHEN own.won = 1 THEN $share ELSE 0 END) AS plus")
            ->selectRaw("SUM(CASE WHEN own.won = 0 THEN -($share) ELSE 0 END) AS minus")
            ->get();
    }

    /**
     * Eine Zeile je Person, die in einem Spiel des Profils mit am Tisch saß.
     */
    private function gamesWithOthers(Profile $profile): Builder
    {
        return GamePlayer::query()
            ->toBase()
            ->from('game_player', 'own')
            ->join('games', 'games.id', '=', 'own.game_id')
            ->join('group_round', 'group_round.round_id', '=', 'games.round_id')
            ->join('game_player as others', 'others.game_id', '=', 'own.game_id')
            ->where('own.player_id', $profile->player_id)
            ->where('group_round.group_id', $profile->group_id)
            ->whereColumn('others.player_id', '<>', 'own.player_id')
            ->groupBy('others.player_id')
            ->select('others.player_id')
            ->selectRaw('COUNT(*) AS games');
    }

    /**
     * Gewonnen hat, wer in der Runde die meisten Punkte gemacht hat, bei Gleichstand alle vorn. Runden mit
     * einem Spiel von heute fehlen, weil sie noch laufen können.
     *
     * @return array{total: int, won: int}
     */
    private function rounds(Profile $profile): array
    {
        $rounds = GamePlayer::query()
            ->toBase()
            ->join('games', 'games.id', '=', 'game_player.game_id')
            ->join('group_round', 'group_round.round_id', '=', 'games.round_id')
            ->where('group_round.group_id', $profile->group_id)
            ->whereIn('games.round_id', GamePlayer::query()
                ->toBase()
                ->join('games as own_games', 'own_games.id', '=', 'game_player.game_id')
                ->where('game_player.player_id', $profile->player_id)
                ->select('own_games.round_id'))
            ->whereNotIn('games.round_id', Game::query()->toBase()->where('created_at', '>=', today())->select('round_id'))
            ->groupBy('games.round_id', 'game_player.player_id')
            ->select('games.round_id', 'game_player.player_id')
            ->selectRaw('SUM(game_player.points) AS points')
            ->get()
            ->groupBy('round_id');

        return [
            'total' => $rounds->count(),
            'won' => $rounds->filter(fn (Collection $standings): bool => (int) $standings
                ->firstWhere('player_id', $profile->player_id)->points === (int) $standings->max('points')
            )->count(),
        ];
    }

    /**
     * @param  EloquentCollection<int, Player>  $players
     */
    private function isNamed(object $row, EloquentCollection $players): bool
    {
        return $row->games >= self::MINIMUM_GAMES && $players->has($row->player_id);
    }

    /**
     * Der höchste Saldo zuerst.
     *
     * @param  Collection<int, object>  $rows
     * @param  EloquentCollection<int, Player>  $players
     * @return list<PersonBalance>
     */
    private function balances(Collection $rows, EloquentCollection $players, Profile $profile): array
    {
        return $rows
            ->map(function (object $row) use ($players, $profile): array {
                $player = $players[$row->player_id];

                return [
                    'id' => $player->id,
                    'name' => $player->displayNameAmong($players),
                    // Wer die Liste verlassen hat, hat dort kein Profil mehr.
                    'path' => route('players.show', $player->is_member ? [$player, $profile->group_id] : [$player], false),
                    'games' => (int) $row->games,
                    'plus' => (float) $row->plus,
                    'minus' => (float) $row->minus,
                ];
            })
            ->sortBy([
                fn (array $a, array $b): int => $b['plus'] - $b['minus'] <=> $a['plus'] - $a['minus'],
                fn (array $a, array $b): int => $b['games'] <=> $a['games'],
            ])
            ->values()
            ->all();
    }
}
