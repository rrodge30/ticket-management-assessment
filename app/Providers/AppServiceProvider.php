<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->configureRateLimiters();
    }

    private function configureRateLimiters(): void
    {
        RateLimiter::for('api-read', function (Request $request): Limit {
            [$max, $minutes] = $this->parseLimit((string) config('issues.throttle.read'), 60, 1);

            return Limit::perMinutes($minutes, $max)->by($request->ip());
        });

        RateLimiter::for('api-write', function (Request $request): Limit {
            [$max, $minutes] = $this->parseLimit((string) config('issues.throttle.write'), 20, 1);

            return Limit::perMinutes($minutes, $max)->by($request->ip());
        });
    }

    private function parseLimit(string $value, int $defaultMax, int $defaultMinutes): array
    {
        $parts = array_map('intval', explode(',', $value));

        return [
            $parts[0] ?? $defaultMax,
            $parts[1] ?? $defaultMinutes,
        ];
    }
}
