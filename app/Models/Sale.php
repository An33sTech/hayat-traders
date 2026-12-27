<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $fillable = [
        'invoice_number', 'customer_id', 'supplier_id', 'guest_name', 'guest_mobile', 'vehicle_number', 'invoice_date', 'previous_balance_snapshot', 'initial_received_snapshot', 'resulting_balance_snapshot',
        'subtotal', 'discount_amount', 'scrap_weight_kg', 'scrap_rate_per_kg', 'scrap_amount', 'total_amount', 'returned_amount', 'net_amount',
        'paid_amount', 'balance_due', 'payment_status', 'initial_payment_method',
        'status', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'previous_balance_snapshot' => 'decimal:2',
            'initial_received_snapshot' => 'decimal:2',
            'resulting_balance_snapshot' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'scrap_weight_kg' => 'decimal:3',
            'scrap_rate_per_kg' => 'decimal:2',
            'scrap_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'returned_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function returnableItems()
    {
        return $this->items()->whereColumn('returned_quantity', '<', 'quantity');
    }

    public function scrapTransactions()
    {
        return $this->hasMany(ScrapTransaction::class);
    }

    public function returns()
    {
        return $this->hasMany(SaleReturn::class)->where('status', 'posted');
    }

    public function allReturns()
    {
        return $this->hasMany(SaleReturn::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->whereIn('payment_type', ['customer_receipt', 'supplier_receivable_settlement'])->where('status', 'posted');
    }

    public function allPayments()
    {
        return $this->hasMany(Payment::class)->whereIn('payment_type', ['customer_receipt', 'supplier_receivable_settlement']);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function getPaymentDisplayStatusAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return 'cancelled';
        }

        return $this->supplier_id && $this->balance_due > 0 ? 'on_account' : $this->payment_status;
    }

    public function getCollectibleBalanceAttribute(): float
    {
        if ($this->status === 'cancelled') {
            return 0.0;
        }

        return max(0, round((float) $this->balance_due, 2));
    }

    public function getOverpaidAmountAttribute(): float
    {
        if (! $this->customer_id || $this->status === 'cancelled') {
            return 0.0;
        }

        return max(0, (float) $this->paid_amount - (float) $this->net_amount);
    }

    public function getCustomerDisplayNameAttribute(): string
    {
        if ($this->supplier_id) {
            return ($this->supplier->business_name ?: $this->supplier->name).' (Supplier)';
        }

        if ($this->customer) {
            return $this->customer->business_name ?: $this->customer->name;
        }

        return $this->guest_name ? ($this->guest_name.' (Cash Guest)') : 'Cash Guest';
    }
}
