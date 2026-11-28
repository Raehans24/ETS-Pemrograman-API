<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supermarket_sales', function (Blueprint $table) {
            $table->text('invoice')->nullable()->change();
            $table->text('customer_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('supermarket_sales', function (Blueprint $table) {
            $table->string('invoice')->nullable()->change();
            $table->string('customer_id')->nullable()->change();
        });
    }
};
