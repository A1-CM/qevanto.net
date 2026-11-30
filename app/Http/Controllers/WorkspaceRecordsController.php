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
use App\Models\Issue;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowDependency;
use App\Models\WorkflowTask;
use App\Models\WorkflowVersion;
use App\Models\Workspace;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WorkspaceRecordsController extends Controller
{
    public function agents(Request $request): View
    {
        $workspace = $this->workspace($request->user());
        $data = $request->validate(['search' => ['nullable', 'string', 'max:120']]);
        $agents = AgentProfile::where('workspace_id', $workspace->id)
            ->with([
                'versions' => fn ($query) => $query->orderByDesc('version_number'),
                'workflowTasks' => fn ($query) => $query->whereHas('workflowVersion.workflowDefinition', fn ($workflowQuery) => $workflowQuery->where('workspace_id', $workspace->id)),
                'workflowTasks.workflowVersion.workflowDefinition',
            ])
            ->when(filled($data['search'] ?? null), function ($query) use ($data): void {
                $search = '%'.$data['search'].'%';
                $query->where(function ($agentQuery) use ($search): void {
                    $agentQuery->where('name', 'like', $search)
                        ->orWhere('category', 'like', $search)
                        ->orWhere('responsibility', 'like', $search)
                        ->orWhere('description', 'like', $search);
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('app.agents', ['workspace' => $workspace, 'agents' => $agents, 'search' => $data['search'] ?? '']);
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
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'agent.created', 'subject_type' => AgentProfile::class, 'subject_id' => $agent->id, 'details' => ['version' => 1, 'change_summary' => $data['change_summary'] ?? 'Initial profile']]);
        });

        return back()->with('status', 'Agent profile and initial version saved.');
    }

    public function updateAgent(Request $request, AgentProfile $agent): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        abort_unless($agent->workspace_id === $workspace->id, 404);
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
            'change_summary' => ['required', 'string', 'max:180'],
        ]);

        DB::transaction(function () use ($agent, $data, $request, $workspace): void {
            $agent->update([
                'name' => $data['name'],
                'category' => $data['category'],
                'responsibility' => $data['responsibility'] ?? null,
                'description' => $data['description'] ?? null,
                'capabilities' => $data['capabilities'] ?? [],
                'metadata' => ['model_reference' => $data['model_reference'] ?? null, 'tool_reference' => $data['tool_reference'] ?? null],
            ]);
            $versionNumber = (int) $agent->versions()->max('version_number') + 1;
            AgentVersion::create([
                'agent_profile_id' => $agent->id,
                'created_by' => $request->user()->id,
                'version_number' => $versionNumber,
                'configuration' => isset($data['configuration']) ? json_decode($data['configuration'], true, flags: JSON_THROW_ON_ERROR) : [],
                'change_summary' => $data['change_summary'],
            ]);
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'agent.version_created', 'subject_type' => AgentProfile::class, 'subject_id' => $agent->id, 'details' => ['version' => $versionNumber, 'change_summary' => $data['change_summary']]]);
        });

        return back()->with('status', 'Agent profile updated and a new version recorded.');
    }

    public function workflows(Request $request): View
    {
        $workspace = $this->workspace($request->user());
        $role = $workspace->members()->whereKey($request->user()->id)->firstOrFail()->pivot->role;

        return view('app.workflows', [
            'workspace' => $workspace,
            'canManageWorkflows' => in_array($role, ['Owner', 'Admin', 'AI Engineer', 'Workflow Manager'], true),
            'workflows' => WorkflowDefinition::where('workspace_id', $workspace->id)->with(['creator:id,name', 'versions' => fn ($query) => $query->with('tasks.dependencies')->orderByDesc('version_number')])->latest()->paginate(15),
            'agents' => AgentProfile::where('workspace_id', $workspace->id)->orderBy('name')->get(),
        ]);
    }

    public function storeWorkflow(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'AI Engineer', 'Workflow Manager']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:4000'],
            'status' => ['nullable', Rule::in(['draft', 'active', 'archived'])],
            'tasks' => ['required', 'array', 'min:1', 'max:30'],
            'tasks.*.name' => ['required', 'string', 'max:120'],
            'tasks.*.description' => ['nullable', 'string', 'max:1200'],
            'tasks.*.agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'tasks.*.stage' => ['required', Rule::in(['input', 'process', 'review', 'output'])],
            'tasks.*.depends_on' => ['nullable', 'array', 'max:10'],
            'tasks.*.depends_on.*' => ['integer', 'min:0'],
            'tasks.*.dependency_condition' => ['nullable', Rule::in(['completed', 'failed', 'any'])],
            'tasks.*.completion_condition' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['tasks'] as $position => $task) {
            foreach ($task['depends_on'] ?? [] as $dependencyPosition) {
                if ($dependencyPosition >= $position || ! isset($data['tasks'][$dependencyPosition])) {
                    throw ValidationException::withMessages(["tasks.{$position}.depends_on" => 'A task can only depend on an earlier task in this workflow.']);
                }
            }
        }

        DB::transaction(function () use ($data, $request, $workspace): void {
            $workflow = WorkflowDefinition::create([
                'workspace_id' => $workspace->id,
                'created_by' => $request->user()->id,
                'name' => $data['name'],
                'slug' => Str::slug($data['name']).'-'.Str::lower(Str::random(5)),
                'description' => $data['description'] ?? null,
                'status' => $data['status'] ?? 'draft',
            ]);
            $version = WorkflowVersion::create([
                'workflow_definition_id' => $workflow->id,
                'created_by' => $request->user()->id,
                'version_number' => 1,
                'change_summary' => 'Initial workflow definition',
            ]);

            $createdTasks = [];
            foreach ($data['tasks'] as $position => $task) {
                $createdTasks[$position] = WorkflowTask::create([
                    'workflow_version_id' => $version->id,
                    'agent_profile_id' => $task['agent_profile_id'] ?? null,
                    'name' => $task['name'],
                    'description' => $task['description'] ?? null,
                    'position' => $position,
                    'stage' => $task['stage'],
                    'conditions' => ['completion_condition' => $task['completion_condition'] ?? null],
                ]);
            }
            foreach ($data['tasks'] as $position => $task) {
                foreach ($task['depends_on'] ?? [] as $dependencyPosition) {
                    WorkflowDependency::create([
                        'workflow_version_id' => $version->id,
                        'task_id' => $createdTasks[$position]->id,
                        'depends_on_task_id' => $createdTasks[$dependencyPosition]->id,
                        'condition' => $task['dependency_condition'] ?? 'completed',
                    ]);
                }
            }
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'workflow.created', 'subject_type' => WorkflowDefinition::class, 'subject_id' => $workflow->id, 'details' => ['version' => 1, 'status' => $workflow->status]]);
        });

        return back()->with('status', 'Workflow and first version saved.');
    }

    public function updateWorkflow(Request $request, WorkflowDefinition $workflow): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        abort_unless($workflow->workspace_id === $workspace->id, 404);
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'AI Engineer', 'Workflow Manager']);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:4000'],
            'status' => ['nullable', Rule::in(['draft', 'active', 'archived'])],
            'change_summary' => ['required', 'string', 'max:180'],
            'tasks' => ['required', 'array', 'min:1', 'max:30'],
            'tasks.*.name' => ['required', 'string', 'max:120'],
            'tasks.*.description' => ['nullable', 'string', 'max:1200'],
            'tasks.*.agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'tasks.*.stage' => ['required', Rule::in(['input', 'process', 'review', 'output'])],
            'tasks.*.depends_on' => ['nullable', 'array', 'max:10'],
            'tasks.*.depends_on.*' => ['integer', 'min:0'],
            'tasks.*.dependency_condition' => ['nullable', Rule::in(['completed', 'failed', 'any'])],
            'tasks.*.completion_condition' => ['nullable', 'string', 'max:500'],
        ]);

        foreach ($data['tasks'] as $position => $task) {
            foreach ($task['depends_on'] ?? [] as $dependencyPosition) {
                if ($dependencyPosition >= $position || ! isset($data['tasks'][$dependencyPosition])) {
                    throw ValidationException::withMessages(["tasks.{$position}.depends_on" => 'A task can only depend on an earlier task in this workflow.']);
                }
            }
        }

        DB::transaction(function () use ($workflow, $data, $request, $workspace): void {
            $workflow->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'status' => $data['status'] ?? $workflow->status]);
            $versionNumber = (int) $workflow->versions()->max('version_number') + 1;
            $version = WorkflowVersion::create([
                'workflow_definition_id' => $workflow->id,
                'created_by' => $request->user()->id,
                'version_number' => $versionNumber,
                'change_summary' => $data['change_summary'],
            ]);
            $createdTasks = [];
            foreach ($data['tasks'] as $position => $task) {
                $createdTasks[$position] = WorkflowTask::create([
                    'workflow_version_id' => $version->id,
                    'agent_profile_id' => $task['agent_profile_id'] ?? null,
                    'name' => $task['name'],
                    'description' => $task['description'] ?? null,
                    'position' => $position,
                    'stage' => $task['stage'],
                    'conditions' => ['completion_condition' => $task['completion_condition'] ?? null],
                ]);
            }
            foreach ($data['tasks'] as $position => $task) {
                foreach ($task['depends_on'] ?? [] as $dependencyPosition) {
                    WorkflowDependency::create([
                        'workflow_version_id' => $version->id,
                        'task_id' => $createdTasks[$position]->id,
                        'depends_on_task_id' => $createdTasks[$dependencyPosition]->id,
                        'condition' => $task['dependency_condition'] ?? 'completed',
                    ]);
                }
            }
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'workflow.version_created', 'subject_type' => WorkflowDefinition::class, 'subject_id' => $workflow->id, 'details' => ['version' => $versionNumber, 'change_summary' => $data['change_summary'], 'status' => $workflow->status]]);
        });

        return back()->with('status', 'Workflow updated and a new version recorded.');
    }

    public function executions(Request $request): View
    {
        $workspace = $this->workspace($request->user());

        return view('app.executions', [
            'workspace' => $workspace,
            'executions' => ExecutionRecord::where('workspace_id', $workspace->id)->with(['tasks.agent'])->withCount('tasks')->latest()->paginate(15),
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
            'import_file' => ['required_if:source,import', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $manualTasks = $request->input('tasks', []);
        $tasks = $data['source'] === 'import'
            ? $this->parseExecutionCsv($request, $workspace)
            : (is_array($manualTasks)
                ? array_values(array_filter($manualTasks, static fn (mixed $task): bool => is_array($task) && trim((string) ($task['name'] ?? '')) !== ''))
                : $manualTasks);
        $request->merge(['tasks' => $tasks]);
        $data = [...$data, ...$request->validate([
            'tasks' => ['nullable', 'array', 'max:50'],
            'tasks.*.name' => ['required', 'string', 'max:120'],
            'tasks.*.agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'tasks.*.status' => ['required', Rule::in(['completed', 'failed', 'pending', 'skipped'])],
            'tasks.*.input_summary' => ['nullable', 'string', 'max:4000'],
            'tasks.*.output_summary' => ['nullable', 'string', 'max:4000'],
            'tasks.*.failure_summary' => ['nullable', 'string', 'max:2000'],
            'tasks.*.duration_ms' => ['nullable', 'integer', 'min:0', 'max:604800000'],
            'tasks.*.resource_usage' => ['nullable', 'json', 'max:2000'],
        ])];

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
                    'input_summary' => $task['input_summary'] ?? null,
                    'output_summary' => $task['output_summary'] ?? null,
                    'failure_summary' => $task['failure_summary'] ?? null,
                    'duration_ms' => $task['duration_ms'] ?? null,
                    'resource_usage' => isset($task['resource_usage']) ? json_decode($task['resource_usage'], true, flags: JSON_THROW_ON_ERROR) : null,
                ]);
            }
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'execution.recorded', 'subject_type' => ExecutionRecord::class, 'subject_id' => $record->id, 'details' => ['source' => $record->source, 'status' => $record->status, 'task_count' => count($data['tasks'] ?? [])]]);
        });

        return back()->with('status', 'Execution evidence recorded.');
    }

    public function evaluations(Request $request): View
    {
        $workspace = $this->workspace($request->user());
        $role = $workspace->members()->whereKey($request->user()->id)->firstOrFail()->pivot->role;

        $suites = EvaluationSuite::where('workspace_id', $workspace->id)->with('cases')->withCount('cases')->latest()->paginate(15);
        $evaluationCatalog = EvaluationSuite::where('workspace_id', $workspace->id)
            ->with('cases')
            ->orderBy('name')
            ->get();
        $workspaceEvaluationResults = EvaluationResult::query()
            ->whereHas('run', fn ($query) => $query->where('workspace_id', $workspace->id))
            ->whereHas('evaluationCase.suite', fn ($query) => $query->where('workspace_id', $workspace->id));
        $results = (clone $workspaceEvaluationResults)
            ->with([
                'evaluationCase' => fn ($query) => $query->whereHas('suite', fn ($suiteQuery) => $suiteQuery->where('workspace_id', $workspace->id)),
                'agent' => fn ($query) => $query->where('workspace_id', $workspace->id),
                'agentVersion' => fn ($query) => $query->whereIn('agent_profile_id', AgentProfile::where('workspace_id', $workspace->id)->select('id')),
                'run',
            ])
            ->latest()
            ->limit(8)
            ->get();
        $criterionComparisonRows = [];
        $criterionOutcomeNames = ['pass', 'fail', 'needs_review', 'not_applicable'];
        (clone $workspaceEvaluationResults)
            ->with([
                'evaluationCase' => fn ($query) => $query->whereHas('suite', fn ($suiteQuery) => $suiteQuery->where('workspace_id', $workspace->id)),
                'agent' => fn ($query) => $query->where('workspace_id', $workspace->id),
                'agentVersion' => fn ($query) => $query->whereIn('agent_profile_id', AgentProfile::where('workspace_id', $workspace->id)->select('id')),
            ])
            ->chunkById(500, function ($evaluationResults) use (&$criterionComparisonRows, $criterionOutcomeNames): void {
                foreach ($evaluationResults as $result) {
                    foreach ($result->criterion_results ?? [] as $criterionIndex => $criterionResult) {
                        $outcome = $criterionResult['outcome'] ?? null;

                        if (! in_array($outcome, $criterionOutcomeNames, true)) {
                            continue;
                        }

                        $agentId = $result->agent?->getKey() ?? 'none';
                        $agentVersionId = $result->agentVersion?->getKey() ?? 'none';
                        $comparisonKey = implode(':', [$result->evaluation_case_id, $criterionIndex, $agentId, $agentVersionId]);

                        if (! isset($criterionComparisonRows[$comparisonKey])) {
                            $criterionComparisonRows[$comparisonKey] = [
                                'case_name' => $result->evaluationCase->name,
                                'criterion' => $criterionResult['criterion'] ?? 'Criterion not recorded',
                                'agent_name' => $result->agent?->name ?? 'Agent not specified',
                                'version_number' => $result->agentVersion?->version_number,
                                'pass_count' => 0,
                                'fail_count' => 0,
                                'needs_review_count' => 0,
                                'not_applicable_count' => 0,
                                'result_count' => 0,
                            ];
                        }

                        $criterionComparisonRows[$comparisonKey][$outcome.'_count']++;
                        $criterionComparisonRows[$comparisonKey]['result_count']++;
                    }
                }
            });
        $criterionComparisons = collect(array_values($criterionComparisonRows))
            ->sortBy(fn (array $comparison): string => implode('|', [$comparison['case_name'], $comparison['criterion'], $comparison['agent_name'], (string) ($comparison['version_number'] ?? '')]))
            ->values();
        $comparisons = (clone $workspaceEvaluationResults)
            ->selectRaw('agent_profiles.name as agent_name, agent_versions.version_number as version_number, AVG(evaluation_results.score) as average_score, COUNT(*) as result_count')
            ->join('evaluation_runs', 'evaluation_runs.id', '=', 'evaluation_results.evaluation_run_id')
            ->leftJoin('agent_profiles', function (JoinClause $join): void {
                $join->on('agent_profiles.id', '=', 'evaluation_results.agent_profile_id')
                    ->on('agent_profiles.workspace_id', '=', 'evaluation_runs.workspace_id');
            })
            ->leftJoin('agent_versions', function (JoinClause $join): void {
                $join->on('agent_versions.id', '=', 'evaluation_results.agent_version_id')
                    ->on('agent_versions.agent_profile_id', '=', 'agent_profiles.id');
            })
            ->where('evaluation_runs.workspace_id', $workspace->id)
            ->whereNotNull('evaluation_results.score')
            ->groupBy('agent_profiles.id', 'agent_profiles.name', 'agent_versions.id', 'agent_versions.version_number')
            ->get();
        $workflowComparisons = (clone $workspaceEvaluationResults)
            ->selectRaw('workflow_definitions.name as workflow_name, workflow_versions.version_number as version_number, AVG(evaluation_results.score) as average_score, COUNT(*) as result_count')
            ->join('evaluation_runs', 'evaluation_runs.id', '=', 'evaluation_results.evaluation_run_id')
            ->join('execution_records', function (JoinClause $join): void {
                $join->on('execution_records.id', '=', 'evaluation_runs.execution_record_id')
                    ->on('execution_records.workspace_id', '=', 'evaluation_runs.workspace_id');
            })
            ->join('workflow_versions', 'workflow_versions.id', '=', 'execution_records.workflow_version_id')
            ->join('workflow_definitions', function (JoinClause $join): void {
                $join->on('workflow_definitions.id', '=', 'workflow_versions.workflow_definition_id')
                    ->on('workflow_definitions.workspace_id', '=', 'evaluation_runs.workspace_id');
            })
            ->where('evaluation_runs.workspace_id', $workspace->id)
            ->whereNotNull('evaluation_results.score')
            ->groupBy('workflow_definitions.id', 'workflow_definitions.name', 'workflow_versions.id', 'workflow_versions.version_number')
            ->orderBy('workflow_definitions.name')
            ->orderBy('workflow_versions.version_number')
            ->get();
        $runComparisons = (clone $workspaceEvaluationResults)
            ->selectRaw('evaluation_runs.id as evaluation_run_id, evaluation_runs.name as run_name, evaluation_runs.source as run_source, evaluation_runs.evaluated_at, execution_records.name as execution_name, workflow_definitions.name as workflow_name, workflow_versions.version_number as workflow_version_number, AVG(evaluation_results.score) as average_score, COUNT(evaluation_results.id) as result_count, COUNT(evaluation_results.score) as scored_result_count')
            ->join('evaluation_runs', 'evaluation_runs.id', '=', 'evaluation_results.evaluation_run_id')
            ->leftJoin('execution_records', function (JoinClause $join): void {
                $join->on('execution_records.id', '=', 'evaluation_runs.execution_record_id')
                    ->on('execution_records.workspace_id', '=', 'evaluation_runs.workspace_id');
            })
            ->leftJoin('workflow_versions', 'workflow_versions.id', '=', 'execution_records.workflow_version_id')
            ->leftJoin('workflow_definitions', function (JoinClause $join): void {
                $join->on('workflow_definitions.id', '=', 'workflow_versions.workflow_definition_id')
                    ->on('workflow_definitions.workspace_id', '=', 'evaluation_runs.workspace_id');
            })
            ->where('evaluation_runs.workspace_id', $workspace->id)
            ->groupBy('evaluation_runs.id', 'evaluation_runs.name', 'evaluation_runs.source', 'evaluation_runs.evaluated_at', 'execution_records.name', 'workflow_definitions.name', 'workflow_versions.version_number')
            ->orderByDesc('evaluation_runs.evaluated_at')
            ->limit(10)
            ->get();
        $scoredResults = (clone $workspaceEvaluationResults)->whereNotNull('score');
        $currentPeriodStart = now()->subDays(30)->startOfDay();
        $currentPeriodEnd = now()->endOfDay();
        $previousPeriodEnd = $currentPeriodStart->copy()->subSecond();
        $previousPeriodStart = $currentPeriodStart->copy()->subDays(30);
        $currentPeriodSummary = (clone $scoredResults)
            ->whereHas('run', fn ($query) => $query->whereBetween('evaluated_at', [$currentPeriodStart, $currentPeriodEnd]))
            ->selectRaw('AVG(score) as average_score, COUNT(*) as result_count')
            ->first();
        $previousPeriodSummary = (clone $scoredResults)
            ->whereHas('run', fn ($query) => $query->whereBetween('evaluated_at', [$previousPeriodStart, $previousPeriodEnd]))
            ->selectRaw('AVG(score) as average_score, COUNT(*) as result_count')
            ->first();

        return view('app.evaluations', [
            'workspace' => $workspace,
            'canManageEvaluations' => in_array($role, ['Owner', 'Admin', 'Evaluator'], true),
            'suites' => $suites,
            'evaluationCatalog' => $evaluationCatalog,
            'results' => $results,
            'criterionComparisons' => $criterionComparisons,
            'comparisons' => $comparisons,
            'workflowComparisons' => $workflowComparisons,
            'runComparisons' => $runComparisons,
            'currentPeriodSummary' => $currentPeriodSummary,
            'previousPeriodSummary' => $previousPeriodSummary,
            'currentPeriodStart' => $currentPeriodStart,
            'previousPeriodStart' => $previousPeriodStart,
            'executions' => ExecutionRecord::where('workspace_id', $workspace->id)->latest()->limit(100)->get(),
            'agents' => AgentProfile::where('workspace_id', $workspace->id)->with(['versions' => fn ($query) => $query->orderByDesc('version_number')])->orderBy('name')->get(),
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
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'evaluation_suite.created', 'subject_type' => EvaluationSuite::class, 'subject_id' => $suite->id, 'details' => ['case_name' => $data['case_name'], 'category' => $suite->category]]);
        });

        return back()->with('status', 'Evaluation suite and first case saved.');
    }

    public function storeEvaluationCase(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'Evaluator']);
        $data = $request->validate([
            'evaluation_suite_id' => ['required', 'integer', Rule::exists('evaluation_suites', 'id')->where('workspace_id', $workspace->id)],
            'name' => ['required', 'string', 'max:120'],
            'objective' => ['required', 'string', 'max:3000'],
            'expected_output' => ['nullable', 'string', 'max:3000'],
            'criteria_text' => ['required', 'string', 'max:2700'],
        ]);
        $criteria = array_values(array_filter(array_map(
            'trim',
            preg_split('/\R/u', $data['criteria_text']) ?: [],
        ), static fn (string $criterion): bool => $criterion !== ''));
        Validator::make(['criteria' => $criteria], [
            'criteria' => ['required', 'array', 'min:1', 'max:15'],
            'criteria.*' => ['required', 'string', 'max:180'],
        ])->validate();
        $suite = EvaluationSuite::whereKey($data['evaluation_suite_id'])
            ->where('workspace_id', $workspace->id)
            ->firstOrFail();
        DB::transaction(function () use ($data, $criteria, $suite, $request, $workspace): void {
            $case = EvaluationCase::create([
                'evaluation_suite_id' => $suite->id,
                'name' => $data['name'],
                'objective' => $data['objective'],
                'expected_output' => $data['expected_output'] ?? null,
                'criteria' => $criteria,
                'category' => $suite->category,
            ]);
            AuditLog::create([
                'workspace_id' => $workspace->id,
                'user_id' => $request->user()->id,
                'action' => 'evaluation_case.created',
                'subject_type' => EvaluationCase::class,
                'subject_id' => $case->id,
                'details' => ['suite' => $suite->name, 'criterion_count' => count($criteria)],
            ]);
        });

        return back()->with('status', 'Evaluation case added to the suite.');
    }

    public function storeEvaluationResult(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'Evaluator']);
        $data = $request->validate([
            'evaluation_case_id' => ['required', 'integer', Rule::exists('evaluation_cases', 'id')->whereIn('evaluation_suite_id', EvaluationSuite::where('workspace_id', $workspace->id)->select('id'))],
            'execution_record_id' => ['nullable', 'integer', Rule::exists('execution_records', 'id')->where('workspace_id', $workspace->id)],
            'agent_profile_id' => ['nullable', 'integer', Rule::exists('agent_profiles', 'id')->where('workspace_id', $workspace->id)],
            'agent_version_id' => ['nullable', 'integer', Rule::exists('agent_versions', 'id')->whereIn('agent_profile_id', AgentProfile::where('workspace_id', $workspace->id)->select('id'))],
            'run_name' => ['nullable', 'string', 'max:120'],
            'score' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'outcome' => ['required', Rule::in(['pass', 'fail', 'needs_review', 'unscored'])],
            'notes' => ['nullable', 'string', 'max:4000'],
            'criterion_outcomes' => ['sometimes', 'array', 'max:15'],
            'criterion_outcomes.*' => ['required', Rule::in(['pass', 'fail', 'needs_review', 'not_applicable'])],
        ]);
        $evaluationCase = EvaluationCase::whereKey($data['evaluation_case_id'])
            ->whereIn('evaluation_suite_id', EvaluationSuite::where('workspace_id', $workspace->id)->select('id'))
            ->firstOrFail();
        $criteria = $evaluationCase->criteria ?? [];
        $criterionOutcomes = $data['criterion_outcomes'] ?? [];

        if (array_keys($criterionOutcomes) !== array_keys($criteria)) {
            throw ValidationException::withMessages(['criterion_outcomes' => 'Record an outcome for every criterion in the selected case.']);
        }

        $criterionResults = [];

        foreach ($criteria as $index => $criterion) {
            $criterionResults[] = ['criterion' => $criterion, 'outcome' => $criterionOutcomes[$index]];
        }

        $agentVersion = isset($data['agent_version_id']) ? AgentVersion::findOrFail($data['agent_version_id']) : null;

        if ($agentVersion && isset($data['agent_profile_id']) && $agentVersion->agent_profile_id !== (int) $data['agent_profile_id']) {
            throw ValidationException::withMessages(['agent_version_id' => 'Choose a version belonging to the selected agent.']);
        }

        $agentProfileId = $agentVersion?->agent_profile_id ?? ($data['agent_profile_id'] ?? null);

        DB::transaction(function () use ($data, $request, $workspace, $evaluationCase, $agentProfileId, $criterionResults): void {
            $run = EvaluationRun::create([
                'workspace_id' => $workspace->id,
                'evaluation_suite_id' => $evaluationCase->evaluation_suite_id,
                'execution_record_id' => $data['execution_record_id'] ?? null,
                'recorded_by' => $request->user()->id,
                'name' => $data['run_name'] ?? $evaluationCase->name,
                'status' => 'recorded',
                'source' => 'manual',
                'evaluated_at' => now(),
            ]);
            EvaluationResult::create([
                'evaluation_run_id' => $run->id,
                'evaluation_case_id' => $evaluationCase->id,
                'agent_profile_id' => $agentProfileId,
                'agent_version_id' => $data['agent_version_id'] ?? null,
                'score' => $data['score'] ?? null,
                'outcome' => $data['outcome'],
                'notes' => $data['notes'] ?? null,
                'criterion_results' => $criterionResults,
            ]);
            AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'evaluation.recorded', 'subject_type' => EvaluationRun::class, 'subject_id' => $run->id, 'details' => ['outcome' => $data['outcome'], 'score' => $data['score'] ?? null, 'evaluation_case' => $evaluationCase->name, 'criterion_count' => count($criterionResults)]]);
        });

        return back()->with('status', 'Evaluation result recorded.');
    }

    public function issues(Request $request): View
    {
        $workspace = $this->workspace($request->user());

        return view('app.issues', [
            'workspace' => $workspace,
            'issues' => Issue::where('workspace_id', $workspace->id)->with(['executionTask.executionRecord', 'evaluationResult.evaluationCase', 'assignee'])->latest()->paginate(20),
            'tasks' => ExecutionTask::whereHas('executionRecord', fn ($query) => $query->where('workspace_id', $workspace->id))->with('executionRecord')->latest()->limit(100)->get(),
            'results' => EvaluationResult::whereHas('run', fn ($query) => $query->where('workspace_id', $workspace->id))->with('evaluationCase')->latest()->limit(100)->get(),
            'members' => $workspace->members()->orderBy('name')->get(),
        ]);
    }

    public function storeIssue(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'AI Engineer', 'Workflow Manager', 'Evaluator']);
        $data = $request->validate([
            'execution_task_id' => ['nullable', 'integer', Rule::exists('execution_tasks', 'id')->whereIn('execution_record_id', ExecutionRecord::where('workspace_id', $workspace->id)->select('id'))],
            'evaluation_result_id' => ['nullable', 'integer', Rule::exists('evaluation_results', 'id')->whereIn('evaluation_run_id', EvaluationRun::where('workspace_id', $workspace->id)->select('id'))],
            'assigned_to' => ['nullable', 'integer', Rule::exists('workspace_members', 'user_id')->where('workspace_id', $workspace->id)],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:3000'],
            'severity' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
        ]);

        if (! ($data['execution_task_id'] ?? null) && ! ($data['evaluation_result_id'] ?? null)) {
            throw ValidationException::withMessages(['execution_task_id' => 'Link this issue to an execution task or evaluation result.']);
        }

        $issue = Issue::create([
            'workspace_id' => $workspace->id,
            'execution_task_id' => $data['execution_task_id'] ?? null,
            'evaluation_result_id' => $data['evaluation_result_id'] ?? null,
            'assigned_to' => $data['assigned_to'] ?? null,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'severity' => $data['severity'],
            'status' => 'open',
        ]);
        AuditLog::create(['workspace_id' => $workspace->id, 'user_id' => $request->user()->id, 'action' => 'issue.created', 'subject_type' => Issue::class, 'subject_id' => $issue->id, 'details' => ['severity' => $issue->severity, 'status' => $issue->status]]);

        return back()->with('status', 'Issue and follow-up record created.');
    }

    public function updateIssue(Request $request, Issue $issue): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        abort_unless($issue->workspace_id === $workspace->id, 404);
        $this->authorizeRole($request->user(), $workspace, ['Owner', 'Admin', 'Workflow Manager']);
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved'])],
            'follow_up' => ['nullable', 'string', 'max:3000'],
            'assigned_to' => ['nullable', 'integer', Rule::exists('workspace_members', 'user_id')->where('workspace_id', $workspace->id)],
        ]);
        $previousStatus = $issue->status;
        $previousAssigneeId = $issue->assigned_to;
        $issue->update($data);
        AuditLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'issue.updated',
            'subject_type' => Issue::class,
            'subject_id' => $issue->id,
            'details' => [
                'status_before' => $previousStatus,
                'status_after' => $issue->status,
                'assignee_changed' => $previousAssigneeId !== $issue->assigned_to,
                'follow_up_changed' => array_key_exists('follow_up', $data),
            ],
        ]);

        return back()->with('status', 'Issue follow-up updated.');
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

    /** @return array<int, array{name: string, status: string, agent_profile_id: int|null, failure_summary: string|null, duration_ms: int|null}> */
    private function parseExecutionCsv(Request $request, Workspace $workspace): array
    {
        $file = $request->file('import_file');
        $handle = $file ? fopen($file->getRealPath(), 'r') : false;

        if ($handle === false) {
            throw ValidationException::withMessages(['import_file' => 'Choose a readable CSV file.']);
        }

        try {
            $headers = fgetcsv($handle);
            if (! is_array($headers)) {
                throw ValidationException::withMessages(['import_file' => 'The CSV file must include a header row.']);
            }
            $headers[0] = ltrim((string) $headers[0], "\xEF\xBB\xBF");
            $headers = array_map(static fn ($header): string => Str::snake(trim((string) $header)), $headers);

            if (! in_array('task_name', $headers, true) || ! in_array('status', $headers, true)) {
                throw ValidationException::withMessages(['import_file' => 'CSV headers must include task_name and status.']);
            }

            $rows = [];
            while (($values = fgetcsv($handle)) !== false) {
                if (count($rows) >= 1000) {
                    throw ValidationException::withMessages(['import_file' => 'CSV imports are limited to 1,000 task rows.']);
                }
                $row = array_combine($headers, array_pad(array_slice($values, 0, count($headers)), count($headers), ''));
                $taskName = trim((string) ($row['task_name'] ?? ''));
                $status = trim((string) ($row['status'] ?? ''));

                if ($taskName === '' || ! in_array($status, ['completed', 'failed', 'pending', 'skipped'], true)) {
                    throw ValidationException::withMessages(['import_file' => 'Each CSV row needs a task_name and a valid status.']);
                }

                $agentId = null;
                $agentName = trim((string) ($row['agent_name'] ?? ''));
                if ($agentName !== '') {
                    $agent = AgentProfile::where('workspace_id', $workspace->id)->where('name', $agentName)->first();
                    if (! $agent) {
                        throw ValidationException::withMessages(['import_file' => 'CSV agent names must match a profile in this workspace.']);
                    }
                    $agentId = $agent->id;
                }

                $duration = trim((string) ($row['duration_ms'] ?? ''));
                if ($duration !== '' && (! ctype_digit($duration) || (int) $duration > 604800000)) {
                    throw ValidationException::withMessages(['import_file' => 'CSV duration_ms values must be non-negative integers under seven days.']);
                }

                $rows[] = [
                    'name' => $taskName,
                    'status' => $status,
                    'agent_profile_id' => $agentId,
                    'input_summary' => trim((string) ($row['input_summary'] ?? '')) ?: null,
                    'output_summary' => trim((string) ($row['output_summary'] ?? '')) ?: null,
                    'failure_summary' => trim((string) ($row['failure_summary'] ?? '')) ?: null,
                    'duration_ms' => $duration === '' ? null : (int) $duration,
                    'resource_usage' => trim((string) ($row['resource_usage'] ?? '')) ?: null,
                ];
            }

            if ($rows === []) {
                throw ValidationException::withMessages(['import_file' => 'Add at least one task row to the CSV file.']);
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
