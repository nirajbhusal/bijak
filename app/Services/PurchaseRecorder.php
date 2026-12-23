<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Purchase;
use App\Support\FiscalYear;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Enters supplier bills into the purchase book. */
class PurchaseRecorder
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{supplier_name: string, supplier_pan?: ?string, bill_number: string, bill_date_bs: string,
     *   taxable_amount?: ?string, exempt_amount?: ?string, vat_amount?: ?string, note?: ?string}  $input
     */
    public function record(Business $business, array $input, ?int $userId = null): Purchase
    {
        $date = FiscalYear::fromBs($input['bill_date_bs']);
        if ($date === null || $date->isFuture()) {
            throw new InvalidArgumentException('Enter the bill date in Bikram Sambat as year-month-day, for example 2083-09-08. It cannot be in the future.');
        }
        $taxable = Money::toPaisa($input['taxable_amount'] ?? '0' ?: '0');
        $exempt = Money::toPaisa($input['exempt_amount'] ?? '0' ?: '0');
        $vat = Money::toPaisa($input['vat_amount'] ?? '0' ?: '0');
        if ($taxable + $exempt <= 0) {
            throw new InvalidArgumentException('Enter the taxable amount, the non-taxable amount, or both.');
        }
        // The supplier's own rounding may differ by a rupee, but VAT can never exceed 13% of the taxable amount by more than that.
        if ($vat > Money::divRound($taxable * DocumentIssuer::VAT_PERCENT, 100) + 100) {
            throw new InvalidArgumentException('VAT is more than 13% of the taxable amount. Check the figures against the supplier\'s bill.');
        }
        $fiscalYear = FiscalYear::for($date);
        $pan = $input['supplier_pan'] ?? null ?: null;

        return DB::transaction(function () use ($business, $input, $userId, $date, $taxable, $exempt, $vat, $fiscalYear, $pan): Purchase {
            DB::select('SELECT pg_advisory_xact_lock(?)', [crc32('bijak_purchase_'.$business->id)]);
            $duplicate = $pan !== null && Purchase::query()->where([
                'business_id' => $business->id, 'supplier_pan' => $pan, 'bill_number' => $input['bill_number'], 'fiscal_year' => $fiscalYear,
            ])->whereNull('voided_at')->exists();
            if ($duplicate) {
                throw new InvalidArgumentException("Bill {$input['bill_number']} from this supplier is already entered for {$fiscalYear}.");
            }

            $purchase = Purchase::create([
                'business_id' => $business->id,
                'fiscal_year' => $fiscalYear,
                'supplier_name' => $input['supplier_name'],
                'supplier_pan' => $pan,
                'bill_number' => $input['bill_number'],
                'bill_date' => $date->toDateString(),
                'bill_date_bs' => $input['bill_date_bs'],
                'taxable_amount' => Money::format($taxable),
                'exempt_amount' => Money::format($exempt),
                'vat_amount' => Money::format($vat),
                'total_amount' => Money::format($taxable + $exempt + $vat),
                'note' => $input['note'] ?? null,
                'entered_by' => $userId,
                'created_at' => now(),
            ]);
            $this->audit->record('purchase.entered', $purchase, ['supplier' => $purchase->supplier_name, 'bill' => $purchase->bill_number, 'total' => $purchase->total_amount], $business->id, $userId);

            return $purchase;
        });
    }

    public function void(Purchase $purchase, string $reason, ?int $userId = null): void
    {
        DB::transaction(function () use ($purchase, $reason, $userId): void {
            $purchase = Purchase::query()->whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            if ($purchase->voided_at !== null) {
                throw new InvalidArgumentException('This purchase is already voided.');
            }
            if ($purchase->payments()->whereNull('voided_at')->exists()) {
                throw new InvalidArgumentException('Payments have been recorded against this purchase. Void those payments first.');
            }
            $purchase->forceFill(['voided_at' => now(), 'voided_by' => $userId, 'void_reason' => $reason])->save();
            $this->audit->record('purchase.voided', $purchase, ['reason' => $reason], $purchase->business_id, $userId);
        });
    }
}
