<?php

namespace App\Http\Requests\Sale;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sales.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'invoice_date' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'items.*.unit_price' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'items.*.battery_codes' => ['nullable', 'array', 'max:5'],
            'items.*.battery_codes.*' => ['nullable'],
            'items.*.battery_details' => ['nullable', 'array', 'max:5'],
            'items.*.battery_details.*' => ['nullable'],
            'vehicle_number' => ['nullable', 'string', 'max:255'],
            'discount_amount' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'scrap_amount' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'scrap_weight_kg' => ['nullable', 'numeric', 'min:0', 'max:999999999.999'],
            'scrap_rate_per_kg' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'confirm_guest_settlement' => ['sometimes', 'accepted'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
