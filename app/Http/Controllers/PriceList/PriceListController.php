<?php

namespace App\Http\Controllers\PriceList;

use App\Http\Controllers\Controller;
use App\Http\Requests\PriceList\StorePriceListRequest;
use App\Http\Requests\PriceList\UpdatePriceListRequest;
use App\Models\Company;
use App\Models\PriceList;
use App\Models\Product;
use App\Services\AuditLogger;
use App\Services\FinancialOperation;
use App\Services\PriceList\PriceListCalculator;
use App\Services\PriceList\PriceListService;
use Illuminate\Http\Request;

class PriceListController extends Controller
{
    public function index(Request $request)
    {
        $priceLists = PriceList::query()
            ->with('company')
            ->withCount(['items', 'discounts'])
            ->when($request->filled('company_id'), fn ($query) => $query->where('company_id', $request->integer('company_id')))
            ->when($request->filled('year'), function ($query) use ($request) {
                $year = (int) $request->input('year');
                $query->whereBetween('period_month', [sprintf('%04d-01-01', $year), sprintf('%04d-12-31', $year)]);
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->input('status')))
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim((string) $request->input('search'));
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($company) => $company->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('period_month')
            ->orderByDesc('version')
            ->paginate(20)
            ->withQueryString();

        $companies = Company::orderBy('name')->get(['id', 'name']);
        $years = PriceList::query()->select('period_month')->distinct()->orderByDesc('period_month')->get()
            ->map(fn ($list) => $list->period_month->format('Y'))
            ->unique()
            ->values();

        return view('price_lists.index', compact('priceLists', 'companies', 'years'));
    }

    public function create(Request $request)
    {
        $companies = Company::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);
        $source = null;
        $selectedCompany = null;
        $items = collect();
        $defaults = $this->defaultHeader();

        if ($request->filled('copy_from')) {
            $source = PriceList::with(['company', 'items.product', 'discounts'])->findOrFail($request->integer('copy_from'));
            $selectedCompany = $source->company;
            $defaults = [
                'company_id' => $source->company_id,
                'title' => null,
                'period_month' => $source->period_month->copy()->addMonth()->format('Y-m'),
                'version' => 1,
                'effective_date' => $source->period_month->copy()->addMonth()->startOfMonth()->format('Y-m-d'),
                'gst_rate' => (float) $source->gst_rate,
                'wht_rate' => (float) $source->wht_rate,
                'wht_basis' => $source->wht_basis,
                'wht_operation' => $source->wht_operation,
                'discount_method' => $source->discount_method,
                'status' => 'draft',
                'notes' => $source->notes,
                'discount_percentages' => $source->discounts->pluck('percentage')->map(fn ($value) => rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.'))->implode(', '),
            ];

            $defaults['version'] = $this->nextVersion($source->company_id, $defaults['period_month'].'-01');
            $items = $source->items->map(fn ($item) => [
                'include' => true,
                'product_id' => $item->product_id,
                'custom' => $item->product_id === null,
                'model' => $item->model_snapshot,
                'capacity' => $item->capacity_snapshot,
                'voltage' => $item->voltage_snapshot,
                'base_price' => (float) $item->base_price,
            ]);
        } elseif ($request->filled('company_id')) {
            $selectedCompany = Company::query()->where('is_active', true)->findOrFail($request->integer('company_id'));
            $defaults['company_id'] = $selectedCompany->id;
            $defaults['version'] = $this->nextVersion($selectedCompany->id, $defaults['period_month'].'-01');
            $items = $this->companyProducts($selectedCompany->id);
        }

        return view('price_lists.create', compact('companies', 'selectedCompany', 'items', 'defaults', 'source'));
    }

