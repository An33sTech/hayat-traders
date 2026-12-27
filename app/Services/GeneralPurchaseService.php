<?php

namespace App\Services;

use App\Models\GeneralPurchase;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GeneralPurchaseService
{
    public function __construct(
        private readonly SupplierLedgerService $supplierLedgerService,
        private readonly SupplierPaymentService $supplierPaymentService,
    ) {}

    public function create(array $data, int $userId): GeneralPurchase
    {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id']);
            if (! $supplier->is_active) {
                throw ValidationException::withMessages(['supplier_id' => 'The selected supplier is inactive.']);
            }

            $amount = round((float) $data['amount'], 0);
            $paid = $data['initial_payment_method'] === 'credit' ? 0 : round((float) ($data['paid_amount'] ?? 0), 0);
            if ($data['initial_payment_method'] !== 'credit' && $paid <= 0) {
                throw ValidationException::withMessages(['paid_amount' => 'Enter the amount paid for a Cash or Bank purchase.']);
            }
            if ($paid > $amount) {
                throw ValidationException::withMessages(['paid_amount' => 'Initial payment cannot exceed the purchase amount.']);
            }

            $purchase = GeneralPurchase::create([
                'supplier_id' => $supplier->id,
                'purchase_date' => $data['purchase_date'],
                'description' => trim($data['description']),
                'amount' => $amount,
                'paid_amount' => 0,
                'balance_due' => $amount,
                'payment_status' => 'unpaid',
                'initial_payment_method' => $data['initial_payment_method'],
                'status' => 'active',
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);
            $purchase->update(['purchase_number' => 'HT-GP-'.str_pad((string) $purchase->id, 6, '0', STR_PAD_LEFT)]);

            $this->supplierLedgerService->recordGeneralPurchase($supplier, $purchase, $amount, $data['purchase_date'], $userId);
            if ($paid > 0) {
                $this->supplierPaymentService->create([
                    'supplier_id' => $supplier->id,
                    'general_purchase_id' => $purchase->id,
                    'amount' => $paid,
                    'method' => $data['initial_payment_method'],
                    'payment_date' => $data['purchase_date'],
                    'reference_no' => $data['payment_reference_no'] ?? null,
                    'notes' => 'Initial payment for '.$purchase->purchase_number,
                ], $userId, true);
            }

            return $purchase->fresh(['supplier', 'payments']);
        });
    }
}
