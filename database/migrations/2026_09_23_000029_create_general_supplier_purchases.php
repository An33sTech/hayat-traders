<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('general_purchases', function (Blueprint $table) {
            $table->id();
            $table->string('purchase_number')->nullable()->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('purchase_date')->index();
            $table->string('description', 500);
            $table->decimal('amount', 15, 2);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('balance_due', 15, 2)->default(0);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid'])->default('unpaid')->index();
            $table->enum('initial_payment_method', ['cash', 'credit', 'bank'])->default('credit');
            $table->enum('status', ['active', 'cancelled'])->default('active')->index();
            $table->string('reference_no')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['supplier_id', 'purchase_date']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_type', ['supplier_payment', 'company_payment', 'customer_receipt', 'customer_credit_settlement', 'supplier_receivable_settlement', 'supplier_general_payment'])->change();
            $table->foreignId('general_purchase_id')->nullable()->after('purchase_id')->constrained('general_purchases')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['general_purchase_id']);
            $table->dropColumn('general_purchase_id');
            $table->enum('payment_type', ['supplier_payment', 'customer_receipt', 'customer_credit_settlement', 'supplier_receivable_settlement'])->change();
        });
        Schema::dropIfExists('general_purchases');
    }
};
