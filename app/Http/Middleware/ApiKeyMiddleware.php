<?php

namespace App\Http\Middleware;

use App\Models\ApiCredential;
use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $apiKey = $request->header('X-API-KEY');

        if (!$apiKey) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Header X-API-KEY tidak ditemukan.',
            ], 401);
        }

        if (!str_starts_with($apiKey, 'sk_live_')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Prefix API Key tidak valid.',
            ], 401);
        }

        $parts = explode('_', str_replace('sk_live_', '', $apiKey));
        if (count($parts) !== 2) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Struktur API Key tidak valid.',
            ], 401);
        }

        [$randomBytes, $providedChecksum] = $parts;
        $secretKey = (string) config('jwt.secret');
        $expectedChecksum = substr(hash_hmac('sha256', $randomBytes, $secretKey), 0, 8);

        if (!hash_equals($expectedChecksum, $providedChecksum)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! API Key tidak valid.',
            ], 401);
        }

        $tokenHash = hash('sha256', $apiKey);

        $rateCheck = DB::transaction(function () use ($tokenHash) {
            $credential = ApiCredential::where('token_hash', $tokenHash)
                ->where('type', ApiCredential::TYPE_API_KEY)
                ->lockForUpdate()
                ->first();

            if (!$credential || !$credential->is_active || $credential->revoked_at !== null) {
                return ['error' => 'Akses ditolak! API Key tidak terdaftar atau sudah dicabut.', 'status' => 401];
            }

            if ($credential->isExpired()) {
                $credential->markAsInactive();
                return ['error' => 'Akses ditolak! API Key sudah kadaluarsa.', 'status' => 401];
            }

            $limit = $credential->rate_limit_max ?? (int) config('jwt.api_key_rate_limit', 60);
            $now = now();

            if ($credential->rate_limit_reset_at === null || $now->greaterThanOrEqualTo($credential->rate_limit_reset_at)) {
                $credential->rate_limit_hits = 1;
                $credential->rate_limit_reset_at = $now->copy()->addMinute();
                if ($credential->last_used_at === null || $credential->last_used_at->lt($now->copy()->subMinute())) {
                    $credential->last_used_at = $now;
                }
                $credential->save();

                return [
                    'allowed' => true,
                    'limit' => $limit,
                    'remaining' => max(0, $limit - 1),
                    'credential' => $credential,
                ];
            }

            if ($credential->rate_limit_hits >= $limit) {
                $retryAfter = max(1, (int) $now->diffInSeconds($credential->rate_limit_reset_at, false));

                return [
                    'allowed' => false,
                    'limit' => $limit,
                    'retry_after' => $retryAfter,
                ];
            }

            $credential->rate_limit_hits += 1;
            if ($credential->last_used_at === null || $credential->last_used_at->lt($now->copy()->subMinute())) {
                $credential->last_used_at = $now;
            }
            $credential->save();

            return [
                'allowed' => true,
                'limit' => $limit,
                'remaining' => max(0, $limit - $credential->rate_limit_hits),
                'credential' => $credential,
            ];
        });

        if (isset($rateCheck['error'])) {
            return response()->json([
                'status' => 'error',
                'message' => $rateCheck['error'],
            ], $rateCheck['status']);
        }

        if (!$rateCheck['allowed']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Terlalu banyak request untuk API Key ini. Silakan coba lagi nanti.',
                'retry_after' => $rateCheck['retry_after'],
            ], 429, [
                'Retry-After' => $rateCheck['retry_after'],
                'X-RateLimit-Limit' => $rateCheck['limit'],
                'X-RateLimit-Remaining' => 0,
            ]);
        }

        $request->attributes->set('auth_role', Role::GUEST);
        $request->attributes->set('api_key_hash', $tokenHash);

        $response = $next($request);
        $response->headers->set('X-RateLimit-Limit', (string) $rateCheck['limit']);
        $response->headers->set('X-RateLimit-Remaining', (string) $rateCheck['remaining']);

        return $response;
    }
}
