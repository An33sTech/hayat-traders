<?php

namespace App\Http\Requests\Purchase;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('purchases.create') ?? false;
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'in:supplier,company_receipt'],
            'supplier_id' => ['exclude_unless:source,supplier', 'required', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'company_id' => ['exclude_unless:source,company_receipt', 'required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')->where('is_active', true)],
            'supplier_invoice_number' => ['exclude_unless:source,supplier', 'nullable', 'string', 'max:100'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'initial_payment_method' => ['exclude_unless:source,supplier', 'required', 'in:cash,credit,bank'],
            'paid_amount' => ['exclude_unless:source,supplier', 'nullable', 'integer', 'min:0', 'max:9999999999999'],
            'payment_reference_no' => ['exclude_unless:source,supplier', 'nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'items.*.unit_price' => ['exclude_unless:source,supplier', 'required', 'integer', 'min:0', 'max:9999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one battery to the purchase.',
            'items.*.product_id.distinct' => 'The same battery cannot be entered twice in one purchase.',
        ];
    }
}
