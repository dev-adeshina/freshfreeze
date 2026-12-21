<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController
{
    /**
     * Return a predictable API health response.
     */
    public function __invoke(): JsonResponse
    {
        $databaseConnected = false;

        try {
            DB::connection()->getPdo();
            $databaseConnected = true;
        } catch (\Throwable) {
            $databaseConnected = false;
        }

        return response()->json([
            'status' => $databaseConnected ? 'ok' : 'degraded',
            'service' => config('app.name'),
            'version' => 'v1',
            'checks' => [
                'application' => 'ok',
                'database' => $databaseConnected ? 'ok' : 'error',
            ],
        ], $databaseConnected ? 200 : 503);
    }
}
