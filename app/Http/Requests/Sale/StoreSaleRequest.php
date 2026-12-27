<?php

namespace App\Http\Requests\Sale;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('sales.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'buyer_type' => ['nullable', 'in:customer,guest,supplier'],
            'supplier_id' => [
                'nullable', 'required_if:buyer_type,supplier', 'integer',
                Rule::prohibitedIf($this->filled('customer_id') || ! $this->user()->hasPermission('suppliers.view')
                    || ($this->filled('buyer_type') && $this->input('buyer_type') !== 'supplier')),
                Rule::exists('suppliers', 'id')->whereNull('deleted_at'),
            ],
            'customer_id' => ['nullable', 'required_if:buyer_type,customer', 'prohibited_if:buyer_type,guest', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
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
            'initial_payment_method' => ['required', 'in:cash,credit,bank'],
            // Guest fields for cash invoices without a customer
            'guest_name' => ['nullable', 'required_without_all:customer_id,supplier_id', 'string', 'max:255'],
            'guest_mobile' => ['nullable', 'string', 'max:20'],
            'paid_amount' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'payment_reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
