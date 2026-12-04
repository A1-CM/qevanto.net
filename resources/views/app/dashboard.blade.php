@extends('layouts.app', ['title' => 'Overview — Qevanto'])
@section('app-content')
<div class="overview-heading-row">
    <div><span class="eyebrow dashboard-eyebrow"><span class="eyebrow-dot"></span> OPERATIONS OVERVIEW</span><h1>Your AI operations, at a glance.</h1><p class="subhead">A clear picture of what {{ $workspace->name }} has documented and reviewed.</p></div>
    <div class="overview-date-card"><span class="overview-date-icon">◷</span><span><strong>{{ now()->format('l, F j') }}</strong><small>Workspace snapshot</small></span></div>
</div>

<section class="metric-grid overview-metrics" aria-label="Workspace summary">
    <article class="metric-card overview-metric-card metric-agents"><div class="metric-card-top"><span class="metric-icon">✳</span><span class="metric-kicker">INVENTORY</span></div><small>Agent profiles</small><strong>{{ number_format($agentCount) }}</strong><span>Documented in this workspace</span><a href="{{ route('workspace.agents') }}" aria-label="View agent profiles">↗</a></article>
    <article class="metric-card overview-metric-card metric-workflows"><div class="metric-card-top"><span class="metric-icon">⌘</span><span class="metric-kicker">DEFINED</span></div><small>Active workflows</small><strong>{{ number_format($activeWorkflowCount) }}<span class="metric-divider">/</span><span class="metric-subvalue">{{ number_format($workflowCount) }}</span></strong><span>Active out of {{ $workflowCount }} defined</span><a href="{{ route('workspace.workflows') }}" aria-label="View workflows">↗</a></article>
    <article class="metric-card overview-metric-card metric-runs"><div class="metric-card-top"><span class="metric-icon">↗</span><span class="metric-kicker">LAST 30 DAYS</span></div><small>Recorded executions</small><strong>{{ number_format($recentExecutionCount) }}</strong><span>{{ number_format($runCount) }} records all time</span><a href="{{ route('workspace.executions') }}" aria-label="View execution records">↗</a></article>
    <article class="metric-card overview-metric-card metric-issues"><div class="metric-card-top"><span class="metric-icon">⌁</span><span class="metric-kicker">NEEDS ATTENTION</span></div><small>Open follow-ups</small><strong>{{ number_format($openIssues) }}</strong><span>Open or in progress</span><a href="{{ route('workspace.issues') }}" aria-label="Review open issues">↗</a></article>
</section>

<div class="overview-main-grid">
    <section class="panel overview-trend-panel">
        <div class="overview-panel-heading"><div><span class="panel-eyebrow">RECORDED ACTIVITY</span><h2>Execution records</h2><p>Manual and imported records over the last 14 days</p></div><a class="panel-more-link" href="{{ route('workspace.executions') }}">All records <span>↗</span></a></div>
        @if($runCount > 0)
            <div class="trend-legend"><span><i></i> Recorded runs</span><strong>{{ $recentExecutionCount }} <small>in the last 30 days</small></strong></div>
            <div class="execution-chart" role="img" aria-label="Daily execution records for the last 14 days">
                @foreach($executionTrend as $day)
                    <div class="chart-day" aria-label="{{ $day['date'] }}: {{ $day['count'] }} {{ $day['count'] === 1 ? 'record' : 'records' }}">
                        <span class="chart-value">{{ $day['count'] ?: '' }}</span><div class="chart-track"><span class="chart-bar {{ $day['count'] === $executionTrendMaximum ? 'chart-bar-peak' : '' }}" style="height: {{ $day['count'] > 0 ? max(10, (int) round(($day['count'] / $executionTrendMaximum) * 100)) : 2 }}%" title="{{ $day['date'] }} · {{ $day['count'] }} {{ $day['count'] === 1 ? 'record' : 'records' }}"></span></div><span class="chart-label">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="chart-date-range"><span>{{ $executionTrend->first()['date'] }}</span><span>{{ $executionTrend->last()['date'] }}</span></div>
        @else
            <div class="chart-empty-state"><div class="chart-empty-art"><span>↗</span><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><strong>Your first run starts with a record.</strong><p>Add a manual record or import existing evidence to see activity in this chart.</p><a class="button button-dark button-sm" href="{{ route('workspace.executions') }}">Add an execution record <span>→</span></a></div>
        @endif
    </section>

    <section class="panel overview-health-panel">
        <div class="overview-panel-heading"><div><span class="panel-eyebrow">RECORD QUALITY</span><h2>Workspace pulse</h2><p>Based on data your team has recorded</p></div><span class="pulse-decoration">✧</span></div>
        <div class="pulse-score-wrap"><div class="pulse-score-ring"><span>{{ $averageEvaluationScore !== null ? number_format((float) $averageEvaluationScore, 1) : '—' }}</span><small>{{ $averageEvaluationScore !== null ? '/ 100' : 'NO SCORE' }}</small></div><div class="pulse-score-copy"><strong>Evaluation average</strong><span>{{ $averageEvaluationScore !== null ? number_format((float) $averageEvaluationScore, 1).' / 100 · '.$scoredEvaluationCount.' scored result(s)' : 'Add scored results to establish a baseline.' }}</span><a href="{{ route('workspace.evaluations') }}">View evaluations <b>→</b></a></div></div>
        <div class="status-breakdown-heading"><strong>Execution records</strong><span>{{ number_format($runCount) }} total</span></div>
        @if($runCount > 0)
            <div class="status-stack" role="img" aria-label="Execution record statuses: @foreach($executionStatusCounts as $statusCount) {{ $statusCount->status_count }} {{ $statusCount->status }}@if(!$loop->last), @endif @endforeach">
                @foreach($executionStatusCounts as $statusCount)
                    <span class="status-stack-segment status-segment-{{ \Illuminate\Support\Str::slug($statusCount->status) }}" style="width: {{ ($statusCount->status_count / $runCount) * 100 }}%"></span>
                @endforeach
            </div>
            <div class="status-legend">
                @foreach($executionStatusCounts as $statusCount)
                    <div><span class="status-dot status-dot-{{ \Illuminate\Support\Str::slug($statusCount->status) }}"></span><span>{{ ucfirst($statusCount->status) }}</span><strong>{{ number_format($statusCount->status_count) }}</strong></div>
                @endforeach
            </div>
        @else
            <div class="pulse-empty-state"><span>◌</span><p>Status breakdown will appear after the first execution record.</p></div>
        @endif
    </section>
