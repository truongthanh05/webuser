@extends('layouts.portal')
@section('title', (request()->routeIs('forum') ? 'Diễn đàn thông tin' : 'Cẩm nang người chơi').' — NROVIPXYZ')
@section('content')
<div class="page-banner"><div class="container"><h1>{{ request()->routeIs('forum') ? 'Diễn đàn thông tin' : 'Cẩm nang người chơi' }}</h1></div></div>
<div class="container content-shell">

<x-player-notice/>
<form action="{{ url()->current() }}" method="get" class="search-form" role="search"><label class="search-field"><x-icon name="search"/><span class="sr-only">Tìm kiếm cẩm nang</span><input name="q" value="{{ $query }}" placeholder="Tìm hướng dẫn…" maxlength="120" type="search"></label>@if($category)<input type="hidden" name="category" value="{{ $category }}">@endif<button class="button primary" type="submit">Tìm kiếm</button></form>
@error('q')<p role="alert">{{ $message }}</p>@enderror
<nav class="category-filters" aria-label="Lọc chuyên mục"><a @class(['filter-chip', 'active' => !$category]) href="{{ url()->current().'?'.http_build_query(['q' => $query]) }}">Tất cả <span>{{ $guideCount }}</span></a>@foreach($categories as $key => $item)<a @class(['filter-chip', 'active' => $category === $key]) href="{{ url()->current().'?'.http_build_query(['q' => $query, 'category' => $key]) }}"><x-icon :name="$item['icon']"/>{{ $item['label'] }}</a>@endforeach</nav>
<div class="two-column"><section class="feed-panel"><div class="feed-heading"><h2>{{ $query ? 'Kết quả tìm kiếm' : ($categories[$category]['label'] ?? 'Tất cả hướng dẫn') }}</h2><span>{{ $articles->total() }} bài viết</span></div>@forelse($articles as $article)<x-article-row :article="$article"/>@empty<div class="empty-state"><x-icon name="search"/><h2>Chưa tìm thấy bài phù hợp</h2><p>Thử từ ngắn hơn, nhập không dấu hoặc chọn chuyên mục khác.</p><a class="button outline" href="{{ route('guides') }}">Xem tất cả hướng dẫn</a></div>@endforelse
@if($articles->hasPages())<nav class="pagination" aria-label="Phân trang">@for($p = 1; $p <= $articles->lastPage(); $p++)<a @class(['active' => $articles->currentPage() === $p]) href="{{ $articles->url($p) }}" @if($articles->currentPage() === $p) aria-current="page" @endif>{{ $p }}</a>@endfor</nav>@endif</section></div></div>
@endsection
