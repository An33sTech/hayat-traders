<?php

namespace App\Http\Requests\Incentive;

use Illuminate\Foundation\Http\FormRequest;

class StoreIncentiveCreditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('incentives.post') ?? false;
    }

    public function rules(): array
    {
        return [
            'credit_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'gt:0', 'max:9999999999999'],
            'reference_no' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
