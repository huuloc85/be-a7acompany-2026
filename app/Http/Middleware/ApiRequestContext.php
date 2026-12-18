<?php

namespace App\Http\Middleware;

use App\Services\ApiMonitor;
use Closure;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ApiRequestContext
{
    public function handle(Request $request, Closure $next)
    {
        $started = hrtime(true);
        // Generate on the server; never trust an arbitrary client log identifier.
        $requestId = (string) Str::uuid();
        Log::withContext(['request_id' => $requestId]);

        try {
            try {
                $response = $next($request);
            } catch (Throwable $error) {
                $handler = app(ExceptionHandler::class);
                $handler->report($error);
                $response = $handler->render($request, $error);
            }

            $response->headers->set('X-Request-ID', $requestId);
            if ($response->getStatusCode() >= 400) {
                // Do not log credentials, request bodies or query parameters.
                Log::log($response->getStatusCode() >= 500 ? 'error' : 'warning', 'API request failed', [
                    'method' => $request->method(),
                    'path' => $request->path(),
                    'status' => $response->getStatusCode(),
                ]);
            }

            if (app()->environment('local') || config('monitor.enabled')) {
                try {
                    ApiMonitor::record($request, $response->getStatusCode(), (hrtime(true) - $started) / 1e6, $requestId);
                } catch (Throwable $error) {
                    report($error);
                }
            }

            return $response;
        } finally {
            Log::withoutContext();
        }
    }
}
