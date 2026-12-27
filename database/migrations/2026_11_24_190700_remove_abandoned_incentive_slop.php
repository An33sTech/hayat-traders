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
        // 1. Drop abandoned company_incentive_pending table if it exists
        Schema::dropIfExists('company_incentive_pending');

        // 2. Drop unused incentive columns from sales table
        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (Schema::hasColumn('sales', 'incentive_policy_id')) {
                    $table->dropConstrainedForeignId('incentive_policy_id');
                }
                if (Schema::hasColumn('sales', 'incentive_pending_amount')) {
                    $table->dropColumn('incentive_pending_amount');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('sales')) {
            Schema::table('sales', function (Blueprint $table) {
                if (! Schema::hasColumn('sales', 'incentive_policy_id')) {
                    $table->foreignId('incentive_policy_id')->nullable()->constrained('company_policies');
                }
                if (! Schema::hasColumn('sales', 'incentive_pending_amount')) {
                    $table->decimal('incentive_pending_amount', 15, 2)->default(0);
                }
            });
        }

        if (! Schema::hasTable('company_incentive_pending')) {
            Schema::create('company_incentive_pending', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->constrained('companies');
                $table->foreignId('policy_id')->constrained('company_policies');
                $table->foreignId('sale_id')->constrained('sales');
                $table->decimal('amount', 15, 2);
                $table->enum('status', ['pending', 'confirmed'])->default('pending');
                $table->timestamps();
            });
        }
    }
};
