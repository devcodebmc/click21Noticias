<article class="story-card" data-reveal="up">
    <a class="story-image" href="{{ route('news.article', $card->slug) }}" tabindex="-1" aria-hidden="true">
        @if($card->featured_image)
            <img src="{{ $card->featured_image_url }}" alt="{{ $card->image_alt ?: $card->title }}" loading="lazy" decoding="async">
        @else
            <span class="image-placeholder" aria-hidden="true">C21</span>
        @endif
        @if($card->hasVideo())
            <span class="story-video-badge">VIDEO</span>
        @elseif($card->is_reportaje)
            <span class="story-video-badge">REPORTAJE</span>
        @endif
    </a>
    <div class="story-card-body">
        <div class="story-byline">Por <strong>{{ $card->author_name ?: ($card->author?->name ?? 'Redacción Click 21') }}</strong></div>
        <h3><a href="{{ route('news.article', $card->slug) }}">{{ $card->title }}</a></h3>
        @if($card->excerpt)
            <p>{{ $card->excerpt }}</p>
        @endif
        <div class="story-kicker story-meta">
            @if($card->category)
                <a href="{{ route('category.show', $card->category->slug) }}">{{ $card->category->name }}</a>
            @endif
            <time datetime="{{ $card->published_at?->toAtomString() }}">{{ $card->published_at?->translatedFormat('d M · H:i') }}</time>
        </div>
    </div>
</article>
