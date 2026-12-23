@php $money = fn (int $paisa): string => \App\Support\Money::format($paisa); @endphp
<x-layouts.app :title="__('Sales book').' — Bijak'">
    <div class="flex flex-wrap items-end justify-between gap-3 print:hidden">
        <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
        <div class="flex flex-wrap items-end gap-2">
            <form method="GET" action="{{ route('reports.sales-book') }}" class="flex items-end gap-2">
                <div>
                    <label for="month" class="block text-sm font-medium text-slate-700">{{ __('Month (BS, year-month)') }}</label>
                    <input id="month" name="month" value="{{ $month }}" inputmode="numeric" pattern="\d{4}-\d{2}" autocomplete="off" class="mt-1 w-32 rounded-md border border-slate-300 bg-white px-2.5 py-2 text-base">
                </div>
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Show') }}</button>
            </form>
            <x-export-links route="reports.sales-book" :params="['month' => $month]" />
            <button type="button" onclick="window.print()" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">{{ __('Print') }}</button>
        </div>
    </div>

    <div class="mt-6 text-center">
        <h1 class="text-xl font-semibold">{{ __('Sales Book') }} <span class="text-base font-normal text-slate-500">· बिक्री खाता</span></h1>
        <p class="mt-1 text-sm">{{ __('Name of firm:') }} <strong>{{ $business->name }}</strong> · PAN: <strong>{{ $business->pan }}</strong></p>
        <p class="text-sm">{{ __('Duration of sales: month') }} <strong>{{ substr($month, 5) }}</strong>, {{ __('year') }} <strong>{{ substr($month, 0, 4) }}</strong> BS</p>
    </div>

    <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white" tabindex="0" role="region" aria-label="{{ __('Sales book table') }}">
        <table class="w-full whitespace-nowrap text-sm">
            <thead class="border-b border-slate-200 text-left text-slate-600">
                <tr>
                    <th class="px-3 py-2 font-medium">{{ __('Date') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Bill no') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Buyer\'s name') }}</th>
                    <th class="px-3 py-2 font-medium">{{ __('Buyer\'s PAN') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Total sales') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Non-taxable sales') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Export sales') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Discount') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Taxable amount') }}</th>
                    <th class="px-3 py-2 text-right font-medium">{{ __('Tax (Rs)') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($rows as $row)
                    <tr>
                        <td class="px-3 py-2">{{ $row['date'] }}</td>
                        <td class="px-3 py-2">{{ $row['number'] }}</td>
                        <td class="px-3 py-2">{{ $row['buyer_name'] }}</td>
                        <td class="px-3 py-2">{{ $row['buyer_pan'] }}</td>
                        @foreach (['total_sales', 'non_taxable', 'export', 'discount', 'taxable', 'tax'] as $column)
                            <td class="px-3 py-2 text-right tabular-nums">{{ $money($row[$column]) }}</td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-3 py-8 text-center text-slate-600">{{ __('No bills in :month.', ['month' => $month]) }}</td></tr>
                @endforelse
            </tbody>
            <tfoot class="border-t border-slate-300 font-semibold">
                <tr>
                    <td colspan="4" class="px-3 py-2">{{ __('Total amount') }}</td>
                    @foreach ($totals as $total)
                        <td class="px-3 py-2 text-right tabular-nums">{{ $money($total) }}</td>
                    @endforeach
                </tr>
            </tfoot>
        </table>
    </div>
</x-layouts.app>
