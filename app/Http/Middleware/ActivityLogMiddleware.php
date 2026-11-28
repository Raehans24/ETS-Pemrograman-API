<?php

namespace App\Http\Middleware;

use App\Services\AuditLogger;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActivityLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $action = $request->route()?->getName() ?? ($request->method() . ' ' . $request->path());
        $sanitizedInput = $request->except(['password', 'password_confirmation', 'jwt_payload']);

        AuditLogger::log($request, $action, [
            'status_code' => $response->getStatusCode(),
            'input' => $sanitizedInput,
        ], null, null, $response->getStatusCode());

        return $response;
    }
}
