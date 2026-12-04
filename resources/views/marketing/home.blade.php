@extends('layouts.marketing', ['title' => 'Qevanto — AI operations, made legible', 'description' => 'Bring agent configurations, workflows, recorded runs, and evaluation evidence into one operating workspace.'])

@section('content')
<section class="hero">
    <div class="hero-grid">
        <div><span class="eyebrow"><span class="eyebrow-dot"></span> Agent operations workspace</span>
            <h1>Qevanto Weave makes every agent workflow easier to understand.</h1>
            <p class="hero-copy">Qevanto gives your team one clear place to document agents, map how work moves, record what happened, and evaluate results with evidence.</p>
            <div class="hero-buttons"><a class="button button-dark" href="{{ route('product') }}">Explore Qevanto Weave <span>→</span></a><a class="button button-light" href="{{ route('contact') }}">Talk to our team</a></div>
            <p class="hero-note">Designed for human oversight. Execution records are manual or imported.</p>
        </div>
        <figure class="hero-image">
            <img src="{{ asset('images/qevanto-site-image.webp') }}" alt="A tactile map of configuration, workflow records, and review evidence connected together">
            <figcaption><span>Configure</span><span aria-hidden="true">→</span><span>Record</span><span aria-hidden="true">→</span><span>Review</span></figcaption>
        </figure>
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
<section class="section section-dark"><div class="section-inner split">
    <div><span class="eyebrow" style="color:#45c9bd">A clearer operating record</span><h2>Bring the context around your AI work into one reviewable place.</h2><p>Agent profiles, workflow definitions, execution notes, and evaluation results often live in separate tools. Qevanto gives teams a shared place to connect those records so they can see what was intended, what someone reported, and which questions still need an owner.</p><p>The workspace sits beside the systems that run your agents. Your team keeps control of deployment, execution, and evaluation while Qevanto makes the surrounding history easier to follow.</p></div>
    <div class="feature-card section-dark-card"><span class="eyebrow">The record stays human-readable</span><h3>Source, owner, version, and evidence stay in view.</h3><ul class="list-check"><li>See who recorded a change and why</li><li>Keep manual and imported evidence distinct</li><li>Leave unknown values visibly unknown</li><li>Link follow-up to the record that raised it</li></ul></div>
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
<section class="section section-soft"><div class="section-inner">
    <div class="section-heading center"><span class="eyebrow">More than a list of agents</span><h2>Context becomes useful when the pieces connect.</h2><p>Qevanto is designed around the questions teams ask during a review, not around a single dashboard metric.</p></div>
    <div class="card-grid">
        <article class="feature-card"><div class="feature-icon">01</div><h3>Follow a change</h3><p>Read the version note, see who recorded it, and connect that configuration to the workflow definitions that reference the agent.</p></article>
        <article class="feature-card"><div class="feature-icon">02</div><h3>Understand a result</h3><p>Keep the source, date, workflow version, evaluation case, and reviewer notes close to the outcome being discussed.</p></article>
        <article class="feature-card"><div class="feature-icon">03</div><h3>Keep a useful next step</h3><p>Turn a failure or review question into an issue with a status and follow-up owner, without letting a score change system configuration.</p></article>
    </div>
</div></section>
<section class="section"><div class="section-inner split">
    <div><span class="eyebrow">A practical operating loop</span><h2>Every useful improvement starts with a traceable record.</h2><p>Qevanto Weave helps teams agree on what was configured, what should happen, what did happen, and what the evidence says.</p><ul class="list-check"><li>Keep agent and workflow versions in view</li><li>Record execution evidence manually or by import</li><li>Compare evaluation results across versions</li><li>Capture issues, ownership, and next steps</li></ul><a class="button button-dark" href="{{ route('product') }}">See Qevanto Weave →</a></div>
    <figure class="home-flow-visual">
        <img src="{{ asset('images/qevanto-site-image.webp') }}" alt="Four linked stages represent agent configuration, workflow design, recorded execution, and evaluation" loading="lazy">
        <figcaption>
            <div class="home-flow-caption"><span class="eyebrow">One connected operating loop</span><strong>Keep the handoff and its evidence together.</strong></div>
            <ol class="home-flow-steps"><li><span>01</span>Configure</li><li><span>02</span>Define</li><li><span>03</span>Record</li><li><span>04</span>Evaluate</li></ol>
        </figcaption>
    </figure>
</div></section>
@if($testimonials->isNotEmpty())<section class="section section-soft"><div class="section-inner"><div class="section-heading"><span class="eyebrow">From the community</span><h2>Teams building with more clarity.</h2></div><div class="quote-grid">@foreach($testimonials as $testimonial)<article class="quote-card"><blockquote>“{{ $testimonial->quote }}”</blockquote><p><strong>{{ $testimonial->name }}</strong>@if($testimonial->role), {{ $testimonial->role }}@endif @if($testimonial->company), {{ $testimonial->company }}@endif</p></article>@endforeach</div></div></section>@endif
<section class="section section-soft"><div class="section-inner split"><div><span class="eyebrow">Technology context</span><h2>Built for the AgentOps landscape, with honest boundaries.</h2><p>Qevanto is designed to sit beside the tools that teams already use to build and run AI systems. The initial product focuses on the operating record around those systems: profiles, workflow definitions, reported execution evidence, evaluation results, and human decisions.</p><p>The Qevanto Weave guide names relevant NVIDIA SDKs and technologies as ecosystem context. Those mentions describe where Qevanto may fit conceptually; they do not signal a current SDK integration, provider connection, model deployment, or inference service.</p><a class="button button-light" href="{{ route('product') }}">See Qevanto Weave and its technology context →</a></div><div class="feature-card"><span class="eyebrow">Qevanto today</span><h3>Keep systems separate. Keep decisions connected.</h3><p>Document how your team works without implying that Qevanto executes or observes a runtime it is not connected to. Review the source of every run record and the criteria behind every evaluation.</p></div></div></section>
<section class="section"><div class="section-inner">
    <div class="section-heading center"><span class="eyebrow">Frequently asked</span><h2>Clear answers for a new operating layer.</h2><p>Start with the boundaries of the product and the information your team can record.</p></div>
    <div class="home-faq">
        <details><summary>Does Qevanto run or orchestrate AI agents?</summary><p>No. Qevanto stores configurations and workflow definitions and organizes evidence that your team enters or imports. Execution remains in the systems your team already uses.</p></details>
        <details><summary>Can we connect our existing workflow and evaluation tools?</summary><p>Provider and runtime integrations are not part of the initial release. Teams can record information manually or import supported execution evidence, while the product roadmap is reviewed separately.</p></details>
        <details><summary>What should we explore first?</summary><p>Start with the <a href="{{ route('product') }}">Qevanto Weave guide</a> to see how agent profiles, workflow definitions, run records, and evaluation reviews fit together.</p></details>
    </div>
</div></section>
<section class="section"><div class="section-inner"><div class="cta-band"><div><h2>Bring your AI operations into focus.</h2><p>See how a shared operating record can support the work your team already does.</p></div><a class="button button-dark" href="{{ route('product') }}">Explore Qevanto Weave →</a></div></div></section>
@endsection
