<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\Notifications\WorkspaceInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class WorkspaceTeamController extends Controller
{
    public function index(Request $request): View
    {
        $workspace = $this->workspace($request->user());
        $role = $workspace->members()->whereKey($request->user()->id)->firstOrFail()->pivot->role;

        return view('app.team', [
            'workspace' => $workspace,
            'canManageMembers' => in_array($role, ['Owner', 'Admin'], true),
            'members' => $workspace->members()->orderBy('name')->get(),
            'invitations' => WorkspaceInvitation::where('workspace_id', $workspace->id)->whereNull('accepted_at')->where('expires_at', '>', now())->latest()->get(),
        ]);
    }

    public function invite(Request $request): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeManager($request->user(), $workspace);
        $data = $request->validate([
            'email' => ['required', 'email', 'lowercase', 'max:255'],
            'role' => ['required', Rule::in(['Admin', 'AI Engineer', 'Workflow Manager', 'Evaluator', 'Viewer'])],
        ]);

        abort_if($workspace->members()->where('email', $data['email'])->exists(), 422, 'This person is already a workspace member.');

        $invitation = WorkspaceInvitation::create([
            'workspace_id' => $workspace->id,
            'invited_by' => $request->user()->id,
            'email' => $data['email'],
            'role' => $data['role'],
            'token' => Str::random(64),
            'expires_at' => now()->addDays(7),
        ]);

        Notification::route('mail', $invitation->email)->notify(new WorkspaceInvitationNotification($invitation));
        AuditLog::create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'member.invitation_created',
            'subject_type' => WorkspaceInvitation::class,
            'subject_id' => $invitation->id,
            'details' => ['email' => $invitation->email, 'role' => $invitation->role],
            'ip_address' => $request->ip(),
        ]);

        return back()->with('status', 'Invitation sent to '.$invitation->email.'.');
    }

    public function updateRole(Request $request, User $member): RedirectResponse
    {
        $workspace = $this->workspace($request->user());
        $this->authorizeManager($request->user(), $workspace);
        $data = $request->validate(['role' => ['required', Rule::in(['Admin', 'AI Engineer', 'Workflow Manager', 'Evaluator', 'Viewer'])]]);
        $membership = $workspace->members()->whereKey($member->id)->first();

        abort_unless($membership && $membership->pivot->role !== 'Owner', 404);
        abort_if($member->is($request->user()), 422, 'You cannot change your own role.');

        $previousRole = $membership->pivot->role;
        $workspace->members()->updateExistingPivot($member->id, ['role' => $data['role']]);

        if ($previousRole !== $data['role']) {
            AuditLog::create([
                'workspace_id' => $workspace->id,
                'user_id' => $request->user()->id,
                'action' => 'member.role_updated',
                'subject_type' => User::class,
                'subject_id' => $member->id,
                'details' => ['member' => $member->name, 'role_before' => $previousRole, 'role_after' => $data['role']],
                'ip_address' => $request->ip(),
            ]);
        }

        return back()->with('status', 'Workspace role updated.');
    }

    public function confirm(Request $request, string $token): View
    {
        $invitation = WorkspaceInvitation::where('token', $token)->whereNull('accepted_at')->where('expires_at', '>', now())->firstOrFail();

        abort_unless(Str::lower($request->user()->email) === Str::lower($invitation->email), 403, 'Sign in with the email address that received this invitation.');

        return view('app.accept-invitation', ['invitation' => $invitation->load('workspace')]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $workspace = DB::transaction(function () use ($request, $token): Workspace {
            $invitation = WorkspaceInvitation::where('token', $token)
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(Str::lower($request->user()->email) === Str::lower($invitation->email), 403, 'Sign in with the email address that received this invitation.');

            $workspace = $invitation->workspace;
            abort_if($workspace->members()->whereKey($request->user()->id)->exists(), 409, 'You are already a member of this workspace.');

            $workspace->members()->attach($request->user()->id, ['role' => $invitation->role]);
            $invitation->forceFill(['accepted_at' => now()])->save();
            $request->user()->update(['current_workspace_id' => $invitation->workspace_id]);
            AuditLog::create([
                'workspace_id' => $invitation->workspace_id,
                'user_id' => $request->user()->id,
                'action' => 'member.invitation_accepted',
                'subject_type' => User::class,
                'subject_id' => $request->user()->id,
                'details' => ['role' => $invitation->role],
                'ip_address' => $request->ip(),
            ]);

            return $workspace;
        });

        return redirect()->route('dashboard')->with('status', 'You joined '.$workspace->name.'.');
    }

    public function switch(Request $request): RedirectResponse
    {
        $data = $request->validate(['workspace_id' => ['required', 'integer', Rule::exists('workspaces', 'id')]]);
        $workspace = Workspace::findOrFail($data['workspace_id']);
        abort_unless($request->user()->workspaces()->whereKey($workspace->id)->exists(), 404);
        $request->user()->update(['current_workspace_id' => $workspace->id]);

        return redirect()->route('dashboard');
    }

    private function workspace(User $user): Workspace
    {
        $workspace = $user->currentWorkspace;

        abort_unless($workspace && $user->workspaces()->whereKey($workspace->id)->exists(), 404);

        return $workspace;
    }

    private function authorizeManager(User $user, Workspace $workspace): void
    {
        $role = $workspace->members()->whereKey($user->id)->first()?->pivot->role;

        abort_unless(in_array($role, ['Owner', 'Admin'], true), 403);
    }
}
