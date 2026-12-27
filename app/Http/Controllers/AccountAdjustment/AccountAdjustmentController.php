<?php

namespace App\Http\Controllers\AccountAdjustment;

use App\Http\Controllers\Controller;
use App\Http\Requests\AccountAdjustment\StoreAccountAdjustmentRequest;
use App\Http\Requests\AccountAdjustment\VoidAccountAdjustmentRequest;
use App\Models\AccountAdjustment;
use App\Models\Customer;
use App\Models\Supplier;
use App\Services\AccountAdjustmentService;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use App\Services\FinancialOperation;
use Illuminate\Http\Request;

class AccountAdjustmentController extends Controller
{
    public function index(Request $request)
    {
        $adjustments = AccountAdjustment::query()
            ->with(['customer', 'supplier', 'creator', 'voider'])
            ->when($request->filled('party_type'), fn ($query) => $query->where('party_type', $request->input('party_type')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('from'), fn ($query) => $query->where('adjustment_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($query) => $query->where('adjustment_date', '<=', $request->input('to')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('adjustment_number', 'like', "%{$search}%")
                        ->orWhere('reason', 'like', "%{$search}%")
                        ->orWhere('notes', 'like', "%{$search}%")
                        ->orWhere(function ($customerQuery) use ($search) {
                            $customerQuery->where('party_type', 'customer')
                                ->whereExists(function ($exists) use ($search) {
                                    $exists->selectRaw('1')
                                        ->from('customers')
                                        ->whereColumn('customers.id', 'account_adjustments.party_id')
                                        ->whereNull('customers.deleted_at')
                                        ->where(function ($party) use ($search) {
                                            $party->where('customers.name', 'like', "%{$search}%")
                                                ->orWhere('customers.business_name', 'like', "%{$search}%")
                                                ->orWhere('customers.mobile', 'like', "%{$search}%");
                                        });
                                });
                        })
                        ->orWhere(function ($supplierQuery) use ($search) {
                            $supplierQuery->where('party_type', 'supplier')
                                ->whereExists(function ($exists) use ($search) {
                                    $exists->selectRaw('1')
                                        ->from('suppliers')
                                        ->whereColumn('suppliers.id', 'account_adjustments.party_id')
                                        ->whereNull('suppliers.deleted_at')
                                        ->where(function ($party) use ($search) {
                                            $party->where('suppliers.name', 'like', "%{$search}%")
                                                ->orWhere('suppliers.business_name', 'like', "%{$search}%")
                                                ->orWhere('suppliers.mobile', 'like', "%{$search}%");
                                        });
                                });
                        });
                });
            })
            ->latest('adjustment_date')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('account_adjustments.index', compact('adjustments'));
    }

    public function create(Request $request)
    {
        $selectedPartyType = in_array(old('party_type', $request->input('party_type')), ['customer', 'supplier'], true)
            ? old('party_type', $request->input('party_type'))
            : 'customer';
        $selectedPartyId = (int) (old('party_id') ?: $request->integer('party_id'));
        $selectedParty = $selectedPartyId
            ? ($selectedPartyType === 'supplier' ? Supplier::query()->find($selectedPartyId) : Customer::query()->find($selectedPartyId))
            : null;

        return view('account_adjustments.create', compact('selectedPartyType', 'selectedPartyId', 'selectedParty'));
    }

    public function store(
        StoreAccountAdjustmentRequest $request,
        AccountAdjustmentService $service,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $service, $auditLogger) {
            $adjustment = $service->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'account_adjustments.created',
                $adjustment,
                "Account adjustment {$adjustment->adjustment_number} posted for {$adjustment->party_name}.",
                null,
                [
                    'party_type' => $adjustment->party_type,
                    'party_id' => $adjustment->party_id,
                    'direction' => $adjustment->direction,
                    'amount' => $adjustment->amount,
                    'adjustment_date' => $adjustment->adjustment_date?->format('Y-m-d'),
                    'reason' => $adjustment->reason,
                    'notes' => $adjustment->notes,
                ]
            );

            return redirect()->route('account-adjustments.index')->with('success', 'Account adjustment posted successfully.');
        });
    }

    public function void(
        VoidAccountAdjustmentRequest $request,
        AccountAdjustment $accountAdjustment,
        AccountAdjustmentService $service,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $accountAdjustment, $service, $auditLogger) {
            $before = [
                'status' => $accountAdjustment->status,
                'direction' => $accountAdjustment->direction,
                'amount' => $accountAdjustment->amount,
            ];

            $adjustment = $service->void($accountAdjustment, $request->validated()['void_reason'], $request->user()->id);

            $auditLogger->log(
                'account_adjustments.voided',
                $adjustment,
                "Account adjustment {$adjustment->adjustment_number} voided for {$adjustment->party_name}.",
                $before,
                [
                    'status' => $adjustment->status,
                    'void_reason' => $adjustment->void_reason,
                    'voided_by' => $adjustment->voided_by,
                    'voided_at' => $adjustment->voided_at?->toDateTimeString(),
                ]
            );

            return back()->with('success', 'Account adjustment voided and reversed successfully.');
        });
    }

    public function print(AccountAdjustment $accountAdjustment, BusinessSettings $settings)
    {
        $accountAdjustment->load([
            'customer',
            'supplier',
            'creator',
            'voider',
        ]);

        return view('account_adjustments.print', [
            'accountAdjustment' => $accountAdjustment,
            'businessSettings' => $settings->all(),
        ]);
    }
}
