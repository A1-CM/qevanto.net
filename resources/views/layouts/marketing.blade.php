<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <style>:root { --qevanto-placeholder-image: url('{{ asset('images/qevanto-site-image.webp') }}'); }</style>
    <meta name="description" content="{{ $description ?? 'A clear operating record for teams building and evaluating AI agents.' }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>{{ $title ?? 'Qevanto — AI operations, made legible' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-shell">
<div class="page-scroll-progress" aria-hidden="true"><span id="page-scroll-progress"></span></div>
<header class="topbar">
    <a class="brand" href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif><span class="brand-mark">q</span>qevanto</a>
    <nav class="nav-links" aria-label="Main navigation">
        <a href="{{ route('product') }}" @class(['is-active' => request()->routeIs('product')]) @if (request()->routeIs('product')) aria-current="page" @endif>Product</a>
        <a href="{{ route('use-cases') }}" @class(['is-active' => request()->routeIs('use-cases')]) @if (request()->routeIs('use-cases')) aria-current="page" @endif>Use cases</a>
        <a href="{{ route('pricing') }}" @class(['is-active' => request()->routeIs('pricing')]) @if (request()->routeIs('pricing')) aria-current="page" @endif>Pricing</a>
        <a href="{{ route('blog.index') }}" @class(['is-active' => request()->routeIs('blog.*')]) @if (request()->routeIs('blog.*')) aria-current="page" @endif>Blog</a>
        <a href="{{ route('contact') }}" @class(['is-active' => request()->routeIs('contact')]) @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
    </nav>
    <div class="nav-actions">
        @auth<a class="button button-light button-sm" href="{{ route('dashboard') }}">Workspace</a>@endauth
        <a class="button button-dark button-sm" href="{{ route('product') }}">Explore product <span aria-hidden="true">→</span></a>
    </div>
    <button class="mobile-menu-toggle" id="mobile-menu-toggle" type="button" aria-controls="mobile-menu" aria-expanded="false" aria-label="Open navigation menu">
        <span aria-hidden="true"></span><span aria-hidden="true"></span>
    </button>
</header>
<div class="mobile-menu" id="mobile-menu" role="dialog" aria-modal="true" aria-labelledby="mobile-menu-title" hidden>
    <div class="mobile-menu-inner">
        <div class="mobile-menu-top">
            <a class="brand mobile-menu-brand" href="{{ route('home') }}"><span class="brand-mark">q</span>qevanto</a>
            <button class="mobile-menu-close" id="mobile-menu-close" type="button" aria-label="Close navigation menu">×</button>
        </div>
        <div class="mobile-menu-intro">
            <div>
                <span class="mobile-menu-eyebrow">Qevanto / Explore</span>
                <h2 id="mobile-menu-title">AI operations,<br>made legible.</h2>
                <p>Everything you need to understand and operate your agent workflows.</p>
            </div>
            <img src="{{ asset('images/qevanto-site-image.webp') }}" alt="Abstract Qevanto artwork">
        </div>
        <nav class="mobile-menu-links" aria-label="Mobile navigation">
            <a href="{{ route('product') }}" @class(['is-active' => request()->routeIs('product')]) @if (request()->routeIs('product')) aria-current="page" @endif><span>01</span>Product<i aria-hidden="true">↗</i></a>
            <a href="{{ route('use-cases') }}" @class(['is-active' => request()->routeIs('use-cases')]) @if (request()->routeIs('use-cases')) aria-current="page" @endif><span>02</span>Use cases<i aria-hidden="true">↗</i></a>
            <a href="{{ route('pricing') }}" @class(['is-active' => request()->routeIs('pricing')]) @if (request()->routeIs('pricing')) aria-current="page" @endif><span>03</span>Pricing<i aria-hidden="true">↗</i></a>
            <a href="{{ route('blog.index') }}" @class(['is-active' => request()->routeIs('blog.*')]) @if (request()->routeIs('blog.*')) aria-current="page" @endif><span>04</span>Field notes<i aria-hidden="true">↗</i></a>
            <a href="{{ route('contact') }}" @class(['is-active' => request()->routeIs('contact')]) @if (request()->routeIs('contact')) aria-current="page" @endif><span>05</span>Contact<i aria-hidden="true">↗</i></a>
        </nav>
        <div class="mobile-menu-actions">
            @auth
                <a class="button button-lime" href="{{ route('dashboard') }}">Open workspace <span aria-hidden="true">→</span></a>
            @else
                <a class="button button-lime" href="{{ route('register') }}">Create a workspace <span aria-hidden="true">→</span></a>
                <a class="mobile-menu-signin" href="{{ route('login') }}">Already have an account? Sign in</a>
            @endauth
        </div>
        <div class="mobile-menu-footer">
            <span>© {{ now()->year }} Qevanto</span>
            <nav aria-label="Policies"><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('terms') }}">Terms</a></nav>
        </div>
    </div>
</div>
@if (session('status'))<div class="alert" style="max-width:1184px;margin:10px auto">{{ session('status') }}</div>@endif
<main>@yield('content')</main>
<footer class="site-footer">
    <div class="footer-inner">
        <div><a class="brand" href="{{ route('home') }}"><span class="brand-mark">q</span>qevanto</a><p class="footer-note">A clearer way to operate AI agents.</p></div>
        <nav class="footer-links" aria-label="Footer navigation"><a href="{{ route('product') }}">Product</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('contact') }}">Contact</a><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('terms') }}">Terms</a></nav>
        <span class="footer-note">© {{ now()->year }} Qevanto</span>
    </div>
</footer>
<x-site-cookie-consent />
<button class="chat-launch" id="chat-launch" aria-label="Open Qevanto assistant" aria-expanded="false" aria-controls="chat-panel"><img class="chat-logo" src="{{ asset('favicon.svg') }}" alt=""></button>
<section class="chat-panel" id="chat-panel" aria-label="Qevanto product assistant" data-endpoint="{{ route('assistant.chat') }}"><div class="chat-head"><img class="chat-logo" src="{{ asset('favicon.svg') }}" alt=""> Qevanto assistant <button type="button" id="chat-close" aria-label="Close assistant">×</button></div><div class="chat-body"><div class="chat-messages" id="chat-messages" aria-live="polite"><p class="chat-bubble chat-bubble-assistant">Hi! Ask me about Qevanto’s product, workflow, or early access.</p><div class="chat-suggestions"><button type="button" data-chat-suggestion="What does Qevanto do?">What does Qevanto do?</button><button type="button" data-chat-suggestion="Does Qevanto run AI agents?">Does it run agents?</button><button type="button" data-chat-suggestion="How can I learn about pricing?">Pricing and access</button></div></div><nav class="chat-links" aria-label="Qevanto pages"><a href="{{ route('product') }}">Product guide</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('contact') }}">Contact the team</a></nav><form id="chat-form"><label class="visually-hidden" for="chat-message">Ask about Qevanto</label><textarea id="chat-message" maxlength="1000" rows="2" placeholder="Ask a question…" required></textarea><button class="button button-dark button-sm" type="submit">Send</button></form><p class="chat-privacy">Public product assistant. Don’t share passwords or workspace data. When enabled, questions are sent to Groq.</p></div></section>
</body>
</html>
