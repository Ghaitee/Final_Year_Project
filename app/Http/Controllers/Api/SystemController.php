<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

final class SystemController extends ApiController
{
    public function health(): JsonResponse
    {
        try {
            $row = DB::selectOne('SELECT VERSION() AS version');

            return $this->respond(static fn (): array => [
                'status' => 'ok',
                'app' => config('app.name'),
                'environment' => config('app.env'),
                'database' => (string) ($row->version ?? 'unknown'),
                'time' => now()->toAtomString(),
            ], 200, 'API is healthy.');
        } catch (\Throwable) {
            return response()->json([
                'success' => false,
                'error' => [
                    'code' => 'DATABASE_UNAVAILABLE',
                    'message' => 'The API is running but the database is unavailable.',
                ],
            ], 503);
        }
    }
}
