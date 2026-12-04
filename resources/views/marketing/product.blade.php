@extends('layouts.marketing', ['title' => 'Qevanto Weave — AI operations workspace', 'description' => 'Qevanto Weave is a team workspace for documenting AI agents, mapping workflows, recording execution evidence, and evaluating outcomes.'])

@section('content')
<section class="page-hero">
    <span class="eyebrow"><span class="eyebrow-dot"></span> Qevanto Weave · Agent operations workspace</span>
    <h1>A clear map for every agent workflow.</h1>
    <p>Bring agent context, workflow decisions, recorded outcomes, and evaluation evidence into one workspace your team can review together.</p>
    <div class="hero-buttons" style="justify-content:center"><a class="button button-dark" href="{{ route('register') }}">Create a workspace <span aria-hidden="true">→</span></a><a class="button button-light" href="{{ route('pricing') }}">Explore plans</a></div>
    <p class="article-meta">Already have a workspace? <a href="{{ route('login') }}">Sign in</a></p>
    <p class="hero-note">Qevanto organizes records and evidence. It does not execute agents or connect to model providers.</p>
</section>

<figure class="editorial-image"><img src="{{ asset('images/qevanto-site-image.webp') }}" alt="Connected workflow records and review evidence represented as a tactile workspace" loading="lazy"><figcaption>Configuration, workflow records, and evaluation evidence stay connected for human review.</figcaption></figure>

<section class="section section-soft">
    <div class="section-inner">
        <div class="section-heading center"><span class="eyebrow">The operating challenge</span><h2>Important context gets lost between the agent, the workflow, and the review.</h2><p>Configurations drift. Handoffs live in scattered documents. Run outcomes are hard to compare. Qevanto gives teams a shared record for understanding what was intended and what the available evidence shows.</p></div>
        <div class="card-grid">
            <article class="feature-card"><div class="feature-icon">01</div><h3>Know what changed</h3><p>Keep agent and workflow definitions versioned, with an owner and a human-readable reason for each update.</p></article>
            <article class="feature-card"><div class="feature-icon">02</div><h3>See how work is arranged</h3><p>Map stages, assigned agents, dependencies, and completion conditions in a workflow your team can inspect.</p></article>
            <article class="feature-card"><div class="feature-icon">03</div><h3>Review what was recorded</h3><p>Keep manual and imported execution evidence clearly labeled, including missing values and failure details.</p></article>
        </div>
    </div>
</section>

<section class="section">
    <div class="section-inner split">
        <div><span class="eyebrow">01 · Agent configuration</span><h2>Give every agent a useful, reviewable profile.</h2><p>Capture the job an agent is responsible for, what it can do, where it fits, and the model or tool references your team wants to keep in context.</p><ul class="list-check"><li>Responsibilities, capabilities, categories, and status</li><li>Tool and model references stored as metadata</li><li>Configuration snapshots and version notes</li><li>Owner and change history for team review</li></ul></div>
        <article class="feature-card"><span class="eyebrow">A profile with context</span><h3>Research assistant <span class="pill">Active</span></h3><p>Collects source material and prepares a reviewable brief for the research team.</p><div class="process-list" style="margin-top:18px"><div class="process-row"><div><strong>Capabilities</strong><span>Source review · Summarization · Citation checks</span></div></div><div class="process-row"><div><strong>References</strong><span>Model: recorded metadata · Tools: internal search</span></div></div><div class="process-row"><div><strong>Version 3</strong><span>Updated review criteria · recorded by a team member</span></div></div></div><p style="margin-top:14px;font-size:10px">Illustrative profile. Qevanto stores references; it does not connect to the listed model or tools.</p></article>
    </div>
</section>

<section class="section section-soft">
    <div class="section-inner split">
        <div class="process-list"><div class="process-row"><b class="process-number">01</b><div><strong>Input</strong><span>Capture the request and its expected context</span></div></div><div class="process-row"><b class="process-number">02</b><div><strong>Research</strong><span>Assign a documented agent to a task</span></div></div><div class="process-row"><b class="process-number">03</b><div><strong>Review</strong><span>Record the handoff and review condition</span></div></div><div class="process-row"><b class="process-number">04</b><div><strong>Output</strong><span>Describe the intended completion state</span></div></div></div>
        <div><span class="eyebrow">02 · Workflow definitions</span><h2>Make the handoffs visible before a run begins.</h2><p>Build a versioned map of stages and tasks, assign agents, describe completion conditions, and link each task to earlier dependencies. Teams can see how the workflow is designed without Qevanto running it.</p><ul class="list-check"><li>Sequential tasks and earlier-task dependencies</li><li>Stage, task, and agent assignment records</li><li>Change summaries for each workflow version</li><li>Workspace checks for agent and task references</li></ul></div>
    </div>
