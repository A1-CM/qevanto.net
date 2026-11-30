<?php

namespace App\Http\Controllers;

use App\Models\AgentProfile;
use App\Models\AgentVersion;
use App\Models\AuditLog;
use App\Models\EvaluationCase;
use App\Models\EvaluationResult;
use App\Models\EvaluationRun;
use App\Models\EvaluationSuite;
use App\Models\ExecutionRecord;
use App\Models\ExecutionTask;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowTask;
use App\Models\WorkflowVersion;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceRecordsController extends Controller
{
    public function agents(Request $request): View
    {
        $workspace = $this->workspace($request->user());

        return view('app.agents', ['workspace' => $workspace, 'agents' => AgentProfile::where('workspace_id', $workspace->id)->with('versions')->latest()->paginate(15)]);
    }

    public function storeAgent(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'AI Engineer']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'responsibility' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:4000'],
            'capabilities' => ['nullable', 'array', 'max:20'],
            'capabilities.*' => ['string', 'max:100'],
            'model_reference' => ['nullable', 'string', 'max:180'],
            'tool_reference' => ['nullable', 'string', 'max:180'],
            'configuration' => ['nullable', 'json', 'max:20000'],
            'change_summary' => ['nullable', 'string', 'max:180'],
        ]);

        DB::transaction(function () use ($data, $request, $workspace): void {
            $agent = AgentProfile::create([
                'workspace_id' => $workspace->id,
                'created_by' => $request->user()->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
                'category' => $data['category'],
                'responsibility' => $data['responsibility'] ?? null,
                'description' => $data['description'] ?? null,
                'capabilities' => $data['capabilities'] ?? [],
                'metadata' => ['model_reference' => $data['model_reference'] ?? null, 'tool_reference' => $data['tool_reference'] ?? null],
            ]);
            AgentVersion::create([
                'agent_profile_id' => $agent->id,
                'created_by' => $request->user()->id,
                'version_number' => 1,
                'configuration' => isset($data['configuration']) ? json_decode($data['configuration'], true, flags: JSON_THROW_ON_ERROR) : [],
                'change_summary' => $data['change_summary'] ?? 'Initial profile',
            ]);
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'agent.created', 'subject_type' => AgentProfile::class, 'subject_id' => $agent->id]);
        });

        return back()->with('status', 'Agent profile and initial version saved.');
    }

    public function workflows(Request $request): View
    {
        $workspace = $this->workspace($request->user());

        return view('app.workflows', [
            'workspace' => $workspace,
            'workflows' => WorkflowDefinition::where('workspace_id', $workspace->id)->with('versions')->latest()->paginate(15),
            'agents' => AgentProfile::where('workspace_id', $workspace->id)->orderBy('name')->get(),
        ]);
    }

    public function storeWorkflow(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'Workflow Manager']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:4000'],
            'tasks' => ['required', 'array', 'min:1', 'max:30'],
            'tasks.*.name' => ['required', 'string', 'max:120'],
            'tasks.*.description' => ['nullable', 'string', 'max:1200'],
            'tasks.*.agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'tasks.*.stage' => ['required', Rule::in(['input', 'process', 'review', 'output'])],
        ]);

        DB::transaction(function () use ($data, $request, $workspace): void {
            $workflow = WorkflowDefinition::create([
                'workspace_id' => $workspace->id,
                'created_by' => $request->user()->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
                'description' => $data['description'] ?? null,
            ]);
            $version = WorkflowVersion::create([
                'workflow_definition_id' => $workflow->id,
                'created_by' => $request->user()->id,
                'version_number' => 1,
                'change_summary' => 'Initial workflow definition',
            ]);

            foreach ($data['tasks'] as $position => $task) {
                WorkflowTask::create([
                    'workflow_version_id' => $version->id,
                    'agent_profile_id' => $task['agent_profile_id'] ?? null,
                    'name' => $task['name'],
                    'description' => $task['description'] ?? null,
                    'position' => $position,
                    'stage' => $task['stage'],
                ]);
            }
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'workflow.created', 'subject_type' => WorkflowDefinition::class, 'subject_id' => $workflow->id]);
        });

        return back()->with('status', 'Workflow and first version saved.');
    }

    public function executions(Request $request): View
    {
        $workspace = $this->workspace($request->user());

        return view('app.executions', [
            'workspace' => $workspace,
            'executions' => ExecutionRecord::where('workspace_id', $workspace->id)->withCount('tasks')->latest()->paginate(15),
            'workflows' => WorkflowDefinition::where('workspace_id', $workspace->id)->with('versions')->orderBy('name')->get(),
            'agents' => AgentProfile::where('workspace_id', $workspace->id)->orderBy('name')->get(),
        ]);
    }

    public function storeExecution(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'AI Engineer', 'Workflow Manager']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'source' => ['required', Rule::in(['manual', 'import'])],
            'status' => ['required', Rule::in(['completed', 'failed', 'partial', 'pending'])],
            'workflow_version_id' => ['nullable', 'integer', Rule::exists('workflow_versions', 'id')->whereIn('workflow_definition_id', WorkflowDefinition::where('workspace_id', $workspace->id)->select('id'))],
            'started_at' => ['nullable', 'date'],
            'ended_at' => ['nullable', 'date', 'after_or_equal:started_at'],
            'external_id' => ['nullable', 'string', 'max:180'],
            'tasks' => ['nullable', 'array', 'max:50'],
            'tasks.*.name' => ['required', 'string', 'max:120'],
            'tasks.*.agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'tasks.*.status' => ['required', Rule::in(['completed', 'failed', 'pending', 'skipped'])],
            'tasks.*.failure_summary' => ['nullable', 'string', 'max:2000'],
            'tasks.*.duration_ms' => ['nullable', 'integer', 'min:0', 'max:604800000'],
        ]);

        DB::transaction(function () use ($data, $request, $workspace): void {
            $record = ExecutionRecord::create([
                'workspace_id' => $workspace->id,
                'recorded_by' => $request->user()->id,
                'name' => $data['name'],
                'source' => $data['source'],
                'status' => $data['status'],
                'workflow_version_id' => $data['workflow_version_id'] ?? null,
                'started_at' => $data['started_at'] ?? null,
                'ended_at' => $data['ended_at'] ?? null,
                'external_id' => $data['external_id'] ?? null,
            ]);

            foreach ($data['tasks'] ?? [] as $task) {
                ExecutionTask::create([
                    'execution_record_id' => $record->id,
                    'agent_profile_id' => $task['agent_profile_id'] ?? null,
                    'name' => $task['name'],
                    'status' => $task['status'],
                    'failure_summary' => $task['failure_summary'] ?? null,
                    'duration_ms' => $task['duration_ms'] ?? null,
                ]);
            }
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'execution.recorded', 'subject_type' => ExecutionRecord::class, 'subject_id' => $record->id, 'details' => ['source' => $record->source, 'status' => $record->status]]);
        });

        return back()->with('status', 'Execution evidence recorded.');
    }

    public function evaluations(Request $request): View
    {
        $workspace = $this->workspace($request->user());

        $suites = EvaluationSuite::where('workspace_id', $workspace->id)->with('cases')->withCount('cases')->latest()->paginate(15);
        $results = EvaluationResult::whereHas('run', fn ($query) => $query->where('workspace_id', $workspace->id))
            ->with(['evaluationCase', 'agent', 'run'])
            ->latest()
            ->limit(8)
            ->get();
        $comparisons = EvaluationResult::query()
            ->selectRaw('agent_profiles.name as agent_name, AVG(evaluation_results.score) as average_score, COUNT(*) as result_count')
            ->join('evaluation_runs', 'evaluation_runs.id', '=', 'evaluation_results.evaluation_run_id')
            ->leftJoin('agent_profiles', 'agent_profiles.id', '=', 'evaluation_results.agent_profile_id')
            ->where('evaluation_runs.workspace_id', $workspace->id)
            ->whereNotNull('evaluation_results.score')
            ->groupBy('agent_profiles.id', 'agent_profiles.name')
            ->get();

        return view('app.evaluations', [
            'workspace' => $workspace,
            'suites' => $suites,
            'results' => $results,
            'comparisons' => $comparisons,
            'executions' => ExecutionRecord::where('workspace_id', $workspace->id)->latest()->limit(100)->get(),
            'agents' => AgentProfile::where('workspace_id', $workspace->id)->orderBy('name')->get(),
        ]);
    }

    public function storeEvaluation(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'Evaluator']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:2000'],
            'case_name' => ['required', 'string', 'max:120'],
            'objective' => ['required', 'string', 'max:3000'],
            'expected_output' => ['nullable', 'string', 'max:3000'],
            'criteria' => ['required', 'array', 'min:1', 'max:15'],
            'criteria.*' => ['required', 'string', 'max:180'],
        ]);

        DB::transaction(function () use ($data, $request, $workspace): void {
            $suite = EvaluationSuite::create([
                'workspace_id' => $workspace->id,
                'created_by' => $request->user()->id,
                'name' => $data['name'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
            ]);
            EvaluationCase::create([
                'evaluation_suite_id' => $suite->id,
                'name' => $data['case_name'],
                'objective' => $data['objective'],
                'expected_output' => $data['expected_output'] ?? null,
                'criteria' => $data['criteria'],
                'category' => $data['category'],
            ]);
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'evaluation_suite.created', 'subject_type' => EvaluationSuite::class, 'subject_id' => $suite->id]);
        });

        return back()->with('status', 'Evaluation suite and first case saved.');
    }

    public function storeEvaluationResult(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'Evaluator']);
        $data = $request->validate([
            'evaluation_case_id' => ['required', 'integer', Rule::exists('evaluation_cases', 'id')->whereIn('evaluation_suite_id', EvaluationSuite::where('workspace_id', $workspace->id)->select('id'))],
            'execution_record_id' => ['nullable', 'integer', Rule::exists('execution_records', 'id')->where('workspace_id', $workspace->id)],
            'agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'outcome' => ['required', Rule::in(['pass', 'fail', 'needs_review', 'unscored'])],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);
        $evaluationCase = EvaluationCase::whereKey($data['evaluation_case_id'])
            ->whereIn('evaluation_suite_id', EvaluationSuite::where('workspace_id', $workspace->id)->select('id'))
            ->firstOrFail();

        DB::transaction(function () use ($data, $request, $workspace, $evaluationCase): void {
            $run = EvaluationRun::create([
                'workspace_id' => $workspace->id,
                'evaluation_suite_id' => $evaluationCase->evaluation_suite_id,
                'execution_record_id' => $data['execution_record_id'] ?? null,
                'recorded_by' => $request->user()->id,
                'status' => 'recorded',
                'source' => 'manual',
                'evaluated_at' => now(),
            ]);
            EvaluationResult::create([
                'evaluation_run_id' => $run->id,
                'evaluation_case_id' => $evaluationCase->id,
                'agent_profile_id' => $data['agent_profile_id'] ?? null,
                'score' => $data['score'] ?? null,
                'outcome' => $data['outcome'],
                'notes' => $data['notes'] ?? null,
            ]);
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'evaluation.recorded', 'subject_type' => EvaluationRun::class, 'subject_id' => $run->id]);
        });

        return back()->with('status', 'Evaluation result recorded.');
    }

    private function workspace(User $user): Workspace
    {
        $workspace = $user->currentWorkspace;

        abort_unless($workspace && $user->workspaces()->whereKey($workspace->id)->exists(), 404);

        return $workspace;
    }

    /** @param array<int, string> $roles */
    private function authorizeRole(User $user, Workspace $workspace, array $roles): void
    {
        $role = $workspace->members()->whereKey($user->id)->first()?->pivot->role;

        abort_unless(in_array($role, $roles, true), 403);
    }
}
