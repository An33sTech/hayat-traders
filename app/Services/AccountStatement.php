<?php

namespace App\Services;

use App\Models\Claim;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\ScrapTransaction;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use App\Models\Purchase;
use App\Models\GeneralPurchase;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AccountStatement
{
    public function attachDetails(\Illuminate\Database\Eloquent\Collection $entries, Customer|Supplier $party): void
    {
        $types = $party instanceof Supplier
            ? [Sale::class, Payment::class, Purchase::class, GeneralPurchase::class, ScrapTransaction::class]
            : [Sale::class, Payment::class, Claim::class, ScrapTransaction::class];
        $documentEntries = $entries->whereIn('reference_type', $types);
        $documentEntries->load(['reference' => fn (MorphTo $reference) => $reference
            ->where($party->getForeignKey(), $party->id)
            ->morphWith([
                Sale::class => ['items:id,sale_id,product_model_snapshot,quantity'],
                Purchase::class => ['items:id,purchase_id,product_model_snapshot,quantity'],
            ])]);

        foreach ($documentEntries as $entry) {
            $document = $entry->reference;
            $entry->payment_method = match (true) {
                $document instanceof Sale, $document instanceof Purchase, $document instanceof GeneralPurchase => $document->initial_payment_method,
                $document instanceof Payment => $document->method,
                $document instanceof Claim, $document instanceof ScrapTransaction => $document->payment_method,
                default => null,
            };
            if ($document instanceof Payment || $document instanceof ScrapTransaction) {
                $entry->payment_reference = $document->reference_no;
            }
            if ($document instanceof ScrapTransaction && in_array($entry->entry_type, ['scrap_purchase', 'scrap_sale', 'scrap_exchange'], true)) {
                $entry->setRelation('statementScrap', $document);
            }
            if ($document instanceof GeneralPurchase && $entry->entry_type === 'general_purchase') {
                $entry->purchase_description = $document->description;
            }
            if ($document instanceof Sale || ($document instanceof Purchase && $entry->entry_type === 'purchase')) {
                $entry->vehicle_number = $document instanceof Sale ? $document->vehicle_number : null;
                $entry->invoice_items = $document->items->sortBy('id');
            }
        }
    }

    public function withReplacements(Collection $entries, Customer|Supplier $party, ?CarbonImmutable $from, ?CarbonImmutable $to): Collection
    {
        // A backdated handover uses the stock issue date, just like Daily Closing.
        $issueDate = 'COALESCE(stock_movements.movement_date, claims.replacement_issued_at, claims.claim_date)';
        $query = $party instanceof Customer
            ? $party->claims()
            : Claim::whereHas('saleItem.sale', fn ($sale) => $sale->where('supplier_id', $party->id));
        $claims = $query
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
                $entry = $party instanceof Customer ? new CustomerLedgerEntry : new SupplierLedgerEntry;
                $entry->fill([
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
            $invoices = $day->whereIn('entry_type', ['sale', 'battery_sale', 'purchase', 'general_purchase'])
                ->keyBy(fn ($entry) => $entry->reference_type.':'.$entry->reference_id);

            // Supplier sales store a net debit. Split it for display without changing the balance.
            foreach ($invoices->where('entry_type', 'battery_sale') as $invoice) {
                $sale = $invoice->getRelations()['reference'] ?? null;
                if ($sale instanceof Sale && $sale->scrap_amount > 0 && (float) $invoice->credit === 0.0
                    && round($invoice->debit + $sale->scrap_amount, 2) === (float) $sale->total_amount) {
                    $invoice->debit = $sale->total_amount;
                    $invoice->credit = $sale->scrap_amount;
                    $invoice->note = $sale->invoice_number;
                    $invoice->setRelation('statementScrap', $sale);
                }
            }
            $merged = [];

            foreach ($day as $entry) {
                $document = $entry->relationLoaded('reference') ? $entry->reference : null;
                $isReceipt = $document instanceof Payment && in_array($entry->entry_type, ['customer_receipt', 'supplier_receivable_settlement', 'supplier_payment'], true);
                $isScrap = $document instanceof ScrapTransaction && $entry->entry_type === 'scrap_exchange';
                if (! $isReceipt && ! $isScrap) {
                    continue;
                }
                $key = match (true) {
                    $isScrap || $document->sale_id => Sale::class.':'.$document->sale_id,
                    (bool) $document->purchase_id => Purchase::class.':'.$document->purchase_id,
                    default => GeneralPurchase::class.':'.$document->general_purchase_id,
                };
                $invoice = $invoices->get($key);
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
                    $invoice->setRelation('statementScrap', $document);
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

        return $day->reject(fn ($entry) => isset($reversed[$entry->id]));
    }
}
