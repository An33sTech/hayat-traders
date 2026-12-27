<?php

namespace Tests\Unit;

use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SupplierLedgerEntry;
use App\Services\AccountStatement;
use Illuminate\Database\Eloquent\Model;
use Tests\TestCase;

class AccountStatementTest extends TestCase
{
    public function test_linked_payments_match_document_and_day_and_scrap_is_counted_once(): void
    {
        $sale = new Sale(['total_amount' => 34500, 'scrap_amount' => 6000]);
        $saleEntry = $this->entry(1, 'battery_sale', $sale, 28500, 0);
        $entries = collect([
            $saleEntry,
            $this->entry(2, 'purchase', new Purchase, 0, 10000),
            $this->entry(3, 'supplier_payment', new Payment(['purchase_id' => 1]), 5000, 0),
            $this->entry(4, 'supplier_receivable_settlement', new Payment(['sale_id' => 1]), 0, 28000),
            $this->entry(5, 'supplier_receivable_settlement', new Payment(['sale_id' => 1]), 0, 500, '2026-12-28'),
        ]);

        $rows = (new AccountStatement)->rows($entries, -1000);
        $this->assertCount(3, $rows);
        $this->assertSame(['34500.00', '5000.00', '0.00'], $rows->pluck('debit')->all());
        $this->assertSame(['34000.00', '10000.00', '500.00'], $rows->pluck('credit')->all());
        $this->assertSame(['-500.00', '-5500.00', '-6000.00'], $rows->pluck('balance_after')->all());
        $this->assertSame($sale, $rows->first()->statementScrap);
        $this->assertSame('28500.00', $saleEntry->debit);
    }

    private function entry(int $id, string $type, Model $document, int $debit, int $credit, string $date = '2026-12-27'): SupplierLedgerEntry
    {
        $entry = new SupplierLedgerEntry([
            'entry_type' => $type,
            'entry_date' => $date,
            'reference_type' => $document::class,
            'reference_id' => 1,
            'debit' => $debit,
            'credit' => $credit,
        ]);
        $entry->id = $id;

        return $entry->setRelation('reference', $document);
    }
}