</section>

<section class="section">
    <div class="section-inner split">
        <div><span class="eyebrow">03 · Execution evidence</span><h2>Bring the run record back to the workflow it belongs to.</h2><p>Record an execution manually or import a CSV of task outcomes. Attach it to a workflow version and retain timestamps, statuses, failure notes, durations, and resource usage when those values are available.</p><ul class="list-check"><li>Source shown as manual or imported</li><li>Task outcomes and failure details</li><li>Duration derived only from supplied timestamps or values</li><li>Execution identifiers and workflow-version links</li></ul><p><strong>Qevanto records evidence from a run; it does not perform the run.</strong></p></div>
        <article class="feature-card"><span class="eyebrow">Recorded evidence</span><h3>Research workflow · Run 2048</h3><div class="table-row"><div>Gather source material<small>Research assistant</small></div><span class="table-secondary">1.2 sec</span><span class="status-label">Completed</span></div><div class="table-row"><div>Review citations<small>Manual entry</small></div><span class="table-secondary">Not recorded</span><span class="status-label">Failed</span></div><p style="margin-top:12px">Source: imported · Workflow version: 3 · Missing values stay visible.</p></article>
    </div>
</section>

<section class="section section-soft">
    <div class="section-inner split">
        <article class="feature-card"><span class="eyebrow">Evaluation record</span><h3>Source coverage case</h3><p>Objective: check whether the answer supports its key claims with sources.</p><div class="process-list" style="margin-top:16px"><div class="process-row"><div><strong>Criteria</strong><span>Accuracy · Coverage · Citation quality</span></div></div><div class="process-row"><div><strong>Recorded result</strong><span>Pass · 87.5 / 100 · Evaluator notes attached</span></div></div></div><p style="margin-top:12px">Scores are recorded by your team; Qevanto does not infer an evaluation score.</p></article>
        <div><span class="eyebrow">04 · Evaluation and reporting</span><h2>Compare results using criteria your team defines.</h2><p>Create reusable suites and cases with objectives, expected outputs, categories, and assessment criteria. Record results against an agent, workflow version, or execution, then compare the values that were actually supplied.</p><ul class="list-check"><li>Test case and criteria history</li><li>Recorded outcomes, scores, and reviewer notes</li><li>Comparisons across available versions and runs</li><li>Missing scores remain missing instead of being estimated</li></ul></div>
    </div>
</section>

<section class="section section-dark">
    <div class="section-inner split">
        <div><span class="eyebrow" style="color:#45c9bd">05 · Governance and ownership</span><h2>Keep decisions connected to people and changes.</h2><p>Workspace membership, role-based access, and activity history help teams see who changed a profile, workflow, record, or evaluation and when.</p><ul class="list-check"><li>Owner, administrator, engineer, manager, evaluator, and viewer roles</li><li>Workspace-scoped records and permissions</li><li>Reviewable configuration and workflow versions</li><li>Audit history for important changes</li></ul></div>
        <div class="card-grid" style="grid-template-columns:1fr 1fr"><article class="feature-card"><h3>Owned in a workspace</h3><p>Agent, workflow, execution, and evaluation records stay associated with their team.</p></article><article class="feature-card"><h3>Changed with context</h3><p>Version notes explain what a teammate changed and why.</p></article><article class="feature-card"><h3>Reviewed by role</h3><p>Teams can assign work to the people responsible for it.</p></article><article class="feature-card"><h3>Scores inform decisions</h3><p>Recorded results never silently rewrite configurations.</p></article></div>
    </div>
</section>

<section class="section">
    <div class="section-inner">
        <div class="section-heading center"><span class="eyebrow">How Qevanto fits the work</span><h2>Configure → define → record or import → evaluate.</h2><p>Qevanto provides an operating record around your existing AI system. Your team remains in control of execution and evaluation.</p></div>
        <div class="card-grid"><article class="feature-card"><div class="feature-icon">01</div><h3>Configure</h3><p>Document an agent, its responsibilities, references, and configuration version.</p></article><article class="feature-card"><div class="feature-icon">02</div><h3>Define</h3><p>Map the workflow, stages, tasks, owners, and dependencies.</p></article><article class="feature-card"><div class="feature-icon">03</div><h3>Record or import</h3><p>Add run evidence with its source and known outcomes.</p></article><article class="feature-card"><div class="feature-icon">04</div><h3>Evaluate</h3><p>Apply your test cases, capture results, compare, and follow up.</p></article></div>
    </div>
