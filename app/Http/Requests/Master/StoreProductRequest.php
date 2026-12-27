<?php

namespace App\Http\Requests\Master;

use App\Support\BatterySpecification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->hasPermission('products.manage') ?? false)
            && ($this->user()?->hasPermission('products.prices') ?? false);
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'model' => [
                'required', 'string', 'max:150',
                Rule::unique('products', 'model')->where(fn ($query) => $query->where('company_id', $this->integer('company_id'))),
            ],
            'capacity' => BatterySpecification::rules(),
            'voltage' => BatterySpecification::rules(),
            'purchase_price' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'selling_price' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'low_stock_level' => ['required', 'integer', 'min:0', 'max:1000000000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
