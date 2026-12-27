<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('sales')->whereNotNull('supplier_id')->exists()) {
            throw new RuntimeException('Supplier invoices still reference this column.');
        }
        Schema::table('sales', fn (Blueprint $table) => $table->dropConstrainedForeignId('supplier_id'));
    }
};
