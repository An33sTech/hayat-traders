<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('opening_balance', 15, 2)->default(0)->after('address');
            $table->enum('opening_balance_type', ['payable', 'receivable'])->default('payable')->after('opening_balance');
            $table->decimal('current_balance_cached', 15, 2)->default(0)->after('opening_balance_type');
            $table->index('current_balance_cached', 'companies_current_balance_idx');
        });

        Schema::create('company_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('entry_type', 50)->index();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('credit', 15, 2)->default(0);
            $table->decimal('balance_after', 15, 2)->default(0);
            $table->dateTime('entry_date')->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['reference_type', 'reference_id']);
            $table->index(['company_id', 'entry_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_ledger_entries');
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_current_balance_idx');
            $table->dropColumn(['opening_balance', 'opening_balance_type', 'current_balance_cached']);
        });
    }
};
