<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropIndex(['supplier_id', 'purchase_date']);
            $table->dropIndex('purchases_supplier_status_date_idx');
            $table->dropColumn('supplier_id');
            $table->foreignId('company_id')->after('purchase_number')->constrained()->restrictOnDelete();
            $table->index(['company_id', 'purchase_date']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_type', [
                'supplier_payment',
                'company_payment',
                'customer_receipt',
                'customer_credit_settlement',
                'supplier_receivable_settlement',
                'supplier_general_payment',
            ])->change();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_type', [
                'supplier_payment',
                'customer_receipt',
                'customer_credit_settlement',
                'supplier_receivable_settlement',
                'supplier_general_payment',
            ])->change();
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropIndex(['company_id', 'purchase_date']);
            $table->dropColumn('company_id');
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
        });
    }
};
