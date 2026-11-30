@extends('layouts.marketing', ['title' => 'Sign in — Qevanto'])
@section('content')
<section class="form-page"><div class="form-card"><span class="eyebrow">Welcome back</span><h1>Sign in to Qevanto</h1><p>Continue to your team's AI operations workspace.</p>
    @if($errors->any())<div class="alert" style="background:#fff0ec;color:#9b3c31">{{ $errors->first() }}</div>@endif
    @if(config('services.google.client_id') && config('services.google.client_secret'))
        <a class="button button-light" style="width:100%" href="{{ route('google.redirect') }}">Continue with Google</a><div class="auth-separator">or use email</div>
    @endif
    <form method="post" action="{{ route('login.store') }}">@csrf<div class="field"><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div><div class="field"><label for="password">Password</label><input id="password" type="password" name="password" required autocomplete="current-password"></div><label style="font-size:11px;color:#5b6f82"><input type="checkbox" name="remember"> Keep me signed in</label><button class="button button-dark" type="submit" style="width:100%;margin-top:18px">Sign in →</button></form>
    <div class="auth-bottom"><a href="{{ route('password.request') }}">Forgot your password?</a> · New to Qevanto? <a href="{{ route('register') }}">Create your workspace</a></div>
</div></section>
@endsection
