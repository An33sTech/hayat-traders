<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerCreditSettlementService
{
    public function __construct(private readonly CustomerLedgerService $customerLedgerService) {}

    public function create(array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($data, $userId) {
            // Customer row locking keeps settlements serialized with all other
            // customer-ledger operations, preventing two users paying the same credit.
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);
            $amount = round((float) $data['amount'], 0);

            $currentBalance = round($this->customerLedgerService->currentBalance($customer), 0);
            $currentCredit = max(0, -$currentBalance);

            if ($currentCredit <= 0) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer does not currently have a credit balance to settle.',
                ]);
            }

            // A back-dated settlement must also have been supported by credit on
            // that date. This prevents a payout being posted before the liability existed.
            $balanceOnDate = round($this->customerLedgerService->balanceBefore($customer, $data['payment_date']), 0);
            $creditOnDate = max(0, -$balanceOnDate);
            $available = round(min($currentCredit, $creditOnDate), 0);

            if ($available <= 0) {
                throw ValidationException::withMessages([
                    'payment_date' => 'The customer did not have an available credit balance on the selected settlement date.',
                ]);
            }

            if ($amount > $available + 0.001) {
                throw ValidationException::withMessages([
                    'amount' => 'Settlement exceeds the available customer credit (Rs. '.number_format($available, 0).').',
                ]);
            }

            $payment = Payment::create([
                'payment_type' => 'customer_credit_settlement',
                'customer_id' => $customer->id,
                'amount' => $amount,
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $payment->update([
                'payment_number' => 'HT-CST-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT),
            ]);

            // Customer ledger convention: debit increases the customer balance.
            // A credit balance is negative, so this debit reduces the amount we owe.
            $this->customerLedgerService->recordCustomerCreditSettlement(
                $customer,
                $payment,
                (float) $payment->amount,
                $data['payment_date'],
                $userId,
            );

            return $payment->fresh(['customer', 'creator']);
        });
    }
}
