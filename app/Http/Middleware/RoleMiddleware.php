<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $currentRole = $request->attributes->get('auth_role') ?? $request->user()?->roleName();

        if (!$currentRole || !in_array($currentRole, $roles, true)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Akses ditolak! Role Anda tidak memiliki izin untuk mengakses endpoint ini.',
                    'required_roles' => $roles,
                    'current_role' => $currentRole ?? 'unknown',
                ], 403);
            }

            abort(403, 'Akses ditolak.');
        }

        return $next($request);
    }
}
