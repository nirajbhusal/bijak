<x-layouts.app :title="__('Sales register').' — Bijak'">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Dashboard') }}</a>
            <h1 class="mt-2 text-2xl font-semibold">{{ __('Sales register') }} <span class="text-base font-normal text-slate-500">· बिक्री खाता</span></h1>
            <p class="mt-1 text-sm text-slate-600">{{ __('One row per bill, in the column layout the IRD asks billing software to show. Rows cannot be edited.') }}</p>
        </div>
        <div class="flex flex-wrap items-end gap-3">
            <form method="GET" action="{{ route('reports.sales-register') }}" class="flex items-end gap-2">
                <div>
                    <label for="fiscal_year" class="block text-sm font-medium text-slate-700">{{ __('Fiscal year') }}</label>
                    <select id="fiscal_year" name="fiscal_year" class="mt-1 rounded-md border border-slate-300 bg-white px-2.5 py-2 text-base">
                        @foreach ($years as $option)
                            <option value="{{ $option }}" @selected($option === $year)>{{ $option }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Show') }}</button>
            </form>
            <x-export-links route="reports.sales-register" :params="['fiscal_year' => $year]" />
        </div>
    </div>

    @if ($rows->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">{{ __('No bills in fiscal year :year.', ['year' => $year]) }}</p>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white" tabindex="0" role="region" aria-label="{{ __('Sales register table') }}">
            <table class="w-full whitespace-nowrap text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr>
                        @foreach (array_keys($rows->first()) as $column)
                            <th class="px-3 py-2 font-medium">{{ $column }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rows as $row)
                        <tr>
                            @foreach ($row as $value)
                                <td class="px-3 py-2 tabular-nums">{{ $value }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $bills->links() }}</div>
    @endif
</x-layouts.app>
