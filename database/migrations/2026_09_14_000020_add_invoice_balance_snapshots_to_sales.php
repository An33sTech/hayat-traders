<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('initial_received_snapshot', 15, 2)->default(0)->after('previous_balance_snapshot');
            $table->decimal('resulting_balance_snapshot', 15, 2)->default(0)->after('initial_received_snapshot');
        });

        // Existing invoices created by the application identify their original
        // receipt in the payment note. Backfill only that receipt so later
        // collections do not become part of the historical invoice snapshot.
        DB::table('sales')->orderBy('id')->chunkById(200, function ($sales) {
            foreach ($sales as $sale) {
                $initialReceived = (float) (DB::table('payments')
                    ->where('sale_id', $sale->id)
                    ->where('payment_type', 'customer_receipt')
                    ->where('notes', 'Initial receipt for '.$sale->invoice_number)
                    ->orderBy('id')
                    ->value('amount') ?? 0);

                $resultingBalance = round(
                    (float) $sale->previous_balance_snapshot
                    + (float) $sale->total_amount
                    - (float) ($sale->scrap_amount ?? 0)
                    - $initialReceived,
                    2,
                );

                DB::table('sales')->where('id', $sale->id)->update([
                    'initial_received_snapshot' => $initialReceived,
                    'resulting_balance_snapshot' => $resultingBalance,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['initial_received_snapshot', 'resulting_balance_snapshot']);
        });
    }
};
