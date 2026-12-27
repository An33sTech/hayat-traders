<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PriceList extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'company_id', 'title', 'period_month', 'version', 'effective_date',
        'gst_rate', 'wht_rate', 'wht_basis', 'wht_operation',
        'discount_method', 'status', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'period_month' => 'date',
            'effective_date' => 'date',
            'gst_rate' => 'decimal:3',
            'wht_rate' => 'decimal:3',
            'version' => 'integer',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function items()
    {
        return $this->hasMany(PriceListItem::class)->orderBy('sort_order')->orderBy('id');
    }

    public function discounts()
    {
        return $this->hasMany(PriceListDiscount::class)->orderBy('sort_order')->orderBy('percentage');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function getDisplayTitleAttribute(): string
    {
        return $this->title ?: $this->company->name.' - '.$this->period_month->format('F Y');
    }
}
