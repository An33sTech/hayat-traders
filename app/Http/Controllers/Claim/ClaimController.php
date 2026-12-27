<?php

namespace App\Http\Controllers\Claim;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Services\BusinessSettings;
use App\Services\ClaimService;
use App\Services\FinancialOperation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ClaimController extends Controller
{
    public function index(Request $request, ClaimService $claimService)
    {
        $query = Claim::query()->with([
            'company',
            'product',
            'customer',
            'replacementProduct',
            'saleItem.sale',
            'dispatch',
        ]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('claim_number', 'like', "%{$search}%")
                    ->orWhereHas('saleItem.sale', fn ($invoice) => $invoice->where('invoice_number', 'like', "%{$search}%"))
                    ->orWhere('replacement_serial', 'like', "%{$search}%")
                    ->orWhere('serial_number', 'like', "%{$search}%")
                    ->orWhere('warranty_card_no', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('defect_description', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('business_name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    })
                    ->orWhereHas('product', function ($pq) use ($search) {
                        $pq->where('model', 'like', "%{$search}%");
                    });
            });
        }

        if ($companyId = $request->input('company_id')) {
            $query->where('company_id', $companyId);
        }

        if ($status = $request->input('status')) {
            if ($status === 'awaiting_return') {
                $query->where('status', 'rejected')->where('rejected_disposition', 'awaiting_return');
            } else {
                $query->where('status', $status);
            }
        }

        if ($from = $request->input('from')) {
            $query->where('claim_date', '>=', CarbonImmutable::parse($from)->toDateString());
        }

        if ($to = $request->input('to')) {
            $query->where('claim_date', '<=', CarbonImmutable::parse($to)->toDateString());
        }

        $claims = $query->latest('claim_date')->latest('id')->paginate(25)->withQueryString();

        $companies = Company::where('is_active', true)->orderBy('name')->get(['id', 'name']);

        $stockSummary = $claimService->getClaimStockSummary($companyId ? (int) $companyId : null);

        $counts = [
            'total' => Claim::count(),
            'in_store' => Claim::whereIn('status', ['received', 'replacement_issued'])->count(),
            'submitted' => Claim::withCompany()->count(),
            'settled' => Claim::where('status', 'settled')->count(),
            'rejected' => Claim::where('status', 'rejected')->count(),
        ];

        return view('claims.index', [
            'claims' => $claims,
            'companies' => $companies,
            'counts' => $counts,
            'stockSummary' => $stockSummary,
        ]);
    }

    public function create(Request $request)
    {
        if ($request->filled('sale_item_id')) {
            $request->validate(['code' => ['nullable', 'string', 'max:100']]);
            $item = SaleItem::with(['sale.customer', 'claims'])->findOrFail($request->integer('sale_item_id'));
            abort_if($item->sale->status !== 'active' || ! $item->available_claim_quantity, 409, 'This invoice line has no eligible units.');
            $replacement = $request->old('replacement_product_id') ? Product::find($request->old('replacement_product_id')) : null;
            return view('claims.handover', compact('item', 'replacement'));
        }

        if (! $request->boolean('manual')) {
            $term = trim((string) $request->query('search', ''));
            $sales = $term === '' ? null : Sale::query()->with(['customer', 'items.claims'])
                ->where(function ($q) use ($term) {
                    $like = '%'.$term.'%';
                    $q->where('invoice_number', 'like', $like)->orWhere('guest_name', 'like', $like)
                        ->orWhere('guest_mobile', 'like', $like)->orWhere('vehicle_number', 'like', $like)
                        ->orWhereHas('customer', fn ($customer) => $customer->where('name', 'like', $like)
                            ->orWhere('business_name', 'like', $like)->orWhere('mobile', 'like', $like))
                        ->orWhereHas('items', fn ($item) => $item->where('battery_codes', 'like', $like));
                })->latest('invoice_date')->latest('id')->paginate(15)->withQueryString();
            return view('claims.find-sale', compact('term', 'sales'));
        }

        $companies = Company::where('is_active', true)->orderBy('name')->get();
        $products = Product::with('company')
            ->where('is_active', true)
            ->orderBy('model')
            ->get();

        $selectedCompanyId = $request->input('company_id');
        $selectedCustomerId = $request->input('customer_id');
        $selectedCustomer = $selectedCustomerId ? Customer::find($selectedCustomerId) : null;

        return view('claims.create', [
            'companies' => $companies,
            'products' => $products,
            'selectedCompanyId' => $selectedCompanyId,
            'selectedCustomer' => $selectedCustomer,
        ]);
    }

    public function store(Request $request, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $claimService) {
            $validated = $request->validate([
                'claim_date' => ['required', 'date'],
                'original_purchase_date' => ['exclude_with:sale_item_id', 'nullable', 'date_format:Y-m-d', 'before_or_equal:claim_date', 'before_or_equal:today'],
                'sale_item_id' => ['nullable', 'integer', 'exists:sale_items,id'],
                'invoice_unit_code' => ['nullable', 'string', 'max:100'],
                'identification_note' => ['required_without:sale_item_id', 'nullable', 'string', 'max:500'],
                'replacement_serial' => ['nullable', 'string', 'max:100'],
                'guest_mode' => ['nullable', 'boolean'],
                'company_id' => ['required_without:sale_item_id', 'nullable', 'exists:companies,id'],
                'product_id' => ['required_without:sale_item_id', 'nullable', 'exists:products,id'],
                'customer_id' => ['nullable', 'exists:customers,id'],
                'customer_name' => ['nullable', 'string', 'max:255'],
                'customer_phone' => ['nullable', 'string', 'max:50'],
                'serial_number' => ['nullable', 'string', 'max:100'],
                'warranty_card_no' => ['nullable', 'string', 'max:100'],
                'defect_description' => ['required_with:sale_item_id', 'nullable', 'string', 'max:1000'],
                'issue_replacement_now' => ['nullable', 'boolean'],
                'replacement_product_id' => ['nullable', 'required_if:issue_replacement_now,1', 'exists:products,id'],
                'charges_type' => ['nullable', 'in:none,charge_customer,refund_customer'],
                'charges_amount' => ['nullable', 'numeric', 'min:0'],
                'payment_method' => ['nullable', 'in:cash,bank,customer_ledger'],
                'notes' => ['nullable', 'string'],
            ]);

            $claim = $claimService->createClaim($validated, auth()->id());

            app(\App\Services\AuditLogger::class)->log('claims.created', $claim, 'Claim workflow: created.');

            if ($claim->sale_item_id && $request->user()->hasPermission('claims.print')) {
                return redirect()->route('claims.print', $claim);
            }

            $destination = $request->user()->hasPermission('claims.view') ? route('claims.show', $claim) : route('claims.create');
            return redirect()->to($destination)->with('success', "Claim {$claim->claim_number} saved.");
        });
    }

    public function show(Claim $claim, BusinessSettings $settings)
    {
        $claim->load([
            'company',
            'product',
            'customer',
            'replacementProduct',
            'replacementStockMovement',
            'saleItem.sale',
            'settlementFreshProduct',
            'settlementStockMovement',
            'dispatch',
            'companyLedgerEntry',
            'customerLedgerEntry',
            'payments',
            'creator',
            'updater',
            'canceller',
        ]);

        $availableProducts = Product::where('company_id', $claim->company_id)
            ->where('is_active', true)
            ->orderBy('model')
            ->get();

        $allReplacementProducts = Product::with('company')
            ->where('is_active', true)
            ->orderBy('model')
            ->get();

        return view('claims.show', [
            'claim' => $claim,
            'availableProducts' => $availableProducts,
            'allReplacementProducts' => $allReplacementProducts,
            'settings' => $settings->all(),
        ]);
    }

    public function edit(Claim $claim)
    {
        if (! $claim->isOpen()) {
            return redirect()->route('claims.show', $claim)
                ->with('error', 'Settled, rejected, or cancelled claims cannot be edited.');
        }

        $claim->load(['company', 'product', 'customer', 'replacementProduct']);

        return view('claims.edit', [
            'claim' => $claim,
        ]);
    }

    public function update(Request $request, Claim $claim)
    {
        return FinancialOperation::run($request, function () use ($request, $claim) {
            $claim = Claim::query()->lockForUpdate()->findOrFail($claim->id);
            if (! $claim->isOpen()) {
                return redirect()->route('claims.show', $claim)
                    ->with('error', 'Settled, rejected, or cancelled claims cannot be edited.');
            }

            $validated = $request->validate([
                'original_purchase_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$claim->claim_date->toDateString(), 'before_or_equal:today'],
                'serial_number' => ['nullable', 'string', 'max:100'],
                'warranty_card_no' => ['nullable', 'string', 'max:100'],
                'defect_description' => ['nullable', 'string', 'max:1000'],
                'customer_name' => ['nullable', 'string', 'max:255'],
                'customer_phone' => ['nullable', 'string', 'max:50'],
                'notes' => ['nullable', 'string'],
            ]);

            if ($claim->sale_item_id) {
                unset($validated['original_purchase_date'], $validated['serial_number'], $validated['customer_name'], $validated['customer_phone']);
            }
            $claim->update(array_merge($validated, ['updated_by' => auth()->id()]));

            app(\App\Services\AuditLogger::class)->log('claims.updated', $claim, 'Claim workflow: updated.');

            return redirect()->route('claims.show', $claim)
                ->with('success', 'Claim details updated successfully.');
        });
    }

    public function issueReplacement(Request $request, Claim $claim, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $claim, $claimService) {
            $validated = $request->validate([
                'replacement_product_id' => ['required', 'exists:products,id'],
                'movement_date' => ['required', 'date'],
                'replacement_serial' => ['nullable', 'string', 'max:100'],
            ]);

            $claim = $claimService->issueReplacement(
                $claim,
                (int) $validated['replacement_product_id'],
                $validated['movement_date'],
                auth()->id(),
                $validated['replacement_serial'] ?? null
            );

            app(\App\Services\AuditLogger::class)->log('claims.replacement_issued', $claim, 'Claim workflow: replacement issued.');

            return redirect()->route('claims.show', $claim)
                ->with('success', "Replacement battery issued for Claim {$claim->claim_number}.");
        });
    }

    public function settle(Request $request, Claim $claim, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $claim, $claimService) {
            $validated = $request->validate([
                'settlement_type' => ['required', 'in:company_credit,fresh_battery,rejected'],
                'settlement_date' => ['required', 'date'],
                'company_credit_reference' => ['nullable', 'string', 'max:100'],
                'fresh_serial' => ['nullable', 'string', 'max:100'],
                'company_accepted_amount' => ['nullable', 'required_if:settlement_type,company_credit', 'numeric', 'min:0.01'],
                'settlement_fresh_product_id' => ['nullable', 'required_if:settlement_type,fresh_battery', 'exists:products,id'],
                'rejection_reason' => ['nullable', 'required_if:settlement_type,rejected', 'string'],
                'rejected_disposition' => ['nullable', 'required_if:settlement_type,rejected', 'in:scrap,returned_to_customer,disposed,company_retained,awaiting_return'],
                'scrap_weight_kg' => ['nullable', 'numeric', 'min:0'],
                'notes' => ['nullable', 'string'],
            ]);

            $claim = $claimService->settleClaim($claim, $validated, auth()->id());

            app(\App\Services\AuditLogger::class)->log('claims.settled', $claim, 'Claim workflow: settled.');

            return redirect()->route('claims.show', $claim)
                ->with('success', "Claim {$claim->claim_number} decision processed successfully.");
        });
    }

    public function cancel(Request $request, Claim $claim, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $claim, $claimService) {
            $validated = $request->validate([
                'cancel_reason' => ['required', 'string', 'max:1000'],
            ]);

            $claim = $claimService->cancelClaim($claim, $validated['cancel_reason'], auth()->id(), $request->boolean('handover_reversed'));

            app(\App\Services\AuditLogger::class)->log('claims.cancelled', $claim, 'Claim workflow: cancelled.');

            return redirect()->route('claims.show', $claim)
                ->with('success', "Claim {$claim->claim_number} cancelled.");
        });
    }

    public function receiveRejected(Request $request, Claim $claim, ClaimService $claimService)
    {
        return FinancialOperation::run($request, function () use ($request, $claim, $claimService) {
            $data = $request->validate([
                'return_date' => ['required', 'date', 'after_or_equal:'.$claim->settlement_date?->toDateString()],
                'disposition' => ['required', 'in:scrap,returned_to_customer,disposed'],
                'scrap_weight_kg' => ['nullable', 'required_if:disposition,scrap', 'numeric', 'min:0.001'],
            ]);
            $claimService->receiveRejected($claim, $data, auth()->id());
            app(\App\Services\AuditLogger::class)->log('claims.defective_returned', $claim, 'Defective battery received from company.');
            return redirect()->route('claims.show', $claim)->with('success', 'Return and disposition recorded.');
        });
    }

    public function stock(Request $request, ClaimService $claimService)
    {
        $companyId = $request->input('company_id');
        $stockSummary = $claimService->getClaimStockSummary($companyId ? (int) $companyId : null);
        $companies = Company::where('is_active', true)->orderBy('name')->get();

        return view('claims.stock', [
            'stockSummary' => $stockSummary,
            'companies' => $companies,
            'selectedCompanyId' => $companyId,
        ]);
    }

    public function printDocument(Claim $claim)
    {
        $claim->load([
            'company',
            'product',
            'customer',
            'replacementProduct',
            'creator',
        ]);

        return view('claims.print', [
            'claim' => $claim,
        ]);
    }

    public function printSettlement(Claim $claim, BusinessSettings $settings)
    {
        if (! in_array($claim->status, ['settled', 'rejected'], true)) {
            abort(404, 'Claim settlement voucher is only available for settled or rejected claims.');
        }

        $claim->load([
            'company',
            'product',
            'customer',
            'replacementProduct',
            'settlementFreshProduct',
            'creator',
        ]);

        return view('claims.settlement-print', [
            'claim' => $claim,
            'settings' => $settings->all(),
        ]);
    }
}
