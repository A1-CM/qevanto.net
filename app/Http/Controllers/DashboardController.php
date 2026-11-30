<?php

namespace App\Http\Controllers;

use App\Models\AgentProfile;
use App\Models\AuditLog;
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
            ->whereHas('run', fn ($query) => $query->where('workspace_id', $workspace->id));
        $evaluationSummary = (clone $evaluationResults)
            ->whereNotNull('score')
            ->selectRaw('AVG(score) as average_score, COUNT(*) as scored_result_count')
            ->first();

        return view('app.dashboard', [
            'workspace' => $workspace,
            'agentCount' => AgentProfile::where('workspace_id', $workspace->id)->count(),
            'workflowCount' => WorkflowDefinition::where('workspace_id', $workspace->id)->count(),
            'runCount' => ExecutionRecord::where('workspace_id', $workspace->id)->count(),
            'openIssues' => Issue::where('workspace_id', $workspace->id)->whereIn('status', ['open', 'in_progress'])->count(),
            'recentRuns' => ExecutionRecord::where('workspace_id', $workspace->id)->latest()->limit(5)->get(),
            'recentEvaluations' => (clone $evaluationResults)->with(['evaluationCase', 'agent'])->latest()->limit(5)->get(),
            'averageEvaluationScore' => $evaluationSummary?->average_score,
            'scoredEvaluationCount' => (int) ($evaluationSummary?->scored_result_count ?? 0),
            'recentIssues' => Issue::with('assignee')->where('workspace_id', $workspace->id)->whereIn('status', ['open', 'in_progress'])->latest()->limit(5)->get(),
            'recentActivity' => AuditLog::where('workspace_id', $workspace->id)->with('user:id,name')->latest()->limit(5)->get(),
        ]);
    }
}
