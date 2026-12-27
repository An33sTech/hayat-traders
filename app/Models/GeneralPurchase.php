<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeneralPurchase extends Model
{
    protected $fillable = [
        'purchase_number', 'supplier_id', 'purchase_date', 'description', 'amount', 'paid_amount',
        'balance_due', 'payment_status', 'initial_payment_method', 'status', 'reference_no', 'notes',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'supplier_general_payment')->where('status', 'posted');
    }

    public function allPayments()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'supplier_general_payment');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
