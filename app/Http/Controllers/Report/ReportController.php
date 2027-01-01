<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Claim;
use App\Models\Company;
use App\Models\CompanyIncentiveCredit;
use App\Models\CompanyPolicy;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\GeneralPurchase;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\ScrapTransaction;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\PrintLimits;
use App\Services\Reporting\ReportingService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.index', [
            'access' => $this->reportAccess($request),
        ]);
    }

    public function daily(Request $request, ReportingService $reports)
    {
        $date = $this->singleDate($request);
        $access = $this->dailyAccess($request);
        $completeTenderScope = $access['sales'] && $access['customerPayments'] && $access['supplierPayments']
            && $access['companyPayments'] && $access['scrapperPayments'] && $access['scrap'] && $access['expenses'];
        $opening = $completeTenderScope ? $request->validate([
            'opening_cash' => ['nullable', 'required_with:opening_bank', 'numeric', 'min:0', 'max:9999999999999', 'decimal:0,2'],
            'opening_bank' => ['nullable', 'required_with:opening_cash', 'numeric', 'between:-9999999999999,9999999999999', 'decimal:0,2'],
        ]) : [];
        $customerCreditSettlements = $access['customerPayments']
            ? Payment::with('customer')
            ->where('payment_type', 'customer_credit_settlement')
            ->where('status', 'posted')
            ->where('payment_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $supplierReceivableSettlements = $access['supplierPayments']
            ? Payment::with('supplier')
            ->where('payment_type', 'supplier_receivable_settlement')
            ->where('status', 'posted')
            ->where('payment_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $customerReceipts = $access['customerPayments']
            ? Payment::with(['customer', 'sale'])
            ->where('payment_type', 'customer_receipt')
            ->where('status', 'posted')
            ->where('payment_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $supplierPayments = $access['supplierPayments']
            ? Payment::with(['supplier', 'purchase', 'generalPurchase'])
            ->whereIn('payment_type', ['supplier_payment', 'supplier_general_payment'])
            ->where('status', 'posted')
            ->where('payment_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $scrapTransactions = $access['scrap']
            ? ScrapTransaction::with(['customer', 'supplier', 'scrapper', 'sale'])
            ->where('transaction_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $sales = $access['sales']
            ? Sale::with(['customer', 'supplier', 'items.product', 'payments' => fn($q) => $q->where('payment_date', $date->toDateString())])
            ->withExists('payments as has_posted_receipts')
            ->withSum(['payments as paid_through_date' => fn($q) => $q->where('payment_date', '<=', $date->toDateString())], 'amount')
            ->withSum(['returns as returned_through_date' => fn($q) => $q->where('return_date', '<=', $date->toDateString())], 'total_amount')
            ->where('status', 'active')
            ->where('invoice_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $recoveryReceipts = $access['customerPayments']
            ? Payment::with(['customer', 'sale', 'creator'])
            ->where('payment_type', 'customer_receipt')
            ->where('status', 'posted')
            ->where('payment_date', $date->toDateString())
            ->where(function ($q) use ($date) {
                $q->whereNull('sale_id')
                    ->orWhereHas('sale', fn($sq) => $sq->where('invoice_date', '<', $date->toDateString()));
            })
            ->orderBy('id')
            ->get()
            : collect();

        $salesBreakdown = $sales->map(function ($sale) {
            $guestSnapshot = ! $sale->supplier_id && $sale->customer_id === null && ! $sale->has_posted_receipts;
            $cash = $guestSnapshot
                ? ($sale->initial_payment_method === 'cash' ? (float) $sale->initial_received_snapshot : 0.0)
                : (float) $sale->payments->where('method', 'cash')->sum('amount');
            $bank = $guestSnapshot
                ? ($sale->initial_payment_method === 'bank' ? (float) $sale->initial_received_snapshot : 0.0)
                : (float) $sale->payments->where('method', 'bank')->sum('amount');
            $paid = $guestSnapshot ? (float) $sale->initial_received_snapshot : (float) $sale->paid_through_date;
            $net = max(0, (float) $sale->total_amount - (float) $sale->scrap_amount - (float) $sale->returned_through_date);

            // Invoice-level paid/balance figures are already visible under sales.view.
            // Tender aggregates below remain independently permission-scoped.
            return [
                'sale' => $sale,
                'cash' => $cash,
                'bank' => $bank,
                'total_paid' => $cash + $bank,
                'paid_as_of' => $paid,
                'balance_as_of' => $sale->supplier_id ? 0 : max(0, round($net - $paid, 2)),
            ];
        });

        $recoveryBreakdown = $recoveryReceipts->map(function ($receipt) {
            $isCash = $receipt->method === 'cash';
            $cash = $isCash ? (float) $receipt->amount : 0.0;
            $bank = ! $isCash ? (float) $receipt->amount : 0.0;

            return [
                'receipt' => $receipt,
                'cash' => $cash,
                'bank' => $bank,
                'total' => (float) $receipt->amount,
            ];
        });

        $invoiceCash = (float) $salesBreakdown->sum('cash');
        $invoiceBank = (float) $salesBreakdown->sum('bank');
        $invoiceTotalPaid = $invoiceCash + $invoiceBank;
        $invoiceTotalBilled = (float) $sales->sum('total_amount');
        $invoiceTotalCredit = (float) $salesBreakdown->sum('balance_as_of');

        $recoveryCash = (float) $recoveryBreakdown->sum('cash');
        $recoveryBank = (float) $recoveryBreakdown->sum('bank');
        $recoveryTotal = $recoveryCash + $recoveryBank;
        $recoveryPartiesCount = $recoveryReceipts->pluck('customer_id')->filter()->unique()->count();

        $creditRows = $salesBreakdown->filter(fn($row) => $row['balance_as_of'] > 0)->values();
        $creditSales = $creditRows->pluck('sale');
        $salesAsOf = $salesBreakdown->keyBy(fn($row) => $row['sale']->id);
        $creditSalesCount = $creditRows->count();
        $creditSalesTotalBilled = (float) $creditSales->sum('total_amount');
        $creditSalesTotalPaid = (float) $creditRows->sum('paid_as_of');
        $creditSalesTotalBalance = (float) $creditRows->sum('balance_as_of');

        $expenses = $access['expenses']
            ? Expense::with('creator')->where('status', 'posted')->where('expense_date', $date->toDateString())->orderBy('id')->get()
            : collect();

        // Single source of truth for all permitted cash/bank inflows and outflows.
        $cashReconciliation = $reports->tenderMovementSummary($date, $date, $access);
        $expenseCash = $cashReconciliation['cash_out_breakdown']['expenses'];
        $expenseBank = $cashReconciliation['bank_out_breakdown']['expenses'];
        $expenseTotal = $expenseCash + $expenseBank;
        $totalCashInHand = $cashReconciliation['total_cash_in'];
        $totalBankInflow = $cashReconciliation['total_bank_in'];
        $grandTotalReceived = $totalCashInHand + $totalBankInflow;
        $netCashInHand = $cashReconciliation['net_cash_drawer'];
        $netBankInflow = $cashReconciliation['net_bank_flow'];
        $netTotalClosing = $netCashInHand + $netBankInflow;
        $openingBalances = isset($opening['opening_cash'], $opening['opening_bank']) ? [
            'cash' => round((float) $opening['opening_cash'], 2),
            'bank' => round((float) $opening['opening_bank'], 2),
            'closing_cash' => round((float) $opening['opening_cash'] + $netCashInHand, 2),
            'closing_bank' => round((float) $opening['opening_bank'] + $netBankInflow, 2),
        ] : null;

        $dailySummary = [
            'invoice_cash' => $invoiceCash,
            'invoice_bank' => $invoiceBank,
            'invoice_total_paid' => $invoiceTotalPaid,
            'invoice_total_billed' => $invoiceTotalBilled,
            'invoice_total_credit' => $invoiceTotalCredit,
            'credit_invoices_count' => $creditSalesCount,
            'credit_invoices_total_billed' => $creditSalesTotalBilled,
            'credit_invoices_total_paid' => $creditSalesTotalPaid,
            'credit_invoices_total_balance' => $creditSalesTotalBalance,
            'recovery_cash' => $recoveryCash,
            'recovery_bank' => $recoveryBank,
            'recovery_total' => $recoveryTotal,
            'recovery_parties_count' => $recoveryPartiesCount,
            'total_cash_in_hand' => $totalCashInHand,
            'total_bank_inflow' => $totalBankInflow,
            'grand_total_received' => $grandTotalReceived,
            'expense_cash' => $expenseCash,
            'expense_bank' => $expenseBank,
            'expense_total' => $expenseTotal,
            'net_cash_in_hand' => $netCashInHand,
            'net_bank_inflow' => $netBankInflow,
            'net_total_closing' => $netTotalClosing,
        ];

        $generalPurchases = $access['purchases']
            ? GeneralPurchase::with('supplier')
            ->where('status', 'active')
            ->where('purchase_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $companyPayments = $access['companyPayments']
            ? Payment::with('purchase.company')
            ->where('payment_type', 'company_payment')
            ->where('status', 'posted')
            ->where('payment_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $customerRefundsCash = $cashReconciliation['cash_out_breakdown']['customer_refunds'];
        $customerRefundsBank = $cashReconciliation['bank_out_breakdown']['customer_refunds'];
        $supplierRefundsCash = $cashReconciliation['cash_in_breakdown']['supplier_refunds'];
        $supplierRefundsBank = $cashReconciliation['bank_in_breakdown']['supplier_refunds'];

        $saleReturns = $access['sales']
            ? SaleReturn::with(['sale', 'customer', 'items.product'])
            ->where('status', 'posted')
            ->whereHas('sale', fn($q) => $q->where('status', 'active'))
            ->where('return_date', $date->toDateString())
            ->orderBy('id')
            ->get()
            : collect();

        $showProfit = $access['sales'] && $access['expenses'] && $request->user()->hasPermission('products.prices');
        $profitSummary = $showProfit
            ? $this->dailyProfitSummary($sales, $saleReturns, $expenseTotal)
            : null;

        return view('reports.daily', [
            'date' => $date,
            'access' => $access,
            'salesSummary' => $access['sales'] ? $reports->salesSummary($date, $date) : null,
            'purchaseSummary' => $access['purchases'] ? $reports->purchaseSummary($date, $date) : null,
            'stockSummary' => $access['stock'] ? $reports->stockSummary($date, $date) : null,
            'scrapSummary' => $access['scrap'] ? $reports->scrapSummary($date, $date) : null,
            'accounts' => ($access['customers'] || $access['suppliers']) ? $this->accountPositionForAccess($reports, $date, $access) : null,
            'incentiveSummary' => $access['incentives'] ? $reports->incentiveCreditSummary($date, $date) : null,
            'activity' => $access['audit'] ? $reports->userActivity($date, $date) : null,
            'sales' => $sales,
            'saleReturns' => $saleReturns,
            'purchases' => $access['purchases'] ? Purchase::with(['supplier', 'company', 'postedInvoice', 'items.product'])->where('status', 'active')->where('purchase_date', $date->toDateString())->orderBy('id')->get() : collect(),
            'purchaseReturns' => $access['purchases'] ? PurchaseReturn::with(['purchase', 'supplier', 'company'])->where('status', 'posted')->whereHas('purchase', fn($q) => $q->where('status', 'active'))->where('return_date', $date->toDateString())->orderBy('id')->get() : collect(),
            'generalPurchases' => $generalPurchases,
            'customerReceipts' => $customerReceipts,
            'customerCreditSettlements' => $customerCreditSettlements,
            'customerSettlementSummary' => $access['customerPayments'] ? [
                'total' => round((float) $customerCreditSettlements->sum('amount'), 2),
                'cash' => $customerRefundsCash,
                'bank' => $customerRefundsBank,
            ] : null,
            'scrapperPayments' => $access['scrapperPayments']
                ? Payment::with('scrapper')->whereIn('payment_type', ['scrapper_receipt', 'scrapper_payment'])
                    ->where('status', 'posted')->where('payment_date', '>=', $date->toDateString())
                    ->where('payment_date', '<', $date->addDay()->toDateString())->orderBy('id')->get()
                : collect(),
            'supplierPayments' => $supplierPayments,
            'companyPayments' => $companyPayments,
            'supplierReceivableSettlements' => $supplierReceivableSettlements,
            'supplierReceivableSettlementSummary' => $access['supplierPayments'] ? [
                'total' => round((float) $supplierReceivableSettlements->sum('amount'), 2),
                'cash' => $supplierRefundsCash,
                'bank' => $supplierRefundsBank,
            ] : null,
            'scrapTransactions' => $scrapTransactions,
            'stockMovements' => $access['stock'] ? StockMovement::with(['product.company', 'user'])->whereBetween('movement_date', [$date->startOfDay(), $date->endOfDay()])->orderBy('movement_date')->orderBy('id')->get() : collect(),
            'incentiveCredits' => $access['incentives'] ? CompanyIncentiveCredit::with(['company', 'policy'])->where('status', 'posted')->where('credit_date', $date->toDateString())->orderBy('id')->get() : collect(),
            'cashReconciliation' => $cashReconciliation,
            'recoveryReceipts' => $recoveryReceipts,
            'recoveryBreakdown' => $recoveryBreakdown,
            'salesBreakdown' => $salesBreakdown,
            'claimRows' => $access['claims'] ? $this->dailyClaimRows($date, $access['customerPayments']) : collect(),
            'creditSales' => $creditSales,
            'salesAsOf' => $salesAsOf,
            'completeTenderScope' => $completeTenderScope,
            'openingBalances' => $openingBalances,
            'expenses' => $expenses,
            'dailySummary' => $dailySummary,
            'showProfit' => $showProfit,
            'profitSummary' => $profitSummary,
        ]);
    }

    private function dailyClaimRows(CarbonImmutable $date, bool $showPayments): \Illuminate\Support\Collection
    {
        $day = $date->toDateString();
        $paymentsOnDate = fn ($query) => $query->where('payment_date', $day)
            ->where('status', 'posted')->whereIn('method', ['cash', 'bank'])
            ->whereIn('payment_type', ['customer_receipt', 'customer_credit_settlement']);

        $claims = Claim::with(['customer', 'product', 'replacementProduct', 'replacementStockMovement', 'dispatch'])
            ->when($showPayments, fn ($query) => $query->with(['payments' => $paymentsOnDate]))
            ->where(function ($query) use ($day, $showPayments, $paymentsOnDate) {
                $query->where('claim_date', $day)->orWhere('settlement_date', $day)
                    ->orWhere('defective_return_date', $day)->orWhereDate('cancelled_at', $day)
                    ->orWhereHas('replacementStockMovement', fn ($q) => $q->whereDate('movement_date', $day))
                    ->orWhere(fn ($q) => $q->whereNull('replacement_stock_movement_id')->whereDate('replacement_issued_at', $day))
                    ->orWhereHas('dispatch', fn ($q) => $q->where('dispatch_date', $day))
                    ->orWhere(fn ($q) => $q->whereNull('claim_dispatch_id')->whereDate('submitted_at', $day));
                if ($showPayments) {
                    $query->orWhereHas('payments', $paymentsOnDate);
                }
            })->orderBy('claim_number')->get();

        return $claims->map(function (Claim $claim) use ($day, $showPayments) {
            $replacementDate = $claim->replacementStockMovement?->movement_date ?? $claim->replacement_issued_at;
            $dispatchDate = $claim->dispatch?->dispatch_date ?? $claim->submitted_at;
            $settlementLabel = match ($claim->settlement_type) {
                'company_credit' => 'Company credit approved',
                'fresh_battery' => 'Fresh battery received from company',
                'rejected' => 'Rejected by company',
                default => 'Claim settled',
            };
            $received = $showPayments ? $claim->payments->where('payment_type', 'customer_receipt')->sum('amount') : 0;
            $refunded = $showPayments ? $claim->payments->where('payment_type', 'customer_credit_settlement')->sum('amount') : 0;
            $replacementOnDate = $replacementDate?->toDateString() === $day;
            $activities = array_keys(array_filter([
                'Claim received' => $claim->claim_date->toDateString() === $day,
                'Replacement issued' => $replacementOnDate,
                'Dispatched to company' => $dispatchDate?->toDateString() === $day,
                $settlementLabel => $claim->settlement_date?->toDateString() === $day,
                'Defective battery returned from company' => $claim->defective_return_date === $day,
                'Claim charge collected' => $received > 0,
                'Claim refund paid' => $refunded > 0,
                'Claim cancelled' => $claim->cancelled_at?->toDateString() === $day,
            ]));

            return compact('claim', 'activities', 'replacementOnDate', 'received', 'refunded');
        });
    }

    /**
     * Calculate daily gross and net profit/loss from active sales, returns, item costs, and expenses.
     *
     * @return array<string, float>
     */
    private function dailyProfitSummary($sales, $saleReturns, float $expenseTotal): array
    {
        $grossSales = round((float) $sales->sum('total_amount'), 2);
        $returnsAmount = round((float) $saleReturns->sum('total_amount'), 2);
        $netSales = round($grossSales - $returnsAmount, 2);

        $saleIds = $sales->pluck('id')->all();
        $saleOutMovements = ! empty($saleIds)
            ? StockMovement::query()
            ->where('reference_type', Sale::class)
            ->whereIn('reference_id', $saleIds)
            ->where('movement_type', 'sale_out')
            ->get()
            ->groupBy(fn($m) => $m->reference_id . ':' . $m->product_id)
            : collect();

        $salesCogs = 0.0;
        foreach ($sales as $sale) {
            foreach ($sale->items as $item) {
                $key = $sale->id . ':' . $item->product_id;
                $movement = $saleOutMovements->get($key)?->first();
                $unitCost = $movement !== null
                    ? (float) $movement->unit_cost
                    : (float) ($item->product?->purchase_price ?? 0);
                $salesCogs += $unitCost * (int) $item->quantity;
            }
        }

        $returnIds = $saleReturns->pluck('id')->all();
        $returnInMovements = ! empty($returnIds)
            ? StockMovement::query()
            ->where('reference_type', SaleReturn::class)
            ->whereIn('reference_id', $returnIds)
            ->where('movement_type', 'sale_return_in')
            ->get()
            ->groupBy(fn($m) => $m->reference_id . ':' . $m->product_id)
            : collect();

        $returnsCogs = 0.0;
        foreach ($saleReturns as $return) {
            foreach ($return->items as $item) {
                $key = $return->id . ':' . $item->product_id;
                $movement = $returnInMovements->get($key)?->first();
                $unitCost = $movement !== null
                    ? (float) $movement->unit_cost
                    : (float) ($item->product?->purchase_price ?? 0);
                $returnsCogs += $unitCost * (int) $item->quantity;
            }
        }

        $cogs = round(max(0, $salesCogs - $returnsCogs), 2);
        $grossProfit = round($netSales - $cogs, 2);
        $netProfit = round($grossProfit - $expenseTotal, 2);

        return [
            'gross_sales' => $grossSales,
            'sale_returns' => $returnsAmount,
            'net_sales' => $netSales,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'expenses' => round($expenseTotal, 2),
            'net_profit' => $netProfit,
        ];
    }

    public function sales(Request $request, ReportingService $reports)
    {
        [$from, $to] = $this->dateRange($request);
        $customerId = $request->integer('customer_id') ?: null;
        $paymentStatus = in_array($request->input('payment_status'), ['unpaid', 'partial', 'paid'], true)
            ? $request->input('payment_status')
            : null;
        $paymentMethod = in_array($request->input('payment_method'), ['cash', 'credit', 'bank'], true)
            ? $request->input('payment_method')
            : null;

        $query = Sale::query()->with(['supplier', 'customer', 'creator'])
            ->where('status', 'active')
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->when($customerId, fn(Builder $q) => $q->where('customer_id', $customerId))
            ->when($paymentStatus, fn(Builder $q) => $q->where('payment_status', $paymentStatus))
            ->when($paymentMethod, fn(Builder $q) => $q->where('initial_payment_method', $paymentMethod));

        $summaryQuery = clone $query;

        $returns = SaleReturn::query()
            ->where('status', 'posted')
            ->whereBetween('return_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('sale', function (Builder $q) use ($customerId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')
                    ->when($customerId, fn(Builder $sale) => $sale->where('customer_id', $customerId))
                    ->when($paymentStatus, fn(Builder $sale) => $sale->where('payment_status', $paymentStatus))
                    ->when($paymentMethod, fn(Builder $sale) => $sale->where('initial_payment_method', $paymentMethod));
            });

        $receipts = Payment::query()->salesReceipts()
            ->where('status', 'posted')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->when($customerId, fn(Builder $q) => $q->where('customer_id', $customerId));

        // A status/type filter describes invoices, not arbitrary account receipts.
        // Under those filters only receipts linked to matching invoices belong in
        // the report. General/unallocated receipts remain visible when no invoice
        // filter is active.
        if ($paymentStatus || $paymentMethod) {
            $receipts->whereHas('sale', function (Builder $q) use ($customerId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')
                    ->when($customerId, fn(Builder $sale) => $sale->where('customer_id', $customerId))
                    ->when($paymentStatus, fn(Builder $sale) => $sale->where('payment_status', $paymentStatus))
                    ->when($paymentMethod, fn(Builder $sale) => $sale->where('initial_payment_method', $paymentMethod));
            });
        }

        $invoiceValue = round((float) (clone $summaryQuery)->sum('total_amount'), 2);
        $returnValue = round((float) (clone $returns)->sum('total_amount'), 2);

        $isPrint = $request->boolean('print');
        $sales = $isPrint
            ? PrintLimits::fetch($query->orderByDesc('invoice_date')->orderByDesc('id'), PrintLimits::REPORT_ROWS)
            : $query->orderByDesc('invoice_date')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('reports.sales', [
            'from' => $from,
            'to' => $to,
            'sales' => $sales,
            'isPrint' => $isPrint,
            'summary' => [
                'invoice_count' => (clone $summaryQuery)->count(),
                'subtotal' => round((float) (clone $summaryQuery)->sum('subtotal'), 2),
                'discount' => round((float) (clone $summaryQuery)->sum('discount_amount'), 2),
                'invoice_value' => $invoiceValue,
                'returns' => $returnValue,
                'net_activity' => round($invoiceValue - $returnValue, 2),
                'scrap_adjustment' => round((float) (clone $summaryQuery)->sum('scrap_amount'), 2),
                'receipts' => round((float) (clone $receipts)->sum('amount'), 2),
                'cash_receipts' => round((float) (clone $receipts)->where('method', 'cash')->sum('amount'), 2),
                'bank_receipts' => round((float) (clone $receipts)->where('method', 'bank')->sum('amount'), 2),
                'cash_invoice_value' => round((float) (clone $summaryQuery)->where('initial_payment_method', 'cash')->sum('total_amount'), 2),
                'credit_invoice_value' => round((float) (clone $summaryQuery)->where('initial_payment_method', 'credit')->sum('total_amount'), 2),
                'bank_invoice_value' => round((float) (clone $summaryQuery)->where('initial_payment_method', 'bank')->sum('total_amount'), 2),
            ],
            'companySummary' => $reports->salesCompanySummary($from, $to, $customerId, $paymentStatus, $paymentMethod),
            'productSummary' => $reports->salesProductSummary($from, $to, $customerId, $paymentStatus, $paymentMethod),
            'customerSummary' => $reports->salesCustomerSummary($from, $to, $customerId, $paymentStatus, $paymentMethod),
            'customerId' => $customerId,
            'paymentStatus' => $paymentStatus,
            'paymentMethod' => $paymentMethod,
            'selectedCustomer' => $customerId ? Customer::query()->find($customerId) : null,
        ]);
    }

    public function purchases(Request $request, ReportingService $reports)
    {
        [$from, $to] = $this->dateRange($request);
        $companyId = $request->integer('company_id') ?: null;
        $paymentStatus = in_array($request->input('payment_status'), ['unpaid', 'partial', 'paid'], true)
            ? $request->input('payment_status')
            : null;
        $paymentMethod = in_array($request->input('payment_method'), ['cash', 'credit', 'bank'], true)
            ? $request->input('payment_method')
            : null;

        $query = Purchase::query()->with(['company', 'supplier', 'creator'])
            ->where('status', 'active')->where('source', '!=', 'company_receipt')
            ->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn(Builder $q) => $q->where('company_id', $companyId))
            ->when($paymentStatus, fn(Builder $q) => $q->where('payment_status', $paymentStatus))
            ->when($paymentMethod, fn(Builder $q) => $q->where('initial_payment_method', $paymentMethod));

        $summaryQuery = clone $query;
        $invoices = $reports->postedCompanyInvoices($from, $to, $companyId, $paymentStatus, $paymentMethod);
        $invoiceTotal = (float) (clone $invoices)->sum('total_amount');

        $returns = PurchaseReturn::query()
            ->where('status', 'posted')->whereNull('company_invoice_id')
            ->whereBetween('return_date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn(Builder $q) => $q->where('company_id', $companyId))
            ->whereHas('purchase', function (Builder $q) use ($paymentStatus, $paymentMethod) {
                $q->where('status', 'active')
                    ->when($paymentStatus, fn(Builder $purchase) => $purchase->where('payment_status', $paymentStatus))
                    ->when($paymentMethod, fn(Builder $purchase) => $purchase->where('initial_payment_method', $paymentMethod));
            });

        $payments = Payment::query()
            ->whereIn('payment_type', ['company_payment', 'supplier_payment'])
            ->where('status', 'posted')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('purchase', function (Builder $q) use ($companyId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')
                    ->when($companyId, fn(Builder $purchase) => $purchase->where('company_id', $companyId))
                    ->when($paymentStatus, fn(Builder $purchase) => $purchase->where('payment_status', $paymentStatus))
                    ->when($paymentMethod, fn(Builder $purchase) => $purchase->where('initial_payment_method', $paymentMethod));
            });

        $companyInvoiceFilters = fn (Builder $query) => $query->where('status', 'posted')
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->when($paymentStatus, fn ($q) => $q->paymentStatus($paymentStatus))
            ->when($paymentMethod && $paymentMethod !== 'credit', fn ($q) => $q->whereRaw('1 = 0'));
        $invoiceCredits = PurchaseReturn::query()->where('status', 'posted')
            ->whereBetween('credit_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('companyInvoice', $companyInvoiceFilters);
        $invoicePayments = Payment::query()->where('status', 'posted')->where('payment_type', 'company_payment')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('companyInvoice', $companyInvoiceFilters);

        $purchaseValue = round((float) (clone $summaryQuery)->sum('total_amount') + $invoiceTotal, 2);
        $returnValue = round((float) (clone $returns)->sum('total_amount') + (float) $invoiceCredits->sum('total_amount'), 2);

        $isPrint = $request->boolean('print');
        $purchases = $isPrint
            ? PrintLimits::fetch($query->orderByDesc('purchase_date')->orderByDesc('id'), PrintLimits::REPORT_ROWS)
            : $query->orderByDesc('purchase_date')->orderByDesc('id')->paginate(30)->withQueryString();

        $invoiceRows = $invoices->with('company')->withPaymentTotals()->latest('invoice_date')->latest('id');

        return view('reports.purchases', [
            'companyInvoices' => $isPrint ? PrintLimits::fetch($invoiceRows, PrintLimits::REPORT_ROWS) : $invoiceRows->paginate(30, pageName: 'invoices_page')->withQueryString(),
            'from' => $from,
            'to' => $to,
            'purchases' => $purchases,
            'isPrint' => $isPrint,
            'summary' => [
                'purchase_count' => (clone $summaryQuery)->count() + (clone $invoices)->count(),
                'purchase_value' => $purchaseValue,
                'returns' => $returnValue,
                'net_activity' => round($purchaseValue - $returnValue, 2),
                'payments' => round((float) (clone $payments)->sum('amount') + (float) (clone $invoicePayments)->sum('amount'), 2),
                'cash_payments' => round((float) (clone $payments)->where('method', 'cash')->sum('amount') + (float) (clone $invoicePayments)->where('method', 'cash')->sum('amount'), 2),
                'bank_payments' => round((float) (clone $payments)->where('method', 'bank')->sum('amount') + (float) (clone $invoicePayments)->where('method', 'bank')->sum('amount'), 2),
                'cash_purchase_value' => round((float) (clone $summaryQuery)->where('initial_payment_method', 'cash')->sum('total_amount'), 2),
                'credit_purchase_value' => round((float) (clone $summaryQuery)->where('initial_payment_method', 'credit')->sum('total_amount') + $invoiceTotal, 2),
                'bank_purchase_value' => round((float) (clone $summaryQuery)->where('initial_payment_method', 'bank')->sum('total_amount'), 2),
            ],
            'companySummary' => $reports->purchaseCompanySummary($from, $to, $companyId, $paymentStatus, $paymentMethod),
            'productSummary' => $reports->purchaseProductSummary($from, $to, $companyId, $paymentStatus, $paymentMethod),
            'companyAccountSummary' => $reports->purchaseCompanyAccountSummary($from, $to, $companyId, $paymentStatus, $paymentMethod),
            'companyId' => $companyId,
            'paymentStatus' => $paymentStatus,
            'paymentMethod' => $paymentMethod,
            'selectedCompany' => $companyId ? Company::query()->find($companyId) : null,
        ]);
    }

    public function stock(Request $request, ReportingService $reports)
    {
        [$from, $to] = $this->dateRange($request);
        $showCosts = $request->user()->hasPermission('products.prices');

        $products = Product::query();
        if ($request->filled('company_id')) {
            $products->where('company_id', $request->integer('company_id'));
        }
        if ($request->filled('product_id')) {
            $products->where('id', $request->integer('product_id'));
        }
        if ($request->boolean('low_stock')) {
            $products->where('low_stock_level', '>', 0)->whereColumn('current_stock', '<=', 'low_stock_level');
        }

        $currentUnits = (int) (clone $products)->sum('current_stock');
        $lowStockCount = (clone $products)->where('low_stock_level', '>', 0)->whereColumn('current_stock', '<=', 'low_stock_level')->count();
        $valuation = $showCosts
            ? round((float) (clone $products)->selectRaw('COALESCE(SUM(current_stock * purchase_price), 0) AS total')->value('total'), 2)
            : null;

        $isPrint = $request->boolean('print');
        $productRows = $isPrint
            ? PrintLimits::fetch((clone $products)->with('company')->orderBy('company_id')->orderBy('model'), PrintLimits::REPORT_ROWS)
            : (clone $products)->with('company')->orderBy('company_id')->orderBy('model')->paginate(50, ['*'], 'stock_page')->withQueryString();

        $movements = StockMovement::query()->with(['product.company', 'user'])
            ->whereBetween('movement_date', [$from->startOfDay(), $to->endOfDay()]);
        if ($request->filled('company_id')) {
            $movements->whereHas('product', fn(Builder $q) => $q->where('company_id', $request->integer('company_id')));
        }
        if ($request->filled('product_id')) {
            $movements->where('product_id', $request->integer('product_id'));
        }
        if ($request->filled('movement_type')) {
            $movements->where('movement_type', $request->input('movement_type'));
        }

        $movementRows = $isPrint
            ? PrintLimits::fetch((clone $movements)->orderByDesc('movement_date')->orderByDesc('id'), PrintLimits::REPORT_ROWS)
            : $movements->orderByDesc('movement_date')->orderByDesc('id')->paginate(40)->withQueryString();

        $summary = [
            'current_units' => $currentUnits,
            'low_stock_count' => $lowStockCount,
            'in_units' => (int) (clone $movements)->sum('quantity_in'),
            'out_units' => (int) (clone $movements)->sum('quantity_out'),
            'valuation' => $valuation,
        ];

        return view('reports.stock', [
            'from' => $from,
            'to' => $to,
            'products' => $productRows,
            'movements' => $movementRows,
            'isPrint' => $isPrint,
            'summary' => $summary,
            'showCosts' => $showCosts,
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
            'selectedProduct' => $request->filled('product_id') ? Product::query()->with('company')->find($request->integer('product_id')) : null,
            'movementTypes' => StockMovement::query()->select('movement_type')->distinct()->orderBy('movement_type')->pluck('movement_type'),
        ]);
    }

    public function accounts(Request $request, ReportingService $reports)
    {
        [$from, $to] = $this->dateRange($request);
        $asOf = $this->asOfDate($request, $to);
        $access = [
            'customers' => $request->user()->hasPermission('customers.view'),
            'suppliers' => $request->user()->hasPermission('suppliers.view'),
            'payments' => $request->user()->hasPermission('payments.view'),
        ];

        abort_unless($access['customers'] || $access['suppliers'], 403);

        $position = $this->accountPositionForAccess($reports, $asOf, $access);
        $customerRows = $access['customers']
            ? $reports->customerBalancesPageAsOf($asOf, 50, 'customer_page')
            : collect();
        $supplierRows = $access['suppliers']
            ? $reports->supplierBalancesPageAsOf($asOf, 50, 'supplier_page')
            : collect();

        $customerReceipts = $access['customers'] && $access['payments']
            ? Payment::query()->where('payment_type', 'customer_receipt')->where('status', 'posted')->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            : null;
        $customerCreditSettlements = $access['customers'] && $access['payments']
            ? Payment::query()->where('payment_type', 'customer_credit_settlement')->where('status', 'posted')->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            : null;
        $supplierPayments = $access['suppliers'] && $access['payments']
            ? Payment::query()->where('payment_type', 'supplier_payment')->where('status', 'posted')->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            : null;
        $supplierReceivableSettlements = $access['suppliers'] && $access['payments']
            ? Payment::query()->where('payment_type', 'supplier_receivable_settlement')->where('status', 'posted')->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            : null;

        return view('reports.accounts', [
            'from' => $from,
            'to' => $to,
            'asOf' => $asOf,
            'access' => $access,
            'customerRows' => $customerRows,
            'supplierRows' => $supplierRows,
            'summary' => [
                'customer_receivable' => $access['customers'] ? $position['customer_receivable'] : null,
                'customer_credit' => $access['customers'] ? $position['customer_credit'] : null,
                'supplier_payable' => $access['suppliers'] ? $position['supplier_payable'] : null,
                'supplier_receivable' => $access['suppliers'] ? $position['supplier_receivable'] : null,
                'customer_receipts' => $customerReceipts ? round((float) (clone $customerReceipts)->sum('amount'), 2) : null,
                'customer_credit_settlements' => $customerCreditSettlements ? round((float) (clone $customerCreditSettlements)->sum('amount'), 2) : null,
                'supplier_payments' => $supplierPayments ? round((float) (clone $supplierPayments)->sum('amount'), 2) : null,
                'supplier_receivable_settlements' => $supplierReceivableSettlements ? round((float) (clone $supplierReceivableSettlements)->sum('amount'), 2) : null,
            ],
        ]);
    }

    public function scrap(Request $request, ReportingService $reports)
    {
        [$from, $to] = $this->dateRange($request);

        $query = ScrapTransaction::query()->with(['customer', 'supplier', 'scrapper', 'sale', 'creator', 'voider', 'reversalOf'])
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()]);
        if ($request->filled('transaction_type')) {
            $query->where('transaction_type', $request->input('transaction_type'));
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->integer('supplier_id'));
        }

        $summaryQuery = clone $query;
        $inTypes = ['purchase', 'exchange_in', 'adjustment_in'];
        $outTypes = ['sale', 'adjustment_out'];

        $isPrint = $request->boolean('print');
        $transactions = $isPrint
            ? PrintLimits::fetch($query->orderByDesc('transaction_date')->orderByDesc('id'), PrintLimits::REPORT_ROWS)
            : $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate(40)->withQueryString();

        return view('reports.scrap', [
            'from' => $from,
            'to' => $to,
            'transactions' => $transactions,
            'isPrint' => $isPrint,
            'summary' => [
                'in_kg' => round((float) (clone $summaryQuery)->whereIn('transaction_type', $inTypes)->sum('weight_kg'), 3),
                'out_kg' => round((float) (clone $summaryQuery)->whereIn('transaction_type', $outTypes)->sum('weight_kg'), 3),
                'purchase_value' => round((float) (clone $summaryQuery)->where('transaction_type', 'purchase')->where('status', 'posted')->sum('total_amount'), 2),
                'sale_value' => round((float) (clone $summaryQuery)->where('transaction_type', 'sale')->where('status', 'posted')->sum('total_amount'), 2),
                'exchange_value' => round((float) (clone $summaryQuery)->where('transaction_type', 'exchange_in')->where('status', 'posted')->sum('total_amount'), 2),
                'closing_kg' => $reports->scrapStockAsOf($to),
            ],
            'selectedCustomer' => $request->filled('customer_id') ? Customer::query()->find($request->integer('customer_id')) : null,
            'selectedSupplier' => $request->filled('supplier_id') ? Supplier::query()->find($request->integer('supplier_id')) : null,
            'transactionTypes' => ['purchase', 'sale', 'exchange_in', 'adjustment_in', 'adjustment_out'],
        ]);
    }

    public function incentives(Request $request, ReportingService $reports)
    {
        $year = (int) $request->integer('year', (int) now()->format('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) now()->format('Y');
        }
        $companyId = $request->integer('company_id') ?: null;
        $summary = $reports->incentivePolicySummary($year, $companyId);

        $policies = $summary['policies'];
        $monthly = collect(range(1, 12))->map(function (int $month) use ($policies, $year) {
            $rows = $policies->filter(fn(CompanyPolicy $p) => (int) $p->period_month->month === $month);

            return [
                'month' => CarbonImmutable::create($year, $month, 1)->format('F'),
                'expected' => round((float) $rows->sum(fn(CompanyPolicy $p) => (float) $p->expected_amount), 2),
                'received' => round((float) $rows->sum(fn(CompanyPolicy $p) => $p->received_amount), 2),
                'pending' => round((float) $rows->sum(fn(CompanyPolicy $p) => $p->pending_amount), 2),
            ];
        });

        return view('reports.incentives', [
            'year' => $year,
            'summary' => $summary,
            'monthly' => $monthly,
            'companies' => Company::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function dateRange(Request $request, int $defaultDays = 30): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $to = CarbonImmutable::parse($validated['to'] ?? today()->toDateString())->startOfDay();
        $from = CarbonImmutable::parse($validated['from'] ?? $to->subDays($defaultDays - 1)->toDateString())->startOfDay();

        if ($from->gt($to)) {
            throw ValidationException::withMessages(['from' => 'From date cannot be after To date.']);
        }
        if ($to->gt(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['to' => 'Report date cannot be in the future.']);
        }
        if ($from->diffInDays($to) > 3660) {
            throw ValidationException::withMessages(['from' => 'Select a report period of 10 years or less.']);
        }

        return [$from, $to];
    }

    private function singleDate(Request $request): CarbonImmutable
    {
        $validated = $request->validate(['date' => ['nullable', 'date']]);
        $date = CarbonImmutable::parse($validated['date'] ?? today()->toDateString())->startOfDay();
        if ($date->gt(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['date' => 'Daily report cannot be generated for a future date.']);
        }

        return $date;
    }

    private function asOfDate(Request $request, CarbonImmutable $fallback): CarbonImmutable
    {
        $validated = $request->validate(['as_of' => ['nullable', 'date']]);
        $date = CarbonImmutable::parse($validated['as_of'] ?? $fallback->toDateString())->startOfDay();
        if ($date->gt(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['as_of' => 'Balance date cannot be in the future.']);
        }

        return $date;
    }

    private function accountPositionForAccess(ReportingService $reports, CarbonImmutable $date, array $access): array
    {
        $customerTotals = ! empty($access['customers'])
            ? $reports->customerPositionTotalsAsOf($date)
            : ['receivable' => 0.0, 'credit' => 0.0];
        $supplierTotals = ! empty($access['suppliers'])
            ? $reports->supplierPositionTotalsAsOf($date)
            : ['payable' => 0.0, 'receivable' => 0.0];

        return [
            'customer_receivable' => $customerTotals['receivable'],
            'customer_credit' => $customerTotals['credit'],
            'supplier_payable' => $supplierTotals['payable'],
            'supplier_receivable' => $supplierTotals['receivable'],
        ];
    }

    private function reportAccess(Request $request): array
    {
        $user = $request->user();

        return [
            'daily' => $user->hasPermission('reports.daily'),
            'sales' => $user->hasPermission('sales.view'),
            'purchases' => $user->hasPermission('purchases.view'),
            'stock' => $user->hasPermission('stock.view'),
            'accounts' => $user->hasPermission('customers.view') || $user->hasPermission('suppliers.view'),
            'scrap' => $user->hasPermission('scrap.view'),
            'incentives' => $user->hasPermission('incentives.view'),
        ];
    }

    private function dailyAccess(Request $request): array
    {
        $user = $request->user();

        return [
            'claims' => $user->hasPermission('claims.view'),
            'sales' => $user->hasPermission('sales.view'),
            'purchases' => $user->hasPermission('purchases.view'),
            'stock' => $user->hasPermission('stock.view'),
            'scrap' => $user->hasPermission('scrap.view'),
            'customers' => $user->hasPermission('customers.view'),
            'suppliers' => $user->hasPermission('suppliers.view'),
            'customerPayments' => $user->hasPermission('payments.view') && $user->hasPermission('customers.view'),
            'scrapperPayments' => $user->hasPermission('payments.view') && $user->hasPermission('scrappers.view'),
            'supplierPayments' => $user->hasPermission('payments.view') && $user->hasPermission('suppliers.view'),
            'companyPayments' => $user->hasPermission('payments.view') && $user->hasPermission('companies.view'),
            'expenses' => $user->hasPermission('expenses.view'),
            'incentives' => $user->hasPermission('incentives.view'),
            'audit' => $user->hasPermission('audit.view'),
        ];
    }
}
