@props(['article'])
<a @class(['article-row', 'compact-row', 'power-row' => $article['id'] === 7, 'update-row' => $article['id'] === 27, 'event-row' => $article['id'] === 26]) href="{{ route('guides.show', $article['slug']) }}">
    <span class="game-icon-frame"><img src="{{ asset('images/game/'.$article['image']) }}" alt="" width="42" height="42" loading="lazy"></span>
    <span class="article-row-content"><span class="row-title">{{ $article['title'] }} @if($article['badge'])<span @class(['badge', 'attention' => in_array($article['id'], [1, 6, 11])])>{{ $article['badge'] }}</span>@endif</span><span class="row-description">{{ $article['description'] }}</span></span>
    <x-icon name="chevron" class="row-chevron"/>
</a>
