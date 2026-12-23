<?php

namespace App\Support;

use InvalidArgumentException;

/** Base58 as Solana and Bitcoin write keys and signatures. */
class Base58
{
    private const ALPHABET = '123456789ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz';

    public static function encode(string $bytes): string
    {
        return self::convert(array_values(unpack('C*', $bytes) ?: []), 256, 58, fn (int $digit): string => self::ALPHABET[$digit], "\0", '1', $bytes);
    }

    public static function decode(string $text): string
    {
        $digits = [];
        foreach (str_split($text) as $char) {
            $value = strpos(self::ALPHABET, $char);
            if ($text === '' || $value === false) {
                throw new InvalidArgumentException('Not a base58 value.');
            }
            $digits[] = $value;
        }

        return self::convert($digits, 58, 256, chr(...), '1', "\0", $text);
    }

    /**
     * @param  list<int>  $digits  most significant first
     * @param  callable(int): string  $symbol
     */
    private static function convert(array $digits, int $from, int $to, callable $symbol, string $zeroIn, string $zeroOut, string $source): string
    {
        $out = '';
        while ($digits !== []) {
            $remainder = 0;
            $quotient = [];
            foreach ($digits as $digit) {
                $value = $remainder * $from + $digit;
                $q = intdiv($value, $to);
                $remainder = $value % $to;
                if ($quotient !== [] || $q !== 0) {
                    $quotient[] = $q;
                }
            }
            $out = $symbol($remainder).$out;
            $digits = $quotient;
        }
        $leading = strspn($source, $zeroIn);

        return str_repeat($zeroOut, $leading).ltrim($out, $zeroOut);
    }
}
