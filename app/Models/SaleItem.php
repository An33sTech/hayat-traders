<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id', 'product_id', 'company_id_snapshot', 'company_name_snapshot', 'product_model_snapshot', 'battery_codes',
        'quantity', 'unit_price', 'line_total', 'discount_share', 'net_line_total',
        'returned_quantity', 'returned_amount',
    ];

    protected function casts(): array
    {
        return [
            'battery_codes' => 'array',
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'discount_share' => 'decimal:2',
            'net_line_total' => 'decimal:2',
            'returned_quantity' => 'integer',
            'returned_amount' => 'decimal:2',
        ];
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function getAvailableClaimQuantityAttribute(): int
    {
        $claimed = $this->relationLoaded('claims')
            ? $this->claims->where('status', '!=', 'cancelled')->count()
            : $this->claims()->where('status', '!=', 'cancelled')->count();

        return max(0, $this->returnable_quantity - $claimed);
    }

    public function getInvoiceCodesAttribute(): array
    {
        return array_values(array_filter(array_column($this->formatted_battery_details, 'code'), fn ($code) => $code !== ''));
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function returnItems()
    {
        return $this->hasMany(SaleReturnItem::class);
    }

    public function getReturnableQuantityAttribute(): int
    {
        return max(0, (int) $this->quantity - (int) $this->returned_quantity);
    }

    public function getRefundableAmountAttribute(): float
    {
        return max(0, (float) $this->net_line_total - (float) $this->returned_amount);
    }

    /**
     * Normalized unit details: returns array of ['code' => '...', 'vehicle' => '...']
     */
    public function getFormattedBatteryDetailsAttribute(): array
    {
        if (empty($this->battery_codes) || ! is_array($this->battery_codes)) {
            return [];
        }

        $details = [];
        foreach ($this->battery_codes as $entry) {
            if (is_array($entry)) {
                $code = trim((string) ($entry['code'] ?? ''));
                $vehicle = trim((string) ($entry['vehicle'] ?? ''));
                if ($code !== '' || $vehicle !== '') {
                    $details[] = ['code' => $code, 'vehicle' => $vehicle];
                }
            } else {
                $code = trim((string) $entry);
                if ($code !== '') {
                    $details[] = ['code' => $code, 'vehicle' => ''];
                }
            }
        }

        return $details;
    }
}
