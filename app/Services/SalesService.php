<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesService
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly CustomerReceiptService $customerReceiptService,
        private readonly SupplierLedgerService $supplierLedger,
        private readonly ScrapService $scrapService,
    ) {}

    public function create(array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = empty($data['supplier_id']) ? null : Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id']);
            if ($supplier && (! $supplier->is_active || ! empty($data['customer_id']))) {
                throw ValidationException::withMessages(['supplier_id' => 'Choose one active supplier as the buyer.']);
            }
            $customer = null;
            if (! empty($data['customer_id'])) {
                $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
                if ($customer && ! $customer->is_active) {
                    throw ValidationException::withMessages(['customer_id' => 'The selected customer is inactive.']);
                }
            }
            $guestName = $data['guest_name'] ?? null;
            $guestMobile = $data['guest_mobile'] ?? null;

            // Customer active status already validated when loading the customer

            $items = $this->normalizeItems($data['items']);
            $subtotal = round((float) collect($items)->sum(fn($item) => $item['quantity'] * $item['unit_price']), 0);
            if ($subtotal > 9999999999999.99) {
                throw ValidationException::withMessages(['items' => 'Invoice total is too large. Reduce the quantities or rates.']);
            }
            $discount = round((float) ($data['discount_amount'] ?? 0), 0);

            if ($discount < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages(['discount_amount' => 'Discount cannot exceed the invoice subtotal.']);
            }

            $items = $this->allocateDiscount($items, $discount);
            $total = round($subtotal - $discount, 0);
            [$scrapWeight, $scrapRate, $scrapAmount] = $this->normalizeScrap($data);

            if ($scrapAmount > $total + 0.001) {
                throw ValidationException::withMessages(['scrap_amount' => 'Scrap adjustment cannot exceed the invoice total.']);
            }
            $method = $data['initial_payment_method'];
            $paidAmount = round((float) ($data['paid_amount'] ?? 0), 0);

            // If this is a walk-in guest invoice, allow cash or bank payment (not credit) with full settlement
            $isGuest = ! $customer && ! $supplier;
            if ($isGuest) {
                if (! in_array($method, ['cash', 'bank'], true)) {
                    $method = 'cash';
                }
                $paidAmount = max(0, round($total - $scrapAmount, 0)); // fully paid
            } else {
                if ($method === 'credit') {
                    $paidAmount = 0;
                } elseif ($paidAmount <= 0) {
                    throw ValidationException::withMessages(['paid_amount' => 'Enter the amount received for a Cash or Bank invoice.']);
                }

                if ($paidAmount > max(0, $total - $scrapAmount) + 0.001) {
                    throw ValidationException::withMessages(['paid_amount' => 'Initial receipt cannot exceed the invoice amount after scrap adjustment.']);
                }
            }

            $previousBalance = $customer ? $this->customerLedgerService->balanceBefore($customer, $data['invoice_date']) : 0;

            if ($supplier) {
                $previousBalance = $this->supplierLedger->balanceBefore($supplier, $data['invoice_date']);
            }

            $sale = Sale::create([
                'supplier_id' => $supplier?->id,
                'customer_id' => $customer ? $customer->id : null,
                'guest_name' => $isGuest ? $guestName : null,
                'guest_mobile' => $isGuest ? $guestMobile : null,
                'vehicle_number' => ! empty($data['vehicle_number']) ? trim((string) $data['vehicle_number']) : null,
                'invoice_date' => $data['invoice_date'],
                'previous_balance_snapshot' => $previousBalance,
                'initial_received_snapshot' => $paidAmount,
                'resulting_balance_snapshot' => round($previousBalance + ($supplier ? -1 : 1) * ($total - $scrapAmount - $paidAmount), 2),
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'scrap_weight_kg' => $scrapWeight,
                'scrap_rate_per_kg' => $scrapRate,
                'scrap_amount' => $scrapAmount,
                'total_amount' => $total,
                'returned_amount' => 0,
                'net_amount' => $total,
                'paid_amount' => $paidAmount,
                'balance_due' => max(0, $total - $paidAmount),
                'payment_status' => ($total - $paidAmount) <= 0 ? 'paid' : 'unpaid',
                'initial_payment_method' => $method,
                'status' => 'active',
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $sale->update(['invoice_number' => 'HT-INV-' . str_pad((string) $sale->id, 6, '0', STR_PAD_LEFT)]);

            foreach ($items as $item) {
                $product = Product::query()->with('company')->findOrFail($item['product_id']);

                if (! $product->is_active) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->model} is inactive and cannot be added to a new invoice.",
                    ]);
                }

                $batteryCodes = $this->extractBatteryCodes($item);

                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $product->id,
                    'company_id_snapshot' => $product->company_id,
                    'company_name_snapshot' => $product->company->name,
                    'product_model_snapshot' => $product->model,
                    'battery_codes' => $batteryCodes,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                    'discount_share' => $item['discount_share'],
                    'net_line_total' => $item['net_line_total'],
                    'returned_quantity' => 0,
                    'returned_amount' => 0,
                ]);

                $this->stockService->move(
                    $product,
                    'out',
                    $item['quantity'],
                    'sale_out',
                    $data['invoice_date'],
                    $sale,
                    (float) $product->purchase_price,
                    'Stock issued against ' . $sale->invoice_number,
                    $userId,
                );
            }

            if ($customer) {
                $this->customerLedgerService->recordSale(
                    $customer,
                    $sale,
                    $total,
                    $data['invoice_date'],
                    $userId,
                );
            }

            if ($scrapWeight > 0 && $scrapAmount > 0) {
                $this->scrapService->createExchangeForSale($sale, $scrapWeight, $scrapRate, $data['invoice_date'], $userId);
            }

            if ($supplier) {
                $this->supplierLedger->recordBatterySale($supplier, $sale, $userId);
                if ($paidAmount > 0) {
                    $receipt = Payment::create([
                        'supplier_id' => $supplier->id,
                        'sale_id' => $sale->id,
                        'payment_type' => 'supplier_receivable_settlement',
                        'method' => $method,
                        'amount' => $paidAmount,
                        'payment_date' => $data['invoice_date'],
                        'reference_no' => $data['payment_reference_no'] ?? null,
                        'notes' => 'Receipt for '.$sale->invoice_number,
                        'status' => 'posted',
                        'created_by' => $userId,
                    ]);
                    $receipt->update(['payment_number' => 'HT-SRS-'.str_pad((string) $receipt->id, 6, '0', STR_PAD_LEFT)]);
                    $this->supplierLedger->recordSupplierReceivableSettlement($supplier, $receipt, $paidAmount, $data['invoice_date'], $userId);
                }
            }

            if ($paidAmount > 0 && $customer) {
                $this->customerReceiptService->create([
                    'customer_id' => $customer->id,
                    'sale_id' => $sale->id,
                    'amount' => $paidAmount,
                    'method' => $method,
                    'payment_date' => $data['invoice_date'],
                    'reference_no' => $data['payment_reference_no'] ?? null,
                    'notes' => 'Initial receipt for ' . $sale->invoice_number,
                ], $userId);
            }

            $this->refreshFinancials($sale);

            return $sale->fresh(['customer', 'items.product.company', 'payments']);
        });
    }

    public function update(Sale $sale, array $data, int $userId): Sale
    {
        return DB::transaction(function () use ($sale, $data, $userId) {
            // Keep lock ordering consistent with receipts/returns: customer -> sale -> products.
            $supplier = $sale->supplier_id ? Supplier::query()->lockForUpdate()->findOrFail($sale->supplier_id) : null;
            $customer = $sale->customer_id === null ? null : Customer::query()->lockForUpdate()->findOrFail($sale->customer_id);
            $sale = Sale::query()->with(['items', 'allReturns'])->lockForUpdate()->findOrFail($sale->id);
            if ((int) $sale->supplier_id !== (int) $supplier?->id || (int) $sale->customer_id !== (int) $customer?->id) {
                throw ValidationException::withMessages(['sale' => 'The invoice buyer changed. Reload and try again.']);
            }
            $originalTransactionDate = $sale->invoice_date->toImmutable();
            $newTransactionDate = CarbonImmutable::parse($data['invoice_date']);
            $stockRecalculateFrom = $newTransactionDate->lt($originalTransactionDate) ? $newTransactionDate : $originalTransactionDate;
            $transactionDateChanged = ! $newTransactionDate->isSameDay($originalTransactionDate);

            if ($sale->status !== 'active') {
                throw ValidationException::withMessages(['sale' => 'Cancelled invoices cannot be edited.']);
            }

            if ($sale->allReturns->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'sale' => 'This invoice has return history (including voided returns). Item quantities/rates can no longer be edited.',
                ]);
            }

            $earliestPaymentDate = $sale->payments()->min('payment_date');
            if ($earliestPaymentDate && CarbonImmutable::parse($data['invoice_date'])->gt(CarbonImmutable::parse($earliestPaymentDate))) {
                throw ValidationException::withMessages([
                    'invoice_date' => 'Invoice date cannot be moved after a receipt already linked to this invoice.',
                ]);
            }

            $items = $this->normalizeItems($data['items']);
            $subtotal = round((float) collect($items)->sum(fn($item) => $item['quantity'] * $item['unit_price']), 0);
            if ($subtotal > 9999999999999.99) {
                throw ValidationException::withMessages(['items' => 'Invoice total is too large. Reduce the quantities or rates.']);
            }
            $discount = round((float) ($data['discount_amount'] ?? 0), 0);

            if ($discount < 0 || $discount > $subtotal) {
                throw ValidationException::withMessages(['discount_amount' => 'Discount cannot exceed the invoice subtotal.']);
            }

            $hasScrapInput = array_key_exists('scrap_weight_kg', $data) || array_key_exists('scrap_rate_per_kg', $data) || array_key_exists('scrap_amount', $data);

            [$scrapWeight, $scrapRate, $scrapAmount] = $this->normalizeScrap($hasScrapInput ? $data : [
                'scrap_weight_kg' => $sale->scrap_weight_kg,
                'scrap_rate_per_kg' => $sale->scrap_rate_per_kg,
                'scrap_amount' => $sale->scrap_amount,
            ]);

            $total = round($subtotal - $discount, 0);
            if ($scrapAmount > $total + 0.001) {
                throw ValidationException::withMessages(['scrap_amount' => 'Scrap adjustment cannot exceed the invoice total.']);
            }

            $guestPaid = max(0, round($total - $scrapAmount, 0));
            if (! $customer && ! $supplier) {
                if ($sale->allPayments()->exists() || ! in_array($sale->initial_payment_method, ['cash', 'bank'], true)) {
                    throw ValidationException::withMessages(['sale' => 'This guest invoice has nonstandard payment history. Reconcile it before editing.']);
                }
                if (($guestPaid !== (float) $sale->initial_received_snapshot || $transactionDateChanged)
                    && ! in_array($data['confirm_guest_settlement'] ?? false, [true, 1, '1', 'on', 'yes'], true)
                ) {
                    throw ValidationException::withMessages(['confirm_guest_settlement' => 'Confirm the corrected guest payment amount and date before saving.']);
                }
            }
            $postedPaid = round((float) $sale->payments()->sum('amount'), 0);
            if ($postedPaid > max(0, $total - $scrapAmount) + 0.001) {
                throw ValidationException::withMessages([
                    'scrap_weight_kg' => 'This correction would make the invoice value after scrap lower than receipts already posted against it. Void or adjust those receipts first.',
                ]);
            }

            $items = $this->allocateDiscount($items, $discount);
            $newByProduct = collect($items)->keyBy('product_id');
            $oldByProduct = $sale->items->keyBy('product_id');
            foreach ($sale->items()->whereHas('claims')->with('claims')->get() as $linkedItem) {
                $proposed = $newByProduct->get($linkedItem->product_id);
                $firstClaimDate = $linkedItem->claims->min('claim_date');
                if (! $proposed || (int) $proposed['quantity'] !== (int) $linkedItem->quantity
                    || $this->extractBatteryCodes($proposed) !== $linkedItem->battery_codes
                    || $newTransactionDate->gt($firstClaimDate)) {
                    throw ValidationException::withMessages(['items' => 'Preserve the sold units and claim dates on invoice lines with warranty history.']);
                }
            }

            $productIds = $newByProduct->keys()->merge($oldByProduct->keys())->unique()->sort()->values();

            foreach ($productIds as $productId) {
                $oldItem = $oldByProduct->get($productId);
                $newItem = $newByProduct->get($productId);
                $oldQty = (int) ($oldItem?->quantity ?? 0);
                $newQty = (int) ($newItem['quantity'] ?? 0);
                $delta = $newQty - $oldQty;

                if ($delta === 0) {
                    continue;
                }

                $product = Product::query()->findOrFail($productId);
                // Increasing the invoice quantity removes more stock; decreasing returns stock.
                $direction = $delta > 0 ? 'out' : 'in';
                $this->stockService->move(
                    $product,
                    $direction,
                    abs($delta),
                    $delta > 0 ? 'sale_edit_out' : 'sale_edit_in',
                    $data['invoice_date'],
                    $sale,
                    (float) $product->purchase_price,
                    'Invoice quantity corrected for ' . $sale->invoice_number,
                    $userId,
                );
            }

            foreach ($sale->items as $existing) {
                if (! $newByProduct->has($existing->product_id)) {
                    $existing->delete();
                }
            }

            foreach ($items as $item) {
                $product = Product::query()->with('company')->findOrFail($item['product_id']);

                if (! $product->is_active && ! $oldByProduct->has($product->id)) {
                    throw ValidationException::withMessages([
                        'items' => "{$product->model} is inactive and cannot be added to this invoice.",
                    ]);
                }

                $batteryCodes = $this->extractBatteryCodes($item);

                SaleItem::updateOrCreate(
                    ['sale_id' => $sale->id, 'product_id' => $product->id],
                    [
                        'company_id_snapshot' => $product->company_id,
                        'company_name_snapshot' => $product->company->name,
                        'product_model_snapshot' => $product->model,
                        'battery_codes' => $batteryCodes,
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'line_total' => $item['line_total'],
                        'discount_share' => $item['discount_share'],
                        'net_line_total' => $item['net_line_total'],
                    ]
                );
            }

            StockMovement::query()
                ->where('reference_type', Sale::class)
                ->where('reference_id', $sale->id)
                ->whereIn('movement_type', ['sale_out', 'sale_edit_out', 'sale_edit_in'])
                ->update(['movement_date' => $data['invoice_date']]);

            $sale->update([
                'vehicle_number' => array_key_exists('vehicle_number', $data)
                    ? (! empty($data['vehicle_number']) ? trim((string) $data['vehicle_number']) : null)
                    : $sale->vehicle_number,
                'invoice_date' => $data['invoice_date'],
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'scrap_weight_kg' => $scrapWeight,
                'scrap_rate_per_kg' => $scrapRate,
                'scrap_amount' => $scrapAmount,
                'total_amount' => $total,
                'net_amount' => max(0, $total - $scrapAmount),
                'notes' => $data['notes'] ?? null,
                'updated_by' => $userId,
            ]);

            if ($transactionDateChanged) {
                foreach ($productIds as $productId) {
                    $this->stockService->recalculateBalances((int) $productId, $stockRecalculateFrom);
                }
            }

            if ($customer) {
                $this->customerLedgerService->recordSale($customer, $sale, $total, $data['invoice_date'], $userId);
            }

            $hasExistingExchange = $sale->scrapTransactions()->where('status', 'posted')->where('transaction_type', 'exchange_in')->exists();
            if ($scrapWeight > 0 || $hasExistingExchange) {
                $this->scrapService->replaceExchangeForSale(
                    $sale,
                    $customer,
                    $scrapWeight,
                    $scrapRate,
                    $newTransactionDate->toDateString(),
                    $userId,
                );
            }

            $previousBalance = $customer ? $this->customerLedgerService->balanceBeforeReference($customer, $data['invoice_date'], $sale) : 0;
            if ($supplier) {
                $entry = $this->supplierLedger->recordBatterySale($supplier, $sale, $userId);
                $previousBalance = (float) $entry->balance_after + (float) $entry->debit;
            }
            $initialReceived = ($customer || $supplier) ? (float) $sale->initial_received_snapshot : $guestPaid;
            $sale->update([
                'previous_balance_snapshot' => $previousBalance,
                'initial_received_snapshot' => $initialReceived,
                'resulting_balance_snapshot' => round($previousBalance + ($supplier ? -1 : 1) * ($total - $scrapAmount - $initialReceived), 2),
            ]);

            $this->refreshFinancials($sale);

            return $sale->fresh(['customer', 'items.product.company', 'payments']);
        });
    }

    public function refreshFinancials(Sale $sale): Sale
    {
        $sale = Sale::query()->findOrFail($sale->id);
        $returned = round((float) $sale->returns()->sum('total_amount'), 0);
        $paid = ($sale->customer_id || $sale->supplier_id)
            ? round((float) $sale->payments()->sum('amount'), 0)
            : ($sale->payments()->exists() ? round((float) $sale->payments()->sum('amount'), 0) : round((float) $sale->initial_received_snapshot, 0));
        $net = max(0, round((float) $sale->total_amount - (float) $sale->scrap_amount - $returned, 0));
        $balance = $sale->status === 'cancelled' ? 0 : max(0, round($net - $paid, 0));

        $status = 'unpaid';
        if ($net <= 0 || $paid >= $net) {
            $status = 'paid';
        } elseif ($paid > 0) {
            $status = 'partial';
        }

        $sale->update([
            'returned_amount' => $returned,
            'net_amount' => $net,
            'paid_amount' => $paid,
            'balance_due' => $balance,
            'payment_status' => $status,
        ]);

        return $sale->fresh();
    }

    /** The agreed whole-rupee amount is authoritative; the displayed rate may be rounded. */
    private function normalizeScrap(array $data): array
    {
        $weight = round((float) ($data['scrap_weight_kg'] ?? 0), 3);
        $rate = round((float) ($data['scrap_rate_per_kg'] ?? 0), 0);
        $amount = round((float) ($data['scrap_amount'] ?? 0), 0);
        if ($amount > 0) {
            if ($weight <= 0) {
                throw ValidationException::withMessages(['scrap_weight_kg' => 'Enter the actual scrap weight for the agreed old-battery value.']);
            }
            $rate = round($amount / $weight, 0);
        } elseif ($weight > 0 && $rate > 0) {
            $amount = round($weight * $rate, 0);
        } elseif ($weight != 0 || $rate != 0 || $amount != 0) {
            throw ValidationException::withMessages(['scrap_weight_kg' => 'Enter both scrap weight and rate, or weight and an agreed value.']);
        }
        if ($weight < 0 || $rate < 0 || $amount < 0 || $rate > 9999999999999 || $amount > 9999999999999 || ($weight > 0 && $amount <= 0)) {
            throw ValidationException::withMessages(['scrap_amount' => 'The scrap amount or rate is outside the supported range.']);
        }
        return [$weight, $rate, $amount];
    }

    private function extractBatteryCodes(array $item): ?array
    {
        $raw = $item['battery_details'] ?? $item['battery_codes'] ?? null;
        if ((int) ($item['quantity'] ?? 0) > 5 || empty($raw) || ! is_array($raw)) {
            return null;
        }

        $units = [];
        $hasAnyVehicle = false;
        $maxUnits = min((int) $item['quantity'], 5);

        for ($i = 0; $i < $maxUnits; $i++) {
            $entry = $raw[$i] ?? null;
            if ($entry === null) {
                continue;
            }
            if (is_array($entry)) {
                $code = trim((string) ($entry['code'] ?? ''));
                $vehicle = trim((string) ($entry['vehicle'] ?? ''));
                if ($code !== '' || $vehicle !== '') {
                    if ($vehicle !== '') {
                        $hasAnyVehicle = true;
                    }
                    $units[] = ['code' => $code, 'vehicle' => $vehicle];
                }
            } else {
                $code = trim((string) $entry);
                if ($code !== '') {
                    $units[] = ['code' => $code, 'vehicle' => ''];
                }
            }
        }

        if (empty($units)) {
            return null;
        }

        if (! $hasAnyVehicle) {
            return array_map(fn($u) => $u['code'], $units);
        }

        return $units;
    }

    private function normalizeItems(array $items): array
    {
        return collect($items)
            ->map(fn($item) => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
                'unit_price' => round((float) $item['unit_price'], 0),
                'battery_codes' => $item['battery_codes'] ?? ($item['battery_details'] ?? null),
            ])
            ->sortBy('product_id')
            ->values()
            ->all();
    }

    /**
     * Allocate the invoice-level discount in whole rupees so the sum of
     * net_line_total always equals the whole-rupee invoice total exactly.
     */
    private function allocateDiscount(array $items, float $discount): array
    {
        $lineAmounts = array_map(
            fn($item) => (int) round($item['quantity'] * $item['unit_price']),
            $items
        );
        $subtotal = array_sum($lineAmounts);
        $discountAmount = (int) round($discount);
        $remainingDiscount = $discountAmount;
        $lastIndex = count($items) - 1;

        foreach ($items as $index => &$item) {
            $share = 0;
            if ($discountAmount > 0 && $subtotal > 0) {
                $share = $index === $lastIndex
                    ? $remainingDiscount
                    : min($remainingDiscount, (int) round($discountAmount * ($lineAmounts[$index] / $subtotal)));
            }

            $remainingDiscount -= $share;
            $item['line_total'] = $lineAmounts[$index];
            $item['discount_share'] = $share;
            $item['net_line_total'] = $lineAmounts[$index] - $share;
        }
        unset($item);

        return $items;
    }
}
