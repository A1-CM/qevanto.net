<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkspaceActivityTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_history_shows_actor_subject_and_details_from_only_the_current_workspace(): void
    {
        $user = User::factory()->create(['name' => 'Ari Engineer']);
        $workspace = Workspace::factory()->create(['name' => 'Agent Lab']);
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);

        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Research assistant']);
        AuditLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'agent.version_created',
            'subject_type' => AgentProfile::class,
            'subject_id' => $agent->id,
            'details' => ['version' => 2, 'change_summary' => 'Added citation checks'],
        ]);
        $privateAgent = AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private agent']);
        AuditLog::create([
            'workspace_id' => $otherWorkspace->id,
            'action' => 'agent.created',
            'subject_type' => AgentProfile::class,
            'subject_id' => $privateAgent->id,
            'details' => ['name' => 'Private agent'],
        ]);

        $this->actingAs($user)->get(route('workspace.activity'))
            ->assertOk()
            ->assertSee('Agent Version Created')
            ->assertSee('Research assistant')
            ->assertSee('Ari Engineer')
            ->assertSee('Added citation checks')
            ->assertDontSee('Private agent');

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('workspace.activity'), false);
    }

    public function test_activity_history_rejects_a_current_workspace_the_user_does_not_belong_to(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $user->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($user)->get(route('workspace.activity'))->assertForbidden();
    }
}
