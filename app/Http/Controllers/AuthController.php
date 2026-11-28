<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CredentialService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Authenticate kasir/admin via HTTP Basic Auth and issue stateful API Key + JWT token.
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

        $credentials = CredentialService::issueForUser($user);

        AuditLogger::log($request, 'generate_credentials', [
            'issued_for_email' => $user->email,
            'role' => $roleName,
        ], $user, $roleName);

        return response()->json([
            'status' => 'success',
            'message' => 'Kredensial berhasil digenerate dan disimpan',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $roleName,
            ],
            'credentials' => $credentials,
        ], 200);
    }

    public function generateGuestApiKey(Request $request)
    {
        $credentials = CredentialService::issueGuestApiKey();

        AuditLogger::logGuestKeyGeneration($request, [
            'token_preview' => substr($credentials['api_key'], 0, 16) . '...',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'API Key Guest berhasil digenerate',
            'role' => Role::GUEST,
            'credentials' => $credentials,
        ], 200);
    }
}
