<?php

namespace App\Models;

use App\Support\BatterySpecification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceListItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'price_list_id', 'product_id', 'model_snapshot', 'capacity_snapshot',
        'voltage_snapshot', 'base_price', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'capacity_snapshot' => 'decimal:3',
            'voltage_snapshot' => 'decimal:3',
            'base_price' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function setCapacitySnapshotAttribute(mixed $value): void
    {
        $this->attributes['capacity_snapshot'] = BatterySpecification::normalizeNumeric($value);
    }

    public function getCapacitySnapshotDisplayAttribute(): ?string
    {
        return BatterySpecification::display($this->attributes['capacity_snapshot'] ?? null, 'AH');
    }

    public function setVoltageSnapshotAttribute(mixed $value): void
    {
        $this->attributes['voltage_snapshot'] = BatterySpecification::normalizeNumeric($value);
    }

    public function getVoltageSnapshotDisplayAttribute(): ?string
    {
        return BatterySpecification::display($this->attributes['voltage_snapshot'] ?? null, 'V');
    }

    public function priceList()
    {
        return $this->belongsTo(PriceList::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
