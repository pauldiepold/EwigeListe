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
     * Avatare nur für Angemeldete: Die Startseite zeigt die Rekorde auch Gästen.
     *
     * @return array{records: list<array{key: string, label: string, value: float, isPercentage: bool, holders: list<array{firstName: string, avatarPath: ?string, path: ?string}>}>, stats: list<array{key: string, label: string, value: int|float}>}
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
                    'avatarPath' => $request->user() ? $profile->player->avatar_path : null,
                    'path' => $profile->pathFor($request->user()),
                ])->all(),
            ])->all(),
            'stats' => [
                ['key' => 'totalGames', 'label' => 'Spiele insgesamt', 'value' => (int) $this->totalGames],
                ['key' => 'pointsPerGame', 'label' => '∅ Punktzahl pro Spiel', 'value' => (float) $this->pointsPerGame],
                ['key' => 'gamesPerRound', 'label' => '∅ Anzahl Spiele pro Runde', 'value' => (float) $this->gamesPerRound],
            ],
        ];
    }
}
