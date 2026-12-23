<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\TdsCertificate;
use App\Services\TdsCertificateIssuer;
use App\Support\FiscalYear;
use App\Support\TableExport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TdsCertificateController extends Controller
{
    public function index(Request $request): View|Response|StreamedResponse
    {
        $certificates = TdsCertificate::query()->where('business_id', $request->user()->business_id)->latest('id');

        if (array_key_exists((string) $request->query('format'), TableExport::FORMATS)) {
            return TableExport::download($request->query('format'), 'tds-certificates', 'TDS certificates',
                ['Fiscal Year', 'Number', 'Payment Date', 'Payee', 'PAN', 'Kind of Payment', 'Payment Amount', 'Rate %', 'TDS Amount', 'Deposit Reference', 'Deposit Date', 'Voided'],
                $certificates->lazy()->map(fn (TdsCertificate $certificate): array => [
                    $certificate->fiscal_year, $certificate->number, $certificate->paid_on_bs, $certificate->payee_name, $certificate->payee_pan, $certificate->typeLabel(),
                    $certificate->payment_amount, $certificate->rate, $certificate->tds_amount, $certificate->deposit_reference, $certificate->deposited_on_bs,
                    $certificate->voided_at ? 'Yes: '.$certificate->void_reason : 'No',
                ]));
        }

        return view('tds.index', ['certificates' => $certificates->simplePaginate(50)]);
    }

    public function create(Request $request): View
    {
        $payment = Payment::query()->where('business_id', $request->user()->business_id)->where('direction', Payment::MADE)->find($request->query('payment'));

        return view('tds.create', ['payment' => $payment, 'types' => config('bijak.tds_payment_types'), 'todayBs' => FiscalYear::toBs(now())]);
    }

    public function store(Request $request, TdsCertificateIssuer $issuer): RedirectResponse
    {
        $data = $request->validate([
            'payee_name' => ['required', 'string', 'max:255'],
            'payee_pan' => ['required', 'digits:9'],
            'payee_address' => ['nullable', 'string', 'max:255'],
            'payment_type' => ['required', Rule::in(array_keys(config('bijak.tds_payment_types')))],
            'payment_amount' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
            'rate' => ['required', 'regex:/^\d{1,2}(\.\d{1,2})?$/'],
            'paid_on_bs' => ['required', 'string'],
            'deposit_reference' => ['nullable', 'string', 'max:100'],
            'deposited_on_bs' => ['nullable', 'string'],
            'payment_id' => ['nullable', 'integer'],
        ], [
            'payee_pan.*' => 'The payee’s PAN must be exactly 9 digits.',
            'payment_amount.regex' => 'Enter an amount with at most 2 decimals.',
            'rate.regex' => 'Enter the rate as a percentage, for example 1.5 or 10.',
        ]);

        try {
            $certificate = $issuer->issue($request->user()->business, $data, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['paid_on_bs' => $e->getMessage()]);
        }

        return redirect()->route('tds.show', $certificate)->with('status', __('TDS certificate issued.'));
    }

    public function show(Request $request, TdsCertificate $certificate): View
    {
        abort_unless($certificate->business_id === $request->user()->business_id, 404);

        return view('tds.show', ['certificate' => $certificate->load('business')]);
    }

    public function void(Request $request, TdsCertificate $certificate, TdsCertificateIssuer $issuer): RedirectResponse
    {
        abort_unless($certificate->business_id === $request->user()->business_id, 404);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];

        try {
            $issuer->void($certificate, $reason, $request->user()->id);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()->route('tds.show', $certificate)->with('status', __('Certificate voided.'));
    }
}
