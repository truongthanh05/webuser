@extends('layouts.portal')
@section('title', $feature.' — NROVIPXYZ')
@section('content')
<div class="container account-shell"><x-account-nav/><section class="feature-pending"><img src="{{ asset('images/game/'.($feature === 'Giftcode' ? '5004.png' : '4028.png')) }}" alt="" width="70" height="70"><h1>{{ $feature }}</h1><span class="pending-label">Sắp mở</span></section></div>
@endsection