</div>

<div class="overview-lower-grid">
    <section class="panel overview-recent-panel">
        <div class="overview-panel-heading"><div><span class="panel-eyebrow">LATEST EVIDENCE</span><h2>Recent execution records</h2><p>The latest records created by your team</p></div><a class="panel-more-link" href="{{ route('workspace.executions') }}">Browse <span>↗</span></a></div>
        @forelse($recentRuns as $run)
            <a class="recent-execution-row" href="{{ route('workspace.executions') }}"><span class="recent-record-icon record-icon-{{ \Illuminate\Support\Str::slug($run->status) }}">{{ $run->status === 'failed' ? '!' : '↗' }}</span><span class="recent-record-copy"><strong>{{ $run->name }}</strong><small>{{ ucfirst($run->source) }} record <span>·</span> {{ $run->created_at->diffForHumans() }}</small></span><span class="record-status record-status-{{ \Illuminate\Support\Str::slug($run->status) }}">{{ ucfirst($run->status) }}</span><span class="recent-row-arrow">→</span></a>
        @empty
            <div class="overview-list-empty"><span class="empty-orbit">◉</span><strong>No records yet</strong><p>Execution history appears here after your team adds or imports it.</p><a href="{{ route('workspace.executions') }}">Go to execution records <span>→</span></a></div>
        @endforelse
    </section>
    <section class="panel overview-setup-panel">
        <div class="overview-panel-heading"><div><span class="panel-eyebrow">WORKSPACE SETUP</span><h2>Build your foundation</h2><p>{{ $setupComplete ? 'Your core setup is complete.' : $completedSetupSteps.' of '.count($setupSteps).' setup steps complete.' }}</p></div><span class="setup-completion">{{ $completedSetupSteps }}<small>/{{ count($setupSteps) }}</small></span></div>
        <div class="setup-progress-track"><span style="width: {{ count($setupSteps) ? ($completedSetupSteps / count($setupSteps)) * 100 : 0 }}%"></span></div>
        <div class="setup-step-list">
            @foreach($setupSteps as $step)
                <a class="setup-step {{ $step['complete'] ? 'is-complete' : '' }} {{ $step['next'] ? 'is-next' : '' }}" href="{{ $step['href'] }}"><span class="setup-step-number">{{ $step['complete'] ? '✓' : $step['number'] }}</span><span class="setup-step-copy"><strong>{{ $step['title'] }}</strong><small>{{ $step['description'] }}</small></span><span class="setup-step-arrow">{{ $step['complete'] ? '✓' : '→' }}</span></a>
            @endforeach
        </div>
    </section>
