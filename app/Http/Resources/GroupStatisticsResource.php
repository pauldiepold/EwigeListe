<?php

namespace App\Http\Resources;

use App\Models\Group;
use App\Models\Profile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Group
 */
class GroupStatisticsResource extends JsonResource
{
    public static $wrap = null;

    /**
     * @return array{records: list<array{key: string, label: string, value: float, isPercentage: bool, holders: list<array{firstName: string, path: ?string}>}>, stats: list<array{label: string, value: int|float}>}
     */
    public function toArray(Request $request): array
    {
        return [
            'records' => $this->recordRows()->map(fn (array $record): array => [
                'key' => $record['key'],
                'label' => $record['label'],
                'value' => $record['value'],
                'isPercentage' => $record['isPercentage'],
                'holders' => $record['profiles']->map(fn (Profile $profile): array => [
                    'firstName' => $profile->player->first_name,
                    'path' => $profile->pathFor($request->user()),
                ])->all(),
            ])->all(),
            'stats' => [
                ['label' => 'Spiele insgesamt', 'value' => (int) $this->totalGames],
                ['label' => '∅ Punktzahl pro Spiel', 'value' => (float) $this->pointsPerGame],
                ['label' => '∅ Anzahl Spiele pro Runde', 'value' => (float) $this->gamesPerRound],
            ],
        ];
    }
}
