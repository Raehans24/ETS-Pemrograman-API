<?php

namespace App\Services;

use App\Models\TelemetryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TelemetryService
{
    private const IN_FLIGHT_KEY = 'otel_in_flight_requests';

    public static function startTrace(Request $request): array
    {
        $concurrent = max(1, (int) Cache::increment(self::IN_FLIGHT_KEY));
        $dbStats = (object) ['count' => 0, 'time_ms' => 0.0];

        DB::listen(function ($query) use ($dbStats) {
            $dbStats->count++;
            $dbStats->time_ms += (float) $query->time;
        });

        $span = null;
        $tracerProvider = null;
        $traceId = bin2hex(random_bytes(16));
        $spanId = bin2hex(random_bytes(8));

        if (config('opentelemetry.export_otlp') && class_exists(\OpenTelemetry\SDK\Trace\TracerProvider::class)) {
            try {
                $endpoint = rtrim((string) config('opentelemetry.otlp_endpoint'), '/') . '/v1/traces';
                $transport = (new \OpenTelemetry\Contrib\Otlp\OtlpHttpTransportFactory())->create($endpoint, 'application/json');
                $exporter = new \OpenTelemetry\Contrib\Otlp\SpanExporter($transport);
                $tracerProvider = new \OpenTelemetry\SDK\Trace\TracerProvider(
                    new \OpenTelemetry\SDK\Trace\SpanProcessor\SimpleSpanProcessor($exporter)
                );
                $tracer = $tracerProvider->getTracer((string) config('opentelemetry.service_name', 'supermarket-api'));
                $span = $tracer->spanBuilder($request->method() . ' /' . ltrim($request->path(), '/'))
                    ->setSpanKind(\OpenTelemetry\API\Trace\SpanKind::KIND_SERVER)
                    ->startSpan();

                $traceId = $span->getContext()->getTraceId();
                $spanId = $span->getContext()->getSpanId();
            } catch (\Throwable) {
                $span = null;
                $tracerProvider = null;
            }
        }

        return [
            'trace_id' => $traceId,
            'span_id' => $spanId,
            'start_ns' => hrtime(true),
            'concurrent' => $concurrent,
            'db_stats' => $dbStats,
            'span' => $span,
            'tracer_provider' => $tracerProvider,
        ];
    }

    public static function finishTrace(
        array $context,
        Request $request,
        int $statusCode,
        ?\Throwable $exception = null,
        ?string $errorMessage = null
    ): void {
        $remaining = (int) Cache::decrement(self::IN_FLIGHT_KEY);
        if ($remaining < 0) {
            Cache::put(self::IN_FLIGHT_KEY, 0, 60);
        }

        $latencyMs = round((hrtime(true) - $context['start_ns']) / 1_000_000, 2);
        $memoryMb = round(memory_get_peak_usage(true) / 1_048_576, 2);
        $isError = $statusCode >= 400 || $exception !== null;
        $endpoint = '/' . ltrim($request->path(), '/');
        $role = $request->attributes->get('auth_role') ?? $request->user()?->roleName();
        $errorType = $exception ? class_basename($exception) : ($isError ? "HTTP_{$statusCode}" : null);

        $resolvedMessage = null;
        if ($isError) {
            $rawMsg = $errorMessage ?: ($exception ? trim($exception->getMessage()) : '');
            $resolvedMessage = $rawMsg !== '' ? mb_substr($rawMsg, 0, 1000) : "HTTP {$statusCode}";
        }

        if ($context['span'] !== null) {
            try {
                $span = $context['span'];
                $span->setAttribute('http.request.method', $request->method());
                $span->setAttribute('url.path', $endpoint);
                $span->setAttribute('http.response.status_code', $statusCode);
                $span->setAttribute('http.server.latency_ms', $latencyMs);
                $span->setAttribute('process.memory_mb', $memoryMb);
                $span->setAttribute('db.query_count', $context['db_stats']->count);
                $span->setAttribute('http.server.concurrent_requests', $context['concurrent']);

                if ($isError) {
                    $span->setAttribute('error.type', (string) $errorType);
                    $span->setAttribute('error.message', (string) $resolvedMessage);
                    $span->setStatus(\OpenTelemetry\API\Trace\StatusCode::STATUS_ERROR, (string) $resolvedMessage);
                    if ($exception !== null) {
                        $span->recordException($exception);
                    }
                }

                $span->end();
                $context['tracer_provider']?->shutdown();
            } catch (\Throwable) {
                // Jangan biarkan error exporter mengganggu response API
            }
        }

        if (config('opentelemetry.store_db', true)) {
            try {
                TelemetryLog::create([
                    'trace_id' => $context['trace_id'],
                    'span_id' => $context['span_id'],
                    'method' => $request->method(),
                    'endpoint' => $endpoint,
                    'status_code' => $statusCode,
                    'latency_ms' => $latencyMs,
                    'is_error' => $isError,
                    'error_type' => $errorType,
                    'error_message' => $resolvedMessage,
                    'memory_mb' => $memoryMb,
                    'db_queries' => $context['db_stats']->count,
                    'db_time_ms' => round($context['db_stats']->time_ms, 2),
                    'concurrent_requests' => $context['concurrent'],
                    'role' => $role,
                    'created_at' => now(),
                ]);
            } catch (\Throwable) {
                // Abaikan jika tabel belum dimigrasi
            }
        }
    }

    public static function summary(int $minutes = 60): array
    {
        $since = now()->subMinutes(max(1, $minutes));
        $baseQuery = TelemetryLog::where('created_at', '>=', $since);

        $totalRequests = (clone $baseQuery)->count();
        $totalErrors = (clone $baseQuery)->where('is_error', true)->count();
        $status4xx = (clone $baseQuery)->whereBetween('status_code', [400, 499])->count();
        $status5xx = (clone $baseQuery)->where('status_code', '>=', 500)->count();

        $latencies = (clone $baseQuery)->orderBy('latency_ms')->pluck('latency_ms')->all();

        $topEndpoints = (clone $baseQuery)
            ->selectRaw('method, endpoint, COUNT(*) as hits, AVG(latency_ms) as avg_latency_ms, SUM(CASE WHEN is_error = 1 THEN 1 ELSE 0 END) as errors')
            ->groupBy('method', 'endpoint')
            ->orderByDesc('hits')
            ->limit(8)
            ->get();

        return [
            'window_minutes' => $minutes,
            'latency' => [
                'avg_ms' => round((float) ((clone $baseQuery)->avg('latency_ms') ?? 0), 2),
                'p95_ms' => self::percentile($latencies, 95),
                'p99_ms' => self::percentile($latencies, 99),
                'max_ms' => round((float) ((clone $baseQuery)->max('latency_ms') ?? 0), 2),
            ],
            'traffic' => [
                'total_requests' => $totalRequests,
                'rps' => round($totalRequests / max(1, $minutes * 60), 4),
                'top_endpoints' => $topEndpoints,
            ],
            'errors' => [
                'total_errors' => $totalErrors,
                'error_rate_percent' => $totalRequests > 0 ? round(($totalErrors / $totalRequests) * 100, 2) : 0.0,
                'status_4xx' => $status4xx,
                'status_5xx' => $status5xx,
            ],
            'saturation' => [
                'max_concurrency' => (int) ((clone $baseQuery)->max('concurrent_requests') ?? 0),
                'avg_memory_mb' => round((float) ((clone $baseQuery)->avg('memory_mb') ?? 0), 2),
                'peak_memory_mb' => round((float) ((clone $baseQuery)->max('memory_mb') ?? 0), 2),
                'avg_db_queries' => round((float) ((clone $baseQuery)->avg('db_queries') ?? 0), 2),
                'avg_db_time_ms' => round((float) ((clone $baseQuery)->avg('db_time_ms') ?? 0), 2),
            ],
        ];
    }

    private static function percentile(array $sortedValues, int $percentile): float
    {
        $count = count($sortedValues);
        if ($count === 0) {
            return 0.0;
        }

        $index = (int) ceil(($percentile / 100) * $count) - 1;
        $index = max(0, min($count - 1, $index));

        return round((float) $sortedValues[$index], 2);
    }
}
