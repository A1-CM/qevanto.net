<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\AgentVersion;
use App\Models\EvaluationCase;
use App\Models\EvaluationResult;
use App\Models\EvaluationRun;
use App\Models\EvaluationSuite;
use App\Models\ExecutionRecord;
use App\Models\ExecutionTask;
use App\Models\Issue;
use App\Models\Subscription;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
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
        $this->assertDatabaseHas('subscriptions', ['workspace_id' => $workspace->id, 'plan_key' => 'starter', 'status' => 'early_access']);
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
        Issue::create(['workspace_id' => $workspace->id, 'title' => 'Needs follow-up', 'severity' => 'medium', 'status' => 'in_progress']);
        Issue::create(['workspace_id' => $otherWorkspace->id, 'title' => 'Private issue', 'severity' => 'high', 'status' => 'open']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('agentCount', 1);
        $response->assertViewHas('runCount', 0);
        $response->assertViewHas('openIssues', 1);
        $response->assertViewHas('completedSetupSteps', 1);
        $response->assertViewHas('setupSteps', fn (array $steps): bool => count($steps) === 5
            && $steps[0]['complete']
            && ! $steps[0]['next']
            && $steps[1]['next']
            && ! $steps[2]['complete']);
        $response->assertSee('1 of 5 setup steps complete.');
        $response->assertSee('Your first run starts with a record.');
    }

    public function test_dashboard_shows_recent_agent_versions_and_workspace_workflow_status_counts(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Research agent']);
        AgentVersion::create(['agent_profile_id' => $agent->id, 'version_number' => 3, 'configuration' => ['sources' => 'approved'], 'change_summary' => 'Added source checks']);
        $privateAgent = AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private agent']);
        AgentVersion::create(['agent_profile_id' => $privateAgent->id, 'version_number' => 9, 'configuration' => [], 'change_summary' => 'Private change']);
        WorkflowDefinition::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Research flow', 'status' => 'active']);
        WorkflowDefinition::factory()->create(['workspace_id' => $workspace->id, 'status' => 'draft']);
        WorkflowDefinition::factory()->create(['workspace_id' => $otherWorkspace->id, 'status' => 'active']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertSee('Agent configuration changes')
            ->assertSee('Research agent · v3')
            ->assertSee('Added source checks')
            ->assertSee('Workflow status · 2')
            ->assertSee('Active definitions')
            ->assertSee('Draft definitions')
            ->assertDontSee('Private agent')
            ->assertDontSee('Private change');
        $response->assertViewHas('workflowStatusCounts', fn ($counts): bool => $counts->sum('status_count') === 2);
    }

    public function test_dashboard_refuses_a_current_workspace_the_user_does_not_belong_to(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $user->update(['current_workspace_id' => $workspace->id]);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertForbidden();
    }

    public function test_dashboard_evaluation_summary_uses_only_scored_results_from_the_current_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);

        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'name' => 'Response quality', 'category' => 'Quality']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Source coverage', 'objective' => 'Check citations', 'criteria' => ['Coverage']]);
        $run = EvaluationRun::create(['workspace_id' => $workspace->id, 'evaluation_suite_id' => $suite->id, 'name' => 'Run one', 'source' => 'manual']);
        EvaluationResult::create(['evaluation_run_id' => $run->id, 'evaluation_case_id' => $case->id, 'score' => 82.5, 'outcome' => 'pass']);
        EvaluationResult::create(['evaluation_run_id' => $run->id, 'evaluation_case_id' => $case->id, 'score' => null, 'outcome' => 'unscored']);

        $otherSuite = EvaluationSuite::create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private suite', 'category' => 'Quality']);
        $otherCase = EvaluationCase::create(['evaluation_suite_id' => $otherSuite->id, 'name' => 'Private evaluation', 'objective' => 'Private', 'criteria' => []]);
        $otherRun = EvaluationRun::create(['workspace_id' => $otherWorkspace->id, 'evaluation_suite_id' => $otherSuite->id, 'name' => 'Private run', 'source' => 'manual']);
        EvaluationResult::create(['evaluation_run_id' => $otherRun->id, 'evaluation_case_id' => $otherCase->id, 'score' => 100, 'outcome' => 'pass']);
        $legacyRun = EvaluationRun::create(['workspace_id' => $workspace->id, 'evaluation_suite_id' => $suite->id, 'name' => 'Legacy inconsistent run', 'source' => 'manual']);
        EvaluationResult::create(['evaluation_run_id' => $legacyRun->id, 'evaluation_case_id' => $otherCase->id, 'score' => 100, 'outcome' => 'pass']);
        $privateAgent = AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private dashboard agent']);
        EvaluationResult::create(['evaluation_run_id' => $run->id, 'evaluation_case_id' => $case->id, 'agent_profile_id' => $privateAgent->id, 'score' => null, 'outcome' => 'unscored']);

        $response = $this->actingAs($user)->get(route('dashboard'));

        $response->assertOk()
            ->assertViewHas('scoredEvaluationCount', 1)
            ->assertViewHas('averageEvaluationScore', fn ($score): bool => (float) $score === 82.5)
            ->assertSee('82.5 / 100')
            ->assertSee('Source coverage')
            ->assertDontSee('Private evaluation')
            ->assertDontSee('Private dashboard agent');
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

    public function test_ai_engineer_creates_a_new_agent_version_when_configuration_changes(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'AI Engineer']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Research assistant']);
        AgentVersion::create(['agent_profile_id' => $agent->id, 'version_number' => 1, 'configuration' => ['temperature' => 0.2], 'change_summary' => 'Initial']);

        $response = $this->actingAs($user)->patch(route('workspace.agents.update', $agent), [
            'name' => 'Research assistant',
            'category' => 'Research',
            'configuration' => '{"temperature":0.4}',
            'change_summary' => 'Adjusted sampling after review',
        ]);

        $response->assertSessionHas('status', 'Agent profile updated and a new version recorded.');
        $this->assertDatabaseHas('agent_versions', ['agent_profile_id' => $agent->id, 'version_number' => 2, 'change_summary' => 'Adjusted sampling after review']);
        $this->assertDatabaseHas('audit_logs', ['workspace_id' => $workspace->id, 'action' => 'agent.version_created']);
        $this->get(route('workspace.agents'))->assertOk()->assertSee('Adjusted sampling after review');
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

    public function test_agent_search_filters_the_current_workspace_inventory(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Viewer']);
        $user->update(['current_workspace_id' => $workspace->id]);
        AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Alpha researcher']);
        AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Beta support']);
        AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id, 'name' => 'Alpha private agent']);

        $this->actingAs($user)->get(route('workspace.agents', ['search' => 'Alpha']))
            ->assertOk()
            ->assertSee('Alpha researcher')
            ->assertDontSee('Beta support')
            ->assertDontSee('Alpha private agent');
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

    public function test_opening_a_signed_invitation_does_not_accept_it_until_the_user_confirms(): void
    {
        $user = User::factory()->create(['email' => 'invitee@example.test']);
        $workspace = Workspace::factory()->create(['name' => 'Research operations']);
        $owner = User::factory()->create();
        $workspace->members()->attach($owner, ['role' => 'Owner']);
        $invitation = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $owner->id,
            'email' => $user->email,
            'role' => 'Evaluator',
            'token' => str_repeat('b', 64),
            'expires_at' => now()->addDays(7),
        ]);
        $signedUrl = URL::temporarySignedRoute('workspace.invites.accept', now()->addMinutes(10), ['token' => $invitation->token]);

        $this->actingAs($user)->get($signedUrl)
            ->assertOk()
            ->assertSee('Join Research operations')
            ->assertSee('Accept invitation');

        $this->assertDatabaseMissing('workspace_members', ['workspace_id' => $workspace->id, 'user_id' => $user->id]);
        $this->assertNull($invitation->fresh()->accepted_at);
        $this->assertDatabaseMissing('audit_logs', ['workspace_id' => $workspace->id, 'action' => 'member.invitation_accepted']);

        $this->actingAs($user)->post($signedUrl)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status', 'You joined Research operations.');

        $this->assertDatabaseHas('workspace_members', ['workspace_id' => $workspace->id, 'user_id' => $user->id, 'role' => 'Evaluator']);
        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertDatabaseHas('audit_logs', ['workspace_id' => $workspace->id, 'user_id' => $user->id, 'action' => 'member.invitation_accepted']);
    }

    public function test_workflow_manager_can_create_and_update_an_evidence_linked_issue(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Workflow Manager']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $execution = ExecutionRecord::factory()->create(['workspace_id' => $workspace->id]);
        $task = ExecutionTask::create(['execution_record_id' => $execution->id, 'name' => 'Policy check', 'status' => 'failed']);

        $response = $this->actingAs($user)->post(route('workspace.issues.store'), [
            'execution_task_id' => $task->id,
            'title' => 'Policy reference missing',
            'description' => 'The recorded response did not include its source.',
            'severity' => 'high',
        ]);

        $response->assertSessionHas('status', 'Issue and follow-up record created.');
        $issue = Issue::where('workspace_id', $workspace->id)->firstOrFail();

        $this->actingAs($user)->patch(route('workspace.issues.update', $issue), [
            'status' => 'in_progress',
            'follow_up' => 'Update the review criteria.',
        ])->assertSessionHas('status', 'Issue follow-up updated.');

        $this->assertDatabaseHas('issues', ['id' => $issue->id, 'status' => 'in_progress', 'follow_up' => 'Update the review criteria.']);
    }

    public function test_member_cannot_update_an_issue_from_another_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Admin']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $issue = Issue::create(['workspace_id' => $otherWorkspace->id, 'title' => 'Other tenant issue', 'severity' => 'low', 'status' => 'open']);

        $this->actingAs($user)->patch(route('workspace.issues.update', $issue), ['status' => 'resolved'])->assertNotFound();

        $this->assertDatabaseHas('issues', ['id' => $issue->id, 'status' => 'open']);
    }

    public function test_execution_csv_import_records_task_evidence_for_the_current_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'AI Engineer']);
        $user->update(['current_workspace_id' => $workspace->id]);
        AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Research assistant']);

        $response = $this->actingAs($user)->post(route('workspace.executions.store'), [
            'name' => 'Research workflow import',
            'source' => 'import',
            'status' => 'partial',
            'import_file' => UploadedFile::fake()->createWithContent(
                'run.csv',
                implode("\n", [
                    'task_name,status,agent_name,duration_ms,failure_summary,input_summary,output_summary,resource_usage',
                    'Gather sources,completed,Research assistant,1200,,Find papers,Two sources found,"{""tokens"":1200}"',
                    'Draft summary,failed,Research assistant,800,Missing citations,,,',
                ]),
            ),
        ]);

        $response->assertSessionHas('status', 'Execution evidence recorded.');
        $this->assertDatabaseHas('execution_records', ['workspace_id' => $workspace->id, 'name' => 'Research workflow import', 'source' => 'import']);
        $this->assertDatabaseHas('execution_tasks', ['name' => 'Gather sources', 'status' => 'completed', 'duration_ms' => 1200]);
        $this->assertDatabaseHas('execution_tasks', ['name' => 'Draft summary', 'status' => 'failed', 'failure_summary' => 'Missing citations']);
        $importedTask = ExecutionTask::where('name', 'Gather sources')->firstOrFail();
        $this->assertSame('Find papers', $importedTask->input_summary);
        $this->assertSame('Two sources found', $importedTask->output_summary);
        $this->assertSame(['tokens' => 1200], $importedTask->resource_usage);
    }

    public function test_manual_execution_records_multiple_tasks_and_supplied_run_metadata(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Workflow Manager']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id]);

        $this->actingAs($user)->post(route('workspace.executions.store'), [
            'name' => 'Reviewed research run',
            'source' => 'manual',
            'status' => 'partial',
            'external_id' => 'run-42',
            'started_at' => '2026-11-30 10:00:00',
            'ended_at' => '2026-11-30 10:01:30',
            'tasks' => [
                ['name' => 'Gather sources', 'agent_profile_id' => $agent->id, 'status' => 'completed', 'input_summary' => 'Find two sources.', 'output_summary' => 'Two sources recorded.', 'duration_ms' => 1200, 'resource_usage' => '{"tokens":1200}'],
                ['name' => 'Review citations', 'status' => 'failed', 'failure_summary' => 'One citation was missing.', 'duration_ms' => 800],
            ],
        ])->assertSessionHas('status', 'Execution evidence recorded.');

        $record = ExecutionRecord::where('external_id', 'run-42')->firstOrFail();
        $this->assertSame('manual', $record->source);
        $this->assertSame(2, $record->tasks()->count());
        $this->assertDatabaseHas('execution_tasks', ['execution_record_id' => $record->id, 'name' => 'Gather sources', 'agent_profile_id' => $agent->id, 'duration_ms' => 1200]);
        $this->assertSame(['tokens' => 1200], $record->tasks()->where('name', 'Gather sources')->firstOrFail()->resource_usage);
        $this->get(route('workspace.executions'))
            ->assertOk()
            ->assertSee('Review task evidence')
            ->assertSee('Find two sources.')
            ->assertSee('One citation was missing.');
    }

    public function test_workflow_stores_only_backward_task_dependencies(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Workflow Manager']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Research analyst']);

        $response = $this->actingAs($user)->post(route('workspace.workflows.store'), [
            'name' => 'Research and review',
            'status' => 'active',
            'tasks' => [
                ['name' => 'Gather sources', 'stage' => 'process', 'agent_profile_id' => $agent->id],
                ['name' => 'Review sources', 'stage' => 'review', 'depends_on' => ['0'], 'dependency_condition' => 'failed', 'completion_condition' => 'A reviewer confirms the cited sources.'],
            ],
        ]);

        $response->assertSessionHas('status', 'Workflow and first version saved.');
        $this->assertDatabaseCount('workflow_tasks', 2);
        $this->assertDatabaseCount('workflow_dependencies', 1);
        $this->assertDatabaseHas('workflow_definitions', ['name' => 'Research and review', 'status' => 'active', 'created_by' => $user->id]);
        $this->assertDatabaseHas('workflow_dependencies', ['condition' => 'failed']);
        $this->assertDatabaseHas('workflow_tasks', ['name' => 'Review sources', 'conditions' => json_encode(['completion_condition' => 'A reviewer confirms the cited sources.'])]);

        $workflow = WorkflowDefinition::where('workspace_id', $workspace->id)->firstOrFail();
        $this->actingAs($user)->patch(route('workspace.workflows.update', $workflow), [
            'name' => 'Research and review',
            'status' => 'archived',
            'change_summary' => 'Added a more specific review step',
            'tasks' => [
                ['name' => 'Gather sources', 'stage' => 'process'],
                ['name' => 'Review sources', 'stage' => 'review', 'depends_on' => ['0']],
            ],
        ])->assertSessionHas('status', 'Workflow updated and a new version recorded.');

        $this->assertDatabaseHas('workflow_versions', ['workflow_definition_id' => $workflow->id, 'version_number' => 2]);
        $this->assertDatabaseHas('workflow_definitions', ['id' => $workflow->id, 'status' => 'archived']);
        $this->assertDatabaseCount('workflow_dependencies', 2);
        $firstWorkflowVersion = $workflow->versions()->where('version_number', 1)->firstOrFail();
        $this->assertDatabaseHas('workflow_tasks', ['workflow_version_id' => $firstWorkflowVersion->id, 'agent_profile_id' => $agent->id]);
        $this->assertSame(1, $agent->workflowTasks()->count());
        $agentWithTasks = AgentProfile::with('workflowTasks.workflowVersion.workflowDefinition')->findOrFail($agent->id);
        $this->assertSame('Research and review', $agentWithTasks->workflowTasks->first()->workflowVersion->workflowDefinition->name);
        $this->get(route('workspace.workflows'))->assertOk()->assertSee('Edit workflow and record a new version')->assertSee('Review sources')->assertSee($user->name);
        $this->get(route('workspace.agents'))->assertOk()->assertSee('Research and review');

        $futureDependencyResponse = $this->from(route('workspace.workflows'))->actingAs($user)->post(route('workspace.workflows.store'), [
            'name' => 'Circular task map',
            'tasks' => [
                ['name' => 'First task', 'stage' => 'process', 'depends_on' => ['1']],
                ['name' => 'Second task', 'stage' => 'review'],
            ],
        ]);

        $futureDependencyResponse->assertSessionHasErrors('tasks.0.depends_on');
        $this->assertDatabaseMissing('workflow_definitions', ['workspace_id' => $workspace->id, 'name' => 'Circular task map']);
    }

    public function test_ai_engineer_can_create_and_version_workflows_while_viewers_remain_read_only(): void
    {
        $engineer = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($engineer, ['role' => 'AI Engineer']);
        $engineer->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($engineer)->get(route('workspace.workflows'))
            ->assertOk()
            ->assertViewHas('canManageWorkflows', true)
            ->assertSee('Define a workflow');

        $this->post(route('workspace.workflows.store'), [
            'name' => 'Engineer-owned workflow',
            'tasks' => [['name' => 'Inspect result', 'stage' => 'review']],
        ])->assertSessionHas('status', 'Workflow and first version saved.');

        $workflow = WorkflowDefinition::where('workspace_id', $workspace->id)->firstOrFail();
        $this->patch(route('workspace.workflows.update', $workflow), [
            'name' => $workflow->name,
            'change_summary' => 'Clarified the review step',
            'tasks' => [['name' => 'Review recorded result', 'stage' => 'review']],
        ])->assertSessionHas('status', 'Workflow updated and a new version recorded.');

        $viewer = User::factory()->create();
        $workspace->members()->attach($viewer, ['role' => 'Viewer']);
        $viewer->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($viewer)->get(route('workspace.workflows'))
            ->assertOk()
            ->assertViewHas('canManageWorkflows', false)
            ->assertDontSee('Define a workflow')
            ->assertDontSee('Edit workflow and record a new version');

        $this->actingAs($viewer)->post(route('workspace.workflows.store'), [
            'name' => 'Unauthorized workflow',
            'tasks' => [['name' => 'Inspect result', 'stage' => 'review']],
        ])->assertForbidden();

        $this->patch(route('workspace.workflows.update', $workflow), [
            'name' => $workflow->name,
            'change_summary' => 'Unauthorized edit',
            'tasks' => [['name' => 'Changed task', 'stage' => 'review']],
        ])->assertForbidden();

        $this->assertDatabaseMissing('workflow_definitions', ['workspace_id' => $workspace->id, 'name' => 'Unauthorized workflow']);
        $this->assertDatabaseHas('workflow_versions', ['workflow_definition_id' => $workflow->id, 'version_number' => 2]);
    }

    public function test_workspace_screens_render_for_a_verified_member(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);

        foreach (['dashboard', 'workspace.agents', 'workspace.workflows', 'workspace.executions', 'workspace.evaluations', 'workspace.issues', 'workspace.team', 'workspace.settings'] as $routeName) {
            $this->actingAs($user)->get(route($routeName))
                ->assertOk()
                ->assertSee('Mobile workspace navigation')
                ->assertSee(route('workspace.evaluations'), false);
        }
    }

    public function test_workspace_owner_can_update_settings_and_review_the_subscription_state(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create(['name' => 'Original workspace']);
        $workspace->members()->attach($user, ['role' => 'Owner']);
        $user->update(['current_workspace_id' => $workspace->id]);
        Subscription::create([
            'workspace_id' => $workspace->id,
            'plan_key' => 'starter',
            'status' => 'early_access',
            'provider_customer_reference' => 'customer_test_01',
            'billing_interval' => 'annual',
            'cancel_at_period_end' => true,
            'current_period_ends_at' => now()->addMonth(),
        ]);

        $this->actingAs($user)->get(route('workspace.settings'))
            ->assertOk()
            ->assertSee('Plan and billing')
            ->assertSee('Starter')
            ->assertSee('Early access')
            ->assertSee('Hosted checkout and subscription webhooks are not configured.')
            ->assertSee('Annual billing interval.')
            ->assertSee('Cancellation is scheduled at the end of the current period.');

        $this->patch(route('workspace.settings.update'), ['name' => 'Research workspace'])
            ->assertSessionHas('status', 'Workspace settings updated.');

        $this->assertDatabaseHas('workspaces', ['id' => $workspace->id, 'name' => 'Research workspace']);
        $this->assertDatabaseHas('audit_logs', ['workspace_id' => $workspace->id, 'action' => 'workspace.settings_updated', 'user_id' => $user->id]);
    }

    public function test_viewer_can_read_workspace_settings_but_cannot_change_them(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Viewer']);
        $user->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($user)->get(route('workspace.settings'))
            ->assertOk()
            ->assertSee('Ask a workspace owner or administrator to change these settings.')
            ->assertDontSee('Plan and billing');

        $this->patch(route('workspace.settings.update'), ['name' => 'Unauthorized change'])->assertForbidden();
        $this->assertDatabaseMissing('workspaces', ['id' => $workspace->id, 'name' => 'Unauthorized change']);
    }

    public function test_viewer_sees_team_members_without_member_management_controls(): void
    {
        $viewer = User::factory()->create();
        $owner = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($owner, ['role' => 'Owner']);
        $workspace->members()->attach($viewer, ['role' => 'Viewer']);
        $viewer->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($viewer)->get(route('workspace.team'))
            ->assertOk()
            ->assertSee('Members · 2')
            ->assertSee('read-only here')
            ->assertDontSee('Invite a teammate')
            ->assertDontSee(route('workspace.invite'), false)
            ->assertDontSee('name="role"', false);
    }

    public function test_member_role_changes_are_written_to_workspace_activity(): void
    {
        $admin = User::factory()->create();
        $member = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($admin, ['role' => 'Admin']);
        $workspace->members()->attach($member, ['role' => 'Viewer']);
        $admin->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($admin)->patch(route('workspace.members.role', $member), ['role' => 'Evaluator'])
            ->assertSessionHas('status', 'Workspace role updated.');

        $this->assertDatabaseHas('audit_logs', [
            'workspace_id' => $workspace->id,
            'user_id' => $admin->id,
            'action' => 'member.role_updated',
            'subject_id' => $member->id,
        ]);
        $this->assertSame('Evaluator', $workspace->members()->whereKey($member->id)->firstOrFail()->pivot->role);
    }

    public function test_user_can_switch_only_to_a_workspace_they_belong_to(): void
    {
        $user = User::factory()->create();
        $firstWorkspace = Workspace::factory()->create();
        $secondWorkspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $firstWorkspace->members()->attach($user, ['role' => 'Owner']);
        $secondWorkspace->members()->attach($user, ['role' => 'Viewer']);
        $user->update(['current_workspace_id' => $firstWorkspace->id]);

        $this->actingAs($user)->post(route('workspace.switch'), ['workspace_id' => $secondWorkspace->id])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'current_workspace_id' => $secondWorkspace->id]);

        $this->post(route('workspace.switch'), ['workspace_id' => $otherWorkspace->id])->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'current_workspace_id' => $secondWorkspace->id]);
    }
}
