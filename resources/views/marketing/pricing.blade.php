@extends('layouts.marketing', ['title' => 'Pricing — Qevanto'])
@section('content')
<section class="page-hero"><span class="eyebrow">Pricing & access</span><h1>Start with the right workspace.</h1><p>Qevanto is opening with a workspace-first product. We're finalizing plan limits and billing details, so we won't publish made-up prices or send you to an inactive checkout.</p></section>
<figure class="page-image"><img src="{{ asset('images/qevanto-site-image.webp') }}" alt="A shared visual placeholder for the Qevanto workspace" loading="lazy"></figure>
<section class="section section-soft"><div class="section-inner">
<div class="billing-toggle" role="group" aria-label="Billing interval">
    <button type="button" data-billing-period="monthly" aria-pressed="true">Monthly</button>
    <button type="button" data-billing-period="annual" aria-pressed="false">Annual</button>
    <span>Compare intended billing intervals. Prices and checkout are not live.</span>
</div>
<div class="pricing-grid">
<article class="price-card"><span class="eyebrow">For exploration</span><h3>Starter</h3><p>Get your team and first operating records into one place.</p><div class="price-value">Early access</div><small class="billing-note" data-billing-label>Monthly billing details will be announced before checkout.</small><ul><li>Workspace and member roles</li><li>Agent and workflow records</li><li>Manual or imported run evidence</li><li>Evaluation and issue tracking</li></ul><a class="button button-light" href="{{ route('product') }}">Explore the product</a></article>
<article class="price-card featured"><span class="eyebrow">For growing teams</span><h3>Team</h3><p>For teams building a repeatable review and governance practice.</p><div class="price-value">Plan details soon</div><small class="billing-note" data-billing-label>Monthly billing details will be announced before checkout.</small><ul><li>Everything in Starter</li><li>Expanded collaboration</li><li>Evaluation comparisons</li><li>Audit and governance views</li></ul><a class="button button-dark" href="{{ route('contact') }}">Discuss team access</a></article>
<article class="price-card"><span class="eyebrow">For larger organizations</span><h3>Enterprise</h3><p>Talk with us about your security, deployment, and governance needs.</p><div class="price-value">Talk to us</div><ul><li>Workspace requirements review</li><li>Role and access discussion</li><li>Integration roadmap planning</li><li>Commercial terms before purchase</li></ul><a class="button button-light" href="{{ route('contact') }}">Contact our team</a></article>
</div><p class="pricing-disclosure">No payment provider or recurring charge is configured yet. Paid checkout will be enabled after plan limits, billing terms, supported markets, contracting entity, and provider setup are confirmed.</p>
<section class="pricing-faq" aria-labelledby="pricing-faq-title"><div class="section-heading center"><span class="eyebrow">Frequently asked questions</span><h2 id="pricing-faq-title">Clear answers before you choose.</h2></div>
    <details><summary>Can I pay monthly or annually today?</summary><p>Not yet. The toggle previews the billing intervals under consideration. Final prices, plan limits, and terms will be published before payment is enabled.</p></details>
    <details><summary>Can I use a card or start a paid checkout?</summary><p>No. A payment provider and hosted checkout have not been configured. Contact the team to discuss early access; no payment is collected through this site.</p></details>
    <details><summary>What does Qevanto do with my AI agents?</summary><p>Qevanto stores team-managed agent and workflow records and records or imports evidence. It does not execute agents or connect to model providers in the current release.</p></details>
    <details><summary>What happens to my workspace if plan details change?</summary><p>Plan entitlements and any subscription lifecycle will be explained before paid plans are introduced. No paid upgrade or renewal is active now.</p></details>
</section></div></section>
@endsection
