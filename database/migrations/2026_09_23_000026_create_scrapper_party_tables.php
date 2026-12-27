<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrappers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('business_name')->nullable();
            $table->string('mobile', 30)->nullable()->index();
            $table->text('address')->nullable();
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->enum('opening_balance_type', ['payable', 'receivable'])->default('payable');
            $table->decimal('current_balance_cached', 15, 2)->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('scrapper_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('scrapper_id')->constrained()->cascadeOnDelete();
            $table->string('entry_type', 40)->index();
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
            $table->index(['scrapper_id', 'entry_date']);
        });

        Schema::table('scrap_transactions', function (Blueprint $table) {
            $table->foreignId('scrapper_id')->nullable()->constrained()->restrictOnDelete()->after('supplier_id');
            $table->index(['scrapper_id', 'transaction_date']);
        });
    }

    public function down(): void
    {
        Schema::table('scrap_transactions', function (Blueprint $table) {
            $table->dropForeign(['scrapper_id']);
            $table->dropIndex(['scrapper_id', 'transaction_date']);
            $table->dropColumn('scrapper_id');
        });

        Schema::dropIfExists('scrapper_ledger_entries');
        Schema::dropIfExists('scrappers');
    }
};
