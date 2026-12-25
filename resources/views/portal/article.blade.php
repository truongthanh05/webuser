@extends('layouts.portal')
@section('title', $article['title'].' — NROVIPXYZ')
@section('description', $article['description'])
@section('ogtype', 'article')
@section('content')
<div class="reading-progress" aria-hidden="true"><span id="reading-progress"></span></div>
<div class="container article-shell"><nav class="breadcrumbs" aria-label="Đường dẫn"><a href="{{ route('home') }}">Trang chủ</a><span>/</span><a href="{{ route('guides') }}">Cẩm nang</a><span>/</span><a href="{{ route('guides', ['category' => $article['category']]) }}">{{ $article['category_info']['label'] }}</a></nav><div class="reading-layout"><article class="article-paper"><header class="article-header"><span class="article-category">{{ $article['category_info']['label'] }}</span><h1>{{ $article['title'] }}</h1><p class="article-deck">{{ $article['description'] }}</p><div class="article-byline"><span class="editor-avatar">N</span><span><strong>Ban biên tập NROVIPXYZ</strong><small>Cập nhật <x-content-date :date="$article['updated_at']"/> · {{ $article['minutes'] }} phút đọc</small></span><button class="icon-button" type="button" data-copy-link aria-label="Sao chép liên kết bài viết"><x-icon name="copy"/></button></div></header><div class="content-caution"><x-icon name="bell"/><p>Giá, chỉ số và phần thưởng có thể được điều chỉnh. Kiểm tra thông tin trong game, đặc biệt tại <strong>Dò Boss</strong>, để biết cấu hình hiện hành.</p></div>
@isset($noelLeaderboard)
    @include('portal.partials.noel-leaderboard')
@endisset
@if($article['paths'])
    @include('portal.partials.power-paths', ['paths' => $article['paths']])
@endif
<div @class(['article-body', 'compact-guide' => in_array($article['id'], [27, 28, 29, 30], true)])>{!! $html !!}</div><div class="article-end"><x-icon name="check"/><p>Đã đọc xong? Tiếp tục khám phá những cơ chế khác trong cẩm nang.</p><a href="{{ route('guides') }}">Về cẩm nang</a></div></article>
<aside class="reading-sidebar"><div class="toc-panel"><div class="eyebrow">TRONG BÀI VIẾT NÀY</div><nav aria-label="Mục lục">@foreach($article['paths'] as $key => $planet)<a href="#huong-{{ $key }}">{{ $planet['name'] }} · 3 hướng</a>@endforeach @foreach($toc as $item)<a href="#{{ $item['id'] }}">{{ $item['title'] }}</a>@endforeach</nav><button type="button" class="motion-control" data-motion-toggle aria-pressed="false">Tắt hiệu ứng nhấn</button></div>@if($related->isNotEmpty())<section class="related-panel"><h2>Đọc tiếp</h2>@foreach($related as $item)<a href="{{ route('guides.show', $item['slug']) }}">{{ $item['title'] }}<x-icon name="chevron"/></a>@endforeach</section>@endif</aside></div></div>
@endsection
