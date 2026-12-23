<x-layouts.app title="Challans — Bijak">
    <a href="{{ route('dashboard') }}" class="text-sm text-teal-700 hover:underline">← Dashboard</a>
    <div class="mt-2 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold">Challans <span class="text-base font-normal text-slate-500">· चलान</span></h1>
        <a href="{{ route('challans.create') }}" class="rounded-md bg-teal-700 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-800">+ New challan</a>
    </div>
    @if ($challans->isEmpty())
        <p class="mt-6 rounded-lg border border-dashed border-slate-300 bg-white p-8 text-center text-slate-600">No challans yet. Make one when goods leave your premises before the bill is issued.</p>
    @else
        <div class="relative mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr><th class="px-3 py-2 font-medium">Challan no</th><th class="px-3 py-2 font-medium">Date (BS)</th><th class="px-3 py-2 font-medium">To</th><th class="px-3 py-2 font-medium">Destination</th><th class="px-3 py-2 font-medium">Vehicle</th><th class="px-3 py-2 text-right font-medium">Items</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($challans as $challan)
                        <tr @class(['text-slate-400' => $challan->voided_at])>
                            <td class="px-3 py-2"><a href="{{ route('challans.show', $challan) }}" class="font-medium text-teal-700 hover:underline">{{ $challan->fiscal_year }} / {{ $challan->number }}</a>@if ($challan->voided_at) <span class="font-medium text-red-700">Voided</span>@endif</td>
                            <td class="whitespace-nowrap px-3 py-2">{{ $challan->dispatched_on_bs }}</td>
                            <td class="px-3 py-2">{{ $challan->party_name }}</td>
                            <td class="px-3 py-2">{{ $challan->destination }}</td>
                            <td class="px-3 py-2">{{ $challan->vehicle_number ?: '—' }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ $challan->lines_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $challans->links() }}</div>
    @endif
</x-layouts.app>
