<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\FiscalYear;
use App\Support\Money;
use App\Support\TableExport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The monthly Sales Book in the layout of Annex 6 of the Electronic Billing Procedure, 2074.
 */
class SalesBookController extends Controller
{
    public function __invoke(Request $request): View|Response|StreamedResponse
    {
        $business = $request->user()->business;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? $request->query('month')
            : substr(FiscalYear::toBs(now()), 0, 7);

        $bills = Document::query()
            ->where('business_id', $business->id)
            ->whereIn('type', [DocumentType::Invoice, DocumentType::DebitNote])
            ->where('issued_on_bs', 'like', $month.'-%')
            ->orderBy('issued_on_bs')->orderBy('id')
            ->get();

        $rows = $bills->map(fn (Document $bill): array => [
            'date' => $bill->issued_on_bs,
            'number' => ($bill->type === DocumentType::DebitNote ? 'DN ' : '').$bill->number,
            'buyer_name' => $bill->buyer_name,
            'buyer_pan' => $bill->buyer_pan,
            'total_sales' => Money::toPaisa($bill->taxable_amount) + Money::toPaisa($bill->exempt_amount) + Money::toPaisa($bill->zero_rated_amount),
            'non_taxable' => Money::toPaisa($bill->exempt_amount),
            'export' => Money::toPaisa($bill->zero_rated_amount),
            'discount' => Money::toPaisa($bill->discount_amount),
            'taxable' => Money::toPaisa($bill->taxable_amount),
            'tax' => Money::toPaisa($bill->vat_amount),
        ]);

        $totals = collect(['total_sales', 'non_taxable', 'export', 'discount', 'taxable', 'tax'])
            ->mapWithKeys(fn (string $column): array => [$column => $rows->sum($column)]);

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            $amounts = fn (array|Collection $row): array => collect($totals->keys())->map(fn (string $column): string => Money::format($row[$column]))->all();

            return TableExport::download($request->query('format'), "sales-book-{$month}", "Sales Book {$month} - {$business->name} (PAN {$business->pan})",
                ['Date', 'Bill No', 'Buyer Name', 'Buyer PAN', 'Total Sales', 'Non Taxable Sales', 'Export Sales', 'Discount', 'Taxable Amount', 'Tax'],
                $rows->map(fn (array $row): array => [$row['date'], $row['number'], $row['buyer_name'], $row['buyer_pan'], ...$amounts($row)])
                    ->push(['Total amount', '', '', '', ...$amounts($totals)]));
        }

        return view('reports.sales-book', ['business' => $business, 'month' => $month, 'rows' => $rows, 'totals' => $totals]);
    }
}
