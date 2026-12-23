<?php

namespace App\Services;

use App\Enums\DocumentType;
use App\Enums\TaxCategory;
use App\Models\Business;
use App\Models\Document;
use App\Models\StockMovement;
use App\Support\FiscalYear;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only way a bill comes into existence. In one transaction it computes tax,
 * takes the next gapless number for the fiscal year, stores the document and logs it.
 */
class DocumentIssuer
{
    public const VAT_PERCENT = 13;

    public function __construct(private AuditLogger $audit) {}

    /**
     * @param array{
     *   type?: DocumentType, reference_document_id?: int, reason?: string,
     *   party_id?: int, buyer_name?: string, buyer_pan?: string, payment_mode?: string, issued_by?: int,
     *   vat_exact?: int, vat_max?: int,
     *   lines: list<array{description: string, quantity: string, rate: string, discount?: string,
     *                     unit?: string, item_id?: int, tax_category?: TaxCategory, reference_line_id?: int}>
     * } $input
     */
    public function issue(Business $business, array $input): Document
    {
        $type = $input['type'] ?? DocumentType::Invoice;
        $lines = $input['lines'] ?? [];
        if ($lines === []) {
            throw new InvalidArgumentException('A document needs at least one line.');
        }
        if (! empty($input['buyer_pan']) && ! preg_match('/^\d{9}$/', $input['buyer_pan'])) {
            throw new InvalidArgumentException('Buyer PAN must be 9 digits.');
        }

        $reference = null;
        if ($type !== DocumentType::Invoice) {
            $reference = Document::query()
                ->where('business_id', $business->id)
                ->where('type', DocumentType::Invoice)
                ->find($input['reference_document_id'] ?? null);
            if (! $reference) {
                throw new InvalidArgumentException('Credit and debit notes must refer to an invoice of this business.');
            }
            if (empty($input['reason'])) {
                throw new InvalidArgumentException('Credit and debit notes need a reason.');
            }
        }

        $totals = ['taxable' => 0, 'exempt' => 0, 'zero_rated' => 0];
        $discountTotal = 0;
        $rows = [];
        foreach ($lines as $line) {
            $category = $line['tax_category'] ?? TaxCategory::Taxable;
            if (! $business->vat_registered && $category === TaxCategory::Taxable) {
                $category = TaxCategory::Exempt; // a non-VAT business cannot charge VAT
            }
            $qty = Money::scale((string) $line['quantity'], 3);
            $rate = Money::toPaisa($line['rate']);
            $discount = Money::toPaisa($line['discount'] ?? '0');
            $gross = Money::divRound($qty * $rate, 1000);
            if ($qty === 0 || $discount > $gross) {
                throw new InvalidArgumentException("Invalid quantity or discount on line '{$line['description']}'.");
            }
            $amount = $gross - $discount;
            $totals[$category->value] += $amount;
            $discountTotal += $discount;
            $rows[] = [
                'item_id' => $line['item_id'] ?? null,
                'reference_line_id' => $line['reference_line_id'] ?? null,
                'description' => $line['description'],
                'unit' => $line['unit'] ?? 'pcs',
                'quantity' => $line['quantity'],
                'rate' => Money::format($rate),
                'discount' => Money::format($discount),
                'tax_category' => $category->value,
                'amount' => Money::format($amount),
            ];
        }
        $vat = Money::divRound($totals['taxable'] * self::VAT_PERCENT, 100);
        // Credit notes pass these so that VAT returned across several notes adds up exactly to the VAT on the bill.
        if (isset($input['vat_exact'])) {
            $vat = $input['vat_exact'];
        } elseif (isset($input['vat_max'])) {
            $vat = min($vat, $input['vat_max']);
        }
        $total = array_sum($totals) + $vat;

        $limit = config('bijak.buyer_name_required_above');
        if ($type === DocumentType::Invoice && $business->vat_registered && $limit !== null
            && $total > Money::toPaisa((string) $limit) && blank($input['buyer_name'] ?? null)) {
            throw new InvalidArgumentException("A bill above Rs {$limit} must carry the buyer's name.");
        }

        $abbreviated = (bool) ($input['abbreviated'] ?? false);
        $abbreviatedLimit = config('bijak.abbreviated_invoice_up_to');
        if ($abbreviated && ! ($type === DocumentType::Invoice && $business->vat_registered && blank($input['buyer_pan'] ?? null)
            && $abbreviatedLimit !== null && $total <= Money::toPaisa((string) $abbreviatedLimit))) {
            throw new InvalidArgumentException("An abbreviated tax invoice is only for a VAT bill of up to Rs {$abbreviatedLimit} to a buyer without a PAN.");
        }

        return DB::transaction(function () use ($business, $input, $type, $reference, $rows, $totals, $discountTotal, $vat, $total, $abbreviated) {
            $now = now();
            $fiscalYear = FiscalYear::for($now);

            DB::table('document_sequences')->insertOrIgnore([
                'business_id' => $business->id, 'fiscal_year' => $fiscalYear, 'type' => $type->value,
            ]);
            // Row lock: concurrent counters wait here, and a rolled-back issue releases its number.
            $sequence = DB::table('document_sequences')
                ->where(['business_id' => $business->id, 'fiscal_year' => $fiscalYear, 'type' => $type->value])
                ->lockForUpdate()->first();
            $number = $sequence->last_number + 1;
            DB::table('document_sequences')->where('id', $sequence->id)->update(['last_number' => $number]);

            $digital = $type === DocumentType::Invoice && filled($input['payment_reference'] ?? null)
                && in_array($input['payment_mode'] ?? 'cash', ['wallet', 'card'], true);

            $document = Document::create([
                'business_id' => $business->id,
                'type' => $type,
                'fiscal_year' => $fiscalYear,
                'number' => $number,
                'reference_document_id' => $reference?->id,
                'reason' => $input['reason'] ?? null,
                'party_id' => $input['party_id'] ?? null,
                'buyer_name' => $input['buyer_name'] ?? null,
                'buyer_pan' => $input['buyer_pan'] ?? null,
                'buyer_address' => $input['buyer_address'] ?? null,
                'abbreviated' => $abbreviated,
                'issued_on' => $now->toDateString(),
                'issued_on_bs' => FiscalYear::toBs($now),
                'taxable_amount' => Money::format($totals['taxable']),
                'exempt_amount' => Money::format($totals['exempt']),
                'zero_rated_amount' => Money::format($totals['zero_rated']),
                'discount_amount' => Money::format($discountTotal),
                'vat_amount' => Money::format($vat),
                'total_amount' => Money::format($total),
                'payment_mode' => $input['payment_mode'] ?? 'cash',
                'payment_reference' => $digital ? $input['payment_reference'] : null,
                'payer_id' => $digital ? ($input['payer_id'] ?? null) : null,
                'vat_refund_amount' => Money::format($digital ? Money::divRound($vat * config('bijak.digital_vat_refund_percent'), 100) : 0),
                'issued_by' => $input['issued_by'] ?? null,
                'issued_at' => $now,
            ]);
            $document->lines()->createMany($rows);

            // Selling a saved item takes it out of stock; a credit note puts it back.
            $direction = match ($type) {
                DocumentType::Invoice => -1, DocumentType::CreditNote => 1, default => 0
            };
            foreach ($direction === 0 ? [] : $rows as $row) {
                if ($row['item_id'] !== null) {
                    StockMovement::create([
                        'business_id' => $business->id, 'item_id' => $row['item_id'], 'document_id' => $document->id,
                        'quantity' => Money::formatQuantity($direction * Money::scale((string) $row['quantity'], 3)),
                        'kind' => $direction < 0 ? 'sale' : 'return', 'created_by' => $input['issued_by'] ?? null, 'created_at' => $now,
                    ]);
                }
            }

            $this->audit->record("{$type->value}.issued", $document, [
                'fiscal_year' => $fiscalYear, 'number' => $number, 'total' => Money::format($total),
            ], $business->id, $input['issued_by'] ?? null);

            return $document->refresh();
        });
    }

    /** Count a print. The first is the original; every later one must be labelled as a copy. */
    public function recordPrint(Document $document, ?int $userId = null): string
    {
        return DB::transaction(function () use ($document, $userId) {
            $count = DB::table('documents')->where('id', $document->id)->lockForUpdate()->value('print_count') + 1;
            $printed = ['print_count' => $count, 'printed_at' => now(), 'printed_by' => $userId];
            DB::table('documents')->where('id', $document->id)->update($printed);
            $document->forceFill($printed)->syncOriginal();
            $this->audit->record('document.printed', $document, ['copy' => $count], $document->business_id, $userId);

            return $count === 1 ? 'original' : 'Copy of Original ('.($count - 1).')';
        });
    }
}
