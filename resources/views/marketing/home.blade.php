@extends('layouts.marketing', ['title' => 'Qevanto — AI operations, made legible', 'description' => 'Bring agent configurations, workflows, recorded runs, and evaluation evidence into one operating workspace.'])

@section('content')
<section class="hero">
    <div class="hero-grid">
        <div><span class="eyebrow"><span class="eyebrow-dot"></span> Agent operations workspace</span>
            <h1>AI work is moving fast. <em>Make it understandable.</em></h1>
            <p class="hero-copy">Qevanto gives your team one clear place to document agents, map how work moves, record what happened, and evaluate results with evidence.</p>
            <div class="hero-buttons"><a class="button button-dark" href="{{ route('product') }}">Explore the product <span>→</span></a><a class="button button-light" href="{{ route('contact') }}">Talk to our team</a></div>
            <p class="hero-note">Designed for human oversight. Execution records are manual or imported.</p>
        </div>
        <div class="visual-card" aria-label="Illustration of a Qevanto operations dashboard">
            <div class="visual-top"><span>SAMPLE WORKSPACE PREVIEW</span><span class="live-pill">● Illustrative interface</span></div>
            <div class="dashboard-preview"><div class="preview-heading"><div><strong>Good morning, team</strong><small>Your AI operations, in context</small></div><span class="preview-tag">Last 30 days</span></div>
                <div class="preview-stats"><div class="preview-stat"><small>Agent profiles</small><strong>08</strong></div><div class="preview-stat"><small>Workflows</small><strong>12</strong></div><div class="preview-stat"><small>Recorded runs</small><strong>146</strong></div></div>
                <div class="run-row"><div class="run-name"><span class="run-icon">⌘</span>Support triage</div><span>Evaluation review</span><span class="run-status">Recorded</span></div>
                <div class="run-row"><div class="run-name"><span class="run-icon">↗</span>Research brief</div><span>Version 2.1</span><span class="run-status">Reviewed</span></div>
                <div class="run-row"><div class="run-name"><span class="run-icon">◎</span>Invoice check</div><span>Manual import</span><span class="run-status">Recorded</span></div>
            </div>
            <p style="font-size:9px;color:#7c7e92;margin:10px 4px 0">Example interface only. Counts and records shown are illustrative.</p>
        </div>
    </div>
</section>
<section class="section section-soft"><div class="section-inner">
    <div class="section-heading"><span class="eyebrow">The missing operating layer</span><h2>From scattered experiments to a shared picture.</h2><p>Agent details live in one document. Workflow logic lives somewhere else. The run that failed is hard to compare. Qevanto connects the record around your AI work.</p></div>
    <div class="card-grid">
        <article class="feature-card"><div class="feature-icon">⌘</div><h3>Know what each agent is for</h3><p>Keep responsibilities, capabilities, references, and configuration versions attached to a useful profile.</p></article>
        <article class="feature-card"><div class="feature-icon">⌁</div><h3>See the flow around the work</h3><p>Describe stages, handoffs, dependencies, and conditions so people can understand the workflow at a glance.</p></article>
        <article class="feature-card"><div class="feature-icon">◉</div><h3>Make outcomes reviewable</h3><p>Record runs and evaluations with their source, outcomes, notes, and follow-up—without hiding missing data.</p></article>
    </div>
</div></section>
<section class="section"><div class="section-inner">
    <div class="section-heading"><span class="eyebrow">Made for the people around the system</span><h2>One operating picture, shaped for each role.</h2><p>Qevanto gives engineering, workflow, and evaluation teams a shared record while preserving the responsibilities each group owns.</p></div>
    <div class="card-grid">
        <article class="feature-card"><div class="feature-icon">⌘</div><h3>AI engineers</h3><p>Document agent responsibilities and versions, connect them to workflow definitions, and keep technical references reviewable.</p></article>
        <article class="feature-card"><div class="feature-icon">⌁</div><h3>Platform and AgentOps teams</h3><p>Make handoffs, ownership, imported run evidence, and outstanding follow-up easier to review across a team.</p></article>
        <article class="feature-card"><div class="feature-icon">◉</div><h3>Evaluators and governance teams</h3><p>Keep cases and criteria explicit, compare recorded results, and show which evidence is available or missing.</p></article>
    </div>
    <p style="text-align:center;margin:24px 0 0"><a class="button button-light" href="{{ route('use-cases') }}">Explore use cases by role →</a></p>
</div></section>
<section class="section"><div class="section-inner split">
    <div><span class="eyebrow">A practical operating loop</span><h2>Every useful improvement starts with a traceable record.</h2><p>Qevanto helps teams agree on what was configured, what should happen, what did happen, and what the evidence says.</p><ul class="list-check"><li>Keep agent and workflow versions in view</li><li>Record execution evidence manually or by import</li><li>Compare evaluation results across versions</li><li>Capture issues, ownership, and next steps</li></ul><a class="button button-dark" href="{{ route('product') }}">See how it fits together →</a></div>
    <div class="process-list"><div class="process-row"><b class="process-number">01</b><div><strong>Configure</strong><span>Document the agent and its version</span></div></div><div class="process-row"><b class="process-number">02</b><div><strong>Define</strong><span>Map the workflow and its dependencies</span></div></div><div class="process-row"><b class="process-number">03</b><div><strong>Record</strong><span>Capture a run or import its evidence</span></div></div><div class="process-row"><b class="process-number">04</b><div><strong>Evaluate</strong><span>Review outcomes against clear criteria</span></div></div></div>
</div></section>
@if($testimonials->isNotEmpty())<section class="section section-soft"><div class="section-inner"><div class="section-heading"><span class="eyebrow">From the community</span><h2>Teams building with more clarity.</h2></div><div class="quote-grid">@foreach($testimonials as $testimonial)<article class="quote-card"><blockquote>“{{ $testimonial->quote }}”</blockquote><p><strong>{{ $testimonial->name }}</strong>@if($testimonial->role), {{ $testimonial->role }}@endif @if($testimonial->company), {{ $testimonial->company }}@endif</p></article>@endforeach</div></div></section>@endif
<section class="section section-soft"><div class="section-inner split"><div><span class="eyebrow">Technology context</span><h2>Built for the AgentOps landscape, with honest boundaries.</h2><p>Qevanto helps teams keep their operating records organized alongside the wider AI ecosystem. NVIDIA technologies appear on the product page as technical positioning only; Qevanto does not currently integrate or run them.</p><a class="button button-light" href="{{ route('product') }}">Explore product and technology context →</a></div><div class="pill-row" style="justify-content:flex-start"><span class="pill">NeMo Agent Toolkit</span><span class="pill">Nemotron</span><span class="pill">NIM</span><span class="pill">Triton Inference Server</span><span class="pill">Dynamo</span></div></div></section>
<section class="section"><div class="section-inner"><div class="cta-band"><div><h2>Bring your AI operations into focus.</h2><p>See how a shared operating record can support the work your team already does.</p></div><a class="button button-dark" href="{{ route('product') }}">Explore the product →</a></div></div></section>
@endsection
