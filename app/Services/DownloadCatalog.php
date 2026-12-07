<?php

namespace App\Services;

class DownloadCatalog
{
    public function all(): array
    {
        $downloads = [];
        foreach ([
            'android' => ['label' => 'APK', 'icon' => 'android', 'class' => 'apk'],
            'ios' => ['label' => 'iOS', 'icon' => 'apple', 'class' => 'ios'],
            'windows' => ['label' => 'PC', 'icon' => 'monitor', 'class' => 'pc'],
        ] as $platform => $presentation) {
            $settings = config('portal.downloads.'.$platform, []);
            $url = $settings['url'] ?? null;
            $available = $platform !== 'ios'
                && filter_var($settings['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)
                && is_string($url) && filter_var($url, FILTER_VALIDATE_URL)
                && parse_url($url, PHP_URL_SCHEME) === 'https';
            $downloads[$platform] = $presentation + [
                'available' => (bool) $available,
                'url' => $available ? $url : null,
                'status' => $platform === 'ios' ? 'Chưa hỗ trợ' : ($available ? 'Tải ngay' : 'Đang cập nhật'),
            ];
        }
        return $downloads;
    }
}
