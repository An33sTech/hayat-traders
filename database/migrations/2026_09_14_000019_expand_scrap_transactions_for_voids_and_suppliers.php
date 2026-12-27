<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scrap_transactions', function (Blueprint $table) {
            $table->foreignId('supplier_id')->nullable()->after('customer_id')->constrained()->restrictOnDelete();
            $table->string('status', 20)->default('posted')->after('notes')->index();
            $table->foreignId('reversal_of_id')->nullable()->after('status')->constrained('scrap_transactions')->restrictOnDelete();
            $table->timestamp('voided_at')->nullable()->after('reversal_of_id');
            $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->nullOnDelete();
            $table->text('void_reason')->nullable()->after('voided_by');

            $table->index(['supplier_id', 'transaction_date']);
            $table->unique('reversal_of_id');
        });

        // Normalize invoice-cancellation reversals created before this migration.
        // This keeps upgraded installations consistent with the new immutable
        // posted/voided scrap lifecycle without changing their stock totals.
        $reversals = DB::table('scrap_transactions')
            ->where('transaction_type', 'adjustment_out')
            ->whereNotNull('sale_id')
            ->where('reference_no', 'like', 'REV-HT-SCR-%')
            ->get(['id', 'sale_id', 'reference_no', 'created_at', 'created_by', 'notes']);

        foreach ($reversals as $reversal) {
            $originalNumber = substr((string) $reversal->reference_no, 4);
            $original = DB::table('scrap_transactions')
                ->where('sale_id', $reversal->sale_id)
                ->where('transaction_type', 'exchange_in')
                ->where('transaction_number', $originalNumber)
                ->first(['id']);

            if (! $original) {
                continue;
            }

            DB::table('scrap_transactions')->where('id', $reversal->id)->update([
                'reversal_of_id' => $original->id,
            ]);

            DB::table('scrap_transactions')->where('id', $original->id)->update([
                'status' => 'voided',
                'voided_at' => $reversal->created_at,
                'voided_by' => $reversal->created_by,
                'void_reason' => $reversal->notes,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('scrap_transactions', function (Blueprint $table) {
            $table->dropUnique(['reversal_of_id']);
            $table->dropIndex(['supplier_id', 'transaction_date']);
            $table->dropConstrainedForeignId('supplier_id');
            $table->dropConstrainedForeignId('voided_by');
            $table->dropForeign(['reversal_of_id']);
            $table->dropColumn(['status', 'reversal_of_id', 'voided_at', 'void_reason']);
        });
    }
};
