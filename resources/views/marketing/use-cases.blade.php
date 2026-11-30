@extends('layouts.marketing', ['title' => 'Use cases — Qevanto'])
@section('content')
<section class="page-hero"><span class="eyebrow">Use cases</span><h1>For the people who make AI work responsibly.</h1><p>Qevanto gives each role a shared, reviewable operating picture—without asking teams to replace the systems that run their agents.</p></section>
<section class="section section-soft"><div class="section-inner"><div class="card-grid">
<article class="feature-card"><div class="feature-icon">⌘</div><h3>AI engineering teams</h3><p>Track agent purpose, capability, configuration references, version history, workflow assignments, and the evidence behind changes.</p><ul class="list-check"><li>Agent inventory and change history</li><li>Workflow context beside the agent</li><li>Recorded run and evaluation references</li></ul></article>
<article class="feature-card"><div class="feature-icon">⌁</div><h3>Workflow managers</h3><p>Make handoffs understandable across people and agents. Document stages, dependencies, conditions, and follow-up in one view.</p><ul class="list-check"><li>Workflow definitions and versions</li><li>Task ownership and dependencies</li><li>Issues tied to recorded work</li></ul></article>
<article class="feature-card"><div class="feature-icon">◉</div><h3>Evaluators & governance</h3><p>Keep evaluation cases and criteria explicit, compare available recorded results, and distinguish actual evidence from what is missing.</p><ul class="list-check"><li>Suites, cases, and criteria</li><li>Results with transparent context</li><li>Activity and audit history</li></ul></article>
</div></div></section>
<section class="section"><div class="section-inner"><div class="cta-band"><div><h2>Build the shared view your team is missing.</h2><p>See how the Qevanto product can support the roles and workflow you have in mind.</p></div><a class="button button-dark" href="{{ route('product') }}">Explore the product →</a></div></div></section>
@endsection
