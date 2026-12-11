@extends('layouts.portal')
@section('title', 'Top nạp — NROVIPXYZ')
@section('content')
<div class="container account-shell"><section class="history-panel"><h1>Top 10 nạp</h1><p>Tính theo tiền nạp đã được xác nhận.</p><table><thead><tr><th>Hạng</th><th>Nhân vật</th><th>Tổng nạp</th></tr></thead><tbody>@forelse($top as $i=>$row)<tr><td>{{ $i+1 }}</td><td>{{ $row['name'] }}</td><td>{{ number_format($row['total_vnd'],0,',','.') }}đ</td></tr>@empty<tr><td colspan="3">Chưa có giao dịch được xác nhận.</td></tr>@endforelse</tbody></table></section></div>
@endsection
