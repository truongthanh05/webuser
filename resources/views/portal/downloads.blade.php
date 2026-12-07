@extends('layouts.portal')
@section('title', 'Tải game — NROVIPXYZ')
@section('content')
<div class="container content-shell"><section class="download-stage"><h1>Tải game</h1><x-platform-buttons/><p class="muted">{{ collect($downloads)->contains('available', true) ? 'Chọn phiên bản phù hợp.' : 'Liên kết tải đang được cập nhật.' }}</p></section></div>
@endsection
