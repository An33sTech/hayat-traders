<?php

namespace App\Http\Requests\Auth;

use Illuminate\Validation\Validator;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest as FortifyTwoFactorLoginRequest;

class TwoFactorLoginRequest extends FortifyTwoFactorLoginRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ];
    }

    /**
     * Configure the validator instance.
     *
     * @param  Validator  $validator
     */
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->filled('code') && $this->filled('recovery_code')) {
                $validator->errors()->add(
                    'code',
                    'Please provide either a verification code or a recovery code, not both.'
                );
            }
        });
    }
}
