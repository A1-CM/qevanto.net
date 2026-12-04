<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\TurnstileVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request, TurnstileVerifier $turnstile): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $turnstile->validateRequest($request);
        $status = Password::sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('status', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
