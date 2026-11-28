<?php

namespace App\Services;

use App\Models\ApiCredential;
use App\Models\User;
use Firebase\JWT\JWT;

class CredentialService
{
    /**
     * Terbitkan JWT Bearer Token untuk kasir / admin.
     * API Key TIDAK diterbitkan di sini — API Key hanya untuk guest (issueGuestApiKey).
     */
    public static function issueJwtForUser(User $user): array
    {
        $secretKey  = (string) config('jwt.secret');
        $jwtTtl     = (int) config('jwt.ttl', 3600);
        $issuedAt   = time();
        $expiresAt  = now()->addSeconds($jwtTtl);

        $jwtToken = JWT::encode([
            'iss'  => 'supermarket-api',
            'sub'  => $user->id,
            'iat'  => $issuedAt,
            'exp'  => $issuedAt + $jwtTtl,
            'jti'  => bin2hex(random_bytes(8)),
            'data' => [
                'user_id' => $user->id,
                'email'   => $user->email,
                'name'    => $user->name,
                'role'    => $user->roleName(),
            ],
        ], $secretKey, 'HS256');

        ApiCredential::create([
            'user_id'       => $user->id,
            'type'          => ApiCredential::TYPE_JWT,
            'token_hash'    => hash('sha256', $jwtToken),
            'token_preview' => substr($jwtToken, 0, 16) . '...',
            'is_active'     => true,
            'expires_at'    => $expiresAt,
        ]);

        return [
            'jwt_token'       => $jwtToken,
            'expires_in'      => $jwtTtl,
            'jwt_expires_at'  => $expiresAt->toIso8601String(),
        ];
    }

    /** Terbitkan API Key untuk guest (user_id = null). */
    public static function issueGuestApiKey(): array
    {
        return self::createApiKeyRecord(null);
    }

    private static function createApiKeyRecord(?int $userId): array
    {
        $secretKey    = (string) config('jwt.secret');
        $apiKeyTtl    = (int) config('jwt.api_key_ttl', 3600);
        $rateLimitMax = (int) config('jwt.api_key_rate_limit', 60);

        $randomBytes = bin2hex(random_bytes(24));
        $checksum    = substr(hash_hmac('sha256', $randomBytes, $secretKey), 0, 8);
        $apiKey      = 'sk_live_' . $randomBytes . '_' . $checksum;
        $expiresAt   = now()->addSeconds($apiKeyTtl);

        ApiCredential::create([
            'user_id'         => $userId,
            'type'            => ApiCredential::TYPE_API_KEY,
            'token_hash'      => hash('sha256', $apiKey),
            'token_preview'   => substr($apiKey, 0, 16) . '...',
            'is_active'       => true,
            'expires_at'      => $expiresAt,
            'rate_limit_max'  => $rateLimitMax,
            'rate_limit_hits' => 0,
        ]);

        return [
            'api_key'            => $apiKey,
            'api_key_expires_in' => $apiKeyTtl,
            'api_key_expires_at' => $expiresAt->toIso8601String(),
        ];
    }
}
