@extends('layouts.app', ['title' => 'Workspace settings — Qevanto'])
@section('app-content')
<h1>Workspace settings</h1>
<p class="subhead">Manage workspace identity and review the access currently attached to this workspace.</p>

<div class="panel-grid" style="margin-top:24px;align-items:start">
    <section class="panel">
        <h2>Workspace identity</h2>
        <p>Workspace name changes are recorded in the activity history.</p>
        @if(in_array($role, ['Owner', 'Admin'], true))
            <form method="post" action="{{ route('workspace.settings.update') }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="workspace-name">Workspace name</label>
                    <input id="workspace-name" name="name" value="{{ old('name', $workspace->name) }}" maxlength="120" required>
                    @error('name')<div class="form-error">{{ $message }}</div>@enderror
                </div>
                <button class="button button-dark">Save workspace name</button>
            </form>
        @else
            <p><strong>{{ $workspace->name }}</strong></p>
            <p>Ask a workspace owner or administrator to change these settings.</p>
        @endif
        <div class="process-list" style="margin-top:22px">
            <div class="process-row"><div><strong>Your role</strong><span>{{ $role }}</span></div></div>
            <div class="process-row"><div><strong>Workspace members</strong><span>{{ $memberCount }} member(s)</span></div></div>
        </div>
    </section>

    @if($role === 'Owner')
        <section class="panel">
            <h2>Plan and billing</h2>
            @if($subscription)
                <div class="table-row"><div>Current access<small>Plan entitlements and paid billing are not yet active.</small></div><span class="table-secondary">{{ ucfirst(str_replace('_', ' ', $subscription->plan_key)) }}</span><span class="status-label">{{ ucfirst(str_replace('_', ' ', $subscription->status)) }}</span></div>
                <div class="table-row"><div>Billing provider<small>Hosted checkout and subscription webhooks are not configured.</small></div><span class="table-secondary">Not connected</span><span></span></div>
                @if($subscription->billing_interval)<p>{{ ucfirst($subscription->billing_interval) }} billing interval.</p>@endif
                @if($subscription->current_period_ends_at)<p>Current period ends {{ $subscription->current_period_ends_at->toFormattedDateString() }}.</p>@endif
                @if($subscription->cancel_at_period_end)<p>Cancellation is scheduled at the end of the current period.</p>@endif
                @if($subscription->canceled_at)<p>Subscription canceled {{ $subscription->canceled_at->toFormattedDateString() }}.</p>@endif
            @else
                <p>No subscription record is attached to this workspace.</p>
            @endif
            <p>Paid checkout will be enabled after plan limits, billing terms, supported markets, contracting entity, and payment provider are confirmed.</p>
            <a class="button button-light button-sm" href="{{ route('pricing') }}">View access information</a>
        </section>
    @else
        <section class="panel">
            <h2>Access and billing</h2>
            <p>Your workspace role controls which records you can change. Billing details are available to the workspace owner.</p>
            <a class="button button-light button-sm" href="{{ route('workspace.team') }}">View team access</a>
        </section>
    @endif
</div>
@endsection
