<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Claim extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_item_id', 'invoice_unit_code', 'identification_note', 'replacement_serial',
        'company_credit_reference', 'fresh_serial', 'defective_return_date',
        'claim_number',
        'claim_date',
        'original_purchase_date',
        'customer_id',
        'customer_name',
        'customer_phone',
        'company_id',
        'product_id',
        'serial_number',
        'warranty_card_no',
        'defect_description',
        'status',
        'replacement_issued',
        'replacement_product_id',
        'replacement_issued_at',
        'replacement_stock_movement_id',
        'charges_type',
        'charges_amount',
        'payment_method',
        'payment_status',
        'customer_ledger_entry_id',
        'claim_dispatch_id',
        'submitted_at',
        'settlement_type',
        'settlement_date',
        'company_accepted_amount',
        'company_ledger_entry_id',
        'settlement_fresh_product_id',
        'settlement_stock_movement_id',
        'rejection_reason',
        'rejected_disposition',
        'scrap_weight_kg',
        'notes',
        'created_by',
        'updated_by',
        'cancelled_at',
        'cancelled_by',
        'cancel_reason',
    ];

    protected function casts(): array
    {
        return [
            'claim_date' => 'date',
            'original_purchase_date' => 'date',
            'replacement_issued' => 'boolean',
            'replacement_issued_at' => 'datetime',
            'submitted_at' => 'datetime',
            'settlement_date' => 'date',
            'charges_amount' => 'decimal:2',
            'company_accepted_amount' => 'decimal:2',
            'scrap_weight_kg' => 'decimal:3',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getBatteryPurchaseDateAttribute(): ?\DateTimeInterface
    {
        return $this->sale_item_id ? $this->saleItem?->sale?->invoice_date : $this->original_purchase_date;
    }

    public function saleItem()
    {
        return $this->belongsTo(SaleItem::class);
    }

    public function scopeWithCompany($query)
    {
        return $query->where(function ($q) {
            $q->where('status', 'submitted')
                ->orWhere(fn ($q) => $q->where('status', 'rejected')->where('rejected_disposition', 'awaiting_return'));
        });
    }

    public function getLocationLabelAttribute(): string
    {
        return match ($this->status) {
            'received', 'replacement_issued' => 'In shop',
            'submitted' => 'With company',
            'rejected' => match ($this->rejected_disposition) {
                'awaiting_return' => 'With company - awaiting return',
                'company_retained' => 'Retained by company',
                'scrap' => 'Scrap stock',
                'returned_to_customer' => 'Returned to customer',
                'disposed' => 'Disposed',
                default => 'Disposition unrecorded',
            },
            'settled' => 'Company settlement complete',
            default => 'Closed',
        };
    }

    public function getRecoveryLabelAttribute(): string
    {
        return match ($this->status) {
            'received', 'replacement_issued' => 'Pending dispatch',
            'submitted' => 'Awaiting decision',
            'settled' => $this->settlement_type === 'fresh_battery' ? 'Fresh battery received' : 'Company credit',
            'rejected' => 'Rejected',
            default => 'Cancelled',
        };
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function replacementProduct()
    {
        return $this->belongsTo(Product::class, 'replacement_product_id')->withTrashed();
    }

    public function replacementStockMovement()
    {
        return $this->belongsTo(StockMovement::class, 'replacement_stock_movement_id');
    }

    public function settlementFreshProduct()
    {
        return $this->belongsTo(Product::class, 'settlement_fresh_product_id')->withTrashed();
    }

    public function settlementStockMovement()
    {
        return $this->belongsTo(StockMovement::class, 'settlement_stock_movement_id');
    }

    public function dispatch()
    {
        return $this->belongsTo(ClaimDispatch::class, 'claim_dispatch_id');
    }

    public function companyLedgerEntry()
    {
        return $this->belongsTo(CompanyLedgerEntry::class);
    }

    public function customerLedgerEntry()
    {
        return $this->belongsTo(CustomerLedgerEntry::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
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

    public function getCustomerDisplayNameAttribute(): string
    {
        if ($this->customer) {
            return $this->customer->business_name ?: $this->customer->name;
        }

        return $this->customer_name ?: 'Walk-in / Cash Guest';
    }

    public function isOpen(): bool
    {
        return ! in_array($this->status, ['settled', 'rejected', 'cancelled'], true);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'received' => 'Received (Defective in Stock)',
            'replacement_issued' => 'Replacement Issued',
            'submitted' => 'Submitted to Company',
            'settled' => 'Approved / Settled',
            'rejected' => 'Rejected by Company',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'received' => 'badge-soft-info',
            'replacement_issued' => 'badge-soft-info',
            'submitted' => 'badge-soft-info',
            'settled' => 'badge-soft-success',
            'rejected' => 'badge-soft-danger',
            'cancelled' => 'badge-soft-neutral',
            default => 'badge-soft-neutral',
        };
    }
}
