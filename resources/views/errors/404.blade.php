@extends('layouts.portal')
@section('title', 'Không tìm thấy trang — NROVIPXYZ')
@section('content')<div class="container narrow content-shell empty-state"><span class="icon-tile green"><x-icon name="compass"/></span><h1>Có vẻ bạn đã lạc đường.</h1><p>Trang này không tồn tại hoặc đã được chuyển sang địa chỉ khác.</p><a class="button primary" href="{{ route('guides') }}">Tìm trong cẩm nang</a></div>@endsection
