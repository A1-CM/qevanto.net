<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\Models\WorkspaceInvitation;
use App\TurnstileVerifier;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);
        $turnstile->validateRequest($request);

        [$user, $workspace] = DB::transaction(function () use ($validated): array {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
            ]);
            $invitation = WorkspaceInvitation::with('workspace')
                ->where('email', $validated['email'])
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->first();

            if ($invitation) {
                $workspace = $invitation->workspace;
                $workspace->members()->attach($user, ['role' => $invitation->role]);
                $invitation->forceFill(['accepted_at' => now()])->save();
            } else {
                $workspace = Workspace::create([
                    'name' => $validated['name'].'’s workspace',
                    'slug' => Str::slug($validated['name']).'-'.Str::lower(Str::random(6)),
                ]);
                $workspace->members()->attach($user, ['role' => 'Owner']);
                Subscription::create(['workspace_id' => $workspace->id, 'plan_key' => 'starter', 'status' => 'early_access']);
            }
            $user->update(['current_workspace_id' => $workspace->id]);

            return [$user, $workspace];
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')->with('status', 'Your workspace is ready. Verify your email to continue.');
    }
}
