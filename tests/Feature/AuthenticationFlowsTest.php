<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthenticationFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_sends_verification_and_blocks_the_workspace_until_verified(): void
    {
        Notification::fake();

        $this->post(route('register.store'), [
            'name' => 'Nora Example',
            'email' => 'nora@example.test',
            'password' => 'Secure-password-123',
            'password_confirmation' => 'Secure-password-123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'nora@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('verification.notice'));
    }

    public function test_verified_user_can_sign_in_and_sign_out(): void
    {
        $user = User::factory()->create(['email' => 'member@example.test', 'password' => Hash::make('Correct-password-123')]);
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);

        $this->post(route('login.store'), [
            'email' => 'member@example.test',
            'password' => 'Correct-password-123',
            'remember' => '1',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_invalid_password_is_rejected_without_authenticating(): void
    {
        $user = User::factory()->create(['email' => 'member@example.test']);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_password_recovery_sends_a_reset_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'member@example.test']);

        $this->post(route('password.email'), ['email' => $user->email])
            ->assertSessionHas('status', trans(Password::RESET_LINK_SENT));

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_reset_changes_the_password_and_returns_to_sign_in(): void
    {
        $user = User::factory()->create(['email' => 'member@example.test']);
        $token = Password::createToken($user);

        $this->post(route('password.store'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'New-secure-password-123',
            'password_confirmation' => 'New-secure-password-123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('New-secure-password-123', $user->fresh()->password));
    }

    public function test_turnstile_widget_renders_on_every_guest_auth_form_when_configured(): void
    {
        config()->set('services.turnstile.site_key', 'test-public-site-key');
        config()->set('services.turnstile.secret_key', 'test-secret');
        config()->set('services.google.client_id', 'test-google-client');
        config()->set('services.google.client_secret', 'test-google-secret');
        $user = User::factory()->create(['email' => 'member@example.test']);
        $token = Password::createToken($user);

        foreach ([
            [route('login'), true],
            [route('register'), true],
            [route('password.request'), false],
            [route('password.reset', ['token' => $token, 'email' => $user->email]), false],
        ] as [$url, $hasGoogleSignIn]) {
            $response = $this->get($url)
                ->assertOk()
                ->assertSee('cf-turnstile')
                ->assertSee('test-public-site-key');

            if ($hasGoogleSignIn) {
                $response->assertSee('formaction="'.route('google.redirect').'"', false);
            }
        }
    }

    public function test_guest_auth_submissions_reject_turnstile_tokens_cloudflare_does_not_verify(): void
    {
        Notification::fake();
        config()->set('services.turnstile.site_key', 'test-public-site-key');
        config()->set('services.turnstile.secret_key', 'test-secret');
        Http::preventStrayRequests();
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => false], 200),
        ]);

        $user = User::factory()->create([
            'email' => 'member@example.test',
            'password' => Hash::make('Correct-password-123'),
        ]);
        $resetToken = Password::createToken($user);
        $submissions = [
            [route('login.store'), ['email' => $user->email, 'password' => 'Correct-password-123']],
            [route('register.store'), ['name' => 'Nora Example', 'email' => 'nora@example.test', 'password' => 'Secure-password-123', 'password_confirmation' => 'Secure-password-123']],
            [route('password.email'), ['email' => $user->email]],
            [route('password.store'), ['token' => $resetToken, 'email' => $user->email, 'password' => 'New-secure-password-123', 'password_confirmation' => 'New-secure-password-123']],
            [route('google.redirect'), []],
        ];

        foreach ($submissions as [$url, $payload]) {
            $this->from(route('login'))->post($url, $payload + ['cf-turnstile-response' => 'invalid-widget-token'])
                ->assertSessionHasErrors('cf-turnstile-response');
        }

        Http::assertSentCount(5);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('workspaces', 0);
        $this->assertTrue(Hash::check('Correct-password-123', $user->fresh()->password));
        $this->assertGuest();
        Notification::assertNothingSent();
    }

    public function test_registration_completes_when_cloudflare_verifies_the_turnstile_token(): void
    {
        Notification::fake();
        config()->set('services.turnstile.site_key', 'test-public-site-key');
        config()->set('services.turnstile.secret_key', 'test-secret');
        Http::preventStrayRequests();
        Http::fake([
            'https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true, 'hostname' => parse_url(config('app.url'), PHP_URL_HOST)], 200),
        ]);

        $this->post(route('register.store'), [
            'name' => 'Nora Example',
            'email' => 'nora@example.test',
            'password' => 'Secure-password-123',
            'password_confirmation' => 'Secure-password-123',
            'cf-turnstile-response' => 'valid-widget-token',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseHas('users', ['email' => 'nora@example.test']);
        Http::assertSent(fn ($request): bool => $request->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify'
            && $request['response'] === 'valid-widget-token');
    }

    public function test_production_auth_submission_fails_closed_when_turnstile_keys_are_missing(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');
        config()->set('services.turnstile.site_key', null);
        config()->set('services.turnstile.secret_key', null);
        Http::preventStrayRequests();

        $csrfToken = 'production-test-token';
        try {
            $response = $this->withSession(['_token' => $csrfToken])->post(route('login.store'), [
                '_token' => $csrfToken,
                'email' => 'member@example.test',
                'password' => 'Correct-password-123',
            ]);
        } finally {
            $this->app['env'] = 'testing';
        }

        $response->assertServiceUnavailable();

        Http::assertNothingSent();
        $this->assertGuest();
    }
}
