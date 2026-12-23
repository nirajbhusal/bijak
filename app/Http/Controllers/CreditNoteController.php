<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Http\Requests\StoreCreditNoteRequest;
use App\Models\Document;
use App\Services\Cbms\CbmsSyncer;
use App\Services\CreditNoteIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class CreditNoteController extends Controller
{
    public function create(Request $request, Document $bill, CreditNoteIssuer $creditNotes): View
    {
        $this->ensureReturnableBill($request, $bill);

        return view('credit-notes.create', ['bill' => $bill, 'lines' => $creditNotes->returnable($bill)]);
    }

    public function store(StoreCreditNoteRequest $request, Document $bill, CreditNoteIssuer $creditNotes, CbmsSyncer $syncer): RedirectResponse
    {
        $this->ensureReturnableBill($request, $bill);

        try {
            $note = $creditNotes->issue($bill, $request->validated('quantities'), $request->validated('reason'), $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['quantities' => $e->getMessage()]);
        }

        $syncer->sync($note);

        return redirect()->route('bills.show', $note)->with('status', __('Credit note issued.'));
    }

    private function ensureReturnableBill(Request $request, Document $bill): void
    {
        abort_unless(
            $bill->business_id === $request->user()->business_id && $bill->type === DocumentType::Invoice,
            404,
        );
    }
}