</div>

<div class="overview-bottom-grid">
    <section class="panel overview-version-panel"><div class="overview-panel-heading"><div><span class="panel-eyebrow">CHANGE HISTORY</span><h2>Agent configuration changes</h2></div><a class="panel-more-link" href="{{ route('workspace.agents') }}">Agents <span>↗</span></a></div>
        @forelse($recentAgentVersions as $version)
            <div class="compact-history-row"><span class="history-marker">✳</span><span><strong>{{ $version->agent?->name ?? 'Agent profile' }}</strong><small>v{{ $version->version_number }} · {{ $version->change_summary ?: 'Configuration recorded' }}</small></span><time>{{ $version->created_at->diffForHumans() }}</time></div>
        @empty
            <div class="compact-empty">Agent configuration updates will appear here.</div>
        @endforelse
    </section>
    <section class="panel overview-followup-panel"><div class="overview-panel-heading"><div><span class="panel-eyebrow">TEAM FOLLOW-THROUGH</span><h2>Open issues</h2></div><a class="panel-more-link" href="{{ route('workspace.issues') }}">Issues <span>↗</span></a></div>
        @forelse($recentIssues as $issue)
            <a class="compact-issue-row" href="{{ route('workspace.issues') }}"><span class="issue-severity-dot issue-severity-{{ \Illuminate\Support\Str::slug($issue->severity) }}"></span><span><strong>{{ $issue->title }}</strong><small>{{ $issue->assignee?->name ?? 'Unassigned' }} · {{ ucfirst(str_replace('_', ' ', $issue->status)) }}</small></span><span class="issue-row-arrow">→</span></a>
        @empty
            <div class="compact-empty">No open follow-ups recorded.</div>
        @endforelse
    </section>
    <section class="panel overview-activity-panel"><div class="overview-panel-heading"><div><span class="panel-eyebrow">AUDIT TRAIL</span><h2>Workspace activity</h2></div><a class="panel-more-link" href="{{ route('workspace.activity') }}">History <span>↗</span></a></div>
        @forelse($recentActivity as $activity)
            <div class="compact-activity-row"><span class="activity-marker">{{ str_starts_with($activity->action, 'issue.') ? '!' : '·' }}</span><span><strong>{{ \Illuminate\Support\Str::headline(str_replace('.', ' ', $activity->action)) }}</strong><small>{{ $activity->user?->name ?? 'Workspace system' }}</small></span><time>{{ $activity->created_at->diffForHumans() }}</time></div>
        @empty
            <div class="compact-empty">Team changes and reviews will appear here.</div>
        @endforelse
    </section>
    <section class="panel overview-workflow-panel"><div class="overview-panel-heading"><div><span class="panel-eyebrow">PROCESS LIBRARY</span><h2>Workflow status · {{ $workflowCount }}</h2></div><a class="panel-more-link" href="{{ route('workspace.workflows') }}">Workflows <span>↗</span></a></div>
        @forelse($workflowStatusCounts as $statusCount)
            <div class="workflow-status-row"><span class="workflow-status-mark workflow-mark-{{ \Illuminate\Support\Str::slug($statusCount->status) }}"></span><span>{{ ucfirst($statusCount->status) }} definitions</span><strong>{{ number_format($statusCount->status_count) }}</strong></div>
        @empty
            <div class="compact-empty">Workflow status will appear when your team defines a process.</div>
        @endforelse
    </section>
    <section class="panel overview-evaluation-panel"><div class="overview-panel-heading"><div><span class="panel-eyebrow">REVIEW HISTORY</span><h2>Recent evaluations</h2></div><a class="panel-more-link" href="{{ route('workspace.evaluations') }}">Results <span>↗</span></a></div>
        @forelse($recentEvaluations as $result)
            <div class="compact-evaluation-row"><span class="evaluation-marker">◉</span><span><strong>{{ $result->evaluationCase?->name ?? 'Evaluation result' }}</strong><small>{{ $result->agent?->name ?? 'Agent not specified' }} · {{ ucfirst(str_replace('_', ' ', $result->outcome)) }}</small></span><b>{{ $result->score !== null ? number_format((float) $result->score, 1).' / 100' : 'N/A' }}</b></div>
        @empty
            <div class="compact-empty">Evaluation results appear when your team records a review.</div>
        @endforelse
    </section>
</div>
<p class="overview-footnote"><span>i</span> All figures reflect records in {{ $workspace->name }}. Qevanto shows only data your team has entered or imported.</p>
@endsection
