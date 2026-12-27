<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->decimal('current_balance_cached', 15, 2)->default(0)->after('opening_balance_type');
            $table->index('current_balance_cached', 'customers_current_balance_idx');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->decimal('current_balance_cached', 15, 2)->default(0)->after('opening_balance_type');
            $table->index('current_balance_cached', 'suppliers_current_balance_idx');
        });

        // One-time backfill from the authoritative ledgers. This intentionally
        // derives balances from debit/credit totals rather than trusting an old
        // balance_after value that may predate the Phase A consistency pass.
        DB::table('customer_ledger_entries')
            ->select('customer_id')
            ->selectRaw('SUM(debit) - SUM(credit) as balance')
            ->groupBy('customer_id')
            ->orderBy('customer_id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('customers')
                        ->where('id', $row->customer_id)
                        ->update(['current_balance_cached' => round((float) $row->balance, 2)]);
                }
            });

        DB::table('supplier_ledger_entries')
            ->select('supplier_id')
            ->selectRaw('SUM(credit) - SUM(debit) as balance')
            ->groupBy('supplier_id')
            ->orderBy('supplier_id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('suppliers')
                        ->where('id', $row->supplier_id)
                        ->update(['current_balance_cached' => round((float) $row->balance, 2)]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropIndex('suppliers_current_balance_idx');
            $table->dropColumn('current_balance_cached');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropIndex('customers_current_balance_idx');
            $table->dropColumn('current_balance_cached');
        });
    }
};
