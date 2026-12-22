<?php

namespace App\Services;

use App\Models\GamePlayer;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Builder;

/**
 * Kennzahlen, die direkt aus den Spielen eines Profils kommen und nicht am Profil gespeichert sind.
 */
class PlayedGames
{
    private const RECENT_GAMES = 20;

    /**
     * `recentResults` enthält je Spiel, ob es gewonnen wurde, das neueste am Ende.
     *
     * @return array{pointsFromWins: int, pointsFromLosses: int, recentResults: list<bool>}
     */
    public function forProfile(Profile $profile): array
    {
        $points = $this->gamesOf($profile)
            ->toBase()
            ->selectRaw('SUM(CASE WHEN won = 1 THEN points ELSE 0 END) AS wins')
            ->selectRaw('SUM(CASE WHEN won = 0 THEN points ELSE 0 END) AS losses')
            ->first();

        return [
            'pointsFromWins' => (int) $points->wins,
            'pointsFromLosses' => (int) $points->losses,
            'recentResults' => $this->gamesOf($profile)
                ->orderByDesc('id')
                ->limit(self::RECENT_GAMES)
                ->pluck('won')
                ->reverse()
                ->map(fn (mixed $won): bool => (bool) $won)
                ->values()
                ->all(),
        ];
    }

    /**
     * @return Builder<GamePlayer>
     */
    private function gamesOf(Profile $profile): Builder
    {
        return GamePlayer::query()
            ->where('player_id', $profile->player_id)
            ->whereHas('game.round.groups', function (Builder $query) use ($profile) {
                $query->where('groups.id', '=', $profile->group_id);
            });
    }
}
