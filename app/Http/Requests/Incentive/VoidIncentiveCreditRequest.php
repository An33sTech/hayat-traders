<?php

namespace App\Http\Requests\Incentive;

use Illuminate\Foundation\Http\FormRequest;

class VoidIncentiveCreditRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('incentives.post') ?? false;
    }

    public function rules(): array
    {
        return [
            'void_reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }
}
