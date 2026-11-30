<?php

namespace Tests\Feature;

use App\Models\EvaluationCase;
use App\Models\EvaluationSuite;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketingAndEvaluationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_site_pages_render(): void
    {
        foreach (['home', 'product', 'pricing', 'use-cases', 'blog.index', 'contact', 'privacy', 'terms', 'cookie-preferences'] as $routeName) {
            $this->get(route($routeName))->assertOk();
        }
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
            ->assertSee('Explore the product')
            ->assertSee('href="'.route('product').'"', false);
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
        $case = EvaluationCase::create(['evaluation_suite_id' => $suite->id, 'name' => 'Clear answer', 'objective' => 'Answer the user accurately', 'criteria' => ['Accuracy']]);

        $response = $this->actingAs($user)->post(route('workspace.evaluation-results.store'), [
            'evaluation_case_id' => $case->id,
            'outcome' => 'pass',
            'score' => 87.5,
            'notes' => 'Clear and accurate.',
        ]);

        $response->assertSessionHas('status', 'Evaluation result recorded.');
        $this->assertDatabaseHas('evaluation_results', ['evaluation_case_id' => $case->id, 'outcome' => 'pass', 'score' => 87.5]);
        $this->get(route('workspace.evaluations'))->assertOk()->assertSee('87.5 / 100');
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
}
