<?php

namespace App\Http\Requests\PriceList;

use Illuminate\Validation\Rule;

class UpdatePriceListRequest extends PriceListRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('price_lists.manage') ?? false;
    }

    public function rules(): array
    {
        $priceList = $this->route('priceList');
        $rules = $this->commonRules((int) $priceList?->getKey());
        $rules['company_id'] = ['required', 'integer', Rule::in([(int) $priceList?->company_id])];

        return $rules;
    }
}
