<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Challan;
use App\Support\FiscalYear;
use App\Support\Money;
use App\Support\Sequence;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Issues numbered delivery challans for goods sent out. */
class ChallanIssuer
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{party_name: string, party_pan?: ?string, destination: string, vehicle_number?: ?string, carrier?: ?string,
     *   dispatched_on_bs: string, note?: ?string, lines: list<array{description: string, quantity: string, unit?: ?string}>}  $input
     */
    public function issue(Business $business, array $input, ?int $userId = null): Challan
    {
        $date = FiscalYear::fromBs($input['dispatched_on_bs']);
        if ($date === null || $date->isFuture()) {
            throw new InvalidArgumentException('Enter the dispatch date in Bikram Sambat as year-month-day, for example 2083-09-08. It cannot be in the future.');
        }
        $lines = $input['lines'] ?? [];
        if ($lines === []) {
            throw new InvalidArgumentException('List at least one item with a quantity.');
        }
        foreach ($lines as $line) {
            if (Money::scale($line['quantity'], 3) <= 0) {
                throw new InvalidArgumentException('Every quantity must be more than zero.');
            }
        }

        return DB::transaction(function () use ($business, $input, $userId, $date, $lines): Challan {
            $fiscalYear = FiscalYear::for($date);
            $challan = Challan::create([
                'business_id' => $business->id,
                'fiscal_year' => $fiscalYear,
                'number' => Sequence::next($business->id, $fiscalYear, 'challan'),
                'party_name' => $input['party_name'],
                'party_pan' => $input['party_pan'] ?? null ?: null,
                'destination' => $input['destination'],
                'vehicle_number' => $input['vehicle_number'] ?? null,
                'carrier' => $input['carrier'] ?? null,
                'dispatched_on' => $date->toDateString(),
                'dispatched_on_bs' => $input['dispatched_on_bs'],
                'note' => $input['note'] ?? null,
                'created_by' => $userId,
                'created_at' => now(),
            ]);
            foreach ($lines as $position => $line) {
                $challan->lines()->create(['position' => $position + 1, 'description' => $line['description'], 'quantity' => $line['quantity'], 'unit' => $line['unit'] ?? null]);
            }
            $this->audit->record('challan.issued', $challan, ['number' => $challan->number, 'party' => $challan->party_name, 'items' => count($lines)], $business->id, $userId);

            return $challan;
        });
    }

    public function void(Challan $challan, string $reason, ?int $userId = null): void
    {
        DB::transaction(function () use ($challan, $reason, $userId): void {
            $challan = Challan::query()->whereKey($challan->id)->lockForUpdate()->firstOrFail();
            if ($challan->voided_at !== null) {
                throw new InvalidArgumentException('This challan is already voided.');
            }
            $challan->forceFill(['voided_at' => now(), 'voided_by' => $userId, 'void_reason' => $reason])->save();
            $this->audit->record('challan.voided', $challan, ['reason' => $reason], $challan->business_id, $userId);
        });
    }
}
