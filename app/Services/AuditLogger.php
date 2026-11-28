<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogger
{
    /**
     * Record activity for kasir and admin roles only (guest is excluded).
     */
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

        ActivityLog::create([
            'user_id' => $resolvedUser?->id,
            'role' => $resolvedRole,
            'action' => $action,
            'method' => $request->method(),
            'endpoint' => '/' . ltrim($request->path(), '/'),
            'ip_address' => $request->ip(),
            'details' => $details ?: null,
            'created_at' => now(),
        ]);
    }
}
