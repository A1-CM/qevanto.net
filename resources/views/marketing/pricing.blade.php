@extends('layouts.marketing', ['title' => 'Pricing — Qevanto'])
@section('content')
<section class="page-hero"><span class="eyebrow">Pricing & access</span><h1>Start with the right workspace.</h1><p>Indicative USD pricing for teams that want a clear operating record around their AI work. Plans and checkout are still in early access, so no payment is collected through this site.</p></section>
<figure class="page-image"><img src="{{ asset('images/qevanto-site-image.webp') }}" alt="A shared visual placeholder for the Qevanto workspace" loading="lazy"></figure>
<section class="section section-soft"><div class="section-inner">
<div class="billing-toggle" role="group" aria-label="Billing interval">
    <button type="button" data-billing-period="monthly" aria-pressed="true">Monthly</button>
    <button type="button" data-billing-period="annual" aria-pressed="false">Annual</button>
    <span>Prices are per workspace. Annual billing saves two months.</span>
</div>
<div class="pricing-grid">
<article class="price-card"><span class="eyebrow">For exploration</span><h3>Starter</h3><p>A free workspace for exploring Qevanto and recording your first agent workflows.</p><div class="price-value">$0 <small>/ month</small></div><ul><li>Workspace and member roles</li><li>Agent and workflow records</li><li>Manual or imported run evidence</li><li>Evaluation and issue tracking</li></ul><a class="button button-light" href="{{ route('register') }}">Create a free workspace</a></article>
<article class="price-card featured"><span class="eyebrow">For growing teams</span><h3>Team</h3><p>A proposed team plan for a repeatable review and governance practice.</p><div class="price-value"><strong data-plan-price data-monthly="$29" data-annual="$290">$29</strong> <small data-plan-period>/ month</small></div><small class="billing-note" data-billing-label>Per workspace. Indicative price; paid checkout is not active.</small><ul><li>Agent and workflow records</li><li>Team collaboration and role-based access</li><li>Execution evidence and evaluation records</li><li>Issue follow-up and activity history</li></ul><a class="button button-dark" href="{{ route('contact', ['plan' => 'team']) }}">Request Team access</a></article>
<article class="price-card"><span class="eyebrow">For larger organizations</span><h3>Enterprise</h3><p>Discuss organization requirements, commercial terms, and future product needs.</p><div class="price-value">Custom</div><ul><li>Workspace and governance review</li><li>Security and access discussion</li><li>Requirements and integration planning</li><li>Written terms before any purchase</li></ul><a class="button button-light" href="{{ route('contact', ['plan' => 'enterprise']) }}">Contact our team</a></article>
</div><p class="pricing-disclosure">Indicative Team pricing is $29 per workspace per month or $290 per year. Plan limits, tax treatment, cancellation terms, and paid checkout are not configured yet. Request access to discuss a plan; no charge starts from using the current early-access workspace.</p>
<section class="pricing-faq" aria-labelledby="pricing-faq-title"><div class="section-heading center"><span class="eyebrow">Frequently asked questions</span><h2 id="pricing-faq-title">Clear answers before you choose.</h2></div>
    <details><summary>Can I pay monthly or annually today?</summary><p>Not yet. The Team plan is shown at an indicative $29 per month or $290 per year, but paid billing is not active. The team will confirm plan terms before any charge is offered.</p></details>
    <details><summary>Can I use a card or start a paid checkout?</summary><p>No. A payment provider and hosted checkout have not been configured. The Team and Enterprise buttons open a prefilled request so the team can discuss access; no payment is collected here.</p></details>
    <details><summary>What does Qevanto do with my AI agents?</summary><p>Qevanto stores team-managed agent and workflow records and records or imports evidence. It does not execute agents or connect to model providers in the current release.</p></details>
    <details><summary>What happens to my workspace if plan details change?</summary><p>Plan entitlements and any subscription lifecycle will be explained before paid plans are introduced. No paid upgrade or renewal is active now.</p></details>
</section></div></section>
@endsection
