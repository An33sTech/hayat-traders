<?php

namespace App\Support;

use InvalidArgumentException;

final class BatterySpecification
{
    public const MIN = '0.001';

    public const MAX = '99999.999';

    public static function rules(): array
    {
        return ['nullable', 'numeric', 'regex:/\A(?:[0-9]{1,5}(?:\.[0-9]{1,3})?|\.[0-9]{1,3})\z/', 'min:'.self::MIN, 'max:'.self::MAX];
    }

    /** Only unit-free numbers may be written to the decimal columns. */
    public static function normalizeNumeric(mixed $value): ?string
    {
        return self::normalize($value, '');
    }

    /** Normalize a numeric value or a unit-qualified search term. */
    public static function normalize(mixed $value, string $unit): ?string
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return null;
        }

        if (! is_string($value) && ! is_int($value) && ! is_float($value)) {
            throw new InvalidArgumentException('Invalid battery specification.');
        }

        $value = trim((string) $value);
        $suffix = $unit === '' ? '' : '(?:\s*'.preg_quote($unit, '/').')?';
        if (! preg_match('/\A([0-9]{1,5}(?:\.[0-9]{1,3})?|\.[0-9]{1,3})'.$suffix.'\z/i', $value, $matches)) {
            throw new InvalidArgumentException('Invalid battery specification: '.$value);
        }

        $number = $matches[1];
        if ((float) $number < (float) self::MIN || (float) $number > (float) self::MAX) {
            throw new InvalidArgumentException('Battery specification is outside the allowed range.');
        }

        [$whole, $fraction] = array_pad(explode('.', $number, 2), 2, '');
        $whole = ltrim($whole, '0') ?: '0';
        $fraction = rtrim($fraction, '0');

        return $whole.($fraction === '' ? '' : '.'.$fraction);
    }

    /** Render numeric specifications with their unit, without trailing zeroes. */
    public static function display(mixed $value, string $unit): ?string
    {
        try {
            $number = self::normalize($value, $unit);
        } catch (InvalidArgumentException) {
            return is_scalar($value) ? (string) $value : null;
        }

        return $number === null ? null : $number.($unit === 'AH' ? ' AH' : 'V');
    }

    /** For numeric edit controls; callers must flag any nonblank invalid legacy value. */
    public static function input(mixed $value, string $unit): ?string
    {
        try {
            return self::normalize($value, $unit);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public static function needsCorrection(mixed $value, string $unit): bool
    {
        return $value !== null && $value !== '' && self::input($value, $unit) === null;
    }
}
