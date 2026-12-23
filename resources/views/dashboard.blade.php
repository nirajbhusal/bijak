<x-layouts.app title="{{ $business->name }} — Bijak">
    <div class="flex flex-wrap items-end justify-between gap-2">
        <div>
            <h1 class="text-2xl font-semibold">{{ $business->name }}</h1>
            <p class="text-sm text-slate-600">
                {{ app()->getLocale() === 'ne' ? $business->category->labelNe() : $business->category->label() }} · PAN {{ $business->pan }} · {{ $business->vat_registered ? __('VAT registered') : __('PAN only') }}
            </p>
        </div>
        <p class="text-sm text-slate-600">{{ $todayBs }} BS · {{ __('Fiscal year') }} {{ $fiscalYear }}</p>
    </div>

    <dl class="mt-6 grid gap-4 sm:grid-cols-3">
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-600">{{ __('Sales today') }} <span class="text-xs">{{ __('(after returns)') }}</span></dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">Rs {{ number_format((float) $salesToday, 2) }}</dd>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-600">{{ __('Bills today') }}</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums">{{ $invoicesToday }}</dd>
        </div>
        <div class="rounded-lg border border-slate-200 bg-white p-4">
            <dt class="text-sm text-slate-600">{{ __('Waiting to reach IRD') }}</dt>
            <dd class="mt-1 text-2xl font-semibold tabular-nums {{ $pendingSync ? 'text-amber-700' : '' }}">{{ $pendingSync }}</dd>
        </div>
    </dl>

    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('bills.create') }}" class="rounded-md bg-teal-700 px-5 py-3 text-base font-semibold text-white hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2">{{ __('+ New bill') }}</a>
        <a href="{{ route('bills.index') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('All bills') }}</a>
        <a href="{{ route('reports.sales-register') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('Sales register') }}</a>
        <a href="{{ route('reports.sales-book') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('Sales book') }}</a>
        @if (auth()->user()->isOwner())
            <a href="{{ route('reports.activity') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('Activity log') }}</a>
            @if (config('bijak.solana.enabled'))
            <a href="{{ route('reports.seals') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('Blockchain seals') }}</a>
            @endif
        @endif
        <a href="{{ route('reports.cancelled-bills') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('Cancelled bills') }}</a>
        @if (auth()->user()->isOwner())
            <a href="{{ route('backups.index') }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __('Backups') }}</a>
        @endif
    </div>

    <h2 class="mt-8 text-base font-semibold">{{ __('Lists and setup') }}</h2>
    <div class="mt-3 flex flex-wrap gap-3">
        @foreach (array_merge([['items.index', 'Items'], ['customers.index', 'Customers']], auth()->user()->isOwner() ? [['users.index', 'Users'], ['settings.edit', 'Settings']] : []) as [$name, $label])
            <a href="{{ route($name) }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __($label) }}</a>
        @endforeach
    </div>

    <h2 class="mt-8 text-base font-semibold">{{ __('Money in and out') }}</h2>
    <div class="mt-3 flex flex-wrap gap-3">
        @foreach ([['payments.index', ['direction' => 'received'], 'Payments received'], ['purchases.index', [], 'Purchases'], ['payments.index', ['direction' => 'made'], 'Payments made'], ['reports.purchase-book', [], 'Purchase book'], ['tds.index', [], 'TDS certificates'], ['challans.index', [], 'Challans'], ['reports.digital-payments', [], 'Digital payments']] as [$name, $params, $label])
            <a href="{{ route($name, $params) }}" class="rounded-md border border-slate-300 bg-white px-5 py-3 text-base font-medium hover:bg-slate-100">{{ __($label) }}</a>
        @endforeach
    </div>

    @if ($recentBills->isNotEmpty())
        <section class="mt-8">
            <h2 class="font-semibold">{{ __('Today\'s latest bills') }}</h2>
            <ul class="mt-3 divide-y divide-slate-200 rounded-lg border border-slate-200 bg-white">
                @foreach ($recentBills as $bill)
                    <li>
                        <a href="{{ route('bills.show', $bill) }}" class="flex items-center justify-between gap-4 px-4 py-2.5 text-sm hover:bg-slate-50">
                            <span>#{{ $bill->number }} · {{ $bill->buyer_name ?: __('Cash customer') }}</span>
                            <span class="font-medium tabular-nums">Rs {{ number_format((float) $bill->total_amount, 2) }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if ($features !== [])
    <section class="mt-8">
        <h2 class="font-semibold">{{ __('More tools for your kind of business') }}</h2>
        <p class="text-sm text-slate-600">{{ __('Chosen from your business type. These screens are still being built.') }}</p>
        <ul class="mt-3 grid gap-2 sm:grid-cols-3">
            @foreach ($features as $tool)
                <li class="flex items-center justify-between rounded-md border border-dashed border-slate-300 bg-white px-3 py-2 text-sm">
                    {{ __($tool) }} <span class="text-xs text-slate-500">{{ __('Coming soon') }}</span>
                </li>
            @endforeach
        </ul>
    </section>
    @endif
</x-layouts.app>
