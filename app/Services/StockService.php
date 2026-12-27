<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function recordOpeningStock(
        Product $product,
        int $quantity,
        string $movementDate,
        ?string $note = null,
        ?int $userId = null,
    ): StockMovement {
        return DB::transaction(function () use ($product, $quantity, $movementDate, $note, $userId) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            if (StockMovement::where('product_id', $product->id)->exists()) {
                throw ValidationException::withMessages([
                    'product_id' => 'Opening stock can only be entered before any stock movement exists for this battery.',
                ]);
            }

            if ($product->current_stock !== 0) {
                throw ValidationException::withMessages([
                    'product_id' => 'This battery already has stock. Use a stock adjustment instead.',
                ]);
            }

            $product->forceFill(['current_stock' => $quantity])->saveQuietly();

            return StockMovement::create([
                'product_id' => $product->id,
                'movement_type' => 'opening_stock',
                'quantity_in' => $quantity,
                'quantity_out' => 0,
                'balance_after' => $quantity,
                'unit_cost' => $product->purchase_price,
                'movement_date' => $movementDate,
                'user_id' => $userId,
                'note' => $note ?: 'Opening stock',
            ]);
        });
    }

    public function adjust(
        Product $product,
        string $direction,
        int $quantity,
        string $movementDate,
        ?string $note = null,
        ?int $userId = null,
    ): StockMovement {
        return $this->move(
            $product,
            $direction,
            $quantity,
            $direction === 'in' ? 'manual_adjustment_in' : 'manual_adjustment_out',
            $movementDate,
            null,
            (float) $product->purchase_price,
            $note,
            $userId,
        );
    }

    public function move(
        Product $product,
        string $direction,
        int $quantity,
        string $movementType,
        string $movementDate,
        ?Model $reference = null,
        ?float $unitCost = null,
        ?string $note = null,
        ?int $userId = null,
    ): StockMovement {
        if (! in_array($direction, ['in', 'out'], true)) {
            throw new \InvalidArgumentException('Stock direction must be in or out.');
        }

        if ($quantity <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Stock quantity must be greater than zero.']);
        }

        return DB::transaction(function () use ($product, $direction, $quantity, $movementType, $movementDate, $reference, $unitCost, $note, $userId) {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $current = (int) $product->current_stock;
            $effectiveMoment = CarbonImmutable::parse($movementDate);

            // Opening stock, when present, is necessarily the first movement because
            // recordOpeningStock() refuses to run after any movement exists. Read the
            // first indexed row instead of filtering by movement_type, which could
            // otherwise scan a product's full history when no opening row exists.
            $firstMovement = StockMovement::query()
                ->where('product_id', $product->id)
                ->orderBy('movement_date')
                ->orderBy('id')
                ->first(['id', 'movement_type', 'movement_date']);

            if (
                $firstMovement?->movement_type === 'opening_stock'
                && $effectiveMoment->lt($firstMovement->movement_date->toImmutable())
            ) {
                throw ValidationException::withMessages([
                    'movement_date' => 'Stock transaction date cannot be before the recorded opening stock date for this battery.',
                ]);
            }

            if ($direction === 'out' && $quantity > $current) {
                throw ValidationException::withMessages([
                    'quantity' => "Cannot remove {$quantity} units of {$product->model}. Current stock is {$current}.",
                ]);
            }

            $latest = StockMovement::query()
                ->where('product_id', $product->id)
                ->orderByDesc('movement_date')
                ->orderByDesc('id')
                ->first(['id', 'movement_date']);

            $delta = $direction === 'in' ? $quantity : -$quantity;
            $isChronologicalAppend = ! $latest || ! $effectiveMoment->lt($latest->movement_date->toImmutable());
            $newCurrent = $current + $delta;

            // Normal day-to-day stock posting is intentionally constant-time:
            // current_stock is the cached authoritative live position, so an append
            // only needs one insert and one product-row update. Historical/base
            // reconstruction is reserved for genuinely backdated movements.
            $baseBalance = $isChronologicalAppend
                ? 0
                : $this->legacyBaseBalance($product->id, $current);

            if ($newCurrent < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "This stock transaction would make {$product->model} stock negative.",
                ]);
            }

            $movement = StockMovement::create([
                'product_id' => $product->id,
                'movement_type' => $movementType,
                'reference_type' => $reference ? $reference::class : null,
                'reference_id' => $reference?->getKey(),
                'quantity_in' => $direction === 'in' ? $quantity : 0,
                'quantity_out' => $direction === 'out' ? $quantity : 0,
                'balance_after' => $isChronologicalAppend ? $newCurrent : 0,
                'unit_cost' => $unitCost ?? (float) $product->purchase_price,
                'movement_date' => $movementDate,
                'user_id' => $userId,
                'note' => $note,
            ]);

            if ($isChronologicalAppend) {
                $product->forceFill(['current_stock' => $newCurrent])->saveQuietly();
            } else {
                // A backdated movement can change historical balances. Rebuild only
                // the affected suffix rather than the product's lifetime history.
                $this->recalculateFromDateLocked($product, $baseBalance, $effectiveMoment->startOfDay());
            }

            return $movement->fresh();
        });
    }

    /**
     * Recalculate chronological balance_after values for one product. When a
     * boundary is supplied (for example after changing an invoice/purchase date),
     * only movements from that date forward are rewritten.
     */
    public function recalculateBalances(Product|int $product, CarbonImmutable|string|null $fromDate = null): void
    {
        DB::transaction(function () use ($product, $fromDate) {
            $productId = $product instanceof Product ? $product->id : $product;
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($productId);

            // Redating can reorder the first movement while its old running balance is still stored.
            $netMovement = StockMovement::query()->where('product_id', $productId)
                ->selectRaw('COALESCE(SUM(quantity_in), 0) - COALESCE(SUM(quantity_out), 0) AS net_quantity')
                ->value('net_quantity');
            $baseBalance = (int) $lockedProduct->current_stock - (int) $netMovement;

            if ($fromDate === null) {
                $firstDate = StockMovement::query()
                    ->where('product_id', $lockedProduct->id)
                    ->min('movement_date');

                if (! $firstDate) {
                    return;
                }

                $fromDate = CarbonImmutable::parse($firstDate)->startOfDay();
            }

            $boundary = $fromDate instanceof CarbonImmutable
                ? $fromDate->startOfDay()
                : CarbonImmutable::parse($fromDate)->startOfDay();

            $this->recalculateFromDateLocked($lockedProduct, $baseBalance, $boundary);
        });
    }

    /**
     * Recover any stock that predates the movement ledger in O(1). The earliest
     * movement's running balance already includes that legacy base, so there is
     * no need to SUM the product's lifetime movement history.
     */
    private function legacyBaseBalance(int $productId, int $fallbackCurrentStock = 0): int
    {
        $first = StockMovement::query()
            ->where('product_id', $productId)
            ->orderBy('movement_date')
            ->orderBy('id')
            ->first(['quantity_in', 'quantity_out', 'balance_after']);

        if (! $first) {
            return $fallbackCurrentStock;
        }

        return (int) $first->balance_after
            - (int) $first->quantity_in
            + (int) $first->quantity_out;
    }

    private function recalculateFromDateLocked(Product $product, int $baseBalance, CarbonImmutable $boundary): void
    {
        $openingDate = StockMovement::query()
            ->where('product_id', $product->id)
            ->where('movement_type', 'opening_stock')
            ->min('movement_date');

        if ($openingDate) {
            $opening = CarbonImmutable::parse($openingDate);
            $invalidBeforeOpening = StockMovement::query()
                ->where('product_id', $product->id)
                ->where('movement_type', '!=', 'opening_stock')
                ->where('movement_date', '<', $opening)
                ->exists();

            if ($invalidBeforeOpening) {
                throw ValidationException::withMessages([
                    'movement_date' => 'A stock transaction cannot be dated before the recorded opening stock date for this battery.',
                ]);
            }
        }

        $prior = StockMovement::query()
            ->where('product_id', $product->id)
            ->where('movement_date', '<', $boundary)
            ->orderByDesc('movement_date')
            ->orderByDesc('id')
            ->first(['balance_after']);

        // balance_after is maintained on every movement, so the row immediately
        // before the affected suffix is the historical starting balance. This
        // replaces lifetime SUM queries with an indexed single-row lookup.
        $balance = $prior ? (int) $prior->balance_after : $baseBalance;

        if ($balance < 0) {
            throw ValidationException::withMessages([
                'movement_date' => "Historical stock for {$product->model} is already negative before {$boundary->format('d M Y')}.",
            ]);
        }

        StockMovement::query()
            ->where('product_id', $product->id)
            ->where('movement_date', '>=', $boundary)
            ->orderBy('movement_date')
            ->orderBy('id')
            ->lazy(500)
            ->each(function (StockMovement $movement) use (&$balance, $product) {
                $balance += (int) $movement->quantity_in - (int) $movement->quantity_out;

                if ($balance < 0) {
                    throw ValidationException::withMessages([
                        'movement_date' => "This stock transaction would make {$product->model} stock negative on {$movement->movement_date?->format('d M Y')}. Check the transaction date or available stock.",
                    ]);
                }

                if ((int) $movement->balance_after !== $balance) {
                    $movement->forceFill(['balance_after' => $balance])->saveQuietly();
                }
            });

        $product->forceFill(['current_stock' => $balance])->saveQuietly();
    }
}
