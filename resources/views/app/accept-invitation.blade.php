@extends('layouts.marketing', ['title' => 'Accept invitation — Qevanto'])
@section('content')
<section class="form-page">
    <div class="form-card">
        <span class="eyebrow">Workspace invitation</span>
        <h1>Join {{ $invitation->workspace->name }}</h1>
        <p><strong>{{ $invitation->email }}</strong> was invited as a <strong>{{ $invitation->role }}</strong>.</p>
        <p>Confirm below to join this workspace. Opening this page does not change your membership.</p>
        <form method="post" action="{{ request()->fullUrl() }}">
            @csrf
            <button class="button button-dark" style="width:100%">Accept invitation →</button>
        </form>
    </div>
</section>
@endsection
