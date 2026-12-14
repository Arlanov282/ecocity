{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($pages as $page)
    <url>
        <loc>{{ $page['loc'] }}</loc>
@if ($page['lastmod'])
        <lastmod>{{ \Carbon\Carbon::parse($page['lastmod'])->toAtomString() }}</lastmod>
@endif
    </url>
@endforeach
@foreach ($events as $event)
    <url>
        <loc>{{ route('events.show', $event) }}</loc>
        <lastmod>{{ $event->updated_at->toAtomString() }}</lastmod>
    </url>
@endforeach
</urlset>
