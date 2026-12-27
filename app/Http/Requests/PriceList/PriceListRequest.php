<?php

namespace App\Http\Requests\PriceList;

use App\Support\BatterySpecification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class PriceListRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $period = trim((string) $this->input('period_month'));
        if (preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period .= '-01';
        }

        $effectiveDate = $this->input('effective_date') ?: $period;
        $discountText = (string) $this->input('discount_percentages', '');
        $parts = preg_split('/[,;\s]+/', $discountText, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $discounts = [];
        foreach ($parts as $part) {
            if (is_numeric($part)) {
                $normalized = (string) (float) $part;
                if (! in_array($normalized, $discounts, true)) {
                    $discounts[] = $normalized;
                }
            } else {
                $discounts[] = $part;
            }
        }

        $items = collect((array) $this->input('items', []))
            ->filter(fn ($item) => is_array($item) && filter_var($item['include'] ?? false, FILTER_VALIDATE_BOOLEAN))
            ->values()
            ->all();

        $this->merge([
            'period_month' => $period,
            'effective_date' => $effectiveDate,
            'discounts' => $discounts,
            'items' => $items,
        ]);
    }

    protected function commonRules(?int $ignoreId = null): array
    {
        $uniquePeriod = Rule::unique('price_lists', 'version')
            ->where(fn ($query) => $query
                ->where('company_id', $this->integer('company_id'))
                ->where('period_month', $this->input('period_month')));

        if ($ignoreId) {
            $uniquePeriod->ignore($ignoreId);
        }

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->where(fn ($query) => $query->whereNull('deleted_at')->where('is_active', true))],
            'title' => ['nullable', 'string', 'max:180'],
            'period_month' => ['required', 'date_format:Y-m-d'],
            'version' => ['required', 'integer', 'min:1', 'max:99', $uniquePeriod],
            'effective_date' => ['required', 'date_format:Y-m-d'],
            'gst_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'wht_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'wht_basis' => ['required', Rule::in(['base_price', 'base_plus_gst'])],
            'wht_operation' => ['required', Rule::in(['add', 'subtract'])],
            'discount_method' => ['required', Rule::in(['consumer_price', 'base_then_taxes', 'consumer_divide', 'base_discount_from_consumer'])],
            'status' => ['required', Rule::in(['draft', 'final'])],
            'notes' => ['nullable', 'string', 'max:3000'],
            'discount_percentages' => ['required', 'string', 'max:1000'],
            'discounts' => ['required', 'array', 'min:1', 'max:40'],
            'discounts.*' => ['required', 'numeric', 'min:0', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:1000'],
            'items.*.product_id' => [
                'nullable', 'integer', 'distinct',
                Rule::exists('products', 'id')->where(fn ($query) => $query
                    ->where('company_id', $this->integer('company_id'))),
            ],
            'items.*.custom' => ['nullable', 'boolean'],
            'items.*.model' => ['nullable', 'string', 'max:150'],
            'items.*.capacity' => BatterySpecification::rules(),
            'items.*.voltage' => BatterySpecification::rules(),
            'items.*.base_price' => ['required', 'integer', 'min:0', 'max:9999999999999'],
        ];
    }

    public function messages(): array
    {
        return [
            'version.unique' => 'This company already has this version for the selected month.',
            'discounts.required' => 'Enter at least one discount percentage, for example: 1, 2, 3, 7, 10, 12.',
            'discounts.*.numeric' => 'Discount percentages must contain numbers only.',
            'items.required' => 'Include at least one battery model in the price list.',
        ];
    }
}
