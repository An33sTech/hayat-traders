<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->normalizeTable('customer_ledger_entries', 'customer_id', false);
        $this->normalizeTable('supplier_ledger_entries', 'supplier_id', true);
    }

    public function down(): void
    {
        // Historical ordering normalization is intentionally not reversed.
    }

    private function normalizeTable(string $table, string $partyColumn, bool $supplierStyle): void
    {
        DB::table($table)
            ->where('entry_type', 'opening')
            ->orderBy('id')
            ->get(['id', 'entry_date'])
            ->each(function ($entry) use ($table) {
                DB::table($table)->where('id', $entry->id)->update([
                    'entry_date' => CarbonImmutable::parse($entry->entry_date)->startOfDay(),
                ]);
            });

        $partyIds = DB::table($table)->distinct()->pluck($partyColumn);
        foreach ($partyIds as $partyId) {
            $balance = 0.0;
            $entries = DB::table($table)
                ->where($partyColumn, $partyId)
                ->orderBy('entry_date')
                ->orderBy('id')
                ->get(['id', 'debit', 'credit']);

            foreach ($entries as $entry) {
                $balance += $supplierStyle
                    ? (float) $entry->credit - (float) $entry->debit
                    : (float) $entry->debit - (float) $entry->credit;

                DB::table($table)->where('id', $entry->id)->update([
                    'balance_after' => round($balance, 2),
                ]);
            }
        }
    }
};
