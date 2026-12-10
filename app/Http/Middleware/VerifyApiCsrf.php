<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyApiCsrf
{
    private const EXEMPT_PATHS = [
        'api/auth/login',
        'api/auth/register',
        'api/health',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if ($request->bearerToken() !== null) {
            return $next($request);
        }

        if (in_array($request->path(), self::EXEMPT_PATHS, true)
            || $request->is('api/payments/callback/*')) {
            return $next($request);
        }

        $token = $request->header('X-CSRF-Token')
            ?? $request->header('X-CSRF-TOKEN')
            ?? $request->input('_csrf')
            ?? $request->input('_token');

        $sessionToken = $request->hasSession() ? $request->session()->token() : null;

        if (! is_string($token) || ! is_string($sessionToken) || ! hash_equals($sessionToken, $token)) {
            throw new ApiException(
                'CSRF_TOKEN_INVALID',
                'Your session security token is invalid. Refresh the page and try again.',
                419
            );
        }

        return $next($request);
    }
}
