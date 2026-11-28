<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supermarket_sales', function (Blueprint $table) {
            $table->index('country', 'sales_country_idx');
            $table->index('price', 'sales_price_idx');
            $table->index('stock_code', 'sales_stock_code_idx');
            $table->index(['country', 'price'], 'sales_country_price_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->index('action', 'activity_logs_action_idx');
        });

        Schema::table('telemetry_logs', function (Blueprint $table) {
            $table->index(['created_at', 'is_error'], 'telemetry_created_error_idx');
        });
    }

    public function down(): void
    {
        Schema::table('supermarket_sales', function (Blueprint $table) {
            $table->dropIndex('sales_country_idx');
            $table->dropIndex('sales_price_idx');
            $table->dropIndex('sales_stock_code_idx');
            $table->dropIndex('sales_country_price_idx');
        });

        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropIndex('activity_logs_action_idx');
        });

        Schema::table('telemetry_logs', function (Blueprint $table) {
            $table->dropIndex('telemetry_created_error_idx');
        });
    }
};
