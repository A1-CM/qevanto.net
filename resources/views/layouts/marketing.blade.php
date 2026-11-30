<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description ?? 'A clear operating record for teams building and evaluating AI agents.' }}">
    <title>{{ $title ?? 'Qevanto — AI operations, made legible' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="site-shell">
<header class="topbar">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">q</span>qevanto</a>
    <nav class="nav-links" aria-label="Main navigation">
        <a href="{{ route('product') }}">Product</a><a href="{{ route('use-cases') }}">Use cases</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('blog.index') }}">Resources</a>
    </nav>
    <div class="nav-actions">
        @auth<a class="button button-light button-sm" href="{{ route('dashboard') }}">Workspace</a>@else<a class="button button-light button-sm" href="{{ route('login') }}">Sign in</a>@endauth
        <a class="button button-dark button-sm" href="{{ route('contact') }}">Talk to our team <span aria-hidden="true">↗</span></a>
    </div>
</header>
@if (session('status'))<div class="alert" style="max-width:1184px;margin:10px auto">{{ session('status') }}</div>@endif
<main>@yield('content')</main>
<footer class="site-footer">
    <div class="footer-inner">
        <div><a class="brand" href="{{ route('home') }}"><span class="brand-mark">q</span>qevanto</a><p class="footer-note">A clearer way to operate AI agents.</p></div>
        <nav class="footer-links" aria-label="Footer navigation"><a href="{{ route('product') }}">Product</a><a href="{{ route('pricing') }}">Pricing</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('contact') }}">Contact</a><a href="{{ route('privacy') }}">Privacy</a><a href="{{ route('terms') }}">Terms</a><a href="#" data-cookie-settings>Cookie settings</a></nav>
        <span class="footer-note">© {{ now()->year }} Qevanto</span>
    </div>
</footer>
<aside class="consent" id="consent-banner" aria-label="Cookie preferences">
    <strong>Your privacy choices</strong><p>Essential storage keeps sign-in and security working. Optional analytics stay off unless you allow them.</p>
    <div class="consent-actions"><button class="button button-dark button-sm" data-consent="essential">Essential only</button><button class="button button-light button-sm" data-consent="all">Allow analytics</button></div>
</aside>
<button class="chat-launch" id="chat-launch" aria-label="Open Qevanto help">✳</button>
<section class="chat-panel" id="chat-panel" aria-label="Qevanto product guide"><div class="chat-head">Qevanto guide <span style="float:right">Here to help</span></div><div class="chat-body"><p>Hi! I can point you to the right part of Qevanto. What would you like to explore?</p><a href="{{ route('product') }}">How does agent operations work?</a><a href="{{ route('pricing') }}">Plans and early access</a><a href="{{ route('use-cases') }}">Who is Qevanto for?</a><a href="{{ route('contact') }}">Talk to the team</a></div></section>
</body>
</html>
