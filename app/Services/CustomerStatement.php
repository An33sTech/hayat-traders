<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\ScrapTransaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class CustomerStatement
{
    public function withReplacements(Collection $entries, Customer $customer, ?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        // A backdated handover uses the stock issue date, just like Daily Closing.
        $issueDate = 'COALESCE(stock_movements.movement_date, claims.replacement_issued_at, claims.claim_date)';
        $claims = $customer->claims()
            ->leftJoin('stock_movements', 'stock_movements.id', '=', 'claims.replacement_stock_movement_id')
            ->select('claims.*')->selectRaw("$issueDate as issued_on")
            ->where('claims.replacement_issued', true)
            ->where('claims.status', '!=', 'cancelled')
            ->when($from, fn ($query) => $query->whereRaw("$issueDate >= ?", [$from]))
            ->when($to, fn ($query) => $query->whereRaw("$issueDate <= ?", [$to]))
            ->with(['product', 'replacementProduct'])
            ->orderBy('issued_on')->orderBy('claims.id')->get();

        $charges = $entries->where('reference_type', Claim::class)
            ->whereIn('entry_type', ['claim_charge', 'claim_credit'])->keyBy('reference_id');
        $rows = $entries->toBase();
        foreach ($claims as $claim) {
            $issued = CarbonImmutable::parse($claim->issued_on);
            $entry = $charges->get($claim->id);
            if (! $entry || ! $entry->entry_date->isSameDay($issued)) {
                // Display only. The handover itself has no financial effect.
                $entry = new CustomerLedgerEntry([
                    'entry_type' => 'warranty_replacement',
                    'entry_date' => $issued,
                    'note' => $claim->claim_number,
                    'debit' => 0,
                    'credit' => 0,
                ]);
                $rows->push($entry);
            }
            $entry->setRelation('replacementClaim', $claim);
        }

        return $rows->sortBy(fn ($row) => $row->entry_date->toDateString())->values();
    }

    /** Build display rows from the date-filtered ledger, in ledger order. */
    public function rows(Collection $entries, float $openingBalance): Collection
    {
        $rows = collect();
        foreach ($entries->groupBy(fn ($entry) => $entry->entry_date->toDateString()) as $day) {
            $day = $this->withoutReversedScrap($day)->map(fn ($entry) => clone $entry);
            $invoices = $day->where('entry_type', 'sale')->where('reference_type', Sale::class)->keyBy('reference_id');
            $merged = [];

            foreach ($day as $entry) {
                $document = $entry->relationLoaded('reference') ? $entry->reference : null;
                $isReceipt = $document instanceof Payment && $entry->entry_type === 'customer_receipt';
                $isScrap = $document instanceof ScrapTransaction && $entry->entry_type === 'scrap_exchange';
                if (! $isReceipt && ! $isScrap) {
                    continue;
                }
                $invoice = $invoices->get($document->sale_id);
                if (! $invoice) {
                    continue;
                }
                $invoice->credit = (float) $invoice->credit + (float) $entry->credit;
                $invoice->debit = (float) $invoice->debit + (float) $entry->debit;
                if ($isReceipt) {
                    $receipts = $invoice->statement_receipts ?? [];
                    $receipts[] = $entry;
                    $invoice->statement_receipts = $receipts;
                } else {
                    $invoice->statement_scrap_credit = (float) $invoice->statement_scrap_credit + (float) $entry->credit;
                }
                $merged[$entry->id] = true;
            }

            foreach ($day as $entry) {
                if (! isset($merged[$entry->id])) {
                    $openingBalance = round($openingBalance + (float) $entry->debit - (float) $entry->credit, 2);
                    $entry->balance_after = $openingBalance;
                    $rows->push($entry);
                }
            }
        }

        return $rows;
    }

    private function withoutReversedScrap(Collection $day): Collection
    {
        $exchanges = $day->where('entry_type', 'scrap_exchange')->where('reference_type', ScrapTransaction::class)->keyBy('reference_id');
        $reversed = [];
        foreach ($day->where('entry_type', 'scrap_exchange_void') as $void) {
            $reversal = $void->relationLoaded('reference') ? $void->reference : null;
            if (! $reversal instanceof ScrapTransaction) {
                continue;
            }
            $original = $exchanges->pull($reversal->reversal_of_id);
            if ($original && $original->credit === $void->debit && $original->debit === $void->credit) {
                $reversed[$original->id] = $reversed[$void->id] = true;
            }
        }

        return $day->reject(fn (CustomerLedgerEntry $entry) => isset($reversed[$entry->id]));
    }
}
