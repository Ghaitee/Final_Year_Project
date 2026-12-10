<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Router;

require __DIR__ . '/../bootstrap/app.php';

if ((bool) config('app.debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

$router = new Router();

require __DIR__ . '/../routes/web.php';
require __DIR__ . '/../routes/api.php';

// Session-authenticated state changes must include the CSRF token.
// Bearer-token API clients (Postman) and public auth endpoints are exempt.
if (in_array(Request::method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
    $path = Request::path();
    $exempt = in_array($path, ['/api/auth/login', '/api/auth/register'], true)
        || str_starts_with($path, '/api/payments/callback/');

    if (!$exempt && Auth::user() !== null && !Auth::viaToken()) {
        Csrf::enforce();
    }
}

$router->dispatch();
