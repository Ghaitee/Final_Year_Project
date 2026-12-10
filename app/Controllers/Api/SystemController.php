<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Response;

final class SystemController extends ApiController
{
    public function health(): never
    {
        try {
            $version = Database::pdo()->query('SELECT VERSION()')->fetchColumn();

            Response::success([
                'status' => 'ok',
                'app' => config('app.name'),
                'environment' => config('app.env'),
                'database' => $version,
                'time' => date(DATE_ATOM),
            ], 'API is healthy.');
        } catch (\Throwable $exception) {
            Response::error('DATABASE_UNAVAILABLE', 'The API is running but the database is unavailable.', 503);
        }
    }
}
