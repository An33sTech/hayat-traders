<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'business_name', 'mobile', 'address', 'opening_balance', 'opening_balance_type', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'opening_balance' => 'decimal:2',
            'current_balance_cached' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function ledgerEntries()
    {
        return $this->hasMany(SupplierLedgerEntry::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function batteryPurchases()
    {
        return $this->hasMany(Purchase::class);
    }

    public function generalPurchases()
    {
        return $this->hasMany(GeneralPurchase::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)
            ->whereIn('payment_type', ['supplier_payment', 'supplier_general_payment'])
            ->where('status', 'posted');
    }

    public function receivableSettlements()
    {
        return $this->hasMany(Payment::class)
            ->where('payment_type', 'supplier_receivable_settlement')
            ->where('status', 'posted');
    }

    public function accountAdjustments()
    {
        return $this->hasMany(AccountAdjustment::class, 'party_id')->where('party_type', 'supplier');
    }

    public function scrapTransactions()
    {
        return $this->hasMany(ScrapTransaction::class);
    }

    public function latestLedgerEntry()
    {
        return $this->hasOne(SupplierLedgerEntry::class)->ofMany(['entry_date' => 'max', 'id' => 'max']);
    }

    public function getCurrentBalanceAttribute(): float
    {
        // Supplier positive balance means payable; negative means receivable.
        // The cached value avoids an extra latest-ledger lookup for every row.
        if (array_key_exists('current_balance_cached', $this->attributes)) {
            return round((float) ($this->attributes['current_balance_cached'] ?? 0), 0);
        }

        return round((float) ($this->latestLedgerEntry()->value('balance_after') ?? 0), 0);
    }

    public function getBalanceLabelAttribute(): string
    {
        $balance = $this->current_balance;

        if ($balance > 0) {
            return 'Payable';
        }

        if ($balance < 0) {
            return 'Receivable';
        }

        return 'Settled';
    }
}
