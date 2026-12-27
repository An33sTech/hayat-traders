<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyLedgerEntry;
use App\Models\CompanyPolicy;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseReturnService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CompanyLedgerService $companyLedgerService,
        private readonly SupplierLedgerService $supplierLedgerService,
        private readonly PurchaseService $purchaseService,
        private readonly CompanyIncentiveService $companyIncentiveService,
    ) {}

    public function create(Purchase $purchase, array $data, int $userId): PurchaseReturn
    {
        return DB::transaction(function () use ($purchase, $data, $userId) {
            $supplier = $purchase->supplier_id ? Supplier::withTrashed()->lockForUpdate()->findOrFail($purchase->supplier_id) : null;
            $company = $supplier ? null : Company::withTrashed()->lockForUpdate()->findOrFail($purchase->company_id);
            $purchase = Purchase::query()->with('items')->lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->status !== 'active') {
                throw ValidationException::withMessages(['purchase' => 'Returns cannot be created for a cancelled purchase.']);
            }

            $returnDate = CarbonImmutable::parse($data['return_date'])->startOfDay();
            if ($returnDate->lt($purchase->purchase_date->toImmutable()->startOfDay())) {
                throw ValidationException::withMessages(['return_date' => 'Return date cannot be before the purchase date.']);
            }

            $invoice = $purchase->isCompanyReceipt() ? $purchase->postedInvoice()->lockForUpdate()->first() : null;
            if ($invoice && $returnDate->lt($invoice->invoice_date)) {
                throw ValidationException::withMessages(['return_date' => 'Reverse the company invoice before recording a return dated before it.']);
            }

            $requested = collect($data['items'])
                ->map(fn ($item) => [
                    'purchase_item_id' => (int) $item['purchase_item_id'],
                    'quantity' => (int) ($item['quantity'] ?? 0),
                ])
                ->filter(fn ($item) => $item['quantity'] > 0)
                ->values();

            if ($requested->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Enter a return quantity for at least one battery.']);
            }

            $prepared = [];
            foreach ($requested as $requestItem) {
                /** @var PurchaseItem|null $purchaseItem */
                $purchaseItem = $purchase->items->firstWhere('id', $requestItem['purchase_item_id']);

                if (! $purchaseItem) {
                    throw ValidationException::withMessages(['items' => 'One of the selected items does not belong to this purchase.']);
                }

                if ($requestItem['quantity'] > $purchaseItem->returnable_quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Cannot return {$requestItem['quantity']} units of {$purchaseItem->product_model_snapshot}. Maximum returnable quantity is {$purchaseItem->returnable_quantity}.",
                    ]);
                }

                $product = Product::query()->findOrFail($purchaseItem->product_id);
                if ($requestItem['quantity'] > (int) $product->current_stock) {
                    throw ValidationException::withMessages([
                        'items' => "Not enough current stock to return {$requestItem['quantity']} units of {$purchaseItem->product_model_snapshot}. Current stock is {$product->current_stock}.",
                    ]);
                }

                $prepared[] = [
                    'purchase_item' => $purchaseItem,
                    'product' => $product,
                    'quantity' => $requestItem['quantity'],
                    'unit_price' => (float) $purchaseItem->unit_price,
                    'line_total' => $requestItem['quantity'] * (float) $purchaseItem->unit_price,
                ];
            }

            usort($prepared, fn ($a, $b) => $a['product']->id <=> $b['product']->id);
            $total = round((float) collect($prepared)->sum('line_total'), 0);
            $companyIds = collect($prepared)->pluck('purchase_item.company_id_snapshot')->filter()->unique()->values();
            if ($purchase->source === 'legacy_company') {
                $this->assertNoPostedIncentiveDependency($companyIds, $returnDate, 'record this purchase return');
            }

            $return = PurchaseReturn::create([
                'purchase_id' => $purchase->id,
                'company_id' => $purchase->company_id,
                'supplier_id' => $purchase->supplier_id,
                'company_invoice_id' => $invoice?->id,
                'return_date' => $data['return_date'],
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);
            $return->update(['return_number' => 'HT-PRN-'.str_pad((string) $return->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($prepared as $item) {
                PurchaseReturnItem::create([
                    'purchase_return_id' => $return->id,
                    'purchase_item_id' => $item['purchase_item']->id,
                    'product_id' => $item['product']->id,
                    'company_id_snapshot' => $item['purchase_item']->company_id_snapshot ?? $item['product']->company_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);

                $item['purchase_item']->increment('returned_quantity', $item['quantity']);

                $this->stockService->move(
                    $item['product'],
                    'out',
                    $item['quantity'],
                    'purchase_return_out',
                    $data['return_date'],
                    $return,
                    $purchase->isCompanyReceipt() ? null : $item['unit_price'],
                    'Stock returned against '.$return->return_number,
                    $userId,
                );
            }

            if ($supplier) {
                $this->supplierLedgerService->recordPurchaseReturn($supplier, $return, $total, $data['return_date'], $userId);
            } elseif (! $purchase->isCompanyReceipt()) {
                $this->companyLedgerService->recordPurchaseReturn($company, $return, $total, $data['return_date'], $userId);
                $this->refreshAffectedIncentivePolicies($companyIds, $returnDate);
            }

            if (! $purchase->isCompanyReceipt()) {
                $this->purchaseService->refreshFinancials($purchase);
            }

            return $return->fresh(['purchase', 'company', 'items.product', 'creator']);
        });
    }

    public function void(PurchaseReturn $return, string $reason, int $userId): PurchaseReturn
    {
        return DB::transaction(function () use ($return, $reason, $userId) {
            $reason = trim($reason);

            $supplier = $return->supplier_id ? Supplier::withTrashed()->lockForUpdate()->findOrFail($return->supplier_id) : null;
            $company = $supplier ? null : Company::withTrashed()->lockForUpdate()->findOrFail($return->company_id);
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($return->purchase_id);
            $return = PurchaseReturn::query()->lockForUpdate()->findOrFail($return->id);

            if ((int) $return->purchase_id !== (int) $purchase->id
                || (int) $return->company_id !== (int) $company?->id
                || (int) $return->supplier_id !== (int) $supplier?->id
                || (int) $purchase->company_id !== (int) $return->company_id
                || (int) $purchase->supplier_id !== (int) $return->supplier_id) {
                throw ValidationException::withMessages(['return' => 'The purchase return ownership data is inconsistent.']);
            }

            if ($purchase->status !== 'active') {
                throw ValidationException::withMessages(['return' => 'A return cannot be voided after its parent purchase has been cancelled.']);
            }

            if ($return->status !== 'posted') {
                throw ValidationException::withMessages(['return' => 'This purchase return has already been voided.']);
            }

            $items = $return->items()->orderBy('product_id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['return' => 'This purchase return has no item history and cannot be reversed safely.']);
            }

            $hasLedgerEntry = ! $purchase->isCompanyReceipt() || $return->credit_date;
            if ($hasLedgerEntry) {
                $this->assertLedgerIsIntact($return);
            } elseif ($purchase->postedInvoice()->where('id', '!=', $return->company_invoice_id ?? 0)->exists()) {
                throw ValidationException::withMessages(['return' => 'Reverse the current company invoice before restoring units that were excluded from it.']);
            }
            $this->assertStockIsIntact($return, $items);

            $purchaseItems = PurchaseItem::query()
                ->where('purchase_id', $purchase->id)
                ->whereIn('id', $items->pluck('purchase_item_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                /** @var PurchaseItem|null $purchaseItem */
                $purchaseItem = $purchaseItems->get($item->purchase_item_id);
                if (! $purchaseItem
                    || (int) $purchaseItem->product_id !== (int) $item->product_id
                    || (int) $purchaseItem->returned_quantity < (int) $item->quantity) {
                    throw ValidationException::withMessages([
                        'return' => 'This purchase return cannot be reversed because the parent purchase item return totals no longer match its history.',
                    ]);
                }
            }

            $companyIds = $items->pluck('company_id_snapshot')->filter()->unique()->values();
            $returnDate = CarbonImmutable::parse($return->return_date)->startOfDay();
            if ($purchase->source === 'legacy_company') {
                $this->assertNoPostedIncentiveDependency($companyIds, $returnDate, 'void this purchase return');
            }
            $creditPolicies = $return->credit_date
                ? $this->companyIncentiveService->lockPurchasePolicies($company->id, $return->credit_date->toImmutable())
                : collect();

            foreach ($items as $item) {
                $purchaseItem = $purchaseItems->get($item->purchase_item_id);
                $product = Product::query()->findOrFail($item->product_id);

                $this->stockService->move(
                    $product,
                    'in',
                    (int) $item->quantity,
                    'purchase_return_void_in',
                    now()->toDateString(),
                    $return,
                    $purchase->isCompanyReceipt() ? null : (float) $item->unit_price,
                    'Stock reversal for voided purchase return '.$return->return_number,
                    $userId,
                );

                $purchaseItem->forceFill([
                    'returned_quantity' => max(0, (int) $purchaseItem->returned_quantity - (int) $item->quantity),
                ])->save();
            }

            if ($supplier) {
                $this->supplierLedgerService->recordPurchaseReturnVoid($supplier, $return, (float) $return->total_amount, now()->toDateString(), $userId);
            } elseif ($hasLedgerEntry) {
                $this->companyLedgerService->upsertReferenceEntry($company, 'purchase_return_void', $return, 0,
                    (float) $return->total_amount, now()->toDateString(), $userId, 'Reversal of purchase return '.$return->return_number);
            }

            $return->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
            ]);

            if (! $purchase->isCompanyReceipt()) {
                $this->purchaseService->refreshFinancials($purchase);
            }
            if ($purchase->source === 'legacy_company') {
                $this->refreshAffectedIncentivePolicies($companyIds, $returnDate);
            }

            $this->companyIncentiveService->refreshPurchasePolicies($creditPolicies);

            return $return->fresh(['purchase', 'company', 'items.product', 'creator', 'voider']);
        });
    }

    private function assertLedgerIsIntact(PurchaseReturn $return): void
    {
        $ledger = $return->supplier_id
            ? SupplierLedgerEntry::query()->where('supplier_id', $return->supplier_id)
            : CompanyLedgerEntry::query()->where('company_id', $return->company_id);
        $ledger->where('reference_type', PurchaseReturn::class)->where('reference_id', $return->id);
        $entries = (clone $ledger)->where('entry_type', 'purchase_return')->get();
        $entry = $entries->first();
        $reversalExists = $ledger->where('entry_type', 'purchase_return_void')->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->credit) > 0.001
            || abs((float) $entry->debit - (float) $return->total_amount) > 0.001) {
            throw ValidationException::withMessages([
                'return' => 'This purchase return cannot be voided safely because its ledger entry is missing, duplicated, or mismatched.',
            ]);
        }
    }

    private function assertStockIsIntact(PurchaseReturn $return, Collection $items): void
    {
        if (StockMovement::query()
            ->where('reference_type', PurchaseReturn::class)
            ->where('reference_id', $return->id)
            ->where('movement_type', 'purchase_return_void_in')
            ->exists()) {
            throw ValidationException::withMessages(['return' => 'This purchase return already has a stock reversal movement.']);
        }

        $movements = StockMovement::query()
            ->where('reference_type', PurchaseReturn::class)
            ->where('reference_id', $return->id)
            ->where('movement_type', 'purchase_return_out')
            ->get()
            ->groupBy('product_id');

        $expected = $items->groupBy('product_id')->map(fn ($rows) => (int) $rows->sum('quantity'));
        $productIds = $movements->keys()->merge($expected->keys())->unique();

        foreach ($productIds as $productId) {
            $qtyOut = (int) $movements->get($productId, collect())->sum('quantity_out');
            $expectedQty = (int) ($expected->get($productId) ?? 0);
            if ($qtyOut !== $expectedQty) {
                throw ValidationException::withMessages([
                    'return' => 'This purchase return cannot be voided safely because its stock movement history does not match its returned quantities.',
                ]);
            }
        }
    }

    private function assertNoPostedIncentiveDependency(Collection $companyIds, CarbonImmutable $returnDate, string $action): void
    {
        if ($companyIds->isEmpty()) {
            return;
        }

        // Lock all affected policies so an incentive credit cannot be posted
        // concurrently after this dependency check has passed.
        $policies = CompanyPolicy::query()
            ->where('period_month', $returnDate->startOfMonth()->toDateString())
            ->whereIn('company_id', $companyIds)
            ->with(['company', 'postedCredits'])
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $policy = $policies->first(fn (CompanyPolicy $policy) => $policy->postedCredits->isNotEmpty());

        if ($policy) {
            throw ValidationException::withMessages([
                'return' => 'Cannot '.$action.' because '.($policy->company?->name ?? 'the company').' '.$policy->period_month->format('F Y').' already has a posted incentive credit. Void that incentive credit first.',
            ]);
        }
    }

    private function refreshAffectedIncentivePolicies(Collection $companyIds, CarbonImmutable $returnDate): void
    {
        if ($companyIds->isEmpty()) {
            return;
        }

        $periodMonth = $returnDate->startOfMonth()->toDateString();
        $policies = CompanyPolicy::query()
            ->where('period_month', $periodMonth)
            ->whereIn('company_id', $companyIds)
            ->lockForUpdate()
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
