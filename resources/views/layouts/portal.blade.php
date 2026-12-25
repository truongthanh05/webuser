<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'NROVIPXYZ — Hành trình của bạn, sức mạnh của bạn')</title>
    <meta name="description" content="@yield('description', 'Cổng thông tin NROVIPXYZ. Cẩm nang người chơi mới, chuyển sinh, trang bị, đệ tử và săn boss. Khám phá và bắt đầu hành trình của bạn.')">
    <meta name="theme-color" content="#0c292d">
    <meta property="og:title" content="@yield('title', 'NROVIPXYZ — Cộng đồng chiến binh')">
    <meta property="og:description" content="@yield('description', 'Đọc cẩm nang, tìm hướng đi và sẵn sàng cho hành trình NROVIPXYZ.')">
    <meta property="og:type" content="@yield('ogtype', 'website')">
    <meta property="og:image" content="{{ asset('images/hero.webp') }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale" content="vi_VN">
    @if(request()->hasAny(['q', 'category', 'page']) || request()->routeIs('login*', 'account*'))<meta name="robots" content="noindex,follow">@endif
    <link rel="canonical" href="{{ request()->routeIs('forum') ? route('guides') : url()->current() }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
<link rel="stylesheet" href="{{ asset('payments.css') }}?v={{ filemtime(public_path('payments.css')) }}">
@if(request()->routeIs('account.donate'))<script src="{{ asset('payments.js') }}?v={{ filemtime(public_path('payments.js')) }}" defer></script>@endif
@isset($noelLeaderboard)
    <link rel="stylesheet" href="{{ asset('noel-leaderboard.css') }}?v={{ filemtime(public_path('noel-leaderboard.css')) }}">
    <script src="{{ asset('noel-leaderboard.js') }}?v={{ filemtime(public_path('noel-leaderboard.js')) }}" defer></script>
@endisset
    <link rel="stylesheet" href="{{ asset('li-xi.css') }}?v={{ filemtime(public_path('li-xi.css')) }}">
@if(request()->routeIs('home', 'forum', 'guides', 'guides.show'))
    <link rel="stylesheet" href="{{ asset('player-guide.css') }}?v={{ filemtime(public_path('player-guide.css')) }}">
@endif
@if(request()->routeIs('home', 'forum', 'guides'))
    <script src="{{ asset('player-notice.js') }}?v={{ filemtime(public_path('player-notice.js')) }}" defer></script>
@endif
</head>
<body class="portal-v2">
<a href="#main" class="skip-link">Đến nội dung chính</a>
<div class="age-bar"><span class="age-label">12+</span> Chơi điều độ, nghỉ ngơi hợp lý.</div>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ route('home') }}" aria-label="NROVIPXYZ — Trang chủ"><span class="dragon-ball"><span>★</span><span>★</span><span>★</span><span>★</span></span><span>NRO<span class="brand-accent">VIP</span>XYZ</span></a>
        <button type="button" class="menu-toggle icon-button" data-menu-toggle aria-label="Mở menu" aria-expanded="false" aria-controls="main-nav"><x-icon name="menu"/></button>
        <nav id="main-nav" class="main-nav" aria-label="Điều hướng chính">
            <a href="{{ route('home') }}" @class(['active' => request()->routeIs('home')])>Trang chủ</a>
            <a href="{{ route('guides') }}" @class(['active' => request()->routeIs('guides*')])>Cẩm nang</a>
            <a href="{{ route('forum') }}" @class(['active' => request()->routeIs('forum')])>Diễn đàn</a>
            <a href="{{ route('downloads') }}" @class(['active' => request()->routeIs('downloads')])>Tải game</a>
            <a href="{{ route('faq') }}" @class(['active' => request()->routeIs('faq')])>Hỏi đáp</a>
        </nav>
        <a class="account-button" href="{{ auth()->check() ? route('account') : route('login') }}"><x-icon name="user"/><span>{{ auth()->check() ? 'Tài khoản' : 'Đăng nhập' }}</span></a>
    </div>
</header>
<main id="main">@yield('content')</main>
<footer class="site-footer">
    <div class="container footer-compact"><span>© {{ date('Y') }} <strong>NRO<span class="brand-accent">VIP</span>XYZ</strong></span><div><a href="{{ route('support') }}">Liên hệ</a><a href="{{ route('policy') }}">Nội quy</a></div></div>
</footer>
<button type="button" class="support-float" data-support-open><x-icon name="chat"/><span>Hỗ trợ</span></button>
<dialog class="account-dialog support-dialog" id="support-dialog" aria-labelledby="support-heading"><button class="icon-button dialog-close" type="button" data-dialog-close aria-label="Đóng"><x-icon name="close"/></button><div class="dialog-brand">NRO<span>VIP</span>XYZ</div><h2 id="support-heading">Liên hệ & báo lỗi</h2><x-contacts/><p class="contact-status" role="status" aria-live="polite"></p><button type="button" class="button outline full" data-dialog-close>Đóng</button></dialog>
<div class="toast" role="status" aria-live="polite" id="toast" hidden></div>
<div class="li-xi-rain" aria-hidden="true">
    @for ($i = 0; $i < 24; $i++)
        <span></span>
    @endfor
</div>
</body>
</html>
