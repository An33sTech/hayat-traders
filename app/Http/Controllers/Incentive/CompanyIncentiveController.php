<?php

namespace App\Http\Controllers\Incentive;

use App\Http\Controllers\Controller;
use App\Http\Requests\Incentive\StoreCompanyPolicyRequest;
use App\Http\Requests\Incentive\StoreIncentiveCreditRequest;
use App\Http\Requests\Incentive\UpdateCompanyPolicyRequest;
use App\Http\Requests\Incentive\VoidIncentiveCreditRequest;
use App\Models\Company;
use App\Models\CompanyIncentiveCredit;
use App\Models\CompanyPolicy;
use App\Services\AuditLogger;
use App\Services\CompanyIncentiveService;
use App\Services\FinancialOperation;
use Illuminate\Http\Request;

class CompanyIncentiveController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->integer('year', (int) now()->format('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->format('Y');
        }

        $query = CompanyPolicy::query()
            ->with(['company', 'postedCredits'])
            ->whereBetween('period_month', [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)]);

        $this->applyFilters($query, $request);

        $summaryPolicies = (clone $query)->get();
        $policies = $query->orderByDesc('period_month')->orderBy('company_id')->paginate(25)->withQueryString();

        $totals = [
            'expected' => round((float) $summaryPolicies->sum(fn (CompanyPolicy $p) => (float) $p->expected_amount), 0),
            'received' => round((float) $summaryPolicies->sum(fn (CompanyPolicy $p) => $p->received_amount), 0),
            'pending' => round((float) $summaryPolicies->sum(fn (CompanyPolicy $p) => $p->pending_amount), 0),
            'excess' => round((float) $summaryPolicies->sum(fn (CompanyPolicy $p) => $p->excess_amount), 0),
        ];

        $monthlySummary = collect(range(1, 12))->map(function (int $month) use ($summaryPolicies) {
            $rows = $summaryPolicies->filter(fn (CompanyPolicy $p) => (int) $p->period_month->month === $month);

            return [
                'month' => now()->setMonth($month)->format('F'),
                'expected' => round((float) $rows->sum(fn (CompanyPolicy $p) => (float) $p->expected_amount), 0),
                'received' => round((float) $rows->sum(fn (CompanyPolicy $p) => $p->received_amount), 0),
                'pending' => round((float) $rows->sum(fn (CompanyPolicy $p) => $p->pending_amount), 0),
            ];
        });

        $companySummary = $summaryPolicies
            ->groupBy('company_id')
            ->map(function ($rows) {
                $first = $rows->first();

                return [
                    'company' => $first->company,
                    'expected' => round((float) $rows->sum(fn (CompanyPolicy $p) => (float) $p->expected_amount), 0),
                    'received' => round((float) $rows->sum(fn (CompanyPolicy $p) => $p->received_amount), 0),
                    'pending' => round((float) $rows->sum(fn (CompanyPolicy $p) => $p->pending_amount), 0),
                ];
            })
            ->sortBy(fn ($row) => $row['company']->name)
            ->values();

        return view('incentives.index', [
            'policies' => $policies,
            'totals' => $totals,
            'monthlySummary' => $monthlySummary,
            'companySummary' => $companySummary,
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
            'year' => $year,
        ]);
    }

    public function create(Request $request, CompanyIncentiveService $service)
    {
        $defaults = [
            'company_id' => $request->integer('company_id') ?: null,
            'period_month' => $request->input('period_month', now()->format('Y-m')),
            'title' => null,
            'calculation_type' => 'percentage',
            'eligible_purchase_amount' => 0,
            'incentive_rate' => 0,
            'expected_amount' => 0,
            'status' => 'open',
            'notes' => null,
            'system_purchase_amount' => 0,
        ];

        if ($defaults['company_id']) {
            $defaults['system_purchase_amount'] = $service->systemPurchaseAmount(
                (int) $defaults['company_id'],
                $defaults['period_month'].'-01',
            );
            $defaults['eligible_purchase_amount'] = $defaults['system_purchase_amount'];
        }

        return view('incentives.create', [
            'companies' => Company::query()->where('is_active', true)->orderBy('name')->get(),
            'defaults' => $defaults,
        ]);
    }

    public function store(StoreCompanyPolicyRequest $request, CompanyIncentiveService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $service, $auditLogger) {
            $policy = $service->createPolicy($request->validated(), (int) $request->user()->id);

            $auditLogger->log(
                'incentives.policy_created',
                $policy,
                "Company policy created for {$policy->company->name} - ".now()->parse($policy->period_month)->format('F Y').'.',
                null,
                $this->auditSnapshot($policy),
            );

            return redirect()->route('incentives.show', $policy)->with('success', 'Company policy created successfully.');
        });
    }

    public function show(CompanyPolicy $policy)
    {
        $policy->load(['company', 'credits.creator', 'credits.voider', 'creator', 'updater', 'postedCredits']);

        return view('incentives.show', compact('policy'));
    }

    public function edit(CompanyPolicy $policy)
    {
        $policy->load(['company', 'credits', 'postedCredits']);

        return view('incentives.edit', [
            'policy' => $policy,
            'companies' => Company::query()->where(function ($q) use ($policy) {
                $q->where('is_active', true)->orWhere('id', $policy->company_id);
            })->orderBy('name')->get(),
            'defaults' => [
                'company_id' => $policy->company_id,
                'period_month' => now()->parse($policy->period_month)->format('Y-m'),
                'title' => $policy->title,
                'calculation_type' => $policy->calculation_type,
                'system_purchase_amount' => (float) $policy->system_purchase_amount,
                'eligible_purchase_amount' => (float) $policy->eligible_purchase_amount,
                'incentive_rate' => (float) $policy->incentive_rate,
                'expected_amount' => (float) $policy->expected_amount,
                'status' => $policy->status,
                'notes' => $policy->notes,
                'breakdown' => $policy->normalized_breakdown,
            ],
        ]);
    }

    public function update(UpdateCompanyPolicyRequest $request, CompanyPolicy $policy, CompanyIncentiveService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $policy, $service, $auditLogger) {
            $policy->load(['company', 'credits', 'postedCredits']);
            $old = $this->auditSnapshot($policy);
            $updated = $service->updatePolicy($policy, $request->validated(), (int) $request->user()->id);

            $auditLogger->log(
                'incentives.policy_updated',
                $updated,
                "Company policy updated for {$updated->company->name} - ".now()->parse($updated->period_month)->format('F Y').'.',
                $old,
                $this->auditSnapshot($updated),
            );

            return redirect()->route('incentives.show', $updated)->with('success', 'Company policy updated successfully.');
        });
    }

    public function postCredit(StoreIncentiveCreditRequest $request, CompanyPolicy $policy, CompanyIncentiveService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $policy, $service, $auditLogger) {
            $credit = $service->postCredit($policy, $request->validated(), (int) $request->user()->id);

            $auditLogger->log(
                'incentives.credit_posted',
                $credit,
                'Actual company incentive credited: Rs. '.number_format((float) $credit->amount, 0).'.',
                null,
                [
                    'policy_id' => $credit->company_policy_id,
                    'credit_date' => $credit->credit_date ? now()->parse($credit->credit_date)->format('Y-m-d') : null,
                    'amount' => (float) $credit->amount,
                    'reference_no' => $credit->reference_no,
                ],
            );

            return redirect()->route('incentives.show', $policy)->with('success', 'Actual incentive posted to the company account.');
        });
    }

    public function voidCredit(VoidIncentiveCreditRequest $request, CompanyPolicy $policy, CompanyIncentiveCredit $credit, CompanyIncentiveService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $policy, $credit, $service, $auditLogger) {
            $voided = $service->voidCredit($policy, $credit, $request->validated('void_reason'), (int) $request->user()->id);

            $auditLogger->log(
                'incentives.credit_voided',
                $voided,
                'Company incentive credit voided and reversed in company ledger.',
                ['status' => 'posted'],
                ['status' => 'voided', 'void_reason' => $voided->void_reason],
            );

            return redirect()->route('incentives.show', $policy)->with('success', 'Incentive credit voided. An equal reversal was posted to the company ledger.');
        });
    }

    /**
     * Confirm a pending incentive credit and record it in the ledger.
     */
    public function confirmCredit(Request $request, CompanyPolicy $policy, CompanyIncentiveCredit $credit, CompanyIncentiveService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $policy, $credit, $service, $auditLogger) {
            $confirmed = $service->confirmCredit($credit, (int) $request->user()->id);

            $auditLogger->log(
                'incentives.credit_confirmed',
                $confirmed,
                'Company incentive credit confirmed and posted to company ledger.',
                null,
                $this->auditSnapshot($policy),
            );

            return redirect()->route('incentives.show', $policy)
                ->with('success', 'Incentive credit confirmed and ledger updated.');
        });
    }

    public function purchaseBasis(Request $request, CompanyIncentiveService $service)
    {
        abort_unless($request->user()?->hasPermission('incentives.manage'), 403);

        $data = $request->validate([
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'period_month' => ['required', 'date_format:Y-m'],
        ]);

        $amount = $service->systemPurchaseAmount(
            (int) $data['company_id'],
            $data['period_month'].'-01',
        );

        return response()->json(['amount' => $amount]);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        }
        if (in_array($request->input('status'), ['open', 'closed'], true)) {
            $query->where('status', $request->input('status'));
        }

        $balanceState = $request->input('balance_state');
        if (in_array($balanceState, ['pending', 'settled', 'excess'], true)) {
            // This filter depends on posted credits, so constrain IDs after calculating values.
            $ids = (clone $query)->with('postedCredits')->get()
                ->filter(function (CompanyPolicy $policy) use ($balanceState) {
                    return match ($balanceState) {
                        'pending' => $policy->pending_amount > 0.009,
                        'excess' => $policy->excess_amount > 0.009,
                        default => $policy->pending_amount <= 0.009 && $policy->excess_amount <= 0.009,
                    };
                })
                ->pluck('id');
            $query->whereIn('id', $ids);
        }
    }

    private function auditSnapshot(CompanyPolicy $policy): array
    {
        $policy->loadMissing('postedCredits');

        return [
            'company_id' => $policy->company_id,
            'period_month' => $policy->period_month ? now()->parse($policy->period_month)->format('Y-m-d') : null,
            'calculation_type' => $policy->calculation_type,
            'system_purchase_amount' => (float) $policy->system_purchase_amount,
            'eligible_purchase_amount' => (float) $policy->eligible_purchase_amount,
            'incentive_rate' => (float) $policy->incentive_rate,
            'expected_amount' => (float) $policy->expected_amount,
            'received_amount' => $policy->received_amount,
            'pending_amount' => $policy->pending_amount,
            'status' => $policy->status,
        ];
    }
}
