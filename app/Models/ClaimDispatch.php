<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClaimDispatch extends Model
{
    use HasFactory;

    protected $fillable = [
        'dispatch_number',
        'company_id',
        'dispatch_date',
        'representative_name',
        'representative_phone',
        'status',
        'total_batteries',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'dispatch_date' => 'date',
            'total_batteries' => 'integer',
        ];
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function claims()
    {
        return $this->hasMany(Claim::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'submitted' => 'Submitted / With Company',
            'partially_settled' => 'Partially Settled',
            'completed' => 'Completed / Fully Settled',
            'cancelled' => 'Cancelled',
            default => ucfirst(str_replace('_', ' ', $this->status)),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'submitted' => 'badge-soft-info',
            'partially_settled' => 'badge-soft-info',
            'completed' => 'badge-soft-success',
            'cancelled' => 'badge-soft-neutral',
            default => 'badge-soft-neutral',
        };
    }
}
