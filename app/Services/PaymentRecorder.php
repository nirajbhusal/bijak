<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Business;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Purchase;
use App\Support\FiscalYear;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Records money received from customers and money paid to suppliers, each with its own gapless receipt number. */
class PaymentRecorder
{
    public function __construct(private AuditLogger $audit, private Ledger $ledger) {}

    /**
     * @param  array{direction: string, amount: string, paid_on_bs: string, mode?: string, party_name?: ?string, party_pan?: ?string,
     *   document_id?: ?int, purchase_id?: ?int, reference?: ?string, note?: ?string}  $input
     */
    public function record(Business $business, array $input, ?int $userId = null): Payment
    {
        $direction = $input['direction'];
        $amount = Money::toPaisa($input['amount']);
        $date = FiscalYear::fromBs($input['paid_on_bs']);
        if ($amount <= 0) {
            throw new InvalidArgumentException('The amount must be more than zero.');
        }
        if ($date === null || $date->isFuture()) {
            throw new InvalidArgumentException('Enter the payment date in Bikram Sambat as year-month-day, for example 2083-09-08. It cannot be in the future.');
        }

        return DB::transaction(function () use ($business, $input, $userId, $direction, $amount, $date): Payment {
            $bill = null;
            $purchase = null;
            if ($direction === Payment::RECEIVED && ! empty($input['document_id'])) {
                $bill = Document::query()->where('business_id', $business->id)->where('type', DocumentType::Invoice)->lockForUpdate()->find($input['document_id']);
                if (! $bill) {
                    throw new InvalidArgumentException('That bill does not belong to this business.');
                }
                $owed = $this->ledger->billOutstanding($bill);
                if ($amount > $owed) {
                    throw new InvalidArgumentException('Only Rs '.Money::format($owed).' is still owed on bill #'.$bill->number.'.');
                }
            }
            if ($direction === Payment::MADE && ! empty($input['purchase_id'])) {
                $purchase = Purchase::query()->where('business_id', $business->id)->whereNull('voided_at')->lockForUpdate()->find($input['purchase_id']);
                if (! $purchase) {
                    throw new InvalidArgumentException('That purchase does not belong to this business or has been voided.');
                }
                $owed = $this->ledger->purchaseOutstanding($purchase);
                if ($amount > $owed) {
                    throw new InvalidArgumentException('Only Rs '.Money::format($owed).' is still owed on that purchase.');
                }
            }
            $party = $bill?->buyer_name ?: $purchase?->supplier_name ?: ($input['party_name'] ?? null) ?: ($bill ? 'Cash customer' : null);
            if (blank($party)) {
                throw new InvalidArgumentException($direction === Payment::RECEIVED ? 'Enter who the money was received from.' : 'Enter who the money was paid to.');
            }

            $fiscalYear = FiscalYear::for($date);
            $key = ['business_id' => $business->id, 'fiscal_year' => $fiscalYear, 'type' => 'payment_'.$direction];
            DB::table('document_sequences')->insertOrIgnore($key);
            $sequence = DB::table('document_sequences')->where($key)->lockForUpdate()->first();
            DB::table('document_sequences')->where('id', $sequence->id)->update(['last_number' => $sequence->last_number + 1]);

            $payment = Payment::create([
                'business_id' => $business->id,
                'direction' => $direction,
                'fiscal_year' => $fiscalYear,
                'number' => $sequence->last_number + 1,
                'party_name' => $party,
                'party_pan' => $bill?->buyer_pan ?: $purchase?->supplier_pan ?: ($input['party_pan'] ?? null ?: null),
                'document_id' => $bill?->id,
                'purchase_id' => $purchase?->id,
                'amount' => Money::format($amount),
                'mode' => $input['mode'] ?? 'cash',
                'reference' => $input['reference'] ?? null,
                'paid_on' => $date->toDateString(),
                'paid_on_bs' => $input['paid_on_bs'],
                'note' => $input['note'] ?? null,
                'created_by' => $userId,
                'created_at' => now(),
            ]);
            $this->audit->record("payment.{$direction}", $payment, ['number' => $payment->number, 'party' => $party, 'amount' => $payment->amount], $business->id, $userId);

            return $payment;
        });
    }

    public function void(Payment $payment, string $reason, ?int $userId = null): void
    {
        DB::transaction(function () use ($payment, $reason, $userId): void {
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->voided_at !== null) {
                throw new InvalidArgumentException('This payment is already voided.');
            }
            $payment->forceFill(['voided_at' => now(), 'voided_by' => $userId, 'void_reason' => $reason])->save();
            $this->audit->record('payment.voided', $payment, ['reason' => $reason], $payment->business_id, $userId);
        });
    }
}
