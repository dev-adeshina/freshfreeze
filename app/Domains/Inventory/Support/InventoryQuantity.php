<?php

namespace App\Domains\Inventory\Support;

use Illuminate\Validation\ValidationException;

class InventoryQuantity
{
    /**
     * Normalize a quantity to a fixed 2-decimal string.
     */
    public static function normalize(mixed $value, string $field = 'quantity', bool $allowZero = false): string
    {
        $raw = is_string($value) || is_int($value) || is_float($value) ? trim((string) $value) : '';

        if (preg_match('/^\d+(\.\d{1,2})?$/', $raw) !== 1) {
            throw ValidationException::withMessages([
                $field => 'The :attribute must be a number with at most two decimal places.',
            ]);
        }

        $normalized = bcadd($raw, '0', 2);
        $min = $allowZero ? '0.00' : '0.01';

        if (bccomp($normalized, $min, 2) < 0) {
            throw ValidationException::withMessages([
                $field => $allowZero
                    ? 'The :attribute must be zero or greater.'
                    : 'The :attribute must be greater than zero.',
            ]);
        }

        return $normalized;
    }

    public static function isZero(string $quantity): bool
    {
        return bccomp($quantity, '0.00', 2) === 0;
    }
}
