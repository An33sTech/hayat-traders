<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Sale;
use App\Models\Scrapper;
use App\Models\ScrapperLedgerEntry;
use App\Models\ScrapStockState;
use App\Models\ScrapTransaction;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScrapService
{
    public function __construct(
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly SupplierLedgerService $supplierLedgerService,
        private readonly ScrapperLedgerService $scrapperLedgerService,
    ) {}

    public function currentStock(): float
    {
        $state = ScrapStockState::query()->find(1);

        if ($state) {
            return round((float) $state->current_weight_kg, 3);
        }

        $in = (float) ScrapTransaction::query()
            ->whereIn('transaction_type', ['purchase', 'exchange_in', 'adjustment_in'])
            ->sum('weight_kg');
        $out = (float) ScrapTransaction::query()
            ->whereIn('transaction_type', ['sale', 'adjustment_out'])
            ->sum('weight_kg');

        return round($in - $out, 3);
    }

    /** @return array{stock: float, stockValue: float, purchased: float, sold: float} */
    public function stockSummary(?string $throughDate = null): array
    {
        $stock = $stockValue = $purchased = $sold = 0.0;

        // Replay active transactions in stock order, excluding both sides of voids.
        $transactions = ScrapTransaction::query()
            ->where('status', 'posted')->whereNull('reversal_of_id')
            ->when($throughDate, fn ($query) => $query->where('transaction_date', '<=', $throughDate))
            // Read the latest committed costs after waiting for the stock lock.
            ->when(DB::transactionLevel() > 0, fn ($query) => $query->sharedLock())
            ->orderBy('transaction_date')->orderBy('id')
            ->select(['transaction_type', 'weight_kg', 'total_amount', 'manual_out_rate'])
            ->toBase()->cursor();

        foreach ($transactions as $transaction) {
            $weight = (float) $transaction->weight_kg;
            $type = $transaction->transaction_type;
            if ($type === 'purchase') {
                $purchased += $weight;
            } elseif ($type === 'sale') {
                $sold += $weight;
            }

            if (in_array($type, ['sale', 'adjustment_out'], true)) {
                $remaining = round($stock - $weight, 3);
                if ($remaining <= 0) {
                    $stockValue = 0.0;
                } elseif ($transaction->manual_out_rate) {
                    $stockValue = max(0, $stockValue - (float) $transaction->total_amount);
                } else {
                    $stockValue *= $remaining / $stock;
                }
                $stock = $remaining;
            } else {
                $stock = round($stock + $weight, 3);
                // A later void can leave earlier sales covered by a subsequent intake.
                if ($weight > 0 && $stock > 0) {
                    $stockValue += (float) $transaction->total_amount * min(1, $stock / $weight);
                }
            }
        }

        return [
            'stock' => $stock,
            'stockValue' => round($stockValue, 2),
            'purchased' => round($purchased, 3),
            'sold' => round($sold, 3),
        ];
    }

    public function create(array $data, int $userId): ScrapTransaction
    {
        return DB::transaction(function () use ($data, $userId) {
            $type = $data['transaction_type'];
            $weight = round((float) $data['weight_kg'], 3);
            $manualOut = $type === 'adjustment_out' && filled($data['rate_per_kg'] ?? null);
            $rate = round((float) ($data['rate_per_kg'] ?? 0), 0);
            $amount = round($weight * $rate, 0);
            $paid = round((float) ($data['paid_amount'] ?? 0), 0);
            $method = $data['payment_method'] ?? 'none';

            if ($weight <= 0) {
                throw ValidationException::withMessages(['weight_kg' => 'Scrap weight must be greater than zero.']);
            }

            if ($amount > 9999999999999.99) {
                throw ValidationException::withMessages(['weight_kg' => 'Scrap transaction total is too large. Reduce the weight or rate.']);
            }

            $guestName = null;
            $customer = null;
            $supplier = null;
            $scrapper = null;

            if (in_array($type, ['purchase', 'sale'], true)) {
                $partyType = $data['party_type'] ?? (! empty($data['customer_id']) ? 'customer' : (! empty($data['supplier_id']) ? 'supplier' : (! empty($data['scrapper_id']) ? 'scrapper' : null)));
                if (! in_array($partyType, ['customer', 'supplier', 'scrapper', 'guest'], true)) {
                    throw ValidationException::withMessages(['party_type' => 'Select a party type for this scrap transaction.']);
                }

                if ($partyType === 'guest') {
                    $guestName = $data['guest_name'] ?? 'Walk-in Customer';
                } elseif ($partyType === 'customer') {
                    if (empty($data['customer_id'])) {
                        throw ValidationException::withMessages(['customer_id' => 'Select a customer for this scrap transaction.']);
                    }
                    $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
                    if (! $customer->is_active) {
                        throw ValidationException::withMessages(['customer_id' => 'The selected customer is inactive.']);
                    }
                } else {
                    if ($partyType === 'supplier') {
                        if (empty($data['supplier_id'])) {
                            throw ValidationException::withMessages(['supplier_id' => 'Select a supplier for this scrap transaction.']);
                        }
                        $supplier = Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id']);
                        if (! $supplier->is_active) {
                            throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is inactive.']);
                        }
                    } else {
                        if (empty($data['scrapper_id'])) {
                            throw ValidationException::withMessages(['scrapper_id' => 'Select a scrapper for this scrap transaction.']);
                        }
                        $scrapper = Scrapper::query()->lockForUpdate()->findOrFail($data['scrapper_id']);
                        if (! $scrapper->is_active) {
                            throw ValidationException::withMessages(['scrapper_id' => 'The selected scrapper is inactive.']);
                        }
                    }
                }

                if ($rate <= 0) {
                    throw ValidationException::withMessages(['rate_per_kg' => 'Rate per KG must be greater than zero.']);
                }

                if ($guestName !== null && (! in_array($method, ['cash', 'bank'], true) || $paid !== $amount)) {
                    throw ValidationException::withMessages(['paid_amount' => 'Walk-in transactions must be paid in full by cash or bank.']);
                }

                if ($method === 'credit') {
                    $paid = 0;
                } elseif (! in_array($method, ['cash', 'bank'], true)) {
                    throw ValidationException::withMessages(['payment_method' => 'Choose Cash, Credit or Bank.']);
                } elseif ($paid <= 0) {
                    throw ValidationException::withMessages(['paid_amount' => 'Enter the amount paid or received for a Cash or Bank scrap transaction.']);
                }

                if ($paid < 0 || $paid > $amount + 0.001) {
                    throw ValidationException::withMessages(['paid_amount' => 'Paid amount cannot exceed the scrap transaction total.']);
                }
            } else {
                if ($rate < 0) {
                    throw ValidationException::withMessages(['rate_per_kg' => 'The adjustment rate must be zero or greater.']);
                }
                $paid = 0;
                $method = 'none';
            }

            // Party is locked before the singleton stock row, matching the rest
            // of the accounting services and avoiding inverse lock ordering.
            $state = $this->lockStockState();

            if (
                in_array($type, ['sale', 'adjustment_out'], true)
                && $weight > (float) $state->current_weight_kg + 0.0005
            ) {
                throw ValidationException::withMessages(['weight_kg' => 'Scrap stock is insufficient for this transaction.']);
            }

            if ($type === 'adjustment_out') {
                $summary = $this->stockSummary($data['transaction_date']);
                if ($weight > $summary['stock']) {
                    throw ValidationException::withMessages(['weight_kg' => 'Insufficient scrap on the selected date.']);
                }
                if (! $manualOut) {
                    $average = $summary['stockValue'] / $summary['stock'];
                    $rate = round($average, 2);
                    $amount = round($average * $weight, 2);
                } elseif ($amount > $summary['stockValue'] || ($weight === $summary['stock'] && $amount != $summary['stockValue'])) {
                    throw ValidationException::withMessages([
                        'rate_per_kg' => 'The value cannot exceed stock value. Use average cost to remove all remaining stock.',
                    ]);
                }
            }

            $transaction = $this->createTransactionRow([
                'transaction_type' => $type,
                'guest_name' => $guestName,
                'customer_id' => $customer?->id,
                'supplier_id' => $supplier?->id,
                'scrapper_id' => $scrapper?->id,
                'transaction_date' => $data['transaction_date'],
                'weight_kg' => $weight,
                'rate_per_kg' => $rate,
                'manual_out_rate' => $manualOut,
                'total_amount' => $amount,
                'paid_amount' => $paid,
                'balance_due' => $method === 'none' ? 0 : max(0, round($amount - $paid, 0)),
                'payment_method' => $method,
                'reference_no' => $method === 'none' ? null : ($data['reference_no'] ?? null),
                'stock_after_kg' => 0,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $this->applyInsertedTransactionLocked($state, $transaction);
            $transaction->refresh();

            if ($customer) {
                $this->recordCustomerTransaction($customer, $transaction, $amount, $paid, $data['transaction_date'], $userId);
            } elseif ($supplier) {
                $this->recordSupplierTransaction($supplier, $transaction, $amount, $paid, $data['transaction_date'], $userId);
            } elseif ($scrapper) {
                $this->recordScrapperTransaction($scrapper, $transaction, $amount, $paid, $data['transaction_date'], $userId);
            }

            return $transaction->fresh(['customer', 'supplier', 'scrapper', 'creator']);
        });
    }

    public function voidDirect(ScrapTransaction $transaction, string $reason, int $userId): ScrapTransaction
    {
        return DB::transaction(function () use ($transaction, $reason, $userId) {
            $snapshot = ScrapTransaction::query()->findOrFail($transaction->id);
            $customer = $snapshot->customer_id
                ? Customer::query()->lockForUpdate()->findOrFail($snapshot->customer_id)
                : null;
            $supplier = $snapshot->supplier_id
                ? Supplier::query()->lockForUpdate()->findOrFail($snapshot->supplier_id)
                : null;
            $scrapper = $snapshot->scrapper_id
                ? Scrapper::query()->lockForUpdate()->findOrFail($snapshot->scrapper_id)
                : null;

            $state = $this->lockStockState();
            $original = ScrapTransaction::query()->lockForUpdate()->findOrFail($snapshot->id);

            if ($original->status !== 'posted') {
                throw ValidationException::withMessages(['scrap' => 'This scrap transaction has already been voided.']);
            }

            if ($original->reversal_of_id || $original->sale_id || $original->transaction_type === 'exchange_in') {
                throw ValidationException::withMessages(['scrap' => 'Linked invoice/reversal scrap cannot be voided from Scrap Management. Use the related invoice workflow.']);
            }

            if (! in_array($original->transaction_type, ['purchase', 'sale', 'adjustment_in', 'adjustment_out'], true)) {
                throw ValidationException::withMessages(['scrap' => 'This scrap transaction type cannot be voided manually.']);
            }

            if ($original->reversal()->exists()) {
                throw ValidationException::withMessages(['scrap' => 'A reversal already exists for this scrap transaction.']);
            }

            if ($original->guest_name === null && in_array($original->transaction_type, ['purchase', 'sale'], true)) {
                $this->assertDirectPartyLedgerIntact($original);
            }

            $reverseType = in_array($original->transaction_type, ['purchase', 'adjustment_in'], true)
                ? 'adjustment_out'
                : 'adjustment_in';

            $weight = round((float) $original->weight_kg, 3);
            if ($reverseType === 'adjustment_out' && $weight > (float) $state->current_weight_kg + 0.0005) {
                throw ValidationException::withMessages([
                    'scrap' => 'This transaction cannot be voided because some of its scrap KG has already been consumed or sold. Restore enough scrap stock first.',
                ]);
            }

            $date = now()->toDateString();
            $reversal = $this->createTransactionRow([
                'transaction_type' => $reverseType,
                'guest_name' => $original->guest_name,
                'customer_id' => $original->customer_id,
                'supplier_id' => $original->supplier_id,
                'transaction_date' => $date,
                'weight_kg' => $weight,
                'rate_per_kg' => (float) $original->rate_per_kg,
                'total_amount' => (float) $original->total_amount,
                'paid_amount' => 0,
                'balance_due' => 0,
                'payment_method' => 'none',
                'reference_no' => 'VOID-' . $original->transaction_number,
                'stock_after_kg' => 0,
                'notes' => 'Void reversal of ' . $original->transaction_number . '. Reason: ' . trim($reason),
                'status' => 'posted',
                'reversal_of_id' => $original->id,
                'created_by' => $userId,
            ]);

            $this->applyInsertedTransactionLocked($state, $reversal);

            if ($customer) {
                $this->recordCustomerVoid($customer, $original, $reversal, $date, $userId);
            } elseif ($supplier) {
                $this->recordSupplierVoid($supplier, $original, $reversal, $date, $userId);
            } elseif ($scrapper) {
                $this->recordScrapperVoid($scrapper, $original, $reversal, $date, $userId);
            }

            $original->forceFill([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ])->save();

            return $reversal->fresh(['customer', 'supplier', 'scrapper', 'creator', 'reversalOf']);
        });
    }

    public function createExchangeForSale(Sale $sale, float $weight, float $rate, string $date, int $userId): ?ScrapTransaction
    {
        $weight = round($weight, 3);
        $rate = round($rate, 0);

        if ($weight <= 0 || (float) $sale->scrap_amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($sale, $weight, $rate, $date, $userId) {
            $state = $this->lockStockState();
            $amount = round((float) $sale->scrap_amount, 0);

            $transaction = $this->createTransactionRow([
                'transaction_type' => 'exchange_in',
                'customer_id' => $sale->customer_id,
                'sale_id' => $sale->id,
                'supplier_id' => $sale->supplier_id,
                'transaction_date' => $date,
                'weight_kg' => $weight,
                'rate_per_kg' => $rate,
                'total_amount' => $amount,
                'paid_amount' => $amount,
                'balance_due' => 0,
                'payment_method' => 'none',
                'stock_after_kg' => 0,
                'notes' => 'Old battery scrap received against ' . $sale->invoice_number,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $this->applyInsertedTransactionLocked($state, $transaction);
            $transaction->refresh();

            if ($sale->customer) {
                $this->customerLedgerService->upsertReferenceEntry(
                    $sale->customer,
                    'scrap_exchange',
                    $transaction,
                    0,
                    $amount,
                    $date,
                    $userId,
                    'Scrap adjustment against ' . $sale->invoice_number,
                );
            }

            return $transaction->fresh();
        });
    }

    /**
     * Replace the currently posted invoice scrap exchange without rewriting it.
     * The previous exchange is reversed on its original date and a new exchange
     * is posted on the corrected invoice date. A historical negative KG balance
     * aborts the entire transaction automatically.
     */
    public function replaceExchangeForSale(
        Sale $sale,
        ?Customer $customer,
        float $weight,
        float $rate,
        string $date,
        int $userId,
    ): ?ScrapTransaction {
        $weight = round($weight, 3);
        $rate = round($rate, 0);
        $amount = round((float) $sale->scrap_amount, 0);

        return DB::transaction(function () use ($sale, $customer, $weight, $rate, $amount, $date, $userId) {
            $state = $this->lockStockState();
            $postedExchanges = ScrapTransaction::query()
                ->where('sale_id', $sale->id)
                ->where('transaction_type', 'exchange_in')
                ->where('status', 'posted')
                ->lockForUpdate()
                ->get();

            if ($postedExchanges->count() > 1) {
                throw ValidationException::withMessages([
                    'scrap_weight_kg' => 'Multiple active scrap exchanges are linked to this invoice. Correction has been blocked for safety.',
                ]);
            }

            $old = $postedExchanges->first();

            if ($old) {
                if ((int) $old->supplier_id !== (int) $sale->supplier_id || (int) $old->customer_id !== (int) $customer?->id || $old->reversal()->exists()) {
                    throw ValidationException::withMessages(['scrap_weight_kg' => 'The linked scrap exchange has inconsistent party or reversal history. Reconcile it before editing.']);
                }
                if ($customer) {
                    $this->assertExchangeLedgerIntact($old, $customer);
                }

                if (
                    abs((float) $old->weight_kg - $weight) <= 0.0005
                    && abs((float) $old->rate_per_kg - $rate) <= 0.001
                    && abs((float) $old->total_amount - $amount) <= 0.001
                    && $old->transaction_date?->format('Y-m-d') === $date
                ) {
                    return $old;
                }

                $reversal = $this->createTransactionRow([
                    'transaction_type' => 'adjustment_out',
                    'customer_id' => $customer?->id,
                    'sale_id' => $sale->id,
                    'supplier_id' => $sale->supplier_id,
                    'transaction_date' => $old->transaction_date->format('Y-m-d'),
                    'weight_kg' => (float) $old->weight_kg,
                    'rate_per_kg' => (float) $old->rate_per_kg,
                    'total_amount' => (float) $old->total_amount,
                    'paid_amount' => 0,
                    'balance_due' => 0,
                    'payment_method' => 'none',
                    'reference_no' => 'CORR-REV-' . $old->transaction_number,
                    'stock_after_kg' => 0,
                    'notes' => 'Correction reversal of ' . $old->transaction_number . ' for ' . $sale->invoice_number,
                    'status' => 'posted',
                    'reversal_of_id' => $old->id,
                    'created_by' => $userId,
                ]);

                if ($customer) {
                    $this->customerLedgerService->recordScrapExchangeVoid(
                        $customer,
                        $reversal,
                        (float) $old->total_amount,
                        $old->transaction_date->format('Y-m-d'),
                        $userId,
                        'Correction reversal of scrap adjustment ' . $old->transaction_number . ' for ' . $sale->invoice_number,
                    );
                }

                $old->forceFill([
                    'status' => 'voided',
                    'voided_at' => now(),
                    'voided_by' => $userId,
                    'void_reason' => 'Invoice scrap corrected on ' . $sale->invoice_number,
                ])->save();
            }

            $new = null;
            if ($weight > 0 && $amount > 0) {
                $new = $this->createTransactionRow([
                    'transaction_type' => 'exchange_in',
                    'customer_id' => $customer?->id,
                    'sale_id' => $sale->id,
                    'supplier_id' => $sale->supplier_id,
                    'transaction_date' => $date,
                    'weight_kg' => $weight,
                    'rate_per_kg' => $rate,
                    'total_amount' => $amount,
                    'paid_amount' => $amount,
                    'balance_due' => 0,
                    'payment_method' => 'none',
                    'stock_after_kg' => 0,
                    'notes' => 'Corrected old battery scrap received against ' . $sale->invoice_number,
                    'status' => 'posted',
                    'created_by' => $userId,
                ]);

                if ($customer) {
                    $this->customerLedgerService->upsertReferenceEntry(
                        $customer,
                        'scrap_exchange',
                        $new,
                        0,
                        $amount,
                        $date,
                        $userId,
                        'Scrap adjustment against ' . $sale->invoice_number,
                    );
                }
            }

            // Recalculate only from the earliest affected date after both
            // reversal and replacement exist. This preserves the previous safety
            // check without rewriting the complete scrap history.
            $affectedFrom = $old?->transaction_date?->toImmutable() ?? CarbonImmutable::parse($date);
            $newDate = CarbonImmutable::parse($date);
            if ($newDate->lt($affectedFrom)) {
                $affectedFrom = $newDate;
            }
            $this->recalculateFromDateLocked($state, $affectedFrom->startOfDay());

            return $new?->fresh();
        });
    }

    public function reverseExchangeForSale(
        Sale $sale,
        ?Customer $customer,
        ScrapTransaction $original,
        string $reason,
        int $userId,
    ): ScrapTransaction {
        return DB::transaction(function () use ($sale, $customer, $original, $reason, $userId) {
            $state = $this->lockStockState();
            $original = ScrapTransaction::query()->lockForUpdate()->findOrFail($original->id);

            if ($original->status !== 'posted' || $original->reversal()->exists()) {
                throw ValidationException::withMessages(['sale' => 'The linked scrap exchange has already been reversed.']);
            }

            $weight = round((float) $original->weight_kg, 3);
            if ($weight > (float) $state->current_weight_kg + 0.0005) {
                throw ValidationException::withMessages([
                    'sale' => 'This invoice cannot be cancelled because its old-battery scrap has already been consumed or sold. Restore enough scrap stock before cancelling the invoice.',
                ]);
            }

            $reversal = $this->createTransactionRow([
                'transaction_type' => 'adjustment_out',
                'customer_id' => $customer?->id,
                'sale_id' => $sale->id,
                'supplier_id' => $sale->supplier_id,
                'transaction_date' => now()->toDateString(),
                'weight_kg' => $weight,
                'rate_per_kg' => (float) $original->rate_per_kg,
                'total_amount' => (float) $original->total_amount,
                'paid_amount' => 0,
                'balance_due' => 0,
                'payment_method' => 'none',
                'reference_no' => 'REV-' . $original->transaction_number,
                'stock_after_kg' => 0,
                'notes' => 'Cancellation reversal of ' . $original->transaction_number . ' for ' . $sale->invoice_number . '. Reason: ' . trim($reason),
                'status' => 'posted',
                'reversal_of_id' => $original->id,
                'created_by' => $userId,
            ]);

            $this->applyInsertedTransactionLocked($state, $reversal);
            $reversal->refresh();

            if ($customer) {
                $this->customerLedgerService->recordScrapExchangeVoid(
                    $customer,
                    $reversal,
                    (float) $original->total_amount,
                    now()->toDateString(),
                    $userId,
                    'Reversal of scrap adjustment ' . $original->transaction_number . ' after cancelling ' . $sale->invoice_number,
                );
            }

            $original->forceFill([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ])->save();

            return $reversal->fresh(['customer', 'creator']);
        });
    }

    public function recalculateBalances(): void
    {
        DB::transaction(function () {
            $state = $this->lockStockState();
            $firstDate = ScrapTransaction::query()->min('transaction_date');

            if (! $firstDate) {
                $state->forceFill(['current_weight_kg' => 0])->save();

                return;
            }

            $this->recalculateFromDateLocked($state, CarbonImmutable::parse($firstDate)->startOfDay());
        });
    }

    private function createTransactionRow(array $attributes): ScrapTransaction
    {
        $transaction = ScrapTransaction::create($attributes);
        $transaction->update([
            'transaction_number' => 'HT-SCR-' . str_pad((string) $transaction->id, 6, '0', STR_PAD_LEFT),
        ]);

        return $transaction;
    }

    private function lockStockState(): ScrapStockState
    {
        $state = ScrapStockState::query()->lockForUpdate()->find(1);

        if (! $state) {
            ScrapStockState::query()->create(['id' => 1, 'current_weight_kg' => 0]);
            $state = ScrapStockState::query()->lockForUpdate()->findOrFail(1);
        }

        return $state;
    }

    /**
     * Fast path for the overwhelmingly common case: a new scrap movement is
     * appended chronologically. Only the new row and singleton current state are
     * updated. Backdated rows fall back to suffix recalculation.
     */
    private function applyInsertedTransactionLocked(ScrapStockState $state, ScrapTransaction $transaction): void
    {
        $latestOther = ScrapTransaction::query()
            ->where('id', '!=', $transaction->id)
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->first(['id', 'transaction_date']);

        $transactionDate = $transaction->transaction_date->toImmutable();
        $isAppend = ! $latestOther || ! $transactionDate->lt($latestOther->transaction_date->toImmutable());

        if (! $isAppend) {
            $this->recalculateFromDateLocked($state, $transactionDate->startOfDay());

            return;
        }

        $balance = round((float) $state->current_weight_kg + $this->scrapDelta($transaction), 3);
        if ($balance < -0.0005) {
            throw ValidationException::withMessages([
                'weight_kg' => 'This transaction would make historical scrap stock negative.',
            ]);
        }

        $balance = max(0, $balance);
        $transaction->forceFill(['stock_after_kg' => $balance])->saveQuietly();
        $state->forceFill(['current_weight_kg' => $balance])->save();
    }

    /**
     * Rebuild only the chronological suffix affected by a backdated scrap row or
     * correction. This keeps historical-negative validation intact without
     * loading and rewriting the lifetime scrap ledger on every transaction.
     */
    private function recalculateFromDateLocked(ScrapStockState $state, CarbonImmutable $boundary): void
    {
        $date = $boundary->toDateString();
        $prior = ScrapTransaction::query()->where('transaction_date', '<', $date);

        $incoming = (float) (clone $prior)
            ->whereIn('transaction_type', ['purchase', 'exchange_in', 'adjustment_in'])
            ->sum('weight_kg');
        $outgoing = (float) (clone $prior)
            ->whereIn('transaction_type', ['sale', 'adjustment_out'])
            ->sum('weight_kg');
        $balance = round($incoming - $outgoing, 3);

        if ($balance < -0.0005) {
            throw ValidationException::withMessages([
                'weight_kg' => 'Historical scrap stock is negative before the affected transaction date.',
            ]);
        }

        ScrapTransaction::query()
            ->where('transaction_date', '>=', $date)
            ->orderBy('transaction_date')
            ->orderBy('id')
            ->lazy(500)
            ->each(function (ScrapTransaction $tx) use (&$balance) {
                $balance = round($balance + $this->scrapDelta($tx), 3);

                if ($balance < -0.0005) {
                    throw ValidationException::withMessages([
                        'weight_kg' => 'This transaction would make historical scrap stock negative.',
                    ]);
                }

                $stockAfter = max(0, $balance);
                if (abs((float) $tx->stock_after_kg - $stockAfter) > 0.0005) {
                    $tx->forceFill(['stock_after_kg' => $stockAfter])->saveQuietly();
                }
            });

        $state->forceFill(['current_weight_kg' => max(0, round($balance, 3))])->save();
    }

    private function scrapDelta(ScrapTransaction $transaction): float
    {
        $direction = in_array($transaction->transaction_type, ['purchase', 'exchange_in', 'adjustment_in'], true) ? 1 : -1;

        return $direction * (float) $transaction->weight_kg;
    }

    private function recordCustomerTransaction(Customer $customer, ScrapTransaction $tx, float $amount, float $paid, string $date, int $userId): void
    {
        if ($tx->transaction_type === 'purchase') {
            $this->customerLedgerService->upsertReferenceEntry(
                $customer,
                'scrap_purchase',
                $tx,
                0,
                $amount,
                $date,
                $userId,
                'Scrap purchased ' . $tx->transaction_number,
            );
            if ($paid > 0) {
                $this->customerLedgerService->upsertReferenceEntry(
                    $customer,
                    'scrap_purchase_payment',
                    $tx,
                    $paid,
                    0,
                    $date,
                    $userId,
                    'Payment for scrap ' . $tx->transaction_number,
                );
            }

            return;
        }

        $this->customerLedgerService->upsertReferenceEntry(
            $customer,
            'scrap_sale',
            $tx,
            $amount,
            0,
            $date,
            $userId,
            'Scrap sold ' . $tx->transaction_number,
        );
        if ($paid > 0) {
            $this->customerLedgerService->upsertReferenceEntry(
                $customer,
                'scrap_sale_receipt',
                $tx,
                0,
                $paid,
                $date,
                $userId,
                'Receipt for scrap ' . $tx->transaction_number,
            );
        }
    }

    private function recordSupplierTransaction(Supplier $supplier, ScrapTransaction $tx, float $amount, float $paid, string $date, int $userId): void
    {
        if ($tx->transaction_type === 'purchase') {
            $this->supplierLedgerService->recordScrapPurchase($supplier, $tx, $amount, $date, $userId);
            if ($paid > 0) {
                $this->supplierLedgerService->recordScrapPurchasePayment($supplier, $tx, $paid, $date, $userId);
            }

            return;
        }

        $this->supplierLedgerService->recordScrapSale($supplier, $tx, $amount, $date, $userId);
        if ($paid > 0) {
            $this->supplierLedgerService->recordScrapSaleReceipt($supplier, $tx, $paid, $date, $userId);
        }
    }

    private function recordScrapperTransaction(Scrapper $scrapper, ScrapTransaction $tx, float $amount, float $paid, string $date, int $userId): void
    {
        if ($tx->transaction_type === 'purchase') {
            $this->scrapperLedgerService->recordScrapPurchase($scrapper, $tx, $amount, $date, $userId);
            if ($paid > 0) {
                $this->scrapperLedgerService->recordScrapPurchasePayment($scrapper, $tx, $paid, $date, $userId);
            }

            return;
        }

        $this->scrapperLedgerService->recordScrapSale($scrapper, $tx, $amount, $date, $userId);
        if ($paid > 0) {
            $this->scrapperLedgerService->recordScrapSaleReceipt($scrapper, $tx, $paid, $date, $userId);
        }
    }

    private function recordCustomerVoid(Customer $customer, ScrapTransaction $original, ScrapTransaction $reversal, string $date, int $userId): void
    {
        $amount = (float) $original->total_amount;
        $paid = (float) $original->paid_amount;
        $note = 'Void of ' . $original->transaction_number;

        if ($original->transaction_type === 'purchase') {
            $this->customerLedgerService->recordScrapPurchaseVoid($customer, $reversal, $amount, $date, $userId, $note);
            if ($paid > 0) {
                $this->customerLedgerService->recordScrapPurchasePaymentVoid($customer, $reversal, $paid, $date, $userId, $note . ' payment');
            }

            return;
        }

        if ($original->transaction_type === 'sale') {
            $this->customerLedgerService->recordScrapSaleVoid($customer, $reversal, $amount, $date, $userId, $note);
            if ($paid > 0) {
                $this->customerLedgerService->recordScrapSaleReceiptVoid($customer, $reversal, $paid, $date, $userId, $note . ' receipt');
            }
        }
    }

    private function recordSupplierVoid(Supplier $supplier, ScrapTransaction $original, ScrapTransaction $reversal, string $date, int $userId): void
    {
        $amount = (float) $original->total_amount;
        $paid = (float) $original->paid_amount;
        $note = 'Void of ' . $original->transaction_number;

        if ($original->transaction_type === 'purchase') {
            $this->supplierLedgerService->recordScrapPurchaseVoid($supplier, $reversal, $amount, $date, $userId, $note);
            if ($paid > 0) {
                $this->supplierLedgerService->recordScrapPurchasePaymentVoid($supplier, $reversal, $paid, $date, $userId, $note . ' payment');
            }

            return;
        }

        if ($original->transaction_type === 'sale') {
            $this->supplierLedgerService->recordScrapSaleVoid($supplier, $reversal, $amount, $date, $userId, $note);
            if ($paid > 0) {
                $this->supplierLedgerService->recordScrapSaleReceiptVoid($supplier, $reversal, $paid, $date, $userId, $note . ' receipt');
            }
        }
    }

    private function recordScrapperVoid(Scrapper $scrapper, ScrapTransaction $original, ScrapTransaction $reversal, string $date, int $userId): void
    {
        $amount = (float) $original->total_amount;
        $paid = (float) $original->paid_amount;
        $note = 'Void of ' . $original->transaction_number;

        if ($original->transaction_type === 'purchase') {
            $this->scrapperLedgerService->recordScrapPurchaseVoid($scrapper, $reversal, $amount, $date, $userId, $note);
            if ($paid > 0) {
                $this->scrapperLedgerService->recordScrapPurchasePaymentVoid($scrapper, $reversal, $paid, $date, $userId, $note . ' payment');
            }

            return;
        }

        if ($original->transaction_type === 'sale') {
            $this->scrapperLedgerService->recordScrapSaleVoid($scrapper, $reversal, $amount, $date, $userId, $note);
            if ($paid > 0) {
                $this->scrapperLedgerService->recordScrapSaleReceiptVoid($scrapper, $reversal, $paid, $date, $userId, $note . ' receipt');
            }
        }
    }

    private function assertDirectPartyLedgerIntact(ScrapTransaction $transaction): void
    {
        $ledgerClass = $transaction->customer_id ? CustomerLedgerEntry::class : ($transaction->supplier_id ? SupplierLedgerEntry::class : ScrapperLedgerEntry::class);
        $partyColumn = $transaction->customer_id ? 'customer_id' : ($transaction->supplier_id ? 'supplier_id' : 'scrapper_id');
        $partyId = $transaction->customer_id ?: ($transaction->supplier_id ?: $transaction->scrapper_id);

        if (! $partyId) {
            throw ValidationException::withMessages(['scrap' => 'The scrap party is missing, so this transaction cannot be reversed safely.']);
        }

        $entries = $ledgerClass::query()
            ->where($partyColumn, $partyId)
            ->where('reference_type', ScrapTransaction::class)
            ->where('reference_id', $transaction->id)
            ->get();

        $baseType = $transaction->transaction_type === 'purchase' ? 'scrap_purchase' : 'scrap_sale';
        $paymentType = $transaction->transaction_type === 'purchase' ? 'scrap_purchase_payment' : 'scrap_sale_receipt';
        $base = $entries->firstWhere('entry_type', $baseType);
        $payment = $entries->firstWhere('entry_type', $paymentType);
        $amount = (float) $transaction->total_amount;
        $paid = (float) $transaction->paid_amount;

        $baseValid = $base && ($transaction->transaction_type === 'purchase'
            ? abs((float) $base->debit) <= 0.001 && abs((float) $base->credit - $amount) <= 0.001
            : abs((float) $base->debit - $amount) <= 0.001 && abs((float) $base->credit) <= 0.001);

        $paymentValid = $paid <= 0.001
            ? $payment === null
            : ($payment && ($transaction->transaction_type === 'purchase'
                ? abs((float) $payment->debit - $paid) <= 0.001 && abs((float) $payment->credit) <= 0.001
                : abs((float) $payment->debit) <= 0.001 && abs((float) $payment->credit - $paid) <= 0.001));

        $expectedCount = $paid > 0.001 ? 2 : 1;
        if (! $baseValid || ! $paymentValid || $entries->count() !== $expectedCount) {
            throw ValidationException::withMessages([
                'scrap' => 'The linked party ledger does not match this scrap transaction. Void has been blocked for safety.',
            ]);
        }
    }

    private function assertExchangeLedgerIntact(ScrapTransaction $exchange, Customer $customer): void
    {
        $entries = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('entry_type', 'scrap_exchange')
            ->where('reference_type', ScrapTransaction::class)
            ->where('reference_id', $exchange->id)
            ->get();
        $entry = $entries->first();

        if (
            $entries->count() !== 1
            || ! $entry
            || abs((float) $entry->debit) > 0.001
            || abs((float) $entry->credit - (float) $exchange->total_amount) > 0.001
        ) {
            throw ValidationException::withMessages([
                'scrap_weight_kg' => 'The linked scrap/customer ledger data does not match this invoice. Correction has been blocked for safety.',
            ]);
        }
    }
}
