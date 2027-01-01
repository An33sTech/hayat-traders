<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = [
        'supplier_payment', 'company_payment', 'customer_receipt',
        'customer_credit_settlement', 'supplier_receivable_settlement', 'supplier_general_payment',
    ];

    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->enum('payment_type', [...self::TYPES, 'scrapper_receipt', 'scrapper_payment'])->change();
            $table->foreignId('scrapper_id')->nullable()->constrained()->restrictOnDelete();
            $table->index(['scrapper_id', 'payment_date']);
        });
    }

    public function down(): void
    {
        if (DB::table('payments')->whereNotNull('scrapper_id')->exists()) {
            throw new RuntimeException('Cannot remove scrapper payments while payment history exists.');
        }
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['scrapper_id']);
            $table->dropIndex(['scrapper_id', 'payment_date']);
            $table->dropColumn('scrapper_id');
            $table->enum('payment_type', self::TYPES)->change();
        });
    }
};
