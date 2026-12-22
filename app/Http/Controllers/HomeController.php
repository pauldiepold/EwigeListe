<?php

namespace App\Http\Controllers;

use App\Http\Resources\GroupStatisticsResource;
use App\Http\Resources\HomeRoundResource;
use App\Models\Group;
use App\Models\Round;
use App\Services\GamesChartSeries;
use App\Services\MonthStandings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    private const LAST_ROUNDS = 2;

    public function index(
        Request $request,
        GamesChartSeries $gamesChartSeries,
        MonthStandings $monthStandings,
    ): Response {
        $user = $request->user();
        $group = Group::with($user ? 'profiles.player.user' : 'profiles.player')->findOrFail(Group::EWIGE_LISTE_ID);

        $currentRounds = $user ? $this->currentRounds() : collect();
        $lastRounds = $user && $currentRounds->isEmpty() ? $this->lastRounds() : collect();

        return Inertia::render('Home/Index', [
            'group' => new GroupStatisticsResource($group),
            'currentRounds' => HomeRoundResource::collection($currentRounds)->resolve($request),
            'lastRounds' => HomeRoundResource::collection($lastRounds)->resolve($request),
            'month' => $user ? $monthStandings->forGroup($group, $user) : null,
            'homeGamesChart' => Inertia::defer(
                fn (): array => $gamesChartSeries->forGroup($group),
            ),
        ]);
    }

    /**
     * Runden mit einem Spiel in den letzten 24 Stunden.
     *
     * @return Collection<int, Round>
     */
    private function currentRounds(): Collection
    {
        return $this->roundsByLatestGame()
            ->whereHas('games', fn (Builder $query) => $query->where('created_at', '>=', now()->subDay()))
            ->get();
    }

    /**
     * Füllt die Startseite, solange keine Runde aktuell ist.
     *
     * @return Collection<int, Round>
     */
    private function lastRounds(): Collection
    {
        return $this->roundsByLatestGame()
            ->whereHas('games')
            ->limit(self::LAST_ROUNDS)
            ->get();
    }

    /**
     * @return Builder<Round>
     */
    private function roundsByLatestGame(): Builder
    {
        return Round::with(['players' => fn (BelongsToMany $players) => $players
            ->with('user')
            ->withSum(
                ['games as round_points' => fn (Builder $games) => $games->whereColumn('games.round_id', 'player_round.round_id')],
                'game_player.points',
            ),
        ])
            ->withCount('games')
            ->withMax('games', 'created_at')
            ->orderByDesc('games_max_created_at');
    }
}
