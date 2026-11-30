@extends('layouts.app', ['title' => 'Activity log — Qevanto'])
@section('app-content')
<h1>Workspace activity</h1>
<p class="subhead">A reviewable history of changes and records created by your team in {{ $workspace->name }}.</p>

<section class="panel" style="margin-top:24px">
    @forelse($activities as $activity)
        @php
            $subjectLabel = $activity->subject?->name ?? $activity->subject?->title ?? ($activity->subject_type ? class_basename($activity->subject_type) : 'Workspace activity');
        @endphp
        <article class="table-row" style="grid-template-columns:minmax(0,1fr) auto;align-items:start">
            <div>
                <strong>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $activity->action)) }}</strong>
                <small>{{ $subjectLabel }} · {{ $activity->user?->name ?? 'Former member or system' }}</small>
                @if($activity->details)
                    <small>
                        @foreach($activity->details as $key => $value)
                            @if($value !== null && $value !== '')
                                <span>{{ \Illuminate\Support\Str::headline(str_replace('_', ' ', $key)) }}: @if(is_array($value)){{ implode(', ', $value) }}@else{{ $value }}@endif</span>@if(!$loop->last) · @endif
                            @endif
                        @endforeach
                    </small>
                @endif
            </div>
            <time class="table-secondary" datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('M j, Y · g:i A') }}</time>
        </article>
    @empty
        <p>No workspace activity has been recorded yet. Changes to agents, workflows, executions, evaluations, and team access will appear here.</p>
    @endforelse
    {{ $activities->links() }}
</section>
<p style="font-size:10px;color:#6b8190;margin-top:18px">Activity history is limited to this workspace. It records actions and context; evaluation scores do not change product records automatically.</p>
@endsection
