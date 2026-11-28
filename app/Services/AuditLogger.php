<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    public static function log(
        Request $request,
        string $action,
        array $details = [],
        ?User $user = null,
        ?string $role = null
    ): void {
        $resolvedUser = $user ?? $request->user();
        $resolvedRole = $role ?? $request->attributes->get('auth_role') ?? $resolvedUser?->roleName();

        if (!in_array($resolvedRole, [Role::KASIR, Role::ADMIN], true)) {
            return;
        }

        self::writeEntry($request, $action, $resolvedRole, $resolvedUser?->id, $details);
    }

    public static function logGuestKeyGeneration(Request $request, array $details = []): void
    {
        self::writeEntry($request, 'guest_generate_api_key', Role::GUEST, null, $details);
    }

    private static function writeEntry(
        Request $request,
        string $action,
        string $role,
        ?int $userId,
        array $details
    ): void {
        ActivityLog::create([
            'user_id' => $userId,
            'role' => $role,
            'action' => $action,
            'method' => $request->method(),
            'endpoint' => '/' . ltrim($request->path(), '/'),
            'ip_address' => $request->ip(),
            'details' => $details ?: null,
            'created_at' => now(),
        ]);
    }
}
