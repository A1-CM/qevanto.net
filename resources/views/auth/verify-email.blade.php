@extends('layouts.marketing', ['title' => 'Verify your email — Qevanto'])
@section('content')
<section class="form-page"><div class="form-card"><span class="eyebrow">One quick step</span><h1>Check your inbox</h1><p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Verify your email to open your workspace.</p>@if(session('status'))<div class="alert">{{ session('status') }}</div>@endif<form method="post" action="{{ route('verification.send') }}">@csrf<button class="button button-dark" style="width:100%">Resend verification email</button></form><form method="post" action="{{ route('logout') }}" style="margin-top:12px">@csrf<button class="button button-light" style="width:100%">Sign out</button></form></div></section>
@endsection
