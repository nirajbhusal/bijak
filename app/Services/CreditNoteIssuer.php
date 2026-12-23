<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\TaxCategory;
use App\Models\Document;
use App\Models\DocumentLine;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Issues a credit note for goods returned against an invoice. Returns are tied to the
 * original lines, so quantity, amount and VAT credited can never exceed what was billed.
 */
class CreditNoteIssuer
{
    public function __construct(private DocumentIssuer $issuer) {}

    /**
     * What can still be returned on each line of an invoice.
     *
     * @return list<array{line: DocumentLine, sold: int, returned: int, remaining: int, credited: int}>
     *                                                                                                  Quantities are in thousandths, credited amount in paisa.
     */
    public function returnable(Document $bill): array
    {
        $previous = DocumentLine::query()
            ->whereIn('reference_line_id', $bill->lines()->select('id'))
            ->get(['reference_line_id', 'quantity', 'amount'])
            ->groupBy('reference_line_id');

        return $bill->lines()->orderBy('id')->get()->map(function (DocumentLine $line) use ($previous): array {
            $returns = $previous->get($line->id, collect());
            $sold = Money::scale($line->quantity, 3);
            $returned = $returns->sum(fn (DocumentLine $return): int => Money::scale($return->quantity, 3));

            return [
                'line' => $line,
                'sold' => $sold,
                'returned' => $returned,
                'remaining' => $sold - $returned,
                'credited' => $returns->sum(fn (DocumentLine $return): int => Money::toPaisa($return->amount)),
            ];
        })->all();
    }

    /**
     * @param  array<int|string, string|null>  $quantities  quantity to return, keyed by invoice line id
     */
    public function issue(Document $bill, array $quantities, string $reason, ?int $userId = null): Document
    {
        if ($bill->type !== DocumentType::Invoice) {
            throw new InvalidArgumentException('A credit note can only be issued against a bill.');
        }

        return DB::transaction(function () use ($bill, $quantities, $reason, $userId): Document {
            // Two people returning the same bill at once must not both take the last items.
            Document::query()->whereKey($bill->id)->lockForUpdate()->first();

            $lines = [];
            $returnsEverything = true;
            foreach ($this->returnable($bill) as $state) {
                $line = $state['line'];
                $quantity = Money::scale((string) ($quantities[$line->id] ?? '0') ?: '0', 3);
                if ($quantity > $state['remaining']) {
                    throw new InvalidArgumentException(
                        'Only '.rtrim(rtrim(Money::formatQuantity($state['remaining']), '0'), '.')." of '{$line->description}' can still be returned."
                    );
                }
                $returnsEverything = $returnsEverything && $quantity === $state['remaining'];
                if ($quantity === 0) {
                    continue;
                }

                $billed = Money::toPaisa($line->amount);
                $uncredited = $billed - $state['credited'];
                $gross = Money::divRound($quantity * Money::toPaisa($line->rate), 1000);
                $credit = $quantity === $state['remaining']
                    ? $uncredited
                    : min(Money::divRound($billed * $quantity, $state['sold']), $uncredited);
                $credit = min($credit, $gross);

                $lines[] = [
                    'reference_line_id' => $line->id,
                    'item_id' => $line->item_id,
                    'description' => $line->description,
                    'unit' => $line->unit,
                    'quantity' => Money::formatQuantity($quantity),
                    'rate' => $line->rate,
                    'discount' => Money::format($gross - $credit),
                    'tax_category' => TaxCategory::from($line->tax_category),
                ];
            }
            if ($lines === []) {
                throw new InvalidArgumentException('Enter the quantity being returned for at least one item.');
            }

            $vatRemaining = Money::toPaisa($bill->vat_amount)
                - $bill->creditNotes()->get(['vat_amount'])->sum(fn (Document $note): int => Money::toPaisa($note->vat_amount));

            return $this->issuer->issue($bill->business, [
                'type' => DocumentType::CreditNote,
                'reference_document_id' => $bill->id,
                'reason' => $reason,
                'party_id' => $bill->party_id,
                'buyer_name' => $bill->buyer_name,
                'buyer_pan' => $bill->buyer_pan,
                'buyer_address' => $bill->buyer_address,
                'payment_mode' => $bill->payment_mode,
                'issued_by' => $userId,
                'lines' => $lines,
                $returnsEverything ? 'vat_exact' : 'vat_max' => $vatRemaining,
            ]);
        });
    }
}