</section>

<section class="section section-soft">
    <div class="section-inner">
        <div class="section-heading"><span class="eyebrow">Built for the people doing the work</span><h2>Shared context for each role around an agent system.</h2><p>Different teams need different views of the same operational picture.</p></div>
        <div class="card-grid"><article class="feature-card"><h3>AI engineers</h3><p>Maintain agent profiles, configuration history, and workflow assignments.</p></article><article class="feature-card"><h3>Platform and AgentOps teams</h3><p>Review workflow ownership, execution evidence, and outstanding issues.</p></article><article class="feature-card"><h3>Evaluators and reviewers</h3><p>Define cases, document criteria, and compare recorded results.</p></article></div>
    </div>
</section>

<section class="section">
    <div class="section-inner">
        <div class="product-tech-heading"><div><span class="eyebrow">Technology context · presentation only</span><h2>NVIDIA's ecosystem around the work.</h2></div><p>These technologies help explain the wider environment Qevanto is designed to document. Each item is context for product positioning; none is integrated, deployed, or called by this application.</p></div>
        <div class="product-tech-showcase">
            <figure class="product-tech-visual">
                <img src="{{ asset('images/qevanto-site-image.webp') }}" alt="An abstract connected system representing the NVIDIA AI ecosystem and Qevanto's human-reviewed records" loading="lazy">
                <figcaption><span>AI infrastructure landscape</span><strong>Execution lives in your stack.<br>Qevanto keeps the record clear.</strong></figcaption>
                <span class="product-tech-stamp" aria-hidden="true">Q</span>
            </figure>
            <div class="product-tech-list" aria-label="NVIDIA technologies in the broader ecosystem">
                <article class="product-tech-item"><span class="product-tech-number">01</span><div><h3>NVIDIA NeMo Agent Toolkit</h3><p>Agent profiling, evaluation, and optimization within NVIDIA's agent development ecosystem.</p></div><span class="product-tech-type">Agent tooling</span></article>
                <article class="product-tech-item"><span class="product-tech-number">02</span><div><h3>NVIDIA Nemotron</h3><p>Open model family for reasoning, language, and agent-related applications.</p></div><span class="product-tech-type">Models</span></article>
                <article class="product-tech-item"><span class="product-tech-number">03</span><div><h3>NVIDIA NIM</h3><p>Inference microservices for deploying and integrating AI models.</p></div><span class="product-tech-type">Inference</span></article>
                <article class="product-tech-item"><span class="product-tech-number">04</span><div><h3>NVIDIA Triton Inference Server</h3><p>Model serving across frameworks and computing environments.</p></div><span class="product-tech-type">Serving</span></article>
                <article class="product-tech-item"><span class="product-tech-number">05</span><div><h3>NVIDIA Dynamo</h3><p>Distributed inference serving for scalable generative AI workloads.</p></div><span class="product-tech-type">Distributed</span></article>
                <div class="product-tech-boundary"><span class="eyebrow">Qevanto today</span><p>Profiles, workflow definitions, team-entered or imported evidence, evaluation records, issues, and governance history.</p></div>
            </div>
        </div>
        <p class="product-tech-disclosure">No NVIDIA SDK integration, model deployment, live inference, or agent orchestration is included in the current product.</p>
    </div>
</section>

<section class="section section-dark">
    <div class="section-inner split">
        <div><span class="eyebrow" style="color:#45c9bd">Current capability and future direction</span><h2>Start with trustworthy records. Extend only when the boundaries are ready.</h2><p>The initial release focuses on configuration history, workflow documentation, recorded execution information, evaluation records, and team governance.</p></div>
        <div class="process-list"><div class="process-row"><div><strong>Available in the initial scope</strong><span>Workspace records, manual/imported evidence, and human-reviewed results</span></div></div><div class="process-row"><div><strong>Potential future work</strong><span>Provider integrations or automated evidence collection after security and product decisions</span></div></div><div class="process-row"><div><strong>Not currently claimed</strong><span>Autonomous execution, model hosting, or live NVIDIA integration</span></div></div></div>
    </div>
</section>

<section class="section"><div class="section-inner"><div class="cta-band"><div><h2>Give your team a clearer operating record.</h2><p>Create a workspace to start documenting the agents and workflows you already own.</p></div><div class="hero-buttons" style="margin:0"><a class="button button-dark" href="{{ route('register') }}">Create a workspace <span aria-hidden="true">→</span></a><a class="button button-light" href="{{ route('contact') }}">Talk with Qevanto</a></div></div></div></section>
@endsection
