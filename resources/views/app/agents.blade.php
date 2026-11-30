@extends('layouts.app', ['title' => 'Agents — Qevanto'])
@section('app-content')
<h1>Agent profiles</h1><p class="subhead">Keep each agent's purpose, references, capabilities, and configuration history together.</p>
<div class="panel-grid" style="margin-top:24px;align-items:start"><section class="panel"><h2>Add an agent profile</h2><form method="post" action="{{ route('workspace.agents.store') }}">@csrf
<div class="field"><label for="name">Agent name</label><input id="name" name="name" value="{{ old('name') }}" required>@error('name')<div class="form-error">{{ $message }}</div>@enderror</div>
<div class="field"><label for="category">Category</label><select id="category" name="category"><option>General</option><option>Research</option><option>Support</option><option>Operations</option><option>Engineering</option></select></div>
<div class="field"><label for="responsibility">Responsibility</label><input id="responsibility" name="responsibility" value="{{ old('responsibility') }}" placeholder="What should this agent own?"></div>
<div class="field"><label for="description">Description</label><textarea id="description" name="description" placeholder="Give teammates useful operating context."></textarea></div>
<div class="field"><label>Capabilities</label><input name="capabilities[]" placeholder="One capability (optional)"></div>
<div class="field"><label for="model_reference">Model reference</label><input id="model_reference" name="model_reference" placeholder="Provider and model name, if known"></div>
<div class="field"><label for="tool_reference">Tool reference</label><input id="tool_reference" name="tool_reference" placeholder="Tools or environment reference"></div>
<div class="field"><label for="configuration">Configuration snapshot (JSON)</label><textarea id="configuration" name="configuration" placeholder='{"temperature": 0.2}'></textarea>@error('configuration')<div class="form-error">Enter valid JSON.</div>@enderror</div>
<div class="field"><label for="change_summary">Version note</label><input id="change_summary" name="change_summary" placeholder="Initial profile"></div><button class="button button-dark">Save agent profile →</button>
</form></section>
<section class="panel"><h2>Your agents · {{ $agents->total() }}</h2>@forelse($agents as $agent)<div class="table-row"><div><strong>{{ $agent->name }}</strong><small>{{ $agent->category }} · {{ $agent->responsibility ?: 'Purpose not set yet' }}</small></div><span class="table-secondary">{{ $agent->versions->count() }} version(s)</span><span class="status-label">{{ ucfirst($agent->status) }}</span></div>@empty<div style="padding:26px 0"><p>No agent profiles yet. Add one to create a shared record and its first configuration version.</p></div>@endforelse{{ $agents->links() }}</section></div>
@endsection
