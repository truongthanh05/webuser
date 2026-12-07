@extends('layouts.portal')
@section('title', 'Đăng nhập — NROVIPXYZ')
@section('content')
<div class="container content-shell auth-shell"><section class="auth-card"><img class="auth-emblem" src="{{ asset('images/game/419.png') }}" width="56" height="56" alt=""><h1>Đăng nhập</h1><p class="auth-hint">Dùng tài khoản game của bạn.</p><x-flash/>
<form method="post" action="{{ route('login.submit') }}" class="account-form">@csrf
<label for="username">Tài khoản<input id="username" name="username" value="{{ old('username') }}" maxlength="20" autocomplete="username" required autofocus></label>
<label for="password">Mật khẩu<input id="password" name="password" type="password" maxlength="100" autocomplete="current-password" required></label>
<button type="submit" class="button primary full"><x-icon name="user"/>Đăng nhập</button></form>
<button class="login-help" type="button" data-support-open>Cần hỗ trợ?</button></section></div>
@endsection
