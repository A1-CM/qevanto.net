@extends('layouts.app', ['title' => 'Execution records — Qevanto'])
@section('app-content')
<h1>Execution records</h1>
<p class="subhead">Record what happened or import existing evidence. These records do not trigger agent execution.</p>

<div class="panel-grid" style="margin-top:24px;align-items:start">
    <section class="panel">
        <h2>Record a run</h2>
        <form method="post" enctype="multipart/form-data" action="{{ route('workspace.executions.store') }}">
            @csrf
            <div class="field"><label for="name">Record name</label><input id="name" name="name" required placeholder="Support triage · November review"></div>
            <div class="field"><label for="source">Record source</label><select id="source" name="source"><option value="manual">Manual entry</option><option value="import">Imported evidence</option></select></div>
            <div class="field" data-import-field style="display:none"><label for="import_file">CSV file (task_name, status, agent_name, duration_ms, failure_summary, input_summary, output_summary, resource_usage)</label><input id="import_file" name="import_file" type="file" accept=".csv,text/csv,text/plain" data-import-file>@error('import_file')<div class="form-error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="status">Overall status</label><select id="status" name="status"><option value="completed">Completed</option><option value="failed">Failed</option><option value="partial">Partial</option><option value="pending">Pending</option></select></div>
            <div class="field"><label for="workflow_version_id">Workflow version</label><select id="workflow_version_id" name="workflow_version_id"><option value="">Not linked</option>@foreach($workflows as $workflow)@foreach($workflow->versions as $version)<option value="{{ $version->id }}">{{ $workflow->name }} · v{{ $version->version_number }}</option>@endforeach @endforeach</select>@error('workflow_version_id')<div class="form-error">Choose a workflow from this workspace.</div>@enderror</div>
            <div class="field"><label for="external_id">Source record ID (optional)</label><input id="external_id" name="external_id"></div>
            <div class="panel-grid"><div class="field"><label for="started_at">Started at (optional)</label><input id="started_at" name="started_at" type="datetime-local"></div><div class="field"><label for="ended_at">Ended at (optional)</label><input id="ended_at" name="ended_at" type="datetime-local">@error('ended_at')<div class="form-error">{{ $message }}</div>@enderror</div></div>
            <h3 style="font-size:12px;margin:22px 0 4px">Task outcomes</h3>
            <p>Leave a task name blank to skip that row. Add more rows for additional recorded tasks.</p>
            <div data-execution-task-list>
                <article class="feature-card" data-execution-task-row style="padding:16px;margin-top:12px;min-height:0">
                    <div class="field"><label>Task name</label><input name="tasks[0][name]" placeholder="Review request"></div>
                    <div class="field"><label>Agent</label><select name="tasks[0][agent_profile_id]"><option value="">Not assigned</option>@foreach($agents as $agent)<option value="{{ $agent->id }}">{{ $agent->name }}</option>@endforeach</select></div>
                    <div class="field"><label>Task status</label><select name="tasks[0][status]"><option value="completed">Completed</option><option value="failed">Failed</option><option value="pending">Pending</option><option value="skipped">Skipped</option></select></div>
                    <div class="field"><label>Input summary (optional)</label><textarea name="tasks[0][input_summary]" maxlength="4000"></textarea></div>
                    <div class="field"><label>Output summary (optional)</label><textarea name="tasks[0][output_summary]" maxlength="4000"></textarea></div>
                    <div class="field"><label>Failure details (optional)</label><textarea name="tasks[0][failure_summary]" maxlength="2000"></textarea></div>
                    <div class="field"><label>Duration in milliseconds (optional)</label><input name="tasks[0][duration_ms]" type="number" min="0" max="604800000"></div>
                    <div class="field"><label>Resource usage JSON (optional)</label><textarea name="tasks[0][resource_usage]" placeholder='{"tokens": 1200, "cost_usd": 0.03}'></textarea></div>
                    <button type="button" data-remove-execution-task class="button button-light button-sm" style="display:none">Remove task</button>
                </article>
            </div>
            <button type="button" class="button button-light button-sm" data-add-execution-task style="margin-top:12px">＋ Add task row</button>
            <div style="margin-top:15px"><button class="button button-dark">Save execution record →</button></div>
        </form>
    </section>
    <section class="panel">
        <h2>Recorded runs · {{ $executions->total() }}</h2>
        @forelse($executions as $run)
            <article style="border-top:1px solid #dce6ed;padding:14px 0">
                <div class="table-row" style="border:0;padding:0"><div><strong>{{ $run->name }}</strong><small>{{ ucfirst($run->source) }} · {{ $run->created_at->format('M j, Y') }} · {{ $run->tasks_count }} task(s) @if($run->external_id)· ID {{ $run->external_id }}@endif</small>@if($run->started_at || $run->ended_at)<small>Started {{ $run->started_at?->format('M j, Y H:i') ?? 'not recorded' }} · Ended {{ $run->ended_at?->format('M j, Y H:i') ?? 'not recorded' }}</small>@endif</div><span class="table-secondary">{{ ucfirst($run->status) }}</span><span class="status-label">{{ ucfirst($run->source) }}</span></div>
                @if($run->tasks->isNotEmpty())
                    <details style="margin-top:8px"><summary style="font-size:10px;color:#117d79;cursor:pointer">Review task evidence</summary>
                        @foreach($run->tasks as $task)
                            <div class="feature-card" style="min-height:0;padding:13px;margin-top:8px">
                                <div class="table-row" style="border:0;padding:0"><div><strong>{{ $task->name }}</strong><small>{{ $task->agent?->name ?? 'Agent not specified' }} · {{ $task->duration_ms !== null ? $task->duration_ms.' ms' : 'Duration not recorded' }}</small></div><span></span><span class="status-label">{{ ucfirst($task->status) }}</span></div>
                                @if($task->input_summary)<p><strong>Input:</strong> {{ $task->input_summary }}</p>@endif
                                @if($task->output_summary)<p><strong>Output:</strong> {{ $task->output_summary }}</p>@endif
                                @if($task->failure_summary)<p><strong>Failure:</strong> {{ $task->failure_summary }}</p>@endif
                                @if($task->resource_usage)<p><strong>Recorded resource usage:</strong> <code>{{ json_encode($task->resource_usage, JSON_UNESCAPED_SLASHES) }}</code></p>@endif
                            </div>
                        @endforeach
                    </details>
                @endif
            </article>
        @empty
            <p>No run evidence yet. Add a manual record or import a run when ready.</p>
        @endforelse
        {{ $executions->links() }}
    </section>
</div>
@endsection
