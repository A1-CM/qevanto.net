<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 503, 'Google sign-in is not configured yet.');

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();
        abort_unless($googleUser->getEmail(), 403, 'Google did not provide an email address.');

        $user = User::where('google_id', $googleUser->getId())->orWhere('email', $googleUser->getEmail())->first();

        if (! $user) {
            [$user] = DB::transaction(function () use ($googleUser): array {
                $user = User::create([
                    'name' => $googleUser->getName() ?: $googleUser->getEmail(),
                    'email' => Str::lower($googleUser->getEmail()),
                    'password' => Str::random(48),
                    'google_id' => $googleUser->getId(),
                    'avatar_url' => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                ]);
                $workspace = Workspace::create([
                    'name' => $user->name.'’s workspace',
                    'slug' => Str::slug($user->name).'-'.Str::lower(Str::random(6)),
                ]);
                $workspace->members()->attach($user, ['role' => 'Owner']);
                $user->update(['current_workspace_id' => $workspace->id]);
                Subscription::create(['workspace_id' => $workspace->id, 'plan_key' => 'starter', 'status' => 'early_access']);

                return [$user];
            });
        } else {
            $user->forceFill(['google_id' => $googleUser->getId(), 'avatar_url' => $googleUser->getAvatar(), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
