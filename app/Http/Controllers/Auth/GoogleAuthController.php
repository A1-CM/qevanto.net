<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\User;
use App\Models\Workspace;
use App\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $turnstile->validateRequest($request);
        abort_unless(config('services.google.client_id') && config('services.google.client_secret'), 503, 'Google sign-in is not configured yet.');

        return Socialite::driver('google')->redirect();
    }

    public function callback(): RedirectResponse
    {
        $googleUser = Socialite::driver('google')->user();
        $googleId = (string) $googleUser->getId();
        $email = Str::lower((string) $googleUser->getEmail());
        abort_unless($googleId !== '', 403, 'Google did not provide a stable account identifier.');
        abort_unless($email !== '', 403, 'Google did not provide an email address.');

        $googleClaims = $googleUser->getRaw();
        $googleEmailVerified = filter_var($googleClaims['email_verified'] ?? $googleClaims['verified_email'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $googleEmailIsAuthoritative = $googleEmailVerified
            && (Str::endsWith($email, '@gmail.com') || filled($googleClaims['hd'] ?? null));
        $user = User::where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::where('email', $email)->first();

            abort_if($user && $user->google_id && $user->google_id !== $googleId, 403, 'This email is linked to a different Google account. Sign in using your existing method.');
            abort_if($user && ! $googleEmailIsAuthoritative, 403, 'Sign in using your existing method to link this account securely.');
        }

        if (! $user) {
            [$user] = DB::transaction(function () use ($googleUser, $googleEmailIsAuthoritative, $email, $googleId): array {
                $user = User::create([
                    'name' => $googleUser->getName() ?: $googleUser->getEmail(),
                    'email' => $email,
                    'password' => Str::random(48),
                    'google_id' => $googleId,
                    'avatar_url' => $googleUser->getAvatar(),
                    'email_verified_at' => $googleEmailIsAuthoritative ? now() : null,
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
            $user->forceFill([
                'google_id' => $googleId,
                'avatar_url' => $googleUser->getAvatar(),
                'email_verified_at' => $googleEmailIsAuthoritative ? ($user->email_verified_at ?? now()) : $user->email_verified_at,
            ])->save();
        }

        Auth::login($user);
        request()->session()->regenerate();

        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();

            return redirect()->route('verification.notice')->with('status', 'Confirm your email address to finish setting up Google sign-in.');
        }

        return redirect()->route('dashboard');
    }
}
