@extends('news.layout')

@section('title', 'Click 21 Noticias | La ciudad, de cerca')
@section('meta_description', 'Noticias locales, historias de cultura y gastronomía, y voces de nuestra comunidad. Click 21, la ciudad de cerca.')
@section('content')
    @if($featured)
        <section class="lead-grid site-wrap" aria-labelledby="lead-title" data-reveal="up">
            <article class="lead-story">
                <a class="lead-image" href="{{ route('news.article', $featured->slug) }}" tabindex="-1" aria-hidden="true">
                    @if($featured->featured_image)
                        <img src="{{ $featured->featured_image_url }}" alt="{{ $featured->image_alt ?: $featured->title }}" fetchpriority="high" decoding="async">
                    @else
                        <span class="image-placeholder">CLICK 21</span>
                    @endif
                    <span class="image-caption">HISTORIAS DE AQUÍ, PARA TODOS.</span>
                </a>
                <div class="lead-copy">
                    <div class="story-kicker"><span class="featured-label">NOTICIA PRINCIPAL</span>
                        @if($featured->category)
                            <a href="{{ route('category.show', $featured->category->slug) }}">{{ $featured->category->name }}</a>
                        @endif
                        <time datetime="{{ $featured->published_at?->toAtomString() }}">{{ $featured->published_at?->translatedFormat('d \d\e F, Y') }}</time>
                    </div>
                    <h1 id="lead-title"><a href="{{ route('news.article', $featured->slug) }}">{{ $featured->title }}</a></h1>
                    <p>{{ $featured->excerpt }}</p>
                    <div class="lead-byline"><span class="lead-byline-mark" aria-hidden="true">{{ mb_substr($featured->author_name ?: ($featured->author?->name ?? 'C21'), 0, 1) }}</span><span>Por <strong>{{ $featured->author_name ?: ($featured->author?->name ?? 'Redacción Click 21') }}</strong></span></div>
                    <a class="read-link" href="{{ route('news.article', $featured->slug) }}">Leer historia @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
                </div>
            </article>
            <aside class="lead-aside" aria-label="Más historias">
                <div class="aside-heading"><span>PARA EMPEZAR</span><span class="aside-heading-rule"></span></div>
                @foreach($recentArticles->take(3) as $index => $asideArticle)
                    <article class="aside-story" data-reveal="up">
                        <a class="aside-image" href="{{ route('news.article', $asideArticle->slug) }}" tabindex="-1" aria-hidden="true">
                            @if($asideArticle->featured_image)
                                <img src="{{ $asideArticle->featured_image_url }}" alt="" loading="lazy" decoding="async">
                            @else
                                <span class="image-placeholder">C21</span>
                            @endif
                        </a>
                        <div>
                            <span class="aside-author">Por {{ $asideArticle->author_name ?: ($asideArticle->author?->name ?? 'Redacción Click 21') }}</span>
                            <h2><a href="{{ route('news.article', $asideArticle->slug) }}">{{ $asideArticle->title }}</a></h2>
                            <div class="story-kicker aside-meta"><span>{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                                @if($asideArticle->category)
                                    <a href="{{ route('category.show', $asideArticle->category->slug) }}">{{ $asideArticle->category->name }}</a>
                                @endif
                                <time datetime="{{ $asideArticle->published_at?->toAtomString() }}">{{ $asideArticle->published_at?->translatedFormat('d M Y') }}</time>
                            </div>
                        </div>
                    </article>
                @endforeach
                @if($recentArticles->isEmpty())
                    <p class="empty-note">Muy pronto encontrarás aquí nuevas historias.</p>
                @endif
                @foreach($homeSquareBanners as $homeSquareBanner)
                    <div class="banner-slot home-aside-banner" role="group" aria-label="Publicidad local: {{ $homeSquareBanner->title }}" data-reveal="up">
                        <span class="banner-label">PUBLICIDAD LOCAL</span>
                        @if($homeSquareBanner->target_url)
                            <a class="banner-slot-media home-aside-banner-media" href="{{ $homeSquareBanner->target_url }}" target="_blank" rel="noopener noreferrer sponsored">
                                <img src="{{ $homeSquareBanner->image_url }}" alt="{{ $homeSquareBanner->title }}" loading="lazy" decoding="async">
                            </a>
                        @else
                            <div class="banner-slot-media home-aside-banner-media">
                                <img src="{{ $homeSquareBanner->image_url }}" alt="{{ $homeSquareBanner->title }}" loading="lazy" decoding="async">
                            </div>
                        @endif
                        <strong class="banner-slot-title">{{ $homeSquareBanner->title }}</strong>
                    </div>
                @endforeach
            </aside>
        </section>
    @else
        <section class="welcome-panel site-wrap">
            <span class="eyebrow">BIENVENIDA, BIENVENIDO</span>
            <h1>La ciudad tiene<br><em>mucho que contar.</em></h1>
            <p>Historias locales, cultura y voces de nuestra comunidad. Muy pronto.</p>
        </section>
    @endif

    <section class="latest-section site-wrap" aria-labelledby="latest-title">
        <div class="section-title-row" data-reveal="up">
            <div><span class="eyebrow">RECIÉN CONTADO</span><h2 id="latest-title">Lo último</h2></div>
            <a class="text-link" href="{{ route('news.search') }}">Ver todas las noticias @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
        </div>
        <div class="story-grid story-grid-three">
            @forelse($recentArticles->take(3) as $card)
                @include('news.partials.article-card', ['card' => $card])
            @empty
                <p class="empty-note">Aún no hay noticias publicadas. Vuelve pronto para descubrir la primera historia.</p>
            @endforelse
        </div>
    </section>

    @foreach($sections as $section)
        @php
            $sectionItems = collect()
                ->concat($section->articles->map(fn ($article) => ['type' => 'article', 'position' => (int) ($article->pivot->position ?? 0), 'model' => $article]))
                ->concat($section->banners->map(fn ($banner) => ['type' => 'banner', 'position' => (int) $banner->position, 'model' => $banner]))
                ->sortBy('position')
                ->values();
            $gridType = $section->grid_type ?: 'standard';
        @endphp
        @if($sectionItems->isNotEmpty())
            <section class="channel-section site-wrap" aria-labelledby="section-{{ $section->id }}">
                <div class="section-title-row" data-reveal="up">
                    <div><span class="eyebrow">EN LA COMUNIDAD</span><h2 id="section-{{ $section->id }}">{{ $section->name }}</h2></div>
                    <a class="text-link" href="{{ route('news.search') }}">Descubrir más @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
                </div>
                <div class="story-grid story-grid-{{ $gridType }}">
                    @foreach($sectionItems as $item)
                        @if($item['type'] === 'banner')
                            @php $banner = $item['model']; @endphp
                            <aside class="banner-slot" aria-label="Anuncio: {{ $banner->title }}" data-reveal="up">
                                <span class="banner-label">PUBLICIDAD LOCAL</span>
                                @if($banner->target_url)
                                    <a class="banner-slot-media" href="{{ $banner->target_url }}" target="_blank" rel="noopener noreferrer sponsored">
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy" decoding="async">
                                    </a>
                                @else
                                    <div class="banner-slot-media">
                                        <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" loading="lazy" decoding="async">
                                    </div>
                                @endif
                                <strong class="banner-slot-title">{{ $banner->title }}</strong>
                            </aside>
                        @else
                            @include('news.partials.article-card', ['card' => $item['model']])
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    @endforeach

    @if($reportajes->isNotEmpty())
        @php
            $leadReportaje = $reportajes->first();
            $moreReportajes = $reportajes->slice(1);
        @endphp
        <section class="reportajes-band" aria-labelledby="reportajes-title">
            <div class="site-wrap">
                <div class="section-title-row" data-reveal="up">
                    <div><span class="eyebrow">CRÓNICAS Y VIDEO DIGITAL</span><h2 id="reportajes-title">Reportajes</h2></div>
                    <a class="text-link" href="{{ route('news.reportajes') }}">Ver todos los reportajes @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
                </div>
                <div class="reportajes-showcase">
                    <article class="reportajes-lead" data-reveal="up">
                        @include('news.partials.reportaje-media', ['item' => $leadReportaje])
                        <div class="reportajes-lead-copy">
                            <div class="story-kicker">
                                <span class="featured-label">{{ $leadReportaje->hasVideo() ? 'VIDEO REPORTAJE' : 'CRÓNICA' }}</span>
                                @if($leadReportaje->category)
                                    <a href="{{ route('category.show', $leadReportaje->category->slug) }}">{{ $leadReportaje->category->name }}</a>
                                @endif
                                <time datetime="{{ $leadReportaje->published_at?->toAtomString() }}">{{ $leadReportaje->published_at?->translatedFormat('d M Y') }}</time>
                            </div>
                            <h3><a href="{{ route('news.article', $leadReportaje->slug) }}">{{ $leadReportaje->title }}</a></h3>
                            @if($leadReportaje->excerpt)<p>{{ $leadReportaje->excerpt }}</p>@endif
                            <a class="read-link" href="{{ route('news.article', $leadReportaje->slug) }}">Leer nota completa @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
                        </div>
                    </article>
                    @if($moreReportajes->isNotEmpty())
                        <div class="reportajes-rail">
                            @foreach($moreReportajes as $item)
                                <article class="reportaje-rail-item" data-reveal="up">
                                    <div class="reportaje-rail-media">
                                        @include('news.partials.reportaje-media', ['item' => $item])
                                    </div>
                                    <div class="reportaje-rail-copy">
                                        <div class="story-kicker">
                                            <span>{{ $item->hasVideo() ? 'VIDEO' : 'NOTA' }}</span>
                                            @if($item->category)
                                                <a href="{{ route('category.show', $item->category->slug) }}">{{ $item->category->name }}</a>
                                            @endif
                                        </div>
                                        <h4><a href="{{ route('news.article', $item->slug) }}">{{ $item->title }}</a></h4>
                                        @if($item->excerpt)<p>{{ $item->excerpt }}</p>@endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    <section class="newsletter-band">
        <div class="site-wrap newsletter-inner">
            <div><span class="eyebrow">UN MOMENTO PARA PONERNOS AL DÍA</span><h2>La ciudad, en buenas historias.</h2><p>Un resumen local que vale la pena leer, directo a tu correo.</p></div>
            <a class="button button-dark" href="#footer-newsletter-title">Apuntarme al boletín @include('components.icon', ['name' => 'arrow-right', 'size' => 16])</a>
        </div>
    </section>

    @if($moreNews->isNotEmpty())
        <section class="channel-section site-wrap" aria-labelledby="more-news-title">
            <div class="section-title-row" data-reveal="up">
                <div><span class="eyebrow">SIGUE LEYENDO</span><h2 id="more-news-title">Más noticias</h2></div>
                <a class="text-link" href="{{ route('news.search') }}">Explorar archivo @include('components.icon', ['name' => 'arrow-right', 'size' => 15])</a>
            </div>
            <div class="story-grid story-grid-three">
                @foreach($moreNews as $card)
                    @include('news.partials.article-card', ['card' => $card])
                @endforeach
            </div>
        </section>
    @endif

    @foreach($fullWidthBanners as $fullBanner)
        <aside class="full-banner-band site-wrap" aria-label="Anuncio: {{ $fullBanner->title }}" data-reveal="up">
            <span class="banner-label">PUBLICIDAD LOCAL · {{ $fullBanner->title }}</span>
            @if($fullBanner->target_url)
                <a class="full-banner-media" href="{{ $fullBanner->target_url }}" target="_blank" rel="noopener noreferrer sponsored">
                    <img src="{{ $fullBanner->image_url }}" alt="{{ $fullBanner->title }}" loading="lazy" decoding="async">
                </a>
            @else
                <div class="full-banner-media">
                    <img src="{{ $fullBanner->image_url }}" alt="{{ $fullBanner->title }}" loading="lazy" decoding="async">
                </div>
            @endif
        </aside>
    @endforeach
@endsection
