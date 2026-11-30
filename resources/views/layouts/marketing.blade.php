<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description ?? 'A clear operating record for teams building and evaluating AI agents.' }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>{{ $title ?? 'Qevanto — AI operations, made legible' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-shell">
<header class="topbar">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">q</span>qevanto</a>
    <nav class="nav-links" aria-label="Main navigation">
        <a href="{{ route('product') }}">Product</a><a href="{{ route('use-cases') }}">Use cases</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('contact') }}">Contact</a>
    </nav>
    <div class="nav-actions">
        @auth<a class="button button-light button-sm" href="{{ route('dashboard') }}">Workspace</a>@endauth
        <a class="button button-dark button-sm" href="{{ route('product') }}">Explore product <span aria-hidden="true">→</span></a>
    </div>
</header>
@if (session('status'))<div class="alert" style="max-width:1184px;margin:10px auto">{{ session('status') }}</div>@endif
<main>@yield('content')</main>
<footer class="site-footer">
    <div class="footer-inner">
        <div><a class="brand" href="{{ route('home') }}"><span class="brand-mark">q</span>qevanto</a><p class="footer-note">A clearer way to operate AI agents.</p></div>
        <nav class="footer-links" aria-label="Footer navigation"><a href="{{ route('product') }}">Product</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('contact') }}">Contact</a><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('terms') }}">Terms</a><a href="{{ route('cookie-preferences') }}">Cookie preferences</a></nav>
        <span class="footer-note">© {{ now()->year }} Qevanto</span>
    </div>
</footer>
<aside class="consent" id="consent-banner" aria-label="Cookie preferences">
    <strong>Your privacy choices</strong><p>Essential storage keeps sign-in and security working. Optional analytics stay off unless you allow them.</p>
    <div class="consent-actions"><button class="button button-dark button-sm" data-consent="essential">Essential only</button><button class="button button-light button-sm" data-consent="all">Allow analytics</button></div>
</aside>
<button class="chat-launch" id="chat-launch" aria-label="Open Qevanto assistant" aria-expanded="false" aria-controls="chat-panel"><img class="chat-logo" src="{{ asset('favicon.svg') }}" alt=""></button>
<section class="chat-panel" id="chat-panel" aria-label="Qevanto product assistant" data-endpoint="{{ route('assistant.chat') }}"><div class="chat-head"><img class="chat-logo" src="{{ asset('favicon.svg') }}" alt=""> Qevanto assistant <button type="button" id="chat-close" aria-label="Close assistant">×</button></div><div class="chat-body"><div class="chat-messages" id="chat-messages" aria-live="polite"><p class="chat-bubble chat-bubble-assistant">Hi! Ask me about Qevanto’s product, workflow, or early access.</p><div class="chat-suggestions"><button type="button" data-chat-suggestion="What does Qevanto do?">What does Qevanto do?</button><button type="button" data-chat-suggestion="Does Qevanto run AI agents?">Does it run agents?</button><button type="button" data-chat-suggestion="How can I learn about pricing?">Pricing and access</button></div></div><nav class="chat-links" aria-label="Qevanto pages"><a href="{{ route('product') }}">Product guide</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('contact') }}">Contact the team</a></nav><form id="chat-form"><label class="visually-hidden" for="chat-message">Ask about Qevanto</label><textarea id="chat-message" maxlength="1000" rows="2" placeholder="Ask a question…" required></textarea><button class="button button-dark button-sm" type="submit">Send</button></form><p class="chat-privacy">Public product assistant. Don’t share passwords or workspace data. When enabled, questions are sent to Groq.</p></div></section>
</body>
</html>
