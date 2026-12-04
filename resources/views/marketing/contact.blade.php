@extends('layouts.marketing', ['title' => 'Contact Qevanto', 'description' => 'Talk with the Qevanto team about AI operations, team access, and early access.'])
@section('content')
<section class="contact-layout">
    <div class="contact-intro">
        <span class="eyebrow"><span class="eyebrow-dot"></span> Contact the team</span>
        <h1>Let's talk about the work around your AI systems.</h1>
        <p>Tell us what your team is building, what is hard to keep track of, or which parts of an agent workflow are difficult to review. We can help you understand where Qevanto fits and what is currently available.</p>
        <figure class="contact-image"><img src="{{ asset('images/qevanto-site-image.webp') }}" alt="Connected stages representing an AI workflow and its review record" loading="lazy"></figure>
        <div class="contact-topic-grid" aria-label="Topics to discuss">
            <article><strong>Product overview</strong><span>Agent profiles, workflow definitions, and review records</span></article>
            <article><strong>Team access</strong><span>Workspace roles, collaboration, and early access</span></article>
            <article><strong>Organization needs</strong><span>Governance, security questions, and future planning</span></article>
        </div>
        <a class="contact-support-link" href="mailto:{{ config('services.contact.support_email', 'support@qevanto.net') }}"><span>Support email</span><strong>{{ config('services.contact.support_email', 'support@qevanto.net') }}</strong><i aria-hidden="true">↗</i></a>
        <section class="contact-offices" aria-labelledby="contact-offices-title">
            <div class="contact-offices-heading"><span class="eyebrow">Find us</span><h2 id="contact-offices-title">Company offices</h2></div>
            <article class="contact-office-card">
                <span class="contact-office-region">Sri Lanka</span>
                <strong>Mannar office</strong>
                <span class="contact-office-entity">Qevanto Technologies (Pvt) Ltd</span>
                <address>38, Hospital Street<br>Mannar, Northern Province<br>Sri Lanka</address>
                <a href="tel:+94785295033">+94 78 529 5033</a>
            </article>
            <article class="contact-office-card">
                <span class="contact-office-region">United States</span>
                <strong>Los Angeles office</strong>
                <span class="contact-office-entity">Qevanto Technologies Inc.</span>
                <address>555 West Fifth Street<br>Los Angeles, CA 90013<br>USA</address>
                <a href="tel:+16062190553">+1 606 219 0553</a>
            </article>
        </section>
        <p class="contact-privacy-note">Please leave passwords, API keys, and private customer data out of your message. We use the details you submit to respond to this request.</p>
    </div>
    <div class="form-card contact-form-card">
        <h2>Send a message</h2>
        <p>Share a little context and choose the topic that best matches your question.</p>
        @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
        <form method="post" action="{{ route('contact.store') }}">@csrf
            <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name') }}" required autocomplete="name">@error('name')<div class="form-error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="email">Work email</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">@error('email')<div class="form-error">{{ $message }}</div>@enderror</div>
            <div class="field"><label for="company">Company <span style="font-weight:400;color:#687d8f">(optional)</span></label><input id="company" name="company" value="{{ old('company') }}" autocomplete="organization"></div>
            <div class="field"><label for="topic">What would you like to discuss?</label><select id="topic" name="topic"><option value="">Choose a topic</option>@foreach(['Product overview', 'Pricing and plans', 'Team access', 'Enterprise needs', 'Partnership', 'Other'] as $topic)<option @selected(old('topic', request()->query('plan') === 'team' ? 'Pricing and plans' : (request()->query('plan') === 'enterprise' ? 'Enterprise needs' : '')) === $topic)>{{ $topic }}</option>@endforeach</select></div>
            <div class="field"><label for="message">Message</label><textarea id="message" name="message" placeholder="What are you trying to understand or improve?" required>{{ old('message', request()->query('plan') === 'team' ? 'I am interested in the Team plan at $29 per workspace per month or $290 per year.' : (request()->query('plan') === 'enterprise' ? 'I would like to discuss Enterprise pricing and requirements.' : '')) }}</textarea>@error('message')<div class="form-error">{{ $message }}</div>@enderror</div>
            <div style="position:absolute;left:-10000px" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
            @if(config('services.turnstile.site_key'))
                <div class="field"><div class="cf-turnstile" data-sitekey="{{ config('services.turnstile.site_key') }}" data-theme="light"></div>@error('cf-turnstile-response')<div class="form-error">{{ $message }}</div>@enderror</div>
                <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
            @endif
            <button class="button button-dark" type="submit" style="width:100%">Send message <span aria-hidden="true">→</span></button>
        </form>
    </div>
</section>
<section class="section section-soft"><div class="section-inner contact-faq">
    <div class="section-heading center"><span class="eyebrow">Before you write</span><h2>A few useful details make the conversation easier.</h2><p>Qevanto is in early access, and some commercial and integration details are still being finalized.</p></div>
    <details><summary>What information should I include?</summary><p>A short description of your team, the kind of agent workflow you are documenting, and the review or handoff that is difficult today is a helpful start. You can also mention which records you need to relate, such as agent versions, workflow tasks, runs, or evaluation cases.</p></details>
    <details><summary>Can I request a provider or runtime integration?</summary><p>Yes. Describe the system and the evidence you would want to bring into Qevanto. Integrations are not included in the current release, so a request is a product discussion rather than a promise of availability.</p></details>
    <details><summary>Can I start a paid plan from this page?</summary><p>No. Paid checkout is not configured. Use the form to discuss early access or organization requirements; no payment is collected here.</p></details>
</div></section>
@endsection
