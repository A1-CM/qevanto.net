@extends('layouts.app', ['title' => 'Evaluations — Qevanto'])
@section('app-content')
<h1>Evaluations</h1>
<p class="subhead">Define reusable cases, record human-reviewed results, and compare only the scores your team has entered.</p>

<div class="panel-grid" style="margin-top:24px;align-items:start">
    <section class="panel">
        @if($canManageEvaluations)
            <h2>Create a suite and first case</h2>
            <form method="post" action="{{ route('workspace.evaluations.store') }}">
                @csrf
                <div class="field"><label for="suite-name">Suite name</label><input id="suite-name" name="name" required placeholder="Customer support quality"></div>
                <div class="field"><label for="suite-category">Category</label><input id="suite-category" name="category" value="Quality" required></div>
                <div class="field"><label for="suite-description">Suite purpose</label><textarea id="suite-description" name="description"></textarea></div>
                <div class="field"><label for="first-case-name">First case name</label><input id="first-case-name" name="case_name" required placeholder="Clear refund explanation"></div>
                <div class="field"><label for="first-case-objective">Objective</label><textarea id="first-case-objective" name="objective" required></textarea></div>
                <div class="field"><label for="first-case-expected">Expected output (optional)</label><textarea id="first-case-expected" name="expected_output"></textarea></div>
                <div class="field"><label for="first-case-criterion">First criterion</label><input id="first-case-criterion" name="criteria[]" required placeholder="Accurate policy details"></div>
                <button class="button button-dark">Save evaluation suite →</button>
            </form>
        @else
            <h2>Evaluation library</h2>
            <p>Your workspace role can review evaluation cases and results. An owner, administrator, or evaluator can add or record evaluation data.</p>
        @endif
    </section>

    <section class="panel">
        <h2>Record an evaluation</h2>
        @if(! $canManageEvaluations)
            <p>Recording evaluation results is available to owners, administrators, and evaluators.</p>
        @elseif($evaluationCatalog->isEmpty())
            <p>Create a suite and case first. Then record a human review against an execution or agent.</p>
        @else
            <form method="post" action="{{ route('workspace.evaluation-results.store') }}">
                @csrf
                @php($initialEvaluationCase = $evaluationCatalog->first()?->cases->first())
                <div class="field"><label for="evaluation-case">Evaluation case</label><select id="evaluation-case" name="evaluation_case_id" required>@foreach($evaluationCatalog as $suite)@foreach($suite->cases as $case)<option value="{{ $case->id }}" data-criteria="{{ json_encode($case->criteria ?? []) }}">{{ $suite->name }} · {{ $case->name }}</option>@endforeach @endforeach</select></div>
                <div data-evaluation-criteria-container>
                    @if($initialEvaluationCase?->criteria)
                        <fieldset class="field" style="border:0;padding:0;margin:0 0 12px">
                            <legend style="font-size:12px;font-weight:600;margin-bottom:8px">Assessment criteria</legend>
                            @foreach($initialEvaluationCase->criteria as $index => $criterion)
                                <div class="field"><label for="criterion-outcome-{{ $index }}">{{ $criterion }}</label><select id="criterion-outcome-{{ $index }}" name="criterion_outcomes[{{ $index }}]" required><option value="">Choose an outcome</option><option value="pass">Pass</option><option value="fail">Fail</option><option value="needs_review">Needs review</option><option value="not_applicable">Not applicable</option></select></div>
                            @endforeach
                        </fieldset>
                    @endif
                </div>
                <p style="font-size:10px;color:#687d8f">Record an outcome for every criterion. The overall outcome and numeric score remain your team's decisions.</p>
                <div class="field"><label for="run-name">Evaluation run label (optional)</label><input id="run-name" name="run_name" maxlength="120" placeholder="Release candidate · regression pass"></div>
                <div class="field"><label for="execution">Execution record</label><select id="execution" name="execution_record_id"><option value="">No linked run</option>@foreach($executions as $execution)<option value="{{ $execution->id }}">{{ $execution->name }}</option>@endforeach</select></div>
                <div class="field"><label for="agent">Agent under review</label><select id="agent" name="agent_profile_id"><option value="">No specific agent</option>@foreach($agents as $agent)<option value="{{ $agent->id }}">{{ $agent->name }}</option>@endforeach</select></div>
                <div class="field"><label for="agent-version">Agent version (optional)</label><select id="agent-version" name="agent_version_id"><option value="">Version not recorded</option>@foreach($agents as $agent)@foreach($agent->versions as $version)<option value="{{ $version->id }}">{{ $agent->name }} · v{{ $version->version_number }}</option>@endforeach @endforeach</select><small style="font-size:10px;color:#687d8f">Select the version that was evaluated when it is known.</small></div>
                <div class="field"><label for="outcome">Outcome</label><select id="outcome" name="outcome"><option value="pass">Pass</option><option value="fail">Fail</option><option value="needs_review">Needs review</option><option value="unscored">Unscored</option></select></div>
                <div class="field"><label for="score">Score (0–100, optional)</label><input id="score" type="number" min="0" max="100" step="0.001" name="score"></div>
                <div class="field"><label for="notes">Review notes</label><textarea id="notes" name="notes"></textarea></div>
                <button class="button button-dark">Save evaluation result →</button>
            </form>
        @endif
    </section>
