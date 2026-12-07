<?php

return [
    'name' => 'NROVIPXYZ',
    'content_updated_at' => '2026-12-07',
    'downloads' => [
        'windows' => ['name' => 'Windows', 'enabled' => env('DOWNLOAD_WINDOWS_ENABLED', false), 'url' => env('DOWNLOAD_WINDOWS_URL'), 'version' => env('DOWNLOAD_WINDOWS_VERSION'), 'updated_at' => env('DOWNLOAD_WINDOWS_UPDATED_AT'), 'checksum' => env('DOWNLOAD_WINDOWS_SHA256')],
        'android' => ['name' => 'Android', 'enabled' => env('DOWNLOAD_ANDROID_ENABLED', false), 'url' => env('DOWNLOAD_ANDROID_URL'), 'version' => env('DOWNLOAD_ANDROID_VERSION'), 'updated_at' => env('DOWNLOAD_ANDROID_UPDATED_AT'), 'checksum' => env('DOWNLOAD_ANDROID_SHA256')],
    ],
    'contacts' => [
        'zalo' => env('CONTACT_ZALO_URL', 'https://zalo.me/g/hiuutmdymhjhamkchmbh'),
        'telegram' => env('CONTACT_TELEGRAM_URL', 'https://t.me/Thuyenkhongchim'),
    ],
];
