<?php

return [
    'enabled' => (bool) env('OTEL_ENABLED', true),
    'service_name' => env('OTEL_SERVICE_NAME', 'supermarket-api'),
    'otlp_endpoint' => env('OTEL_EXPORTER_OTLP_ENDPOINT', 'http://127.0.0.1:4318'),
    'export_otlp' => (bool) env('OTEL_EXPORT_OTLP', false),
    'store_db' => (bool) env('OTEL_STORE_DB', true),
];
