<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleReturnService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly SupplierLedgerService $supplierLedger,
        private readonly SalesService $salesService,
    ) {}

    public function create(Sale $sale, array $data, int $userId): SaleReturn
    {
        return DB::transaction(function () use ($sale, $data, $userId) {
            // Keep lock ordering consistent with invoices/receipts: customer -> sale -> products.
            $supplier = $sale->supplier_id ? Supplier::withTrashed()->lockForUpdate()->findOrFail($sale->supplier_id) : null;
            $customer = $sale->customer_id
                ? Customer::query()->lockForUpdate()->findOrFail($sale->customer_id)
                : null;
            $sale = Sale::query()->lockForUpdate()->findOrFail($sale->id);
            $sale->setRelation('items', $sale->items()->lockForUpdate()->get());

            if ((int) $sale->customer_id !== (int) $customer?->id || (int) $sale->supplier_id !== (int) $supplier?->id) {
                throw ValidationException::withMessages(['sale' => 'This invoice changed while the return was being created. Reload and try again.']);
            }

            if ($sale->status !== 'active') {
                throw ValidationException::withMessages(['sale' => 'Returns cannot be created for a cancelled invoice.']);
            }

            $returnDate = CarbonImmutable::parse($data['return_date'])->startOfDay();
            if ($returnDate->lt($sale->invoice_date->toImmutable()->startOfDay())) {
                throw ValidationException::withMessages(['return_date' => 'Return date cannot be before the invoice date.']);
            }

            $requested = collect($data['items'])
                ->map(fn ($item) => [
                    'sale_item_id' => (int) $item['sale_item_id'],
                    'quantity' => (int) ($item['quantity'] ?? 0),
                ])
                ->filter(fn ($item) => $item['quantity'] > 0)
                ->values();

            if ($requested->isEmpty()) {
                throw ValidationException::withMessages(['items' => 'Enter a return quantity for at least one battery.']);
            }

            $prepared = [];
            foreach ($requested as $requestItem) {
                /** @var SaleItem|null $saleItem */
                $saleItem = $sale->items->firstWhere('id', $requestItem['sale_item_id']);

                if (! $saleItem) {
                    throw ValidationException::withMessages(['items' => 'One of the selected items does not belong to this invoice.']);
                }

                $saleItem->setRelation('claims', $saleItem->claims()->lockForUpdate()->get());
                if ($requestItem['quantity'] > $saleItem->available_claim_quantity) {
                    throw ValidationException::withMessages([
                        'items' => "Cannot return {$requestItem['quantity']} units of {$saleItem->product_model_snapshot}. Available after warranty claims: {$saleItem->available_claim_quantity}.",
                    ]);
                }

                $product = Product::query()->findOrFail($saleItem->product_id);
                $remainingQty = $saleItem->returnable_quantity;
                $remainingRefund = $saleItem->refundable_amount;

                // If this return clears the remaining quantity, refund the exact
                // remaining net line value. Otherwise use the effective net unit rate.
                $lineTotal = $requestItem['quantity'] === $remainingQty
                    ? round($remainingRefund, 0)
                    : round(((float) $saleItem->net_line_total / max(1, (int) $saleItem->quantity)) * $requestItem['quantity'], 0);

                $prepared[] = [
                    'sale_item' => $saleItem,
                    'product' => $product,
                    'quantity' => $requestItem['quantity'],
                    'unit_price' => round($lineTotal / max(1, $requestItem['quantity']), 0),
                    'line_total' => $lineTotal,
                ];
            }

            usort($prepared, fn ($a, $b) => $a['product']->id <=> $b['product']->id);
            $total = round(collect($prepared)->sum('line_total'), 0);

            $return = SaleReturn::create([
                'sale_id' => $sale->id,
                'customer_id' => $sale->customer_id,
                'return_date' => $data['return_date'],
                'total_amount' => $total,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);
            $return->update(['return_number' => 'HT-SRN-'.str_pad((string) $return->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($prepared as $item) {
                SaleReturnItem::create([
                    'sale_return_id' => $return->id,
                    'sale_item_id' => $item['sale_item']->id,
                    'product_id' => $item['product']->id,
                    'company_id_snapshot' => $item['sale_item']->company_id_snapshot ?? $item['product']->company_id,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);

                $item['sale_item']->increment('returned_quantity', $item['quantity']);
                $item['sale_item']->increment('returned_amount', $item['line_total']);

                $this->stockService->move(
                    $item['product'],
                    'in',
                    $item['quantity'],
                    'sale_return_in',
                    $data['return_date'],
                    $return,
                    (float) $item['product']->purchase_price,
                    'Customer return against '.$return->return_number,
                    $userId,
                );
            }

            if ($supplier) {
                $this->supplierLedger->upsertReferenceEntry(
                    $supplier, 'sale_return', $return, 0, (float) $return->total_amount, $data['return_date'],
                    $userId, $return->return_number.' for '.$sale->invoice_number
                );
            }
            if ($customer) {
                $this->customerLedgerService->recordSaleReturn(
                    $customer,
                    $return,
                    $total,
                    $data['return_date'],
                    $userId,
                );
            }

            $this->salesService->refreshFinancials($sale);

            return $return->fresh(['sale', 'customer', 'items.product', 'creator']);
        });
    }

    public function void(SaleReturn $return, string $reason, int $userId): SaleReturn
    {
        return DB::transaction(function () use ($return, $reason, $userId) {
            $reason = trim($reason);

            // Same sale-side mutation order: customer -> sale -> return -> items/products.
            $supplierId = Sale::whereKey($return->sale_id)->value('supplier_id');
            $supplier = $supplierId ? Supplier::withTrashed()->lockForUpdate()->findOrFail($supplierId) : null;
            $customer = $return->customer_id
                ? Customer::withTrashed()->lockForUpdate()->findOrFail($return->customer_id)
                : null;
            $sale = Sale::query()->lockForUpdate()->findOrFail($return->sale_id);
            $return = SaleReturn::query()->lockForUpdate()->findOrFail($return->id);

            if ((int) $return->sale_id !== (int) $sale->id
                || (int) $sale->supplier_id !== (int) $supplier?->id
                || (int) ($return->customer_id ?? 0) !== (int) ($sale->customer_id ?? 0)
                || (int) ($return->customer_id ?? 0) !== (int) ($customer?->id ?? 0)) {
                throw ValidationException::withMessages(['return' => 'The sales return ownership data is inconsistent.']);
            }

            if ($sale->status !== 'active') {
                throw ValidationException::withMessages(['return' => 'A return cannot be voided after its parent invoice has been cancelled.']);
            }

            if ($return->status !== 'posted') {
                throw ValidationException::withMessages(['return' => 'This sales return has already been voided.']);
            }

            $items = $return->items()->orderBy('product_id')->lockForUpdate()->get();
            if ($items->isEmpty()) {
                throw ValidationException::withMessages(['return' => 'This sales return has no item history and cannot be reversed safely.']);
            }

            $this->assertLedgerIsIntact($return);
            $this->assertStockIsIntact($return, $items);

            $saleItems = SaleItem::query()
                ->where('sale_id', $sale->id)
                ->whereIn('id', $items->pluck('sale_item_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($items as $item) {
                /** @var SaleItem|null $saleItem */
                $saleItem = $saleItems->get($item->sale_item_id);
                if (! $saleItem
                    || (int) $saleItem->product_id !== (int) $item->product_id
                    || (int) $saleItem->returned_quantity < (int) $item->quantity
                    || (float) $saleItem->returned_amount + 0.001 < (float) $item->line_total) {
                    throw ValidationException::withMessages([
                        'return' => 'This sales return cannot be reversed because the parent invoice item return totals no longer match its history.',
                    ]);
                }

                $product = Product::query()->findOrFail($item->product_id);
                if ((int) $product->current_stock < (int) $item->quantity) {
                    throw ValidationException::withMessages([
                        'return' => "Cannot void {$return->return_number}: {$saleItem->product_model_snapshot} has only {$product->current_stock} units in stock but {$item->quantity} returned units must be removed. Restore stock first.",
                    ]);
                }
            }

            foreach ($items as $item) {
                $saleItem = $saleItems->get($item->sale_item_id);
                $product = Product::query()->findOrFail($item->product_id);

                $this->stockService->move(
                    $product,
                    'out',
                    (int) $item->quantity,
                    'sale_return_void_out',
                    now()->toDateString(),
                    $return,
                    (float) $product->purchase_price,
                    'Stock reversal for voided sales return '.$return->return_number,
                    $userId,
                );

                $saleItem->forceFill([
                    'returned_quantity' => max(0, (int) $saleItem->returned_quantity - (int) $item->quantity),
                    'returned_amount' => max(0, round((float) $saleItem->returned_amount - (float) $item->line_total, 0)),
                ])->save();
            }

            if ($customer) {
                $this->customerLedgerService->recordSaleReturnVoid(
                    $customer,
                    $return,
                    (float) $return->total_amount,
                    now()->toDateString(),
                    $userId,
                    'Reversal of sales return '.$return->return_number,
                );
            }

            if ($supplier) {
                $this->supplierLedger->reverseSaleEntry($supplier, $return, 'sale_return', 0, (float) $return->total_amount, $userId, $return->return_number);
            }

            $return->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => $reason,
            ]);

            $this->salesService->refreshFinancials($sale);

            return $return->fresh(['sale', 'customer', 'items.product', 'creator', 'voider']);
        });
    }

    private function assertLedgerIsIntact(SaleReturn $return): void
    {
        if (! $return->customer_id) {
            return;
        }

        $entries = CustomerLedgerEntry::query()
            ->where('customer_id', $return->customer_id)
            ->where('entry_type', 'sale_return')
            ->where('reference_type', SaleReturn::class)
            ->where('reference_id', $return->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = CustomerLedgerEntry::query()
            ->where('customer_id', $return->customer_id)
            ->where('entry_type', 'sale_return_void')
            ->where('reference_type', SaleReturn::class)
            ->where('reference_id', $return->id)
            ->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->debit) > 0.001
            || abs((float) $entry->credit - (float) $return->total_amount) > 0.001) {
            throw ValidationException::withMessages([
                'return' => 'This sales return cannot be voided safely because its customer ledger entry is missing, duplicated, or mismatched.',
            ]);
        }
    }

    private function assertStockIsIntact(SaleReturn $return, $items): void
    {
        if (StockMovement::query()
            ->where('reference_type', SaleReturn::class)
            ->where('reference_id', $return->id)
            ->where('movement_type', 'sale_return_void_out')
            ->exists()) {
            throw ValidationException::withMessages(['return' => 'This sales return already has a stock reversal movement.']);
        }

        $movements = StockMovement::query()
            ->where('reference_type', SaleReturn::class)
            ->where('reference_id', $return->id)
            ->where('movement_type', 'sale_return_in')
            ->get()
            ->groupBy('product_id');

        $expected = $items->groupBy('product_id')->map(fn ($rows) => (int) $rows->sum('quantity'));
        $productIds = $movements->keys()->merge($expected->keys())->unique();

        foreach ($productIds as $productId) {
            $qtyIn = (int) $movements->get($productId, collect())->sum('quantity_in');
            $expectedQty = (int) ($expected->get($productId) ?? 0);
            if ($qtyIn !== $expectedQty) {
                throw ValidationException::withMessages([
                    'return' => 'This sales return cannot be voided safely because its stock movement history does not match its returned quantities.',
                ]);
            }
        }
    }
}
