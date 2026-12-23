<x-layouts.app :title="__('Digital payments').' — Bijak'">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
        <div class="flex flex-wrap items-end gap-2">
            <form method="GET" action="{{ route('reports.digital-payments') }}" class="flex items-end gap-2">
                <div>
                    <label for="month" class="block text-sm font-medium text-slate-700">{{ __('Month (BS, year-month)') }}</label>
                    <input id="month" name="month" value="{{ $month }}" inputmode="numeric" pattern="\d{4}-\d{2}" autocomplete="off" class="mt-1 w-32 rounded-md border border-slate-300 bg-white px-2.5 py-2 text-base">
                </div>
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Show') }}</button>
            </form>
            <x-export-links route="reports.digital-payments" :params="['month' => $month]" />
        </div>
    </div>
    <h1 class="mt-4 text-2xl font-semibold">{{ __('Digital payments') }} <span class="text-base font-normal text-slate-500">· विद्युतीय भुक्तानी</span></h1>
    <p class="mt-1 max-w-3xl text-sm text-slate-600">{{ __('Bills paid by wallet, QR or card where a transaction number was entered, in the fields the e-billing procedure lists for the VAT refund on digital payments (Annex 8). Bijak keeps this data and lets you export it; it does not send it to the payment provider.') }}</p>
    <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white" tabindex="0" role="region" aria-label="{{ __('Digital payments table') }}">
        <table class="w-full whitespace-nowrap text-sm">
            <thead class="border-b border-slate-200 text-left text-slate-600">
                <tr>@foreach ($headers as $header)<th class="px-3 py-2 font-medium">{{ $header }}</th>@endforeach</tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr>@foreach ($row as $cell)<td class="px-3 py-2 tabular-nums">{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($headers) }}" class="px-3 py-8 text-center text-slate-600">{{ __('No digital payments recorded in :month.', ['month' => $month]) }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
