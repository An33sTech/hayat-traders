<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CompanyInvoice extends Model
{
    protected $fillable = [
        'invoice_number', 'company_id', 'purchase_id', 'company_reference', 'invoice_date', 'total_amount', 'gross_amount', 'adjustment_percent',
        'amount_breakdown', 'billed_items', 'status', 'created_by', 'voided_at', 'voided_by', 'void_reason',
    ];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'total_amount' => 'decimal:2', 'voided_at' => 'datetime', 'billed_items' => 'array'];
    }

    public function company()
    {
        return $this->belongsTo(Company::class)->withTrashed();
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class)->where('payment_type', 'company_payment')->where('status', 'posted');
    }

    public function stockReturns()
    {
        return $this->hasMany(PurchaseReturn::class)->where('status', 'posted');
    }

    public function credits()
    {
        return $this->stockReturns()->whereNotNull('credit_date');
    }

    public function scopeWithPaymentTotals(Builder $query): Builder
    {
        return $query->withSum('payments as paid_total', 'amount')->withSum('credits as credited_total', 'total_amount');
    }

    public function scopePaymentStatus(Builder $query, string $status): Builder
    {
        $paid = "(SELECT COALESCE(SUM(amount), 0) FROM payments WHERE company_invoice_id = company_invoices.id AND status = 'posted' AND payment_type = 'company_payment')";
        $credits = "(SELECT COALESCE(SUM(total_amount), 0) FROM purchase_returns WHERE company_invoice_id = company_invoices.id AND status = 'posted' AND credit_date IS NOT NULL)";
        $due = "company_invoices.total_amount - $credits - $paid";

        return match ($status) {
            'paid' => $query->whereRaw("$due <= 0"),
            'partial' => $query->whereRaw("$due > 0 AND $paid > 0"),
            'unpaid' => $query->whereRaw("$due > 0 AND $paid = 0"),
            'open' => $query->whereRaw("$due > 0"),
            default => $query,
        };
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) (array_key_exists('paid_total', $this->attributes) ? $this->attributes['paid_total'] : $this->payments()->sum('amount'));
    }

    public function getCreditedAmountAttribute(): float
    {
        return (float) (array_key_exists('credited_total', $this->attributes) ? $this->attributes['credited_total'] : $this->credits()->sum('total_amount'));
    }

    public function getBalanceDueAttribute(): float
    {
        return $this->status === 'posted' ? max(0, (float) $this->total_amount - $this->credited_amount - $this->paid_amount) : 0;
    }

    public function getPaymentStatusAttribute(): string
    {
        return $this->status === 'voided' ? 'voided' : ($this->balance_due <= 0 ? 'paid' : ($this->paid_amount > 0 ? 'partial' : 'unpaid'));
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return $this->status === 'voided' ? 'Reversed' : ucfirst($this->payment_status);
    }
}
