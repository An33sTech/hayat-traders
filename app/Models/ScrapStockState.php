<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ScrapStockState extends Model
{
    public $incrementing = false;

    protected $fillable = [
        'id',
        'current_weight_kg',
    ];

    protected function casts(): array
    {
        return [
            'current_weight_kg' => 'decimal:3',
        ];
    }
}
