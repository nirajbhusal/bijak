<?php

namespace App\Http\Controllers;

use App\Models\Purchase;
use App\Services\Ledger;
use App\Services\PurchaseRecorder;
use App\Support\FiscalYear;
use App\Support\Money;
use App\Support\TableExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseController extends Controller
{
    public function index(Request $request, Ledger $ledger): View
    {
        $purchases = Purchase::query()->where('business_id', $request->user()->business_id)->latest('id')->simplePaginate(50);

        return view('purchases.index', [
            'purchases' => $purchases,
            'owed' => collect($purchases->items())->mapWithKeys(fn (Purchase $purchase): array => [$purchase->id => $purchase->voided_at ? 0 : $ledger->purchaseOutstanding($purchase)]),
        ]);
    }

    public function create(Request $request): View
    {
        return view('purchases.create', ['todayBs' => FiscalYear::toBs(now()), 'vatRegistered' => $request->user()->business->vat_registered]);
    }

    public function store(Request $request, PurchaseRecorder $recorder): RedirectResponse
    {
        $amount = ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/'];
        $data = $request->validate([
            'supplier_name' => ['required', 'string', 'max:255'],
            'supplier_pan' => ['nullable', 'digits:9'],
            'bill_number' => ['required', 'string', 'max:60'],
            'bill_date_bs' => ['required', 'string'],
            'taxable_amount' => $amount,
            'exempt_amount' => $amount,
            'vat_amount' => $amount,
            'note' => ['nullable', 'string', 'max:255'],
        ], ['supplier_pan.digits' => 'Supplier PAN must be exactly 9 digits.', '*.regex' => 'Enter an amount with at most 2 decimals.']);

        try {
            $recorder->record($request->user()->business, $data, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['bill_number' => $e->getMessage()]);
        }

        return redirect()->route('purchases.index')->with('status', __('Purchase entered.'));
    }

    public function void(Request $request, Purchase $purchase, PurchaseRecorder $recorder): RedirectResponse
    {
        abort_unless($purchase->business_id === $request->user()->business_id, 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];

        try {
            $recorder->void($purchase, $reason, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['void' => $e->getMessage()]);
        }

        return redirect()->route('purchases.index')->with('status', __('Purchase voided.'));
    }

    /** The monthly purchase book, in the same layout as the sales book. */
    public function book(Request $request): View|Response|StreamedResponse
    {
        $business = $request->user()->business;
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->query('month')) ? $request->query('month') : substr(FiscalYear::toBs(now()), 0, 7);
        $columns = ['total' => 'Total Purchases', 'exempt' => 'Non Taxable Purchases', 'taxable' => 'Taxable Amount', 'tax' => 'Tax'];

        $rows = Purchase::query()->where('business_id', $business->id)->whereNull('voided_at')
            ->where('bill_date_bs', 'like', $month.'-%')->orderBy('bill_date_bs')->orderBy('id')->get()
            ->map(fn (Purchase $purchase): array => [
                'date' => $purchase->bill_date_bs,
                'number' => $purchase->bill_number,
                'supplier_name' => $purchase->supplier_name,
                'supplier_pan' => $purchase->supplier_pan,
                'total' => Money::toPaisa($purchase->taxable_amount) + Money::toPaisa($purchase->exempt_amount),
                'exempt' => Money::toPaisa($purchase->exempt_amount),
                'taxable' => Money::toPaisa($purchase->taxable_amount),
                'tax' => Money::toPaisa($purchase->vat_amount),
            ]);
        $totals = collect(array_keys($columns))->mapWithKeys(fn (string $column): array => [$column => $rows->sum($column)]);

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            $amounts = fn ($row): array => collect(array_keys($columns))->map(fn (string $column): string => Money::format($row[$column]))->all();

            return TableExport::download($request->query('format'), "purchase-book-{$month}", "Purchase Book {$month} - {$business->name} (PAN {$business->pan})",
                ['Date', 'Bill No', 'Supplier Name', 'Supplier PAN', ...array_values($columns)],
                $rows->map(fn (array $row): array => [$row['date'], $row['number'], $row['supplier_name'], $row['supplier_pan'], ...$amounts($row)])
                    ->push(['Total amount', '', '', '', ...$amounts($totals)]));
        }

        return view('reports.purchase-book', ['business' => $business, 'month' => $month, 'rows' => $rows, 'totals' => $totals, 'columns' => $columns]);
    }
}
