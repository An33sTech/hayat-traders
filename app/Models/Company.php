<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'contact_person', 'phone', 'address', 'opening_balance', 'opening_balance_type', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance_cached' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function priceLists()
    {
        return $this->hasMany(PriceList::class);
    }

    public function policies()
    {
        return $this->hasMany(CompanyPolicy::class);
    }

    public function ledgerEntries()
    {
        return $this->hasMany(CompanyLedgerEntry::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function purchaseReturns()
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    public function incentiveCredits()
    {
        return $this->hasMany(CompanyIncentiveCredit::class)->where('status', 'posted');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'company_payment')->where('status', 'posted');
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function claimDispatches()
    {
        return $this->hasMany(ClaimDispatch::class);
    }

    public function latestLedgerEntry()
    {
        return $this->hasOne(CompanyLedgerEntry::class)->ofMany(['entry_date' => 'max', 'id' => 'max']);
    }

    public function getCurrentBalanceAttribute(): float
    {
        return round((float) ($this->attributes['current_balance_cached'] ?? 0), 0);
    }

    public function getBalanceLabelAttribute(): string
    {
        return $this->current_balance > 0 ? 'Payable' : ($this->current_balance < 0 ? 'Receivable' : 'Settled');
    }
}
