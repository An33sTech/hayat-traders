<?php

namespace App\Http\Controllers;

use App\Models\Claim;
use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Scrapper;
use App\Models\Supplier;
use App\Services\ScrapService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, ScrapService $scrapService)
    {
        $user = $request->user();
        $today = today()->toDateString();

        $access = [
            'companies' => $user->hasPermission('companies.view'),
            'products' => $user->hasPermission('products.view'),
            'stock' => $user->hasPermission('stock.view'),
            'scrap' => $user->hasPermission('scrap.view'),
            'customers' => $user->hasPermission('customers.view'),
            'suppliers' => $user->hasPermission('suppliers.view'),
            'scrappers' => $user->hasPermission('scrappers.view'),
            'sales' => $user->hasPermission('sales.view'),
            'purchases' => $user->hasPermission('purchases.view'),
            'claims' => $user->hasPermission('claims.view'),
            'expenses' => $user->hasPermission('expenses.view'),
            'customerPayments' => $user->hasPermission('payments.view') && $user->hasPermission('customers.view'),
            'companyPayments' => $user->hasPermission('payments.view') && $user->hasPermission('companies.view'),
            'scrapperPayments' => $user->hasPermission('payments.view') && $user->hasPermission('scrappers.view'),
            'supplierPayments' => $user->hasPermission('payments.view') && $user->hasPermission('suppliers.view'),
            'reports' => $user->hasPermission('reports.view'),
            'dailyReport' => $user->hasPermission('reports.daily'),
        ];

        $todaySalesQuery = Sale::query()->where('status', 'active')->where('invoice_date', $today);
        $todayPurchasesQuery = Purchase::query()->where('status', 'active')->where('source', '!=', 'company_receipt')->where('purchase_date', $today);
        $todayInvoices = CompanyInvoice::query()->where('status', 'posted')->where('invoice_date', $today);
        $todayExpensesQuery = Expense::query()->where('status', 'posted')->where('expense_date', $today);

        $todayCustomerReceipts = $access['customerPayments']
            ? (float) Payment::query()
                ->where('payment_type', 'customer_receipt')
                ->where('status', 'posted')
                ->where('payment_date', $today)
                ->sum('amount')
            : 0.0;

        $todayWalkInPaid = $access['sales']
            ? (float) Sale::query()
                ->where('status', 'active')
                ->whereNull('customer_id')->whereNull('supplier_id')
                ->where('invoice_date', $today)
                ->sum('paid_amount')
            : 0.0;

        $todaySupplierSaleReceipts = $access['supplierPayments']
            ? (float) Payment::where('payment_type', 'supplier_receivable_settlement')->whereNotNull('sale_id')
                ->where('status', 'posted')->where('payment_date', $today)->sum('amount')
            : 0.0;

        $todayStats = [
            'salesAmount' => $access['sales'] ? (float) (clone $todaySalesQuery)->sum('net_amount') : 0.0,
            'salesCount' => $access['sales'] ? (int) (clone $todaySalesQuery)->count() : 0,
            'collectedAmount' => $todayCustomerReceipts + $todayWalkInPaid + $todaySupplierSaleReceipts,
            'purchasesAmount' => $access['purchases'] ? (float) (clone $todayPurchasesQuery)->sum('net_amount') + (float) (clone $todayInvoices)->sum('total_amount') : 0.0,
            'purchasesCount' => $access['purchases'] ? (clone $todayPurchasesQuery)->count() + (clone $todayInvoices)->count() : 0,
            'expensesAmount' => $access['expenses'] ? (float) (clone $todayExpensesQuery)->sum('amount') : 0.0,
            'expensesCount' => $access['expenses'] ? (int) (clone $todayExpensesQuery)->count() : 0,
        ];

        $balances = [
            'customersReceivable' => $access['customers'] ? (float) Customer::query()->where('current_balance_cached', '>', 0)->sum('current_balance_cached') : 0.0,
            'companiesPayable' => $access['companies'] ? (float) Company::query()->where('current_balance_cached', '>', 0)->sum('current_balance_cached') : 0.0,
            'suppliersPayable' => $access['suppliers'] ? (float) Supplier::query()->where('current_balance_cached', '>', 0)->sum('current_balance_cached') : 0.0,
            'scrappersBalance' => $access['scrappers'] ? (float) Scrapper::query()->sum('current_balance_cached') : 0.0,
        ];

        $inventory = [
            'stockUnits' => $access['stock'] ? (int) Product::query()->sum('current_stock') : 0,
            'lowStockCount' => $access['stock']
                ? (int) Product::query()->where('is_active', true)->where('low_stock_level', '>', 0)->whereColumn('current_stock', '<=', 'low_stock_level')->count()
                : 0,
            'scrapStockKg' => $access['scrap'] ? (float) $scrapService->currentStock() : 0.0,
            'openClaimsCount' => $access['claims']
                ? (int) Claim::query()->whereIn('status', ['received', 'replacement_issued'])->orWhere(fn ($q) => $q->withCompany())->count()
                : 0,
        ];

        return view('dashboard.index', [
            'access' => $access,
            'todayStats' => $todayStats,
            'balances' => $balances,
            'inventory' => $inventory,
            'recentSales' => $access['sales']
                ? Sale::with('customer')->latest('invoice_date')->latest('id')->limit(5)->get()
                : collect(),
            'recentPurchases' => $access['purchases']
                ? Purchase::with(['company', 'supplier', 'postedInvoice'])->latest('purchase_date')->latest('id')->limit(5)->get()
                : collect(),
            'topDueCustomers' => $access['customers']
                ? Customer::query()->where('is_active', true)->where('current_balance_cached', '>', 0)->orderByDesc('current_balance_cached')->limit(5)->get(['id', 'name', 'business_name', 'mobile', 'current_balance_cached'])
                : collect(),
            'todayExpenses' => $access['expenses']
                ? (clone $todayExpensesQuery)->latest('id')->limit(5)->get()
                : collect(),
        ]);
    }
}
