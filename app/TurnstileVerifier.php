<?php

namespace App;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TurnstileVerifier
{
    private const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function isConfigured(): bool
    {
        return filled(config('services.turnstile.site_key')) && filled(config('services.turnstile.secret_key'));
    }

    public function validateRequest(Request $request): void
    {
        if (! $this->isConfigured()) {
            abort_if(app()->environment('production'), 503, 'Human verification is not configured. Please try again later.');

            return;
        }

        $token = $request->validate([
            'cf-turnstile-response' => ['required', 'string', 'max:2048'],
        ])['cf-turnstile-response'];

        if (! $this->verify($token, $request->ip())) {
            throw ValidationException::withMessages([
                'cf-turnstile-response' => 'Please complete the human verification and try again.',
            ]);
        }
    }

    public function verify(string $token, ?string $remoteIp = null): bool
    {
        $secret = config('services.turnstile.secret_key');
        if (! $secret || $token === '') {
            return false;
        }

        try {
            $response = Http::asForm()->acceptJson()->timeout(6)->post(self::VERIFY_URL, array_filter([
                'secret' => $secret,
                'response' => $token,
                'remoteip' => $remoteIp,
                'idempotency_key' => (string) Str::uuid(),
            ], static fn (mixed $value): bool => $value !== null));
        } catch (ConnectionException) {
            return false;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            return false;
        }

        $expectedHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $verifiedHost = $response->json('hostname');

        return ! $expectedHost || (is_string($verifiedHost) && mb_strtolower($expectedHost) === mb_strtolower($verifiedHost));
    }
}
