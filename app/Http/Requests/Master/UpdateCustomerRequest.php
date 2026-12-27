<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('customers.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'business_name' => ['nullable', 'string', 'max:180'],
            'mobile' => ['required', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:1000'],
            'opening_balance' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'opening_balance_type' => ['required', Rule::in(['receivable', 'payable'])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
