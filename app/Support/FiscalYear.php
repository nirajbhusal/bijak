<?php

namespace App\Support;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use DateTimeInterface;
use Illuminate\Support\Carbon;
use Throwable;

/** Nepali fiscal year runs 1 Shrawan (month 4) to end of Ashadh (month 3). */
final class FiscalYear
{
    /** AD date -> BS date as YYYY-MM-DD */
    public static function toBs(DateTimeInterface $date): string
    {
        return LaravelNepaliDate::from($date->format('Y-m-d'))->toNepaliDate();
    }

    /** BS date as YYYY-MM-DD -> AD date, or null when it is not a real BS date. */
    public static function fromBs(string $date): ?Carbon
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        try {
            $converted = Carbon::parse(LaravelNepaliDate::from($date)->toEnglishDate());

            // A day that does not exist in that BS month would not survive the round trip.
            return self::toBs($converted) === $date ? $converted : null;
        } catch (Throwable) {
            return null;
        }
    }

    /** AD date -> fiscal year in the IRD format, e.g. "2083.084" */
    public static function for(DateTimeInterface $date): string
    {
        [$year, $month] = array_map('intval', explode('-', self::toBs($date)));
        $start = $month >= 4 ? $year : $year - 1;

        return sprintf('%d.%03d', $start, ($start + 1) % 1000);
    }
}
