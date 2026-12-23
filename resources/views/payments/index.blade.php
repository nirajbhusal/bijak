@php($received = $direction === 'received')
<x-layouts.app title="{{ __($received ? 'Payments received' : 'Payments made') }} — Bijak">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-4">
            <h1 class="text-2xl font-semibold">{{ __($received ? 'Payments received' : 'Payments made') }}</h1>
            <a href="{{ route('payments.index', ['direction' => $received ? 'made' : 'received']) }}" class="text-sm text-teal-700 hover:underline">{{ __($received ? 'Show payments made' : 'Show payments received') }}</a>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-export-links route="payments.index" :params="['direction' => $direction]" />
            <a href="{{ route('payments.create', ['direction' => $direction]) }}" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">+ {{ __($received ? 'Receive a payment' : 'Record a payment') }}</a>
        </div>
    </div>
    @if ($payments->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __($received ? 'No payments received yet.' : 'No payments made yet.') }}</p>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr><th class="px-3 py-2 font-medium">{{ __($received ? 'Receipt no' : 'Voucher no') }}</th><th class="px-3 py-2 font-medium">{{ __('Date (BS)') }}</th><th class="px-3 py-2 font-medium">{{ __($received ? 'From' : 'To') }}</th><th class="px-3 py-2 font-medium">{{ __('Against') }}</th><th class="px-3 py-2 font-medium">{{ __('Mode') }}</th><th class="px-3 py-2 text-right font-medium">{{ __('Amount Rs') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($payments as $payment)
                        <tr @class(['text-slate-400' => $payment->voided_at])>
                            <td class="px-3 py-2"><a href="{{ route('payments.show', $payment) }}" class="font-medium text-teal-700 hover:underline">{{ $payment->fiscal_year }} / {{ $payment->number }}</a>@if ($payment->voided_at) <span class="font-medium text-red-700">{{ __('Voided') }}</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $payment->paid_on_bs }}</td>
                            <td class="px-3 py-2">{{ $payment->party_name }}</td>
                            <td class="px-3 py-2">{{ $payment->document ? __('Bill #:n', ['n' => $payment->document->number]) : ($payment->purchase ? __('Purchase :n', ['n' => $payment->purchase->bill_number]) : '—') }}</td>
                            <td class="px-3 py-2">{{ __(\App\Models\Payment::MODES[$payment->mode] ?? $payment->mode) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $payment->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $payments->links() }}</div>
    @endif
</x-layouts.app>
