@php($money = fn (string $amount): string => number_format((float) $amount, 2))
<x-layouts.app title="TDS certificate #{{ $certificate->number }} — Bijak">
    <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
        <div class="flex items-center gap-3">
            <a href="{{ route('tds.index') }}" class="text-sm text-teal-700 hover:underline">{{ __('← TDS certificates') }}</a>
            @if (session('status'))
                <span role="status" class="rounded-md bg-teal-50 px-3 py-1 text-sm text-teal-800">{{ session('status') }}</span>
            @endif
        </div>
        <button type="button" onclick="window.print()" class="rounded-md border border-slate-300 bg-white px-4 py-2 text-sm font-medium hover:bg-slate-100">{{ __('Print') }}</button>
    </div>
    <article class="mx-auto mt-6 max-w-2xl rounded-lg border border-slate-200 bg-white p-6 sm:p-8 print:mt-0 print:border-0 print:p-0">
        <header class="text-center">
            <h1 class="text-xl font-semibold">{{ $certificate->business->name }}</h1>
            <p class="text-sm text-slate-600">{{ $certificate->business->address }}</p>
            <p class="text-sm">PAN No: {{ $certificate->business->pan }}</p>
            <p class="mt-3 font-semibold uppercase tracking-wide">TDS Certificate <span class="font-normal normal-case text-slate-500">· करकट्टी प्रमाणपत्र</span></p>
            @if ($certificate->voided_at)
                <p class="mx-auto mt-2 w-fit border-2 border-red-700 px-3 py-1 text-sm font-bold uppercase tracking-wide text-red-700">Voided · {{ $certificate->void_reason }}</p>
            @endif
        </header>
        <p class="mt-6 text-sm">This certifies that tax has been deducted at source from the payment described below.</p>
        <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <dt class="text-slate-600">Certificate no</dt><dd class="font-medium">{{ $certificate->number }} <span class="font-normal text-slate-500">· FY {{ $certificate->fiscal_year }}</span></dd>
            <dt class="text-slate-600">Paid to</dt><dd>{{ $certificate->payee_name }}@if ($certificate->payee_address), {{ $certificate->payee_address }}@endif</dd>
            <dt class="text-slate-600">Payee’s PAN</dt><dd>{{ $certificate->payee_pan }}</dd>
            <dt class="text-slate-600">Kind of payment</dt><dd>{{ $certificate->typeLabel() }}</dd>
            <dt class="text-slate-600">Payment date</dt><dd>{{ $certificate->paid_on_bs }} BS <span class="text-slate-500">({{ $certificate->paid_on->format('Y-m-d') }})</span></dd>
            <dt class="text-slate-600">Payment amount Rs</dt><dd class="tabular-nums">{{ $money($certificate->payment_amount) }}</dd>
            <dt class="text-slate-600">TDS rate</dt><dd>{{ rtrim(rtrim($certificate->rate, '0'), '.') }}%</dd>
            <dt class="text-base font-semibold">TDS deducted Rs</dt><dd class="text-base font-semibold tabular-nums">{{ $money($certificate->tds_amount) }}</dd>
            <dt class="text-slate-600">In words</dt><dd>{{ \App\Support\Money::inWords(\App\Support\Money::toPaisa($certificate->tds_amount)) }}</dd>
            <dt class="text-slate-600">Net paid Rs</dt><dd class="tabular-nums">{{ $money(\App\Support\Money::format(\App\Support\Money::toPaisa($certificate->payment_amount) - \App\Support\Money::toPaisa($certificate->tds_amount))) }}</dd>
            <dt class="text-slate-600">Tax deposit</dt><dd>{{ $certificate->deposit_reference ? 'Voucher '.$certificate->deposit_reference.($certificate->deposited_on_bs ? ' · '.$certificate->deposited_on_bs.' BS' : '') : 'Not recorded' }}</dd>
        </dl>
        <p class="mt-12 ml-auto w-48 border-t border-slate-400 pt-1 text-center text-sm text-slate-600">Authorized Signature</p>
    </article>
    @unless ($certificate->voided_at)
        <x-void-form :action="route('tds.void', $certificate)" what="certificate" />
    @endunless
</x-layouts.app>
