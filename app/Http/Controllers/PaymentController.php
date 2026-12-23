<?php

namespace App\Http\Controllers;

use App\Enums\DocumentType;
use App\Models\Document;
use App\Models\Payment;
use App\Models\Purchase;
use App\Services\Ledger;
use App\Services\PaymentRecorder;
use App\Support\FiscalYear;
use App\Support\Money;
use App\Support\TableExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaymentController extends Controller
{
    public function index(Request $request): View|Response|StreamedResponse
    {
        $direction = $this->direction($request);
        $payments = Payment::query()->where('business_id', $request->user()->business_id)->where('direction', $direction)
            ->with(['document:id,number,fiscal_year', 'purchase:id,bill_number'])->latest('id');

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            return TableExport::download($request->query('format'), "payments-{$direction}", 'Payments '.$direction,
                ['Fiscal Year', 'Number', 'Date', 'Party', 'PAN', 'Against', 'Mode', 'Reference', 'Amount', 'Voided'],
                $payments->lazy()->map(fn (Payment $payment): array => [
                    $payment->fiscal_year, $payment->number, $payment->paid_on_bs, $payment->party_name, $payment->party_pan,
                    $payment->document ? 'Bill '.$payment->document->number : ($payment->purchase ? 'Purchase '.$payment->purchase->bill_number : ''),
                    $payment->mode, $payment->reference, $payment->amount, $payment->voided_at ? 'Yes: '.$payment->void_reason : 'No',
                ]));
        }

        return view('payments.index', ['direction' => $direction, 'payments' => $payments->simplePaginate(50)->withQueryString()]);
    }

    public function create(Request $request, Ledger $ledger): View
    {
        $direction = $this->direction($request);
        $businessId = $request->user()->business_id;
        $bill = $direction === Payment::RECEIVED
            ? Document::query()->where('business_id', $businessId)->where('type', DocumentType::Invoice)->find($request->query('bill')) : null;
        $purchase = $direction === Payment::MADE
            ? Purchase::query()->where('business_id', $businessId)->whereNull('voided_at')->find($request->query('purchase')) : null;

        return view('payments.create', [
            'direction' => $direction,
            'bill' => $bill,
            'purchase' => $purchase,
            'owed' => Money::format($bill ? $ledger->billOutstanding($bill) : ($purchase ? $ledger->purchaseOutstanding($purchase) : 0)),
            'todayBs' => FiscalYear::toBs(now()),
        ]);
    }

    public function store(Request $request, PaymentRecorder $recorder): RedirectResponse
    {
        $data = $request->validate([
            'direction' => ['required', Rule::in([Payment::RECEIVED, Payment::MADE])],
            'amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'paid_on_bs' => ['required', 'string'],
            'mode' => ['required', Rule::in(array_keys(Payment::MODES))],
            'party_name' => ['nullable', 'string', 'max:255'],
            'party_pan' => ['nullable', 'digits:9'],
            'document_id' => ['nullable', 'integer'],
            'purchase_id' => ['nullable', 'integer'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['amount.regex' => 'Enter an amount with at most 2 decimals.', 'party_pan.digits' => 'PAN must be exactly 9 digits.']);

        try {
            $payment = $recorder->record($request->user()->business, $data, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['amount' => $e->getMessage()]);
        }

        return redirect()->route('payments.show', $payment)->with('status', __($payment->isReceived() ? 'Payment received.' : 'Payment recorded.'));
    }

    public function show(Request $request, Payment $payment): View
    {
        abort_unless($payment->business_id === $request->user()->business_id, 404);

        return view('payments.show', ['payment' => $payment->load('business', 'document', 'purchase', 'creator')]);
    }

    public function void(Request $request, Payment $payment, PaymentRecorder $recorder): RedirectResponse
    {
        abort_unless($payment->business_id === $request->user()->business_id, 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];

        try {
            $recorder->void($payment, $reason, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()->route('payments.show', $payment)->with('status', __('Payment voided.'));
    }

    private function direction(Request $request): string
    {
        return $request->query('direction') === Payment::MADE ? Payment::MADE : Payment::RECEIVED;
    }
}
