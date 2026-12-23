<x-layouts.app :title="__('TDS certificates').' — Bijak'">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">{{ __('TDS certificates') }} <span class="text-base font-normal text-slate-500">· करकट्टी प्रमाणपत्र</span></h1>
        <div class="flex flex-wrap items-center gap-2">
            <x-export-links route="tds.index" />
            <a href="{{ route('tds.create') }}" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">{{ __('+ New certificate') }}</a>
        </div>
    </div>
    @if ($certificates->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('No TDS certificates yet. Issue one when you hold back tax from a payment such as rent or a service fee.') }}</p>
    @else
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr><th class="px-3 py-2 font-medium">{{ __('Certificate no') }}</th><th class="px-3 py-2 font-medium">{{ __('Date (BS)') }}</th><th class="px-3 py-2 font-medium">{{ __('Payee') }}</th><th class="px-3 py-2 font-medium">{{ __('Kind of payment') }}</th><th class="px-3 py-2 text-right font-medium">{{ __('Payment Rs') }}</th><th class="px-3 py-2 text-right font-medium">{{ __('TDS Rs') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($certificates as $certificate)
                        <tr @class(['text-slate-400' => $certificate->voided_at])>
                            <td class="px-3 py-2"><a href="{{ route('tds.show', $certificate) }}" class="font-medium text-teal-700 hover:underline">{{ $certificate->fiscal_year }} / {{ $certificate->number }}</a>@if ($certificate->voided_at) <span class="font-medium text-red-700">{{ __('Voided') }}</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $certificate->paid_on_bs }}</td>
                            <td class="px-3 py-2">{{ $certificate->payee_name }} <span class="text-slate-500">· {{ $certificate->payee_pan }}</span></td>
                            <td class="px-3 py-2">{{ $certificate->typeLabel() }} ({{ rtrim(rtrim($certificate->rate, '0'), '.') }}%)</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $certificate->payment_amount, 2) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $certificate->tds_amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $certificates->links() }}</div>
    @endif
</x-layouts.app>
