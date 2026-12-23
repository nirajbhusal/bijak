<x-layouts.app title="Challan #{{ $challan->number }} — Bijak">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex items-center gap-3">
            <a href="{{ route('challans.index') }}" class="text-sm text-teal-700 hover:underline">{{ __('← Challans') }}</a>
            @if (session('status'))
                <span role="status" class="rounded-md bg-teal-50 px-3 py-1 text-sm text-teal-800">{{ session('status') }}</span>
            @endif
        </div>
        <button type="button" onclick="window.print()" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Print') }}</button>
    </div>
    <article class="mx-auto mt-6 max-w-2xl rounded-lg border border-slate-200 bg-white p-6 sm:p-8 print:mt-0 print:border-0 print:p-0">
        <header class="text-center">
            <h1 class="text-xl font-semibold">{{ $challan->business->name }}</h1>
            <p class="text-sm text-slate-600">{{ $challan->business->address }}</p>
            <p class="text-sm">PAN No: {{ $challan->business->pan }}</p>
            <p class="mt-3 font-semibold uppercase tracking-wide">Delivery Challan <span class="font-normal normal-case text-slate-500">· चलान</span></p>
            <p class="text-xs text-slate-500">This is not a tax invoice.</p>
            @if ($challan->voided_at)
                <p class="mx-auto mt-2 w-fit border-2 border-red-700 px-3 py-1 text-sm font-bold uppercase tracking-wide text-red-700">Voided · {{ $challan->void_reason }}</p>
            @endif
        </header>
        <dl class="mt-6 grid gap-x-8 gap-y-1 text-sm sm:grid-cols-2">
            <div><dt class="inline text-slate-600">Challan no:</dt> <dd class="inline font-medium">{{ $challan->number }}</dd> <span class="text-slate-500">· FY {{ $challan->fiscal_year }}</span></div>
            <div><dt class="inline text-slate-600">Dispatch date:</dt> <dd class="inline">{{ $challan->dispatched_on_bs }} BS <span class="text-slate-500">({{ $challan->dispatched_on->format('Y-m-d') }})</span></dd></div>
            <div><dt class="inline text-slate-600">Sent to:</dt> <dd class="inline">{{ $challan->party_name }}@if ($challan->party_pan) · PAN {{ $challan->party_pan }}@endif</dd></div>
            <div><dt class="inline text-slate-600">Delivery address:</dt> <dd class="inline">{{ $challan->destination }}</dd></div>
            @if ($challan->vehicle_number)<div><dt class="inline text-slate-600">Vehicle:</dt> <dd class="inline">{{ $challan->vehicle_number }}</dd></div>@endif
            @if ($challan->carrier)<div><dt class="inline text-slate-600">Carried by:</dt> <dd class="inline">{{ $challan->carrier }}</dd></div>@endif
            @if ($challan->note)<div class="sm:col-span-2"><dt class="inline text-slate-600">Note:</dt> <dd class="inline">{{ $challan->note }}</dd></div>@endif
        </dl>
        <table class="mt-6 w-full text-sm">
            <thead class="border-y border-slate-300 text-left text-slate-600">
                <tr><th class="py-2 pr-2 font-medium">#</th><th class="py-2 font-medium">Item</th><th class="py-2 text-right font-medium">Quantity</th><th class="py-2 pl-3 font-medium">Unit</th></tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($challan->lines as $line)
                    <tr><td class="py-2 pr-2 text-slate-500">{{ $line->position }}</td><td class="py-2">{{ $line->description }}</td><td class="py-2 text-right tabular-nums">{{ rtrim(rtrim($line->quantity, '0'), '.') }}</td><td class="py-2 pl-3">{{ $line->unit }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-14 flex justify-between gap-6 text-center text-sm text-slate-600">
            <p class="w-44 border-t border-slate-400 pt-1">Received by</p>
            <p class="w-44 border-t border-slate-400 pt-1">Authorized Signature</p>
        </div>
    </article>
    @unless ($challan->voided_at)
        <x-void-form :action="route('challans.void', $challan)" what="challan" />
    @endunless
</x-layouts.app>
