<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

final class ShareViewData
{
    public function handle(Request $request, Closure $next): Response
    {
        $authUser = Auth::user();

        if ($authUser !== null && $authUser->status !== 'active') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $authUser = null;
        }

        View::share('user', $authUser !== null ? api_user_array($authUser) : null);
        View::share('currentPath', '/'.ltrim($request->path(), '/'));
        View::share('flashes', $request->is('api/*') ? [] : flashes());

        return $next($request);
    }
}
