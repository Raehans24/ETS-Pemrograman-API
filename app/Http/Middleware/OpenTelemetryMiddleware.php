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
        $request->attributes->set('otel_trace_id', $context['trace_id']);
        $request->attributes->set('otel_span_id', $context['span_id']);
        $request->attributes->set('otel_start_ns', $context['start_ns']);
        $request->attributes->set('otel_span', $context['span']);

        try {
            $response = $next($request);
            $statusCode = $response->getStatusCode();
        } catch (\Throwable $e) {
            TelemetryService::finishTrace($context, $request, 500, $e);
            throw $e;
        }

        TelemetryService::finishTrace($context, $request, $statusCode);
        $response->headers->set('X-Trace-Id', $context['trace_id']);

        return $response;
    }
}
