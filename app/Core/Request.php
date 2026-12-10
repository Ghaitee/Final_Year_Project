<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private static ?array $body = null;

    public static function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = rawurldecode($path);

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function isApi(): bool
    {
        return str_starts_with(self::path(), '/api');
    }

    public static function body(): array
    {
        if (self::$body !== null) {
            return self::$body;
        }

        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');

        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw ?: '[]', true);
            self::$body = is_array($decoded) ? $decoded : [];
        } else {
            self::$body = $_POST;
        }

        return self::$body;
    }

    public static function input(string $key, mixed $default = null): mixed
    {
        $body = self::body();

        return array_key_exists($key, $body) ? $body[$key] : $default;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return array_key_exists($key, $_GET) ? $_GET[$key] : $default;
    }

    public static function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        if (isset($_SERVER[$key])) {
            return $_SERVER[$key];
        }

        if (strcasecmp($name, 'Content-Type') === 0 && isset($_SERVER['CONTENT_TYPE'])) {
            return $_SERVER['CONTENT_TYPE'];
        }

        return null;
    }

    public static function bearerToken(): ?string
    {
        $header = self::header('Authorization');

        if ($header === null) {
            return null;
        }

        if (preg_match('/^Bearer\s+(\S+)$/i', $header, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    public static function ip(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
}
