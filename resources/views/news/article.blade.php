@extends('news.layout')

@section('title', ($article->seo_title ?: $article->title).' | Click 21 Noticias')
@section('og_title', $article->seo_title ?: $article->title)
@section('meta_description', $article->seo_description ?: $article->excerpt ?: 'Lee esta historia en Click 21 Noticias.')

@section('content')
    <div class="reading-progress" data-reading-progress aria-hidden="true">
        <span class="reading-progress-fill" data-reading-progress-fill></span>
    </div>
    <article class="article-page site-wrap">
        <nav class="breadcrumbs" aria-label="Ruta de navegación">
            <a href="{{ route('home') }}">Inicio</a><span aria-hidden="true">/</span>
            @if($article->category)
                <a href="{{ route('category.show', $article->category->slug) }}">{{ $article->category->name }}</a><span aria-hidden="true">/</span>
            @endif
            <span aria-current="page">{{ $article->title }}</span>
        </nav>
        <header class="article-header" data-reveal="up">
            <div class="story-kicker">
                @if($article->is_reportaje)
                    <span class="featured-label">REPORTAJE</span>
                @endif
                @if($article->category)
                    <a href="{{ route('category.show', $article->category->slug) }}">{{ $article->category->name }}</a>
                @endif
                <time datetime="{{ $article->published_at?->toAtomString() }}">{{ $article->published_at?->translatedFormat('d \d\e F, Y') }}</time>
            </div>
            <h1>{{ $article->title }}</h1>
            @if($article->excerpt)<p class="article-deck">{{ $article->excerpt }}</p>@endif
            <div class="article-byline">
                <span class="author-avatar" aria-hidden="true">{{ mb_substr($article->author_name ?: ($article->author?->name ?? 'C21'), 0, 1) }}</span>
                <span>Por <strong>{{ $article->author_name ?: ($article->author?->name ?? 'Redacción Click 21') }}</strong></span>
                <span aria-hidden="true">·</span><span>{{ $article->published_at?->diffForHumans() }}</span>
            </div>
        </header>
        @if($article->featured_image)
            <figure class="article-cover" data-reveal="up">
                <img src="{{ $article->featured_image_url }}" alt="{{ $article->image_alt ?: $article->title }}" fetchpriority="high" decoding="async">
                @if($article->image_alt)<figcaption>{{ $article->image_alt }}</figcaption>@endif
            </figure>
        @endif
        @if($article->hasVideo())
            <section class="article-video-wrap" aria-label="Video del reportaje" data-reveal="up">
                @if($article->video_source === 'upload' && $article->video_path)
                    <div class="article-video-frame">
                        <video controls preload="none" playsinline @if($article->featured_image_url) poster="{{ $article->featured_image_url }}" @endif src="{{ $article->video_file_url }}"></video>
                    </div>
                @elseif($article->embed_video_url)
                    <div class="article-video-frame">
                        <iframe
                            src="{{ $article->embed_video_url }}"
                            title="Video de {{ $article->title }}"
                            loading="lazy"
                            allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share; fullscreen"
                            allowfullscreen
                        ></iframe>
                    </div>
                @elseif($article->isDirectVideoUrl())
                    <div class="article-video-frame">
                        <video controls preload="none" playsinline @if($article->featured_image_url) poster="{{ $article->featured_image_url }}" @endif src="{{ $article->video_url }}"></video>
                    </div>
                @elseif($article->video_url)
                    <div class="article-video-external">
                        <div>
                            <span class="eyebrow">VIDEO DEL REPORTAJE</span>
                            <p>Este video está alojado en una plataforma externa.</p>
                        </div>
                        <a class="button button-red" href="{{ $article->video_url }}" target="_blank" rel="noopener noreferrer">
                            Ver video @include('components.icon', ['name' => 'arrow-up-right', 'size' => 15])
                        </a>
                    </div>
                @endif
            </section>
        @endif
        <div class="article-body-wrap">
            <div class="article-body">{!! $article->body !!}</div>
            <aside class="article-sidebar">
                <span class="eyebrow">UNA HISTORIA CLICK 21</span>
                <p>Las voces, lugares y momentos que hacen comunidad.</p>
                @include('news.partials.share-links', [
                    'shareHeading' => 'COMPARTE ESTA HISTORIA',
                    'shareNavLabel' => 'Compartir esta noticia',
                    'shareTitle' => $article->title,
                    'shareUrl' => route('news.article', $article->slug),
                ])
                @if($article->tags->isNotEmpty())
                    <div class="tag-list" aria-label="Etiquetas">
                        @foreach($article->tags as $tag)<span>#{{ $tag->name }}</span>@endforeach
                    </div>
                @endif
            </aside>
        </div>
    </article>
    @if($relatedArticles->isNotEmpty())
        <section class="latest-section related-section site-wrap" aria-labelledby="related-title">
            <div class="section-title-row"><div><span class="eyebrow">SIGUE EXPLORANDO</span><h2 id="related-title">También te puede interesar</h2></div></div>
            <div class="story-grid story-grid-three">
                @foreach($relatedArticles as $card)
                    @include('news.partials.article-card', ['card' => $card])
                @endforeach
            </div>
        </section>
    @endif
@endsection
