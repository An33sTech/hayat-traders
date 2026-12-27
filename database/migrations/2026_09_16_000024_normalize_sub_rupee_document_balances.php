<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Whole-rupee accounting treats balances below fifty paisa as zero.
     * Normalize old documents that were left "partial" only because of
     * fractional rounding residue (for example Rs. 0.03).
     */
    public function up(): void
    {
        DB::table('sales')
            ->where('status', '!=', 'cancelled')
            ->where('balance_due', '>', 0)
            ->where('balance_due', '<', 0.5)
            ->update([
                'balance_due' => 0,
                'payment_status' => 'paid',
            ]);

        DB::table('purchases')
            ->where('status', '!=', 'cancelled')
            ->where('balance_due', '>', 0)
            ->where('balance_due', '<', 0.5)
            ->update([
                'balance_due' => 0,
                'payment_status' => 'paid',
            ]);
    }

    /**
     * This data cleanup intentionally has no destructive down migration.
     * The former fractional residue cannot be reconstructed safely.
     */
    public function down(): void
    {
        // No-op by design.
    }
};
