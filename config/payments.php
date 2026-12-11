<?php
return [
    'enabled'=>(bool)env('SEPAY_ENABLED',false),
    'api_base_url'=>env('SEPAY_API_BASE_URL','https://userapi.sepay.vn/v2'),
    'api_token'=>env('SEPAY_API_TOKEN',''),
    'bank_id'=>env('SEPAY_BANK_ACCOUNT_ID',''),
    'bank_account'=>env('SEPAY_BANK_ACCOUNT',''),
    'bank_code'=>env('SEPAY_BANK_CODE','MB'),
    'bank_bin'=>env('SEPAY_BANK_BIN','970422'),
    'account_name'=>env('SEPAY_ACCOUNT_NAME',''),
    'webhook_key'=>env('SEPAY_WEBHOOK_API_KEY',''),
    'qr_base_url'=>'https://vietqr.app/img',
    'content'=>env('SEPAY_DEFAULT_CONTENT','NAP GAME'),
    'start_at'=>env('SEPAY_RECONCILE_FROM','2026-12-11 00:00:00'),
];
