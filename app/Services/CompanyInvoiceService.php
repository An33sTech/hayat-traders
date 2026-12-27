<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\CompanyLedgerEntry;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyInvoiceService
{
    public function __construct(
        private readonly CompanyLedgerService $ledger,
        private readonly CompanyIncentiveService $incentives,
    ) {}

    public function post(array $data, int $userId): CompanyInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            $receipt = Purchase::query()->with('items')->lockForUpdate()->findOrFail($data['purchase_id']);

            if (! $receipt->isCompanyReceipt() || $receipt->status !== 'active' || (int) $receipt->company_id !== (int) $company->id) {
                throw ValidationException::withMessages(['purchase_id' => 'Choose an active stock receipt for the selected company.']);
            }
            if ($receipt->postedInvoice()->exists() || $receipt->items->sum('returnable_quantity') <= 0) {
                throw ValidationException::withMessages(['purchase_id' => 'This receipt has already been invoiced or has no remaining units.']);
            }

            $date = CarbonImmutable::parse($data['invoice_date'])->startOfDay();
            if ($date->lt($receipt->purchase_date)
                || $receipt->returns()->whereDate('return_date', '>', $date->toDateString())->exists()) {
                throw ValidationException::withMessages(['invoice_date' => 'The invoice date must be on or after the receipt and any returns already recorded for it.']);
            }

            if (CompanyInvoice::query()->where('company_id', $company->id)
                ->where('company_reference', $data['company_reference'])->where('status', 'posted')->exists()) {
                throw ValidationException::withMessages(['company_reference' => 'This company invoice reference has already been posted.']);
            }

            if (isset($data['gross_amount'], $data['adjustment_percent'])) {
                $calculated = round((float) $data['gross_amount'] * (1 + (float) $data['adjustment_percent'] / 100), 0);
                if ($calculated !== (float) $data['total_amount']) {
                    throw ValidationException::withMessages(['total_amount' => 'The final total must match the gross amount after the percentage adjustment.']);
                }
            }

            $policies = $this->incentives->lockPurchasePolicies($company->id, $date, checkPostedCredits: false);
            $invoice = CompanyInvoice::create([
                'company_id' => $company->id,
                'purchase_id' => $receipt->id,
                'company_reference' => $data['company_reference'],
                'invoice_date' => $data['invoice_date'],
                'total_amount' => $data['total_amount'],
                'gross_amount' => $data['gross_amount'] ?? null,
                'adjustment_percent' => $data['adjustment_percent'] ?? null,
                'amount_breakdown' => $data['amount_breakdown'] ?? null,
                'billed_items' => $receipt->items->filter(fn ($item) => $item->returnable_quantity > 0)
                    ->map(fn ($item) => ['model' => $item->product_model_snapshot, 'quantity' => $item->returnable_quantity])
                    ->values()->all(),
                'status' => 'posted',
                'created_by' => $userId,
            ]);
            $invoice->update(['invoice_number' => 'HT-CINV-'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT)]);

            $this->ledger->upsertReferenceEntry($company, 'company_invoice', $invoice, 0, (float) $invoice->total_amount,
                $data['invoice_date'], $userId, 'Company invoice '.$invoice->invoice_number);
            $this->incentives->refreshPurchasePolicies($policies);

            return $invoice;
        });
    }

    public function postReturnCredit(CompanyInvoice $invoice, PurchaseReturn $return, array $data, int $userId): PurchaseReturn
    {
        return DB::transaction(function () use ($invoice, $return, $data, $userId) {
            $company = Company::withTrashed()->lockForUpdate()->findOrFail($invoice->company_id);
            Purchase::query()->lockForUpdate()->findOrFail($invoice->purchase_id);
            $invoice = CompanyInvoice::query()->lockForUpdate()->findOrFail($invoice->id);
            $return = PurchaseReturn::query()->lockForUpdate()->findOrFail($return->id);

            if ($invoice->status !== 'posted' || $return->status !== 'posted' || (int) $return->company_invoice_id !== (int) $invoice->id || $return->credit_date) {
                throw ValidationException::withMessages(['credit' => 'Choose a posted, uncredited stock return linked to this invoice.']);
            }
            $date = CarbonImmutable::parse($data['credit_date'])->startOfDay();
            if ($date->lt($return->return_date) || $date->lt($invoice->invoice_date)) {
                throw ValidationException::withMessages(['credit_date' => 'The credit date must be on or after the invoice and return dates.']);
            }
            if ((float) $data['credit_amount'] > (float) $invoice->total_amount - $invoice->credited_amount) {
                throw ValidationException::withMessages(['credit_amount' => 'Total credits cannot exceed the invoice amount.']);
            }

            $policies = $this->incentives->lockPurchasePolicies($company->id, $date);
            $return->update([
                'total_amount' => $data['credit_amount'],
                'credit_date' => $data['credit_date'],
                'credit_reference' => $data['credit_reference'],
            ]);
            $this->ledger->recordPurchaseReturn($company, $return, (float) $return->total_amount, $data['credit_date'], $userId);
            $this->incentives->refreshPurchasePolicies($policies);

            return $return;
        });
    }

    public function void(CompanyInvoice $invoice, string $reason, int $userId): CompanyInvoice
    {
        return DB::transaction(function () use ($invoice, $reason, $userId) {
            $company = Company::withTrashed()->lockForUpdate()->findOrFail($invoice->company_id);
            Purchase::query()->lockForUpdate()->findOrFail($invoice->purchase_id);
            $invoice = CompanyInvoice::query()->lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== 'posted' || $invoice->payments()->exists() || $invoice->credits()->exists()) {
                throw ValidationException::withMessages(['invoice' => 'Only posted invoices without active payments or credited returns can be reversed.']);
            }

            $entries = CompanyLedgerEntry::query()->where('company_id', $company->id)
                ->where('reference_type', CompanyInvoice::class)->where('reference_id', $invoice->id)
                ->whereIn('entry_type', ['company_invoice', 'company_invoice_void'])->get();
            $entry = $entries->first();
            if ($entries->count() !== 1 || $entry->entry_type !== 'company_invoice'
                || (float) $entry->debit !== 0.0 || (float) $entry->credit !== (float) $invoice->total_amount) {
                throw ValidationException::withMessages(['invoice' => 'The company ledger entry does not match this invoice.']);
            }

            $policies = $this->incentives->lockPurchasePolicies($company->id, $invoice->invoice_date->toImmutable());
            $this->ledger->upsertReferenceEntry($company, 'company_invoice_void', $invoice, (float) $invoice->total_amount, 0,
                now()->toDateString(), $userId, 'Reversal of '.$invoice->invoice_number);
            $invoice->update(['status' => 'voided', 'voided_at' => now(), 'voided_by' => $userId, 'void_reason' => trim($reason)]);
            $this->incentives->refreshPurchasePolicies($policies);

            return $invoice;
        });
    }
}
