<?php

namespace App\Services\Cbms;

use App\Enums\DocumentType;
use App\Models\Document;
use Illuminate\Support\Facades\Http;

/**
 * Speaks the CBMS JSON API as used under the 2074 procedure (POST /api/bill and /api/billreturn).
 * Field names and response codes follow that API and MUST be re-checked against
 * the specification issued with the new procedure.
 */
class HttpCbmsGateway implements CbmsGateway
{
    public function __construct(private string $baseUrl, private string $username, private string $password) {}

    public function submit(Document $document, bool $realtime): void
    {
        $payload = self::payload($document, $realtime) + ['username' => $this->username, 'password' => $this->password];
        $path = match ($document->type) {
            DocumentType::Invoice => '/api/bill',
            DocumentType::CreditNote => '/api/billreturn',
            DocumentType::DebitNote => throw new CbmsException('The current CBMS API has no debit note endpoint.'),
        };

        try {
            $response = Http::timeout(15)->acceptJson()->post(rtrim($this->baseUrl, '/').$path, $payload);
        } catch (\Throwable $e) {
            throw new CbmsException('CBMS unreachable: '.$e->getMessage(), 0, $e);
        }

        $code = trim($response->body(), "\" \n\r");
        // 200 = saved, 101 = already recorded (safe to treat a retry as success)
        if (! $response->successful() || ! in_array($code, ['200', '101'], true)) {
            throw new CbmsException("CBMS rejected the document (HTTP {$response->status()}, code {$code}).");
        }
    }

    public static function payload(Document $document, bool $realtime): array
    {
        $document->loadMissing('business', 'reference');
        $common = [
            'seller_pan' => $document->business->pan,
            'buyer_pan' => $document->buyer_pan ?? '',
            'buyer_name' => $document->buyer_name ?? '',
            'fiscal_year' => $document->fiscal_year,
            'total_sales' => (float) $document->total_amount,
            'taxable_sales_vat' => (float) $document->taxable_amount,
            'vat' => (float) $document->vat_amount,
            'excisable_amount' => 0, 'excise' => 0,
            'taxable_sales_hst' => 0, 'hst' => 0,
            'amount_for_esf' => 0, 'esf' => 0,
            'export_sales' => (float) $document->zero_rated_amount,
            'tax_exempted_sales' => (float) $document->exempt_amount,
            'isrealtime' => $realtime,
            'datetimeclient' => $document->issued_at->format('Y-m-d\TH:i:s'),
        ];
        $date = str_replace('-', '.', $document->issued_on_bs);

        if ($document->type === DocumentType::CreditNote) {
            return $common + [
                'ref_invoice_number' => (string) $document->reference->number,
                'credit_note_number' => (string) $document->number,
                'credit_note_date' => $date,
                'reason_for_return' => $document->reason,
            ];
        }

        return $common + ['invoice_number' => (string) $document->number, 'invoice_date' => $date];
    }
}
