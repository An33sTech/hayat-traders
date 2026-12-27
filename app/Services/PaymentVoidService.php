<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\CompanyLedgerEntry;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\GeneralPurchase;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentVoidService
{
    public function __construct(
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly SupplierLedgerService $supplierLedgerService,
        private readonly CompanyLedgerService $companyLedgerService,
        private readonly SalesService $salesService,
        private readonly PurchaseService $purchaseService,
    ) {}

    public function voidCustomerReceipt(Payment $payment, string $reason, int $userId): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $userId) {
            if ($payment->payment_type !== 'customer_receipt') {
                throw ValidationException::withMessages([
                    'payment' => 'Only customer receipts can be voided from this action.',
                ]);
            }

            // Keep the global financial lock order predictable: party -> document -> payment.
            // Route model binding has already loaded immutable ownership ids for this payment.
            $customer = Customer::withTrashed()->lockForUpdate()->findOrFail($payment->customer_id);
            $sale = $payment->sale_id
                ? Sale::query()->lockForUpdate()->findOrFail($payment->sale_id)
                : null;
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'posted') {
                throw ValidationException::withMessages([
                    'payment' => 'This customer receipt has already been voided.',
                ]);
            }

            if ((int) $payment->customer_id !== (int) $customer->id
                || (int) ($payment->sale_id ?? 0) !== (int) ($sale?->id ?? 0)) {
                throw ValidationException::withMessages([
                    'payment' => 'This receipt changed while it was being voided. Reload and try again.',
                ]);
            }

            $this->assertCustomerReceiptLedgerIsIntact($payment);

            $payment->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ]);

            $this->customerLedgerService->recordCustomerReceiptVoid(
                $customer,
                $payment,
                (float) $payment->amount,
                now()->toDateTimeString(),
                $userId,
                'Void reversal of customer receipt '.$payment->payment_number,
            );

            if ($sale) {
                // Only the receipt entered as part of invoice creation belongs to
                // the immutable issue-time balance snapshot. If that original
                // receipt itself is voided as a correction, correct the snapshot;
                // later receipts never rewrite it.
                if ($payment->notes === 'Initial receipt for '.$sale->invoice_number
                    && abs((float) $sale->initial_received_snapshot - (float) $payment->amount) <= 0.001) {
                    $sale->update([
                        'initial_received_snapshot' => 0,
                        'resulting_balance_snapshot' => round(
                            (float) $sale->previous_balance_snapshot
                            + (float) $sale->total_amount
                            - (float) $sale->scrap_amount,
                            2,
                        ),
                    ]);
                }

                $this->salesService->refreshFinancials($sale);
            }

            return $payment->fresh(['customer', 'sale', 'creator', 'voider']);
        });
    }

    public function voidSupplierPayment(Payment $payment, string $reason, int $userId): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $userId) {
            if (! in_array($payment->payment_type, ['supplier_payment', 'supplier_general_payment'], true)) {
                throw ValidationException::withMessages([
                    'payment' => 'Only supplier payments can be voided from this action.',
                ]);
            }

            // Keep the global financial lock order predictable: party -> document -> payment.
            $supplier = Supplier::withTrashed()->lockForUpdate()->findOrFail($payment->supplier_id);
            $purchase = $payment->purchase_id
                ? Purchase::query()->lockForUpdate()->findOrFail($payment->purchase_id)
                : null;
            $generalPurchase = $payment->general_purchase_id
                ? GeneralPurchase::query()->lockForUpdate()->findOrFail($payment->general_purchase_id)
                : null;
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'posted') {
                throw ValidationException::withMessages([
                    'payment' => 'This supplier payment has already been voided.',
                ]);
            }

            if ((int) $payment->supplier_id !== (int) $supplier->id
                || (int) ($payment->purchase_id ?? 0) !== (int) ($purchase?->id ?? 0)
                || (int) ($payment->general_purchase_id ?? 0) !== (int) ($generalPurchase?->id ?? 0)) {
                throw ValidationException::withMessages([
                    'payment' => 'This supplier payment changed while it was being voided. Reload and try again.',
                ]);
            }

            $this->assertSupplierPaymentLedgerIsIntact($payment);

            $payment->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ]);

            $this->supplierLedgerService->recordSupplierPaymentVoid(
                $supplier,
                $payment,
                (float) $payment->amount,
                now()->toDateTimeString(),
                $userId,
                'Void reversal of supplier payment '.$payment->payment_number,
            );

            if ($purchase) {
                $this->purchaseService->refreshFinancials($purchase);
            }

            if ($generalPurchase) {
                $this->refreshGeneralPurchaseFinancials($generalPurchase);
            }

            return $payment->fresh(['supplier', 'purchase', 'generalPurchase', 'creator', 'voider']);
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

    private function assertCustomerReceiptLedgerIsIntact(Payment $payment): void
    {
        $entries = CustomerLedgerEntry::query()
            ->where('customer_id', $payment->customer_id)
            ->where('entry_type', 'customer_receipt')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = CustomerLedgerEntry::query()
            ->where('customer_id', $payment->customer_id)
            ->where('entry_type', 'customer_receipt_void')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->debit) > 0.001
            || abs((float) $entry->credit - (float) $payment->amount) > 0.001) {
            throw ValidationException::withMessages([
                'payment' => 'This receipt cannot be voided safely because its original customer ledger entry is missing, duplicated, or does not match the receipt amount.',
            ]);
        }
    }

    private function assertSupplierPaymentLedgerIsIntact(Payment $payment): void
    {
        $entries = SupplierLedgerEntry::query()
            ->where('supplier_id', $payment->supplier_id)
            ->where('entry_type', 'supplier_payment')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = SupplierLedgerEntry::query()
            ->where('supplier_id', $payment->supplier_id)
            ->where('entry_type', 'supplier_payment_void')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->credit) > 0.001
            || abs((float) $entry->debit - (float) $payment->amount) > 0.001) {
            throw ValidationException::withMessages([
                'payment' => 'This supplier payment cannot be voided safely because its original supplier ledger entry is missing, duplicated, or does not match the payment amount.',
            ]);
        }
    }

    public function voidCompanyPayment(Payment $payment, string $reason, int $userId): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $userId) {
            if ($payment->payment_type !== 'company_payment') {
                throw ValidationException::withMessages([
                    'payment' => 'Only company payments can be voided from this action.',
                ]);
            }

            $companyId = $payment->company_id ?? $payment->purchase?->company_id;
            $company = Company::withTrashed()->lockForUpdate()->findOrFail($companyId);
            $purchase = $payment->purchase_id ? Purchase::query()->lockForUpdate()->findOrFail($payment->purchase_id) : null;
            $invoice = $payment->company_invoice_id ? CompanyInvoice::query()->lockForUpdate()->findOrFail($payment->company_invoice_id) : null;
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== 'posted') {
                throw ValidationException::withMessages([
                    'payment' => 'This company payment has already been voided.',
                ]);
            }

            if ((int) ($payment->company_id ?? $purchase?->company_id ?? 0) !== (int) $company->id
                || (int) ($payment->purchase_id ?? 0) !== (int) ($purchase?->id ?? 0)
                || (int) $payment->company_invoice_id !== (int) $invoice?->id) {
                throw ValidationException::withMessages([
                    'payment' => 'This company payment changed while it was being voided. Reload and try again.',
                ]);
            }

            $this->assertCompanyPaymentLedgerIsIntact($payment, $company->id);

            $payment->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ]);

            $this->companyLedgerService->recordCompanyPaymentVoid(
                $company,
                $payment,
                (float) $payment->amount,
                now()->toDateTimeString(),
                $userId,
                'Void reversal of company payment '.$payment->payment_number,
            );

            if ($purchase) {
                $this->purchaseService->refreshFinancials($purchase);
            }

            return $payment->fresh(['company', 'purchase.company', 'companyInvoice', 'creator', 'voider']);
        });
    }

    private function assertCompanyPaymentLedgerIsIntact(Payment $payment, int $companyId): void
    {
        $entries = CompanyLedgerEntry::query()
            ->where('company_id', $companyId)
            ->where('entry_type', 'company_payment')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = CompanyLedgerEntry::query()
            ->where('company_id', $companyId)
            ->where('entry_type', 'company_payment_void')
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->exists();

        if ($entries->count() !== 1
            || ! $entry
            || $reversalExists
            || abs((float) $entry->credit) > 0.001
            || abs((float) $entry->debit - (float) $payment->amount) > 0.001) {
            throw ValidationException::withMessages([
                'payment' => 'This company payment cannot be voided safely because its original company ledger entry is missing, duplicated, or does not match the payment amount.',
            ]);
        }
    }
}
