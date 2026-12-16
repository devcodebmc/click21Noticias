<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#fff8f4">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>@yield('title', 'Panel editorial') — Click 21</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="admin-site">
    <header class="admin-topbar">
        <a class="brand" href="{{ route('admin.dashboard') }}" aria-label="Volver al panel editorial">
            <span class="brand-mark">C<span>21</span></span>
            <span class="brand-name">CLICK <b>21</b><small>PANEL EDITORIAL</small></span>
        </a>
        <div class="admin-top-actions">
            <a href="{{ route('home') }}" target="_blank" rel="noopener">Ver sitio @include('components.icon', ['name' => 'arrow-up-right', 'size' => 13])</a>
            <span class="admin-user">{{ auth()->user()->name }}</span>
            <form action="{{ route('admin.logout') }}" method="post">@csrf<button class="logout-button" type="submit">Salir</button></form>
        </div>
    </header>
    <div class="admin-shell" data-admin-shell>
        <aside class="admin-sidebar" aria-label="Navegación editorial">
            <div class="sidebar-head">
                <span class="sidebar-label">REDACCIÓN · {{ mb_strtoupper(auth()->user()->roleLabel()) }}</span>
                <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-expanded="true" aria-label="Colapsar menú" title="Colapsar menú">
                    @include('components.icon', ['name' => 'arrow-left', 'size' => 15])
                </button>
            </div>
            <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'is-current' : '' }}" href="{{ route('admin.dashboard') }}" title="Noticias"><span aria-hidden="true">▤</span> <span class="sidebar-link-text">Noticias</span> <span class="sidebar-count">{{ auth()->user()->hasRole('author') ? auth()->user()->articles()->count() : \App\Models\Article::count() }}</span></a>
            @can('manage-editorial')
                <a class="sidebar-link {{ request()->routeIs('admin.organize') ? 'is-current' : '' }}" href="{{ route('admin.organize') }}" title="Portada y secciones"><span aria-hidden="true">@include('components.icon', ['name' => 'grip', 'size' => 16])</span> <span class="sidebar-link-text">Portada y secciones</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.banners.*') ? 'is-current' : '' }}" href="{{ route('admin.banners.index') }}" title="Banners"><span aria-hidden="true">@include('components.icon', ['name' => 'image', 'size' => 16])</span> <span class="sidebar-link-text">Banners</span> <span class="sidebar-count">{{ \App\Models\SectionBanner::visible()->count() }}</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.contests.*') ? 'is-current' : '' }}" href="{{ route('admin.contests.index') }}" title="Concursos"><span aria-hidden="true">@include('components.icon', ['name' => 'star', 'size' => 16])</span> <span class="sidebar-link-text">Concursos</span> <span class="sidebar-count">{{ \App\Models\Contest::where('is_active', true)->count() }}</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.newsletter.*') ? 'is-current' : '' }}" href="{{ route('admin.newsletter.index') }}" title="Boletín"><span aria-hidden="true">@include('components.icon', ['name' => 'send', 'size' => 15])</span> <span class="sidebar-link-text">Boletín</span> <span class="sidebar-count">{{ \App\Models\NewsletterSubscriber::whereNotNull('confirmed_at')->count() }}</span></a>
            @endcan
            @can('manage-users')
                <a class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'is-current' : '' }}" href="{{ route('admin.users.index') }}" title="Perfiles"><span aria-hidden="true">@include('components.icon', ['name' => 'users', 'size' => 16])</span> <span class="sidebar-link-text">Perfiles</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.activity.*') ? 'is-current' : '' }}" href="{{ route('admin.activity.index') }}" title="Registro de actividad"><span aria-hidden="true">◷</span> <span class="sidebar-link-text">Actividad</span></a>
                <a class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'is-current' : '' }}" href="{{ route('admin.settings.edit') }}" title="Configuración"><span aria-hidden="true">⚙</span> <span class="sidebar-link-text">Configuración</span></a>
            @endcan
            <div class="sidebar-note"><strong>Tu espacio de noticias.</strong><p>Escribe, organiza y comparte las historias que hacen comunidad.</p></div>
            <span class="sidebar-bottom">CLICK 21 NOTICIAS · {{ now()->year }}</span>
        </aside>
        <main class="admin-main">
            @if(session('success'))<div hidden data-nice-alert="success" data-nice-alert-title="¡Listo!" data-nice-alert-text="{{ session('success') }}"></div>@endif
            @if($errors->any())<div hidden data-nice-alert="error" data-nice-alert-title="Revisa estos datos" data-nice-alert-text="{{ implode(' · ', $errors->all()) }}"></div>@endif
            @yield('content')
        </main>
    </div>
    @stack('scripts')
</body>
</html>
