<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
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

        $request->attributes->set('auth_role', Role::GUEST);
        $request->attributes->set('api_key_hash', hash('sha256', $apiKey));

        return $next($request);
    }
}
