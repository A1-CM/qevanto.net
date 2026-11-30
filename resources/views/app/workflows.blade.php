@extends('layouts.app', ['title' => 'Workflows — Qevanto'])
@section('app-content')
<h1>Workflow definitions</h1>
<p class="subhead">Describe how work moves through stages, tasks, and assigned agents. Qevanto records the design; it does not execute it.</p>

<div class="panel-grid" style="margin-top:24px;align-items:start">
    @if($canManageWorkflows)
    <section class="panel">
        <h2>Define a workflow</h2>
        <form method="post" action="{{ route('workspace.workflows.store') }}">
            @csrf
            <div class="field"><label for="name">Workflow name</label><input id="name" name="name" required>@error('name')<div class="form-error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="description">Description</label><textarea id="description" name="description" placeholder="What outcome should this workflow support?"></textarea></div>
            <div class="field"><label for="workflow-status">Status</label><select id="workflow-status" name="status"><option value="draft">Draft</option><option value="active">Active definition</option><option value="archived">Archived</option></select></div>
            <div data-task-list>
                <article class="feature-card" data-task-row data-task-index="0" style="padding:16px;margin-top:14px;min-height:0">
                    <h3 style="margin:0 0 10px">Task 1</h3>
                    <div class="field"><label>Task name</label><input name="tasks[0][name]" required placeholder="Review request"></div>
                    <div class="field"><label>Stage</label><select name="tasks[0][stage]"><option value="input">Input</option><option value="process" selected>Process</option><option value="review">Review</option><option value="output">Output</option></select></div>
                    <div class="field"><label>Assigned agent</label><select name="tasks[0][agent_profile_id]"><option value="">Not assigned</option>@foreach($agents as $agent)<option value="{{ $agent->id }}">{{ $agent->name }}</option>@endforeach</select></div>
                    <div class="field"><label>Task context</label><textarea name="tasks[0][description]"></textarea></div>
                    <div class="field"><label>Depends on earlier task(s)</label><select name="tasks[0][depends_on][]" multiple data-task-dependencies></select><small style="font-size:10px;color:#777990">Select the earlier tasks this task depends on.</small></div>
                    <div class="field"><label>Continue when dependency is</label><select name="tasks[0][dependency_condition]"><option value="completed">Completed</option><option value="failed">Failed</option><option value="any">Any recorded outcome</option></select></div>
                    <div class="field"><label>Completion condition</label><input name="tasks[0][completion_condition]" placeholder="What must be true for this task to count as complete?"></div>
                    <button type="button" data-remove-task class="button button-light button-sm" style="display:none">Remove task</button>
                </article>
            </div>
            <button type="button" data-add-task class="button button-light button-sm" style="margin-top:12px">＋ Add another task</button>
            <div style="margin-top:15px"><button class="button button-dark">Save workflow →</button></div>
        </form>
    </section>
    @endif

    <section class="panel">
        <h2>Your workflows · {{ $workflows->total() }}</h2>
        @forelse($workflows as $workflow)
            @php($currentVersion = $workflow->versions->first())
            <article style="padding:15px 0;border-top:1px solid #e8e9f1">
                <div class="table-row" style="border:0;padding:0"><div><strong>{{ $workflow->name }}</strong><small>{{ $workflow->description ?: 'Workflow description not added' }} · Owner: {{ $workflow->creator?->name ?? 'Unknown' }}</small></div><span class="table-secondary">v{{ $currentVersion?->version_number ?? '1' }}</span><span class="status-label">{{ ucfirst($workflow->status) }}</span></div>
                @if($canManageWorkflows)
                <details style="margin-top:12px">
                    <summary style="font-size:10px;color:#5d49a8;cursor:pointer">Edit workflow and record a new version</summary>
                    <form method="post" action="{{ route('workspace.workflows.update', $workflow) }}" style="padding-top:10px">
                        @csrf @method('PATCH')
                        <div class="field"><label>Workflow name</label><input name="name" value="{{ $workflow->name }}" required></div>
                        <div class="field"><label>Description</label><textarea name="description">{{ $workflow->description }}</textarea></div>
                        <div class="field"><label>Version change summary</label><input name="change_summary" required placeholder="What changed and why?"></div>
                        <div class="field"><label>Workflow status</label><select name="status"><option value="draft" @selected($workflow->status === 'draft')>Draft</option><option value="active" @selected($workflow->status === 'active')>Active definition</option><option value="archived" @selected($workflow->status === 'archived')>Archived</option></select></div>
                        <div data-task-list>
                            @foreach($currentVersion?->tasks ?? collect() as $position => $task)
                                <article class="feature-card" data-task-row data-task-index="{{ $position }}" style="padding:16px;margin-top:10px;min-height:0">
                                    <h3 style="margin:0 0 10px">Task {{ $position + 1 }}</h3>
                                    <div class="field"><label>Task name</label><input name="tasks[{{ $position }}][name]" value="{{ $task->name }}" required></div>
                                    <div class="field"><label>Stage</label><select name="tasks[{{ $position }}][stage]">@foreach(['input', 'process', 'review', 'output'] as $stage)<option value="{{ $stage }}" @selected($task->stage === $stage)>{{ ucfirst($stage) }}</option>@endforeach</select></div>
                                    <div class="field"><label>Assigned agent</label><select name="tasks[{{ $position }}][agent_profile_id]"><option value="">Not assigned</option>@foreach($agents as $agent)<option value="{{ $agent->id }}" @selected($task->agent_profile_id === $agent->id)>{{ $agent->name }}</option>@endforeach</select></div>
                                    <div class="field"><label>Task context</label><textarea name="tasks[{{ $position }}][description]">{{ $task->description }}</textarea></div>
                                    <div class="field"><label>Depends on earlier task(s)</label><select name="tasks[{{ $position }}][depends_on][]" multiple data-task-dependencies>@foreach(($currentVersion?->tasks ?? collect())->take($position) as $earlierPosition => $earlierTask)<option value="{{ $earlierPosition }}" @selected($task->dependencies->contains('id', $earlierTask->id))>{{ $earlierTask->name }}</option>@endforeach</select></div>
                                    <div class="field"><label>Continue when dependency is</label><select name="tasks[{{ $position }}][dependency_condition]"><option value="completed" @selected($task->dependencies->first()?->pivot->condition === 'completed')>Completed</option><option value="failed" @selected($task->dependencies->first()?->pivot->condition === 'failed')>Failed</option><option value="any" @selected($task->dependencies->first()?->pivot->condition === 'any')>Any recorded outcome</option></select></div>
                                    <div class="field"><label>Completion condition</label><input name="tasks[{{ $position }}][completion_condition]" value="{{ $task->conditions['completion_condition'] ?? '' }}" placeholder="What must be true for this task to count as complete?"></div>
                                    <button type="button" data-remove-task class="button button-light button-sm" @if($position === 0)style="display:none"@endif>Remove task</button>
                                </article>
                            @endforeach
                        </div>
                        <button type="button" data-add-task class="button button-light button-sm" style="margin-top:10px">＋ Add task</button>
                        <button class="button button-light button-sm" style="margin-top:10px">Save new version</button>
                    </form>
                </details>
                @endif
                <div style="display:flex;gap:6px;flex-wrap:wrap;margin-top:10px">@foreach($workflow->versions as $version)<span class="pill">v{{ $version->version_number }} · {{ $version->change_summary ?: 'No summary' }}</span>@endforeach</div>
            </article>
        @empty
            <p>No workflows yet. Define tasks and handoffs to make the process visible.</p>
        @endforelse
        {{ $workflows->links() }}
    </section>
</div>
@endsection
