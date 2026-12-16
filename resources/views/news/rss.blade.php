{!! '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom" xmlns:content="http://purl.org/rss/1.0/modules/content/">
    <channel>
        <title>Click 21 Noticias</title>
        <link>{{ route('home') }}</link>
        <description>Historias locales, cultura y actualidad contadas desde cerca.</description>
        <language>es-MX</language>
        <atom:link href="{{ route('news.rss') }}" rel="self" type="application/rss+xml"/>
        @foreach($articles as $article)
            <item>
                <title>{{ htmlspecialchars($article->title, ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</title>
                <link>{{ route('news.article', $article->slug) }}</link>
                <guid isPermaLink="true">{{ route('news.article', $article->slug) }}</guid>
                <pubDate>{{ $article->published_at->toRfc2822String() }}</pubDate>
                @if($article->category)
                    <category>{{ htmlspecialchars($article->category->name, ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</category>
                @endif
                @if($article->excerpt)
                    <description>{{ htmlspecialchars($article->excerpt, ENT_XML1 | ENT_QUOTES, 'UTF-8') }}</description>
                @endif
                <content:encoded>{{ '<![CDATA['.$article->body.']]>' }}</content:encoded>
            </item>
        @endforeach
    </channel>
</rss>
