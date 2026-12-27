<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_adjustments', function (Blueprint $table) {
            $table->id();
            $table->string('adjustment_number')->nullable()->unique();
            $table->string('party_type', 20)->index(); // customer | supplier
            $table->unsignedBigInteger('party_id')->index();
            $table->string('direction', 20); // increase | decrease signed party balance
            $table->decimal('amount', 15, 2);
            $table->date('adjustment_date')->index();
            $table->text('reason');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('posted')->index();
            $table->timestamp('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['party_type', 'party_id', 'adjustment_date'], 'account_adjustments_party_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('account_adjustments');
    }
};