    public function store(StorePriceListRequest $request, PriceListService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $service, $auditLogger) {
            $data = $request->validated();
            $priceList = $service->create($data, (int) $request->user()->id);

            $auditLogger->log(
                'price_lists.created',
                $priceList,
                "Price list {$priceList->display_title} created for {$priceList->period_month->format('F Y')}.",
                null,
                $this->auditSnapshot($priceList)
            );

            return redirect()->route('price-lists.show', $priceList)->with('success', 'Company price list created successfully.');
        });
    }

    public function show(PriceList $priceList, PriceListCalculator $calculator)
    {
        $priceList->load(['company', 'items.product', 'discounts', 'creator', 'updater']);
        [$rows, $totals] = $this->calculatedRows($priceList, $calculator);

        return view('price_lists.show', compact('priceList', 'rows', 'totals'));
    }

    public function edit(PriceList $priceList)
    {
        if ($priceList->status === 'final') {
            return redirect()->route('price-lists.show', $priceList)
                ->withErrors(['price_list' => 'This price list is final and locked. Create a new version if rates or policy details need to change.']);
        }

        $priceList->load(['company', 'items.product', 'discounts']);
        $companies = Company::query()->where('id', $priceList->company_id)->get(['id', 'name']);
        $selectedCompany = $priceList->company;

        $existing = $priceList->items->keyBy('product_id');
        $products = Product::withTrashed()
            ->where('company_id', $priceList->company_id)
            ->where(function ($query) use ($existing) {
                $query->whereNull('deleted_at')->orWhereIn('id', $existing->keys());
            })
            ->orderBy('model')
            ->get();

        $items = $products->map(function ($product) use ($existing) {
            $item = $existing->get($product->id);

            return [
                'include' => (bool) $item,
                'product_id' => $product->id,
                'custom' => false,
                'model' => $item?->model_snapshot ?? $product->model,
                'capacity' => $item?->capacity_snapshot ?? $product->capacity,
                'voltage' => $item?->voltage_snapshot ?? $product->voltage,
                'base_price' => (float) ($item?->base_price ?? $product->selling_price),
                'inactive' => ! $product->is_active || $product->trashed(),
            ];
        });

        $customItems = $priceList->items
            ->whereNull('product_id')
            ->values()
            ->map(fn ($item, $index) => [
                'include' => true,
                'product_id' => null,
                'custom' => true,
                'item_key' => 'custom-'.$index,
                'model' => $item->model_snapshot,
                'capacity' => $item->capacity_snapshot,
                'voltage' => $item->voltage_snapshot,
                'base_price' => (float) $item->base_price,
            ]);

        $items = $items->concat($customItems)->values();

        $defaults = [
            'company_id' => $priceList->company_id,
            'title' => $priceList->title,
            'period_month' => $priceList->period_month->format('Y-m'),
            'version' => $priceList->version,
            'effective_date' => $priceList->effective_date->format('Y-m-d'),
            'gst_rate' => (float) $priceList->gst_rate,
            'wht_rate' => (float) $priceList->wht_rate,
            'wht_basis' => $priceList->wht_basis,
            'wht_operation' => $priceList->wht_operation,
            'discount_method' => $priceList->discount_method,
            'status' => $priceList->status,
            'notes' => $priceList->notes,
            'discount_percentages' => $priceList->discounts->pluck('percentage')->map(fn ($value) => rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.'))->implode(', '),
        ];

        return view('price_lists.edit', compact('priceList', 'companies', 'selectedCompany', 'items', 'defaults'));
    }

    public function update(UpdatePriceListRequest $request, PriceList $priceList, PriceListService $service, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($request, $priceList, $service, $auditLogger) {
            $priceList->load(['company', 'items', 'discounts']);
            $old = $this->auditSnapshot($priceList);
            $updated = $service->update($priceList, $request->validated(), (int) $request->user()->id);

            $auditLogger->log(
                'price_lists.updated',
                $updated,
                "Price list {$updated->display_title} updated.",
                $old,
                $this->auditSnapshot($updated)
            );

            return redirect()->route('price-lists.show', $updated)->with('success', 'Company price list updated successfully.');
        });
    }

    public function destroy(Request $request, PriceList $priceList, AuditLogger $auditLogger)
    {
        return FinancialOperation::run($request, function () use ($priceList, $auditLogger) {
            $priceList = PriceList::query()->lockForUpdate()->findOrFail($priceList->id);
            $snapshot = $this->auditSnapshot($priceList);
            $priceList->delete();

            $auditLogger->log(
                'price_lists.deleted',
                $priceList,
                "Price list {$priceList->display_title} (version {$priceList->version}) deleted.",
                $snapshot
            );

            return redirect()->route('price-lists.index')->with('success', 'Company price list deleted.');
        });
    }

    public function print(PriceList $priceList, PriceListCalculator $calculator)
    {
        $priceList->load(['company', 'items.product', 'discounts']);
        [$rows, $totals] = $this->calculatedRows($priceList, $calculator);

        return view('price_lists.print', compact('priceList', 'rows', 'totals'));
    }

    private function defaultHeader(): array
    {
        return [
            'company_id' => null,
            'title' => null,
            'period_month' => now()->format('Y-m'),
            'version' => 1,
            'effective_date' => now()->startOfMonth()->format('Y-m-d'),
            'gst_rate' => 18,
            'wht_rate' => 0,
            'wht_basis' => 'base_price',
            'wht_operation' => 'add',
            'discount_method' => 'base_discount_from_consumer',
            'status' => 'draft',
            'notes' => null,
            'discount_percentages' => '10, 11, 12',
        ];
    }

    private function companyProducts(int $companyId)
    {
        return Product::query()
            ->where('company_id', $companyId)
            ->where('is_active', true)
            ->orderBy('model')
            ->get()
            ->map(fn ($product) => [
                'include' => true,
                'product_id' => $product->id,
                'model' => $product->model,
                'capacity' => $product->capacity,
                'voltage' => $product->voltage,
                'base_price' => (float) $product->selling_price,
            ]);
    }

    private function nextVersion(int $companyId, string $periodMonth): int
    {
        $latestVersion = PriceList::withTrashed()
            ->where('company_id', $companyId)
            ->where('period_month', $periodMonth)
            ->max('version');

        return (int) $latestVersion + 1;
    }

    private function calculatedRows(PriceList $priceList, PriceListCalculator $calculator): array
    {
        $rows = [];
        $totals = [
            'base_price' => 0.0,
            'gst_amount' => 0.0,
            'wht_amount' => 0.0,
            'consumer_price' => 0.0,
            'discounted' => [],
        ];

        foreach ($priceList->discounts as $discount) {
            $totals['discounted'][(string) $discount->percentage] = 0.0;
        }

        foreach ($priceList->items as $item) {
            $calculation = $calculator->calculate($priceList, $item);
            $rows[] = ['item' => $item, 'calculation' => $calculation];
            foreach (['base_price', 'gst_amount', 'wht_amount', 'consumer_price'] as $key) {
                $totals[$key] += $calculation[$key];
            }
            foreach ($calculation['discounted'] as $key => $value) {
                $totals['discounted'][$key] = ($totals['discounted'][$key] ?? 0) + $value;
            }
        }

        foreach (['base_price', 'gst_amount', 'wht_amount', 'consumer_price'] as $key) {
            $totals[$key] = round($totals[$key], 2);
        }
        foreach ($totals['discounted'] as $key => $value) {
            $totals['discounted'][$key] = round($value, 2);
        }

        return [$rows, $totals];
    }

    private function auditSnapshot(PriceList $priceList): array
    {
        $priceList->loadMissing(['discounts', 'items']);

        return [
            'company_id' => $priceList->company_id,
            'period_month' => $priceList->period_month?->format('Y-m-d'),
            'version' => $priceList->version,
            'effective_date' => $priceList->effective_date?->format('Y-m-d'),
            'gst_rate' => (float) $priceList->gst_rate,
            'wht_rate' => (float) $priceList->wht_rate,
            'wht_basis' => $priceList->wht_basis,
            'wht_operation' => $priceList->wht_operation,
            'discount_method' => $priceList->discount_method,
            'status' => $priceList->status,
            'item_count' => $priceList->items->count(),
            'discounts' => $priceList->discounts->pluck('percentage')->map(fn ($value) => (float) $value)->values()->all(),
        ];
    }
}
