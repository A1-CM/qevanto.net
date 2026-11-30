<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\ExecutionRecord;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_an_owner_workspace_and_starter_subscription(): void
    {
        Notification::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.test',
            'password' => 'Strong-password-123',
            'password_confirmation' => 'Strong-password-123',
        ]);

        $user = User::where('email', 'ada@example.test')->firstOrFail();
        $workspace = Workspace::where('name', 'Ada Lovelace’s workspace')->firstOrFail();

        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame($workspace->id, $user->current_workspace_id);
        $this->assertDatabaseHas('workspace_members', ['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'Owner']);
        $this->assertDatabaseHas('subscriptions', ['workspace_id' => $workspace->id, 'plan_key' => 'starter', 'status' => 'trialing']);
    }

    public function test_dashboard_counts_only_records_from_the_users_current_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);
        AgentProfile::factory()->create(['workspace_id' => $workspace->id]);
        AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id]);
        ExecutionRecord::factory()->create(['workspace_id' => $otherWorkspace->id]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('agentCount', 1);
        $response->assertViewHas('runCount', 0);
        $response->assertSee('Your first run starts with a record.');
    }

    public function test_dashboard_refuses_a_current_workspace_the_user_does_not_belong_to(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $user->update(['current_workspace_id' => $workspace->id]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertForbidden();
    }

    public function test_owner_can_create_an_agent_profile_and_its_first_version(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);

        $response = $this->actingAs($user)->post(route('workspace.agents.store'), [
            'name' => 'Policy reviewer',
            'category' => 'Review',
            'responsibility' => 'Check responses against policy',
            'capabilities' => ['policy review'],
            'configuration' => '{"temperature":0.2}',
            'change_summary' => 'Initial setup',
        ]);

        $response->assertSessionHas('status', 'Agent profile and initial version saved.');
        $this->assertDatabaseHas('agent_profiles', ['workspace_id' => $workspace->id, 'name' => 'Policy reviewer']);
        $this->assertDatabaseHas('agent_versions', ['version_number' => 1, 'change_summary' => 'Initial setup']);
        $this->assertDatabaseHas('audit_logs', ['workspace_id' => $workspace->id, 'action' => 'agent.created']);
    }

    public function test_viewer_cannot_create_agent_profiles(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Viewer']);
        $user->update(['current_workspace_id' => $workspace->id]);

        $response = $this->actingAs($user)->post(route('workspace.agents.store'), [
            'name' => 'Restricted agent',
            'category' => 'General',
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('agent_profiles', ['workspace_id' => $workspace->id, 'name' => 'Restricted agent']);
    }

    public function test_workflow_cannot_reference_an_agent_from_another_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $otherAgent = AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id]);

        $response = $this->actingAs($user)->from(route('workspace.workflows'))->post(route('workspace.workflows.store'), [
            'name' => 'Restricted workflow',
            'tasks' => [['name' => 'Review', 'stage' => 'review', 'agent_profile_id' => $otherAgent->id]],
        ]);

        $response->assertSessionHasErrors('tasks.0.agent_profile_id');
        $this->assertDatabaseMissing('workflow_definitions', ['workspace_id' => $workspace->id, 'name' => 'Restricted workflow']);
    }

    public function test_owner_can_invite_a_teammate_with_a_limited_role(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($owner, ['role' => 'Owner']);
        $owner->update(['current_workspace_id' => $workspace->id]);

        $response = $this->actingAs($owner)->post(route('workspace.invite'), [
            'email' => 'reviewer@example.test',
            'role' => 'Evaluator',
        ]);

        $response->assertSessionHas('status', 'Invitation sent to reviewer@example.test.');
        $this->assertDatabaseHas('workspace_invitations', [
            'workspace_id' => $workspace->id,
            'email' => 'reviewer@example.test',
            'role' => 'Evaluator',
        ]);
    }

    public function test_registration_joins_a_pending_invited_workspace_instead_of_creating_another(): void
    {
        Notification::fake();
        $workspace = Workspace::factory()->create();
        $owner = User::factory()->create();
        $workspace->members()->attach($owner, ['role' => 'Owner']);
        $invitation = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $owner->id,
            'email' => 'invitee@example.test',
            'role' => 'Evaluator',
            'token' => str_repeat('a', 64),
            'expires_at' => now()->addDays(7),
        ]);

        $response = $this->post(route('register.store'), [
            'name' => 'Invited Evaluator',
            'email' => $invitation->email,
            'password' => 'Strong-password-123',
            'password_confirmation' => 'Strong-password-123',
        ]);

        $user = User::where('email', $invitation->email)->firstOrFail();
        $response->assertRedirect(route('verification.notice'));
        $this->assertSame($workspace->id, $user->current_workspace_id);
        $this->assertDatabaseHas('workspace_members', ['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'Evaluator']);
        $this->assertDatabaseMissing('subscriptions', ['workspace_id' => $workspace->id]);
        $this->assertNotNull($invitation->fresh()->accepted_at);
    }
}
