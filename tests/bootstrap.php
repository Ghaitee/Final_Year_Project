<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

/*
 * PHPUnit runs against a dedicated MySQL/MariaDB database so the development
 * and demo database (`futsal_booking`) is never touched. Create the test
 * database on demand from the same credentials as `.env.testing` / `.env`.
 */
$testDatabase = 'futsal_booking_test';

if (preg_match('/^[a-z0-9_]+_test$/', $testDatabase) !== 1) {
    fwrite(STDERR, "Invalid test database name: {$testDatabase}\n");
    exit(1);
}

$credentials = [
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_USERNAME' => 'root',
    'DB_PASSWORD' => '',
];

foreach ([__DIR__.'/../.env.testing', __DIR__.'/../.env'] as $envFile) {
    if (! is_file($envFile)) {
        continue;
    }

    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);

        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));

        if (array_key_exists($key, $credentials)) {
            $credentials[$key] = trim($value, "\"'");
        }
    }
}

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%s', $credentials['DB_HOST'], $credentials['DB_PORT']),
        $credentials['DB_USERNAME'],
        $credentials['DB_PASSWORD'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $pdo->exec(
        "CREATE DATABASE IF NOT EXISTS `{$testDatabase}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
} catch (Throwable $exception) {
    fwrite(STDERR, "Unable to prepare the test database '{$testDatabase}': {$exception->getMessage()}\n");
    exit(1);
}
