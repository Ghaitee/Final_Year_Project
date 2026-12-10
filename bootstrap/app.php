<?php

declare(strict_types=1);

use App\Core\Auth;
use App\Core\Database;
use App\Core\Env;

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $path = BASE_PATH . '/app/' . $relative . '.php';

    if (is_file($path)) {
        require $path;
    }
});

Env::load(BASE_PATH . '/.env');

$GLOBALS['config'] = require BASE_PATH . '/config/config.php';

require BASE_PATH . '/app/Support/helpers.php';

date_default_timezone_set((string) config('app.timezone', 'Asia/Kathmandu'));

Auth::startSession(config('session'));

Database::init(config('db'));
