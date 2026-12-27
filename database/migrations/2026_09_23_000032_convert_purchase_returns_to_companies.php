<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropIndex(['supplier_id', 'return_date']);
            $table->dropColumn('supplier_id');
            $table->foreignId('company_id')->after('purchase_id')->constrained()->restrictOnDelete();
            $table->index(['company_id', 'return_date']);
        });
    }

    public function down(): void
    {
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropForeign(['company_id']);
            $table->dropIndex(['company_id', 'return_date']);
            $table->dropColumn('company_id');
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->index(['supplier_id', 'return_date']);
        });
    }
};
