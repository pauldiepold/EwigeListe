<?php

namespace Tests\Feature;

use App\Models\Group;
use App\Models\Player;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    private const string SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    #[Test]
    public function a_new_user_can_register()
    {
        $this->get('/register')->assertStatus(200);

        $this->fakeTurnstile(['success' => true]);

        $this->post('register', $this->registrationAttributes())->assertRedirect('/');

        $ewigeListe = Group::find(Group::EWIGE_LISTE_ID);
        $this->assertTrue($ewigeListe->players->contains(auth()->user()->player));
        $this->assertInstanceOf('App\Models\Player', auth()->user()->player);
        $this->assertInstanceOf('App\Models\User', auth()->user());

        Http::assertSent(fn (Request $request): bool => $request->url() === self::SITEVERIFY_URL
            && $request['secret'] === 'test-secret'
            && $request['response'] === 'token'
            && $request['remoteip'] === '127.0.0.1');
    }

    #[Test]
    public function registration_requires_a_captcha()
    {
        Http::preventStrayRequests();
        $attributes = $this->registrationAttributes();
        unset($attributes['cf-turnstile-response']);

        $this->post('register', $attributes)->assertSessionHasErrors([
            'cf-turnstile-response' => 'Bitte bestätige, dass du kein Roboter bist.',
        ]);

        $this->assertGuest();
    }

    #[Test]
    #[DataProvider('rejectedTokens')]
    public function registration_rejects_an_invalid_captcha_token(string $errorCode): void
    {
        $this->fakeTurnstile(['success' => false, 'error-codes' => [$errorCode]]);

        $this->post('register', $this->registrationAttributes())->assertSessionHasErrors([
            'cf-turnstile-response' => 'Die Sicherheitsprüfung ist fehlgeschlagen oder abgelaufen. Bitte versuche es noch einmal.',
        ]);

        $this->assertGuest();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function rejectedTokens(): array
    {
        return [
            'ungültig' => ['invalid-input-response'],
            'abgelaufen oder schon benutzt' => ['timeout-or-duplicate'],
        ];
    }

    #[Test]
    public function registration_fails_when_cloudflare_is_unreachable(): void
    {
        config(['services.turnstile.secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([self::SITEVERIFY_URL => Http::failedConnection()]);

        $this->assertCaptchaUnavailable();
    }

    #[Test]
    public function registration_fails_when_cloudflare_answers_with_a_server_error(): void
    {
        $this->fakeTurnstile('Bad Gateway', 502);

        $this->assertCaptchaUnavailable();
    }

    #[Test]
    public function registration_fails_when_cloudflare_rejects_the_secret(): void
    {
        $this->fakeTurnstile(['success' => false, 'error-codes' => ['invalid-input-secret']]);

        $this->assertCaptchaUnavailable();
    }

    #[Test]
    public function registration_fails_without_a_configured_secret(): void
    {
        Http::preventStrayRequests();
        config(['services.turnstile.secret' => null]);

        $this->assertCaptchaUnavailable();
    }

    #[Test]
    public function the_registration_page_receives_the_captcha_site_key(): void
    {
        config(['services.turnstile.site_key' => 'test-site-key']);

        $this->get(route('register'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Register')
                ->where('captchaSiteKey', 'test-site-key')
            );
    }

    #[Test]
    public function registration_names_the_missing_first_and_last_name(): void
    {
        $this->fakeTurnstile(['success' => true]);

        $this->post('register', [...$this->registrationAttributes(), 'first_name' => '', 'last_name' => ''])
            ->assertSessionHasErrors([
                'first_name' => 'Vorname muss ausgefüllt sein.',
                'last_name' => 'Nachname muss ausgefüllt sein.',
            ]);
    }

    #[Test]
    public function registration_rejects_a_password_shorter_than_eight_characters(): void
    {
        $this->fakeTurnstile(['success' => true]);

        $this->post('register', [...$this->registrationAttributes(), 'password' => 'kurz123', 'password_confirmation' => 'kurz123'])
            ->assertSessionHasErrors(['password' => 'Passwort muss mindestens 8 Zeichen lang sein.']);

        $this->assertGuest();
    }

    #[Test]
    public function registration_stores_the_email_in_lowercase(): void
    {
        $this->fakeTurnstile(['success' => true]);

        $this->post('register', [...$this->registrationAttributes(), 'email' => 'Max.Mustermann@Example.com'])
            ->assertRedirect('/');

        $this->assertSame('max.mustermann@example.com', auth()->user()->email);
    }

    #[Test]
    public function the_unused_password_confirmation_page_returns_404(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('password.confirm'))
            ->assertNotFound();
    }

    #[Test]
    public function a_failed_user_creation_during_registration_leaves_no_player_behind(): void
    {
        $this->fakeTurnstile(['success' => true]);
        User::creating(fn () => throw new RuntimeException('Benutzer konnte nicht angelegt werden'));
        $attributes = $this->registrationAttributes();

        $this->post('register', $attributes)->assertServerError();

        $this->assertDatabaseMissing('players', ['first_name' => $attributes['first_name'], 'last_name' => $attributes['last_name']]);
        $this->assertGuest();
    }

    /**
     * @param  array<string, mixed>|string  $body
     */
    private function fakeTurnstile(array|string $body, int $status = 200): void
    {
        config(['services.turnstile.secret' => 'test-secret']);
        Http::preventStrayRequests();
        Http::fake([self::SITEVERIFY_URL => Http::response($body, $status)]);
    }

    private function assertCaptchaUnavailable(): void
    {
        Log::spy();

        $this->post('register', $this->registrationAttributes())->assertSessionHasErrors([
            'cf-turnstile-response' => 'Die Sicherheitsprüfung ist gerade nicht verfügbar. Versuche es später erneut oder wende dich an die Administration.',
        ]);

        $this->assertGuest();
        Log::shouldHaveReceived('error')->once();
    }

    /**
     * @return array<string, string>
     */
    private function registrationAttributes(): array
    {
        return [
            'first_name' => $this->faker->firstName,
            'last_name' => $this->faker->lastName,
            'email' => $this->faker->unique()->safeEmail,
            'password' => 'geheim123',
            'password_confirmation' => 'geheim123',
            'cf-turnstile-response' => 'token',
        ];
    }

    #[Test]
    public function test_seeding()
    {
        // $this->seed('PlayerSeeder');
        Player::factory()->create();

        $this->assertTrue(Player::all()->count() > 0);
    }
}
