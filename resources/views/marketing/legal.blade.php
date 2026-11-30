@extends('layouts.marketing', ['title' => $title.' — Qevanto'])
@section('content')
<section class="page-hero">
    <span class="eyebrow">Qevanto</span>
    <h1>{{ $title }}</h1>
    <p>{{ $intro }}</p>
</section>

<section class="page-content">
    @if($title === 'Privacy notice')
        <h2>Information handled by Qevanto</h2>
        <p>Account data includes your name and email address. If you use Google sign-in, Qevanto receives your Google account identifier and may store the name and avatar URL returned by Google.</p>
        <p>Workspace data includes agent profiles and versions, workflow definitions, execution records, evaluation cases and results, issues, team membership, and activity history. Selected workspace and team changes also record the acting user and request IP address for audit purposes.</p>
        <p>Contact requests include the name and email you submit, plus the optional company, topic, and message fields. A configured business inbox receives a notification; submissions are removed after the configured retention period, which defaults to 180 days.</p>

        <h2>Third-party services</h2>
        <p>Google processes sign-in when you choose Google login. Cloudflare Turnstile receives form verification data, including the submitted challenge token and visitor IP address, to help screen contact requests.</p>
        <p>When the public product assistant is configured with Groq, Qevanto sends the current question and approved product instructions to Groq to generate an answer. Qevanto does not send chat history or private workspace records to the assistant, and the application does not save assistant transcripts.</p>
        <p>Qevanto also relies on its configured hosting and email services to operate the website and deliver contact notifications. Their handling of data is governed by their respective terms and privacy notices.</p>

        <h2>Browser storage</h2>
        <p>Essential session and security storage supports sign-in and form protection. Cookie preferences are saved in this browser's local storage. Optional analytics are not currently installed, so choosing that preference does not load an analytics service.</p>

        <h2>Access and retention</h2>
        <p>Workspace records are available to authorized members according to their workspace roles. Contact submissions are scheduled for pruning after the configured period, which defaults to 180 days; production cleanup depends on the cPanel scheduler being enabled. The current release does not provide self-service account or workspace deletion, and a separate retention schedule for account, workspace, and audit records has not yet been published.</p>

        <h2>Questions</h2>
        <p>For questions about information handled by the current service, use the <a href="{{ route('contact') }}">contact form</a>. The legal entity, jurisdiction-specific wording, and final production retention policy still need confirmation before launch.</p>
    @else
        <h2>Current product scope</h2>
        <p>Qevanto helps teams organize agent profiles, workflow definitions, recorded executions, evaluation results, issues, and activity history. Execution records are entered manually or imported. Qevanto does not execute customer agents, deploy models, or autonomously orchestrate workloads.</p>
        <p>The public product assistant is a separate site feature. When configured, it sends the visitor's current question to Groq. It does not access workspace data. NVIDIA technologies shown on the product page are technical positioning only, not implemented integrations.</p>

        <h2>Accounts and workspace use</h2>
        <p>Keep your account credentials secure, invite only people authorized to access your workspace, and use workspace roles to limit changes. You are responsible for ensuring that information you enter or import is appropriate for your use of the service. Do not store API keys or other credentials in agent configuration notes.</p>

        <h2>Recorded evaluations</h2>
        <p>Evaluation scores and outcomes are records entered by your team. They are not independent verification of an agent, a guarantee of performance, or an automatic change to your systems.</p>

        <h2>Early access and paid plans</h2>
        <p>Paid checkout is not configured. Plan limits, billing intervals, currencies, cancellation terms, payment provider, contracting entity, and governing jurisdiction are not finalized. No paid subscription will be offered through this site until those terms are presented.</p>

        <h2>Contact and final terms</h2>
        <p>Use the <a href="{{ route('contact') }}">contact form</a> for questions about current early access. These initial use terms describe the product's present behavior; final contractual terms require confirmation of the legal entity and applicable markets.</p>
    @endif
</section>
@endsection
