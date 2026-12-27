<?php

namespace App\Http\Requests\Incentive;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class CompanyPolicyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $period = trim((string) $this->input('period_month'));
        if (preg_match('/^\d{4}-\d{2}$/', $period)) {
            $period .= '-01';
        }

        // Clean dynamic breakdown rows: filter out empty entries
        $breakdown = $this->input('breakdown');
        if (is_array($breakdown)) {
            $cleaned = [];
            foreach ($breakdown as $item) {
                if (is_array($item)) {
                    $name = trim((string) ($item['name'] ?? ''));
                    $percent = isset($item['percentage']) && $item['percentage'] !== '' ? (float) $item['percentage'] : null;
                    if ($name !== '' || ($percent !== null && $percent > 0)) {
                        $cleaned[] = [
                            'name' => $name,
                            'percentage' => $percent ?? 0,
                        ];
                    }
                }
            }
            $this->merge(['breakdown' => $cleaned]);
        }

        $this->merge([
            'period_month' => $period,
            'eligible_purchase_amount' => $this->input('eligible_purchase_amount', 0),
            'incentive_rate' => $this->input('incentive_rate', 0),
            'expected_amount' => $this->input('expected_amount', 0),
        ]);
    }

    protected function commonRules(?int $ignoreId = null): array
    {
        $unique = Rule::unique('company_policies', 'period_month')
            ->where(fn ($query) => $query->where('company_id', $this->integer('company_id')));

        if ($ignoreId) {
            $unique->ignore($ignoreId);
        }

        return [
            'company_id' => ['required', 'integer', Rule::exists('companies', 'id')->whereNull('deleted_at')],
            'period_month' => ['required', 'date_format:Y-m-d', $unique],
            'title' => ['nullable', 'string', 'max:180'],
            'calculation_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'eligible_purchase_amount' => ['required', 'integer', 'min:0', 'max:9999999999999'],
            'incentive_rate' => [
                'exclude_unless:calculation_type,percentage', 'required',
                'numeric', 'min:0.0001', 'max:100',
            ],
            'expected_amount' => [
                'exclude_unless:calculation_type,fixed', 'required',
                'integer', 'min:0', 'max:9999999999999',
            ],
            'status' => ['required', Rule::in(['open', 'closed'])],
            'notes' => ['nullable', 'string', 'max:5000'],
            // Dynamic incentive breakdown rows
            'breakdown' => ['nullable', 'array'],
            'breakdown.*.name' => ['nullable', 'string', 'max:120'],
            'breakdown.*.percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'period_month.unique' => 'A policy already exists for this company and month.',
            'incentive_rate.required' => 'Enter the incentive percentage for a percentage-based policy.',
            'expected_amount.required' => 'Enter the expected incentive amount for a fixed-amount policy.',
        ];
    }
}
