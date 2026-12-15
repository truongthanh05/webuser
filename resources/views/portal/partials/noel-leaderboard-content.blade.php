<header class="noel-ranking-header">
    <span class="noel-ranking-season">🎄 ĐƯỜNG ĐUA GIÁNG SINH <span>HOT</span></span>
    <h2 id="noel-ranking-title">Top 10 Tất, vớ Giáng Sinh</h2>
    <p>Vinh danh những chiến binh đang sở hữu nhiều Tất nhất!</p>
    <span class="noel-ranking-rule">Túi đồ + Rương đồ · Tính cả Tất khóa và không khóa</span>
</header>
@if($noelLeaderboard['status'] === 'stale')
    <p class="noel-ranking-alert" role="status">Chưa tải được dữ liệu mới. Đang hiển thị bảng đã lưu; web sẽ tự thử lại.</p>
@elseif($noelLeaderboard['status'] === 'unavailable')
    <p class="noel-ranking-alert" role="status">Chưa kết nối được dữ liệu xếp hạng. Web sẽ tự thử lại sau 10 phút.</p>
@elseif($noelLeaderboard['status'] === 'updating')
    <p class="noel-ranking-alert" role="status">Đang cập nhật bảng xếp hạng, vui lòng chờ trong giây lát.</p>
@endif
@if(count($noelLeaderboard['rows']))
    <div class="noel-podium">
        @foreach(array_slice($noelLeaderboard['rows'], 0, 3) as $index => $row)
            <article class="noel-podium-card noel-rank-{{ $index + 1 }}">
                <span class="noel-podium-place">TOP {{ $index + 1 }}</span>
                <span class="noel-podium-medal" aria-hidden="true">{{ ['👑', '🥈', '🥉'][$index] }}</span>
                <h3>{{ $row['name'] }}</h3>
                <strong>{{ number_format($row['total'], 0, ',', '.') }} <small>Tất</small></strong>
                <span class="noel-podium-caption">{{ ['Ngôi sao Giáng Sinh', 'Chiến binh bứt phá', 'Thợ săn nổi bật'][$index] }}</span>
            </article>
        @endforeach
    </div>
    @if(count($noelLeaderboard['rows']) > 3)
        <div class="noel-ranking-table-wrap">
            <table class="noel-ranking-table">
                <caption class="sr-only">Các vị trí từ 4 đến 10 theo tổng Tất trong túi và rương</caption>
                <thead><tr><th scope="col">Hạng</th><th scope="col">Nhân vật</th><th scope="col">Số Tất</th></tr></thead>
                <tbody>@foreach(array_slice($noelLeaderboard['rows'], 3) as $index => $row)
                    <tr><td><span class="noel-rank-number">{{ str_pad((string) ($index + 4), 2, '0', STR_PAD_LEFT) }}</span></td><th scope="row">{{ $row['name'] }}</th><td>{{ number_format($row['total'], 0, ',', '.') }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
    @endif
@elseif($noelLeaderboard['status'] === 'ready')
    <div class="noel-ranking-empty"><span aria-hidden="true">🎁</span><h3>Đường đua đang chờ bạn!</h3><p>Chưa có nhân vật sở hữu Tất, vớ Giáng Sinh trong dữ liệu đã lưu.</p></div>
@endif
<footer class="noel-ranking-footer">
    @if($noelLeaderboard['updated_at'])
        <span>Cập nhật: <time datetime="{{ \Illuminate\Support\Carbon::createFromTimestamp($noelLeaderboard['updated_at'])->toIso8601String() }}">{{ \Illuminate\Support\Carbon::createFromTimestamp($noelLeaderboard['updated_at'])->timezone('Asia/Ho_Chi_Minh')->format('H:i:s d/m/Y') }}</time> (giờ Việt Nam)</span>
    @endif
    <span>Tự làm mới mỗi 10 phút · Đồng số Tất: ưu tiên ID nhân vật nhỏ hơn.</span>
    <p>Xếp theo số Tất hiện có, không cộng dồn Tất đã dùng. Sau khi sử dụng hoặc giao dịch, thứ hạng thay đổi ở lượt cập nhật sau khi game lưu dữ liệu xuống DB.</p>
    <p class="noel-ranking-alert" data-noel-refresh-error hidden></p>
</footer>
