<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    protected $fillable = [
        'purchase_number', 'company_id', 'supplier_id', 'source', 'supplier_invoice_number', 'purchase_date',
        'subtotal', 'total_amount', 'returned_amount', 'net_amount', 'paid_amount',
        'balance_due', 'payment_status', 'initial_payment_method', 'status', 'cancelled_at', 'cancelled_by', 'cancel_reason', 'notes',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'purchase_date' => 'date',
            'subtotal' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'returned_amount' => 'decimal:2',
            'net_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'balance_due' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function companyInvoices()
    {
        return $this->hasMany(CompanyInvoice::class);
    }

    public function postedInvoice()
    {
        return $this->hasOne(CompanyInvoice::class)->where('status', 'posted');
    }

    public function isCompanyReceipt(): bool
    {
        return $this->source === 'company_receipt';
    }

    public function getCounterpartyAttribute(): Company|Supplier|null
    {
        return $this->supplier_id ? $this->supplier : $this->company;
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function returnableItems()
    {
        return $this->items()->whereColumn('returned_quantity', '<', 'quantity');
    }

    public function stockedReturnableItems()
    {
        return $this->returnableItems()->whereHas('product', fn ($query) => $query->where('current_stock', '>', 0));
    }

    public function returns()
    {
        return $this->hasMany(PurchaseReturn::class)->where('status', 'posted');
    }

    public function allReturns()
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function payments()
    {
        return $this->allPayments()->where('status', 'posted');
    }

    public function allPayments()
    {
        return $this->hasMany(Payment::class)->whereIn('payment_type', ['company_payment', 'supplier_payment']);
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

    public function getOverpaidAmountAttribute(): float
    {
        return max(0, (float) $this->paid_amount - (float) $this->net_amount);
    }
}
