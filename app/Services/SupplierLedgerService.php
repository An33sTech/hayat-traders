<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierLedgerService
{
    public function syncOpeningBalance(Supplier $supplier, ?int $userId = null): void
    {
        DB::transaction(function () use ($supplier, $userId) {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);
            $amount = (float) $supplier->opening_balance;

            if ($amount <= 0) {
                SupplierLedgerEntry::query()
                    ->where('supplier_id', $supplier->id)
                    ->where('entry_type', 'opening')
                    ->delete();

                $this->recalculate($supplier);

                return;
            }

            $credit = $supplier->opening_balance_type === 'payable' ? $amount : 0;
            $debit = $supplier->opening_balance_type === 'receivable' ? $amount : 0;

            SupplierLedgerEntry::updateOrCreate(
                ['supplier_id' => $supplier->id, 'entry_type' => 'opening'],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance_after' => $credit - $debit,
                    'entry_date' => ($supplier->created_at ?? now())->copy()->startOfDay(),
                    'user_id' => $userId,
                    'note' => 'Opening balance',
                ]
            );

            $this->recalculate($supplier);
        });
    }

    public function currentBalance(Supplier $supplier): float
    {
        return round((float) (Supplier::query()
            ->withTrashed()
            ->whereKey($supplier->id)
            ->value('current_balance_cached') ?? 0), 0);
    }

    public function balanceBefore(Supplier $supplier, string $entryDate): float
    {
        $last = SupplierLedgerEntry::query()
            ->where('supplier_id', $supplier->id)
            ->where('entry_date', '<=', CarbonImmutable::parse($entryDate)->endOfDay())
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->first(['balance_after']);

        return round((float) ($last?->balance_after ?? 0), 0);
    }

    public function recordBatterySale(Supplier $supplier, Sale $sale, int $userId): SupplierLedgerEntry
    {
        $net = round((float) $sale->total_amount - (float) $sale->scrap_amount, 2);
        $note = $sale->invoice_number;
        if ($sale->scrap_amount > 0) {
            $note .= ' | Invoice Rs. '.number_format($sale->total_amount, 2).' less scrap '.$sale->scrap_weight_kg.' kg (Rs. '.number_format($sale->scrap_amount, 2).')';
        }

        return $this->upsertReferenceEntry($supplier, 'battery_sale', $sale, $net, 0, $sale->invoice_date->toDateString(), $userId, $note);
    }

    public function reverseSaleEntry(Supplier $supplier, Model $document, string $type, float $debit, float $credit, int $userId, string $note): void
    {
        $entries = $supplier->ledgerEntries()->where('reference_type', $document::class)
            ->where('reference_id', $document->id)->where('entry_type', $type)->lockForUpdate()->get();
        if ($entries->count() !== 1 || (float) $entries->first()->debit !== $debit || (float) $entries->first()->credit !== $credit) {
            throw ValidationException::withMessages(['sale' => 'The supplier ledger does not match the transaction being reversed.']);
        }
        $this->upsertReferenceEntry($supplier, $type.'_void', $document, $credit, $debit, now()->toDateString(), $userId, $note);
    }

    public function recordPurchase(Supplier $supplier, Model $purchase, float $amount, string $entryDate, ?int $userId = null): SupplierLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $supplier, 'purchase', $purchase, 0, $amount, $entryDate, $userId,
            'Purchase '.$purchase->getAttribute('purchase_number')
        );
    }

    public function recordGeneralPurchase(Supplier $supplier, Model $purchase, float $amount, string $entryDate, ?int $userId = null): SupplierLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $supplier, 'general_purchase', $purchase, 0, $amount, $entryDate, $userId,
            'General purchase '.$purchase->getAttribute('purchase_number')
        );
    }

    public function recordGeneralPurchaseVoid(Supplier $supplier, Model $reversal, float $amount, string $entryDate, ?int $userId = null): SupplierLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $supplier, 'general_purchase_void', $reversal, $amount, 0, $entryDate, $userId,
            'General purchase reversed'
        );
    }

    public function recordPurchaseCancellation(
        Supplier $supplier,
        Model $purchase,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'purchase_cancellation', $purchase, $amount, 0, $entryDate, $userId,
            $note ?? 'Cancellation of purchase '.$purchase->getAttribute('purchase_number')
        );
    }

    public function recordPurchaseReturn(Supplier $supplier, Model $purchaseReturn, float $amount, string $entryDate, ?int $userId = null): SupplierLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $supplier, 'purchase_return', $purchaseReturn, $amount, 0, $entryDate, $userId,
            'Purchase return '.$purchaseReturn->getAttribute('return_number')
        );
    }

    public function recordPurchaseReturnVoid(
        Supplier $supplier,
        Model $purchaseReturn,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'purchase_return_void', $purchaseReturn, 0, $amount, $entryDate, $userId,
            $note ?? 'Purchase return reversed '.$purchaseReturn->getAttribute('return_number')
        );
    }

    public function recordSupplierPayment(Supplier $supplier, Model $payment, float $amount, string $entryDate, ?int $userId = null): SupplierLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $supplier, 'supplier_payment', $payment, $amount, 0, $entryDate, $userId,
            'Supplier payment '.$payment->getAttribute('payment_number')
        );
    }

    public function recordSupplierReceivableSettlement(Supplier $supplier, Model $payment, float $amount, string $entryDate, ?int $userId = null): SupplierLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $supplier, 'supplier_receivable_settlement', $payment, 0, $amount, $entryDate, $userId,
            $payment->sale_id ? $payment->payment_number.' for '.$payment->sale->invoice_number : 'Supplier receivable settlement '.$payment->getAttribute('payment_number')
        );
    }

    public function recordSupplierPaymentVoid(
        Supplier $supplier,
        Model $payment,
        float $amount,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'supplier_payment_void', $payment, 0, $amount, $entryDate, $userId,
            $note ?? 'Supplier payment reversed'
        );
    }

    public function recordScrapPurchase(
        Supplier $supplier, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_purchase', $transaction, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap purchased '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapPurchasePayment(
        Supplier $supplier, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_purchase_payment', $transaction, $amount, 0, $entryDate, $userId,
            $note ?? 'Payment for scrap '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapSale(
        Supplier $supplier, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_sale', $transaction, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap sold '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapSaleReceipt(
        Supplier $supplier, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_sale_receipt', $transaction, 0, $amount, $entryDate, $userId,
            $note ?? 'Receipt for scrap '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapPurchaseVoid(
        Supplier $supplier, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_purchase_void', $reversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap purchase reversed'
        );
    }

    public function recordScrapPurchasePaymentVoid(
        Supplier $supplier, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_purchase_payment_void', $reversal, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap purchase payment reversed'
        );
    }

    public function recordScrapSaleVoid(
        Supplier $supplier, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_sale_void', $reversal, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap sale reversed'
        );
    }

    public function recordScrapSaleReceiptVoid(
        Supplier $supplier, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'scrap_sale_receipt_void', $reversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap sale receipt reversed'
        );
    }

    public function recordAccountAdjustment(
        Supplier $supplier,
        Model $adjustment,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'account_adjustment', $adjustment, $debit, $credit, $entryDate, $userId,
            $note ?? 'Supplier account adjustment'
        );
    }

    public function recordAccountAdjustmentVoid(
        Supplier $supplier,
        Model $adjustment,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): SupplierLedgerEntry {
        return $this->upsertReferenceEntry(
            $supplier, 'account_adjustment_void', $adjustment, $debit, $credit, $entryDate, $userId,
            $note ?? 'Supplier account adjustment reversed'
        );
    }

    public function upsertReferenceEntry(
        Supplier $supplier,
        string $entryType,
        Model $reference,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): SupplierLedgerEntry {
        return DB::transaction(function () use ($supplier, $entryType, $reference, $debit, $credit, $entryDate, $userId, $note) {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);

            $openingDate = SupplierLedgerEntry::query()
                ->where('supplier_id', $supplier->id)
                ->where('entry_type', 'opening')
                ->value('entry_date');

            if ($openingDate && CarbonImmutable::parse($entryDate)->startOfDay()->lt(CarbonImmutable::parse($openingDate)->startOfDay())) {
                throw ValidationException::withMessages([
                    'entry_date' => 'Transaction date cannot be before this supplier account opening date.',
                ]);
            }

            $existing = SupplierLedgerEntry::query()
                ->where('supplier_id', $supplier->id)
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
                $latest = SupplierLedgerEntry::query()
                    ->where('supplier_id', $supplier->id)
                    ->orderByDesc('entry_date')
                    ->orderByDesc('id')
                    ->first(['id', 'entry_date']);

                if (! $latest || ! $newDate->lt($latest->entry_date->toImmutable())) {
                    $newBalance = round((float) $supplier->current_balance_cached + $credit - $debit, 2);

                    $entry = SupplierLedgerEntry::create([
                        'supplier_id' => $supplier->id,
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

                    $supplier->forceFill(['current_balance_cached' => $newBalance])->saveQuietly();

                    return $entry->fresh();
                }
            }

            $oldDate = $existing?->entry_date;

            $entry = SupplierLedgerEntry::updateOrCreate(
                [
                    'supplier_id' => $supplier->id,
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

            $this->recalculateFromDate($supplier, $fromDate);

            return $entry->fresh();
        });
    }

    public function recalculate(Supplier $supplier): void
    {
        $firstDate = SupplierLedgerEntry::query()
            ->where('supplier_id', $supplier->id)
            ->min('entry_date');

        if (! $firstDate) {
            Supplier::query()->withTrashed()->whereKey($supplier->id)->update(['current_balance_cached' => 0]);

            return;
        }

        $this->recalculateFromDate($supplier, CarbonImmutable::parse($firstDate)->startOfDay());
    }

    /**
     * Recalculate only the affected chronological suffix of a supplier ledger.
     * Supplier balances use credit minus debit, matching the existing payable
     * sign convention throughout the application.
     */
    public function recalculateFromDate(Supplier $supplier, CarbonImmutable|string $fromDate): void
    {
        $boundary = $fromDate instanceof CarbonImmutable
            ? $fromDate->startOfDay()
            : CarbonImmutable::parse($fromDate)->startOfDay();

        $prior = SupplierLedgerEntry::query()
            ->where('supplier_id', $supplier->id)
            ->where('entry_date', '<', $boundary)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->first(['balance_after']);

        $balance = round((float) ($prior?->balance_after ?? 0), 2);

        SupplierLedgerEntry::query()
            ->where('supplier_id', $supplier->id)
            ->where('entry_date', '>=', $boundary)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->lazy(500)
            ->each(function (SupplierLedgerEntry $entry) use (&$balance) {
                $balance = round($balance + (float) $entry->credit - (float) $entry->debit, 2);

                if (abs((float) $entry->balance_after - $balance) > 0.004) {
                    $entry->forceFill(['balance_after' => $balance])->saveQuietly();
                }
            });

        Supplier::query()
            ->withTrashed()
            ->whereKey($supplier->id)
            ->update(['current_balance_cached' => $balance]);
    }
}
