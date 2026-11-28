<?php

return [
    'secret' => env('JWT_SECRET', 'super_secret_key_jwt_supermarket_2026_!@#'),
    'ttl' => (int) env('JWT_TTL', 3600),
    'api_key_ttl' => (int) env('API_KEY_TTL', 86400),
    'api_key_rate_limit' => (int) env('API_KEY_RATE_LIMIT', 60),
    'allowed_port' => (int) env('API_ALLOWED_PORT', 3111),
];
