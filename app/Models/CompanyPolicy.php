<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyPolicy extends Model
{
    protected $fillable = [
        'company_id', 'period_month', 'title', 'calculation_type',
        'system_purchase_amount', 'eligible_purchase_amount', 'incentive_rate',
        'expected_amount', 'status', 'notes', 'created_by', 'updated_by',
        'incentive_breakdown',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'system_purchase_amount' => 'decimal:2',
            'eligible_purchase_amount' => 'decimal:2',
            'incentive_rate' => 'decimal:4',
            'expected_amount' => 'decimal:2',
            'incentive_breakdown' => 'array',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function credits()
    {
        return $this->hasMany(CompanyIncentiveCredit::class);
    }

    public function postedCredits()
    {
        return $this->hasMany(CompanyIncentiveCredit::class)->where('status', 'posted');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getReceivedAmountAttribute(): float
    {
        if ($this->relationLoaded('postedCredits')) {
            return round((float) $this->postedCredits->sum('amount'), 2);
        }

        return round((float) $this->postedCredits()->sum('amount'), 2);
    }

    public function getPendingAmountAttribute(): float
    {
        return max(0, round((float) $this->expected_amount - $this->received_amount, 2));
    }

    public function getExcessAmountAttribute(): float
    {
        return max(0, round($this->received_amount - (float) $this->expected_amount, 2));
    }

    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?: ($this->company?->name.' - '.$this->period_month?->format('F Y'));
    }

    /**
     * Get a standardized list of breakdown items for forms and displays.
     *
     * @return array<int, array{name: string, percentage: float}>
     */
    public function getNormalizedBreakdownAttribute(): array
    {
        $raw = $this->incentive_breakdown;
        if (empty($raw) || ! is_array($raw)) {
            return [];
        }

        $normalized = [];
        foreach ($raw as $key => $val) {
            if (is_array($val) && (isset($val['name']) || isset($val['percentage']))) {
                $name = trim((string) ($val['name'] ?? ''));
                $percent = (float) ($val['percentage'] ?? 0);
                if ($name !== '' || $percent > 0) {
                    $normalized[] = [
                        'name' => $name,
                        'percentage' => $percent,
                    ];
                }
            } elseif (is_numeric($val) && ! is_numeric($key)) {
                // Legacy key-value format (e.g. ['cash' => 2, 'qty' => 1])
                $label = match (strtolower((string) $key)) {
                    'cash' => 'Cash Incentive',
                    'qty' => 'Quantity / Target Incentive',
                    'nil' => 'Nil / Base Incentive',
                    default => ucfirst((string) $key),
                };
                $normalized[] = [
                    'name' => $label,
                    'percentage' => (float) $val,
                ];
            }
        }

        return $normalized;
    }
}
