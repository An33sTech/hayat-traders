<?php

namespace App\Models;

use App\Support\BatterySpecification;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id', 'model', 'capacity', 'voltage', 'purchase_price',
        'selling_price', 'current_stock', 'low_stock_level', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'decimal:3',
            'voltage' => 'decimal:3',
            'purchase_price' => 'decimal:2',
            'selling_price' => 'decimal:2',
            'current_stock' => 'integer',
            'low_stock_level' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function setCapacityAttribute(mixed $value): void
    {
        $this->attributes['capacity'] = BatterySpecification::normalizeNumeric($value);
    }

    public function getCapacityDisplayAttribute(): ?string
    {
        return BatterySpecification::display($this->attributes['capacity'] ?? null, 'AH');
    }

    public function setVoltageAttribute(mixed $value): void
    {
        $this->attributes['voltage'] = BatterySpecification::normalizeNumeric($value);
    }

    public function getVoltageDisplayAttribute(): ?string
    {
        return BatterySpecification::display($this->attributes['voltage'] ?? null, 'V');
    }

    /** Include numeric and unit-qualified searches (for example, 110 AH or 12V). */
    public function scopeMatchingSpecification($query, string $search, bool $prefix = false)
    {
        return $query->where(function ($specs) use ($search, $prefix) {
            if (preg_match('/(?:AH|V)\s*$/i', $search, $unit)) {
                $unit = strtoupper(trim($unit[0]));
                $number = BatterySpecification::input($search, $unit);
                if ($number !== null) {
                    $specs->where($unit === 'AH' ? 'capacity' : 'voltage', $number);

                    return;
                }
            }

            $pattern = ($prefix ? '' : '%').$search.'%';
            // MySQL/MariaDB DECIMAL values include scale padding when cast to text.
            // Search the displayed numeric value, not artificial trailing zeroes.
            $specs->whereRaw("TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(capacity AS CHAR))) LIKE ?", [$pattern])
                ->orWhereRaw("TRIM(TRAILING '.' FROM TRIM(TRAILING '0' FROM CAST(voltage AS CHAR))) LIKE ?", [$pattern]);

            if (($number = BatterySpecification::input($search, '')) !== null) {
                $specs->orWhere('capacity', $number)->orWhere('voltage', $number);
            }
        });
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function priceHistory()
    {
        return $this->hasMany(ProductPriceHistory::class)->latest('effective_at');
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class)->latest('movement_date');
    }

    public function priceListItems()
    {
        return $this->hasMany(PriceListItem::class);
    }

    public function defectiveClaims()
    {
        return $this->hasMany(Claim::class, 'product_id');
    }

    public function replacementClaims()
    {
        return $this->hasMany(Claim::class, 'replacement_product_id');
    }
}
