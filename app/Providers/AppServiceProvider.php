<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        RateLimiter::for('api-key-get', function (Request $request) {
            $apiKey = (string) $request->header('X-API-KEY', '');
            $identifier = $apiKey !== ''
                ? 'api_key:' . hash('sha256', $apiKey)
                : 'ip:' . $request->ip();

            $maxAttempts = (int) config('jwt.api_key_rate_limit', 60);

            return Limit::perMinute($maxAttempts)
                ->by($identifier)
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Terlalu banyak request untuk API Key ini. Silakan coba lagi nanti.',
                        'retry_after' => $headers['Retry-After'] ?? 60,
                    ], 429, $headers);
                });
        });
    }
}
