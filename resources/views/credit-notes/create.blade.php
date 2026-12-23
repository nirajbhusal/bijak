@php
    $quantity = fn (int $thousandths): string => rtrim(rtrim(\App\Support\Money::formatQuantity($thousandths), '0'), '.');
@endphp
<x-layouts.app :title="__('Return items').' — Bijak'">
    <a href="{{ route('bills.show', $bill) }}" class="text-sm text-teal-700 hover:underline">{{ __('← Bill #:n', ['n' => $bill->number]) }}</a>
    <h1 class="mt-2 text-2xl font-semibold">{{ __('Return items') }} <span class="text-base font-normal text-slate-500">· क्रेडिट नोट</span></h1>
    <p class="mt-1 text-slate-600">
        {{ __('Against bill #:n of :date BS', ['n' => $bill->number, 'date' => $bill->issued_on_bs]) }} · {{ $bill->buyer_name ?: __('Cash customer') }} · Rs {{ number_format((float) $bill->total_amount, 2) }}
    </p>

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
            <ul class="list-inside list-disc">
                @foreach (array_unique($errors->all()) as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('credit-notes.store', $bill) }}" class="mt-6 flex flex-col gap-6" data-return-form>
        @csrf
        <section class="overflow-x-auto rounded-lg border border-slate-200 bg-white p-4 sm:p-6">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-semibold">{{ __('What is being returned?') }}</h2>
                <button type="button" data-return-all class="rounded-md border border-slate-300 px-3 py-1.5 text-sm font-medium hover:bg-slate-100">{{ __('Return everything') }}</button>
            </div>
            <table class="mt-3 w-full text-sm">
                <thead class="border-b border-slate-200 text-left text-slate-600">
                    <tr>
                        <th class="py-2 pr-3 font-medium">{{ __('Item') }}</th>
                        <th class="py-2 pr-3 text-right font-medium">{{ __('Rate') }}</th>
                        <th class="py-2 pr-3 text-right font-medium">{{ __('Sold') }}</th>
                        <th class="py-2 pr-3 text-right font-medium">{{ __('Already returned') }}</th>
                        <th class="py-2 font-medium">{{ __('Return now') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($lines as $state)
                        <tr>
                            <td class="py-2 pr-3">{{ $state['line']->description }}</td>
                            <td class="py-2 pr-3 text-right tabular-nums">{{ number_format((float) $state['line']->rate, 2) }}</td>
                            <td class="py-2 pr-3 text-right tabular-nums">{{ $quantity($state['sold']) }}</td>
                            <td class="py-2 pr-3 text-right tabular-nums">{{ $quantity($state['returned']) }}</td>
                            <td class="py-2">
                                @if ($state['remaining'] > 0)
                                    <div class="flex items-center gap-2">
                                        <input name="quantities[{{ $state['line']->id }}]" value="{{ old('quantities.'.$state['line']->id, '0') }}"
                                            aria-label="{{ __('Quantity of :name to return', ['name' => $state['line']->description]) }}" inputmode="decimal"
                                            data-max="{{ $quantity($state['remaining']) }}"
                                            class="block w-24 rounded-md border border-slate-300 px-2.5 py-2 text-base focus:border-teal-600 focus:outline-none focus:ring-1 focus:ring-teal-600">
                                        <span class="text-xs text-slate-500">of {{ $quantity($state['remaining']) }}</span>
                                    </div>
                                @else
                                    <span class="text-slate-500">{{ __('Fully returned') }}</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-lg border border-slate-200 bg-white p-4 sm:p-6">
            <x-field name="reason" :label="__('Reason for return')" :hint="__('Printed on the credit note and reported to the IRD, e.g. damaged, wrong item, order cancelled')" required />
            <p class="mt-4 text-xs text-slate-500">{{ __('The amount and VAT are worked out from the original bill. A credit note cannot be edited or deleted once issued.') }}</p>
            <button class="mt-4 rounded-md bg-teal-700 px-4 py-3 text-base font-semibold text-white hover:bg-teal-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:ring-offset-2">{{ __('Issue credit note') }}</button>
        </section>
    </form>
</x-layouts.app>
