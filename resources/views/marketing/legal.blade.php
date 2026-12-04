@extends('layouts.marketing', ['title' => $title.' — Qevanto'])
@section('content')
<section class="page-hero">
    <span class="eyebrow">Qevanto</span>
    <h1>{{ $title }}</h1>
    <p>{{ $intro }}</p>
</section>
<figure class="page-image"><img src="{{ asset('images/qevanto-site-image.webp') }}" alt="A shared visual placeholder for Qevanto policies" loading="lazy"></figure>

<section class="page-content">
    @if($title === 'Privacy notice')
        <h2>Information handled by Qevanto</h2>
        <p>Account data includes your name and email address. If you use Google sign-in, Qevanto receives your Google account identifier and may store the name and avatar URL returned by Google.</p>
        <p>Workspace data includes agent profiles and versions, workflow definitions, execution records, evaluation cases and results, issues, team membership, and activity history. Selected workspace and team changes also record the acting user and request IP address for audit purposes.</p>
        <p>Contact requests include the name and email you submit, plus the optional company, topic, and message fields. A configured business inbox receives a notification; submissions are removed after the configured retention period, which defaults to 180 days.</p>

        <p>Information is used to provide the account, workspace, and public site features you choose to use; protect forms and account sessions; maintain activity history; and respond to support requests. Workspace records are visible to members who have access under the workspace roles configured by its administrators. Avoid entering secrets, credentials, or personal information that your team does not need for its operating records.</p>
        <p>The public pages load the Inter typeface from Google Fonts; the font request may expose standard connection information such as the visitor IP address to that provider. A system-font fallback remains available if the external font cannot be loaded.</p>
        <p>Google sign-in is optional. If you do not use it, the site uses the account details submitted through its normal registration flow. Contact form fields are used to respond to the request and route it to the configured business inbox. The site does not currently sell submitted information or use a third-party advertising profile.</p>

        <h2>Third-party services</h2>
        <p>Google processes sign-in when you choose Google login. Cloudflare Turnstile receives form verification data, including the submitted challenge token and visitor IP address, to help screen contact requests.</p>
        <p>When the public product assistant is configured with Groq, Qevanto sends the current question and approved product instructions to Groq to generate an answer. Qevanto does not send chat history or private workspace records to the assistant, and the application does not save assistant transcripts.</p>
        <p>Qevanto also relies on its configured hosting and email services to operate the website and deliver contact notifications. Their handling of data is governed by their respective terms and privacy notices.</p>

        <p>External providers may process information in accordance with their own services and policies. Qevanto's current configuration does not include a customer runtime connection, model provider integration, or automatic collection of agent execution data. If these capabilities are introduced, the relevant data flows should be described before they are enabled.</p>

        <h2>Browser storage</h2>
        <p>Essential session and security storage supports sign-in and form protection. Cookie preferences are saved in this browser's local storage. Optional analytics are not currently installed, so choosing that preference does not load an analytics service.</p>

        <p>The cookie preference choice is stored in local storage in the browser where it was selected. It is not a server-side account setting and may need to be selected again in another browser or after browser storage is cleared. Essential session and security cookies are used to support the requested site features; optional analytics are not installed at this time.</p>

        <h2>Access and retention</h2>
        <p>Workspace records are available to authorized members according to their workspace roles. Contact submissions are scheduled for pruning after the configured period, which defaults to 180 days; production cleanup depends on the cPanel scheduler being enabled. The current release does not provide self-service account or workspace deletion, and a separate retention schedule for account, workspace, and audit records has not yet been published.</p>

        <p>Qevanto applies access controls within workspaces and retains activity information to support accountability. The current application does not offer self-service deletion for accounts or workspaces. If a deletion or access request is needed, contact the team so it can be reviewed against the current operational process.</p>

        <h2>Questions</h2>
        <p>For questions about information handled by the current service, use the <a href="{{ route('contact') }}">contact form</a>. The legal entity, jurisdiction-specific wording, and final production retention policy still need confirmation before launch.</p>
    @else
        <h2>Current product scope</h2>
        <p>Qevanto helps teams organize agent profiles, workflow definitions, recorded executions, evaluation results, issues, and activity history. Execution records are entered manually or imported. Qevanto does not execute customer agents, deploy models, or autonomously orchestrate workloads.</p>
        <p>The public product assistant is a separate site feature. When configured, it sends the visitor's current question to Groq. It does not access workspace data. NVIDIA technologies shown on the product page are technical positioning only, not implemented integrations.</p>

        <h2>Accounts and workspace use</h2>
        <p>Keep your account credentials secure, invite only people authorized to access your workspace, and use workspace roles to limit changes. You are responsible for ensuring that information you enter or import is appropriate for your use of the service. Do not store API keys or other credentials in agent configuration notes.</p>

        <p>Use of the service should be limited to lawful and authorized purposes. Workspace administrators are responsible for inviting appropriate members, maintaining access, and reviewing imported records. Members should not use the service to store credentials or information they are not permitted to share with their workspace.</p>

        <h2>Recorded evaluations</h2>
        <p>Evaluation scores and outcomes are records entered by your team. They are not independent verification of an agent, a guarantee of performance, or an automatic change to your systems.</p>

        <p>The service may be updated as the product develops. Features can change during early access, and any pilot or preview capability should be treated as subject to the scope communicated for that access. Keep copies of information your team needs outside the service according to your own retention and recovery practices.</p>

        <h2>Early access and paid plans</h2>
        <p>The pricing page currently shows indicative USD pricing of $29 per workspace per month or $290 per year for the Team plan, with custom Enterprise pricing. These figures are proposals for early access discussion, not an offer to charge through this site. Paid checkout, a payment provider, subscription billing, plan limits, tax treatment, cancellation terms, and final contracting and governing details are not active. No payment is collected from the current workspace registration or plan request flow.</p>

        <h2>Contact and final terms</h2>
        <p>Use the <a href="{{ route('contact') }}">contact form</a> for questions about current early access. These initial use terms describe the product's present behavior; final contractual terms require confirmation of the legal entity and applicable markets.</p>
    @endif
</section>
@endsection
