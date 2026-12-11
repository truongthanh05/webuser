@extends('layouts.portal')
@section('title', 'Top nạp — NROVIPXYZ')
@section('content')
<div class="container account-shell"><x-account-nav/>
<section class="forum-board" id="forum-board"><x-forum-tabs active="top"/>
    <header class="leaderboard-hero"><span class="leaderboard-emblem" aria-hidden="true"><x-icon name="trophy"/></span><span class="coin-eyebrow">BẢNG VINH DANH</span><h1>Top 10 nạp</h1><p>Những chiến binh đồng hành cùng NROVIPXYZ</p><span class="leaderboard-caption">Xếp hạng theo tổng tiền nạp đã xác nhận</span></header>
    @if(count($top))
    <div class="leaderboard-podium">@foreach(array_slice($top,0,3) as $i=>$row)<article class="podium-card rank-{{ $i+1 }}"><span class="podium-rank">TOP {{ $i+1 }}</span><span class="podium-medal" aria-hidden="true">{{ ['♛','✦','★'][$i] }}</span><h2>{{ $row['name'] }}</h2><strong>{{ number_format($row['total_vnd'],0,',','.') }}<small>đ</small></strong><span>Chiến binh {{ ['dẫn đầu','bứt phá','nổi bật'][$i] }}</span></article>@endforeach</div>
    <div class="leaderboard-list">@foreach(array_slice($top,3) as $i=>$row)<div class="leaderboard-row"><span class="leaderboard-position">{{ str_pad((string)($i+4),2,'0',STR_PAD_LEFT) }}</span><strong>{{ $row['name'] }}</strong><span>{{ number_format($row['total_vnd'],0,',','.') }}đ</span></div>@endforeach</div>
    @else<div class="leaderboard-empty"><x-icon name="trophy"/><h2>Bảng vinh danh đang chờ bạn</h2><p>Chưa có giao dịch nạp được xác nhận.</p></div>@endif
    <div class="leaderboard-cta"><p>Mỗi lần đồng hành, thêm một bước bứt phá.</p><a class="button coin-primary" href="{{ auth()->check() ? route('account.donate') : route('login') }}">Nạp Coin →</a></div>
</section></div>
@endsection
