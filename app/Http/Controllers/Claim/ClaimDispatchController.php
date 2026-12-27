<?php

namespace App\Http\Controllers\Claim;

use App\Http\Controllers\Controller;
use App\Http\Requests\Claim\BatchSettleClaimsRequest;
use App\Models\Claim;
use App\Models\ClaimDispatch;
use App\Models\Company;
use App\Services\ClaimService;
use App\Services\FinancialOperation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ClaimDispatchController extends Controller
{
    public function index(Request $request)
    {
        $query = ClaimDispatch::query()->with(['company', 'creator'])->withCount('claims');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('dispatch_number', 'like', "%{$search}%")
                    ->orWhere('representative_name', 'like', "%{$search}%")
                    ->orWhere('representative_phone', 'like', "%{$search}%")
                    ->orWhereHas('company', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($companyId = $request->input('company_id')) {
            $query->where('company_id', $companyId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($from = $request->input('from')) {
            $query->where('dispatch_date', '>=', CarbonImmutable::parse($from)->toDateString());
        }

        if ($to = $request->input('to')) {
            $query->where('dispatch_date', '<=', CarbonImmutable::parse($to)->toDateString());
        }

        $dispatches = $query->latest('dispatch_date')->latest('id')->paginate(20)->withQueryString();
        $companies = Company::where('is_active', true)->orderBy('name')->get();

        return view('claim_dispatches.index', [
            'dispatches' => $dispatches,
            'companies' => $companies,
        ]);
    }

    public function create(Request $request)
    {
        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $selectedCompanyId = $request->input('company_id');

        $pendingClaims = collect();
        if ($selectedCompanyId) {
            $pendingClaims = Claim::with(['product', 'customer', 'replacementProduct'])
                ->where('company_id', $selectedCompanyId)
                ->whereIn('status', ['received', 'replacement_issued'])
                ->orderBy('claim_date')
                ->get();
        }

        return view('claim_dispatches.create', [
            'companies' => $companies,
            'selectedCompanyId' => $selectedCompanyId,
            'pendingClaims' => $pendingClaims,
        ]);
    }

    public function store(Request $request, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $claimService) {
            $validated = $request->validate([
                'company_id' => ['required', 'exists:companies,id'],
                'dispatch_date' => ['required', 'date'],
                'claim_ids' => ['required', 'array', 'min:1'],
                'claim_ids.*' => ['required', 'exists:claims,id'],
                'representative_name' => ['nullable', 'string', 'max:255'],
                'representative_phone' => ['nullable', 'string', 'max:50'],
                'notes' => ['nullable', 'string'],
            ]);

            $dispatch = $claimService->createDispatch($validated, auth()->id());

            app(\App\Services\AuditLogger::class)->log('claim_dispatches.created', $dispatch, 'Claim workflow: created.');

            return redirect()->route('claim-dispatches.show', $dispatch)
                ->with('success', "Claim dispatch {$dispatch->dispatch_number} created with {$dispatch->total_batteries} batteries.");
        });
    }

    public function show(ClaimDispatch $dispatch)
    {
        $dispatch->load([
            'company',
            'creator',
            'claims.product',
            'claims.customer',
            'claims.settlementFreshProduct',
        ]);

        return view('claim_dispatches.show', [
            'freshModels' => \App\Models\Product::where('company_id', $dispatch->company_id)->where('is_active', true)->orderBy('model')->get(['id', 'model']),
            'dispatch' => $dispatch,
        ]);
    }

    public function print(ClaimDispatch $dispatch)
    {
        $dispatch->load([
            'company',
            'claims.product',
            'claims.customer',
        ]);

        return view('claim_dispatches.print', [
            'dispatch' => $dispatch,
        ]);
    }

    public function batchSettle(BatchSettleClaimsRequest $request, ClaimDispatch $dispatch, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $dispatch, $claimService) {
            $validated = $request->validated();

            if (! collect($validated['settlements'])->contains(fn ($row) => ! empty($row['settlement_type']))) {
                return back()->with('success', 'All claims were left pending.');
            }
            $claimService->batchSettle($dispatch, $validated['settlements'], (int) auth()->id());

            app(\App\Services\AuditLogger::class)->log('claim_dispatches.batch_settled', $dispatch, 'Claim workflow: batch settled.');

            return redirect()->route('claim-dispatches.show', $dispatch)
                ->with('success', 'Batch claim settlements have been saved.');
        });
    }
}
