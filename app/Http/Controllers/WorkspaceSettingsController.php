<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkspaceSettingsController extends Controller
{
    public function index(Request $request): View
    {
        $workspace = $this->workspace($request->user());
        $role = $workspace->members()->whereKey($request->user()->id)->firstOrFail()->pivot->role;

        return view('app.settings', [
            'workspace' => $workspace,
            'role' => $role,
            'memberCount' => $workspace->members()->count(),
            'subscription' => $role === 'Owner' ? Subscription::where('workspace_id', $workspace->id)->first() : null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeWorkspaceSettings($request->user(), $workspace);
        $data = $request->validate(['name' => ['required', 'string', 'max:120']]);
        $previousName = $workspace->name;

        $workspace->update(['name' => $data['name']]);
        AuditLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'workspace.settings_updated',
            'subject_type' => Workspace::class,
            'subject_id' => $workspace->id,
            'details' => ['name_before' => $previousName, 'name_after' => $workspace->name],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Workspace settings updated.');
    }

    private function workspace(User $user): Workspace
    {
        $workspace = $user->currentWorkspace;

        abort_unless($workspace && $user->workspaces()->whereKey($workspace->id)->exists(), 404);

        return $workspace;
    }

    private function authorizeWorkspaceSettings(User $user, Workspace $workspace): void
    {
        $role = $workspace->members()->whereKey($user->id)->first()?->pivot->role;

        abort_unless(in_array($role, ['Owner', 'Admin'], true), 403);
    }
}
