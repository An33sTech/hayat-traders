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
        if (Schema::hasTable('company_policies') && ! Schema::hasColumn('company_policies', 'incentive_breakdown')) {
            Schema::table('company_policies', function (Blueprint $table) {
                $table->json('incentive_breakdown')->nullable()->after('incentive_rate');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('company_policies', 'incentive_breakdown')) {
            Schema::table('company_policies', function (Blueprint $table) {
                $table->dropColumn('incentive_breakdown');
            });
        }
    }
};
