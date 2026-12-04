<?php

namespace App\Http\Controllers;

use App\Models\AgentProfile;
use App\Models\AgentVersion;
use App\Models\AuditLog;
use App\Models\EvaluationCase;
use App\Models\EvaluationResult;
use App\Models\ExecutionRecord;
use App\Models\Issue;
use App\Models\WorkflowDefinition;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $workspace = $request->user()->currentWorkspace;

        abort_unless($workspace && $request->user()->workspaces()->whereKey($workspace->id)->exists(), 403);

        $evaluationResults = EvaluationResult::query()
            ->whereHas('run', fn ($query) => $query->where('workspace_id', $workspace->id))
            ->whereHas('evaluationCase.suite', fn ($query) => $query->where('workspace_id', $workspace->id));
        $evaluationSummary = (clone $evaluationResults)
            ->whereNotNull('score')
            ->selectRaw('AVG(score) as average_score, COUNT(*) as scored_result_count')
            ->first();
        $agentCount = AgentProfile::where('workspace_id', $workspace->id)->count();
        $workflowCount = WorkflowDefinition::where('workspace_id', $workspace->id)->count();
        $activeWorkflowCount = WorkflowDefinition::where('workspace_id', $workspace->id)->where('status', 'active')->count();
        $workflowStatusCounts = WorkflowDefinition::where('workspace_id', $workspace->id)
            ->selectRaw('status, COUNT(*) as status_count')
            ->groupBy('status')
            ->orderBy('status')
            ->get();
        $runCount = ExecutionRecord::where('workspace_id', $workspace->id)->count();
        $recentExecutionCount = ExecutionRecord::where('workspace_id', $workspace->id)
            ->where('created_at', '>=', now()->subDays(30))
            ->count();
        $executionStatusCounts = ExecutionRecord::where('workspace_id', $workspace->id)
            ->selectRaw('status, COUNT(*) as status_count')
            ->groupBy('status')
            ->orderBy('status')
            ->get();
        $dailyExecutionCounts = ExecutionRecord::where('workspace_id', $workspace->id)
            ->where('created_at', '>=', today()->subDays(13))
            ->selectRaw('DATE(created_at) as execution_date, COUNT(*) as record_count')
            ->groupBy('execution_date')
            ->orderBy('execution_date')
            ->get()
            ->keyBy('execution_date');
        $executionTrend = collect(range(13, 0))->map(function (int $daysAgo) use ($dailyExecutionCounts): array {
            $date = today()->subDays($daysAgo);
            $count = (int) ($dailyExecutionCounts->get($date->toDateString())?->record_count ?? 0);

            return [
                'label' => $date->format('D'),
                'date' => $date->format('M j'),
                'count' => $count,
                'height' => $count > 0 ? max(8, $count) : 0,
            ];
        });
        $executionTrendMaximum = max(1, (int) $executionTrend->max('count'));
        $evaluationCaseCount = EvaluationCase::whereHas('suite', fn ($query) => $query->where('workspace_id', $workspace->id))->count();
        $evaluationResultCount = (clone $evaluationResults)->count();
        $setupSteps = [
            ['number' => '01', 'title' => 'Add an agent profile', 'description' => 'Capture role, capabilities, and references', 'href' => route('workspace.agents'), 'complete' => $agentCount > 0],
            ['number' => '02', 'title' => 'Map a workflow', 'description' => 'Describe tasks, handoffs, and dependencies', 'href' => route('workspace.workflows'), 'complete' => $workflowCount > 0],
            ['number' => '03', 'title' => 'Record an execution', 'description' => 'Import evidence or add a manual record', 'href' => route('workspace.executions'), 'complete' => $runCount > 0],
            ['number' => '04', 'title' => 'Create an evaluation case', 'description' => 'Define an objective and assessment criteria', 'href' => route('workspace.evaluations'), 'complete' => $evaluationCaseCount > 0],
            ['number' => '05', 'title' => 'Record an evaluation result', 'description' => 'Review an outcome and preserve its evidence', 'href' => route('workspace.evaluations'), 'complete' => $evaluationResultCount > 0],
        ];
        $nextStepFound = false;
        $completedSetupSteps = 0;

        foreach ($setupSteps as &$setupStep) {
            $setupStep['next'] = ! $setupStep['complete'] && ! $nextStepFound;
            $nextStepFound = $nextStepFound || $setupStep['next'];
            $completedSetupSteps += (int) $setupStep['complete'];
        }

        unset($setupStep);

        return view('app.dashboard', [
            'workspace' => $workspace,
            'agentCount' => $agentCount,
            'recentAgentVersions' => AgentVersion::whereHas('agent', fn ($query) => $query->where('workspace_id', $workspace->id))
                ->with(['agent:id,name,workspace_id'])
                ->latest()
                ->limit(5)
                ->get(),
            'workflowCount' => $workflowCount,
            'activeWorkflowCount' => $activeWorkflowCount,
            'workflowStatusCounts' => $workflowStatusCounts,
            'runCount' => $runCount,
            'recentExecutionCount' => $recentExecutionCount,
            'executionStatusCounts' => $executionStatusCounts,
            'executionTrend' => $executionTrend,
            'executionTrendMaximum' => $executionTrendMaximum,
            'setupSteps' => $setupSteps,
            'completedSetupSteps' => $completedSetupSteps,
            'setupComplete' => ! $nextStepFound,
            'openIssues' => Issue::where('workspace_id', $workspace->id)->whereIn('status', ['open', 'in_progress'])->count(),
            'recentRuns' => ExecutionRecord::where('workspace_id', $workspace->id)->latest()->limit(5)->get(),
            'recentEvaluations' => (clone $evaluationResults)->with([
                'evaluationCase' => fn ($query) => $query->whereHas('suite', fn ($suiteQuery) => $suiteQuery->where('workspace_id', $workspace->id)),
                'agent' => fn ($query) => $query->where('workspace_id', $workspace->id),
            ])->latest()->limit(5)->get(),
            'averageEvaluationScore' => $evaluationSummary?->average_score,
            'scoredEvaluationCount' => (int) ($evaluationSummary?->scored_result_count ?? 0),
            'recentIssues' => Issue::with('assignee')->where('workspace_id', $workspace->id)->whereIn('status', ['open', 'in_progress'])->latest()->limit(5)->get(),
            'recentActivity' => AuditLog::where('workspace_id', $workspace->id)->with('user:id,name')->latest()->limit(5)->get(),
        ]);
    }
}
