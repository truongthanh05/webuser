@extends('layouts.portal')
@section('title', 'Câu hỏi thường gặp — NROVIPXYZ')
@section('content')
<div class="page-banner"><div class="container"><div class="eyebrow">MỘT CHÚT GIẢI ĐÁP, THÊM NHIỀU TỰ TIN</div><h1>Bạn hỏi, cẩm nang trả lời.</h1><p>Những điều thường gặp trên hành trình của người chơi mới.</p></div></div>
<div class="container narrow content-shell"><label class="search-field faq-search"><x-icon name="search"/><span class="sr-only">Lọc câu hỏi</span><input type="search" id="faq-search" placeholder="Tìm câu hỏi… Có thể nhập không dấu."></label><p class="filter-result" id="faq-count" aria-live="polite">{{ $faqs->count() }} câu hỏi</p><div class="faq-list">@foreach($faqs as $faq)<details class="faq-item"><summary>{{ $faq['question'] }}<span>+</span></summary><div><p>{{ $faq['answer'] }}</p></div></details>@endforeach</div><div class="empty-state" id="faq-empty" hidden><h2>Chưa tìm thấy câu hỏi</h2><p>Thử tìm với từ khóa khác hoặc xem toàn bộ cẩm nang.</p></div><div class="info-note"><x-icon name="book"/><p>Cần bảng chi phí hoặc hướng dẫn từng bước? <a href="{{ route('guides') }}">Đọc cẩm nang đầy đủ</a>.</p></div></div>
@endsection
