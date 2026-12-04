<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>:root { --qevanto-placeholder-image: url('{{ asset('images/qevanto-site-image.webp') }}'); }</style>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>{{ $title ?? 'Workspace — Qevanto' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="page-scroll-progress" aria-hidden="true"><span id="page-scroll-progress"></span></div>
    <div class="app-frame">
        <aside class="app-sidebar" aria-label="Workspace sidebar">
            <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark">q</span>qevanto</a>
            <span class="sidebar-label">Workspace</span>
            <nav aria-label="Workspace navigation">
                <a @class(['active' => request()->routeIs('dashboard')]) @if (request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}">◫ &nbsp; Overview</a>
                <a @class(['active' => request()->routeIs('workspace.agents*')]) @if (request()->routeIs('workspace.agents*')) aria-current="page" @endif href="{{ route('workspace.agents') }}">⌘ &nbsp; Agents</a>
                <a @class(['active' => request()->routeIs('workspace.workflows*')]) @if (request()->routeIs('workspace.workflows*')) aria-current="page" @endif href="{{ route('workspace.workflows') }}">⌁ &nbsp; Workflows</a>
                <a @class(['active' => request()->routeIs('workspace.executions*')]) @if (request()->routeIs('workspace.executions*')) aria-current="page" @endif href="{{ route('workspace.executions') }}">◉ &nbsp; Execution records</a>
                <a @class(['active' => request()->routeIs('workspace.evaluations*')]) @if (request()->routeIs('workspace.evaluations*')) aria-current="page" @endif href="{{ route('workspace.evaluations') }}">✳ &nbsp; Evaluations</a>
                <a @class(['active' => request()->routeIs('workspace.issues*')]) @if (request()->routeIs('workspace.issues*')) aria-current="page" @endif href="{{ route('workspace.issues') }}">↗ &nbsp; Issues</a>
            </nav>
            <span class="sidebar-label">Manage</span>
            <nav aria-label="Workspace management">
                <a @class(['active' => request()->routeIs('workspace.team*')]) @if (request()->routeIs('workspace.team*')) aria-current="page" @endif href="{{ route('workspace.team') }}">♧ &nbsp; Team & access</a>
                <a @class(['active' => request()->routeIs('workspace.settings*')]) @if (request()->routeIs('workspace.settings*')) aria-current="page" @endif href="{{ route('workspace.settings') }}">⚙ &nbsp; Settings</a>
                <a @class(['active' => request()->routeIs('workspace.activity')]) @if (request()->routeIs('workspace.activity')) aria-current="page" @endif href="{{ route('workspace.activity') }}">◇ &nbsp; Activity log</a>
                @if(auth()->user()->isSiteAdmin())
                    <a @class(['active' => request()->routeIs('admin.content.*')]) @if (request()->routeIs('admin.content.*')) aria-current="page" @endif href="{{ route('admin.content.index') }}">✎ &nbsp; Site content</a>
                @endif
            </nav>
            <div class="sidebar-bottom">
                {{ auth()->user()->name }}
                <div style="color:#a7a8c2;margin-top:4px">{{ auth()->user()->currentWorkspace?->name }}</div>
                <form method="post" action="{{ route('logout') }}" style="margin-top:14px">
                    @csrf
                    <button style="background:none;border:0;color:#c9d7df;padding:0;font:inherit;cursor:pointer">Sign out</button>
                </form>
            </div>
        </aside>
        <div class="app-main">
            <div class="app-topbar">
                <a class="brand" href="{{ route('home') }}" style="font-size:12px">← Qevanto</a>
                @if(auth()->user()->workspaces()->count() > 1)
                    <form method="post" action="{{ route('workspace.switch') }}">
                        @csrf
                        <select name="workspace_id" aria-label="Switch workspace" onchange="this.form.submit()">
                            @foreach(auth()->user()->workspaces as $workspace)
                                <option value="{{ $workspace->id }}" @selected(auth()->user()->current_workspace_id === $workspace->id)>{{ $workspace->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @else
                    <span class="status-label">{{ ucfirst(auth()->user()->currentWorkspace?->plan ?? 'starter') }} workspace</span>
                @endif
                <nav class="app-mobile-nav" aria-label="Mobile workspace navigation">
                    <a @class(['active' => request()->routeIs('dashboard')]) @if (request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}">Overview</a>
                    <a @class(['active' => request()->routeIs('workspace.agents*')]) @if (request()->routeIs('workspace.agents*')) aria-current="page" @endif href="{{ route('workspace.agents') }}">Agents</a>
                    <a @class(['active' => request()->routeIs('workspace.workflows*')]) @if (request()->routeIs('workspace.workflows*')) aria-current="page" @endif href="{{ route('workspace.workflows') }}">Workflows</a>
                    <a @class(['active' => request()->routeIs('workspace.executions*')]) @if (request()->routeIs('workspace.executions*')) aria-current="page" @endif href="{{ route('workspace.executions') }}">Runs</a>
                    <a @class(['active' => request()->routeIs('workspace.evaluations*')]) @if (request()->routeIs('workspace.evaluations*')) aria-current="page" @endif href="{{ route('workspace.evaluations') }}">Evaluations</a>
                    <a @class(['active' => request()->routeIs('workspace.issues*')]) @if (request()->routeIs('workspace.issues*')) aria-current="page" @endif href="{{ route('workspace.issues') }}">Issues</a>
                    <a @class(['active' => request()->routeIs('workspace.team*')]) @if (request()->routeIs('workspace.team*')) aria-current="page" @endif href="{{ route('workspace.team') }}">Team</a>
                    <a @class(['active' => request()->routeIs('workspace.settings*')]) @if (request()->routeIs('workspace.settings*')) aria-current="page" @endif href="{{ route('workspace.settings') }}">Settings</a>
                    <a @class(['active' => request()->routeIs('workspace.activity')]) @if (request()->routeIs('workspace.activity')) aria-current="page" @endif href="{{ route('workspace.activity') }}">Activity</a>
                    @if(auth()->user()->isSiteAdmin())
                        <a @class(['active' => request()->routeIs('admin.content.*')]) @if (request()->routeIs('admin.content.*')) aria-current="page" @endif href="{{ route('admin.content.index') }}">Site content</a>
                    @endif
                </nav>
            </div>
            <figure class="workspace-image-placeholder" aria-hidden="true">
                <img src="{{ asset('images/qevanto-site-image.webp') }}" alt="" loading="lazy">
            </figure>
            <main class="app-main-content">
                @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
                @yield('app-content')
            </main>
        </div>
    </div>
    <x-site-cookie-consent />
</body>
</html>
