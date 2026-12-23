<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Services\BillCanceller;
use App\Services\Cbms\CbmsSyncer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class BillCancellationController extends Controller
{
    /** Cancelled bills report. */
    public function index(Request $request): View
    {
        return view('reports.cancelled-bills', [
            'bills' => Document::query()
                ->where('business_id', $request->user()->business_id)
                ->whereNotNull('cancelled_at')
                ->with('canceller:id,name')
                ->orderByDesc('cancelled_at')
                ->simplePaginate(100),
        ]);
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

        return redirect()->route('bills.show', $bill)->with('status', "Bill cancelled. Credit note #{$note->number} reverses it.");
    }

    private function ensureCancellable(Request $request, Document $bill): void
    {
        abort_unless(
            $bill->business_id === $request->user()->business_id && $bill->type === DocumentType::Invoice && $bill->cancelled_at === null,
            404,
        );
    }
}
