<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\AgentVersion;
use App\Models\BlogPost;
use App\Models\EvaluationCase;
use App\Models\EvaluationResult;
use App\Models\EvaluationRun;
use App\Models\EvaluationSuite;
use App\Models\ExecutionRecord;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowVersion;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingAndEvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_pages_render(): void
    {
        foreach (['home', 'product', 'pricing', 'use-cases', 'blog.index', 'contact', 'privacy', 'terms', 'cookie-preferences'] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('favicon.svg')
                ->assertSee('class="chat-logo"', false);
        }
    }

    public function test_google_sign_in_is_only_shown_when_both_credentials_are_configured(): void
    {
        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);

        $this->get(route('login'))
            ->assertOk()
            ->assertDontSee(route('google.redirect'), false)
            ->assertSee(route('login.store'), false);
        $this->get(route('register'))
            ->assertOk()
            ->assertDontSee(route('google.redirect'), false)
            ->assertSee(route('register.store'), false);

        config()->set('services.google.client_id', 'configured-client-id');
        config()->set('services.google.client_secret', 'configured-client-secret');

        $this->get(route('login'))->assertSee(route('google.redirect'), false);
        $this->get(route('register'))->assertSee(route('google.redirect'), false);
    }

    public function test_privacy_and_terms_pages_describe_current_product_data_and_limits(): void
    {
        $this->get(route('privacy'))
            ->assertOk()
            ->assertSee('Google sign-in')
            ->assertSee('visitor IP address')
            ->assertSee('Groq')
            ->assertSee('180 days')
            ->assertSee('Optional analytics are not currently installed')
            ->assertSee('does not provide self-service account or workspace deletion');

        $this->get(route('terms'))
            ->assertOk()
            ->assertSee('Qevanto does not execute customer agents')
            ->assertSee('scores and outcomes are records entered by your team')
            ->assertSee('payment provider')
            ->assertSee('final contractual terms require confirmation');
    }

    public function test_deployment_health_check_rejects_a_php_runtime_other_than_84(): void
    {
        $expectedStatus = PHP_VERSION_ID >= 80400 && PHP_VERSION_ID < 80500 ? 200 : 503;

        $this->get(route('health.php84'))->assertStatus($expectedStatus);
    }

    public function test_cookie_preferences_explain_and_expose_both_available_choices(): void
    {
        $this->get(route('cookie-preferences'))
            ->assertOk()
            ->assertSee('Essential storage')
            ->assertSee('Optional analytics')
            ->assertSee('Save essential only')
            ->assertSee('Allow optional analytics')
            ->assertSee('Optional analytics are currently not installed.');
    }

    public function test_product_page_explains_the_workflow_and_nvidia_showcase_without_claiming_integrations(): void
    {
        $response = $this->get(route('product'));

        $response->assertOk()
            ->assertSee('Agent configuration')
            ->assertSee('Workflow definitions')
            ->assertSee('Execution evidence')
            ->assertSee('Evaluation and reporting')
            ->assertSee('Governance and ownership')
            ->assertSee('NVIDIA NeMo Agent Toolkit')
            ->assertSee('NVIDIA Nemotron')
            ->assertSee('NVIDIA NIM')
            ->assertSee('NVIDIA Triton Inference Server')
            ->assertSee('NVIDIA Dynamo')
            ->assertSee('No NVIDIA SDK integration, model deployment, live inference, or agent orchestration is included in the current product.')
            ->assertSee(route('register'), false)
            ->assertSee(route('pricing'), false)
            ->assertSee(route('contact'), false)
            ->assertDontSee('SAMPLE WORKSPACE PREVIEW');
    }

    public function test_homepage_primary_discovery_action_leads_to_the_product_page(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Explore Qevanto Weave')
            ->assertSee('href="'.route('product').'"', false)
            ->assertSee('AI engineers')
            ->assertSee('Platform and AgentOps teams')
            ->assertSee('href="'.route('use-cases').'"', false)
            ->assertDontSee('>Sign in</a>');
    }

    public function test_product_page_is_the_public_entry_for_workspace_creation_and_sign_in(): void
    {
        $response = $this->get(route('product'));

        $response->assertOk()
            ->assertSee('href="'.route('register').'"', false)
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Already have a workspace?');
    }

    public function test_public_product_assistant_offers_chat_questions_for_product_pricing_and_contact(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('aria-label="Quick questions"', false)
            ->assertSee('data-chat-suggestion="How does Qevanto Weave help teams understand agent workflows?"', false)
            ->assertSee('data-chat-suggestion="What plans and pricing does Qevanto offer?"', false)
            ->assertSee('data-chat-suggestion="How can I contact the Qevanto team?"', false);
    }

    public function test_pricing_page_shows_indicative_plan_rates_and_a_prefilled_team_request(): void
    {
        $this->get(route('pricing'))
            ->assertOk()
            ->assertSee('data-billing-period="monthly"', false)
            ->assertSee('data-billing-period="annual"', false)
            ->assertSee('$29')
            ->assertSee('$290')
            ->assertSee('href="'.route('contact', ['plan' => 'team']).'"', false)
            ->assertSee('Frequently asked questions')
            ->assertSee('paid checkout is not active');

        $this->get(route('contact', ['plan' => 'team']))
            ->assertOk()
            ->assertSee('support@qevanto.net')
            ->assertSee('38, Hospital Street')
            ->assertSee('555 West Fifth Street')
            ->assertSee('Pricing and plans')
            ->assertSee('I am interested in the Team plan at $29 per workspace per month or $290 per year.');

        $this->post(route('contact.store'), [
            'name' => 'Pricing Inquiry',
            'email' => 'pricing@example.test',
            'topic' => 'Pricing and plans',
            'message' => 'I am interested in the Team plan at $29 per workspace per month or $290 per year.',
        ])->assertSessionHas('status', 'Thanks for reaching out. Your message is in our queue.');

        $this->assertDatabaseHas('contact_submissions', [
            'email' => 'pricing@example.test',
            'topic' => 'Pricing and plans',
        ]);
    }

    public function test_public_blog_starts_with_five_published_2026_articles(): void
    {
        $response = $this->get(route('blog.index'));

        $response->assertOk()
            ->assertSee('What an AgentOps inventory should capture')
            ->assertSee('Version history as a team conversation')
            ->assertSee('Design workflows people can inspect')
            ->assertSee('A practical evaluation record: cases, criteria, evidence')
            ->assertSee('Read run records without overstating what you know');

        $this->assertSame(5, BlogPost::query()->where('status', 'published')->whereYear('published_at', 2026)->count());
    }

    public function test_contact_form_persists_a_valid_submission(): void
    {
        $response = $this->post(route('contact.store'), [
            'name' => 'Mina Example',
            'email' => 'mina@example.test',
            'company' => 'Example Studio',
            'topic' => 'Product overview',
            'message' => 'We want to understand how evaluation records work.',
        ]);

        $response->assertSessionHas('status', 'Thanks for reaching out. Your message is in our queue.');
        $this->assertDatabaseHas('contact_submissions', ['email' => 'mina@example.test', 'topic' => 'Product overview']);
    }

    public function test_evaluator_can_record_a_result_and_dashboard_comparison_uses_recorded_scores(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'created_by' => $user->id, 'name' => 'Response quality', 'category' => 'Quality']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Clear answer', 'objective' => 'Answer the user accurately', 'criteria' => ['Accuracy', 'Completeness']]);
        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Support reviewer']);
        $version = AgentVersion::create(['agent_profile_id' => $agent->id, 'version_number' => 1, 'configuration' => ['review' => 'strict']]);

        $response = $this->actingAs($user)->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'agent_profile_id' => $agent->id,
            'agent_version_id' => $version->id,
            'run_name' => 'Support regression batch',
            'criterion_outcomes' => ['pass', 'needs_review'],
            'outcome' => 'pass',
            'score' => 87.5,
            'notes' => 'Clear and accurate.',
        ]);

        $response->assertSessionHas('status', 'Evaluation result recorded.');
        $this->assertDatabaseHas('evaluation_runs', ['name' => 'Support regression batch']);
        $this->assertDatabaseHas('evaluation_results', ['evaluation_case_id' => $case->id, 'agent_profile_id' => $agent->id, 'agent_version_id' => $version->id, 'outcome' => 'pass', 'score' => 87.5]);
        $result = EvaluationResult::query()->where('evaluation_case_id', $case->id)->firstOrFail();
        $this->assertSame([
            ['criterion' => 'Accuracy', 'outcome' => 'pass'],
            ['criterion' => 'Completeness', 'outcome' => 'needs_review'],
        ], $result->criterion_results);

        $secondVersion = AgentVersion::create(['agent_profile_id' => $agent->id, 'version_number' => 2, 'configuration' => ['review' => 'stricter']]);
        $this->actingAs($user)->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'agent_profile_id' => $agent->id,
            'agent_version_id' => $secondVersion->id,
            'criterion_outcomes' => ['fail', 'pass'],
            'outcome' => 'needs_review',
        ])->assertSessionHas('status', 'Evaluation result recorded.');

        $this->get(route('workspace.evaluations'))->assertOk()
            ->assertSee('87.5 / 100')
            ->assertSee('Support reviewer · v1')
            ->assertSee('Support reviewer · v2')
            ->assertSee('Accuracy: Pass')
            ->assertSee('Completeness: Needs review')
            ->assertSee('1 pass · 0 fail')
            ->assertSee('0 pass · 1 fail');
    }

    public function test_criterion_reviews_do_not_calculate_an_overall_score(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'created_by' => $user->id, 'name' => 'Response quality', 'category' => 'Quality']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Grounded answer', 'objective' => 'Review the answer', 'criteria' => ['Accuracy', 'Citations']]);

        $this->actingAs($user)->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'criterion_outcomes' => ['pass', 'not_applicable'],
            'outcome' => 'unscored',
        ])->assertSessionHas('status', 'Evaluation result recorded.');

        $result = EvaluationResult::query()->where('evaluation_case_id', $case->id)->firstOrFail();
        $this->assertNull($result->score);
        $this->assertSame([
            ['criterion' => 'Accuracy', 'outcome' => 'pass'],
            ['criterion' => 'Citations', 'outcome' => 'not_applicable'],
        ], $result->criterion_results);
        $this->get(route('workspace.evaluations'))->assertOk()->assertSee('Accuracy: Pass')->assertSee('Citations: Not applicable')->assertSee('N/A');
    }

    public function test_evaluation_result_requires_one_outcome_for_each_case_criterion(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'name' => 'Response quality', 'category' => 'Quality']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Grounded answer', 'objective' => 'Review the answer', 'criteria' => ['Accuracy', 'Citations']]);

        $this->actingAs($user)->from(route('workspace.evaluations'))->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'criterion_outcomes' => ['pass'],
            'outcome' => 'pass',
        ])->assertSessionHasErrors('criterion_outcomes');

        $this->assertDatabaseCount('evaluation_runs', 0);
        $this->assertDatabaseCount('evaluation_results', 0);
    }

    public function test_evaluation_result_rejects_outcomes_for_unknown_criterion_indexes(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'name' => 'Response quality', 'category' => 'Quality']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Grounded answer', 'objective' => 'Review the answer', 'criteria' => ['Accuracy']]);

        $this->actingAs($user)->from(route('workspace.evaluations'))->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'criterion_outcomes' => ['0' => 'pass', '1' => 'fail'],
            'outcome' => 'pass',
        ])->assertSessionHasErrors('criterion_outcomes');

        $this->assertDatabaseCount('evaluation_runs', 0);
        $this->assertDatabaseCount('evaluation_results', 0);
    }

    public function test_evaluator_can_add_reusable_cases_without_changing_past_evaluation_evidence(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'name' => 'Answer quality', 'category' => 'Quality']);
        $existingCase = EvaluationCase::create([
            'evaluation_suite_id' => $suite->id,
            'name' => 'Accurate answer',
            'objective' => 'Check factual accuracy',
            'criteria' => ['Accuracy'],
        ]);
        $run = EvaluationRun::create(['workspace_id' => $workspace->id, 'evaluation_suite_id' => $suite->id, 'name' => 'Baseline review', 'source' => 'manual']);
        EvaluationResult::create(['evaluation_run_id' => $run->id, 'evaluation_case_id' => $existingCase->id, 'score' => 91, 'outcome' => 'pass']);

        $this->actingAs($user)->post(route('workspace.evaluation-cases.store'), [
            'evaluation_suite_id' => $suite->id,
            'name' => 'Complete answer',
            'objective' => 'Check the response covers the requested steps',
            'expected_output' => 'All requested steps are addressed',
            'criteria_text' => "Completeness\n\nClarity",
        ])->assertSessionHas('status', 'Evaluation case added to the suite.');

        $newCase = EvaluationCase::where('evaluation_suite_id', $suite->id)->where('name', 'Complete answer')->firstOrFail();
        $this->assertSame(['Completeness', 'Clarity'], $newCase->criteria);
        $this->assertSame(['Accuracy'], $existingCase->fresh()->criteria);
        $this->assertDatabaseHas('evaluation_results', ['evaluation_run_id' => $run->id, 'evaluation_case_id' => $existingCase->id, 'score' => 91]);
        $this->assertDatabaseHas('audit_logs', ['workspace_id' => $workspace->id, 'action' => 'evaluation_case.created', 'subject_id' => $newCase->id]);

        $this->get(route('workspace.evaluations'))
            ->assertOk()
            ->assertSee('Add a case to a suite')
            ->assertSee('Complete answer')
            ->assertSee('Completeness · Clarity');
    }

    public function test_evaluation_case_creation_is_workspace_scoped_and_hidden_from_viewers(): void
    {
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $viewer = User::factory()->create();
        $workspace->members()->attach($viewer, ['role' => 'Viewer']);
        $viewer->update(['current_workspace_id' => $workspace->id]);
        $privateSuite = EvaluationSuite::create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private suite', 'category' => 'Quality']);

        $this->actingAs($viewer)->get(route('workspace.evaluations'))
            ->assertOk()
            ->assertDontSee('Create a suite and first case')
            ->assertDontSee('Add a case to a suite')
            ->assertDontSee('Save evaluation result');

        $this->actingAs($viewer)->post(route('workspace.evaluation-cases.store'), [
            'evaluation_suite_id' => $privateSuite->id,
            'name' => 'Private case',
            'objective' => 'Must not be written',
            'criteria_text' => 'Accuracy',
        ])->assertForbidden();

        $evaluator = User::factory()->create();
        $workspace->members()->attach($evaluator, ['role' => 'Evaluator']);
        $evaluator->update(['current_workspace_id' => $workspace->id]);

        $this->actingAs($evaluator)->from(route('workspace.evaluations'))->post(route('workspace.evaluation-cases.store'), [
            'evaluation_suite_id' => $privateSuite->id,
            'name' => 'Private case',
            'objective' => 'Must not be written',
            'criteria_text' => 'Accuracy',
        ])->assertSessionHasErrors('evaluation_suite_id');

        $this->assertDatabaseMissing('evaluation_cases', ['name' => 'Private case']);
    }

    public function test_evaluator_cannot_record_another_workspaces_case(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $otherSuite = EvaluationSuite::create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private suite', 'category' => 'Quality']);
        $otherCase = EvaluationCase::create(['evaluation_suite_id' => $otherSuite->id, 'name' => 'Private case', 'objective' => 'Private objective', 'criteria' => []]);

        $response = $this->actingAs($user)->from(route('workspace.evaluations'))->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $otherCase->id,
            'outcome' => 'pass',
            'score' => 88,
        ]);

        $response->assertSessionHasErrors('evaluation_case_id');
        $this->assertDatabaseCount('evaluation_runs', 0);
    }

    public function test_evaluation_reports_compare_agent_versions_and_adjacent_periods(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'name' => 'Reliability', 'category' => 'Quality']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Reliable answer', 'objective' => 'Review consistency', 'criteria' => ['Consistency']]);
        $agent = AgentProfile::factory()->create(['workspace_id' => $workspace->id, 'name' => 'Reliability agent']);
        $firstVersion = AgentVersion::create(['agent_profile_id' => $agent->id, 'version_number' => 1, 'configuration' => ['revision' => 1]]);
        $secondVersion = AgentVersion::create(['agent_profile_id' => $agent->id, 'version_number' => 2, 'configuration' => ['revision' => 2]]);
        $workflow = WorkflowDefinition::create(['workspace_id' => $workspace->id, 'name' => 'Support triage', 'slug' => 'support-triage', 'status' => 'active']);
        $firstWorkflowVersion = WorkflowVersion::create(['workflow_definition_id' => $workflow->id, 'created_by' => $user->id, 'version_number' => 1, 'change_summary' => 'Initial']);
        $secondWorkflowVersion = WorkflowVersion::create(['workflow_definition_id' => $workflow->id, 'created_by' => $user->id, 'version_number' => 2, 'change_summary' => 'Updated handoff']);

        foreach ([[$firstVersion, $firstWorkflowVersion, 70, now()->subDays(40), 'Baseline run'], [$secondVersion, $secondWorkflowVersion, 90, now()->subDays(2), 'Current run']] as [$version, $workflowVersion, $score, $evaluatedAt, $runName]) {
            $execution = ExecutionRecord::factory()->create([
                'workspace_id' => $workspace->id,
                'workflow_version_id' => $workflowVersion->id,
                'name' => $runName.' execution',
            ]);
            $run = EvaluationRun::create([
                'workspace_id' => $workspace->id,
                'evaluation_suite_id' => $suite->id,
                'execution_record_id' => $execution->id,
                'name' => $runName,
                'evaluated_at' => $evaluatedAt,
                'source' => 'manual',
            ]);
            EvaluationResult::create(['evaluation_run_id' => $run->id, 'evaluation_case_id' => $case->id, 'agent_profile_id' => $agent->id, 'agent_version_id' => $version->id, 'score' => $score, 'outcome' => 'pass']);
        }

        $otherWorkspace = Workspace::factory()->create();
        $privateWorkflow = WorkflowDefinition::create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private workflow', 'slug' => 'private-workflow', 'status' => 'active']);
        $privateWorkflowVersion = WorkflowVersion::create(['workflow_definition_id' => $privateWorkflow->id, 'version_number' => 1]);
        $privateExecution = ExecutionRecord::factory()->create([
            'workspace_id' => $otherWorkspace->id,
            'workflow_version_id' => $privateWorkflowVersion->id,
            'name' => 'Private execution record',
        ]);
        $inconsistentWorkflowExecution = ExecutionRecord::factory()->create([
            'workspace_id' => $workspace->id,
            'workflow_version_id' => $privateWorkflowVersion->id,
            'name' => 'Inconsistent workflow execution',
        ]);
        $inconsistentWorkflowRun = EvaluationRun::create([
            'workspace_id' => $workspace->id,
            'evaluation_suite_id' => $suite->id,
            'execution_record_id' => $inconsistentWorkflowExecution->id,
            'name' => 'Inconsistent workflow run',
            'evaluated_at' => now(),
            'source' => 'imported',
        ]);
        EvaluationResult::create(['evaluation_run_id' => $inconsistentWorkflowRun->id, 'evaluation_case_id' => $case->id, 'score' => 66, 'outcome' => 'pass']);
        $privateAgent = AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private comparison agent']);
        $privateAgentVersion = AgentVersion::create(['agent_profile_id' => $privateAgent->id, 'version_number' => 1, 'configuration' => []]);
        EvaluationResult::create(['evaluation_run_id' => $inconsistentWorkflowRun->id, 'evaluation_case_id' => $case->id, 'agent_profile_id' => $privateAgent->id, 'agent_version_id' => $privateAgentVersion->id, 'score' => 67, 'outcome' => 'pass']);
        $privateSuite = EvaluationSuite::create(['workspace_id' => $otherWorkspace->id, 'name' => 'Private evaluation suite', 'category' => 'Quality']);
        $privateCase = EvaluationCase::create(['evaluation_suite_id' => $privateSuite->id, 'name' => 'Private evaluation case', 'objective' => 'Private criteria', 'criteria' => ['Private']]);
        EvaluationResult::create(['evaluation_run_id' => $inconsistentWorkflowRun->id, 'evaluation_case_id' => $privateCase->id, 'score' => 55, 'outcome' => 'pass']);
        $crossWorkspaceRun = EvaluationRun::create([
            'workspace_id' => $workspace->id,
            'evaluation_suite_id' => $suite->id,
            'execution_record_id' => $privateExecution->id,
            'name' => 'Legacy inconsistent linkage',
            'evaluated_at' => now(),
            'source' => 'imported',
        ]);
        EvaluationResult::create([
            'evaluation_run_id' => $crossWorkspaceRun->id,
            'evaluation_case_id' => $case->id,
            'score' => 55,
            'outcome' => 'needs_review',
        ]);

        $this->actingAs($user)->get(route('workspace.evaluations'))
            ->assertOk()
            ->assertSee('Reliability agent · v1')
            ->assertSee('Reliability agent · v2')
            ->assertSee('Workflow version comparison')
            ->assertSee('Support triage · v1')
            ->assertSee('Support triage · v2')
            ->assertSee('Baseline run')
            ->assertSee('Current run')
            ->assertSee('Execution: Current run execution')
            ->assertDontSee('Private workflow')
            ->assertDontSee('Private execution record')
            ->assertDontSee('Private comparison agent')
            ->assertDontSee('Private evaluation case')
            ->assertSee('Recent 30 days')
            ->assertSee('Previous 30 days')
            ->assertSee('90.0 / 100')
            ->assertSee('70.0 / 100');
    }

    public function test_evaluator_cannot_attach_an_agent_version_from_another_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = Workspace::factory()->create();
        $otherWorkspace = Workspace::factory()->create();
        $workspace->members()->attach($user, ['role' => 'Evaluator']);
        $user->update(['current_workspace_id' => $workspace->id]);
        $suite = EvaluationSuite::create(['workspace_id' => $workspace->id, 'name' => 'Quality', 'category' => 'Reliability']);
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Review case', 'objective' => 'Check response', 'criteria' => []]);
        $otherAgent = AgentProfile::factory()->create(['workspace_id' => $otherWorkspace->id]);
        $otherVersion = AgentVersion::create(['agent_profile_id' => $otherAgent->id, 'version_number' => 1, 'configuration' => []]);

        $this->actingAs($user)->from(route('workspace.evaluations'))->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'agent_version_id' => $otherVersion->id,
            'outcome' => 'pass',
        ])->assertSessionHasErrors('agent_version_id');

        $this->assertDatabaseCount('evaluation_runs', 0);
    }
}
