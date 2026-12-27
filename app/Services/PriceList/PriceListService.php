<?php

namespace App\Services\PriceList;

use App\Models\PriceList;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PriceListService
{
    public function create(array $data, int $userId): PriceList
    {
        return DB::transaction(function () use ($data, $userId) {
            $priceList = PriceList::create($this->headerData($data) + [
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $this->syncItems($priceList, $data['items']);
            $this->syncDiscounts($priceList, $data['discounts']);

            return $priceList->fresh(['company', 'items.product', 'discounts']);
        });
    }

    public function update(PriceList $priceList, array $data, int $userId): PriceList
    {
        return DB::transaction(function () use ($priceList, $data, $userId) {
            $priceList = PriceList::query()->lockForUpdate()->findOrFail($priceList->id);

            if ($priceList->status === 'final') {
                throw ValidationException::withMessages([
                    'price_list' => 'A final price list is locked to preserve history. Create a new version instead of editing it.',
                ]);
            }

            $priceList->update($this->headerData($data) + ['updated_by' => $userId]);
            $this->syncItems($priceList, $data['items']);
            $this->syncDiscounts($priceList, $data['discounts']);

            return $priceList->fresh(['company', 'items.product', 'discounts']);
        });
    }

    private function headerData(array $data): array
    {
        return [
            'company_id' => $data['company_id'],
            'title' => ($data['title'] ?? null) ?: null,
            'period_month' => $data['period_month'],
            'version' => $data['version'],
            'effective_date' => $data['effective_date'],
            'gst_rate' => $data['gst_rate'],
            'wht_rate' => $data['wht_rate'],
            'wht_basis' => $data['wht_basis'],
            'wht_operation' => $data['wht_operation'],
            'discount_method' => $data['discount_method'],
            'status' => $data['status'],
            'notes' => ($data['notes'] ?? null) ?: null,
        ];
    }

    private function syncItems(PriceList $priceList, array $items): void
    {
        $productIds = collect($items)
            ->pluck('product_id')
            ->filter(fn ($id) => filled($id))
            ->map(fn ($id) => (int) $id)
            ->all();
        $products = Product::withTrashed()->whereIn('id', $productIds)->get()->keyBy('id');

        if ($products->count() !== count(array_unique($productIds))) {
            throw ValidationException::withMessages(['items' => 'One or more selected battery models no longer exist.']);
        }

        foreach ($products as $product) {
            if ((int) $product->company_id !== (int) $priceList->company_id) {
                throw ValidationException::withMessages(['items' => 'Every battery in a price list must belong to the selected company.']);
            }
        }

        $priceList->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $productId = filled($item['product_id'] ?? null) ? (int) $item['product_id'] : null;
            $product = $productId ? $products->get($productId) : null;

            if (! $product && trim((string) ($item['model'] ?? '')) === '') {
                throw ValidationException::withMessages(['items' => 'Every custom battery must have a model.']);
            }

            $priceList->items()->create([
                'product_id' => $product?->id,
                'model_snapshot' => $product?->model ?? trim((string) $item['model']),
                'capacity_snapshot' => $product ? $product->capacity : ($item['capacity'] ?? null),
                'voltage_snapshot' => $product ? $product->voltage : ($item['voltage'] ?? null),
                'base_price' => round((float) $item['base_price'], 2),
                'sort_order' => $index + 1,
            ]);
        }
    }

    private function syncDiscounts(PriceList $priceList, array $discounts): void
    {
        $priceList->discounts()->delete();

        foreach (array_values($discounts) as $index => $percentage) {
            $priceList->discounts()->create([
                'percentage' => round((float) $percentage, 3),
                'sort_order' => $index + 1,
            ]);
        }
    }
}
