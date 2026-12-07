@extends('layouts.portal')
@section('title', 'Đổi mật khẩu — NROVIPXYZ')
@section('content')
<div class="container account-shell"><x-account-nav/><section class="auth-card password-card"><h1>Đổi mật khẩu</h1><p class="auth-hint">Thoát game trước khi đổi.</p><x-flash/><form method="post" action="{{ route('account.password.update') }}" class="account-form">@csrf
<label for="current_password">Mật khẩu hiện tại<input id="current_password" type="password" name="current_password" maxlength="100" autocomplete="current-password" required></label>
<label for="new_password">Mật khẩu mới<input id="new_password" type="password" name="password" minlength="6" maxlength="100" autocomplete="new-password" required></label>
<label for="password_confirmation">Nhập lại mật khẩu mới<input id="password_confirmation" type="password" name="password_confirmation" minlength="6" maxlength="100" autocomplete="new-password" required></label>
<button type="submit" class="button primary full"><x-icon name="key"/>Đổi mật khẩu</button></form></section></div>
@endsection
