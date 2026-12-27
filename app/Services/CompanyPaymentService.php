<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\Payment;
use App\Models\Purchase;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyPaymentService
{
    public function __construct(
        private readonly CompanyLedgerService $companyLedgerService,
        private readonly PurchaseService $purchaseService,
    ) {}

    public function create(array $data, int $userId): Payment
    {
        return DB::transaction(function () use ($data, $userId) {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $purchase = null;
            $invoice = null;

            if (! empty($data['company_invoice_id'])) {
                $invoice = CompanyInvoice::query()->lockForUpdate()->findOrFail($data['company_invoice_id']);
                if (! empty($data['purchase_id']) || (int) $invoice->company_id !== (int) $company->id || $invoice->status !== 'posted') {
                    throw ValidationException::withMessages(['company_invoice_id' => 'Choose one posted invoice for the selected company.']);
                }
                if (CarbonImmutable::parse($data['payment_date'])->startOfDay()->lt($invoice->invoice_date)) {
                    throw ValidationException::withMessages(['payment_date' => 'Payment date cannot be before the invoice date.']);
                }
                if ((float) $data['amount'] > $invoice->balance_due) {
                    throw ValidationException::withMessages(['amount' => 'Payment exceeds the remaining balance of the invoice.']);
                }
            }

            if (! empty($data['purchase_id'])) {
                $purchase = Purchase::query()->lockForUpdate()->findOrFail($data['purchase_id']);

                if ((int) $purchase->company_id !== (int) $company->id) {
                    throw ValidationException::withMessages(['purchase_id' => 'The selected battery purchase does not belong to this company.']);
                }

                if ($purchase->isCompanyReceipt() || $purchase->status !== 'active') {
                    throw ValidationException::withMessages(['purchase_id' => 'Choose an active billed purchase or a posted company invoice.']);
                }

                $paymentDate = CarbonImmutable::parse($data['payment_date'])->startOfDay();
                if ($paymentDate->lt($purchase->purchase_date->toImmutable()->startOfDay())) {
                    throw ValidationException::withMessages(['payment_date' => 'Payment date cannot be before the selected purchase date.']);
                }

                $this->purchaseService->refreshFinancials($purchase);
                $purchase->refresh();
                $available = max(0, (float) $purchase->balance_due);
                if ((float) $data['amount'] > $available + 0.001) {
                    throw ValidationException::withMessages(['amount' => 'Payment exceeds the remaining balance of the selected battery purchase.']);
                }
            }

            $payment = Payment::create([
                'payment_type' => 'company_payment',
                'company_id' => $company->id,
                'purchase_id' => $purchase?->id,
                'company_invoice_id' => $invoice?->id,
                'amount' => round((float) $data['amount'], 0),
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $payment->update(['payment_number' => 'HT-PAY-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

            $this->companyLedgerService->recordPayment(
                $company,
                $payment,
                (float) $payment->amount,
                $data['payment_date'],
                $userId,
            );

            if ($purchase) {
                $this->purchaseService->refreshFinancials($purchase);
            }

            return $payment->fresh(['company', 'purchase', 'companyInvoice']);
        });
    }
}
