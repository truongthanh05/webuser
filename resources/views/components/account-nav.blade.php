<nav class="account-nav" aria-label="Tài khoản">
    <a href="{{ route('account') }}" @class(['active' => request()->routeIs('account')])><x-icon name="user"/>Tài khoản</a>
    <a href="{{ route('account.donate') }}" @class(['active' => request()->routeIs('account.donate')])><x-icon name="wallet"/>Donate</a>
    <a href="{{ route('account.giftcode') }}" @class(['active' => request()->routeIs('account.giftcode')])><x-icon name="gift"/>Giftcode</a>
    <a href="{{ route('account.history') }}" @class(['active' => request()->routeIs('account.history')])><x-icon name="history"/>Lịch sử</a>
    <a href="{{ route('account.password') }}" @class(['active' => request()->routeIs('account.password*')])><x-icon name="key"/>Đổi mật khẩu</a>
</nav>
