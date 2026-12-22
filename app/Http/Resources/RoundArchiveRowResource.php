<?php

namespace App\Http\Resources;

use App\Models\Player;
use App\Models\Round;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Round
 */
class RoundArchiveRowResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{id: int, path: string, date: string, gamesCount: int, isLive: bool, players: list<array{id: int, firstName: string}>}
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'path' => route('rounds.show', ['round' => $this->id], false),
            'date' => $this->updated_at->format('Y-m-d'),
            'gamesCount' => $this->games_count,
            'isLive' => $this->isLive(),
            'players' => $this->players->map(fn (Player $player): array => [
                'id' => $player->id,
                'firstName' => $player->first_name,
            ])->all(),
        ];
    }
}
