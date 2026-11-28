<?php

namespace App\Http\Controllers;

use App\Models\ApiCredential;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CredentialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Login kasir / admin via HTTP Basic Auth → terbitkan JWT Bearer Token.
     * API Key TIDAK diterbitkan; hanya guest yang dapat API Key.
     */
    public function login(Request $request)
    {
        $email    = $request->getUser();
        $password = $request->getPassword();

        if (!$email || !$password) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Autentikasi Basic Auth diperlukan (email dan password).',
            ], 401, ['WWW-Authenticate' => 'Basic realm="Supermarket API"']);
        }

        $user = User::with('role')->where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Email atau password tidak valid.',
            ], 401, ['WWW-Authenticate' => 'Basic realm="Supermarket API"']);
        }

        if (!$user->is_active) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akun Anda sedang dinonaktifkan.',
            ], 403);
        }

        $roleName = $user->roleName();
        if (!in_array($roleName, [Role::KASIR, Role::ADMIN], true)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Hanya role kasir atau admin yang dapat login.',
            ], 403);
        }

        $credentials = CredentialService::issueJwtForUser($user);

        AuditLogger::log($request, 'login', [
            'issued_for_email' => $user->email,
            'role'             => $roleName,
        ], $user, $roleName);

        return response()->json([
            'status'      => 'success',
            'message'     => 'Login berhasil. Bearer Token telah diterbitkan.',
            'user'        => [
                'id'    => $user->id,
                'name'  => $user->name,
                'email' => $user->email,
                'role'  => $roleName,
            ],
            'credentials' => $credentials,
        ], 200);
    }

    /**
     * Logout: cabut JWT Bearer Token dari database.
     *
     * - Tanpa body / body kosong → cabut token milik pemanggil sendiri.
     * - Body `credential_id` → kasir hanya boleh cabut miliknya; admin bebas.
     * - Body `user_id`       → hanya admin yang boleh mencabut semua token user lain.
     */
    public function logout(Request $request)
    {
        /** @var \App\Models\User $caller */
        $caller       = $request->attributes->get('jwt_user');
        $callerCred   = $request->attributes->get('jwt_credential');
        $callerRole   = $caller->roleName();

        // --- Kasus 1: cabut semua token berdasarkan user_id (admin only) ---
        if ($request->filled('user_id')) {
            if ($callerRole !== Role::ADMIN) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Hanya admin yang dapat mencabut semua token user lain.',
                ], 403);
            }

            $targetUser = User::find($request->input('user_id'));
            if (!$targetUser) {
                return response()->json(['status' => 'error', 'message' => 'User tidak ditemukan.'], 404);
            }

            $count = ApiCredential::where('user_id', $targetUser->id)
                ->where('is_active', true)
                ->update(['is_active' => false, 'revoked_at' => now()]);

            AuditLogger::log($request, 'logout_all_tokens', [
                'target_user_id'    => $targetUser->id,
                'target_user_email' => $targetUser->email,
                'revoked_count'     => $count,
            ], $caller, $callerRole);

            return response()->json([
                'status'  => 'success',
                'message' => "Semua token user {$targetUser->email} berhasil dicabut ({$count} token).",
            ]);
        }

        // --- Kasus 2: cabut credential_id spesifik ---
        if ($request->filled('credential_id')) {
            $cred = ApiCredential::find($request->input('credential_id'));
            if (!$cred) {
                return response()->json(['status' => 'error', 'message' => 'Credential tidak ditemukan.'], 404);
            }

            // Kasir hanya boleh mencabut miliknya sendiri
            if ($callerRole === Role::KASIR && $cred->user_id !== $caller->id) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'Kasir hanya dapat mencabut token miliknya sendiri.',
                ], 403);
            }

            $cred->update(['is_active' => false, 'revoked_at' => now()]);

            AuditLogger::log($request, 'logout', [
                'revoked_credential_id' => $cred->id,
            ], $caller, $callerRole);

            return response()->json([
                'status'  => 'success',
                'message' => 'Token berhasil dicabut.',
            ]);
        }

        // --- Default: cabut token pemanggil sendiri ---
        if ($callerCred) {
            $callerCred->update(['is_active' => false, 'revoked_at' => now()]);
        }

        AuditLogger::log($request, 'logout', [], $caller, $callerRole);

        return response()->json([
            'status'  => 'success',
            'message' => 'Logout berhasil. Bearer Token Anda telah dicabut.',
        ]);
    }

    public function generateGuestApiKey(Request $request)
    {
        $credentials = CredentialService::issueGuestApiKey();

        AuditLogger::logGuestKeyGeneration($request, [
            'token_preview' => substr($credentials['api_key'], 0, 16) . '...',
        ]);

        return response()->json([
            'status'      => 'success',
            'message'     => 'API Key Guest berhasil digenerate',
            'role'        => Role::GUEST,
            'credentials' => $credentials,
        ], 200);
    }
}
