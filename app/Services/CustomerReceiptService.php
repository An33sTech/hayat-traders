<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerReceiptService
{
    public function __construct(private readonly CustomerLedgerService $customerLedgerService) {}

    public function create(array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($data, $userId) {
            $customer = Customer::query()->lockForUpdate()->findOrFail($data['customer_id']);

            $sale = null;
            $amount = round((float) $data['amount'], 0);

            if (! empty($data['sale_id'])) {
                $sale = Sale::query()->lockForUpdate()->findOrFail($data['sale_id']);

                if ((int) $sale->customer_id !== (int) $customer->id) {
                    throw ValidationException::withMessages(['sale_id' => 'The selected invoice does not belong to this customer.']);
                }

                if ($sale->status !== 'active') {
                    throw ValidationException::withMessages(['sale_id' => 'Receipts cannot be linked to a cancelled invoice.']);
                }

                $paymentDate = CarbonImmutable::parse($data['payment_date'])->startOfDay();
                if ($paymentDate->lt($sale->invoice_date->toImmutable()->startOfDay())) {
                    throw ValidationException::withMessages([
                        'payment_date' => 'Receipt date cannot be before the selected invoice date.',
                    ]);
                }

                $alreadyPaid = (float) $sale->payments()->sum('amount');
                $currentNet = max(0, (float) $sale->total_amount - (float) $sale->scrap_amount - (float) $sale->returns()->sum('total_amount'));
                $available = max(0, $currentNet - $alreadyPaid);

                if ($amount > $available + 0.001) {
                    throw ValidationException::withMessages([
                        'amount' => 'Receipt exceeds the remaining balance of the selected invoice (Rs. '.number_format($available, 0).').',
                    ]);
                }
            } else {
                $currentReceivable = max(0, $this->customerLedgerService->currentBalance($customer));
                if ($amount > $currentReceivable + 0.001) {
                    throw ValidationException::withMessages([
                        'amount' => 'Receipt exceeds the current customer receivable (Rs. '.number_format($currentReceivable, 0).').',
                    ]);
                }
            }

            $payment = Payment::create([
                'payment_type' => 'customer_receipt',
                'customer_id' => $customer->id,
                'sale_id' => $sale?->id,
                'amount' => $amount,
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $payment->update(['payment_number' => 'HT-RCP-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

            $this->customerLedgerService->recordCustomerReceipt(
                $customer,
                $payment,
                (float) $payment->amount,
                $data['payment_date'],
                $userId,
            );

            if ($sale) {
                $this->refreshSaleFinancials($sale);
            }

            return $payment->fresh(['customer', 'sale']);
        });
    }

    private function refreshSaleFinancials(Sale $sale): void
    {
        $returned = round((float) $sale->returns()->sum('total_amount'), 0);
        $paid = round((float) $sale->payments()->sum('amount'), 0);
        $net = max(0, round((float) $sale->total_amount - (float) $sale->scrap_amount - $returned, 0));
        $balance = max(0, round($net - $paid, 0));
        $status = $net <= 0 || $paid >= $net ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid');

        $sale->update([
            'returned_amount' => $returned,
            'net_amount' => $net,
            'paid_amount' => $paid,
            'balance_due' => $balance,
            'payment_status' => $status,
        ]);
    }
}
