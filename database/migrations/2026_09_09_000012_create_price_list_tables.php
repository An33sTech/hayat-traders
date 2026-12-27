<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->string('title', 180)->nullable();
            $table->date('period_month');
            $table->unsignedSmallInteger('version')->default(1);
            $table->date('effective_date');
            $table->decimal('gst_rate', 6, 3)->default(18);
            $table->decimal('wht_rate', 6, 3)->default(0);
            $table->enum('wht_basis', ['base_price', 'base_plus_gst'])->default('base_price');
            $table->enum('wht_operation', ['add', 'subtract'])->default('add');
            $table->enum('discount_method', ['consumer_price', 'base_then_taxes'])->default('consumer_price');
            $table->enum('status', ['draft', 'final'])->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'period_month', 'version'], 'price_lists_company_period_version_unique');
            $table->index(['company_id', 'period_month']);
            $table->index(['status', 'period_month']);
        });

        Schema::create('price_list_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_list_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('model_snapshot', 150);
            $table->decimal('capacity_snapshot', 8, 3)->nullable();
            $table->decimal('voltage_snapshot', 8, 3)->nullable();
            $table->decimal('base_price', 15, 2)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['price_list_id', 'product_id']);
            $table->index(['price_list_id', 'sort_order']);
        });

        Schema::create('price_list_discounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('price_list_id')->constrained()->cascadeOnDelete();
            $table->decimal('percentage', 6, 3);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['price_list_id', 'percentage']);
            $table->index(['price_list_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_list_discounts');
        Schema::dropIfExists('price_list_items');
        Schema::dropIfExists('price_lists');
    }
};
