<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthCheckController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dbOk = true;
        try {
            DB::select('SELECT 1');
        } catch (\Throwable) {
            $dbOk = false;
        }

        $storageWritable = is_writable(storage_path('logs')) && is_writable(storage_path('app'));
        $assetsBuilt = is_file(public_path('assets/build/manifest.json'));

        $healthy = $dbOk && $storageWritable && $assetsBuilt;

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'checks' => [
                'database' => $dbOk ? 'ok' : 'fail',
                'storage' => $storageWritable ? 'ok' : 'fail',
                'assets' => $assetsBuilt ? 'ok' : 'fail',
            ],
            'timezone' => config('workapp.timezone'),
        ], $healthy ? 200 : 503);
    }
}
