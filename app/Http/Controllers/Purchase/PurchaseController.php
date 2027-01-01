<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\CancelPurchaseRequest;
use App\Http\Requests\Purchase\StorePurchaseRequest;
use App\Http\Requests\Purchase\UpdatePurchaseRequest;
use App\Models\Company;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\FinancialOperation;
use App\Services\PrintLimits;
use App\Services\PurchaseService;
use App\Services\TransactionCancellationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $selectedCompany = $request->filled('company_id')
            ? Company::query()->find($request->integer('company_id'))
            : null;

        $selectedSupplier = $request->filled('supplier_id') ? Supplier::query()->find($request->integer('supplier_id')) : null;
        $purchases = $this->filteredPurchases($request)
            ->with(['company', 'supplier', 'postedInvoice', 'creator'])
            ->withExists('stockedReturnableItems')
            ->latest('purchase_date')->latest('id')->paginate(20)->withQueryString();

        return view('purchases.index', compact('purchases', 'selectedCompany', 'selectedSupplier'));
    }

    private function filteredPurchases(Request $request): Builder
    {
        return Purchase::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('purchase_number', 'like', "%{$search}%")
                        ->orWhere('supplier_invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($company) => $company->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('supplier', fn ($supplier) => $supplier->where('name', 'like', "%{$search}%")->orWhere('business_name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('company_id'), fn($q) => $q->where('company_id', $request->integer('company_id')))
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('payment_status'), fn ($q) => $q->where('source', '!=', 'company_receipt')->where('payment_status', $request->input('payment_status')))
            ->when(in_array($request->input('status'), ['active', 'cancelled'], true), fn($q) => $q->where('status', $request->input('status')))
            ->when($request->input('source') === 'company', fn ($q) => $q->whereIn('source', ['company_receipt', 'legacy_company']))
            ->when(in_array($request->input('source'), ['supplier', 'company_receipt', 'legacy_company'], true), fn ($q) => $q->where('source', $request->input('source')))
            ->when($request->input('billing') === 'unbilled', fn ($q) => $q->where('source', 'company_receipt')->where('status', 'active')->whereDoesntHave('postedInvoice'))
            ->when($request->filled('from'), fn($q) => $q->where('purchase_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->where('purchase_date', '<=', $request->input('to')));
    }

    public function create(Request $request)
    {
        $selectedCompanyId = (int) (old('company_id') ?: $request->integer('company_id'));
        $productIds = collect(old('items', []))->pluck('product_id')->filter()->map(fn($id) => (int) $id)->unique();

        return view('purchases.create', [
            'selectedCompany' => $selectedCompanyId ? Company::query()->find($selectedCompanyId) : null,
            'selectedSupplier' => old('supplier_id') ? Supplier::query()->find(old('supplier_id')) : null,
            'initialSource' => ($selectedCompanyId || in_array($request->query('source'), ['company', 'company_receipt', 'legacy_company'], true)) ? 'company_receipt' : 'supplier',
            'products' => Product::query()->with('company')->whereIn('id', $productIds)->get(),
        ]);
    }

    public function store(StorePurchaseRequest $request, PurchaseService $purchaseService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $purchaseService, $auditLogger) {
            $purchase = $purchaseService->create($request->validated(), $request->user()->id);

            $auditLogger->log(
                'purchases.created',
                $purchase,
                "Purchase {$purchase->purchase_number} created for {$purchase->counterparty?->name}.",
                null,
                [
                    'company_id' => $purchase->company_id,
                    'supplier_id' => $purchase->supplier_id,
                    'source' => $purchase->source,
                    'total_amount' => $purchase->total_amount,
                    'paid_amount' => $purchase->paid_amount,
                    'purchase_date' => $purchase->purchase_date?->format('Y-m-d'),
                ]
            );

            return redirect()->route('purchases.show', $purchase)->with('success', $purchase->isCompanyReceipt() ? 'Stock received. This receipt is available for invoicing.' : 'Battery purchase saved. Stock and the supplier ledger have been updated.');
        });
    }

    public function show(Purchase $purchase)
    {
        $purchase->load([
            'company',
            'supplier',
            'postedInvoice',
            'items.product.company',
            'payments.creator',
            'allPayments.creator',
            'allPayments.voider',
            'allReturns.items.product',
            'allReturns.creator',
            'allReturns.voider',
            'creator',
            'updater',
            'canceller',
        ]);

        $purchase->loadExists('stockedReturnableItems');

        return view('purchases.show', compact('purchase'));
    }

    public function print(Purchase $purchase)
    {
        $purchase->load([
            'company',
            'supplier',
            'postedInvoice',
            'items.product.company',
            'payments.creator',
            'allReturns.items.product',
            'creator',
        ]);

        return view('purchases.print', compact('purchase'));
    }

    /**
     * Handle bulk purchase bill printing (selected or filtered).
     */
    public function printMultiple(Request $request): View
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'company_id' => ['nullable', 'integer', 'min:1'],
            'supplier_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', 'in:supplier,company,company_receipt,legacy_company'],
            'billing' => ['nullable', 'in:unbilled'],
            'payment_status' => ['nullable', 'in:paid,partial,unpaid'],
            'status' => ['nullable', 'in:active,cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $mode = $request->validate(['action' => ['required', 'in:selected,filtered']])['action'];
        $ids = [];
        if ($mode === 'selected') {
            // Validate the array size before expanding per-record database checks.
            $request->validate(['selected_purchases' => ['required', 'array', 'min:1', 'max:'.PrintLimits::DOCUMENTS]]);
            $ids = $request->validate([
                'selected_purchases.*' => ['required', 'integer', 'distinct', 'exists:purchases,id'],
            ])['selected_purchases'];
        }
        $relations = [
            'company',
            'supplier',
            'postedInvoice',
            'items.product.company',
            'payments.creator',
            'allReturns.items.product',
            'creator',
        ];

        if ($mode === 'selected') {
            $purchases = PrintLimits::fetch(Purchase::query()
                ->with($relations)
                ->whereIn('id', $ids)
                ->latest('purchase_date')
                ->latest('id'), PrintLimits::DOCUMENTS);
        } else {
            $purchases = PrintLimits::fetch($this->filteredPurchases($request)->with($relations)
                ->latest('purchase_date')
                ->latest('id'), PrintLimits::DOCUMENTS);
        }

        return view('purchases.print-multiple', compact('purchases'));
    }

    public function edit(Purchase $purchase)
    {
        if ($purchase->status !== 'active') {
            return redirect()->route('purchases.show', $purchase)->with('error', 'Cancelled purchases cannot be edited.');
        }

        $purchase->load(['items', 'allReturns', 'postedInvoice']);
        if ($purchase->postedInvoice) {
            return redirect()->route('purchases.show', $purchase)->with('error', 'Reverse the linked company invoice before editing this receipt.');
        }

        $oldProductIds = collect(old('items', []))->pluck('product_id')->filter()->map(fn($id) => (int) $id);
        $productIds = $purchase->items->pluck('product_id')->merge($oldProductIds)->unique();

        return view('purchases.edit', [
            'purchase' => $purchase->load('company'),
            'selectedCompany' => $purchase->company,
            'products' => Product::query()->with('company')->whereIn('id', $productIds)->get(),
        ]);
    }

    public function update(UpdatePurchaseRequest $request, Purchase $purchase, PurchaseService $purchaseService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $purchase, $purchaseService, $auditLogger) {
            $old = [
                'total_amount' => $purchase->total_amount,
                'purchase_date' => $purchase->purchase_date?->format('Y-m-d'),
                'supplier_invoice_number' => $purchase->supplier_invoice_number,
                'items' => $purchase->items()->get(['product_id', 'quantity', 'unit_price'])->toArray(),
            ];

            $purchase = $purchaseService->update($purchase, $request->validated(), $request->user()->id);

            $auditLogger->log(
                'purchases.updated',
                $purchase,
                "Purchase {$purchase->purchase_number} updated.",
                $old,
                [
                    'total_amount' => $purchase->total_amount,
                    'purchase_date' => $purchase->purchase_date?->format('Y-m-d'),
                    'supplier_invoice_number' => $purchase->supplier_invoice_number,
                    'items' => $purchase->items()->get(['product_id', 'quantity', 'unit_price'])->toArray(),
                ]
            );

            return redirect()->route('purchases.show', $purchase)->with('success', 'Battery purchase updated.');
        });
    }

    public function cancel(
        CancelPurchaseRequest $request,
        Purchase $purchase,
        TransactionCancellationService $cancellationService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $purchase, $cancellationService, $auditLogger) {
            $paymentNumbers = $purchase->payments()->pluck('payment_number')->filter()->values()->all();
            $returnNumbers = $purchase->returns()->pluck('return_number')->filter()->values()->all();
            $old = [
                'status' => $purchase->status,
                'balance_due' => (float) $purchase->balance_due,
                'paid_amount' => (float) $purchase->paid_amount,
            ];

            $purchase = $cancellationService->cancelPurchase(
                $purchase,
                $request->validated('cancel_reason'),
                (int) $request->user()->id,
            );

            $auditLogger->log(
                'purchases.cancelled',
                $purchase,
                "Purchase {$purchase->purchase_number} cancelled with stock and accounting reversals.",
                $old,
                [
                    'status' => $purchase->status,
                    'cancel_reason' => $purchase->cancel_reason,
                    'cancelled_by' => $purchase->cancelled_by,
                    'cancelled_at' => $purchase->cancelled_at?->toDateTimeString(),
                    'auto_voided_payments' => $paymentNumbers,
                    'auto_voided_returns' => $returnNumbers,
                    'balance_due' => (float) $purchase->balance_due,
                ],
            );

            return redirect()->route('purchases.show', $purchase)
                ->with('success', 'Purchase cancelled. Stock movements and any linked account entries were reversed.');
        });
    }
}
