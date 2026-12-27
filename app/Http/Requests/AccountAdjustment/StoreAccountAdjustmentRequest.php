<?php

namespace App\Http\Requests\AccountAdjustment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('account_adjustments.create') ?? false;
    }

    public function rules(): array
    {
        $partyTable = $this->input('party_type') === 'supplier' ? 'suppliers' : 'customers';

        return [
            'party_type' => ['required', Rule::in(['customer', 'supplier'])],
            'party_id' => ['required', 'integer', Rule::exists($partyTable, 'id')->whereNull('deleted_at')],
            'direction' => ['required', Rule::in(['increase', 'decrease'])],
            'amount' => ['required', 'integer', 'gt:0', 'max:9999999999999'],
            'adjustment_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
