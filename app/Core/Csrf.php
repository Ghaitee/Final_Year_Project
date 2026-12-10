<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }

        return (string) $_SESSION['_csrf'];
    }

    public static function validate(?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        return hash_equals(self::token(), $token);
    }

    public static function enforce(): void
    {
        if (Auth::viaToken()) {
            return;
        }

        $token = Request::header('X-CSRF-Token') ?? (string) Request::input('_csrf', '');

        if (!self::validate($token)) {
            Response::error('CSRF_TOKEN_INVALID', 'Your session security token is invalid. Refresh the page and try again.', 419);
        }
    }
}
