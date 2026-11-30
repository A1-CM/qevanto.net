<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
}
