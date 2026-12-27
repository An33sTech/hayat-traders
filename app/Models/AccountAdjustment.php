<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountAdjustment extends Model
{
    protected $fillable = [
        'adjustment_number', 'party_type', 'party_id', 'direction', 'amount', 'adjustment_date',
        'reason', 'notes', 'status', 'voided_at', 'voided_by', 'void_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'adjustment_date' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'party_id')->withTrashed();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'party_id')->withTrashed();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function getPartyAttribute(): Customer|Supplier|null
    {
        return $this->party_type === 'supplier' ? $this->supplier : $this->customer;
    }

    public function getPartyNameAttribute(): string
    {
        $party = $this->party;

        return $party?->business_name ?: ($party?->name ?? 'Unknown party');
    }
}
