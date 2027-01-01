<?php

use App\Http\Controllers\AccountAdjustment\AccountAdjustmentController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordRecoveryController;
use App\Http\Controllers\Auth\TwoFactorSecurityController;
use App\Http\Controllers\Claim\ClaimController;
use App\Http\Controllers\Claim\ClaimDispatchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Expense\ExpenseController;
use App\Http\Controllers\Incentive\CompanyIncentiveController;
use App\Http\Controllers\Lookup\LookupController;
use App\Http\Controllers\Master\CompanyController;
use App\Http\Controllers\Master\CustomerController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\ScrapperController;
use App\Http\Controllers\Master\SupplierController;
use App\Http\Controllers\Payment\CompanyPaymentController;
use App\Http\Controllers\Payment\CustomerCreditSettlementController;
use App\Http\Controllers\Payment\CustomerReceiptController;
use App\Http\Controllers\Payment\PaymentPrintController;
use App\Http\Controllers\Payment\ScrapperPaymentController;
use App\Http\Controllers\Payment\SupplierPaymentController;
use App\Http\Controllers\Payment\SupplierReceivableSettlementController;
use App\Http\Controllers\PriceList\PriceListController;
use App\Http\Controllers\Purchase\CompanyInvoiceController;
use App\Http\Controllers\Purchase\GeneralPurchaseController;
use App\Http\Controllers\Purchase\PurchaseController;
use App\Http\Controllers\Purchase\PurchaseReturnController;
use App\Http\Controllers\Report\ReportController;
use App\Http\Controllers\Sale\SaleController;
use App\Http\Controllers\Sale\SaleReturnController;
use App\Http\Controllers\Scrap\ScrapController;
use App\Http\Controllers\Stock\StockController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController;

Route::get('/', fn() => auth()->check() ? redirect()->route('dashboard') : redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:login')->name('login.store');

    Route::controller(PasswordRecoveryController::class)->middleware('no-store')->group(function () {
        Route::view('/forgot-password', 'auth.forgot-password')->name('password.request');
        Route::post('/forgot-password', 'send')->middleware('throttle:5,1,forgot:')->name('password.email');
        Route::get('/reset-password/{token}', 'edit')->name('password.reset');
        Route::post('/reset-password', 'reset')->middleware('throttle:10,1,reset:')->name('password.store');
    });

    Route::get('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'create'])->name('two-factor.login');
    Route::post('/two-factor-challenge', [TwoFactorAuthenticatedSessionController::class, 'store'])->middleware('throttle:two-factor')->name('two-factor.login.store');
});

