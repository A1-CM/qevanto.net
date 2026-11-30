<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $workspace = $request->user()->currentWorkspace;

        abort_unless($workspace instanceof Workspace && $request->user()->workspaces()->whereKey($workspace->id)->exists(), 403);

        return view('app.activity', [
            'workspace' => $workspace,
            'activities' => AuditLog::where('workspace_id', $workspace->id)
                ->with(['user:id,name', 'subject'])
                ->latest()
                ->paginate(30),
        ]);
    }
}
