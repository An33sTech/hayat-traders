<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scrap_stock_states', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->decimal('current_weight_kg', 14, 3)->default(0);
            $table->timestamps();
        });

        // Normalize existing Phase-5 scrap rows chronologically while the new
        // singleton state is introduced. This makes an upgrade from 000010
        // consistent even if transactions already exist.
        $balance = 0.0;
        $transactions = DB::table('scrap_transactions')
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->get(['id', 'transaction_type', 'weight_kg']);

        foreach ($transactions as $transaction) {
            $isIn = in_array($transaction->transaction_type, ['purchase', 'exchange_in', 'adjustment_in'], true);
            $balance = round($balance + ($isIn ? 1 : -1) * (float) $transaction->weight_kg, 3);

            if ($balance < -0.0005) {
                throw new RuntimeException('Existing scrap transactions contain a historical negative stock balance. Correct the data before running this migration.');
            }

            DB::table('scrap_transactions')->where('id', $transaction->id)->update([
                'stock_after_kg' => max(0, $balance),
            ]);
        }

        $now = now();
        DB::table('scrap_stock_states')->insert([
            'id' => 1,
            'current_weight_kg' => max(0, round($balance, 3)),
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('scrap_stock_states');
    }
};
