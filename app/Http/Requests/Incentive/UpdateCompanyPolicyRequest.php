<?php

namespace App\Http\Requests\Incentive;

class UpdateCompanyPolicyRequest extends CompanyPolicyRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('incentives.manage') ?? false;
    }

    public function rules(): array
    {
        return $this->commonRules((int) $this->route('policy')?->getKey());
    }
}
