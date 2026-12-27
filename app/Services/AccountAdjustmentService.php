<?php

namespace App\Services;

use App\Models\AccountAdjustment;
use App\Models\Customer;
use App\Models\CustomerLedgerEntry;
use App\Models\Supplier;
use App\Models\SupplierLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountAdjustmentService
{
    public function __construct(
        private readonly CustomerLedgerService $customerLedgerService,
        private readonly SupplierLedgerService $supplierLedgerService,
    ) {}

    public function create(array $data, int $userId): AccountAdjustment
    {
        return DB::transaction(function () use ($data, $userId) {
            $amount = round((float) $data['amount'], 0);
            $partyType = $data['party_type'];

            if ($partyType === 'customer') {
                $party = Customer::query()->lockForUpdate()->findOrFail($data['party_id']);
                $this->assertDateNotBeforeCustomerOpening($party, $data['adjustment_date']);
            } else {
                $party = Supplier::query()->lockForUpdate()->findOrFail($data['party_id']);
                $this->assertDateNotBeforeSupplierOpening($party, $data['adjustment_date']);
            }

            $adjustment = AccountAdjustment::create([
                'party_type' => $partyType,
                'party_id' => $party->id,
                'direction' => $data['direction'],
                'amount' => $amount,
                'adjustment_date' => $data['adjustment_date'],
                'reason' => trim($data['reason']),
                'notes' => isset($data['notes']) && trim((string) $data['notes']) !== '' ? trim($data['notes']) : null,
                'status' => 'posted',
                'created_by' => $userId,
            ]);

            $adjustment->update([
                'adjustment_number' => 'HT-ADJ-'.str_pad((string) $adjustment->id, 6, '0', STR_PAD_LEFT),
            ]);

            $this->postOriginalLedgerEntry($adjustment, $party, $userId);

            return $adjustment->fresh(['customer', 'supplier', 'creator']);
        });
    }

    public function void(AccountAdjustment $adjustment, string $reason, int $userId): AccountAdjustment
    {
        $adjustmentId = $adjustment->id;
        $expectedPartyType = $adjustment->party_type;
        $expectedPartyId = $adjustment->party_id;

        return DB::transaction(function () use ($adjustmentId, $expectedPartyType, $expectedPartyId, $reason, $userId) {
            // Keep the same lock order used by the rest of the financial services: party -> document.
            if ($expectedPartyType === 'customer') {
                $party = Customer::withTrashed()->lockForUpdate()->findOrFail($expectedPartyId);
            } else {
                $party = Supplier::withTrashed()->lockForUpdate()->findOrFail($expectedPartyId);
            }

            $adjustment = AccountAdjustment::query()->lockForUpdate()->findOrFail($adjustmentId);

            if ($adjustment->party_type !== $expectedPartyType || (int) $adjustment->party_id !== (int) $expectedPartyId) {
                throw ValidationException::withMessages([
                    'adjustment' => 'This account adjustment changed while it was being voided. Reload and try again.',
                ]);
            }

            if ($adjustment->status !== 'posted') {
                throw ValidationException::withMessages([
                    'adjustment' => 'This account adjustment has already been voided.',
                ]);
            }

            if ($adjustment->party_type === 'customer') {
                $this->assertCustomerLedgerIsIntact($adjustment);
            } else {
                $this->assertSupplierLedgerIsIntact($adjustment);
            }

            $adjustment->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $userId,
                'void_reason' => trim($reason),
            ]);

            $this->postVoidLedgerEntry($adjustment, $party, $userId);

            return $adjustment->fresh(['customer', 'supplier', 'creator', 'voider']);
        });
    }

    private function postOriginalLedgerEntry(AccountAdjustment $adjustment, Customer|Supplier $party, int $userId): void
    {
        $note = 'Account adjustment '.$adjustment->adjustment_number.': '.$adjustment->reason;

        if ($party instanceof Customer) {
            // Customer signed balance = debit - credit.
            $debit = $adjustment->direction === 'increase' ? (float) $adjustment->amount : 0;
            $credit = $adjustment->direction === 'decrease' ? (float) $adjustment->amount : 0;
            $this->customerLedgerService->recordAccountAdjustment(
                $party, $adjustment, $debit, $credit, $adjustment->adjustment_date->toDateString(), $userId, $note
            );

            return;
        }

        // Supplier signed balance = credit - debit.
        $debit = $adjustment->direction === 'decrease' ? (float) $adjustment->amount : 0;
        $credit = $adjustment->direction === 'increase' ? (float) $adjustment->amount : 0;
        $this->supplierLedgerService->recordAccountAdjustment(
            $party, $adjustment, $debit, $credit, $adjustment->adjustment_date->toDateString(), $userId, $note
        );
    }

    private function postVoidLedgerEntry(AccountAdjustment $adjustment, Customer|Supplier $party, int $userId): void
    {
        $note = 'Void reversal of account adjustment '.$adjustment->adjustment_number.': '.$adjustment->void_reason;

        if ($party instanceof Customer) {
            $debit = $adjustment->direction === 'decrease' ? (float) $adjustment->amount : 0;
            $credit = $adjustment->direction === 'increase' ? (float) $adjustment->amount : 0;
            $this->customerLedgerService->recordAccountAdjustmentVoid(
                $party, $adjustment, $debit, $credit, now()->toDateTimeString(), $userId, $note
            );

            return;
        }

        $debit = $adjustment->direction === 'increase' ? (float) $adjustment->amount : 0;
        $credit = $adjustment->direction === 'decrease' ? (float) $adjustment->amount : 0;
        $this->supplierLedgerService->recordAccountAdjustmentVoid(
            $party, $adjustment, $debit, $credit, now()->toDateTimeString(), $userId, $note
        );
    }

    private function assertCustomerLedgerIsIntact(AccountAdjustment $adjustment): void
    {
        $entries = CustomerLedgerEntry::query()
            ->where('customer_id', $adjustment->party_id)
            ->where('entry_type', 'account_adjustment')
            ->where('reference_type', AccountAdjustment::class)
            ->where('reference_id', $adjustment->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = CustomerLedgerEntry::query()
            ->where('customer_id', $adjustment->party_id)
            ->where('entry_type', 'account_adjustment_void')
            ->where('reference_type', AccountAdjustment::class)
            ->where('reference_id', $adjustment->id)
            ->exists();

        $expectedDebit = $adjustment->direction === 'increase' ? (float) $adjustment->amount : 0;
        $expectedCredit = $adjustment->direction === 'decrease' ? (float) $adjustment->amount : 0;

        if ($entries->count() !== 1 || ! $entry || $reversalExists
            || abs((float) $entry->debit - $expectedDebit) > 0.001
            || abs((float) $entry->credit - $expectedCredit) > 0.001) {
            throw ValidationException::withMessages([
                'adjustment' => 'This adjustment cannot be voided safely because its original customer ledger entry is missing, duplicated, already reversed, or does not match the adjustment amount.',
            ]);
        }
    }

    private function assertSupplierLedgerIsIntact(AccountAdjustment $adjustment): void
    {
        $entries = SupplierLedgerEntry::query()
            ->where('supplier_id', $adjustment->party_id)
            ->where('entry_type', 'account_adjustment')
            ->where('reference_type', AccountAdjustment::class)
            ->where('reference_id', $adjustment->id)
            ->get();
        $entry = $entries->first();

        $reversalExists = SupplierLedgerEntry::query()
            ->where('supplier_id', $adjustment->party_id)
            ->where('entry_type', 'account_adjustment_void')
            ->where('reference_type', AccountAdjustment::class)
            ->where('reference_id', $adjustment->id)
            ->exists();

        $expectedDebit = $adjustment->direction === 'decrease' ? (float) $adjustment->amount : 0;
        $expectedCredit = $adjustment->direction === 'increase' ? (float) $adjustment->amount : 0;

        if ($entries->count() !== 1 || ! $entry || $reversalExists
            || abs((float) $entry->debit - $expectedDebit) > 0.001
            || abs((float) $entry->credit - $expectedCredit) > 0.001) {
            throw ValidationException::withMessages([
                'adjustment' => 'This adjustment cannot be voided safely because its original supplier ledger entry is missing, duplicated, already reversed, or does not match the adjustment amount.',
            ]);
        }
    }

    private function assertDateNotBeforeCustomerOpening(Customer $customer, string $date): void
    {
        $openingDate = CustomerLedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->where('entry_type', 'opening')
            ->value('entry_date');

        if ($openingDate && CarbonImmutable::parse($date)->startOfDay()->lt(CarbonImmutable::parse($openingDate)->startOfDay())) {
            throw ValidationException::withMessages([
                'adjustment_date' => 'Adjustment date cannot be before this customer account opening date.',
            ]);
        }
    }

    private function assertDateNotBeforeSupplierOpening(Supplier $supplier, string $date): void
    {
        $openingDate = SupplierLedgerEntry::query()
            ->where('supplier_id', $supplier->id)
            ->where('entry_type', 'opening')
            ->value('entry_date');

        if ($openingDate && CarbonImmutable::parse($date)->startOfDay()->lt(CarbonImmutable::parse($openingDate)->startOfDay())) {
            throw ValidationException::withMessages([
                'adjustment_date' => 'Adjustment date cannot be before this supplier account opening date.',
            ]);
        }
    }
}
