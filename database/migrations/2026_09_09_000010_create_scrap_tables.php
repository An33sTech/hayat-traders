<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrap_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_number')->nullable()->unique();
            $table->enum('transaction_type', ['purchase', 'sale', 'exchange_in', 'adjustment_in', 'adjustment_out'])->index();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->restrictOnDelete();
            $table->date('transaction_date')->index();
            $table->decimal('weight_kg', 12, 3);
            $table->decimal('rate_per_kg', 15, 2)->default(0);
            $table->decimal('total_amount', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->enum('payment_method', ['cash', 'credit', 'bank', 'none'])->default('none');
            $table->string('reference_no')->nullable();
            $table->decimal('stock_after_kg', 14, 3)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['customer_id', 'transaction_date']);
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('scrap_weight_kg', 12, 3)->default(0)->after('discount_amount');
            $table->decimal('scrap_rate_per_kg', 15, 2)->default(0)->after('scrap_weight_kg');
            $table->decimal('scrap_amount', 15, 2)->default(0)->after('scrap_rate_per_kg');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['scrap_weight_kg', 'scrap_rate_per_kg', 'scrap_amount']);
        });
        Schema::dropIfExists('scrap_transactions');
    }
};
