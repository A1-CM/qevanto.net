@extends('layouts.marketing', ['title' => 'Reset password — Qevanto'])
@section('content')
<section class="form-page"><div class="form-card"><span class="eyebrow">Account recovery</span><h1>Reset your password</h1><p>Enter the email address you use with Qevanto and we’ll send a secure reset link.</p>@if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
<form method="post" action="{{ route('password.email') }}">@csrf<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="form-error">{{ $message }}</div>@enderror</div><x-turnstile-widget /><button class="button button-dark" style="width:100%">Send reset link →</button></form><div class="auth-bottom"><a href="{{ route('login') }}">Back to sign in</a></div></div></section>
@endsection
