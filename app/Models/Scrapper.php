<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Scrapper extends Model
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
        return $this->hasMany(ScrapperLedgerEntry::class);
    }

    public function scrapTransactions()
    {
        return $this->hasMany(ScrapTransaction::class);
    }

    public function latestLedgerEntry()
    {
        return $this->hasOne(ScrapperLedgerEntry::class)->ofMany(['entry_date' => 'max', 'id' => 'max']);
    }

    public function getCurrentBalanceAttribute(): float
    {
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
