<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Http\Requests\Stock\StoreOpeningStockRequest;
use App\Http\Requests\Stock\StoreStockAdjustmentRequest;
use App\Models\Company;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use App\Services\FinancialOperation;
use App\Services\StockService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::query()
            ->with('company')
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('model', 'like', "%{$search}%")
                        ->orWhere(fn ($specs) => $specs->matchingSpecification($search))
                        ->orWhereHas('company', fn ($company) => $company->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->when($request->boolean('low_stock'), fn ($query) => $query->where('low_stock_level', '>', 0)->whereColumn('current_stock', '<=', 'low_stock_level'))
            ->orderBy('company_id')
            ->orderBy('model')
            ->paginate(25)
            ->withQueryString();

        $canViewCost = $request->user()->hasPermission('products.prices');

        return view('stock.index', [
            'products' => $products,
            'companies' => Company::orderBy('name')->get(),
            'totalUnits' => (int) Product::sum('current_stock'),
            'lowStockCount' => Product::where('low_stock_level', '>', 0)->whereColumn('current_stock', '<=', 'low_stock_level')->count(),
            'stockValue' => $canViewCost ? (float) Product::selectRaw('SUM(current_stock * purchase_price) as total')->value('total') : null,
            'canViewCost' => $canViewCost,
        ]);
    }

    public function ledger(Request $request)
    {
        $isPrint = $request->boolean('print');
        $from = $request->filled('date_from') ? CarbonImmutable::parse($request->input('date_from'))->startOfDay() : null;
        $to = $request->filled('date_to') ? CarbonImmutable::parse($request->input('date_to'))->endOfDay() : null;
        $query = StockMovement::query()
            ->with(['product.company', 'user'])
            ->when($request->filled('product_id'), fn ($query) => $query->where('product_id', $request->integer('product_id')))
            ->when($request->filled('company_id'), fn ($query) => $query->whereHas('product', fn ($product) => $product->where('company_id', $request->integer('company_id'))))
            ->when($request->filled('movement_type'), fn ($query) => $query->where('movement_type', $request->input('movement_type')))
            ->when($from, fn ($query) => $query->where('movement_date', '>=', $from))
            ->when($to, fn ($query) => $query->where('movement_date', '<=', $to))
            ->latest('movement_date')
            ->latest('id');

        $movements = $isPrint
            ? $query->get()
            : $query->paginate(30)->withQueryString();

        return view('stock.ledger', [
            'movements' => $movements,
            'isPrint' => $isPrint,
            'from' => $from,
            'to' => $to,
            'companies' => Company::orderBy('name')->get(),
            'selectedProduct' => $request->filled('product_id') ? Product::with('company')->find($request->integer('product_id')) : null,
            'movementTypes' => StockMovement::query()->distinct()->orderBy('movement_type')->pluck('movement_type'),
        ]);
    }

    public function opening(Request $request)
    {
        $selectedId = (int) old('product_id');
        $selectedProduct = $selectedId ? Product::query()->with('company')->find($selectedId) : null;

        return view('stock.opening', compact('selectedProduct'));
    }

    public function storeOpening(StoreOpeningStockRequest $request, StockService $stockService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $stockService, $auditLogger) {
            $product = Product::with('company')->findOrFail($request->integer('product_id'));
            $movement = $stockService->recordOpeningStock(
                $product,
                $request->integer('quantity'),
                $request->input('movement_date'),
                $request->input('note'),
                $request->user()->id,
            );

            $auditLogger->log(
                'stock.opening_recorded',
                $product,
                "Opening stock recorded for {$product->company->name} {$product->model}: {$movement->quantity_in} units.",
                ['current_stock' => 0],
                ['current_stock' => $movement->balance_after]
            );

            return redirect()->route('stock.index')->with('success', 'Opening stock recorded successfully.');
        });
    }

    public function adjustment(Request $request)
    {
        $selectedId = (int) old('product_id');
        $selectedProduct = $selectedId ? Product::query()->with('company')->find($selectedId) : null;

        return view('stock.adjustment', compact('selectedProduct'));
    }

    public function storeAdjustment(StoreStockAdjustmentRequest $request, StockService $stockService, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $stockService, $auditLogger) {
            $product = Product::with('company')->findOrFail($request->integer('product_id'));
            $oldStock = (int) $product->current_stock;

            $movement = $stockService->adjust(
                $product,
                $request->input('direction'),
                $request->integer('quantity'),
                $request->input('movement_date'),
                $request->input('note'),
                $request->user()->id,
            );

            $auditLogger->log(
                'stock.adjusted',
                $product,
                "Stock adjusted for {$product->company->name} {$product->model}.",
                ['current_stock' => $oldStock],
                [
                    'current_stock' => $movement->balance_after,
                    'direction' => $request->input('direction'),
                    'quantity' => $request->integer('quantity'),
                    'note' => $request->input('note'),
                ]
            );

            return redirect()->route('stock.index')->with('success', 'Stock adjustment recorded successfully.');
        });
    }

    public function printMovement(StockMovement $stockMovement, BusinessSettings $settings)
    {
        $stockMovement->load([
            'product.company',
            'user',
        ]);

        return view('stock.movement-print', [
            'movement' => $stockMovement,
            'businessSettings' => $settings->all(),
        ]);
    }
}
