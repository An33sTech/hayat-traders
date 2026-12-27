<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('payments.make') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (preg_match('/^(purchase_id|company_invoice_id):([1-9][0-9]*)$/D', (string) $this->input('allocation', ''), $parts)) {
            $this->merge([$parts[1] => $parts[2]]);
        }
    }

    public function rules(): array
    {
        return [
            'allocation' => ['nullable', 'string', 'regex:/^(purchase_id|company_invoice_id):[1-9][0-9]*$/D'],
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'purchase_id' => ['nullable', 'prohibits:company_invoice_id', 'integer', Rule::exists('purchases', 'id')],
            'company_invoice_id' => ['nullable', 'integer', 'exists:company_invoices,id'],
            'amount' => ['required', 'integer', 'gt:0', 'max:9999999999999'],
            'method' => ['required', 'in:cash,bank'],
            'payment_date' => ['required', 'date', 'before_or_equal:today'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
