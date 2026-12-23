<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Services\BillCanceller;
use App\Services\Cbms\CbmsSyncer;
use App\Support\TableExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillCancellationController extends Controller
{
    /** Cancelled bills report. */
    public function index(Request $request): View|Response|StreamedResponse
    {
        $bills = Document::query()
            ->where('business_id', $request->user()->business_id)
            ->whereNotNull('cancelled_at')
            ->with('canceller:id,name')
            ->orderByDesc('cancelled_at');

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            return TableExport::download($request->query('format'), 'cancelled-bills', 'Cancelled bills',
                ['Fiscal Year', 'Bill No', 'Bill Date', 'Customer', 'Total', 'Cancelled On', 'Cancelled By', 'Reason'],
                $bills->lazy()->map(fn (Document $bill): array => [
                    $bill->fiscal_year, $bill->number, $bill->issued_on_bs, $bill->buyer_name, $bill->total_amount,
                    $bill->cancelled_at->format('Y-m-d H:i'), $bill->canceller?->name, $bill->cancel_reason,
                ]));
        }

        return view('reports.cancelled-bills', ['bills' => $bills->simplePaginate(100)]);
    }

    public function create(Request $request, Document $bill): View
    {
        $this->ensureCancellable($request, $bill);

        return view('bills.cancel', ['bill' => $bill]);
    }

    public function store(Request $request, Document $bill, BillCanceller $canceller, CbmsSyncer $syncer): RedirectResponse
    {
        $this->ensureCancellable($request, $bill);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];

        try {
            $note = $canceller->cancel($bill, $reason, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['reason' => $e->getMessage()]);
        }
        $syncer->sync($note);

        return redirect()->route('bills.show', $bill)->with('status', __('Bill cancelled. Credit note #:n reverses it.', ['n' => $note->number]));
    }

    private function ensureCancellable(Request $request, Document $bill): void
    {
        abort_unless(
            $bill->business_id === $request->user()->business_id && $bill->type === DocumentType::Invoice && $bill->cancelled_at === null,
            404,
        );
    }
}
