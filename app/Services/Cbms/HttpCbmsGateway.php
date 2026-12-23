<?php

namespace App\Services\Cbms;

use App\Enums\DocumentType;
use App\Models\Document;
use Illuminate\Support\Facades\Http;

/**
 * Speaks the CBMS JSON API (POST /api/bill and /api/billreturn). Field names and response codes
 * follow what public client projects report from the IRD test account; they have not been run
 * against CBMS from this code and MUST be confirmed on the IRD test server before going live.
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
            // cURL 6 and 7 mean the request never left; anything else (a timeout, a dropped reply) may have been saved.
            $neverSent = (bool) preg_match('/cURL error (6|7)\b/', $e->getMessage());

            throw new CbmsException('CBMS unreachable: '.$e->getMessage(), ! $neverSent, $e);
        }

        $code = self::responseCode($response->body());
        $accepted = $document->type === DocumentType::Invoice
            ? ['200', '101']  // 101 on a bill = already recorded, so a retry counts as delivered
            : ['200'];        // 101 and 105 on a return = the original bill has not reached CBMS yet
        if (in_array($code, $accepted, true)) {
            return;
        }

        $known = in_array($code, ['100', '101', '102', '103', '104', '105'], true);

        throw new CbmsException("CBMS rejected the document (HTTP {$response->status()}, code ".($code ?: 'none').').', ! $known);
    }

    /** CBMS answers with a bare code such as "200", or with JSON such as {"message":"104"} on an HTTP error. */
    private static function responseCode(string $body): string
    {
        $decoded = json_decode($body, true);
        if (is_array($decoded)) {
            return (string) ($decoded['message'] ?? $decoded['code'] ?? '');
        }

        return trim(is_scalar($decoded) ? (string) $decoded : $body, "\" \n\r\t");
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
            'datetimeClient' => $document->issued_at->timezone('Asia/Kathmandu')->format('Y-m-d\TH:i:s'),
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
