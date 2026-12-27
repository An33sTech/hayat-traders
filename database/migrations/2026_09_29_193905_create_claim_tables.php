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
        Schema::create('claim_dispatches', function (Blueprint $table) {
            $table->id();
            $table->string('dispatch_number', 50)->unique();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->date('dispatch_date')->index();
            $table->string('representative_name')->nullable();
            $table->string('representative_phone')->nullable();
            $table->string('status', 30)->default('submitted')->index();
            $table->integer('total_batteries')->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['company_id', 'dispatch_date']);
        });

        Schema::create('claims', function (Blueprint $table) {
            $table->id();
            $table->string('claim_number', 50)->unique();
            $table->date('claim_date')->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();
            $table->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('serial_number')->nullable()->index();
            $table->string('warranty_card_no')->nullable()->index();
            $table->text('defect_description')->nullable();
            $table->string('status', 30)->default('received')->index();

            // Replacement details
            $table->boolean('replacement_issued')->default(false);
            $table->foreignId('replacement_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->dateTime('replacement_issued_at')->nullable();
            $table->foreignId('replacement_stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();

            // Customer Charges / Document
            $table->string('charges_type', 30)->default('none'); // none, charge_customer, refund_customer
            $table->decimal('charges_amount', 12, 2)->default(0.00);
            $table->string('payment_method', 30)->nullable(); // cash, bank, customer_ledger
            $table->string('payment_status', 30)->default('none'); // none, paid, ledger_posted
            $table->foreignId('customer_ledger_entry_id')->nullable()->constrained('customer_ledger_entries')->nullOnDelete();

            // Company Dispatch details
            $table->foreignId('claim_dispatch_id')->nullable()->constrained('claim_dispatches')->nullOnDelete();
            $table->dateTime('submitted_at')->nullable();

            // Settlement & Rejection details
            $table->string('settlement_type', 30)->nullable(); // company_credit, fresh_battery, rejected
            $table->date('settlement_date')->nullable();
            $table->decimal('company_accepted_amount', 12, 2)->default(0.00);
            $table->foreignId('company_ledger_entry_id')->nullable()->constrained('company_ledger_entries')->nullOnDelete();
            $table->foreignId('settlement_fresh_product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->foreignId('settlement_stock_movement_id')->nullable()->constrained('stock_movements')->nullOnDelete();
            $table->text('rejection_reason')->nullable();
            $table->string('rejected_disposition', 30)->nullable(); // scrap, returned_to_customer, disposed
            $table->decimal('scrap_weight_kg', 8, 3)->nullable();

            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            // Cancellation
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('cancel_reason')->nullable();

            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['product_id', 'status']);
            $table->index(['customer_id', 'status']);
            $table->index(['claim_dispatch_id', 'status']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('claim_id')->nullable()->after('sale_id')->constrained('claims')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropForeign(['claim_id']);
            $table->dropColumn('claim_id');
        });

        Schema::dropIfExists('claims');
        Schema::dropIfExists('claim_dispatches');
    }
};
