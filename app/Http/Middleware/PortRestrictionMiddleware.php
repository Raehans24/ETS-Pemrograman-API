<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PortRestrictionMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowedPort = (int) config('jwt.allowed_port', 3111);

        if ((int) $request->getPort() !== $allowedPort) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak! Endpoint API hanya dapat diakses melalui port ' . $allowedPort . '.',
                'current_port' => $request->getPort(),
            ], 403);
        }

        return $next($request);
    }
}
