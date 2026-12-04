<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>{{ $title ?? 'Workspace — Qevanto' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="workspace-body">
    <div class="page-scroll-progress" aria-hidden="true"><span id="page-scroll-progress"></span></div>
    <button class="workspace-sidebar-scrim" type="button" data-sidebar-close aria-label="Close workspace navigation"></button>
    <aside class="app-sidebar" id="workspace-sidebar" aria-label="Workspace sidebar">
        <a class="workspace-brand" href="{{ route('dashboard') }}"><span class="brand-mark">q</span><span>qevanto</span><span class="workspace-brand-beta">WORKSPACE</span></a>
        <div class="workspace-switcher-wrap">
            <button class="workspace-switcher" type="button" popovertarget="workspace-switcher-menu">
                <span class="workspace-avatar">{{ strtoupper(substr(auth()->user()->currentWorkspace?->name ?? 'Q', 0, 1)) }}</span>
                <span class="workspace-switcher-copy"><strong>{{ auth()->user()->currentWorkspace?->name ?? 'Your workspace' }}</strong><small>{{ ucfirst(auth()->user()->currentWorkspace?->plan ?? 'starter') }} plan</small></span>
                <span class="workspace-caret">⌄</span>
            </button>
            <div class="workspace-switcher-menu" id="workspace-switcher-menu" popover>
                <strong class="popover-heading">Switch workspace</strong>
                @if(auth()->user()->workspaces()->count() > 1)
                    <form method="post" action="{{ route('workspace.switch') }}" class="workspace-switcher-form">
                        @csrf
                        @foreach(auth()->user()->workspaces as $workspace)
                            <button name="workspace_id" value="{{ $workspace->id }}" @if(auth()->user()->current_workspace_id === $workspace->id) aria-current="true" @endif>
                                <span class="workspace-avatar workspace-avatar-small">{{ strtoupper(substr($workspace->name, 0, 1)) }}</span>
                                <span>{{ $workspace->name }}</span>
                                @if(auth()->user()->current_workspace_id === $workspace->id)<span class="switcher-check">✓</span>@endif
                            </button>
                        @endforeach
                    </form>
                @else
                    <p class="popover-copy">You’re viewing {{ auth()->user()->currentWorkspace?->name ?? 'your workspace' }}.</p>
                @endif
            </div>
        </div>
        <nav class="workspace-navigation" aria-label="Workspace navigation">
            <span class="sidebar-label">Workspace</span>
            <a @class(['active' => request()->routeIs('dashboard')]) @if (request()->routeIs('dashboard')) aria-current="page" @endif href="{{ route('dashboard') }}"><span class="nav-icon">▦</span><span>Overview</span></a>
            <a @class(['active' => request()->routeIs('workspace.agents*')]) @if (request()->routeIs('workspace.agents*')) aria-current="page" @endif href="{{ route('workspace.agents') }}"><span class="nav-icon">✳</span><span>Agents</span></a>
            <a @class(['active' => request()->routeIs('workspace.workflows*')]) @if (request()->routeIs('workspace.workflows*')) aria-current="page" @endif href="{{ route('workspace.workflows') }}"><span class="nav-icon">⌘</span><span>Workflows</span></a>
            <a @class(['active' => request()->routeIs('workspace.executions*')]) @if (request()->routeIs('workspace.executions*')) aria-current="page" @endif href="{{ route('workspace.executions') }}"><span class="nav-icon">↗</span><span>Execution records</span></a>
            <a @class(['active' => request()->routeIs('workspace.evaluations*')]) @if (request()->routeIs('workspace.evaluations*')) aria-current="page" @endif href="{{ route('workspace.evaluations') }}"><span class="nav-icon">◉</span><span>Evaluations</span></a>
            <a @class(['active' => request()->routeIs('workspace.issues*')]) @if (request()->routeIs('workspace.issues*')) aria-current="page" @endif href="{{ route('workspace.issues') }}"><span class="nav-icon">⌁</span><span>Issues</span>@if(isset($openIssues) && $openIssues > 0)<span class="nav-count">{{ $openIssues }}</span>@endif</a>
            <span class="sidebar-label sidebar-label-spaced">Manage</span>
            <a @class(['active' => request()->routeIs('workspace.team*')]) @if (request()->routeIs('workspace.team*')) aria-current="page" @endif href="{{ route('workspace.team') }}"><span class="nav-icon">♧</span><span>Team & access</span></a>
            <a @class(['active' => request()->routeIs('workspace.settings*')]) @if (request()->routeIs('workspace.settings*')) aria-current="page" @endif href="{{ route('workspace.settings') }}"><span class="nav-icon">⚙</span><span>Settings</span></a>
            <a @class(['active' => request()->routeIs('workspace.activity')]) @if (request()->routeIs('workspace.activity')) aria-current="page" @endif href="{{ route('workspace.activity') }}"><span class="nav-icon">◷</span><span>Activity log</span></a>
            @if(auth()->user()->isSiteAdmin())
                <a @class(['active' => request()->routeIs('admin.content.*')]) @if (request()->routeIs('admin.content.*')) aria-current="page" @endif href="{{ route('admin.content.index') }}"><span class="nav-icon">✎</span><span>Site content</span></a>
            @endif
        </nav>
        <div class="sidebar-footer-card"><span class="sidebar-footer-orbit">✧</span><strong>Make the work visible.</strong><small>Keep your team’s AI operations documented and reviewable.</small><a href="{{ route('product') }}">Explore Qevanto Weave <span>↗</span></a></div>
        <div class="sidebar-footer-meta"><span class="workspace-online-dot"></span>Workspace records stay in your team</div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div class="topbar-start">
                <button class="workspace-menu-toggle" type="button" data-sidebar-toggle aria-expanded="false" aria-controls="workspace-sidebar" aria-label="Open Mobile workspace navigation"><span></span><span></span><span></span></button>
                <div class="topbar-breadcrumb"><span>Workspace</span><span class="breadcrumb-slash">/</span><strong>{{ \Illuminate\Support\Str::before($title ?? 'Overview', ' —') }}</strong></div>
            </div>
            <div class="topbar-actions">
                <button class="button button-light button-sm workspace-help-trigger" type="button" data-open-dialog="workspace-help-dialog"><span aria-hidden="true">?</span><span>Help</span></button>
                <button class="button button-dark button-sm workspace-create-trigger" type="button" data-open-dialog="workspace-create-dialog"><span aria-hidden="true">＋</span><span>Create new</span></button>
                <div class="profile-menu-wrap">
                    <button class="profile-trigger" type="button" popovertarget="profile-menu" aria-label="Open account menu for {{ auth()->user()->name }}">
                        <span class="profile-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        <span class="profile-trigger-copy"><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span>
                        <span class="workspace-caret">⌄</span>
                    </button>
                    <div class="profile-popover" id="profile-menu" popover>
                        <div class="profile-popover-person"><span class="profile-avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->email }}</small></span></div>
                        <a href="{{ route('workspace.settings') }}">Workspace settings <span>→</span></a>
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"><span class="nav-icon">↪</span>Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>
        <main class="app-main-content">
            @if(session('status'))<div class="alert workspace-alert"><span class="alert-check">✓</span>{{ session('status') }}</div>@endif
            @if($errors->any())<div class="alert workspace-alert workspace-alert-error"><strong>There’s a problem to fix.</strong><span>{{ $errors->first() }}</span></div>@endif
            @yield('app-content')
        </main>
    </div>

    <dialog class="workspace-dialog workspace-actions-dialog" id="workspace-create-dialog" aria-labelledby="workspace-create-title">
        <div class="workspace-dialog-head"><div><span class="dialog-eyebrow">QUICK ACTIONS</span><h2 id="workspace-create-title">What would you like to add?</h2></div><button type="button" class="dialog-close" data-close-dialog aria-label="Close quick actions">×</button></div>
        <div class="quick-action-grid">
            <a href="{{ route('workspace.agents') }}"><span class="quick-action-icon quick-icon-mint">✳</span><span><strong>Agent profile</strong><small>Document an agent and its purpose</small></span><b>↗</b></a>
            <a href="{{ route('workspace.workflows') }}"><span class="quick-action-icon quick-icon-violet">⌘</span><span><strong>Workflow</strong><small>Map stages, tasks, and handoffs</small></span><b>↗</b></a>
            <a href="{{ route('workspace.executions') }}"><span class="quick-action-icon quick-icon-blue">↗</span><span><strong>Execution record</strong><small>Add or import run evidence</small></span><b>↗</b></a>
            <a href="{{ route('workspace.evaluations') }}"><span class="quick-action-icon quick-icon-amber">◉</span><span><strong>Evaluation</strong><small>Capture a human-reviewed result</small></span><b>↗</b></a>
            <a href="{{ route('workspace.issues') }}"><span class="quick-action-icon quick-icon-pink">⌁</span><span><strong>Follow-up issue</strong><small>Track an item against evidence</small></span><b>↗</b></a>
            <a href="{{ route('workspace.team') }}"><span class="quick-action-icon quick-icon-slate">♧</span><span><strong>Team member</strong><small>Invite a workspace collaborator</small></span><b>↗</b></a>
        </div>
        <p class="dialog-footnote">These actions create records only. Qevanto does not execute or trigger agents.</p>
    </dialog>

    <dialog class="workspace-dialog workspace-help-dialog" id="workspace-help-dialog" aria-labelledby="workspace-help-title">
        <div class="workspace-dialog-head"><div><span class="dialog-eyebrow">WORKSPACE GUIDE</span><h2 id="workspace-help-title">A clear view of your operations</h2></div><button type="button" class="dialog-close" data-close-dialog aria-label="Close workspace guide">×</button></div>
        <p class="workspace-help-context" data-help-context></p>
        <div class="help-dialog-note"><span>i</span><p>Qevanto organizes agent profiles, workflow definitions, evaluation results, issues, and recorded evidence. It does not run AI agents or generate operational metrics.</p></div>
        <a href="{{ route('workspace.activity') }}" class="dialog-link">Review workspace activity <span>→</span></a>
    </dialog>
    <x-site-cookie-consent />
</body>
</html>