</div>

@if($canManageEvaluations && $evaluationCatalog->isNotEmpty())
    <section class="panel" style="margin-top:14px">
        <h2>Add a case to a suite</h2>
        <p>Cases used by existing results remain unchanged, preserving the criteria behind past evaluations.</p>
        <form method="post" action="{{ route('workspace.evaluation-cases.store') }}">
            @csrf
            <div class="field"><label for="evaluation-suite-id">Suite</label><select id="evaluation-suite-id" name="evaluation_suite_id" required>@foreach($evaluationCatalog as $suite)<option value="{{ $suite->id }}">{{ $suite->name }} · {{ $suite->category }}</option>@endforeach</select></div>
            <div class="panel-grid" style="align-items:start">
                <div class="field"><label for="case-name">Case name</label><input id="case-name" name="name" required maxlength="120"></div>
                <div class="field"><label for="case-objective">Objective</label><textarea id="case-objective" name="objective" required maxlength="3000"></textarea></div>
            </div>
            <div class="field"><label for="case-expected">Expected output (optional)</label><textarea id="case-expected" name="expected_output" maxlength="3000"></textarea></div>
            <div class="field"><label for="case-criteria">Assessment criteria (one per line)</label><textarea id="case-criteria" name="criteria_text" required maxlength="2700" placeholder="Accuracy&#10;Completeness"></textarea><small style="font-size:10px;color:#687d8f">Add one to fifteen criteria, with no more than 180 characters per line.</small></div>
            <button class="button button-dark">Add evaluation case →</button>
        </form>
    </section>
@endif

<section class="panel" style="margin-top:14px">
    <h2>Evaluation suites · {{ $suites->total() }}</h2>
    @forelse($suites as $suite)
        <article style="padding:14px 0;border-top:1px solid #dce6ed">
            <div class="table-row" style="border:0;padding:0"><div><strong>{{ $suite->name }}</strong><small>{{ $suite->category }} · {{ $suite->cases_count }} case(s) · {{ $suite->description ?: 'No suite description' }}</small></div><span></span><span class="status-label">Defined</span></div>
            @foreach($suite->cases as $case)
                <div style="margin:12px 0 0 16px;padding-left:12px;border-left:2px solid #dce6ed">
                    <strong style="font-size:12px">{{ $case->name }}</strong>
                    <p style="margin:5px 0;font-size:11px">{{ $case->objective ?: 'No objective recorded' }}</p>
                    @if($case->expected_output)<small>Expected: {{ $case->expected_output }}</small>@endif
                    @if($case->criteria)<small style="display:block;margin-top:4px">Criteria: {{ implode(' · ', $case->criteria) }}</small>@endif
                </div>
            @endforeach
        </article>
    @empty
        <p>No evaluation suites yet. Start with one objective and one criterion.</p>
    @endforelse
    {{ $suites->links() }}
</section>

