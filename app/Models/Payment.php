<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'payment_number', 'payment_type', 'scrapper_id', 'supplier_id', 'company_id', 'customer_id', 'purchase_id', 'general_purchase_id', 'company_invoice_id', 'sale_id', 'claim_id',
        'amount', 'method', 'payment_date', 'reference_no', 'notes', 'status',
        'voided_at', 'voided_by', 'void_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'voided_at' => 'datetime',
        ];
    }

    public function scrapper()
    {
        return $this->belongsTo(Scrapper::class)->withTrashed();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function scopeSalesReceipts($query)
    {
        return $query->where(fn ($receipts) => $receipts->where('payment_type', 'customer_receipt')
            ->orWhere(fn ($supplier) => $supplier->where('payment_type', 'supplier_receivable_settlement')->whereNotNull('sale_id')));
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function generalPurchase()
    {
        return $this->belongsTo(GeneralPurchase::class);
    }

    public function companyInvoice()
    {
        return $this->belongsTo(CompanyInvoice::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function claim()
    {
        return $this->belongsTo(Claim::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
