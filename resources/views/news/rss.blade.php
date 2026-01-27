{!! '<'.'?'.'xml version="1.0" encoding="UTF-8" ?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom">
    <channel>
        <title>{{ config('app.name') }} - Sports News</title>
        <link>{{ route('news.index') }}</link>
        <description>Latest sports news, match reports, and analysis</description>
        <language>en-us</language>
        <atom:link href="{{ route('news.rss') }}" rel="self" type="application/rss+xml" />
        <lastBuildDate>{{ now()->toRfc822String() }}</lastBuildDate>
        
        @foreach($news as $article)
        <item>
            <title>{{ $article->title }}</title>
            <link>{{ route('news.show', $article->slug) }}</link>
            <guid>{{ route('news.show', $article->slug) }}</guid>
            <description><![CDATA[{!! $article->excerpt !!}]]></description>
            <pubDate>{{ $article->published_at->toRfc822String() }}</pubDate>
            @if($article->categories && $article->categories->isNotEmpty())
                @foreach($article->categories as $category)
                <category>{{ $category->name }}</category>
                @endforeach
            @endif
            @if($article->author)
            <author>{{ $article->author }}</author>
            @endif
        </item>
        @endforeach
    </channel>
</rss>