Route::middleware(['auth', 'active', 'password.changed', 'no-store'])->group(function () {
    Route::prefix('security/two-factor')->name('security.two-factor')->group(function () {
        Route::get('/', [TwoFactorSecurityController::class, 'index']);
        Route::post('/enable', [TwoFactorSecurityController::class, 'enable'])->middleware('throttle:5,1')->name('.enable');
        Route::post('/confirm', [TwoFactorSecurityController::class, 'confirm'])->middleware('throttle:5,1')->name('.confirm');
        Route::delete('/', [TwoFactorSecurityController::class, 'disable'])->middleware('throttle:5,1')->name('.disable');
        Route::post('/recovery-codes', [TwoFactorSecurityController::class, 'regenerateRecoveryCodes'])->middleware('throttle:5,1')->name('.regenerate-recovery-codes');
    });

    Route::prefix('lookups')->name('lookups.')->middleware('throttle:120,1')->group(function () {
        Route::get('/customers', [LookupController::class, 'customers'])->name('customers');
        Route::get('/suppliers', [LookupController::class, 'suppliers'])->name('suppliers');
        Route::get('/companies', [LookupController::class, 'companies'])->name('companies');
        Route::get('/scrappers', [LookupController::class, 'scrappers'])->name('scrappers');
        Route::get('/customer-credits', [LookupController::class, 'customerCredits'])->name('customer-credits');
        Route::get('/supplier-receivables', [LookupController::class, 'supplierReceivables'])->name('supplier-receivables');
        Route::get('/products', [LookupController::class, 'products'])->name('products');
        Route::get('/customers/{customer}/open-sales', [LookupController::class, 'customerOpenSales'])->name('customers.open-sales');
        Route::get('/suppliers/{supplier}/open-purchases', [LookupController::class, 'supplierOpenPurchases'])->name('suppliers.open-purchases');
        Route::get('/companies/{company}/unbilled-receipts', [LookupController::class, 'companyUnbilledReceipts'])->name('companies.unbilled-receipts');
        Route::get('/companies/{company}/open-purchases', [LookupController::class, 'companyOpenPurchases'])->name('companies.open-purchases');
        Route::post('/customers/quick-create', [LookupController::class, 'quickCustomer'])->middleware('permission:customers.manage')->name('customers.quick-create');
        Route::post('/suppliers/quick-create', [LookupController::class, 'quickSupplier'])->middleware('permission:suppliers.manage')->name('suppliers.quick-create');
        Route::post('/scrappers/quick-create', [LookupController::class, 'quickScrapper'])->middleware('permission:scrappers.manage')->name('scrappers.quick-create');
    });
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view')
        ->name('dashboard');

    Route::prefix('companies')->name('companies.')->group(function () {
        Route::get('/', [CompanyController::class, 'index'])->middleware('permission:companies.view')->name('index');
        Route::get('/create', [CompanyController::class, 'create'])->middleware('permission:companies.manage')->name('create');
        Route::post('/', [CompanyController::class, 'store'])->middleware('permission:companies.manage')->name('store');
        Route::get('/{company}/edit', [CompanyController::class, 'edit'])->middleware('permission:companies.manage')->name('edit');
        Route::put('/{company}', [CompanyController::class, 'update'])->middleware('permission:companies.manage')->name('update');
        Route::patch('/{company}/status', [CompanyController::class, 'toggleStatus'])->middleware('permission:companies.manage')->name('toggle-status');
        Route::get('/{company}/statement', [CompanyController::class, 'statement'])->middleware('permission:companies.view')->name('statement');
        Route::get('/{company}', [CompanyController::class, 'show'])->middleware('permission:companies.view')->name('show');
    });

    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->middleware('permission:products.view')->name('index');
        Route::get('/create', [ProductController::class, 'create'])->middleware('permission:products.manage')->name('create');
        Route::post('/', [ProductController::class, 'store'])->middleware('permission:products.manage')->name('store');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.manage')->name('edit');
        Route::put('/{product}', [ProductController::class, 'update'])->middleware('permission:products.manage')->name('update');
        Route::patch('/{product}/status', [ProductController::class, 'toggleStatus'])->middleware('permission:products.manage')->name('toggle-status');
    });

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->middleware('permission:customers.manage')->name('create');
        Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customers.manage')->name('store');
        Route::get('/{customer}/statement', [CustomerController::class, 'statement'])->middleware('permission:customers.view')->name('statement');
        Route::get('/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.manage')->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.manage')->name('update');
        Route::patch('/{customer}/status', [CustomerController::class, 'toggleStatus'])->middleware('permission:customers.manage')->name('toggle-status');
    });

    Route::prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [SupplierController::class, 'index'])->middleware('permission:suppliers.view')->name('index');
        Route::get('/create', [SupplierController::class, 'create'])->middleware('permission:suppliers.manage')->name('create');
        Route::post('/', [SupplierController::class, 'store'])->middleware('permission:suppliers.manage')->name('store');
        Route::get('/{supplier}/statement', [SupplierController::class, 'statement'])->middleware('permission:suppliers.view')->name('statement');
        Route::get('/{supplier}', [SupplierController::class, 'show'])->middleware('permission:suppliers.view')->name('show');
        Route::get('/{supplier}/edit', [SupplierController::class, 'edit'])->middleware('permission:suppliers.manage')->name('edit');
        Route::put('/{supplier}', [SupplierController::class, 'update'])->middleware('permission:suppliers.manage')->name('update');
        Route::patch('/{supplier}/status', [SupplierController::class, 'toggleStatus'])->middleware('permission:suppliers.manage')->name('toggle-status');
    });

    Route::prefix('scrappers')->name('scrappers.')->group(function () {
        Route::get('/', [ScrapperController::class, 'index'])->middleware('permission:scrappers.view')->name('index');
        Route::get('/create', [ScrapperController::class, 'create'])->middleware('permission:scrappers.manage')->name('create');
        Route::post('/', [ScrapperController::class, 'store'])->middleware('permission:scrappers.manage')->name('store');
        Route::get('/{scrapper}/statement', [ScrapperController::class, 'statement'])->middleware('permission:scrappers.view')->name('statement');
        Route::get('/{scrapper}', [ScrapperController::class, 'show'])->middleware('permission:scrappers.view')->name('show');
        Route::get('/{scrapper}/edit', [ScrapperController::class, 'edit'])->middleware('permission:scrappers.manage')->name('edit');
        Route::put('/{scrapper}', [ScrapperController::class, 'update'])->middleware('permission:scrappers.manage')->name('update');
        Route::patch('/{scrapper}/status', [ScrapperController::class, 'toggleStatus'])->middleware('permission:scrappers.manage')->name('toggle-status');
    });

    Route::prefix('sales')->name('sales.')->group(function () {
        Route::get('/', [SaleController::class, 'index'])->middleware('permission:sales.view')->name('index');
        Route::get('/create', [SaleController::class, 'create'])->middleware('permission:sales.create')->name('create');
        Route::post('/', [SaleController::class, 'store'])->middleware('permission:sales.create')->name('store');
        Route::get('/{sale}', [SaleController::class, 'show'])->middleware('permission:sales.view')->name('show');
        Route::get('/{sale}/edit', [SaleController::class, 'edit'])->middleware('permission:sales.update')->name('edit');
        Route::put('/{sale}', [SaleController::class, 'update'])->middleware('permission:sales.update')->name('update');
        Route::post('/{sale}/cancel', [SaleController::class, 'cancel'])->middleware('permission:sales.cancel')->name('cancel');
        Route::get('/{sale}/print', [SaleController::class, 'print'])->middleware('permission:sales.print')->name('print');
        Route::post('/print-multiple', [SaleController::class, 'printMultiple'])->middleware('permission:sales.print')->middleware('throttle:bulk-print')->name('print-multiple');
        Route::get('/{sale}/returns/create', [SaleReturnController::class, 'create'])->middleware('permission:sales.return')->name('returns.create');
        Route::post('/{sale}/returns', [SaleReturnController::class, 'store'])->middleware('permission:sales.return')->name('returns.store');
        Route::get('/{sale}/returns/{saleReturn}/print', [SaleReturnController::class, 'print'])->middleware('permission:sales.print')->name('returns.print');
        Route::post('/{sale}/returns/{saleReturn}/void', [SaleReturnController::class, 'void'])->middleware('permission:sales.return.void')->name('returns.void');
    });

    Route::prefix('claims')->name('claims.')->group(function () {
        Route::get('/', [ClaimController::class, 'index'])->middleware('permission:claims.view')->name('index');
        Route::get('/create', [ClaimController::class, 'create'])->middleware('permission:claims.create')->name('create');
        Route::post('/', [ClaimController::class, 'store'])->middleware('permission:claims.create')->name('store');
        Route::get('/stock', [ClaimController::class, 'stock'])->middleware('permission:claims.view')->name('stock');
        Route::get('/{claim}', [ClaimController::class, 'show'])->middleware('permission:claims.view')->name('show');
        Route::get('/{claim}/edit', [ClaimController::class, 'edit'])->middleware('permission:claims.create')->name('edit');
        Route::put('/{claim}', [ClaimController::class, 'update'])->middleware('permission:claims.create')->name('update');
        Route::post('/{claim}/issue-replacement', [ClaimController::class, 'issueReplacement'])->middleware('permission:claims.replace')->name('issue-replacement');
        Route::post('/{claim}/defective-return', [ClaimController::class, 'receiveRejected'])->middleware('permission:claims.settle')->name('defective-return');
        Route::post('/{claim}/settle', [ClaimController::class, 'settle'])->middleware('permission:claims.settle')->name('settle');
        Route::post('/{claim}/cancel', [ClaimController::class, 'cancel'])->middleware('permission:claims.create')->name('cancel');
        Route::get('/{claim}/print', [ClaimController::class, 'printDocument'])->middleware('permission:claims.print')->name('print');
        Route::get('/{claim}/settlement-print', [ClaimController::class, 'printSettlement'])->middleware('permission:claims.print')->name('settlement-print');
    });

    Route::prefix('claim-dispatches')->name('claim-dispatches.')->group(function () {
        Route::get('/', [ClaimDispatchController::class, 'index'])->middleware('permission:claims.dispatch')->name('index');
        Route::get('/create', [ClaimDispatchController::class, 'create'])->middleware('permission:claims.dispatch')->name('create');
        Route::post('/', [ClaimDispatchController::class, 'store'])->middleware('permission:claims.dispatch')->name('store');
        Route::get('/{dispatch}', [ClaimDispatchController::class, 'show'])->middleware('permission:claims.dispatch')->name('show');
        Route::get('/{dispatch}/print', [ClaimDispatchController::class, 'print'])->middleware('permission:claims.print')->name('print');
        Route::post('/{dispatch}/batch-settle', [ClaimDispatchController::class, 'batchSettle'])->middleware('permission:claims.settle')->name('batch-settle');
    });

    Route::prefix('account-adjustments')->name('account-adjustments.')->group(function () {
        Route::get('/', [AccountAdjustmentController::class, 'index'])->middleware('permission:account_adjustments.view')->name('index');
        Route::get('/create', [AccountAdjustmentController::class, 'create'])->middleware('permission:account_adjustments.create')->name('create');
        Route::post('/', [AccountAdjustmentController::class, 'store'])->middleware('permission:account_adjustments.create')->name('store');
        Route::get('/{accountAdjustment}/print', [AccountAdjustmentController::class, 'print'])->middleware('permission:account_adjustments.view')->name('print');
        Route::post('/{accountAdjustment}/void', [AccountAdjustmentController::class, 'void'])->middleware('permission:account_adjustments.void')->name('void');
    });

    Route::prefix('customer-receipts')->name('customer-receipts.')->group(function () {
        Route::get('/', [CustomerReceiptController::class, 'index'])->middleware(['permission:payments.view', 'permission:customers.view'])->name('index');
        Route::get('/create', [CustomerReceiptController::class, 'create'])->middleware(['permission:payments.receive', 'permission:customers.view'])->name('create');
        Route::post('/', [CustomerReceiptController::class, 'store'])->middleware(['permission:payments.receive', 'permission:customers.view'])->name('store');
        Route::post('/{payment}/void', [CustomerReceiptController::class, 'void'])->middleware(['permission:payments.void', 'permission:customers.view'])->name('void');
    });

    Route::prefix('customer-credit-settlements')->name('customer-credit-settlements.')->group(function () {
        Route::get('/create', [CustomerCreditSettlementController::class, 'create'])->middleware(['permission:payments.settle', 'permission:customers.view'])->name('create');
        Route::post('/', [CustomerCreditSettlementController::class, 'store'])->middleware(['permission:payments.settle', 'permission:customers.view'])->name('store');
    });

    Route::prefix('purchases')->name('purchases.')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('index');
        Route::get('/create', [PurchaseController::class, 'create'])->middleware('permission:purchases.create')->name('create');
        Route::post('/', [PurchaseController::class, 'store'])->middleware('permission:purchases.create')->name('store');
        Route::get('/{purchase}', [PurchaseController::class, 'show'])->middleware('permission:purchases.view')->name('show');
        Route::get('/{purchase}/print', [PurchaseController::class, 'print'])->middleware('permission:purchases.view')->name('print');
        Route::post('/print-multiple', [PurchaseController::class, 'printMultiple'])->middleware('permission:purchases.view')->middleware('throttle:bulk-print')->name('print-multiple');
        Route::get('/{purchase}/edit', [PurchaseController::class, 'edit'])->middleware('permission:purchases.update')->name('edit');
        Route::put('/{purchase}', [PurchaseController::class, 'update'])->middleware('permission:purchases.update')->name('update');
        Route::post('/{purchase}/cancel', [PurchaseController::class, 'cancel'])->middleware('permission:purchases.cancel')->name('cancel');
        Route::get('/{purchase}/returns/create', [PurchaseReturnController::class, 'create'])->middleware('permission:purchases.return')->name('returns.create');
        Route::post('/{purchase}/returns', [PurchaseReturnController::class, 'store'])->middleware('permission:purchases.return')->name('returns.store');
        Route::get('/{purchase}/returns/{purchaseReturn}/print', [PurchaseReturnController::class, 'print'])->middleware('permission:purchases.view')->name('returns.print');
        Route::post('/{purchase}/returns/{purchaseReturn}/void', [PurchaseReturnController::class, 'void'])->middleware('permission:purchases.return.void')->name('returns.void');
    });

    Route::prefix('company-invoices')->name('company-invoices.')->group(function () {
        Route::get('/', [CompanyInvoiceController::class, 'index'])->middleware('permission:purchases.view')->name('index');
        Route::get('/create', [CompanyInvoiceController::class, 'create'])->middleware('permission:purchases.create')->name('create');
        Route::post('/', [CompanyInvoiceController::class, 'store'])->middleware('permission:purchases.create')->name('store');
        Route::get('/{companyInvoice}', [CompanyInvoiceController::class, 'show'])->middleware('permission:purchases.view')->name('show');
        Route::get('/{companyInvoice}/print', [CompanyInvoiceController::class, 'print'])->middleware('permission:purchases.view')->name('print');
        Route::post('/{companyInvoice}/returns/{purchaseReturn}/credit', [CompanyInvoiceController::class, 'credit'])->middleware('permission:purchases.return')->name('returns.credit');
        Route::post('/{companyInvoice}/void', [CompanyInvoiceController::class, 'void'])->middleware('permission:purchases.cancel')->name('void');
    });

    Route::prefix('general-purchases')->name('general-purchases.')->group(function () {
        Route::get('/', [GeneralPurchaseController::class, 'index'])->middleware('permission:purchases.view')->name('index');
        Route::get('/create', [GeneralPurchaseController::class, 'create'])->middleware('permission:purchases.create')->name('create');
        Route::post('/', [GeneralPurchaseController::class, 'store'])->middleware('permission:purchases.create')->name('store');
    });

    Route::prefix('expenses')->name('expenses.')->group(function () {
        Route::get('/', [ExpenseController::class, 'index'])->middleware('permission:expenses.view')->name('index');
        Route::get('/create', [ExpenseController::class, 'create'])->middleware('permission:expenses.create')->name('create');
        Route::post('/', [ExpenseController::class, 'store'])->middleware('permission:expenses.create')->name('store');
        Route::post('/{expense}/void', [ExpenseController::class, 'void'])->middleware('permission:expenses.void')->name('void');
    });

    Route::prefix('company-payments')->name('company-payments.')->group(function () {
        Route::get('/', [CompanyPaymentController::class, 'index'])->middleware(['permission:payments.view', 'permission:companies.view'])->name('index');
        Route::get('/create', [CompanyPaymentController::class, 'create'])->middleware(['permission:payments.make', 'permission:companies.view'])->name('create');
        Route::post('/', [CompanyPaymentController::class, 'store'])->middleware(['permission:payments.make', 'permission:companies.view'])->name('store');
        Route::post('/{payment}/void', [CompanyPaymentController::class, 'void'])->middleware(['permission:payments.void', 'permission:companies.view'])->name('void');
    });

    Route::prefix('scrapper-payments')->name('scrapper-payments.')
        ->middleware(['permission:scrappers.view', 'permission:payments.view'])
        ->controller(ScrapperPaymentController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/{direction}', 'create')->whereIn('direction', ['receive', 'pay'])->name('create');
            Route::post('/{direction}', 'store')->whereIn('direction', ['receive', 'pay'])->name('store');
            Route::post('/{payment}/void', 'void')->middleware('permission:payments.void')->name('void');
        });

    Route::prefix('supplier-payments')->name('supplier-payments.')->group(function () {
        Route::get('/', [SupplierPaymentController::class, 'index'])->middleware(['permission:payments.view', 'permission:suppliers.view'])->name('index');
        Route::get('/create', [SupplierPaymentController::class, 'create'])->middleware(['permission:payments.make', 'permission:suppliers.view'])->name('create');
        Route::post('/', [SupplierPaymentController::class, 'store'])->middleware(['permission:payments.make', 'permission:suppliers.view'])->name('store');
        Route::post('/{payment}/void', [SupplierPaymentController::class, 'void'])->middleware(['permission:payments.void', 'permission:suppliers.view'])->name('void');
    });

    Route::prefix('supplier-receivable-settlements')->name('supplier-receivable-settlements.')->group(function () {
        Route::get('/create', [SupplierReceivableSettlementController::class, 'create'])->middleware(['permission:payments.settle', 'permission:suppliers.view'])->name('create');
        Route::post('/', [SupplierReceivableSettlementController::class, 'store'])->middleware(['permission:payments.settle', 'permission:suppliers.view'])->name('store');
    });

    Route::get('payments/{payment}/print', [PaymentPrintController::class, 'show'])->middleware('permission:payments.view')->name('payments.print');

    Route::prefix('price-lists')->name('price-lists.')->group(function () {
        Route::get('/', [PriceListController::class, 'index'])->middleware('permission:price_lists.view')->name('index');
        Route::get('/create', [PriceListController::class, 'create'])->middleware('permission:price_lists.manage')->name('create');
        Route::post('/', [PriceListController::class, 'store'])->middleware('permission:price_lists.manage')->name('store');
        Route::get('/{priceList}', [PriceListController::class, 'show'])->middleware('permission:price_lists.view')->name('show');
        Route::get('/{priceList}/edit', [PriceListController::class, 'edit'])->middleware('permission:price_lists.manage')->name('edit');
        Route::put('/{priceList}', [PriceListController::class, 'update'])->middleware('permission:price_lists.manage')->name('update');
        Route::delete('/{priceList}', [PriceListController::class, 'destroy'])->middleware('permission:price_lists.manage')->name('destroy');
        Route::get('/{priceList}/print', [PriceListController::class, 'print'])->middleware('permission:price_lists.view')->name('print');
    });

    Route::prefix('company-incentives')->name('incentives.')->group(function () {
        Route::get('/', [CompanyIncentiveController::class, 'index'])->middleware('permission:incentives.view')->name('index');
        Route::get('/purchase-basis', [CompanyIncentiveController::class, 'purchaseBasis'])->middleware('permission:incentives.manage')->name('purchase-basis');
        Route::get('/create', [CompanyIncentiveController::class, 'create'])->middleware('permission:incentives.manage')->name('create');
        Route::post('/', [CompanyIncentiveController::class, 'store'])->middleware('permission:incentives.manage')->name('store');
        Route::get('/{policy}', [CompanyIncentiveController::class, 'show'])->middleware('permission:incentives.view')->name('show');
        Route::get('/{policy}/edit', [CompanyIncentiveController::class, 'edit'])->middleware('permission:incentives.manage')->name('edit');
        Route::put('/{policy}', [CompanyIncentiveController::class, 'update'])->middleware('permission:incentives.manage')->name('update');
        Route::post('/{policy}/credits', [CompanyIncentiveController::class, 'postCredit'])->middleware('permission:incentives.post')->name('credits.store');
        Route::post('/{policy}/credits/{credit}/void', [CompanyIncentiveController::class, 'voidCredit'])->middleware('permission:incentives.post')->name('credits.void');
        Route::post('/{policy}/credits/{credit}/confirm', [CompanyIncentiveController::class, 'confirmCredit'])->middleware('permission:incentives.post')->name('credits.confirm');
    });

    Route::prefix('scrap')->name('scrap.')->group(function () {
        Route::get('/adjustment-cost', [ScrapController::class, 'adjustmentCost'])->middleware('permission:scrap.adjust')->name('adjustment-cost');
        Route::get('/', [ScrapController::class, 'index'])->middleware('permission:scrap.view')->name('index');
        Route::get('/create', [ScrapController::class, 'create'])->middleware('permission:scrap.view')->name('create');
        Route::post('/', [ScrapController::class, 'store'])->middleware('permission:scrap.view')->name('store');
        Route::get('/{scrapTransaction}/print', [ScrapController::class, 'print'])->middleware('permission:scrap.view')->name('print');
        Route::post('/{scrapTransaction}/void', [ScrapController::class, 'void'])->middleware('permission:scrap.void')->name('void');
    });

    Route::prefix('stock')->name('stock.')->group(function () {
        Route::get('/', [StockController::class, 'index'])->middleware('permission:stock.view')->name('index');
        Route::get('/ledger', [StockController::class, 'ledger'])->middleware('permission:stock.view')->name('ledger');
        Route::get('/opening', [StockController::class, 'opening'])->middleware('permission:stock.adjust')->name('opening');
        Route::post('/opening', [StockController::class, 'storeOpening'])->middleware('permission:stock.adjust')->name('opening.store');
        Route::get('/adjustment', [StockController::class, 'adjustment'])->middleware('permission:stock.adjust')->name('adjustment');
        Route::post('/adjustment', [StockController::class, 'storeAdjustment'])->middleware('permission:stock.adjust')->name('adjustment.store');
        Route::get('/movements/{stockMovement}/print', [StockController::class, 'printMovement'])->middleware('permission:stock.view')->name('movements.print');
    });

    Route::get('/reports/daily', [ReportController::class, 'daily'])
        ->middleware(['permission:reports.daily', 'throttle:financial-reports'])
        ->name('reports.daily');

    Route::prefix('reports')->name('reports.')->middleware(['permission:reports.view', 'throttle:financial-reports'])->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/sales', [ReportController::class, 'sales'])->middleware('permission:sales.view')->name('sales');
        Route::get('/purchases', [ReportController::class, 'purchases'])->middleware('permission:purchases.view')->name('purchases');
        Route::get('/stock', [ReportController::class, 'stock'])->middleware('permission:stock.view')->name('stock');
        Route::get('/accounts', [ReportController::class, 'accounts'])->name('accounts');
        Route::get('/scrap', [ReportController::class, 'scrap'])->middleware('permission:scrap.view')->name('scrap');
        Route::get('/incentives', [ReportController::class, 'incentives'])->middleware('permission:incentives.view')->name('incentives');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->middleware('permission:users.view')->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])->middleware('permission:users.create')->name('users.create');
        Route::post('/users', [UserController::class, 'store'])->middleware('permission:users.create')->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])->middleware('permission:users.update')->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])->middleware('permission:users.update')->name('users.update');
        Route::patch('/users/{user}/status', [UserController::class, 'toggleStatus'])->middleware('permission:users.toggle')->name('users.toggle-status');
        Route::post('/users/{user}/reset-two-factor', [UserController::class, 'resetTwoFactor'])->middleware(['permission:users.update', 'throttle:5,1'])->name('users.reset-two-factor');

        Route::get('/roles', [RoleController::class, 'index'])->middleware('permission:roles.view')->name('roles.index');
        Route::get('/roles/create', [RoleController::class, 'create'])->middleware('permission:roles.create')->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->middleware('permission:roles.create')->name('roles.store');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->middleware('permission:roles.update')->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->middleware('permission:roles.update')->name('roles.update');

        Route::get('/settings', [SettingController::class, 'edit'])->middleware('permission:settings.manage')->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->middleware('permission:settings.manage')->name('settings.update');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])->middleware('permission:audit.view')->name('audit.index');
    });
});

Route::middleware(['auth', 'active', 'no-store'])->group(function () {
    Route::get('/change-password', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/change-password', [PasswordController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
});
