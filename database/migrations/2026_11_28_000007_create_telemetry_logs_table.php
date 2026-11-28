<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry_logs', function (Blueprint $table) {
            $table->id();
            $table->string('trace_id', 64)->index();
            $table->string('span_id', 32);
            $table->string('method', 10);
            $table->string('endpoint')->index();
            $table->unsignedSmallInteger('status_code')->index();
            $table->float('latency_ms');
            $table->boolean('is_error')->default(false)->index();
            $table->string('error_type')->nullable();
            $table->float('memory_mb');
            $table->unsignedInteger('db_queries')->default(0);
            $table->float('db_time_ms')->default(0);
            $table->unsignedInteger('concurrent_requests')->default(1);
            $table->string('role', 20)->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry_logs');
    }
};
