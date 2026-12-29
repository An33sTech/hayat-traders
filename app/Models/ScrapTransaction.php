<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapTransaction extends Model
{
    protected $fillable = [
        'transaction_number', 'transaction_type', 'customer_id', 'supplier_id', 'scrapper_id', 'sale_id', 'transaction_date',
        'weight_kg', 'rate_per_kg', 'manual_out_rate', 'total_amount', 'paid_amount', 'balance_due', 'payment_method',
        'reference_no', 'stock_after_kg', 'notes', 'status', 'reversal_of_id', 'voided_at', 'voided_by',
        'void_reason', 'created_by', 'guest_name',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'weight_kg' => 'decimal:3',
            'rate_per_kg' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'stock_after_kg' => 'decimal:3',
            'voided_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function scrapper()
    {
        return $this->belongsTo(Scrapper::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function reversalOf()
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal()
    {
        return $this->hasOne(self::class, 'reversal_of_id');
    }

    public function getPartyNameAttribute(): ?string
    {
        if ($this->customer) {
            return $this->customer->business_name ?: $this->customer->name;
        }

        if ($this->supplier) {
            return $this->supplier->business_name ?: $this->supplier->name;
        }

        if ($this->scrapper) {
            return $this->scrapper->business_name ?: $this->scrapper->name;
        }

        return $this->guest_name;
    }
}
