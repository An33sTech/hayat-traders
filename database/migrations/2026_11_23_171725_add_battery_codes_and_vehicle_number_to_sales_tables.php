<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('vehicle_number', 50)->nullable()->after('guest_mobile');
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->json('battery_codes')->nullable()->after('product_model_snapshot');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn('battery_codes');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('vehicle_number');
        });
    }
};
