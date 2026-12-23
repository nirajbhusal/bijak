<x-layouts.app title="{{ $business->name }} — Bijak">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">{{ $business->name }}</h1>
            <p class="text-sm text-slate-600">
                {{ $business->category->label() }} · PAN {{ $business->pan }} · {{ $business->vat_registered ? 'VAT registered' : 'PAN only' }}
            </p>
        </div>
        <p class="text-sm text-slate-600">{{ $todayBs }} BS · Fiscal year {{ $fiscalYear }}</p>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-600">Sales today</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">Rs {{ number_format((float) $salesToday, 2) }}</dd>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-600">Bills today</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $invoicesToday }}</dd>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-600">Waiting to reach IRD</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums {{ $pendingSync ? 'text-amber-700' : '' }}">{{ $pendingSync }}</dd>
        </div>
    </dl>

    <section class="mt-8">
        <h2 class="font-semibold">Tools for a {{ strtolower($business->category->label()) }}</h2>
        <p class="text-sm text-slate-600">Chosen from your business type. These screens are still being built.</p>
        <ul class="mt-3 grid gap-2 sm:grid-cols-3">
            @foreach (['New bill', 'Credit / debit note', 'Purchases', ...$features] as $tool)
                <li class="flex items-center justify-between rounded-md border border-dashed border-slate-300 bg-white px-3 py-2 text-sm">
                    {{ $tool }} <span class="text-xs text-slate-500">Coming soon</span>
                </li>
            @endforeach
        </ul>
    </section>
</x-layouts.app>
