<?php

namespace App\Http\Resources;

use App\Models\Round;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Vorlage für „Gleiche Runde wie zuletzt“: was sich aus der Runde heute noch übernehmen lässt,
 * also ohne versteckte Spieler und geschlossene Listen.
 *
 * @mixin Round
 */
class LastRoundResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{playerIds: list<int>, listIds: list<int>}
     */
    public function toArray(Request $request): array
    {
        return [
            'playerIds' => $this->players->where('hide', false)->pluck('id')->values()->all(),
            'listIds' => $this->groups->where('closed', false)->pluck('id')->values()->all(),
        ];
    }
}
