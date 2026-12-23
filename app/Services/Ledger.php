<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Purchase;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

/** Works out what is still owed on a bill or a purchase, in paisa. */
class Ledger
{
    /** Bill total, plus its debit notes, less its credit notes. */
    public function billValue(Document $bill): int
    {
        $notes = Document::query()->where('reference_document_id', $bill->id)->get(['type', 'total_amount']);
        $sum = fn (DocumentType $type): int => $notes->where('type', $type)->sum(fn (Document $note): int => Money::toPaisa($note->total_amount));

        return Money::toPaisa($bill->total_amount) + $sum(DocumentType::DebitNote) - $sum(DocumentType::CreditNote);
    }

    public function billPaid(Document $bill): int
    {
        return $this->paid(Payment::query()->where('document_id', $bill->id));
    }

    public function billOutstanding(Document $bill): int
    {
        return max(0, $this->billValue($bill) - $this->billPaid($bill));
    }

    public function purchaseOutstanding(Purchase $purchase): int
    {
        return max(0, Money::toPaisa($purchase->total_amount) - $this->paid(Payment::query()->where('purchase_id', $purchase->id)));
    }

    /** @param  Builder<Payment>  $payments */
    private function paid($payments): int
    {
        return $payments->whereNull('voided_at')->get(['amount'])->sum(fn (Payment $payment): int => Money::toPaisa($payment->amount));
    }
}
