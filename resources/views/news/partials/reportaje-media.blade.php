<figure class="reportaje-media">
@if($item->video_source === 'upload' && $item->video_path)
    <div class="reportaje-video-box">
        <video controls preload="none" playsinline @if($item->featured_image_url) poster="{{ $item->featured_image_url }}" @endif src="{{ $item->video_file_url }}"></video>
    </div>
@elseif($item->embed_video_url)
    <div class="reportaje-video-box">
        <iframe
            src="{{ $item->embed_video_url }}"
            title="Video de {{ $item->title }}"
            loading="lazy"
            allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share; fullscreen"
            allowfullscreen
        ></iframe>
    </div>
@elseif($item->isDirectVideoUrl())
    <div class="reportaje-video-box">
        <video controls preload="none" playsinline @if($item->featured_image_url) poster="{{ $item->featured_image_url }}" @endif src="{{ $item->video_url }}"></video>
    </div>
@elseif($item->video_url)
    <a class="reportaje-photo-box" href="{{ $item->video_url }}" target="_blank" rel="noopener noreferrer">
        @if($item->featured_image)
            <img src="{{ $item->featured_image_url }}" alt="{{ $item->image_alt ?: $item->title }}" loading="lazy" decoding="async">
        @else
            <span class="image-placeholder" aria-hidden="true">VIDEO</span>
        @endif
        <span class="story-video-badge">VER VIDEO EXTERNO ↗</span>
    </a>
@else
    <a class="reportaje-photo-box" href="{{ route('news.article', $item->slug) }}" tabindex="-1" aria-hidden="true">
        @if($item->featured_image)
            <img src="{{ $item->featured_image_url }}" alt="{{ $item->image_alt ?: $item->title }}" loading="lazy" decoding="async">
        @else
            <span class="image-placeholder" aria-hidden="true">C21</span>
        @endif
        <span class="story-video-badge">CRÓNICA</span>
    </a>
@endif
</figure>
