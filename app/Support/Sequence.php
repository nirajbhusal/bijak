<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Hands out the next gapless number for a kind of record in a fiscal year. Call inside a transaction. */
final class Sequence
{
    public static function next(int $businessId, string $fiscalYear, string $type): int
    {
        $key = ['business_id' => $businessId, 'fiscal_year' => $fiscalYear, 'type' => $type];
        DB::table('document_sequences')->insertOrIgnore($key);
        $sequence = DB::table('document_sequences')->where($key)->lockForUpdate()->first();
        DB::table('document_sequences')->where('id', $sequence->id)->update(['last_number' => $sequence->last_number + 1]);

        return $sequence->last_number + 1;
    }
}
