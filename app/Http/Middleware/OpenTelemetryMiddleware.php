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
        if (!config('opentelemetry.enabled', true) || $request->is('admin/telemetry/clear', 'api/admin/telemetry/clear')) {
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
            TelemetryService::finishTrace($context, $request, 500, $e, $e->getMessage());
            $request->attributes->set('otel_recorded', true);
            throw $e;
        }

        if ($statusCode >= 400 && !$request->attributes->has('otel_error_message')) {
            $decoded = json_decode((string) $response->getContent(), true);
            if (is_array($decoded) && !empty($decoded['message']) && is_string($decoded['message'])) {
                $request->attributes->set('otel_error_message', $decoded['message']);
            }
        }

        $request->attributes->set('otel_context', $context);
        $request->attributes->set('otel_status_code', $statusCode);
        $response->headers->set('X-Trace-Id', $context['trace_id']);

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if (
            !config('opentelemetry.enabled', true)
            || $request->is('admin/telemetry/clear', 'api/admin/telemetry/clear')
            || $request->attributes->get('otel_recorded')
        ) {
            return;
        }

        $context = $request->attributes->get('otel_context');
        if (!is_array($context)) {
            return;
        }

        $statusCode = (int) $request->attributes->get('otel_status_code', $response->getStatusCode());
        $exception = $request->attributes->get('otel_exception');
        $errorMessage = $request->attributes->get('otel_error_message');

        TelemetryService::finishTrace(
            $context,
            $request,
            $statusCode,
            $exception instanceof \Throwable ? $exception : null,
            is_string($errorMessage) ? $errorMessage : null
        );
    }
}
