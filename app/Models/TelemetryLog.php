<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TelemetryLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'trace_id',
        'span_id',
        'method',
        'endpoint',
        'status_code',
        'latency_ms',
        'is_error',
        'error_type',
        'error_message',
        'memory_mb',
        'db_queries',
        'db_time_ms',
        'concurrent_requests',
        'role',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'latency_ms' => 'float',
            'is_error' => 'boolean',
            'memory_mb' => 'float',
            'db_queries' => 'integer',
            'db_time_ms' => 'float',
            'concurrent_requests' => 'integer',
            'created_at' => 'datetime',
        ];
    }
}
