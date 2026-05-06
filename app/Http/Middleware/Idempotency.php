<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class Idempotency
{
    public function handle(Request $request, Closure $next): Response
    {
        $headerName = (string) config('issues.idempotency.header');
        $key = (string) $request->header($headerName, '');

        if ($key === '' || ! in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            return $next($request);
        }

        $cacheKey = config('issues.idempotency.prefix').hash('sha256', $request->method().'|'.$request->path().'|'.$key);
        $ttl = (int) config('issues.idempotency.ttl');

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return response()->json($cached['body'], $cached['status'])
                ->header('Idempotent-Replay', 'true');
        }

        $response = $next($request);

        if ($response->getStatusCode() < 500) {
            $body = json_decode((string) $response->getContent(), true);
            Cache::put($cacheKey, [
                'status' => $response->getStatusCode(),
                'body' => $body,
            ], $ttl);
        }

        return $response;
    }
}
