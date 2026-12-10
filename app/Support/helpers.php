<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;

if (! function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = number_format($value, 2, '.', ',');

        if (str_ends_with($formatted, '.00')) {
            $formatted = substr($formatted, 0, -3);
        }

        return 'Rs '.$formatted;
    }
}

if (! function_exists('format_date')) {
    function format_date(?string $date, string $format = 'D, j M Y'): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        try {
            return CarbonImmutable::parse($date)->format($format);
        } catch (Throwable) {
            return $date;
        }
    }
}

if (! function_exists('format_time')) {
    function format_time(?string $time): string
    {
        if ($time === null || $time === '') {
            return '—';
        }

        try {
            return CarbonImmutable::parse($time)->format('g:i A');
        } catch (Throwable) {
            return $time;
        }
    }
}

if (! function_exists('format_datetime')) {
    function format_datetime(?string $datetime, string $format = 'j M Y, g:i A'): string
    {
        if ($datetime === null || $datetime === '') {
            return '—';
        }

        try {
            return CarbonImmutable::parse($datetime)->format($format);
        } catch (Throwable) {
            return $datetime;
        }
    }
}

if (! function_exists('status_label')) {
    function status_label(?string $status): string
    {
        return match ($status) {
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'expired' => 'Expired',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'active' => 'Active',
            'suspended' => 'Suspended',
            'success' => 'Successful',
            'failed' => 'Failed',
            'initiated' => 'Initiated',
            'earned' => 'Earned',
            'reversed' => 'Reversed',
            default => $status !== null && $status !== '' ? ucfirst($status) : '—',
        };
    }
}

if (! function_exists('status_tone')) {
    function status_tone(?string $status): string
    {
        return match ($status) {
            'confirmed', 'success', 'approved', 'active', 'earned', 'completed' => 'good',
            'pending', 'initiated' => 'warn',
            'cancelled', 'expired', 'failed', 'rejected', 'suspended', 'reversed' => 'bad',
            default => 'neutral',
        };
    }
}

if (! function_exists('role_label')) {
    function role_label(?string $role): string
    {
        return match ($role) {
            'customer' => 'Player',
            'owner' => 'Venue owner',
            'admin' => 'Administrator',
            default => ucfirst((string) $role),
        };
    }
}

if (! function_exists('role_home')) {
    function role_home(?string $role = null): string
    {
        return match ($role) {
            'owner' => '/owner/dashboard',
            'admin' => '/admin/dashboard',
            default => '/dashboard',
        };
    }
}

if (! function_exists('initials')) {
    function initials(array|string|null $user): string
    {
        if ($user === null) {
            return '?';
        }

        if (is_string($user)) {
            return strtoupper(substr($user, 0, 1));
        }

        $first = (string) ($user['first_name'] ?? '');
        $last = (string) ($user['last_name'] ?? '');

        return strtoupper(substr($first, 0, 1).substr($last, 0, 1));
    }
}

if (! function_exists('duration_label')) {
    function duration_label(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours === 0) {
            return $remaining.' min';
        }

        if ($remaining === 0) {
            return $hours.' hr'.($hours > 1 ? 's' : '');
        }

        return $hours.' hr '.$remaining.' min';
    }
}

if (! function_exists('day_name')) {
    function day_name(int $day): string
    {
        return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$day] ?? '';
    }
}

if (! function_exists('json_attr')) {
    function json_attr(mixed $value): string
    {
        return htmlspecialchars(
            (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}

if (! function_exists('api_user_array')) {
    /**
     * Normalise an authenticated model into the flat array shape used by the API.
     *
     * @return array<string, mixed>|null
     */
    function api_user_array(?object $user): ?array
    {
        if ($user === null) {
            return null;
        }

        return [
            'id' => (int) $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'status' => $user->status,
            'created_at' => isset($user->created_at)
                ? \Carbon\CarbonImmutable::parse((string) $user->created_at)->format('Y-m-d H:i:s')
                : null,
        ];
    }
}

if (! function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        session()->push('_flashes', ['type' => $type, 'message' => $message]);
    }
}

if (! function_exists('flashes')) {
    /**
     * @return array<int, array{type: string, message: string}>
     */
    function flashes(): array
    {
        return session()->pull('_flashes', []);
    }
}

if (! function_exists('web_user')) {
    /**
     * @return array<string, mixed>|null
     */
    function web_user(): ?array
    {
        $user = \Illuminate\Support\Facades\Auth::user();

        if ($user === null || $user->status !== 'active') {
            return null;
        }

        return api_user_array($user);
    }
}

if (! function_exists('require_web_user')) {
    /**
     * @param  array<int, string>  $roles
     * @return array<string, mixed>
     */
    function require_web_user(array $roles = []): array
    {
        $user = web_user();

        if ($user === null) {
            $next = rawurlencode(request()->getRequestUri());

            throw new \Illuminate\Http\Exceptions\HttpResponseException(
                redirect('/login?next='.$next)
            );
        }

        if ($roles !== [] && ! in_array($user['role'], $roles, true)) {
            abort(403);
        }

        return $user;
    }
}
