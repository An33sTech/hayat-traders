<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Supplier;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierReceivableSettlementService
{
    public function __construct(private readonly SupplierLedgerService $supplierLedgerService) {}

    public function create(array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($data, $userId) {
            // Supplier row locking serializes settlements with other supplier-ledger
            // operations and prevents the same receivable being collected twice.
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($data['supplier_id']);
            $amount = round((float) $data['amount'], 0);

            $currentBalance = round($this->supplierLedgerService->currentBalance($supplier), 0);
            $currentReceivable = max(0, -$currentBalance);

            if ($currentReceivable <= 0) {
                throw ValidationException::withMessages([
                    'supplier_id' => 'This supplier does not currently owe Hayat Traders any receivable balance.',
                ]);
            }

            // A back-dated collection is valid only if the supplier already owed us
            // money on that date. This prevents cash/bank receipts being posted before
            // the receivable existed.
            $balanceOnDate = round($this->supplierLedgerService->balanceBefore($supplier, $data['payment_date']), 0);
            $receivableOnDate = max(0, -$balanceOnDate);
            $available = round(min($currentReceivable, $receivableOnDate), 0);

            if ($available <= 0) {
                throw ValidationException::withMessages([
                    'payment_date' => 'The supplier did not have an available receivable balance on the selected settlement date.',
                ]);
            }

            if ($amount > $available + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => 'Settlement exceeds the available supplier receivable (Rs. '.number_format($available, 0).').',
                ]);
            }

            $payment = Payment::create([
                'payment_type' => 'supplier_receivable_settlement',
                'supplier_id' => $supplier->id,
                'amount' => $amount,
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $payment->update([
                'payment_number' => 'HT-SRS-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
            ]);

            // Supplier ledger convention: balance = credit - debit. A supplier
            // receivable is negative, so receiving money posts a credit and brings
            // the balance back toward zero.
            $this->supplierLedgerService->recordSupplierReceivableSettlement(
                $supplier,
                $payment,
                (float) $payment->amount,
                $data['payment_date'],
                $userId,
            );

            return $payment->fresh(['supplier', 'creator']);
        });
    }
}
