<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreProductRequest;
use App\Http\Requests\Master\UpdateProductRequest;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductPriceHistory;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductController extends Controller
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
            ->when($request->filled('status'), fn ($query) => $query->where('is_active', $request->input('status') === 'active'))
            ->when($request->boolean('low_stock'), fn ($query) => $query->where('low_stock_level', '>', 0)->whereColumn('current_stock', '<=', 'low_stock_level'))
            ->orderBy('company_id')
            ->orderBy('model')
            ->paginate(20)
            ->withQueryString();

        return view('masters.products.index', [
            'products' => $products,
            'companies' => Company::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request)
    {
        abort_unless($request->user()->hasPermission('products.prices'), 403);

        return view('masters.products.create', [
            'companies' => Company::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request, AuditLogger $auditLogger)
    {
        abort_unless($request->user()->hasPermission('products.prices'), 403);

        $product = DB::transaction(function () use ($request) {
            $data = $request->validated();
            $data['is_active'] = $request->boolean('is_active', true);
            $data['current_stock'] = 0;

            $product = Product::create($data);

            ProductPriceHistory::create([
                'product_id' => $product->id,
                'purchase_price' => $product->purchase_price,
                'selling_price' => $product->selling_price,
                'changed_by' => $request->user()->id,
                'effective_at' => now(),
                'note' => 'Initial product price',
            ]);

            return $product->load('company');
        });

        $auditLogger->log(
            'products.created',
            $product,
            "Battery {$product->company->name} {$product->model} created.",
            null,
            $product->only(['company_id', 'model', 'capacity', 'voltage', 'purchase_price', 'selling_price', 'low_stock_level', 'is_active'])
        );

        return redirect()->route('products.index')->with('success', 'Battery product created successfully.');
    }

    public function edit(Request $request, Product $product)
    {
        $canManagePrices = $request->user()->hasPermission('products.prices');
        $product->load('company');

        if ($canManagePrices) {
            $product->load('priceHistory.changedBy');
        }

        return view('masters.products.edit', [
            'product' => $product,
            'companies' => Company::orderBy('name')->get(),
            'canManagePrices' => $canManagePrices,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product, AuditLogger $auditLogger)
    {
        $validated = $request->validated();
        $canManagePrices = $request->user()->hasPermission('products.prices');
        $newPurchasePrice = $canManagePrices ? (float) $validated['purchase_price'] : (float) $product->purchase_price;
        $newSellingPrice = $canManagePrices ? (float) $validated['selling_price'] : (float) $product->selling_price;
        $priceChanged = $canManagePrices && (
            number_format((float) $product->purchase_price, 2, '.', '') !== number_format($newPurchasePrice, 2, '.', '')
            || number_format((float) $product->selling_price, 2, '.', '') !== number_format($newSellingPrice, 2, '.', '')
        );

        $old = $product->only(['company_id', 'model', 'capacity', 'voltage', 'purchase_price', 'selling_price', 'low_stock_level', 'is_active']);

        DB::transaction(function () use ($request, $product, $validated, $canManagePrices, $priceChanged) {
            $data = $validated;
            $priceChangeNote = $canManagePrices ? ($data['price_change_note'] ?? null) : null;
            unset($data['price_change_note']);
            $data['is_active'] = $request->boolean('is_active');

            $product->update($data);

            if ($priceChanged) {
                ProductPriceHistory::create([
                    'product_id' => $product->id,
                    'purchase_price' => $product->purchase_price,
                    'selling_price' => $product->selling_price,
                    'changed_by' => $request->user()->id,
                    'effective_at' => now(),
                    'note' => $priceChangeNote ?: 'Product price updated',
                ]);
            }
        });

        $fresh = $product->fresh()->load('company');
        $auditLogger->log(
            'products.updated',
            $fresh,
            "Battery {$fresh->company->name} {$fresh->model} updated.",
            $old,
            $fresh->only(['company_id', 'model', 'capacity', 'voltage', 'purchase_price', 'selling_price', 'low_stock_level', 'is_active'])
        );

        return redirect()->route('products.index')->with('success', 'Battery product updated successfully.');
    }

    public function toggleStatus(Request $request, Product $product, AuditLogger $auditLogger)
    {
        abort_unless($request->user()->hasPermission('products.manage'), 403);

        $old = ['is_active' => $product->is_active];
        $product->update(['is_active' => ! $product->is_active]);

        $auditLogger->log('products.status_changed', $product, "Battery {$product->model} status changed.", $old, ['is_active' => $product->is_active]);

        return back()->with('success', $product->is_active ? 'Battery enabled.' : 'Battery disabled.');
    }
}
