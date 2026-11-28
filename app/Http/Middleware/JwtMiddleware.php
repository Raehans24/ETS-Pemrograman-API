<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JwtMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $header = $request->header('Authorization');

        if (!$header || !str_starts_with($header, 'Bearer ')) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Token JWT tidak ditemukan pada header.',
            ], 401);
        }

        $token = substr($header, 7);
        $secretKey = (string) config('jwt.secret');

        try {
            $decoded = JWT::decode($token, new Key($secretKey, 'HS256'));
            $payload = (array) $decoded;
            $data = isset($payload['data']) ? (array) $payload['data'] : [];

            $userId = $payload['sub'] ?? ($data['user_id'] ?? null);
            $user = $userId ? User::with('role')->find($userId) : null;

            if (!$user || !$user->is_active) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak! Akun tidak ditemukan atau tidak aktif.',
                ], 401);
            }

            $roleName = $user->roleName();
            if (!in_array($roleName, [Role::KASIR, Role::ADMIN], true)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak! Role akun tidak valid untuk JWT.',
                ], 403);
            }

            $request->setUserResolver(fn () => $user);
            $request->attributes->set('auth_role', $roleName);
            $request->merge(['jwt_payload' => $payload]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Token JWT tidak valid atau kadaluarsa: ' . $e->getMessage(),
            ], 401);
        }

        return $next($request);
    }
}
