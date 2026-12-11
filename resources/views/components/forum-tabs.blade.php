@props(['active'=>'forum'])
<nav class="forum-tabs" aria-label="Mục diễn đàn">
    <a href="{{ route('home') }}#forum-board" @class(['active'=>$active==='forum']) @if($active==='forum') aria-current="page" @endif><x-icon name="book"/>Diễn đàn</a>
    <a href="{{ route('payments.top') }}#forum-board" @class(['top-tab', 'active'=>$active==='top']) @if($active==='top') aria-current="page" @endif><x-icon name="trophy"/>TOP NẠP <span class="top-tab-tag">10</span></a>
    <button type="button" data-support-open><x-icon name="help"/>Báo lỗi</button>
</nav>
