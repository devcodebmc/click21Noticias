<!doctype html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fff8f4">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <meta name="description" content="@yield('meta_description', 'Historias locales, cultura y actualidad contadas desde cerca. Lee Click 21 Noticias.')">
    <link rel="alternate" type="application/rss+xml" title="Click 21 Noticias" href="{{ route('news.rss') }}">
    <meta property="og:site_name" content="Click 21 Noticias">
    <meta property="og:locale" content="es_MX">
    <meta property="og:title" content="@yield('og_title', 'Click 21 Noticias | La ciudad, de cerca')">
    <meta property="og:description" content="@yield('meta_description', 'Historias locales, cultura y actualidad contadas desde cerca.')">
    @if(isset($article) && $article->featured_image_url)
        <meta property="og:image" content="{{ $article->featured_image_url }}">
    @endif
    <title>@yield('title', 'Click 21 Noticias | La ciudad, de cerca')</title>
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="preconnect" href="https://images.unsplash.com">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @isset($article)
        <meta property="og:type" content="article">
        <meta property="article:published_time" content="{{ $article->published_at?->toAtomString() }}">
        <script type="application/ld+json">
            {!! json_encode([
                '@@context' => 'https://schema.org',
                '@type' => 'NewsArticle',
                'headline' => $article->title,
                'description' => $article->seo_description ?: $article->excerpt,
                'image' => $article->featured_image_url,
                'datePublished' => $article->published_at?->toAtomString(),
                'dateModified' => $article->updated_at?->toAtomString(),
                'author' => ['@type' => 'Person', 'name' => $article->author_name ?: ($article->author?->name ?? 'Redacción Click 21')],
                'publisher' => ['@type' => 'Organization', 'name' => 'Click 21 Noticias'],
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
        </script>
    @endisset
    @stack('head')
</head>
<body class="news-site">
    <div class="topline">
        <div class="site-wrap topline-inner">
            <span class="topline-note">Las historias que nos conectan.</span>
            <span class="topline-date">
                <span class="topline-date-full" data-live-date-full>{{ now()->translatedFormat('l, d \d\e F \d\e Y') }}</span>
                <span class="topline-date-short" data-live-date-short>{{ now()->translatedFormat('d M Y') }}</span>
                <span class="topline-dot">•</span>
                <time class="topline-clock" data-live-clock datetime="{{ now()->toAtomString() }}">{{ now()->format('H:i:s') }}</time>
            </span>
            @if($socials->isNotEmpty())
                <nav class="topline-socials" aria-label="Redes sociales de Click 21">
                    @foreach($socials as $network => $url)
                        <a href="{{ $url }}" aria-label="Click 21 en {{ ucfirst($network) }}" target="_blank" rel="noopener noreferrer">
                            @include('components.icon', ['name' => $network, 'size' => 14])
                        </a>
                    @endforeach
                </nav>
            @else
                <span class="topline-spacer" aria-hidden="true"></span>
            @endif
        </div>
    </div>
    <div class="masthead-shell">
    <header class="masthead site-wrap">
        <a class="brand" href="{{ route('home') }}" aria-label="Click 21 Noticias, inicio">
            <span class="brand-mark">C<span>21</span></span>
            <span class="brand-name">CLICK <b>21</b><small>NOTICIAS · CULTURA · CIUDAD</small></span>
        </a>
        <p class="masthead-note">La ciudad,<br>de cerca.</p>
        <div class="masthead-actions">
            <form class="search-form" action="{{ route('news.search') }}" method="get" role="search">
                <label class="sr-only" for="site-search">Buscar noticias</label>
                <input id="site-search" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar historias…">
                <button class="search-clear" type="button" data-search-clear aria-label="Limpiar búsqueda" title="Limpiar búsqueda" hidden>@include('components.icon', ['name' => 'x', 'size' => 14])</button>
                <button class="search-submit" aria-label="Buscar" type="submit">@include('components.icon', ['name' => 'search', 'size' => 17])</button>
            </form>
            @if($socials->isNotEmpty())
                <nav class="social-links social-links-header" aria-label="Síguenos en redes sociales">
                    @foreach($socials as $network => $url)
                        <a href="{{ $url }}" aria-label="Click 21 en {{ ucfirst($network) }}" target="_blank" rel="noopener noreferrer">
                            @include('components.icon', ['name' => $network, 'size' => 16])
                        </a>
                    @endforeach
                </nav>
            @endif
            <a class="admin-link" href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">{{ auth()->check() ? 'Ir al panel' : 'Acceso editorial' }} @include('components.icon', ['name' => 'arrow-up-right', 'size' => 12])</a>
        </div>
        <button
            class="paper-menu-toggle"
            type="button"
            data-paper-menu-toggle
            aria-expanded="false"
            aria-controls="mobile-newspaper-menu"
            aria-label="Abrir menú de secciones"
        >
            <svg class="rolled-newspaper-svg" width="128" height="48" viewBox="0 0 156 58" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <defs>
                    <linearGradient id="np-paper" x1="78" y1="6" x2="78" y2="49" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#efe3cd"/>
                        <stop offset="18%" stop-color="#fbf4e6"/>
                        <stop offset="58%" stop-color="#f5e9d4"/>
                        <stop offset="86%" stop-color="#dfcdb2"/>
                        <stop offset="100%" stop-color="#bfa88a"/>
                    </linearGradient>
                    <linearGradient id="np-fold" x1="8" y1="28" x2="18" y2="28" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#cab496"/>
                        <stop offset="100%" stop-color="#f4e8d2"/>
                    </linearGradient>
                    <filter id="np-shadow" x="0" y="2" width="156" height="56" filterUnits="userSpaceOnUse">
                        <feDropShadow dx="0" dy="5" stdDeviation="3.5" flood-color="#30231d" flood-opacity="0.24"/>
                    </filter>
                </defs>
                <g filter="url(#np-shadow)">
                    <!-- Left curled paper layers -->
                    <path d="M12 11C9.5 18 9 34 11.5 44C13.5 46 16 46.5 19 46.5L18 9.5C15.5 9.5 13 10 12 11Z" fill="url(#np-fold)" stroke="#8e775c" stroke-width="0.7"/>
                    <!-- Right curled paper layers -->
                    <path d="M142 12C145 19 145.5 34 143 43.5C141 45.5 138.5 46 136 46L137 11C139.5 11 141 11.4 142 12Z" fill="#d9c4a6" stroke="#8e775c" stroke-width="0.7"/>
                    <!-- Main rolled newspaper body -->
                    <path d="M16 9C46 11 108 11.5 140 10.5C142.5 20 142 35.5 139.5 45.5C105 47.5 48 47.5 15 45.5C12.5 35 12.8 19.5 16 9Z" fill="url(#np-paper)" stroke="#7c664e" stroke-width="0.8"/>
                    <!-- Top paper crease -->
                    <path d="M17 11.5C47 13.5 107 13.8 138 12.8" stroke="#ffffff" stroke-width="0.8" opacity="0.65"/>
                    <!-- Headline word: MENÚ / CERRAR -->
                    <text data-paper-menu-label x="78" y="30.5" text-anchor="middle" fill="#2d2622" font-family="Impact, 'Arial Narrow', 'DM Sans', sans-serif" font-size="18.5" font-weight="800" letter-spacing="1.8">MENÚ</text>
                    <!-- Editorial divider rule -->
                    <line x1="22" y1="33.5" x2="134" y2="33.5" stroke="#30231d" stroke-width="1"/>
                    <!-- Left tiny newsprint columns -->
                    <line x1="23" y1="36.8" x2="54" y2="36.8" stroke="#5c4d41" stroke-width="0.9"/>
                    <line x1="23" y1="39.2" x2="49" y2="39.2" stroke="#5c4d41" stroke-width="0.9"/>
                    <line x1="23" y1="41.6" x2="52" y2="41.6" stroke="#5c4d41" stroke-width="0.9"/>
                    <!-- Center tiny newsprint columns -->
                    <line x1="63" y1="36.8" x2="94" y2="36.8" stroke="#5c4d41" stroke-width="0.9"/>
                    <line x1="63" y1="39.2" x2="90" y2="39.2" stroke="#5c4d41" stroke-width="0.9"/>
                    <line x1="63" y1="41.6" x2="92" y2="41.6" stroke="#5c4d41" stroke-width="0.9"/>
                    <!-- Right tiny newsprint columns -->
                    <line x1="103" y1="36.8" x2="132" y2="36.8" stroke="#5c4d41" stroke-width="0.9"/>
                    <line x1="103" y1="39.2" x2="128" y2="39.2" stroke="#5c4d41" stroke-width="0.9"/>
                    <line x1="103" y1="41.6" x2="130" y2="41.6" stroke="#5c4d41" stroke-width="0.9"/>
                </g>
            </svg>
        </button>
    </header>
    <div class="newspaper-drawer" id="mobile-newspaper-menu" data-paper-menu hidden>
        <div class="newspaper-sheet-wrap">
            <div class="newspaper-sheet site-wrap">
                <div class="newspaper-sheet-header">
                    <span>CLICK 21 · EDICIÓN DEL DÍA</span>
                    <span>SECCIONES</span>
                </div>
                <form class="search-form newspaper-search" action="{{ route('news.search') }}" method="get" role="search">
                    <label class="sr-only" for="mobile-site-search">Buscar noticias</label>
                    <input id="mobile-site-search" type="search" name="q" value="{{ request('q') }}" placeholder="Buscar historias…">
                    <button class="search-clear" type="button" data-search-clear aria-label="Limpiar búsqueda" title="Limpiar búsqueda" hidden>@include('components.icon', ['name' => 'x', 'size' => 14])</button>
                    <button class="search-submit" aria-label="Buscar" type="submit">@include('components.icon', ['name' => 'search', 'size' => 17])</button>
                </form>
                <nav class="newspaper-nav" aria-label="Menú móvil de secciones">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'is-current' : '' }}">
                        <span>Inicio</span>
                        @include('components.icon', ['name' => 'home', 'size' => 16])
                    </a>
                    @foreach($categories as $navCategory)
                        <a href="{{ route('category.show', $navCategory->slug) }}" class="{{ request()->is($navCategory->slug) ? 'is-current' : '' }}">
                            <span>{{ $navCategory->name }}</span>
                            @include('components.icon', ['name' => 'arrow-right', 'size' => 15])
                        </a>
                    @endforeach
                    <a href="{{ route('news.reportajes') }}" class="{{ request()->routeIs('news.reportajes') ? 'is-current' : '' }}">
                        <span>Reportajes</span>
                        @include('components.icon', ['name' => 'arrow-right', 'size' => 15])
                    </a>
                    <a href="{{ route('contests.index') }}" class="{{ request()->routeIs('contests.*') ? 'is-current' : '' }}">
                        <span>Concursos</span>
                        @include('components.icon', ['name' => 'star', 'size' => 15])
                    </a>
                    <a href="{{ route('news.search') }}" class="is-accent {{ request()->routeIs('news.search') ? 'is-current' : '' }}">
                        <span>Lo último</span>
                        @include('components.icon', ['name' => 'arrow-up-right', 'size' => 15])
                    </a>
                </nav>
                <div class="newspaper-sheet-footer">
                    @if($socials->isNotEmpty())
                        <nav class="social-links" aria-label="Redes sociales">
                            @foreach($socials as $network => $url)
                                <a href="{{ $url }}" aria-label="Click 21 en {{ ucfirst($network) }}" target="_blank" rel="noopener noreferrer">
                                    @include('components.icon', ['name' => $network, 'size' => 16])
                                </a>
                            @endforeach
                        </nav>
                    @endif
                    <a class="admin-link" href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">{{ auth()->check() ? 'Ir al panel editorial' : 'Acceso editorial' }} @include('components.icon', ['name' => 'arrow-up-right', 'size' => 12])</a>
                </div>
            </div>
            <div class="newspaper-roll-cylinder" aria-hidden="true"></div>
        </div>
    </div>
    </div>
    <nav class="main-nav" aria-label="Secciones principales">
        <div class="site-wrap main-nav-inner">
            <a class="nav-home" href="{{ route('home') }}" aria-label="Inicio">@include('components.icon', ['name' => 'home', 'size' => 18])</a>
            @foreach($categories as $navCategory)
                <a href="{{ route('category.show', $navCategory->slug) }}">{{ $navCategory->name }}</a>
            @endforeach
            <a href="{{ route('news.reportajes') }}">Reportajes</a>
            <a href="{{ route('contests.index') }}">Concursos</a>
            <a href="{{ route('news.search') }}" class="nav-latest">LO ÚLTIMO @include('components.icon', ['name' => 'arrow-up-right', 'size' => 12])</a>
        </div>
    </nav>
    <main
        @if(isset($homePollInterval) && $homePollInterval > 0)
            data-live-home
            data-home-updates-url="{{ route('news.home-updates') }}"
            data-home-version="{{ $homeVersion }}"
            data-home-poll-interval="{{ $homePollInterval }}"
        @endif
    >
        @yield('content')
    </main>
    <footer class="site-footer">
        <div class="site-wrap footer-inner">
            <div class="footer-about">
                <a class="brand brand-footer" href="{{ route('home') }}">
                    <span class="brand-mark">C<span>21</span></span>
                    <span class="brand-name">CLICK <b>21</b><small>NOTICIAS · CULTURA · CIUDAD</small></span>
                </a>
                <p>Las historias de nuestra comunidad, contadas con cercanía, curiosidad y una mirada local.</p>
                @if($socials->isNotEmpty())
                    <nav class="social-links social-links-footer" aria-label="Redes sociales de Click 21">
                        @foreach($socials as $network => $url)
                            <a href="{{ $url }}" aria-label="Visitar Click 21 en {{ ucfirst($network) }}" target="_blank" rel="noopener noreferrer">
                                @include('components.icon', ['name' => $network, 'size' => 17])
                            </a>
                        @endforeach
                    </nav>
                @endif
            </div>
            <nav class="footer-nav" aria-label="Explorar secciones">
                <h2>Explora</h2>
                <a href="{{ route('home') }}">Inicio</a>
                @foreach(($categories ?? collect()) as $navCategory)
                    <a href="{{ route('category.show', $navCategory->slug) }}">{{ $navCategory->name }}</a>
                @endforeach
                <a href="{{ route('news.reportajes') }}">Reportajes</a>
                <a href="{{ route('contests.index') }}">Concursos</a>
                <a href="{{ route('news.search') }}">Últimas noticias</a>
            </nav>
            <nav class="footer-nav" aria-label="Información y enlaces">
                <h2>Información</h2>
                <a href="{{ route('legal.privacy') }}">Aviso de privacidad</a>
                <a href="{{ route('legal.terms') }}">Términos y condiciones</a>
                <a href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">{{ auth()->check() ? 'Ir al panel editorial' : 'Acceso editorial' }}</a>
            </nav>
            <section class="footer-newsletter" aria-labelledby="footer-newsletter-title">
                <span class="eyebrow">EL PULSO LOCAL</span>
                <h2 id="footer-newsletter-title">Lo bueno también se comparte.</h2>
                <p>Apúntate y confirma tu correo para recibir nuestras historias locales.</p>
                <form action="{{ route('newsletter.store') }}" method="post" class="footer-subscribe-form">
                    @csrf
                    <div class="newsletter-honeypot" aria-hidden="true">
                        <label for="newsletter-website">Sitio web</label>
                        <input id="newsletter-website" type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <label class="sr-only" for="newsletter-email">Tu correo electrónico</label>
                    <div class="subscribe-input">
                        <input id="newsletter-email" type="email" name="email" value="{{ old('email') }}" placeholder="tu@correo.com" maxlength="254" autocomplete="email" required>
                        <button aria-label="Suscribirme al boletín" type="submit">@include('components.icon', ['name' => 'arrow-right', 'size' => 18])</button>
                    </div>
                    @error('email')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    @error('consent')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    @error('newsletter')<span class="field-error" role="alert">{{ $message }}</span>@enderror
                    <label class="newsletter-consent">
                        <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                        <span>Acepto recibir el boletín por correo.</span>
                    </label>
                    @if(session('newsletter_status'))
                        <div hidden data-nice-alert="success" data-nice-alert-title="Boletín Click 21" data-nice-alert-text="{{ session('newsletter_status') }}"></div>
                    @endif
                </form>
            </section>
        </div>
        <div class="footer-bottom">
            <div class="site-wrap footer-bottom-inner">
                <span>© {{ now()->year }} Click 21 Noticias · Hecho para nuestra comunidad.</span>
                <div class="footer-legal-links">
                    <a href="{{ route('legal.privacy') }}">Aviso de privacidad</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ route('legal.terms') }}">Términos y condiciones</a>
                    <span aria-hidden="true">·</span>
                    <a href="{{ auth()->check() ? route('admin.dashboard') : route('admin.login') }}">{{ auth()->check() ? 'Ir al panel editorial' : 'Acceso editorial' }}</a>
                </div>
            </div>
        </div>
    </footer>
    <button class="pen-totop" type="button" data-pen-totop aria-label="Volver arriba" title="Volver arriba" hidden>
        <svg class="pen-svg" width="32" height="76" viewBox="0 0 36 88" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <defs>
                <linearGradient id="pen-tip-metal" x1="12" y1="4" x2="24" y2="24" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#f7f4f0"/>
                    <stop offset="45%" stop-color="#c6beb7"/>
                    <stop offset="100%" stop-color="#6e645c"/>
                </linearGradient>
                <linearGradient id="pen-barrel" x1="11" y1="26" x2="25" y2="26" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#8b2f02"/>
                    <stop offset="28%" stop-color="#d85914"/>
                    <stop offset="52%" stop-color="#ff9052"/>
                    <stop offset="78%" stop-color="#b63f06"/>
                    <stop offset="100%" stop-color="#5e1f02"/>
                </linearGradient>
                <linearGradient id="pen-grip" x1="12" y1="22" x2="24" y2="22" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#221914"/>
                    <stop offset="40%" stop-color="#4e3d34"/>
                    <stop offset="100%" stop-color="#1a130f"/>
                </linearGradient>
                <linearGradient id="pen-gold" x1="11" y1="0" x2="25" y2="0" gradientUnits="userSpaceOnUse">
                    <stop offset="0%" stop-color="#a87c32"/>
                    <stop offset="45%" stop-color="#f6df9c"/>
                    <stop offset="100%" stop-color="#8c6220"/>
                </linearGradient>
            </defs>
            <!-- Ballpoint / nib tip -->
            <circle cx="18" cy="4.2" r="1.4" fill="#231a15"/>
            <path d="M18 4.5L22.6 17.5H13.4L18 4.5Z" fill="url(#pen-tip-metal)" stroke="#4c433d" stroke-width="0.7" stroke-linejoin="round"/>
            <!-- Metallic collar -->
            <rect x="13" y="17.5" width="10" height="3.2" rx="0.8" fill="url(#pen-gold)"/>
            <!-- Ergonomic dark grip -->
            <path d="M13.2 20.7H22.8L23.8 31H12.2L13.2 20.7Z" fill="url(#pen-grip)"/>
            <!-- Gold center ring -->
            <rect x="11.6" y="31" width="12.8" height="2.6" rx="0.6" fill="url(#pen-gold)"/>
            <!-- Glossy terracotta barrel -->
            <path d="M12 33.6H24V71.5C24 73.2 22.7 74.5 21 74.5H15C13.3 74.5 12 73.2 12 71.5V33.6Z" fill="url(#pen-barrel)"/>
            <!-- Specular highlight on barrel -->
            <rect x="15.2" y="35.5" width="1.8" height="35" rx="0.9" fill="#ffffff" opacity="0.32"/>
            <!-- Pocket clip -->
            <path d="M23.6 34.5H26.4C27.1 34.5 27.6 35 27.6 35.7V56.5C27.6 57.5 26.8 58.3 25.8 58.3H24.6C24.2 58.3 24 58 24 57.6V34.5Z" fill="url(#pen-gold)" stroke="#6d4b16" stroke-width="0.5"/>
            <circle cx="25.8" cy="56" r="1" fill="#fff3c8" opacity="0.8"/>
            <!-- Top cap & clicker -->
            <rect x="12.8" y="74.5" width="10.4" height="3" rx="0.8" fill="url(#pen-gold)"/>
            <rect x="14.6" y="77.5" width="6.8" height="5.5" rx="1.8" fill="url(#pen-tip-metal)" stroke="#5b5049" stroke-width="0.6"/>
        </svg>
    </button>
    <aside class="cookie-clipping" data-cookie-banner role="region" aria-label="Aviso de cookies" hidden>
        <div class="cookie-clipping-inner">
            <div class="cookie-clipping-copy">
                <span class="cookie-clipping-tag">EDICIÓN · COOKIES</span>
                <p>Usamos cookies esenciales para que el sitio funcione bien. <a href="{{ route('legal.privacy') }}">Ver privacidad</a></p>
            </div>
            <div class="cookie-clipping-actions">
                <button class="cookie-clipping-btn" type="button" data-cookie-accept>Aceptar</button>
            </div>
        </div>
    </aside>
</body>
</html>
