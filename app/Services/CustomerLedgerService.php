<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerLedgerService
{
    public function syncOpeningBalance(Customer $customer, ?int $userId = null): void
    {
        DB::transaction(function () use ($customer, $userId) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);
            $amount = (float) $customer->opening_balance;

            if ($amount <= 0) {
                CustomerLedgerEntry::query()
                    ->where('customer_id', $customer->id)
                    ->where('entry_type', 'opening')
                    ->delete();

                $this->recalculate($customer);

                return;
            }

            $debit = $customer->opening_balance_type === 'receivable' ? $amount : 0;
            $credit = $customer->opening_balance_type === 'payable' ? $amount : 0;

            CustomerLedgerEntry::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'entry_type' => 'opening',
                ],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance_after' => $debit - $credit,
                    'entry_date' => ($customer->created_at ?? now())->copy()->startOfDay(),
                    'user_id' => $userId,
                    'note' => 'Opening balance',
                ]
            );

            $this->recalculate($customer);
        });
    }

    public function currentBalance(Customer $customer): float
    {
        return round((float) (Customer::query()
            ->withTrashed()
            ->whereKey($customer->id)
            ->value('current_balance_cached') ?? 0), 0);
    }

    public function balanceBefore(Customer $customer, string $entryDate): float
    {
        $totals = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('entry_date', '<=', CarbonImmutable::parse($entryDate)->endOfDay())
            ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
            ->first();

        return round((float) ($totals?->debits ?? 0) - (float) ($totals?->credits ?? 0), 0);
    }

    public function balanceBeforeReference(Customer $customer, string $entryDate, Model $reference): float
    {
        $referenceEntry = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('reference_type', $reference::class)
            ->where('reference_id', $reference->getKey())
            ->first();

        if (! $referenceEntry) {
            return $this->balanceBefore($customer, $entryDate);
        }

        $referenceDate = $referenceEntry->entry_date->toDateString();
        $referenceCreatedAt = $referenceEntry->created_at;
        $totals = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where(function ($query) use ($referenceDate, $referenceCreatedAt, $referenceEntry) {
                $query->whereDate('entry_date', '<', $referenceDate)
                    ->orWhere(function ($sameDay) use ($referenceDate, $referenceCreatedAt, $referenceEntry) {
                        $sameDay->whereDate('entry_date', $referenceDate)
                            ->where(function ($postingOrder) use ($referenceCreatedAt, $referenceEntry) {
                                $postingOrder->where('created_at', '<', $referenceCreatedAt)
                                    ->orWhere(function ($sameMoment) use ($referenceCreatedAt, $referenceEntry) {
                                        $sameMoment->where('created_at', '=', $referenceCreatedAt)
                                            ->where('id', '<', $referenceEntry->id);
                                    });
                            });
                    });
            })
            ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
            ->first();

        return round((float) ($totals?->debits ?? 0) - (float) ($totals?->credits ?? 0), 0);
    }

    public function recordSale(Customer $customer, Model $sale, float $amount, string $entryDate, ?int $userId = null): CustomerLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $customer, 'sale', $sale, $amount, 0, $entryDate, $userId,
            'Sales invoice '.$sale->getAttribute('invoice_number')
        );
    }

    public function recordSaleCancellation(
        Customer $customer,
        Model $sale,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'sale_cancellation', $sale, 0, $amount, $entryDate, $userId,
            $note ?? 'Cancellation of sales invoice '.$sale->getAttribute('invoice_number')
        );
    }

    public function recordScrapExchangeVoid(
        Customer $customer,
        Model $scrapReversal,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'scrap_exchange_void', $scrapReversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap exchange reversed'
        );
    }

    public function recordScrapPurchaseVoid(
        Customer $customer, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'scrap_purchase_void', $reversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap purchase reversed'
        );
    }

    public function recordScrapPurchasePaymentVoid(
        Customer $customer, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'scrap_purchase_payment_void', $reversal, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap purchase payment reversed'
        );
    }

    public function recordScrapSaleVoid(
        Customer $customer, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'scrap_sale_void', $reversal, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap sale reversed'
        );
    }

    public function recordScrapSaleReceiptVoid(
        Customer $customer, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'scrap_sale_receipt_void', $reversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap sale receipt reversed'
        );
    }

    public function recordSaleReturn(Customer $customer, Model $saleReturn, float $amount, string $entryDate, ?int $userId = null): CustomerLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $customer, 'sale_return', $saleReturn, 0, $amount, $entryDate, $userId,
            'Sales return '.$saleReturn->getAttribute('return_number')
        );
    }

    public function recordSaleReturnVoid(
        Customer $customer,
        Model $saleReturn,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'sale_return_void', $saleReturn, $amount, 0, $entryDate, $userId,
            $note ?? 'Sales return reversed '.$saleReturn->getAttribute('return_number')
        );
    }

    public function recordCustomerReceipt(Customer $customer, Model $payment, float $amount, string $entryDate, ?int $userId = null): CustomerLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $customer, 'customer_receipt', $payment, 0, $amount, $entryDate, $userId,
            'Customer receipt '.$payment->getAttribute('payment_number')
        );
    }

    public function recordCustomerCreditSettlement(Customer $customer, Model $payment, float $amount, string $entryDate, ?int $userId = null): CustomerLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $customer, 'customer_credit_settlement', $payment, $amount, 0, $entryDate, $userId,
            'Customer credit settlement '.$payment->getAttribute('payment_number')
        );
    }

    public function recordCustomerCreditSettlementVoid(
        Customer $customer,
        Model $payment,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'customer_credit_settlement_void', $payment, 0, $amount, $entryDate, $userId,
            $note ?? 'Customer credit settlement reversed'
        );
    }

    public function recordClaimCharge(Customer $customer, Model $claim, float $amount, string $entryDate, ?int $userId = null): CustomerLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $customer, 'claim_charge', $claim, $amount, 0, $entryDate, $userId,
            'Claim charges for '.$claim->getAttribute('claim_number')
        );
    }

    public function recordClaimChargeVoid(
        Customer $customer,
        Model $claim,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'claim_charge_void', $claim, 0, $amount, $entryDate, $userId,
            $note ?? 'Claim charges reversed for '.$claim->getAttribute('claim_number')
        );
    }

    public function recordClaimCredit(Customer $customer, Model $claim, float $amount, string $entryDate, ?int $userId = null): CustomerLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $customer, 'claim_credit', $claim, 0, $amount, $entryDate, $userId,
            'Claim credit/refund for '.$claim->getAttribute('claim_number')
        );
    }

    public function recordClaimCreditVoid(
        Customer $customer,
        Model $claim,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'claim_credit_void', $claim, $amount, 0, $entryDate, $userId,
            $note ?? 'Claim credit reversed for '.$claim->getAttribute('claim_number')
        );
    }

    public function recordCustomerReceiptVoid(
        Customer $customer,
        Model $payment,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'customer_receipt_void', $payment, $amount, 0, $entryDate, $userId,
            $note ?? 'Customer receipt reversed'
        );
    }

    public function recordAccountAdjustment(
        Customer $customer,
        Model $adjustment,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'account_adjustment', $adjustment, $debit, $credit, $entryDate, $userId,
            $note ?? 'Customer account adjustment'
        );
    }

    public function recordAccountAdjustmentVoid(
        Customer $customer,
        Model $adjustment,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return $this->upsertReferenceEntry(
            $customer, 'account_adjustment_void', $adjustment, $debit, $credit, $entryDate, $userId,
            $note ?? 'Customer account adjustment reversed'
        );
    }

    public function upsertReferenceEntry(
        Customer $customer,
        string $entryType,
        Model $reference,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): CustomerLedgerEntry {
        return DB::transaction(function () use ($customer, $entryType, $reference, $debit, $credit, $entryDate, $userId, $note) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            $openingDate = CustomerLedgerEntry::query()
                ->where('customer_id', $customer->id)
                ->where('entry_type', 'opening')
                ->value('entry_date');

            if ($openingDate && CarbonImmutable::parse($entryDate)->startOfDay()->lt(CarbonImmutable::parse($openingDate)->startOfDay())) {
                throw ValidationException::withMessages([
                    'entry_date' => 'Transaction date cannot be before this customer account opening date.',
                ]);
            }

            $existing = CustomerLedgerEntry::query()
                ->where('customer_id', $customer->id)
                ->where('entry_type', $entryType)
                ->where('reference_type', $reference::class)
                ->where('reference_id', $reference->getKey())
                ->lockForUpdate()
                ->first();

            $newDate = CarbonImmutable::parse($entryDate);

            // Fast path for a brand-new chronological entry: the party row lock
            // serializes postings, so the cached current balance can be advanced
            // with one insert + one master-row update. Existing/backdated references
            // still use suffix recalculation because they can affect later balances.
            if (! $existing) {
                $latest = CustomerLedgerEntry::query()
                    ->where('customer_id', $customer->id)
                    ->orderByDesc('entry_date')
                    ->orderByDesc('id')
                    ->first(['id', 'entry_date']);

                if (! $latest || ! $newDate->lt($latest->entry_date->toImmutable())) {
                    $newBalance = round((float) $customer->current_balance_cached + $debit - $credit, 2);

                    $entry = CustomerLedgerEntry::create([
                        'customer_id' => $customer->id,
                        'entry_type' => $entryType,
                        'reference_type' => $reference::class,
                        'reference_id' => $reference->getKey(),
                        'debit' => $debit,
                        'credit' => $credit,
                        'balance_after' => $newBalance,
                        'entry_date' => $entryDate,
                        'user_id' => $userId,
                        'note' => $note,
                    ]);

                    $customer->forceFill(['current_balance_cached' => $newBalance])->saveQuietly();

                    return $entry->fresh();
                }
            }

            $oldDate = $existing?->entry_date;

            $entry = CustomerLedgerEntry::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'entry_type' => $entryType,
                    'reference_type' => $reference::class,
                    'reference_id' => $reference->getKey(),
                ],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'entry_date' => $entryDate,
                    'user_id' => $userId,
                    'note' => $note,
                ]
            );

            $newBoundary = $newDate->startOfDay();
            $oldBoundary = $oldDate ? CarbonImmutable::parse($oldDate)->startOfDay() : null;
            $fromDate = $oldBoundary && $oldBoundary->lt($newBoundary) ? $oldBoundary : $newBoundary;

            $this->recalculateFromDate($customer, $fromDate);

            return $entry->fresh();
        });
    }

    public function recalculate(Customer $customer): void
    {
        $firstDate = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->min('entry_date');

        if (! $firstDate) {
            Customer::query()->withTrashed()->whereKey($customer->id)->update(['current_balance_cached' => 0]);

            return;
        }

        $this->recalculateFromDate($customer, CarbonImmutable::parse($firstDate)->startOfDay());
    }

    /**
     * Recalculate only the affected chronological suffix of a customer ledger.
     * Normal current-day entries therefore touch only current-day rows instead
     * of rewriting the customer's entire historical ledger.
     */
    public function recalculateFromDate(Customer $customer, CarbonImmutable|string $fromDate): void
    {
        $boundary = $fromDate instanceof CarbonImmutable
            ? $fromDate->startOfDay()
            : CarbonImmutable::parse($fromDate)->startOfDay();

        $prior = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('entry_date', '<', $boundary)
            ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
            ->first();

        $balance = round((float) ($prior?->debits ?? 0) - (float) ($prior?->credits ?? 0), 2);

        CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('entry_date', '>=', $boundary)
            ->orderByRaw('DATE(entry_date)')
            ->orderBy('created_at')
            ->orderBy('id')
            ->lazy(500)
            ->each(function (CustomerLedgerEntry $entry) use (&$balance) {
                $balance = round($balance + (float) $entry->debit - (float) $entry->credit, 2);

                if (abs((float) $entry->balance_after - $balance) > 0.004) {
                    $entry->forceFill(['balance_after' => $balance])->saveQuietly();
                }
            });

        Customer::query()
            ->withTrashed()
            ->whereKey($customer->id)
            ->update(['current_balance_cached' => $balance]);
    }
}
