<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->string('trace_id', 64)->nullable()->after('ip_address')->index();
            $table->string('span_id', 32)->nullable()->after('trace_id');
            $table->unsignedSmallInteger('status_code')->nullable()->after('span_id');
            $table->float('latency_ms')->nullable()->after('status_code');
        });
    }

    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex(['trace_id']);
            $table->dropColumn(['trace_id', 'span_id', 'status_code', 'latency_ms']);
        });
    }
};
