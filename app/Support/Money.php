<?php

namespace App\Support;

use InvalidArgumentException;

/** Exact money arithmetic in integer paisa. Floats never touch tax amounts. */
final class Money
{
    /** "1234.5" -> 123450 */
    public static function toPaisa(string|int $amount): int
    {
        return self::scale((string) $amount, 2);
    }

    /** Parse a non-negative decimal string into an integer scaled by 10^$places. */
    public static function scale(string $value, int $places): int
    {
        if (! preg_match('/^\d+(\.\d{1,'.$places.'})?$/', $value)) {
            throw new InvalidArgumentException("Invalid amount '{$value}' (max {$places} decimal places, no negatives).");
        }
        [$int, $frac] = array_pad(explode('.', $value), 2, '');

        return (int) ($int.str_pad($frac, $places, '0'));
    }

    /** 123450 -> "1234.50" */
    public static function format(int $paisa): string
    {
        $sign = $paisa < 0 ? '-' : '';
        $paisa = abs($paisa);

        return sprintf('%s%d.%02d', $sign, intdiv($paisa, 100), $paisa % 100);
    }

    /** Integer division rounding half up (non-negative operands). */
    public static function divRound(int $numerator, int $denominator): int
    {
        return intdiv(2 * $numerator + $denominator, 2 * $denominator);
    }

    /** Thousandths back to a quantity string: 1250 -> "1.250" */
    public static function formatQuantity(int $thousandths): string
    {
        return sprintf('%d.%03d', intdiv($thousandths, 1000), $thousandths % 1000);
    }
}
