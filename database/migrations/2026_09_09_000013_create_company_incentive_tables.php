<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('period_month');
            $table->string('title', 180)->nullable();
            $table->enum('calculation_type', ['percentage', 'fixed'])->default('percentage');
            $table->decimal('system_purchase_amount', 15, 2)->default(0);
            $table->decimal('eligible_purchase_amount', 15, 2)->default(0);
            $table->decimal('incentive_rate', 8, 4)->default(0);
            $table->decimal('expected_amount', 15, 2)->default(0);
            $table->enum('status', ['open', 'closed'])->default('open')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'supplier_id', 'period_month'], 'company_policy_company_supplier_month_unique');
            $table->index(['company_id', 'period_month']);
            $table->index(['supplier_id', 'period_month']);
        });

        Schema::create('company_incentive_credits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_policy_id')->constrained('company_policies')->restrictOnDelete();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->date('credit_date')->index();
            $table->decimal('amount', 15, 2);
            $table->string('reference_no', 120)->nullable();
            $table->text('notes')->nullable();
            $table->enum('status', ['posted', 'voided'])->default('posted')->index();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['company_policy_id', 'status']);
            $table->index(['supplier_id', 'credit_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_incentive_credits');
        Schema::dropIfExists('company_policies');
    }
};
