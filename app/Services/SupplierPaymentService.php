<?php

namespace App\Services;

use App\Models\GeneralPurchase;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Supplier;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierPaymentService
{
    public function __construct(
        private readonly SupplierLedgerService $supplierLedgerService,
        private readonly PurchaseService $purchaseService,
    ) {}

    public function create(array $data, int $userId, bool $allowInitialPurchasePayment = false): Payment
    {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id']);
            $generalPurchase = null;
            $purchase = null;

            if (! empty($data['purchase_id'])) {
                $purchase = Purchase::query()->lockForUpdate()->findOrFail($data['purchase_id']);
                if (! empty($data['general_purchase_id']) || (int) $purchase->supplier_id !== (int) $supplier->id || $purchase->status !== 'active') {
                    throw ValidationException::withMessages(['purchase_id' => 'Choose one open battery purchase for the selected supplier.']);
                }
                if (CarbonImmutable::parse($data['payment_date'])->startOfDay()->lt($purchase->purchase_date)) {
                    throw ValidationException::withMessages(['payment_date' => 'Payment date cannot be before the purchase date.']);
                }
                $purchase = $this->purchaseService->refreshFinancials($purchase);
                if ((float) $data['amount'] > (float) $purchase->balance_due) {
                    throw ValidationException::withMessages(['amount' => 'Payment exceeds the remaining balance of the battery purchase.']);
                }
            }

            if (! empty($data['general_purchase_id'])) {
                $generalPurchase = GeneralPurchase::query()->lockForUpdate()->findOrFail($data['general_purchase_id']);

                if ((int) $generalPurchase->supplier_id !== (int) $supplier->id) {
                    throw ValidationException::withMessages(['general_purchase_id' => 'The selected purchase does not belong to this supplier.']);
                }

                if ($generalPurchase->status !== 'active') {
                    throw ValidationException::withMessages(['general_purchase_id' => 'Payments cannot be linked to a cancelled purchase.']);
                }

                $paymentDate = CarbonImmutable::parse($data['payment_date'])->startOfDay();
                if ($paymentDate->lt($generalPurchase->purchase_date->toImmutable()->startOfDay())) {
                    throw ValidationException::withMessages(['payment_date' => 'Payment date cannot be before the selected purchase date.']);
                }

                $alreadyPaid = (float) $generalPurchase->payments()->sum('amount');
                $available = max(0, (float) $generalPurchase->amount - $alreadyPaid);
                if ((float) $data['amount'] > $available + 0.001) {
                    throw ValidationException::withMessages(['amount' => 'Payment exceeds the remaining balance of the selected general purchase.']);
                }
            }

            if (! $purchase && ! $generalPurchase) {
                AdvanceConfirmation::check($data, (float) $supplier->current_balance_cached);
            }

            $payment = Payment::create([
                'payment_type' => $generalPurchase ? 'supplier_general_payment' : 'supplier_payment',
                'supplier_id' => $supplier->id,
                'general_purchase_id' => $generalPurchase?->id,
                'purchase_id' => $purchase?->id,
                'amount' => round((float) $data['amount'], 0),
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $payment->update(['payment_number' => 'HT-PAY-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

            $this->supplierLedgerService->recordSupplierPayment(
                $supplier,
                $payment,
                (float) $payment->amount,
                $data['payment_date'],
                $userId,
            );

            if ($generalPurchase) {
                $this->refreshGeneralPurchaseFinancials($generalPurchase);
            }

            if ($purchase) {
                $this->purchaseService->refreshFinancials($purchase);
            }

            return $payment->fresh(['supplier', 'generalPurchase', 'purchase']);
        });
    }

    private function refreshGeneralPurchaseFinancials(GeneralPurchase $purchase): void
    {
        $paid = round((float) $purchase->payments()->sum('amount'), 0);
        $amount = round((float) $purchase->amount, 0);
        $purchase->update([
            'paid_amount' => $paid,
            'balance_due' => max(0, $amount - $paid),
            'payment_status' => $paid >= $amount ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'),
        ]);
    }
}
