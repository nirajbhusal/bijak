<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Enums\TaxCategory;
use App\Http\Requests\StoreBillRequest;
use App\Models\Anchor;
use App\Models\Document;
use App\Models\Item;
use App\Models\Party;
use App\Models\Payment;
use App\Services\Anchorer;
use App\Services\Cbms\CbmsSyncer;
use App\Services\CreditNoteIssuer;
use App\Services\DocumentIssuer;
use App\Services\Ledger;
use App\Services\UblExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class BillController extends Controller
{
    public function index(Request $request): View
    {
        $type = DocumentType::tryFrom((string) $request->query('type')) ?? DocumentType::Invoice;

        return view('bills.index', [
            'type' => $type,
            'bills' => Document::query()
                ->where('business_id', $request->user()->business_id)
                ->where('type', $type)
                ->with('reference:id,number')
                ->latest('id')
                ->simplePaginate(50)
                ->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('bills.create', [
            'vatRegistered' => $request->user()->business->vat_registered,
            'abbreviatedLimit' => config('bijak.abbreviated_invoice_up_to'),
            'items' => Item::query()->where('business_id', $request->user()->business_id)->where('active', true)->orderBy('name')->get(['name', 'code', 'price', 'tax_category']),
            'customers' => Party::query()->where('business_id', $request->user()->business_id)->where('is_customer', true)->orderBy('name')->get(['name', 'pan', 'address']),
        ]);
    }

    public function store(StoreBillRequest $request, DocumentIssuer $issuer, CbmsSyncer $syncer): RedirectResponse
    {
        $data = $request->validated();
        $saved = Item::query()->where('business_id', $request->user()->business_id)->where('active', true)->pluck('id', 'name')
            ->mapWithKeys(fn (int $id, string $name): array => [mb_strtolower(trim($name)) => $id]);
        $lines = array_map(fn (array $line): array => [
            'item_id' => $saved[mb_strtolower(trim($line['description']))] ?? null,
            'description' => $line['description'],
            'quantity' => $line['quantity'],
            'rate' => $line['rate'],
            'discount' => $line['discount'] ?? '0',
            'tax_category' => TaxCategory::from($line['tax_category']),
        ], array_values($data['lines']));

        try {
            $bill = $issuer->issue($request->user()->business, [
                'buyer_name' => $data['buyer_name'] ?? null,
                'buyer_pan' => $data['buyer_pan'] ?? null,
                'buyer_address' => $data['buyer_address'] ?? null,
                'abbreviated' => (bool) ($data['abbreviated'] ?? false),
                'payment_mode' => $data['payment_mode'],
                'payment_reference' => $data['payment_reference'] ?? null,
                'payer_id' => $data['payer_id'] ?? null,
                'issued_by' => $request->user()->id,
                'lines' => $lines,
            ]);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['lines' => $e->getMessage()]);
        }

        $syncer->sync($bill);

        return redirect()->route('bills.show', $bill)->with('status', __('Bill issued.'));
    }

    /** The bill as a UBL 2.1 XML file, for accounting software that reads the format. */
    public function ubl(Request $request, Document $bill, UblExporter $exporter): Response
    {
        abort_unless($bill->business_id === $request->user()->business_id, 404);
        $name = "bijak-{$bill->type->value}-".str_replace('.', '-', $bill->fiscal_year)."-{$bill->number}.xml";

        return response($exporter->export($bill), 200, ['Content-Type' => 'application/xml', 'Content-Disposition' => "attachment; filename=\"{$name}\""]);
    }

    public function show(Request $request, Document $bill, CreditNoteIssuer $creditNotes, Ledger $ledger, Anchorer $anchorer): View
    {
        $this->ensureOwned($request, $bill);

        $isInvoice = $bill->type === DocumentType::Invoice;

        return view('bills.show', [
            'bill' => $bill->load('lines', 'business', 'reference'),
            'printLabel' => $request->session()->get('printLabel'),
            'seal' => config('bijak.solana.enabled') || Anchor::query()->exists() ? $anchorer->status($bill) : null,
            'creditNotes' => $isInvoice ? $bill->creditNotes()->oldest('id')->get() : collect(),
            'debitNotes' => $isInvoice ? Document::query()->where('reference_document_id', $bill->id)->where('type', DocumentType::DebitNote)->oldest('id')->get() : collect(),
            'payments' => $isInvoice ? Payment::query()->where('document_id', $bill->id)->whereNull('voided_at')->oldest('id')->get() : collect(),
            'outstanding' => $isInvoice ? $ledger->billOutstanding($bill) : 0,
            'paid' => $isInvoice ? $ledger->billPaid($bill) : 0,
            'canCancel' => $request->user()->isOwner() && $isInvoice && $bill->cancelled_at === null && ! Document::query()->where('reference_document_id', $bill->id)->where('type', DocumentType::DebitNote)->exists()
                && ! Payment::query()->where('document_id', $bill->id)->whereNull('voided_at')->exists() && collect($creditNotes->returnable($bill))->every(fn (array $state): bool => $state['returned'] === 0),
            'canReturn' => $isInvoice && collect($creditNotes->returnable($bill))->contains(fn (array $state): bool => $state['remaining'] > 0),
        ]);
    }

    /** Count the print before the page is sent to the printer, so every copy is recorded. */
    public function print(Request $request, Document $bill, DocumentIssuer $issuer): RedirectResponse
    {
        $this->ensureOwned($request, $bill);

        return redirect()->route('bills.show', $bill)
            ->with('printLabel', $issuer->recordPrint($bill, $request->user()->id));
    }

    private function ensureOwned(Request $request, Document $bill): void
    {
        abort_unless($bill->business_id === $request->user()->business_id, 404);
    }
}
