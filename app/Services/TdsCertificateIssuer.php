<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Payment;
use App\Models\TdsCertificate;
use App\Support\FiscalYear;
use App\Support\Money;
use App\Support\Sequence;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Issues numbered TDS (tax deducted at source) certificates. */
class TdsCertificateIssuer
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * @param  array{payee_name: string, payee_pan: string, payee_address?: ?string, payment_type: string, payment_amount: string,
     *   rate: string, paid_on_bs: string, deposit_reference?: ?string, deposited_on_bs?: ?string, payment_id?: ?int}  $input
     */
    public function issue(Business $business, array $input, ?int $userId = null): TdsCertificate
    {
        $date = FiscalYear::fromBs($input['paid_on_bs']);
        if ($date === null || $date->isFuture()) {
            throw new InvalidArgumentException('Enter the payment date in Bikram Sambat as year-month-day, for example 2083-09-08. It cannot be in the future.');
        }
        if (filled($input['deposited_on_bs'] ?? null) && FiscalYear::fromBs($input['deposited_on_bs']) === null) {
            throw new InvalidArgumentException('Enter the deposit date in Bikram Sambat as year-month-day.');
        }
        if (! preg_match('/^\d{9}$/', $input['payee_pan'])) {
            throw new InvalidArgumentException('The payee’s PAN must be 9 digits.');
        }
        if (! array_key_exists($input['payment_type'], config('bijak.tds_payment_types'))) {
            throw new InvalidArgumentException('Choose the kind of payment.');
        }
        $amount = Money::toPaisa($input['payment_amount']);
        $rate = Money::toPaisa($input['rate']);
        if ($amount <= 0 || $rate <= 0 || $rate > 10000) {
            throw new InvalidArgumentException('Enter a payment amount above zero and a rate between 0 and 100.');
        }

        return DB::transaction(function () use ($business, $input, $userId, $date, $amount, $rate): TdsCertificate {
            $paymentId = filled($input['payment_id'] ?? null)
                ? Payment::query()->where('business_id', $business->id)->where('direction', Payment::MADE)->whereKey($input['payment_id'])->value('id')
                : null;
            $fiscalYear = FiscalYear::for($date);

            $certificate = TdsCertificate::create([
                'business_id' => $business->id,
                'fiscal_year' => $fiscalYear,
                'number' => Sequence::next($business->id, $fiscalYear, 'tds_certificate'),
                'payee_name' => $input['payee_name'],
                'payee_pan' => $input['payee_pan'],
                'payee_address' => $input['payee_address'] ?? null,
                'payment_type' => $input['payment_type'],
                'payment_amount' => Money::format($amount),
                'rate' => Money::format($rate),
                'tds_amount' => Money::format(Money::divRound($amount * $rate, 10000)),
                'paid_on' => $date->toDateString(),
                'paid_on_bs' => $input['paid_on_bs'],
                'deposit_reference' => $input['deposit_reference'] ?? null,
                'deposited_on_bs' => $input['deposited_on_bs'] ?? null ?: null,
                'payment_id' => $paymentId,
                'created_by' => $userId,
                'created_at' => now(),
            ]);
            $this->audit->record('tds.issued', $certificate, ['number' => $certificate->number, 'payee' => $certificate->payee_name, 'tds' => $certificate->tds_amount], $business->id, $userId);

            return $certificate;
        });
    }

    public function void(TdsCertificate $certificate, string $reason, ?int $userId = null): void
    {
        DB::transaction(function () use ($certificate, $reason, $userId): void {
            $certificate = TdsCertificate::query()->whereKey($certificate->id)->lockForUpdate()->firstOrFail();
            if ($certificate->voided_at !== null) {
                throw new InvalidArgumentException('This certificate is already voided.');
            }
            $certificate->forceFill(['voided_at' => now(), 'voided_by' => $userId, 'void_reason' => $reason])->save();
            $this->audit->record('tds.voided', $certificate, ['reason' => $reason], $certificate->business_id, $userId);
        });
    }
}
