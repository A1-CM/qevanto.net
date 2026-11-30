<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_gmail_identity_creates_a_verified_owner_workspace(): void
    {
        $this->mockGoogleIdentity([
            'id' => 'google-user-100',
            'email' => 'new-user@gmail.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new-user@gmail.com')->firstOrFail();
        $workspace = Workspace::where('name', 'Test User’s workspace')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame($workspace->id, $user->current_workspace_id);
        $this->assertDatabaseHas('workspace_members', ['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'Owner']);
        $this->assertDatabaseHas('subscriptions', ['workspace_id' => $workspace->id, 'plan_key' => 'starter', 'status' => 'early_access']);
    }

    public function test_google_identity_for_an_unhosted_email_requires_qevanto_email_verification(): void
    {
        Notification::fake();
        $this->mockGoogleIdentity([
            'id' => 'google-user-200',
            'email' => 'person@example.test',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'Confirm your email address to finish setting up Google sign-in.');

        $user = User::where('email', 'person@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_google_cannot_auto_link_an_existing_account_by_an_unhosted_email(): void
    {
        $user = User::factory()->create(['email' => 'person@example.test']);
        $this->mockGoogleIdentity([
            'id' => 'google-user-300',
            'email' => 'person@example.test',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))->assertForbidden();

        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
    }

    public function test_google_cannot_replace_a_different_linked_identity_for_the_same_email(): void
    {
        $user = User::factory()->create([
            'email' => 'person@gmail.com',
            'google_id' => 'existing-google-user',
        ]);
        $this->mockGoogleIdentity([
            'id' => 'different-google-user',
            'email' => 'person@gmail.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))->assertForbidden();

        $this->assertGuest();
        $this->assertSame('existing-google-user', $user->fresh()->google_id);
    }

    public function test_google_requires_a_stable_identity_before_creating_an_account(): void
    {
        $this->mockGoogleIdentity([
            'id' => null,
            'email' => 'person@gmail.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))->assertForbidden();

        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_verified_gmail_can_link_to_an_existing_email_account(): void
    {
        $user = User::factory()->create(['email' => 'person@gmail.com']);
        $this->mockGoogleIdentity([
            'id' => 'google-user-400',
            'email' => 'person@gmail.com',
            'email_verified' => true,
        ]);

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertSame('google-user-400', $user->fresh()->google_id);
    }

    public function test_existing_google_identity_can_sign_in_by_its_stable_google_id(): void
    {
        $user = User::factory()->create([
            'google_id' => 'existing-google-user',
            'email' => 'changed-email@example.test',
        ]);
        $this->mockGoogleIdentity([
            'id' => 'existing-google-user',
            'email' => 'changed-email@example.test',
            'email_verified' => false,
        ]);

        $this->get(route('google.callback'))->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    /** @param array<string, mixed> $claims */
    private function mockGoogleIdentity(array $claims): void
    {
        $googleUser = SocialiteUser::fake($claims);
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($googleUser);

        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($provider);
    }
}
