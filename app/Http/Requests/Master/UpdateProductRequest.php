<?php

namespace App\Http\Requests\Master;

use App\Models\Product;
use App\Support\BatterySpecification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('products.manage') ?? false;
    }

    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product');
        $canManagePrices = $this->user()?->hasPermission('products.prices') ?? false;

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'model' => [
                'required', 'string', 'max:150',
                Rule::unique('products', 'model')
                    ->where(fn ($query) => $query->where('company_id', $this->integer('company_id')))
                    ->ignore($product),
            ],
            'capacity' => BatterySpecification::rules(),
            'voltage' => BatterySpecification::rules(),
            'purchase_price' => $canManagePrices
                ? ['required', 'integer', 'min:0', 'max:9999999999999']
                : ['prohibited'],
            'selling_price' => $canManagePrices
                ? ['required', 'integer', 'min:0', 'max:9999999999999']
                : ['prohibited'],
            'low_stock_level' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'price_change_note' => $canManagePrices
                ? ['nullable', 'string', 'max:255']
                : ['prohibited'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
