<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_incentive_credits', function (Blueprint $table) {
            $table->dropForeign(['supplier_id']);
            $table->dropIndex(['supplier_id', 'credit_date']);
            $table->dropColumn('supplier_id');
        });

        Schema::table('company_policies', function (Blueprint $table) {
            $table->dropUnique('company_policy_company_supplier_month_unique');
            $table->dropForeign(['supplier_id']);
            $table->dropIndex(['supplier_id', 'period_month']);
            $table->dropColumn('supplier_id');
            $table->unique(['company_id', 'period_month'], 'company_policy_company_month_unique');
        });
    }

    public function down(): void
    {
        Schema::table('company_policies', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->dropUnique('company_policy_company_month_unique');
            $table->unique(['company_id', 'supplier_id', 'period_month'], 'company_policy_company_supplier_month_unique');
            $table->index(['supplier_id', 'period_month']);
        });

        Schema::table('company_incentive_credits', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->index(['supplier_id', 'credit_date']);
        });
    }
};
