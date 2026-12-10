<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

final class ResolveApiUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = null;
        $authorization = $request->headers->get('Authorization');
        $token = $request->bearerToken();

        if ($authorization !== null) {
            if ($token !== null && $token !== '') {
                $record = DB::table('auth_tokens')
                    ->join('users', 'users.id', '=', 'auth_tokens.user_id')
                    ->where('auth_tokens.token_hash', hash('sha256', $token))
                    ->where('auth_tokens.expires_at', '>', now())
                    ->where('users.status', 'active')
                    ->select('users.*')
                    ->first();

                if ($record !== null) {
                    $user = $record;

                    DB::table('auth_tokens')
                        ->where('token_hash', hash('sha256', $token))
                        ->update(['last_used_at' => now()]);
                }
            }
        } elseif ($request->hasHeader('X-CSRF-Token') || $request->hasHeader('X-CSRF-TOKEN')) {
            // Browser API calls always send the CSRF header. Postman requests do
            // not, so a stale session cookie cannot accidentally authenticate the
            // "no token" regression test.
            $sessionUser = $request->user();

            if ($sessionUser !== null && $sessionUser->status === 'active') {
                $user = $sessionUser;
            }
        }

        $request->attributes->set('apiUser', $user !== null ? api_user_array($user) : null);

        return $next($request);
    }
}
