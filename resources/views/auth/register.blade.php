@extends('layouts.marketing', ['title' => 'Create a workspace — Qevanto'])
@section('content')
<section class="form-page"><div class="form-card"><span class="eyebrow">Get started</span><h1>Create your workspace</h1><p>Start documenting your agents and workflows with your team.</p>
    @if($errors->any())<div class="alert" style="background:#fff0ec;color:#9b3c31">Please review the highlighted details below.</div>@endif
    @if(config('services.google.client_id') && config('services.google.client_secret'))
        <a class="button button-light" style="width:100%" href="{{ route('google.redirect') }}">Continue with Google</a><div class="auth-separator">or use email</div>
    @endif
    <form method="post" action="{{ route('register.store') }}">@csrf<div class="field"><label for="name">Your name</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="form-error">{{ $message }}</div>@enderror</div><div class="field"><label for="email">Work email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="form-error">{{ $message }}</div>@enderror</div><div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="new-password">@error('password')<div class="form-error">{{ $message }}</div>@enderror</div><div class="field"><label for="password_confirmation">Confirm password</label><input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"></div><button class="button button-dark" type="submit" style="width:100%;margin-top:8px">Create workspace →</button></form>
    <div class="auth-bottom">Already have an account? <a href="{{ route('login') }}">Sign in</a></div><p class="auth-bottom">By continuing, you agree to our <a href="{{ route('terms') }}">Terms</a> and <a href="{{ route('privacy') }}">Privacy page</a>.</p>
</div></section>
@endsection
