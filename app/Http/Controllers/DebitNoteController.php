<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\TaxCategory;
use App\Models\Document;
use App\Services\Cbms\CbmsSyncer;
use App\Services\DocumentIssuer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

/** A debit note adds a charge to a bill that was issued for too little. */
class DebitNoteController extends Controller
{
    public function create(Request $request, Document $bill): View
    {
        $this->ensureBill($request, $bill);

        return view('debit-notes.create', ['bill' => $bill, 'vatRegistered' => $bill->business->vat_registered]);
    }

    public function store(Request $request, Document $bill, DocumentIssuer $issuer, CbmsSyncer $syncer): RedirectResponse
    {
        $this->ensureBill($request, $bill);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'max:20'],
            'lines.*.description' => ['nullable', 'string', 'max:255'],
            'lines.*.quantity' => ['nullable', 'regex:/^\d{1,8}(\.\d{1,3})?$/'],
            'lines.*.rate' => ['nullable', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'lines.*.tax_category' => ['nullable', Rule::enum(TaxCategory::class)],
        ], ['reason.required' => 'Say why the extra amount is being charged.']);

        $lines = collect($data['lines'])
            ->filter(fn (array $line): bool => filled($line['description'] ?? null) && filled($line['rate'] ?? null))
            ->map(fn (array $line): array => [
                'description' => $line['description'],
                'quantity' => $line['quantity'] ?? '1' ?: '1',
                'rate' => $line['rate'],
                'tax_category' => TaxCategory::from($line['tax_category'] ?? 'taxable'),
            ])->values()->all();

        try {
            $note = $issuer->issue($bill->business, [
                'type' => DocumentType::DebitNote,
                'reference_document_id' => $bill->id,
                'reason' => $data['reason'],
                'party_id' => $bill->party_id,
                'buyer_name' => $bill->buyer_name,
                'buyer_pan' => $bill->buyer_pan,
                'buyer_address' => $bill->buyer_address,
                'payment_mode' => $bill->payment_mode,
                'issued_by' => $request->user()->id,
                'lines' => $lines,
            ]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $lines === [] ? 'Enter at least one charge with a description and an amount.' : $e->getMessage()]);
        }
        $syncer->sync($note);

        return redirect()->route('bills.show', $note)->with('status', __('Debit note issued.'));
    }

    private function ensureBill(Request $request, Document $bill): void
    {
        abort_unless(
            $bill->business_id === $request->user()->business_id && $bill->type === DocumentType::Invoice && $bill->cancelled_at === null,
            404,
        );
    }
}
