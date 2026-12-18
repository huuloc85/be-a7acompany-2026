<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class ApiMonitor
{
    public const KEY = 'local-api-requests';

    public static function record(Request $request, int $status, float $milliseconds, string $id): void
    {
        $cache = Cache::store('file');
        $cache->lock(self::KEY.'-lock', 3)->block(1, function () use ($cache, $request, $status, $milliseconds, $id) {
            $rows = $cache->get(self::KEY, []);
            $rows[] = [
                'time' => now()->format('d/m H:i:s'),
                'method' => $request->method(),
                'uri' => $request->route()->uri(),
                'status' => $status,
                'ms' => round($milliseconds, 1),
                'user' => auth()->hasUser() ? auth()->id() : null,
                'id' => $id,
            ];
            $cache->put(self::KEY, array_slice($rows, -500), now()->addDay());
        });
    }
}
