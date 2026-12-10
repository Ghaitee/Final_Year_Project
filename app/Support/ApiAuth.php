<?php

declare(strict_types=1);

namespace App\Support;

use App\Exceptions\ApiException;
use App\Models\AuthToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class ApiAuth
{
    /**
     * @return array<string, mixed>
     */
    public static function require(Request $request, array $roles = []): array
    {
        $user = self::user($request);

        if ($user === null) {
            throw new ApiException('UNAUTHENTICATED', 'Please log in to continue.', 401);
        }

        if ($roles !== [] && ! in_array($user['role'], $roles, true)) {
            throw new ApiException('FORBIDDEN', 'You do not have permission to perform this action.', 403);
        }

        return $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(Request $request): ?array
    {
        return $request->attributes->get('apiUser');
    }

    public static function issueToken(int $userId, int $days = 7): string
    {
        $token = bin2hex(random_bytes(32));

        AuthToken::create([
            'user_id' => $userId,
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays($days),
            'created_at' => now(),
        ]);

        return $token;
    }

    public static function revokeBearer(Request $request): void
    {
        $token = $request->bearerToken();

        if ($token !== null && $token !== '') {
            DB::table('auth_tokens')->where('token_hash', hash('sha256', $token))->delete();
        }
    }

    public static function establishBrowserSession(Request $request, int $userId): void
    {
        if (! $request->ajax()) {
            return;
        }

        Auth::loginUsingId($userId);
        $request->session()->regenerate();
    }
}
