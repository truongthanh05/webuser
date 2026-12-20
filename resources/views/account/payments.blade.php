@extends('layouts.portal')
@section('title', 'Nạp và đổi Coin — NROVIPXYZ')
@section('content')
@php
    $money=fn($n)=>number_format($n,0,',','.');
    $rewardName=fn($r)=>[-1=>'Vàng',-2=>'Ngọc',-3=>'Hồng ngọc',-4=>'Coupon'][$r['id']] ?? ($data['catalog_names'][$r['id']] ?? 'Vật phẩm');
    $first=$data['wallet']['first_order_id']===null;
@endphp
<div class="container account-shell"><x-account-nav/>
<section class="payment-panel" data-payments data-pending="{{ $data['pending']['id'] ?? '' }}" data-rate="{{ $data['settings']['coin_per_vnd'] }}" data-balance="{{ $data['wallet']['balance'] }}" data-exchange-enabled="{{ $data['exchange_enabled'] ? '1' : '0' }}">
    <header class="coin-hero">
        <div><span class="coin-eyebrow">TRẠM COIN · NROVIPXYZ</span><h1>Nạp nhẹ tay.<br>Nhận quà liền tay.</h1><p>{{ $gameProfile->player_name ?? auth()->user()->username }} · {{ $money($data['settings']['coin_per_vnd']) }} Coin / 1đ</p></div>
        <div class="coin-wallet"><span class="coin-orb" aria-hidden="true">✦</span><div><span>Coin của bạn</span><strong data-wallet-balance>{{ $money($data['wallet']['balance']) }} Coin</strong><a href="#doi-coin" data-payment-jump="exchange">Đổi quà ngay ↗</a></div></div>
    </header>
    @if(session('status'))<p class="payment-notice success" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<p class="payment-notice" role="alert">{{ $errors->first() }}</p>@endif
    <div class="coin-substats"><span><x-icon name="wallet"/>Đã nạp <strong data-total-coin>{{ $money($data['wallet']['total_coin']) }} Coin</strong></span><span><x-icon name="flame"/>VIP <strong data-vip-streak>{{ $data['wallet']['streak'] }} ngày</strong></span><a href="{{ route('payments.top') }}"><x-icon name="trophy"/>Top 10 nạp</a></div>

    <section id="payment-order" hidden aria-live="polite" class="coin-card active-order">
        <div class="payment-heading"><div><span class="coin-eyebrow">GIAO DỊCH CỦA BẠN</span><h2 data-order-code></h2></div><strong class="order-badge" data-order-state></strong></div>
        <p class="order-timer" data-order-countdown></p>
        <div class="payment-qr" data-bank-details><div class="qr-frame"><img data-order-qr alt="QR thanh toán MBBank" width="260" height="300" hidden></div><div class="bank-instructions"><h3>Quét QR bằng ứng dụng ngân hàng</h3><p>MBBank · <span data-order-holder></span></p><div class="bank-value"><span>Tài khoản nhận (VA)<strong data-order-va></strong></span><button type="button" data-copy-va aria-label="Sao chép tài khoản nhận"><x-icon name="copy"/>Chép</button></div><div class="bank-value"><span>Chuyển đúng số tiền<strong><span data-order-amount></span>đ</strong></span><button type="button" data-copy-amount aria-label="Sao chép số tiền"><x-icon name="copy"/>Chép</button></div><p class="payment-note">Giữ nguyên số tiền, nội dung có thể để mặc định. Không dùng QR hết hạn hoặc đã hủy.</p><form data-cancel-form method="post">@csrf<button class="button outline">Hủy giao dịch này</button></form></div></div>
        <p data-copy-status role="status"></p><div class="order-rewards" data-order-rewards></div><a href="{{ route('account.donate') }}">Xem số dư và lịch sử mới nhất →</a>
    </section>

    <nav class="coin-tabs" aria-label="Nạp và đổi Coin" data-payment-tabs>
        <a href="#nap-coin" data-payment-tab="deposit"><x-icon name="wallet"/>Nạp Coin</a><a href="#doi-coin" data-payment-tab="exchange"><x-icon name="gift"/>Đổi Coin</a><a href="#qua-nap" data-payment-tab="rewards"><x-icon name="sparkles"/>Quà nạp</a><a href="#lich-su-nap" data-payment-tab="history"><x-icon name="history"/>Lịch sử</a>
    </nav>
    <section id="nap-coin" class="coin-card" data-payment-pane="deposit">
        <div class="payment-heading"><div><span class="coin-eyebrow">BƯỚC 1 · CHỌN MỆNH GIÁ</span><h2>Bạn muốn nạp bao nhiêu?</h2></div><span class="coin-pill">Chuyển khoản MBBank</span></div>
        <ol class="coin-steps"><li><b>1</b>Chọn số tiền</li><li><b>2</b>Quét QR</li><li><b>3</b>Coin vào ví</li></ol>
        @if(!$data['enabled'])<p class="payment-notice">Thanh toán đang tạm đóng. Bạn vẫn có thể xem lịch sử bên dưới.</p>@endif
        <p class="first-nudge" data-first-only @if(!$first) hidden @endif><x-icon name="gift"/>Bạn còn ưu đãi nạp đầu. <a href="#qua-nap" data-payment-jump="rewards">Xem quà trước khi nạp →</a></p>
        <form method="post" action="{{ route('payments.create') }}" data-deposit-form>@csrf<input type="hidden" name="request_key" value="{{ $requestKey }}"><div class="payment-packages">@foreach($data['settings']['packages'] as $amount)<label class="coin-package"><input type="radio" name="amount" value="{{ $amount }}" required><span class="package-check" aria-hidden="true">✓</span><strong>{{ $money($amount) }}<small>đ</small></strong><span class="package-coins">✦ {{ $money($amount*$data['settings']['coin_per_vnd']) }} Coin</span></label>@endforeach</div><div class="deposit-checkout"><p data-package-preview>Chọn một mệnh giá để tiếp tục.</p><button class="button coin-primary" @disabled(!$data['enabled'])>Tạo mã QR →</button></div></form>
        <p class="payment-note" data-pending-hint hidden>Bạn có giao dịch đang chờ ở phía trên. Thanh toán hoặc hủy giao dịch đó trước khi tạo mã mới.</p><p class="payment-note">Sau khi ngân hàng được xác nhận, Coin sẽ tự vào ví. Không cần gửi ảnh biên lai.</p>
    </section>

    <section id="doi-coin" class="coin-card" data-payment-pane="exchange">
        <div class="payment-heading"><div><span class="coin-eyebrow">CỬA HÀNG ĐỔI THƯỞNG</span><h2>Coin trong ví, quà trong game</h2></div><span class="coin-pill violet">Chọn quà bạn thích</span></div><p>Chọn gói → xác nhận đổi → nhận quà khi nhân vật online và túi đủ chỗ.</p>
        @if(!$data['exchange_enabled'])<p class="payment-notice">Đổi Coin đang tạm đóng.</p>@endif
        <div class="payment-offers">
        @php($svip=$data['settings']['svip'])
        <form method="post" action="{{ route('payments.exchange') }}" class="coin-offer" data-exchange-form data-svip="1" data-offer-enabled="{{ $svip['enabled'] && $data['svip']['available'] ? '1' : '0' }}" data-cost="{{ $svip['cost'] }}" data-name="SVIP +{{ $svip['days'] }} ngày">
            @csrf<input type="hidden" name="sku" value="svip-30d"><input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_cost" value="{{ $svip['cost'] }}"><input type="hidden" name="expected_days" value="{{ $svip['days'] }}">
            <span class="offer-emblem" aria-hidden="true"><x-icon name="gift"/></span><h3>SVIP · {{ $svip['days'] }} ngày</h3>
            <p>Điểm danh mỗi ngày tại NPC trong nhà của bạn. Quà mỗi ngày:</p>
            <ul class="offer-rewards">@foreach($svip['rewards'] as $r)<li><strong>{{ $money($r['quantity']) }}</strong> {{ $rewardName($r) }}</li>@endforeach</ul>
            <p>Mua thêm cộng tiếp hạn còn lại. Tính cả ngày mua, sang ngày lúc 00:00 giờ Việt Nam. Bỏ ngày không nhận bù. Quà theo cấu hình tại lúc điểm danh.</p>
            @if($data['svip']['remaining_days']>0)<p><strong>Còn {{ $data['svip']['remaining_days'] }} ngày</strong> · Hết hạn 00:00 {{ $data['svip']['expires_on'] }} (VN). {{ $data['svip']['claimed_today'] ? 'Đã điểm danh hôm nay.' : 'Hôm nay chưa điểm danh.' }}</p>@else<p>Chưa có SVIP đang hiệu lực.</p>@endif
            @if(!$data['svip']['available'])<p>Cần cập nhật server để mở SVIP.</p>@elseif(!$svip['enabled'])<p>Tạm ngừng bán; SVIP đã mua vẫn điểm danh bình thường.</p>@endif
            <div class="offer-bottom"><strong class="offer-price">✦ {{ $money($svip['cost']) }} Coin</strong><button class="button coin-primary" @disabled(!$data['exchange_enabled'] || !$svip['enabled'] || !$data['svip']['available'] || $data['wallet']['balance'] < $svip['cost'])>{{ $data['svip']['remaining_days']>0 ? 'Gia hạn SVIP' : 'Đổi SVIP' }}</button><small data-offer-hint></small></div>
        </form>
        @foreach($data['settings']['exchange'] as $offer)<form method="post" action="{{ route('payments.exchange') }}" class="coin-offer" data-exchange-form data-cost="{{ $offer['cost'] }}" data-name="{{ $offer['name'] }}">@csrf<input type="hidden" name="sku" value="{{ $offer['id'] }}"><input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}"><span class="offer-emblem" aria-hidden="true"><x-icon name="gift"/></span><h3>{{ $offer['name'] }}</h3><ul class="offer-rewards">@foreach($offer['rewards'] as $r)<li><strong>{{ $money($r['quantity']) }}</strong> {{ $rewardName($r) }}</li>@endforeach</ul><div class="offer-bottom"><strong class="offer-price">✦ {{ $money($offer['cost']) }} Coin</strong><button class="button coin-primary" @disabled(!$data['exchange_enabled'] || $data['wallet']['balance'] < $offer['cost'])>Đổi ngay</button><small data-offer-hint>{{ $data['wallet']['balance'] < $offer['cost'] ? 'Cần thêm '.$money($offer['cost']-$data['wallet']['balance']).' Coin' : 'Sẵn sàng đổi thưởng' }}</small></div></form>@endforeach</div><p class="payment-note">Offline hoặc túi đầy? Quà vẫn được giữ để cấp sau, không cần đổi lại.</p>
    </section>

    <section id="qua-nap" class="coin-card" data-payment-pane="rewards">
        <div class="payment-heading"><div><span class="coin-eyebrow">THƯỞNG TỰ ĐỘNG</span><h2>Nạp Coin, nhận thêm quà</h2></div><span class="coin-pill">Tiêu Coin vẫn giữ tích lũy</span></div>
        @foreach(['first'=>['Quà nạp đầu','Chỉ lần nạp thành công đầu tiên. Nhận một mốc cao nhất đủ điều kiện.'],'normal'=>['Quà tích lũy','Tổng Coin nạp thành công. Mỗi mốc được nhận một lần.'],'vip'=>['VIP hằng ngày','Nạp liên tiếp từ ngày 2 để nhận quà tăng dần. Bỏ một ngày sẽ về ngày 1.']] as $kind=>[$title,$description])
            @if($kind!=='first' || $first)
            <details class="payment-rules reward-{{ $kind }}" @if($kind==='vip') hidden @endif @if($kind==='first') data-first-only open @endif><summary><span>{{ $title }}<small>{{ $description }}</small></span><span aria-hidden="true">＋</span></summary><div class="reward-tier-grid">@forelse($data['settings'][$kind] as $tier)<article class="reward-tier"><span class="tier-label">@if($kind==='vip')Ngày {{ $tier['day'] }} · @endif{{ $tier['name'] }}</span><h3>✦ {{ $money($tier['coin']) }} Coin</h3><ul>@foreach($tier['rewards'] as $r)<li>{{ $money($r['quantity']) }} × {{ $rewardName($r) }}</li>@endforeach</ul></article>@empty<p>Chưa có mốc thưởng.</p>@endforelse</div></details>
            @endif
        @endforeach
        <p class="payment-note">Quà được cấp tự động, không cần bấm nhận. Ngày nạp tính theo lúc xác nhận thành công, giờ Việt Nam. <span hidden>VIP nhận theo nhóm ngày cao nhất đã đạt; không cộng thêm quà của các nhóm ngày trước.</span></p>
    </section>

    <section id="lich-su-nap" class="coin-card" data-payment-pane="history">
        <div class="payment-heading"><div><span class="coin-eyebrow">GIAO DỊCH CÁ NHÂN</span><h2 id="payment-history">Lịch sử nạp &amp; đổi</h2></div><span class="coin-pill">Trang {{ $data['history_page'] }}</span></div>
        <div class="history-scroll"><table><thead><tr><th>Thời gian</th><th>Mã giao dịch</th><th>Loại</th><th>Giá trị</th><th>Trạng thái</th></tr></thead><tbody>@forelse($data['orders'] as $o)<tr><td>{{ $o['created_at'] }}</td><td><a href="{{ route('account.donate',['order'=>$o['id']]) }}#payment-order">{{ $o['order_code'] }}</a></td><td>{{ $o['kind']==='deposit'?'Nạp tiền':'Đổi Coin' }}</td><td><strong>{{ $money($o['total_vnd']) }} {{ $o['kind']==='deposit'?'đ':'Coin' }}</strong></td><td><span class="coin-state state-{{ $o['status'] }}">{{ ['pending_payment'=>'Chờ thanh toán','pending_delivery'=>'Đang cấp quà','completed'=>'Hoàn tất','expired'=>'Hết hạn','cancelled'=>'Đã hủy','failed'=>'Cần kiểm tra'][$o['status']] ?? $o['status'] }}</span></td></tr>@empty<tr><td colspan="5" class="payment-empty">Chưa có giao dịch. Lần nạp đầu tiên của bạn sẽ xuất hiện ở đây.</td></tr>@endforelse</tbody></table></div>
        <details class="payment-rules"><summary>Biến động Coin</summary><div class="history-scroll"><table><thead><tr><th>Thời gian</th><th>Thay đổi</th><th>Số dư sau</th></tr></thead><tbody>@forelse($data['ledger'] as $e)<tr><td>{{ $e['created_at'] }}</td><td>{{ $e['delta']>0?'+':'' }}{{ $money($e['delta']) }}</td><td>{{ $money($e['balance_after']) }} Coin</td></tr>@empty<tr><td colspan="3">Chưa có biến động Coin.</td></tr>@endforelse</tbody></table></div></details>
        <details class="payment-rules"><summary>Lịch sử quà nạp</summary><div class="history-scroll"><table><thead><tr><th>Thời gian</th><th>Nhóm thưởng</th><th>Mốc / Kỳ</th></tr></thead><tbody>@forelse($data['claims'] as $c)<tr><td>{{ $c['created_at'] }}</td><td>{{ ['first'=>'Nạp đầu','normal'=>'Tích lũy','vip'=>'VIP ngày'][$c['kind']] ?? $c['kind'] }}</td><td>{{ $c['tier_id'] }} · {{ $c['period_key'] }}</td></tr>@empty<tr><td colspan="3">Chưa có quà nạp.</td></tr>@endforelse</tbody></table></div></details>
        <nav class="pagination" aria-label="Lịch sử thanh toán">@if($data['history_page']>1)<a href="{{ route('account.donate',['history_page'=>$data['history_page']-1]) }}#lich-su-nap">← Trang trước</a>@endif<span>Trang {{ $data['history_page'] }}</span>@if($data['has_more'])<a href="{{ route('account.donate',['history_page'=>$data['history_page']+1]) }}#lich-su-nap">Trang sau →</a>@endif</nav>
    </section>
    <dialog class="coin-confirm" data-exchange-dialog aria-labelledby="exchange-title"><form method="dialog"><button class="coin-dialog-close" aria-label="Đóng">×</button></form><span class="offer-emblem" aria-hidden="true"><x-icon name="gift"/></span><h2 id="exchange-title">Xác nhận đổi quà</h2><p data-confirm-name></p><div data-confirm-rewards></div><dl><div><dt>Coin sử dụng</dt><dd data-confirm-cost></dd></div><div><dt>Số dư còn lại</dt><dd data-confirm-remaining></dd></div></dl><p class="payment-note">Quà sẽ được cấp vào nhân vật của tài khoản này khi online và túi đủ chỗ.</p><button type="button" class="button coin-primary full" data-confirm-exchange>Xác nhận đổi</button></dialog>
</section></div>
@endsection
