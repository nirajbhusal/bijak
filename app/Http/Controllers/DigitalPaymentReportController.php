<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\FiscalYear;
use App\Support\TableExport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Bills paid through a digital payment device, in the fields of Annex 8 of the e-billing procedure. */
class DigitalPaymentReportController extends Controller
{
    public const HEADERS = ['Seller PAN', 'Invoice Number', 'Payment Date', 'Total Amount', 'VAT', '10 Percent of VAT Amount', 'Customer Id', 'Transaction Identification No.'];

    public function __invoke(Request $request): View|Response|StreamedResponse
    {
        $business = $request->user()->business;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : substr(FiscalYear::toBs(now()), 0, 7);

        $rows = Document::query()->where('business_id', $business->id)->where('type', DocumentType::Invoice)
            ->whereNotNull('payment_reference')->where('issued_on_bs', 'like', $month.'-%')->orderBy('id')->get()
            ->map(fn (Document $bill): array => [
                $business->pan, $bill->fiscal_year.'/'.$bill->number, $bill->issued_on_bs, $bill->total_amount, $bill->vat_amount,
                $bill->vat_refund_amount, (string) $bill->payer_id, $bill->payment_reference,
            ]);

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            return TableExport::download($request->query('format'), "digital-payments-{$month}", "Digital payment VAT refund data {$month} - {$business->name}", self::HEADERS, $rows);
        }

        return view('reports.digital-payments', ['month' => $month, 'rows' => $rows, 'headers' => self::HEADERS]);
    }
}
