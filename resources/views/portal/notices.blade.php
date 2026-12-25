@extends('layouts.portal')
@section('title', 'Thông báo — NROVIPXYZ')
@section('content')
<div class="page-banner"><div class="container"><div class="eyebrow">GÓC THÔNG TIN CHÍNH THỨC</div><h1>Thông báo dành cho bạn</h1></div></div>
<div class="container narrow content-shell">
    <section class="simple-panel">
        <span class="badge attention">Phiên bản mới</span>
        <h2>Vòng quay Hắc Long, 13 boss mới và 5 tab</h2>
        <p>Hãy cập nhật client để mở đủ tính năng trên PC và điện thoại.</p>
        <a class="button primary" href="{{ route('guides.show', 'cap-nhat-phien-ban-moi') }}">Xem toàn bộ thay đổi</a>
        <a class="text-link" href="{{ route('downloads') }}">Tải game</a>
    </section>
    <section class="simple-panel">
        <h2>Hướng dẫn tính năng mới</h2>
        <p><a class="text-link" href="{{ route('guides.show', 'pet-rong-nhi') }}">Tiến hóa và khai ấn Pet Rồng Nhí</a></p>
        <p><a class="text-link" href="{{ route('guides.show', 'than-an') }}">Khắc Thần Ấn theo 9 hướng sức mạnh</a></p>
        <p><a class="text-link" href="{{ route('guides.show', 'noi-tai-tai-loc') }}">Mở Nội tại Tài Lộc khi treo farm</a></p>
    </section>
    <section class="simple-panel">
        <h2>Cẩm nang người chơi</h2>
        <p>Tìm lộ trình khởi đầu, trang bị, chuyển sinh, sư phụ, đệ tử, hợp thể và săn boss.</p>
        <p>Đọc kỹ quy tắc mất SM khi chuyển sinh, tỷ lệ nâng cấp và cảnh báo tháo trang bị trước khi đổi loại đệ.</p>
        <a class="button primary" href="{{ route('guides') }}">Đọc cẩm nang</a>
    </section>
    <section class="simple-panel">
        <h2>Thông tin boss và shop có thể thay đổi</h2>
        <p>Các bảng trong bài viết là thông tin tham chiếu. Trước khi săn, nhấn <kbd>B</kbd> trong game để mở Dò Boss và xem vị trí, trạng thái, phần thưởng hiện hành. Khi mua hoặc nâng cấp, đọc thông tin xác nhận tại NPC.</p>
        <a class="text-link" href="{{ route('guides.show', 'san-boss-do-boss') }}">Hướng dẫn sử dụng Dò Boss</a>
    </section>
</div>
@endsection
