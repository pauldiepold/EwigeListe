<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\Game;
use App\Models\Group;
use App\Models\Player;
use App\Models\Profile;
use App\Models\Round;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GroupShowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        User::factory()->admin()->create();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    #[Test]
    public function guests_are_redirected_to_login(): void
    {
        auth()->logout();

        $this->get(route('ewigeListe'))->assertRedirect('/login');
    }

    #[Test]
    public function without_a_selected_list_the_ewige_liste_is_shown(): void
    {
        $this->get(route('ewigeListe'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Groups/Show')
                ->where('group.id', Group::EWIGE_LISTE_ID)
                ->where('group.name', 'Ewige Liste')
            );
    }

    #[Test]
    public function a_list_shows_its_members_with_most_games_first(): void
    {
        $group = Group::factory()->create();
        $rarely = $this->memberOf($group, ['games' => 2, 'points' => 7]);
        $often = $this->memberOf($group, ['games' => 9, 'points' => -3, 'pointsPerGame' => -0.33, 'soli' => 1]);

        $this->get(route('groups.show', $group))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Groups/Show')
                ->where('group.id', $group->id)
                ->has('members', 2)
                ->where('members.1.id', $rarely->id)
                ->has('members.0', fn (Assert $member) => $member
                    ->where('id', $often->id)
                    ->where('fullName', "{$often->first_name} {$often->last_name}")
                    ->where('firstName', $often->first_name)
                    ->where('path', "/profil/{$often->id}/{$group->id}")
                    ->where('avatarPath', $often->avatar_path)
                    ->where('games', 9)
                    ->where('points', -3)
                    ->where('pointsPerGame', -0.33)
                    ->where('soli', 1)
                )
            );
    }

    #[Test]
    public function a_list_shows_records_and_statistics_of_this_list(): void
    {
        $group = Group::factory()->create();
        $this->memberOf($group, ['games' => 4]);

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('statistics.records.0.value', 4)
                ->has('statistics.stats', 3)
            );
    }

    #[Test]
    public function the_month_only_counts_games_of_this_list(): void
    {
        $this->travelTo('2026-12-22 20:00:00');
        $group = Group::factory()->create();
        $anna = $this->memberOf($group, []);
        $this->scoredGameIn($group, $anna, 7);
        $this->scoredGameIn(Group::factory()->create(), $anna, 50);

        $this->get(route('groups.show', $group))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('month.month', 12)
                ->where('month.gamesCount', 1)
                ->has('month.standings', 1)
                ->where('month.standings.0.points', 7)
                ->where('month.standings.0.path', "/profil/{$anna->id}/{$group->id}")
            );
    }

    #[Test]
    public function the_month_links_people_who_left_the_list_to_their_general_profile(): void
    {
        $group = Group::factory()->create();
        $anna = $this->memberOf($group, []);
        $this->scoredGameIn($group, $anna, 7);
        $group->players()->detach($anna);

        $this->get(route('groups.show', $group))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('month.standings.0.path', "/profil/{$anna->id}")
                ->where('month.mostGames.holders.0.path', "/profil/{$anna->id}")
            );
    }

    #[Test]
    public function a_list_without_games_has_no_month(): void
    {
        $this->get(route('groups.show', Group::factory()->create()))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('month', null));
    }

    #[Test]
    public function badges_are_grouped_by_year_and_month_with_one_winner_per_type(): void
    {
        $group = Group::factory()->create();
        $anna = $this->memberOf($group, []);
        $ben = $this->memberOf($group, []);
        foreach ([[2025, 3, 'points', $anna, 42], [2024, 7, 'points', $anna, 42], [2024, 7, 'games', $ben, 30]] as [$year, $month, $type, $player, $value]) {
            Badge::create([
                'group_id' => $group->id,
                'player_id' => $player->id,
                'type' => $type,
                'year' => $year,
                'month' => $month,
                'value' => $value,
            ]);
        }

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->has('badges', 2)
                ->where('badges.0.year', 2025)
                ->where('badges.0.months.0.month', 3)
                ->where('badges.0.months.0.games', null)
                ->where('badges.1.year', 2024)
                ->where('badges.1.months', [[
                    'month' => 7,
                    'points' => ['firstName' => $anna->first_name, 'value' => 42, 'path' => "/profil/{$anna->id}/{$group->id}#abzeichen"],
                    'games' => ['firstName' => $ben->first_name, 'value' => 30, 'path' => "/profil/{$ben->id}/{$group->id}#abzeichen"],
                ]])
            );
    }

    #[Test]
    public function names_of_players_with_a_locked_profile_are_not_linked(): void
    {
        $group = Group::factory()->create();
        $locked = Player::factory()->hidden()->create();
        $group->addPlayer($locked);
        Profile::where('player_id', $locked->id)->update(['games' => 12]);
        Badge::factory()->create(['player_id' => $locked->id, 'group_id' => $group->id, 'type' => 'points', 'year' => 2024, 'month' => 7]);

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('members.0.path', null)
                ->where('statistics.records.0.holders.0.path', null)
                ->where('badges.0.months.0.points.path', null)
            );
    }

    #[Test]
    public function the_admin_keeps_the_links_to_locked_profiles(): void
    {
        $group = Group::factory()->create();
        $locked = Player::factory()->hidden()->create();
        $group->addPlayer($locked);
        Profile::where('player_id', $locked->id)->update(['games' => 12]);
        Badge::factory()->create(['player_id' => $locked->id, 'group_id' => $group->id, 'type' => 'points', 'year' => 2024, 'month' => 7]);

        $this->actingAs(User::findOrFail(1))->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('members.0.path', "/profil/{$locked->id}/{$group->id}")
                ->where('statistics.records.0.holders.0.path', "/profil/{$locked->id}/{$group->id}")
                ->where('badges.0.months.0.points.path', "/profil/{$locked->id}/{$group->id}#abzeichen")
            );
    }

    #[Test]
    public function the_games_chart_loads_on_demand_and_needs_five_rounds(): void
    {
        $group = Group::factory()->create();
        $this->roundsIn($group, 4);

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('hasGamesChart', false)
                ->missing('gamesChart')
            );

        $this->roundsIn($group, 1);

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('hasGamesChart', true)
                ->missing('gamesChart')
                ->reloadOnly('gamesChart', fn (Assert $reload) => $reload
                    ->where('gamesChart', ['gameDates' => [], 'gameCounter' => []])
                )
            );
    }

    #[Test]
    public function the_archive_only_contains_rounds_of_this_list(): void
    {
        $group = Group::factory()->create();
        [$round] = $this->roundsIn($group, 1);
        Round::factory()->create();

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('rounds.total', 1)
                ->where('rounds.data.0.id', $round->id)
                ->where('archiveSort', ['column' => 'date', 'direction' => 'desc'])
            );
    }

    #[Test]
    public function the_archive_can_be_paged_and_sorted(): void
    {
        $group = Group::factory()->create();
        $this->roundsIn($group, 21);

        $this->get(route('groups.show', ['group' => $group, 'page' => 2, 'sort' => 'games', 'direction' => 'asc']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('rounds.current_page', 2)
                ->has('rounds.data', 1)
                ->where('archiveSort', ['column' => 'games', 'direction' => 'asc'])
            );
    }

    #[Test]
    public function the_page_tells_what_the_player_may_do(): void
    {
        $group = Group::factory()->create(['created_by' => $this->user->player->id]);
        $this->memberOf($group, []);

        $this->get(route('groups.show', $group))
            ->assertInertia(fn (Assert $page) => $page
                ->where('canJoin', true)
                ->where('canLeave', false)
                ->where('canClose', true)
            );
    }

    /**
     * @param  array<string, int|float>  $statistics
     */
    private function memberOf(Group $group, array $statistics): Player
    {
        $player = Player::factory()->create();
        $group->addPlayer($player);

        if ($statistics !== []) {
            Profile::where('player_id', $player->id)->where('group_id', $group->id)->update($statistics);
        }

        return $player;
    }

    /**
     * @return list<Round>
     */
    private function roundsIn(Group $group, int $count): array
    {
        return Round::factory()->count($count)->create()
            ->each(fn (Round $round) => $round->groups()->attach($group))
            ->all();
    }

    private function scoredGameIn(Group $group, Player $player, int $points): void
    {
        $round = Round::factory()->create();
        $round->groups()->attach($group);
        Game::factory()->create(['round_id' => $round->id])->players()->attach($player, [
            'points' => $points,
            'won' => true,
            'soloist' => false,
            'misplayed' => false,
        ]);
    }
}
