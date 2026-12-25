@extends('layouts.portal')
@section('title', 'NROVIPXYZ — Diễn đàn Ngọc Rồng')
@section('content')
<div class="portal-banner-wrap"><section class="portal-banner container" aria-label="NROVIPXYZ">
    <img class="portal-banner-art" src="{{ asset('images/hero.webp') }}" alt="Rồng xanh và chiến binh NROVIPXYZ" width="1792" height="1024" fetchpriority="high">
    <div class="portal-banner-shade"></div>
    <div class="portal-banner-content"><span class="banner-caption">NGỌC RỒNG ONLINE</span><h1>NRO<span>VIP</span>XYZ</h1><x-platform-buttons/></div>
</section></div>
<div class="container portal-main">
    <div class="player-toolbar">
        @auth
            <a href="{{ route('account') }}" class="player-name"><x-icon name="user"/>{{ $gameProfile->player_name ?? auth()->user()->display_name }}</a>
            <a href="{{ route('account.donate') }}"><x-icon name="wallet"/>Nạp Coin</a>
            <a href="{{ route('account.giftcode') }}"><x-icon name="gift"/>Giftcode</a>
            <a href="{{ route('account.history') }}"><x-icon name="history"/>Lịch sử</a>

            <form method="post" action="{{ route('logout') }}">@csrf<button type="submit"><x-icon name="exit"/>Thoát</button></form>
        @else
            <a href="{{ route('login') }}" class="toolbar-login"><x-icon name="user"/>Đăng nhập</a>
            <a href="{{ route('guides.show', 'lo-trinh-khoi-dau') }}"><x-icon name="compass"/>Tân thủ</a>
            <button type="button" data-support-open><x-icon name="chat"/>Liên hệ</button>
        @endauth
    </div>
    <x-player-notice/>
    <section id="forum-board" class="forum-board" aria-label="Diễn đàn thông tin">
        <x-forum-tabs active="forum"/>
        <div class="board-tools"><span>CẨM NANG GAME <small>· <x-content-date :date="$articles->max('updated_at')"/></small></span><form action="{{ route('guides') }}" method="get" role="search"><label><x-icon name="search"/><span class="sr-only">Tìm hướng dẫn</span><input name="q" type="search" maxlength="120" placeholder="Tìm hướng dẫn…"></label><button type="submit" class="sr-only">Tìm</button></form></div>
        @foreach($articles as $article)<x-article-row :article="$article"/>@endforeach
    </section>
</div>
@endsection
