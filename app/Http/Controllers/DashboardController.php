<?php

namespace App\Http\Controllers;

use App\Models\AgentProfile;
use App\Models\AuditLog;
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

        return view('app.dashboard', [
            'workspace' => $workspace,
            'agentCount' => AgentProfile::where('workspace_id', $workspace->id)->count(),
            'workflowCount' => WorkflowDefinition::where('workspace_id', $workspace->id)->count(),
            'runCount' => ExecutionRecord::where('workspace_id', $workspace->id)->count(),
            'openIssues' => Issue::where('workspace_id', $workspace->id)->where('status', 'open')->count(),
            'recentRuns' => ExecutionRecord::where('workspace_id', $workspace->id)->latest()->limit(5)->get(),
            'recentActivity' => AuditLog::where('workspace_id', $workspace->id)->latest()->limit(5)->get(),
        ]);
    }
}
