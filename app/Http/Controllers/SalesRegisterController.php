<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\FiscalYear;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The sales register in the column layout the IRD asks billing software to expose
 * (the "materialized view" of the e-billing procedure): one row per bill, never edited.
 */
class SalesRegisterController extends Controller
{
    public function __invoke(Request $request): View|StreamedResponse
    {
        $businessId = $request->user()->business_id;
        $years = Document::query()->where('business_id', $businessId)->distinct()->orderByDesc('fiscal_year')->pluck('fiscal_year');
        $current = FiscalYear::for(now());
        $year = $years->contains($request->query('fiscal_year')) ? $request->query('fiscal_year') : $current;

        $bills = Document::query()
            ->where('business_id', $businessId)
            ->where('type', DocumentType::Invoice)
            ->where('fiscal_year', $year)
            ->with(['issuer:id,name', 'printer:id,name'])
            ->withSum('creditNotes as credited_amount', 'total_amount')
            ->orderBy('number');

        if ($request->query('format') === 'csv') {
            return response()->streamDownload(function () use ($bills): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, array_keys(self::row(new Document(['total_amount' => '0', 'taxable_amount' => '0', 'exempt_amount' => '0', 'zero_rated_amount' => '0', 'discount_amount' => '0', 'vat_amount' => '0']))));
                $bills->lazy()->each(fn (Document $bill) => fputcsv($out, self::row($bill)));
                fclose($out);
            }, "sales-register-{$year}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        $page = $bills->simplePaginate(100)->withQueryString();

        return view('reports.sales-register', [
            'year' => $year,
            'years' => $years->contains($current) ? $years : $years->prepend($current),
            'bills' => $page,
            'rows' => collect($page->items())->map(fn (Document $bill): array => self::row($bill)),
        ]);
    }

    /** @return array<string, string|int> */
    private static function row(Document $bill): array
    {
        $beforeVat = Money::toPaisa($bill->taxable_amount) + Money::toPaisa($bill->exempt_amount) + Money::toPaisa($bill->zero_rated_amount);
        $fullyReturned = Money::toPaisa((string) ($bill->credited_amount ?? '0')) >= Money::toPaisa($bill->total_amount)
            && Money::toPaisa($bill->total_amount) > 0;

        return [
            'Fiscal_Year' => (string) $bill->fiscal_year,
            'Bill_no' => (string) $bill->number,
            'Customer_name' => (string) $bill->buyer_name,
            'Customer_pan' => (string) $bill->buyer_pan,
            'Bill_Date' => (string) $bill->issued_on_bs,
            'Amount' => Money::format($beforeVat + Money::toPaisa($bill->discount_amount)),
            'Discount' => (string) $bill->discount_amount,
            'Taxable_Amount' => (string) $bill->taxable_amount,
            'Tax_Amount' => (string) $bill->vat_amount,
            'Total_Amount' => (string) $bill->total_amount,
            'Sync_with_IRD' => $bill->sync_status === 'synced' ? 'Yes' : 'No',
            'Is_Bill_Printed' => $bill->print_count > 0 ? 'Yes' : 'No',
            'Is_Bill_Active' => $fullyReturned || $bill->cancelled_at !== null ? 'No' : 'Yes',
            'Printed_Time' => (string) $bill->printed_at?->format('Y-m-d H:i:s'),
            'Entered_By' => (string) $bill->issuer?->name,
            'Printed_By' => (string) $bill->printer?->name,
            'Is_Realtime' => $bill->synced_realtime === null ? '' : ($bill->synced_realtime ? 'Yes' : 'No'),
            'Payment_Method' => (string) $bill->payment_mode,
            'VAT_Refund_Amount' => '0.00',
            'Transaction_Id' => '',
        ];
    }
}
