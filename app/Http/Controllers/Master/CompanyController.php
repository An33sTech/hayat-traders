<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreCompanyRequest;
use App\Http\Requests\Master\UpdateCompanyRequest;
use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\PurchaseReturn;
use App\Models\CompanyIncentiveCredit;
use App\Models\CompanyPolicy;
use App\Models\PriceList;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturnItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturnItem;
use App\Services\AuditLogger;
use App\Services\CompanyLedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function index(Request $request)
    {
        $balanceSort = $request->input('balance_sort');

        $companies = Company::query()
            ->withCount('products')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->input('status') === 'active'))
            ->when(in_array($balanceSort, ['highest_payable', 'payable_desc', 'payable'], true), fn ($query) => $query->orderByDesc('current_balance_cached'))
            ->when(in_array($balanceSort, ['highest_receivable', 'receivable_desc', 'receivable'], true), fn ($query) => $query->orderBy('current_balance_cached', 'asc'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('masters.companies.index', compact('companies'));
    }

    public function show(Request $request, Company $company)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? $request->date('from')->toDateString() : null;
        $to = $request->filled('to') ? $request->date('to')->toDateString() : null;

        $salesBase = Sale::query()
            ->where('status', 'active')
            ->whereHas('items', fn (Builder $query) => $query->where('company_id_snapshot', $company->id));
        $purchasesBase = Purchase::query()
            ->where('status', 'active')
            ->whereHas('items', fn (Builder $query) => $query->where('company_id_snapshot', $company->id));

        if ($from) {
            $salesBase->where('invoice_date', '>=', $from);
            $purchasesBase->where('purchase_date', '>=', $from);
        }
        if ($to) {
            $salesBase->where('invoice_date', '<=', $to);
            $purchasesBase->where('purchase_date', '<=', $to);
        }

        $saleItemQuery = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.status', 'active')
            ->where('sale_items.company_id_snapshot', $company->id);
        $purchaseItemQuery = PurchaseItem::query()
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchases.status', 'active')
            ->where('purchase_items.company_id_snapshot', $company->id);
        $saleReturnQuery = SaleReturnItem::query()
            ->join('sale_returns', 'sale_returns.id', '=', 'sale_return_items.sale_return_id')
            ->join('sales', 'sales.id', '=', 'sale_returns.sale_id')
            ->where('sale_returns.status', 'posted')
            ->where('sales.status', 'active')
            ->where('sale_return_items.company_id_snapshot', $company->id);
        $purchaseReturnQuery = PurchaseReturnItem::query()
            ->join('purchase_returns', 'purchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->join('purchases', 'purchases.id', '=', 'purchase_returns.purchase_id')
            ->where('purchase_returns.status', 'posted')
            ->where('purchases.status', 'active')
            ->where('purchase_return_items.company_id_snapshot', $company->id);

        if ($from) {
            $saleItemQuery->where('sales.invoice_date', '>=', $from);
            $purchaseItemQuery->where('purchases.purchase_date', '>=', $from);
            $saleReturnQuery->where('sale_returns.return_date', '>=', $from);
            $purchaseReturnQuery->where('purchase_returns.return_date', '>=', $from);
        }
        if ($to) {
            $saleItemQuery->where('sales.invoice_date', '<=', $to);
            $purchaseItemQuery->where('purchases.purchase_date', '<=', $to);
            $saleReturnQuery->where('sale_returns.return_date', '<=', $to);
            $purchaseReturnQuery->where('purchase_returns.return_date', '<=', $to);
        }

        $salesValue = (float) (clone $saleItemQuery)->sum('sale_items.net_line_total');
        $salesReturns = (float) (clone $saleReturnQuery)->sum('sale_return_items.line_total');
        $invoices = CompanyInvoice::query()->where('company_id', $company->id)->where('status', 'posted')
            ->when($from, fn ($query) => $query->where('invoice_date', '>=', $from))
            ->when($to, fn ($query) => $query->where('invoice_date', '<=', $to));
        $returnCredits = PurchaseReturn::query()->where('company_id', $company->id)->where('status', 'posted')->whereNotNull('credit_date')
            ->when($from, fn ($query) => $query->where('credit_date', '>=', $from))
            ->when($to, fn ($query) => $query->where('credit_date', '<=', $to));
        $purchaseValue = (float) (clone $purchaseItemQuery)->sum('purchase_items.line_total') + (float) $invoices->sum('total_amount');
        $purchaseReturns = (float) (clone $purchaseReturnQuery)->sum('purchase_return_items.line_total') + (float) $returnCredits->sum('total_amount');

        $policies = CompanyPolicy::query()
            ->where('company_id', $company->id)
            ->with('postedCredits')
            ->latest('period_month')
            ->limit(12)
            ->get();

        $policySummary = CompanyPolicy::query()
            ->where('company_id', $company->id)
            ->with('postedCredits')
            ->get();

        return view('masters.companies.show', [
            'company' => $company,
            'from' => $from,
            'to' => $to,
            'summary' => [
                'product_count' => Product::where('company_id', $company->id)->count(),
                'stock_units' => (int) Product::where('company_id', $company->id)->sum('current_stock'),
                'sales_value' => $salesValue,
                'sales_returns' => $salesReturns,
                'net_sales' => $salesValue - $salesReturns,
                'purchase_value' => $purchaseValue,
                'purchase_returns' => $purchaseReturns,
                'net_purchases' => $purchaseValue - $purchaseReturns,
                'expected_incentives' => (float) $policySummary->sum('expected_amount'),
                'received_incentives' => (float) $policySummary->sum(fn (CompanyPolicy $policy) => $policy->received_amount),
                'pending_incentives' => (float) $policySummary->sum(fn (CompanyPolicy $policy) => $policy->pending_amount),
            ],
            'recentSales' => $salesBase->with('customer')->latest('invoice_date')->latest('id')->limit(10)->get(),
            'recentPurchases' => $purchasesBase->with(['company', 'supplier', 'postedInvoice'])->latest('purchase_date')->latest('id')->limit(10)->get(),
            'products' => Product::where('company_id', $company->id)->orderBy('model')->paginate(25, ['*'], 'company_products_page')->withQueryString(),
            'priceLists' => PriceList::where('company_id', $company->id)->latest('period_month')->latest('version')->limit(8)->get(),
            'policies' => $policies,
        ]);
    }

    public function create()
    {
        return view('masters.companies.create');
    }

    public function store(StoreCompanyRequest $request, CompanyLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $data = $request->validated();
        $data['opening_balance'] = $data['opening_balance'] ?? 0;
        $data['opening_balance_type'] = $data['opening_balance_type'] ?? 'payable';
        $data['is_active'] = $request->boolean('is_active', true);

        $company = Company::create($data);
        $ledgerService->syncOpeningBalance($company, $request->user()->id);

        $auditLogger->log(
            'companies.created',
            $company,
            "Battery company {$company->name} created.",
            null,
            $company->only(['name', 'contact_person', 'phone', 'address', 'is_active'])
        );

        return redirect()->route('companies.index')->with('success', 'Battery company created successfully.');
    }

    public function edit(Company $company)
    {
        return view('masters.companies.edit', compact('company'));
    }

    public function update(UpdateCompanyRequest $request, Company $company, CompanyLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $old = $company->only(['name', 'contact_person', 'phone', 'address', 'is_active']);
        $data = $request->validated();
        $data['opening_balance'] = $data['opening_balance'] ?? $company->opening_balance;
        $data['opening_balance_type'] = $data['opening_balance_type'] ?? $company->opening_balance_type;
        $data['is_active'] = $request->boolean('is_active');

        $company->update($data);
        $ledgerService->syncOpeningBalance($company, $request->user()->id);

        $auditLogger->log(
            'companies.updated',
            $company,
            "Battery company {$company->name} updated.",
            $old,
            $company->fresh()->only(['name', 'contact_person', 'phone', 'address', 'is_active'])
        );

        return redirect()->route('companies.index')->with('success', 'Battery company updated successfully.');
    }

    public function toggleStatus(Request $request, Company $company, AuditLogger $auditLogger)
    {
        abort_unless($request->user()->hasPermission('companies.manage'), 403);

        $old = ['is_active' => $company->is_active];
        $company->update(['is_active' => ! $company->is_active]);

        $auditLogger->log(
            'companies.status_changed',
            $company,
            "Battery company {$company->name} status changed.",
            $old,
            ['is_active' => $company->is_active]
        );

        return back()->with('success', $company->is_active ? 'Company enabled.' : 'Company disabled.');
    }

    public function statement(Request $request, Company $company)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? CarbonImmutable::parse($request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? CarbonImmutable::parse($request->input('to'))->endOfDay() : null;

        $openingBalance = 0.0;
        if ($from) {
            $lastBefore = $company->ledgerEntries()
                ->where('entry_date', '<', $from)
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->first(['balance_after']);
            $openingBalance = (float) ($lastBefore?->balance_after ?? 0);
        }

        $entries = $company->ledgerEntries()
            ->when($from, fn ($q) => $q->where('entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('entry_date', '<=', $to))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $totalDebits = (float) $entries->sum('debit');
        $totalCredits = (float) $entries->sum('credit');
        $closingBalance = $entries->isNotEmpty() ? (float) $entries->last()->balance_after : $openingBalance;

        $pendingIncentives = CompanyIncentiveCredit::query()
            ->with('policy')
            ->where('company_id', $company->id)
            ->where('status', 'pending')
            ->when($from, fn ($q) => $q->where('credit_date', '>=', $from->toDateString()))
            ->when($to, fn ($q) => $q->where('credit_date', '<=', $to->toDateString()))
            ->orderBy('credit_date')
            ->orderBy('id')
            ->get();

        return view('masters.statements.print', [
            'party' => $company,
            'partyType' => 'company',
            'from' => $from,
            'to' => $to,
            'openingBalance' => $openingBalance,
            'entries' => $entries,
            'totalDebits' => $totalDebits,
            'totalCredits' => $totalCredits,
            'closingBalance' => $closingBalance,
            'pendingIncentives' => $pendingIncentives,
            'pendingIncentivesTotal' => round((float) $pendingIncentives->sum('amount'), 2),
        ]);
    }
}
