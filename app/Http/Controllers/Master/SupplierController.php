<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreSupplierRequest;
use App\Http\Requests\Master\UpdateSupplierRequest;
use App\Models\Payment;
use App\Models\Supplier;
use App\Services\AccountStatement;
use App\Services\AuditLogger;
use App\Services\SupplierLedgerService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $balanceSort = $request->input('balance_sort');

        $suppliers = Supplier::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('business_name', 'like', "%{$search}%")
                        ->orWhere('mobile', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->input('status') === 'active'))
            ->when(in_array($balanceSort, ['highest_payable', 'payable_desc', 'payable'], true), fn ($query) => $query->orderByDesc('current_balance_cached'))
            ->when(in_array($balanceSort, ['highest_receivable', 'receivable_desc', 'receivable'], true), fn ($query) => $query->orderBy('current_balance_cached', 'asc'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('masters.suppliers.index', compact('suppliers'));
    }

    public function create()
    {
        return view('masters.suppliers.create');
    }

    public function store(StoreSupplierRequest $request, SupplierLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $supplier = DB::transaction(function () use ($request, $ledgerService) {
            $data = $request->validated();
            $data['is_active'] = $request->boolean('is_active', true);

            $supplier = Supplier::create($data);
            $ledgerService->syncOpeningBalance($supplier, $request->user()->id);

            return $supplier;
        });

        $auditLogger->log(
            'suppliers.created',
            $supplier,
            "Supplier {$supplier->name} created.",
            null,
            $supplier->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active'])
        );

        return redirect()->route('suppliers.index')->with('success', 'Supplier created successfully.');
    }

    public function show(Request $request, Supplier $supplier, AccountStatement $statement)
    {
        $ledgerEntries = $supplier->ledgerEntries()->with('user')->latest('entry_date')->latest('id')->paginate(25);
        $statement->attachDetails($ledgerEntries->getCollection(), $supplier);
        $canViewSales = $request->user()->hasPermission('sales.view');
        $recentSales = $canViewSales
            ? $supplier->sales()->latest('invoice_date')->latest('id')->limit(5)->get()
            : collect();
        $canViewPurchases = $request->user()->hasPermission('purchases.view');
        $canViewPayments = $request->user()->hasPermission('payments.view');
        $recentPurchases = $canViewPurchases
            ? $supplier->batteryPurchases()->latest('purchase_date')->latest('id')->limit(5)->get()
                ->concat($supplier->generalPurchases()->latest('purchase_date')->latest('id')->limit(5)->get())
                ->sortByDesc('purchase_date')->take(5)
            : collect();
        $recentPayments = $canViewPayments
            ? Payment::query()
                ->where('supplier_id', $supplier->id)
                ->whereIn('payment_type', ['supplier_payment', 'supplier_receivable_settlement', 'supplier_general_payment'])
                ->with('voider')
                ->latest('payment_date')
                ->latest('id')
                ->limit(8)
                ->get()
            : collect();

        return view('masters.suppliers.show', compact('supplier', 'canViewSales', 'recentSales', 'ledgerEntries', 'recentPurchases', 'recentPayments', 'canViewPurchases', 'canViewPayments'));
    }

    public function edit(Supplier $supplier)
    {
        return view('masters.suppliers.edit', compact('supplier'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier, SupplierLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $validated = $request->validated();
        $openingChanged = number_format((float) $supplier->opening_balance, 2, '.', '') !== number_format((float) $validated['opening_balance'], 2, '.', '')
            || $supplier->opening_balance_type !== $validated['opening_balance_type'];

        if ($openingChanged && $supplier->ledgerEntries()->where('entry_type', '!=', 'opening')->exists()) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Opening balance cannot be changed after account transactions exist. Use an account adjustment transaction instead.',
            ]);
        }

        $old = $supplier->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active']);

        DB::transaction(function () use ($request, $supplier, $ledgerService, $validated) {
            $data = $validated;
            $data['is_active'] = $request->boolean('is_active');
            $supplier->update($data);
            $ledgerService->syncOpeningBalance($supplier, $request->user()->id);
        });

        $auditLogger->log(
            'suppliers.updated',
            $supplier,
            "Supplier {$supplier->name} updated.",
            $old,
            $supplier->fresh()->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active'])
        );

        return redirect()->route('suppliers.index')->with('success', 'Supplier updated successfully.');
    }

    public function toggleStatus(Request $request, Supplier $supplier, AuditLogger $auditLogger)
    {
        abort_unless($request->user()->hasPermission('suppliers.manage'), 403);

        $old = ['is_active' => $supplier->is_active];
        $supplier->update(['is_active' => ! $supplier->is_active]);
        $auditLogger->log('suppliers.status_changed', $supplier, "Supplier {$supplier->name} status changed.", $old, ['is_active' => $supplier->is_active]);

        return back()->with('success', $supplier->is_active ? 'Supplier enabled.' : 'Supplier disabled.');
    }

    public function statement(Request $request, Supplier $supplier, AccountStatement $statement)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? CarbonImmutable::parse($request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? CarbonImmutable::parse($request->input('to'))->endOfDay() : null;

        $openingBalance = 0.0;
        if ($from) {
            $lastBefore = $supplier->ledgerEntries()
                ->where('entry_date', '<', $from)
                ->orderByDesc('entry_date')
                ->orderByDesc('id')
                ->first(['balance_after']);
            $openingBalance = -(float) ($lastBefore?->balance_after ?? 0);
        }

        $entries = $supplier->ledgerEntries()
            ->when($from, fn ($q) => $q->where('entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('entry_date', '<=', $to))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $statement->attachDetails($entries, $supplier);
        if ($request->user()->hasPermission('claims.view')) {
            $entries = $statement->withReplacements($entries, $supplier, $from, $to);
        }
        $entries = $statement->rows($entries, $openingBalance);
        $totalDebits = (float) $entries->sum('debit');
        $totalCredits = (float) $entries->sum('credit');
        $closingBalance = $entries->isNotEmpty() ? (float) $entries->last()->balance_after : $openingBalance;

        return view('masters.statements.print', [
            'party' => $supplier,
            'partyType' => 'supplier',
            'from' => $from,
            'to' => $to,
            'openingBalance' => $openingBalance,
            'entries' => $entries,
            'totalDebits' => $totalDebits,
            'totalCredits' => $totalCredits,
            'closingBalance' => $closingBalance,
        ]);
    }
}
