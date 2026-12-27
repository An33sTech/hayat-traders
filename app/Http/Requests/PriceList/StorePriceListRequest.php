<?php

namespace App\Http\Requests\PriceList;

class StorePriceListRequest extends PriceListRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('price_lists.manage') ?? false;
    }

    public function rules(): array
    {
        return $this->commonRules();
    }
}
