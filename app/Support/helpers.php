<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $GLOBALS['config'] ?? [];

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}

if (!function_exists('base_path')) {
    function base_path(string $path = ''): string
    {
        return BASE_PATH . ($path !== '' ? '/' . ltrim($path, '/') : '');
    }
}

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path) === 1) {
            return $path;
        }

        return '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $relative = 'assets/' . ltrim($path, '/');
        $file = base_path('public/' . $relative);
        $version = is_file($file) ? '?v=' . filemtime($file) : '';

        return url($relative) . $version;
    }
}

if (!function_exists('money')) {
    function money(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = number_format($value, 2, '.', ',');

        if (str_ends_with($formatted, '.00')) {
            $formatted = substr($formatted, 0, -3);
        }

        return 'Rs ' . $formatted;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'D, j M Y'): string
    {
        if ($date === null || $date === '') {
            return '—';
        }

        $timestamp = strtotime($date);

        return $timestamp === false ? $date : date($format, $timestamp);
    }
}

if (!function_exists('format_time')) {
    function format_time(?string $time): string
    {
        if ($time === null || $time === '') {
            return '—';
        }

        $timestamp = strtotime($time);

        return $timestamp === false ? $time : date('g:i A', $timestamp);
    }
}

if (!function_exists('format_datetime')) {
    function format_datetime(?string $datetime, string $format = 'j M Y, g:i A'): string
    {
        if ($datetime === null || $datetime === '') {
            return '—';
        }

        $timestamp = strtotime($datetime);

        return $timestamp === false ? $datetime : date($format, $timestamp);
    }
}

if (!function_exists('status_label')) {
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

if (!function_exists('status_tone')) {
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

if (!function_exists('role_label')) {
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

if (!function_exists('role_home')) {
    function role_home(?string $role = null): string
    {
        return match ($role) {
            'owner' => '/owner/dashboard',
            'admin' => '/admin/dashboard',
            default => '/dashboard',
        };
    }
}

if (!function_exists('initials')) {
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

        return strtoupper(substr($first, 0, 1) . substr($last, 0, 1));
    }
}

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        $_SESSION['_flashes'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flashes')) {
    function flashes(): array
    {
        $messages = $_SESSION['_flashes'] ?? [];
        unset($_SESSION['_flashes']);

        return $messages;
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('current_path')) {
    function current_path(): string
    {
        return Request::path();
    }
}

if (!function_exists('duration_label')) {
    function duration_label(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        if ($hours === 0) {
            return $remaining . ' min';
        }

        if ($remaining === 0) {
            return $hours . ' hr' . ($hours > 1 ? 's' : '');
        }

        return $hours . ' hr ' . $remaining . ' min';
    }
}

if (!function_exists('day_name')) {
    function day_name(int $day): string
    {
        return ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'][$day] ?? '';
    }
}

if (!function_exists('json_attr')) {
    function json_attr(mixed $value): string
    {
        return e((string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
