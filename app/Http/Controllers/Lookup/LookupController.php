<?php

namespace App\Http\Controllers\Lookup;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\Customer;
use App\Models\GeneralPurchase;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Scrapper;
use App\Models\Supplier;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function customers(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['customers.view', 'sales.create', 'payments.receive', 'account_adjustments.create', 'scrap.view', 'reports.view']);
        $q = trim((string) $request->query('q', ''));

        $query = Customer::query()->where('is_active', true)
            ->select(['id', 'name', 'business_name', 'mobile', 'current_balance_cached']);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', $q.'%')
                    ->orWhere('business_name', 'like', $q.'%')
                    ->orWhere('mobile', 'like', $q.'%');
            });
        }

        // Keep the empty-query path index-friendly for very large master tables.
        // The business name is still shown in the result label, but ordering by
        // name lets MySQL use the (is_active, name) lookup index.
        $items = $query->orderBy('name')->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn (Customer $customer) => $this->customerResult($customer));

        return response()->json(['results' => $items]);
    }

    public function suppliers(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['suppliers.view', 'purchases.create', 'purchases.view', 'payments.make', 'account_adjustments.create', 'scrap.view', 'reports.view', 'incentives.view']);
        $q = trim((string) $request->query('q', ''));

        $query = Supplier::query()->where('is_active', true)
            ->select(['id', 'name', 'business_name', 'mobile', 'current_balance_cached']);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', $q.'%')
                    ->orWhere('business_name', 'like', $q.'%')
                    ->orWhere('mobile', 'like', $q.'%');
            });
        }

        // Keep the empty-query path index-friendly for very large master tables.
        // The business name is still shown in the result label, but ordering by
        // name lets MySQL use the (is_active, name) lookup index.
        $items = $query->orderBy('name')->orderBy('id')
            ->limit(20)
            ->get()
            ->map(fn (Supplier $supplier) => $this->supplierResult($supplier));

        return response()->json(['results' => $items]);
    }

    public function companies(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['companies.view', 'purchases.create', 'reports.view']);
        $q = trim((string) $request->query('q', ''));
        $query = Company::query()->where('is_active', true)->select(['id', 'name']);

        if ($q !== '') {
            $query->where('name', 'like', $q.'%');
        }

        return response()->json(['results' => $query->orderBy('name')->limit(20)->get()->map(fn (Company $company) => [
            'id' => $company->id,
            'text' => $company->name,
            'subtitle' => 'Battery manufacturer / source',
        ])]);
    }

    public function scrappers(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['scrappers.view', 'scrap.view', 'scrap.purchase', 'scrap.sell', 'reports.view']);
        $q = trim((string) $request->query('q', ''));

        $query = Scrapper::query()->where('is_active', true)
            ->select(['id', 'name', 'business_name', 'mobile', 'current_balance_cached']);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', $q.'%')
                    ->orWhere('business_name', 'like', $q.'%')
                    ->orWhere('mobile', 'like', $q.'%');
            });
        }

        $items = $query->orderBy('name')->orderBy('id')->limit(20)->get()->map(fn (Scrapper $scrapper) => $this->scrapperResult($scrapper));

        return response()->json(['results' => $items]);
    }

    public function customerCredits(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['payments.settle']);
        $q = trim((string) $request->query('q', ''));

        $query = Customer::query()->where('is_active', true)->where('current_balance_cached', '<=', -0.5)
            ->select(['id', 'name', 'business_name', 'mobile', 'current_balance_cached']);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', $q.'%')
                    ->orWhere('business_name', 'like', $q.'%')
                    ->orWhere('mobile', 'like', $q.'%');
            });
        }

        return response()->json(['results' => $query
            ->orderBy('current_balance_cached')
            ->limit(20)
            ->get()
            ->map(fn (Customer $customer) => $this->customerResult($customer))]);
    }

    public function supplierReceivables(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['payments.settle']);
        $q = trim((string) $request->query('q', ''));

        $query = Supplier::query()->where('is_active', true)->where('current_balance_cached', '<=', -0.5)
            ->select(['id', 'name', 'business_name', 'mobile', 'current_balance_cached']);

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('name', 'like', $q.'%')
                    ->orWhere('business_name', 'like', $q.'%')
                    ->orWhere('mobile', 'like', $q.'%');
            });
        }

        return response()->json(['results' => $query
            ->orderBy('current_balance_cached')
            ->limit(20)
            ->get()
            ->map(fn (Supplier $supplier) => $this->supplierResult($supplier))]);
    }

    public function products(Request $request): JsonResponse
    {
        $this->requireAnyPermission($request, ['products.view', 'sales.create', 'purchases.create', 'purchases.update', 'claims.create', 'stock.view', 'stock.adjust', 'reports.view']);
        $q = trim((string) $request->query('q', ''));
        $isSaleContext = $request->query('context') === 'sale';
        $isReceipt = $request->query('context') === 'company_receipt';
        $context = $isReceipt || $request->query('context') === 'purchase' ? 'purchase' : 'sale';
        if ($context === 'purchase') {
            abort_unless(
                $request->user()?->hasPermission('purchases.create') || $request->user()?->hasPermission('purchases.update') || $request->user()?->hasPermission('products.prices'),
                403,
            );
        }

        $query = Product::query()->with('company:id,name')->where('is_active', true)
            ->select(['id', 'company_id', 'model', 'capacity', 'voltage', 'purchase_price', 'selling_price', 'current_stock']);

        if ($companyId = $request->integer('company_id')) {
            $query->where('company_id', $companyId);
        } elseif ($isReceipt) {
            return response()->json(['results' => []]);
        }

        if ($request->boolean('opening_only')) {
            $query->whereDoesntHave('stockMovements');
        }

        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('model', 'like', $q.'%')
                    ->orWhere(fn ($specs) => $specs->matchingSpecification($q, true))
                    ->orWhereHas('company', fn ($company) => $company->where('name', 'like', $q.'%'));
            });
        }

        $items = $query->orderBy('model')->limit(20)->get()->map(function (Product $product) use ($context, $isSaleContext, $isReceipt) {
            $price = $context === 'purchase' ? (float) $product->purchase_price : (float) $product->selling_price;
            $parts = array_filter([$product->company?->name, $product->model, $product->capacity_display, $product->voltage_display]);
            $stock = (int) $product->current_stock;
            $outOfStock = $isSaleContext && $stock <= 0;

            return [
                'id' => $product->id,
                'text' => implode(' · ', $parts),
                'subtitle' => $isReceipt ? 'Stock: '.number_format($stock) : ($outOfStock ? 'Out of stock (0)' : 'Stock: '.number_format($stock)).' · '.($context === 'purchase' ? 'Purchase' : 'Sale').' rate: Rs. '.number_format($price, 0),
                'disabled' => $outOfStock,
                'meta' => [
                    'stock' => $stock,
                    'price' => $isReceipt ? null : $price,
                    'company' => $product->company?->name,
                    'company_id' => $product->company_id,
                    'model' => $product->model,
                ],
            ];
        });

        return response()->json(['results' => $items]);
    }

    public function customerOpenSales(Request $request, Customer $customer): JsonResponse
    {
        $this->requireAnyPermission($request, ['payments.receive', 'sales.view']);

        $sales = Sale::query()->where('customer_id', $customer->id)
            ->where('status', 'active')->where('balance_due', '>=', 0.5)
            ->orderByDesc('invoice_date')->orderByDesc('id')->limit(50)
            ->get(['id', 'invoice_number', 'invoice_date', 'balance_due'])
            ->map(fn (Sale $sale) => [
                'id' => $sale->id,
                'text' => $sale->invoice_number,
                'subtitle' => $sale->invoice_date?->format('d M Y').' · Due Rs. '.number_format((float) $sale->balance_due, 0),
                'meta' => ['due' => round((float) $sale->balance_due, 0)],
            ]);

        return response()->json(['results' => $sales]);
    }

    public function supplierOpenPurchases(Request $request, Supplier $supplier): JsonResponse
    {
        $this->requireAnyPermission($request, ['payments.make', 'purchases.view']);

        $purchases = GeneralPurchase::query()->where('supplier_id', $supplier->id)
            ->where('status', 'active')->where('balance_due', '>=', 0.5)
            ->orderByDesc('purchase_date')->orderByDesc('id')->limit(50)
            ->get(['id', 'purchase_number', 'purchase_date', 'balance_due'])
            ->map(fn (GeneralPurchase $purchase) => [
                'id' => $purchase->id,
                'text' => $purchase->purchase_number,
                'subtitle' => $purchase->purchase_date?->format('d M Y').' · Due Rs. '.number_format((float) $purchase->balance_due, 0),
                'meta' => ['due' => round((float) $purchase->balance_due, 0)],
            ]);

        $batteryPurchases = Purchase::query()->where('supplier_id', $supplier->id)->where('source', 'supplier')
            ->where('status', 'active')->where('balance_due', '>=', 0.5)->latest('purchase_date')->latest('id')->limit(50)->get()
            ->map(fn (Purchase $purchase) => [
                'id' => $purchase->id,
                'text' => $purchase->purchase_number,
                'subtitle' => $purchase->purchase_date->format('d M Y').' · Due Rs. '.number_format((float) $purchase->balance_due, 0),
                'meta' => ['field' => 'purchase_id', 'due' => (float) $purchase->balance_due],
            ]);

        return response()->json(['results' => $batteryPurchases->concat($purchases)->values()]);
    }

    public function companyOpenPurchases(Request $request, Company $company): JsonResponse
    {
        $this->requireAnyPermission($request, ['payments.make', 'purchases.view']);

        $purchases = Purchase::query()->where('company_id', $company->id)
            ->where('status', 'active')->where('balance_due', '>=', 0.5)
            ->orderByDesc('purchase_date')->orderByDesc('id')->limit(50)
            ->get(['id', 'purchase_number', 'purchase_date', 'balance_due'])
            ->map(fn (Purchase $purchase) => [
                'id' => $purchase->id,
                'text' => $purchase->purchase_number,
                'subtitle' => $purchase->purchase_date?->format('d M Y').' · Due Rs. '.number_format((float) $purchase->balance_due, 0),
                'meta' => ['due' => round((float) $purchase->balance_due, 0)],
            ]);

        $invoices = CompanyInvoice::query()->where('company_id', $company->id)->where('status', 'posted')
            ->paymentStatus('open')->withPaymentTotals()->latest('invoice_date')->latest('id')->limit(50)->get()
            ->map(fn (CompanyInvoice $invoice) => [
                'id' => $invoice->id,
                'text' => $invoice->invoice_number,
                'subtitle' => $invoice->invoice_date->format('d M Y').' · Due Rs. '.number_format($invoice->balance_due, 0),
                'meta' => ['field' => 'company_invoice_id', 'due' => $invoice->balance_due],
            ])->collect();

        return response()->json(['results' => $invoices->concat($purchases)->values()]);
    }

    public function companyUnbilledReceipts(Request $request, Company $company): JsonResponse
    {
        $this->requireAnyPermission($request, ['purchases.create']);

        $receipts = Purchase::query()->where('company_id', $company->id)->where('source', 'company_receipt')
            ->where('status', 'active')->whereDoesntHave('postedInvoice')
            ->whereHas('items', fn ($query) => $query->whereColumn('quantity', '>', 'returned_quantity'))
            ->when($request->filled('q'), fn ($query) => $query->where('purchase_number', 'like', '%'.$request->input('q').'%'))
            ->withSum('items as received_units', 'quantity')->withSum('items as returned_units', 'returned_quantity')
            ->latest('purchase_date')->latest('id')->limit(50)->get()
            ->map(fn (Purchase $receipt) => [
                'id' => $receipt->id,
                'text' => $receipt->purchase_number,
                'subtitle' => $receipt->purchase_date->format('d M Y').' · '.($receipt->received_units - $receipt->returned_units).' units to invoice',
            ]);

        return response()->json(['results' => $receipts]);
    }

    public function quickCustomer(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('customers.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:180'],
            'mobile' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $customer = Customer::create($data + [
            'opening_balance' => 0,
            'opening_balance_type' => 'receivable',
            'is_active' => true,
        ]);
        $auditLogger->log('customers.quick_created', $customer, "Customer {$customer->name} created from a transaction screen.");

        return response()->json(['item' => $this->customerResult($customer)], 201);
    }

    public function quickSupplier(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('suppliers.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:180'],
            'mobile' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier = Supplier::create($data + [
            'opening_balance' => 0,
            'opening_balance_type' => 'payable',
            'is_active' => true,
        ]);
        $auditLogger->log('suppliers.quick_created', $supplier, "Supplier {$supplier->name} created from a transaction screen.");

        return response()->json(['item' => $this->supplierResult($supplier)], 201);
    }

    public function quickScrapper(Request $request, AuditLogger $auditLogger): JsonResponse
    {
        abort_unless($request->user()?->hasPermission('scrappers.manage'), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:180'],
            'mobile' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
        ]);

        $scrapper = Scrapper::create($data + [
            'opening_balance' => 0,
            'opening_balance_type' => 'payable',
            'is_active' => true,
        ]);
        $auditLogger->log('scrappers.quick_created', $scrapper, "Scrapper {$scrapper->name} created from a transaction screen.");

        return response()->json(['item' => $this->scrapperResult($scrapper)], 201);
    }

    private function customerResult(Customer $customer): array
    {
        $label = $customer->business_name ?: $customer->name;

        return [
            'id' => $customer->id,
            'text' => $label.($customer->mobile ? ' · '.$customer->mobile : ''),
            'subtitle' => $this->customerBalanceText(round((float) $customer->current_balance_cached, 0)),
            'meta' => ['balance' => round((float) $customer->current_balance_cached, 0), 'mobile' => $customer->mobile],
        ];
    }

    private function supplierResult(Supplier $supplier): array
    {
        $label = $supplier->business_name ?: $supplier->name;

        return [
            'id' => $supplier->id,
            'text' => $label.($supplier->mobile ? ' · '.$supplier->mobile : ''),
            'subtitle' => $this->supplierBalanceText(round((float) $supplier->current_balance_cached, 0)),
            'meta' => ['balance' => round((float) $supplier->current_balance_cached, 0), 'mobile' => $supplier->mobile],
        ];
    }

    private function scrapperResult(Scrapper $scrapper): array
    {
        $label = $scrapper->business_name ?: $scrapper->name;

        return [
            'id' => $scrapper->id,
            'text' => $label.($scrapper->mobile ? ' · '.$scrapper->mobile : ''),
            'subtitle' => $this->scrapperBalanceText(round((float) $scrapper->current_balance_cached, 0)),
            'meta' => ['balance' => round((float) $scrapper->current_balance_cached, 0), 'mobile' => $scrapper->mobile],
        ];
    }

    private function customerBalanceText(float $balance): string
    {
        if ($balance > 0) {
            return 'Outstanding: Rs. '.number_format($balance, 0);
        }
        if ($balance < 0) {
            return 'Customer credit: Rs. '.number_format(abs($balance), 0);
        }

        return 'Account settled';
    }

    private function supplierBalanceText(float $balance): string
    {
        if ($balance > 0) {
            return 'Payable: Rs. '.number_format($balance, 0);
        }
        if ($balance < 0) {
            return 'Supplier owes: Rs. '.number_format(abs($balance), 0);
        }

        return 'Account settled';
    }

    private function scrapperBalanceText(float $balance): string
    {
        if ($balance > 0) {
            return 'Payable: Rs. '.number_format($balance, 0);
        }
        if ($balance < 0) {
            return 'Receivable: Rs. '.number_format(abs($balance), 0);
        }

        return 'Account settled';
    }

    private function requireAnyPermission(Request $request, array $permissions): void
    {
        $user = $request->user();
        abort_unless($user && collect($permissions)->contains(fn ($permission) => $user->hasPermission($permission)), 403);
    }
}
