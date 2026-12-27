<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\StockMovement;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CompanyLedgerService $companyLedgerService,
        private readonly SupplierLedgerService $supplierLedgerService,
    ) {}

    public function create(array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $source = $data['source'] ?? 'legacy_company';
            $isReceipt = $source === 'company_receipt';
            $supplier = $source === 'supplier' ? Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id']) : null;
            $company = $supplier ? null : Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $party = $supplier ?? $company;

            if (! $party->is_active) {
                throw ValidationException::withMessages(['source' => 'The selected purchase source is inactive.']);
            }

            $items = $this->normalizeItems($data['items'], $isReceipt);
            $subtotal = round((float) collect($items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']), 0);
            if ($subtotal > 9999999999999.99) {
                throw ValidationException::withMessages(['items' => 'Purchase total is too large. Reduce the quantities or rates.']);
            }
            $method = $isReceipt ? 'credit' : $data['initial_payment_method'];
            $paidAmount = (float) ($data['paid_amount'] ?? 0);

            if ($method === 'credit') {
                $paidAmount = 0;
            } elseif ($paidAmount <= 0) {
                throw ValidationException::withMessages(['paid_amount' => 'Enter the amount paid for a Cash or Bank purchase.']);
            }

            if ($paidAmount > $subtotal) {
                throw ValidationException::withMessages(['paid_amount' => 'Initial payment cannot exceed the purchase total.']);
            }

            $purchase = Purchase::create([
                'source' => $source,
                'company_id' => $company?->id,
                'supplier_id' => $supplier?->id,
                'supplier_invoice_number' => $isReceipt ? null : ($data['supplier_invoice_number'] ?? null),
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'returned_amount' => 0,
                'net_amount' => $subtotal,
                'paid_amount' => 0,
                'balance_due' => $subtotal,
                'payment_status' => 'unpaid',
                'initial_payment_method' => $method,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $purchase->update(['purchase_number' => 'HT-PUR-'.str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($items as $item) {
                $product = Product::query()->with('company')->lockForUpdate()->findOrFail($item['product_id']);

                if ($company && (int) $product->company_id !== (int) $company->id) {
                    throw ValidationException::withMessages(['items' => "{$product->model} does not belong to the selected company."]);
                }

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->model} is inactive and cannot be added to a new purchase.",
                    ]);
                }

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $product->id,
                    'company_id_snapshot' => $product->company_id,
                    'company_name_snapshot' => $product->company->name,
                    'product_model_snapshot' => $product->model,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['quantity'] * $item['unit_price'],
                    'returned_quantity' => 0,
                ]);

                $this->stockService->move(
                    $product,
                    'in',
                    $item['quantity'],
                    'purchase_in',
                    $data['purchase_date'],
                    $purchase,
                    $isReceipt ? null : $item['unit_price'],
                    'Stock received against '.$purchase->purchase_number,
                    $userId,
                );
            }

            if ($supplier) {
                $this->supplierLedgerService->recordPurchase($supplier, $purchase, $subtotal, $data['purchase_date'], $userId);
            } elseif (! $isReceipt) {
                $this->companyLedgerService->recordBatteryPurchase($company, $purchase, $subtotal, $data['purchase_date'], $userId);
            }

            if ($paidAmount > 0) {
                $payment = Payment::create([
                    'payment_type' => $supplier ? 'supplier_payment' : 'company_payment',
                    'company_id' => $company?->id,
                    'supplier_id' => $supplier?->id,
                    'purchase_id' => $purchase->id,
                    'amount' => $paidAmount,
                    'method' => $method,
                    'payment_date' => $data['purchase_date'],
                    'reference_no' => $data['payment_reference_no'] ?? null,
                    'notes' => 'Initial payment for '.$purchase->purchase_number,
                    'status' => 'posted',
                    'created_by' => $userId,
                ]);
                $payment->update(['payment_number' => 'HT-PAY-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

                if ($supplier) {
                    $this->supplierLedgerService->recordSupplierPayment($supplier, $payment, $paidAmount, $data['purchase_date'], $userId);
                } else {
                    $this->companyLedgerService->recordPayment($company, $payment, $paidAmount, $data['purchase_date'], $userId);
                }
                $purchase->update([
                    'paid_amount' => $paidAmount,
                    'balance_due' => max(0, $subtotal - $paidAmount),
                    'payment_status' => $paidAmount >= $subtotal ? 'paid' : 'partial',
                ]);
            }

            return $purchase->fresh(['company', 'items.product']);
        });
    }

    public function update(Purchase $purchase, array $data, int $userId): Purchase
    {
        return DB::transaction(function () use ($purchase, $data, $userId) {
            $supplier = $purchase->supplier_id ? Supplier::withTrashed()->lockForUpdate()->findOrFail($purchase->supplier_id) : null;
            $company = $supplier ? null : Company::withTrashed()->lockForUpdate()->findOrFail($purchase->company_id);
            $purchase = Purchase::query()->with(['items', 'allReturns'])->lockForUpdate()->findOrFail($purchase->id);
            $originalTransactionDate = $purchase->purchase_date->toImmutable();
            $newTransactionDate = CarbonImmutable::parse($data['purchase_date']);
            $stockRecalculateFrom = $newTransactionDate->lt($originalTransactionDate) ? $newTransactionDate : $originalTransactionDate;
            $transactionDateChanged = ! $newTransactionDate->isSameDay($originalTransactionDate);

            if ($purchase->status !== 'active') {
                throw ValidationException::withMessages(['purchase' => 'Cancelled purchases cannot be edited.']);
            }

            if ($purchase->postedInvoice()->exists()) {
                throw ValidationException::withMessages(['purchase' => 'Reverse the linked company invoice before editing this receipt.']);
            }

            if ($purchase->allReturns->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'purchase' => 'This purchase has return history (including voided returns). Item quantities/rates can no longer be edited.',
                ]);
            }

            $earliestPaymentDate = $purchase->payments()->min('payment_date');
            if ($earliestPaymentDate && CarbonImmutable::parse($data['purchase_date'])->gt(CarbonImmutable::parse($earliestPaymentDate))) {
                throw ValidationException::withMessages([
                    'purchase_date' => 'Purchase date cannot be moved after a payment already linked to this purchase.',
                ]);
            }

            $items = $this->normalizeItems($data['items'], $purchase->isCompanyReceipt());
            $newByProduct = collect($items)->keyBy('product_id');
            $oldByProduct = $purchase->items->keyBy('product_id');

            $productIds = $newByProduct->keys()->merge($oldByProduct->keys())->unique()->sort()->values();
            $products = Product::query()->with('company')->whereIn('id', $productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($productIds as $productId) {
                $oldItem = $oldByProduct->get($productId);
                $newItem = $newByProduct->get($productId);
                $oldQty = (int) ($oldItem?->quantity ?? 0);
                $newQty = (int) ($newItem['quantity'] ?? 0);
                $delta = $newQty - $oldQty;

                if ($delta === 0) {
                    continue;
                }

                $product = $products->get($productId) ?? Product::query()->findOrFail($productId);
                $direction = $delta > 0 ? 'in' : 'out';
                $this->stockService->move(
                    $product,
                    $direction,
                    abs($delta),
                    $delta > 0 ? 'purchase_edit_in' : 'purchase_edit_out',
                    $data['purchase_date'],
                    $purchase,
                    $purchase->isCompanyReceipt() ? null : (float) ($newItem['unit_price'] ?? $oldItem?->unit_price ?? $product->purchase_price),
                    'Purchase quantity corrected for '.$purchase->purchase_number,
                    $userId,
                );
            }

            foreach ($purchase->items as $existing) {
                if (! $newByProduct->has($existing->product_id)) {
                    $existing->delete();
                }
            }

            foreach ($items as $item) {
                $product = $products->get($item['product_id']) ?? Product::query()->findOrFail($item['product_id']);

                if ($company && (int) $product->company_id !== (int) $company->id && ($purchase->isCompanyReceipt() || ! $oldByProduct->has($product->id))) {
                    throw ValidationException::withMessages(['items' => "{$product->model} does not belong to the selected company."]);
                }

                if (! $product->is_active && ! $oldByProduct->has($product->id)) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->model} is inactive and cannot be added to this purchase.",
                    ]);
                }

                PurchaseItem::updateOrCreate(
                    ['purchase_id' => $purchase->id, 'product_id' => $product->id],
                    [
                        'company_id_snapshot' => $product->company_id,
                        'company_name_snapshot' => $product->company->name,
                        'product_model_snapshot' => $product->model,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'line_total' => $item['quantity'] * $item['unit_price'],
                    ]
                );

                if ($purchase->isCompanyReceipt()) {
                    continue;
                }

                StockMovement::query()
                    ->where('reference_type', Purchase::class)
                    ->where('reference_id', $purchase->id)
                    ->where('product_id', $product->id)
                    ->whereIn('movement_type', ['purchase_in', 'purchase_edit_in', 'purchase_edit_out'])
                    ->update(['unit_cost' => $item['unit_price']]);
            }

            StockMovement::query()
                ->where('reference_type', Purchase::class)
                ->where('reference_id', $purchase->id)
                ->whereIn('movement_type', ['purchase_in', 'purchase_edit_in', 'purchase_edit_out'])
                ->update(['movement_date' => $data['purchase_date']]);

            $subtotal = round((float) collect($items)->sum(fn ($item) => $item['quantity'] * $item['unit_price']), 0);
            if ($subtotal > 9999999999999.99) {
                throw ValidationException::withMessages(['items' => 'Purchase total is too large. Reduce the quantities or rates.']);
            }
            $purchase->update([
                'supplier_invoice_number' => $purchase->isCompanyReceipt() ? null : ($data['supplier_invoice_number'] ?? null),
                'purchase_date' => $data['purchase_date'],
                'subtotal' => $subtotal,
                'total_amount' => $subtotal,
                'net_amount' => $subtotal,
                'notes' => $data['notes'] ?? null,
                'updated_by' => $userId,
            ]);

            if ($transactionDateChanged) {
                foreach ($productIds as $productId) {
                    $this->stockService->recalculateBalances((int) $productId, $stockRecalculateFrom);
                }
            }

            if ($supplier) {
                $this->supplierLedgerService->recordPurchase($supplier, $purchase, $subtotal, $data['purchase_date'], $userId);
            } elseif (! $purchase->isCompanyReceipt()) {
                $this->companyLedgerService->recordBatteryPurchase($company, $purchase, $subtotal, $data['purchase_date'], $userId);
            }

            if (! $purchase->isCompanyReceipt()) {
                $this->refreshFinancials($purchase);
            }

            return $purchase->fresh(['company', 'items.product', 'payments']);
        });
    }

    public function refreshFinancials(Purchase $purchase): Purchase
    {
        $purchase = Purchase::query()->findOrFail($purchase->id);
        $returned = round((float) $purchase->returns()->sum('total_amount'), 0);
        $paid = round((float) $purchase->payments()->sum('amount'), 0);
        $net = max(0, round((float) $purchase->total_amount - $returned, 0));
        $balance = $purchase->status === 'cancelled' ? 0 : max(0, round($net - $paid, 0));

        $status = 'unpaid';
        if ($net <= 0 || $paid >= $net) {
            $status = 'paid';
        } elseif ($paid > 0) {
            $status = 'partial';
        }

        $purchase->update([
            'returned_amount' => $returned,
            'net_amount' => $net,
            'paid_amount' => $paid,
            'balance_due' => $balance,
            'payment_status' => $status,
        ]);

        return $purchase->fresh();
    }

    private function normalizeItems(array $items, bool $isReceipt = false): array
    {
        return collect($items)
            ->map(fn ($item) => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => $isReceipt ? 0 : round((float) $item['unit_price'], 0),
            ])
            ->sortBy('product_id')
            ->values()
            ->all();
    }
}
