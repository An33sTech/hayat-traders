<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $this->normalizeCustomerBalances();
            $this->normalizeSupplierBalances();
        });
    }

    private function normalizeCustomerBalances(): void
    {
        $rows = DB::table('customer_ledger_entries')
            ->select('customer_id')
            ->selectRaw('ROUND(SUM(debit) - SUM(credit), 2) AS ledger_balance')
            ->groupBy('customer_id')
            ->orderBy('customer_id')
            ->get();

        foreach ($rows as $row) {
            $balance = round((float) $row->ledger_balance, 2);
            $target = round($balance, 0);
            $difference = round($target - $balance, 2);

            // DECIMAL(15,2) cannot represent a meaningful difference below one
            // paisa. Avoid creating zero-value audit noise for an already whole
            // rupee balance.
            if (abs($difference) < 0.005) {
                DB::table('customers')
                    ->where('id', $row->customer_id)
                    ->update(['current_balance_cached' => $target]);

                continue;
            }

            $latest = DB::table('customer_ledger_entries')
                ->where('customer_id', $row->customer_id)
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->first(['entry_date']);

            if (! $latest) {
                continue;
            }

            // Customer balance = debit - credit.
            DB::table('customer_ledger_entries')->insert([
                'customer_id' => $row->customer_id,
                'entry_type' => 'rounding_adjustment',
                'reference_type' => null,
                'reference_id' => null,
                'debit' => $difference > 0 ? abs($difference) : 0,
                'credit' => $difference < 0 ? abs($difference) : 0,
                'balance_after' => $target,
                'entry_date' => $latest->entry_date,
                'user_id' => null,
                'note' => 'Legacy fractional balance normalized to whole rupees',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('customers')
                ->where('id', $row->customer_id)
                ->update(['current_balance_cached' => $target]);
        }
    }

    private function normalizeSupplierBalances(): void
    {
        $rows = DB::table('supplier_ledger_entries')
            ->select('supplier_id')
            ->selectRaw('ROUND(SUM(credit) - SUM(debit), 2) AS ledger_balance')
            ->groupBy('supplier_id')
            ->orderBy('supplier_id')
            ->get();

        foreach ($rows as $row) {
            $balance = round((float) $row->ledger_balance, 2);
            $target = round($balance, 0);
            $difference = round($target - $balance, 2);

            if (abs($difference) < 0.005) {
                DB::table('suppliers')
                    ->where('id', $row->supplier_id)
                    ->update(['current_balance_cached' => $target]);

                continue;
            }

            $latest = DB::table('supplier_ledger_entries')
                ->where('supplier_id', $row->supplier_id)
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->first(['entry_date']);

            if (! $latest) {
                continue;
            }

            // Supplier balance = credit - debit.
            DB::table('supplier_ledger_entries')->insert([
                'supplier_id' => $row->supplier_id,
                'entry_type' => 'rounding_adjustment',
                'reference_type' => null,
                'reference_id' => null,
                'debit' => $difference < 0 ? abs($difference) : 0,
                'credit' => $difference > 0 ? abs($difference) : 0,
                'balance_after' => $target,
                'entry_date' => $latest->entry_date,
                'user_id' => null,
                'note' => 'Legacy fractional balance normalized to whole rupees',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('suppliers')
                ->where('id', $row->supplier_id)
                ->update(['current_balance_cached' => $target]);
        }
    }

    /**
     * Historical cleanup is intentionally irreversible. Reintroducing fractional
     * balances after subsequent business postings would corrupt the account trail.
     */
    public function down(): void
    {
        // No-op by design.
    }
};
