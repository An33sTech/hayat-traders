<?php

namespace App\Http\Controllers\Sale;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sale\CancelSaleRequest;
use App\Http\Requests\Sale\StoreSaleRequest;
use App\Http\Requests\Sale\UpdateSaleRequest;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Product;
use App\Models\Sale;
use App\Services\AuditLogger;
use App\Services\CustomerLedgerService;
use App\Services\FinancialOperation;
use App\Services\PrintLimits;
use App\Services\SalesService;
use App\Services\TransactionCancellationService;
use Illuminate\Http\Request;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $vehicleNumber = trim($request->validate(['vehicle_number' => ['nullable', 'string', 'max:255']])['vehicle_number'] ?? '');

        $selectedCustomer = $request->filled('customer_id')
            ? Customer::query()->find($request->integer('customer_id'))
            : null;

        $sales = Sale::query()
            ->with(['supplier', 'customer', 'creator'])
            ->withExists('returnableItems')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('supplier', fn ($buyer) => $buyer->where('name', 'like', "%{$search}%")
                            ->orWhere('business_name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%"))
                        ->orWhere('guest_name', 'like', "%{$search}%")
                        ->orWhere('guest_mobile', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn($customer) => $customer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('business_name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%"))
                        ->orWhereHas('items', fn($item) => $item
                            ->where('product_model_snapshot', 'like', "%{$search}%")
                            ->orWhere('company_name_snapshot', 'like', "%{$search}%"));
                });
            })
            ->when($vehicleNumber !== '', fn($q) => $q->whereLike('vehicle_number', "%{$vehicleNumber}%"))
            ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->integer('customer_id')))
            ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->input('payment_status')))
            ->when(in_array($request->input('status'), ['active', 'cancelled'], true), fn($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('from'), fn($q) => $q->where('invoice_date', '>=', $request->input('from')))
            ->when($request->filled('to'), fn($q) => $q->where('invoice_date', '<=', $request->input('to')))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('sales.index', compact('sales', 'selectedCustomer'));
    }

    public function create(Request $request)
    {
        $selectedCustomerId = (int) (old('customer_id') ?: $request->integer('customer_id'));
        $productIds = collect(old('items', []))->pluck('product_id')->filter()->map(fn($id) => (int) $id)->unique();

        return view('sales.create', [
            'selectedSupplier' => $request->user()->hasPermission('suppliers.view') && old('supplier_id')
                ? Supplier::find((int) old('supplier_id')) : null,
            'selectedCustomer' => $selectedCustomerId ? Customer::query()->find($selectedCustomerId) : null,
            'products' => Product::query()->with('company')->whereIn('id', $productIds)->get(),
        ]);
    }

    public function store(StoreSaleRequest $request, SalesService $salesService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $salesService, $auditLogger) {
            $sale = $salesService->create($request->validated(), $request->user()->id);

            $customerLabel = $sale->customer_display_name;

            $auditLogger->log(
                'sales.created',
                $sale,
                "Invoice {$sale->invoice_number} created for {$customerLabel}.",
                null,
                [
                    'customer_id' => $sale->customer_id,
                    'supplier_id' => $sale->supplier_id,
                    'guest_name' => $sale->guest_name,
                    'total_amount' => $sale->total_amount,
                    'paid_amount' => $sale->paid_amount,
                    'invoice_date' => $sale->invoice_date?->format('Y-m-d'),
                ]
            );

            $message = $sale->customer_id || $sale->supplier_id
                ? 'Sales invoice created successfully. Stock and buyer ledger have been updated.'
                : 'Sales invoice created successfully for cash guest.';

            return redirect()->route('sales.show', $sale)->with('success', $message);
        });
    }

    public function show(Sale $sale)
    {
        $sale->load([
            'customer',
            'items.product.company',
            'items.claims',
            'payments.creator',
            'allPayments.creator',
            'allPayments.voider',
            'allReturns.items.product',
            'scrapTransactions',
            'allReturns.creator',
            'allReturns.voider',
            'creator',
            'updater',
            'canceller',
        ]);

        return view('sales.show', compact('sale'));
    }

    public function edit(Sale $sale)
    {
        if ($sale->status !== 'active') {
            return redirect()->route('sales.show', $sale)->with('error', 'Cancelled invoices cannot be edited.');
        }

        $sale->load(['items', 'allReturns']);

        $oldProductIds = collect(old('items', []))->pluck('product_id')->filter()->map(fn($id) => (int) $id);
        $productIds = $sale->items->pluck('product_id')->merge($oldProductIds)->unique();

        return view('sales.edit', [
            'sale' => $sale->load('customer'),
            'selectedCustomer' => $sale->customer,
            'products' => Product::query()->with('company')->whereIn('id', $productIds)->get(),
        ]);
    }

    public function update(UpdateSaleRequest $request, Sale $sale, SalesService $salesService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $sale, $salesService, $auditLogger) {
            $old = [
                'total_amount' => $sale->total_amount,
                'initial_received_snapshot' => $sale->initial_received_snapshot,
                'paid_amount' => $sale->paid_amount,
                'initial_payment_method' => $sale->initial_payment_method,
                'discount_amount' => $sale->discount_amount,
                'scrap_weight_kg' => $sale->scrap_weight_kg,
                'scrap_rate_per_kg' => $sale->scrap_rate_per_kg,
                'scrap_amount' => $sale->scrap_amount,
                'invoice_date' => $sale->invoice_date?->format('Y-m-d'),
                'items' => $sale->items()->get(['product_id', 'quantity', 'unit_price'])->toArray(),
            ];

            $sale = $salesService->update($sale, $request->validated(), $request->user()->id);

            $auditLogger->log(
                'sales.updated',
                $sale,
                "Invoice {$sale->invoice_number} updated.",
                $old,
                [
                    'total_amount' => $sale->total_amount,
                    'initial_received_snapshot' => $sale->initial_received_snapshot,
                    'paid_amount' => $sale->paid_amount,
                    'initial_payment_method' => $sale->initial_payment_method,
                    'discount_amount' => $sale->discount_amount,
                    'scrap_weight_kg' => $sale->scrap_weight_kg,
                    'scrap_rate_per_kg' => $sale->scrap_rate_per_kg,
                    'scrap_amount' => $sale->scrap_amount,
                    'invoice_date' => $sale->invoice_date?->format('Y-m-d'),
                    'items' => $sale->items()->get(['product_id', 'quantity', 'unit_price'])->toArray(),
                ]
            );

            return redirect()->route('sales.show', $sale)->with('success', $sale->customer_id || $sale->supplier_id
                ? 'Invoice updated successfully. Stock and buyer ledger were reconciled automatically.'
                : 'Guest invoice updated successfully. Stock and guest settlement were reconciled automatically.');
        });
    }

    public function cancel(
        CancelSaleRequest $request,
        Sale $sale,
        TransactionCancellationService $cancellationService,
        AuditLogger $auditLogger,
    ) {
        return FinancialOperation::run($request, function () use ($request, $sale, $cancellationService, $auditLogger) {
            $receiptNumbers = $sale->payments()->pluck('payment_number')->filter()->values()->all();
            $returnNumbers = $sale->returns()->pluck('return_number')->filter()->values()->all();
            $scrapWeight = (float) $sale->scrap_weight_kg;
            $old = [
                'status' => $sale->status,
                'balance_due' => (float) $sale->balance_due,
                'paid_amount' => (float) $sale->paid_amount,
            ];

            $sale = $cancellationService->cancelSale(
                $sale,
                $request->validated('cancel_reason'),
                (int) $request->user()->id,
            );

            $auditLogger->log(
                'sales.cancelled',
                $sale,
                "Invoice {$sale->invoice_number} cancelled with stock and accounting reversals.",
                $old,
                [
                    'status' => $sale->status,
                    'cancel_reason' => $sale->cancel_reason,
                    'cancelled_by' => $sale->cancelled_by,
                    'cancelled_at' => $sale->cancelled_at?->toDateTimeString(),
                    'auto_voided_receipts' => $receiptNumbers,
                    'auto_voided_returns' => $returnNumbers,
                    'scrap_reversed_kg' => $scrapWeight,
                    'balance_due' => (float) $sale->balance_due,
                ],
            );

            return redirect()->route('sales.show', $sale)
                ->with('success', 'Invoice cancelled successfully. Stock, buyer ledger, linked returns, receipts and linked scrap were reversed safely.');
        });
    }

    public function print(Sale $sale, CustomerLedgerService $customerLedgerService)
    {
        $sale->load(['customer', 'items', 'payments', 'returns', 'scrapTransactions']);
        $currentBalance = $sale->customer ? $customerLedgerService->currentBalance($sale->customer) : 0;

        return view('sales.print', compact('sale', 'currentBalance'));
    }

    /**
     * Handle bulk invoice printing (selected or filtered).
     */
    public function printMultiple(Request $request, CustomerLedgerService $customerLedgerService)
    {
        $vehicleNumber = trim($request->validate(['vehicle_number' => ['nullable', 'string', 'max:255']])['vehicle_number'] ?? '');

        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer', 'min:1'],
            'payment_status' => ['nullable', 'in:paid,partial,unpaid'],
            'status' => ['nullable', 'in:active,cancelled'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $mode = $request->validate(['action' => ['required', 'in:selected,filtered']])['action'];
        $ids = [];
        if ($mode === 'selected') {
            // Validate the array size before expanding per-record database checks.
            $request->validate(['selected_sales' => ['required', 'array', 'min:1', 'max:'.PrintLimits::DOCUMENTS]]);
            $ids = $request->validate([
                'selected_sales.*' => ['required', 'integer', 'distinct', 'exists:sales,id'],
            ])['selected_sales'];
        }
        if ($mode === 'selected') {
            $sales = PrintLimits::fetch(Sale::query()
                ->with(['supplier', 'customer', 'items', 'payments', 'returns', 'scrapTransactions'])
                ->whereIn('id', $ids), PrintLimits::DOCUMENTS);
        } else {
            $sales = PrintLimits::fetch(Sale::query()
                ->with(['supplier', 'customer', 'items', 'payments', 'returns', 'scrapTransactions'])
                ->when($request->filled('search'), function ($q) use ($request) {
                    $search = trim((string) $request->input('search'));
                    $q->where(function ($sub) use ($search) {
                        $sub->where('invoice_number', 'like', "%{$search}%")
                            ->orWhereHas('supplier', fn ($buyer) => $buyer->where('name', 'like', "%{$search}%")
                                ->orWhere('business_name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%"))
                            ->orWhere('guest_name', 'like', "%{$search}%")
                            ->orWhere('guest_mobile', 'like', "%{$search}%")
                            ->orWhereHas('customer', fn($c) => $c
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('business_name', 'like', "%{$search}%")
                                ->orWhere('mobile', 'like', "%{$search}%"))
                            ->orWhereHas('items', fn($i) => $i
                                ->where('product_model_snapshot', 'like', "%{$search}%")
                                ->orWhere('company_name_snapshot', 'like', "%{$search}%"));
                    });
                })
                ->when($vehicleNumber !== '', fn($q) => $q->whereLike('vehicle_number', "%{$vehicleNumber}%"))
                ->when($request->filled('customer_id'), fn($q) => $q->where('customer_id', $request->integer('customer_id')))
                ->when($request->filled('payment_status'), fn($q) => $q->where('payment_status', $request->input('payment_status')))
                ->when(in_array($request->input('status'), ['active', 'cancelled'], true), fn($q) => $q->where('status', $request->input('status')))
                ->when($request->filled('from'), fn($q) => $q->where('invoice_date', '>=', $request->input('from')))
                ->when($request->filled('to'), fn($q) => $q->where('invoice_date', '<=', $request->input('to')))
                ->latest('invoice_date')
                ->latest('id'), PrintLimits::DOCUMENTS);
        }

        $salesWithBalance = $sales->map(function ($sale) use ($customerLedgerService) {
            $sale->current_balance = $sale->customer ? $customerLedgerService->currentBalance($sale->customer) : 0;

            return $sale;
        });

        return view('sales.print-multiple', ['sales' => $salesWithBalance]);
    }
}
