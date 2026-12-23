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

    /**
     * Spell an amount in paisa the way a Nepali bill writes it, e.g. "Six thousand fifty-six rupees and eighty paisa only".
     */
    public static function inWords(int $paisa): string
    {
        $rupees = intdiv(abs($paisa), 100);
        $rest = abs($paisa) % 100;
        $words = self::numberInWords($rupees).' '.($rupees === 1 ? 'rupee' : 'rupees');
        if ($rest > 0) {
            $words .= ' and '.self::numberInWords($rest).' paisa';
        }

        return ucfirst($words).' only';
    }

    private static function numberInWords(int $number): string
    {
        $small = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve',
            'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        $tens = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];

        if ($number < 20) {
            return $small[$number];
        }
        if ($number < 100) {
            return $tens[intdiv($number, 10)].($number % 10 ? '-'.$small[$number % 10] : '');
        }
        foreach ([10000000 => 'crore', 100000 => 'lakh', 1000 => 'thousand', 100 => 'hundred'] as $size => $name) {
            if ($number >= $size) {
                $remainder = $number % $size;

                return self::numberInWords(intdiv($number, $size)).' '.$name.($remainder ? ' '.self::numberInWords($remainder) : '');
            }
        }

        return '';
    }
}
