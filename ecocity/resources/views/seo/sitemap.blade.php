{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach (['home', 'about', 'events.index', 'volunteer'] as $route)
    <url>
        <loc>{{ route($route) }}</loc>
        @if ($route === 'events.index' && $lastEvent)<lastmod>{{ $lastEvent->toAtomString() }}</lastmod>@endif
    </url>
@endforeach
@foreach ($events as $event)
    <url>
        <loc>{{ route('events.show', $event) }}</loc>
        <lastmod>{{ $event->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
