<?php

namespace App\Services;

use App\Models\Scrapper;
use App\Models\ScrapperLedgerEntry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ScrapperLedgerService
{
    public function syncOpeningBalance(Scrapper $scrapper, ?int $userId = null): void
    {
        DB::transaction(function () use ($scrapper, $userId) {
            $scrapper = Scrapper::query()->lockForUpdate()->findOrFail($scrapper->id);
            $amount = (float) $scrapper->opening_balance;

            if ($amount <= 0) {
                ScrapperLedgerEntry::query()
                    ->where('scrapper_id', $scrapper->id)
                    ->where('entry_type', 'opening')
                    ->delete();

                $this->recalculate($scrapper);

                return;
            }

            $credit = $scrapper->opening_balance_type === 'payable' ? $amount : 0;
            $debit = $scrapper->opening_balance_type === 'receivable' ? $amount : 0;

            ScrapperLedgerEntry::updateOrCreate(
                ['scrapper_id' => $scrapper->id, 'entry_type' => 'opening'],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'balance_after' => $credit - $debit,
                    'entry_date' => ($scrapper->created_at ?? now())->copy()->startOfDay(),
                    'user_id' => $userId,
                    'note' => 'Opening balance',
                ]
            );

            $this->recalculate($scrapper);
        });
    }

    public function currentBalance(Scrapper $scrapper): float
    {
        return round((float) (Scrapper::query()->withTrashed()->whereKey($scrapper->id)->value('current_balance_cached') ?? 0), 0);
    }

    public function balanceBefore(Scrapper $scrapper, string $entryDate): float
    {
        $last = ScrapperLedgerEntry::query()
            ->where('scrapper_id', $scrapper->id)
            ->where('entry_date', '<=', CarbonImmutable::parse($entryDate)->endOfDay())
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->first(['balance_after']);

        return round((float) ($last?->balance_after ?? 0), 0);
    }

    public function recordScrapPurchase(Scrapper $scrapper, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_purchase', $transaction, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap purchased '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapPurchasePayment(Scrapper $scrapper, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_purchase_payment', $transaction, $amount, 0, $entryDate, $userId,
            $note ?? 'Payment for scrap '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapPurchaseVoid(Scrapper $scrapper, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_purchase_void', $reversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap purchase reversed'
        );
    }

    public function recordScrapPurchasePaymentVoid(Scrapper $scrapper, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_purchase_payment_void', $reversal, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap purchase payment reversed'
        );
    }

    public function recordScrapSale(Scrapper $scrapper, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_sale', $transaction, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap sold '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapSaleReceipt(Scrapper $scrapper, Model $transaction, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_sale_receipt', $transaction, 0, $amount, $entryDate, $userId,
            $note ?? 'Receipt for scrap '.$transaction->getAttribute('transaction_number')
        );
    }

    public function recordScrapSaleVoid(Scrapper $scrapper, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_sale_void', $reversal, 0, $amount, $entryDate, $userId,
            $note ?? 'Scrap sale reversed'
        );
    }

    public function recordScrapSaleReceiptVoid(Scrapper $scrapper, Model $reversal, float $amount, string $entryDate, ?int $userId = null, ?string $note = null): ScrapperLedgerEntry
    {
        return $this->upsertReferenceEntry(
            $scrapper, 'scrap_sale_receipt_void', $reversal, $amount, 0, $entryDate, $userId,
            $note ?? 'Scrap sale receipt reversed'
        );
    }

    public function upsertReferenceEntry(
        Scrapper $scrapper,
        string $entryType,
        Model $reference,
        float $debit,
        float $credit,
        string $entryDate,
        ?int $userId = null,
        ?string $note = null,
    ): ScrapperLedgerEntry {
        return DB::transaction(function () use ($scrapper, $entryType, $reference, $debit, $credit, $entryDate, $userId, $note) {
            $scrapper = Scrapper::query()->lockForUpdate()->findOrFail($scrapper->id);

            $openingDate = ScrapperLedgerEntry::query()
                ->where('scrapper_id', $scrapper->id)
                ->where('entry_type', 'opening')
                ->value('entry_date');

            if ($openingDate && CarbonImmutable::parse($entryDate)->startOfDay()->lt(CarbonImmutable::parse($openingDate)->startOfDay())) {
                throw ValidationException::withMessages([
                    'entry_date' => 'Transaction date cannot be before this scrapper account opening date.',
                ]);
            }

            $existing = ScrapperLedgerEntry::query()
                ->where('scrapper_id', $scrapper->id)
                ->where('entry_type', $entryType)
                ->where('reference_type', $reference::class)
                ->where('reference_id', $reference->getKey())
                ->lockForUpdate()
                ->first();

            $newDate = CarbonImmutable::parse($entryDate);

            if (! $existing) {
                $latest = ScrapperLedgerEntry::query()
                    ->where('scrapper_id', $scrapper->id)
                    ->orderByDesc('entry_date')
                    ->orderByDesc('id')
                    ->first(['id', 'entry_date']);

                if (! $latest || ! $newDate->lt($latest->entry_date->toImmutable())) {
                    $newBalance = round((float) $scrapper->current_balance_cached + $credit - $debit, 2);

                    $entry = ScrapperLedgerEntry::create([
                        'scrapper_id' => $scrapper->id,
                        'entry_type' => $entryType,
                        'reference_type' => $reference::class,
                        'reference_id' => $reference->getKey(),
                        'debit' => $debit,
                        'credit' => $credit,
                        'balance_after' => $newBalance,
                        'entry_date' => $entryDate,
                        'user_id' => $userId,
                        'note' => $note,
                    ]);

                    $scrapper->forceFill(['current_balance_cached' => $newBalance])->saveQuietly();

                    return $entry->fresh();
                }
            }

            $oldDate = $existing?->entry_date;
            $entry = ScrapperLedgerEntry::updateOrCreate(
                [
                    'scrapper_id' => $scrapper->id,
                    'entry_type' => $entryType,
                    'reference_type' => $reference::class,
                    'reference_id' => $reference->getKey(),
                ],
                [
                    'debit' => $debit,
                    'credit' => $credit,
                    'entry_date' => $entryDate,
                    'user_id' => $userId,
                    'note' => $note,
                ]
            );

            $newBoundary = $newDate->startOfDay();
            $oldBoundary = $oldDate ? CarbonImmutable::parse($oldDate)->startOfDay() : null;
            $fromDate = $oldBoundary && $oldBoundary->lt($newBoundary) ? $oldBoundary : $newBoundary;

            $this->recalculateFromDate($scrapper, $fromDate);

            return $entry->fresh();
        });
    }

    public function recalculate(Scrapper $scrapper): void
    {
        $firstDate = ScrapperLedgerEntry::query()->where('scrapper_id', $scrapper->id)->min('entry_date');

        if (! $firstDate) {
            Scrapper::query()->withTrashed()->whereKey($scrapper->id)->update(['current_balance_cached' => 0]);

            return;
        }

        $this->recalculateFromDate($scrapper, CarbonImmutable::parse($firstDate)->startOfDay());
    }

    public function recalculateFromDate(Scrapper $scrapper, CarbonImmutable|string $fromDate): void
    {
        $boundary = $fromDate instanceof CarbonImmutable ? $fromDate->startOfDay() : CarbonImmutable::parse($fromDate)->startOfDay();

        $prior = ScrapperLedgerEntry::query()
            ->where('scrapper_id', $scrapper->id)
            ->where('entry_date', '<', $boundary)
            ->orderByDesc('entry_date')
            ->orderByDesc('id')
            ->first(['balance_after']);

        $balance = round((float) ($prior?->balance_after ?? 0), 2);

        ScrapperLedgerEntry::query()
            ->where('scrapper_id', $scrapper->id)
            ->where('entry_date', '>=', $boundary)
            ->orderBy('entry_date')
            ->orderBy('id')
            ->lazy(500)
            ->each(function (ScrapperLedgerEntry $entry) use (&$balance) {
                $balance = round($balance + (float) $entry->credit - (float) $entry->debit, 2);

                if (abs((float) $entry->balance_after - $balance) > 0.004) {
                    $entry->forceFill(['balance_after' => $balance])->saveQuietly();
                }
            });

        Scrapper::query()->withTrashed()->whereKey($scrapper->id)->update(['current_balance_cached' => $balance]);
    }
}
