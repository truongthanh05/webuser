@extends('layouts.portal')
@section('title', 'Tài khoản — NROVIPXYZ')
@section('content')
<div class="container account-shell"><x-account-nav/><section class="account-profile"><img src="{{ asset('images/game/419.png') }}" width="64" height="64" alt=""><div><h1>{{ $gameProfile->player_name ?? auth()->user()->display_name }}</h1><p>{{ $gameProfile->username }}</p></div><form method="post" action="{{ route('logout') }}">@csrf<button type="submit" class="button outline"><x-icon name="exit"/>Đăng xuất</button></form></section><div class="account-actions">
<a href="{{ route('account.donate') }}"><span class="icon-tile orange"><x-icon name="wallet"/></span><strong>Donate chuyển khoản</strong><span class="pending-label">Sắp mở</span></a>
<a href="{{ route('account.giftcode') }}"><span class="icon-tile purple"><x-icon name="gift"/></span><strong>Giftcode</strong><span class="pending-label">Sắp mở</span></a>
<a href="{{ route('account.history') }}"><span class="icon-tile blue"><x-icon name="history"/></span><strong>Lịch sử</strong></a>
<a href="{{ route('account.password') }}"><span class="icon-tile green"><x-icon name="key"/></span><strong>Đổi mật khẩu</strong></a></div></div>
@endsection
