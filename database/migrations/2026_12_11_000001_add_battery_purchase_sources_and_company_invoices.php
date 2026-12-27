<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->change();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('source', 20)->default('legacy_company')->index();
        });

        Schema::create('company_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number')->nullable()->unique();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_id')->constrained()->restrictOnDelete();
            $table->string('company_reference', 100);
            $table->date('invoice_date');
            $table->decimal('total_amount', 15, 2);
            $table->decimal('gross_amount', 15, 2)->nullable();
            $table->decimal('adjustment_percent', 7, 4)->nullable();
            $table->text('amount_breakdown')->nullable();
            $table->json('billed_items');
            $table->string('status', 12)->default('posted');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->timestamps();
            $table->index(['purchase_id', 'status']);
            $table->index(['company_id', 'invoice_date']);
        });

        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->unsignedBigInteger('company_id')->nullable()->change();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('company_invoice_id')->nullable()->constrained()->restrictOnDelete();
            $table->date('credit_date')->nullable();
            $table->string('credit_reference', 100)->nullable();
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('company_invoice_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('purchases')->where('source', '!=', 'legacy_company')->exists()) {
            throw new RuntimeException('Battery purchases using the new workflow exist. Back up and migrate those records before rolling back.');
        }

        Schema::table('payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('company_invoice_id'));
        Schema::table('purchase_returns', function (Blueprint $table) {
            $table->dropConstrainedForeignId('company_invoice_id');
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropColumn(['credit_date', 'credit_reference']);
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
        });
        Schema::dropIfExists('company_invoices');
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropIndex(['source']);
            $table->dropColumn('source');
            $table->unsignedBigInteger('company_id')->nullable(false)->change();
        });
    }
};
