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
        ?string $role = null,
        ?int $statusCode = null
    ): void {
        $resolvedUser = $user ?? $request->user();
        $resolvedRole = $role ?? $request->attributes->get('auth_role') ?? $resolvedUser?->roleName();

        if (!in_array($resolvedRole, [Role::KASIR, Role::ADMIN], true)) {
            return;
        }

        self::writeEntry($request, $action, $resolvedRole, $resolvedUser?->id, $details, $statusCode);
    }

    public static function logGuestKeyGeneration(Request $request, array $details = []): void
    {
        self::writeEntry($request, 'guest_generate_api_key', Role::GUEST, null, $details, 200);
    }

    private static function writeEntry(
        Request $request,
        string $action,
        string $role,
        ?int $userId,
        array $details,
        ?int $statusCode = null
    ): void {
        $traceId = $request->attributes->get('otel_trace_id');
        $spanId = $request->attributes->get('otel_span_id');
        $startNs = $request->attributes->get('otel_start_ns');
        $latencyMs = $startNs ? round((hrtime(true) - $startNs) / 1_000_000, 2) : null;

        if ($span = $request->attributes->get('otel_span')) {
            try {
                $span->addEvent('audit.log', [
                    'audit.action' => $action,
                    'audit.role' => $role,
                    'audit.user_id' => $userId ?? 0,
                ]);
            } catch (\Throwable) {
                // Abaikan jika span tidak aktif
            }
        }

        ActivityLog::create([
            'user_id' => $userId,
            'role' => $role,
            'action' => $action,
            'method' => $request->method(),
            'endpoint' => '/' . ltrim($request->path(), '/'),
            'ip_address' => $request->ip(),
            'trace_id' => $traceId,
            'span_id' => $spanId,
            'status_code' => $statusCode,
            'latency_ms' => $latencyMs,
            'details' => $details ?: null,
            'created_at' => now(),
        ]);
    }
}
