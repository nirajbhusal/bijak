<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Support\FiscalYear;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The monthly Sales Book in the layout of Annex 6 of the Electronic Billing Procedure, 2074.
 */
class SalesBookController extends Controller
{
    public function __invoke(Request $request): View
    {
        $business = $request->user()->business;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month'))
            ? $request->query('month')
            : substr(FiscalYear::toBs(now()), 0, 7);

        $bills = Document::query()
            ->where('business_id', $business->id)
            ->where('type', DocumentType::Invoice)
            ->where('issued_on_bs', 'like', $month.'-%')
            ->orderBy('fiscal_year')->orderBy('number')
            ->get();

        $rows = $bills->map(fn (Document $bill): array => [
            'date' => $bill->issued_on_bs,
            'number' => $bill->number,
            'buyer_name' => $bill->buyer_name,
            'buyer_pan' => $bill->buyer_pan,
            'total_sales' => Money::toPaisa($bill->taxable_amount) + Money::toPaisa($bill->exempt_amount) + Money::toPaisa($bill->zero_rated_amount),
            'non_taxable' => Money::toPaisa($bill->exempt_amount),
            'export' => Money::toPaisa($bill->zero_rated_amount),
            'discount' => Money::toPaisa($bill->discount_amount),
            'taxable' => Money::toPaisa($bill->taxable_amount),
            'tax' => Money::toPaisa($bill->vat_amount),
        ]);

        return view('reports.sales-book', [
            'business' => $business,
            'month' => $month,
            'rows' => $rows,
            'totals' => collect(['total_sales', 'non_taxable', 'export', 'discount', 'taxable', 'tax'])
                ->mapWithKeys(fn (string $column): array => [$column => $rows->sum($column)]),
        ]);
    }
}
