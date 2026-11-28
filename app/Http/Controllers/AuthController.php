<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Firebase\JWT\JWT;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate kasir/admin via HTTP Basic Auth and issue API Key (for guest) + JWT token.
     */
    public function generateCredentials(Request $request)
    {
        $email = $request->getUser();
        $password = $request->getPassword();

        if (!$email || !$password) {
            return response()->json([
                'status' => 'error',
                'message' => 'Autentikasi Basic Auth diperlukan (email dan password).',
            ], 401, ['WWW-Authenticate' => 'Basic realm="Supermarket API"']);
        }

        $user = User::with('role')->where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Email atau password tidak valid.',
            ], 401, ['WWW-Authenticate' => 'Basic realm="Supermarket API"']);
        }

        if (!$user->is_active) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun Anda sedang dinonaktifkan.',
            ], 403);
        }

        $roleName = $user->roleName();
        if (!in_array($roleName, [Role::KASIR, Role::ADMIN], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hanya role kasir atau admin yang dapat membuat kredensial.',
            ], 403);
        }

        $secretKey = (string) config('jwt.secret');
        $ttl = (int) config('jwt.ttl', 3600);

        // Generate API Key (Secure Random + HMAC-SHA256 Checksum) for guest access
        $randomBytes = bin2hex(random_bytes(24));
        $checksum = substr(hash_hmac('sha256', $randomBytes, $secretKey), 0, 8);
        $apiKey = 'sk_live_' . $randomBytes . '_' . $checksum;

        // Generate JWT Token bound to authenticated user & role
        $issuedAt = time();
        $payload = [
            'iss' => 'supermarket-api',
            'sub' => $user->id,
            'iat' => $issuedAt,
            'exp' => $issuedAt + $ttl,
            'data' => [
                'user_id' => $user->id,
                'email' => $user->email,
                'name' => $user->name,
                'role' => $roleName,
            ],
        ];

        $jwtToken = JWT::encode($payload, $secretKey, 'HS256');

        AuditLogger::log($request, 'generate_credentials', [
            'issued_for_email' => $user->email,
            'role' => $roleName,
        ], $user, $roleName);

        return response()->json([
            'status' => 'success',
            'message' => 'Kredensial berhasil digenerate',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $roleName,
            ],
            'credentials' => [
                'api_key' => $apiKey,
                'jwt_token' => $jwtToken,
                'expires_in' => $ttl,
            ],
        ], 200);
    }
}
