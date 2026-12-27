<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CompanyLedgerService
{
    public function syncOpeningBalance(Company $company, ?int $userId = null): void
    {
        DB::transaction(function () use ($company, $userId) {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            $amount = (float) $company->opening_balance;

            if ($amount <= 0) {
                CompanyLedgerEntry::query()->where('company_id', $company->id)->where('entry_type', 'opening')->delete();
                $this->recalculate($company);

                return;
            }

            $credit = $company->opening_balance_type === 'payable' ? $amount : 0;
            $debit = $company->opening_balance_type === 'receivable' ? $amount : 0;

            CompanyLedgerEntry::updateOrCreate(
                ['company_id' => $company->id, 'entry_type' => 'opening'],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance_after' => $credit - $debit,
                    'entry_date' => ($company->created_at ?? now())->copy()->startOfDay(),
                    'user_id' => $userId,
                    'note' => 'Opening balance',
                ]
            );

            $this->recalculate($company);
        });
    }

    public function currentBalance(Company $company): float
    {
        return round((float) (Company::query()->withTrashed()->whereKey($company->id)->value('current_balance_cached') ?? 0), 0);
    }

    public function recordBatteryPurchase(Company $company, Model $purchase, float $amount, string $date, ?int $userId = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'battery_purchase', $purchase, 0, $amount, $date, $userId, 'Battery purchase '.$purchase->getAttribute('purchase_number'));
    }

    public function recordPurchaseReturn(Company $company, Model $purchaseReturn, float $amount, string $date, ?int $userId = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'purchase_return', $purchaseReturn, $amount, 0, $date, $userId, 'Battery purchase return '.$purchaseReturn->getAttribute('return_number'));
    }

    public function recordPayment(Company $company, Model $payment, float $amount, string $date, ?int $userId = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'company_payment', $payment, $amount, 0, $date, $userId, 'Company payment '.$payment->getAttribute('payment_number'));
    }

    public function recordCompanyPaymentVoid(Company $company, Model $payment, float $amount, string $date, ?int $userId = null, ?string $note = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'company_payment_void', $payment, 0, $amount, $date, $userId, $note ?? 'Company payment reversed');
    }

    public function recordIncentiveCredit(Company $company, Model $credit, float $amount, string $date, ?int $userId = null, ?string $note = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'incentive_credit', $credit, $amount, 0, $date, $userId, $note ?? 'Incentive credit');
    }

    public function recordClaimCredit(Company $company, Model $claim, float $amount, string $date, ?int $userId = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'claim_credit', $claim, $amount, 0, $date, $userId, 'Accepted claim credit');
    }

    public function recordClaimCharge(Company $company, Model $claim, float $amount, string $date, ?int $userId = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'claim_charge', $claim, 0, $amount, $date, $userId, 'Claim charge');
    }

    public function recordAdjustment(Company $company, Model $adjustment, float $debit, float $credit, string $date, ?int $userId = null, ?string $note = null): CompanyLedgerEntry
    {
        return $this->upsertReferenceEntry($company, 'account_adjustment', $adjustment, $debit, $credit, $date, $userId, $note ?? 'Company account adjustment');
    }

    public function upsertReferenceEntry(Company $company, string $type, Model $reference, float $debit, float $credit, string $date, ?int $userId, ?string $note): CompanyLedgerEntry
    {
        return DB::transaction(function () use ($company, $type, $reference, $debit, $credit, $date, $userId, $note) {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            $existing = CompanyLedgerEntry::query()->where('company_id', $company->id)->where('entry_type', $type)->where('reference_type', $reference::class)->where('reference_id', $reference->getKey())->lockForUpdate()->first();
            $entry = CompanyLedgerEntry::updateOrCreate(
                ['company_id' => $company->id, 'entry_type' => $type, 'reference_type' => $reference::class, 'reference_id' => $reference->getKey()],
                ['debit' => $debit, 'credit' => $credit, 'entry_date' => $date, 'user_id' => $userId, 'note' => $note]
            );

            $boundary = CarbonImmutable::parse($date)->startOfDay();
            if ($existing?->entry_date) {
                $oldBoundary = CarbonImmutable::parse($existing->entry_date)->startOfDay();
                if ($oldBoundary->lt($boundary)) {
                    $boundary = $oldBoundary;
                }
            }
            $this->recalculateFromDate($company, $boundary);

            return $entry->fresh();
        });
    }

    public function recalculate(Company $company): void
    {
        $firstDate = CompanyLedgerEntry::query()->where('company_id', $company->id)->min('entry_date');
        if (! $firstDate) {
            Company::query()->withTrashed()->whereKey($company->id)->update(['current_balance_cached' => 0]);

            return;
        }
        $this->recalculateFromDate($company, CarbonImmutable::parse($firstDate)->startOfDay());
    }

    public function recalculateFromDate(Company $company, CarbonImmutable|string $fromDate): void
    {
        $boundary = $fromDate instanceof CarbonImmutable ? $fromDate->startOfDay() : CarbonImmutable::parse($fromDate)->startOfDay();
        $prior = CompanyLedgerEntry::query()->where('company_id', $company->id)->where('entry_date', '<', $boundary)->orderByDesc('entry_date')->orderByDesc('id')->first(['balance_after']);
        $balance = round((float) ($prior?->balance_after ?? 0), 2);

        CompanyLedgerEntry::query()->where('company_id', $company->id)->where('entry_date', '>=', $boundary)->orderBy('entry_date')->orderBy('id')->lazy(500)->each(function (CompanyLedgerEntry $entry) use (&$balance) {
            $balance = round($balance + (float) $entry->credit - (float) $entry->debit, 2);
            if (abs((float) $entry->balance_after - $balance) > 0.004) {
                $entry->forceFill(['balance_after' => $balance])->saveQuietly();
            }
        });

        Company::query()->withTrashed()->whereKey($company->id)->update(['current_balance_cached' => $balance]);
    }
}
