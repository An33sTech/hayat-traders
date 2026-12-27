<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapperLedgerEntry extends Model
{
    protected $fillable = [
        'scrapper_id', 'entry_type', 'reference_type', 'reference_id', 'debit', 'credit',
        'balance_after', 'entry_date', 'user_id', 'note',
    ];

    protected function casts(): array
    {
        return [
            'debit' => 'decimal:2',
            'credit' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'entry_date' => 'datetime',
        ];
    }

    public function scrapper()
    {
        return $this->belongsTo(Scrapper::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
