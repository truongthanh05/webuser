@php($platforms = app(\App\Services\DownloadCatalog::class)->all())
<div class="platform-buttons" aria-label="Tải game">
    @foreach($platforms as $platform)
        @if($platform['available'])
            <a class="platform-button platform-{{ $platform['class'] }}" href="{{ $platform['url'] }}" rel="noopener noreferrer"><x-icon :name="$platform['icon']"/><span>{{ $platform['label'] }}<small class="block text-xs font-medium">{{ $platform['status'] }}</small></span></a>
        @else
            <button type="button" class="platform-button platform-{{ $platform['class'] }}" disabled aria-disabled="true" title="{{ $platform['status'] }}"><x-icon :name="$platform['icon']"/><span>{{ $platform['label'] }}<small class="block text-xs font-medium">{{ $platform['status'] }}</small></span></button>
        @endif
    @endforeach
</div>
