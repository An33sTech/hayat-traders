<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Scrapper;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScrapperPaymentService
{
    public function __construct(private ScrapperLedgerService $ledger, private AuditLogger $audit) {}

    public function create(array $data, bool $receive, int $userId): Payment
    {
        return DB::transaction(function () use ($data, $receive, $userId) {
            $party = Scrapper::lockForUpdate()->findOrFail($data['scrapper_id']);
            if (! $party->is_active) {
                throw ValidationException::withMessages(['scrapper_id' => 'Select an active scrapper.']);
            }

            // Positive balances are payable. Receipts settle negative balances.
            AdvanceConfirmation::check($data, $receive ? -$party->current_balance : $party->current_balance);
            $payment = Payment::create([
                'payment_type' => $receive ? 'scrapper_receipt' : 'scrapper_payment',
                'scrapper_id' => $party->id,
                'amount' => $data['amount'],
                'method' => $data['method'],
                'payment_date' => $data['payment_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
                'status' => 'posted',
            ]);
            $payment->update(['payment_number' => ($receive ? 'HT-RCP-' : 'HT-PAY-').str_pad($payment->id, 6, '0', STR_PAD_LEFT)]);
            $this->post($party, $payment, $userId);

            return $payment;
        });
    }

    public function void(Payment $payment, string $reason, int $userId): void
    {
        DB::transaction(function () use ($payment, $reason, $userId) {
            $party = Scrapper::withTrashed()->lockForUpdate()->findOrFail($payment->scrapper_id);
            $payment = Payment::where('scrapper_id', $party->id)
                ->whereIn('payment_type', ['scrapper_receipt', 'scrapper_payment'])
                ->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== 'posted') {
                throw ValidationException::withMessages(['void_reason' => 'This transaction was already voided.']);
            }
            $payment->update(['status' => 'voided', 'voided_by' => $userId, 'void_reason' => $reason, 'voided_at' => now()]);
            $this->post($party, $payment, $userId);
        });
    }

    private function post(Scrapper $party, Payment $payment, int $userId): void
    {
        $void = $payment->status === 'voided';
        $debit = ($payment->payment_type === 'scrapper_payment') !== $void;
        $type = $payment->payment_type.($void ? '_void' : '');
        $note = $payment->payment_number.' / '.ucfirst($payment->method);
        if (filled($payment->reference_no)) {
            $note .= ' / '.$payment->reference_no;
        }
        $this->ledger->upsertReferenceEntry(
            $party, $type, $payment, $debit ? $payment->amount : 0, $debit ? 0 : $payment->amount,
            $void ? today()->toDateString() : $payment->payment_date->toDateString(), $userId, $note
        );
        $this->audit->log('payments.'.$type, $payment, $note, null,
            $payment->only(['scrapper_id', 'amount', 'method', 'payment_date', 'status', 'void_reason']));
    }
}
