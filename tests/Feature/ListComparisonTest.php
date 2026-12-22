<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Player;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ListComparisonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->admin()->create();
        $this->actingAs(User::factory()->create());
    }

    #[Test]
    public function the_ranks_count_only_profiles_of_the_list_with_more_than_fifty_games(): void
    {
        $player = $this->memberWith(['games' => 60, 'points' => 20, 'winrate' => 50]);
        $this->memberWith(['games' => 51, 'points' => 90, 'winrate' => 40]);
        $this->memberWith(['games' => 200, 'points' => -10, 'winrate' => 60]);
        $this->memberWith(['games' => 50, 'points' => 500, 'winrate' => 99]);
        $this->memberWith(['games' => 300, 'points' => 500, 'winrate' => 99], Group::factory()->create());

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('listComparison.size', 3)
                ->where('listComparison.aboveGames', 50)
                ->where('listComparison.aboveSoli', 10)
                ->where('listComparison.ranks', ['points' => 2, 'games' => 2, 'winrate' => 2])
            );
    }

    #[Test]
    public function profiles_with_the_same_value_share_a_rank(): void
    {
        $player = $this->memberWith(['games' => 60, 'points' => 20]);
        $this->memberWith(['games' => 70, 'points' => 20]);
        $this->memberWith(['games' => 80, 'points' => 30]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('listComparison.ranks.points', 2));
    }

    #[Test]
    public function every_profile_counts_equally_in_the_averages(): void
    {
        $player = $this->memberWith([
            'games' => 100, 'gamesWon' => 60, 'gamesLost' => 40, 'winrate' => 60,
            'normalGames' => 60, 'normalGamesWon' => 42, 'normalGamesLost' => 18, 'normalGameWinrate' => 70,
            'soli' => 20, 'soliWon' => 10, 'soliLost' => 10, 'soloWinrate' => 50,
        ]);
        $this->memberWith([
            'games' => 1000, 'gamesWon' => 400, 'gamesLost' => 600, 'winrate' => 40,
            'normalGames' => 800, 'normalGamesWon' => 240, 'normalGamesLost' => 560, 'normalGameWinrate' => 30,
            'soli' => 100, 'soliWon' => 80, 'soliLost' => 20, 'soloWinrate' => 80,
        ]);
        $this->memberWith([
            'games' => 60, 'gamesWon' => 30, 'gamesLost' => 30, 'winrate' => 50,
            'normalGames' => 58, 'normalGamesWon' => 29, 'normalGamesLost' => 29, 'normalGameWinrate' => 50,
            'soli' => 2, 'soliWon' => 0, 'soliLost' => 2, 'soloWinrate' => 0,
        ]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('listComparison.averages', [
                    'games' => 50,
                    'normalGames' => 50,
                    'againstSolo' => 60,
                    'soli' => 65,
                ])
            );
    }

    #[Test]
    public function the_distributions_contain_the_values_of_all_compared_profiles(): void
    {
        $player = $this->memberWith(['games' => 60, 'winrate' => 50, 'pointsPerGame' => 0.5, 'soli' => 11, 'soloRate' => 5]);
        $this->memberWith(['games' => 80, 'winrate' => 45.5, 'pointsPerGame' => -0.25, 'soli' => 20, 'soloRate' => 4]);
        $this->memberWith(['games' => 70, 'winrate' => 55, 'pointsPerGame' => 1, 'soli' => 10, 'soloRate' => 7]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('listComparison.distributions', [
                    'winrate' => ['own' => 50, 'values' => [45.5, 50, 55], 'rank' => 2],
                    'pointsPerGame' => ['own' => 0.5, 'values' => [-0.25, 0.5, 1], 'rank' => 2],
                    'gamesPerSolo' => ['own' => 5, 'values' => [4, 5], 'rank' => 2],
                    'games' => ['own' => 60, 'values' => [60, 70, 80], 'rank' => 3],
                ])
            );
    }

    #[Test]
    public function without_enough_own_soli_there_is_no_solo_distribution(): void
    {
        $player = $this->memberWith(['games' => 60, 'winrate' => 50, 'soli' => 10, 'soloRate' => 6]);
        $this->memberWith(['games' => 60, 'winrate' => 50, 'soli' => 11, 'soloRate' => 5]);
        $this->memberWith(['games' => 60, 'winrate' => 50, 'soli' => 11, 'soloRate' => 5]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('listComparison.distributions.gamesPerSolo', null));
    }

    #[Test]
    public function a_profile_with_fifty_games_is_not_compared(): void
    {
        $player = $this->memberWith(['games' => 50]);
        foreach (range(1, 3) as $ignored) {
            $this->memberWith(['games' => 60]);
        }

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('listComparison', null));
    }

    #[Test]
    public function a_list_with_fewer_than_three_comparable_profiles_has_no_comparison(): void
    {
        $player = $this->memberWith(['games' => 60]);
        $this->memberWith(['games' => 60]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('listComparison', null));
    }

    /**
     * @param  array<string, int|float>  $statistics
     */
    private function memberWith(array $statistics, ?Group $list = null): Player
    {
        $list ??= Group::findOrFail(Group::EWIGE_LISTE_ID);
        $player = Player::factory()->create();
        User::factory()->create(['player_id' => $player->id]);
        $list->addPlayer($player);
        Profile::where(['player_id' => $player->id, 'group_id' => $list->id])->update($statistics);

        return $player;
    }
}
