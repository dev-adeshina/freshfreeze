<?php

namespace App\Domains\Pricing\Support;

use Illuminate\Validation\ValidationException;

/**
 * Fixed-precision money handling in NGN kobo (integer minor units).
 * Never converts money through floating point.
 */
class KoboMoney
{
    public const string CURRENCY = 'NGN';

    public const int MAX_KOBO = 1_000_000_000;

    /**
     * Parse an administrator-entered naira amount (at most 2 decimals) into kobo.
     */
    public static function parseNairaInput(mixed $value, string $field = 'price'): int
    {
        $raw = is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';

        if (preg_match('/^\d+(\.\d{1,2})?$/', $raw) !== 1 || bccomp($raw, '0.00', 2) <= 0) {
            throw ValidationException::withMessages([
                $field => 'The :attribute must be a positive naira amount with at most two decimal places.',
            ]);
        }

        $kobo = (int) bcmul($raw, '100', 0);

        return self::assertValidKobo($kobo, $field);
    }

    public static function assertValidKobo(int $kobo, string $field = 'price'): int
    {
        if ($kobo <= 0 || $kobo > self::MAX_KOBO) {
            throw ValidationException::withMessages([
                $field => 'The :attribute must be a positive amount within the allowed price range.',
            ]);
        }

        return $kobo;
    }

    public static function format(int $kobo): string
    {
        return sprintf('₦%s.%02d', number_format(intdiv($kobo, 100)), $kobo % 100);
    }
}
