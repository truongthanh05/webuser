<?php

return [
    'name' => 'NROVIPXYZ',
    'content_updated_at' => '2026-12-07',
    'downloads' => [
        'windows' => ['name' => 'Windows', 'enabled' => env('DOWNLOAD_WINDOWS_ENABLED', false), 'url' => env('DOWNLOAD_WINDOWS_URL'), 'version' => env('DOWNLOAD_WINDOWS_VERSION'), 'updated_at' => env('DOWNLOAD_WINDOWS_UPDATED_AT'), 'checksum' => env('DOWNLOAD_WINDOWS_SHA256')],
        'android' => ['name' => 'Android', 'enabled' => env('DOWNLOAD_ANDROID_ENABLED', false), 'url' => env('DOWNLOAD_ANDROID_URL'), 'version' => env('DOWNLOAD_ANDROID_VERSION'), 'updated_at' => env('DOWNLOAD_ANDROID_UPDATED_AT'), 'checksum' => env('DOWNLOAD_ANDROID_SHA256')],
        'ios' => ['name' => 'iOS', 'enabled' => env('DOWNLOAD_IOS_ENABLED', false), 'url' => env('DOWNLOAD_IOS_URL'), 'version' => env('DOWNLOAD_IOS_VERSION'), 'updated_at' => env('DOWNLOAD_IOS_UPDATED_AT'), 'checksum' => env('DOWNLOAD_IOS_SHA256')],
        'jar' => ['name' => 'Java ME', 'enabled' => env('DOWNLOAD_JAR_ENABLED', false), 'url' => env('DOWNLOAD_JAR_URL'), 'version' => env('DOWNLOAD_JAR_VERSION'), 'updated_at' => env('DOWNLOAD_JAR_UPDATED_AT'), 'checksum' => env('DOWNLOAD_JAR_SHA256')],
    ],
    'contacts' => [
        'zalo' => env('CONTACT_ZALO_URL', 'https://zalo.me/g/hiuutmdymhjhamkchmbh'),
        'telegram' => env('CONTACT_TELEGRAM_URL', 'https://t.me/Thuyenkhongchim'),
    ],
];
