{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach(['home', 'guides', 'downloads', 'faq', 'notices', 'support', 'policy'] as $name)
<url><loc>{{ route($name) }}</loc></url>
@endforeach
@foreach($articles as $article)
<url><loc>{{ route('guides.show', $article['slug']) }}</loc><lastmod>{{ $article['updated_at'] }}</lastmod></url>
@endforeach
</urlset>
