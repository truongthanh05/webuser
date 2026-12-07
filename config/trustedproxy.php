<?php

return [
    // Resolved by the proxy middleware after configuration has loaded, including cached config.
    'proxies' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_PROXIES', '127.0.0.1,::1'))))),
];
