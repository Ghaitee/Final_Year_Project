<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'app' => [
        'name' => Env::get('APP_NAME', 'FutsalHub'),
        'env' => Env::get('APP_ENV', 'local'),
        'debug' => Env::bool('APP_DEBUG', true),
        'url' => rtrim((string) Env::get('APP_URL', 'http://127.0.0.1:8000'), '/'),
        'timezone' => Env::get('APP_TIMEZONE', 'Asia/Kathmandu'),
    ],
    'db' => [
        'host' => Env::get('DB_HOST', '127.0.0.1'),
        'port' => Env::get('DB_PORT', '3306'),
        'database' => Env::get('DB_DATABASE', 'futsal_booking'),
        'username' => Env::get('DB_USERNAME', 'root'),
        'password' => Env::get('DB_PASSWORD', ''),
        'timezone' => Env::get('DB_TIMEZONE', '+05:45'),
    ],
    'session' => [
        'name' => 'futsal_session',
        'secure' => Env::bool('SESSION_SECURE', false),
        'lifetime' => 60 * 60 * 2,
    ],
    'booking' => [
        'slot_minutes' => 30,
        'hold_minutes' => (int) Env::get('BOOKING_HOLD_MINUTES', 15),
        'max_advance_days' => (int) Env::get('BOOKING_MAX_ADVANCE_DAYS', 60),
        'durations' => [30, 60, 90, 120, 150, 180],
    ],
    'payments' => [
        'mock_enabled' => Env::bool('PAYMENT_MOCK_ENABLED', true),
        'esewa' => [
            'merchant_code' => Env::get('ESEWA_MERCHANT_CODE', ''),
            'secret_key' => Env::get('ESEWA_SECRET_KEY', ''),
            'base_url' => Env::get('ESEWA_BASE_URL', 'https://rc-epay.esewa.com.np'),
        ],
        'khalti' => [
            'public_key' => Env::get('KHALTI_PUBLIC_KEY', ''),
            'secret_key' => Env::get('KHALTI_SECRET_KEY', ''),
            'base_url' => Env::get('KHALTI_BASE_URL', 'https://a.khalti.com'),
        ],
    ],
    'commission' => [
        'default_rate' => (float) Env::get('DEFAULT_COMMISSION_RATE', 10),
    ],
];
