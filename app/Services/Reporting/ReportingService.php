<?php

namespace App\Services\Reporting;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\CompanyInvoice;
use App\Models\CompanyIncentiveCredit;
use App\Models\CompanyPolicy;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseReturn;
use App\Models\PurchaseReturnItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SaleReturn;
use App\Models\SaleReturnItem;
use App\Models\ScrapTransaction;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportingService
{
    public function tenderMovementSummary(CarbonImmutable $from, CarbonImmutable $to, array $access): array
    {
        $dates = [$from->toDateString(), $to->toDateString()];

        $guestSales = $access['sales'] ?? false
            ? Sale::query()
            ->where('status', 'active')
            ->whereNull('customer_id')->whereNull('supplier_id')
            ->whereDoesntHave('payments')
            ->whereBetween('invoice_date', $dates)
            : null;

        $customerReceipts = $access['customerPayments'] ?? false
            ? Payment::query()
            ->where('payment_type', 'customer_receipt')
            ->where('status', 'posted')
            ->whereBetween('payment_date', $dates)
            : null;

        $scrapperPayments = ($access['scrapperPayments'] ?? false)
            ? Payment::where('status', 'posted')
                ->where('payment_date', '>=', $from->toDateString())
                ->where('payment_date', '<', $to->addDay()->toDateString())
                ->whereIn('payment_type', ['scrapper_receipt', 'scrapper_payment'])
                ->selectRaw('payment_type, method, SUM(amount) as total')
                ->groupBy('payment_type', 'method')->get()
                ->keyBy(fn ($row) => $row->payment_type.'_'.$row->method)
            : collect();

        $supplierRefunds = $access['supplierPayments'] ?? false
            ? Payment::query()
            ->where('payment_type', 'supplier_receivable_settlement')
            ->where('status', 'posted')
            ->whereBetween('payment_date', $dates)
            : null;

        $companyPayments = $access['companyPayments'] ?? false
            ? Payment::query()
            ->where('payment_type', 'company_payment')
            ->where('status', 'posted')
            ->whereBetween('payment_date', $dates)
            : null;

        $supplierPayments = $access['supplierPayments'] ?? false
            ? Payment::query()
            ->where('payment_type', 'supplier_payment')
            ->where('status', 'posted')
            ->whereBetween('payment_date', $dates)
            : null;

        $generalPurchasePayments = $access['supplierPayments'] ?? false
            ? Payment::query()
            ->where('payment_type', 'supplier_general_payment')
            ->where('status', 'posted')
            ->whereBetween('payment_date', $dates)
            : null;

        $customerRefunds = $access['customerPayments'] ?? false
            ? Payment::query()
            ->where('payment_type', 'customer_credit_settlement')
            ->where('status', 'posted')
            ->whereBetween('payment_date', $dates)
            : null;

        $scrapTransactions = $access['scrap'] ?? false
            ? ScrapTransaction::query()
            ->where('status', 'posted')
            ->whereBetween('transaction_date', $dates)
            : null;

        $guestReturns = $access['sales'] ?? false
            ? SaleReturn::query()
            ->where('status', 'posted')
            ->whereNull('customer_id')
            ->whereBetween('return_date', $dates)
            ->whereHas('sale', fn($query) => $query->where('status', 'active')->whereNull('customer_id')->whereNull('supplier_id'))
            : null;

        $expenses = ($access['expenses'] ?? false)
            ? Expense::query()->where('status', 'posted')->whereBetween('expense_date', $dates)
            : null;

        $sumPayment = static fn($query, string $method): float => $query
            ? round((float) (clone $query)->where('method', $method)->sum('amount'), 2)
            : 0.0;
        $sumScrap = static fn($query, string $type, string $method): float => $query
            ? round((float) (clone $query)->where('transaction_type', $type)->where('payment_method', $method)->sum('paid_amount'), 2)
            : 0.0;
        $sumGuestSales = static fn($query, string $method): float => $query
            ? round((float) (clone $query)->where('initial_payment_method', $method)->sum('initial_received_snapshot'), 2)
            : 0.0;
        $sumGuestReturns = static fn($query, string $method): float => $query
            ? round((float) (clone $query)->whereHas('sale', fn($sale) => $sale->where('initial_payment_method', $method))->sum('total_amount'), 2)
            : 0.0;

        $cashIn = [
            'guest_sales' => $sumGuestSales($guestSales, 'cash'),
            'customer_receipts' => $sumPayment($customerReceipts, 'cash'),
            'supplier_refunds' => $sumPayment($supplierRefunds, 'cash'),
            'scrapper_receipts' => (float) ($scrapperPayments->get('scrapper_receipt_cash')?->total ?? 0),
            'scrap_sales' => $sumScrap($scrapTransactions, 'sale', 'cash'),
        ];
        $bankIn = [
            'guest_sales' => $sumGuestSales($guestSales, 'bank'),
            'customer_receipts' => $sumPayment($customerReceipts, 'bank'),
            'supplier_refunds' => $sumPayment($supplierRefunds, 'bank'),
            'scrapper_receipts' => (float) ($scrapperPayments->get('scrapper_receipt_bank')?->total ?? 0),
            'scrap_sales' => $sumScrap($scrapTransactions, 'sale', 'bank'),
        ];
        $cashOut = [
            'company_payments' => $sumPayment($companyPayments, 'cash'),
            'supplier_payments' => $sumPayment($supplierPayments, 'cash'),
            'scrapper_payments' => (float) ($scrapperPayments->get('scrapper_payment_cash')?->total ?? 0),
            'general_purchases' => $sumPayment($generalPurchasePayments, 'cash'),
            'customer_refunds' => $sumPayment($customerRefunds, 'cash'),
            'guest_returns' => $sumGuestReturns($guestReturns, 'cash'),
            'scrap_purchases' => $sumScrap($scrapTransactions, 'purchase', 'cash'),
            'expenses' => $sumPayment($expenses, 'cash'),
        ];
        $bankOut = [
            'company_payments' => $sumPayment($companyPayments, 'bank'),
            'supplier_payments' => $sumPayment($supplierPayments, 'bank'),
            'scrapper_payments' => (float) ($scrapperPayments->get('scrapper_payment_bank')?->total ?? 0),
            'general_purchases' => $sumPayment($generalPurchasePayments, 'bank'),
            'customer_refunds' => $sumPayment($customerRefunds, 'bank'),
            'guest_returns' => $sumGuestReturns($guestReturns, 'bank'),
            'scrap_purchases' => $sumScrap($scrapTransactions, 'purchase', 'bank'),
            'expenses' => $sumPayment($expenses, 'bank'),
        ];

        $totalCashIn = round((float) array_sum($cashIn), 2);
        $totalBankIn = round((float) array_sum($bankIn), 2);
        $totalCashOut = round((float) array_sum($cashOut), 2);
        $totalBankOut = round((float) array_sum($bankOut), 2);

        return [
            'total_cash_in' => $totalCashIn,
            'total_cash_out' => $totalCashOut,
            'net_cash_drawer' => round($totalCashIn - $totalCashOut, 2),
            'total_bank_in' => $totalBankIn,
            'total_bank_out' => $totalBankOut,
            'net_bank_flow' => round($totalBankIn - $totalBankOut, 2),
            'cash_in_breakdown' => $cashIn,
            'cash_out_breakdown' => $cashOut,
            'bank_in_breakdown' => $bankIn,
            'bank_out_breakdown' => $bankOut,
        ];
    }

    public function salesSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $sales = Sale::query()
            ->where('status', 'active')
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()]);

        $returns = SaleReturn::query()
            ->where('status', 'posted')
            ->whereHas('sale', fn($q) => $q->where('status', 'active'))
            ->whereBetween('return_date', [$from->toDateString(), $to->toDateString()]);

        $receipts = Payment::query()->salesReceipts()
            ->where('status', 'posted')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()]);

        $invoiceValue = round((float) (clone $sales)->sum('total_amount'), 2);
        $returnValue = round((float) (clone $returns)->sum('total_amount'), 2);

        return [
            'invoice_count' => (clone $sales)->count(),
            'subtotal' => round((float) (clone $sales)->sum('subtotal'), 2),
            'discount' => round((float) (clone $sales)->sum('discount_amount'), 2),
            'invoice_value' => $invoiceValue,
            'returns' => $returnValue,
            'net_activity' => round($invoiceValue - $returnValue, 2),
            'scrap_adjustment' => round((float) (clone $sales)->sum('scrap_amount'), 2),
            'receipts' => round((float) (clone $receipts)->sum('amount'), 2),
            'cash_receipts' => round((float) (clone $receipts)->where('method', 'cash')->sum('amount'), 2),
            'bank_receipts' => round((float) (clone $receipts)->where('method', 'bank')->sum('amount'), 2),
            'credit_invoice_value' => round((float) (clone $sales)->where('initial_payment_method', 'credit')->sum('total_amount'), 2),
            'cash_invoice_value' => round((float) (clone $sales)->where('initial_payment_method', 'cash')->sum('total_amount'), 2),
            'bank_invoice_value' => round((float) (clone $sales)->where('initial_payment_method', 'bank')->sum('total_amount'), 2),
        ];
    }

    public function postedCompanyInvoices(CarbonImmutable $from, CarbonImmutable $to, ?int $companyId = null, ?string $paymentStatus = null, ?string $paymentMethod = null)
    {
        return CompanyInvoice::query()->where('status', 'posted')
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn ($query) => $query->where('company_id', $companyId))
            ->when($paymentStatus, fn ($query) => $query->paymentStatus($paymentStatus))
            ->when($paymentMethod && $paymentMethod !== 'credit', fn ($query) => $query->whereRaw('1 = 0'));
    }

    public function purchaseSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $purchases = Purchase::query()->where('status', 'active')->where('source', '!=', 'company_receipt')
            ->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()]);
        $invoices = $this->postedCompanyInvoices($from, $to);
        $invoiceValue = (float) (clone $invoices)->sum('total_amount');

        $returns = PurchaseReturn::query()
            ->where('status', 'posted')
            ->whereHas('purchase', fn($q) => $q->where('status', 'active'))
            ->whereBetween(DB::raw('COALESCE(credit_date, return_date)'), [$from->toDateString(), $to->toDateString()]);

        $payments = Payment::query()
            ->where(fn ($query) => $query->where('payment_type', 'company_payment')
                ->orWhere(fn ($supplier) => $supplier->where('payment_type', 'supplier_payment')->whereNotNull('purchase_id')))
            ->where('status', 'posted')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()]);

        $purchaseValue = round((float) (clone $purchases)->sum('total_amount') + $invoiceValue, 2);
        $returnValue = round((float) (clone $returns)->sum('total_amount'), 2);

        return [
            'purchase_count' => (clone $purchases)->count() + (clone $invoices)->count(),
            'purchase_value' => $purchaseValue,
            'returns' => $returnValue,
            'net_activity' => round($purchaseValue - $returnValue, 2),
            'payments' => round((float) (clone $payments)->sum('amount'), 2),
            'cash_payments' => round((float) (clone $payments)->where('method', 'cash')->sum('amount'), 2),
            'bank_payments' => round((float) (clone $payments)->where('method', 'bank')->sum('amount'), 2),
            'credit_purchase_value' => round((float) (clone $purchases)->where('initial_payment_method', 'credit')->sum('total_amount') + $invoiceValue, 2),
            'cash_purchase_value' => round((float) (clone $purchases)->where('initial_payment_method', 'cash')->sum('total_amount'), 2),
            'bank_purchase_value' => round((float) (clone $purchases)->where('initial_payment_method', 'bank')->sum('total_amount'), 2),
        ];
    }

    public function stockSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $query = StockMovement::query()
            ->whereBetween('movement_date', [$from->startOfDay(), $to->endOfDay()]);

        return [
            'in_units' => (int) (clone $query)->sum('quantity_in'),
            'out_units' => (int) (clone $query)->sum('quantity_out'),
            'closing_units' => $this->stockUnitsAsOf($to),
        ];
    }

    public function scrapSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $query = ScrapTransaction::query()
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()]);

        $in = (float) (clone $query)->whereIn('transaction_type', ['purchase', 'exchange_in', 'adjustment_in'])->sum('weight_kg');
        $out = (float) (clone $query)->whereIn('transaction_type', ['sale', 'adjustment_out'])->sum('weight_kg');

        return [
            'in_kg' => round($in, 3),
            'out_kg' => round($out, 3),
            'net_kg' => round($in - $out, 3),
            'closing_kg' => $this->scrapStockAsOf($to),
            'purchase_kg' => round((float) (clone $query)->where('transaction_type', 'purchase')->where('status', 'posted')->sum('weight_kg'), 3),
            'purchase_value' => round((float) (clone $query)->where('transaction_type', 'purchase')->where('status', 'posted')->sum('total_amount'), 2),
            'sale_kg' => round((float) (clone $query)->where('transaction_type', 'sale')->where('status', 'posted')->sum('weight_kg'), 3),
            'sale_value' => round((float) (clone $query)->where('transaction_type', 'sale')->where('status', 'posted')->sum('total_amount'), 2),
            'exchange_kg' => round((float) (clone $query)->where('transaction_type', 'exchange_in')->where('status', 'posted')->sum('weight_kg'), 3),
            'exchange_value' => round((float) (clone $query)->where('transaction_type', 'exchange_in')->where('status', 'posted')->sum('total_amount'), 2),
        ];
    }

    public function incentiveCreditSummary(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $credits = CompanyIncentiveCredit::query()
            ->where('status', 'posted')
            ->whereBetween('credit_date', [$from->toDateString(), $to->toDateString()]);

        return [
            'credit_count' => (clone $credits)->count(),
            'credited_amount' => round((float) (clone $credits)->sum('amount'), 2),
        ];
    }

    public function incentivePolicySummary(int $year, ?int $companyId = null, ?int $supplierId = null): array
    {
        $query = CompanyPolicy::query()
            ->with(['company', 'postedCredits'])
            ->whereBetween('period_month', [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)]);

        if ($companyId) {
            $query->where('company_id', $companyId);
        }

        $policies = $query->get();

        return [
            'policies' => $policies,
            'expected' => round((float) $policies->sum(fn(CompanyPolicy $policy) => (float) $policy->expected_amount), 2),
            'received' => round((float) $policies->sum(fn(CompanyPolicy $policy) => $policy->received_amount), 2),
            'pending' => round((float) $policies->sum(fn(CompanyPolicy $policy) => $policy->pending_amount), 2),
            'excess' => round((float) $policies->sum(fn(CompanyPolicy $policy) => $policy->excess_amount), 2),
        ];
    }

    public function customerPositionTotalsAsOf(CarbonImmutable $date): array
    {
        $balances = DB::table('customer_ledger_entries')
            ->where('entry_date', '<=', $date->endOfDay())
            ->select('customer_id')
            ->selectRaw('SUM(debit) - SUM(credit) as balance')
            ->groupBy('customer_id');

        $row = DB::query()
            ->fromSub($balances, 'customer_balances')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance > 0 THEN balance ELSE 0 END), 0) as receivable')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance < 0 THEN -balance ELSE 0 END), 0) as credit')
            ->first();

        return [
            'receivable' => round((float) ($row->receivable ?? 0), 2),
            'credit' => round((float) ($row->credit ?? 0), 2),
        ];
    }

    public function supplierPositionTotalsAsOf(CarbonImmutable $date): array
    {
        $balances = DB::table('supplier_ledger_entries')
            ->where('entry_date', '<=', $date->endOfDay())
            ->select('supplier_id')
            ->selectRaw('SUM(credit) - SUM(debit) as balance')
            ->groupBy('supplier_id');

        $row = DB::query()
            ->fromSub($balances, 'supplier_balances')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance > 0 THEN balance ELSE 0 END), 0) as payable')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance < 0 THEN -balance ELSE 0 END), 0) as receivable')
            ->first();

        return [
            'payable' => round((float) ($row->payable ?? 0), 2),
            'receivable' => round((float) ($row->receivable ?? 0), 2),
        ];
    }

    public function customerBalancesPageAsOf(
        CarbonImmutable $date,
        int $perPage = 50,
        string $pageName = 'customer_page',
    ): LengthAwarePaginator {
        $balances = DB::table('customer_ledger_entries')
            ->where('entry_date', '<=', $date->endOfDay())
            ->select('customer_id')
            ->selectRaw('SUM(debit) - SUM(credit) as balance')
            ->groupBy('customer_id');

        $paginator = Customer::withTrashed()
            ->joinSub($balances, 'ledger_balance', fn($join) => $join->on('ledger_balance.customer_id', '=', 'customers.id'))
            ->select('customers.*')
            ->addSelect('ledger_balance.balance as report_balance')
            ->orderByRaw('ABS(ledger_balance.balance) DESC')
            ->orderBy('customers.id')
            ->paginate($perPage, ['*'], $pageName)
            ->withQueryString();

        return $paginator->through(fn(Customer $party) => [
            'party' => $party,
            'balance' => round((float) $party->getAttribute('report_balance'), 2),
        ]);
    }

    public function supplierBalancesPageAsOf(
        CarbonImmutable $date,
        int $perPage = 50,
        string $pageName = 'supplier_page',
    ): LengthAwarePaginator {
        $balances = DB::table('supplier_ledger_entries')
            ->where('entry_date', '<=', $date->endOfDay())
            ->select('supplier_id')
            ->selectRaw('SUM(credit) - SUM(debit) as balance')
            ->groupBy('supplier_id');

        $paginator = Supplier::withTrashed()
            ->joinSub($balances, 'ledger_balance', fn($join) => $join->on('ledger_balance.supplier_id', '=', 'suppliers.id'))
            ->select('suppliers.*')
            ->addSelect('ledger_balance.balance as report_balance')
            ->orderByRaw('ABS(ledger_balance.balance) DESC')
            ->orderBy('suppliers.id')
            ->paginate($perPage, ['*'], $pageName)
            ->withQueryString();

        return $paginator->through(fn(Supplier $party) => [
            'party' => $party,
            'balance' => round((float) $party->getAttribute('report_balance'), 2),
        ]);
    }

    public function customerBalancesAsOf(CarbonImmutable $date): Collection
    {
        $balances = CustomerLedgerEntry::query()
            ->where('entry_date', '<=', $date->endOfDay())
            ->select('customer_id')
            ->selectRaw('SUM(debit) - SUM(credit) as balance')
            ->groupBy('customer_id')
            ->get();

        if ($balances->isEmpty()) {
            return collect();
        }

        $parties = Customer::withTrashed()
            ->whereIn('id', $balances->pluck('customer_id'))
            ->get()
            ->keyBy('id');

        return $balances->map(function ($row) use ($parties) {
            $party = $parties->get($row->customer_id);
            if (! $party) {
                return null;
            }

            return [
                'party' => $party,
                'balance' => round((float) $row->balance, 2),
            ];
        })->filter()->values();
    }

    public function supplierBalancesAsOf(CarbonImmutable $date): Collection
    {
        $balances = SupplierLedgerEntry::query()
            ->where('entry_date', '<=', $date->endOfDay())
            ->select('supplier_id')
            ->selectRaw('SUM(credit) - SUM(debit) as balance')
            ->groupBy('supplier_id')
            ->get();

        if ($balances->isEmpty()) {
            return collect();
        }

        $parties = Supplier::withTrashed()
            ->whereIn('id', $balances->pluck('supplier_id'))
            ->get()
            ->keyBy('id');

        return $balances->map(function ($row) use ($parties) {
            $party = $parties->get($row->supplier_id);
            if (! $party) {
                return null;
            }

            return [
                'party' => $party,
                'balance' => round((float) $row->balance, 2),
            ];
        })->filter()->values();
    }

    public function stockUnitsAsOf(CarbonImmutable $date): int
    {
        $asOf = $date->endOfDay();

        // Pick the last chronological movement for each product in SQL rather
        // than loading every historical stock row into PHP memory.
        return (int) DB::table('stock_movements as sm')
            ->where('sm.movement_date', '<=', $asOf)
            ->whereNotExists(function ($query) use ($asOf) {
                $query->selectRaw('1')
                    ->from('stock_movements as newer')
                    ->whereColumn('newer.product_id', 'sm.product_id')
                    ->where('newer.movement_date', '<=', $asOf)
                    ->where(function ($q) {
                        $q->whereColumn('newer.movement_date', '>', 'sm.movement_date')
                            ->orWhere(function ($sameDate) {
                                $sameDate->whereColumn('newer.movement_date', '=', 'sm.movement_date')
                                    ->whereColumn('newer.id', '>', 'sm.id');
                            });
                    });
            })
            ->sum('sm.balance_after');
    }

    public function scrapStockAsOf(CarbonImmutable $date): float
    {
        return round((float) (ScrapTransaction::query()
            ->where('transaction_date', '<=', $date->toDateString())
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->value('stock_after_kg') ?? 0), 3);
    }

    public function userActivity(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $range = [$from->startOfDay(), $to->endOfDay()];
        $base = AuditLog::query()->whereBetween('created_at', $range);

        $byUser = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'u.id', '=', 'al.user_id')
            ->whereBetween('al.created_at', $range)
            ->select('al.user_id')
            ->selectRaw("COALESCE(MAX(u.name), 'System') as name")
            ->selectRaw('COUNT(*) as action_count')
            ->groupBy('al.user_id')
            ->orderByDesc('action_count')
            ->get()
            ->map(fn($row) => [
                'user' => null,
                'name' => $row->name,
                'count' => (int) $row->action_count,
            ]);

        return [
            'count' => (clone $base)->count(),
            'by_user' => $byUser,
            'recent' => (clone $base)->with('user')->orderByDesc('created_at')->limit(20)->get(),
        ];
    }

    public function salesCompanySummary(CarbonImmutable $from, CarbonImmutable $to, ?int $customerId = null, ?string $paymentStatus = null, ?string $paymentMethod = null): Collection
    {
        $sales = SaleItem::query()
            ->select([
                'company_id_snapshot',
                DB::raw('MAX(company_name_snapshot) as company_name'),
                DB::raw('SUM(quantity) as qty'),
                DB::raw('SUM(net_line_total) as amount'),
            ])
            ->whereHas('sale', function ($q) use ($from, $to, $customerId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()]);
                if ($customerId) {
                    $q->where('customer_id', $customerId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('company_id_snapshot')
            ->get()
            ->keyBy(fn($row) => (string) ($row->company_id_snapshot ?? '0'));

        $returns = SaleReturnItem::query()
            ->join('sale_items as source_sale_items', 'source_sale_items.id', '=', 'sale_return_items.sale_item_id')
            ->select([
                'sale_return_items.company_id_snapshot',
                DB::raw('MAX(source_sale_items.company_name_snapshot) as company_name'),
                DB::raw('SUM(sale_return_items.quantity) as qty'),
                DB::raw('SUM(sale_return_items.line_total) as amount'),
            ])
            ->whereHas('saleReturn', fn($q) => $q->where('status', 'posted')->whereBetween('return_date', [$from->toDateString(), $to->toDateString()]))
            ->whereHas('saleReturn.sale', function ($q) use ($customerId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active');
                if ($customerId) {
                    $q->where('customer_id', $customerId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('sale_return_items.company_id_snapshot')
            ->get()
            ->keyBy(fn($row) => (string) ($row->company_id_snapshot ?? '0'));

        return $sales->keys()->merge($returns->keys())->unique()->map(function ($key) use ($sales, $returns) {
            $sale = $sales->get($key);
            $return = $returns->get($key);

            return [
                'company_id' => $sale?->company_id_snapshot ?? $return?->company_id_snapshot,
                'company_name' => $sale?->company_name ?? $return?->company_name ?? 'Historical / Unknown',
                'sold_qty' => (int) ($sale?->qty ?? 0),
                'returned_qty' => (int) ($return?->qty ?? 0),
                'net_qty' => (int) ($sale?->qty ?? 0) - (int) ($return?->qty ?? 0),
                'sales_value' => round((float) ($sale?->amount ?? 0), 2),
                'return_value' => round((float) ($return?->amount ?? 0), 2),
                'net_value' => round((float) ($sale?->amount ?? 0) - (float) ($return?->amount ?? 0), 2),
            ];
        })->sortByDesc('net_value')->values();
    }

    public function purchaseCompanySummary(CarbonImmutable $from, CarbonImmutable $to, ?int $companyId = null, ?string $paymentStatus = null, ?string $paymentMethod = null): Collection
    {
        $purchases = PurchaseItem::query()
            ->select([
                'company_id_snapshot',
                DB::raw('MAX(company_name_snapshot) as company_name'),
                DB::raw('SUM(quantity) as qty'),
                DB::raw('SUM(line_total) as amount'),
            ])
            ->whereHas('purchase', function ($q) use ($from, $to, $companyId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()]);
                if ($companyId) {
                    $q->where('company_id', $companyId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('company_id_snapshot')
            ->get()
            ->keyBy(fn($row) => (string) ($row->company_id_snapshot ?? '0'));

        $returns = PurchaseReturnItem::query()
            ->join('purchase_items as source_purchase_items', 'source_purchase_items.id', '=', 'purchase_return_items.purchase_item_id')
            ->select([
                'purchase_return_items.company_id_snapshot',
                DB::raw('MAX(source_purchase_items.company_name_snapshot) as company_name'),
                DB::raw('SUM(purchase_return_items.quantity) as qty'),
                DB::raw('SUM(purchase_return_items.line_total) as amount'),
            ])
            ->whereHas('purchaseReturn', fn($q) => $q->where('status', 'posted')->whereBetween('return_date', [$from->toDateString(), $to->toDateString()]))
            ->whereHas('purchaseReturn.purchase', function ($q) use ($companyId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active');
                if ($companyId) {
                    $q->where('company_id', $companyId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('purchase_return_items.company_id_snapshot')
            ->get()
            ->keyBy(fn($row) => (string) ($row->company_id_snapshot ?? '0'));

        return $purchases->keys()->merge($returns->keys())->unique()->map(function ($key) use ($purchases, $returns) {
            $purchase = $purchases->get($key);
            $return = $returns->get($key);

            return [
                'company_id' => $purchase?->company_id_snapshot ?? $return?->company_id_snapshot,
                'company_name' => $purchase?->company_name ?? $return?->company_name ?? 'Historical / Unknown',
                'purchased_qty' => (int) ($purchase?->qty ?? 0),
                'returned_qty' => (int) ($return?->qty ?? 0),
                'net_qty' => (int) ($purchase?->qty ?? 0) - (int) ($return?->qty ?? 0),
                'purchase_value' => round((float) ($purchase?->amount ?? 0), 2),
                'return_value' => round((float) ($return?->amount ?? 0), 2),
                'net_value' => round((float) ($purchase?->amount ?? 0) - (float) ($return?->amount ?? 0), 2),
            ];
        })->sortByDesc('net_value')->values();
    }

    public function salesProductSummary(CarbonImmutable $from, CarbonImmutable $to, ?int $customerId = null, ?string $paymentStatus = null, ?string $paymentMethod = null): Collection
    {
        $sales = SaleItem::query()
            ->select([
                'product_id',
                DB::raw('MAX(company_name_snapshot) as company_name'),
                DB::raw('MAX(product_model_snapshot) as model_name'),
                DB::raw('SUM(quantity) as qty'),
                DB::raw('SUM(net_line_total) as amount'),
            ])
            ->whereHas('sale', function ($q) use ($from, $to, $customerId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()]);
                if ($customerId) {
                    $q->where('customer_id', $customerId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $returns = SaleReturnItem::query()
            ->join('sale_items as source_sale_items_product', 'source_sale_items_product.id', '=', 'sale_return_items.sale_item_id')
            ->select([
                'sale_return_items.product_id',
                DB::raw('MAX(source_sale_items_product.company_name_snapshot) as company_name'),
                DB::raw('MAX(source_sale_items_product.product_model_snapshot) as model_name'),
                DB::raw('SUM(sale_return_items.quantity) as qty'),
                DB::raw('SUM(sale_return_items.line_total) as amount'),
            ])
            ->whereHas('saleReturn', fn($q) => $q->where('status', 'posted')->whereBetween('return_date', [$from->toDateString(), $to->toDateString()]))
            ->whereHas('saleReturn.sale', function ($q) use ($customerId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active');
                if ($customerId) {
                    $q->where('customer_id', $customerId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('sale_return_items.product_id')
            ->get()
            ->keyBy('product_id');

        return $sales->keys()->merge($returns->keys())->unique()->map(function ($productId) use ($sales, $returns) {
            $sale = $sales->get($productId);
            $return = $returns->get($productId);

            return [
                'product_id' => (int) $productId,
                'company_name' => $sale?->company_name ?? $return?->company_name ?? 'Historical / Unknown',
                'model_name' => $sale?->model_name ?? $return?->model_name ?? 'Unknown',
                'sold_qty' => (int) ($sale?->qty ?? 0),
                'returned_qty' => (int) ($return?->qty ?? 0),
                'net_qty' => (int) ($sale?->qty ?? 0) - (int) ($return?->qty ?? 0),
                'sales_value' => round((float) ($sale?->amount ?? 0), 2),
                'return_value' => round((float) ($return?->amount ?? 0), 2),
                'net_value' => round((float) ($sale?->amount ?? 0) - (float) ($return?->amount ?? 0), 2),
            ];
        })->sortByDesc('net_value')->values();
    }

    public function purchaseProductSummary(CarbonImmutable $from, CarbonImmutable $to, ?int $companyId = null, ?string $paymentStatus = null, ?string $paymentMethod = null): Collection
    {
        $purchases = PurchaseItem::query()
            ->select([
                'product_id',
                DB::raw('MAX(company_name_snapshot) as company_name'),
                DB::raw('MAX(product_model_snapshot) as model_name'),
                DB::raw('SUM(quantity) as qty'),
                DB::raw('SUM(line_total) as amount'),
            ])
            ->whereHas('purchase', function ($q) use ($from, $to, $companyId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active')->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()]);
                if ($companyId) {
                    $q->where('company_id', $companyId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('product_id')
            ->get()
            ->keyBy('product_id');

        $returns = PurchaseReturnItem::query()
            ->join('purchase_items as source_purchase_items_product', 'source_purchase_items_product.id', '=', 'purchase_return_items.purchase_item_id')
            ->select([
                'purchase_return_items.product_id',
                DB::raw('MAX(source_purchase_items_product.company_name_snapshot) as company_name'),
                DB::raw('MAX(source_purchase_items_product.product_model_snapshot) as model_name'),
                DB::raw('SUM(purchase_return_items.quantity) as qty'),
                DB::raw('SUM(purchase_return_items.line_total) as amount'),
            ])
            ->whereHas('purchaseReturn', fn($q) => $q->where('status', 'posted')->whereBetween('return_date', [$from->toDateString(), $to->toDateString()]))
            ->whereHas('purchaseReturn.purchase', function ($q) use ($companyId, $paymentStatus, $paymentMethod) {
                $q->where('status', 'active');
                if ($companyId) {
                    $q->where('company_id', $companyId);
                }
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('purchase_return_items.product_id')
            ->get()
            ->keyBy('product_id');

        return $purchases->keys()->merge($returns->keys())->unique()->map(function ($productId) use ($purchases, $returns) {
            $purchase = $purchases->get($productId);
            $return = $returns->get($productId);

            return [
                'product_id' => (int) $productId,
                'company_name' => $purchase?->company_name ?? $return?->company_name ?? 'Historical / Unknown',
                'model_name' => $purchase?->model_name ?? $return?->model_name ?? 'Unknown',
                'purchased_qty' => (int) ($purchase?->qty ?? 0),
                'returned_qty' => (int) ($return?->qty ?? 0),
                'net_qty' => (int) ($purchase?->qty ?? 0) - (int) ($return?->qty ?? 0),
                'purchase_value' => round((float) ($purchase?->amount ?? 0), 2),
                'return_value' => round((float) ($return?->amount ?? 0), 2),
                'net_value' => round((float) ($purchase?->amount ?? 0) - (float) ($return?->amount ?? 0), 2),
            ];
        })->sortByDesc('net_value')->values();
    }

    public function salesCustomerSummary(CarbonImmutable $from, CarbonImmutable $to, ?int $customerId = null, ?string $paymentStatus = null, ?string $paymentMethod = null): Collection
    {
        $sales = Sale::query()
            ->with('customer')
            ->whereNull('supplier_id')
            ->select(['customer_id', DB::raw('COUNT(*) as invoice_count'), DB::raw('SUM(total_amount) as amount')])
            ->where('status', 'active')
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
            ->when($paymentStatus, fn($q) => $q->where('payment_status', $paymentStatus))
            ->when($paymentMethod, fn($q) => $q->where('initial_payment_method', $paymentMethod))
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $returns = SaleReturn::query()
            ->where('status', 'posted')
            ->select(['customer_id', DB::raw('SUM(total_amount) as amount')])
            ->whereBetween('return_date', [$from->toDateString(), $to->toDateString()])
            ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
            ->whereHas('sale', function ($q) use ($paymentStatus, $paymentMethod) {
                $q->where('status', 'active')->whereNull('supplier_id');
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $receipts = Payment::query()
            ->select(['customer_id', DB::raw('SUM(amount) as amount')])
            ->where('payment_type', 'customer_receipt')
            ->where('status', 'posted')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->whereNotNull('customer_id')
            ->when($customerId, fn($q) => $q->where('customer_id', $customerId))
            ->when($paymentStatus || $paymentMethod, function ($q) use ($customerId, $paymentStatus, $paymentMethod) {
                $q->whereHas('sale', function ($sale) use ($customerId, $paymentStatus, $paymentMethod) {
                    $sale->where('status', 'active');
                    if ($customerId) {
                        $sale->where('customer_id', $customerId);
                    }
                    if ($paymentStatus) {
                        $sale->where('payment_status', $paymentStatus);
                    }
                    if ($paymentMethod) {
                        $sale->where('initial_payment_method', $paymentMethod);
                    }
                });
            })
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $customerIds = $sales->keys()->merge($returns->keys())->merge($receipts->keys())->unique()->values();
        $customers = Customer::withTrashed()->whereIn('id', $customerIds)->get()->keyBy('id');

        return $customerIds->map(function ($customerId) use ($customers, $sales, $returns, $receipts) {
            $sale = $sales->get($customerId);
            $return = $returns->get($customerId);
            $receipt = $receipts->get($customerId);

            return [
                'customer' => $customers->get($customerId),
                'invoice_count' => (int) ($sale?->invoice_count ?? 0),
                'sales_value' => round((float) ($sale?->amount ?? 0), 2),
                'return_value' => round((float) ($return?->amount ?? 0), 2),
                'net_sales' => round((float) ($sale?->amount ?? 0) - (float) ($return?->amount ?? 0), 2),
                'receipts' => round((float) ($receipt?->amount ?? 0), 2),
            ];
        })->sortByDesc('net_sales')->values();
    }

    public function purchaseCompanyAccountSummary(CarbonImmutable $from, CarbonImmutable $to, ?int $companyId = null, ?string $paymentStatus = null, ?string $paymentMethod = null): Collection
    {
        $purchases = Purchase::query()
            ->select(['company_id', DB::raw('COUNT(*) as purchase_count'), DB::raw('SUM(total_amount) as amount')])
            ->where('status', 'active')->where('source', 'legacy_company')
            ->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->when($paymentStatus, fn($q) => $q->where('payment_status', $paymentStatus))
            ->when($paymentMethod, fn($q) => $q->where('initial_payment_method', $paymentMethod))
            ->groupBy('company_id')
            ->get()
            ->keyBy('company_id');

        $returns = PurchaseReturn::query()
            ->select(['company_id', DB::raw('SUM(total_amount) as amount')])
            ->where('status', 'posted')->whereNotNull('company_id')->whereNull('company_invoice_id')
            ->whereBetween('return_date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereHas('purchase', function ($q) use ($paymentStatus, $paymentMethod) {
                $q->where('status', 'active');
                if ($paymentStatus) {
                    $q->where('payment_status', $paymentStatus);
                }
                if ($paymentMethod) {
                    $q->where('initial_payment_method', $paymentMethod);
                }
            })
            ->groupBy('company_id')
            ->get()
            ->keyBy('company_id');

        $payments = Payment::query()
            ->join('purchases', 'purchases.id', '=', 'payments.purchase_id')
            ->select(['purchases.company_id', DB::raw('SUM(payments.amount) as amount')])
            ->where('payments.payment_type', 'company_payment')
            ->where('payments.status', 'posted')
            ->where('purchases.status', 'active')
            ->whereBetween('payments.payment_date', [$from->toDateString(), $to->toDateString()])
            ->when($companyId, fn($q) => $q->where('purchases.company_id', $companyId))
            ->when($paymentStatus, fn($q) => $q->where('purchases.payment_status', $paymentStatus))
            ->when($paymentMethod, fn($q) => $q->where('purchases.initial_payment_method', $paymentMethod))
            ->groupBy('purchases.company_id')
            ->get()
            ->keyBy('company_id');

        $invoices = $this->postedCompanyInvoices($from, $to, $companyId, $paymentStatus, $paymentMethod)
            ->selectRaw('company_id, COUNT(*) AS purchase_count, SUM(total_amount) AS amount')->groupBy('company_id')->get()->keyBy('company_id');
        $invoicePayments = Payment::query()->where('payment_type', 'company_payment')->where('status', 'posted')
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('companyInvoice', fn ($query) => $query->where('status', 'posted')
                ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->when($paymentStatus, fn ($q) => $q->paymentStatus($paymentStatus))
                ->when($paymentMethod && $paymentMethod !== 'credit', fn ($q) => $q->whereRaw('1 = 0')))
            ->selectRaw('company_id, SUM(amount) AS amount')->groupBy('company_id')->pluck('amount', 'company_id');
        $invoiceCredits = PurchaseReturn::query()->where('status', 'posted')
            ->whereBetween('credit_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('companyInvoice', fn ($query) => $query->where('status', 'posted')
                ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->when($paymentStatus, fn ($q) => $q->paymentStatus($paymentStatus))
                ->when($paymentMethod && $paymentMethod !== 'credit', fn ($q) => $q->whereRaw('1 = 0')))
            ->selectRaw('company_id, SUM(total_amount) AS amount')->groupBy('company_id')->pluck('amount', 'company_id');
        $companyIds = $purchases->keys()->merge($returns->keys())->merge($payments->keys())
            ->merge($invoices->keys())->merge($invoicePayments->keys())->merge($invoiceCredits->keys())->unique()->values();
        $companies = Company::withTrashed()->whereIn('id', $companyIds)->get()->keyBy('id');

        return $companyIds->map(function ($id) use ($companies, $purchases, $returns, $payments, $invoices, $invoicePayments, $invoiceCredits) {
            $purchase = $purchases->get($id);
            $return = $returns->get($id);
            $payment = $payments->get($id);
            $invoice = $invoices->get($id);
            $purchased = (float) ($purchase?->amount ?? 0) + (float) ($invoice?->amount ?? 0);
            $returned = (float) ($return?->amount ?? 0) + (float) ($invoiceCredits->get($id) ?? 0);

            return [
                'company' => $companies->get($id),
                'purchase_count' => (int) ($purchase?->purchase_count ?? 0) + (int) ($invoice?->purchase_count ?? 0),
                'purchase_value' => round($purchased, 2),
                'return_value' => round($returned, 2),
                'net_purchases' => round($purchased - $returned, 2),
                'payments' => round((float) ($payment?->amount ?? 0) + (float) ($invoicePayments->get($id) ?? 0), 2),
            ];
        })->sortByDesc('net_purchases')->values();
    }
}
