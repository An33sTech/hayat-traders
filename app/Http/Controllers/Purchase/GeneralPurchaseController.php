<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use App\Http\Requests\Purchase\StoreGeneralPurchaseRequest;
use App\Models\GeneralPurchase;
use App\Models\Supplier;
use App\Services\AuditLogger;
use App\Services\FinancialOperation;
use App\Services\GeneralPurchaseService;
use Illuminate\Http\Request;

class GeneralPurchaseController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $search = trim($filters['search'] ?? '');
        $selectedSupplier = $request->filled('supplier_id')
            ? Supplier::query()->find($request->integer('supplier_id'))
            : null;

        $purchases = GeneralPurchase::query()
            ->with(['supplier', 'creator'])
            ->when($search !== '', fn ($query) => $query->where(fn ($matches) => $matches
                ->whereLike('purchase_number', '%'.$search.'%')
                ->orWhereLike('reference_no', '%'.$search.'%')
                ->orWhereLike('description', '%'.$search.'%')))
            ->when($request->filled('supplier_id'), fn ($query) => $query->where('supplier_id', $request->integer('supplier_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($filters['from'] ?? null, fn ($query, $from) => $query->where('purchase_date', '>=', $from))
            ->when($filters['to'] ?? null, fn ($query, $to) => $query->where('purchase_date', '<=', $to))
            ->latest('purchase_date')->latest('id')->paginate(20)->withQueryString();

        return view('general_purchases.index', compact('purchases', 'selectedSupplier'));
    }

    public function create(Request $request)
    {
        $supplierId = (int) (old('supplier_id') ?: $request->integer('supplier_id'));

        return view('general_purchases.create', [
            'selectedSupplier' => $supplierId ? Supplier::query()->find($supplierId) : null,
        ]);
    }

    public function store(StoreGeneralPurchaseRequest $request, GeneralPurchaseService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $service, $auditLogger) {
            $purchase = $service->create($request->validated(), (int) $request->user()->id);
            $auditLogger->log('general_purchases.created', $purchase, "General purchase {$purchase->purchase_number} recorded for {$purchase->supplier->name}.");

            return redirect()->route('general-purchases.index')->with('success', 'General supplier purchase recorded. Supplier ledger updated; stock was not changed.');
        });
    }
}
