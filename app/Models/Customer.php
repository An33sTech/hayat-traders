<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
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
        return $this->hasMany(CustomerLedgerEntry::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'customer_receipt')->where('status', 'posted');
    }

    public function creditSettlements()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'customer_credit_settlement')->where('status', 'posted');
    }

    public function accountAdjustments()
    {
        return $this->hasMany(AccountAdjustment::class, 'party_id')->where('party_type', 'customer');
    }

    public function scrapTransactions()
    {
        return $this->hasMany(ScrapTransaction::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function latestLedgerEntry()
    {
        return $this->hasOne(CustomerLedgerEntry::class)->ofMany(['entry_date' => 'max', 'id' => 'max']);
    }

    public function getCurrentBalanceAttribute(): float
    {
        // Phase A: current balances are cached on the party row so list pages,
        // dashboards and transaction forms do not query the ledger per party.
        // Keep a fallback for partially-selected/legacy model instances.
        if (array_key_exists('current_balance_cached', $this->attributes)) {
            return round((float) ($this->attributes['current_balance_cached'] ?? 0), 0);
        }

        return round((float) ($this->latestLedgerEntry()->value('balance_after') ?? 0), 0);
    }

    public function getBalanceLabelAttribute(): string
    {
        $balance = $this->current_balance;

        if ($balance > 0) {
            return 'Receivable';
        }

        if ($balance < 0) {
            return 'Payable';
        }

        return 'Settled';
    }
}
