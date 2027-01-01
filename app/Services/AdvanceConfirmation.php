<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

final class AdvanceConfirmation
{
    /** Check the amount shown to the operator against the locked party balance. */
    public static function check(array $data, float $balance): void
    {
        $advance = max(0.0, round($data['amount']) - max(0, round($balance)));
        if ((float) ($data['confirmed_advance'] ?? 0) === $advance) {
            return;
        }

        throw ValidationException::withMessages([
            'confirmed_advance' => $advance > 0
                ? 'Confirm the advance of Rs. '.number_format($advance).' before saving this payment.'
                : 'The account balance has changed. Review the payment and save again.',
        ]);
    }
}
