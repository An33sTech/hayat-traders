<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseReturn extends Model
{
    protected $fillable = [
        'return_number', 'purchase_id', 'company_id', 'supplier_id', 'company_invoice_id', 'credit_date', 'credit_reference', 'return_date', 'total_amount', 'notes',
        'status', 'voided_at', 'voided_by', 'void_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
            'credit_date' => 'date',
            'total_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function companyInvoice()
    {
        return $this->belongsTo(CompanyInvoice::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseReturnItem::class);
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
