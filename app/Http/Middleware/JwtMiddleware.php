<?php

namespace App\Http\Middleware;

use App\Models\ApiCredential;
use App\Models\Role;
use Closure;
use Firebase\JWT\ExpiredException;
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
        $tokenHash = hash('sha256', $token);

        try {
            $decoded = JWT::decode($token, new Key($secretKey, 'HS256'));
            $payload = (array) $decoded;

            $credential = ApiCredential::with('user.role')
                ->where('token_hash', $tokenHash)
                ->where('type', ApiCredential::TYPE_JWT)
                ->first();

            if (!$credential || !$credential->is_active || $credential->revoked_at !== null) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak! Token JWT tidak terdaftar atau sudah dicabut.',
                ], 401);
            }

            if ($credential->isExpired()) {
                $credential->markAsInactive();

                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak! Token JWT sudah kadaluarsa.',
                ], 401);
            }

            $user = $credential->user;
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

            // Throttle update last_used_at maksimal 1 menit sekali untuk menghindari write lock di setiap request
            if ($credential->last_used_at === null || $credential->last_used_at->lt(now()->subMinute())) {
                $credential->forceFill(['last_used_at' => now()])->save();
            }

            $request->setUserResolver(fn () => $user);
            $request->attributes->set('auth_role', $roleName);
            $request->attributes->set('jwt_user', $user);
            $request->attributes->set('jwt_credential', $credential);
            $request->merge(['jwt_payload' => $payload]);
        } catch (ExpiredException $e) {
            ApiCredential::where('token_hash', $tokenHash)
                ->where('type', ApiCredential::TYPE_JWT)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Token JWT sudah kadaluarsa: ' . $e->getMessage(),
            ], 401);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Token JWT tidak valid atau kadaluarsa: ' . $e->getMessage(),
            ], 401);
        }

        return $next($request);
    }
}
