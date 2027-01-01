<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('payments.receive') ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'sale_id' => ['nullable', 'integer', 'exists:sales,id'],
            'confirmed_advance' => ['nullable', 'integer', 'min:1', 'max:9999999999999'],
            'amount' => ['required', 'integer', 'gt:0', 'max:9999999999999'],
            'method' => ['required', 'in:cash,bank'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
