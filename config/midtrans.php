<?php

$isProduction = filter_var(env('MIDTRANS_IS_PRODUCTION', false), FILTER_VALIDATE_BOOLEAN);

return [
    'merchant_id' => (string) env('MIDTRANS_MERCHANT_ID', ''),
    'client_key' => (string) env('MIDTRANS_CLIENT_KEY', ''),
    'server_key' => (string) env('MIDTRANS_SERVER_KEY', ''),
    'signature_secret_key' => (string) (env('MIDTRANS_SIGNATURE_SECRET_KEY') ?: env('MIDTRANS_SERVER_KEY', '')),
    'is_production' => $isProduction,
    'is_sanitized' => filter_var(env('MIDTRANS_IS_SANITIZED', true), FILTER_VALIDATE_BOOLEAN),
    'is_3ds' => filter_var(env('MIDTRANS_IS_3DS', true), FILTER_VALIDATE_BOOLEAN),
    'snap_js_url' => $isProduction
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',
];
