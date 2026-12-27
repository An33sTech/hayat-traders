<?php

namespace App\Http\Requests\Purchase;

use Illuminate\Foundation\Http\FormRequest;

class VoidPurchaseReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->hasPermission('purchases.return.void');
    }

    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
