<?php

declare(strict_types=1);

return [
    'mock_enabled' => (bool) env('PAYMENT_MOCK_ENABLED', true),
    'esewa' => [
        'merchant_code' => env('ESEWA_MERCHANT_CODE', ''),
        'secret_key' => env('ESEWA_SECRET_KEY', ''),
        'base_url' => env('ESEWA_BASE_URL', 'https://rc-epay.esewa.com.np'),
    ],
    'khalti' => [
        'public_key' => env('KHALTI_PUBLIC_KEY', ''),
        'secret_key' => env('KHALTI_SECRET_KEY', ''),
        'base_url' => env('KHALTI_BASE_URL', 'https://a.khalti.com'),
    ],
];
