<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreCustomerRequest;
use App\Http\Requests\Master\UpdateCustomerRequest;
use App\Models\Claim;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Sale;
use App\Models\ScrapTransaction;
use App\Services\AuditLogger;
use App\Services\CustomerLedgerService;
use App\Services\CustomerStatement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $balanceSort = $request->input('balance_sort');

        $customers = Customer::query()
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
            ->when(in_array($balanceSort, ['highest_receivable', 'receivable_desc', 'receivable'], true), fn ($query) => $query->orderByDesc('current_balance_cached'))
            ->when(in_array($balanceSort, ['highest_payable', 'payable_desc', 'payable'], true), fn ($query) => $query->orderBy('current_balance_cached', 'asc'))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('masters.customers.index', compact('customers'));
    }

    public function create()
    {
        return view('masters.customers.create');
    }

    public function store(StoreCustomerRequest $request, CustomerLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $customer = DB::transaction(function () use ($request, $ledgerService) {
            $data = $request->validated();
            $data['is_active'] = $request->boolean('is_active', true);

            $customer = Customer::create($data);
            $ledgerService->syncOpeningBalance($customer, $request->user()->id);

            return $customer;
        });

        $auditLogger->log(
            'customers.created',
            $customer,
            "Customer {$customer->name} created.",
            null,
            $customer->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active'])
        );

        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function show(Request $request, Customer $customer)
    {
        $ledgerEntries = $customer->ledgerEntries()
            ->with('user')
            ->orderByRaw('DATE(entry_date) DESC')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25);
        $this->attachSaleVehicles($ledgerEntries->getCollection());
        $canViewSales = $request->user()->hasPermission('sales.view');
        $canViewPayments = $request->user()->hasPermission('payments.view');
        $recentSales = $canViewSales
            ? $customer->sales()->latest('invoice_date')->latest('id')->limit(8)->get()
            : collect();
        $recentPayments = $canViewPayments
            ? Payment::query()
                ->where('customer_id', $customer->id)
                ->whereIn('payment_type', ['customer_receipt', 'customer_credit_settlement'])
                ->with('voider')
                ->latest('payment_date')
                ->latest('id')
                ->limit(8)
                ->get()
            : collect();

        return view('masters.customers.show', compact('customer', 'ledgerEntries', 'recentSales', 'recentPayments', 'canViewSales', 'canViewPayments'));
    }

    public function edit(Customer $customer)
    {
        return view('masters.customers.edit', compact('customer'));
    }

    public function update(UpdateCustomerRequest $request, Customer $customer, CustomerLedgerService $ledgerService, AuditLogger $auditLogger)
    {
        $validated = $request->validated();
        $openingChanged = number_format((float) $customer->opening_balance, 2, '.', '') !== number_format((float) $validated['opening_balance'], 2, '.', '')
            || $customer->opening_balance_type !== $validated['opening_balance_type'];

        if ($openingChanged && $customer->ledgerEntries()->where('entry_type', '!=', 'opening')->exists()) {
            throw ValidationException::withMessages([
                'opening_balance' => 'Opening balance cannot be changed after account transactions exist. Use an account adjustment transaction instead.',
            ]);
        }

        $old = $customer->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active']);

        DB::transaction(function () use ($request, $customer, $ledgerService, $validated) {
            $data = $validated;
            $data['is_active'] = $request->boolean('is_active');
            $customer->update($data);
            $ledgerService->syncOpeningBalance($customer, $request->user()->id);
        });

        $auditLogger->log(
            'customers.updated',
            $customer,
            "Customer {$customer->name} updated.",
            $old,
            $customer->fresh()->only(['name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active'])
        );

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function toggleStatus(Request $request, Customer $customer, AuditLogger $auditLogger)
    {
        abort_unless($request->user()->hasPermission('customers.manage'), 403);

        $old = ['is_active' => $customer->is_active];
        $customer->update(['is_active' => ! $customer->is_active]);
        $auditLogger->log('customers.status_changed', $customer, "Customer {$customer->name} status changed.", $old, ['is_active' => $customer->is_active]);

        return back()->with('success', $customer->is_active ? 'Customer enabled.' : 'Customer disabled.');
    }

    public function statement(Request $request, Customer $customer, CustomerStatement $statement)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = $request->filled('from') ? CarbonImmutable::parse($request->input('from'))->startOfDay() : null;
        $to = $request->filled('to') ? CarbonImmutable::parse($request->input('to'))->endOfDay() : null;

        $openingBalance = 0.0;
        if ($from) {
            $prior = $customer->ledgerEntries()
                ->where('entry_date', '<', $from)
                ->selectRaw('COALESCE(SUM(debit), 0) as debits, COALESCE(SUM(credit), 0) as credits')
                ->first();
            $openingBalance = round((float) ($prior?->debits ?? 0) - (float) ($prior?->credits ?? 0), 2);
        }

        $entries = $customer->ledgerEntries()
            ->when($from, fn ($q) => $q->where('entry_date', '>=', $from))
            ->when($to, fn ($q) => $q->where('entry_date', '<=', $to))
            ->orderByRaw('DATE(entry_date)')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $documentEntries = $entries->whereIn('reference_type', [Sale::class, Payment::class, Claim::class, ScrapTransaction::class]);
        $documentEntries->load(['reference' => fn (MorphTo $reference) => $reference
            ->where('customer_id', $customer->id)
            ->morphWith([Sale::class => ['items:id,sale_id,product_model_snapshot,quantity']])]);

        foreach ($documentEntries as $entry) {
            $document = $entry->reference;
            $entry->payment_method = match (true) {
                $document instanceof Sale => $document->initial_payment_method,
                $document instanceof Payment => $document->method,
                $document instanceof Claim, $document instanceof ScrapTransaction => $document->payment_method,
                default => null,
            };
            if ($document instanceof Payment || $document instanceof ScrapTransaction) {
                $entry->payment_reference = $document->reference_no;
            }
            if ($document instanceof Sale) {
                $entry->vehicle_number = $document->vehicle_number;
                $entry->invoice_items = $document->items->sortBy('id');
            }
        }

        if ($request->user()->hasPermission('claims.view')) {
            $entries = $statement->withReplacements($entries, $customer, $from, $to);
        }
        $entries = $statement->rows($entries, $openingBalance);
        $totalDebits = (float) $entries->sum('debit');
        $totalCredits = (float) $entries->sum('credit');
        $closingBalance = (float) ($entries->last()?->balance_after ?? $openingBalance);

        return view('masters.statements.print', [
            'party' => $customer,
            'partyType' => 'customer',
            'from' => $from,
            'to' => $to,
            'openingBalance' => $openingBalance,
            'entries' => $entries,
            'totalDebits' => $totalDebits,
            'totalCredits' => $totalCredits,
            'closingBalance' => $closingBalance,
        ]);
    }

    /**
     * Attach vehicle_number from linked Sale records onto customer ledger entries.
     */
    private function attachSaleVehicles($entries): void
    {
        $saleIds = $entries
            ->where('reference_type', Sale::class)
            ->pluck('reference_id')
            ->filter()
            ->unique()
            ->values();

        if ($saleIds->isEmpty()) {
            return;
        }

        $vehiclesBySaleId = Sale::query()
            ->whereIn('id', $saleIds)
            ->pluck('vehicle_number', 'id');

        foreach ($entries as $entry) {
            if ($entry->reference_type === Sale::class && $entry->reference_id) {
                $entry->setAttribute('vehicle_number', $vehiclesBySaleId->get($entry->reference_id));
            }
        }
    }
}
