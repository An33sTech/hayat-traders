<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->index(['is_active', 'name'], 'customers_active_name_idx');
            $table->index(['is_active', 'business_name'], 'customers_active_business_idx');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->index(['is_active', 'name'], 'suppliers_active_name_idx');
            $table->index(['is_active', 'business_name'], 'suppliers_active_business_idx');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'model'], 'products_active_model_idx');
            $table->index(['is_active', 'capacity'], 'products_active_capacity_idx');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('products_active_model_idx');
            $table->dropIndex('products_active_capacity_idx');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropIndex('suppliers_active_name_idx');
            $table->dropIndex('suppliers_active_business_idx');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_active_name_idx');
            $table->dropIndex('customers_active_business_idx');
        });
    }
};
