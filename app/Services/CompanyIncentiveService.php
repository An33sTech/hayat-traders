<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\CompanyIncentiveCredit;
use App\Models\CompanyPolicy;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CompanyIncentiveService
{
    public function __construct(private readonly CompanyLedgerService $companyLedgerService) {}

    public function systemPurchaseAmount(int $companyId, string $periodMonth): float
    {
        $month = CarbonImmutable::parse($periodMonth)->startOfMonth();
        $start = $month->toDateString();
        $end = $month->endOfMonth()->toDateString();

        $purchases = (float) PurchaseItem::query()
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchase_items.company_id_snapshot', $companyId)
            ->where('purchases.company_id', $companyId)
            ->where('purchases.status', 'active')
            ->whereBetween('purchases.purchase_date', [$start, $end])
            ->sum('purchase_items.line_total');

        $returns = (float) PurchaseReturnItem::query()
            ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->join('purchases as return_parent_purchases', 'return_parent_purchases.id', '=', 'purchase_returns.purchase_id')
            ->where('purchase_return_items.company_id_snapshot', $companyId)
            ->where('purchase_returns.status', 'posted')
            ->where('return_parent_purchases.source', 'legacy_company')
            ->where('return_parent_purchases.status', 'active')
            ->whereBetween('purchase_returns.return_date', [$start, $end])
            ->sum('purchase_return_items.line_total');

        $invoiceTotal = (float) CompanyInvoice::query()->where('company_id', $companyId)->where('status', 'posted')
            ->whereBetween('invoice_date', [$start, $end])->sum('total_amount');
        $invoiceCredits = (float) PurchaseReturn::query()->where('company_id', $companyId)->where('status', 'posted')
            ->whereBetween('credit_date', [$start, $end])->sum('total_amount');

        return max(0, round($purchases + $invoiceTotal - $returns - $invoiceCredits, 0));
    }

    public function lockPurchasePolicies(int $companyId, CarbonImmutable $date, bool $checkPostedCredits = true): Collection
    {
        $policies = CompanyPolicy::query()->where('company_id', $companyId)
            ->where('period_month', $date->startOfMonth()->toDateString())
            ->with('postedCredits')->orderBy('id')->lockForUpdate()->get();

        if ($checkPostedCredits && $policies->contains(fn (CompanyPolicy $policy) => $policy->postedCredits->isNotEmpty())) {
            throw ValidationException::withMessages(['incentive' => 'Reverse the posted incentive credit before changing the company purchases for this period.']);
        }

        return $policies;
    }

    public function refreshPurchasePolicies(Collection $policies): void
    {
        foreach ($policies as $policy) {
            $policy->update(['system_purchase_amount' => $this->systemPurchaseAmount($policy->company_id, $policy->period_month->toDateString())]);
        }
    }

    public function createPolicy(array $data, int $userId): CompanyPolicy
    {
        return DB::transaction(function () use ($data, $userId) {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            if (! $company->is_active) {
                throw ValidationException::withMessages(['company_id' => 'The selected battery company is inactive.']);
            }

            $systemAmount = $this->systemPurchaseAmount((int) $data['company_id'], $data['period_month']);
            $expected = $this->expectedAmount($data);

            return CompanyPolicy::create([
                'company_id' => $data['company_id'],
                'period_month' => CarbonImmutable::parse($data['period_month'])->startOfMonth()->toDateString(),
                'title' => $data['title'] ?? null,
                'calculation_type' => $data['calculation_type'],
                'system_purchase_amount' => $systemAmount,
                'eligible_purchase_amount' => round((float) $data['eligible_purchase_amount'], 0),
                'incentive_rate' => $data['calculation_type'] === 'percentage' ? round((float) $data['incentive_rate'], 4) : 0,
                'expected_amount' => $expected,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'incentive_breakdown' => $data['breakdown'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ])->fresh(['company', 'postedCredits']);
        });
    }

    public function updatePolicy(CompanyPolicy $policy, array $data, int $userId): CompanyPolicy
    {
        return DB::transaction(function () use ($policy, $data, $userId) {
            $company = Company::query()->lockForUpdate()->findOrFail($data['company_id']);
            if (! $company->is_active && (int) $company->id !== (int) $policy->company_id) {
                throw ValidationException::withMessages(['company_id' => 'The selected battery company is inactive.']);
            }

            $policy = CompanyPolicy::query()->lockForUpdate()->findOrFail($policy->id);

            if ($policy->credits()->exists()) {
                if ((int) $data['company_id'] !== (int) $policy->company_id) {
                    throw ValidationException::withMessages([
                        'company_id' => 'Battery company cannot be changed after an actual incentive credit has been recorded.',
                    ]);
                }
                $newMonth = CarbonImmutable::parse($data['period_month'])->startOfMonth();
                if (! $newMonth->equalTo(CarbonImmutable::parse($policy->period_month)->startOfMonth())) {
                    throw ValidationException::withMessages([
                        'period_month' => 'Policy month cannot be changed after an actual incentive credit has been recorded.',
                    ]);
                }
            }

            $systemAmount = $this->systemPurchaseAmount((int) $data['company_id'], $data['period_month']);
            $expected = $this->expectedAmount($data);

            $policy->update([
                'company_id' => $data['company_id'],
                'period_month' => CarbonImmutable::parse($data['period_month'])->startOfMonth()->toDateString(),
                'title' => $data['title'] ?? null,
                'calculation_type' => $data['calculation_type'],
                'system_purchase_amount' => $systemAmount,
                'eligible_purchase_amount' => round((float) $data['eligible_purchase_amount'], 0),
                'incentive_rate' => $data['calculation_type'] === 'percentage' ? round((float) $data['incentive_rate'], 4) : 0,
                'expected_amount' => $expected,
                'status' => $data['status'],
                'notes' => $data['notes'] ?? null,
                'incentive_breakdown' => $data['breakdown'] ?? null,
                'updated_by' => $userId,
            ]);

            return $policy->fresh(['company', 'postedCredits']);
        });
    }

    public function postCredit(CompanyPolicy $policy, array $data, int $userId): CompanyIncentiveCredit
    {
        return DB::transaction(function () use ($policy, $data, $userId) {
            $company = Company::query()->lockForUpdate()->findOrFail($policy->company_id);
            $policy = CompanyPolicy::query()->lockForUpdate()->findOrFail($policy->id);

            $creditDate = CarbonImmutable::parse($data['credit_date']);
            if ($creditDate->lt(CarbonImmutable::parse($policy->period_month)->startOfMonth())) {
                throw ValidationException::withMessages([
                    'credit_date' => 'Actual incentive credit date cannot be before the policy month.',
                ]);
            }

            $amount = round((float) $data['amount'], 0);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Actual incentive amount must be greater than zero.']);
            }

            $credit = CompanyIncentiveCredit::create([
                'company_policy_id' => $policy->id,
                'company_id' => $policy->company_id,
                'credit_date' => $creditDate->toDateString(),
                'amount' => $amount,
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'status' => 'pending',
                'created_by' => $userId,
            ]);

            return $credit->refresh(['policy.company', 'creator']);
        });
    }

    /**
     * Confirm a pending incentive credit and record it in the ledger.
     */
    public function confirmCredit(CompanyIncentiveCredit $credit, int $userId): CompanyIncentiveCredit
    {
        return DB::transaction(function () use ($credit, $userId) {
            if ($credit->status !== 'pending') {
                throw ValidationException::withMessages(['credit' => 'Only pending credits can be confirmed.']);
            }

            $company = Company::query()->lockForUpdate()->findOrFail($credit->company_id);
            $policy = CompanyPolicy::query()->lockForUpdate()->findOrFail($credit->company_policy_id);

            // Update status to posted
            $credit->update([
                'status' => 'posted',
                'updated_by' => $userId,
            ]);

            // Record ledger entry now that it's confirmed
            $this->companyLedgerService->recordIncentiveCredit(
                $company,
                $credit,
                $credit->amount,
                $credit->credit_date,
                $userId,
                'Company incentive for '.$policy->company->name.' '.CarbonImmutable::parse($policy->period_month)->format('F Y'),
            );

            return $credit->refresh(['policy.company', 'creator']);
        });
    }

    public function voidCredit(CompanyPolicy $policy, CompanyIncentiveCredit $credit, string $reason, int $userId): CompanyIncentiveCredit
    {
        return DB::transaction(function () use ($policy, $credit, $reason, $userId) {
            if ((int) $credit->company_policy_id !== (int) $policy->id) {
                abort(404);
            }

            $company = Company::query()->lockForUpdate()->findOrFail($credit->company_id);
            $policy = CompanyPolicy::query()->lockForUpdate()->findOrFail($policy->id);
            $credit = CompanyIncentiveCredit::query()->lockForUpdate()->findOrFail($credit->id);

            if ($credit->status !== 'posted') {
                throw ValidationException::withMessages(['credit' => 'This incentive credit has already been voided.']);
            }

            $credit->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ]);

            $this->companyLedgerService->recordAdjustment(
                $company,
                $credit,
                0,
                (float) $credit->amount,
                now()->toDateString(),
                $userId,
                'Reversal of company incentive credit #'.$credit->id,
            );

            return $credit->fresh(['policy.company', 'creator', 'voider']);
        });
    }

    private function expectedAmount(array $data): float
    {
        if ($data['calculation_type'] === 'fixed') {
            return round((float) ($data['expected_amount'] ?? 0), 0);
        }

        return round(((float) $data['eligible_purchase_amount'] * (float) $data['incentive_rate']) / 100, 0);
    }
}
