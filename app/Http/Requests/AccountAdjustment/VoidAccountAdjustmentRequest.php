<?php

namespace App\Http\Requests\AccountAdjustment;

use Illuminate\Foundation\Http\FormRequest;

class VoidAccountAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('account_adjustments.void') ?? false;
    }

    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
