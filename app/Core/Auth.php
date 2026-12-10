<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private static ?array $user = null;

    private static bool $resolved = false;

    private static bool $viaToken = false;

    public static function startSession(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_name((string) ($config['name'] ?? 'futsal_session'));
        session_set_cookie_params([
            'lifetime' => (int) ($config['lifetime'] ?? 0),
            'path' => '/',
            'domain' => '',
            'secure' => (bool) ($config['secure'] ?? false),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }

        self::$resolved = true;

        $authorization = Request::header('Authorization');
        $token = Request::bearerToken();

        if ($authorization !== null) {
            if ($token === null) {
                return null;
            }

            $statement = Database::pdo()->prepare(
                'SELECT u.id, u.first_name, u.last_name, u.email, u.phone, u.role, u.status, u.created_at
                 FROM auth_tokens t
                 INNER JOIN users u ON u.id = t.user_id
                 WHERE t.token_hash = ?
                   AND t.expires_at > NOW()
                   AND u.status = \'active\'
                 LIMIT 1'
            );
            $statement->execute([hash('sha256', $token)]);
            $user = $statement->fetch();

            if ($user === false) {
                return null;
            }

            self::$viaToken = true;
            self::$user = $user;

            $touch = Database::pdo()->prepare('UPDATE auth_tokens SET last_used_at = NOW() WHERE token_hash = ?');
            $touch->execute([hash('sha256', $token)]);

            return self::$user;
        }

        $userId = $_SESSION['user_id'] ?? null;

        if ($userId === null) {
            return null;
        }

        $statement = Database::pdo()->prepare(
            'SELECT id, first_name, last_name, email, phone, role, status, created_at
             FROM users
             WHERE id = ? AND status = \'active\'
             LIMIT 1'
        );
        $statement->execute([(int) $userId]);
        $user = $statement->fetch();

        if ($user === false) {
            unset($_SESSION['user_id']);
            return null;
        }

        self::$user = $user;

        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function viaToken(): bool
    {
        self::user();

        return self::$viaToken;
    }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        self::$user = $user;
        self::$resolved = true;
        self::$viaToken = false;
    }

    public static function logout(): void
    {
        $token = Request::bearerToken();

        if ($token !== null) {
            $statement = Database::pdo()->prepare('DELETE FROM auth_tokens WHERE token_hash = ?');
            $statement->execute([hash('sha256', $token)]);
        }

        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        self::$user = null;
        self::$resolved = true;
    }

    public static function createToken(int $userId, int $days = 7): string
    {
        $token = bin2hex(random_bytes(32));

        $statement = Database::pdo()->prepare(
            'INSERT INTO auth_tokens (user_id, token_hash, expires_at, created_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ? DAY), NOW())'
        );
        $statement->execute([$userId, hash('sha256', $token), $days]);

        return $token;
    }

    public static function requireApi(array $roles = []): array
    {
        $user = self::user();

        if ($user === null) {
            Response::error('UNAUTHENTICATED', 'Please log in to continue.', 401);
        }

        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            Response::error('FORBIDDEN', 'You do not have permission to perform this action.', 403);
        }

        return $user;
    }

    public static function requirePage(array $roles = []): array
    {
        $user = self::user();

        if ($user === null) {
            $next = rawurlencode($_SERVER['REQUEST_URI'] ?? '/');
            Response::redirect('/login?next=' . $next);
        }

        if ($roles !== [] && !in_array($user['role'], $roles, true)) {
            http_response_code(403);
            View::render('errors/403', ['title' => 'Access denied'], 'app');
            exit;
        }

        return $user;
    }
}
