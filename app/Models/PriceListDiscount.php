<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PriceListDiscount extends Model
{
    use HasFactory;

    protected $fillable = ['price_list_id', 'percentage', 'sort_order'];

    protected function casts(): array
    {
        return ['percentage' => 'decimal:3', 'sort_order' => 'integer'];
    }

    public function priceList()
    {
        return $this->belongsTo(PriceList::class);
    }
}
