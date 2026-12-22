<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\Game;
use App\Models\Group;
use App\Models\Player;
use App\Models\Round;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class HomeControllerTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function guests_see_the_home_page_without_current_rounds(): void
    {
        $this->roundWithGameAt(now()->subHour());

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home/Index')
                ->where('currentRounds', [])
            );
    }

    #[Test]
    public function users_see_only_rounds_with_a_game_from_the_last_24_hours(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());

        $recent = $this->roundWithGameAt(now()->subHours(23));
        $stale = $this->roundWithGameAt(now()->subHours(25));
        $stale->touch();
        Round::factory()->create();

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home/Index')
                ->has('currentRounds', 1)
                ->where('currentRounds.0.id', $recent->id)
            );
    }

    #[Test]
    public function current_rounds_are_ordered_by_their_latest_game(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());

        $playedRecently = $this->roundWithGameAt(now()->subHour());
        $editedRecently = $this->roundWithGameAt(now()->subHours(3));
        $this->travel(5)->minutes();
        $editedRecently->touch();

        $this->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentRounds.0.id', $playedRecently->id)
                ->where('currentRounds.1.id', $editedRecently->id)
            );
    }

    #[Test]
    public function a_current_round_shows_its_players_games_and_last_game(): void
    {
        $this->travelTo(Carbon::parse('2026-10-30 14:00:00'));
        $user = User::factory()->create();
        $this->actingAs($user);

        $round = $this->roundWithGameAt(now()->subHour());
        $earlierGame = Game::factory()->create(['round_id' => $round->id, 'created_at' => now()->subHours(2)]);
        $anna = Player::factory()->create(['first_name' => 'Anna']);
        $round->players()->attach($anna, ['index' => 0]);
        $round->players()->attach($user->player, ['index' => 1]);
        $this->scoreGame($round->games->first(), [$anna->id => 3, $user->player->id => -3]);
        $this->scoreGame($earlierGame, [$anna->id => 2, $user->player->id => -2]);
        $this->scoreGame(Game::factory()->create(['created_at' => now()->subWeek()]), [$anna->id => 50]);

        $this->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('currentRounds.0', fn (Assert $currentRound) => $currentRound
                    ->where('id', $round->id)
                    ->where('players', [
                        ['id' => $anna->id, 'firstName' => 'Anna', 'avatarPath' => null, 'points' => 5],
                        ['id' => $user->player->id, 'firstName' => $user->player->first_name, 'avatarPath' => $user->avatar_path, 'points' => -5],
                    ])
                    ->where('gamesCount', 2)
                    ->where('lastGameAt', now()->subHour()->toIso8601String())
                    ->where('isLive', false)
                    ->where('isOwn', true)
                )
            );
    }

    #[Test]
    public function a_current_round_without_the_viewer_is_not_their_own(): void
    {
        $this->actingAs(User::factory()->create());

        $round = $this->roundWithGameAt(now()->subHour());
        $round->players()->attach(Player::factory()->create(), ['index' => 0]);

        $this->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentRounds.0.isOwn', false)
            );
    }

    #[Test]
    public function the_games_chart_is_deferred_and_empty_without_games(): void
    {
        $this->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('homeGamesChart')
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('homeGamesChart', [
                        'gameDates' => [],
                        'gameCounter' => [],
                    ])
                )
            );
    }

    #[Test]
    public function without_current_rounds_users_see_the_last_two_rounds(): void
    {
        $this->freezeTime();
        $this->actingAs(User::factory()->create());

        $this->roundWithGameAt(now()->subDays(9));
        $last = $this->roundWithGameAt(now()->subDays(2));
        $secondLast = $this->roundWithGameAt(now()->subDays(5));
        Round::factory()->create();

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('currentRounds', [])
                ->has('lastRounds', 2)
                ->where('lastRounds.0.id', $last->id)
                ->where('lastRounds.1.id', $secondLast->id)
            );
    }

    #[Test]
    public function last_rounds_are_left_out_while_a_round_is_current(): void
    {
        $this->actingAs(User::factory()->create());

        $this->roundWithGameAt(now()->subHour());
        $this->roundWithGameAt(now()->subDays(2));

        $this->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('currentRounds', 1)
                ->where('lastRounds', [])
            );
    }

    #[Test]
    public function guests_see_neither_last_rounds_nor_the_month(): void
    {
        $this->listGameAt(now()->subDays(2), [Player::factory()->create()->id => 3]);

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('lastRounds', [])
                ->where('month', null)
            );
    }

    #[Test]
    public function the_month_shows_the_top_three_and_the_viewer_behind_them(): void
    {
        $this->travelTo(Carbon::parse('2026-12-22 20:00:00'));
        $user = User::factory()->create();
        $this->actingAs($user);
        [$anna, $ben, $cleo, $dora] = Player::factory()->count(4)->create();
        Group::findOrFail(Group::EWIGE_LISTE_ID)->addPlayer($anna);

        $this->listGameAt(now()->subDays(2), [$anna->id => 9, $ben->id => 5, $cleo->id => 5, $user->player_id => -19]);
        $this->listGameAt(now()->subDays(3), [$anna->id => 1, $dora->id => 2]);
        $this->listGameAt(Carbon::parse('2026-11-30 23:59:00'), [$dora->id => 90]);
        $this->scoreGame(Game::factory()->create(['created_at' => now()]), [$dora->id => 70]);

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('month.year', 2026)
                ->where('month.month', 12)
                ->where('month.gamesCount', 2)
                ->where('month.roundsCount', 2)
                ->has('month.standings', 4)
                ->where('month.standings.0', [
                    'rank' => 1,
                    'playerId' => $anna->id,
                    'firstName' => $anna->first_name,
                    'avatarPath' => null,
                    'path' => "/profil/{$anna->id}/1",
                    'points' => 10,
                    'isOwn' => false,
                ])
                ->where('month.standings.1.rank', 2)
                ->where('month.standings.2.rank', 2)
                ->where('month.standings.3.rank', 5)
                ->where('month.standings.3.playerId', $user->player_id)
                ->where('month.standings.3.points', -19)
                ->where('month.standings.3.isOwn', true)
                ->where('month.mostGames', [
                    'value' => 2,
                    'holders' => [['firstName' => $anna->first_name, 'path' => "/profil/{$anna->id}/1"]],
                ])
                ->where('month.previousWinner', null)
            );
    }

    #[Test]
    public function the_last_played_month_stays_until_someone_plays_again(): void
    {
        $this->travelTo(Carbon::parse('2027-01-03 12:00:00'));
        $this->actingAs(User::factory()->create());
        $player = Player::factory()->create();
        $this->listGameAt(Carbon::parse('2026-12-31 22:00:00'), [$player->id => 3]);
        $this->pointsBadge($player, 2026, 11, 59);
        $this->pointsBadge($player, 2025, 12, 80);

        $this->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('month.year', 2026)
                ->where('month.month', 12)
                ->where('month.previousWinner', [
                    'month' => 11,
                    'firstName' => $player->first_name,
                    'path' => "/profil/{$player->id}/1#abzeichen",
                    'points' => 59,
                ])
            );
    }

    #[Test]
    public function the_month_is_missing_without_any_games(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('month', null));
    }

    #[Test]
    public function only_users_see_the_avatars_of_record_holders(): void
    {
        $holder = User::factory()->create(['avatar_path' => '/storage/avatars/anna.jpg']);
        $group = Group::findOrFail(Group::EWIGE_LISTE_ID);
        $group->addPlayer($holder->player);
        $group->profiles()->update(['games' => 4]);

        $this->get(route('index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('group.records.0.holders.0.avatarPath', null));

        $this->actingAs($holder)
            ->get(route('index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('group.records.0.holders.0.avatarPath', $holder->avatar_path)
            );
    }

    /**
     * Ein Spiel in einer eigenen Runde der Ewigen Liste.
     *
     * @param  array<int, int>  $pointsByPlayerId
     */
    private function listGameAt(DateTimeInterface $playedAt, array $pointsByPlayerId): void
    {
        $round = $this->roundWithGameAt($playedAt);
        $round->groups()->attach(Group::EWIGE_LISTE_ID);
        $this->scoreGame($round->games->first(), $pointsByPlayerId);
    }

    private function pointsBadge(Player $player, int $year, int $month, int $points): void
    {
        Badge::factory()->create([
            'group_id' => Group::EWIGE_LISTE_ID,
            'player_id' => $player->id,
            'type' => 'points',
            'year' => $year,
            'month' => $month,
            'value' => $points,
        ]);
    }

    private function roundWithGameAt(DateTimeInterface $playedAt): Round
    {
        $round = Round::factory()->create();
        Game::factory()->create([
            'round_id' => $round->id,
            'created_at' => $playedAt,
            'updated_at' => $playedAt,
        ]);

        return $round->refresh();
    }

    /**
     * @param  array<int, int>  $pointsByPlayerId
     */
    private function scoreGame(Game $game, array $pointsByPlayerId): void
    {
        foreach ($pointsByPlayerId as $playerId => $points) {
            $game->players()->attach($playerId, [
                'points' => $points,
                'won' => $points > 0,
                'soloist' => false,
                'misplayed' => false,
            ]);
        }
    }
}
