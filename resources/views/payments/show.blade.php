@php($received = $payment->isReceived())
<x-layouts.app title="{{ __($received ? 'Receipt' : 'Payment voucher') }} #{{ $payment->number }} — Bijak">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex items-center gap-3">
            <a href="{{ route('payments.index', ['direction' => $payment->direction]) }}" class="text-sm text-teal-700 hover:underline">← {{ __($received ? 'Payments received' : 'Payments made') }}</a>
            @if (session('status'))
                <span role="status" class="rounded-md bg-teal-50 px-3 py-1 text-sm text-teal-800">{{ session('status') }}</span>
            @endif
        </div>
        <button type="button" onclick="window.print()" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Print') }}</button>
    </div>
    <article class="mx-auto mt-6 max-w-2xl rounded-lg border border-slate-200 bg-white p-6 sm:p-8 print:mt-0 print:border-0 print:p-0">
        <header class="text-center">
            <h1 class="text-xl font-semibold">{{ $payment->business->name }}</h1>
            <p class="text-sm text-slate-600">{{ $payment->business->address }}</p>
            <p class="text-sm">PAN No: {{ $payment->business->pan }}</p>
            <p class="mt-3 font-semibold uppercase tracking-wide">{{ $received ? 'Payment Receipt' : 'Payment Voucher' }}</p>
            @if ($payment->voided_at)
                <p class="mx-auto mt-2 w-fit border-2 border-red-700 px-3 py-1 text-sm font-bold uppercase tracking-wide text-red-700">Voided · {{ $payment->void_reason }}</p>
            @endif
        </header>
        <dl class="mt-6 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-slate-600">{{ $received ? 'Receipt no' : 'Voucher no' }}</dt><dd class="font-medium">{{ $payment->number }} <span class="font-normal text-slate-500">· FY {{ $payment->fiscal_year }}</span></dd>
            <dt class="text-slate-600">Date</dt><dd>{{ $payment->paid_on_bs }} BS <span class="text-slate-500">({{ $payment->paid_on->format('Y-m-d') }})</span></dd>
            <dt class="text-slate-600">{{ $received ? 'Received from' : 'Paid to' }}</dt><dd>{{ $payment->party_name }}@if ($payment->party_pan) · PAN {{ $payment->party_pan }}@endif</dd>
            @if ($payment->document)
                <dt class="text-slate-600">Against</dt><dd><a href="{{ route('bills.show', $payment->document) }}" class="text-teal-700 hover:underline print:text-inherit">Bill #{{ $payment->document->number }} ({{ $payment->document->fiscal_year }})</a></dd>
            @elseif ($payment->purchase)
                <dt class="text-slate-600">Against</dt><dd>Purchase bill {{ $payment->purchase->bill_number }}</dd>
            @endif
            <dt class="text-slate-600">Mode</dt><dd>{{ \App\Models\Payment::MODES[$payment->mode] ?? $payment->mode }}@if ($payment->reference) · {{ $payment->reference }}@endif</dd>
            @if ($payment->note)<dt class="text-slate-600">Note</dt><dd>{{ $payment->note }}</dd>@endif
            <dt class="text-base font-semibold">Amount Rs</dt><dd class="text-base font-semibold tabular-nums">{{ number_format((float) $payment->amount, 2) }}</dd>
            <dt class="text-slate-600">In words</dt><dd>{{ \App\Support\Money::inWords(\App\Support\Money::toPaisa($payment->amount)) }}</dd>
        </dl>
        <p class="mt-12 ml-auto w-48 border-t border-slate-400 pt-1 text-center text-sm text-slate-600">Authorized Signature</p>
    </article>
    @if (! $received && ! $payment->voided_at)
        <p class="mx-auto mt-6 max-w-2xl text-sm print:hidden"><a href="{{ route('tds.create', ['payment' => $payment->id]) }}" class="font-medium text-teal-700 hover:underline">{{ __('Issue a TDS certificate for this payment') }}</a></p>
    @endif
    @if (! $payment->voided_at && auth()->user()->isOwner())
        <details class="mx-auto mt-6 max-w-2xl text-sm print:hidden">
            <summary class="cursor-pointer text-red-800">{{ __($received ? 'Void this receipt' : 'Void this payment') }}</summary>
            <form method="POST" action="{{ route('payments.void', $payment) }}" class="mt-3 flex flex-wrap items-end gap-2">
                @csrf
                <div>
                    <label for="reason" class="block text-slate-700">{{ __('Reason (voiding cannot be undone)') }}</label>
                    <input id="reason" name="reason" required maxlength="200" autocomplete="off" class="mt-1 w-72 max-w-full rounded-md border border-slate-300 px-3 py-2 text-base">
                </div>
                <button class="rounded-md bg-red-700 px-4 py-2 font-semibold text-white hover:bg-red-800">{{ __('Void') }}</button>
            </form>
            @error('reason')
                <p class="mt-1 text-red-700">{{ $message }}</p>
            @enderror
        </details>
    @endif
</x-layouts.app>
