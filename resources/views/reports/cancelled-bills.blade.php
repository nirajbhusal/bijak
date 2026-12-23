<x-layouts.app :title="__('Cancelled bills').' — Bijak'">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline print:hidden">{{ __('← Dashboard') }}</a>
            <h1 class="mt-2 text-2xl font-semibold">{{ __('Cancelled bills') }} <span class="text-base font-normal text-slate-500">· रद्द गरिएका बिल</span></h1>
        </div>
        <div class="flex flex-wrap items-center gap-2"><x-export-links route="reports.cancelled-bills" />
        <button type="button" onclick="window.print()" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800 print:hidden">{{ __('Print') }}</button></div>
    </div>
    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white" tabindex="0" role="region" aria-label="{{ __('Cancelled bills table') }}">
        <table class="w-full text-sm">
            <thead class="border-b border-slate-200 text-left text-slate-600">
                <tr>
                    <th class="px-3 py-2 font-medium">{{ __('Fiscal year') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Bill no') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Bill date') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Customer') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Total (Rs)') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Cancelled on') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Cancelled by') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Reason') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($bills as $bill)
                    <tr>
                        <td class="px-3 py-2">{{ $bill->fiscal_year }}</td>
                        <td class="px-3 py-2"><a href="{{ route('bills.show', $bill) }}" class="font-medium text-teal-700 hover:underline">#{{ $bill->number }}</a></td>
                        <td class="whitespace-nowrap px-3 py-2">{{ $bill->issued_on_bs }}</td>
                        <td class="px-3 py-2">{{ $bill->buyer_name ?: __('Cash customer') }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $bill->total_amount, 2) }}</td>
                        <td class="whitespace-nowrap px-3 py-2 tabular-nums">{{ $bill->cancelled_at->format('Y-m-d H:i') }}</td>
                        <td class="px-3 py-2">{{ $bill->canceller?->name }}</td>
                        <td class="px-3 py-2">{{ $bill->cancel_reason }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="px-3 py-8 text-center text-slate-600">{{ __('No bills have been cancelled.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4 print:hidden">{{ $bills->links() }}</div>
</x-layouts.app>
