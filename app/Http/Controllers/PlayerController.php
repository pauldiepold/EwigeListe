<?php

namespace App\Http\Controllers;

use App\Http\Resources\BadgesResource;
use App\Http\Resources\GroupOptionResource;
use App\Http\Resources\PlayerShowResource;
use App\Http\Resources\ProfileStatisticsResource;
use App\Models\Group;
use App\Models\Player;
use App\Services\ListComparison;
use App\Services\PlayedGames;
use App\Services\ProfileChartSeries;
use App\Services\RoundArchive;
use App\Services\TableStatistics;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlayerController extends Controller
{
    public function show(
        Request $request,
        RoundArchive $roundArchive,
        ProfileChartSeries $profileChartSeries,
        PlayedGames $playedGames,
        ListComparison $listComparison,
        TableStatistics $tableStatistics,
        Player $player,
        ?Group $group = null,
    ): Response {
        $this->authorize('view', $player);

        $group ??= Group::findOrFail(Group::EWIGE_LISTE_ID);
        $profile = $player->profiles()->where('group_id', $group->id)->firstOrFail();
        $badges = $player->badges()->where('group_id', $group->id)->with('player')->get();
        $hasStatistics = $profile->games >= ProfileStatisticsResource::MINIMUM_GAMES;

        return Inertia::render('Players/Show', [
            'player' => new PlayerShowResource($player),
            'groupOptions' => GroupOptionResource::collection($player->groups)->resolve($request),
            'selectedGroupId' => $group->id,
            'profile' => new ProfileStatisticsResource($profile),
            'playedGames' => fn (): ?array => $hasStatistics ? $playedGames->forProfile($profile) : null,
            'listComparison' => fn (): ?array => $listComparison->forProfile($profile),
            'badges' => (new BadgesResource($badges))->withoutLinks(),
            'badgeCount' => $badges->count(),
            ...$roundArchive->forGroup($group, $request, $player),
            ...($hasStatistics ? [
                'profileChart' => Inertia::optional(fn (): array => $profileChartSeries->forProfile($profile)),
                'tableStatistics' => Inertia::optional(fn (): array => $tableStatistics->forProfile($profile)),
            ] : []),
        ]);
    }
}
