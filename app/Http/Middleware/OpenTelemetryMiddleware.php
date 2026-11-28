<?php

namespace App\Http\Middleware;

use App\Services\TelemetryService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OpenTelemetryMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!config('opentelemetry.enabled', true)) {
            return $next($request);
        }

        $context = TelemetryService::startTrace($request);
        $exception = null;

        try {
            $response = $next($request);
            $statusCode = $response->getStatusCode();
        } catch (\Throwable $e) {
            $exception = $e;
            $statusCode = 500;
            TelemetryService::finishTrace($context, $request, $statusCode, $exception);
            throw $e;
        }

        TelemetryService::finishTrace($context, $request, $statusCode);
        $response->headers->set('X-Trace-Id', $context['trace_id']);

        return $response;
    }
}
