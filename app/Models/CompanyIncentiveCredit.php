<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanyIncentiveCredit extends Model
{
    protected $fillable = [
        'company_policy_id', 'company_id', 'credit_date', 'amount',
        'reference_no', 'notes', 'status', 'voided_at', 'voided_by', 'void_reason', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'credit_date' => 'date',
            'amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function policy()
    {
        return $this->belongsTo(CompanyPolicy::class, 'company_policy_id');
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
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
