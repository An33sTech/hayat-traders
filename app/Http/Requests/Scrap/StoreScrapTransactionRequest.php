<?php

namespace App\Http\Requests\Scrap;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreScrapTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $type = $this->input('transaction_type');
        $permission = match ($type) {
            'purchase' => 'scrap.purchase',
            'sale' => 'scrap.sell',
            'adjustment_in', 'adjustment_out' => 'scrap.adjust',
            default => null,
        };

        return $permission !== null && ($this->user()?->hasPermission($permission) ?? false);
    }

    public function rules(): array
    {
        return [
            'transaction_type' => ['required', 'in:purchase,sale,adjustment_in,adjustment_out'],
            'party_type' => ['nullable', 'in:customer,supplier,scrapper,guest'],
            'guest_name' => ['exclude_unless:party_type,guest', 'nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')->whereNull('deleted_at')],
            'scrapper_id' => ['nullable', 'integer', Rule::exists('scrappers', 'id')->whereNull('deleted_at')],
            'transaction_date' => ['required', 'date', 'before_or_equal:today'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:999999999.999'],
            'rate_per_kg' => ['nullable', 'required_if:transaction_type,adjustment_in', 'integer', 'min:0', 'max:9999999999999'],
            'payment_method' => ['nullable', 'in:cash,credit,bank,none'],
            'paid_amount' => ['nullable', 'integer', 'min:0', 'max:9999999999999'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
