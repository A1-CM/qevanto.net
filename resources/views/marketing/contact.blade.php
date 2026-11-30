@extends('layouts.marketing', ['title' => 'Contact Qevanto'])
@section('content')
<section class="form-page"><div class="form-card"><span class="eyebrow">Contact the team</span><h1>Let's talk about your AI operations.</h1><p>Tell us what you're building, what is difficult to review, or what your team needs from Qevanto.</p>
@if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
<form method="post" action="{{ route('contact.store') }}">@csrf
    <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="form-error">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="email">Work email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="form-error">{{ $message }}</div>@enderror</div>
    <div class="field"><label for="company">Company <span style="font-weight:400;color:#777990">(optional)</span></label><input id="company" name="company" value="{{ old('company') }}"></div>
    <div class="field"><label for="topic">What would you like to discuss?</label><select id="topic" name="topic"><option value="">Choose a topic</option>@foreach(['Product overview', 'Team access', 'Enterprise needs', 'Partnership', 'Other'] as $topic)<option @selected(old('topic') === $topic)>{{ $topic }}</option>@endforeach</select></div>
    <div class="field"><label for="message">Message</label><textarea id="message" name="message" required>{{ old('message') }}</textarea>@error('message')<div class="form-error">{{ $message }}</div>@enderror</div>
    <div style="position:absolute;left:-10000px" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    @if(config('services.turnstile.site_key'))
        <div class="field"><div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>@error('cf-turnstile-response')<div class="form-error">{{ $message }}</div>@enderror</div>
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    @endif
    <button class="button button-dark" type="submit" style="width:100%">Send message →</button>
</form></div></section>
@endsection
