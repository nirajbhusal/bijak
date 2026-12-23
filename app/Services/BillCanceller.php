<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Cancels a bill. The bill itself stays on record and keeps its number: it is marked as cancelled
 * with a reason, and a credit note for the whole bill reverses its sales and VAT.
 */
class BillCanceller
{
    public function __construct(private CreditNoteIssuer $creditNotes, private AuditLogger $audit) {}

    /** @return Document the credit note that reverses the bill */
    public function cancel(Document $bill, string $reason, ?int $userId = null): Document
    {
        return DB::transaction(function () use ($bill, $reason, $userId): Document {
            $bill = Document::query()->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            if ($bill->cancelled_at !== null) {
                throw new InvalidArgumentException('This bill is already cancelled.');
            }

            $quantities = [];
            foreach ($this->creditNotes->returnable($bill) as $state) {
                if ($state['returned'] > 0) {
                    throw new InvalidArgumentException('Items on this bill have already been returned, so it cannot be cancelled. Return the remaining items instead.');
                }
                $quantities[$state['line']->id] = $state['line']->quantity;
            }

            $note = $this->creditNotes->issue($bill, $quantities, 'Bill cancelled: '.$reason, $userId);

            $bill->forceFill(['cancelled_at' => now(), 'cancelled_by' => $userId, 'cancel_reason' => $reason])->save();
            $this->audit->record('bill.cancelled', $bill, ['reason' => $reason, 'credit_note' => $note->number], $bill->business_id, $userId);

            return $note;
        });
    }
}
