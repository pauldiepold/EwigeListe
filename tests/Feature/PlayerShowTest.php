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
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PlayerShowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $viewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->viewer = User::factory()->create();
        $this->actingAs($this->viewer);
    }

    #[Test]
    public function guests_are_redirected_to_the_login(): void
    {
        auth()->logout();
        $player = $this->memberOfEwigeListe();

        $this->get(route('players.show', $player))->assertRedirect(route('login'));
    }

    #[Test]
    public function without_a_list_the_profile_of_the_ewige_liste_is_shown(): void
    {
        $player = $this->memberOfEwigeListe(['first_name' => 'Anna', 'last_name' => 'Muster']);
        $otherList = Group::factory()->create(['name' => 'Andere Liste']);
        $otherList->addPlayer($player);
        Group::factory()->create(['name' => 'Fremde Liste']);

        $this->get(route('players.show', $player))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Players/Show')
                ->where('player.id', $player->id)
                ->where('player.fullName', 'Anna Muster')
                ->where('selectedGroupId', Group::EWIGE_LISTE_ID)
                ->has('groupOptions', 2)
                ->where('groupOptions', fn ($options) => collect($options)->pluck('name')->doesntContain('Fremde Liste'))
            );
    }

    #[Test]
    public function a_list_in_the_url_selects_the_profile_of_that_list(): void
    {
        $player = $this->memberOfEwigeListe();
        $list = Group::factory()->create();
        $list->addPlayer($player);
        Profile::where(['player_id' => $player->id, 'group_id' => $list->id])->update(['games' => 12, 'points' => 77]);

        $this->get(route('players.show', [$player, $list]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedGroupId', $list->id)
                ->where('profile.statistics.points.total', 77)
            );
    }

    #[Test]
    public function a_list_the_player_is_not_a_member_of_is_not_found(): void
    {
        $player = $this->memberOfEwigeListe();
        $foreignList = Group::factory()->create();

        $this->get(route('players.show', [$player, $foreignList]))->assertNotFound();
    }

    #[Test]
    public function the_profile_of_a_hidden_player_is_forbidden(): void
    {
        $hidden = Player::factory()->hidden()->create();
        Group::findOrFail(Group::EWIGE_LISTE_ID)->addPlayer($hidden);

        $this->get(route('players.show', $hidden))->assertForbidden();
    }

    #[Test]
    public function only_the_admin_may_view_hidden_players(): void
    {
        $regular = Player::factory()->create();
        $hidden = Player::factory()->hidden()->create();

        $this->assertTrue($this->viewer->can('view', $regular));
        $this->assertFalse($this->viewer->can('view', $hidden));

        $this->assertTrue($this->admin->can('view', $hidden));
    }

    #[Test]
    public function the_account_settings_are_offered_for_the_own_player_and_to_the_admin(): void
    {
        $player = $this->memberOfEwigeListe();
        $ownUser = $player->user;

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('player.editableUserId', null));

        $this->actingAs($ownUser)->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('player.editableUserId', $ownUser->id));

        $this->actingAs($this->admin)->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('player.editableUserId', $ownUser->id));
    }

    #[Test]
    public function the_uploaded_avatar_is_offered_in_full_size(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/2026-10-30_20-45-38_1_full.jpg', 'original');
        $player = $this->memberOfEwigeListe();
        $player->user->update(['avatar_path' => '2026-10-30_20-45-38_1.jpg']);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('player.avatarPath', '/storage/avatars/2026-10-30_20-45-38_1.jpg')
                ->where('player.avatarFullPath', '/storage/avatars/2026-10-30_20-45-38_1_full.jpg'));
    }

    /**
     * Uploads vor November 2020 speicherten kein Original.
     */
    #[Test]
    public function an_avatar_without_a_stored_original_is_not_offered_in_full_size(): void
    {
        Storage::fake('public');
        $player = $this->memberOfEwigeListe();
        $player->user->update(['avatar_path' => '2020-05-01_12-00-00_Anna_Muster.jpg']);
        $withoutAvatar = $this->memberOfEwigeListe();

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('player.avatarPath', '/storage/avatars/2020-05-01_12-00-00_Anna_Muster.jpg')
                ->where('player.avatarFullPath', null));

        $this->get(route('players.show', $withoutAvatar))
            ->assertInertia(fn (Assert $page) => $page
                ->where('player.avatarPath', null)
                ->where('player.avatarFullPath', null));
    }

    #[Test]
    public function statistics_appear_from_the_tenth_game(): void
    {
        $player = $this->memberOfEwigeListe();

        $this->setProfile($player, ['games' => 9]);
        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('profile.statistics', null));

        $this->setProfile($player, ['games' => 10]);
        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('profile.statistics.games.total', 10));
    }

    #[Test]
    public function the_statistics_show_all_key_figures_of_the_profile(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->setProfile($player, [
            'games' => 40,
            'gamesThisMonth' => 4,
            'gamesPerDay' => 1.5,
            'gamesWon' => 30,
            'gamesLost' => 10,
            'winrate' => 75,
            'points' => 120,
            'pointsThisMonth' => -6,
            'pointsPerGame' => 3,
            'pointsPerWin' => 5.25,
            'pointsPerLose' => -3,
            'normalGames' => 38,
            'normalGamesWon' => 28,
            'normalGamesLost' => 10,
            'normalGameWinrate' => 73.7,
            'soli' => 2,
            'soliWon' => 2,
            'soliLost' => 0,
            'soloRate' => 20,
            'soloWinrate' => 100,
            'soloPoints' => 18,
            'pointsPerSolo' => 9,
            'mostGamesDay' => 12,
            'mostGamesDayDate' => '2023-01-15',
            'mostGamesMonth' => 25,
            'mostGamesMonthDate' => '2023-05-01',
            'highestPoints' => 130,
            'highestPointsDate' => '2023-06-09',
            'lowestPoints' => 0,
            'lowestPointsDate' => '2023-01-02',
            'winStreak' => 7,
            'winStreakStart' => '2023-02-03',
            'winStreakEnd' => '2023-03-05',
            'loseStreak' => 3,
            'loseStreakStart' => '2023-04-07',
            'loseStreakEnd' => '2023-04-07',
            'gamesCreated' => 11,
            'gamesCreateRate' => 27.5,
        ]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.statistics.points', [
                    'total' => 120,
                    'thisMonth' => -6,
                    'perGame' => 3,
                    'perWin' => 5.25,
                    'perLoss' => -3,
                ])
                ->where('profile.statistics.games', [
                    'total' => 40,
                    'thisMonth' => 4,
                    'perDay' => 1.5,
                    'won' => 30,
                    'lost' => 10,
                    'winrate' => 75,
                ])
                ->where('profile.statistics.normalGames', [
                    'total' => 38,
                    'won' => 28,
                    'lost' => 10,
                    'winrate' => 73.7,
                ])
                ->where('profile.statistics.againstSolo', [
                    'total' => 0,
                    'won' => 0,
                    'lost' => 0,
                    'winrate' => null,
                ])
                ->where('profile.statistics.soli', [
                    'total' => 2,
                    'won' => 2,
                    'lost' => 0,
                    'winrate' => 100,
                    'gamesPerSolo' => 20,
                    'points' => 18,
                    'pointsPerSolo' => 9,
                ])
                ->where('profile.statistics.records', [
                    'mostGamesDay' => ['value' => 12, 'period' => 'am 15.1.2023'],
                    'mostGamesMonth' => ['value' => 25, 'period' => 'im Mai 2023'],
                    'highestPoints' => ['value' => 130, 'period' => 'am 9.6.2023'],
                    'lowestPoints' => ['value' => 0, 'period' => null],
                    'winStreak' => ['value' => 7, 'period' => '3.2. – 5.3.2023'],
                    'loseStreak' => ['value' => 3, 'period' => 'am 7.4.2023'],
                ])
                ->where('profile.statistics.gamesCreated', ['total' => 11, 'rate' => 27.5])
            );
    }

    #[Test]
    public function figures_that_were_never_calculated_are_null_instead_of_zero(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->setProfile($player, ['games' => 10, 'soli' => 0, 'soloPoints' => 0]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.statistics.games.perDay', null)
                ->where('profile.statistics.againstSolo', null)
                ->where('profile.statistics.points.perWin', null)
                ->where('profile.statistics.soli', [
                    'total' => 0,
                    'won' => 0,
                    'lost' => 0,
                    'winrate' => null,
                    'gamesPerSolo' => null,
                    'points' => 0,
                    'pointsPerSolo' => null,
                ])
            );
    }

    #[Test]
    public function every_game_is_counted_as_normal_against_a_solo_or_as_own_solo(): void
    {
        $round = $this->roundOfFour();
        [$player, $second, $third, $fourth] = $round->players->all();
        foreach (range(1, 6) as $ignored) {
            $round->addNewGame([$player->id, $second->id], 2);
        }
        $round->addNewGame([$third->id, $fourth->id], 3);
        $round->addNewGame([$player->id], 4);
        $round->addNewGame([$second->id], 1);
        $round->addNewGame([$player->id, $third->id, $fourth->id], 5);
        $round->addNewGame([$player->id, $second->id, $third->id], 2, misplay: true);
        $this->ewigeListeProfileOf($player)->calculate();

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.statistics.games.total', 11)
                ->where('profile.statistics.normalGames.total', 8)
                ->where('profile.statistics.soli.total', 1)
                ->where('profile.statistics.againstSolo', ['total' => 2, 'won' => 1, 'lost' => 1, 'winrate' => 50])
            );
    }

    #[Test]
    public function the_points_from_wins_and_losses_add_up_to_the_points_in_the_selected_list(): void
    {
        $round = $this->roundOfFour();
        [$player, $second, $third] = $round->players->all();
        foreach (range(1, 8) as $ignored) {
            $round->addNewGame([$player->id, $second->id], 2);
        }
        $round->addNewGame([$second->id, $third->id], 5);
        $round->addNewGame([$player->id], 3);
        $roundOfAnotherList = $this->roundOfFour(Group::factory()->create(), $player);
        $roundOfAnotherList->addNewGame([$player->id], 50);
        $this->ewigeListeProfileOf($player)->calculate();

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.statistics.points.total', 20)
                ->where('playedGames.pointsFromWins', 25)
                ->where('playedGames.pointsFromLosses', -5)
            );
    }

    #[Test]
    public function the_recent_results_are_the_last_twenty_games_with_the_newest_at_the_end(): void
    {
        $round = $this->roundOfFour();
        [$player, $second, $third] = $round->players->all();
        foreach (range(1, 3) as $ignored) {
            $round->addNewGame([$second->id, $third->id], 1);
        }
        foreach (range(1, 19) as $ignored) {
            $round->addNewGame([$player->id, $second->id], 1);
        }
        $round->addNewGame([$second->id, $third->id], 1);
        $this->ewigeListeProfileOf($player)->calculate();

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->where('playedGames.recentResults', [...array_fill(0, 19, true), false])
            );
    }

    #[Test]
    public function below_ten_games_the_played_games_are_not_evaluated(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->setProfile($player, ['games' => 9]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('playedGames', null));
    }

    #[Test]
    public function opportunity_costs_start_above_150_games(): void
    {
        $player = $this->memberOfEwigeListe();

        $this->setProfile($player, ['games' => 150]);
        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('profile.opportunityCosts', null));

        $this->setProfile($player, ['games' => 200]);
        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('profile.opportunityCosts', [
                ['label' => 'Zeit', 'value' => '1d 2h 40min'],
                ['label' => 'Entgangenes Hiwi-Gehalt', 'value' => '306,67 €'],
                ['label' => 'ECTS', 'value' => '0,9'],
                ['label' => 'Vorlesungsdoppelstunden', 'value' => '18'],
            ]));
    }

    #[Test]
    public function the_joined_label_depends_on_the_list(): void
    {
        $player = $this->memberOfEwigeListe();
        $list = Group::factory()->create();
        $list->addPlayer($player);
        Profile::where('player_id', $player->id)->update(['created_at' => '2021-03-04 12:00:00']);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page->where('profile.joinedLabel', 'Registriert seit dem 04.03.2021'));

        $this->get(route('players.show', [$player, $list]))
            ->assertInertia(fn (Assert $page) => $page->where('profile.joinedLabel', 'Der Liste beigetreten am 04.03.2021'));
    }

    #[Test]
    public function the_archive_shows_only_rounds_of_the_player_in_the_selected_list(): void
    {
        $player = $this->memberOfEwigeListe();
        $list = Group::factory()->create();
        $list->addPlayer($player);

        $ownRound = Round::factory()->create();
        $ownRound->groups()->attach($list);
        $ownRound->players()->attach($player, ['index' => 0]);

        $roundOfOthers = Round::factory()->create();
        $roundOfOthers->groups()->attach($list);

        $ownRoundInOtherList = Round::factory()->create();
        $ownRoundInOtherList->groups()->attach(Group::EWIGE_LISTE_ID);
        $ownRoundInOtherList->players()->attach($player, ['index' => 0]);

        $this->get(route('players.show', [$player, $list]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('rounds.total', 1)
                ->where('rounds.data.0.id', $ownRound->id)
                ->where('archiveSort', ['column' => 'date', 'direction' => 'desc'])
            );
    }

    #[Test]
    public function the_archive_can_be_paged(): void
    {
        $player = $this->memberOfEwigeListe();
        foreach (range(1, 21) as $ignored) {
            $round = Round::factory()->create();
            $round->groups()->attach(Group::EWIGE_LISTE_ID);
            $round->players()->attach($player, ['index' => 0]);
        }

        $this->get(route('players.show', ['player' => $player, 'page' => 2]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('rounds.total', 21)
                ->where('rounds.current_page', 2)
                ->has('rounds.data', 1)
            );
    }

    #[Test]
    public function the_badges_of_the_selected_list_are_grouped_and_not_linked(): void
    {
        $player = $this->memberOfEwigeListe(['first_name' => 'Anna']);
        $list = Group::factory()->create();
        $list->addPlayer($player);
        Badge::factory()->create(['player_id' => $player->id, 'group_id' => $list->id, 'type' => 'points', 'year' => 2024, 'month' => 7, 'value' => 42]);
        Badge::factory()->create(['player_id' => $player->id, 'group_id' => $list->id, 'type' => 'games', 'year' => 2024, 'month' => 8, 'value' => 30]);
        Badge::factory()->create(['player_id' => $player->id, 'group_id' => Group::EWIGE_LISTE_ID, 'type' => 'points', 'year' => 2020, 'month' => 1, 'value' => 5]);

        $this->get(route('players.show', [$player, $list]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('badgeCount', 2)
                ->where('badges', [[
                    'year' => 2024,
                    'months' => [
                        ['month' => 8, 'points' => null, 'games' => ['firstName' => 'Anna', 'value' => 30, 'path' => null]],
                        ['month' => 7, 'points' => ['firstName' => 'Anna', 'value' => 42, 'path' => null], 'games' => null],
                    ],
                ]])
            );
    }

    #[Test]
    public function the_charts_load_on_demand(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->setProfile($player, ['games' => 10]);
        $round = Round::factory()->create();
        $round->groups()->attach(Group::EWIGE_LISTE_ID);
        $this->gameOn($round, $player, '2023-01-01 20:00:00', 3);
        $this->gameOn($round, $player, '2023-01-01 21:00:00', -1);
        $this->gameOn($round, $player, '2023-01-03 20:00:00', 4);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->missing('profileChart')
                ->reloadOnly('profileChart', fn (Assert $reload) => $reload
                    ->where('profileChart', [
                        'dates' => ['1. Jan 2023', '1. Jan 2023', '3. Jan 2023'],
                        'points' => [3, 2, 6],
                        'gameDates' => ['1. Jan 2023', '1. Jan 2023', '2. Jan 2023', '3. Jan 2023'],
                        'gameCounter' => [0, 2, 2, 3],
                    ])
                )
            );
    }

    #[Test]
    public function the_charts_stay_empty_when_the_stored_game_count_is_outdated(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->setProfile($player, ['games' => 10]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('profileChart', fn (Assert $reload) => $reload
                    ->where('profileChart', ['dates' => [], 'points' => [], 'gameDates' => [], 'gameCounter' => []])
                )
            );
    }

    #[Test]
    public function thinned_out_charts_keep_the_newest_game(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->setProfile($player, ['games' => 702]);
        $round = Round::factory()->create();
        $round->groups()->attach(Group::EWIGE_LISTE_ID);
        $games = Game::factory()->count(702)->create(['round_id' => $round->id]);
        $player->games()->attach($games->pluck('id'), ['points' => 1, 'soloist' => false, 'won' => true, 'misplayed' => false]);

        $this->get(route('players.show', $player))
            ->assertInertia(fn (Assert $page) => $page
                ->reloadOnly('profileChart', fn (Assert $reload) => $reload
                    ->where('profileChart.points', fn ($points) => count($points) <= 700 + 1 && collect($points)->last() === 702)
                    ->where('profileChart.gameCounter', fn ($counter) => collect($counter)->last() === 702)
                )
            );
    }

    #[Test]
    public function below_ten_games_there_are_no_charts(): void
    {
        $player = $this->memberOfEwigeListe();
        $this->get(route('players.show', $player))->assertOk();

        $this->withHeaders([
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
            'X-Inertia-Partial-Component' => 'Players/Show',
            'X-Inertia-Partial-Data' => 'profileChart',
        ])->get(route('players.show', $player))
            ->assertOk()
            ->assertJsonMissingPath('props.profileChart');
    }

    #[Test]
    public function the_legacy_profile_endpoints_are_gone(): void
    {
        $player = $this->memberOfEwigeListe();
        $profile = $player->profiles()->firstOrFail();

        $this->get("/charts/profile/{$profile->id}")->assertNotFound();
    }

    private function roundOfFour(?Group $list = null, ?Player $first = null): Round
    {
        $round = Round::factory()->create();
        $round->groups()->attach($list ?? Group::EWIGE_LISTE_ID);
        foreach (range(0, 3) as $index) {
            $player = $index === 0 && $first !== null ? $first : $this->memberOfEwigeListe();
            $round->players()->attach($player, ['index' => $index]);
        }

        return $round->load('players');
    }

    private function ewigeListeProfileOf(Player $player): Profile
    {
        return $player->profiles()->where('group_id', Group::EWIGE_LISTE_ID)->firstOrFail();
    }

    private function gameOn(Round $round, Player $player, string $createdAt, int $points): void
    {
        $game = Game::factory()->create(['round_id' => $round->id]);
        $game->forceFill(['created_at' => $createdAt])->save();
        $game->players()->attach($player, ['points' => $points, 'soloist' => false, 'won' => $points > 0, 'misplayed' => false]);
    }

    /**
     * @param  array<string, mixed>  $statistics
     */
    private function setProfile(Player $player, array $statistics): void
    {
        Profile::where(['player_id' => $player->id, 'group_id' => Group::EWIGE_LISTE_ID])->update($statistics);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    private function memberOfEwigeListe(array $attributes = []): Player
    {
        $player = Player::factory()->create($attributes);
        User::factory()->create(['player_id' => $player->id]);
        Group::findOrFail(Group::EWIGE_LISTE_ID)->addPlayer($player);

        return $player;
    }
}
