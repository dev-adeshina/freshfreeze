<?php

namespace App\Domains\Catalog\Support;

use Illuminate\Validation\ValidationException;

/**
 * Decimal-safe quantity normalization for catalogue sale-unit rules.
 * Quantities use at most two decimal places and never pass through floats.
 */
class DecimalQuantity
{
    public static function normalize(mixed $value, string $field = 'quantity'): string
    {
        $raw = is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';

        if (preg_match('/^\d+(\.\d{1,2})?$/', $raw) !== 1 || bccomp($raw, '0.00', 2) <= 0) {
            throw ValidationException::withMessages([
                $field => 'The :attribute must be a positive number with at most two decimal places.',
            ]);
        }

        return bcadd($raw, '0.00', 2);
    }
}
