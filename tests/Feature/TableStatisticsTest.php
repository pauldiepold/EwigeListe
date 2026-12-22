<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Player;
use App\Models\Profile;
use App\Models\Round;
use App\Models\User;
use App\Services\TableStatistics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TableStatisticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->admin()->create();
        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function a_duo_counts_only_normal_games_won_or_lost_together(): void
    {
        $round = $this->roundOfFour();
        [$player, $partner, $third, $fourth] = $round->players->all();
        $this->play($round, 20, [$player, $partner], 2);
        $this->play($round, 10, [$third, $fourth], 3);
        $this->play($round, 29, [$player, $third], 1);
        $round->addNewGame([$player->id, $partner->id, $third->id], 5);
        $round->addNewGame([$player->id, $partner->id, $third->id], 5, misplay: true);
        $round->addNewGame([$fourth->id], 5);

        $this->assertSame([
            ['id' => $partner->id, 'name' => 'Bea', 'path' => "/profil/{$partner->id}/1", 'games' => 30, 'plus' => 40.0, 'minus' => 30.0],
        ], $this->statisticsOf($player)['duos']);
    }

    #[Test]
    public function points_flow_from_the_losing_to_the_winning_side(): void
    {
        $round = $this->roundOfFour();
        [$player, $second, $third, $fourth] = $round->players->all();
        $this->play($round, 27, [$player, $second], 1);
        $this->play($round, 3, [$player], 2);
        $this->play($round, 2, [$second, $third, $fourth], 1);
        $this->play($round, 1, [$third], 4);
        $this->play($round, 1, [$second, $third, $fourth], 3, misplay: true);
        $this->play($round, 1, [$player, $second, $third], 5, misplay: true);

        $statistics = $this->statisticsOf($player);

        $this->assertSame([
            ['id' => $fourth->id, 'name' => 'Dora', 'path' => "/profil/{$fourth->id}/1", 'games' => 34, 'plus' => 24.5, 'minus' => 5.0],
            ['id' => $third->id, 'name' => 'Cem', 'path' => "/profil/{$third->id}/1", 'games' => 34, 'plus' => 19.5, 'minus' => 9.0],
        ], $statistics['pointFlows']);
        $this->assertSame(['plus' => 6.0, 'minus' => 5.0], $statistics['otherPointFlows']);
        $this->assertSame(31.0, $this->balanceOf($statistics));
        $this->assertSame(31, $this->pointsOf($player));
    }

    #[Test]
    public function games_of_another_list_do_not_count(): void
    {
        $round = $this->roundOfFour();
        [$player, $second] = $round->players->all();
        $this->play($round, 30, [$player, $second], 1);
        $otherRound = $this->roundOfFour(Group::factory()->create(), $round->players->all());
        $this->play($otherRound, 10, [$player, $second], 7);

        $statistics = $this->statisticsOf($player);

        $this->assertSame(30, $statistics['duos'][0]['games']);
        $this->assertSame(30.0, $this->balanceOf($statistics));
        $this->assertSame(1, $statistics['rounds']['total']);
    }

    #[Test]
    public function hidden_players_are_not_named(): void
    {
        $round = $this->roundOfFour();
        [$player, $second, $third] = $round->players->all();
        $this->play($round, 30, [$player, $second], 1);
        $second->forceFill(['hide' => true])->save();
        $third->forceFill(['hide' => true])->save();

        $statistics = $this->statisticsOf($player);

        $this->assertSame([], $statistics['duos']);
        $this->assertSame(['Dora'], array_column($statistics['pointFlows'], 'name'));
        $this->assertSame(30.0, $this->balanceOf($statistics));
    }

    #[Test]
    public function someone_who_left_the_list_is_linked_without_it(): void
    {
        $round = $this->roundOfFour();
        [$player, $second] = $round->players->all();
        $this->play($round, 30, [$player, $second], 1);
        $this->profileOf($second)->delete();

        $this->assertSame("/profil/{$second->id}", $this->statisticsOf($player)['duos'][0]['path']);
    }

    #[Test]
    public function a_shared_first_name_gets_the_initial_of_the_last_name(): void
    {
        $round = $this->roundOfFour();
        [$player, $second, $third, $fourth] = $round->players->all();
        $third->forceFill(['last_name' => 'Adler'])->save();
        $fourth->forceFill(['first_name' => 'Cem', 'last_name' => 'Yildiz'])->save();
        $this->play($round, 30, [$player, $second], 1);

        $this->assertEqualsCanonicalizing(
            ['Cem A.', 'Cem Y.'],
            array_column($this->statisticsOf($player)['pointFlows'], 'name'),
        );
    }

    #[Test]
    public function a_round_is_won_with_the_most_points_even_if_shared(): void
    {
        $players = $this->roundOfFour()->players->all();
        [$player, $second, $third, $fourth] = $players;
        $won = $this->roundOfFour(players: $players);
        $this->play($won, 1, [$player], 2);
        $shared = $this->roundOfFour(players: $players);
        $this->play($shared, 1, [$player, $second], 2);
        $lost = $this->roundOfFour(players: $players);
        $this->play($lost, 1, [$third, $fourth], 2);
        $this->travel(1)->day();

        $this->assertSame(['total' => 3, 'won' => 2], $this->statisticsOf($player)['rounds']);
    }

    #[Test]
    public function a_round_played_today_does_not_count_as_won_or_lost_yet(): void
    {
        $round = $this->roundOfFour();
        $player = $round->players->first();
        $this->play($round, 1, [$player], 2);

        $this->assertSame(['total' => 0, 'won' => 0], $this->statisticsOf($player, afterDays: 0)['rounds']);
    }

    #[Test]
    public function the_profile_page_loads_the_table_statistics_on_request(): void
    {
        $round = $this->roundOfFour();
        [$player, $second] = $round->players->all();
        $this->play($round, 30, [$player, $second], 1);
        $this->profileOf($player)->calculate();

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->missing('tableStatistics')
                ->reloadOnly('tableStatistics', fn (Assert $reload) => $reload
                    ->where('tableStatistics.minimumGames', 30)
                    ->where('tableStatistics.duos.0.name', 'Bea')
                    ->has('tableStatistics.pointFlows', 2)
                )
            );
    }

    /**
     * @return array<string, mixed>
     */
    private function statisticsOf(Player $player, int $afterDays = 1): array
    {
        $this->travel($afterDays)->days();

        return app(TableStatistics::class)->forProfile($this->profileOf($player));
    }

    /**
     * @param  array<string, mixed>  $statistics
     */
    private function balanceOf(array $statistics): float
    {
        return collect([...$statistics['pointFlows'], $statistics['otherPointFlows']])
            ->sum(fn (?array $flow): float => $flow === null ? 0 : $flow['plus'] - $flow['minus']);
    }

    private function pointsOf(Player $player): int
    {
        return (int) $player->games()->sum('game_player.points');
    }

    private function profileOf(Player $player): Profile
    {
        return $player->profiles()->where('group_id', Group::EWIGE_LISTE_ID)->firstOrFail();
    }

    /**
     * @param  list<Player>  $winners
     */
    private function play(Round $round, int $times, array $winners, int $points, bool $misplay = false): void
    {
        foreach (range(1, $times) as $ignored) {
            $round->addNewGame(array_column($winners, 'id'), $points, misplay: $misplay);
        }
    }

    /**
     * @param  list<Player>|null  $players
     */
    private function roundOfFour(?Group $list = null, ?array $players = null): Round
    {
        $players ??= array_map(function (string $firstName): Player {
            $player = Player::factory()->create(['first_name' => $firstName]);
            User::factory()->create(['player_id' => $player->id]);
            Group::findOrFail(Group::EWIGE_LISTE_ID)->addPlayer($player);

            return $player;
        }, ['Ada', 'Bea', 'Cem', 'Dora']);

        $round = Round::factory()->create();
        $round->groups()->attach($list ?? Group::EWIGE_LISTE_ID);
        foreach ($players as $index => $player) {
            $round->players()->attach($player, ['index' => $index]);
        }

        return $round->load('players');
    }
}