<div class="panel-grid" style="margin-top:14px;align-items:start">
    <section class="panel">
        <h2>Recent recorded results</h2>
        @forelse($results as $result)
            <div class="table-row"><div><strong>{{ $result->evaluationCase->name }}</strong><small>{{ $result->agent?->name ?? 'Agent not specified' }}{{ $result->agentVersion ? ' · v'.$result->agentVersion->version_number : ' · version not recorded' }} · {{ $result->run->evaluated_at?->format('M j, Y') }}</small>
                @if($result->criterion_results)<small style="display:block;margin-top:5px">@foreach($result->criterion_results as $criterionResult){{ $criterionResult['criterion'] }}: {{ ucfirst(str_replace('_', ' ', $criterionResult['outcome'])) }}@if(! $loop->last) · @endif @endforeach</small>@endif
            </div><span>{{ ucfirst(str_replace('_', ' ', $result->outcome)) }}</span><span class="status-label">{{ $result->score === null ? 'N/A' : number_format((float) $result->score, 1) }}</span></div>
        @empty
            <p>No results have been recorded. Missing data stays unscored.</p>
        @endforelse
    </section>
    <section class="panel">
        <h2>Agent version comparison</h2>
        <p>Average of numeric scores grouped by agent version. Unlinked historical results stay labeled as version not recorded.</p>
        @forelse($comparisons as $comparison)
            <div class="table-row"><div><strong>{{ $comparison->agent_name ?? 'Agent not specified' }} · {{ $comparison->version_number ? 'v'.$comparison->version_number : 'version not recorded' }}</strong><small>{{ $comparison->result_count }} scored result(s)</small></div><span></span><span class="status-label">{{ number_format((float) $comparison->average_score, 1) }} / 100</span></div>
        @empty
            <p>N/A · no numeric evaluation scores are available yet.</p>
        @endforelse
    </section>
    <section class="panel">
        <h2>Criterion outcome comparison</h2>
        <p>Recorded outcomes are grouped by case, criterion, and agent version. Not applicable is shown separately; these counts do not create an overall score.</p>
        @forelse($criterionComparisons as $comparison)
            <div class="table-row"><div><strong>{{ $comparison['case_name'] }} · {{ $comparison['criterion'] }}</strong><small>{{ $comparison['agent_name'] }} · {{ $comparison['version_number'] ? 'v'.$comparison['version_number'] : 'version not recorded' }}</small></div><span>{{ $comparison['result_count'] }} review(s)</span><span class="status-label">{{ $comparison['pass_count'] }} pass · {{ $comparison['fail_count'] }} fail</span></div>
            <small style="display:block;margin:0 0 8px 10px;color:#687d8f">{{ $comparison['needs_review_count'] }} needs review · {{ $comparison['not_applicable_count'] }} not applicable</small>
        @empty
            <p>No criterion outcomes are recorded yet.</p>
        @endforelse
    </section>
</div>

<div class="panel-grid" style="margin-top:14px;align-items:start">
    <section class="panel">
        <h2>Workflow version comparison</h2>
        <p>Numeric scores grouped by the workflow version linked to each recorded execution.</p>
        @forelse($workflowComparisons as $comparison)
            <div class="table-row"><div><strong>{{ $comparison->workflow_name }} · v{{ $comparison->version_number }}</strong><small>{{ $comparison->result_count }} scored result(s)</small></div><span></span><span class="status-label">{{ number_format((float) $comparison->average_score, 1) }} / 100</span></div>
        @empty
            <p>N/A · link evaluations to recorded executions with workflow versions to compare them here.</p>
        @endforelse
    </section>
    <section class="panel">
        <h2>Recorded test runs</h2>
        <p>Recent run averages use numeric scores only; missing scores remain visible as N/A.</p>
        @forelse($runComparisons as $run)
            <div class="table-row"><div><strong>{{ $run->run_name ?: 'Evaluation run #'.$run->evaluation_run_id }}</strong><small>{{ $run->evaluated_at ? \Illuminate\Support\Carbon::parse($run->evaluated_at)->format('M j, Y') : 'Date not recorded' }} · {{ ucfirst($run->run_source) }}@if($run->execution_name) · Execution: {{ $run->execution_name }}@endif @if($run->workflow_name) · {{ $run->workflow_name }} v{{ $run->workflow_version_number }}@endif</small></div><span>{{ $run->scored_result_count }} of {{ $run->result_count }} scored</span><span class="status-label">{{ $run->average_score !== null ? number_format((float) $run->average_score, 1).' / 100' : 'N/A' }}</span></div>
        @empty
            <p>No evaluation runs are recorded yet.</p>
        @endforelse
    </section>
</div>

<section class="panel" style="margin-top:14px">
    <h2>Period comparison</h2>
    <p>Average of recorded numeric scores only. The period is based on when the evaluation was recorded.</p>
    <div class="panel-grid">
        <article class="metric-card"><small>Recent 30 days · since {{ $currentPeriodStart->format('M j, Y') }}</small><strong>{{ $currentPeriodSummary?->average_score !== null ? number_format((float) $currentPeriodSummary->average_score, 1).' / 100' : 'N/A' }}</strong><span>{{ (int) ($currentPeriodSummary?->result_count ?? 0) }} scored result(s)</span></article>
        <article class="metric-card"><small>Previous 30 days · from {{ $previousPeriodStart->format('M j, Y') }}</small><strong>{{ $previousPeriodSummary?->average_score !== null ? number_format((float) $previousPeriodSummary->average_score, 1).' / 100' : 'N/A' }}</strong><span>{{ (int) ($previousPeriodSummary?->result_count ?? 0) }} scored result(s)</span></article>
    </div>
</section>
@endsection
