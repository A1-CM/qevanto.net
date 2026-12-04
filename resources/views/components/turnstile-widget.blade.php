@if (app(\App\TurnstileVerifier::class)->isConfigured())
    <div class="field">
        <div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>
        @error('cf-turnstile-response')<div class="form-error">{{ $message }}</div>@enderror
    </div>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
@endif
