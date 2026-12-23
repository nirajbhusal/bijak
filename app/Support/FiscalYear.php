<?php

namespace App\Support;

use Anuzpandey\LaravelNepaliDate\LaravelNepaliDate;
use DateTimeInterface;

/** Nepali fiscal year runs 1 Shrawan (month 4) to end of Ashadh (month 3). */
final class FiscalYear
{
    /** AD date -> BS date as YYYY-MM-DD */
    public static function toBs(DateTimeInterface $date): string
    {
        return LaravelNepaliDate::from($date->format('Y-m-d'))->toNepaliDate();
    }

    /** AD date -> fiscal year in the IRD format, e.g. "2083.084" */
    public static function for(DateTimeInterface $date): string
    {
        [$year, $month] = array_map('intval', explode('-', self::toBs($date)));
        $start = $month >= 4 ? $year : $year - 1;

        return sprintf('%d.%03d', $start, ($start + 1) % 1000);
    }
}
