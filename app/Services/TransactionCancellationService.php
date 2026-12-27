<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyLedgerEntry;
use App\Models\CompanyPolicy;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\ScrapTransaction;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransactionCancellationService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly CompanyLedgerService $companyLedgerService,
        private readonly SupplierLedgerService $supplierLedgerService,
        private readonly PurchaseService $purchaseService,
        private readonly PaymentVoidService $paymentVoidService,
        private readonly ScrapService $scrapService,
        private readonly SaleReturnService $saleReturnService,
        private readonly PurchaseReturnService $purchaseReturnService,
        private readonly CompanyIncentiveService $companyIncentiveService,
    ) {}

    public function cancelSale(Sale $sale, string $reason, int $userId): Sale
    {
        return DB::transaction(function () use ($sale, $reason, $userId) {
            $reason = trim($reason);

            // Global order for sale-side mutations: customer -> sale -> payments/products/scrap.
            $supplier = $sale->supplier_id ? Supplier::withTrashed()->lockForUpdate()->findOrFail($sale->supplier_id) : null;
            $receiptType = $supplier ? 'supplier_receivable_settlement' : 'customer_receipt';
            $customer = $sale->customer_id
                ? Customer::withTrashed()->lockForUpdate()->findOrFail($sale->customer_id)
                : null;
            $sale = Sale::query()->with('items')->lockForUpdate()->findOrFail($sale->id);

            if ((int) $sale->customer_id !== (int) $customer?->id || (int) $sale->supplier_id !== (int) $supplier?->id) {
                throw ValidationException::withMessages([
                    'sale' => 'This invoice changed while it was being cancelled. Reload and try again.',
                ]);
            }

            if ($sale->status !== 'active') {
                throw ValidationException::withMessages([
                    'sale' => 'This sales invoice has already been cancelled.',
                ]);
            }

            if ($sale->items()->whereHas('claims', fn ($q) => $q->where('status', '!=', 'cancelled'))->exists()) {
                throw ValidationException::withMessages(['sale' => 'This invoice has a warranty handover. Reverse the handover before cancelling the sale.']);
            }

            if (Payment::query()
                ->where('sale_id', $sale->id)
                ->where('status', 'posted')
                ->where('payment_type', '!=', $receiptType)
                ->exists()) {
                throw ValidationException::withMessages([
                    'sale' => 'This invoice has an unsupported linked financial transaction. Resolve it before cancelling the invoice.',
                ]);
            }

            $this->assertSaleLedgerIsIntact($sale);
            $this->assertSaleStockIsIntact($sale);
            $scrapExchange = $this->assertSaleScrapIsIntact($sale, $customer);

            // Restore the original sale stock before reversing linked returns. This makes
            // parent cancellation safe even when previously returned units were sold again:
            // the final net movement is still the unsold portion of the cancelled invoice.
            // If any later reversal fails, the surrounding transaction rolls everything back.
            foreach ($sale->items->sortBy('product_id') as $item) {
                $product = Product::query()->findOrFail($item->product_id);
                $this->stockService->move(
                    $product,
                    'in',
                    (int) $item->quantity,
                    'sale_cancel_in',
                    now()->toDateString(),
                    $sale,
                    (float) $product->purchase_price,
                    'Stock restored after cancelling '.$sale->invoice_number,
                    $userId,
                );
            }

            $postedReturns = $sale->returns()->orderBy('id')->get();
            foreach ($postedReturns as $saleReturn) {
                $this->saleReturnService->void(
                    $saleReturn,
                    'Auto-voided because '.$sale->invoice_number.' was cancelled. Reason: '.$reason,
                    $userId,
                );
            }

            $postedReceipts = Payment::query()
                ->where('sale_id', $sale->id)
                ->where('payment_type', $receiptType)
                ->where('status', 'posted')
                ->orderBy('id')
                ->get();

            if ($supplier) {
                if ($postedReceipts->contains(fn ($receipt) => (int) $receipt->supplier_id !== (int) $supplier->id)
                    || round($postedReceipts->sum('amount'), 2) !== (float) $sale->paid_amount) {
                    throw ValidationException::withMessages(['sale' => 'Supplier receipts do not match the invoice.']);
                }
                $net = round((float) $sale->total_amount - (float) $sale->scrap_amount, 2);
                $this->supplierLedgerService->reverseSaleEntry($supplier, $sale, 'battery_sale', $net, 0, $userId, $sale->invoice_number);
            }
            foreach ($postedReceipts as $payment) {
                if ($supplier) {
                    $this->supplierLedgerService->reverseSaleEntry($supplier, $payment, 'supplier_receivable_settlement', 0, (float) $payment->amount, $userId, $payment->payment_number);
                    $payment->update(['status' => 'voided', 'voided_at' => now(), 'voided_by' => $userId, 'void_reason' => $reason]);
                    continue;
                }
                $this->paymentVoidService->voidCustomerReceipt(
                    $payment,
                    'Auto-voided because '.$sale->invoice_number.' was cancelled. Reason: '.$reason,
                    $userId,
                );
            }

            if ($scrapExchange) {
                $this->scrapService->reverseExchangeForSale(
                    $sale,
                    $customer,
                    $scrapExchange,
                    $reason,
                    $userId,
                );
            }

            if ($customer) {
                $this->customerLedgerService->recordSaleCancellation(
                    $customer,
                    $sale,
                    (float) $sale->total_amount,
                    now()->toDateString(),
                    $userId,
                    'Reversal of '.$sale->invoice_number.' after cancellation',
                );
            }

            $sale->update([
                'status' => 'cancelled',
                'paid_amount' => $supplier ? 0 : $sale->paid_amount,
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => $reason,
                'balance_due' => 0,
                'updated_by' => $userId,
            ]);

            return $sale->fresh([
                'customer',
                'items.product.company',
                'payments.creator',
                'allReturns.items.product',
                'scrapTransactions',
                'creator',
                'updater',
                'canceller',
            ]);
        });
    }

    public function cancelPurchase(Purchase $purchase, string $reason, int $userId): Purchase
    {
        return DB::transaction(function () use ($purchase, $reason, $userId) {
            $reason = trim($reason);

            $supplier = $purchase->supplier_id ? Supplier::withTrashed()->lockForUpdate()->findOrFail($purchase->supplier_id) : null;
            $company = $supplier ? null : Company::withTrashed()->lockForUpdate()->findOrFail($purchase->company_id);
            $purchase = Purchase::query()->with('items')->lockForUpdate()->findOrFail($purchase->id);

            if ((int) $purchase->company_id !== (int) $company?->id || (int) $purchase->supplier_id !== (int) $supplier?->id) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase changed while it was being cancelled. Reload and try again.',
                ]);
            }

            if ($purchase->status !== 'active') {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has already been cancelled.',
                ]);
            }

            if ($purchase->postedInvoice()->exists()) {
                throw ValidationException::withMessages(['purchase' => 'Reverse the linked company invoice before cancelling this receipt.']);
            }

            if (Payment::query()
                ->where('purchase_id', $purchase->id)
                ->where('status', 'posted')
                ->where('payment_type', '!=', $supplier ? 'supplier_payment' : 'company_payment')
                ->exists()) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has an unsupported linked financial transaction. Resolve it before cancelling the purchase.',
                ]);
            }

            if (! $purchase->isCompanyReceipt()) {
                $this->assertPurchaseLedgerIsIntact($purchase);
            }
            $this->assertPurchaseStockIsIntact($purchase);
            if ($purchase->source === 'legacy_company') {
                $this->assertNoPostedIncentiveDependency($purchase);
            }

            $postedReturns = $purchase->returns()->orderBy('id')->get();
            foreach ($postedReturns as $purchaseReturn) {
                $this->purchaseReturnService->void(
                    $purchaseReturn,
                    'Auto-voided because '.$purchase->purchase_number.' was cancelled. Reason: '.$reason,
                    $userId,
                );
            }

            // Check physical availability after return reversals and before changing payments.
            // StockService repeats this check under row locks when reversals are posted.
            foreach ($purchase->items->sortBy('product_id') as $item) {
                $currentStock = (int) Product::query()->whereKey($item->product_id)->value('current_stock');
                if ($currentStock < (int) $item->quantity) {
                    throw ValidationException::withMessages([
                        'purchase' => "Cannot cancel {$purchase->purchase_number}: {$item->product_model_snapshot} has only {$currentStock} units in stock but {$item->quantity} units must be removed. Reverse later stock usage or restore stock first.",
                    ]);
                }
            }

            foreach ($purchase->items->sortBy('product_id') as $item) {
                $product = Product::query()->findOrFail($item->product_id);
                $this->stockService->move(
                    $product,
                    'out',
                    (int) $item->quantity,
                    'purchase_cancel_out',
                    now()->toDateString(),
                    $purchase,
                    $purchase->isCompanyReceipt() ? null : (float) $item->unit_price,
                    'Stock reversed after cancelling '.$purchase->purchase_number,
                    $userId,
                );
            }

            if ($supplier) {
                $this->supplierLedgerService->recordPurchaseCancellation($supplier, $purchase, (float) $purchase->total_amount, now()->toDateString(), $userId);
            } elseif (! $purchase->isCompanyReceipt()) {
                $this->companyLedgerService->upsertReferenceEntry($company, 'battery_purchase_cancellation', $purchase,
                    (float) $purchase->total_amount, 0, now()->toDateString(), $userId, 'Reversal of '.$purchase->purchase_number.' after cancellation');
            }

            $postedPayments = Payment::query()
                ->where('purchase_id', $purchase->id)
                ->where('status', 'posted')
                ->orderBy('id')
                ->get();

            foreach ($postedPayments as $payment) {
                $voidReason = 'Auto-voided because '.$purchase->purchase_number.' was cancelled. Reason: '.$reason;
                if ($supplier) {
                    $this->paymentVoidService->voidSupplierPayment($payment, $voidReason, $userId);
                } else {
                    $this->paymentVoidService->voidCompanyPayment($payment, $voidReason, $userId);
                }
            }

            $purchase->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancel_reason' => $reason,
                'balance_due' => 0,
                'updated_by' => $userId,
            ]);

            if (! $purchase->isCompanyReceipt()) {
                $this->purchaseService->refreshFinancials($purchase);
            }
            if ($purchase->source === 'legacy_company') {
                $this->refreshAffectedIncentivePolicies($purchase);
            }

            return $purchase->fresh([
                'company',
                'items.product.company',
                'payments.creator',
                'allReturns.items.product',
                'creator',
                'updater',
                'canceller',
            ]);
        });
    }

    private function assertSaleLedgerIsIntact(Sale $sale): void
    {
        if (! $sale->customer_id) {
            return;
        }

        $entries = CustomerLedgerEntry::query()
            ->where('customer_id', $sale->customer_id)
            ->where('entry_type', 'sale')
            ->where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = CustomerLedgerEntry::query()
            ->where('customer_id', $sale->customer_id)
            ->where('entry_type', 'sale_cancellation')
            ->where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)
            ->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->credit) > 0.001
            || abs((float) $entry->debit - (float) $sale->total_amount) > 0.001) {
            throw ValidationException::withMessages([
                'sale' => 'This invoice cannot be cancelled safely because its original customer ledger entry is missing, duplicated, or does not match the invoice total.',
            ]);
        }
    }

    private function assertPurchaseLedgerIsIntact(Purchase $purchase): void
    {
        $ledger = $purchase->supplier_id
            ? SupplierLedgerEntry::query()->where('supplier_id', $purchase->supplier_id)
            : CompanyLedgerEntry::query()->where('company_id', $purchase->company_id);
        $ledger->where('reference_type', Purchase::class)->where('reference_id', $purchase->id);
        $entryType = $purchase->supplier_id ? 'purchase' : 'battery_purchase';
        $entries = (clone $ledger)->where('entry_type', $entryType)->get();
        $entry = $entries->first();
        $reversalExists = $ledger->where('entry_type', $entryType.'_cancellation')->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->debit) > 0.001
            || abs((float) $entry->credit - (float) $purchase->total_amount) > 0.001) {
            throw ValidationException::withMessages([
                'purchase' => 'This purchase cannot be cancelled safely because its original ledger entry is missing, duplicated, or does not match the purchase total.',
            ]);
        }
    }

    private function assertSaleStockIsIntact(Sale $sale): void
    {
        if (StockMovement::query()
            ->where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)
            ->where('movement_type', 'sale_cancel_in')
            ->exists()) {
            throw ValidationException::withMessages([
                'sale' => 'This invoice already has a stock cancellation movement and cannot be cancelled again.',
            ]);
        }

        $movements = StockMovement::query()
            ->where('reference_type', Sale::class)
            ->where('reference_id', $sale->id)
            ->whereIn('movement_type', ['sale_out', 'sale_edit_out', 'sale_edit_in'])
            ->get()
            ->groupBy('product_id');

        $expected = $sale->items->keyBy('product_id');
        $productIds = $movements->keys()->merge($expected->keys())->unique();

        foreach ($productIds as $productId) {
            $rows = $movements->get($productId, collect());
            $netOut = (int) $rows->sum('quantity_out') - (int) $rows->sum('quantity_in');
            $expectedQty = (int) ($expected->get($productId)?->quantity ?? 0);

            if ($netOut !== $expectedQty) {
                throw ValidationException::withMessages([
                    'sale' => 'This invoice cannot be cancelled safely because its stock movement history does not match its current invoice quantities.',
                ]);
            }
        }
    }

    private function assertPurchaseStockIsIntact(Purchase $purchase): void
    {
        if (StockMovement::query()
            ->where('reference_type', Purchase::class)
            ->where('reference_id', $purchase->id)
            ->where('movement_type', 'purchase_cancel_out')
            ->exists()) {
            throw ValidationException::withMessages([
                'purchase' => 'This purchase already has a stock cancellation movement and cannot be cancelled again.',
            ]);
        }

        $movements = StockMovement::query()
            ->where('reference_type', Purchase::class)
            ->where('reference_id', $purchase->id)
            ->whereIn('movement_type', ['purchase_in', 'purchase_edit_in', 'purchase_edit_out'])
            ->get()
            ->groupBy('product_id');

        $expected = $purchase->items->keyBy('product_id');
        $productIds = $movements->keys()->merge($expected->keys())->unique();

        foreach ($productIds as $productId) {
            $rows = $movements->get($productId, collect());
            $netIn = (int) $rows->sum('quantity_in') - (int) $rows->sum('quantity_out');
            $expectedQty = (int) ($expected->get($productId)?->quantity ?? 0);

            if ($netIn !== $expectedQty) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase cannot be cancelled safely because its stock movement history does not match its current purchase quantities.',
                ]);
            }
        }
    }

    private function assertSaleScrapIsIntact(Sale $sale, ?Customer $customer): ?ScrapTransaction
    {
        $exchangeRows = ScrapTransaction::query()
            ->where('sale_id', $sale->id)
            ->where('transaction_type', 'exchange_in')
            ->where('status', 'posted')
            ->get();

        if ((float) $sale->scrap_amount <= 0.001) {
            if ($exchangeRows->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'sale' => 'This invoice has unexpected linked scrap history and cannot be cancelled automatically.',
                ]);
            }

            return null;
        }

        if ($exchangeRows->count() !== 1) {
            throw ValidationException::withMessages([
                'sale' => 'The linked old-battery scrap transaction is missing or duplicated. Cancellation has been blocked for safety.',
            ]);
        }

        $exchange = $exchangeRows->first();

        $alreadyReversed = ScrapTransaction::query()
            ->where('reversal_of_id', $exchange->id)
            ->exists();

        if (! $customer) {
            if ($alreadyReversed
                || $exchange->customer_id !== null
                || (int) $exchange->supplier_id !== (int) $sale->supplier_id
                || abs((float) $exchange->total_amount - (float) $sale->scrap_amount) > 0.001
                || abs((float) $exchange->weight_kg - (float) $sale->scrap_weight_kg) > 0.0005) {
                throw ValidationException::withMessages([
                    'sale' => 'The linked old-battery scrap does not match this invoice. Cancellation has been blocked for safety.',
                ]);
            }

            return $exchange;
        }

        $ledgerEntries = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('entry_type', 'scrap_exchange')
            ->where('reference_type', ScrapTransaction::class)
            ->where('reference_id', $exchange->id)
            ->get();
        $ledger = $ledgerEntries->first();

        if ($alreadyReversed
            || (int) $exchange->customer_id !== (int) $customer->id
            || $ledgerEntries->count() !== 1
            || ! $ledger
            || abs((float) $ledger->debit) > 0.001
            || abs((float) $ledger->credit - (float) $sale->scrap_amount) > 0.001
            || abs((float) $exchange->total_amount - (float) $sale->scrap_amount) > 0.001
            || abs((float) $exchange->weight_kg - (float) $sale->scrap_weight_kg) > 0.0005) {
            throw ValidationException::withMessages([
                'sale' => 'The linked old-battery scrap or customer ledger data does not match this invoice. Cancellation has been blocked for safety.',
            ]);
        }

        return $exchange;
    }

    private function assertNoPostedIncentiveDependency(Purchase $purchase): void
    {
        $companyIds = $purchase->items
            ->pluck('company_id_snapshot')
            ->filter()
            ->unique()
            ->values();

        if ($companyIds->isEmpty()) {
            return;
        }

        $periodMonth = CarbonImmutable::parse($purchase->purchase_date)->startOfMonth()->toDateString();
        // Lock every affected policy, not only policies that already have a credit.
        // This closes the race where a credit could otherwise be posted immediately after
        // the dependency check while this purchase is being cancelled.
        $policies = CompanyPolicy::query()
            ->where('period_month', $periodMonth)
            ->whereIn('company_id', $companyIds)
            ->with(['company', 'postedCredits'])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $policy = $policies->first(fn (CompanyPolicy $policy) => $policy->postedCredits->isNotEmpty());

        if ($policy) {
            throw ValidationException::withMessages([
                'purchase' => 'This purchase is part of a company incentive period with a posted company credit. Void that incentive credit before cancelling this purchase.',
            ]);
        }
    }

    private function refreshAffectedIncentivePolicies(Purchase $purchase): void
    {
        $companyIds = $purchase->items
            ->pluck('company_id_snapshot')
            ->filter()
            ->unique()
            ->values();

        if ($companyIds->isEmpty()) {
            return;
        }

        $periodMonth = CarbonImmutable::parse($purchase->purchase_date)->startOfMonth()->toDateString();
        $policies = CompanyPolicy::query()
            ->where('period_month', $periodMonth)
            ->whereIn('company_id', $companyIds)
            ->get();

        foreach ($policies as $policy) {
            $policy->forceFill([
                'system_purchase_amount' => $this->companyIncentiveService->systemPurchaseAmount(
                    (int) $policy->company_id,
                    CarbonImmutable::parse($policy->period_month)->toDateString(),
                ),
            ])->saveQuietly();
        }
    }
}
